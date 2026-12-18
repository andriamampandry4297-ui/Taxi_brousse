<?php

final class ApiTrajet
{
    public static function index(): void
    {
        Flight::json([
            'success' => true,
            'message' => 'Liste des trajets',
            'data' => (new Trajet(Flight::db()))->getAll(),
        ]);
    }

    public static function show(string $rawId): void
    {
        $id = self::validId($rawId);
        if ($id === null) {
            self::invalidId();
            return;
        }

        $trajet = (new Trajet(Flight::db()))->getById($id);
        if ($trajet === null) {
            self::notFound();
            return;
        }

        Flight::json([
            'success' => true,
            'message' => 'Trajet trouvé',
            'data' => $trajet,
        ]);
    }

    private static function validId(string $rawId): ?int
    {
        $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }

    private static function invalidId(): void
    {
        Flight::json(['success' => false, 'message' => 'Identifiant de trajet invalide.']);
        Flight::response()->status(400);
        http_response_code(400);
    }

    private static function notFound(): void
    {
        Flight::json(['success' => false, 'message' => 'Trajet introuvable.']);
        Flight::response()->status(404);
        http_response_code(404);
    }
}
