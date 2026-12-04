<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('admin');
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
header('Cache-Control: no-store');

// Dashboard statistics
$totalPatients = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'patient'"
)->fetchColumn();

$totalDoctors = $pdo->query(
    "SELECT COUNT(*) FROM doctors"
)->fetchColumn();

$totalAppointments = $pdo->query(
    "SELECT COUNT(*) FROM appointments"
)->fetchColumn();

$totalBooked = $pdo->query(
    "SELECT COUNT(*) FROM appointments WHERE status = 'booked'"
)->fetchColumn();

// Retrieve all appointments
$appointments = $pdo->query("
    SELECT
        a.appointment_id,
        p.full_name AS patient_name,
        u.full_name AS doctor_name,
        s.service_name,
        t.slot_date,
        t.start_time,
        t.end_time,
        a.status
    FROM appointments a
    JOIN users p ON a.patient_id = p.user_id
    JOIN time_slots t ON a.slot_id = t.slot_id
    JOIN doctors d ON t.doctor_id = d.doctor_id
    JOIN users u ON d.user_id = u.user_id
    JOIN services s ON a.service_id = s.service_id
    ORDER BY t.slot_date DESC, t.start_time DESC
")->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | SmartClinic</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7f8;
            color: #243746;
        }

        .admin-sidebar {
            width: 230px;
            background: #173f46;
            color: white;
            position: fixed;
            top: 0;
            bottom: 0;
            padding: 25px;
            box-sizing: border-box;
        }

        .admin-sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 14px 0;
        }

        .admin-sidebar a:hover {
            color: #8de0cb;
        }

        .admin-main {
            margin-left: 230px;
            padding: 30px;
        }

        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 20px;
            margin: 25px 0;
        }

        .admin-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px #0000000d;
        }

        .admin-card h2 {
            font-size: 32px;
            margin: 10px 0;
        }

        .admin-table {
            background: white;
            padding: 25px;
            border-radius: 12px;
            overflow-x: auto;
        }

        .admin-table table {
            width: 100%;
            border-collapse: collapse;
        }

        .admin-table th,
        .admin-table td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #eeeeee;
        }

        .admin-table th {
            background: #f4f7f8;
        }

        .admin-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        .booked {
            background: #dceaff;
            color: #2359a5;
        }

        .completed {
            background: #d8f3e4;
            color: #24734b;
        }

        .cancelled {
            background: #ffe0e0;
            color: #a83232;
        }

        @media (max-width: 700px) {
            .admin-sidebar {
                position: static;
                width: 100%;
            }

            .admin-main {
                margin-left: 0;
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<aside class="admin-sidebar">
    <h2 style="color:#ffffff;">SmartClinic</h2>
    <p>Administration Panel</p>

    <a href="admin_dashboard.php">Dashboard</a>

    <a href="manage_doctors.php">Manage Doctors</a>

    <a href="manage_slots.php">Manage Time Slots</a>

    <form action="logout.php" method="POST"
        style="background:transparent; margin:0; padding:0; box-shadow:none; border:none;">

        <input type="hidden" name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <button type="submit"
            style="background:rgba(255,255,255,0.12); color:white; border:1px solid rgba(255,255,255,0.2); padding:12px; width:100%; border-radius:8px; cursor:pointer; font-weight:600; margin-top:15px;">
            Sign Out
        </button>

    </form>
</aside>

<main class="admin-main">

    <h1>Admin Dashboard</h1>
    <p>Manage clinic operations and monitor appointments.</p>

    <div class="admin-stats">

        <div class="admin-card">
            <p>Total Patients</p>
            <h2><?= e($totalPatients) ?></h2>
            <small>Registered patients</small>
        </div>

        <div class="admin-card">
            <p>Total Doctors</p>
            <h2><?= e($totalDoctors) ?></h2>
            <small>Registered doctors</small>
        </div>

        <div class="admin-card">
            <p>Total Appointments</p>
            <h2><?= e($totalAppointments) ?></h2>
            <small>All appointment records</small>
        </div>

        <div class="admin-card">
            <p>Active Bookings</p>
            <h2><?= e($totalBooked) ?></h2>
            <small>Currently booked</small>
        </div>

    </div>

    <section class="admin-table">

        <h2>All Appointments</h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Service</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

            <?php if (empty($appointments)): ?>

                <tr>
                    <td colspan="7">No appointments found.</td>
                </tr>

            <?php else: ?>

                <?php foreach ($appointments as $a): ?>

                    <tr>
                        <td><?= e($a['appointment_id']) ?></td>
                        <td><?= e($a['patient_name']) ?></td>
                        <td><?= e($a['doctor_name']) ?></td>
                        <td><?= e($a['service_name']) ?></td>
                        <td><?= e($a['slot_date']) ?></td>
                        <td>
                            <?= e(substr($a['start_time'], 0, 5)) ?>
                            -
                            <?= e(substr($a['end_time'], 0, 5)) ?>
                        </td>
                        <td>
                            <span class="admin-status <?= e($a['status']) ?>">
                                <?= e(ucfirst($a['status'])) ?>
                            </span>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>
        </table>

    </section>

    <p style="text-align:center; margin-top:30px;">
        SmartClinic | Healthcare Appointment Management
    </p>

</main>

</body>
</html>