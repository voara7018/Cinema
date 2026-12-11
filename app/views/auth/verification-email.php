<?php require __DIR__ . '/../layouts/header.php'; ?>
<section class="carte formulaire">
    <h1>Vérifier mon adresse e-mail</h1>
    <p>Saisis l’adresse utilisée à l’inscription pour recevoir un nouveau lien de vérification.</p>
    <form method="post" action="/verification-email">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label for="email">Adresse e-mail</label>
        <input id="email" type="email" name="email" required maxlength="150" autocomplete="email"
               value="<?= e($email ?? '') ?>"
               <?= isset($erreurs['email']) ? 'aria-invalid="true" aria-describedby="email-erreur"' : '' ?>>
        <?php if (!empty($erreurs['email'])): ?>
            <p class="erreur-champ" id="email-erreur" role="alert"><?= e($erreurs['email']) ?></p>
        <?php endif; ?>
        <button class="bouton" type="submit">Renvoyer le lien</button>
    </form>
    <p><a href="/connexion">Retour à la connexion</a></p>
</section>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
