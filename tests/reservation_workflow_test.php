<?php

require_once __DIR__ . '/../app/Models/Reservation.php';
require_once __DIR__ . '/../app/Models/Voyage.php';
require_once __DIR__ . '/../app/Models/AdminDashboard.php';
require_once __DIR__ . '/../app/Models/Client.php';

function expectWorkflow(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec(file_get_contents(__DIR__ . '/../database/schemas.sql'));

$insertUser = $db->prepare(
    'INSERT INTO utilisateurs (nom, email, mot_de_passe_hash, role) '
    . 'VALUES (:name, :email, :password, :role)'
);
foreach ([
    ['Admin', 'admin@test.local', 'administrateur'],
    ['Client', 'client@test.local', 'client'],
    ['Chauffeur', 'driver@test.local', 'chauffeur'],
] as [$name, $email, $role]) {
    $insertUser->execute([
        'name' => $name,
        'email' => $email,
        'password' => 'not-a-real-password',
        'role' => $role,
    ]);
}
$adminId = (int) $db->query("SELECT id FROM utilisateurs WHERE role = 'administrateur'")->fetchColumn();
$clientUserId = (int) $db->query("SELECT id FROM utilisateurs WHERE role = 'client'")->fetchColumn();
$driverUserId = (int) $db->query("SELECT id FROM utilisateurs WHERE role = 'chauffeur'")->fetchColumn();

$db->prepare(
    'INSERT INTO clients (id_utilisateur, nom, prenom, telephone) VALUES (:user_id, :name, :first, :phone)'
)->execute(['user_id' => $clientUserId, 'name' => 'Client', 'first' => 'Test', 'phone' => '0340000001']);
$clientId = (int) $db->lastInsertId();
$db->prepare(
    'INSERT INTO chauffeurs (id_utilisateur, telephone, numero_permis) VALUES (:user_id, :phone, :license)'
)->execute(['user_id' => $driverUserId, 'phone' => '0340000002', 'license' => 'TEST-LICENSE']);
$driverId = (int) $db->lastInsertId();
$db->exec(
    "INSERT INTO vehicules (immatriculation, capacite) VALUES ('TEST-1000', 10);
     INSERT INTO gares (nom, ville) VALUES ('Départ', 'Antananarivo');
     INSERT INTO gares (nom, ville) VALUES ('Arrivée', 'Antsirabe');
     INSERT INTO trajets (gare_depart, gare_arrivee, duree_estimee_min) VALUES (1, 2, 60);"
);
$vehicleId = (int) $db->query("SELECT id FROM vehicules WHERE immatriculation = 'TEST-1000'")->fetchColumn();
$tripDate = (new DateTimeImmutable('+3 days'))->format('Y-m-d');
$tripValues = [
    'id_trajet' => 1,
    'id_vehicule' => $vehicleId,
    'id_chauffeur' => $driverId,
    'date_depart' => $tripDate,
    'heure_depart' => '23:59',
    'prix' => 30000,
];
$trips = new Voyage($db);
expectWorkflow($trips->create($tripValues, $adminId) === 'saved', 'A trip should be scheduled.');
$tripId = (int) $db->lastInsertId();
$tripValues['heure_depart'] = '23:58';
expectWorkflow($trips->update($tripId, $tripValues, $adminId) === 'saved', 'A scheduled trip should remain editable.');
$historyCount = $db->query(
    "SELECT COUNT(*) FROM journal_actions WHERE entite = 'voyage' AND id_entite = " . $tripId
)->fetchColumn();
expectWorkflow((int) $historyCount === 2, 'Trip creation and modification should be historized.');

$reservations = new Reservation($db);
expectWorkflow(
    $reservations->book($clientId, $clientUserId, $tripId, 2) === 'created',
    'The client should be able to submit a reservation request.'
);
$reservationId = (int) $db->query('SELECT id FROM reservations')->fetchColumn();
expectWorkflow(
    count($reservations->getAll(['date' => $tripDate, 'statut_validation' => 'en_attente'])) === 1,
    'The administration list should filter and load pending reservations.'
);
expectWorkflow(
    count((new Client($db))->getReservations($clientId)) === 1,
    'The client administration profile should still load reservations.'
);
expectWorkflow(
    $reservations->pay($reservationId, $clientUserId) === 'not_validated',
    'Payment must be blocked before administrative validation.'
);
expectWorkflow((int) $db->query('SELECT COUNT(*) FROM paiements')->fetchColumn() === 0, 'No payment should be recorded before approval.');
expectWorkflow($reservations->approve($reservationId, $adminId) === 'validee', 'The administrator should validate the request.');
$record = $reservations->getForUser($clientUserId)[0];
expectWorkflow($record['statut_paiement'] === 'impayee' && (int) $record['confirmee'] === 0, 'Validation alone must not confirm a reservation.');

$trip = $trips->getFilteredPage([], 'date_depart', 'ASC', 10, 0)[0];
expectWorkflow((int) $trip['total_reservations'] === 1, 'Trip revenue details should include all reservations.');
expectWorkflow((int) $trip['validees_impayees'] === 1, 'Validated unpaid reservations should be counted separately.');
expectWorkflow((int) $trip['montant_encaisse'] === 0, 'An unpaid reservation must not increase revenue.');
expectWorkflow((int) $trip['reste_a_encaisser'] === 60000, 'The validated unpaid total should remain to collect.');
expectWorkflow(
    $trips->countFiltered(['date' => $tripDate, 'depart' => '0']) === 1
        && $trips->countFiltered(['date' => $tripDate, 'depart' => '1']) === 0,
    'Departure filters should distinguish departures explicitly recorded from pending trips.'
);
expectWorkflow($trips->markDeparted($tripId, $adminId) === 'not_ready', 'A future trip must not be marked as departed.');

expectWorkflow($reservations->pay($reservationId, $clientUserId) === 'paid', 'The client should be able to record payment after validation.');
expectWorkflow($reservations->pay($reservationId, $clientUserId) === 'already_paid', 'A paid reservation must not be charged twice.');
$record = $reservations->getForUser($clientUserId)[0];
expectWorkflow($record['statut_paiement'] === 'payee' && (int) $record['confirmee'] === 1, 'Only validated and paid reservations are confirmed.');
expectWorkflow((int) $db->query('SELECT COUNT(*) FROM paiements')->fetchColumn() === 1, 'The simulated payment should be recorded exactly once.');

$trip = $trips->getFilteredPage([], 'date_depart', 'ASC', 10, 0)[0];
expectWorkflow((int) $trip['validees_payees'] === 1, 'Paid reservations should appear in trip statistics.');
expectWorkflow((int) $trip['montant_encaisse'] === 60000, 'Trip revenue should use recorded payment amounts.');

expectWorkflow($reservations->cancel($reservationId, $adminId) === 'annulee', 'The administrator should be able to cancel a reservation.');
$record = $reservations->getForUser($clientUserId)[0];
expectWorkflow((int) $record['confirmee'] === 0, 'A cancelled paid reservation must not be confirmed.');
expectWorkflow($record['statut_paiement'] === 'payee', 'Cancelling a reservation must not imply a refund.');
expectWorkflow(
    count($reservations->getAll(['date_paiement' => date('Y-m-d'), 'statut_paiement' => 'payee'])) === 1,
    'Payment-date filters should return only reservations with a recorded successful payment.'
);

$freeTripValues = $tripValues;
$freeTripValues['date_depart'] = (new DateTimeImmutable('+5 days'))->format('Y-m-d');
$freeTripValues['prix'] = 0;
expectWorkflow($trips->create($freeTripValues, $adminId) === 'saved', 'A zero-fare trip should remain schedulable.');
$freeTripId = (int) $db->query('SELECT id FROM voyages ORDER BY id DESC LIMIT 1')->fetchColumn();
expectWorkflow(
    $reservations->book($clientId, $clientUserId, $freeTripId, 1) === 'created',
    'A zero-fare trip should accept a reservation.'
);
$freeReservationId = (int) $db->query('SELECT id FROM reservations ORDER BY id DESC LIMIT 1')->fetchColumn();
expectWorkflow($reservations->approve($freeReservationId, $adminId) === 'validee', 'A free reservation still requires validation.');
expectWorkflow(
    $reservations->pay($freeReservationId, $clientUserId) === 'settled_without_payment',
    'A zero-fare reservation should settle without inserting an invalid zero-value payment.'
);
$freeReservation = $db->query(
    'SELECT statut_paiement FROM reservations WHERE id = ' . $freeReservationId
)->fetch(PDO::FETCH_ASSOC);
expectWorkflow($freeReservation['statut_paiement'] === 'payee', 'A zero-balance reservation should be settled.');
expectWorkflow((int) $db->query('SELECT COUNT(*) FROM paiements')->fetchColumn() === 1, 'No cash payment should be recorded for a zero-fare reservation.');

$dashboard = (new AdminDashboard($db))->getForDate(date('Y-m-d'));
expectWorkflow($dashboard['chiffre_affaires'] === 60000, 'The daily dashboard should count only payments recorded that day.');
$dashboard = (new AdminDashboard($db))->getForDate($tripDate);
expectWorkflow($dashboard['reservations_annulees'] === 1, 'The dashboard should report cancelled reservations for the selected trip date.');
expectWorkflow($dashboard['voyages_en_attente'] === 1, 'A future scheduled trip should remain awaiting departure.');

$pastTripValues = $tripValues;
$pastTripValues['date_depart'] = (new DateTimeImmutable('-1 day'))->format('Y-m-d');
expectWorkflow($trips->create($pastTripValues, $adminId) === 'saved', 'A past scheduled trip fixture should be created.');
$pastTripId = (int) $db->query('SELECT id FROM voyages ORDER BY id DESC LIMIT 1')->fetchColumn();
expectWorkflow($trips->markDeparted($pastTripId, $adminId) === 'departed', 'An eligible trip departure should be recorded.');
expectWorkflow($trips->markDeparted($pastTripId, $adminId) === 'already_departed', 'A trip departure should only be recorded once.');
expectWorkflow(
    $trips->update($pastTripId, $pastTripValues, $adminId) === 'not_editable',
    'A trip with a recorded departure must no longer be editable.'
);
expectWorkflow(
    $trips->countFiltered(['date' => $pastTripValues['date_depart'], 'depart' => '1']) === 1,
    'The departure filter should include a trip with a recorded actual departure.'
);
$dashboard = (new AdminDashboard($db))->getForDate($pastTripValues['date_depart']);
expectWorkflow($dashboard['vehicules_partis'] === 1, 'The dashboard should count vehicles with recorded departures.');

$migrationDb = new PDO('sqlite::memory:');
$migrationDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$migrationDb->exec(
    "CREATE TABLE reservations (id INTEGER PRIMARY KEY, statut TEXT, montant_total INTEGER);
     CREATE TABLE paiements (id_reservation INTEGER, montant INTEGER, statut TEXT);
     INSERT INTO reservations VALUES (1, 'confirmee', 30000), (2, 'en_attente', 30000), (3, 'annulee', 30000);
     INSERT INTO paiements VALUES (1, 30000, 'paye');"
);
$migrationDb->exec(file_get_contents(__DIR__ . '/../database/migrations/002_reservation_workflow.sql'));
$migrated = $migrationDb->query(
    'SELECT statut_validation, statut_paiement FROM reservations WHERE id = 1'
)->fetch(PDO::FETCH_ASSOC);
expectWorkflow(
    $migrated['statut_validation'] === 'validee' && $migrated['statut_paiement'] === 'payee',
    'The workflow migration should preserve legacy validation and successful payment data.'
);
$departureMigrationDb = new PDO('sqlite::memory:');
$departureMigrationDb->exec('CREATE TABLE voyages (id INTEGER PRIMARY KEY)');
$departureMigrationDb->exec(file_get_contents(__DIR__ . '/../database/migrations/003_actual_departure.sql'));
expectWorkflow(
    in_array('date_depart_effectif', $departureMigrationDb->query('PRAGMA table_info(voyages)')->fetchAll(PDO::FETCH_COLUMN, 1), true),
    'The actual departure migration should add the departure timestamp.'
);
$viewMigrationDb = new PDO('sqlite::memory:');
$viewMigrationDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$viewMigrationDb->exec(
    'CREATE TABLE voyages (id INTEGER, id_trajet INTEGER, id_vehicule INTEGER, id_chauffeur INTEGER, '
    . 'date_depart TEXT, heure_depart TEXT, date_depart_effectif TEXT, prix INTEGER, statut TEXT); '
    . 'CREATE TABLE trajets (id INTEGER, gare_depart INTEGER, gare_arrivee INTEGER); '
    . 'CREATE TABLE gares (id INTEGER, ville TEXT, nom TEXT); '
    . 'CREATE TABLE vehicules (id INTEGER, immatriculation TEXT, capacite INTEGER); '
    . 'CREATE TABLE reservations (id_voyage INTEGER, nombre_places INTEGER, statut_validation TEXT); '
    . 'CREATE VIEW v_voyages AS SELECT id FROM voyages;'
);
$viewMigrationDb->exec(file_get_contents(__DIR__ . '/../database/migrations/004_refresh_v_voyages.sql'));
expectWorkflow(
    in_array('date_depart_effectif', $viewMigrationDb->query('PRAGMA table_info(v_voyages)')->fetchAll(PDO::FETCH_COLUMN, 1), true),
    'The view refresh migration should expose the actual departure timestamp.'
);

echo "Reservation workflow tests passed.\n";
