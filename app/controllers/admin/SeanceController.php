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

    public function modifierForm(int $idSeance): void
    {
        $seance = $this->seances->trouverPourModification($idSeance);
        if ($seance === false || $seance['statut'] !== 'PROGRAMMEE') {
            Flight::halt(404, 'Séance future programmée introuvable.');
            return;
        }
        if ((int) $seance['a_billets'] !== 0) {
            flash('danger', 'Cette séance a déjà des billets réservés et ne peut pas être modifiée.');
            Flight::redirect('/admin/seances');
            return;
        }

        $this->afficherFormulaire($idSeance, [
            'id_film' => (string) $seance['id_film'],
            'id_salle' => (string) $seance['id_salle'],
            'date_heure_debut' => (new DateTimeImmutable($seance['date_heure_debut']))->format('Y-m-d\TH:i'),
        ]);
    }

    public function modifier(int $idSeance): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/admin/seances');
            return;
        }

        $saisie = $this->lireSaisie();
        [$idFilm, $idSalle, $dateDebut, $erreurs] = $this->validerSaisie($saisie);
        if ($erreurs) {
            $this->afficherFormulaire($idSeance, $saisie, $erreurs);
            return;
        }

        try {
            $this->seances->modifier($idSeance, $idFilm, $idSalle, $dateDebut);
        } catch (DomainException $exception) {
            $this->afficherFormulaire($idSeance, $saisie, [$exception->getMessage()]);
            return;
        } catch (PDOException $exception) {
            error_log('Échec de modification de séance : ' . $exception->getMessage());
            $this->afficherFormulaire($idSeance, $saisie, ['La séance n’a pas pu être modifiée. Réessaie.']);
            return;
        }

        flash('success', 'La séance a été modifiée.');
        Flight::redirect('/admin/seances');
    }

    public function supprimer(int $idSeance): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Action non autorisée.');
            Flight::redirect('/admin/seances');
            return;
        }

        try {
            $this->seances->supprimer($idSeance);
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
            Flight::redirect('/admin/seances');
            return;
        } catch (PDOException $exception) {
            error_log('Échec de suppression de séance : ' . $exception->getMessage());
            flash('danger', 'La séance n’a pas pu être supprimée.');
            Flight::redirect('/admin/seances');
            return;
        }

        flash('success', 'La séance a été déplacée dans la corbeille.');
        Flight::redirect('/admin/seances');
    }

    public function restaurer(int $idSeance): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Action non autorisée.');
            Flight::redirect('/admin/corbeille');
            return;
        }
        try {
            $this->seances->restaurer($idSeance);
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
            Flight::redirect('/admin/corbeille');
            return;
        } catch (PDOException $exception) {
            error_log('Échec de restauration de séance : ' . $exception->getMessage());
            flash('danger', 'La séance n’a pas pu être restaurée.');
            Flight::redirect('/admin/corbeille');
            return;
        }
        flash('success', 'La séance a été restaurée.');
        Flight::redirect('/admin/corbeille');
    }

    public function supprimerDefinitivement(int $idSeance): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Action non autorisée.');
            Flight::redirect('/admin/corbeille');
            return;
        }
        try {
            $this->seances->supprimerDefinitivement($idSeance);
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
            Flight::redirect('/admin/corbeille');
            return;
        } catch (PDOException $exception) {
            error_log('Échec de purge de séance : ' . $exception->getMessage());
            flash('danger', 'La séance n’a pas pu être supprimée définitivement.');
            Flight::redirect('/admin/corbeille');
            return;
        }
        flash('success', 'La séance a été supprimée définitivement.');
        Flight::redirect('/admin/corbeille');
    }

    /**
     * @return array<string, string>
     */
    private function lireSaisie(): array
    {
        return [
            'id_film' => is_string($_POST['id_film'] ?? null) ? $_POST['id_film'] : '',
            'id_salle' => is_string($_POST['id_salle'] ?? null) ? $_POST['id_salle'] : '',
            'date_heure_debut' => is_string($_POST['date_heure_debut'] ?? null)
                ? $_POST['date_heure_debut']
                : '',
        ];
    }

    /**
     * @param array<string, string> $saisie
     * @return array{int, int, DateTimeImmutable|null, array<int, string>}
     */
    private function validerSaisie(array $saisie): array
    {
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

        return [(int) ($idFilm ?: 0), (int) ($idSalle ?: 0), $dateDebut, $erreurs];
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

    /**
     * @param array<string, string> $saisie
     * @param array<int, string> $erreurs
     */
    private function afficherFormulaire(int $idSeance, array $saisie, array $erreurs = []): void
    {
        Flight::render('admin/seances/formulaire', [
            'titre' => 'Modifier une séance',
            'idSeance' => $idSeance,
            'films' => $this->seances->listerFilmsDisponibles(),
            'salles' => $this->seances->listerSalles(),
            'saisie' => $saisie,
            'erreurs' => $erreurs,
            'dateMin' => (new DateTimeImmutable('+1 minute'))->format('Y-m-d\TH:i'),
        ]);
    }
}
