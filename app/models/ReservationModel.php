<?php
declare(strict_types=1);

namespace app\models;

use DomainException;
use PDO;
use Throwable;

final class ReservationModel
{
    private const HISTORIQUE_PAR_PAGE = 3;
    private bool $supportsPriceSnapshots = false;

    public function __construct(private PDO $db)
    {
        $this->db->exec('PRAGMA foreign_keys = ON');
        $columns = $this->db->query('PRAGMA table_info(billet)')->fetchAll(PDO::FETCH_ASSOC);
        $this->supportsPriceSnapshots = in_array(
            'prix_unitaire',
            array_column($columns, 'name'),
            true
        );
    }

    /**
     * @return array<string, mixed>|false
     */
    private function trouverSeanceProgrammee(int $idSeance): array|false
    {
        $stmt = $this->db->prepare(<<<'SQL'
WITH derniers_statuts AS (
    SELECT id_seance, id_statut
    FROM (
        SELECT h.id_seance,
               h.id_statut,
               ROW_NUMBER() OVER (
                   PARTITION BY h.id_seance
                   ORDER BY h.date_modification DESC, h.id_historique DESC
               ) AS rang
        FROM historique_statut_seance h
    )
    WHERE rang = 1
)
SELECT s.id_seance,
       s.id_salle,
       s.date_heure_debut,
       f.titre,
       sa.nom_salle
FROM seance s
JOIN film f ON f.id_film = s.id_film
JOIN salle sa ON sa.id_salle = s.id_salle
JOIN derniers_statuts ds ON ds.id_seance = s.id_seance
JOIN statut_seance ss ON ss.id_statut = ds.id_statut
WHERE s.id_seance = :id_seance
  AND s.deleted_at IS NULL
  AND f.deleted_at IS NULL
  AND ss.nom_statut = 'PROGRAMMEE'
  AND s.date_heure_debut > datetime('now', 'localtime')
  AND (f.date_expiration IS NULL OR f.date_expiration >= date('now', 'localtime'))
SQL);
        $stmt->execute(['id_seance' => $idSeance]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function trouverCategoriesTarifees(): array
    {
        $stmt = $this->db->query(<<<'SQL'
SELECT c.id_categorie,
       c.nom_categorie,
       c.age_min,
       c.age_max,
       t.id_tarif,
       t.prix
FROM categorie_age c
LEFT JOIN tarif t ON t.id_categorie = c.id_categorie
ORDER BY c.age_min
SQL);
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$categories || array_filter($categories, static fn (array $category): bool => $category['id_tarif'] === null)) {
            throw new DomainException('Les tarifs des catégories d’âge ne sont pas configurés.');
        }

        return $categories;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function trouverSieges(int $idSeance, int $idSalle): array
    {
        $stmt = $this->db->prepare(<<<'SQL'
WITH derniers_statuts_reservation AS (
    SELECT id_reservation, id_statut
    FROM (
        SELECT h.id_reservation,
               h.id_statut,
               ROW_NUMBER() OVER (
                   PARTITION BY h.id_reservation
                   ORDER BY h.date_modification DESC, h.id_historique DESC
               ) AS rang
        FROM historique_statut_reservation h
    )
    WHERE rang = 1
),
sieges_occupes AS (
    SELECT DISTINCT b.id_siege
    FROM billet b
    JOIN reservation r ON r.id_reservation = b.id_reservation
    LEFT JOIN derniers_statuts_reservation ds ON ds.id_reservation = r.id_reservation
    LEFT JOIN statut_reservation sr ON sr.id_statut = ds.id_statut
    WHERE b.id_seance = :id_seance
      AND COALESCE(sr.nom_statut, '') <> 'ANNULEE'
)
SELECT s.id_siege,
       s.numero_rangee,
       s.numero_siege,
       CASE WHEN so.id_siege IS NULL THEN 0 ELSE 1 END AS occupe
FROM siege s
LEFT JOIN sieges_occupes so ON so.id_siege = s.id_siege
WHERE s.id_salle = :id_salle
ORDER BY s.numero_rangee, s.numero_siege
SQL);
        $stmt->execute(['id_seance' => $idSeance, 'id_salle' => $idSalle]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>
     */
    public function donneesFormulaire(int $idSeance): array
    {
        $seance = $this->trouverSeanceProgrammee($idSeance);
        if (!$seance) {
            throw new DomainException('Cette séance n’est plus disponible.');
        }

        return [
            'seance' => $seance,
            'categories' => $this->trouverCategoriesTarifees(),
            'sieges' => $this->trouverSieges($idSeance, (int) $seance['id_salle']),
        ];
    }

    public function creerReservation(
        int $idUtilisateur,
        int $idSeance,
        array $quantites,
        array $siegesChoisis,
        ?string $cleIdempotence = null
    ): int {
        if (!$this->db->beginTransaction()) {
            throw new DomainException('Impossible de démarrer la réservation. Réessaie.');
        }

        try {
            if ($cleIdempotence !== null) {
                $idExistante = $this->trouverReservationIdempotente($idUtilisateur, $cleIdempotence);
                if ($idExistante !== null) {
                    $this->db->commit();
                    return $idExistante;
                }
            }

            $seance = $this->trouverSeanceProgrammee($idSeance);
            if (!$seance) {
                throw new DomainException('Cette séance n’est plus disponible.');
            }

            $categories = $this->trouverCategoriesTarifees();
            $quantitesValidees = $this->validerQuantites($quantites, $categories);
            $nombreBillets = array_sum($quantitesValidees);
            $siegesIds = $this->validerSieges($siegesChoisis, $nombreBillets, $idSeance, (int) $seance['id_salle']);

            $idReservation = $this->insererReservation($idUtilisateur, $cleIdempotence);
            $this->insererBillets($idReservation, $idSeance, $siegesIds, $this->billetsAPlacer($categories, $quantitesValidees));

            $this->db->commit();
            return $idReservation;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * Retourne la réservation déjà créée avec cette clé (double envoi du formulaire), sinon null.
     */
    private function trouverReservationIdempotente(int $idUtilisateur, string $cleIdempotence): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT id_reservation FROM reservation
             WHERE cle_idempotence = :cle_idempotence
               AND id_utilisateur = :id_utilisateur'
        );
        $stmt->execute([
            'cle_idempotence' => $cleIdempotence,
            'id_utilisateur' => $idUtilisateur,
        ]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    /**
     * Contrôle le nombre de billets par catégorie et renvoie [id_categorie => quantité].
     *
     * @param array<int|string, mixed> $quantites
     * @param array<int, array<string, mixed>> $categories
     * @return array<int, int>
     */
    private function validerQuantites(array $quantites, array $categories): array
    {
        $quantitesValidees = [];
        foreach ($categories as $categorie) {
            $idCategorie = (int) $categorie['id_categorie'];
            $valeur = $quantites[$idCategorie] ?? '0';
            if (!is_scalar($valeur) || filter_var((string) $valeur, FILTER_VALIDATE_INT) === false) {
                throw new DomainException('Indique un nombre entier de billets pour chaque âge.');
            }

            $quantite = (int) $valeur;
            if ($quantite < 0) {
                throw new DomainException('Le nombre de billets ne peut pas être négatif.');
            }
            $quantitesValidees[$idCategorie] = $quantite;
        }

        $idsConnus = array_map(static fn (array $category): string => (string) $category['id_categorie'], $categories);
        if (array_diff(array_map('strval', array_keys($quantites)), $idsConnus)) {
            throw new DomainException('Les catégories de billets envoyées ne sont pas valides.');
        }

        if (array_sum($quantitesValidees) < 1) {
            throw new DomainException('Choisis au moins un billet.');
        }

        return $quantitesValidees;
    }

    /**
     * Contrôle les sièges choisis (nombre, validité, doublons, disponibilité, capacité)
     * et renvoie leurs identifiants.
     *
     * @param array<int, mixed> $siegesChoisis
     * @return array<int, int>
     */
    private function validerSieges(array $siegesChoisis, int $nombreBillets, int $idSeance, int $idSalle): array
    {
        if (count($siegesChoisis) !== $nombreBillets) {
            throw new DomainException('Le nombre de sièges choisis doit correspondre au nombre de billets.');
        }

        $siegesIds = [];
        foreach ($siegesChoisis as $idSiege) {
            if (!is_scalar($idSiege) || filter_var((string) $idSiege, FILTER_VALIDATE_INT) === false) {
                throw new DomainException('Un des sièges sélectionnés est invalide.');
            }
            $siegesIds[] = (int) $idSiege;
        }
        if (count(array_unique($siegesIds)) !== count($siegesIds)) {
            throw new DomainException('Un même siège ne peut pas être sélectionné plusieurs fois.');
        }

        $siegesSalle = $this->trouverSieges($idSeance, $idSalle);
        $siegesLibres = [];
        foreach ($siegesSalle as $siege) {
            if (!(int) $siege['occupe']) {
                $siegesLibres[] = (int) $siege['id_siege'];
            }
        }
        if (array_diff($siegesIds, $siegesLibres)) {
            throw new DomainException('Un siège choisi vient d’être réservé. Actualise la page et réessaie.');
        }

        if ($nombreBillets > count($siegesSalle)) {
            throw new DomainException('Le nombre de billets dépasse la capacité de cette salle.');
        }

        return $siegesIds;
    }

    /**
     * Crée la réservation et son premier statut (EN_ATTENTE). Renvoie son identifiant.
     */
    private function insererReservation(int $idUtilisateur, ?string $cleIdempotence): int
    {
        $reference = 'RES-' . strtoupper(bin2hex(random_bytes(6)));
        $this->db->prepare(
            'INSERT INTO reservation (reference, id_utilisateur, cle_idempotence)
             VALUES (:reference, :id_utilisateur, :cle_idempotence)'
        )->execute([
            'reference' => $reference,
            'id_utilisateur' => $idUtilisateur,
            'cle_idempotence' => $cleIdempotence,
        ]);
        $idReservation = (int) $this->db->lastInsertId();

        $stmtStatut = $this->db->prepare("SELECT id_statut FROM statut_reservation WHERE nom_statut = 'EN_ATTENTE'");
        $stmtStatut->execute();
        $idStatut = $stmtStatut->fetchColumn();
        if ($idStatut === false) {
            throw new DomainException('Le statut initial des réservations n’est pas configuré.');
        }

        $this->db->prepare(
            'INSERT INTO historique_statut_reservation (id_reservation, id_statut, modifie_par)
             VALUES (:id_reservation, :id_statut, :modifie_par)'
        )->execute([
            'id_reservation' => $idReservation,
            'id_statut' => (int) $idStatut,
            'modifie_par' => $idUtilisateur,
        ]);

        return $idReservation;
    }

    /**
     * Liste les billets à créer, un par siège, dans l'ordre des catégories (enfant, adulte, senior).
     *
     * @param array<int, array<string, mixed>> $categories
     * @param array<int, int> $quantitesValidees
     * @return array<int, array<string, mixed>>
     */
    private function billetsAPlacer(array $categories, array $quantitesValidees): array
    {
        $billets = [];
        foreach ($categories as $categorie) {
            $idCategorie = (int) $categorie['id_categorie'];
            for ($i = 0; $i < $quantitesValidees[$idCategorie]; $i++) {
                $billets[] = $categorie;
            }
        }

        return $billets;
    }

    /**
     * Crée un billet par siège. Le prix est figé au moment de l'achat si la colonne existe.
     *
     * @param array<int, int> $siegesIds
     * @param array<int, array<string, mixed>> $billetsAPlacer
     */
    private function insererBillets(int $idReservation, int $idSeance, array $siegesIds, array $billetsAPlacer): void
    {
        $sqlBillet = $this->supportsPriceSnapshots
            ? <<<'SQL'
INSERT INTO billet (
    id_reservation, id_seance, id_siege, id_tarif, prix_unitaire, code_billet
)
VALUES (
    :id_reservation, :id_seance, :id_siege, :id_tarif, :prix_unitaire, :code_billet
)
SQL
            : <<<'SQL'
INSERT INTO billet (id_reservation, id_seance, id_siege, id_tarif, code_billet)
VALUES (:id_reservation, :id_seance, :id_siege, :id_tarif, :code_billet)
SQL;
        $stmtBillet = $this->db->prepare($sqlBillet);

        foreach ($siegesIds as $index => $idSiege) {
            $billet = [
                'id_reservation' => $idReservation,
                'id_seance' => $idSeance,
                'id_siege' => $idSiege,
                'id_tarif' => (int) $billetsAPlacer[$index]['id_tarif'],
                'code_billet' => 'BIL-' . strtoupper(bin2hex(random_bytes(8))),
            ];
            if ($this->supportsPriceSnapshots) {
                $billet['prix_unitaire'] = (float) $billetsAPlacer[$index]['prix'];
            }
            $stmtBillet->execute($billet);
        }
    }

    public function annulerReservation(int $idReservation, int $idUtilisateur): bool
    {
        if (!$this->db->beginTransaction()) {
            throw new DomainException('Impossible de démarrer l’annulation. Réessaie.');
        }

        try {
            $stmtReservation = $this->db->prepare(<<<'SQL'
SELECT COALESCE((
    SELECT sr.nom_statut
    FROM historique_statut_reservation h
    JOIN statut_reservation sr ON sr.id_statut = h.id_statut
    WHERE h.id_reservation = r.id_reservation
    ORDER BY h.date_modification DESC, h.id_historique DESC
    LIMIT 1
), 'EN_ATTENTE') AS nom_statut
FROM reservation r
WHERE r.id_reservation = :id_reservation
  AND r.id_utilisateur = :id_utilisateur
SQL);
            $stmtReservation->execute([
                'id_reservation' => $idReservation,
                'id_utilisateur' => $idUtilisateur,
            ]);
            $reservation = $stmtReservation->fetch(PDO::FETCH_ASSOC);

            if (!$reservation) {
                throw new DomainException('Réservation introuvable.');
            }

            if ($reservation['nom_statut'] === 'ANNULEE') {
                $this->db->commit();
                return false;
            }

            $stmtStatut = $this->db->prepare(
                "SELECT id_statut FROM statut_reservation WHERE nom_statut = 'ANNULEE'"
            );
            $stmtStatut->execute();
            $idStatut = $stmtStatut->fetchColumn();
            if ($idStatut === false) {
                throw new DomainException('Le statut d’annulation n’est pas configuré.');
            }

            $stmtHistorique = $this->db->prepare(
                'INSERT INTO historique_statut_reservation (id_reservation, id_statut, modifie_par) '
                . 'VALUES (:id_reservation, :id_statut, :modifie_par)'
            );
            $stmtHistorique->execute([
                'id_reservation' => $idReservation,
                'id_statut' => (int) $idStatut,
                'modifie_par' => $idUtilisateur,
            ]);

            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function trouverConfirmation(int $idReservation, int $idUtilisateur): array|false
            {
                $stmtReservation = $this->db->prepare(<<<'SQL'
        SELECT r.id_reservation,
            r.reference,
            r.date_reservation,
            ss.nom_statut,
            u.username AS client_username,
            u.email AS client_email
        FROM reservation r
        JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
        LEFT JOIN historique_statut_reservation h
            ON h.id_reservation = r.id_reservation
        AND h.id_historique = (
            SELECT h2.id_historique
            FROM historique_statut_reservation h2
            WHERE h2.id_reservation = r.id_reservation
            ORDER BY h2.date_modification DESC, h2.id_historique DESC
            LIMIT 1
        )
        LEFT JOIN statut_reservation ss ON ss.id_statut = h.id_statut
        WHERE r.id_reservation = :id_reservation
        AND r.id_utilisateur = :id_utilisateur
        SQL);
                $stmtReservation->execute([
                    'id_reservation' => $idReservation,
                    'id_utilisateur' => $idUtilisateur,
                ]);
                $reservation = $stmtReservation->fetch(PDO::FETCH_ASSOC);
                if (!$reservation) {
                    return false;
                }

                $prixBillet = $this->supportsPriceSnapshots
                    ? 'COALESCE(b.prix_unitaire, t.prix)'
                    : 't.prix';
                $stmtBillets = $this->db->prepare(<<<SQL
        SELECT b.code_billet,
            b.id_seance,
            s.numero_rangee,
            s.numero_siege,
            c.nom_categorie,
            c.age_min,
            c.age_max,
            {$prixBillet} AS prix
        FROM billet b
        JOIN siege s ON s.id_siege = b.id_siege
        JOIN tarif t ON t.id_tarif = b.id_tarif
        JOIN categorie_age c ON c.id_categorie = t.id_categorie
        WHERE b.id_reservation = :id_reservation
        ORDER BY s.numero_rangee, s.numero_siege
        SQL);
                $stmtBillets->execute(['id_reservation' => $idReservation]);
                $billets = $stmtBillets->fetchAll(PDO::FETCH_ASSOC);
                $total = array_sum(array_map(static fn (array $billet): float => (float) $billet['prix'], $billets));

                $stmtSeance = $this->db->prepare(<<<'SQL'
        SELECT f.titre, s.date_heure_debut, sa.nom_salle
        FROM billet b
        JOIN seance s ON s.id_seance = b.id_seance
        JOIN film f ON f.id_film = s.id_film
        JOIN salle sa ON sa.id_salle = s.id_salle
        WHERE b.id_reservation = :id_reservation
        ORDER BY b.id_billet
        LIMIT 1
        SQL);
                $stmtSeance->execute(['id_reservation' => $idReservation]);

                return [
                    'reservation' => $reservation,
                    'seance' => $stmtSeance->fetch(PDO::FETCH_ASSOC),
                    'billets' => $billets,
                    'total' => $total,
                ];
    }

    /**
     * @return array{
     *     reservations: array<int, array<string, mixed>>,
     *     page: int,
     *     totalPages: int,
     *     total: int
     * }
     */
    public function listerHistorique(int $idUtilisateur, int $page = 1): array
    {
        $stmtTotal = $this->db->prepare(
            'SELECT COUNT(*) FROM reservation WHERE id_utilisateur = :id_utilisateur'
        );
        $stmtTotal->execute(['id_utilisateur' => $idUtilisateur]);
        $total = (int) $stmtTotal->fetchColumn();
        $totalPages = (int) ceil($total / self::HISTORIQUE_PAR_PAGE);
        $page = max(1, min($page, max(1, $totalPages)));
        $offset = ($page - 1) * self::HISTORIQUE_PAR_PAGE;
        $prixBillet = $this->supportsPriceSnapshots
            ? 'COALESCE(b.prix_unitaire, t.prix)'
            : 't.prix';

        $stmt = $this->db->prepare(<<<SQL
        SELECT r.id_reservation,
            r.reference,
            r.date_reservation,
            COALESCE(sr.nom_statut, 'EN_ATTENTE') AS nom_statut,
            f.titre,
            s.date_heure_debut,
            sa.nom_salle,
            COUNT(DISTINCT b.id_billet) AS nombre_billets,
            COALESCE(SUM({$prixBillet}), 0) AS total
        FROM reservation r
        LEFT JOIN historique_statut_reservation h
            ON h.id_reservation = r.id_reservation
        AND h.id_historique = (
            SELECT h2.id_historique
            FROM historique_statut_reservation h2
            WHERE h2.id_reservation = r.id_reservation
            ORDER BY h2.date_modification DESC, h2.id_historique DESC
            LIMIT 1
        )
        LEFT JOIN statut_reservation sr ON sr.id_statut = h.id_statut
        LEFT JOIN billet b ON b.id_reservation = r.id_reservation
        LEFT JOIN tarif t ON t.id_tarif = b.id_tarif
        LEFT JOIN seance s ON s.id_seance = b.id_seance
        LEFT JOIN film f ON f.id_film = s.id_film
        LEFT JOIN salle sa ON sa.id_salle = s.id_salle
        WHERE r.id_utilisateur = :id_utilisateur
        GROUP BY r.id_reservation,
                r.reference,
                r.date_reservation,
                sr.nom_statut,
                f.titre,
                s.date_heure_debut,
                sa.nom_salle
        ORDER BY CASE WHEN COALESCE(sr.nom_statut, 'EN_ATTENTE') = 'EN_ATTENTE' THEN 0 ELSE 1 END,
                 r.date_reservation DESC,
                 r.id_reservation DESC
        LIMIT :limite OFFSET :offset
        SQL);
        $stmt->bindValue(':id_utilisateur', $idUtilisateur, PDO::PARAM_INT);
        $stmt->bindValue(':limite', self::HISTORIQUE_PAR_PAGE, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'reservations' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function listerStatuts(): array
    {
        $stmt = $this->db->query('SELECT nom_statut FROM statut_reservation ORDER BY nom_statut');
        return array_map(
            static fn (array $row): string => (string) $row['nom_statut'],
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    /**
     * @return array<int, array{id_categorie: int, nom_categorie: string}>
     */
    public function listerCategoriesBillet(): array
    {
        $stmt = $this->db->query(
            'SELECT id_categorie, nom_categorie FROM categorie_age ORDER BY age_min'
        );
        return array_map(
            static fn (array $row): array => [
                'id_categorie' => (int) $row['id_categorie'],
                'nom_categorie' => (string) $row['nom_categorie'],
            ],
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    /**
     * @param array<string, string> $filtres
     */
    public function compterToutesLesReservations(array $filtres): int
    {
        [$where, $parametres] = $this->construireConditionsReservations($filtres);
        $stmt = $this->db->prepare(<<<SQL
SELECT COUNT(*)
FROM reservation r
INNER JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
LEFT JOIN historique_statut_reservation h
    ON h.id_reservation = r.id_reservation
   AND h.id_historique = (
       SELECT h2.id_historique
       FROM historique_statut_reservation h2
       WHERE h2.id_reservation = r.id_reservation
       ORDER BY h2.date_modification DESC, h2.id_historique DESC
       LIMIT 1
   )
LEFT JOIN statut_reservation sr ON sr.id_statut = h.id_statut
WHERE {$where}
SQL);
        $stmt->execute($parametres);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<string, string> $filtres
     * @return array<int, array<string, mixed>>
     */
    public function listerToutesLesReservations(array $filtres, int $limite, int $debut): array
    {
        [$where, $parametres] = $this->construireConditionsReservations($filtres);
        $ordre = match ($filtres['tri'] ?? 'date_desc') {
            'date_asc' => 'r.date_reservation ASC, r.id_reservation ASC',
            'client' => 'u.username COLLATE NOCASE ASC, r.id_reservation DESC',
            'total_asc' => 'total ASC, r.id_reservation DESC',
            'total_desc' => 'total DESC, r.id_reservation DESC',
            'statut' => 'statut COLLATE NOCASE ASC, r.id_reservation DESC',
            default => 'r.date_reservation DESC, r.id_reservation DESC',
        };
        $prixBillet = $this->supportsPriceSnapshots
            ? 'COALESCE(b.prix_unitaire, t.prix)'
            : 't.prix';
        $stmt = $this->db->prepare(<<<SQL
SELECT r.id_reservation,
       r.reference,
       r.date_reservation,
       u.username AS client,
       u.email AS email,
       COALESCE(sr.nom_statut, 'EN_ATTENTE') AS statut,
       COUNT(DISTINCT b.id_billet) AS nombre_billets,
       COALESCE(SUM({$prixBillet}), 0) AS total
FROM reservation r
INNER JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
LEFT JOIN historique_statut_reservation h
    ON h.id_reservation = r.id_reservation
   AND h.id_historique = (
       SELECT h2.id_historique
       FROM historique_statut_reservation h2
       WHERE h2.id_reservation = r.id_reservation
       ORDER BY h2.date_modification DESC, h2.id_historique DESC
       LIMIT 1
   )
LEFT JOIN statut_reservation sr ON sr.id_statut = h.id_statut
LEFT JOIN billet b ON b.id_reservation = r.id_reservation
LEFT JOIN tarif t ON t.id_tarif = b.id_tarif
WHERE {$where}
GROUP BY r.id_reservation, r.reference, r.date_reservation, u.username, u.email, sr.nom_statut
ORDER BY {$ordre}
LIMIT :limite OFFSET :debut
SQL);
        foreach ($parametres as $nom => $valeur) {
            $stmt->bindValue(
                ':' . $nom,
                $valeur,
                is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':debut', $debut, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string, string> $filtres
     * @return array{string, array<string, mixed>}
     */
    private function construireConditionsReservations(array $filtres): array
    {
        $conditions = [];
        $parametres = [];
        $recherche = trim($filtres['q'] ?? '');
        if ($recherche !== '') {
            $conditions[] = "(
                r.reference LIKE :reference COLLATE NOCASE
                OR u.username LIKE :username COLLATE NOCASE
                OR u.email LIKE :email COLLATE NOCASE
                OR EXISTS (
                    SELECT 1
                    FROM billet bx
                    INNER JOIN seance sx ON sx.id_seance = bx.id_seance
                    INNER JOIN film fx ON fx.id_film = sx.id_film
                    WHERE bx.id_reservation = r.id_reservation
                      AND fx.titre LIKE :titre COLLATE NOCASE
                )
            )";
            $motCle = '%' . $recherche . '%';
            $parametres += [
                'reference' => $motCle,
                'username' => $motCle,
                'email' => $motCle,
                'titre' => $motCle,
            ];
        }

        $statut = trim($filtres['statut'] ?? '');
        if ($statut !== '') {
            $conditions[] = "COALESCE(sr.nom_statut, 'EN_ATTENTE') = :statut";
            $parametres['statut'] = $statut;
        }
        if (!empty($filtres['en_retard'])) {
            $conditions[] = "datetime(r.date_reservation) <= datetime('now', '-24 hours')";
            $conditions[] = "COALESCE(sr.nom_statut, 'EN_ATTENTE') = 'EN_ATTENTE'";
        }

        $dateDebut = $filtres['date_debut'] ?? '';
        if ($dateDebut !== '') {
            $conditions[] = "date(r.date_reservation) >= :date_debut";
            $parametres['date_debut'] = $dateDebut;
        }

        $dateFin = $filtres['date_fin'] ?? '';
        if ($dateFin !== '') {
            $conditions[] = "date(r.date_reservation) <= :date_fin";
            $parametres['date_fin'] = $dateFin;
        }

        $idCategorie = $filtres['id_categorie'] ?? '';
        if ($idCategorie !== '') {
            $conditions[] = 'EXISTS (
                SELECT 1
                FROM billet bc
                INNER JOIN tarif tc ON tc.id_tarif = bc.id_tarif
                WHERE bc.id_reservation = r.id_reservation
                  AND tc.id_categorie = :id_categorie
            )';
            $parametres['id_categorie'] = (int) $idCategorie;
        }

        $where = $conditions ? implode(' AND ', $conditions) : '1 = 1';
        return [$where, $parametres];
    }

    /**
     * @return array<string, mixed>|false
     */
    public function trouverDetailAdmin(int $idReservation): array|false
    {
        $reservationStmt = $this->db->prepare(<<<'SQL'
SELECT r.id_reservation,
       r.reference,
       r.date_reservation,
       u.username AS client,
       u.email,
       COALESCE((
           SELECT sr.nom_statut
           FROM historique_statut_reservation h
           INNER JOIN statut_reservation sr ON sr.id_statut = h.id_statut
           WHERE h.id_reservation = r.id_reservation
           ORDER BY h.date_modification DESC, h.id_historique DESC
           LIMIT 1
       ), 'EN_ATTENTE') AS statut
FROM reservation r
INNER JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
WHERE r.id_reservation = :id_reservation
SQL);
        $reservationStmt->execute(['id_reservation' => $idReservation]);
        $reservation = $reservationStmt->fetch(PDO::FETCH_ASSOC);
        if ($reservation === false) {
            return false;
        }

        $historiqueStmt = $this->db->prepare(<<<'SQL'
SELECT sr.nom_statut AS statut,
       h.date_modification,
       h.motif,
       COALESCE(u.username, 'Système') AS auteur
FROM historique_statut_reservation h
INNER JOIN statut_reservation sr ON sr.id_statut = h.id_statut
LEFT JOIN utilisateur u ON u.id_utilisateur = h.modifie_par
WHERE h.id_reservation = :id_reservation
ORDER BY h.date_modification ASC, h.id_historique ASC
SQL);
        $historiqueStmt->execute(['id_reservation' => $idReservation]);
        $historiqueStatuts = $historiqueStmt->fetchAll(PDO::FETCH_ASSOC);

        $prixBillet = $this->supportsPriceSnapshots
            ? 'COALESCE(b.prix_unitaire, t.prix)'
            : 't.prix';
        $billetsStmt = $this->db->prepare(<<<SQL
SELECT b.code_billet,
       f.titre,
       s.date_heure_debut,
       sa.nom_salle,
       sie.numero_rangee,
       sie.numero_siege,
       ca.nom_categorie,
       {$prixBillet} AS prix
FROM billet b
INNER JOIN tarif t ON t.id_tarif = b.id_tarif
INNER JOIN categorie_age ca ON ca.id_categorie = t.id_categorie
INNER JOIN seance s ON s.id_seance = b.id_seance
INNER JOIN film f ON f.id_film = s.id_film
INNER JOIN salle sa ON sa.id_salle = s.id_salle
INNER JOIN siege sie ON sie.id_siege = b.id_siege
WHERE b.id_reservation = :id_reservation
ORDER BY b.id_billet
SQL);
        $billetsStmt->execute(['id_reservation' => $idReservation]);
        $billets = $billetsStmt->fetchAll(PDO::FETCH_ASSOC);

        $historiqueStmt = $this->db->prepare(<<<'SQL'
SELECT sr.nom_statut, h.date_modification, h.motif, u.username AS modifie_par
FROM historique_statut_reservation h
JOIN statut_reservation sr ON sr.id_statut = h.id_statut
LEFT JOIN utilisateur u ON u.id_utilisateur = h.modifie_par
WHERE h.id_reservation = :id_reservation
ORDER BY h.date_modification DESC, h.id_historique DESC
SQL);
        $historiqueStmt->execute(['id_reservation' => $idReservation]);

        return [
            'reservation' => $reservation,
            'historique_statuts' => $historiqueStatuts,
            'billets' => $billets,
            'historique' => $historiqueStmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => array_sum(array_map(
                static fn (array $billet): float => (float) $billet['prix'],
                $billets
            )),
        ];
    }

    public function annulerParAdministrateur(int $idReservation, int $idAdministrateur): bool
    {
        $this->db->beginTransaction();

        try {
            $statutStmt = $this->db->prepare(<<<'SQL'
SELECT r.id_reservation,
       COALESCE(sr.nom_statut, 'EN_ATTENTE') AS statut
FROM reservation r
LEFT JOIN historique_statut_reservation h
    ON h.id_reservation = r.id_reservation
   AND h.id_historique = (
       SELECT h2.id_historique
       FROM historique_statut_reservation h2
       WHERE h2.id_reservation = r.id_reservation
       ORDER BY h2.date_modification DESC, h2.id_historique DESC
       LIMIT 1
   )
LEFT JOIN statut_reservation sr ON sr.id_statut = h.id_statut
WHERE r.id_reservation = :id_reservation
SQL);
            $statutStmt->execute(['id_reservation' => $idReservation]);
            $reservation = $statutStmt->fetch(PDO::FETCH_ASSOC);
            if ($reservation === false) {
                throw new DomainException('Réservation introuvable.');
            }
            if ($reservation['statut'] === 'ANNULEE') {
                $this->db->commit();
                return false;
            }

            $annuleeStmt = $this->db->prepare(
                "SELECT id_statut FROM statut_reservation WHERE nom_statut = 'ANNULEE'"
            );
            $annuleeStmt->execute();
            $idStatut = $annuleeStmt->fetchColumn();
            if ($idStatut === false) {
                throw new DomainException('Le statut ANNULEE est absent de la base de données.');
            }

            $historiqueStmt = $this->db->prepare(
                'INSERT INTO historique_statut_reservation (id_reservation, id_statut, modifie_par) '
                . 'VALUES (:id_reservation, :id_statut, :modifie_par)'
            );
            $historiqueStmt->execute([
                'id_reservation' => $idReservation,
                'id_statut' => (int) $idStatut,
                'modifie_par' => $idAdministrateur,
            ]);
            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }
}
