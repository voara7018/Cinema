PRAGMA foreign_keys=OFF;
BEGIN TRANSACTION;

CREATE TABLE role (
    id_role SERIAL PRIMARY KEY,
    nom_role VARCHAR(30) NOT NULL UNIQUE
);

INSERT INTO role (nom_role) VALUES
('CLIENT'),
('EMPLOYE'),
('ADMIN');



CREATE TABLE utilisateur (
    id_utilisateur SERIAL PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    id_role INT NOT NULL REFERENCES role(id_role),
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actif BOOLEAN DEFAULT TRUE
);


CREATE TABLE employe (
    id_employe SERIAL PRIMARY KEY,
    id_utilisateur INT NOT NULL UNIQUE
        REFERENCES utilisateur(id_utilisateur),
    matricule VARCHAR(30) NOT NULL UNIQUE,
    poste VARCHAR(100) NOT NULL,
    date_embauche DATE NOT NULL,
    salaire NUMERIC(12,2),
    actif BOOLEAN DEFAULT TRUE
);