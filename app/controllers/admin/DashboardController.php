<?php
namespace app\controllers\admin;

use Flight;

final class DashboardController
{
    public static function index(): void
    {
        Flight::render('admin/dashboard', ['titre' => 'Administration']);
    }
}
