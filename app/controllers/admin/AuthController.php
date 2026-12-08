<?php
namespace app\controllers\admin;

use app\models\UtilisateurModel;
use Flight;

final class AuthController
{
    public static function connexionForm(): void
    {
        Flight::render('admin/auth/connexion', ['titre' => 'Connexion administrateur']);
    }

    public static function connexion(): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/admin/connexion');
            return;
        }

        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['mot_de_passe'] ?? '';
        $user = (new UtilisateurModel(Flight::db()))->trouverParEmail($email);

        if (
            !$user
            || !(int) $user['actif']
            || (int) $user['id_role'] !== 2
            || !password_verify($password, $user['mot_de_passe'])
        ) {
            flash('danger', 'Identifiants incorrects ou accès non autorisé.');
            Flight::redirect('/admin/connexion');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id_utilisateur'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => 2,
        ];
        flash('success', 'Bienvenue ' . $user['username'] . ' !');
        Flight::redirect('/admin/');
    }

    public static function deconnexion(): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Action non autorisée.');
            Flight::redirect('/admin/');
            return;
        }

        $_SESSION = [];
        session_regenerate_id(true);
        flash('success', 'Tu es déconnecté.');
        Flight::redirect('/admin/connexion');
    }
}
