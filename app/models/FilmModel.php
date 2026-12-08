<?php
declare(strict_types=1);

namespace app\models;

use PDO;

final class FilmModel
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lister(): array
    {
        $films = $this->db->query(
            'SELECT id_film, titre, description, realisateur, duree, date_sortie, affiche, date_expiration
             FROM film
             ORDER BY titre COLLATE NOCASE'
        )->fetchAll(PDO::FETCH_ASSOC);

        return $this->ajouterGenres($films);
    }

    /**
     * @return array<string, mixed>|false
     */
    public function trouverParId(int $id): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT id_film, titre, description, realisateur, duree, date_sortie, affiche, date_expiration
             FROM film
             WHERE id_film = :id'
        );
        $stmt->execute(['id' => $id]);

        $film = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($film === false) {
            return false;
        }

        return $this->ajouterGenres([$film])[0];
    }

    /**
     * @return array<int, array{id_genre: int, nom_genre: string}>
     */
    public function listerGenres(): array
    {
        $genres = $this->db->query(
            'SELECT id_genre, nom_genre
             FROM genre
             ORDER BY nom_genre COLLATE NOCASE'
        )->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            static fn (array $genre): array => [
                'id_genre' => (int) $genre['id_genre'],
                'nom_genre' => (string) $genre['nom_genre'],
            ],
            $genres
        );
    }

    /**
     * @param array<string, mixed> $film
     */
    public function creer(array $film): int
    {
        $genreIds = $film['genre_ids'] ?? [];
        unset($film['genre_ids']);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO film (titre, description, realisateur, duree, date_sortie, affiche, date_expiration)
                 VALUES (:titre, :description, :realisateur, :duree, :date_sortie, :affiche, :date_expiration)'
            );
            $stmt->execute($film);

            $id = (int) $this->db->lastInsertId();
            $this->enregistrerGenres($id, $genreIds);
            $this->db->commit();

            return $id;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $film
     */
    public function modifier(int $id, array $film): bool
    {
        $genreIds = $film['genre_ids'] ?? [];
        unset($film['genre_ids']);
        $film['id'] = $id;

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE film
                 SET titre = :titre,
                     description = :description,
                     realisateur = :realisateur,
                     duree = :duree,
                     date_sortie = :date_sortie,
                     affiche = :affiche,
                     date_expiration = :date_expiration
                 WHERE id_film = :id'
            );
            $enregistre = $stmt->execute($film);

            if ($enregistre) {
                $this->enregistrerGenres($id, $genreIds);
                $this->db->commit();
                return true;
            }

            $this->db->rollBack();
            return false;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function supprimer(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $liens = $this->db->prepare('DELETE FROM film_genre WHERE id_film = :id');
            $liens->execute(['id' => $id]);

            $stmt = $this->db->prepare(
                'DELETE FROM film
                 WHERE id_film = :id
                   AND NOT EXISTS (
                       SELECT 1 FROM seance WHERE seance.id_film = film.id_film
                   )'
            );
            $stmt->execute(['id' => $id]);

            if ($stmt->rowCount() === 0) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @param array<int, array<string, mixed>> $films
     * @return array<int, array<string, mixed>>
     */
    private function ajouterGenres(array $films): array
    {
        if ($films === []) {
            return $films;
        }

        $idsFilms = array_map(static fn (array $film): int => (int) $film['id_film'], $films);
        $placeholders = implode(', ', array_fill(0, count($idsFilms), '?'));
        $stmt = $this->db->prepare(
            'SELECT fg.id_film, fg.id_genre, g.nom_genre
             FROM film_genre fg
             INNER JOIN genre g ON g.id_genre = fg.id_genre
             WHERE fg.id_film IN (' . $placeholders . ')
             ORDER BY g.nom_genre COLLATE NOCASE'
        );
        $stmt->execute($idsFilms);

        $genresParFilm = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $genre) {
            $idFilm = (int) $genre['id_film'];
            $genresParFilm[$idFilm]['genre_ids'][] = (int) $genre['id_genre'];
            $genresParFilm[$idFilm]['genres'][] = (string) $genre['nom_genre'];
        }

        foreach ($films as &$film) {
            $genres = $genresParFilm[(int) $film['id_film']] ?? [];
            $film['genre_ids'] = $genres['genre_ids'] ?? [];
            $film['genres'] = $genres['genres'] ?? [];
        }
        unset($film);

        return $films;
    }

    /**
     * @param array<int, int> $genreIds
     */
    private function enregistrerGenres(int $idFilm, array $genreIds): void
    {
        $supprimer = $this->db->prepare('DELETE FROM film_genre WHERE id_film = :id_film');
        $supprimer->execute(['id_film' => $idFilm]);

        if ($genreIds === []) {
            return;
        }

        $ajouter = $this->db->prepare(
            'INSERT INTO film_genre (id_film, id_genre)
             VALUES (:id_film, :id_genre)'
        );
        foreach ($genreIds as $idGenre) {
            $ajouter->execute(['id_film' => $idFilm, 'id_genre' => $idGenre]);
        }
    }
}
