<?php require __DIR__ . '/../../layouts/admin-header.php'; ?>
<section class="carte">
    <p class="sur-titre">FICHE CLIENT</p><h1><?= e($client['username']) ?></h1>
    <dl class="details"><dt>Adresse e-mail</dt><dd><?= e($client['email']) ?></dd><dt>Téléphone</dt><dd><?= e($client['telephone'] ?: 'Non renseigné') ?></dd><dt>Créé le</dt><dd><?= e($client['date_creation']) ?></dd><dt>État</dt><dd><?= $client['actif'] ? 'Actif' : 'Désactivé' ?></dd></dl>
    <a class="bouton" href="/admin/clients/<?= (int) $client['id_utilisateur'] ?>/modifier">Modifier</a>
    <form class="inline" method="post" action="/admin/clients/<?= (int) $client['id_utilisateur'] ?>/statut"
          onsubmit="return confirm('<?= $client['actif'] ? 'Confirmer la désactivation de ce client ?' : 'Confirmer la réactivation de ce client ?' ?>');">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <button class="bouton <?= $client['actif'] ? 'danger-bouton' : 'secondaire' ?>" type="submit"><?= $client['actif'] ? 'Désactiver le compte' : 'Réactiver le compte' ?></button>
    </form>
    <form method="post" action="/admin/clients/<?= (int) $client['id_utilisateur'] ?>/supprimer"
          onsubmit="return confirm('Déplacer ce client dans la corbeille ? Son historique sera conservé.');">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <button class="bouton danger-bouton" type="submit">Supprimer le client</button>
    </form>
    <a class="retour" href="/admin/clients">← Retour à la liste</a>
</section>
<?php require __DIR__ . '/../../layouts/admin-footer.php'; ?>
