<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\SeanceModel;
use app\models\FilmModel;
use DateTimeImmutable;
use flight\Engine;
use Flight;

final class SeanceController
{
    private SeanceModel $seanceModel;

    public function __construct(private Engine $app)
    {
        $this->seanceModel = new SeanceModel($this->app->db());
    }

    public function index(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Récupération des séances depuis le modèle
        $lignes = $this->seanceModel->getSeancesAVenir();

        // Regroupement des séances par film
        $films = $this->regrouperParFilm($lignes);
        $recherche = isset($_GET['q']) && is_string($_GET['q'])
            ? trim(mb_substr($_GET['q'], 0, 100))
            : '';
        $tri = isset($_GET['tri']) && is_string($_GET['tri']) ? $_GET['tri'] : 'titre';
        if (!in_array($tri, ['titre', 'seance'], true)) {
            $tri = 'titre';
        }

        if ($recherche !== '') {
            $films = array_values(array_filter(
                $films,
                static fn (array $film): bool =>
                    mb_stripos($film['titre'], $recherche) !== false
                    || mb_stripos((string) ($film['realisateur'] ?? ''), $recherche) !== false
            ));
        }

        $genres = $this->seanceModel->getGenres();
        $genreSelectionne = isset($_GET['genre']) && is_string($_GET['genre'])
            ? trim($_GET['genre'])
            : '';

        if (!in_array($genreSelectionne, $genres, true)) {
            $genreSelectionne = '';
        } elseif ($genreSelectionne !== '') {
            $films = array_values(array_filter(
                $films,
                static fn (array $film): bool => in_array($genreSelectionne, $film['genres'], true)
            ));
        }

        usort($films, static function (array $a, array $b) use ($tri): int {
            if ($tri === 'seance') {
                $dateA = $a['seances'][0]['date_heure_debut']?->getTimestamp() ?? PHP_INT_MAX;
                $dateB = $b['seances'][0]['date_heure_debut']?->getTimestamp() ?? PHP_INT_MAX;
                return $dateA <=> $dateB ?: strcasecmp($a['titre'], $b['titre']);
            }

            return strcasecmp($a['titre'], $b['titre']);
        });

        $utilisateur = $_SESSION['user'] ?? null;

        // Affichage de la page d'accueil
        $this->app->render('accueil', [
            'films'       => $films,
            'utilisateur' => $utilisateur,
            'titre'       => 'Cinéma en ligne',
            'genres'      => $genres,
            'genreSelectionne' => $genreSelectionne,
            'recherche' => $recherche,
            'tri' => $tri,
            'cspNonce' => $this->app->get('csp_nonce'),
        ]);
    }

    public function detailFilm(int $idFilm): void
    {
        $filmModel = new FilmModel($this->app->db());
        $film = $filmModel->trouverParId($idFilm);
        if (!$film) {
            Flight::halt(404, 'Film introuvable.');
            return;
        }

        $filmsAvecSeances = $this->regrouperParFilm($this->seanceModel->getSeancesAVenir($idFilm));
        $film['seances'] = $filmsAvecSeances[0]['seances'] ?? [];

        $this->app->render('films/detail', [
            'titre' => $film['titre'],
            'film' => $film,
            'cspNonce' => $this->app->get('csp_nonce'),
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
                    'genres'      => [],
                    'duree'       => (int) $ligne['duree'],
                    'affiche'     => $ligne['affiche'],
                    'seances'     => [],
                    'seance_ids'  => [],
                ];
            }

            if ($ligne['nom_genre'] !== null && !in_array($ligne['nom_genre'], $films[$id_film]['genres'], true)) {
                $films[$id_film]['genres'][] = (string) $ligne['nom_genre'];
            }

            $idSeance = (int) $ligne['id_seance'];
            if (isset($films[$id_film]['seance_ids'][$idSeance])) {
                continue;
            }
            $films[$id_film]['seance_ids'][$idSeance] = true;

            $dateBrute = (string) ($ligne['date_heure_debut'] ?? '');

            $dateDebut = $dateBrute !== ''
                ? new DateTimeImmutable($dateBrute)
                : null;

            $films[$id_film]['seances'][] = [
                'id_seance'          => $idSeance,
                'date_heure_debut'   => $dateDebut,
                'nom_salle'          => $ligne['nom_salle'],
                'places_disponibles' => max(0, (int) $ligne['places_disponibles']),
            ];
        }

        foreach ($films as &$film) {
            unset($film['seance_ids']);
        }
        unset($film);

        return array_values($films);
    }
}