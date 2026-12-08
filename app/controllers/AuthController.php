<?php
namespace app\controllers;

use app\models\UtilisateurModel;
use Flight;

class AuthController
{
    private static function modele(): UtilisateurModel {
        return new UtilisateurModel(Flight::db());
    }

    public static function inscriptionForm(): void {
        Flight::render('auth/inscription', ['titre' => 'Créer un compte']);
    }

    public static function inscription(): void {
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/inscription');
            return;
        }

        $username = trim($_POST['username'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $telephone = trim($_POST['telephone'] ?? '');
        $password = $_POST['mot_de_passe'] ?? '';
        $erreurs = [];

        if (strlen($username) < 3 || strlen($username) > 100) $erreurs[] = 'Le nom doit contenir entre 3 et 100 caractères.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $erreurs[] = 'Adresse e-mail invalide.';
        if (strlen($password) < 8 || strlen($password) > 72) $erreurs[] = 'Le mot de passe doit contenir entre 8 et 72 caractères.';
        if ($telephone !== '' && !preg_match('/^[0-9+(). -]{6,20}$/', $telephone)) $erreurs[] = 'Numéro de téléphone invalide.';
        if (self::modele()->emailExiste($email)) $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';
        if (self::modele()->usernameExiste($username)) $erreurs[] = 'Ce nom d’utilisateur est déjà utilisé.';

        if ($erreurs) {
            garder_saisie();
            Flight::render('auth/inscription', ['titre' => 'Créer un compte', 'erreurs' => $erreurs]);
            return;
        }

        self::modele()->creerClient($username, $email, password_hash($password, PASSWORD_DEFAULT), $telephone ?: null);
        nettoyer_saisie();
        flash('success', 'Ton compte a été créé. Tu peux te connecter.');
        Flight::redirect('/connexion');
    }

    public static function connexionForm(): void {
        Flight::render('auth/connexion', ['titre' => 'Connexion visiteur', 'type' => 'visiteur']);
    }

    public static function gestionnaireForm(): void {
        Flight::render('auth/connexion', ['titre' => 'Connexion gestionnaire', 'type' => 'gestionnaire']);
    }

    public static function connexion(): void {
        self::traiterConnexion(1);
    }

    public static function connexionGestionnaire(): void {
        self::traiterConnexion(2);
    }

    private static function traiterConnexion(int $roleAttendu): void {
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect($roleAttendu === 2 ? '/gestionnaire/connexion' : '/connexion');
            return;
        }

        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['mot_de_passe'] ?? '';
        $user = self::modele()->trouverParEmail($email);

        if (!$user || !(int) $user['actif'] || (int) $user['id_role'] !== $roleAttendu
            || !password_verify($password, $user['mot_de_passe'])) {
            flash('danger', 'Identifiants incorrects ou accès non autorisé.');
            Flight::redirect($roleAttendu === 2 ? '/gestionnaire/connexion' : '/connexion');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id_utilisateur'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => (int) $user['id_role']
        ];
        flash('success', 'Bienvenue ' . $user['username'] . ' !');
        Flight::redirect($roleAttendu === 2 ? '/backoffice/clients' : '/');
    }

    public static function deconnexion(): void {
        if (!csrf_verifier()) {
            flash('danger', 'Action non autorisée.');
            Flight::redirect('/');
            return;
        }
        $_SESSION = [];
        session_regenerate_id(true);
        flash('success', 'Tu es déconnecté.');
        Flight::redirect('/');
    }

    public static function motDePasseOublieForm(): void {
        Flight::render('auth/mot_de_passe_oublie', [
            'titre' => 'Mot de passe oublié'
        ]);
    }

}
