<?php
// Erreurs générales d'un formulaire (celles qui ne concernent pas un champ précis).
// Utilisé par plusieurs vues : à modifier ici uniquement.
?>
<?php if (!empty($erreurs)): ?>
    <div class="alerte danger" role="alert">
        <ul><?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>
