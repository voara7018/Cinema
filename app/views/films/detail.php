<?php require __DIR__ . '/../layouts/header.php'; ?>
<?php
$film = $film ?? [];
$formatDuree = static function (int $minutes): string {
    $heures = intdiv(max(0, $minutes), 60);
    $reste = max(0, $minutes) % 60;
    return $heures > 0 ? sprintf('%dh%02d', $heures, $reste) : sprintf('%d min', $reste);
};
?>

<h1><?= htmlspecialchars($film['titre'], ENT_QUOTES, 'UTF-8') ?></h1>
<a class="retour" href="/">← Retour aux films</a>
<article class="film-detail">
    <div class="film-detail-poster">
        <?php if (!empty($film['affiche'])): ?>
            <img src="/assets/affiches/<?= e(basename((string) $film['affiche'])) ?>"
                 alt="Affiche de <?= e($film['titre']) ?>">
        <?php else: ?>
            <div class="film-affiche-placeholder">Pas d’affiche disponible</div>
        <?php endif; ?>
    </div>
    <div class="film-detail-info">
        <p class="sur-titre">À L’AFFICHE</p>
        <h1><?= e($film['titre']) ?></h1>
        <p><?= e($film['realisateur'] ?: 'Réalisateur non renseigné') ?> · <?= e($formatDuree((int) $film['duree'])) ?></p>
        <div class="film-detail-genres">
            <?php foreach ($film['genres'] ?? [] as $genre): ?>
                <span class="badge"><?= e($genre) ?></span>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($film['description'])): ?>
            <p class="film-detail-description"><?= nl2br(e($film['description'])) ?></p>
        <?php endif; ?>
    </div>
</article>

<section class="film-detail-seances">
    <h2>Prochaines séances</h2>
    <?php if (empty($film['seances'])): ?>
        <p class="film-detail-empty">Aucune séance à venir pour le moment.</p>
    <?php else: ?>
        <div class="tableau-wrap">
            <table>
                <thead><tr><th>Date</th><th>Salle</th><th>Places disponibles</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($film['seances'] as $seance): ?>
                        <?php $complet = (int) $seance['places_disponibles'] === 0; ?>
                        <tr>
                            <td><?= e($seance['date_heure_debut']->format('d/m/Y à H\hi')) ?></td>
                            <td><?= e($seance['nom_salle']) ?></td>
                            <td><?= $complet ? 'Complet' : (int) $seance['places_disponibles'] ?></td>
                            <td>
                                <?php if (!$complet): ?>
                                    <a class="bouton" href="/seances/<?= (int) $seance['id_seance'] ?>/reserver">Réserver</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
