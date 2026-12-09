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

INSERT INTO film (
    titre,
    description,
    realisateur,
    duree,
    date_sortie,
    affiche,
    date_expiration
) VALUES
(
    'Beetlejuice Beetlejuice',
    'La famille Deetz retourne à Winter River. Un portail vers l’au-delà est accidentellement ouvert et Beetlejuice revient semer le chaos.',
    'Tim Burton',
    105,
    '2024-09-06',
    'assets/img/Beetlejuice Beetlejuice (2024).jpeg',
    NULL
),
(
    'Witching & Bitching',
    'Deux braqueurs en fuite se retrouvent dans un village mystérieux peuplé de sorcières.',
    'Álex de la Iglesia',
    110,
    '2013-09-27',
    'assets/img/Witching & Bitching (2013).jpeg',
    NULL
),
(
    'Spirited',
    'Un esprit de Noël chargé de réformer un homme égoïste finit par remettre en question sa propre vie.',
    'Sean Anders',
    127,
    '2022-11-18',
    'assets/img/Spirited (2022).jpeg',
    NULL
),
(
    'Shallow Hal',
    'Un homme superficiel tombe amoureux d’une femme après avoir appris à voir la beauté intérieure des personnes.',
    'Peter Farrelly, Bobby Farrelly',
    114,
    '2001-11-09',
    'assets/img/Shallow Hal (2001).jpeg',
    NULL
),
(
    'Moana 2',
    'Moana entreprend un nouveau voyage à travers les océans pour répondre à l’appel de ses ancêtres.',
    'David Derrick Jr., Jason Hand, Dana Ledoux Miller',
    100,
    '2024-11-27',
    'assets/img/Moana 2 (2024).jpeg',
    NULL
),
(
    'Look Both Ways',
    'Après l’université, la vie d’une jeune femme prend deux chemins différents selon le résultat d’un événement inattendu.',
    'Wanuri Kahiu',
    111,
    '2022-08-17',
    'assets/img/Look Both Ways (2022).jpeg',
    NULL
),
(
    'Barbie',
    'Barbie quitte son monde parfait pour découvrir la réalité du monde humain et apprendre à mieux se connaître.',
    'Greta Gerwig',
    114,
    '2023-07-21',
    'assets/img/Barbie (2023).jpeg',
    NULL
),
(
    '13 Going on 30',
    'Une adolescente de 13 ans se réveille mystérieusement dans son corps de femme de 30 ans.',
    'Gary Winick',
    98,
    '2004-04-23',
    'assets/img/13 Going On 30 (2004).jpeg',
    NULL
);

INSERT INTO film (
    titre,
    description,
    realisateur,
    genre,
    duree,
    date_sortie,
    affiche,
    date_expiration
) VALUES
(
    'Beetlejuice Beetlejuice',
    'La famille Deetz retourne à Winter River. Un portail vers l’au-delà est accidentellement ouvert et Beetlejuice revient semer le chaos.',
    'Tim Burton',
    'Comédie, Fantastique, Horreur',
    105,
    '2024-09-06',
    'uploads/films/Beetlejuice Beetlejuice (2024).jpeg',
    NULL
),
(
    'Witching & Bitching',
    'Deux braqueurs en fuite se retrouvent dans un village mystérieux peuplé de sorcières.',
    'Álex de la Iglesia',
    'Comédie, Fantastique, Horreur',
    110,
    '2013-09-27',
    'uploads/films/Witching & Bitching (2013).jpeg',
    NULL
),
(
    'Spirited',
    'Un esprit de Noël chargé de réformer un homme égoïste finit par remettre en question sa propre vie.',
    'Sean Anders',
    'Comédie, Fantastique, Musical',
    127,
    '2022-11-18',
    'uploads/films/Spirited (2022).jpeg',
    NULL
),
(
    'Shallow Hal',
    'Un homme superficiel tombe amoureux d’une femme après avoir appris à voir la beauté intérieure des personnes.',
    'Peter Farrelly, Bobby Farrelly',
    'Comédie, Romance',
    114,
    '2001-11-09',
    'uploads/films/Shallow Hal (2001).jpeg',
    NULL
),
(
    'Moana 2',
    'Moana entreprend un nouveau voyage à travers les océans pour répondre à l’appel de ses ancêtres.',
    'David Derrick Jr., Jason Hand, Dana Ledoux Miller',
    'Animation, Aventure, Famille',
    100,
    '2024-11-27',
    'uploads/films/Moana 2 (2024).jpeg',
    NULL
),
(
    'Look Both Ways',
    'Après l’université, la vie d’une jeune femme prend deux chemins différents selon le résultat d’un événement inattendu.',
    'Wanuri Kahiu',
    'Romance, Comédie, Drame',
    111,
    '2022-08-17',
    'uploads/films/Look Both Ways (2022).jpeg',
    NULL
),
(
    'Barbie',
    'Barbie quitte son monde parfait pour découvrir la réalité du monde humain et apprendre à mieux se connaître.',
    'Greta Gerwig',
    'Comédie, Fantastique, Aventure',
    114,
    '2023-07-21',
    'uploads/films/Barbie (2023).jpeg',
    NULL
),
(
    '13 Going on 30',
    'Une adolescente de 13 ans se réveille mystérieusement dans son corps de femme de 30 ans.',
    'Gary Winick',
    'Comédie, Romance, Fantastique',
    98,
    '2004-04-23',
    'uploads/films/13 Going On 30 (2004).jpeg',
    NULL
);