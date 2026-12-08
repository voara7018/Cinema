<?php require __DIR__ . '/../layouts/header.php'; ?>
<div class="entete-page">
    <div>
        <p class="sur-titre">BACKOFFICE</p>
        <h1>Gestion des films</h1>
        <p><?= count($films) ?> film(s)</p>
    </div>
    <a class="bouton" href="/backoffice/films/ajouter">+ Ajouter un film</a>
</div>

<div class="tableau-wrap">
    <table>
        <thead>
            <tr><th>Affiche</th><th>Titre</th><th>Genre</th><th>Durée</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php foreach ($films as $film): ?>
                <tr>
                    <td>
                        <?php if (!empty($film['affiche'])): ?>
                            <img class="mini-affiche" src="/assets/affiches/<?= e(basename((string) $film['affiche'])) ?>" alt="">
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td><?= e($film['titre']) ?></td>
                    <td><?= e($film['genres'] ? implode(', ', $film['genres']) : '—') ?></td>
                    <td><?= (int) $film['duree'] ?> min</td>
                    <td class="actions-film">
                        <a href="/backoffice/films/<?= (int) $film['id_film'] ?>/modifier">Modifier</a>
                        <form method="post" action="/backoffice/films/<?= (int) $film['id_film'] ?>/supprimer"
                              onsubmit="return confirm('Supprimer ce film ? Cette action est définitive.');">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <button class="lien-action danger-texte" type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$films): ?>
                <tr><td colspan="5" class="vide">Aucun film enregistré.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
