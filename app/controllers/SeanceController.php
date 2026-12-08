<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\SeanceModel;
use DateTimeImmutable;
use flight\Engine;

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

        $utilisateur = $_SESSION['user'] ?? null;

        // Affichage de la page d'accueil
        $this->app->render('accueil', [
            'films'       => $films,
            'utilisateur' => $utilisateur,
            'titre'       => 'Cinéma en ligne'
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

            $dateDebut = $dateBrute !== ''
                ? new DateTimeImmutable($dateBrute)
                : null;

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