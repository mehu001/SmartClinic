<?php

require_once __DIR__ . '/../config/auth.php';

requireLogin();

header("Cache-Control: no-store");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SmartClinic Dashboard</title>
</head>
<body>

<h1>SmartClinic Dashboard</h1>

<h2>
    Welcome,
    <?= htmlspecialchars($_SESSION['full_name']) ?>
</h2>

<p>Login successful!</p>

<p>
    Account Role:
    <?= htmlspecialchars($_SESSION['role']) ?>
</p>

<?php if ($_SESSION['role'] === 'patient'): ?>

    <h3>Patient Dashboard</h3>
    <p>Book and manage your appointments.</p>
    <p>
    <a href="book_appointment.php">
        Book Appointment
    </a>
</p>

<?php elseif ($_SESSION['role'] === 'doctor'): ?>

    <h3>Doctor Dashboard</h3>
    <p>View your assigned appointments.</p>
    <p>
    <a href="doctor_dashboard.php">
        View Assigned Appointments
    </a>
</p>

<?php elseif ($_SESSION['role'] === 'admin'): ?>

    <h3>Admin Dashboard</h3>
    <p>Manage clinic operations.</p>

<?php endif; ?>

<form method="POST" action="logout.php">

    <input type="hidden" name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <button type="submit">Logout</button>

</form>
<?php if ($_SESSION['role'] === 'patient'): ?>

<p>
    <a href="my_appointments.php">
        My Appointments
    </a>
</p>

<?php endif; ?>
</body>
</html>