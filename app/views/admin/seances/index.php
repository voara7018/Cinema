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
    <?php if (!empty($erreurs)): ?>
        <div class="alerte danger" role="alert">
            <ul><?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <?php if (!$films): ?>
        <p>Aucun film disponible. Ajoute d’abord un film ou vérifie sa date de disponibilité.</p>
    <?php elseif (!$salles): ?>
        <p>Aucune salle n’est configurée dans la base de données.</p>
    <?php else: ?>
        <form method="post" action="/admin/seances">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <label for="id_film">Film</label>
            <select id="id_film" name="id_film" required>
                <option value="">Choisir un film</option>
                <?php foreach ($films as $film): ?>
                    <option value="<?= (int) $film['id_film'] ?>"
                        <?= (string) ($saisie['id_film'] ?? '') === (string) $film['id_film'] ? 'selected' : '' ?>>
                        <?= e($film['titre']) ?> (<?= (int) $film['duree'] ?> min)
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="id_salle">Salle</label>
            <select id="id_salle" name="id_salle" required>
                <option value="">Choisir une salle</option>
                <?php foreach ($salles as $salle): ?>
                    <option value="<?= (int) $salle['id_salle'] ?>"
                        <?= (string) ($saisie['id_salle'] ?? '') === (string) $salle['id_salle'] ? 'selected' : '' ?>>
                        <?= e($salle['nom_salle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="date_heure_debut">Date et heure</label>
            <input
                id="date_heure_debut"
                type="datetime-local"
                name="date_heure_debut"
                min="<?= e($dateMin) ?>"
                value="<?= e($saisie['date_heure_debut'] ?? '') ?>"
                required
            >
            <button class="bouton" type="submit">Ajouter la séance</button>
        </form>
    <?php endif; ?>
</section>

<section>
    <h2>Séances programmées</h2>
    <div class="tableau-wrap">
        <table>
            <thead>
                <tr><th>Film</th><th>Date et heure</th><th>Salle</th><th>Statut</th><th>Actions</th></tr>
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
                        <td><?= e($seance['statut']) ?></td>
                        <td class="actions-film">
                            <?php if ($modifiable): ?>
                                <?php if (!(int) $seance['a_billets']): ?>
                                    <a href="/admin/seances/<?= (int) $seance['id_seance'] ?>/modifier">Modifier</a>
                                    <form method="post" action="/admin/seances/<?= (int) $seance['id_seance'] ?>/supprimer"
                                          onsubmit="return confirm('Supprimer cette séance ? Cette action est définitive.');">
                                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                        <button class="lien-action danger-texte" type="submit">Supprimer</button>
                                    </form>
                                <?php else: ?>
                                    <span>Billets réservés : modification et suppression indisponibles</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span>Historique</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$seances): ?>
                    <tr><td colspan="5" class="vide">Aucune séance n’est encore enregistrée.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
