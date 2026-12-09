<?php
declare(strict_types=1);

namespace app\controllers\admin;

use app\models\FilmModel;
use DateTimeImmutable;
use DomainException;
use flight\Engine;
use Flight;
use PDOException;

final class FilmController
{
    private const MAX_AFFICHE_BYTES = 5242880;
    private const AFFICHES_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    private FilmModel $films;

    public function __construct(private Engine $app)
    {
        $this->films = new FilmModel($this->app->db());
    }

    public function index(): void
    {
        $this->app->render('admin/films/index', [
            'titre' => 'Gestion des films',
            'films' => $this->films->lister(),
        ]);
    }

    public function ajouterForm(): void
    {
        $this->afficherFormulaire('Ajouter un film', []);
    }

    public function ajouter(): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/admin/films/ajouter');
            return;
        }

        $erreurs = [];
        $film = $this->validerDonnees($_POST, $erreurs);
        $affiche = $erreurs ? null : $this->enregistrerAffiche($_FILES['affiche'] ?? null, $erreurs);
        if ($erreurs) {
            $this->afficherFormulaire('Ajouter un film', $film, $erreurs);
            return;
        }

        $film['affiche'] = $affiche;
        try {
            $this->films->creer($film);
        } catch (PDOException $exception) {
            $this->supprimerFichierAffiche($affiche);
            throw $exception;
        }

        flash('success', 'Le film a été ajouté.');
        Flight::redirect('/admin/films');
    }

    public function modifierForm(int $id): void
    {
        $film = $this->films->trouverParId($id);
        if (!$film) {
            Flight::halt(404, 'Film introuvable.');
            return;
        }

        $this->afficherFormulaire('Modifier le film', $film, [], $id);
    }

    public function modifier(int $id): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/admin/films');
            return;
        }

        $filmExistant = $this->films->trouverParId($id);
        if (!$filmExistant) {
            Flight::halt(404, 'Film introuvable.');
            return;
        }

        $erreurs = [];
        $film = $this->validerDonnees($_POST, $erreurs);
        $nouvelleAffiche = $erreurs ? null : $this->enregistrerAffiche($_FILES['affiche'] ?? null, $erreurs);
        if ($erreurs) {
            $this->afficherFormulaire(
                'Modifier le film',
                array_merge($filmExistant, $film),
                $erreurs,
                $id
            );
            return;
        }

        $film['affiche'] = $nouvelleAffiche ?? $filmExistant['affiche'];
        try {
            $enregistre = $this->films->modifier($id, $film);
        } catch (PDOException $exception) {
            $this->supprimerFichierAffiche($nouvelleAffiche);
            throw $exception;
        }

        if (!$enregistre) {
            $this->supprimerFichierAffiche($nouvelleAffiche);
            flash('danger', 'Le film n’a pas pu être modifié.');
            Flight::redirect('/admin/films/' . $id . '/modifier');
            return;
        }

        if ($nouvelleAffiche !== null && $nouvelleAffiche !== $filmExistant['affiche']) {
            $this->supprimerFichierAffiche($filmExistant['affiche']);
        }

        flash('success', 'Le film a été modifié.');
        Flight::redirect('/admin/films');
    }

    public function supprimer(int $id): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Action non autorisée.');
            Flight::redirect('/admin/films');
            return;
        }

        $film = $this->films->trouverParId($id);
        if (!$film) {
            Flight::halt(404, 'Film introuvable.');
            return;
        }

        try {
            $supprime = $this->films->supprimer($id);
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
            Flight::redirect('/admin/films');
            return;
        }

        if (!$supprime) {
            flash('danger', 'Le film n’a pas pu être déplacé dans la corbeille.');
            Flight::redirect('/admin/films');
            return;
        }

        flash('success', 'Le film a été déplacé dans la corbeille. Son affiche est conservée.');
        Flight::redirect('/admin/films');
    }

    public function restaurer(int $id): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Action non autorisée.');
            Flight::redirect('/admin/corbeille');
            return;
        }
        try {
            if (!$this->films->restaurer($id)) {
                flash('danger', 'Film introuvable dans la corbeille.');
                Flight::redirect('/admin/corbeille');
                return;
            }
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
            Flight::redirect('/admin/corbeille');
            return;
        }
        flash('success', 'Le film a été restauré.');
        Flight::redirect('/admin/corbeille');
    }

    public function supprimerDefinitivement(int $id): void
    {
        if (!csrf_verifier()) {
            flash('danger', 'Action non autorisée.');
            Flight::redirect('/admin/corbeille');
            return;
        }

        $affiche = null;
        foreach ($this->films->listerSupprimes() as $film) {
            if ((int) $film['id_film'] === $id) {
                $affiche = is_string($film['affiche']) ? $film['affiche'] : null;
                break;
            }
        }

        try {
            $this->films->supprimerDefinitivement($id);
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
            Flight::redirect('/admin/corbeille');
            return;
        } catch (PDOException $exception) {
            error_log('Échec de purge du film : ' . $exception->getMessage());
            flash('danger', 'Le film n’a pas pu être supprimé définitivement.');
            Flight::redirect('/admin/corbeille');
            return;
        }

        $this->supprimerFichierAffiche($affiche);
        flash('success', 'Le film a été supprimé définitivement.');
        Flight::redirect('/admin/corbeille');
    }

    /**
     * @param array<string, mixed> $entree
     * @param array<int, string> $erreurs
     * @return array<string, mixed>
     */
    private function validerDonnees(array $entree, array &$erreurs): array
    {
        $lire = static function (string $cle) use ($entree): string {
            return isset($entree[$cle]) && is_string($entree[$cle])
                ? trim($entree[$cle])
                : '';
        };

        $titre = $lire('titre');
        $description = $lire('description');
        $realisateur = $lire('realisateur');
        $dureeTexte = $lire('duree');
        $dateSortie = $lire('date_sortie');
        $dateExpiration = $lire('date_expiration');
        $genresEntree = $entree['genre_ids'] ?? [];
        $genreIds = [];

        if ($titre === '' || mb_strlen($titre) > 200) {
            $erreurs[] = 'Le titre est obligatoire et ne doit pas dépasser 200 caractères.';
        }
        if (mb_strlen($realisateur) > 150) {
            $erreurs[] = 'Le nom du réalisateur ne doit pas dépasser 150 caractères.';
        }

        if (!is_array($genresEntree)) {
            $erreurs[] = 'La sélection des genres est invalide.';
        } else {
            foreach ($genresEntree as $idGenreBrut) {
                $idGenre = is_int($idGenreBrut) || is_string($idGenreBrut)
                    ? filter_var($idGenreBrut, FILTER_VALIDATE_INT)
                    : false;
                if ($idGenre === false || $idGenre < 1) {
                    $erreurs[] = 'La sélection des genres est invalide.';
                    continue;
                }
                $genreIds[] = $idGenre;
            }

            $genreIds = array_values(array_unique($genreIds));
            $idsDisponibles = array_column($this->films->listerGenres(), 'id_genre');
            if (array_diff($genreIds, $idsDisponibles) !== []) {
                $erreurs[] = 'Un des genres sélectionnés n’existe pas.';
            }
        }

        $duree = filter_var($dureeTexte, FILTER_VALIDATE_INT);
        if ($duree === false || $duree < 1) {
            $erreurs[] = 'La durée doit être un nombre de minutes supérieur à zéro.';
            $duree = 0;
        }

        if ($dateSortie !== '' && !$this->dateValide($dateSortie)) {
            $erreurs[] = 'La date de sortie est invalide.';
        }
        if ($dateExpiration !== '' && !$this->dateValide($dateExpiration)) {
            $erreurs[] = 'La date d’expiration est invalide.';
        }
        if (
            $dateSortie !== ''
            && $dateExpiration !== ''
            && $this->dateValide($dateSortie)
            && $this->dateValide($dateExpiration)
            && $dateExpiration < $dateSortie
        ) {
            $erreurs[] = 'La date d’expiration ne peut pas précéder la date de sortie.';
        }

        return [
            'titre' => $titre,
            'description' => $description !== '' ? $description : null,
            'realisateur' => $realisateur !== '' ? $realisateur : null,
            'genre_ids' => $genreIds,
            'duree' => $duree,
            'date_sortie' => $dateSortie !== '' ? $dateSortie : null,
            'date_expiration' => $dateExpiration !== '' ? $dateExpiration : null,
        ];
    }

    private function dateValide(string $date): bool
    {
        $valeur = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $erreurs = DateTimeImmutable::getLastErrors();

        return $valeur !== false
            && $valeur->format('Y-m-d') === $date
            && ($erreurs === false || ($erreurs['warning_count'] === 0 && $erreurs['error_count'] === 0));
    }

    /**
     * @param mixed $fichier
     * @param array<int, string> $erreurs
     */
    private function enregistrerAffiche(mixed $fichier, array &$erreurs): ?string
    {
        if ($fichier === null || !is_array($fichier)) {
            return null;
        }

        $codeErreur = $fichier['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($codeErreur === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($codeErreur !== UPLOAD_ERR_OK || !is_string($fichier['tmp_name'] ?? null)) {
            $erreurs[] = 'Le téléversement de l’affiche a échoué.';
            return null;
        }

        $taille = filesize($fichier['tmp_name']);
        $image = getimagesize($fichier['tmp_name']);
        $type = is_array($image) ? ($image['mime'] ?? '') : '';
        if ($taille === false || $taille > self::MAX_AFFICHE_BYTES) {
            $erreurs[] = 'L’affiche ne doit pas dépasser 5 Mo.';
            return null;
        }
        if (!isset(self::AFFICHES_TYPES[$type])) {
            $erreurs[] = 'L’affiche doit être une image JPG, PNG, GIF ou WebP valide.';
            return null;
        }

        $repertoire = dirname(__DIR__, 3) . '/public/assets/affiches';
        if (!is_dir($repertoire) && !mkdir($repertoire, 0775, true) && !is_dir($repertoire)) {
            $erreurs[] = 'Le dossier de stockage des affiches n’a pas pu être créé.';
            return null;
        }

        $nom = bin2hex(random_bytes(16)) . '.' . self::AFFICHES_TYPES[$type];
        if (!move_uploaded_file($fichier['tmp_name'], $repertoire . '/' . $nom)) {
            $erreurs[] = 'L’affiche n’a pas pu être enregistrée.';
            return null;
        }

        return $nom;
    }

    private function supprimerFichierAffiche(?string $nom): void
    {
        if (
            $nom === null
            || !preg_match('/^[a-f0-9]{32}\.(jpg|png|gif|webp)$/', $nom)
        ) {
            return;
        }

        $chemin = dirname(__DIR__, 3) . '/public/assets/affiches/' . $nom;
        if (is_file($chemin) && !unlink($chemin)) {
            error_log('Impossible de supprimer l’affiche téléversée : ' . $nom);
        }
    }

    /**
     * @param array<string, mixed> $film
     * @param array<int, string> $erreurs
     */
    private function afficherFormulaire(string $titre, array $film, array $erreurs = [], ?int $id = null): void
    {
        $this->app->render('admin/films/formulaire', [
            'titre' => $titre,
            'film' => $film,
            'erreurs' => $erreurs,
            'idFilm' => $id,
            'genresDisponibles' => $this->films->listerGenres(),
        ]);
    }
}
