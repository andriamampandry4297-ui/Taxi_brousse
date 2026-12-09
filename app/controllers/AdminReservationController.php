<?php

final class AdminReservationController
{
    public static function index(): void
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash'], $_SESSION['flash_type']);
        Flight::render('admin/reservations/index', [
            'reservations' => (new Reservation(Flight::db()))->getAll(),
            'flash' => $flash,
        ]);
    }
}
