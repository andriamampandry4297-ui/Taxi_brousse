-- ============================================================
-- Taxi-brousse : schéma initial (SQLite)
-- À activer à CHAQUE connexion PHP : PRAGMA foreign_keys = ON;
-- Dates : texte ISO local "AAAA-MM-JJ" et "HH:MM"
-- ============================================================

-- COMPTES (tous les rôles se connectent ici)
CREATE TABLE utilisateurs (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    nom               TEXT NOT NULL CHECK (length(trim(nom)) BETWEEN 2 AND 80),
    email             TEXT NOT NULL UNIQUE COLLATE NOCASE,
    mot_de_passe_hash TEXT NOT NULL,                       -- password_hash(), jamais le mot de passe en clair
    role              TEXT NOT NULL DEFAULT 'client'
                      CHECK (role IN ('client','chauffeur','administrateur')),
    actif             INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0,1)),
    cree_le           TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE password_reset_tokens (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES utilisateurs(id) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at    TEXT,
    created_at TEXT NOT NULL
);
CREATE INDEX idx_password_reset_tokens_user ON password_reset_tokens(user_id, used_at);
CREATE INDEX idx_password_reset_tokens_expiry ON password_reset_tokens(expires_at);

CREATE TABLE password_reset_requests (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    email_hash   TEXT NOT NULL,
    requested_at TEXT NOT NULL
);
CREATE INDEX idx_password_reset_requests_email_time
    ON password_reset_requests(email_hash, requested_at);

-- PROFIL CHAUFFEUR (1 compte utilisateur = 1 chauffeur)
CREATE TABLE chauffeurs (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL UNIQUE REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    telephone      TEXT NOT NULL CHECK (length(telephone) BETWEEN 6 AND 20),
    numero_permis  TEXT NOT NULL UNIQUE
);

