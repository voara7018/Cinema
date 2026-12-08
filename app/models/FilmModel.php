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
        return $this->db->query(
            'SELECT id_film, titre, description, realisateur, genre, duree, date_sortie, affiche, date_expiration
             FROM film
             ORDER BY titre COLLATE NOCASE'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|false
     */
    public function trouverParId(int $id): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT id_film, titre, description, realisateur, genre, duree, date_sortie, affiche, date_expiration
             FROM film
             WHERE id_film = :id'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string, mixed> $film
     */
    public function creer(array $film): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO film (titre, description, realisateur, genre, duree, date_sortie, affiche, date_expiration)
             VALUES (:titre, :description, :realisateur, :genre, :duree, :date_sortie, :affiche, :date_expiration)'
        );
        $stmt->execute($film);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $film
     */
    public function modifier(int $id, array $film): bool
    {
        $film['id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE film
             SET titre = :titre,
                 description = :description,
                 realisateur = :realisateur,
                 genre = :genre,
                 duree = :duree,
                 date_sortie = :date_sortie,
                 affiche = :affiche,
                 date_expiration = :date_expiration
             WHERE id_film = :id'
        );

        return $stmt->execute($film);
    }

    public function supprimer(int $id): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM film
             WHERE id_film = :id
               AND NOT EXISTS (
                   SELECT 1 FROM seance WHERE seance.id_film = film.id_film
               )'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
