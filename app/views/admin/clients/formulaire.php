<?php require __DIR__ . '/../../layouts/admin-header.php'; ?>
<section class="carte formulaire">
    <h1>Modifier le client</h1>
    <?php if (!empty($erreurs)): ?><div class="alerte danger"><ul><?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="/admin/clients/<?= (int) $client['id_utilisateur'] ?>/modifier">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label>Nom d'utilisateur<input name="username" required minlength="3" maxlength="100" value="<?= e($client['username']) ?>"></label>
        <label>Adresse e-mail<input type="email" name="email" required maxlength="150" value="<?= e($client['email']) ?>"></label>
        <label>Téléphone<input name="telephone" maxlength="20" value="<?= e($client['telephone']) ?>"></label>
        <button class="bouton" type="submit">Enregistrer</button>
        <a class="retour" href="/admin/clients/<?= (int) $client['id_utilisateur'] ?>">Annuler</a>
    </form>
</section>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
