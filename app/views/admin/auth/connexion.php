<?php require __DIR__ . '/../../layouts/admin-header.php'; ?>
<?php
$saisie = $saisie ?? [];
$erreurs = $erreurs ?? [];
?>
<section class="carte formulaire">
    <p class="sur-titre">ESPACE ADMINISTRATEUR</p>
    <h1><?= e($titre ?? 'Connexion administrateur') ?></h1>
    <p>Connectez-vous pour gérer les clients et les films.</p>
    <?php if (!empty($erreurs['general'])): ?><div class="alerte danger" role="alert"><?= e($erreurs['general']) ?></div><?php endif; ?>
    <form method="post" action="/admin/connexion">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <?php if (!empty($jetonFormulaire)): ?><input type="hidden" name="_reprise" value="<?= e($jetonFormulaire) ?>"><?php endif; ?>
        <label>Adresse e-mail<input type="email" name="email" required maxlength="150" autocomplete="username" value="<?= e($saisie['email'] ?? '') ?>"></label>
        <label>Mot de passe<input type="password" name="mot_de_passe" required autocomplete="current-password"></label>
        <button class="bouton" type="submit">Se connecter</button>
    </form>
</section>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
