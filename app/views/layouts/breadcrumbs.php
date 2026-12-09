<?php
$chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$chemin = is_string($chemin) ? rtrim($chemin, '/') : '/';
$chemin = $chemin !== '' ? $chemin : '/';
$segments = array_values(array_filter(explode('/', trim($chemin, '/')), 'strlen'));
$filAriane = [];
$titrePage = (string) ($titre ?? 'Page');

$estAdministration = $chemin === '/admin' || strncmp($chemin, '/admin/', 7) === 0;
if ($estAdministration) {
    if ($chemin === '/admin/connexion') {
        $filAriane[] = ['label' => 'Site visiteurs', 'url' => '/'];
        $filAriane[] = ['label' => $titrePage, 'url' => null];
    } elseif ($chemin === '/admin') {
        $filAriane[] = ['label' => 'Tableau de bord', 'url' => null];
    } else {
        $filAriane[] = ['label' => 'Tableau de bord', 'url' => '/admin/'];
        $section = $segments[1] ?? '';
        $sections = [
            'clients' => 'Clients',
            'films' => 'Films',
            'seances' => 'Séances',
            'reservations' => 'Réservations',
        ];

        if (isset($sections[$section])) {
            $urlSection = '/admin/' . $section;
            $aUnEnfant = count($segments) > 2;
            $filAriane[] = [
                'label' => $aUnEnfant ? $sections[$section] : $titrePage,
                'url' => $aUnEnfant ? $urlSection : null,
            ];

            if ($aUnEnfant) {
                $identifiant = $segments[2];
                $estIdentifiant = preg_match('/^\d+$/D', $identifiant) === 1;

                if ($section === 'clients' && $estIdentifiant) {
                    $nomClient = (string) ($client['username'] ?? 'Client #' . $identifiant);
                    $estModification = ($segments[3] ?? '') === 'modifier';
                    $filAriane[] = [
                        'label' => $nomClient,
                        'url' => $estModification ? $urlSection . '/' . $identifiant : null,
                    ];
                    if ($estModification) {
                        $filAriane[] = ['label' => $titrePage, 'url' => null];
                    }
                } elseif ($section === 'reservations' && $estIdentifiant) {
                    $filAriane[] = ['label' => $titrePage, 'url' => null];
                } else {
                    $filAriane[] = ['label' => $titrePage, 'url' => null];
                }
            }
        } else {
            $filAriane[] = ['label' => $titrePage, 'url' => null];
        }
    }
} elseif ($chemin === '/') {
    $filAriane[] = ['label' => 'Accueil', 'url' => null];
} else {
    if (preg_match('~^/seances/\d+/reserver$~', $chemin) === 1) {
        $filAriane[] = ['label' => 'Séances', 'url' => '/'];
    } else {
        $filAriane[] = ['label' => 'Accueil', 'url' => '/'];
    }
    if (preg_match('~^/reservations/\d+$~', $chemin) === 1) {
        $filAriane[] = ['label' => 'Mes réservations', 'url' => '/reservations'];
    }
    $filAriane[] = ['label' => $titrePage, 'url' => null];
}
?>
<nav class="fil-ariane" aria-label="Fil d’Ariane">
    <ol>
        <?php foreach ($filAriane as $element): ?>
            <li>
                <?php if ($element['url'] !== null): ?>
                    <a href="<?= e($element['url']) ?>"><?= e($element['label']) ?></a>
                <?php else: ?>
                    <span aria-current="page"><?= e($element['label']) ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
