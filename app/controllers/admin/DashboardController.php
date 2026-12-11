<?php
namespace app\controllers\admin;

use app\models\StatistiqueModel;
use DateInterval;
use DateTimeImmutable;
use Flight;

final class DashboardController
{
    private const PERIODE_PAR_DEFAUT_JOURS = 30;
    private const PERIODE_MAX_JOURS = 1826; // 5 ans

    public static function index(): void
    {
        $erreurs = [];
        $periode = self::lirePeriode($erreurs);
        $statistiques = new StatistiqueModel(Flight::db());

        Flight::render('admin/dashboard', [
            'titre' => 'Tableau de bord',
            'periode' => $periode,
            'raccourcis' => self::raccourcis(),
            'erreurs' => $erreurs,
            'bilan' => $statistiques->bilanPeriode($periode['debut'], $periode['fin']),
            'commandesDuJour' => $statistiques->commandesDuJour(),
            'commandesEnAttente' => $statistiques->commandesEnAttente(),
            'commandesEnRetard' => $statistiques->commandesEnRetard(),
            'seancesPlacesBasses' => $statistiques->seancesAvecPeuDePlaces(),
        ]);
    }

    /**
     * Lit date_debut et date_fin dans l'URL. Sans saisie valide, on prend les 30 derniers jours.
     *
     * @param array<int, string> $erreurs
     * @return array{debut: string, fin: string}
     */
    private static function lirePeriode(array &$erreurs): array
    {
        $aujourdhui = new DateTimeImmutable(date('Y-m-d'));
        $defaut = [
            'debut' => $aujourdhui->sub(new DateInterval('P' . (self::PERIODE_PAR_DEFAUT_JOURS - 1) . 'D'))->format('Y-m-d'),
            'fin' => $aujourdhui->format('Y-m-d'),
        ];

        $debut = self::dateSaisie('date_debut');
        $fin = self::dateSaisie('date_fin');
        if ($debut === null && $fin === null) {
            return $defaut;
        }
        if ($debut === null || $fin === null) {
            $erreurs[] = 'Indique une date de début et une date de fin.';
            return $defaut;
        }
        if ($debut > $fin) {
            $erreurs[] = 'La date de début doit précéder la date de fin.';
            return $defaut;
        }

        $duree = (new DateTimeImmutable($debut))->diff(new DateTimeImmutable($fin))->days;
        if ($duree >= self::PERIODE_MAX_JOURS) {
            $erreurs[] = 'La période ne peut pas dépasser 5 ans.';
            return $defaut;
        }

        return ['debut' => $debut, 'fin' => $fin];
    }

    /**
     * Retourne la date saisie au format Y-m-d, ou null si absente ou invalide.
     */
    private static function dateSaisie(string $champ): ?string
    {
        $valeur = is_string($_GET[$champ] ?? null) ? $_GET[$champ] : '';
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

        return ($date !== false && $date->format('Y-m-d') === $valeur) ? $valeur : null;
    }

    /**
     * Périodes prédéfinies affichées sous le formulaire.
     *
     * @return array<int, array{libelle: string, debut: string, fin: string}>
     */
    private static function raccourcis(): array
    {
        $aujourdhui = new DateTimeImmutable(date('Y-m-d'));
        $il = static fn (int $jours): string => $aujourdhui->sub(new DateInterval('P' . $jours . 'D'))->format('Y-m-d');
        $fin = $aujourdhui->format('Y-m-d');

        return [
            ['libelle' => 'Aujourd’hui', 'debut' => $fin, 'fin' => $fin],
            ['libelle' => '7 derniers jours', 'debut' => $il(6), 'fin' => $fin],
            ['libelle' => '30 derniers jours', 'debut' => $il(29), 'fin' => $fin],
            ['libelle' => 'Ce mois-ci', 'debut' => $aujourdhui->format('Y-m-01'), 'fin' => $fin],
        ];
    }
}
