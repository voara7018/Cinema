<?php require __DIR__ . '/../layouts/header.php'; ?>
<?php
$seance = $donnees['seance'];
$categories = $donnees['categories'];
$sieges = $donnees['sieges'];
$capacite = count($sieges);
$lignes = [];
foreach ($sieges as $siege) {
    $lignes[$siege['numero_rangee']][] = $siege;
}
$quantites = is_array($quantites ?? null) ? $quantites : [];
$siegesChoisis = array_map('intval', is_array($siegesChoisis ?? null) ? $siegesChoisis : []);
$prixParCategorie = [];
foreach ($categories as $categorie) {
    $prixParCategorie[(int) $categorie['id_categorie']] = (float) $categorie['prix'];
}
?>
<section class="reservation-page">
    <a class="retour" href="/">← Retour aux séances</a>
    <header class="reservation-heading">
        <p class="sur-titre">RÉSERVATION</p>
        <h1><?= e($seance['titre']) ?></h1>
        <p><?= e(date('d/m/Y à H\\hi', strtotime($seance['date_heure_debut']))) ?> · <?= e($seance['nom_salle']) ?></p>
    </header>

    <?php if (!empty($erreurs)): ?>
        <div class="alerte danger" role="alert">
            <ul><?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form id="reservation-form" class="reservation-layout" method="post" action="/seances/<?= (int) $seance['id_seance'] ?>/reserver">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <?php if (!empty($jetonFormulaire)): ?><input type="hidden" name="_reprise" value="<?= e($jetonFormulaire) ?>"><?php endif; ?>

        <!-- 1. Billets (colonne gauche, en haut) -->
        <section class="reservation-card reservation-side" aria-labelledby="ticket-heading">
            <h2 id="ticket-heading">1. Choisis tes billets</h2>
            <p>Le tarif dépend de l’âge du billet, pas de l’âge du titulaire du compte.</p>
            <div class="age-tariffs">
                <?php foreach ($categories as $categorie): ?>
                    <?php
                    $idCategorie = (int) $categorie['id_categorie'];
                    $limiteAge = $categorie['age_max'] === null
                        ? (int) $categorie['age_min'] . ' ans et +'
                        : (int) $categorie['age_min'] . '–' . (int) $categorie['age_max'] . ' ans';
                    $quantiteCategorie = $quantites[$idCategorie] ?? $quantites[(string) $idCategorie] ?? '0';
                    if (!is_scalar($quantiteCategorie)) {
                        $quantiteCategorie = '0';
                    }
                    ?>
                    <label class="age-tariff">
                        <span class="age-tariff-title"><?= e(ucfirst(strtolower($categorie['nom_categorie']))) ?> <small>(<?= e($limiteAge) ?>)</small></span>
                        <strong><?= e(number_format((float) $categorie['prix'], 0, ',', ' ')) ?> MAD / billet</strong>
                        <input type="number" name="quantites[<?= $idCategorie ?>]" min="0" max="<?= $capacite ?>" step="1" value="<?= e((string) $quantiteCategorie) ?>" data-ticket-quantity data-category-id="<?= $idCategorie ?>" data-category-name="<?= e(ucfirst(strtolower($categorie['nom_categorie']))) ?>" data-price="<?= e((string) $categorie['prix']) ?>" aria-label="Nombre de billets <?= e(strtolower($categorie['nom_categorie'])) ?>"
                               <?= isset($erreurs['quantites']) ? 'aria-invalid="true" aria-describedby="quantites-erreur"' : '' ?>>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($erreurs['quantites'])): ?><p class="erreur-champ" id="quantites-erreur" role="alert"><?= e($erreurs['quantites']) ?></p><?php endif; ?>
            <div class="reservation-totals" aria-live="polite">
                <span>Billets : <strong id="ticket-count">0</strong></span>
                <span>Total : <strong id="reservation-total">0 MAD</strong></span>
            </div>
        </section>

        <!-- 2. Plan de salle (colonne droite) -->
        <section class="reservation-card reservation-plan" aria-labelledby="seats-heading">
            <h2 id="seats-heading">2. Choisis tes places</h2>
            <p>Sélectionne autant de sièges qu’il y a de billets. Les places sont attribuées aux catégories dans l’ordre enfant, adulte, senior.</p>
            <div class="seat-legend" aria-label="Légende des places">
                <span><i class="seat-legend-box available"></i> Disponible</span>
                <span><i class="seat-legend-box selected"></i> Sélectionnée</span>
                <span><i class="seat-legend-box occupied"></i> Occupée</span>
            </div>
            <div class="screen-wrap">
                <div class="screen" aria-hidden="true">ÉCRAN</div>
                <div class="seat-map" aria-label="Plan des sièges">
                    <?php foreach ($lignes as $rangee => $siegesRangee): ?>
                        <div class="seat-row">
                            <span class="seat-row-label"><?= e($rangee) ?></span>
                            <div class="seat-row-items">
                                <?php foreach ($siegesRangee as $siege): ?>
                                    <?php
                                    $idSiege = (int) $siege['id_siege'];
                                    $indisponible = (bool) $siege['occupe'];
                                    $selectionne = !$indisponible && in_array($idSiege, $siegesChoisis, true);
                                    ?>
                                    <label class="seat <?= $indisponible ? 'seat-unavailable' : '' ?>">
                                        <input
                                            type="checkbox"
                                            name="sieges[]"
                                            value="<?= $idSiege ?>"
                                            data-seat-checkbox
                                            data-seat-label="<?= e($rangee . $siege['numero_siege']) ?>"
                                            aria-label="Siège <?= e($rangee . $siege['numero_siege']) ?><?= $indisponible ? ', occupé' : ', disponible' ?>"
                                            <?= isset($erreurs['sieges']) ? 'aria-invalid="true" aria-describedby="sieges-erreur"' : '' ?>
                                            <?= $indisponible ? 'disabled' : '' ?>
                                            <?= $selectionne ? 'checked' : '' ?>
                                        >
                                        <span class="seat-display">
                                            <?= e($rangee . $siege['numero_siege']) ?>
                                            <?php if ($indisponible): ?><small class="seat-status">Occupé</small><?php endif; ?>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <span class="seat-row-label"><?= e($rangee) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if (!empty($erreurs['sieges'])): ?><p class="erreur-champ" id="sieges-erreur" role="alert"><?= e($erreurs['sieges']) ?></p><?php endif; ?>
            <?php if (!empty($erreurs['general'])): ?><p class="erreur-champ" role="alert"><?= e($erreurs['general']) ?></p><?php endif; ?>
        </section>

        <!-- 3. Récapitulatif et confirmation (colonne gauche, en bas) -->
        <section class="reservation-card reservation-recap" aria-labelledby="recap-heading">
            <h2 id="recap-heading">3. Récapitulatif</h2>
            <p class="recap-titre">Places choisies</p>
            <ul id="selected-seat-list" class="selected-seat-list" aria-live="polite"></ul>
            <p id="seat-selection-status" class="seat-selection-status" aria-live="polite">Choisis d’abord le nombre de billets.</p>
            <button class="bouton reservation-submit" type="submit">Confirmer la réservation</button>
        </section>
    </form>
</section>
<script src="/assets/js/reservation.js" nonce="<?= e($cspNonce ?? '') ?>" defer></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
