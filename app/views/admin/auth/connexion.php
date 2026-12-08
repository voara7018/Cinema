<?php require __DIR__ . '/../../layouts/admin-header.php'; ?>
<section class="carte formulaire">
    <p class="sur-titre">ESPACE ADMINISTRATEUR</p>
    <h1><?= e($titre ?? 'Connexion administrateur') ?></h1>
    <p>Connectez-vous pour gérer les clients et les films.</p>
    <form method="post" action="/admin/connexion">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label>Adresse e-mail<input type="email" name="email" required maxlength="150" autocomplete="username" value="<?= old('email') ?>"></label>
        <label>Mot de passe<input type="password" name="mot_de_passe" required autocomplete="current-password"></label>
        <button class="bouton" type="submit">Se connecter</button>
    </form>
</section>
<?php nettoyer_saisie(); ?>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
