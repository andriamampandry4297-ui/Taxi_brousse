<?php

final class ClientReservationController
{
    public static function availableTrips(): void
    {
        $flashType = $_SESSION['flash_type'] ?? 'success';
        Flight::render('client/voyages/index', [
            'voyages' => (new Voyage(Flight::db()))->getAvailableForBooking(),
            'flash' => self::consumeFlash(),
            'flashType' => $flashType,
            'csrfToken' => Csrf::token(),
        ]);
    }

    public static function myReservations(): void
    {
        $flashType = $_SESSION['flash_type'] ?? 'success';
        Flight::render('client/reservations/index', [
            'reservations' => (new Reservation(Flight::db()))->getForUser((int) $_SESSION['user']['id']),
            'flash' => self::consumeFlash(),
            'flashType' => $flashType,
            'csrfToken' => Csrf::token(),
        ]);
    }

    public static function pay(int $reservationId): void
    {
        Csrf::verifyPost();
        $result = (new Reservation(Flight::db()))->pay(
            $reservationId,
            (int) $_SESSION['user']['id']
        );
        [$message, $type] = match ($result) {
            'paid' => ['Paiement simulé enregistré. Aucun compte bancaire n’a été débité.', 'success'],
            'settled_without_payment' => ['Cette réservation ne comporte aucun frais à payer.', 'success'],
            'not_found' => ['Cette réservation est introuvable.', 'error'],
            'not_validated' => ['Le paiement sera disponible après validation par l’administrateur.', 'error'],
            'already_paid' => ['Cette réservation est déjà payée.', 'error'],
            default => ['Le paiement n’a pas pu être enregistré.', 'error'],
        };
        $_SESSION['flash'] = $message;
        $_SESSION['flash_type'] = $type;
        Flight::redirect('/client/reservations');
    }

    public static function book(int $voyageId): void
    {
        Csrf::verifyPost();
        $seats = filter_var($_POST['nombre_places'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 10],
        ]);
        if ($seats === false) {
            $_SESSION['flash'] = 'Choisissez entre 1 et 10 places.';
            $_SESSION['flash_type'] = 'error';
            Flight::redirect('/client/voyages');
            return;
        }

        $client = (new Client(Flight::db()))->getActiveByUserId((int) $_SESSION['user']['id']);
        if ($client === null) {
            http_response_code(403);
            Flight::render('errors/403');
            return;
        }

        $result = (new Reservation(Flight::db()))->book(
            (int) $client['id'],
            (int) $_SESSION['user']['id'],
            $voyageId,
            $seats
        );
        if ($result !== 'created') {
            $_SESSION['flash'] = match ($result) {
                'voyage_unavailable' => 'Ce voyage n’est plus disponible.',
                'insufficient_seats' => 'Il ne reste pas assez de places pour votre demande.',
                default => 'Votre compte client ne permet pas de faire cette réservation.',
            };
            $_SESSION['flash_type'] = 'error';
            Flight::redirect('/client/voyages');
            return;
        }

        $_SESSION['flash'] = 'Votre réservation a été enregistrée.';
        $_SESSION['flash_type'] = 'success';
        Flight::redirect('/client/reservations');
    }

    public static function notFound(): void
    {
        Flight::response()->status(404);
        Flight::render('errors/404', ['message' => 'Ce voyage est introuvable.']);
    }

    private static function consumeFlash(): ?string
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash'], $_SESSION['flash_type']);

        return $flash;
    }
}
