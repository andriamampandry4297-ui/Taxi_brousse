<?php

final class AdminAuditLogController
{
    private const PER_PAGE = 20;

    public static function index(): void
    {
        $filters = [
            'action' => substr(trim((string) ($_GET['action'] ?? '')), 0, 100),
            'user' => (string) (filter_var($_GET['user'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: ''),
            'from' => self::validDate((string) ($_GET['from'] ?? '')),
            'to' => self::validDate((string) ($_GET['to'] ?? '')),
        ];
        $model = new AuditLog(Flight::db());
        $total = $model->count($filters);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $page = min($page, $totalPages);
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        Flight::render('admin/journal/index', [
            'entries' => $model->page($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'filters' => $filters, 'users' => $model->users(), 'page' => $page,
            'totalPages' => $totalPages, 'total' => $total, 'flash' => $flash,
        ]);
    }

    private static function validDate(string $date): string
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date ? $date : '';
    }
}
