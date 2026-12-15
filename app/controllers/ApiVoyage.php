
<?php

final class ApiVoyage
{
    // GET /api/v1/voyages
    public static function index(): void
    {
        $voyages = (new Voyage(Flight::db()))
            ->getAvailableForBooking();

        Flight::json([
            'success' => true,
            'message' => 'Liste des voyages disponibles',
            'data' => $voyages
        ]);
    }
}
?>
