<?php
declare(strict_types=1);

namespace app\models;

use DateTimeImmutable;
use DomainException;
use PDO;

final class SeanceModel
{
    private const SQL_SEANCES_A_VENIR = <<<'SQL'
WITH dernier_statut_seance AS (
    SELECT id_seance, id_statut
    FROM (
        SELECT hss.id_seance,
               hss.id_statut,
               ROW_NUMBER() OVER (
                   PARTITION BY hss.id_seance
                   ORDER BY hss.date_modification DESC, hss.id_historique DESC
               ) AS rang
        FROM historique_statut_seance hss
    )
    WHERE rang = 1
),
seances_programmees AS (
    SELECT s.id_seance,
           s.id_film,
           s.id_salle,
           s.date_heure_debut
    FROM seance s
    INNER JOIN dernier_statut_seance dss ON dss.id_seance = s.id_seance
    INNER JOIN statut_seance ss          ON ss.id_statut = dss.id_statut
    WHERE ss.nom_statut = 'PROGRAMMEE'
      AND s.deleted_at IS NULL
      AND s.date_heure_debut > datetime('now', 'localtime')
),
dernier_statut_reservation AS (
    SELECT id_reservation, id_statut
    FROM (
        SELECT hsr.id_reservation,
               hsr.id_statut,
               ROW_NUMBER() OVER (
                   PARTITION BY hsr.id_reservation
                   ORDER BY hsr.date_modification DESC, hsr.id_historique DESC
               ) AS rang
        FROM historique_statut_reservation hsr
    )
    WHERE rang = 1
),
places_occupees AS (
    SELECT b.id_seance,
           COUNT(*) AS nb_occupees
    FROM billet b
    INNER JOIN seances_programmees sp ON sp.id_seance = b.id_seance
    LEFT JOIN dernier_statut_reservation dsr ON dsr.id_reservation = b.id_reservation
    LEFT JOIN statut_reservation sr ON sr.id_statut = dsr.id_statut
    WHERE COALESCE(sr.nom_statut, '') <> 'ANNULEE'
    GROUP BY b.id_seance
),
capacite_salle AS (
    SELECT id_salle,
           COUNT(*) AS capacite
    FROM siege
    GROUP BY id_salle
)
SELECT f.id_film,
       f.titre,
       f.description,
       f.realisateur,
       g.id_genre,
       g.nom_genre,
       f.duree,
       f.affiche,
       sp.id_seance,
       sp.date_heure_debut,
       sa.nom_salle,
       MAX(COALESCE(cs.capacite, 0) - COALESCE(po.nb_occupees, 0), 0) AS places_disponibles
FROM film f
INNER JOIN seances_programmees sp ON sp.id_film = f.id_film
INNER JOIN salle sa ON sa.id_salle = sp.id_salle
LEFT JOIN film_genre fg ON fg.id_film = f.id_film
LEFT JOIN genre g ON g.id_genre = fg.id_genre
LEFT JOIN capacite_salle cs ON cs.id_salle = sp.id_salle
LEFT JOIN places_occupees po ON po.id_seance = sp.id_seance
WHERE (f.date_expiration IS NULL
   OR f.date_expiration >= date('now', 'localtime'))
  AND f.deleted_at IS NULL
  AND (:id_film IS NULL OR f.id_film = :id_film)
ORDER BY f.titre, sp.date_heure_debut
SQL;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->exec('PRAGMA foreign_keys = ON');
    }

    public function listerFilmsDisponibles(): array
    {
        $stmt = $this->db->query(
            "SELECT id_film, titre, duree
             FROM film
             WHERE deleted_at IS NULL
               AND (date_expiration IS NULL
                OR date_expiration >= date('now', 'localtime')
               )
             ORDER BY titre COLLATE NOCASE"
        );

        return array_map(
            static fn (array $film): array => [
                'id_film' => (int) $film['id_film'],
                'titre' => (string) $film['titre'],
                'duree' => (int) $film['duree'],
            ],
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function listerSalles(): array
    {
        $stmt = $this->db->query(
            'SELECT id_salle, nom_salle FROM salle ORDER BY nom_salle COLLATE NOCASE'
        );

        return array_map(
            static fn (array $salle): array => [
                'id_salle' => (int) $salle['id_salle'],
                'nom_salle' => (string) $salle['nom_salle'],
            ],
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

  
    public function listerPourAdministration(int $limite, int $debut): array
    {
        $stmt = $this->db->prepare(
            "SELECT s.id_seance, s.id_film, s.id_salle, f.titre, sa.nom_salle, s.date_heure_debut,
                    (SELECT COUNT(*) FROM siege sie WHERE sie.id_salle = s.id_salle)
                    - (SELECT COUNT(*) FROM billet b
                       JOIN reservation r ON r.id_reservation = b.id_reservation
                       WHERE b.id_seance = s.id_seance
                         AND COALESCE((
                             SELECT sr.nom_statut
                             FROM historique_statut_reservation h
                             JOIN statut_reservation sr ON sr.id_statut = h.id_statut
                             WHERE h.id_reservation = r.id_reservation
                             ORDER BY h.date_modification DESC, h.id_historique DESC LIMIT 1
                         ), 'EN_ATTENTE') <> 'ANNULEE') AS places_disponibles,
                    EXISTS (
                        SELECT 1 FROM billet b WHERE b.id_seance = s.id_seance
                    ) AS a_billets,
                    COALESCE((
                        SELECT ss.nom_statut
                        FROM historique_statut_seance hss
                        INNER JOIN statut_seance ss ON ss.id_statut = hss.id_statut
                        WHERE hss.id_seance = s.id_seance
                        ORDER BY hss.date_modification DESC, hss.id_historique DESC
                        LIMIT 1
                    ), 'INCONNU') AS statut
             FROM seance s
             INNER JOIN film f ON f.id_film = s.id_film
             INNER JOIN salle sa ON sa.id_salle = s.id_salle
             WHERE s.deleted_at IS NULL
             ORDER BY datetime(s.date_heure_debut) DESC, s.id_seance DESC
             LIMIT :limite OFFSET :debut"
        );
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':debut', $debut, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function compterPourAdministration(): int
    {
        return (int) $this->db->query(
            'SELECT COUNT(*) FROM seance WHERE deleted_at IS NULL'
        )->fetchColumn();
    }

    public function trouverPourModification(int $idSeance): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT s.id_seance, s.id_film, s.id_salle, s.date_heure_debut,
                    COALESCE((
                        SELECT ss.nom_statut
                        FROM historique_statut_seance hss
                        INNER JOIN statut_seance ss ON ss.id_statut = hss.id_statut
                        WHERE hss.id_seance = s.id_seance
                        ORDER BY hss.date_modification DESC, hss.id_historique DESC
                        LIMIT 1
                    ), 'INCONNU') AS statut,
                    EXISTS (
                        SELECT 1 FROM billet b WHERE b.id_seance = s.id_seance
                    ) AS a_billets
             FROM seance s
             WHERE s.id_seance = :id_seance
               AND s.deleted_at IS NULL
               AND s.date_heure_debut > datetime('now', 'localtime')"
        );
        $stmt->execute(['id_seance' => $idSeance]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function creer(
        int $idFilm,
        int $idSalle,
        DateTimeImmutable $dateDebut,
        int $idAdministrateur
    ): int {
        $this->db->beginTransaction();

        try {
            $film = $this->verifierDisponibilite($idFilm, $idSalle, $dateDebut);

            $statutStmt = $this->db->prepare(
                "SELECT id_statut FROM statut_seance WHERE nom_statut = 'PROGRAMMEE'"
            );
            $statutStmt->execute();
            $idStatut = $statutStmt->fetchColumn();
            if ($idStatut === false) {
                throw new DomainException('Le statut PROGRAMMEE est absent de la base de données.');
            }

            $seanceStmt = $this->db->prepare(
                'INSERT INTO seance (id_film, id_salle, date_heure_debut)
                 VALUES (:id_film, :id_salle, :date_heure_debut)'
            );
            $seanceStmt->execute([
                'id_film' => $idFilm,
                'id_salle' => $idSalle,
                'date_heure_debut' => $dateDebut->format('Y-m-d H:i:s'),
            ]);
            $idSeance = (int) $this->db->lastInsertId();

            $historiqueStmt = $this->db->prepare(
                'INSERT INTO historique_statut_seance (id_seance, id_statut, modifie_par)
                 VALUES (:id_seance, :id_statut, :modifie_par)'
            );
            $historiqueStmt->execute([
                'id_seance' => $idSeance,
                'id_statut' => (int) $idStatut,
                'modifie_par' => $idAdministrateur,
            ]);

            $this->db->commit();
            return $idSeance;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function modifier(
        int $idSeance,
        int $idFilm,
        int $idSalle,
        DateTimeImmutable $dateDebut
    ): void {
        $this->db->beginTransaction();

        try {
            $seance = $this->trouverPourModification($idSeance);
            if ($seance === false || $seance['statut'] !== 'PROGRAMMEE') {
                throw new DomainException('Cette séance n’est plus modifiable.');
            }
            if ((int) $seance['a_billets'] !== 0) {
                throw new DomainException('Cette séance a déjà des billets réservés et ne peut pas être modifiée.');
            }

            $this->verifierDisponibilite($idFilm, $idSalle, $dateDebut, $idSeance);
            $stmt = $this->db->prepare(
                'UPDATE seance
                 SET id_film = :id_film, id_salle = :id_salle, date_heure_debut = :date_heure_debut
                 WHERE id_seance = :id_seance'
            );
            $stmt->execute([
                'id_film' => $idFilm,
                'id_salle' => $idSalle,
                'date_heure_debut' => $dateDebut->format('Y-m-d H:i:s'),
                'id_seance' => $idSeance,
            ]);

            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function supprimer(int $idSeance): void
    {
        $this->db->beginTransaction();

        try {
            $seance = $this->trouverPourModification($idSeance);
            if ($seance === false || $seance['statut'] !== 'PROGRAMMEE') {
                throw new DomainException('Seules les séances futures programmées peuvent être supprimées.');
            }
            $suppression = $this->db->prepare(
                'UPDATE seance SET deleted_at = CURRENT_TIMESTAMP
                 WHERE id_seance = :id_seance AND deleted_at IS NULL'
            );
            $suppression->execute(['id_seance' => $idSeance]);

            if ($suppression->rowCount() !== 1) {
                throw new DomainException('La séance n’a pas pu être déplacée dans la corbeille.');
            }

            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function listerSupprimees(): array
    {
        return $this->db->query(
            "SELECT s.id_seance, f.titre, s.date_heure_debut, s.deleted_at,
                    EXISTS (SELECT 1 FROM billet b WHERE b.id_seance = s.id_seance) AS a_billets
             FROM seance s
             INNER JOIN film f ON f.id_film = s.id_film
             WHERE s.deleted_at IS NOT NULL
             ORDER BY s.deleted_at DESC, s.id_seance DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function restaurer(int $idSeance): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT s.id_film, s.id_salle, s.date_heure_debut,
                        COALESCE((
                            SELECT ss.nom_statut
                            FROM historique_statut_seance hss
                            INNER JOIN statut_seance ss ON ss.id_statut = hss.id_statut
                            WHERE hss.id_seance = s.id_seance
                            ORDER BY hss.date_modification DESC, hss.id_historique DESC
                            LIMIT 1
                        ), 'INCONNU') AS statut
                 FROM seance s
                 WHERE s.id_seance = :id AND s.deleted_at IS NOT NULL"
            );
            $stmt->execute(['id' => $idSeance]);
            $seance = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($seance === false || $seance['statut'] !== 'PROGRAMMEE') {
                throw new DomainException('Seule une séance future programmée peut être restaurée.');
            }

            $dateDebut = new DateTimeImmutable($seance['date_heure_debut']);
            if ($dateDebut <= new DateTimeImmutable()) {
                throw new DomainException('Cette séance est passée et ne peut pas être restaurée.');
            }
            $this->verifierDisponibilite(
                (int) $seance['id_film'],
                (int) $seance['id_salle'],
                $dateDebut,
                $idSeance
            );

            $restore = $this->db->prepare(
                'UPDATE seance SET deleted_at = NULL
                 WHERE id_seance = :id AND deleted_at IS NOT NULL'
            );
            $restore->execute(['id' => $idSeance]);
            if ($restore->rowCount() !== 1) {
                throw new DomainException('La séance n’a pas pu être restaurée.');
            }
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function supprimerDefinitivement(int $idSeance): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT deleted_at FROM seance WHERE id_seance = :id'
            );
            $stmt->execute(['id' => $idSeance]);
            $seance = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($seance === false || $seance['deleted_at'] === null) {
                throw new DomainException('Cette séance n’est pas dans la corbeille.');
            }

            $billets = $this->db->prepare('SELECT COUNT(*) FROM billet WHERE id_seance = :id');
            $billets->execute(['id' => $idSeance]);
            if ((int) $billets->fetchColumn() > 0) {
                throw new DomainException('Cette séance possède des billets liés. Sa suppression définitive est bloquée.');
            }

            $annulations = $this->db->prepare('DELETE FROM annulation_seance WHERE id_seance = :id');
            $annulations->execute(['id' => $idSeance]);
            $historique = $this->db->prepare('DELETE FROM historique_statut_seance WHERE id_seance = :id');
            $historique->execute(['id' => $idSeance]);
            $delete = $this->db->prepare(
                'DELETE FROM seance WHERE id_seance = :id AND deleted_at IS NOT NULL'
            );
            $delete->execute(['id' => $idSeance]);
            if ($delete->rowCount() !== 1) {
                throw new DomainException('La séance n’a pas pu être supprimée définitivement.');
            }
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function verifierDisponibilite(
        int $idFilm,
        int $idSalle,
        DateTimeImmutable $dateDebut,
        ?int $idSeanceIgnoree = null
    ): array {
        $filmStmt = $this->db->prepare(
            "SELECT duree
             FROM film
             WHERE id_film = :id_film
               AND deleted_at IS NULL
               AND (date_expiration IS NULL OR date_expiration >= date(:date_debut))"
        );
        $filmStmt->execute([
            'id_film' => $idFilm,
            'date_debut' => $dateDebut->format('Y-m-d'),
        ]);
        $film = $filmStmt->fetch(PDO::FETCH_ASSOC);
        if ($film === false) {
            throw new DomainException('Le film sélectionné est introuvable ou ne sera plus disponible à cette date.');
        }

        $salleStmt = $this->db->prepare('SELECT 1 FROM salle WHERE id_salle = :id_salle');
        $salleStmt->execute(['id_salle' => $idSalle]);
        if ($salleStmt->fetchColumn() === false) {
            throw new DomainException('La salle sélectionnée est introuvable.');
        }

        $dateFin = $dateDebut->modify('+' . (int) $film['duree'] . ' minutes');
        $conflitStmt = $this->db->prepare(
            "SELECT 1
             FROM seance s
             INNER JOIN film f ON f.id_film = s.id_film
             WHERE s.id_salle = :id_salle
               AND s.deleted_at IS NULL
               AND f.deleted_at IS NULL
               AND (:id_seance IS NULL OR s.id_seance <> :id_seance)
               AND s.date_heure_debut < :date_fin
               AND datetime(s.date_heure_debut, printf('+%d minutes', f.duree)) > :date_debut
               AND COALESCE((
                   SELECT ss.nom_statut
                   FROM historique_statut_seance hss
                   INNER JOIN statut_seance ss ON ss.id_statut = hss.id_statut
                   WHERE hss.id_seance = s.id_seance
                   ORDER BY hss.date_modification DESC, hss.id_historique DESC
                   LIMIT 1
               ), 'PROGRAMMEE') <> 'ANNULEE'
             LIMIT 1"
        );
        $conflitStmt->execute([
            'id_salle' => $idSalle,
            'id_seance' => $idSeanceIgnoree,
            'date_debut' => $dateDebut->format('Y-m-d H:i:s'),
            'date_fin' => $dateFin->format('Y-m-d H:i:s'),
        ]);
        if ($conflitStmt->fetchColumn() !== false) {
            throw new DomainException('Cette salle a déjà une séance sur cet horaire.');
        }

        return $film;
    }


    public function getSeancesAVenir(?int $idFilm = null): array
    {
        $stmt = $this->db->prepare(self::SQL_SEANCES_A_VENIR);
        $stmt->execute(['id_film' => $idFilm]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getGenres(): array
    {
        $stmt = $this->db->query(
            'SELECT nom_genre
             FROM genre
             ORDER BY nom_genre COLLATE NOCASE'
        );

        return array_map(
            static fn (array $genre): string => (string) $genre['nom_genre'],
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    /**
     * Séances programmées à venir ayant cinq places restantes ou moins.
     */
public function listerPlacesBassesPourAdministration(): array
    {
        $filtrePlacesBasses = "AND ((SELECT COUNT(*) FROM siege sie WHERE sie.id_salle = s.id_salle)
                 - (SELECT COUNT(*) FROM billet b
                    JOIN reservation r ON r.id_reservation = b.id_reservation
                    WHERE b.id_seance = s.id_seance
                      AND COALESCE((
                          SELECT sr.nom_statut
                          FROM historique_statut_reservation h
                          JOIN statut_reservation sr ON sr.id_statut = h.id_statut
                          WHERE h.id_reservation = r.id_reservation
                          ORDER BY h.date_modification DESC, h.id_historique DESC LIMIT 1
                      ), 'EN_ATTENTE') <> 'ANNULEE')) <= 5";
        $stmt = $this->db->query(
            "SELECT s.id_seance, s.id_film, s.id_salle, f.titre, sa.nom_salle, s.date_heure_debut,
                    (SELECT COUNT(*) FROM siege sie WHERE sie.id_salle = s.id_salle)
                    - (SELECT COUNT(*) FROM billet b
                       JOIN reservation r ON r.id_reservation = b.id_reservation
                       WHERE b.id_seance = s.id_seance
                         AND COALESCE((
                             SELECT sr.nom_statut
                             FROM historique_statut_reservation h
                             JOIN statut_reservation sr ON sr.id_statut = h.id_statut
                             WHERE h.id_reservation = r.id_reservation
                             ORDER BY h.date_modification DESC, h.id_historique DESC LIMIT 1
                         ), 'EN_ATTENTE') <> 'ANNULEE') AS places_disponibles,
                    EXISTS (
                        SELECT 1 FROM billet b WHERE b.id_seance = s.id_seance
                    ) AS a_billets,
                    COALESCE((
                        SELECT ss.nom_statut
                        FROM historique_statut_seance hss
                        INNER JOIN statut_seance ss ON ss.id_statut = hss.id_statut
                        WHERE hss.id_seance = s.id_seance
                        ORDER BY hss.date_modification DESC, hss.id_historique DESC
                        LIMIT 1
                    ), 'INCONNU') AS statut
             FROM seance s
             INNER JOIN film f ON f.id_film = s.id_film
             INNER JOIN salle sa ON sa.id_salle = s.id_salle
             WHERE s.deleted_at IS NULL
               AND s.date_heure_debut > datetime('now', 'localtime')
               AND (
                    SELECT ss.nom_statut
                    FROM historique_statut_seance hss
                    JOIN statut_seance ss ON ss.id_statut = hss.id_statut
                    WHERE hss.id_seance = s.id_seance
                    ORDER BY hss.date_modification DESC, hss.id_historique DESC
                    LIMIT 1
               ) = 'PROGRAMMEE'
               {$filtrePlacesBasses}
             ORDER BY datetime(s.date_heure_debut) DESC, s.id_seance DESC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
