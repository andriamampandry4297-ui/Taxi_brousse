<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/services/Security.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/AdminClientController.php';

Flight::register('db', 'PDO', [
    'sqlite:' . SQLITE_DATABASE,
    null,
    null,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
]);

// SQLite désactive les clés étrangères par défaut : l'activer pour cette connexion.
Flight::db()->exec('PRAGMA foreign_keys = ON');

require_once __DIR__ . '/routes.php';

Flight::start();
