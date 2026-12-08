<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? 'Cinéma') ?> - Cinéplex</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="barre">
    <a class="logo" href="/">CINÉPLEX</a>
    <nav>
        <a href="/">Accueil</a>
        <?php if (!empty($_SESSION['user'])): ?>
            <?php if ((int) $_SESSION['user']['role'] === 2): ?><a href="/backoffice/clients">Backoffice</a><?php endif; ?>
            <span><?= e($_SESSION['user']['username']) ?></span>
            <form class="inline" method="post" action="/deconnexion">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <button class="lien" type="submit">Déconnexion</button>
            </form>
        <?php else: ?>
            <a href="/connexion">Connexion visiteur</a>
            <a href="/inscription">Inscription</a>
            <a href="/gestionnaire/connexion">Espace gestionnaire</a>
        <?php endif; ?>
    </nav>
</header>
<main class="conteneur">
<?php if (!empty($_SESSION['flash'])): $message = $_SESSION['flash']; unset($_SESSION['flash']); ?>
    <div class="alerte <?= e($message['type']) ?>"><?= e($message['message']) ?></div>
<?php endif; ?>
