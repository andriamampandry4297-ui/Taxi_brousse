<?php

final class AdminReservationController
{
    public static function index(): void
    {
        $flashType = $_SESSION['flash_type'] ?? 'success';
        Flight::render('admin/reservations/index', [
            'reservations' => (new Reservation(Flight::db()))->getAll(),
            'pendingPayments' => (new Reservation(Flight::db()))->getPendingPaymentsForAdmin(),
            'balances' => (new Reservation(Flight::db()))->getConfirmedWithBalance(),
            'refundablePayments' => (new Reservation(Flight::db()))->getRefundablePayments(),
            'flash' => self::consumeFlash(),
            'flashType' => $flashType,
            'csrfToken' => Csrf::token(),
        ]);
    }

    public static function reviewPayment(int $paymentId, bool $approve): void
    {
        Csrf::verifyPost();
        $result = (new Reservation(Flight::db()))->reviewPayment(
            $paymentId, (int) $_SESSION['user']['id'], $approve
        );
        $message = match ($result) {
            'paye' => 'Paiement vérifié : la réservation est confirmée.',
            'rejete' => 'Paiement rejeté. Le client peut envoyer une nouvelle déclaration.',
            'amount_mismatch' => 'Le montant déclaré ne correspond pas à l’acompte requis. Rejetez ce paiement après vérification.',
            'reservation_unavailable' => 'Le voyage est parti ou la réservation n’est plus en attente.',
            default => 'Ce paiement n’est plus en attente de vérification.',
        };
        self::flash($message, in_array($result, ['paye', 'rejete'], true) ? 'success' : 'error');
        Flight::redirect('/admin/reservations');
    }

    public static function collectBalance(int $reservationId): void
    {
        Csrf::verifyPost();
        $result = (new Reservation(Flight::db()))->collectBalance(
            $reservationId, (int) $_SESSION['user']['id']
        );
        $message = match ($result) {
            'collected' => 'Le solde a été enregistré comme encaissé à la caisse.',
            'already_paid' => 'Cette réservation est déjà intégralement payée.',
            'not_collectable' => 'Cette réservation ne peut plus être encaissée.',
            default => 'Réservation introuvable.',
        };
        self::flash($message, $result === 'collected' ? 'success' : 'error');
        Flight::redirect('/admin/reservations');
    }

    public static function cancel(int $reservationId): void
    {
        Csrf::verifyPost();
        $result = (new Reservation(Flight::db()))->cancelByAdmin($reservationId, (int) $_SESSION['user']['id']);
        $message = match ($result) {
            'cancelled' => 'La réservation est annulée. Tout remboursement éventuel reste manuel.',
            'departed' => 'Le voyage est déjà parti et ne peut plus être annulé.',
            'already_cancelled' => 'Cette réservation est déjà annulée.',
            default => 'Réservation introuvable.',
        };
        self::flash($message, $result === 'cancelled' ? 'success' : 'error');
        Flight::redirect('/admin/reservations');
    }

    public static function refund(int $paymentId): void
    {
        Csrf::verifyPost();
        $result = (new Reservation(Flight::db()))->refundPayment($paymentId, (int) $_SESSION['user']['id']);
        self::flash(
            $result === 'refunded'
                ? 'Le paiement est marqué comme remboursé après le remboursement manuel.'
                : 'Seul un paiement encaissé d’une réservation annulée peut être marqué comme remboursé.',
            $result === 'refunded' ? 'success' : 'error'
        );
        Flight::redirect('/admin/reservations');
    }

    private static function flash(string $message, string $type): void
    {
        $_SESSION['flash'] = $message;
        $_SESSION['flash_type'] = $type;
    }

    private static function consumeFlash(): ?string
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash'], $_SESSION['flash_type']);
        return $flash;
    }
}
