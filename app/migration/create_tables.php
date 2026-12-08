
<?php

require_once __DIR__ . '/../config/database.php';

$db = Database::getConnection();

$statements = [
    "CREATE TABLE IF NOT EXISTS utilisateurs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nom TEXT NOT NULL,
        email TEXT UNIQUE NOT NULL,
        mot_de_passe TEXT NOT NULL,
        role TEXT CHECK(role IN ('administrateur','chauffeur','client'))
    )",
    "CREATE TABLE IF NOT EXISTS vehicules (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        immatriculation TEXT UNIQUE NOT NULL,
        marque TEXT,
        modele TEXT,
        capacite INTEGER NOT NULL,
        statut TEXT DEFAULT 'disponible'
    )",
    "CREATE TABLE IF NOT EXISTS gares (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nom TEXT NOT NULL,
        ville TEXT NOT NULL
    )",
    "CREATE TABLE IF NOT EXISTS trajets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        gare_depart INTEGER,
        gare_arrivee INTEGER,
        distance REAL,
        FOREIGN KEY(gare_depart) REFERENCES gares(id),
        FOREIGN KEY(gare_arrivee) REFERENCES gares(id)
    )",
    "CREATE TABLE IF NOT EXISTS chauffeurs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_utilisateur INTEGER,
        telephone TEXT,
        numero_permis TEXT UNIQUE,
        FOREIGN KEY(id_utilisateur) REFERENCES utilisateurs(id)
    )",
    "CREATE TABLE IF NOT EXISTS voyages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_trajet INTEGER,
        id_vehicule INTEGER,
        id_chauffeur INTEGER,
        date_depart TEXT NOT NULL,
        heure_depart TEXT NOT NULL,
        prix INTEGER NOT NULL,
        statut TEXT DEFAULT 'programme',
        FOREIGN KEY(id_trajet) REFERENCES trajets(id),
        FOREIGN KEY(id_vehicule) REFERENCES vehicules(id),
        FOREIGN KEY(id_chauffeur) REFERENCES chauffeurs(id)
    )",
    "CREATE TABLE IF NOT EXISTS clients (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nom TEXT NOT NULL,
        prenom TEXT,
        telephone TEXT
    )",
    "CREATE TABLE IF NOT EXISTS reservations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_client INTEGER,
        id_voyage INTEGER,
        date_reservation TEXT DEFAULT CURRENT_TIMESTAMP,
        nombre_places INTEGER NOT NULL,
        montant_total INTEGER NOT NULL,
        statut TEXT DEFAULT 'en_attente',
        FOREIGN KEY(id_client) REFERENCES clients(id),
        FOREIGN KEY(id_voyage) REFERENCES voyages(id)
    )",
    "CREATE TABLE IF NOT EXISTS paiements (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_reservation INTEGER,
        montant INTEGER NOT NULL,
        mode TEXT CHECK(mode IN ('en_ligne','guichet')),
        statut TEXT DEFAULT 'en_attente',
        FOREIGN KEY(id_reservation) REFERENCES reservations(id)
    )",
];

try {
    $db->beginTransaction();

    foreach ($statements as $statement) {
        $db->exec($statement);
    }

    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }

    throw $e;
}

echo "Migration exécutée avec succès !";
