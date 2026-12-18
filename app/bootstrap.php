<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/services/Security.php';
require_once __DIR__ . '/Models/PasswordReset.php';
require_once __DIR__ . '/services/PasswordResetMailer.php';
require_once __DIR__ . '/Models/Client.php';
require_once __DIR__ . '/Models/Gare.php';
require_once __DIR__ . '/Models/Trajet.php';
require_once __DIR__ . '/Models/Vehicule.php';
require_once __DIR__ . '/Models/Chauffeur.php';
require_once __DIR__ . '/Models/Voyage.php';
require_once __DIR__ . '/Models/Reservation.php';
require_once __DIR__ . '/Models/AuditLog.php';
require_once __DIR__ . '/Models/AdminDashboard.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/PasswordResetController.php';
require_once __DIR__ . '/controllers/AdminClientController.php';
require_once __DIR__ . '/controllers/AdminGareController.php';
require_once __DIR__ . '/controllers/AdminTrajetController.php';
require_once __DIR__ . '/controllers/AdminVehiculeController.php';
require_once __DIR__ . '/controllers/AdminChauffeurController.php';
require_once __DIR__ . '/controllers/AdminVoyageController.php';
require_once __DIR__ . '/controllers/AdminReservationController.php';
require_once __DIR__ . '/controllers/AdminDashboardController.php';
require_once __DIR__ . '/controllers/AdminAuditLogController.php';
require_once __DIR__ . '/controllers/ClientReservationController.php';
require_once __DIR__ . '/controllers/PublicVoyageController.php';
require_once __DIR__ . '/controllers/ApiVoyage.php';
require_once __DIR__ . '/controllers/ApiGare.php';
require_once __DIR__ . '/controllers/ApiTrajet.php';
require_once __DIR__ . '/controllers/ApiVehicule.php';
require_once __DIR__ . '/controllers/ApiChauffeur.php';
require_once __DIR__ . '/controllers/ApiReservation.php';
require_once __DIR__ . '/controllers/ApiClient.php';

Flight::register('db', 'PDO', [
    'sqlite:' . SQLITE_DATABASE,
    null,
    null,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
]);

// SQLite désactive les clés étrangères par défaut : l'activer pour cette connexion.
Flight::db()->exec('PRAGMA foreign_keys = ON');

require_once __DIR__ . '/routes.php';
require_once __DIR__ . '/routes/api.php';
Flight::start();
