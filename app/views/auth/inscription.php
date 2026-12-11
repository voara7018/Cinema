<?php require __DIR__ . '/../layouts/header.php'; ?>
<?php
$saisie = $saisie ?? [];
$erreurs = $erreurs ?? [];
?>
<section class="carte formulaire">
    <h1>Créer un compte</h1>
    <p>Ton compte sera créé après la confirmation de ton adresse e-mail. Le lien expire après 30 minutes.</p>
    <?php if (!empty($erreurs)): ?><div class="alerte danger" role="alert"><ul><?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="/inscription">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <?php if ($jetonFormulaire): ?><input type="hidden" name="_reprise" value="<?= e($jetonFormulaire) ?>"><?php endif; ?>
        <label for="username">Nom d'utilisateur</label>
        <input id="username" name="username" required minlength="3" maxlength="100" value="<?= e($saisie['username'] ?? '') ?>"
               <?= isset($erreurs['username']) ? 'aria-invalid="true" aria-describedby="username-erreur"' : '' ?>>
        <?php if (!empty($erreurs['username'])): ?><p class="erreur-champ" id="username-erreur" role="alert"><?= e($erreurs['username']) ?></p><?php endif; ?>
        <label for="email">Adresse e-mail</label>
        <input id="email" type="email" name="email" required maxlength="150" value="<?= e($saisie['email'] ?? '') ?>"
               <?= isset($erreurs['email']) ? 'aria-invalid="true" aria-describedby="email-erreur"' : '' ?>>
        <?php if (!empty($erreurs['email'])): ?><p class="erreur-champ" id="email-erreur" role="alert"><?= e($erreurs['email']) ?></p><?php endif; ?>
        <label for="telephone">Téléphone (facultatif)</label>
        <input id="telephone" name="telephone" maxlength="20" value="<?= e($saisie['telephone'] ?? '') ?>"
               <?= isset($erreurs['telephone']) ? 'aria-invalid="true" aria-describedby="telephone-erreur"' : '' ?>>
        <?php if (!empty($erreurs['telephone'])): ?><p class="erreur-champ" id="telephone-erreur" role="alert"><?= e($erreurs['telephone']) ?></p><?php endif; ?>
        <label for="mot_de_passe">Mot de passe</label>
        <input id="mot_de_passe" type="password" name="mot_de_passe" required minlength="8" maxlength="72" autocomplete="new-password"
               <?= isset($erreurs['mot_de_passe']) ? 'aria-invalid="true" aria-describedby="mot-de-passe-erreur"' : '' ?>>
        <?php if (!empty($erreurs['mot_de_passe'])): ?><p class="erreur-champ" id="mot-de-passe-erreur" role="alert"><?= e($erreurs['mot_de_passe']) ?></p><?php endif; ?>
        <button class="bouton" type="submit">Créer mon compte</button>
    </form>
    <p>Déjà inscrit ? <a href="/connexion">Se connecter</a></p>
</section>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
