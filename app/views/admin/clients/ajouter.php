<?php require __DIR__ . '/../../layouts/admin-header.php'; ?>
<section class="carte formulaire">
    <h1>Ajouter un client</h1>
    <?php if (!empty($erreurs)): ?><div class="alerte danger"><ul><?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="/admin/clients/ajouter">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label>Nom d'utilisateur<input name="username" required minlength="3" maxlength="100" value="<?= e($saisie['username'] ?? '') ?>"></label>
        <label>Adresse e-mail<input type="email" name="email" required maxlength="150" value="<?= e($saisie['email'] ?? '') ?>"></label>
        <label>Téléphone<input name="telephone" maxlength="20" value="<?= e($saisie['telephone'] ?? '') ?>"></label>
        <label>Mot de passe provisoire<input type="password" name="mot_de_passe" required minlength="8" maxlength="72" autocomplete="new-password"></label>
        <button class="bouton" type="submit">Ajouter le client</button>
        <a class="retour" href="/admin/clients">Annuler</a>
    </form>
</section>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
