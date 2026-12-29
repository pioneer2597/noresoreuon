<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$fullName    = trim((string) ($data['fullName'] ?? ''));
$phone       = trim((string) ($data['phone'] ?? ''));
$campus      = trim((string) ($data['campus'] ?? ''));
$yearOfStudy = trim((string) ($data['yearOfStudy'] ?? ''));
$ministry    = trim((string) ($data['ministry'] ?? 'General Membership'));

$allowedCampuses = [
    'Main Campus (CBD)',
    'Chiromo Campus',
    'Kikuyu Campus',
    'Upper Kabete Campus',
    'Lower Kabete Campus',
    'Parklands Campus',
    'Kenya Science Campus',
];

$allowedYears = [
    'Year 1',
    'Year 2',
    'Year 3',
    'Year 4',
    'Year 5+',
    'Postgraduate',
    'Associate',
];

$allowedMinistries = [
    'General Membership',
    'Praise & Worship / Choir',
    'Missions & Evangelism',
    'Bible Study & Discipleship',
    'Media & Technical',
    'Hospitality & Welfare',
];

if ($fullName === '' || mb_strlen($fullName) > 120) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please enter a valid full name.']);
    exit;
}

if (!preg_match('/^[0-9+\s-]{9,15}$/', $phone)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please enter a valid phone number.']);
    exit;
}

$digits = preg_replace('/\D+/', '', $phone) ?? '';
if (str_starts_with($digits, '0') && strlen($digits) === 10) {
    $phoneNormalized = '254' . substr($digits, 1);
} elseif (str_starts_with($digits, '254') && strlen($digits) === 12) {
    $phoneNormalized = $digits;
} else {
    $phoneNormalized = $digits;
}

if (strlen($phoneNormalized) < 9 || strlen($phoneNormalized) > 15) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please enter a valid phone number.']);
    exit;
}

if (!in_array($campus, $allowedCampuses, true)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please select a valid campus.']);
    exit;
}

if (!in_array($yearOfStudy, $allowedYears, true)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please select a valid year of study.']);
    exit;
}

if (!in_array($ministry, $allowedMinistries, true)) {
    $ministry = 'General Membership';
}

try {
    $pdo = getDbConnection();

    $stmt = $pdo->prepare(
        'INSERT INTO members (full_name, phone, phone_normalized, campus, year_of_study, ministry)
         VALUES (:full_name, :phone, :phone_normalized, :campus, :year_of_study, :ministry)'
    );

    $stmt->execute([
        ':full_name'        => $fullName,
        ':phone'            => $phone,
        ':phone_normalized' => $phoneNormalized,
        ':campus'           => $campus,
        ':year_of_study'    => $yearOfStudy,
        ':ministry'         => $ministry,
    ]);

    http_response_code(201);
    echo json_encode([
        'ok'      => true,
        'id'      => (int) $pdo->lastInsertId(),
        'message' => 'Registration saved.',
    ]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'This phone number is already registered.']);
        exit;
    }

    error_log('Registration DB error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Server error while saving registration.']);
} catch (Throwable $e) {
    error_log('Registration error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Server error while saving registration.']);
}