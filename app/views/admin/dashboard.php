<?php require __DIR__ . '/../layouts/admin-header.php'; ?>
<section class="hero">
    <p class="sur-titre">ESPACE ADMINISTRATEUR</p>
    <h1>Administration du cinéma</h1>
    <p>Gérez les séances, les réservations, le catalogue des films et les comptes clients depuis cet espace dédié.</p>
</section>
<section class="entete-page">
    <div>
        <h2>Gestion</h2>
        <p>Choisissez la section à administrer.</p>
    </div>
</section>
<div class="d-flex gap-3 flex-wrap">
    <a class="bouton" href="/admin/seances">Gérer les séances</a>
    <a class="bouton" href="/admin/reservations">Gérer les réservations</a>
    <a class="bouton" href="/admin/films">Gérer les films</a>
    <a class="bouton secondaire" href="/admin/clients">Gérer les clients</a>
</div>
<?php require __DIR__ . '/../layouts/admin-footer.php'; ?>
