<?php
namespace app\middlewares;

use Flight;

class VisiteurMiddleware
{
    public function before(array $params): bool|null
    {
        if (isset($_SESSION['user']) && (int) ($_SESSION['user']['role'] ?? 0) !== 1) {
            Flight::redirect('/admin/');
            return false;
        }

        return null;
    }
}
