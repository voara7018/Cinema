<?php require __DIR__ . '/../../layouts/admin-header.php'; ?>
<?php
$saisie = $saisie ?? [];
$idSeance = (int) $idSeance;
?>
<section class="carte formulaire">
    <p class="sur-titre">ADMINISTRATION</p>
    <h1>Modifier une séance</h1>
    <p>Les séances ayant des billets réservés ne peuvent pas être modifiées afin de préserver les tickets existants.</p>
    <?php if (!empty($erreurs)): ?>
        <div class="alerte danger" role="alert">
            <ul><?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" action="/admin/seances/<?= $idSeance ?>/modifier">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <?php if (!empty($jetonFormulaire)): ?><input type="hidden" name="_reprise" value="<?= e($jetonFormulaire) ?>"><?php endif; ?>
        <label for="id_film">Film</label>
        <select id="id_film" name="id_film" required
                <?= isset($erreurs['id_film']) ? 'aria-invalid="true" aria-describedby="id-film-erreur"' : '' ?>>
            <option value="">Choisir un film</option>
            <?php foreach ($films as $film): ?>
                <option value="<?= (int) $film['id_film'] ?>"
                    <?= (string) ($saisie['id_film'] ?? '') === (string) $film['id_film'] ? 'selected' : '' ?>>
                    <?= e($film['titre']) ?> (<?= (int) $film['duree'] ?> min)
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($erreurs['id_film'])): ?><p class="erreur-champ" id="id-film-erreur" role="alert"><?= e($erreurs['id_film']) ?></p><?php endif; ?>

        <label for="id_salle">Salle</label>
        <select id="id_salle" name="id_salle" required
                <?= isset($erreurs['id_salle']) ? 'aria-invalid="true" aria-describedby="id-salle-erreur"' : '' ?>>
            <option value="">Choisir une salle</option>
            <?php foreach ($salles as $salle): ?>
                <option value="<?= (int) $salle['id_salle'] ?>"
                    <?= (string) ($saisie['id_salle'] ?? '') === (string) $salle['id_salle'] ? 'selected' : '' ?>>
                    <?= e($salle['nom_salle']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($erreurs['id_salle'])): ?><p class="erreur-champ" id="id-salle-erreur" role="alert"><?= e($erreurs['id_salle']) ?></p><?php endif; ?>

        <label for="date_heure_debut">Date et heure</label>
        <input id="date_heure_debut" type="datetime-local" name="date_heure_debut"
               min="<?= e($dateMin) ?>" value="<?= e($saisie['date_heure_debut'] ?? '') ?>"
               <?= isset($erreurs['date_heure_debut']) ? 'aria-invalid="true" aria-describedby="date-heure-erreur"' : '' ?> required>
        <?php if (!empty($erreurs['date_heure_debut'])): ?><p class="erreur-champ" id="date-heure-erreur" role="alert"><?= e($erreurs['date_heure_debut']) ?></p><?php endif; ?>
        <?php if (!empty($erreurs['general'])): ?><p class="erreur-champ" role="alert"><?= e($erreurs['general']) ?></p><?php endif; ?>
        <button class="bouton" type="submit">Enregistrer les modifications</button>
        <a class="retour" href="/admin/seances">Annuler</a>
    </form>
</section>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
