<?php require __DIR__ . '/../layouts/header.php'; ?>

<section class="carte formulaire">
    <p class="sur-titre">ESPACE CLIENT</p>

    <h1><?= e($titre ?? 'Mot de passe oublié') ?></h1>
    <p>
        Tu as oublié ton mot de passe ?
        Saisis ton adresse e-mail pour recevoir un lien de réinitialisation.
    </p>

    <form method="post" action="/mdp_oublie">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label>
            Adresse e-mail
            <input type="email" name="email" required maxlength="150" autocomplete="email">
        </label>
        <button class="bouton" type="submit">Envoyer le lien</button>
        <p><a href="/connexion">Retour à la connexion</a></p>
    </form>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>