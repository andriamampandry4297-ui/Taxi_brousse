<?php

Flight::route('GET /', function (): void {
    PublicVoyageController::home();
});

Flight::route('GET /voyages', [PublicVoyageController::class, 'index']);
Flight::route('GET /voyages/@id', [PublicVoyageController::class, 'show']);

Flight::route('GET /inscription', [AuthController::class, 'showRegister']);
Flight::route('POST /inscription', [AuthController::class, 'register']);
Flight::route('GET /connexion', [AuthController::class, 'showLogin']);
Flight::route('POST /connexion', [AuthController::class, 'login']);
Flight::route('POST /deconnexion', [AuthController::class, 'logout']);

Flight::route('GET /mot-de-passe-oublie', [PasswordResetController::class, 'showRequest']);
Flight::route('POST /mot-de-passe-oublie', [PasswordResetController::class, 'request']);
Flight::route('GET /reinitialiser-mot-de-passe', [PasswordResetController::class, 'showReset']);
Flight::route('POST /reinitialiser-mot-de-passe', [PasswordResetController::class, 'reset']);

Flight::route('GET /client', function (): void {
    Auth::requireRole('client');
    Flight::render('pages/role-home', ['user' => $_SESSION['user'], 'roleLabel' => 'Espace client']);
});

Flight::route('GET /client/voyages', function (): void {
    Auth::requireRole('client');
    ClientReservationController::availableTrips();
});
Flight::route('GET /client/reservations', function (): void {
    Auth::requireRole('client');
    ClientReservationController::myReservations();
});
Flight::route('GET /client/reservations/@id/annuler', function (string $id): void {
    Auth::requireRole('client');
    $reservationId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($reservationId === false) {
        Flight::response()->status(404);
        Flight::render('errors/404');
        return;
    }
    ClientReservationController::cancelConfirmation($reservationId);
});
Flight::route('POST /client/reservations/@id/annuler', function (string $id): void {
    Auth::requireRole('client');
    $reservationId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($reservationId === false) {
        Flight::response()->status(404);
        Flight::render('errors/404');
        return;
    }
    ClientReservationController::cancel($reservationId);
});
Flight::route('POST /client/reservations/@id/paiement', function (string $id): void {
    Auth::requireRole('client');
    $reservationId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($reservationId === false) {
        Flight::response()->status(404);
        Flight::render('errors/404');
        return;
    }
    ClientReservationController::declareDeposit($reservationId);
});
Flight::route('GET /client/reservations/@id/recu', function (string $id): void {
    Auth::requireRole('client');
    $reservationId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($reservationId === false) {
        Flight::response()->status(404);
        Flight::render('errors/404');
        return;
    }
    ClientReservationController::receipt($reservationId);
});
Flight::route('POST /client/voyages/@id/reserver', function (string $id): void {
    Auth::requireRole('client');
    $voyageId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($voyageId === false) {
        ClientReservationController::notFound();
        return;
    }
    ClientReservationController::book($voyageId);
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

Flight::route('GET /admin/gares', function (): void {
    Auth::requireRole('administrateur');
    AdminGareController::index();
});
Flight::route('GET /admin/gares/nouveau', function (): void {
    Auth::requireRole('administrateur');
    AdminGareController::create();
});
Flight::route('POST /admin/gares/nouveau', function (): void {
    Auth::requireRole('administrateur');
    AdminGareController::store();
});
Flight::route('GET /admin/gares/@id/modifier', function (string $id): void {
    Auth::requireRole('administrateur');
    $gareId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($gareId === false) {
        AdminGareController::notFound();
        return;
    }
    AdminGareController::edit($gareId);
});
Flight::route('POST /admin/gares/@id/modifier', function (string $id): void {
    Auth::requireRole('administrateur');
    $gareId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($gareId === false) {
        AdminGareController::notFound();
        return;
    }
    AdminGareController::update($gareId);
});
Flight::route('GET /admin/gares/@id/supprimer', function (string $id): void {
    Auth::requireRole('administrateur');
    $gareId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($gareId === false) {
        AdminGareController::notFound();
        return;
    }
    AdminGareController::confirmDelete($gareId);
});
Flight::route('POST /admin/gares/@id/supprimer', function (string $id): void {
    Auth::requireRole('administrateur');
    $gareId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($gareId === false) {
        AdminGareController::notFound();
        return;
    }
    AdminGareController::delete($gareId);
});

Flight::route('GET /admin/trajets', function (): void {
    Auth::requireRole('administrateur');
    AdminTrajetController::index();
});
Flight::route('GET /admin/trajets/nouveau', function (): void {
    Auth::requireRole('administrateur');
    AdminTrajetController::create();
});
Flight::route('POST /admin/trajets/nouveau', function (): void {
    Auth::requireRole('administrateur');
    AdminTrajetController::store();
});
Flight::route('GET /admin/trajets/@id/modifier', function (string $id): void {
    Auth::requireRole('administrateur');
    $trajetId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($trajetId === false) {
        AdminTrajetController::notFound();
        return;
    }
    AdminTrajetController::edit($trajetId);
});
Flight::route('POST /admin/trajets/@id/modifier', function (string $id): void {
    Auth::requireRole('administrateur');
    $trajetId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($trajetId === false) {
        AdminTrajetController::notFound();
        return;
    }
    AdminTrajetController::update($trajetId);
});

Flight::route('GET /admin/vehicules', function (): void {
    Auth::requireRole('administrateur');
    AdminVehiculeController::index();
});
Flight::route('GET /admin/vehicules/nouveau', function (): void {
    Auth::requireRole('administrateur');
    AdminVehiculeController::create();
});
Flight::route('POST /admin/vehicules/nouveau', function (): void {
    Auth::requireRole('administrateur');
    AdminVehiculeController::store();
});
Flight::route('GET /admin/vehicules/@id/modifier', function (string $id): void {
    Auth::requireRole('administrateur');
    $vehiculeId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($vehiculeId === false) {
        AdminVehiculeController::notFound();
        return;
    }
    AdminVehiculeController::edit($vehiculeId);
});
Flight::route('POST /admin/vehicules/@id/modifier', function (string $id): void {
    Auth::requireRole('administrateur');
    $vehiculeId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($vehiculeId === false) {
        AdminVehiculeController::notFound();
        return;
    }
    AdminVehiculeController::update($vehiculeId);
});

Flight::route('GET /admin/chauffeurs', function (): void {
    Auth::requireRole('administrateur');
    AdminChauffeurController::index();
});
Flight::route('GET /admin/chauffeurs/nouveau', function (): void {
    Auth::requireRole('administrateur');
    AdminChauffeurController::create();
});
Flight::route('POST /admin/chauffeurs/nouveau', function (): void {
    Auth::requireRole('administrateur');
    AdminChauffeurController::store();
});
Flight::route('POST /admin/chauffeurs/@id/activer', function (string $id): void {
    Auth::requireRole('administrateur');
    $chauffeurId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($chauffeurId === false) {
        AdminChauffeurController::notFound();
        return;
    }
    AdminChauffeurController::activate($chauffeurId);
});
Flight::route('POST /admin/chauffeurs/@id/desactiver', function (string $id): void {
    Auth::requireRole('administrateur');
    $chauffeurId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($chauffeurId === false) {
        AdminChauffeurController::notFound();
        return;
    }
    AdminChauffeurController::deactivate($chauffeurId);
});

Flight::route('GET /admin/voyages', function (): void {
    Auth::requireRole('administrateur');
    AdminVoyageController::index();
});
Flight::route('GET /admin/voyages/nouveau', function (): void {
    Auth::requireRole('administrateur');
    AdminVoyageController::create();
});
Flight::route('POST /admin/voyages/nouveau', function (): void {
    Auth::requireRole('administrateur');
    AdminVoyageController::store();
});
Flight::route('GET /admin/voyages/@id/modifier', function (string $id): void {
    Auth::requireRole('administrateur');
    $voyageId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($voyageId === false) {
        AdminVoyageController::notFound();
        return;
    }
    AdminVoyageController::edit($voyageId);
});
Flight::route('POST /admin/voyages/@id/modifier', function (string $id): void {
    Auth::requireRole('administrateur');
    $voyageId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($voyageId === false) {
        AdminVoyageController::notFound();
        return;
    }
    AdminVoyageController::update($voyageId);
});
Flight::route('POST /admin/voyages/@id/annuler', function (string $id): void {
    Auth::requireRole('administrateur');
    $voyageId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($voyageId === false) {
        AdminVoyageController::notFound();
        return;
    }
    AdminVoyageController::cancel($voyageId);
});
Flight::route('GET /admin/reservations', function (): void {
    Auth::requireRole('administrateur');
    AdminReservationController::index();
});
Flight::route('POST /admin/paiements/@id/confirmer', function (string $id): void {
    Auth::requireRole('administrateur');
    $paymentId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($paymentId === false) {
        Flight::response()->status(404);
        Flight::render('errors/404');
        return;
    }
    AdminReservationController::reviewPayment($paymentId, true);
});
Flight::route('POST /admin/paiements/@id/rejeter', function (string $id): void {
    Auth::requireRole('administrateur');
    $paymentId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($paymentId === false) {
        Flight::response()->status(404);
        Flight::render('errors/404');
        return;
    }
    AdminReservationController::reviewPayment($paymentId, false);
});
Flight::route('POST /admin/reservations/@id/solde', function (string $id): void {
    Auth::requireRole('administrateur');
    $reservationId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($reservationId === false) {
        Flight::response()->status(404);
        Flight::render('errors/404');
        return;
    }
    AdminReservationController::collectBalance($reservationId);
});
Flight::route('POST /admin/reservations/@id/annuler', function (string $id): void {
    Auth::requireRole('administrateur');
    $reservationId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($reservationId === false) {
        Flight::response()->status(404);
        Flight::render('errors/404');
        return;
    }
    AdminReservationController::cancel($reservationId);
});
Flight::route('POST /admin/paiements/@id/rembourser', function (string $id): void {
    Auth::requireRole('administrateur');
    $paymentId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($paymentId === false) {
        Flight::response()->status(404);
        Flight::render('errors/404');
        return;
    }
    AdminReservationController::refund($paymentId);
});
