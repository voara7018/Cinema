<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\ReservationModel;
use app\utils\TicketPdf;
use DomainException;
use flight\Engine;
use Flight;
use PDOException;

final class ReservationController
{
    private ReservationModel $reservations;

    public function __construct(private Engine $app)
    {
        $this->reservations = new ReservationModel($this->app->db());
    }

    private function verifierClient(): bool
    {
        if (empty($_SESSION['user'])) {
            flash('danger', 'Connecte-toi avec un compte client pour réserver une séance.');
            Flight::redirect('/connexion');
            return false;
        }

        if ((int) $_SESSION['user']['role'] !== 1) {
            Flight::halt(403, 'La réservation est réservée aux comptes clients.');
            return false;
        }

        return true;
    }

    public function formulaire(int $idSeance): void
    {
        if (!$this->verifierClient()) {
            return;
        }

        try {
            $donnees = $this->reservations->donneesFormulaire($idSeance);
        } catch (DomainException $exception) {
            Flight::halt(404, $exception->getMessage());
            return;
        }

        $this->app->render('reservations/formulaire', [
            'titre' => 'Réserver une séance',
            'donnees' => $donnees,
            'erreurs' => [],
            'quantites' => [],
            'siegesChoisis' => [],
            'cspNonce' => $this->app->get('csp_nonce'),
        ]);
    }

    public function reserver(int $idSeance): void
    {
        if (!$this->verifierClient()) {
            return;
        }

        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/seances/' . $idSeance . '/reserver');
            return;
        }

        $quantites = $_POST['quantites'] ?? [];
        $siegesChoisis = $_POST['sieges'] ?? [];
        $erreurs = [];

        if (!is_array($quantites) || !is_array($siegesChoisis)) {
            $erreurs[] = 'Les données du formulaire sont invalides.';
            $quantites = [];
            $siegesChoisis = [];
        } else {
            $quantites = array_filter($quantites, 'is_scalar');
            $siegesChoisis = array_values(array_filter($siegesChoisis, 'is_scalar'));
            try {
                $idReservation = $this->reservations->creerReservation(
                    (int) $_SESSION['user']['id'],
                    $idSeance,
                    $quantites,
                    $siegesChoisis
                );
                Flight::redirect('/reservations/' . $idReservation);
                return;
            } catch (DomainException $exception) {
                $erreurs[] = $exception->getMessage();
            } catch (PDOException $exception) {
                error_log('Échec de création de réservation : ' . $exception->getMessage());
                $erreurs[] = 'La réservation n’a pas pu être enregistrée. Actualise la page et réessaie.';
            }
        }

        try {
            $donnees = $this->reservations->donneesFormulaire($idSeance);
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
            Flight::redirect('/');
            return;
        }

        $this->app->render('reservations/formulaire', [
            'titre' => 'Réserver une séance',
            'donnees' => $donnees,
            'erreurs' => $erreurs,
            'quantites' => $quantites,
            'siegesChoisis' => $siegesChoisis,
            'cspNonce' => $this->app->get('csp_nonce'),
        ]);
    }

    public function confirmation(int $idReservation): void
    {
        if (!$this->verifierClient()) {
            return;
        }

        $confirmation = $this->reservations->trouverConfirmation(
            $idReservation,
            (int) $_SESSION['user']['id']
        );
        if (!$confirmation) {
            Flight::halt(404, 'Réservation introuvable.');
            return;
        }

        $this->app->render('reservations/confirmation', [
            'titre' => 'Confirmation de réservation',
            'confirmation' => $confirmation,
            'cspNonce' => $this->app->get('csp_nonce'),
        ]);
    }

    public function telechargerTicket(int $idReservation): void
    {
        if (!$this->verifierClient()) {
            return;
        }

        $confirmation = $this->reservations->trouverConfirmation(
            $idReservation,
            (int) $_SESSION['user']['id']
        );
        if (!$confirmation) {
            Flight::halt(404, 'Réservation introuvable.');
            return;
        }

        $pdf = TicketPdf::generer($confirmation);
        $response = $this->app->response();
        $response->status(200);
        $response->header('Content-Type', 'application/pdf');
        $response->header('Content-Disposition', 'attachment; filename="ticket-reservation-' . $idReservation . '.pdf"');
        $response->header('Content-Length', (string) strlen($pdf));
        $response->header('Cache-Control', 'private, no-store, max-age=0');
        $response->write($pdf);
    }

    public function annuler(int $idReservation): void
    {
        if (!$this->verifierClient()) {
            return;
        }

        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/reservations');
            return;
        }

        try {
            $annulee = $this->reservations->annulerReservation(
                $idReservation,
                (int) $_SESSION['user']['id']
            );
            flash(
                'success',
                $annulee
                    ? 'La réservation a été annulée. Les billets restent consultables.'
                    : 'Cette réservation était déjà annulée.'
            );
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
        }

        Flight::redirect('/reservations');
    }

    public function historique(): void
    {
        if (!$this->verifierClient()) {
            return;
        }

        $pageDemandee = filter_var(
            $_GET['page'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $historique = $this->reservations->listerHistorique(
            (int) $_SESSION['user']['id'],
            $pageDemandee === false ? 1 : $pageDemandee
        );
        $this->app->render('reservations/historique', [
            'titre' => 'Mes réservations',
            'historique' => $historique,
        ]);
    }
}
