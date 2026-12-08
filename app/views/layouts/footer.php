</main>
<footer class="pied-page">
    <p>© <?= date('Y') ?> Cinéplex</p>
    <nav aria-label="Navigation de pied de page">
        <a href="/">Séances et réservation</a>
        <?php if (!empty($_SESSION['user']) && (int) ($_SESSION['user']['role'] ?? 0) === 1): ?>
            <a href="/reservations">Historique et tickets</a>
        <?php else: ?>
            <a href="/connexion">Connexion visiteur</a>
        <?php endif; ?>
    </nav>
</footer>
</body>
</html>
