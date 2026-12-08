<?php require __DIR__ . '/../../layouts/admin-header.php'; ?>
<div class="entete-page"><div><p class="sur-titre">ADMINISTRATION</p><h1>Gestion des clients</h1><p><?= (int) $total ?> client(s) trouvé(s)</p></div><a class="bouton" href="/admin/clients/ajouter">+ Ajouter un client</a></div>
<form class="recherche" method="get" action="/admin/clients">
    <input name="q" placeholder="Rechercher par nom ou e-mail" value="<?= e($recherche) ?>">
    <button class="bouton" type="submit">Rechercher</button>
</form>
<div class="tableau-wrap"><table><thead><tr><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>État</th><th>Action</th></tr></thead><tbody>
<?php foreach ($clients as $client): ?>
<tr><td><?= e($client['username']) ?></td><td><?= e($client['email']) ?></td><td><?= e($client['telephone']) ?></td><td><span class="badge <?= $client['actif'] ? 'actif' : 'inactif' ?>"><?= $client['actif'] ? 'Actif' : 'Désactivé' ?></span></td><td><a href="/admin/clients/<?= (int) $client['id_utilisateur'] ?>">Voir le détail</a></td></tr>
<?php endforeach; ?>
<?php if (!$clients): ?><tr><td colspan="5" class="vide">Aucun client trouvé.</td></tr><?php endif; ?>
</tbody></table></div>
<?php if ($pages > 1): ?><div class="pagination"><?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $page ? 'courant' : '' ?>" href="?q=<?= urlencode($recherche) ?>&page=<?= $i ?>"><?= $i ?></a><?php endfor; ?></div><?php endif; ?>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
