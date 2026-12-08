ALTER TABLE billet
ADD COLUMN prix_unitaire NUMERIC(10,2)
CHECK (prix_unitaire IS NULL OR prix_unitaire > 0);

UPDATE billet
SET prix_unitaire = (
    SELECT tarif.prix
    FROM tarif
    WHERE tarif.id_tarif = billet.id_tarif
)
WHERE prix_unitaire IS NULL;
