<?php require __DIR__ . '/../../layouts/admin-header.php'; ?>
<?php
$reservation = $detail['reservation'];
$historiqueStatuts = $detail['historique_statuts'];
$billets = $detail['billets'];
?>
<section class="carte">
    <p class="sur-titre">DÉTAIL DE RÉSERVATION</p>
    <h1><?= e($reservation['reference']) ?></h1>
    <dl class="details">
        <dt>Client</dt><dd><?= e($reservation['client']) ?> (<?= e($reservation['email']) ?>)</dd>
        <dt>Date</dt><dd><?= e((new DateTimeImmutable($reservation['date_reservation']))->format('d/m/Y H:i')) ?></dd>
        <dt>Statut</dt><dd><?= e($reservation['statut']) ?></dd>
        <dt>Total</dt><dd><?= number_format((float) $detail['total'], 0, ',', ' ') ?> MAD</dd>
    </dl>
    <?php if ($reservation['statut'] !== 'ANNULEE'): ?>
        <form method="post" action="/admin/reservations/<?= (int) $reservation['id_reservation'] ?>/annuler"
              onsubmit="return confirm('Annuler cette réservation et libérer ses sièges ?');">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <button class="bouton danger-bouton" type="submit">Annuler la réservation</button>
        </form>
    <?php endif; ?>
    <a class="retour" href="/admin/reservations">← Retour aux réservations</a>
</section>

<section>
    <h2>Historique des changements de statut</h2>
    <div class="tableau-wrap">
        <table>
            <thead>
                <tr><th>Date</th><th>Statut</th><th>Modifié par</th><th>Motif</th></tr>
            </thead>
            <tbody>
                <?php foreach ($historiqueStatuts as $evenement): ?>
                    <tr>
                        <td><?= e((new DateTimeImmutable($evenement['date_modification']))->format('d/m/Y H:i:s')) ?></td>
                        <td><?= e($evenement['statut']) ?></td>
                        <td><?= e($evenement['auteur']) ?></td>
                        <td><?= e($evenement['motif'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$historiqueStatuts): ?>
                    <tr><td colspan="4" class="vide">Aucun changement de statut enregistré.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section>
    <h2>Billets associés</h2>
    <div class="tableau-wrap">
        <table>
            <thead>
                <tr><th>Film</th><th>Séance</th><th>Salle</th><th>Siège</th><th>Catégorie</th><th>Prix au moment de la réservation</th></tr>
            </thead>
            <tbody>
                <?php foreach ($billets as $billet): ?>
                    <tr>
                        <td><?= e($billet['titre']) ?></td>
                        <td><?= e((new DateTimeImmutable($billet['date_heure_debut']))->format('d/m/Y H:i')) ?></td>
                        <td><?= e($billet['nom_salle']) ?></td>
                        <td><?= e($billet['numero_rangee'] . $billet['numero_siege']) ?></td>
                        <td><?= e($billet['nom_categorie']) ?></td>
                        <td><?= number_format((float) $billet['prix'], 0, ',', ' ') ?> MAD</td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$billets): ?>
                    <tr><td colspan="6" class="vide">Aucun billet pour cette réservation.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
