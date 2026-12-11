<?php require __DIR__ . '/../../layouts/admin-header.php'; ?>
<?php $filtres = $filtres ?? []; ?>
<div class="entete-page">
    <div>
        <p class="sur-titre">ADMINISTRATION</p>
        <h1>Gestion des réservations</h1>
        <p><?= (int) $total ?> réservation(s)</p>
    </div>
</div>

<?php if (!empty($erreurs)): ?>
    <div class="alerte danger" role="alert">
        <ul><?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="reservation-filters" method="get" action="/admin/reservations" data-reservation-search>
    <label>
        Rechercher
        <input type="search" name="q" maxlength="100" value="<?= e($filtres['q'] ?? '') ?>"
               placeholder="Référence, client, e-mail ou film">
    </label>
    <label>
        Statut
        <select name="statut">
            <option value="">Tous</option>
            <?php foreach ($statuts as $statut): ?>
                <option value="<?= e($statut) ?>" <?= ($filtres['statut'] ?? '') === $statut ? 'selected' : '' ?>>
                    <?= e($statut) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>
        Date de début
        <input type="date" name="date_debut" value="<?= e($filtres['date_debut'] ?? '') ?>">
    </label>
    <label>
        Date de fin
        <input type="date" name="date_fin" value="<?= e($filtres['date_fin'] ?? '') ?>">
    </label>
    <label>
        Catégorie de billet
        <select name="id_categorie">
            <option value="">Toutes</option>
            <?php foreach ($categories as $categorie): ?>
                <option value="<?= (int) $categorie['id_categorie'] ?>"
                    <?= (string) ($filtres['id_categorie'] ?? '') === (string) $categorie['id_categorie'] ? 'selected' : '' ?>>
                    <?= e($categorie['nom_categorie']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>
        Trier par
        <select name="tri">
            <option value="date_desc" <?= ($filtres['tri'] ?? '') === 'date_desc' ? 'selected' : '' ?>>Plus récentes</option>
            <option value="date_asc" <?= ($filtres['tri'] ?? '') === 'date_asc' ? 'selected' : '' ?>>Plus anciennes</option>
            <option value="client" <?= ($filtres['tri'] ?? '') === 'client' ? 'selected' : '' ?>>Client</option>
            <option value="total_desc" <?= ($filtres['tri'] ?? '') === 'total_desc' ? 'selected' : '' ?>>Total décroissant</option>
            <option value="total_asc" <?= ($filtres['tri'] ?? '') === 'total_asc' ? 'selected' : '' ?>>Total croissant</option>
            <option value="statut" <?= ($filtres['tri'] ?? '') === 'statut' ? 'selected' : '' ?>>Statut</option>
        </select>
    </label>
    <button class="bouton" type="submit">Appliquer</button>
    <a class="bouton secondaire" href="/admin/reservations">Réinitialiser</a>
</form>

<div class="tableau-wrap">
    <table>
        <thead>
            <tr><th>Référence</th><th>Client</th><th>Date</th><th>Statut</th><th>Billets</th><th>Total</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($reservations as $reservation): ?>
                <tr>
                    <td><?= e($reservation['reference']) ?></td>
                    <td><?= e($reservation['client']) ?><br><small><?= e($reservation['email']) ?></small></td>
                    <td><?= e((new DateTimeImmutable($reservation['date_reservation']))->format('d/m/Y H:i')) ?></td>
                    <td><?= e($reservation['statut']) ?></td>
                    <td><?= (int) $reservation['nombre_billets'] ?></td>
                    <td><?= number_format((float) $reservation['total'], 0, ',', ' ') ?> MAD</td>
                    <td><a href="/admin/reservations/<?= (int) $reservation['id_reservation'] ?>">Détail</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$reservations): ?>
                <tr><td colspan="7" class="vide">Aucune réservation ne correspond à ces critères.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php if ($pages > 1): ?>
    <nav class="pagination" aria-label="Pagination des réservations">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a class="<?= $i === $page ? 'courant' : '' ?>"
               href="?<?= e(http_build_query(array_merge($filtres, ['page' => $i]))) ?>"
                <?= $i === $page ? 'aria-current="page"' : '' ?>>
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<script nonce="<?= e($cspNonce ?? '') ?>" src="/assets/js/admin-reservation-search.js" defer></script>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
