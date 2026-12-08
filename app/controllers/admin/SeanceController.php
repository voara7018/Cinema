<?php
declare(strict_types=1);

namespace app\controllers\admin;

use app\models\SeanceModel;
use DateTimeImmutable;
use DomainException;
use Flight;
use PDOException;

final class SeanceController
{
    private SeanceModel $seances;

    public function __construct()
    {
        $this->seances = new SeanceModel(Flight::db());
    }

    public function index(): void
    {
        $this->afficher();
    }

    public function ajouter(): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/admin/seances');
            return;
        }

        $saisie = [
            'id_film' => is_string($_POST['id_film'] ?? null) ? $_POST['id_film'] : '',
            'id_salle' => is_string($_POST['id_salle'] ?? null) ? $_POST['id_salle'] : '',
            'date_heure_debut' => is_string($_POST['date_heure_debut'] ?? null)
                ? $_POST['date_heure_debut']
                : '',
        ];
        $erreurs = [];

        $idFilm = filter_var($saisie['id_film'], FILTER_VALIDATE_INT);
        $idSalle = filter_var($saisie['id_salle'], FILTER_VALIDATE_INT);
        if ($idFilm === false || $idFilm < 1) {
            $erreurs[] = 'Sélectionne un film valide.';
        }
        if ($idSalle === false || $idSalle < 1) {
            $erreurs[] = 'Sélectionne une salle valide.';
        }

        $dateDebut = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $saisie['date_heure_debut']);
        $erreursDate = DateTimeImmutable::getLastErrors();
        if (
            $dateDebut === false
            || ($erreursDate !== false && ($erreursDate['warning_count'] > 0 || $erreursDate['error_count'] > 0))
            || $dateDebut->format('Y-m-d\TH:i') !== $saisie['date_heure_debut']
        ) {
            $erreurs[] = 'Saisis une date et une heure valides.';
            $dateDebut = null;
        } elseif ($dateDebut <= new DateTimeImmutable()) {
            $erreurs[] = 'La séance doit être programmée dans le futur.';
        }

        if ($erreurs) {
            $this->afficher($saisie, $erreurs);
            return;
        }

        try {
            $this->seances->creer(
                (int) $idFilm,
                (int) $idSalle,
                $dateDebut,
                (int) $_SESSION['user']['id']
            );
        } catch (DomainException $exception) {
            $this->afficher($saisie, [$exception->getMessage()]);
            return;
        } catch (PDOException $exception) {
            error_log('Échec de création de séance : ' . $exception->getMessage());
            $this->afficher($saisie, ['La séance n’a pas pu être enregistrée. Réessaie.']);
            return;
        }

        flash('success', 'La séance a été ajoutée et est maintenant visible sur le site.');
        Flight::redirect('/admin/seances');
    }

    /**
     * @param array<string, string> $saisie
     * @param array<int, string> $erreurs
     */
    private function afficher(array $saisie = [], array $erreurs = []): void
    {
        Flight::render('admin/seances/index', [
            'titre' => 'Gestion des séances',
            'films' => $this->seances->listerFilmsDisponibles(),
            'salles' => $this->seances->listerSalles(),
            'seances' => $this->seances->listerPourAdministration(),
            'saisie' => $saisie,
            'erreurs' => $erreurs,
            'dateMin' => (new DateTimeImmutable('+1 minute'))->format('Y-m-d\TH:i'),
        ]);
    }
}
