PRAGMA foreign_keys = ON;

CREATE TABLE role (
    id_role INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_role VARCHAR(30) NOT NULL UNIQUE
);

INSERT INTO role (nom_role) VALUES
('CLIENT'),
('EMPLOYE');


CREATE TABLE utilisateur (
    id_utilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    id_role INT NOT NULL REFERENCES role(id_role),
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actif BOOLEAN DEFAULT TRUE
);



CREATE TABLE film (
    id_film INTEGER PRIMARY KEY AUTOINCREMENT,
    titre VARCHAR(200) NOT NULL,
    description TEXT,
    realisateur VARCHAR(150),
    genre VARCHAR(100),
    duree INT NOT NULL CHECK (duree > 0),
    date_sortie DATE,
    affiche VARCHAR(255),
    date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_expiration DATE
);

CREATE TABLE salle (
    id_salle INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_salle VARCHAR(50) NOT NULL UNIQUE
);


INSERT INTO salle (nom_salle) VALUES
('Salle 1'),
('Salle 2'),
('Salle 3'),
('Salle 4');


CREATE TABLE siege (
    id_siege INTEGER PRIMARY KEY AUTOINCREMENT,
    id_salle INT NOT NULL REFERENCES salle(id_salle),
    numero_rangee VARCHAR(5) NOT NULL,
    numero_siege INT NOT NULL,

    UNIQUE(id_salle, numero_rangee, numero_siege)
);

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


CREATE TABLE seance (
    id_seance INTEGER PRIMARY KEY AUTOINCREMENT,
    id_film INT NOT NULL REFERENCES film(id_film),
    id_salle INT NOT NULL REFERENCES salle(id_salle),
    date_heure_debut TIMESTAMP NOT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE statut_seance (
    id_statut INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_statut VARCHAR(30) NOT NULL UNIQUE
);

INSERT INTO statut_seance (nom_statut) VALUES
('PROGRAMMEE'),
('ANNULEE'),
('TERMINEE');

CREATE TABLE historique_statut_seance (
    id_historique INTEGER PRIMARY KEY AUTOINCREMENT,
    id_seance INT NOT NULL REFERENCES seance(id_seance),
    id_statut INT NOT NULL REFERENCES statut_seance(id_statut),
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    modifie_par INT REFERENCES utilisateur(id_utilisateur),
    motif TEXT
);

CREATE TABLE reservation (
    id_reservation INTEGER PRIMARY KEY AUTOINCREMENT,
    reference VARCHAR(50) NOT NULL UNIQUE,
    id_utilisateur INT REFERENCES utilisateur(id_utilisateur),
    date_reservation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE statut_reservation (
    id_statut INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_statut VARCHAR(30) NOT NULL UNIQUE
);

INSERT INTO statut_reservation (nom_statut) VALUES
('EN_ATTENTE'),
('PAYEE'),
('ANNULEE');

CREATE TABLE historique_statut_reservation (
    id_historique INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INT NOT NULL
        REFERENCES reservation(id_reservation),
    id_statut INT NOT NULL
        REFERENCES statut_reservation(id_statut),
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    modifie_par INT REFERENCES utilisateur(id_utilisateur),
    motif TEXT
);

CREATE TABLE categorie_age (
    id_categorie INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_categorie VARCHAR(50) NOT NULL UNIQUE,
    age_min INT NOT NULL CHECK (age_min >= 0),
    age_max INT,

    CHECK (age_max IS NULL OR age_max >= age_min)
);

INSERT INTO categorie_age (nom_categorie, age_min, age_max)
VALUES
('ENFANT', 0, 11),
('ADULTE', 12, 59),
('SENIOR', 60, NULL);


CREATE TABLE tarif (
    id_tarif INTEGER PRIMARY KEY AUTOINCREMENT,
    id_categorie INT NOT NULL
        REFERENCES categorie_age(id_categorie),
    prix NUMERIC(10,2) NOT NULL CHECK (prix > 0),
    UNIQUE(id_categorie)
);

INSERT INTO tarif (id_categorie, prix)
SELECT id_categorie,
       CASE nom_categorie
           WHEN 'ENFANT' THEN 20000
           WHEN 'ADULTE' THEN 25000
           WHEN 'SENIOR' THEN 30000
       END
FROM categorie_age
WHERE nom_categorie IN ('ENFANT', 'ADULTE', 'SENIOR');

CREATE TABLE billet (
    id_billet INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INT NOT NULL
        REFERENCES reservation(id_reservation),
    id_seance INT NOT NULL
        REFERENCES seance(id_seance),
    id_siege INT NOT NULL
        REFERENCES siege(id_siege),
    id_tarif INT NOT NULL
        REFERENCES tarif(id_tarif),
    code_billet VARCHAR(100) NOT NULL UNIQUE,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(id_seance, id_siege)
);

CREATE TABLE paiement (
    id_paiement INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INT NOT NULL
        REFERENCES reservation(id_reservation),
    montant NUMERIC(12,2) NOT NULL CHECK (montant > 0),
    mode_paiement VARCHAR(30) NOT NULL
        CHECK (mode_paiement IN (
            'ESPECES',
            'CARTE',
            'MOBILE_MONEY'
        )),
    reference_paiement VARCHAR(100),
    date_paiement TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE statut_paiement (
    id_statut INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_statut VARCHAR(30) NOT NULL UNIQUE
);

INSERT INTO statut_paiement (nom_statut) VALUES
('EN_ATTENTE'),
('VALIDE'),
('REFUSE'),
('REMBOURSE');

CREATE TABLE historique_statut_paiement (
    id_historique INTEGER PRIMARY KEY AUTOINCREMENT,
    id_paiement INT NOT NULL
        REFERENCES paiement(id_paiement),
    id_statut INT NOT NULL
        REFERENCES statut_paiement(id_statut),
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    modifie_par INT REFERENCES utilisateur(id_utilisateur),
    motif TEXT
);

CREATE TABLE annulation_seance (
    id_annulation INTEGER PRIMARY KEY AUTOINCREMENT,
    id_seance INT NOT NULL UNIQUE
        REFERENCES seance(id_seance),
    id_utilisateur INT NOT NULL
        REFERENCES utilisateur(id_utilisateur),
    motif TEXT NOT NULL,
    date_annulation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

