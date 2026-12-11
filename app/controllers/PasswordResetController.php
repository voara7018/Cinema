<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\ReinitialisationMotDePasseModel;
use app\utils\ResetPasswordMailer;
use Flight;
use PDOException;

final class PasswordResetController
{
    private static function modele(): ReinitialisationMotDePasseModel
    {
        return new ReinitialisationMotDePasseModel(Flight::db());
    }

    public static function formulaireDemande(): void
    {
        self::definirEntetesPrivees();
        Flight::render('auth/mot-de-passe-oublie', [
            'titre' => 'Mot de passe oublié',
            'erreurs' => [],
        ]);
    }

    public static function demander(): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/mot-de-passe-oublie');
            return;
        }

        $email = strtolower(trim(self::postString('email')));
        $erreurs = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $erreurs['email'] = 'Saisis une adresse e-mail valide.';
        }

        try {
            $modele = self::modele();
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $adresseIp = filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'inconnue';
            $limiteRespectee = $modele->enregistrerDemande($adresseIp);
            if ($erreurs !== []) {
                garder_saisie(['email']);
                Flight::render('auth/mot-de-passe-oublie', [
                    'titre' => 'Mot de passe oublié',
                    'erreurs' => $erreurs,
                ]);
                return;
            }

            if ($limiteRespectee) {
                $idUtilisateur = $modele->trouverClientActifParEmail($email);
                if ($idUtilisateur !== false) {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);
                    $dateExpiration = gmdate('Y-m-d H:i:s', time() + 1800);
                    $modele->creerJeton($idUtilisateur, $tokenHash, $dateExpiration);

                    $urlBase = getenv('CINEMA_PUBLIC_URL') ?: 'http://localhost:8000';
                    $url = rtrim($urlBase, '/') . '/reinitialiser-mot-de-passe?token=' . rawurlencode($token);
                    if (!ResetPasswordMailer::envoyer($email, $url)) {
                        $modele->invaliderJeton($tokenHash);
                        error_log('Échec de l’envoi du courriel de réinitialisation.');
                    }
                }
            }
        } catch (PDOException $exception) {
            error_log('Échec de traitement d’une demande de réinitialisation : ' . $exception->getMessage());
            flash('danger', 'La demande n’a pas pu être traitée. Réessaie plus tard.');
            Flight::redirect('/mot-de-passe-oublie');
            return;
        }

        nettoyer_saisie();
        flash('success', 'Un lien de réinitialisation va être envoyé.');
        Flight::redirect('/mot-de-passe-oublie');
    }

    public static function formulaireReinitialisation(): void
    {
        self::definirEntetesPrivees();
        $token = self::queryString('token');
        $modele = self::modele();
        $valide = self::tokenValide($token)
            && $modele->trouverUtilisateurParJetonValide(hash('sha256', $token)) !== false;

        Flight::render('auth/reinitialiser-mot-de-passe', [
            'titre' => 'Choisir un nouveau mot de passe',
            'token' => $valide ? $token : '',
            'valide' => $valide,
            'erreurs' => [],
        ]);
    }

    public static function reinitialiser(): void
    {
        self::definirEntetesPrivees();
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Demande un nouveau lien de réinitialisation.');
            Flight::redirect('/mot-de-passe-oublie');
            return;
        }

        $token = self::postString('token');
        $modele = self::modele();
        $idUtilisateur = self::tokenValide($token)
            ? $modele->trouverUtilisateurParJetonValide(hash('sha256', $token))
            : false;
        if ($idUtilisateur === false) {
            self::afficherJetonInvalide();
            return;
        }

        $nouveauMotDePasse = self::postString('nouveau_mot_de_passe');
        $confirmation = self::postString('confirmation_mot_de_passe');
        $erreurs = [];
        if (strlen($nouveauMotDePasse) < 8 || strlen($nouveauMotDePasse) > 72) {
            $erreurs['nouveau_mot_de_passe'] = 'Le mot de passe doit contenir entre 8 et 72 caractères.';
        }
        if ($confirmation !== $nouveauMotDePasse) {
            $erreurs['confirmation_mot_de_passe'] = 'La confirmation ne correspond pas au nouveau mot de passe.';
        }
        if ($erreurs !== []) {
            Flight::render('auth/reinitialiser-mot-de-passe', [
                'titre' => 'Choisir un nouveau mot de passe',
                'token' => $token,
                'valide' => true,
                'erreurs' => $erreurs,
            ]);
            return;
        }

        try {
            $modifie = $modele->reinitialiserMotDePasse(
                hash('sha256', $token),
                password_hash($nouveauMotDePasse, PASSWORD_DEFAULT)
            );
        } catch (PDOException $exception) {
            error_log('Échec de réinitialisation du mot de passe : ' . $exception->getMessage());
            flash('danger', 'Le mot de passe n’a pas pu être modifié. Réessaie.');
            Flight::redirect('/connexion');
            return;
        }

        if (!$modifie) {
            self::afficherJetonInvalide();
            return;
        }

        journaliser_action('réinitialisation mot de passe', 'compte', $idUtilisateur, null, $idUtilisateur);
        flash('success', 'Ton mot de passe a été modifié. Tu peux te connecter.');
        Flight::redirect('/connexion');
    }

    private static function afficherJetonInvalide(): void
    {
        Flight::render('auth/reinitialiser-mot-de-passe', [
            'titre' => 'Choisir un nouveau mot de passe',
            'token' => '',
            'valide' => false,
            'erreurs' => [],
        ]);
    }

    private static function tokenValide(string $token): bool
    {
        return strlen($token) === 64 && ctype_xdigit($token);
    }

    private static function definirEntetesPrivees(): void
    {
        Flight::app()->response()->header('Cache-Control', 'no-store');
        Flight::app()->response()->header('Referrer-Policy', 'no-referrer');
    }

    private static function postString(string $key): string
    {
        return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
    }

    private static function queryString(string $key): string
    {
        return is_string($_GET[$key] ?? null) ? $_GET[$key] : '';
    }
}
