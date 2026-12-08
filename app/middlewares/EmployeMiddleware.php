<?php
namespace app\middlewares;

use flight\Engine;
use Flight;

class EmployeMiddleware
{
    public function __construct(private Engine $app) {}

    public function before(array $params): bool|null
    {
        if (empty($_SESSION['user'])) {
            flash('danger', 'Connecte-toi pour accéder au backoffice.');
            Flight::redirect('/gestionnaire/connexion');
            return false;
        }
        if ((int) $_SESSION['user']['role'] !== 2) {
            Flight::halt(403, 'Accès interdit.');
            return false;
        }
        return null;
    }
}
