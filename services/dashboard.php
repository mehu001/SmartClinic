<?php

require_once __DIR__ . '/../config/auth.php';

requireLogin();

header("Cache-Control: no-store");

require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$name = $_SESSION['full_name'];
$role = $_SESSION['role'];

$booked = 0;
$completed = 0;
$cancelled = 0;
$statsAvailable = true;

if ($role === 'patient') {

    try {
        $stmt = $pdo->prepare(
            "SELECT status, COUNT(*) AS total
             FROM appointments
             WHERE patient_id = ?
             GROUP BY status"
        );

        $stmt->execute([$_SESSION['user_id']]);

        foreach ($stmt->fetchAll() as $row) {

            if ($row['status'] === 'booked') {
                $booked = $row['total'];
            }

            if ($row['status'] === 'completed') {
                $completed = $row['total'];
            }

            if ($row['status'] === 'cancelled') {
                $cancelled = $row['total'];
            }
        }

    } catch (PDOException $e) {
        error_log($e->getMessage());
        $statsAvailable = false;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard | SmartClinic</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

</head>

<body class="dashboard-body">

<div class="dashboard-layout">

    <aside class="sc-sidebar">

        <div class="sc-brand">
            <span class="sc-logo">+</span>
            SmartClinic
        </div>

        <div class="sc-portal">
            <?= htmlspecialchars(strtoupper($role)) ?> PORTAL
        </div>

        <nav class="sc-navigation">

            <a href="dashboard.php" class="sc-active">
                ▦ &nbsp; Dashboard
            </a>

            <?php if ($role === 'patient'): ?>

                <a href="book_appointment.php">
                    + &nbsp; Book Appointment
                </a>

                <a href="my_appointments.php">
                    ▤ &nbsp; My Appointments
                </a>

            <?php elseif ($role === 'doctor'): ?>

                <a href="doctor_dashboard.php">
                    ▤ &nbsp; Assigned Appointments
                </a>

            <?php endif; ?>

        </nav>

        <div class="sc-sidebar-bottom">

            <p>SmartClinic Healthcare</p>

            <form method="POST" action="logout.php">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <button type="submit" class="sc-logout">
                    ↪ &nbsp; Sign Out
                </button>

            </form>

        </div>

    </aside>

    <main class="sc-main">

        <header class="sc-topbar">

            <div>
                <h2>Dashboard</h2>
                <p><?= date('l, d F Y') ?></p>
            </div>

            <div class="sc-profile">

                <div class="sc-avatar">
                    <?= htmlspecialchars(strtoupper(substr($name, 0, 1))) ?>
                </div>

                <div>
                    <strong>
                        <?= htmlspecialchars($name) ?>
                    </strong>

                    <small>
                        <?= htmlspecialchars(ucfirst($role)) ?>
                    </small>
                </div>

            </div>

        </header>

        <section class="sc-welcome">

            <span class="sc-eyebrow">
                YOUR HEALTHCARE PORTAL
            </span>

            <h1>
                Welcome, <?= htmlspecialchars($name) ?>!
            </h1>

            <?php if ($role === 'patient'): ?>

                <p>
                    Manage your health and appointments
                    in one convenient place.
                </p>

                <a href="book_appointment.php"
                   class="sc-white-button">
                    + Book an Appointment
                </a>

            <?php elseif ($role === 'doctor'): ?>

                <p>
                    View and manage your assigned appointments.
                </p>

                <a href="doctor_dashboard.php"
                   class="sc-white-button">
                    View Appointments
                </a>

            <?php elseif ($role === 'admin'): ?>

                <p>
                    Welcome to the clinic management portal.
                </p>

            <?php endif; ?>

        </section>

        <?php if ($role === 'patient'): ?>

            <h2 class="sc-section-title">
                Appointment Overview
            </h2>

            <?php if (!$statsAvailable): ?>

                <p role="status">
                    Appointment statistics are currently unavailable.
                </p>

            <?php endif; ?>

            <section class="sc-stats">

                <article class="sc-stat-card">

                    <div class="sc-stat-icon sc-blue">
                        ▦
                    </div>

                    <p>Booked Appointments</p>

                    <h2>
                        <?= $statsAvailable ? (int)$booked : '—' ?>
                    </h2>

                    <small>Current bookings</small>

                </article>

                <article class="sc-stat-card">

                    <div class="sc-stat-icon sc-green">
                        ✓
                    </div>

                    <p>Completed Appointments</p>

                    <h2>
                        <?= $statsAvailable ? (int)$completed : '—' ?>
                    </h2>

                    <small>Completed visits</small>

                </article>

                <article class="sc-stat-card">

                    <div class="sc-stat-icon sc-red">
                        ×
                    </div>

                    <p>Cancelled Appointments</p>

                    <h2>
                        <?= $statsAvailable ? (int)$cancelled : '—' ?>
                    </h2>

                    <small>Cancelled bookings</small>

                </article>

            </section>

            <h2 class="sc-section-title">
                Quick Actions
            </h2>

            <section class="sc-actions">

                <article class="sc-action-card">

                    <div class="sc-stat-icon sc-green">
                        +
                    </div>

                    <h3>Book an Appointment</h3>

                    <p>
                        Find an available time and book
                        an appointment with a doctor.
                    </p>

                    <a href="book_appointment.php"
                       class="sc-action-button">
                        Book Now →
                    </a>

                </article>

                <article class="sc-action-card">

                    <div class="sc-stat-icon sc-blue">
                        ▤
                    </div>

                    <h3>My Appointments</h3>

                    <p>
                        View your bookings, appointment
                        history and manage cancellations.
                    </p>

                    <a href="my_appointments.php"
                       class="sc-action-button">
                        View Appointments →
                    </a>

                </article>

            </section>

        <?php endif; ?>

        <footer class="sc-footer">

            © <?= date('Y') ?> SmartClinic.
            Academic Healthcare Prototype.

        </footer>

    </main>

</div>

</body>
</html>