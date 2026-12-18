<?php

final class ApiGare
{
    public static function index(): void
    {
        Flight::json([
            'success' => true,
            'message' => 'Liste des gares',
            'data' => (new Gare(Flight::db()))->getAll(),
        ]);
    }

    public static function show(string $rawId): void
    {
        $id = self::validId($rawId);
        if ($id === null) {
            self::invalidId();
            return;
        }

        $gare = (new Gare(Flight::db()))->getById($id);
        if ($gare === null) {
            self::notFound();
            return;
        }

        Flight::json([
            'success' => true,
            'message' => 'Gare trouvée',
            'data' => $gare,
        ]);
    }

    private static function validId(string $rawId): ?int
    {
        $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }

    private static function invalidId(): void
    {
        Flight::json(['success' => false, 'message' => 'Identifiant de gare invalide.']);
        Flight::response()->status(400);
        http_response_code(400);
    }

    private static function notFound(): void
    {
        Flight::json(['success' => false, 'message' => 'Gare introuvable.']);
        Flight::response()->status(404);
        http_response_code(404);
    }
}
