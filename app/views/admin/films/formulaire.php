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
        <?php if (!empty($jetonFormulaire)): ?><input type="hidden" name="_reprise" value="<?= e($jetonFormulaire) ?>"><?php endif; ?>
        <label>Titre
            <input name="titre" required maxlength="200" value="<?= $valeur('titre') ?>"
                   <?= isset($erreurs['titre']) ? 'aria-invalid="true" aria-describedby="titre-erreur"' : '' ?>>
        </label>
        <?php if (!empty($erreurs['titre'])): ?><p class="erreur-champ" id="titre-erreur" role="alert"><?= e($erreurs['titre']) ?></p><?php endif; ?>
        <fieldset class="genres-film">
            <legend>Genres</legend>
            <?php if (!empty($erreurs['genre_ids'])): ?><p class="erreur-champ" id="genres-erreur" role="alert"><?= e($erreurs['genre_ids']) ?></p><?php endif; ?>
            <?php if ($genresDisponibles): ?>
                <?php foreach ($genresDisponibles as $genre): ?>
                    <label>
                        <input type="checkbox" name="genre_ids[]" value="<?= (int) $genre['id_genre'] ?>"
                            <?= isset($erreurs['genre_ids']) ? 'aria-invalid="true" aria-describedby="genres-erreur"' : '' ?>
                            <?= in_array((int) $genre['id_genre'], $genresSelectionnes, true) ? 'checked' : '' ?>>
                        <?= e($genre['nom_genre']) ?>
                    </label>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Aucun genre n’est disponible.</p>
            <?php endif; ?>
        </fieldset>
        <label>Réalisateur
            <input name="realisateur" maxlength="150" value="<?= $valeur('realisateur') ?>"
                   <?= isset($erreurs['realisateur']) ? 'aria-invalid="true" aria-describedby="realisateur-erreur"' : '' ?>>
        </label>
        <?php if (!empty($erreurs['realisateur'])): ?><p class="erreur-champ" id="realisateur-erreur" role="alert"><?= e($erreurs['realisateur']) ?></p><?php endif; ?>
        <label>Durée (minutes)
            <input type="number" name="duree" min="1" step="1" required value="<?= $valeur('duree') ?>"
                   <?= isset($erreurs['duree']) ? 'aria-invalid="true" aria-describedby="duree-erreur"' : '' ?>>
        </label>
        <?php if (!empty($erreurs['duree'])): ?><p class="erreur-champ" id="duree-erreur" role="alert"><?= e($erreurs['duree']) ?></p><?php endif; ?>
        <label>Date de sortie
            <input type="date" name="date_sortie" value="<?= $valeur('date_sortie') ?>"
                   <?= isset($erreurs['date_sortie']) ? 'aria-invalid="true" aria-describedby="date-sortie-erreur"' : '' ?>>
        </label>
        <?php if (!empty($erreurs['date_sortie'])): ?><p class="erreur-champ" id="date-sortie-erreur" role="alert"><?= e($erreurs['date_sortie']) ?></p><?php endif; ?>
        <label>Disponible jusqu’au (facultatif)
            <input type="date" name="date_expiration" value="<?= $valeur('date_expiration') ?>"
                   <?= isset($erreurs['date_expiration']) ? 'aria-invalid="true" aria-describedby="date-expiration-erreur"' : '' ?>>
        </label>
        <?php if (!empty($erreurs['date_expiration'])): ?><p class="erreur-champ" id="date-expiration-erreur" role="alert"><?= e($erreurs['date_expiration']) ?></p><?php endif; ?>
        <label>Description
            <textarea name="description" rows="5"
                      <?= isset($erreurs['description']) ? 'aria-invalid="true" aria-describedby="description-erreur"' : '' ?>><?= $valeur('description') ?></textarea>
        </label>
        <?php if (!empty($erreurs['description'])): ?><p class="erreur-champ" id="description-erreur" role="alert"><?= e($erreurs['description']) ?></p><?php endif; ?>
        <label>Affiche (JPG, PNG, GIF ou WebP, 5 Mo maximum)
            <input type="file" name="affiche" accept="image/jpeg,image/png,image/gif,image/webp"
                   <?= isset($erreurs['affiche']) ? 'aria-invalid="true" aria-describedby="affiche-erreur"' : '' ?>>
        </label>
        <?php if (!empty($erreurs['affiche'])): ?><p class="erreur-champ" id="affiche-erreur" role="alert"><?= e($erreurs['affiche']) ?></p><?php endif; ?>
        <?php if (!empty($film['affiche'])): ?>
            <p>Affiche actuelle : <img class="mini-affiche" src="/assets/affiches/<?= e(basename((string) $film['affiche'])) ?>" alt=""></p>
        <?php endif; ?>
        <button class="bouton" type="submit">Enregistrer</button>
        <a class="retour" href="/admin/films">Annuler</a>
    </form>
</section>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
