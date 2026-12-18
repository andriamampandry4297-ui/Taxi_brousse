<?php

final class ApiReservation
{
    public static function index(): void
    {
        Flight::json([
            'success' => true,
            'message' => 'Liste des réservations',
            'data' => (new Reservation(Flight::db()))->getAll(),
        ]);
    }

    public static function show(string $rawId): void
    {
        $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            Flight::json(['success' => false, 'message' => 'Identifiant de réservation invalide.']);
            Flight::response()->status(400);
            http_response_code(400);
            return;
        }

        $reservation = null;
        foreach ((new Reservation(Flight::db()))->getAll() as $item) {
            if ((int) $item['id'] === $id) {
                $reservation = $item;
                break;
            }
        }

        if ($reservation === null) {
            Flight::json(['success' => false, 'message' => 'Réservation introuvable.']);
            Flight::response()->status(404);
            http_response_code(404);
            return;
        }

        Flight::json([
            'success' => true,
            'message' => 'Réservation trouvée',
            'data' => $reservation,
        ]);
    }
}
