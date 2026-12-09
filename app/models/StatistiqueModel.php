<?php
declare(strict_types=1);

namespace app\models;

use DateInterval;
use DateTimeImmutable;
use PDO;

/**
 * Statistiques du tableau de bord.
 *
 * Règles (identiques à celles des listes de réservations) :
 * - une commande = une réservation ;
 * - son statut = son dernier statut dans l'historique (absent = EN_ATTENTE) ;
 * - son montant = somme des billets, au prix snapshot si la colonne existe, sinon au tarif actuel ;
 * - le chiffre d'affaires exclut les commandes ANNULEE.
 */
final class StatistiqueModel
{
    // Au-delà de cette durée, le graphique passe du jour au mois.
    private const JOURS_MAX_EN_DETAIL = 62;

    // Dernier statut de chaque réservation (même logique que ReservationModel).
    private const SQL_DERNIERS_STATUTS = <<<'SQL'
WITH derniers_statuts AS (
    SELECT id_reservation, nom_statut
    FROM (
        SELECT h.id_reservation,
               sr.nom_statut,
               ROW_NUMBER() OVER (
                   PARTITION BY h.id_reservation
                   ORDER BY h.date_modification DESC, h.id_historique DESC
               ) AS rang
        FROM historique_statut_reservation h
        INNER JOIN statut_reservation sr ON sr.id_statut = h.id_statut
    )
    WHERE rang = 1
)
SQL;

    private string $expressionPrix;

    public function __construct(private PDO $db)
    {
        $colonnes = array_column(
            $this->db->query('PRAGMA table_info(billet)')->fetchAll(PDO::FETCH_ASSOC),
            'name'
        );
        $this->expressionPrix = in_array('prix_unitaire', $colonnes, true)
            ? 'COALESCE(b.prix_unitaire, t.prix)'
            : 't.prix';
    }

    /**
     * Nombre de commandes du jour (hors annulées).
     */
    public function commandesDuJour(): int
    {
        $stmt = $this->db->query(self::SQL_DERNIERS_STATUTS . "
            SELECT COUNT(*)
            FROM reservation r
            LEFT JOIN derniers_statuts ds ON ds.id_reservation = r.id_reservation
            WHERE date(r.date_reservation) = date('now')
              AND COALESCE(ds.nom_statut, 'EN_ATTENTE') <> 'ANNULEE'");

        return (int) $stmt->fetchColumn();
    }

    /**
     * Nombre de commandes dont le statut actuel est EN_ATTENTE (toutes dates confondues).
     */
    public function commandesEnAttente(): int
    {
        $stmt = $this->db->query(self::SQL_DERNIERS_STATUTS . "
            SELECT COUNT(*)
            FROM reservation r
            LEFT JOIN derniers_statuts ds ON ds.id_reservation = r.id_reservation
            WHERE COALESCE(ds.nom_statut, 'EN_ATTENTE') = 'EN_ATTENTE'");

        return (int) $stmt->fetchColumn();
    }

    /**
     * Bilan d'une période (bornes incluses, format Y-m-d).
     *
     * @return array{
     *     chiffre_affaires: float,
     *     commandes: int,
     *     serie: array{granularite: string, points: array<int, array{libelle: string, valeur: float}>}
     * }
     */
    public function bilanPeriode(string $debut, string $fin): array
    {
        $stmt = $this->db->prepare(self::SQL_DERNIERS_STATUTS . "
            SELECT date(r.date_reservation) AS jour,
                   COUNT(DISTINCT r.id_reservation) AS commandes,
                   COALESCE(SUM({$this->expressionPrix}), 0) AS chiffre_affaires
            FROM reservation r
            LEFT JOIN derniers_statuts ds ON ds.id_reservation = r.id_reservation
            LEFT JOIN billet b ON b.id_reservation = r.id_reservation
            LEFT JOIN tarif t ON t.id_tarif = b.id_tarif
            WHERE date(r.date_reservation) BETWEEN :debut AND :fin
              AND COALESCE(ds.nom_statut, 'EN_ATTENTE') <> 'ANNULEE'
            GROUP BY jour
            ORDER BY jour");
        $stmt->execute(['debut' => $debut, 'fin' => $fin]);

        $parJour = [];
        $totalCa = 0.0;
        $totalCommandes = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $parJour[$ligne['jour']] = (float) $ligne['chiffre_affaires'];
            $totalCa += (float) $ligne['chiffre_affaires'];
            $totalCommandes += (int) $ligne['commandes'];
        }

        return [
            'chiffre_affaires' => $totalCa,
            'commandes' => $totalCommandes,
            'serie' => $this->construireSerie($parJour, $debut, $fin),
        ];
    }

    /**
     * Transforme les totaux par jour en points de graphique, sans trous :
     * un jour sans vente vaut 0. Au-delà de JOURS_MAX_EN_DETAIL jours, on regroupe par mois.
     *
     * @param array<string, float> $parJour
     * @return array{granularite: string, points: array<int, array{libelle: string, valeur: float}>}
     */
    private function construireSerie(array $parJour, string $debut, string $fin): array
    {
        $dateDebut = new DateTimeImmutable($debut);
        $dateFin = new DateTimeImmutable($fin);
        $nombreJours = (int) $dateDebut->diff($dateFin)->days + 1;

        if ($nombreJours <= self::JOURS_MAX_EN_DETAIL) {
            $points = [];
            for ($jour = $dateDebut; $jour <= $dateFin; $jour = $jour->add(new DateInterval('P1D'))) {
                $cle = $jour->format('Y-m-d');
                $points[] = [
                    'libelle' => $jour->format('d/m'),
                    'valeur' => $parJour[$cle] ?? 0.0,
                ];
            }

            return ['granularite' => 'jour', 'points' => $points];
        }

        $points = [];
        $mois = new DateTimeImmutable($dateDebut->format('Y-m-01'));
        while ($mois <= $dateFin) {
            $valeur = 0.0;
            foreach ($parJour as $jour => $montant) {
                if (substr($jour, 0, 7) === $mois->format('Y-m')) {
                    $valeur += $montant;
                }
            }
            $points[] = ['libelle' => $mois->format('m/Y'), 'valeur' => $valeur];
            $mois = $mois->add(new DateInterval('P1M'));
        }

        return ['granularite' => 'mois', 'points' => $points];
    }
}
