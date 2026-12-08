<?php

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_verifier(): bool
{
    return isset($_POST['_csrf'], $_SESSION['csrf'])
        && is_string($_POST['_csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['_csrf']);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function old(string $key, string $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

function garder_saisie(array $champsAutorises = []): void
{
    $saisie = [];
    foreach ($_POST as $cle => $valeur) {
        if (
            !is_string($cle)
            || $cle === '_csrf'
            || preg_match('/password|mot_de_passe/i', $cle)
            || !is_scalar($valeur)
            || ($champsAutorises !== [] && !in_array($cle, $champsAutorises, true))
        ) {
            continue;
        }

        $saisie[$cle] = (string) $valeur;
    }

    $_SESSION['old'] = $saisie;
}

function nettoyer_saisie(): void
{
    unset($_SESSION['old']);
}
