<?php require __DIR__ . '/../layouts/header.php'; ?>
<?php
$saisie = $saisie ?? [];
$erreurs = $erreurs ?? [];
?>
<section class="carte formulaire">
    <h1><?= e($titre ?? 'Connexion') ?></h1>
    <p>Connectez-vous pour préparer vos séances et réserver vos tickets.</p>
    <?php if (!empty($erreurs['general'])): ?><div class="alerte danger" role="alert"><?= e($erreurs['general']) ?></div><?php endif; ?>
    <form method="post" action="/connexion">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <?php if (!empty($jetonFormulaire)): ?><input type="hidden" name="_reprise" value="<?= e($jetonFormulaire) ?>"><?php endif; ?>
        <label>Adresse e-mail<input type="email" name="email" required maxlength="150" autocomplete="username" value="<?= e($saisie['email'] ?? '') ?>"></label>
        <label>Mot de passe<input type="password" name="mot_de_passe" required autocomplete="current-password"></label>
        <button class="bouton" type="submit">Se connecter</button>
        <p><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></p>
    </form>
    <p>Adresse non vérifiée ? <a href="/verification-email">Renvoyer le lien de vérification</a></p>
    <p>Pas encore de compte ? <a href="/inscription">Créer un compte visiteur</a></p>
</section>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
