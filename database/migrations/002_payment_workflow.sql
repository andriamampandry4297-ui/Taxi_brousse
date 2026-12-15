-- Migration 002 : paiements mobiles vérifiés par l'administration et paiements en caisse.
-- À exécuter une seule fois sur la base 001. Les paiements existants sont conservés.
PRAGMA foreign_keys = OFF;
BEGIN IMMEDIATE;

ALTER TABLE reservations ADD COLUMN motif_annulation TEXT;
ALTER TABLE paiements RENAME TO paiements_legacy;

CREATE TABLE paiements (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INTEGER NOT NULL REFERENCES reservations(id) ON DELETE RESTRICT,
    montant        INTEGER NOT NULL CHECK (montant > 0),
    mode           TEXT NOT NULL CHECK (mode IN ('mobile_money','caisse')),
    statut         TEXT NOT NULL DEFAULT 'a_verifier' CHECK (statut IN ('a_verifier','paye','rejete','rembourse')),
    operateur      TEXT,
    numero_payeur  TEXT,
    reference      TEXT COLLATE NOCASE UNIQUE,
    verifie_par    INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL,
    verifie_le     TEXT,
    cree_le        TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

INSERT INTO paiements (
    id, id_reservation, montant, mode, statut, reference, verifie_le, cree_le
)
SELECT p.id, p.id_reservation, p.montant,
       CASE p.mode WHEN 'en_ligne' THEN 'mobile_money' ELSE 'caisse' END,
       CASE p.statut WHEN 'en_attente' THEN 'rejete' WHEN 'echoue' THEN 'rejete' ELSE p.statut END,
       CASE
           WHEN p.reference IS NULL THEN NULL
           WHEN EXISTS (
               SELECT 1 FROM paiements_legacy AS ancien
               WHERE ancien.reference = p.reference COLLATE NOCASE AND ancien.id < p.id
           ) THEN p.reference || '-LEGACY-' || p.id
           ELSE p.reference
       END,
       p.date_paiement,
       COALESCE(p.date_paiement, datetime('now','localtime'))
FROM paiements_legacy AS p;

DROP TABLE paiements_legacy;
CREATE INDEX idx_paiements_reservation ON paiements(id_reservation);
CREATE INDEX idx_paiements_statut ON paiements(statut, cree_le);

COMMIT;
PRAGMA foreign_keys = ON;
