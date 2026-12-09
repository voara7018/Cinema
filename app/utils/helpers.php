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


function enregistrer_etat_formulaire(
    string $cle,
    array $saisie,
    array $erreurs
): string
{
    $maintenant = time();
    $etats = is_array($_SESSION['etats_formulaires'] ?? null) ? $_SESSION['etats_formulaires'] : [];

    foreach ($etats as $cleEtat => $etat) {
        if (!is_array($etat) || (int) ($etat['expire'] ?? 0) < $maintenant) {
            unset($etats[$cleEtat]);
        }
    }

    $saisieSecurisee = [];
    foreach ($saisie as $champ => $valeur) {
        if (!is_string($champ) || preg_match('/password|mot_de_passe/i', $champ)) {
            continue;
        }
        if (is_scalar($valeur)) {
            $saisieSecurisee[$champ] = (string) $valeur;
        } elseif (is_array($valeur)) {
            $saisieSecurisee[$champ] = array_filter($valeur, 'is_scalar');
        }
    }

    $etats[$cle] = [
        'cle' => $cle,
        'saisie' => $saisieSecurisee,
        'erreurs' => $erreurs,
        'expire' => $maintenant + 1800,
    ];

    while (count($etats) > 20) {
        array_shift($etats);
    }

    $_SESSION['etats_formulaires'] = $etats;
    return '1';
}

/**
 * @return array{saisie: array<string, mixed>, erreurs: array<string, string>, jeton: ?string}
 */
function lire_etat_formulaire(string $cle, string $parametreJeton = '_reprise'): array
{
    if (!isset($_GET[$parametreJeton]) || $_GET[$parametreJeton] !== '1') {
        return ['saisie' => [], 'erreurs' => [], 'jeton' => null];
    }

    $etat = $_SESSION['etats_formulaires'][$cle] ?? null;
    if (
        !is_array($etat)
        || ($etat['cle'] ?? null) !== $cle
        || (int) ($etat['expire'] ?? 0) < time()
    ) {
        unset($_SESSION['etats_formulaires'][$cle]);
        return ['saisie' => [], 'erreurs' => [], 'jeton' => null];
    }

    return [
        'saisie' => is_array($etat['saisie'] ?? null) ? $etat['saisie'] : [],
        'erreurs' => is_array($etat['erreurs'] ?? null) ? $etat['erreurs'] : [],
        'jeton' => '1',
    ];
}

function url_reprise_formulaire(string $url, string $marqueur, string $parametreJeton = '_reprise'): string
{
    $query = $_GET;
    $query[$parametreJeton] = $marqueur;
    return $url . '?' . http_build_query($query);
}

/**
 * Ajoute un marqueur stable à l'URL initiale pour restaurer le formulaire après un retour arrière.
 *
 * @param array<int, string> $parametres
 */
function url_formulaire_canonique(string $url, array $parametres = ['_reprise']): ?string
{
    foreach ($parametres as $parametre) {
        if (($_GET[$parametre] ?? null) !== '1') {
            $query = $_GET;
            foreach ($parametres as $nom) {
                $query[$nom] = '1';
            }
            return $url . '?' . http_build_query($query);
        }
    }

    return null;
}

function nettoyer_etat_formulaire(string $cle): void
{
    unset($_SESSION['etats_formulaires'][$cle]);
}
