<?php
namespace app\controllers;

use app\models\InscriptionEnAttenteModel;
use app\models\UtilisateurModel;
use app\utils\VerificationEmailMailer;
use app\models\PreferenceUtilisateurModel;
use Flight;
use PDOException;

class AuthController
{
    private static function modele(): UtilisateurModel {
        return new UtilisateurModel(Flight::db());
    }

    public static function inscriptionForm(): void {
        $urlCanonique = url_formulaire_canonique('/inscription');
        if ($urlCanonique !== null) {
            Flight::redirect($urlCanonique);
            return;
        }
        $etat = lire_etat_formulaire('inscription');
        Flight::render('auth/inscription', [
            'titre' => 'Créer un compte',
            'saisie' => $etat['saisie'],
            'erreurs' => $etat['erreurs'],
            'jetonFormulaire' => $etat['jeton'],
        ]);
    }

    public static function inscription(): void {
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/inscription');
            return;
        }

        $username = trim(self::postString('username'));
        $email = strtolower(trim(self::postString('email')));
        $telephone = trim(self::postString('telephone'));
        $password = self::postString('mot_de_passe');
        $erreurs = [];

        if (strlen($username) < 3 || strlen($username) > 100) $erreurs['username'] = 'Le nom doit contenir entre 3 et 100 caractères.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $erreurs['email'] = 'Adresse e-mail invalide.';
        if (strlen($password) < 8 ) $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au moins 6';
        if ($telephone !== '' && !preg_match('/^[0-9+(). -]{6,20}$/', $telephone)) $erreurs['telephone'] = 'Numéro de téléphone invalide.';
        if (!isset($erreurs['email']) && self::modele()->emailExiste($email)) $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        if (!isset($erreurs['username']) && self::modele()->usernameExiste($username)) $erreurs['username'] = 'Ce nom d’utilisateur est déjà utilisé.';

        if ($erreurs) {
            $saisie = ['username' => $username, 'email' => $email, 'telephone' => $telephone];
            $jeton = enregistrer_etat_formulaire('inscription', $saisie, $erreurs);
            Flight::redirect(url_reprise_formulaire('/inscription', $jeton));
            return;
        }

        try {
            $token = bin2hex(random_bytes(32));
            (new InscriptionEnAttenteModel(Flight::db()))->creer(
                $username,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $telephone ?: null,
                hash('sha256', $token),
                gmdate('Y-m-d H:i:s', time() + 300)
            );
            nettoyer_etat_formulaire('inscription');
            nettoyer_saisie();
            if (!VerificationEmailMailer::envoyerLien($email, $token)) {
                error_log('Échec de l’envoi du courriel de vérification après inscription.');
                flash('danger', 'Ta demande est enregistrée, mais le lien n’a pas pu être envoyé. Tu peux le redemander.');
                Flight::redirect('/verification-email');
                return;
            }
        } catch (PDOException $exception) {
            error_log('Échec d’enregistrement de la pré-inscription visiteur : ' . $exception->getMessage());
            flash('danger', 'L’inscription n’a pas pu être enregistrée. Vérifie les informations et réessaie.');
            Flight::redirect('/inscription');
            return;
        }

        flash('success', 'Consulte ta boîte e-mail et confirme ton adresse pour finaliser la création de ton compte.');
        Flight::redirect('/connexion');
    }

    public static function connexionForm(): void {
        $urlCanonique = url_formulaire_canonique('/connexion');
        if ($urlCanonique !== null) {
            Flight::redirect($urlCanonique);
            return;
        }
        $etat = lire_etat_formulaire('connexion-visiteur');
        Flight::render('auth/connexion', [
            'titre' => 'Connexion visiteur',
            'type' => 'visiteur',
            'saisie' => $etat['saisie'],
            'erreurs' => $etat['erreurs'],
            'jetonFormulaire' => $etat['jeton'],
        ]);
    }

   

    public static function connexion(): void {
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/connexion');
            return;
        }

        $email = strtolower(trim(self::postString('email')));
        $password = self::postString('mot_de_passe');
        $user = self::modele()->trouverParEmail($email);

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 150
            || !$user
            || !(int) $user['actif']
            || (int) $user['id_role'] !== 1
            || !password_verify($password, $user['mot_de_passe'])) {
            $erreurs = ['general' => 'Identifiants incorrects ou accès non autorisé.'];
            $jeton = enregistrer_etat_formulaire('connexion-visiteur', ['email' => $email], $erreurs);
            Flight::redirect(url_reprise_formulaire('/connexion', $jeton));
            return;
        }

        if (empty($user['email_verified_at'])) {
            $jeton = enregistrer_etat_formulaire('connexion-visiteur', ['email' => $email], $erreurs);
            Flight::redirect(url_reprise_formulaire('/connexion', $jeton));
            return;
        }

        nettoyer_etat_formulaire('connexion-visiteur');
        nettoyer_saisie();
        session_regenerate_id(true);
        $preferences = (new PreferenceUtilisateurModel(Flight::db()))
            ->trouver((int) $user['id_utilisateur']);
        $_SESSION['user'] = [
            'id' => (int) $user['id_utilisateur'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => (int) $user['id_role'],
            'langue' => $preferences['langue'],
        ];
        flash('success', 'Bienvenue ' . $user['username'] . ' !');
        Flight::redirect('/');
    }

    private static function postString(string $key): string
    {
        return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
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
}
