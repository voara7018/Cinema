<?php
declare(strict_types=1);

namespace app\utils;

final class VerificationEmailMailer
{
    public static function envoyerLien(string $email, string $token): bool
    {
        $urlBase = getenv('CINEMA_PUBLIC_URL') ?: 'http://localhost:8000';
        $url = rtrim($urlBase, '/') . '/verification-email/confirmer?token=' . rawurlencode($token);
        return self::envoyer($email, $url);
    }

    public static function envoyer(string $email, string $url): bool
    {
        $sujet = 'Vérification de ton adresse e-mail Cinéplex';
        $message = "Pour confirmer ton adresse e-mail, ouvre ce lien dans les 5 prochaines minutes :\n\n"
            . $url;

        return EmailMailer::envoyer($email, $sujet, $message, 'cineplex-verification-email-');
    }
}
