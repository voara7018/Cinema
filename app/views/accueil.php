<?php require __DIR__ . '/layouts/header.php'; ?>

<?php
$e = $e ?? static fn ($val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
$formatDuree = $formatDuree ?? static function (int $minutes): string {
    $h = intdiv(max(0, $minutes), 60);
    $m = max(0, $minutes) % 60;
    return $h > 0 ? sprintf('%dh%02d', $h, $m) : sprintf('%d min', $m);
};
$films = $films ?? [];
?>

<section class="hero">
    <p class="sur-titre">VOTRE CINÉMA, EN QUELQUES CLICS</p>

    <h1>Le cinéma commence ici.</h1>

    <p>Crée ton compte pour préparer tes prochaines séances et réserver tes tickets en ligne.</p>

    <?php if (empty($_SESSION['user'])): ?>
        <a class="bouton" href="/inscription">Créer un compte</a>
        <a class="bouton secondaire" href="/connexion">Connexion visiteur</a>
        <a class="bouton secondaire" href="/gestionnaire/connexion">Espace gestionnaire</a>

    <?php elseif ((int) $_SESSION['user']['role'] === 2): ?>
        <a class="bouton" href="/backoffice/clients">Accéder au backoffice</a>

    <?php else: ?>
        <a class="bouton" href="/">Espace visiteur</a>
    <?php endif; ?>
</section>

<section class="films container">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">À l'affiche</h2>
            <p class="text-muted mb-0">Découvrez nos films et leurs prochaines séances.</p>
        </div>
    </div>

    <form class="filtres-films" method="get" action="/" role="search">
        <label>
            Rechercher un film
            <input type="search" name="q" maxlength="100" value="<?= e($recherche ?? '') ?>" placeholder="Titre du film">
        </label>
        <label>
            Genre
            <select name="genre">
                <option value="">Tous les genres</option>
                <?php foreach ($genres ?? [] as $optionGenre): ?>
                    <option value="<?= e($optionGenre) ?>" <?= ($genreSelectionne ?? '') === $optionGenre ? 'selected' : '' ?>>
                        <?= e($optionGenre) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Trier par
            <select name="tri">
                <option value="titre" <?= ($tri ?? 'titre') === 'titre' ? 'selected' : '' ?>>Titre</option>
                <option value="seance" <?= ($tri ?? '') === 'seance' ? 'selected' : '' ?>>Prochaine séance</option>
            </select>
        </label>
        <button class="bouton" type="submit">Appliquer</button>
        <?php if (!empty($recherche) || !empty($genreSelectionne) || ($tri ?? 'titre') !== 'titre'): ?>
            <a class="bouton secondaire" href="/">Réinitialiser</a>
        <?php endif; ?>
    </form>

    <div class="row g-4">

        <?php foreach ($films as $film): ?>

           <div class="col-12 col-sm-6 col-lg-4">
                <article class="card h-100 shadow-sm">

                    <div class="ratio ratio-2x3 bg-secondary-subtle">

                        <?php if (!empty($film['affiche'])): ?>

                            <img
                                src="/assets/affiches/<?= $e(basename((string) $film['affiche'])) ?>"
                                class="object-fit-cover"
                                alt="Affiche de <?= $e($film['titre']) ?>"
                                loading="lazy"
                            >

                        <?php else: ?>

                            <div class="d-flex align-items-center justify-content-center text-muted">
                                Pas d'affiche disponible
                            </div>

                        <?php endif; ?>

                    </div>

                    <!-- INFORMATIONS -->
                    <div class="card-body">

                        <h2 class="h5 card-title">
                            <?= $e($film['titre']) ?>
                        </h2>

                        <div class="d-flex gap-2 flex-wrap mb-3">

                            <?php if (!empty($film['genres'])): ?>
                                <?php foreach ($film['genres'] as $genre): ?>
                                    <span class="badge text-bg-primary"><?= $e($genre) ?></span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="badge text-bg-primary">Genre non renseigné</span>
                            <?php endif; ?>

                            <span class="badge text-bg-light border text-dark">
                                <?= $e($formatDuree((int) $film['duree'])) ?>
                            </span>

                        </div>

                        <p class="small mb-2">
                            <strong>Réalisateur :</strong>
                            <?= $e($film['realisateur'] ?? 'Non renseigné') ?>
                        </p>

                        <?php if (!empty($film['description'])): ?>

                            <p class="card-text small text-muted">
                                <?= nl2br($e(mb_strimwidth(
                                    (string) $film['description'],
                                    0,
                                    220,
                                    '…',
                                    'UTF-8'
                                ))) ?>
                            </p>

                        <?php endif; ?>

                    </div>

                    <!-- SÉANCES -->
                    <ul class="list-group list-group-flush">

                        <li class="list-group-item bg-light fw-bold">
                            <i class="bi bi-calendar-event me-2"></i>
                            Séances disponibles
                        </li>

                        <?php foreach ($film['seances'] ?? [] as $seance): ?>

                            <?php
                            $complet = ($seance['places_disponibles'] ?? 0) === 0;
                            $dateDebut = $seance['date_heure_debut'] ?? null;
                            ?>

                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">

                                <div>

                                    <div class="fw-semibold">

                                        <?php if ($dateDebut instanceof DateTimeImmutable): ?>

                                            <?= $e($dateDebut->format('d/m/Y')) ?>
                                            à <?= $e($dateDebut->format('H\hi')) ?>

                                        <?php else: ?>

                                            Date non renseignée

                                        <?php endif; ?>

                                    </div>

                                    <div class="small text-muted">

                                        <?= $e($seance['nom_salle']) ?>

                                        <br>

                                        <?php if ($complet): ?>

                                            <span class="text-danger fw-semibold">
                                                Complet
                                            </span>

                                        <?php else: ?>

                                            <span class="text-success">
                                                <?= (int) $seance['places_disponibles'] ?>
                                                place(s) restante(s)
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </div>

                                <?php if ($complet): ?>

                                    <button type="button" class="btn btn-sm btn-secondary" disabled>
                                        Complet
                                    </button>

                                <?php else: ?>

                                    <a
                                        class="btn btn-sm btn-primary"
                                        href="/seances/<?= (int) $seance['id_seance'] ?>/reserver"
                                    >
                                        Réserver
                                    </a>

                                <?php endif; ?>

                            </li>

                        <?php endforeach; ?>

                    </ul>

                </article>

            </div>

        <?php endforeach; ?>

    </div>

    <?php if (empty($films)): ?>

        <div class="alert alert-info text-center mt-4">
            <?= !empty($recherche) || !empty($genreSelectionne)
                ? 'Aucun film ne correspond à ces critères.'
                : 'Aucun film n’est actuellement disponible.' ?>
        </div>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/layouts/footer.php'; ?>