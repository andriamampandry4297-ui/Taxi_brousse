-- Données de démonstration pour le développement local uniquement.
-- Tous les comptes ci-dessous utilisent le mot de passe : test1234
-- Le script peut être rejoué : il conserve un seul voyage futur par départ de démonstration.

PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

INSERT INTO utilisateurs (nom, email, mot_de_passe_hash, role, actif) VALUES
    ('Administrateur', 'admin@taxi-brousse.test', '$2y$10$iBdAWoHZrUloRjetpiPDiuNxYFiuTR9LW7HSkeASVU5NLdaK78hmO', 'administrateur', 1),
    ('Rakoto', 'client@taxi-brousse.test', '$2y$10$iBdAWoHZrUloRjetpiPDiuNxYFiuTR9LW7HSkeASVU5NLdaK78hmO', 'client', 1),
    ('Rabe', 'chauffeur@taxi-brousse.test', '$2y$10$iBdAWoHZrUloRjetpiPDiuNxYFiuTR9LW7HSkeASVU5NLdaK78hmO', 'chauffeur', 1)
ON CONFLICT(email) DO UPDATE SET
    nom = excluded.nom,
    mot_de_passe_hash = excluded.mot_de_passe_hash,
    role = excluded.role,
    actif = excluded.actif;

INSERT OR IGNORE INTO clients (id_utilisateur, nom, prenom, telephone)
SELECT id, 'Rakoto', 'Mialy', '0340000001'
FROM utilisateurs WHERE email = 'client@taxi-brousse.test';

-- Exemple de client saisi au guichet, sans compte utilisateur.
INSERT INTO clients (id_utilisateur, nom, prenom, telephone)
SELECT NULL, 'Ramanantsoa', 'Tiana', '0340000002'
WHERE NOT EXISTS (
    SELECT 1 FROM clients WHERE id_utilisateur IS NULL AND telephone = '0340000002'
);

INSERT OR IGNORE INTO chauffeurs (id_utilisateur, telephone, numero_permis)
SELECT id, '0340000003', 'PERMIS-TEST-001'
FROM utilisateurs WHERE email = 'chauffeur@taxi-brousse.test';

INSERT OR IGNORE INTO vehicules (immatriculation, marque, modele, capacite, statut) VALUES
    ('TEST-1001', 'Toyota', 'Hiace', 18, 'disponible'),
    ('TEST-1002', 'Mercedes-Benz', 'Sprinter', 20, 'disponible');

INSERT OR IGNORE INTO gares (nom, ville) VALUES
    ('Gare routière principale', 'Antananarivo'),
    ('Gare routière', 'Antsirabe');

INSERT OR IGNORE INTO trajets (gare_depart, gare_arrivee, distance, duree_estimee_min)
SELECT depart.id, arrivee.id, 170, 240
FROM gares AS depart, gares AS arrivee
WHERE depart.ville = 'Antananarivo' AND arrivee.ville = 'Antsirabe';

INSERT OR IGNORE INTO voyages
    (id_trajet, id_vehicule, id_chauffeur, date_depart, heure_depart, prix, statut, cree_par)
SELECT t.id, ve.id, ch.id, date('now', 'localtime', '+7 days'), '06:30', 30000, 'programme', admin.id
FROM trajets AS t
JOIN gares AS depart ON depart.id = t.gare_depart AND depart.ville = 'Antananarivo'
JOIN gares AS arrivee ON arrivee.id = t.gare_arrivee AND arrivee.ville = 'Antsirabe'
JOIN vehicules AS ve ON ve.immatriculation = 'TEST-1001'
JOIN chauffeurs AS ch ON ch.numero_permis = 'PERMIS-TEST-001'
JOIN utilisateurs AS admin ON admin.email = 'admin@taxi-brousse.test'
WHERE NOT EXISTS (
    SELECT 1 FROM voyages existing
    WHERE existing.id_vehicule = ve.id AND existing.id_chauffeur = ch.id
      AND existing.heure_depart = '06:30' AND existing.date_depart >= date('now', 'localtime')
);

