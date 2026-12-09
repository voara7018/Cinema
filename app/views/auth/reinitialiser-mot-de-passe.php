<?php require __DIR__ . '/../layouts/header.php'; ?>
<section class="carte formulaire">
    <h1>Choisir un nouveau mot de passe</h1>
    <?php if (!$valide): ?>
        <div class="alerte danger" role="alert">Ce lien est invalide, expiré ou déjà utilisé.</div>
        <p><a href="/mot-de-passe-oublie">Demander un nouveau lien</a></p>
    <?php else: ?>
        <form method="post" action="/reinitialiser-mot-de-passe">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <label for="nouveau-mot-de-passe">Nouveau mot de passe</label>
            <input id="nouveau-mot-de-passe" type="password" name="nouveau_mot_de_passe"
                   required minlength="6" 
                   <?= isset($erreurs['nouveau_mot_de_passe']) ? 'aria-invalid="true" aria-describedby="nouveau-mot-de-passe-erreur"' : '' ?>>
            <?php if (!empty($erreurs['nouveau_mot_de_passe'])): ?>
                <p class="erreur-champ" id="nouveau-mot-de-passe-erreur" role="alert"><?= e($erreurs['nouveau_mot_de_passe']) ?></p>
            <?php endif; ?>

            <label for="confirmation-mot-de-passe">Confirmer le nouveau mot de passe</label>
            <input id="confirmation-mot-de-passe" type="password" name="confirmation_mot_de_passe"
                   required minlength="6"
                   <?= isset($erreurs['confirmation_mot_de_passe']) ? 'aria-invalid="true" aria-describedby="confirmation-mot-de-passe-erreur"' : '' ?>>
            <?php if (!empty($erreurs['confirmation_mot_de_passe'])): ?>
                <p class="erreur-champ" id="confirmation-mot-de-passe-erreur" role="alert"><?= e($erreurs['confirmation_mot_de_passe']) ?></p>
            <?php endif; ?>

            <button class="bouton" type="submit">Réinitialiser le mot de passe</button>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
