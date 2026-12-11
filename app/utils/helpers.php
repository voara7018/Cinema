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

function langue_courante(): string
{
    $langue = $_SESSION['user']['langue'] ?? 'fr';
    return in_array($langue, ['fr', 'en'], true) ? $langue : 'fr';
}

function texte(string $cle): string
{
    $traductions = [
        'fr' => [
            'sessions' => 'Séances et réservation',
            'my_reservations' => 'Mes réservations / tickets',
            'my_account' => 'Mon compte',
            'logout' => 'Déconnexion',
            'cinema_sessions' => 'Séances',
            'visitor_login' => 'Connexion visiteur',
            'signup' => 'Inscription',
            'account_preferences' => 'Préférences',
            'language' => 'Langue',
            'notifications' => 'Activer les notifications',
            'save_preferences' => 'Enregistrer les préférences',
        ],
        'en' => [
            'sessions' => 'Showtimes and booking',
            'my_reservations' => 'My bookings / tickets',
            'my_account' => 'My account',
            'logout' => 'Log out',
            'cinema_sessions' => 'Showtimes',
            'visitor_login' => 'Customer login',
            'signup' => 'Sign up',
            'account_preferences' => 'Preferences',
            'language' => 'Language',
            'notifications' => 'Enable notifications',
            'save_preferences' => 'Save preferences',
        ],
    ];

    return $traductions[langue_courante()][$cle] ?? $cle;
}

function journaliser_action(
    string $action,
    string $entite,
    ?int $idEntite = null,
    ?string $details = null,
    ?int $idUtilisateurOverride = null
): void
{
    $idUtilisateur = $idUtilisateurOverride
        ?? (isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null);
    (new \app\models\JournalActionModel(Flight::db()))->enregistrer(
        $idUtilisateur,
        $action,
        $entite,
        $idEntite,
        $details
    );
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

/**
 * Contrôle les informations d'un client (inscription ou fiche admin) et renvoie les erreurs par champ.
 *
 * @param string|null $motDePasse null = mot de passe non contrôlé (modification d'un client existant)
 * @param int|null $idExclu identifiant du client modifié, pour ne pas le comparer à lui-même
 * @param string $messageNomPris texte affiché si le nom d'utilisateur existe déjà
 * @return array<string, string>
 */
function valider_client(
    \app\models\UtilisateurModel $modele,
    string $username,
    string $email,
    string $telephone,
    ?string $motDePasse,
    ?int $idExclu,
    string $messageNomPris
): array {
    $erreurs = [];

    if (strlen($username) < 3 || strlen($username) > 100) {
        $erreurs['username'] = 'Le nom doit contenir entre 3 et 100 caractères.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $erreurs['email'] = 'Adresse e-mail invalide.';
    }
    if ($motDePasse !== null && (strlen($motDePasse) < 8 || strlen($motDePasse) > 72)) {
        $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir entre 8 et 72 caractères.';
    }
    if ($telephone !== '' && !preg_match('/^[0-9+(). -]{6,20}$/', $telephone)) {
        $erreurs['telephone'] = 'Numéro de téléphone invalide.';
    }
    // Les contrôles d'unicité ne sont faits que si le format est correct
    if (!isset($erreurs['email']) && $modele->emailExiste($email, $idExclu)) {
        $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
    }
    if (!isset($erreurs['username']) && $modele->usernameExiste($username, $idExclu)) {
        $erreurs['username'] = $messageNomPris;
    }

    return $erreurs;
}

/**
 * Formate une durée en minutes : 105 → « 1h45 », 45 → « 45 min ».
 */
function formater_duree(int $minutes): string
{
    $heures = intdiv(max(0, $minutes), 60);
    $reste = max(0, $minutes) % 60;

    return $heures > 0 ? sprintf('%dh%02d', $heures, $reste) : sprintf('%d min', $reste);
}
