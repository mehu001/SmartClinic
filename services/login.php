<?php
session_start();

require_once __DIR__ . '/../config/database.php';

$message = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        $message = "Invalid request.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 150
        || $password === ""
        || strlen($password) > 72) {

        $message = "Invalid email or password.";

    } else {

        $stmt = $pdo->prepare(
            "SELECT user_id, full_name, email,
            password_hash, role
            FROM users WHERE email = ?"
        );

        $stmt->execute([$email]);

        $user = $stmt->fetch();

        if ($user && password_verify(
            $password,
            $user['password_hash']
        )) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            $_SESSION['csrf_token'] =
                bin2hex(random_bytes(32));

            header("Location: dashboard.php");
            exit;

        } else {
            $message = "Invalid email or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SmartClinic Login</title>
</head>
<body>

<h1>SmartClinic</h1>
<h2>Login</h2>

<p role="status">
    <?= htmlspecialchars($message) ?>
</p>

<form method="POST">

    <input type="hidden" name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <label for="email">Email:</label><br>
    <input type="email" id="email"
        name="email" required>
    <br><br>

    <label for="password">Password:</label><br>
    <input type="password" id="password"
        name="password"
        autocomplete="current-password" required>
    <br><br>

    <button type="submit">Login</button>

</form>

<p>
    Don't have an account?
    <a href="register.php">Register here</a>
</p>

</body>
</html>