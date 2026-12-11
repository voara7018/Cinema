PRAGMA foreign_keys = ON;

CREATE TABLE role (
    id_role INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_role VARCHAR(30) NOT NULL UNIQUE
);

CREATE TABLE utilisateur (
    id_utilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    id_role INT NOT NULL REFERENCES role(id_role),
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actif BOOLEAN DEFAULT TRUE,
    email_verified_at TIMESTAMP NULL,
    pending_email VARCHAR(150) NULL,
    deleted_at TIMESTAMP NULL
);

CREATE UNIQUE INDEX idx_utilisateur_pending_email
    ON utilisateur(pending_email) WHERE pending_email IS NOT NULL;
CREATE TABLE preference_utilisateur (
    id_utilisateur INTEGER PRIMARY KEY REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    langue VARCHAR(5) NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE journal_action (
    id_journal INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL,
    action VARCHAR(80) NOT NULL,
    entite VARCHAR(50) NOT NULL,
    id_entite INTEGER,
    details TEXT,
    date_action TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_journal_action_date ON journal_action(date_action DESC);

CREATE TABLE film (
    id_film INTEGER PRIMARY KEY AUTOINCREMENT,
    titre VARCHAR(200) NOT NULL,
    description TEXT,
    realisateur VARCHAR(150),
    duree INT NOT NULL CHECK (duree > 0),
    date_sortie DATE,
    affiche VARCHAR(255),
    date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_expiration DATE,
    deleted_at TIMESTAMP NULL
);

CREATE TABLE genre (
    id_genre INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_genre VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE film_genre (
    id_film INT NOT NULL REFERENCES film(id_film),
    id_genre INT NOT NULL REFERENCES genre(id_genre),
    PRIMARY KEY (id_film, id_genre)
);

CREATE TABLE salle (
    id_salle INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_salle VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE siege (
    id_siege INTEGER PRIMARY KEY AUTOINCREMENT,
    id_salle INT NOT NULL REFERENCES salle(id_salle),
    numero_rangee VARCHAR(5) NOT NULL,
    numero_siege INT NOT NULL,
    UNIQUE(id_salle, numero_rangee, numero_siege)
);

CREATE TABLE seance (
    id_seance INTEGER PRIMARY KEY AUTOINCREMENT,
    id_film INT NOT NULL REFERENCES film(id_film),
    id_salle INT NOT NULL REFERENCES salle(id_salle),
    date_heure_debut TIMESTAMP NOT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

CREATE TABLE statut_seance (
    id_statut INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_statut VARCHAR(30) NOT NULL UNIQUE
);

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
    cle_idempotence VARCHAR(64) UNIQUE,
    date_reservation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE statut_reservation (
    id_statut INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_statut VARCHAR(30) NOT NULL UNIQUE
);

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

CREATE TABLE tarif (
    id_tarif INTEGER PRIMARY KEY AUTOINCREMENT,
    id_categorie INT NOT NULL
        REFERENCES categorie_age(id_categorie),
    prix NUMERIC(10,2) NOT NULL CHECK (prix > 0),
    UNIQUE(id_categorie)
);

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
    prix_unitaire NUMERIC(10,2) NOT NULL CHECK (prix_unitaire > 0),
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


CREATE TABLE IF NOT EXISTS reinitialisation_mot_de_passe (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_expiration TEXT NOT NULL,
    date_utilisation TEXT
);

CREATE INDEX IF NOT EXISTS idx_reinitialisation_utilisateur
    ON reinitialisation_mot_de_passe (id_utilisateur, date_utilisation, date_expiration);

CREATE TABLE IF NOT EXISTS demande_reinitialisation_mot_de_passe (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    adresse_ip TEXT NOT NULL,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_demande_reinitialisation_ip_date
    ON demande_reinitialisation_mot_de_passe (adresse_ip, date_creation);

CREATE TABLE IF NOT EXISTS verification_email_token (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    email_cible TEXT NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_expiration TEXT NOT NULL,
    date_utilisation TEXT
);

CREATE INDEX IF NOT EXISTS idx_verification_email_utilisateur
    ON verification_email_token (id_utilisateur, date_utilisation, date_expiration);

CREATE TABLE IF NOT EXISTS demande_verification_email (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    adresse_ip TEXT NOT NULL,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_demande_verification_email_ip_date
    ON demande_verification_email (adresse_ip, date_creation);

CREATE TABLE IF NOT EXISTS inscription_en_attente (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    token_hash TEXT NOT NULL UNIQUE,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_expiration TEXT NOT NULL
);

CREATE UNIQUE INDEX idx_inscription_attente_username
    ON inscription_en_attente(username);

CREATE UNIQUE INDEX idx_inscription_attente_email
    ON inscription_en_attente(email);