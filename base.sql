PRAGMA foreign_keys=OFF;
BEGIN TRANSACTION;
CREATE TABLE test (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO test VALUES(1,'Alice Dupont','alice@example.com','2026-05-19 06:03:01');
INSERT INTO test VALUES(2,'Bob Martin','bob@example.com','2026-05-19 06:03:01');
INSERT INTO test VALUES(3,'Charlie Durand','charlie@example.com','2026-05-19 06:03:01');
DELETE FROM sqlite_sequence;
INSERT INTO sqlite_sequence VALUES('test',3);
COMMIT;
