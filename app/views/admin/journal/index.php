<?php require __DIR__ . '/../../layouts/admin-header.php'; ?>
<div class="entete-page">
    <div>
        <p class="sur-titre">ADMINISTRATION</p>
        <h1>Journal des actions sensibles</h1>
    </div>
</div>
<div class="tableau-wrap">
    <table>
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Élément</th><th>Détail</th></tr></thead>
        <tbody>
            <?php foreach ($actions as $action): ?>
                <tr>
                    <td><?= e((new DateTimeImmutable($action['date_action']))->format('d/m/Y H:i:s')) ?></td>
                    <td><?= e($action['utilisateur'] ?? 'Compte supprimé') ?></td>
                    <td><?= e($action['action']) ?></td>
                    <td><?= e($action['entite']) ?><?= $action['id_entite'] === null ? '' : ' #' . (int) $action['id_entite'] ?></td>
                    <td><?= e($action['details'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$actions): ?><tr><td colspan="5" class="vide">Aucune action enregistrée.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