INSERT OR IGNORE INTO voyages
    (id_trajet, id_vehicule, id_chauffeur, date_depart, heure_depart, prix, statut, cree_par)
SELECT t.id, ve.id, ch.id, date('now', 'localtime', '+8 days'), '08:00', 30000, 'programme', admin.id
FROM trajets AS t
JOIN gares AS depart ON depart.id = t.gare_depart AND depart.ville = 'Antananarivo'
JOIN gares AS arrivee ON arrivee.id = t.gare_arrivee AND arrivee.ville = 'Antsirabe'
JOIN vehicules AS ve ON ve.immatriculation = 'TEST-1002'
JOIN chauffeurs AS ch ON ch.numero_permis = 'PERMIS-TEST-001'
JOIN utilisateurs AS admin ON admin.email = 'admin@taxi-brousse.test'
WHERE NOT EXISTS (
    SELECT 1 FROM voyages existing
    WHERE existing.id_vehicule = ve.id AND existing.id_chauffeur = ch.id
      AND existing.heure_depart = '08:00' AND existing.date_depart >= date('now', 'localtime')
);

-- Réservation du client avec compte.
INSERT INTO reservations (id_client, id_voyage, nombre_places, montant_total, statut_validation, statut_paiement, cree_par)
SELECT c.id, v.id, 2, 60000, 'validee', 'payee', u.id
FROM clients AS c
JOIN utilisateurs AS u ON u.id = c.id_utilisateur
JOIN vehicules AS ve ON ve.immatriculation = 'TEST-1001'
JOIN voyages AS v ON v.id_vehicule = ve.id AND v.heure_depart = '06:30'
    AND v.date_depart >= date('now', 'localtime')
JOIN trajets AS t ON t.id = v.id_trajet
JOIN gares AS depart ON depart.id = t.gare_depart AND depart.ville = 'Antananarivo'
JOIN gares AS arrivee ON arrivee.id = t.gare_arrivee AND arrivee.ville = 'Antsirabe'
WHERE u.email = 'client@taxi-brousse.test'
  AND NOT EXISTS (
      SELECT 1 FROM reservations r WHERE r.id_client = c.id AND r.id_voyage = v.id
  );

-- Réservation guichet à venir, pratique pour tester le blocage de suppression logique.
INSERT INTO reservations (id_client, id_voyage, nombre_places, montant_total, statut_validation, statut_paiement, cree_par)
SELECT c.id, v.id, 1, 30000, 'en_attente', 'impayee', admin.id
FROM clients AS c
JOIN vehicules AS ve ON ve.immatriculation = 'TEST-1002'
JOIN voyages AS v ON v.id_vehicule = ve.id AND v.heure_depart = '08:00'
    AND v.date_depart >= date('now', 'localtime')
JOIN trajets AS t ON t.id = v.id_trajet
JOIN gares AS depart ON depart.id = t.gare_depart AND depart.ville = 'Antananarivo'
JOIN gares AS arrivee ON arrivee.id = t.gare_arrivee AND arrivee.ville = 'Antsirabe'
JOIN utilisateurs AS admin ON admin.email = 'admin@taxi-brousse.test'
WHERE c.id_utilisateur IS NULL AND c.telephone = '0340000002'
  AND NOT EXISTS (
      SELECT 1 FROM reservations r WHERE r.id_client = c.id AND r.id_voyage = v.id
  );

INSERT INTO paiements (id_reservation, montant, mode, statut, reference, verifie_par, verifie_le)
SELECT r.id, r.montant_total, 'caisse', 'paye', 'SEED-TEST-PAIEMENT', admin.id, datetime('now','localtime')
FROM reservations AS r
JOIN clients AS c ON c.id = r.id_client
JOIN utilisateurs AS u ON u.id = c.id_utilisateur
JOIN utilisateurs AS admin ON admin.email = 'admin@taxi-brousse.test'
WHERE u.email = 'client@taxi-brousse.test'
  AND NOT EXISTS (
      SELECT 1 FROM paiements p WHERE p.reference = 'SEED-TEST-PAIEMENT'
  );

COMMIT;
