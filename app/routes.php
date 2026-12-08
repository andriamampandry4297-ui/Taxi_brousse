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

Flight::route('GET /admin/clients/nouveau', function (): void {
    Auth::requireRole('administrateur');
    AdminClientController::create();
});

Flight::route('POST /admin/clients/nouveau', function (): void {
    Auth::requireRole('administrateur');
    AdminClientController::store();
});

Flight::route('GET /admin/clients/@id/modifier', function (string $id): void {
    Auth::requireRole('administrateur');
    $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($clientId === false) {
        AdminClientController::notFound();
        return;
    }
    AdminClientController::edit($clientId);
});

Flight::route('POST /admin/clients/@id/modifier', function (string $id): void {
    Auth::requireRole('administrateur');
    $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($clientId === false) {
        AdminClientController::notFound();
        return;
    }
    AdminClientController::update($clientId);
});

Flight::route('GET /admin/clients/@id/supprimer', function (string $id): void {
    Auth::requireRole('administrateur');
    $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($clientId === false) {
        AdminClientController::notFound();
        return;
    }
    AdminClientController::confirmDelete($clientId);
});

Flight::route('POST /admin/clients/@id/supprimer', function (string $id): void {
    Auth::requireRole('administrateur');
    $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($clientId === false) {
        AdminClientController::notFound();
        return;
    }
    AdminClientController::delete($clientId);
});

Flight::route('GET /admin/clients/@id', function (string $id): void {
    Auth::requireRole('administrateur');
    $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($clientId === false) {
        AdminClientController::notFound();
        return;
    }
    AdminClientController::show($clientId);
});
