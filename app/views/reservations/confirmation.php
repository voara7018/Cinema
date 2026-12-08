<?php require __DIR__ . '/../layouts/header.php'; ?>
<?php
$reservation = $confirmation['reservation'];
$seance = $confirmation['seance'] ?? [];
?>
<section class="ticket-page">
    <article class="ticket-caisse">
        <header class="ticket-entete">
            <strong>CINÉPLEX</strong>
            <span>TICKET DE RÉSERVATION</span>
        </header>

        <div class="ticket-section">
            <h1><?= e($seance['titre'] ?? 'Séance de cinéma') ?></h1>
            <p><?= e(isset($seance['date_heure_debut']) ? date('d/m/Y à H\hi', strtotime($seance['date_heure_debut'])) : '') ?></p>
            <p><?= e($seance['nom_salle'] ?? '') ?></p>
        </div>

        <div class="ticket-section ticket-meta">
            <p>Réservation : <strong><?= e($reservation['reference']) ?></strong></p>
            <p>Date : <?= e(date('d/m/Y H:i', strtotime($reservation['date_reservation']))) ?></p>
            <p>Statut : <?= e(str_replace('_', ' ', ucfirst(strtolower($reservation['nom_statut'] ?? 'EN_ATTENTE')))) ?></p>
        </div>

        <div class="ticket-section">
            <h2>Billets</h2>
            <?php foreach ($confirmation['billets'] as $billet): ?>
                <div class="ticket-ligne">
                    <div>
                        <strong>Place <?= e($billet['numero_rangee'] . $billet['numero_siege']) ?></strong>
                        <small><?= e(ucfirst(strtolower($billet['nom_categorie']))) ?> · <?= e($billet['code_billet']) ?></small>
                    </div>
                    <strong><?= e(number_format((float) $billet['prix'], 0, ',', ' ')) ?> MAD</strong>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="ticket-total">
            <span>TOTAL RÉSERVATION</span>
            <strong><?= e(number_format((float) $confirmation['total'], 0, ',', ' ')) ?> MAD</strong>
        </div>
        <p class="ticket-note">Réservation enregistrée. Le paiement n’est pas traité sur cette page.</p>
        <p class="ticket-merci">Merci et bonne séance !</p>
    </article>

    <div class="ticket-actions">
        <button class="bouton" type="button" data-print-ticket>Imprimer le ticket</button>
        <a class="bouton secondaire" href="/reservations">Historique</a>
        <a class="retour" href="/">Retour aux séances</a>
    </div>
</section>
<script src="/assets/js/ticket.js" defer></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
