ALTER TABLE utilisateur ADD COLUMN email_verified_at TIMESTAMP NULL;
ALTER TABLE utilisateur ADD COLUMN pending_email VARCHAR(150) NULL;

UPDATE utilisateur
SET email_verified_at = CURRENT_TIMESTAMP
WHERE email_verified_at IS NULL;

CREATE UNIQUE INDEX idx_utilisateur_pending_email
    ON utilisateur(pending_email) WHERE pending_email IS NOT NULL;

CREATE TABLE verification_email_token (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    email_cible TEXT NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_expiration TEXT NOT NULL,
    date_utilisation TEXT
);

CREATE INDEX idx_verification_email_utilisateur
    ON verification_email_token (id_utilisateur, date_utilisation, date_expiration);

CREATE TABLE demande_verification_email (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    adresse_ip TEXT NOT NULL,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_demande_verification_email_ip_date
    ON demande_verification_email (adresse_ip, date_creation);
