<?php
use app\controllers\AuthController;
use app\controllers\ClientController;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\EmployeMiddleware;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */
/** @var Engine $app */

$router->group('', function (Router $router) {
    $router->get('/', function () {
        Flight::render('accueil', ['titre' => 'Cinéma en ligne']);
    });

    $router->get('/inscription', [AuthController::class, 'inscriptionForm']);
    $router->post('/inscription', [AuthController::class, 'inscription']);
    
    // Espace visiteurs
    $router->get('/connexion', [AuthController::class, 'connexionForm']);
    $router->post('/connexion', [AuthController::class, 'connexion']);
    Flight::route('GET /mdp_oublie', ['app\controllers\AuthController', 'motDePasseOublieForm']);
    Flight::route('POST /mdp_oublie', ['app\controllers\AuthController', 'motDePasseOublie']);

    // Espace gestionnaire 
    $router->get('/gestionnaire/connexion', [AuthController::class, 'gestionnaireForm']);
    $router->post('/gestionnaire/connexion', [AuthController::class, 'connexionGestionnaire']);
    $router->post('/deconnexion', [AuthController::class, 'deconnexion']);

    $router->group('/backoffice', function (Router $router) {
        $router->get('/clients', [ClientController::class, 'index']);
        $router->get('/clients/ajouter', [ClientController::class, 'ajouterForm']);
        $router->post('/clients/ajouter', [ClientController::class, 'ajouter']);
        $router->get('/clients/@id:[0-9]+', [ClientController::class, 'detail']);
        $router->get('/clients/@id:[0-9]+/modifier', [ClientController::class, 'modifierForm']);
        $router->post('/clients/@id:[0-9]+/modifier', [ClientController::class, 'modifier']);
        $router->post('/clients/@id:[0-9]+/statut', [ClientController::class, 'statut']);
    }, [EmployeMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);
