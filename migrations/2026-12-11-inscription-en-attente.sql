CREATE TABLE inscription_en_attente (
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
