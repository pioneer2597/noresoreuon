<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

$eventKey = trim((string) ($_GET['event'] ?? ''));

try {
    $pdo = getDbConnection();

    if ($eventKey !== '') {
        $stmt = $pdo->prepare(
            'SELECT id, event_key, title, event_date_label, cover_image, is_upcoming
             FROM gallery_events WHERE event_key = :event_key LIMIT 1'
        );
        $stmt->execute([':event_key' => $eventKey]);
        $event = $stmt->fetch();

        if (!$event) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Event not found.']);
            exit;
        }

        $pStmt = $pdo->prepare(
            'SELECT image_path AS src, caption
             FROM gallery_photos WHERE event_id = :event_id
             ORDER BY sort_order ASC, id ASC'
        );
        $pStmt->execute([':event_id' => $event['id']]);
        $photos = $pStmt->fetchAll();

        if (!$photos) {
            $photos = [[
                'src'     => $event['cover_image'],
                'caption' => $event['title'] . ($event['event_date_label'] ? ' (' . $event['event_date_label'] . ')' : ''),
            ]];
        }

        echo json_encode([
            'ok'    => true,
            'event' => [
                'key'      => $event['event_key'],
                'title'    => $event['title'] . ($event['event_date_label'] ? ' (' . $event['event_date_label'] . ')' : ''),
                'upcoming' => (bool) $event['is_upcoming'],
                'photos'   => $photos,
            ],
        ]);
        exit;
    }

    $events = $pdo->query(
        'SELECT id, event_key, title, event_date_label, cover_image, is_upcoming
         FROM gallery_events ORDER BY id ASC'
    )->fetchAll();

    echo json_encode(['ok' => true, 'events' => $events]);
} catch (Throwable $e) {
    error_log('api/galleries.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Failed to load gallery data.']);
}