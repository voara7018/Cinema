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
        $urlCanonique = url_formulaire_canonique('/admin/films/ajouter');
        if ($urlCanonique !== null) {
            Flight::redirect($urlCanonique);
            return;
        }
        $etat = lire_etat_formulaire('film-ajouter');
        $this->afficherFormulaire('Ajouter un film', $etat['saisie'], $etat['erreurs'], null, $etat['jeton']);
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
            $jeton = enregistrer_etat_formulaire('film-ajouter', $film, $erreurs);
            Flight::redirect(url_reprise_formulaire('/admin/films/ajouter', $jeton));
            return;
        }

        $film['affiche'] = $affiche;
        try {
            $this->films->creer($film);
        } catch (PDOException $exception) {
            $this->supprimerFichierAffiche($affiche);
            throw $exception;
        }

        nettoyer_etat_formulaire('film-ajouter');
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

        $urlCanonique = url_formulaire_canonique('/admin/films/' . $id . '/modifier');
        if ($urlCanonique !== null) {
            Flight::redirect($urlCanonique);
            return;
        }
        $cle = 'film-modifier-' . $id;
        $etat = lire_etat_formulaire($cle);
        $this->afficherFormulaire(
            'Modifier le film',
            array_merge($film, $etat['saisie']),
            $etat['erreurs'],
            $id,
            $etat['jeton']
        );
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
            $cle = 'film-modifier-' . $id;
            $jeton = enregistrer_etat_formulaire($cle, $film, $erreurs);
            Flight::redirect(url_reprise_formulaire('/admin/films/' . $id . '/modifier', $jeton));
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
            nettoyer_etat_formulaire('film-modifier-' . $id);
            flash('danger', 'Le film n’a pas pu être modifié.');
            Flight::redirect('/admin/films/' . $id . '/modifier');
            return;
        }

        nettoyer_etat_formulaire('film-modifier-' . $id);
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

        journaliser_action('mise en corbeille', 'film', $id, (string) $film['titre']);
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
        journaliser_action('restauration', 'film', $id);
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

        journaliser_action('suppression définitive', 'film', $id);
        $this->supprimerFichierAffiche($affiche);
        flash('success', 'Le film a été supprimé définitivement.');
        Flight::redirect('/admin/corbeille');
    }

    /**
     * @param array<string, mixed> $entree
     * @param array<string, string> $erreurs
     * @return array<string, mixed>
     */
    /**
     * Contrôle la liste des genres (identifiants existants, sans doublon) et renvoie les identifiants valides.
     *
     * @param mixed $genresEntree valeur brute envoyée par le formulaire
     * @return array<int, int>
     */
    private function validerGenres($genresEntree, array &$erreurs): array
    {
        if (!is_array($genresEntree)) {
            $erreurs['genre_ids'] = 'La sélection des genres est invalide.';
            return [];
        }

        $genreIds = [];
        foreach ($genresEntree as $idGenreBrut) {
            $idGenre = is_int($idGenreBrut) || is_string($idGenreBrut)
                ? filter_var($idGenreBrut, FILTER_VALIDATE_INT)
                : false;
            if ($idGenre === false || $idGenre < 1) {
                $erreurs['genre_ids'] = 'La sélection des genres est invalide.';
                continue;
            }
            $genreIds[] = $idGenre;
        }

        $genreIds = array_values(array_unique($genreIds));
        $idsDisponibles = array_column($this->films->listerGenres(), 'id_genre');
        if (array_diff($genreIds, $idsDisponibles) !== []) {
            $erreurs['genre_ids'] = 'Un des genres sélectionnés n’existe pas.';
        }

        return $genreIds;
    }

    /**
     * Contrôle les dates de sortie et d'expiration (format et ordre).
     */
    private function validerDates(string $dateSortie, string $dateExpiration, array &$erreurs): void
    {
        if ($dateSortie !== '' && !$this->dateValide($dateSortie)) {
            $erreurs['date_sortie'] = 'La date de sortie est invalide.';
        }
        if ($dateExpiration !== '' && !$this->dateValide($dateExpiration)) {
            $erreurs['date_expiration'] = 'La date d’expiration est invalide.';
        }
        if (
            $dateSortie !== ''
            && $dateExpiration !== ''
            && $this->dateValide($dateSortie)
            && $this->dateValide($dateExpiration)
            && $dateExpiration < $dateSortie
        ) {
            $erreurs['date_expiration'] = 'La date d’expiration ne peut pas précéder la date de sortie.';
        }
    }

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

        if ($titre === '' || mb_strlen($titre) > 200) {
            $erreurs['titre'] = 'Le titre est obligatoire et ne doit pas dépasser 200 caractères.';
        }
        if (mb_strlen($realisateur) > 150) {
            $erreurs['realisateur'] = 'Le nom du réalisateur ne doit pas dépasser 150 caractères.';
        }

        $genreIds = $this->validerGenres($genresEntree, $erreurs);

        $duree = filter_var($dureeTexte, FILTER_VALIDATE_INT);
        if ($duree === false || $duree < 1) {
            $erreurs['duree'] = 'La durée doit être un nombre de minutes supérieur à zéro.';
            $duree = 0;
        }

        $this->validerDates($dateSortie, $dateExpiration, $erreurs);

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
     * @param array<string, string> $erreurs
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
            $erreurs['affiche'] = 'Le téléversement de l’affiche a échoué.';
            return null;
        }

        $taille = filesize($fichier['tmp_name']);
        $image = getimagesize($fichier['tmp_name']);
        $type = is_array($image) ? ($image['mime'] ?? '') : '';
        if ($taille === false || $taille > self::MAX_AFFICHE_BYTES) {
            $erreurs['affiche'] = 'L’affiche ne doit pas dépasser 5 Mo.';
            return null;
        }
        if (!isset(self::AFFICHES_TYPES[$type])) {
            $erreurs['affiche'] = 'L’affiche doit être une image JPG, PNG, GIF ou WebP valide.';
            return null;
        }

        $repertoire = dirname(__DIR__, 3) . '/public/assets/affiches';
        if (!is_dir($repertoire) && !mkdir($repertoire, 0775, true) && !is_dir($repertoire)) {
            $erreurs['affiche'] = 'Le dossier de stockage des affiches n’a pas pu être créé.';
            return null;
        }

        $nom = bin2hex(random_bytes(16)) . '.' . self::AFFICHES_TYPES[$type];
        if (!move_uploaded_file($fichier['tmp_name'], $repertoire . '/' . $nom)) {
            $erreurs['affiche'] = 'L’affiche n’a pas pu être enregistrée.';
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
     * @param array<string, string> $erreurs
     */
    private function afficherFormulaire(
        string $titre,
        array $film,
        array $erreurs = [],
        ?int $id = null,
        ?string $jetonFormulaire = null
    ): void
    {
        $this->app->render('admin/films/formulaire', [
            'titre' => $titre,
            'film' => $film,
            'erreurs' => $erreurs,
            'idFilm' => $id,
            'jetonFormulaire' => $jetonFormulaire,
            'genresDisponibles' => $this->films->listerGenres(),
        ]);
    }
}
