<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$adminUser = getenv('ADMIN_USER') ?: 'admin';
$adminHash = getenv('ADMIN_PASS_HASH') ?: ''; // Generate with: php -r "echo password_hash('yourpass', PASSWORD_DEFAULT);"

$user = $_SERVER['PHP_AUTH_USER'] ?? '';
$pass = $_SERVER['PHP_AUTH_PW'] ?? '';

$authorized = ($adminHash !== '')
    ? (hash_equals($adminUser, $user) && password_verify($pass, $adminHash))
    : (hash_equals($adminUser, $user) && hash_equals('change-me', $pass));

if (!$authorized) {
    header('WWW-Authenticate: Basic realm="Noretsoret Admin"');
    http_response_code(401);
    echo 'Unauthorized';
    exit;
}

$campusFilter = trim((string) ($_GET['campus'] ?? ''));
$sql = 'SELECT id, full_name, phone, campus, year_of_study, ministry, created_at FROM members';
$params = [];

if ($campusFilter !== '') {
    $sql .= ' WHERE campus = :campus';
    $params[':campus'] = $campusFilter;
}
$sql .= ' ORDER BY created_at DESC';

$stmt = getDbConnection()->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Registered Members — Noretsoret</title>
<style>
  body { font-family: Arial, sans-serif; margin: 24px; background: #f4f6f9; }
  table { width: 100%; border-collapse: collapse; background: #fff; }
  th, td { padding: 10px 12px; border: 1px solid #ddd; text-align: left; }
  th { background: #1e3c72; color: #fff; }
</style>
</head>
<body>
  <h1>Registered Members (<?= count($members) ?>)</h1>
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Full Name</th>
        <th>Phone</th>
        <th>Campus</th>
        <th>Year</th>
        <th>Ministry</th>
        <th>Registered At</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($members as $row): ?>
      <tr>
        <td><?= (int) $row['id'] ?></td>
        <td><?= e($row['full_name']) ?></td>
        <td><?= e($row['phone']) ?></td>
        <td><?= e($row['campus']) ?></td>
        <td><?= e($row['year_of_study']) ?></td>
        <td><?= e($row['ministry']) ?></td>
        <td><?= e($row['created_at']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>