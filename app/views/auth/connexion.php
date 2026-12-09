<?php require __DIR__ . '/../layouts/header.php'; ?>
<section class="carte formulaire">
    <p class="sur-titre">ESPACE CLIENT</p>
    <h1><?= e($titre ?? 'Connexion') ?></h1>
    <p>Connectez-vous pour préparer vos séances et réserver vos tickets.</p>
    <form method="post" action="/connexion">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label>Adresse e-mail<input type="email" name="email" required maxlength="150" autocomplete="username" value="<?= old('email') ?>"></label>
        <label>Mot de passe<input type="password" name="mot_de_passe" required autocomplete="current-password"></label>
        <button class="bouton" type="submit">Se connecter</button>
        <p><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></p>
    </form>
    <p>Pas encore de compte ? <a href="/inscription">Créer un compte visiteur</a></p>
</section>
<?php nettoyer_saisie(); ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
