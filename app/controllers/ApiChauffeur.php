<?php

final class ApiChauffeur
{
    public static function index(): void
    {
        Flight::json([
            'success' => true,
            'message' => 'Liste des chauffeurs',
            'data' => (new Chauffeur(Flight::db()))->getAll(),
        ]);
    }

    public static function show(string $rawId): void
    {
        $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            Flight::json(['success' => false, 'message' => 'Identifiant de chauffeur invalide.']);
            Flight::response()->status(400);
            http_response_code(400);
            return;
        }

        $chauffeur = (new Chauffeur(Flight::db()))->getById($id);
        if ($chauffeur === null) {
            Flight::json(['success' => false, 'message' => 'Chauffeur introuvable.']);
            Flight::response()->status(404);
            http_response_code(404);
            return;
        }

        Flight::json([
            'success' => true,
            'message' => 'Chauffeur trouvé',
            'data' => $chauffeur,
        ]);
    }
}
