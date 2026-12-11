<?php require __DIR__ . '/../../layouts/admin-header.php'; ?>
<?php
$films = $films ?? [];
$salles = $salles ?? [];
$seances = $seances ?? [];
$saisie = $saisie ?? [];
?>
<div class="entete-page">
    <div>
        <p class="sur-titre">ADMINISTRATION</p>
        <h1>Gestion des séances</h1>
    </div>
</div>

<section class="carte formulaire">
    <h2>Programmer une séance</h2>
    <?php require __DIR__ . '/../../partials/erreurs_generales.php'; ?>

    <?php if (!$films): ?>
        <p>Aucun film disponible. Ajoute d’abord un film ou vérifie sa date de disponibilité.</p>
    <?php elseif (!$salles): ?>
        <p>Aucune salle n’est configurée dans la base de données.</p>
    <?php else: ?>
        <form method="post" action="/admin/seances">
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
            <input
                id="date_heure_debut"
                type="datetime-local"
                name="date_heure_debut"
                min="<?= e($dateMin) ?>"
                value="<?= e($saisie['date_heure_debut'] ?? '') ?>"
                <?= isset($erreurs['date_heure_debut']) ? 'aria-invalid="true" aria-describedby="date-heure-erreur"' : '' ?>
                required
            >
            <?php if (!empty($erreurs['date_heure_debut'])): ?><p class="erreur-champ" id="date-heure-erreur" role="alert"><?= e($erreurs['date_heure_debut']) ?></p><?php endif; ?>
            <?php if (!empty($erreurs['general'])): ?><p class="erreur-champ" role="alert"><?= e($erreurs['general']) ?></p><?php endif; ?>
            <button class="bouton" type="submit">Ajouter la séance</button>
        </form>
    <?php endif; ?>
</section>

<section>
    <h2><?= !empty($placesBasses) ? 'Séances avec cinq places restantes ou moins' : 'Séances programmées (' . (int) $total . ')' ?></h2>
    <?php if (!empty($placesBasses)): ?>
        <p><a href="/admin/seances">Afficher toutes les séances</a></p>
    <?php else: ?>
        <p><a href="/admin/seances?places_basses=1">Voir seulement les séances avec cinq places restantes ou moins</a></p>
    <?php endif; ?>
    <div class="tableau-wrap">
        <table>
            <thead>
                <tr><th>Film</th><th>Date et heure</th><th>Salle</th><th>Places restantes</th><th>Statut</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($seances as $seance): ?>
                    <?php
                    $modifiable = $seance['statut'] === 'PROGRAMMEE'
                        && new DateTimeImmutable($seance['date_heure_debut']) > new DateTimeImmutable();
                    ?>
                    <tr>
                        <td><?= e($seance['titre']) ?></td>
                        <td><?= e((new DateTimeImmutable($seance['date_heure_debut']))->format('d/m/Y à H\hi')) ?></td>
                        <td><?= e($seance['nom_salle']) ?></td>
                        <td><?= (int) $seance['places_disponibles'] ?></td>
                        <td><?= e($seance['statut']) ?></td>
                        <td class="actions-film">
                            <?php if ($modifiable): ?>
                                <?php if (!(int) $seance['a_billets']): ?>
                                    <a href="/admin/seances/<?= (int) $seance['id_seance'] ?>/modifier">Modifier</a>
                                <?php endif; ?>
                                <form method="post" action="/admin/seances/<?= (int) $seance['id_seance'] ?>/supprimer"
                                      onsubmit="return confirm('Déplacer cette séance dans la corbeille ? Les réservations et billets seront conservés.');">
                                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                    <button class="lien-action danger-texte" type="submit">Mettre à la corbeille</button>
                                </form>
                            <?php else: ?>
                                <span>Historique</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$seances): ?>
                    <tr><td colspan="6" class="vide">Aucune séance n’est encore enregistrée.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Pagination des séances">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <a class="<?= $i === $page ? 'courant' : '' ?>"
                   href="?_reprise=1&amp;page=<?= $i ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>>
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
