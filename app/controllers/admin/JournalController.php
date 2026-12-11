<?php
declare(strict_types=1);

namespace app\controllers\admin;

use app\models\JournalActionModel;
use Flight;

final class JournalController
{
    public function index(): void
    {
        Flight::render('admin/journal/index', [
            'titre' => 'Journal des actions',
            'actions' => (new JournalActionModel(Flight::db()))->lister(),
        ]);
    }
}
