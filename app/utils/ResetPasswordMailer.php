<?php
declare(strict_types=1);

namespace app\utils;

final class ResetPasswordMailer
{
    public static function envoyer(string $email, string $url): bool
    {
        $sujet = 'Réinitialisation de ton mot de passe Cinéplex';
        $message = "Pour choisir un nouveau mot de passe, ouvre ce lien dans les 30 prochaines minutes :\n\n"
            . $url;

        $mode = getenv('CINEMA_RESET_MAIL_MODE') ?: 'mail';
        if ($mode === 'simulated') {
            return self::ecrireCourrielSimule($email, $sujet, $message);
        }
        if ($mode !== 'mail') {
            return false;
        }

        $expediteur = getenv('CINEMA_RESET_MAIL_FROM') ?: 'no-reply@localhost';
        if (str_contains($expediteur, "\r") || str_contains($expediteur, "\n")) {
            return false;
        }

        return mail(
            $email,
            $sujet,
            $message,
            "From: {$expediteur}\r\nContent-Type: text/plain; charset=UTF-8"
        );
    }

    private static function ecrireCourrielSimule(string $email, string $sujet, string $message): bool
    {
        $chemin = tempnam(sys_get_temp_dir(), 'cineplex-reset-email-');
        if ($chemin === false) {
            return false;
        }

        if (!chmod($chemin, 0600)) {
            unlink($chemin);
            return false;
        }

        $contenu = "À : {$email}\nSujet : {$sujet}\n\n{$message}\n";
        if (file_put_contents($chemin, $contenu, LOCK_EX) === false) {
            unlink($chemin);
            return false;
        }

        error_log('Courriel simulé de réinitialisation disponible dans ' . $chemin);
        return true;
    }
}
