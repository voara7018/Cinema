<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\UtilisateurModel;
use app\models\PreferenceUtilisateurModel;
use Flight;
use PDOException;

final class CompteController
{
    private function modele(): UtilisateurModel
    {
        return new UtilisateurModel(Flight::db());
    }

    private function verifierVisiteur(): bool
    {
        if (empty($_SESSION['user']) || (int) ($_SESSION['user']['role'] ?? 0) !== 1) {
            flash('danger', 'Connecte-toi avec un compte visiteur pour accéder à ton compte.');
            Flight::redirect('/connexion');
            return false;
        }

        return true;
    }

    public function index(): void
    {
        if (!$this->verifierVisiteur()) {
            return;
        }

        $utilisateur = $this->modele()->trouverParId((int) $_SESSION['user']['id']);
        if (!$utilisateur || (int) $utilisateur['id_role'] !== 1) {
            Flight::halt(404, 'Compte introuvable.');
            return;
        }

        $urlCanonique = url_formulaire_canonique(
            '/compte',
            ['_reprise_profil', '_reprise_mot_de_passe']
        );
        if ($urlCanonique !== null) {
            Flight::redirect($urlCanonique);
            return;
        }

        $etatProfil = lire_etat_formulaire('compte-profil', '_reprise_profil');
        $etatMotDePasse = lire_etat_formulaire('compte-mot-de-passe', '_reprise_mot_de_passe');
        $preferences = (new PreferenceUtilisateurModel(Flight::db()))
            ->trouver((int) $_SESSION['user']['id']);
        $_SESSION['user']['langue'] = $preferences['langue'];
        $this->afficher(
            $utilisateur,
            $etatProfil['erreurs'],
            $etatMotDePasse['erreurs'],
            $etatProfil['saisie'],
            $etatProfil['jeton'],
            $etatMotDePasse['jeton'],
            $preferences
        );
    }

