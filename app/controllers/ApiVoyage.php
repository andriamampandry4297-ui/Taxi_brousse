
<?php

final class ApiVoyage
{
    // GET /api/v1/voyages
    public static function index(): void
    {
        $voyages = (new Voyage(Flight::db()))->getAvailableForBooking();
        Flight::json([
            'success' => true,
            'message' => 'Liste des voyages disponibles',
            'data' => $voyages,
        ]);
    }

    // GET /api/v1/voyages/@id
    public static function show(string $rawId): void
    {
        $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            Flight::json([
                'success' => false,
                'message' => 'Identifiant de voyage invalide.',
            ]);
        Flight::response()->status(400);
        http_response_code(400);
            return;
        }

        $voyage = (new Voyage(Flight::db()))->getPublicById($id);
        if ($voyage === null) {
            Flight::json([
                'success' => false,
                'message' => 'Voyage introuvable.',
            ]);
        Flight::response()->status(404);
        http_response_code(404);
            return;
        }

        Flight::json([
            'success' => true,
            'message' => 'Voyage trouvé',
            'data' => $voyage,
        ]);
    }
}
?>
