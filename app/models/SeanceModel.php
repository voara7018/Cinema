<?php
declare(strict_types=1);

namespace app\models;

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
WHERE f.date_expiration IS NULL
   OR f.date_expiration >= date('now', 'localtime')
ORDER BY f.titre, sp.date_heure_debut
SQL;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Récupère toutes les séances à venir et leurs informations.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSeancesAVenir(): array
    {
        $stmt = $this->db->prepare(self::SQL_SEANCES_A_VENIR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int, string>
     */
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
}