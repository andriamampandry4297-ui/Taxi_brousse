-- Sépare la validation administrative de l'état du paiement.
ALTER TABLE reservations ADD COLUMN statut_validation TEXT NOT NULL DEFAULT 'en_attente'
    CHECK (statut_validation IN ('en_attente','validee','annulee'));
ALTER TABLE reservations ADD COLUMN statut_paiement TEXT NOT NULL DEFAULT 'impayee'
    CHECK (statut_paiement IN ('impayee','payee'));

UPDATE reservations
SET statut_validation = CASE statut
    WHEN 'confirmee' THEN 'validee'
    WHEN 'annulee' THEN 'annulee'
    ELSE 'en_attente'
END;

UPDATE reservations
SET statut_paiement = CASE
    WHEN COALESCE((
        SELECT SUM(p.montant)
        FROM paiements p
        WHERE p.id_reservation = reservations.id AND p.statut = 'paye'
    ), 0) >= montant_total THEN 'payee'
    ELSE 'impayee'
END;
