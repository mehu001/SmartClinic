<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('patient');

header("Cache-Control: no-store");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$patient_id = $_SESSION['user_id'];

$sql = "SELECT
            a.appointment_id,
            u.full_name AS doctor_name,
            d.specialisation,
            s.service_name,
            t.slot_date,
            t.start_time,
            t.end_time,
            a.status
        FROM appointments a
        JOIN time_slots t ON a.slot_id = t.slot_id
        JOIN doctors d ON t.doctor_id = d.doctor_id
        JOIN users u ON d.user_id = u.user_id
        JOIN services s ON a.service_id = s.service_id
        WHERE a.patient_id = ?
        ORDER BY t.slot_date, t.start_time";

$stmt = $pdo->prepare($sql);
$stmt->execute([$patient_id]);

$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = count($appointments);
$booked = 0;
$completed = 0;
$cancelled = 0;

foreach ($appointments as $appointment) {

    if ($appointment['status'] === 'booked') {
        $booked++;
    } elseif ($appointment['status'] === 'completed') {
        $completed++;
    } elseif ($appointment['status'] === 'cancelled') {
        $cancelled++;
    }
}

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Appointments | SmartClinic</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

</head>

<body class="dashboard-body">

<div class="dashboard-layout">

    <!-- Sidebar -->

    <aside class="sc-sidebar">

        <div class="sc-brand">
            <span class="sc-logo">+</span>
            SmartClinic
        </div>

        <div class="sc-portal">
            PATIENT PORTAL
        </div>

        <nav class="sc-nav">

            <a href="dashboard.php">
                ▦ Dashboard
            </a>

            <a href="book_appointment.php">
                + Book Appointment
            </a>

            <a href="my_appointments.php"
               class="active"
               aria-current="page">
                ▤ My Appointments
            </a>

        </nav>

        <div class="ma-sidebar-bottom">

            <form method="POST" action="logout.php">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars(
                           $_SESSION['csrf_token']
                       ) ?>">

                <button type="submit"
                        class="ma-logout">
                    Sign Out
                </button>

            </form>

        </div>

    </aside>

    <!-- Main Content -->

    <main class="ma-main">

        <header class="ma-header">

            <div>

                <h1>My Appointments</h1>

                <p>
                    View and manage your healthcare appointments.
                </p>

            </div>

            <div class="ma-profile">

                <span class="ma-avatar">
                    <?= htmlspecialchars(
                        strtoupper(
                            substr($_SESSION['full_name'], 0, 1)
                        )
                    ) ?>
                </span>

                <div>

                    <strong>
                        <?= htmlspecialchars(
                            $_SESSION['full_name']
                        ) ?>
                    </strong>

                    <small>Patient</small>

                </div>

            </div>

        </header>

        <!-- Welcome Banner -->

        <section class="ma-hero">

            <span>YOUR HEALTHCARE JOURNEY</span>

            <h2>Your appointments, simplified.</h2>

            <p>
                Keep track of upcoming visits and manage
                your appointment history in one place.
            </p>

            <a href="book_appointment.php"
               class="ma-white-button">
                + Book New Appointment
            </a>

        </section>

        <!-- Statistics -->

        <h2 class="ma-section-title">
            Appointment Overview
        </h2>

        <div class="ma-stats">

            <div class="ma-stat">

                <span class="ma-stat-icon ma-blue">▦</span>

                <p>Total Appointments</p>

                <h2><?= $total ?></h2>

                <small>All appointments</small>

            </div>

            <div class="ma-stat">

                <span class="ma-stat-icon ma-teal">◷</span>

                <p>Booked</p>

                <h2><?= $booked ?></h2>

                <small>Active bookings</small>

            </div>

            <div class="ma-stat">

                <span class="ma-stat-icon ma-green">✓</span>

                <p>Completed</p>

                <h2><?= $completed ?></h2>

                <small>Completed visits</small>

            </div>

            <div class="ma-stat">

                <span class="ma-stat-icon ma-red">×</span>

                <p>Cancelled</p>

                <h2><?= $cancelled ?></h2>

                <small>Cancelled bookings</small>

            </div>

        </div>

        <!-- Notification -->

        <?php if (!empty($message)): ?>

            <div class="ma-message" role="status">

                <?= htmlspecialchars($message) ?>

            </div>

        <?php endif; ?>

        <!-- Appointment History -->

        <section class="ma-table-card">

            <div class="ma-table-heading">

                <div>

                    <h2>Appointment History</h2>

                    <p>
                        View your current and previous appointments.
                    </p>

                </div>

                <span class="ma-record-count">
                    <?= $total ?> records
                </span>

            </div>

            <?php if (empty($appointments)): ?>

                <div class="ma-empty">

                    <div class="ma-empty-icon">+</div>

                    <h3>No appointments yet</h3>

                    <p>
                        Book your first healthcare appointment
                        to get started.
                    </p>

                    <a href="book_appointment.php"
                       class="ma-primary-button">
                        Book Appointment
                    </a>

                </div>

            <?php else: ?>

                <div class="ma-table-wrapper">

                    <table class="ma-table">

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Doctor</th>
                                <th>Service</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($appointments as $appointment): ?>

                            <tr>

                                <td class="ma-id">

                                    #<?= (int)$appointment['appointment_id'] ?>

                                </td>

                                <td>

                                    <strong>

                                        <?= htmlspecialchars(
                                            $appointment['doctor_name']
                                        ) ?>

                                    </strong>

                                    <small>

                                        <?= htmlspecialchars(
                                            $appointment['specialisation']
                                        ) ?>

                                    </small>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $appointment['service_name']
                                    ) ?>

                                </td>

                                <td>

                                    <?= date(
                                        'd M Y',
                                        strtotime($appointment['slot_date'])
                                    ) ?>

                                </td>

                                <td>

                                    <?= date(
                                        'H:i',
                                        strtotime($appointment['start_time'])
                                    ) ?>

                                    -

                                    <?= date(
                                        'H:i',
                                        strtotime($appointment['end_time'])
                                    ) ?>

                                </td>

                                <td>

                                    <span class="ma-status ma-status-<?= htmlspecialchars(
                                        $appointment['status']
                                    ) ?>">

                                        <?= htmlspecialchars(
                                            ucfirst($appointment['status'])
                                        ) ?>

                                    </span>

                                </td>

                                <td>

                                    <?php if (
                                        $appointment['status'] === 'booked' &&
                                        strtotime(
                                            $appointment['slot_date'] . ' ' .
                                            $appointment['start_time']
                                        ) > time()
                                    ): ?>

                                        <form method="POST"
                                              action="cancel_appointment.php"
                                              onsubmit="return confirm('Are you sure you want to cancel this appointment?');">

                                            <input type="hidden"
                                                   name="appointment_id"
                                                   value="<?= (int)$appointment['appointment_id'] ?>">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= htmlspecialchars(
                                                       $_SESSION['csrf_token']
                                                   ) ?>">

                                            <button type="submit"
                                                    class="ma-cancel-button">
                                                Cancel
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="ma-no-action">
                                            No action
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

        <footer class="ma-footer">
            SmartClinic &copy; <?= date('Y') ?> |
            Healthcare Appointment Management System
        </footer>

    </main>

</div>

</body>

</html>