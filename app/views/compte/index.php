<?php require __DIR__ . '/../layouts/header.php'; ?>
<section class="carte formulaire compte-page">
    <h1>Mon compte</h1>
    <p>Consulte et modifie les informations de ton compte visiteur.</p>

    <section aria-labelledby="preferences-titre">
        <h2 id="preferences-titre"><?= e(texte('account_preferences')) ?></h2>
        <form method="post" action="/compte/preferences">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <label for="langue"><?= e(texte('language')) ?></label>
            <select id="langue" name="langue">
                <option value="fr" <?= $preferences['langue'] === 'fr' ? 'selected' : '' ?>>Français</option>
                <option value="en" <?= $preferences['langue'] === 'en' ? 'selected' : '' ?>>English</option>
            </select>
            <label>
                <input type="checkbox" name="notifications" value="1"
                    <?= $preferences['notifications'] ? 'checked' : '' ?>>
                <?= e(texte('notifications')) ?>
            </label>
            <button class="bouton" type="submit"><?= e(texte('save_preferences')) ?></button>
        </form>
    </section>

    <section aria-labelledby="profil-titre">
        <h2 id="profil-titre">Informations personnelles</h2>
        <?php if (!empty($erreursProfil['general'])): ?>
            <div class="alerte danger" role="alert"><?= e($erreursProfil['general']) ?></div>
        <?php endif; ?>
        <form method="post" action="/compte/modifier">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <?php if (!empty($jetonProfil)): ?><input type="hidden" name="_reprise_profil" value="<?= e($jetonProfil) ?>"><?php endif; ?>
            <label for="username">Nom d’utilisateur</label>
            <input id="username" name="username" required minlength="3" maxlength="100"
                   value="<?= e($saisieProfil['username'] ?? $utilisateur['username']) ?>"
                   <?= isset($erreursProfil['username']) ? 'aria-invalid="true" aria-describedby="username-erreur"' : '' ?>>
            <?php if (!empty($erreursProfil['username'])): ?>
                <p class="erreur-champ" id="username-erreur" role="alert"><?= e($erreursProfil['username']) ?></p>
            <?php endif; ?>

            <label for="email">Adresse e-mail</label>
            <input id="email" type="email" name="email" required maxlength="150"
                   value="<?= e($saisieProfil['email'] ?? $utilisateur['email']) ?>"
                   <?= isset($erreursProfil['email']) ? 'aria-invalid="true" aria-describedby="email-erreur"' : '' ?>>
            <?php if (!empty($erreursProfil['email'])): ?>
                <p class="erreur-champ" id="email-erreur" role="alert"><?= e($erreursProfil['email']) ?></p>
            <?php endif; ?>

            <button class="bouton" type="submit">Enregistrer les informations</button>
        </form>
        <?php if (!empty($utilisateur['pending_email'])): ?>
            <p role="status">
                L’adresse actuelle reste <?= e($utilisateur['email']) ?> jusqu’à la confirmation de
                <?= e($utilisateur['pending_email']) ?>.
            </p>
            <form method="post" action="/compte/renvoyer-verification-email">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <button class="bouton" type="submit">Renvoyer le lien à la nouvelle adresse</button>
            </form>
        <?php endif; ?>
    </section>

    <section aria-labelledby="mot-de-passe-titre">
        <h2 id="mot-de-passe-titre">Changer le mot de passe</h2>
        <p>Confirme ton ancien mot de passe pour en choisir un nouveau.</p>
        <?php if (!empty($erreursMotDePasse['general'])): ?>
            <div class="alerte danger" role="alert"><?= e($erreursMotDePasse['general']) ?></div>
        <?php endif; ?>
        <form method="post" action="/compte/mot-de-passe">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <?php if (!empty($jetonMotDePasse)): ?><input type="hidden" name="_reprise_mot_de_passe" value="<?= e($jetonMotDePasse) ?>"><?php endif; ?>
            <label for="mot-de-passe-actuel">Ancien mot de passe</label>
            <input id="mot-de-passe-actuel" type="password" name="mot_de_passe_actuel" required
                   autocomplete="current-password"
                   <?= isset($erreursMotDePasse['mot_de_passe_actuel']) ? 'aria-invalid="true" aria-describedby="mot-de-passe-actuel-erreur"' : '' ?>>
            <?php if (!empty($erreursMotDePasse['mot_de_passe_actuel'])): ?>
                <p class="erreur-champ" id="mot-de-passe-actuel-erreur" role="alert"><?= e($erreursMotDePasse['mot_de_passe_actuel']) ?></p>
            <?php endif; ?>

            <label for="nouveau-mot-de-passe">Nouveau mot de passe</label>
            <input id="nouveau-mot-de-passe" type="password" name="nouveau_mot_de_passe"
                   required minlength="8" maxlength="72" autocomplete="new-password"
                   <?= isset($erreursMotDePasse['nouveau_mot_de_passe']) ? 'aria-invalid="true" aria-describedby="nouveau-mot-de-passe-erreur"' : '' ?>>
            <?php if (!empty($erreursMotDePasse['nouveau_mot_de_passe'])): ?>
                <p class="erreur-champ" id="nouveau-mot-de-passe-erreur" role="alert"><?= e($erreursMotDePasse['nouveau_mot_de_passe']) ?></p>
            <?php endif; ?>

            <label for="confirmation-mot-de-passe">Confirmer le nouveau mot de passe</label>
            <input id="confirmation-mot-de-passe" type="password" name="confirmation_mot_de_passe"
                   required minlength="8" maxlength="72" autocomplete="new-password"
                   <?= isset($erreursMotDePasse['confirmation_mot_de_passe']) ? 'aria-invalid="true" aria-describedby="confirmation-mot-de-passe-erreur"' : '' ?>>
            <?php if (!empty($erreursMotDePasse['confirmation_mot_de_passe'])): ?>
                <p class="erreur-champ" id="confirmation-mot-de-passe-erreur" role="alert"><?= e($erreursMotDePasse['confirmation_mot_de_passe']) ?></p>
            <?php endif; ?>

            <button class="bouton" type="submit">Modifier le mot de passe</button>
        </form>
    </section>
</section>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
