PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS preference_utilisateur (
    id_utilisateur INTEGER PRIMARY KEY REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    langue VARCHAR(5) NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE IF NOT EXISTS journal_action (
    id_journal INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL,
    action VARCHAR(80) NOT NULL,
    entite VARCHAR(50) NOT NULL,
    id_entite INTEGER,
    details TEXT,
    date_action TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_journal_action_date
    ON journal_action(date_action DESC);

ALTER TABLE reservation ADD COLUMN cle_idempotence VARCHAR(64);
CREATE UNIQUE INDEX IF NOT EXISTS idx_reservation_cle_idempotence
    ON reservation(cle_idempotence);
