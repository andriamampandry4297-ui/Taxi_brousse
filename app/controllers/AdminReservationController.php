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

    public static function payments(): void
    {
        $flash = $_SESSION['flash'] ?? null;
        $flashType = $_SESSION['flash_type'] ?? 'success';
        unset($_SESSION['flash'], $_SESSION['flash_type']);
        Flight::render('admin/reservations/payments', [
            'payments' => (new Reservation(Flight::db()))->getPendingPaymentsForAdmin(),
            'flash' => $flash,
            'flashType' => $flashType,
            'csrfToken' => Csrf::token(),
        ]);
    }

    public static function reviewPayment(int $paymentId, bool $approve): void
    {
        Csrf::verifyPost();
        $result = (new Reservation(Flight::db()))->reviewPayment(
            $paymentId,
            (int) $_SESSION['user']['id'],
            $approve
        );
        [$message, $type] = match ($result) {
            'paye' => ['Le paiement est confirmé. La réservation est confirmée si l’acompte requis est atteint.', 'success'],
            'rejete' => ['Le paiement a été rejeté. Le client peut effectuer une nouvelle déclaration.', 'success'],
            'not_pending' => ['Ce paiement a déjà été traité ou est introuvable.', 'error'],
            'reservation_unavailable' => ['Le voyage est passé ou la réservation ne peut plus être confirmée.', 'error'],
            'amount_mismatch' => ['Le montant déclaré ne correspond pas à l’acompte ou au solde attendu.', 'error'],
            default => ['Le paiement n’a pas pu être traité.', 'error'],
        };
        $_SESSION['flash'] = $message;
        $_SESSION['flash_type'] = $type;
        Flight::redirect('/admin/paiements');
    }
}
