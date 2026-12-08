<?php require __DIR__ . '/../layouts/header.php'; ?>
<section class="carte formulaire">
    <h1>Créer un compte client</h1>
    <?php if (!empty($erreurs)): ?><div class="alerte danger"><ul><?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="/inscription">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label>Nom d'utilisateur<input name="username" required minlength="3" maxlength="100" value="<?= old('username') ?>"></label>
        <label>Adresse e-mail<input type="email" name="email" required maxlength="150" value="<?= old('email') ?>"></label>
        <label>Téléphone (facultatif)<input name="telephone" maxlength="20" value="<?= old('telephone') ?>"></label>
        <label>Mot de passe<input type="password" name="mot_de_passe" required minlength="8" maxlength="72" autocomplete="new-password"></label>
        <button class="bouton" type="submit">Créer mon compte</button>
    </form>
    <p>Déjà inscrit ? <a href="/connexion">Se connecter</a></p>
</section>
<?php nettoyer_saisie(); require __DIR__ . '/../layouts/footer.php'; ?>
