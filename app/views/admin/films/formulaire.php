<?php require __DIR__ . '/../../layouts/admin-header.php'; ?>
<?php
$film = $film ?? [];
$idFilm = $idFilm ?? null;
$genresDisponibles = $genresDisponibles ?? [];
$genresSelectionnes = array_map('intval', $film['genre_ids'] ?? []);
$valeur = static fn (string $champ): string => e(isset($film[$champ]) && is_scalar($film[$champ]) ? (string) $film[$champ] : '');
?>
<section class="carte formulaire">
    <p class="sur-titre">ADMINISTRATION</p>
    <h1><?= e($titre) ?></h1>
    <?php if (!empty($erreurs)): ?>
        <div class="alerte danger" role="alert">
            <ul><?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post"
          action="<?= $idFilm === null ? '/admin/films/ajouter' : '/admin/films/' . (int) $idFilm . '/modifier' ?>"
          enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label>Titre
            <input name="titre" required maxlength="200" value="<?= $valeur('titre') ?>">
        </label>
        <fieldset class="genres-film">
            <legend>Genres</legend>
            <?php if ($genresDisponibles): ?>
                <?php foreach ($genresDisponibles as $genre): ?>
                    <label>
                        <input type="checkbox" name="genre_ids[]" value="<?= (int) $genre['id_genre'] ?>"
                            <?= in_array((int) $genre['id_genre'], $genresSelectionnes, true) ? 'checked' : '' ?>>
                        <?= e($genre['nom_genre']) ?>
                    </label>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Aucun genre n’est disponible.</p>
            <?php endif; ?>
        </fieldset>
        <label>Réalisateur
            <input name="realisateur" maxlength="150" value="<?= $valeur('realisateur') ?>">
        </label>
        <label>Durée (minutes)
            <input type="number" name="duree" min="1" step="1" required value="<?= $valeur('duree') ?>">
        </label>
        <label>Date de sortie
            <input type="date" name="date_sortie" value="<?= $valeur('date_sortie') ?>">
        </label>
        <label>Disponible jusqu’au (facultatif)
            <input type="date" name="date_expiration" value="<?= $valeur('date_expiration') ?>">
        </label>
        <label>Description
            <textarea name="description" rows="5"><?= $valeur('description') ?></textarea>
        </label>
        <label>Affiche (JPG, PNG, GIF ou WebP, 5 Mo maximum)
            <input type="file" name="affiche" accept="image/jpeg,image/png,image/gif,image/webp">
        </label>
        <?php if (!empty($film['affiche'])): ?>
            <p>Affiche actuelle : <img class="mini-affiche" src="/assets/affiches/<?= e(basename((string) $film['affiche'])) ?>" alt=""></p>
        <?php endif; ?>
        <button class="bouton" type="submit">Enregistrer</button>
        <a class="retour" href="/admin/films">Annuler</a>
    </form>
</section>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
