<?php
use app\controllers\AuthController;
use app\controllers\ClientController;
use app\controllers\FilmController;
use app\controllers\ReservationController;
use app\controllers\SeanceController;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\EmployeMiddleware;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */

$router->group('', function (Router $router) {


    Flight::route('GET /', function () {
    (new SeanceController(Flight::app()))->index();
});

    Flight::route('GET /inscription', [AuthController::class, 'inscriptionForm']);
    Flight::route('POST /inscription', [AuthController::class, 'inscription']);

    // Espace visiteurs
    Flight::route('GET /connexion', [AuthController::class, 'connexionForm']);
    Flight::route('POST /connexion', [AuthController::class, 'connexion']);

    // Espace gestionnaire
    Flight::route('GET /gestionnaire/connexion', [AuthController::class, 'gestionnaireForm']);
    Flight::route('POST /gestionnaire/connexion', [AuthController::class, 'connexionGestionnaire']);
    Flight::route('POST /deconnexion', [AuthController::class, 'deconnexion']);

    Flight::route('GET /seances/@id:[0-9]+/reserver', function (int $id) {
        (new ReservationController(Flight::app()))->formulaire($id);
    });
    Flight::route('POST /seances/@id:[0-9]+/reserver', function (int $id) {
        (new ReservationController(Flight::app()))->reserver($id);
    });
    Flight::route('GET /reservations', function () {
        (new ReservationController(Flight::app()))->historique();
    });
    Flight::route('GET /reservations/@id:[0-9]+/ticket.pdf', function (int $id) {
        (new ReservationController(Flight::app()))->telechargerTicket($id);
    });
    Flight::route('GET /reservations/@id:[0-9]+', function (int $id) {
        (new ReservationController(Flight::app()))->confirmation($id);
    });

    $router->group('/backoffice', function (Router $router) {
        Flight::route('GET /films', [FilmController::class, 'index']);
        Flight::route('GET /films/ajouter', [FilmController::class, 'ajouterForm']);
        Flight::route('POST /films/ajouter', [FilmController::class, 'ajouter']);
        Flight::route('GET /films/@id:[0-9]+/modifier', [FilmController::class, 'modifierForm']);
        Flight::route('POST /films/@id:[0-9]+/modifier', [FilmController::class, 'modifier']);
        Flight::route('POST /films/@id:[0-9]+/supprimer', [FilmController::class, 'supprimer']);
        Flight::route('GET /clients', [ClientController::class, 'index']);
        Flight::route('GET /clients/ajouter', [ClientController::class, 'ajouterForm']);
        Flight::route('POST /clients/ajouter', [ClientController::class, 'ajouter']);
        Flight::route('GET /clients/@id:[0-9]+', [ClientController::class, 'detail']);
        Flight::route('GET /clients/@id:[0-9]+/modifier', [ClientController::class, 'modifierForm']);
        Flight::route('POST /clients/@id:[0-9]+/modifier', [ClientController::class, 'modifier']);
        Flight::route('POST /clients/@id:[0-9]+/statut', [ClientController::class, 'statut']);
    }, [EmployeMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);