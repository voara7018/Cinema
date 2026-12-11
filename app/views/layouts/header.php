<!doctype html>
<html lang="<?= e(langue_courante()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? 'Cinéma') ?> - Cinéplex</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="barre">
    <a class="logo" href="/">CINÉPLEX</a>
    <nav aria-label="Navigation principale">
        <?php if (!empty($_SESSION['user']) && (int) ($_SESSION['user']['role'] ?? 0) === 1): ?>
            <a href="/"><?= e(texte('sessions')) ?></a>
            <a href="/reservations"><?= e(texte('my_reservations')) ?></a>
            <a href="/compte"><?= e(texte('my_account')) ?></a>
            <span><?= e($_SESSION['user']['username'] ?? '') ?></span>
            <form class="inline" method="post" action="/deconnexion">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <button class="lien" type="submit"><?= e(texte('logout')) ?></button>
            </form>
        <?php else: ?>
            <a href="/"><?= e(texte('cinema_sessions')) ?></a>
            <a href="/connexion"><?= e(texte('visitor_login')) ?></a>
            <a href="/inscription"><?= e(texte('signup')) ?></a>
        <?php endif; ?>
    </nav>
</header>
<p id="connection-status" class="etat-connexion" role="status" aria-live="polite" hidden></p>
<main class="conteneur">
<?php require __DIR__ . '/breadcrumbs.php'; ?>
<?php if (!empty($_SESSION['flash'])): $message = $_SESSION['flash']; unset($_SESSION['flash']); ?>
    <div class="alerte <?= e($message['type']) ?>"><?= e($message['message']) ?></div>
<?php endif; ?>
