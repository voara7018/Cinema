<?php require __DIR__ . '/../layouts/header.php'; ?>
<section class="carte formulaire">
    <p class="sur-titre"><?= ($type ?? 'visiteur') === 'gestionnaire' ? 'ESPACE PROFESSIONNEL' : 'ESPACE CLIENT' ?></p>
    <h1><?= e($titre ?? 'Connexion') ?></h1>
    <p><?= ($type ?? 'visiteur') === 'gestionnaire'
        ? 'Connectez-vous pour accéder à la gestion du cinéma.'
        : 'Connectez-vous pour préparer vos séances et réserver vos tickets.' ?></p>
    <form method="post" action="<?= ($type ?? 'visiteur') === 'gestionnaire' ? '/gestionnaire/connexion' : '/connexion' ?>">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label>Adresse e-mail<input type="email" name="email" required maxlength="150" autocomplete="username"></label>
        <label>Mot de passe<input type="password" name="mot_de_passe" required autocomplete="current-password"></label>
        <button class="bouton" type="submit">Se connecter</button>
    </form>
    <?php if (($type ?? 'visiteur') === 'visiteur'): ?>
        <p>Pas encore de compte ? <a href="/inscription">Créer un compte visiteur</a></p>
        <p>Vous êtes gestionnaire ? <a href="/gestionnaire/connexion">Connexion gestionnaire</a></p>
    <?php else: ?>
        <p><a href="/connexion">Retour à la connexion visiteur</a></p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
