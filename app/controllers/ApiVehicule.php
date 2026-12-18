<?php

final class ApiVehicule
{
    public static function index(): void
    {
        Flight::json([
            'success' => true,
            'message' => 'Liste des véhicules',
            'data' => (new Vehicule(Flight::db()))->getAll(),
        ]);
    }

    public static function show(string $rawId): void
    {
        $id = self::validId($rawId);
        if ($id === null) {
            Flight::json(['success' => false, 'message' => 'Identifiant de véhicule invalide.']);
            Flight::response()->status(400);
            http_response_code(400);
            return;
        }

        $vehicule = (new Vehicule(Flight::db()))->getById($id);
        if ($vehicule === null) {
            Flight::json(['success' => false, 'message' => 'Véhicule introuvable.']);
            Flight::response()->status(404);
            http_response_code(404);
            return;
        }

        Flight::json([
            'success' => true,
            'message' => 'Véhicule trouvé',
            'data' => $vehicule,
        ]);
    }

    private static function validId(string $rawId): ?int
    {
        $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }
}
