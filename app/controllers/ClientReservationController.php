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
            self::flash('Choisissez entre 1 et 10 places.', 'error');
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
            (int) $client['id'], (int) $_SESSION['user']['id'], $voyageId, $seats
        );
        if ($result !== 'created') {
            self::flash(match ($result) {
                'voyage_unavailable' => 'Ce voyage n’est plus disponible.',
                'insufficient_seats' => 'Il ne reste pas assez de places pour votre demande.',
                default => 'Votre compte client ne permet pas de faire cette réservation.',
            }, 'error');
            Flight::redirect('/client/voyages');
            return;
        }
        self::flash('Réservation créée. Déclarez le paiement de l’acompte dans les 30 minutes pour garder vos places.');
        Flight::redirect('/client/reservations');
    }

    public static function declareDeposit(int $reservationId): void
    {
        Csrf::verifyPost();
        $operator = trim((string) ($_POST['operateur'] ?? ''));
        $phone = trim((string) ($_POST['numero_payeur'] ?? ''));
        $reference = trim((string) ($_POST['reference'] ?? ''));
        $operators = ['MVola', 'Orange Money', 'Airtel Money'];
        if (!in_array($operator, $operators, true) || strlen($phone) < 6 || strlen($phone) > 20
            || $reference === '' || strlen($reference) > 100) {
            self::flash('Vérifiez l’opérateur, le numéro payeur et la référence de transaction.', 'error');
            Flight::redirect('/client/reservations');
            return;
        }
        $result = (new Reservation(Flight::db()))->declareDeposit(
            $reservationId, (int) $_SESSION['user']['id'], $operator, $phone, $reference
        );
        self::flash(match ($result) {
            'submitted' => 'Votre paiement est transmis à la coopérative pour vérification.',
            'duplicate_reference' => 'Cette référence de transaction a déjà été utilisée.',
            'already_pending' => 'Un paiement est déjà en cours de vérification pour cette réservation.',
            'not_payable' => 'Cette réservation ne peut plus recevoir de paiement.',
            default => 'Réservation introuvable.',
        }, $result === 'submitted' ? 'success' : 'error');
        Flight::redirect('/client/reservations');
    }

    public static function cancelConfirmation(int $reservationId): void
    {
        $model = new Reservation(Flight::db());
        if (!self::requireOwner($model, $reservationId)) {
            return;
        }
        $reservation = $model->getCancellationInfo($reservationId);
        if ($reservation === null) {
            self::notFoundReservation();
            return;
        }
        Flight::render('client/reservations/cancel', [
            'reservation' => $reservation,
            'csrfToken' => Csrf::token(),
        ]);
    }

    public static function cancel(int $reservationId): void
    {
        Csrf::verifyPost();
        $model = new Reservation(Flight::db());
        if (!self::requireOwner($model, $reservationId)) {
            return;
        }
        $result = $model->cancelForUser($reservationId, (int) $_SESSION['user']['id']);
        self::flash(match ($result) {
            'cancelled' => 'La réservation est annulée. Si vous avez payé, la coopérative étudiera le remboursement manuellement.',
            'too_late' => 'L’annulation en ligne est possible jusqu’à 24 heures avant le départ.',
            'departed' => 'Ce voyage est déjà parti.',
            'payment_pending' => 'Un paiement est en vérification. Contactez la coopérative pour annuler.',
            'already_cancelled' => 'Cette réservation est déjà annulée.',
            default => 'Réservation introuvable.',
        }, $result === 'cancelled' ? 'success' : 'error');
        Flight::redirect('/client/reservations');
    }

    public static function receipt(int $reservationId): void
    {
        $model = new Reservation(Flight::db());
        if (!self::requireOwner($model, $reservationId)) {
            return;
        }
        $receipt = $model->getReceiptForUser($reservationId, (int) $_SESSION['user']['id']);
        if ($receipt === null) {
            self::notFoundReservation();
            return;
        }
        Flight::render('client/reservations/receipt', ['receipt' => $receipt]);
    }

    public static function notFound(): void
    {
        Flight::response()->status(404);
        Flight::render('errors/404', ['message' => 'Ce voyage est introuvable.']);
    }

    private static function requireOwner(Reservation $model, int $reservationId): bool
    {
        $owner = $model->getOwnerUserId($reservationId);
        if ($owner === null) {
            self::notFoundReservation();
            return false;
        }
        if ($owner !== (int) $_SESSION['user']['id']) {
            http_response_code(403);
            Flight::render('errors/403');
            return false;
        }
        return true;
    }

    private static function notFoundReservation(): void
    {
        Flight::response()->status(404);
        Flight::render('errors/404', ['message' => 'Cette réservation est introuvable ou ne possède pas encore de reçu.']);
    }

    private static function flash(string $message, string $type = 'success'): void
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
