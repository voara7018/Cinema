<?php
use app\controllers\AuthController;
use app\controllers\ClientController;
use app\controllers\ReservationController;
use app\controllers\SeanceController;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\EmployeMiddleware;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */

$router->group('', function (Router $router) {


    $router->get('/', function () {
    (new SeanceController(Flight::app()))->index();
});

    $router->get('/inscription', [AuthController::class, 'inscriptionForm']);
    $router->post('/inscription', [AuthController::class, 'inscription']);

    // Espace visiteurs
    $router->get('/connexion', [AuthController::class, 'connexionForm']);
    $router->post('/connexion', [AuthController::class, 'connexion']);

    // Espace gestionnaire
    $router->get('/gestionnaire/connexion', [AuthController::class, 'gestionnaireForm']);
    $router->post('/gestionnaire/connexion', [AuthController::class, 'connexionGestionnaire']);
    $router->post('/deconnexion', [AuthController::class, 'deconnexion']);

    $router->get('/seances/@id:[0-9]+/reserver', function (int $id) {
        (new ReservationController(Flight::app()))->formulaire($id);
    });
    $router->post('/seances/@id:[0-9]+/reserver', function (int $id) {
        (new ReservationController(Flight::app()))->reserver($id);
    });
    $router->get('/reservations/@id:[0-9]+', function (int $id) {
        (new ReservationController(Flight::app()))->confirmation($id);
    });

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