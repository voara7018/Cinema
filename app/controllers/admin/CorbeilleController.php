<?php
declare(strict_types=1);

namespace app\controllers\admin;

use app\models\FilmModel;
use app\models\SeanceModel;
use app\models\UtilisateurModel;
use Flight;

final class CorbeilleController
{
    public function index(): void
    {
        $db = Flight::db();
        $filmsModel = new FilmModel($db);
        $filmsParPage = 3;
        $totalFilms = $filmsModel->compterSupprimes();
        $pagesFilms = max(1, (int) ceil($totalFilms / $filmsParPage));
        $pageFilms = max(1, (int) ($_GET['films_page'] ?? 1));
        $pageFilms = min($pageFilms, $pagesFilms);

        Flight::render('admin/corbeille/index', [
            'titre' => 'Corbeille',
            'films' => $filmsModel->listerSupprimes($filmsParPage, ($pageFilms - 1) * $filmsParPage),
            'pageFilms' => $pageFilms,
            'pagesFilms' => $pagesFilms,
            'totalFilms' => $totalFilms,
            'seances' => (new SeanceModel($db))->listerSupprimees(),
            'clients' => (new UtilisateurModel($db))->listerClientsSupprimes(),
        ]);
    }
}
