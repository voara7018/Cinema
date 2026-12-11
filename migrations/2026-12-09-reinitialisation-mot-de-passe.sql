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
