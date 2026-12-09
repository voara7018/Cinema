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
        Flight::render('admin/corbeille/index', [
            'titre' => 'Corbeille',
            'films' => (new FilmModel($db))->listerSupprimes(),
            'seances' => (new SeanceModel($db))->listerSupprimees(),
            'clients' => (new UtilisateurModel($db))->listerClientsSupprimes(),
        ]);
    }
}
