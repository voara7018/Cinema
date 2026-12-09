<?php require __DIR__ . '/../layouts/header.php'; ?>
<?php
$reservation = $confirmation['reservation'];
$seance = $confirmation['seance'] ?? [];
$estAnnulee = ($reservation['nom_statut'] ?? '') === 'ANNULEE';
$places = array_map(
    static fn (array $billet): string => (string) $billet['numero_rangee'] . (string) $billet['numero_siege'],
    $confirmation['billets']
);
$ticketUrl = '/reservations/' . (int) $reservation['id_reservation'] . '/ticket';
?>
<section class="ticket-page" data-ticket data-ticket-pdf-url="<?= e($ticketUrl) ?>">
    <div class="ticket-introduction">
        <p class="sur-titre"><?= $estAnnulee ? 'RÉSERVATION ANNULÉE' : 'RÉSERVATION CONFIRMÉE' ?></p>
        <h1><?= $estAnnulee ? 'Tes billets annulés' : 'Ton ticket de cinéma' ?></h1>
        <p>
            <?= $estAnnulee
                ? 'Les billets sont conservés dans ton historique, mais la réservation est annulée.'
                : 'Attrape le coupon et tire-le vers la droite pour le déchirer et télécharger ton ticket PDF.' ?>
        </p>
    </div>

    <article class="cinema-ticket" data-cinema-ticket>
        <div class="ticket-main">
            <header class="ticket-brand">
                <span class="ticket-logo">CINÉPLEX</span>
                <span class="ticket-kind">TICKET DE CINÉMA</span>
            </header>

            <section class="ticket-film">
                <p class="ticket-label">À L’AFFICHE</p>
                <h2><?= e($seance['titre'] ?? 'Séance de cinéma') ?></h2>
                <p class="ticket-screening">
                    <?= e(isset($seance['date_heure_debut']) ? date('d/m/Y', strtotime($seance['date_heure_debut'])) : '') ?>
                    ·
                    <?= e(isset($seance['date_heure_debut']) ? date('H\hi', strtotime($seance['date_heure_debut'])) : '') ?>
                    · <?= e($seance['nom_salle'] ?? '') ?>
                </p>
            </section>

            <section class="ticket-detail-grid">
                <div>
                    <span class="ticket-label">RÉSERVATION</span>
                    <strong><?= e($reservation['reference']) ?></strong>
                </div>
                <div>
                    <span class="ticket-label">CLIENT</span>
                    <strong><?= e($reservation['client_username'] ?? '') ?></strong>
                    <small><?= e($reservation['client_email'] ?? '') ?></small>
                </div>
                <div>
                    <span class="ticket-label">DATE D’ACHAT</span>
                    <strong><?= e(date('d/m/Y H:i', strtotime($reservation['date_reservation']))) ?></strong>
                </div>
                <div>
                    <span class="ticket-label">STATUT</span>
                    <strong><?= e(str_replace('_', ' ', ucfirst(strtolower($reservation['nom_statut'] ?? 'EN_ATTENTE')))) ?></strong>
                </div>
            </section>

            <section class="ticket-seats">
                <span class="ticket-label">PLACES · <?= count($confirmation['billets']) ?> BILLET(S)</span>
                <div class="ticket-seat-list">
                    <?php foreach ($confirmation['billets'] as $billet): ?>
                        <div class="ticket-seat-row">
                            <span>
                                <strong>Siège <?= e($billet['numero_rangee'] . $billet['numero_siege']) ?></strong>
                                <small><?= e(ucfirst(strtolower($billet['nom_categorie']))) ?> · <?= e($billet['code_billet']) ?></small>
                            </span>
                            <strong><?= e(number_format((float) $billet['prix'], 0, ',', ' ')) ?> MAD</strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <footer class="ticket-main-footer">
                <span>TOTAL RÉSERVATION</span>
                <strong><?= e(number_format((float) $confirmation['total'], 0, ',', ' ')) ?> MAD</strong>
            </footer>
                    <?php if (!$estAnnulee): ?>
            <form method="post" action="/reservations/<?= (int) $reservation['id_reservation'] ?>/annuler">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <button class="bouton danger-bouton" type="submit">Annuler la réservation</button>
            </form>
        <?php endif; ?>
        </div>

        <div class="ticket-perforation" aria-hidden="true">
            <span class="ticket-notch ticket-notch-top"></span>
            <span class="ticket-perforation-line"></span>
            <span class="ticket-notch ticket-notch-bottom"></span>
        </div>

        <aside class="ticket-coupon" data-ticket-coupon aria-label="Coupon détachable du ticket">
            <span class="ticket-label">COUPON</span>
            <strong class="coupon-film"><?= e($seance['titre'] ?? 'Séance') ?></strong>
            <span><?= e(isset($seance['date_heure_debut']) ? date('d/m/Y · H\hi', strtotime($seance['date_heure_debut'])) : '') ?></span>
            <span><?= e($seance['nom_salle'] ?? '') ?></span>
            <span class="coupon-seat-label">SIÈGE(S)</span>
            <strong class="coupon-seats"><?= e(implode(' · ', $places)) ?></strong>
            <span class="coupon-reference"><?= e($reservation['reference']) ?></span>

            <button class="ticket-tear-handle" type="button" data-tear-handle role="slider" aria-orientation="horizontal" aria-label="Tirer le coupon vers la droite pour déchirer le ticket et télécharger le PDF" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-valuetext="Ticket intact">
                <span aria-hidden="true">⟶</span>
                <span class="tear-handle-text">TIRE POUR DÉCHIRER</span>
            </button>
        </aside>
    </article>
    <p class="ticket-download-status" data-ticket-status role="status" aria-live="polite" hidden></p>
    <a href="<?= e($ticketUrl) ?>" data-ticket-download hidden>Télécharger le ticket PDF</a>
</section>
<script src="/assets/js/ticket.js" nonce="<?= e($cspNonce ?? '') ?>" defer></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>