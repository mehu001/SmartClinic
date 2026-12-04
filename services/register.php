<?php
session_start();

require_once __DIR__ . '/../config/database.php';

$message = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["full_name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        $message = "Invalid request.";

    } elseif ($name === "" || strlen($name) > 100) {
        $message = "Enter a valid name.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 150) {
        $message = "Enter a valid email.";

    } elseif (strlen($password) < 8
        || strlen($password) > 72) {
        $message = "Password must be 8-72 bytes.";

    } elseif ($password !== $confirm) {
        $message = "Passwords do not match.";

    } else {

        $hash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        try {

            $stmt = $pdo->prepare(
                "INSERT INTO users
                (full_name, email, password_hash, role)
                VALUES (?, ?, ?, 'patient')"
            );

            $stmt->execute([
                $name,
                $email,
                $hash
            ]);

            $message = "Registration successful!";

            $_SESSION['csrf_token'] =
                bin2hex(random_bytes(32));

        } catch (PDOException $e) {

            if (($e->errorInfo[1] ?? 0) == 1062) {
                $message = "Email already registered.";
            } else {
                error_log($e->getMessage());
                $message = "Registration failed.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SmartClinic Registration</title>
</head>
<body>

<h1>SmartClinic</h1>
<h2>Patient Registration</h2>

<p role="status">
    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
</p>

<form method="POST">

    <input type="hidden" name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <label for="name">Full Name:</label><br>
    <input type="text" id="name"
        name="full_name" maxlength="100" required>
    <br><br>

    <label for="email">Email:</label><br>
    <input type="email" id="email"
        name="email" maxlength="150" required>
    <br><br>

    <label for="password">Password:</label><br>
    <input type="password" id="password"
        name="password" minlength="8"
        autocomplete="new-password" required>
    <br><br>

    <label for="confirm">Confirm Password:</label><br>
    <input type="password" id="confirm"
        name="confirm_password"
        autocomplete="new-password" required>
    <br><br>

    <button type="submit">Register</button>

</form>

</body>
</html>