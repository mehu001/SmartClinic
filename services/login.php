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

            if ($user['role'] === 'admin') {
    header("Location: admin_dashboard.php");
} elseif ($user['role'] === 'doctor') {
    header("Location: doctor_dashboard.php");
} else {
    header("Location: dashboard.php");
}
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
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Sign In | SmartClinic</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>

<body class="login-page">

<div class="login-layout">

    <section class="login-brand">

        <div class="brand-logo">
            <span class="medical-logo">+</span>
            <span>SmartClinic</span>
        </div>

        <div class="brand-content">

            <span class="brand-tag">
                DIGITAL HEALTHCARE
            </span>

            <h1>Better care<br>starts here.</h1>

            <p>
                Your health, your time.
                Manage your healthcare appointments
                in one convenient place.
            </p>

            <div class="brand-features">

                <div>
                    <span>✓</span>
                    Easy appointment booking
                </div>

                <div>
                    <span>✓</span>
                    Access to healthcare professionals
                </div>

                <div>
                    <span>✓</span>
                    Personal appointment management
                </div>

            </div>

        </div>

        <footer class="brand-footer">
            &copy; 2026 SmartClinic.
            All rights reserved.
        </footer>

    </section>

    <main class="login-panel">

        <div class="login-card">

            <div class="login-icon">+</div>

            <span class="login-tag">
                SMARTCLINIC PORTAL
            </span>

            <h2>Welcome back</h2>

            <p class="login-subtitle">
                Sign in to manage your appointments.
            </p>

            <?php if (!empty($message)): ?>

                <div class="login-message" role="status">
                    <?= htmlspecialchars($message) ?>
                </div>

            <?php endif; ?>

            <form method="POST" class="login-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <div class="form-group">

                    <label for="email">
                        Email address
                    </label>

                    <input type="email"
                           id="email"
                           name="email"
                           placeholder="name@example.com"
                           autocomplete="email"
                           required>

                </div>

                <div class="form-group">

                    <label for="password">
                        Password
                    </label>

                    <div class="password-wrapper">

                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="Enter your password"
                               autocomplete="current-password"
                               required>

                        <button type="button"
                                class="password-toggle"
                                id="passwordToggle"
                                aria-controls="password"
                                aria-pressed="false"
                                onclick="togglePassword()">
                            Show
                        </button>

                    </div>

                </div>

                <button type="submit"
                        class="login-button">
                    Sign in
                </button>

            </form>

            <div class="login-divider"></div>

            <p class="register-text">
                New to SmartClinic?
            </p>

            <a href="register.php"
               class="register-button">
                Create an account
            </a>

            <p class="security-text">
                Your privacy matters to us.
            </p>

        </div>

    </main>

</div>

<script>

function togglePassword() {

    const password = document.getElementById("password");
    const button = document.getElementById("passwordToggle");

    const hidden = password.type === "password";

    password.type = hidden ? "text" : "password";
    button.textContent = hidden ? "Hide" : "Show";
    button.setAttribute("aria-pressed", String(hidden));

}

</script>

</body>
</html>