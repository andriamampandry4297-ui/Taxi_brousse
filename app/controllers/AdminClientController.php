<?php

final class AdminClientController
{
    public static function index(): void
    {
        Flight::render('admin/clients/index');
    }

    public static function show(int $id): void
    {
        $stmt = Flight::db()->prepare(
            'SELECT id, id_utilisateur, nom, prenom, telephone, cree_le '
            . 'FROM clients WHERE id = :id AND supprime_le IS NULL LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$client) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'Ce client est introuvable.']);
            return;
        }

        Flight::render('admin/clients/show', ['client' => $client]);
    }
}
