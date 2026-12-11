<?php
declare(strict_types=1);

namespace app\controllers\admin;

use app\models\ReservationModel;
use DateTimeImmutable;
use DomainException;
use Flight;
use PDOException;

final class ReservationController
{
    private ReservationModel $reservations;

    public function __construct()
    {
        $this->reservations = new ReservationModel(Flight::db());
    }

    public function index(): void
    {
        $statuts = $this->reservations->listerStatuts();
        $categories = $this->reservations->listerCategoriesBillet();
        $erreurs = [];
        $recherche = isset($_GET['q']) && is_string($_GET['q'])
            ? trim(mb_substr($_GET['q'], 0, 100))
            : '';
        $statut = isset($_GET['statut']) && is_string($_GET['statut'])
            ? trim($_GET['statut'])
            : '';
        if ($statut !== '' && !in_array($statut, $statuts, true)) {
            $erreurs[] = 'Le statut demandé n’est pas reconnu.';
            $statut = '';
        }

        $dateDebut = $this->dateFiltre('date_debut', $erreurs);
        $dateFin = $this->dateFiltre('date_fin', $erreurs);
        if ($dateDebut !== '' && $dateFin !== '' && $dateDebut > $dateFin) {
            $erreurs[] = 'La date de début doit précéder la date de fin.';
            $dateDebut = '';
            $dateFin = '';
        }

        $idCategorie = isset($_GET['id_categorie']) && is_string($_GET['id_categorie'])
            ? $_GET['id_categorie']
            : '';
        if ($idCategorie !== '' && !in_array(
            (int) $idCategorie,
            array_column($categories, 'id_categorie'),
            true
        )) {
            $erreurs[] = 'La catégorie de billet demandée n’est pas reconnue.';
            $idCategorie = '';
        }

        $tri = isset($_GET['tri']) && is_string($_GET['tri']) ? $_GET['tri'] : 'date_desc';
        if (!in_array($tri, ['date_desc', 'date_asc', 'client', 'total_asc', 'total_desc', 'statut'], true)) {
            $tri = 'date_desc';
        }

        $filtres = [
            'q' => $recherche,
            'statut' => $statut,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'id_categorie' => $idCategorie,
            'tri' => $tri,
            'en_retard' => ($_GET['en_retard'] ?? '') === '1',
        ];

        $parPage = 3;
        $total = $this->reservations->compterToutesLesReservations($filtres);
        $pages = max(1, (int) ceil($total / $parPage));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $page = min($page, $pages);

        Flight::render('admin/reservations/index', [
            'titre' => 'Gestion des réservations',
            'reservations' => $this->reservations->listerToutesLesReservations(
                $filtres,
                $parPage,
                ($page - 1) * $parPage
            ),
            'filtres' => $filtres,
            'statuts' => $statuts,
            'categories' => $categories,
            'erreurs' => $erreurs,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'cspNonce' => Flight::app()->get('csp_nonce'),
        ]);
    }

    public function detail(int $id): void
    {
        $detail = $this->reservations->trouverDetailAdmin($id);
        if (!$detail) {
            Flight::halt(404, 'Réservation introuvable.');
            return;
        }

        Flight::render('admin/reservations/detail', [
            'titre' => 'Détail de la réservation',
            'detail' => $detail,
        ]);
    }

    public function annuler(int $id): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Action non autorisée.');
            Flight::redirect('/admin/reservations');
            return;
        }

        try {
            $annulee = $this->reservations->annulerParAdministrateur(
                $id,
                (int) $_SESSION['user']['id']
            );
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
            Flight::redirect('/admin/reservations/' . $id);
            return;
        } catch (PDOException $exception) {
            error_log('Échec d’annulation de la réservation : ' . $exception->getMessage());
            flash('danger', 'La réservation n’a pas pu être annulée.');
            Flight::redirect('/admin/reservations/' . $id);
            return;
        }

        flash(
            $annulee ? 'success' : 'danger',
            $annulee ? 'La réservation a été annulée.' : 'Cette réservation est déjà annulée.'
        );
        if ($annulee) {
            journaliser_action('annulation', 'reservation', $id);
        }
        Flight::redirect('/admin/reservations/' . $id);
    }

    private function dateFiltre(string $champ, array &$erreurs): string
    {
        $valeur = isset($_GET[$champ]) && is_string($_GET[$champ]) ? $_GET[$champ] : '';
        if ($valeur === '') {
            return '';
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
        $problemes = DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($problemes !== false && ($problemes['warning_count'] > 0 || $problemes['error_count'] > 0))
            || $date->format('Y-m-d') !== $valeur
        ) {
            $erreurs[] = 'Les dates de filtre doivent être valides.';
            return '';
        }

        return $valeur;
    }
}
