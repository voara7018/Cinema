<?php require __DIR__ . '/../layouts/header.php'; ?>
<?php
$historique = $historique ?? [];
$reservations = $historique['reservations'] ?? [];
$page = (int) ($historique['page'] ?? 1);
$totalPages = (int) ($historique['totalPages'] ?? 0);
?>
<div class="entete-page">
    <div>
        <p class="sur-titre">ESPACE CLIENT</p>
        <h1>Mes réservations</h1>
    </div>
    <a class="bouton secondaire" href="/">Voir les séances</a>
</div>

<?php if (empty($reservations)): ?>
    <section class="carte">
        <p>Tu n’as pas encore de réservation.</p>
        <a class="bouton" href="/">Découvrir les séances</a>
    </section>
<?php else: ?>
    <div class="tableau-wrap">
        <table>
            <thead>
                <tr><th>Film et séance</th><th>Référence</th><th>Date de réservation</th><th>Billets</th><th>Total</th><th>Statut</th><th>Ticket / action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $reservation): ?>
                    <tr>
                        <td>
                            <strong><?= e($reservation['titre'] ?? 'Film indisponible') ?></strong>
                            <?php if (!empty($reservation['date_heure_debut'])): ?>
                                <br><small><?= e(date('d/m/Y à H\hi', strtotime($reservation['date_heure_debut']))) ?> · <?= e($reservation['nom_salle'] ?? '') ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= e($reservation['reference']) ?></td>
                        <td><?= e(date('d/m/Y H:i', strtotime($reservation['date_reservation']))) ?></td>
                        <td><?= (int) $reservation['nombre_billets'] ?></td>
                        <td><?= e(number_format((float) $reservation['total'], 0, ',', ' ')) ?> MAD</td>
                        <td><?= e(str_replace('_', ' ', ucfirst(strtolower($reservation['nom_statut'])))) ?></td>
                        <td>
                            <div class="actions-reservation">
                    
                                <?php if ($reservation['nom_statut'] !== 'ANNULEE'): ?>
                                    <a href="/reservations/<?= (int) $reservation['id_reservation'] ?>">Voir le ticket</a>
                                    <form class="inline" method="post" action="/reservations/<?= (int) $reservation['id_reservation'] ?>/annuler">
                                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                        <button class="lien-action danger-texte" type="submit">Annuler</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination des réservations">
            <?php if ($page > 1): ?>
                <a href="/reservations?page=<?= $page - 1 ?>">Précédent</a>
            <?php endif; ?>
            <?php for ($numeroPage = 1; $numeroPage <= $totalPages; $numeroPage++): ?>
                <a href="/reservations?page=<?= $numeroPage ?>"
                    class="<?= $numeroPage === $page ? 'courant' : '' ?>"
                    <?= $numeroPage === $page ? 'aria-current="page"' : '' ?>>
                    <?= $numeroPage ?>
                </a>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
                <a href="/reservations?page=<?= $page + 1 ?>">Suivant</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
