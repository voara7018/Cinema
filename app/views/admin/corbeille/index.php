<?php require __DIR__ . '/../../layouts/admin-header.php'; ?>
<div class="entete-page">
    <div>
        <p class="sur-titre">ADMINISTRATION</p>
        <h1>Corbeille</h1>
        <p>Les éléments supprimés restent masqués du site. La purge définitive est bloquée si des données liées doivent être conservées.</p>
    </div>
</div>

<section>
    <h2>Séances</h2>
    <div class="tableau-wrap"><table>
        <thead><tr><th>Film</th><th>Date</th><th>Supprimée le</th><th>Données liées</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($seances as $seance): ?>
            <tr>
                <td><?= e($seance['titre']) ?></td>
                <td><?= e((new DateTimeImmutable($seance['date_heure_debut']))->format('d/m/Y à H\hi')) ?></td>
                <td><?= e($seance['deleted_at']) ?></td>
                <td><?= (int) $seance['a_billets'] ? 'Billets présents : purge bloquée' : 'Aucun billet' ?></td>
                <td class="actions-film">
                    <form method="post" action="/admin/seances/<?= (int) $seance['id_seance'] ?>/restaurer">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <button class="lien-action" type="submit">Restaurer</button>
                    </form>
                    <?php if (!(int) $seance['a_billets']): ?>
                        <form method="post" action="/admin/seances/<?= (int) $seance['id_seance'] ?>/purger"
                              onsubmit="return confirm('Supprimer définitivement cette séance ?');">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <button class="lien-action danger-texte" type="submit">Purger</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$seances): ?><tr><td colspan="5" class="vide">Aucune séance supprimée.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>

<section>
    <h2>Films supprimés (<?= (int) $totalFilms ?>)</h2>
    <div class="tableau-wrap"><table>
        <thead><tr><th>Titre</th><th>Supprimé le</th><th>Données liées</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($films as $film): ?>
            <tr>
                <td><?= e($film['titre']) ?></td>
                <td><?= e($film['deleted_at']) ?></td>
                <td><?= (int) $film['nb_seances'] ? (int) $film['nb_seances'] . ' séance(s) : purge bloquée' : 'Aucune séance' ?></td>
                <td class="actions-film">
                    <form method="post" action="/admin/films/<?= (int) $film['id_film'] ?>/restaurer">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <button class="lien-action" type="submit">Restaurer</button>
                    </form>
                    <?php if (!(int) $film['nb_seances']): ?>
                        <form method="post" action="/admin/films/<?= (int) $film['id_film'] ?>/purger"
                              onsubmit="return confirm('Supprimer définitivement ce film et son affiche ?');">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <button class="lien-action danger-texte" type="submit">Purger</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$films): ?><tr><td colspan="4" class="vide">Aucun film supprimé.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?php if ($pagesFilms > 1): ?>
        <nav class="pagination" aria-label="Pagination des films supprimés">
            <?php for ($i = 1; $i <= $pagesFilms; $i++): ?>
                <a class="<?= $i === $pageFilms ? 'courant' : '' ?>"
                   href="?films_page=<?= $i ?>" <?= $i === $pageFilms ? 'aria-current="page"' : '' ?>>
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</section>

<section>
    <h2>Clients</h2>
    <div class="tableau-wrap"><table>
        <thead><tr><th>Nom</th><th>E-mail</th><th>Supprimé le</th><th>Données liées</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($clients as $client): ?>
            <tr>
                <td><?= e($client['username']) ?></td>
                <td><?= e($client['email']) ?></td>
                <td><?= e($client['deleted_at']) ?></td>
                <td><?= (int) $client['nb_references'] ? (int) $client['nb_references'] . ' référence(s) : purge bloquée' : 'Aucune référence' ?></td>
                <td class="actions-film">
                    <form method="post" action="/admin/clients/<?= (int) $client['id_utilisateur'] ?>/restaurer">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <button class="lien-action" type="submit">Restaurer</button>
                    </form>
                    <?php if (!(int) $client['nb_references']): ?>
                        <form method="post" action="/admin/clients/<?= (int) $client['id_utilisateur'] ?>/purger"
                              onsubmit="return confirm('Supprimer définitivement ce client ?');">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <button class="lien-action danger-texte" type="submit">Purger</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$clients): ?><tr><td colspan="5" class="vide">Aucun client supprimé.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
