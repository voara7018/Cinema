<!doctype html>
<html lang="<?= e(langue_courante()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? 'Administration') ?> - Cinéplex Admin</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="barre">
    <a class="logo" href="/admin/">CINÉPLEX ADMIN</a>
    <nav aria-label="Navigation d’administration">
        <?php if (!empty($_SESSION['user']) && (int) ($_SESSION['user']['role'] ?? 0) === 2): ?>
            <a href="/admin/">Tableau de bord</a>
            <a href="/admin/seances">Séances</a>
            <a href="/admin/reservations">Réservations</a>
            <a href="/admin/clients">Clients</a>
            <a href="/admin/films">Films</a>
            <a href="/admin/corbeille">Corbeille</a>
            <a href="/admin/journal">Journal</a>
            <span><?= e($_SESSION['user']['username'] ?? '') ?></span>
            <form class="inline" method="post" action="/admin/deconnexion">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <button class="lien" type="submit">Déconnexion</button>
            </form>
        <?php else: ?>
            <a href="/">Site visiteurs</a>
            <a href="/admin/connexion">Connexion admin</a>
        <?php endif; ?>
    </nav>


</header>
<p id="connection-status" class="etat-connexion" role="status" aria-live="polite" hidden></p>
<main class="conteneur">
<?php require __DIR__ . '/breadcrumbs.php'; ?>
<?php if (!empty($_SESSION['flash'])): $message = $_SESSION['flash']; unset($_SESSION['flash']); ?>
    <div class="alerte <?= e($message['type']) ?>"><?= e($message['message']) ?></div>
<?php endif; ?>
