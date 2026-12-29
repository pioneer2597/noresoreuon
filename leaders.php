<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

$year = trim((string) ($_GET['year'] ?? ''));

try {
    $pdo = getDbConnection();
    if ($year !== '') {
        $stmt = $pdo->prepare(
            'SELECT id, spiritual_year, full_name, role_title, photo_path
             FROM leaders WHERE spiritual_year = :year
             ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute([':year' => $year]);
        echo json_encode(['ok' => true, 'year' => $year, 'leaders' => $stmt->fetchAll()]);
        exit;
    }

    $rows = $pdo->query(
        'SELECT id, spiritual_year, full_name, role_title, photo_path
         FROM leaders ORDER BY spiritual_year DESC, sort_order ASC, id ASC'
    )->fetchAll();
    echo json_encode(['ok' => true, 'leaders' => $rows]);
} catch (Throwable $e) {
    error_log('api/leaders.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Failed to load leadership roster.']);
}