<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';

$adminUser = getenv('ADMIN_USER') ?: 'admin';
$adminHash = getenv('ADMIN_PASS_HASH') ?: '';
$user = $_SERVER['PHP_AUTH_USER'] ?? '';
$pass = $_SERVER['PHP_AUTH_PW'] ?? '';

$ok = ($adminHash !== '')
    ? (hash_equals($adminUser, $user) && password_verify($pass, $adminHash))
    : (hash_equals($adminUser, $user) && hash_equals('change-me', $pass));

if (!$ok) {
    header('WWW-Authenticate: Basic realm="Noretsoret Admin"');
    http_response_code(401);
    echo 'Unauthorized';
    exit;
}

$type = $_GET['type'] ?? '';
$allowed = ['general', 'prayer', 'feedback'];
$sql = 'SELECT id, full_name, email, phone, subject, message, inquiry_type, created_at FROM contact_messages';
$params = [];

if (in_array($type, $allowed, true)) {
    $sql .= ' WHERE inquiry_type = :type';
    $params[':type'] = $type;
}
$sql .= ' ORDER BY created_at DESC';

$stmt = getDbConnection()->prepare($sql);
$stmt->execute($params);
$messages = $stmt->fetchAll();

function e(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>