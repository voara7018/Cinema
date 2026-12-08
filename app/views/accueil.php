<?php require __DIR__ . '/layouts/header.php'; ?>
<section class="hero">
    <p class="sur-titre">VOTRE CINÉMA, EN QUELQUES CLICS</p>
    <h1>Le cinéma commence ici.</h1>
    <p>Crée ton compte pour préparer tes prochaines séances et réserver tes tickets en ligne.</p>
    <?php if (empty($_SESSION['user'])): ?>
        <a class="bouton" href="/inscription">Créer un compte</a>
        <a class="bouton secondaire" href="/connexion">Connexion visiteur</a>
        <a class="bouton secondaire" href="/gestionnaire/connexion">Espace gestionnaire</a>
    <?php elseif ((int) $_SESSION['user']['role'] === 2): ?>
        <a class="bouton" href="/backoffice/clients">Accéder au backoffice</a>
    <?php else: ?>
        <a class="bouton" href="/">Espace visiteur</a>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/layouts/footer.php'; ?>
