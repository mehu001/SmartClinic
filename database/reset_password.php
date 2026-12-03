<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Access denied.");
}

require_once __DIR__ . '/../config/database.php';

$password = bin2hex(random_bytes(12));
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare(
    "UPDATE users SET password_hash = ?
     WHERE email = ? AND role = 'doctor'"
);

$stmt->execute([
    $hash,
    "james@example.com"
]);

if ($stmt->rowCount() === 1) {
    echo "Password reset successfully!" . PHP_EOL;
    echo "Password: " . $password . PHP_EOL;
} else {
    echo "Doctor account not found.";
}