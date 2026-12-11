<?php
declare(strict_types=1);

namespace app\utils;

final class ResetPasswordMailer
{
    public static function envoyer(string $email, string $url): bool
    {
        $sujet = 'Réinitialisation de ton mot de passe Cinéplex';
        $message = "Pour choisir un nouveau mot de passe, ouvre ce lien dans les 5 prochaines minutes :\n\n"
            . $url;
        return EmailMailer::envoyer($email, $sujet, $message, 'cineplex-reset-email-');
    }
}
