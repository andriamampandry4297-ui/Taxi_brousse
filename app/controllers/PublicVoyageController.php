<?php

final class PublicVoyageController
{
    private const PER_PAGE = 10;

    public static function home(): void
    {
        Flight::render('pages/home', [
            'user' => $_SESSION['user'] ?? null,
            'cities' => (new Gare(Flight::db()))->getCities(),
            'upcoming' => (new Voyage(Flight::db()))->getPublicPage([], 'date', 'ASC', 6, 0),
        ]);
    }

    public static function index(): void
    {
        $cities = (new Gare(Flight::db()))->getCities();
        $filters = [
            'depart' => self::cityFilter('depart', $cities),
            'arrivee' => self::cityFilter('arrivee', $cities),
            'date' => self::dateFilter(),
        ];
        $sort = in_array($_GET['tri'] ?? 'date', ['date', 'prix', 'places'], true) ? (string) ($_GET['tri'] ?? 'date') : 'date';
        $direction = strtoupper((string) ($_GET['sens'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $page = $requestedPage === false ? 1 : $requestedPage;
        $model = new Voyage(Flight::db());
        $total = $model->countPublic($filters);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);
        Flight::render('public/voyages/index', [
            'voyages' => $model->getPublicPage($filters, $sort, $direction, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'filters' => $filters, 'cities' => $cities, 'sort' => $sort, 'direction' => $direction,
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
        ]);
    }

    public static function show(string $rawId): void
    {
        $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $voyage = $id === false ? null : (new Voyage(Flight::db()))->getPublicById($id);
        if ($voyage === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'Ce voyage est introuvable.']);
            return;
        }
        Flight::render('public/voyages/show', [
            'voyage' => $voyage,
            'user' => $_SESSION['user'] ?? null,
            'csrfToken' => Csrf::token(),
        ]);
    }

    private static function cityFilter(string $key, array $cities): string
    {
        $value = trim((string) ($_GET[$key] ?? ''));
        return in_array($value, $cities, true) ? $value : '';
    }

    private static function dateFilter(): string
    {
        $value = trim((string) ($_GET['date'] ?? ''));
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : '';
    }
}
