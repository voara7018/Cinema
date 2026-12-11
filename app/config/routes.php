<?php
use app\controllers\AuthController;
use app\controllers\CompteController;
use app\controllers\PasswordResetController;
use app\controllers\ReservationController;
use app\controllers\SeanceController;
use app\controllers\VerificationEmailController;
use app\controllers\admin\AuthController as AdminAuthController;
use app\controllers\admin\ClientController as AdminClientController;
use app\controllers\admin\CorbeilleController;
use app\controllers\admin\DashboardController;
use app\controllers\admin\FilmController as AdminFilmController;
use app\controllers\admin\JournalController;
use app\controllers\admin\ReservationController as AdminReservationController;
use app\controllers\admin\SeanceController as AdminSeanceController;
use app\middlewares\AdminMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\VisiteurMiddleware;
use flight\net\Router;

        // fil ariane 



/** @var Router $router */
$router->group('', function (Router $router) {
    $router->group('', function () {
        Flight::route('GET /', function () {
            (new SeanceController(Flight::app()))->index();
        });

        Flight::route('GET /inscription', [AuthController::class, 'inscriptionForm']);
        Flight::route('POST /inscription', [AuthController::class, 'inscription']);
        Flight::route('GET /connexion', [AuthController::class, 'connexionForm']);
        Flight::route('POST /connexion', [AuthController::class, 'connexion']);
        Flight::route('GET /verification-email', [VerificationEmailController::class, 'formulaire']);
        Flight::route('POST /verification-email', [VerificationEmailController::class, 'renvoyer']);
        Flight::route('GET /verification-email/confirmer', [VerificationEmailController::class, 'confirmer']);
        Flight::route('POST /compte/renvoyer-verification-email', [VerificationEmailController::class, 'renvoyerDepuisCompte']);
        Flight::route('POST /deconnexion', [AuthController::class, 'deconnexion']);
        Flight::route('GET /compte', [CompteController::class, 'index']);
        Flight::route('POST /compte/modifier', [CompteController::class, 'modifier']);
        Flight::route('POST /compte/mot-de-passe', [CompteController::class, 'changerMotDePasse']);
        Flight::route('POST /compte/preferences', [CompteController::class, 'enregistrerPreferences']);
        Flight::route('GET /mot-de-passe-oublie', [PasswordResetController::class, 'formulaireDemande']);
        Flight::route('POST /mot-de-passe-oublie', [PasswordResetController::class, 'demander']);
        Flight::route('GET /reinitialiser-mot-de-passe', [PasswordResetController::class, 'formulaireReinitialisation']);
        Flight::route('POST /reinitialiser-mot-de-passe', [PasswordResetController::class, 'reinitialiser']);
        Flight::route('GET /films/@id:[0-9]+', function (int $id) {
            (new SeanceController(Flight::app()))->detailFilm($id);
        });

        Flight::route('GET /seances/@id:[0-9]+/reserver', function (int $id) {
            (new ReservationController(Flight::app()))->formulaire($id);
        });
        Flight::route('POST /seances/@id:[0-9]+/reserver', function (int $id) {
            (new ReservationController(Flight::app()))->reserver($id);
        });
        Flight::route('GET /reservations', function () {
            (new ReservationController(Flight::app()))->historique();
        });
        Flight::route('POST /reservations/@id:[0-9]+/annuler', function (int $id) {
            (new ReservationController(Flight::app()))->annuler($id);
        });
        Flight::route('GET /reservations/@id:[0-9]+/ticket', function (int $id) {
            (new ReservationController(Flight::app()))->telechargerTicket($id);
        });
        Flight::route('GET /reservations/@id:[0-9]+', function (int $id) {
            (new ReservationController(Flight::app()))->confirmation($id);
        });
    }, [VisiteurMiddleware::class]);

    Flight::route('GET /admin/connexion', [AdminAuthController::class, 'connexionForm']);
    Flight::route('POST /admin/connexion', [AdminAuthController::class, 'connexion']);

    $router->group('/admin', function () {
        Flight::route('GET /', [DashboardController::class, 'index']);
        Flight::route('GET /clients', [AdminClientController::class, 'index']);
        Flight::route('GET /clients/ajouter', [AdminClientController::class, 'ajouterForm']);
        Flight::route('POST /clients/ajouter', [AdminClientController::class, 'ajouter']);
        Flight::route('GET /clients/@id:[0-9]+', [AdminClientController::class, 'detail']);
        Flight::route('GET /clients/@id:[0-9]+/modifier', [AdminClientController::class, 'modifierForm']);
        Flight::route('POST /clients/@id:[0-9]+/modifier', [AdminClientController::class, 'modifier']);
        Flight::route('POST /clients/@id:[0-9]+/statut', [AdminClientController::class, 'statut']);
        Flight::route('POST /clients/@id:[0-9]+/supprimer', [AdminClientController::class, 'supprimer']);
        Flight::route('POST /clients/@id:[0-9]+/restaurer', [AdminClientController::class, 'restaurer']);
        Flight::route('POST /clients/@id:[0-9]+/purger', [AdminClientController::class, 'supprimerDefinitivement']);

        Flight::route('GET /films', [AdminFilmController::class, 'index']);
        Flight::route('GET /films/ajouter', [AdminFilmController::class, 'ajouterForm']);
        Flight::route('POST /films/ajouter', [AdminFilmController::class, 'ajouter']);
        Flight::route('GET /films/@id:[0-9]+/modifier', [AdminFilmController::class, 'modifierForm']);
        Flight::route('POST /films/@id:[0-9]+/modifier', [AdminFilmController::class, 'modifier']);
        Flight::route('POST /films/@id:[0-9]+/supprimer', [AdminFilmController::class, 'supprimer']);
        Flight::route('POST /films/@id:[0-9]+/restaurer', [AdminFilmController::class, 'restaurer']);
        Flight::route('POST /films/@id:[0-9]+/purger', [AdminFilmController::class, 'supprimerDefinitivement']);
        Flight::route('GET /seances', [AdminSeanceController::class, 'index']);
        Flight::route('POST /seances', [AdminSeanceController::class, 'ajouter']);
        Flight::route('GET /seances/@id:[0-9]+/modifier', [AdminSeanceController::class, 'modifierForm']);
        Flight::route('POST /seances/@id:[0-9]+/modifier', [AdminSeanceController::class, 'modifier']);
        Flight::route('POST /seances/@id:[0-9]+/supprimer', [AdminSeanceController::class, 'supprimer']);
        Flight::route('POST /seances/@id:[0-9]+/restaurer', [AdminSeanceController::class, 'restaurer']);
        Flight::route('POST /seances/@id:[0-9]+/purger', [AdminSeanceController::class, 'supprimerDefinitivement']);
        Flight::route('GET /corbeille', [CorbeilleController::class, 'index']);
        Flight::route('GET /journal', [JournalController::class, 'index']);
        Flight::route('GET /reservations', [AdminReservationController::class, 'index']);
        Flight::route('GET /reservations/@id:[0-9]+', [AdminReservationController::class, 'detail']);
        Flight::route('POST /reservations/@id:[0-9]+/annuler', [AdminReservationController::class, 'annuler']);
        Flight::route('POST /deconnexion', [AdminAuthController::class, 'deconnexion']);




    }, [AdminMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);
