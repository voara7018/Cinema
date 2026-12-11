<?php
require __DIR__ . '/../layouts/admin-header.php';

$montant = static fn (float $valeur): string => number_format($valeur, 0, ',', ' ') . ' MAD';
$formatDate = static fn (string $date): string => (new DateTimeImmutable($date))->format('d/m/Y');
$points = $bilan['serie']['points'];
$maximum = max(array_column($points, 'valeur'));
?>
<div class="entete-page">
    <div>
        <p class="sur-titre">ADMINISTRATION</p>
        <h1>Tableau de bord</h1>
        <p>Période du <?= e($formatDate($periode['debut'])) ?> au <?= e($formatDate($periode['fin'])) ?></p>
    </div>
</div>

<section class="carte-periode" aria-labelledby="alertes-titre">
    <h2 id="alertes-titre">Alertes du tableau de bord</h2>
    <?php if ((int) $commandesEnRetard === 0 && !$seancesPlacesBasses): ?>
        <p>Aucune alerte à traiter.</p>
    <?php else: ?>
        <ul class="liste-alertes">
            <?php if ((int) $commandesEnRetard > 0): ?>
                <li>
                    <strong>⏰ Commandes en retard :</strong>
                    <?= (int) $commandesEnRetard ?> commande(s) en attente depuis plus de 24 heures.
                    <a href="/admin/reservations?statut=EN_ATTENTE&amp;en_retard=1">Voir les commandes filtrées</a>
                </li>
            <?php endif; ?>
            <?php if ($seancesPlacesBasses): ?>
                <li>
                    <strong>⚠ Places bientôt épuisées :</strong>
                    <?= count($seancesPlacesBasses) ?> séance(s) avec cinq places restantes ou moins.
                    <a href="/admin/seances?places_basses=1">Voir les séances filtrées</a>
                    <ul>
                        <?php foreach (array_slice($seancesPlacesBasses, 0, 5) as $seance): ?>
                            <li>
                                <?= e($seance['titre']) ?> — <?= (int) $seance['places_disponibles'] ?> place(s) restante(s)
                                (<?= e((new DateTimeImmutable($seance['date_heure_debut']))->format('d/m/Y H:i')) ?>)
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            <?php endif; ?>
        </ul>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../partials/erreurs_generales.php'; ?>

<div class="tableau-cartes">
    <article class="carte-stat">
        <p>Commandes du jour</p>
        <strong><?= (int) $commandesDuJour ?></strong>
        <small>hors annulées</small>
    </article>
    <article class="carte-stat">
        <p>Chiffre d’affaires</p>
        <strong><?= e($montant($bilan['chiffre_affaires'])) ?></strong>
        <small>sur la période, hors annulées</small>
    </article>
    <article class="carte-stat">
        <p>Commandes</p>
        <strong><?= (int) $bilan['commandes'] ?></strong>
        <small>sur la période, hors annulées</small>
    </article>
    <article class="carte-stat">
        <p>Commandes en attente</p>
        <strong><?= (int) $commandesEnAttente ?></strong>
        <small>toutes dates confondues</small>
    </article>
</div>

<section class="carte-periode">
    <form method="get" action="/admin/">
        <label>Date de début <input type="date" name="date_debut" value="<?= e($periode['debut']) ?>" required></label>
        <label>Date de fin <input type="date" name="date_fin" value="<?= e($periode['fin']) ?>" required></label>
        <button class="bouton" type="submit">Afficher</button>
    </form>
    <p class="raccourcis-periode">
        <?php foreach ($raccourcis as $raccourci): ?>
            <a href="/admin/?date_debut=<?= e($raccourci['debut']) ?>&amp;date_fin=<?= e($raccourci['fin']) ?>"><?= e($raccourci['libelle']) ?></a>
        <?php endforeach; ?>
    </p>
</section>

<section class="carte-periode">
    <h2>Évolution du chiffre d’affaires</h2>
    <p class="petit-texte">
        <?= $bilan['serie']['granularite'] === 'jour' ? 'Un point par jour.' : 'Un point par mois (période supérieure à 62 jours).' ?>
    </p>

    <?php if ($maximum <= 0): ?>
        <p class="vide">Aucune vente sur cette période.</p>
    <?php else: ?>
        <?php
        $largeur = 720;
        $hauteur = 280;
        $gauche = 56;
        $haut = 16;
        $zoneHauteur = $hauteur - $haut - 36;
        $zoneLargeur = $largeur - $gauche - 8;
        $pas = $zoneLargeur / count($points);
        $barre = max(2, $pas * 0.7);
        $etiquetteTous = (int) ceil(count($points) / 12);
        ?>
        <svg class="graphique-barres" viewBox="0 0 <?= $largeur ?> <?= $hauteur ?>" role="img"
             aria-label="Chiffre d’affaires par <?= e($bilan['serie']['granularite']) ?>, maximum <?= e($montant($maximum)) ?>">
            <line x1="<?= $gauche ?>" y1="<?= $haut + $zoneHauteur ?>" x2="<?= $largeur - 8 ?>" y2="<?= $haut + $zoneHauteur ?>" class="axe-graphique"/>
            <text x="4" y="<?= $haut + 10 ?>" font-size="11" class="texte-axe"><?= e(number_format($maximum, 0, ',', ' ')) ?></text>
            <?php foreach ($points as $index => $point): ?>
                <?php
                $hauteurBarre = $point['valeur'] / $maximum * $zoneHauteur;
                $x = $gauche + $index * $pas + ($pas - $barre) / 2;
                ?>
                <rect x="<?= round($x, 1) ?>" y="<?= round($haut + $zoneHauteur - $hauteurBarre, 1) ?>"
                      width="<?= round($barre, 1) ?>" height="<?= round($hauteurBarre, 1) ?>" class="barre-ventes">
                    <title><?= e($point['libelle']) ?> : <?= e($montant($point['valeur'])) ?></title>
                </rect>
                <?php if ($index % $etiquetteTous === 0): ?>
                    <text x="<?= round($gauche + $index * $pas + $pas / 2, 1) ?>" y="<?= $hauteur - 12 ?>"
                          font-size="11" text-anchor="middle" fill="#718096"><?= e($point['libelle']) ?></text>
                <?php endif; ?>
            <?php endforeach; ?>
        </svg>
    <?php endif; ?>

    <details>
        <summary>Voir les valeurs du graphique</summary>
        <div class="tableau-wrap">
            <table>
                <thead><tr><th>Période</th><th>Chiffre d’affaires</th></tr></thead>
                <tbody>
                    <?php foreach ($points as $point): ?>
                        <tr><td><?= e($point['libelle']) ?></td><td><?= e($montant($point['valeur'])) ?></td></tr>
                    <?php endforeach; ?>
                    <tr><th>Total</th><th><?= e($montant($bilan['chiffre_affaires'])) ?></th></tr>
                </tbody>
            </table>
        </div>
    </details>
</section>

<div class="d-flex gap-3 flex-wrap">
    <a class="bouton" href="/admin/seances">Gérer les séances</a>
    <a class="bouton" href="/admin/reservations">Gérer les réservations</a>
    <a class="bouton" href="/admin/films">Gérer les films</a>
    <a class="bouton secondaire" href="/admin/clients">Gérer les clients</a>
</div>
<?php require __DIR__ . '/../layouts/admin-footer.php'; ?>
