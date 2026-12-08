<?php

Flight::route('GET /', function (): void {
    Flight::render('pages/home', ['user' => $_SESSION['user'] ?? null]);
});

Flight::route('GET /inscription', [AuthController::class, 'showRegister']);
Flight::route('POST /inscription', [AuthController::class, 'register']);
Flight::route('GET /connexion', [AuthController::class, 'showLogin']);
Flight::route('POST /connexion', [AuthController::class, 'login']);
Flight::route('POST /deconnexion', [AuthController::class, 'logout']);

Flight::route('GET /client', function (): void {
    Auth::requireRole('client');
    Flight::render('pages/role-home', ['user' => $_SESSION['user'], 'roleLabel' => 'Espace client']);
});

Flight::route('GET /chauffeur', function (): void {
    Auth::requireRole('chauffeur');
    Flight::render('pages/role-home', ['user' => $_SESSION['user'], 'roleLabel' => 'Espace chauffeur']);
});

Flight::route('GET /admin', function (): void {
    Auth::requireRole('administrateur');
    Flight::render('pages/role-home', ['user' => $_SESSION['user'], 'roleLabel' => 'Espace administrateur']);
});

Flight::route('GET /admin/clients', function (): void {
    Auth::requireRole('administrateur');
    AdminClientController::index();
});

Flight::route('GET /admin/clients/@id:[0-9]+', function (int $id): void {
    Auth::requireRole('administrateur');
    AdminClientController::show($id);
});
