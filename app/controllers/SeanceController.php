<?php
declare(strict_types=1);

namespace app\controllers;

use DateTimeImmutable;
use flight\Engine;
use PDO;

final class SeanceController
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
    INNER JOIN statut_seance ss          ON ss.id_statut  = dss.id_statut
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
    INNER JOIN seances_programmees sp        ON sp.id_seance = b.id_seance
    LEFT JOIN dernier_statut_reservation dsr ON dsr.id_reservation = b.id_reservation
    LEFT JOIN statut_reservation sr          ON sr.id_statut = dsr.id_statut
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
       f.genre,
       f.duree,
       f.affiche,
       sp.id_seance,
       sp.date_heure_debut,
       sa.nom_salle,
       MAX(COALESCE(cs.capacite, 0) - COALESCE(po.nb_occupees, 0), 0) AS places_disponibles
FROM film f
INNER JOIN seances_programmees sp ON sp.id_film  = f.id_film
INNER JOIN salle sa               ON sa.id_salle = sp.id_salle
LEFT JOIN capacite_salle cs       ON cs.id_salle = sp.id_salle
LEFT JOIN places_occupees po      ON po.id_seance = sp.id_seance
WHERE f.date_expiration IS NULL
   OR f.date_expiration >= date('now', 'localtime')
ORDER BY f.titre, sp.date_heure_debut
SQL;

    public function __construct(private Engine $app)
    {
    }

    public function index(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $stmt = $this->app->db()->prepare(self::SQL_SEANCES_A_VENIR);
        $stmt->execute();
        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $films = $this->regrouperParFilm($lignes);
        $recherche = isset($_GET['q']) && is_string($_GET['q'])
            ? trim(mb_substr($_GET['q'], 0, 100))
            : '';
        $genre = isset($_GET['genre']) && is_string($_GET['genre'])
            ? trim($_GET['genre'])
            : '';
        $tri = isset($_GET['tri']) && in_array($_GET['tri'], ['titre', 'seance'], true)
            ? $_GET['tri']
            : 'titre';

        $genres = array_values(array_unique(array_filter(array_map(
            static fn (array $film): string => trim((string) ($film['genre'] ?? '')),
            $films
        ))));
        sort($genres, SORT_NATURAL | SORT_FLAG_CASE);

        $films = array_values(array_filter($films, static function (array $film) use ($recherche, $genre): bool {
            $correspondAuTitre = $recherche === ''
                || mb_stripos((string) $film['titre'], $recherche) !== false;
            $correspondAuGenre = $genre === '' || (string) $film['genre'] === $genre;

            return $correspondAuTitre && $correspondAuGenre;
        }));

        usort($films, static function (array $a, array $b) use ($tri): int {
            if ($tri === 'seance') {
                $dateA = $a['seances'][0]['date_heure_debut'] ?? null;
                $dateB = $b['seances'][0]['date_heure_debut'] ?? null;
                $comparaison = $dateA <=> $dateB;
                if ($comparaison !== 0) {
                    return $comparaison;
                }
            }

            return strcasecmp((string) $a['titre'], (string) $b['titre']);
        });

        $utilisateur = $_SESSION['user'] ?? null;

        $this->app->render('accueil', [
            'films' => $films,
            'genres' => $genres,
            'recherche' => $recherche,
            'genreSelectionne' => $genre,
            'tri' => $tri,
            'utilisateur' => $utilisateur,
            'titre' => 'Cinéma en ligne',
        ]);
    }

    /**
     * Regroupe les lignes SQL (une par séance) en un tableau par film.
     *
     * @param array<int, array<string, mixed>> $lignes
     * @return array<int, array<string, mixed>>
     */
    private function regrouperParFilm(array $lignes): array
    {
        $films = [];

        foreach ($lignes as $ligne) {
            $id_film = (int) $ligne['id_film'];

            if (!isset($films[$id_film])) {
                $films[$id_film] = [
                    'id_film'     => $id_film,
                    'titre'       => $ligne['titre'],
                    'description' => $ligne['description'],
                    'realisateur' => $ligne['realisateur'],
                    'genre'       => $ligne['genre'],
                    'duree'       => (int) $ligne['duree'],
                    'affiche'     => $ligne['affiche'],
                    'seances'     => [],
                ];
            }

            $dateBrute = (string) ($ligne['date_heure_debut'] ?? '');
            $dateDebut = $dateBrute !== '' ? new DateTimeImmutable($dateBrute) : null;

            $films[$id_film]['seances'][] = [
                'id_seance'          => (int) $ligne['id_seance'],
                'date_heure_debut'   => $dateDebut,
                'nom_salle'          => $ligne['nom_salle'],
                'places_disponibles' => max(0, (int) $ligne['places_disponibles']),
            ];
        }

        return array_values($films);
    }
}