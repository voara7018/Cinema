<?php require __DIR__ . '/../layouts/header.php'; ?>
<?php $reservation = $confirmation['reservation']; ?>
<section class="reservation-page">
    <div class="reservation-card confirmation-card">
        <p class="sur-titre">RÉSERVATION ENREGISTRÉE</p>
        <h1>Merci, ta réservation est prête.</h1>
        <p>Référence : <strong><?= e($reservation['reference']) ?></strong></p>
        <p>Statut : <strong><?= e(str_replace('_', ' ', ucfirst(strtolower($reservation['nom_statut'] ?? 'EN_ATTENTE')))) ?></strong></p>
        <div class="tableau-wrap">
            <table>
                <thead><tr><th>Place</th><th>Catégorie</th><th>Prix</th></tr></thead>
                <tbody>
                    <?php foreach ($confirmation['billets'] as $billet): ?>
                        <tr>
                            <td><?= e($billet['numero_rangee'] . $billet['numero_siege']) ?></td>
                            <td><?= e(ucfirst(strtolower($billet['nom_categorie']))) ?></td>
                            <td><?= e(number_format((float) $billet['prix'], 0, ',', ' ')) ?> MAD</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot><tr><th colspan="2">Total à payer</th><th><?= e(number_format((float) $confirmation['total'], 0, ',', ' ')) ?> MAD</th></tr></tfoot>
            </table>
        </div>
        <p class="payment-note">Le paiement n’est pas traité sur cette page.</p>
        <a class="bouton" href="/">Retour aux séances</a>
    </div>
</section>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
