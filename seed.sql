PRAGMA foreign_keys = ON;

-- =====================================
-- 1. ROLES
-- =====================================

INSERT INTO role (nom_role) VALUES
('CLIENT'),
('EMPLOYE');


-- =====================================
-- 2. SALLES
-- =====================================

INSERT INTO salle (nom_salle) VALUES
('Salle 1'),
('Salle 2'),
('Salle 3'),
('Salle 4');


-- =====================================
-- 3. SIEGES
-- =====================================

INSERT INTO siege (id_salle, numero_rangee, numero_siege) VALUES
(1, 'A', 1),
(1, 'A', 2),
(1, 'A', 3),
(1, 'A', 4),
(1, 'B', 1),
(1, 'B', 2),
(1, 'B', 3),
(1, 'B', 4),
(2, 'A', 1),
(2, 'A', 2),
(2, 'B', 1),
(2, 'B', 2);


-- =====================================
-- 4. STATUTS DES SEANCES
-- =====================================

INSERT INTO statut_seance (nom_statut) VALUES
('PROGRAMMEE'),
('ANNULEE'),
('TERMINEE');


-- =====================================
-- 5. STATUTS DES RESERVATIONS
-- =====================================

INSERT INTO statut_reservation (nom_statut) VALUES
('EN_ATTENTE'),
('PAYEE'),
('ANNULEE');


-- =====================================
-- 6. CATEGORIES D'AGE
-- =====================================

INSERT INTO categorie_age (nom_categorie, age_min, age_max)
VALUES
('ENFANT', 0, 11),
('ADULTE', 12, 59),
('SENIOR', 60, NULL);


-- =====================================
-- 7. TARIFS
-- =====================================

INSERT INTO tarif (id_categorie, prix)
SELECT
    id_categorie,
    CASE nom_categorie
        WHEN 'ENFANT' THEN 20000
        WHEN 'ADULTE' THEN 25000
        WHEN 'SENIOR' THEN 30000
    END
FROM categorie_age
WHERE nom_categorie IN ('ENFANT', 'ADULTE', 'SENIOR');


-- =====================================
-- 8. STATUTS DES PAIEMENTS
-- =====================================

INSERT INTO statut_paiement (nom_statut) VALUES
('EN_ATTENTE'),
('VALIDE'),
('REFUSE'),
('REMBOURSE');


-- =====================================
-- 9. GENRES
-- =====================================

CREATE TABLE IF NOT EXISTS genre (
    id_genre INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_genre VARCHAR(100) NOT NULL UNIQUE
);


-- =====================================
-- 10. LIAISON FILM - GENRE
-- =====================================

CREATE TABLE IF NOT EXISTS film_genre (
    id_film INTEGER NOT NULL,
    id_genre INTEGER NOT NULL,

    PRIMARY KEY (id_film, id_genre),

    FOREIGN KEY (id_film) REFERENCES film(id_film),
    FOREIGN KEY (id_genre) REFERENCES genre(id_genre)
);



INSERT OR IGNORE INTO genre (nom_genre) VALUES
('Action'),
('Comédie'),
('Drame'),
('Horreur'),
('Romance'),
('Science-fiction'),
('Aventure'),
('Animation'),
('Thriller'),
('Fantastique');


-- Récupérer les anciens genres des films
INSERT OR IGNORE INTO genre (nom_genre)
SELECT DISTINCT TRIM(genre)
FROM film
WHERE genre IS NOT NULL
  AND TRIM(genre) <> '';


-- Associer chaque film à son ancien genre
INSERT OR IGNORE INTO film_genre (id_film, id_genre)
SELECT f.id_film, g.id_genre
FROM film f
INNER JOIN genre g
    ON g.nom_genre = TRIM(f.genre)
WHERE f.genre IS NOT NULL
  AND TRIM(f.genre) <> '';


-- Supprimer l'ancienne colonne
ALTER TABLE film DROP COLUMN genre;