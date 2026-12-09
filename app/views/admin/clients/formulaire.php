<?php require __DIR__ . '/../../layouts/admin-header.php'; ?>
<section class="carte formulaire">
    <h1>Modifier le client</h1>
    <?php if (!empty($erreurs)): ?><div class="alerte danger" role="alert"><ul><?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="/admin/clients/<?= (int) $client['id_utilisateur'] ?>/modifier">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <?php if (!empty($jetonFormulaire)): ?><input type="hidden" name="_reprise" value="<?= e($jetonFormulaire) ?>"><?php endif; ?>
        <label for="username">Nom d'utilisateur</label>
        <input id="username" name="username" required minlength="3" maxlength="100" value="<?= e($client['username']) ?>"
               <?= isset($erreurs['username']) ? 'aria-invalid="true" aria-describedby="username-erreur"' : '' ?>>
        <?php if (!empty($erreurs['username'])): ?><p class="erreur-champ" id="username-erreur" role="alert"><?= e($erreurs['username']) ?></p><?php endif; ?>
        <label for="email">Adresse e-mail</label>
        <input id="email" type="email" name="email" required maxlength="150" value="<?= e($client['email']) ?>"
               <?= isset($erreurs['email']) ? 'aria-invalid="true" aria-describedby="email-erreur"' : '' ?>>
        <?php if (!empty($erreurs['email'])): ?><p class="erreur-champ" id="email-erreur" role="alert"><?= e($erreurs['email']) ?></p><?php endif; ?>
        <label for="telephone">Téléphone</label>
        <input id="telephone" name="telephone" maxlength="20" value="<?= e($client['telephone']) ?>"
               <?= isset($erreurs['telephone']) ? 'aria-invalid="true" aria-describedby="telephone-erreur"' : '' ?>>
        <?php if (!empty($erreurs['telephone'])): ?><p class="erreur-champ" id="telephone-erreur" role="alert"><?= e($erreurs['telephone']) ?></p><?php endif; ?>
        <button class="bouton" type="submit">Enregistrer</button>
        <a class="retour" href="/admin/clients/<?= (int) $client['id_utilisateur'] ?>">Annuler</a>
    </form>
</section>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