-- PROFIL CLIENT : id_utilisateur est NULL pour un client saisi au guichet sans compte
CREATE TABLE clients (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER UNIQUE REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    nom            TEXT NOT NULL CHECK (length(trim(nom)) BETWEEN 2 AND 80),
    prenom         TEXT,
    telephone      TEXT NOT NULL CHECK (length(telephone) BETWEEN 6 AND 20),
    supprime_le    TEXT,                                   -- suppression logique
    cree_le        TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX idx_clients_nom ON clients(nom);

CREATE TABLE vehicules (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    immatriculation TEXT NOT NULL UNIQUE COLLATE NOCASE,
    marque          TEXT,
    modele          TEXT,
    capacite        INTEGER NOT NULL CHECK (capacite BETWEEN 1 AND 80),
    statut          TEXT NOT NULL DEFAULT 'disponible'
                    CHECK (statut IN ('disponible','maintenance','hors_service'))
);

CREATE TABLE gares (
    id    INTEGER PRIMARY KEY AUTOINCREMENT,
    nom   TEXT NOT NULL CHECK (length(trim(nom)) >= 2),
    ville TEXT NOT NULL CHECK (length(trim(ville)) >= 2),
    UNIQUE (nom, ville)
);

CREATE TABLE trajets (
    id                 INTEGER PRIMARY KEY AUTOINCREMENT,
    gare_depart        INTEGER NOT NULL REFERENCES gares(id) ON DELETE RESTRICT,
    gare_arrivee       INTEGER NOT NULL REFERENCES gares(id) ON DELETE RESTRICT,
    distance           REAL    CHECK (distance IS NULL OR distance > 0),               -- en km
    duree_estimee_min  INTEGER CHECK (duree_estimee_min IS NULL OR duree_estimee_min > 0),
    CHECK (gare_depart <> gare_arrivee),
    UNIQUE (gare_depart, gare_arrivee)
);

CREATE TABLE voyages (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    id_trajet    INTEGER NOT NULL REFERENCES trajets(id)    ON DELETE RESTRICT,
    id_vehicule  INTEGER NOT NULL REFERENCES vehicules(id)  ON DELETE RESTRICT,
    id_chauffeur INTEGER NOT NULL REFERENCES chauffeurs(id) ON DELETE RESTRICT,
    date_depart  TEXT NOT NULL CHECK (date_depart  GLOB '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]'),
    date_depart_effectif TEXT,
    heure_depart TEXT NOT NULL CHECK (heure_depart GLOB '[0-9][0-9]:[0-9][0-9]'),
    prix         INTEGER NOT NULL CHECK (prix >= 0),                                   -- en Ariary, par place
    statut       TEXT NOT NULL DEFAULT 'programme' CHECK (statut IN ('programme','annule','termine')),
    cree_par     INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL,
    cree_le      TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    UNIQUE (id_vehicule,  date_depart, heure_depart),    -- un véhicule ne part pas deux fois en même temps
    UNIQUE (id_chauffeur, date_depart, heure_depart)     -- un chauffeur non plus
);
CREATE INDEX idx_voyages_date      ON voyages(date_depart, heure_depart);
CREATE INDEX idx_voyages_chauffeur ON voyages(id_chauffeur, date_depart, heure_depart);   -- "prochain départ" du chauffeur

CREATE TABLE reservations (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    id_client        INTEGER NOT NULL REFERENCES clients(id) ON DELETE RESTRICT,
    id_voyage        INTEGER NOT NULL REFERENCES voyages(id) ON DELETE RESTRICT,
    date_reservation TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    nombre_places    INTEGER NOT NULL CHECK (nombre_places BETWEEN 1 AND 10),
    montant_total    INTEGER NOT NULL CHECK (montant_total >= 0),
    statut_validation TEXT NOT NULL DEFAULT 'en_attente'
                      CHECK (statut_validation IN ('en_attente','validee','annulee')),
    statut_paiement  TEXT NOT NULL DEFAULT 'impayee'
                     CHECK (statut_paiement IN ('impayee','payee')),
    annulee_le       TEXT,
    motif_annulation TEXT,
    cree_par         INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL    -- client lui-même ou administrateur au guichet
);
CREATE INDEX idx_reservations_voyage ON reservations(id_voyage);
CREATE INDEX idx_reservations_client ON reservations(id_client);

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
CREATE INDEX idx_paiements_reservation ON paiements(id_reservation);
CREATE INDEX idx_paiements_statut ON paiements(statut, cree_le);

-- JOURNAL DES ACTIONS (niveau 3, peut rester vide au début)
CREATE TABLE AuditLog (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL,
    action         TEXT NOT NULL,
    entite         TEXT NOT NULL,
    id_entite      INTEGER,
    details        TEXT,
    cree_le        TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX idx_auditlog_date ON AuditLog(cree_le);
CREATE INDEX idx_auditlog_action ON AuditLog(action);
CREATE INDEX idx_auditlog_user ON AuditLog(id_utilisateur);

-- VUE : places libres de chaque voyage (une seule requête groupée, pas de N+1)
-- Une réservation en attente de validation ou validée occupe ses places ; une annulée les libère.
CREATE VIEW v_voyages AS
SELECT v.id, v.id_trajet, v.id_vehicule, v.id_chauffeur, v.date_depart, v.heure_depart,
       v.date_depart_effectif, v.prix, v.statut,
       g1.ville AS ville_depart, g1.nom AS gare_depart_nom,
       g2.ville AS ville_arrivee, g2.nom AS gare_arrivee_nom,
       ve.immatriculation, ve.capacite,
       COALESCE(r.places_prises, 0)              AS places_prises,
       ve.capacite - COALESCE(r.places_prises, 0) AS places_libres
FROM voyages v
JOIN trajets  t  ON t.id  = v.id_trajet
JOIN gares    g1 ON g1.id = t.gare_depart
JOIN gares    g2 ON g2.id = t.gare_arrivee
JOIN vehicules ve ON ve.id = v.id_vehicule
LEFT JOIN (SELECT id_voyage, SUM(nombre_places) AS places_prises
           FROM reservations WHERE statut_validation IN ('en_attente','validee')
           GROUP BY id_voyage) r ON r.id_voyage = v.id;
