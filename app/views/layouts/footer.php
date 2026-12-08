</main>
<footer class="pied-page">
    <p>© <?= date('Y') ?> Cinéplex</p>
    <nav aria-label="Navigation de pied de page">
        <?php if (($roleConnecte ?? 0) === 2): ?>
            <a href="/backoffice/clients">Gestion des clients</a>
            <a href="/backoffice/films">Gestion des films</a>
        <?php else: ?>
            <a href="/">Séances et réservation</a>
            <?php if (($roleConnecte ?? 0) === 1): ?>
                <a href="/reservations">Historique et tickets</a>
            <?php else: ?>
                <a href="/connexion">Connexion visiteur</a>
            <?php endif; ?>
        <?php endif; ?>
    </nav>
</footer>
</body>
</html>
