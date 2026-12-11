<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\UtilisateurModel;
use app\models\InscriptionEnAttenteModel;
use app\models\VerificationEmailModel;
use app\utils\VerificationEmailMailer;
use Flight;
use PDOException;

final class VerificationEmailController
{
    private static function modele(): VerificationEmailModel
    {
        return new VerificationEmailModel(Flight::db());
    }

    public static function formulaire(): void
    {
        self::definirEntetesPrivees();
        Flight::render('auth/verification-email', [
            'titre' => 'Vérifier mon adresse e-mail',
            'erreurs' => [],
            'email' => '',
        ]);
    }

    public static function renvoyer(): void
    {
        self::definirEntetesPrivees();
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/verification-email');
            return;
        }

        $email = strtolower(trim(self::postString('email')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            Flight::render('auth/verification-email', [
                'titre' => 'Vérifier mon adresse e-mail',
                'erreurs' => ['email' => 'Saisis une adresse e-mail valide.'],
                'email' => $email,
            ]);
            return;
        }

        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $adresseIp = filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'inconnue';
            $modele = self::modele();
            if (!$modele->enregistrerDemande($adresseIp)) {
                flash('danger', 'Trop de demandes. Réessaie dans 15 minutes.');
                Flight::redirect('/verification-email');
                return;
            }

            $inscriptions = new InscriptionEnAttenteModel(Flight::db());
            $inscription = $inscriptions->trouverPourRenvoyer($email);
            if ($inscription !== false) {
                $token = bin2hex(random_bytes(32));
                $renouvele = $inscriptions->renouvelerJeton(
                    (int) $inscription['id'],
                    hash('sha256', $token),
                    gmdate('Y-m-d H:i:s', time() + 1800)
                );
                if ($renouvele && !VerificationEmailMailer::envoyerLien($email, $token)) {
                    error_log('Échec de l’envoi du courriel de confirmation de pré-inscription.');
                    flash('danger', 'Le courriel n’a pas pu être envoyé. Réessaie plus tard.');
                    Flight::redirect('/verification-email');
                    return;
                }
            } else {
                $utilisateur = $modele->trouverPourRenvoyer($email);
                if ($utilisateur !== false
                    && !self::envoyerLien((int) $utilisateur['id_utilisateur'], $utilisateur['email_cible'])) {
                    error_log('Échec de l’envoi du courriel de vérification.');
                    flash('danger', 'Le courriel n’a pas pu être envoyé. Réessaie plus tard.');
                    Flight::redirect('/verification-email');
                    return;
                }
            }
        } catch (PDOException $exception) {
            error_log('Échec du renvoi du courriel de vérification : ' . $exception->getMessage());
            flash('danger', 'La demande n’a pas pu être traitée. Réessaie plus tard.');
            Flight::redirect('/verification-email');
            return;
        }

        flash('success', 'Si cette adresse correspond à un compte à vérifier, un nouveau lien va être envoyé.');
        Flight::redirect('/verification-email');
    }

    public static function confirmer(): void
    {
        self::definirEntetesPrivees();
        $token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
        if (strlen($token) !== 64 || !ctype_xdigit($token)) {
            flash('danger', 'Ce lien de vérification est invalide ou expiré.');
            Flight::redirect('/verification-email');
            return;
        }

        try {
            $tokenHash = hash('sha256', $token);
            $confirme = self::modele()->confirmer($tokenHash);
            if (!$confirme) {
                $confirme = (new InscriptionEnAttenteModel(Flight::db()))->confirmer($tokenHash);
            }
            if (!$confirme) {
                flash('danger', 'Ce lien de vérification est invalide ou expiré.');
                Flight::redirect('/verification-email');
                return;
            }
        } catch (PDOException $exception) {
            error_log('Échec de confirmation de l’adresse e-mail : ' . $exception->getMessage());
            flash('danger', 'Cette adresse ne peut pas être utilisée. Vérifie le profil et réessaie.');
            Flight::redirect('/verification-email');
            return;
        }

        $urlRetour = '/connexion';
        if (isset($_SESSION['user']['id'])) {
            $utilisateur = (new UtilisateurModel(Flight::db()))
                ->trouverParId((int) $_SESSION['user']['id']);
            if ($utilisateur) {
                $_SESSION['user']['email'] = $utilisateur['email'];
                $urlRetour = '/compte';
            }
        }

        flash('success', 'Ton adresse e-mail a été vérifiée.');
        Flight::redirect($urlRetour);
    }

    public static function renvoyerDepuisCompte(): void
    {
        self::definirEntetesPrivees();
        $id = (int) ($_SESSION['user']['id'] ?? 0);
        if ($id < 1 || (int) ($_SESSION['user']['role'] ?? 0) !== 1) {
            flash('danger', 'Connecte-toi pour renvoyer ce lien.');
            Flight::redirect('/connexion');
            return;
        }
        if (!csrf_verifier()) {
            flash('danger', 'Action non autorisée.');
            Flight::redirect('/compte');
            return;
        }

        try {
            $utilisateur = (new UtilisateurModel(Flight::db()))->trouverParId($id);
            if (!$utilisateur || empty($utilisateur['pending_email'])) {
                flash('danger', 'Aucun changement d’adresse n’est en attente.');
                Flight::redirect('/compte');
                return;
            }

            $verification = self::modele();
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $adresseIp = filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'inconnue';
            if (!$verification->enregistrerDemande($adresseIp)) {
                flash('danger', 'Trop de demandes. Réessaie dans 15 minutes.');
                Flight::redirect('/compte');
                return;
            }

            if (!self::envoyerLien($id, $utilisateur['pending_email'])) {
                error_log('Échec du renvoi du courriel de vérification de changement d’adresse.');
                flash('danger', 'Le courriel n’a pas pu être envoyé. Réessaie plus tard.');
                Flight::redirect('/compte');
                return;
            }
        } catch (PDOException $exception) {
            error_log('Échec du renvoi de vérification depuis le compte : ' . $exception->getMessage());
            flash('danger', 'Le lien n’a pas pu être renvoyé. Réessaie plus tard.');
            Flight::redirect('/compte');
            return;
        }

        flash('success', 'Un nouveau lien a été envoyé à la nouvelle adresse.');
        Flight::redirect('/compte');
    }

    /** @return array{misAJour: bool, courrielEnvoye: bool} */
    public static function demanderChangementAdresse(
        int $idUtilisateur,
        string $username,
        string $email
    ): array {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $dateExpiration = gmdate('Y-m-d H:i:s', time() + 1800);
        $misAJour = (new UtilisateurModel(Flight::db()))->demanderChangementEmailClient(
            $idUtilisateur,
            $username,
            $email,
            $tokenHash,
            $dateExpiration
        );
        if (!$misAJour) {
            return ['misAJour' => false, 'courrielEnvoye' => false];
        }

        return ['misAJour' => true, 'courrielEnvoye' => self::envoyerCourriel($email, $token)];
    }

    private static function envoyerLien(int $idUtilisateur, string $email): bool
    {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $dateExpiration = gmdate('Y-m-d H:i:s', time() + 1800);
        self::modele()->creerJeton($idUtilisateur, $email, $tokenHash, $dateExpiration);

        return self::envoyerCourriel($email, $token);
    }

    private static function envoyerCourriel(string $email, string $token): bool
    {
        return VerificationEmailMailer::envoyerLien($email, $token);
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
}
