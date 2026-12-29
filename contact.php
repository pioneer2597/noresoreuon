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

$fullName = trim((string) ($data['fullName'] ?? ''));
$email    = trim((string) ($data['email'] ?? ''));
$phone    = trim((string) ($data['phone'] ?? ''));
$subject  = trim((string) ($data['subject'] ?? ''));
$message  = trim((string) ($data['message'] ?? ''));

if ($fullName === '' || mb_strlen($fullName) > 120) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please enter your full name.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 160) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

if ($phone !== '' && !preg_match('/^(07|01)[0-9]{8}$/', $phone)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Phone number must be 10 digits starting with 07 or 01.']);
    exit;
}

if ($subject === '' || mb_strlen($subject) > 160) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please enter a subject.']);
    exit;
}

if ($message === '' || mb_strlen($message) > 5000) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please enter your message.']);
    exit;
}

$subjectLower = mb_strtolower($subject);
if (str_contains($subjectLower, 'prayer')) {
    $inquiryType = 'prayer';
} elseif (
    str_contains($subjectLower, 'suggestion') ||
    str_contains($subjectLower, 'comment') ||
    str_contains($subjectLower, 'feedback')
) {
    $inquiryType = 'feedback';
} else {
    $inquiryType = 'general';
}

try {
    $pdo = getDbConnection();

    $stmt = $pdo->prepare(
        'INSERT INTO contact_messages (full_name, email, phone, subject, message, inquiry_type)
         VALUES (:full_name, :email, :phone, :subject, :message, :inquiry_type)'
    );

    $stmt->execute([
        ':full_name'    => $fullName,
        ':email'        => $email,
        ':phone'        => $phone !== '' ? $phone : null,
        ':subject'      => $subject,
        ':message'      => $message,
        ':inquiry_type' => $inquiryType,
    ]);

    http_response_code(201);
    echo json_encode([
        'ok'           => true,
        'id'           => (int) $pdo->lastInsertId(),
        'inquiry_type' => $inquiryType,
        'message'      => 'Message received.',
    ]);
} catch (Throwable $e) {
    error_log('Contact form error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Server error while sending your message.']);
}