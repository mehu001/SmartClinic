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

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Create Account | SmartClinic</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>

<body class="login-page registration-page">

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

            <h1>Your journey to<br>better health.</h1>

            <p>
                Create your SmartClinic account and
                manage your healthcare appointments
                with ease.
            </p>

            <div class="brand-features">

                <div>
                    <span>✓</span>
                    Quick and easy registration
                </div>

                <div>
                    <span>✓</span>
                    Convenient appointment booking
                </div>

                <div>
                    <span>✓</span>
                    Personal appointment history
                </div>

                <div>
                    <span>✓</span>
                    Manage your appointments online
                </div>

            </div>

        </div>

        <footer class="brand-footer">
            &copy; 2026 SmartClinic.
            All rights reserved.
        </footer>

    </section>

    <main class="login-panel">

        <div class="login-card registration-card">

            <div class="login-icon">+</div>

            <span class="login-tag">
                PATIENT REGISTRATION
            </span>

            <h2>Create your account</h2>

            <p class="login-subtitle">
                Enter your details to get started.
            </p>

            <?php if (!empty($message)): ?>

                <div class="login-message" role="status">

                    <?= htmlspecialchars(
                        $message,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </div>

            <?php endif; ?>

            <form method="POST" class="login-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <div class="form-group">

                    <label for="name">
                        Full name
                    </label>

                    <input type="text"
                           id="name"
                           name="full_name"
                           placeholder="Enter your full name"
                           autocomplete="name"
                           maxlength="100"
                           required>

                </div>

                <div class="form-group">

                    <label for="email">
                        Email address
                    </label>

                    <input type="email"
                           id="email"
                           name="email"
                           placeholder="name@example.com"
                           autocomplete="email"
                           maxlength="150"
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
                               placeholder="Create a password"
                               minlength="8"
                               autocomplete="new-password"
                               required>

                        <button type="button"
                                class="password-toggle"
                                aria-controls="password"
                                aria-pressed="false"
                                onclick="togglePassword('password', this)">
                            Show
                        </button>

                    </div>

                    <small class="password-hint">
                        Use at least 8 characters.
                    </small>

                </div>

                <div class="form-group">

                    <label for="confirm">
                        Confirm password
                    </label>

                    <div class="password-wrapper">

                        <input type="password"
                               id="confirm"
                               name="confirm_password"
                               placeholder="Repeat your password"
                               autocomplete="new-password"
                               required>

                        <button type="button"
                                class="password-toggle"
                                aria-controls="confirm"
                                aria-pressed="false"
                                onclick="togglePassword('confirm', this)">
                            Show
                        </button>

                    </div>

                </div>

                <button type="submit"
                        class="login-button">
                    Create account
                </button>

            </form>

            <div class="login-divider"></div>

            <p class="register-text">
                Already have an account?
            </p>

            <a href="login.php"
               class="register-button">
                Sign in to SmartClinic
            </a>

            <p class="security-text">
                Your privacy matters to us.
            </p>

        </div>

    </main>

</div>

<script>

function togglePassword(id, button) {

    const field = document.getElementById(id);

    const hidden = field.type === "password";

    field.type = hidden ? "text" : "password";

    button.textContent = hidden ? "Hide" : "Show";

    button.setAttribute("aria-pressed", String(hidden));

}

</script>

</body>
</html>