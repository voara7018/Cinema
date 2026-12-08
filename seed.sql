PRAGMA foreign_keys = ON;

INSERT INTO role (nom_role) VALUES
('CLIENT'),
('EMPLOYE');

INSERT INTO salle (nom_salle) VALUES
('Salle 1'),
('Salle 2'),
('Salle 3'),
('Salle 4')
ON CONFLICT(nom_salle) DO NOTHING;

WITH RECURSIVE
    salles(id_salle) AS (
        SELECT id_salle FROM salle WHERE nom_salle IN ('Salle 1', 'Salle 2', 'Salle 3', 'Salle 4')
    ),
    rangees(idx, lettre) AS (
        SELECT 1, 'A'
        UNION ALL
        SELECT 2, 'B'
        UNION ALL
        SELECT 3, 'C'
        UNION ALL
        SELECT 4, 'D'
        UNION ALL
        SELECT 5, 'E'
    ),
    numeros(n) AS (
        SELECT 1
        UNION ALL
        SELECT n + 1 FROM numeros WHERE n < 6
    )
INSERT OR IGNORE INTO siege (id_salle, numero_rangee, numero_siege)
SELECT s.id_salle, r.lettre, num.n
FROM salles s
CROSS JOIN rangees r
CROSS JOIN numeros num
ORDER BY s.id_salle, r.idx, num.n;

INSERT INTO statut_seance (nom_statut) VALUES
('PROGRAMMEE'),
('ANNULEE'),
('TERMINEE');

INSERT INTO statut_reservation (nom_statut) VALUES
('EN_ATTENTE'),
('PAYEE'),
('ANNULEE');

INSERT INTO categorie_age (nom_categorie, age_min, age_max)
VALUES
('ENFANT', 0, 11),
('ADULTE', 12, 59),
('SENIOR', 60, NULL);

INSERT INTO tarif (id_categorie, prix)
SELECT id_categorie,
       CASE nom_categorie
           WHEN 'ENFANT' THEN 20000
           WHEN 'ADULTE' THEN 25000
           WHEN 'SENIOR' THEN 30000
       END
FROM categorie_age
WHERE nom_categorie IN ('ENFANT', 'ADULTE', 'SENIOR');

INSERT INTO statut_paiement (nom_statut) VALUES
('EN_ATTENTE'),
('VALIDE'),
('REFUSE'),
('REMBOURSE');
