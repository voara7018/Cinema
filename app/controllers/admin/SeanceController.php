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
        $urlCanonique = url_formulaire_canonique('/admin/seances');
        if ($urlCanonique !== null) {
            Flight::redirect($urlCanonique);
            return;
        }
        $etat = lire_etat_formulaire('seance-ajouter');
        $this->afficher(
            $etat['saisie'],
            $etat['erreurs'],
            $etat['jeton'],
            ($_GET['places_basses'] ?? '') === '1'
        );
    }

    public function ajouter(): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/admin/seances');
            return;
        }

        $saisie = $this->lireSaisie();
        [$idFilm, $idSalle, $dateDebut, $erreurs] = $this->validerSaisie($saisie);
        if ($erreurs) {
            $jeton = enregistrer_etat_formulaire('seance-ajouter', $saisie, $erreurs);
            Flight::redirect(url_reprise_formulaire('/admin/seances', $jeton));
            return;
        }

        try {
            $this->seances->creer(
                $idFilm,
                $idSalle,
                $dateDebut,
                (int) $_SESSION['user']['id']
            );
        } catch (DomainException $exception) {
            $erreurs = ['general' => $exception->getMessage()];
            $jeton = enregistrer_etat_formulaire('seance-ajouter', $saisie, $erreurs);
            Flight::redirect(url_reprise_formulaire('/admin/seances', $jeton));
            return;
        } catch (PDOException $exception) {
            error_log('Échec de création de séance : ' . $exception->getMessage());
            $erreurs = ['general' => 'La séance n’a pas pu être enregistrée. Réessaie.'];
            $jeton = enregistrer_etat_formulaire('seance-ajouter', $saisie, $erreurs);
            Flight::redirect(url_reprise_formulaire('/admin/seances', $jeton));
            return;
        }

        nettoyer_etat_formulaire('seance-ajouter');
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

        $urlCanonique = url_formulaire_canonique('/admin/seances/' . $idSeance . '/modifier');
        if ($urlCanonique !== null) {
            Flight::redirect($urlCanonique);
            return;
        }
        $cle = 'seance-modifier-' . $idSeance;
        $etat = lire_etat_formulaire($cle);
        $this->afficherFormulaire($idSeance, array_merge([
            'id_film' => (string) $seance['id_film'],
            'id_salle' => (string) $seance['id_salle'],
            'date_heure_debut' => (new DateTimeImmutable($seance['date_heure_debut']))->format('Y-m-d\TH:i'),
        ], $etat['saisie']), $etat['erreurs'], $etat['jeton']);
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
            $cle = 'seance-modifier-' . $idSeance;
            $jeton = enregistrer_etat_formulaire($cle, $saisie, $erreurs);
            Flight::redirect(url_reprise_formulaire('/admin/seances/' . $idSeance . '/modifier', $jeton));
            return;
        }

        try {
            $this->seances->modifier($idSeance, $idFilm, $idSalle, $dateDebut);
        } catch (DomainException $exception) {
            $erreurs = ['general' => $exception->getMessage()];
            $cle = 'seance-modifier-' . $idSeance;
            $jeton = enregistrer_etat_formulaire($cle, $saisie, $erreurs);
            Flight::redirect(url_reprise_formulaire('/admin/seances/' . $idSeance . '/modifier', $jeton));
            return;
        } catch (PDOException $exception) {
            error_log('Échec de modification de séance : ' . $exception->getMessage());
            $erreurs = ['general' => 'La séance n’a pas pu être modifiée. Réessaie.'];
            $cle = 'seance-modifier-' . $idSeance;
            $jeton = enregistrer_etat_formulaire($cle, $saisie, $erreurs);
            Flight::redirect(url_reprise_formulaire('/admin/seances/' . $idSeance . '/modifier', $jeton));
            return;
        }

        nettoyer_etat_formulaire('seance-modifier-' . $idSeance);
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

        journaliser_action('mise en corbeille', 'seance', $idSeance);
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
        journaliser_action('restauration', 'seance', $idSeance);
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
        journaliser_action('suppression définitive', 'seance', $idSeance);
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
     * @return array{int, int, DateTimeImmutable|null, array<string, string>}
     */
    private function validerSaisie(array $saisie): array
    {
        $erreurs = [];
        $idFilm = filter_var($saisie['id_film'], FILTER_VALIDATE_INT);
        $idSalle = filter_var($saisie['id_salle'], FILTER_VALIDATE_INT);
        if ($idFilm === false || $idFilm < 1) {
            $erreurs['id_film'] = 'Sélectionne un film valide.';
        }
        if ($idSalle === false || $idSalle < 1) {
            $erreurs['id_salle'] = 'Sélectionne une salle valide.';
        }

        $dateDebut = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $saisie['date_heure_debut']);
        $erreursDate = DateTimeImmutable::getLastErrors();
        if (
            $dateDebut === false
            || ($erreursDate !== false && ($erreursDate['warning_count'] > 0 || $erreursDate['error_count'] > 0))
            || $dateDebut->format('Y-m-d\TH:i') !== $saisie['date_heure_debut']
        ) {
            $erreurs['date_heure_debut'] = 'Saisis une date et une heure valides.';
            $dateDebut = null;
        } elseif ($dateDebut <= new DateTimeImmutable()) {
            $erreurs['date_heure_debut'] = 'La séance doit être programmée dans le futur.';
        }

        return [(int) ($idFilm ?: 0), (int) ($idSalle ?: 0), $dateDebut, $erreurs];
    }

    /**
     * @param array<string, string> $saisie
     * @param array<string, string> $erreurs
     */
    private function afficher(
        array $saisie = [],
        array $erreurs = [],
        ?string $jetonFormulaire = null,
        bool $placesBasses = false
    ): void
    {
        $parPage = 3;
        if ($placesBasses) {
            // Mode « places restantes » : liste complète, sans pagination
            $seances = $this->seances->listerPlacesBassesPourAdministration();
            $total = count($seances);
            $pages = 1;
            $page = 1;
        } else {
            $total = $this->seances->compterPourAdministration();
            $pages = max(1, (int) ceil($total / $parPage));
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $page = min($page, $pages);
            $seances = $this->seances->listerPourAdministration($parPage, ($page - 1) * $parPage);
        }

        Flight::render('admin/seances/index', [
            'titre' => 'Gestion des séances',
            'films' => $this->seances->listerFilmsDisponibles(),
            'salles' => $this->seances->listerSalles(),
            'seances' => $seances,
            'placesBasses' => $placesBasses,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'saisie' => $saisie,
            'erreurs' => $erreurs,
            'jetonFormulaire' => $jetonFormulaire,
            'dateMin' => (new DateTimeImmutable('+1 minute'))->format('Y-m-d\TH:i'),
        ]);
    }

    /**
     * @param array<string, string> $saisie
     * @param array<string, string> $erreurs
     */
    private function afficherFormulaire(
        int $idSeance,
        array $saisie,
        array $erreurs = [],
        ?string $jetonFormulaire = null
    ): void
    {
        Flight::render('admin/seances/formulaire', [
            'titre' => 'Modifier une séance',
            'idSeance' => $idSeance,
            'films' => $this->seances->listerFilmsDisponibles(),
            'salles' => $this->seances->listerSalles(),
            'saisie' => $saisie,
            'erreurs' => $erreurs,
            'jetonFormulaire' => $jetonFormulaire,
            'dateMin' => (new DateTimeImmutable('+1 minute'))->format('Y-m-d\TH:i'),
        ]);
    }
}
