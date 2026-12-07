<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class Test extends Controller
{
    public function index()
    {
        $db = \Config\Database::connect('default');
        
        // Récupérer les données de la table test
        $query = $db->query('SELECT * FROM test');
        $data = $query->getResultArray();

        return view('test_view', ['data' => $data]);
    }
}
