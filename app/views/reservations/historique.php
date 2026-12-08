<?php require __DIR__ . '/../layouts/header.php'; ?>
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
                <tr><th>Film et séance</th><th>Référence</th><th>Date de réservation</th><th>Billets</th><th>Total</th><th>Statut</th><th>Ticket</th></tr>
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
                        <td><a href="/reservations/<?= (int) $reservation['id_reservation'] ?>">Voir le ticket</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
