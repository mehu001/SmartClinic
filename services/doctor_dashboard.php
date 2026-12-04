<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('doctor');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = $_SESSION['doctor_message'] ?? '';
unset($_SESSION['doctor_message']);

header("Cache-Control: no-store");

$user_id = $_SESSION['user_id'];

$sql = "SELECT d.doctor_id, d.specialisation, u.full_name
        FROM doctors d
        JOIN users u ON d.user_id = u.user_id
        WHERE d.user_id = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor) {
    exit("Doctor profile not found.");
}

$sql = "SELECT a.appointment_id,
               u.full_name AS patient_name,
               s.service_name,
               t.slot_date,
               t.start_time,
               t.end_time,
               a.status
        FROM appointments a
        JOIN users u ON a.patient_id = u.user_id
        JOIN services s ON a.service_id = s.service_id
        JOIN time_slots t ON a.slot_id = t.slot_id
        WHERE t.doctor_id = ?
        ORDER BY t.slot_date, t.start_time";

$stmt = $pdo->prepare($sql);
$stmt->execute([$doctor['doctor_id']]);

$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = count($appointments);
$booked = 0;
$completed = 0;
$cancelled = 0;

foreach ($appointments as $a) {

    if ($a['status'] === 'booked') {
        $booked++;
    } elseif ($a['status'] === 'completed') {
        $completed++;
    } elseif ($a['status'] === 'cancelled') {
        $cancelled++;
    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Doctor Dashboard | SmartClinic</title>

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
            DOCTOR PORTAL
        </div>

        <nav class="doctor-nav">

            <a href="dashboard.php">
                ▦ Dashboard
            </a>

            <a href="doctor_dashboard.php"
               class="doctor-active">
                ▣ Assigned Appointments
            </a>

        </nav>

        <form method="POST"
              action="logout.php"
              class="doctor-logout">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <button type="submit">
                Sign Out
            </button>

        </form>

    </aside>

    <main class="doctor-main">

        <header class="doctor-header">

            <div>
                <h1>Doctor Dashboard</h1>
                <p>Manage your patients and appointments.</p>
            </div>

            <div class="doctor-profile">

                <div class="doctor-avatar">+</div>

                <div>

                    <strong>
                        <?= htmlspecialchars($doctor['full_name']) ?>
                    </strong>

                    <small>
                        <?= htmlspecialchars($doctor['specialisation']) ?>
                    </small>

                </div>

            </div>

        </header>

        <section class="doctor-hero">

            <span>HEALTHCARE PROFESSIONAL PORTAL</span>

            <h2>
                Welcome, <?= htmlspecialchars($doctor['full_name']) ?>!
            </h2>

            <p>
                View your assigned appointments and manage
                your patient visits in one place.
            </p>

            <div class="doctor-speciality">
                <?= htmlspecialchars($doctor['specialisation']) ?>
            </div>

        </section>

        <?php if (!empty($message)): ?>

            <div class="doctor-message" role="status">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <h3 class="doctor-section-title">
            Appointment Overview
        </h3>

        <section class="doctor-stats">

            <div class="doctor-stat">
                <div class="doctor-icon blue">▦</div>
                <p>Total Appointments</p>
                <h2><?= $total ?></h2>
                <small>All assigned appointments</small>
            </div>

            <div class="doctor-stat">
                <div class="doctor-icon teal">◷</div>
                <p>Booked</p>
                <h2><?= $booked ?></h2>
                <small>Active bookings</small>
            </div>

            <div class="doctor-stat">
                <div class="doctor-icon green">✓</div>
                <p>Completed</p>
                <h2><?= $completed ?></h2>
                <small>Completed patient visits</small>
            </div>

            <div class="doctor-stat">
                <div class="doctor-icon red">×</div>
                <p>Cancelled</p>
                <h2><?= $cancelled ?></h2>
                <small>Cancelled appointments</small>
            </div>

        </section>

        <section class="doctor-table-card">

            <div class="doctor-table-heading">

                <h3>Assigned Appointments</h3>

                <p>
                    Review and manage your patient appointments.
                </p>

            </div>

            <?php if (empty($appointments)): ?>

                <div class="doctor-empty">

                    <h3>No appointments yet</h3>

                    <p>
                        Your assigned appointments will appear here.
                    </p>

                </div>

            <?php else: ?>

            <div class="doctor-table-scroll">

                <table class="doctor-table">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Patient</th>
                            <th>Service</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($appointments as $a): ?>

                        <tr>

                            <td>
                                #<?= (int)$a['appointment_id'] ?>
                            </td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($a['patient_name']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($a['service_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($a['slot_date']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(substr($a['start_time'], 0, 5)) ?>
                                -
                                <?= htmlspecialchars(substr($a['end_time'], 0, 5)) ?>
                            </td>

                            <td>

                                <span class="doctor-badge <?= htmlspecialchars($a['status']) ?>">

                                    <?= htmlspecialchars(ucfirst($a['status'])) ?>

                                </span>

                            </td>

                            <td>

                            <?php if ($a['status'] === 'booked'): ?>

                                <form method="POST"
                                      action="complete_appointment.php"
                                      onsubmit="return confirm('Complete this appointment?');">

                                    <input type="hidden"
                                           name="appointment_id"
                                           value="<?= (int)$a['appointment_id'] ?>">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <button type="submit"
                                            class="doctor-complete">

                                        ✓ Mark as Completed

                                    </button>

                                </form>

                            <?php else: ?>

                                <span class="doctor-no-action">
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

        <footer class="doctor-footer">
            SmartClinic | Healthcare Appointment Management
        </footer>

    </main>

</div>

</body>

</html>