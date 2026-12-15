<?php

final class AdminDashboardController
{
    public static function index(): void
    {
        $dateValue = trim((string) ($_GET['date'] ?? date('Y-m-d')));
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateValue);
        if ($date === false || $date->format('Y-m-d') !== $dateValue) {
            $dateValue = date('Y-m-d');
        }

        Flight::render('admin/dashboard/index', [
            'date' => $dateValue,
            'stats' => (new AdminDashboard(Flight::db()))->getForDate($dateValue),
        ]);
    }
}
