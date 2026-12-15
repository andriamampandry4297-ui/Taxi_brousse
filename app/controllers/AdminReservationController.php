<?php

final class AdminReservationController
{
    public static function index(): void
    {
        $flash = $_SESSION['flash'] ?? null;
        $flashType = $_SESSION['flash_type'] ?? 'success';
        unset($_SESSION['flash'], $_SESSION['flash_type']);
        $dateValue = trim((string) ($_GET['date'] ?? ''));
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateValue);
        $paymentDateValue = trim((string) ($_GET['date_paiement'] ?? ''));
        $paymentDate = DateTimeImmutable::createFromFormat('!Y-m-d', $paymentDateValue);
        $filters = [
            'date' => $date !== false && $date->format('Y-m-d') === $dateValue ? $dateValue : '',
            'date_paiement' => $paymentDate !== false && $paymentDate->format('Y-m-d') === $paymentDateValue
                ? $paymentDateValue
                : '',
            'statut_validation' => in_array($_GET['statut_validation'] ?? '', ['en_attente', 'validee', 'annulee'], true)
                ? (string) $_GET['statut_validation']
                : '',
            'statut_paiement' => in_array($_GET['statut_paiement'] ?? '', ['impayee', 'payee'], true)
                ? (string) $_GET['statut_paiement']
                : '',
            'voyage_id' => filter_var($_GET['voyage_id'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]),
        ];
        if ($filters['voyage_id'] === false) {
            $filters['voyage_id'] = null;
        }
        Flight::render('admin/reservations/index', [
            'reservations' => (new Reservation(Flight::db()))->getAll($filters),
            'filters' => $filters,
            'flash' => $flash,
            'flashType' => $flashType,
            'csrfToken' => Csrf::token(),
        ]);
    }

    public static function approve(int $id): void
    {
        self::changeStatus($id, true);
    }

    public static function cancel(int $id): void
    {
        self::changeStatus($id, false);
    }

    private static function changeStatus(int $id, bool $approve): void
    {
        Csrf::verifyPost();
        $result = $approve
            ? (new Reservation(Flight::db()))->approve($id, (int) $_SESSION['user']['id'])
            : (new Reservation(Flight::db()))->cancel($id, (int) $_SESSION['user']['id']);
        if ($result === 'not_found') {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'Cette réservation est introuvable.']);
            return;
        }

        [$message, $type] = match ($result) {
            'validee' => ['La réservation a été validée. Le client peut maintenant payer.', 'success'],
            'annulee' => ['La réservation a été annulée. Aucun remboursement automatique n’a été effectué.', 'success'],
            'not_pending' => ['Seules les demandes en attente peuvent être validées.', 'error'],
            'voyage_unavailable' => ['Le voyage n’est plus programmé; la réservation ne peut pas être validée.', 'error'],
            'already_cancelled' => ['Cette réservation est déjà annulée.', 'error'],
            default => ['Cette action ne peut pas être appliquée à la réservation.', 'error'],
        };
        $_SESSION['flash'] = $message;
        $_SESSION['flash_type'] = $type;
        Flight::redirect('/admin/reservations');
    }
}
