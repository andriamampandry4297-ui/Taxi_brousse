<?php

final class ApiClient
{
    public static function index(): void
    {
        $model = new Client(Flight::db());
        $search = trim((string) ($_GET['search'] ?? ''));
        $sort = in_array($_GET['tri'] ?? '', ['nom', 'prenom', 'telephone'], true)
            ? (string) $_GET['tri']
            : 'nom';
        $direction = strtoupper((string) ($_GET['sens'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $page = $page === false ? 1 : $page;
        $limit = 100;

        $total = $model->countActive($search);
        $data = $model->getActivePage($search, $sort, $direction, $limit, ($page - 1) * $limit);

        Flight::json([
            'success' => true,
            'message' => 'Liste des clients',
            'data' => $data,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
            ],
        ]);
    }

    public static function show(string $rawId): void
    {
        $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            Flight::json(['success' => false, 'message' => 'Identifiant de client invalide.']);
            Flight::response()->status(400);
            http_response_code(400);
            return;
        }

        $client = (new Client(Flight::db()))->getActiveById($id);
        if ($client === null) {
            Flight::json(['success' => false, 'message' => 'Client introuvable.']);
            Flight::response()->status(404);
            http_response_code(404);
            return;
        }

        Flight::json([
            'success' => true,
            'message' => 'Client trouvé',
            'data' => $client,
        ]);
    }
}
