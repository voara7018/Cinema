<?php
declare(strict_types=1);

namespace app\utils;

final class EmailMailer
{
    public static function envoyer(string $email, string $sujet, string $message, string $prefixe): bool
    {
        $mode = getenv('CINEMA_RESET_MAIL_MODE') ?: 'mail';
        if ($mode === 'simulated') {
            return self::ecrireCourrielSimule($email, $sujet, $message, $prefixe);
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

    private static function ecrireCourrielSimule(
        string $email,
        string $sujet,
        string $message,
        string $prefixe
    ): bool {
        $chemin = tempnam(sys_get_temp_dir(), $prefixe);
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

        error_log('Courriel simulé disponible dans ' . $chemin);
        return true;
    }
}