    public function modifier(): void
    {
        if (!$this->verifierVisiteur()) {
            return;
        }

        $utilisateurs = $this->modele();
        $id = (int) $_SESSION['user']['id'];
        $utilisateur = $utilisateurs->trouverParId($id);
        if (!$utilisateur || (int) $utilisateur['id_role'] !== 1) {
            Flight::halt(404, 'Compte introuvable.');
            return;
        }

        $username = trim($this->postString('username'));
        $email = strtolower(trim($this->postString('email')));
        $erreursProfil = [];

        if (!csrf_verifier()) {
            $erreursProfil['general'] = 'Formulaire expiré. Réessaie.';
        }
        if (strlen($username) < 3 || strlen($username) > 100) {
            $erreursProfil['username'] = 'Le nom doit contenir entre 3 et 100 caractères.';
        } elseif ($utilisateurs->usernameExiste($username, $id)) {
            $erreursProfil['username'] = 'Ce nom d’utilisateur est déjà utilisé.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $erreursProfil['email'] = 'Adresse e-mail invalide.';
        } elseif ($utilisateurs->emailExiste($email, $id)) {
            $erreursProfil['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($erreursProfil !== []) {
            $saisieProfil = ['username' => $username, 'email' => $email];
            $jeton = enregistrer_etat_formulaire(
                'compte-profil',
                $saisieProfil,
                $erreursProfil
            );
            Flight::redirect(url_reprise_formulaire('/compte', $jeton, '_reprise_profil'));
            return;
        }

        try {
            $adresseModifiee = $email !== $utilisateur['email'];
            $resultatChangement = $adresseModifiee
                ? VerificationEmailController::demanderChangementAdresse($id, $username, $email)
                : null;
            $misAJour = $adresseModifiee
                ? $resultatChangement['misAJour']
                : $utilisateurs->modifierNomClient($id, $username);
            if (!$misAJour) {
                $erreursProfil = ['general' => 'Le profil n’a pas pu être enregistré. Réessaie.'];
                $jeton = enregistrer_etat_formulaire(
                    'compte-profil',
                    ['username' => $username, 'email' => $email],
                    $erreursProfil
                );
                Flight::redirect(url_reprise_formulaire('/compte', $jeton, '_reprise_profil'));
                return;
            }
        } catch (PDOException $exception) {
            error_log('Échec de modification du profil visiteur : ' . $exception->getMessage());
            $erreursProfil = ['general' => 'Le profil n’a pas pu être enregistré. Vérifie les informations et réessaie.'];
            $jeton = enregistrer_etat_formulaire(
                'compte-profil',
                ['username' => $username, 'email' => $email],
                $erreursProfil
            );
            Flight::redirect(url_reprise_formulaire('/compte', $jeton, '_reprise_profil'));
            return;
        }

        nettoyer_etat_formulaire('compte-profil');
        if ($utilisateur['email'] !== $email) {
            journaliser_action('modification e-mail', 'compte', $id);
        }
        $_SESSION['user']['username'] = $username;
        if ($adresseModifiee) {
            flash(
                $resultatChangement['courrielEnvoye'] ? 'success' : 'danger',
                $resultatChangement['courrielEnvoye']
                    ? 'Un lien de confirmation a été envoyé à la nouvelle adresse. Ton adresse actuelle reste active jusque-là.'
                    : 'Le changement est enregistré, mais le courriel n’a pas pu être envoyé. Tu peux renvoyer le lien depuis ton compte.'
            );
        } else {
            flash('success', 'Ton profil a été mis à jour.');
        }
        Flight::redirect('/compte');
    }

    public function changerMotDePasse(): void
    {
        if (!$this->verifierVisiteur()) {
            return;
        }

        $utilisateurs = $this->modele();
        $id = (int) $_SESSION['user']['id'];
        $utilisateur = $utilisateurs->trouverParId($id);
        if (!$utilisateur || (int) $utilisateur['id_role'] !== 1) {
            Flight::halt(404, 'Compte introuvable.');
            return;
        }

        $motDePasseActuel = $this->postString('mot_de_passe_actuel');
        $nouveauMotDePasse = $this->postString('nouveau_mot_de_passe');
        $confirmation = $this->postString('confirmation_mot_de_passe');
        $erreursMotDePasse = [];

        if (!csrf_verifier()) {
            $erreursMotDePasse['general'] = 'Formulaire expiré. Réessaie.';
        }
        $hashActuel = $utilisateurs->trouverMotDePasseClient($id);
        if ($hashActuel === false || !password_verify($motDePasseActuel, $hashActuel)) {
            $erreursMotDePasse['mot_de_passe_actuel'] = 'mot de passe est incorrect.';
        }
        if (strlen($nouveauMotDePasse) < 6) {
            $erreursMotDePasse['nouveau_mot_de_passe'] = 'Le nouveau mot de passe doit plus 6 caractères.';
        }
        if ($confirmation !== $nouveauMotDePasse) {
            $erreursMotDePasse['confirmation_mot_de_passe'] = 'La confirmation ne correspond pas au nouveau mot de passe.';
        }

        if ($erreursMotDePasse !== []) {
            $jeton = enregistrer_etat_formulaire(
                'compte-mot-de-passe',
                [],
                $erreursMotDePasse
            );
            Flight::redirect(url_reprise_formulaire('/compte', $jeton, '_reprise_mot_de_passe'));
            return;
        }

        try {
            if (!$utilisateurs->modifierMotDePasseClient($id, password_hash($nouveauMotDePasse, PASSWORD_DEFAULT))) {
                $erreursMotDePasse = ['general' => 'Le mot de passe n’a pas pu être modifié. Réessaie.'];
                $jeton = enregistrer_etat_formulaire(
                    'compte-mot-de-passe',
                    [],
                    $erreursMotDePasse
                );
                Flight::redirect(url_reprise_formulaire('/compte', $jeton, '_reprise_mot_de_passe'));
                return;
            }
        } catch (PDOException $exception) {
            error_log('Échec de modification du mot de passe visiteur : ' . $exception->getMessage());
            $erreursMotDePasse = ['general' => 'Le mot de passe n’a pas pu être modifié. Réessaie.'];
            $jeton = enregistrer_etat_formulaire(
                'compte-mot-de-passe',
                [],
                $erreursMotDePasse
            );
            Flight::redirect(url_reprise_formulaire('/compte', $jeton, '_reprise_mot_de_passe'));
            return;
        }

        nettoyer_etat_formulaire('compte-mot-de-passe');
        journaliser_action('changement mot de passe', 'compte', $id);
        session_regenerate_id(true);
        flash('success', 'Ton mot de passe a été modifié.');
        Flight::redirect('/compte');
    }

    private function afficher(
        array $utilisateur,
        array $erreursProfil = [],
        array $erreursMotDePasse = [],
        array $saisieProfil = [],
        ?string $jetonProfil = null,
        ?string $jetonMotDePasse = null,
        array $preferences = ['langue' => 'fr', 'notifications' => true]
    ): void {
        Flight::render('compte/index', [
            'titre' => 'Mon compte',
            'utilisateur' => $utilisateur,
            'erreursProfil' => $erreursProfil,
            'erreursMotDePasse' => $erreursMotDePasse,
            'saisieProfil' => $saisieProfil,
            'jetonProfil' => $jetonProfil,
            'jetonMotDePasse' => $jetonMotDePasse,
            'preferences' => $preferences,
        ]);
    }

    public function enregistrerPreferences(): void
    {
        if (!$this->verifierVisiteur()) {
            return;
        }
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/compte');
            return;
        }

        $langue = is_string($_POST['langue'] ?? null) ? $_POST['langue'] : '';
        if (!in_array($langue, ['fr', 'en'], true)) {
            flash('danger', 'Choisis une langue disponible.');
            Flight::redirect('/compte');
            return;
        }

        $notifications = ($_POST['notifications'] ?? '') === '1';
        (new PreferenceUtilisateurModel(Flight::db()))->enregistrer(
            (int) $_SESSION['user']['id'],
            $langue,
            $notifications
        );
        $_SESSION['user']['langue'] = $langue;
        flash('success', 'Tes préférences ont été enregistrées.');
        Flight::redirect('/compte');
    }

    private function postString(string $key): string
    {
        return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
    }
}
