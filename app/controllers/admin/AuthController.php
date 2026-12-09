<?php
namespace app\controllers\admin;

use app\models\UtilisateurModel;
use Flight;

final class AuthController
{
    public static function connexionForm(): void
    {
        $urlCanonique = url_formulaire_canonique('/admin/connexion');
        if ($urlCanonique !== null) {
            Flight::redirect($urlCanonique);
            return;
        }
        $etat = lire_etat_formulaire('connexion-admin');
        Flight::render('admin/auth/connexion', [
            'titre' => 'Connexion administrateur',
            'saisie' => $etat['saisie'],
            'erreurs' => $etat['erreurs'],
            'jetonFormulaire' => $etat['jeton'],
        ]);
    }

    public static function connexion(): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/admin/connexion');
            return;
        }

        $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
        $password = is_string($_POST['mot_de_passe'] ?? null) ? $_POST['mot_de_passe'] : '';
        $user = (new UtilisateurModel(Flight::db()))->trouverParEmail($email);

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 150
            || !$user
            || !(int) $user['actif']
            || (int) $user['id_role'] !== 2
            || !password_verify($password, $user['mot_de_passe'])
        ) {
            $erreurs = ['general' => 'Identifiants incorrects ou accès non autorisé.'];
            $jeton = enregistrer_etat_formulaire('connexion-admin', ['email' => $email], $erreurs);
            Flight::redirect(url_reprise_formulaire('/admin/connexion', $jeton));
            return;
        }

        nettoyer_etat_formulaire('connexion-admin');
        nettoyer_saisie();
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
