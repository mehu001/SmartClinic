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

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SmartClinic Doctor Dashboard</title>
</head>
<body>

<h1>SmartClinic</h1>
<h2>Doctor Dashboard</h2>
<?php if (!empty($message)): ?>
    <p><?= htmlspecialchars($message) ?></p>
<?php endif; ?>
<h3>
    Welcome, <?= htmlspecialchars($doctor['full_name']) ?>
</h3>

<p>
    Specialisation:
    <?= htmlspecialchars($doctor['specialisation']) ?>
</p>

<a href="dashboard.php">Back to Dashboard</a>

<h2>My Assigned Appointments</h2>

<p>Total Appointments: <?= count($appointments) ?></p>

<?php if (empty($appointments)): ?>

    <p>No appointments found.</p>

<?php else: ?>

<table border="1" cellpadding="10" cellspacing="0">

    <tr>
        <th>Appointment ID</th>
        <th>Patient</th>
        <th>Service</th>
        <th>Date</th>
        <th>Start Time</th>
        <th>End Time</th>
        <th>Status</th>
        <th>Action</th>
    </tr>

   
<?php foreach ($appointments as $a): ?>

    <tr>
        <td><?= (int)$a['appointment_id'] ?></td>
        <td><?= htmlspecialchars($a['patient_name']) ?></td>
        <td><?= htmlspecialchars($a['service_name']) ?></td>
        <td><?= htmlspecialchars($a['slot_date']) ?></td>
        <td><?= htmlspecialchars($a['start_time']) ?></td>
        <td><?= htmlspecialchars($a['end_time']) ?></td>
        <td><?= htmlspecialchars($a['status']) ?></td>

        <td>
            <?php if ($a['status'] === 'booked'): ?>

                <form action="complete_appointment.php" method="POST">

                    <input type="hidden"
                           name="appointment_id"
                           value="<?= (int)$a['appointment_id'] ?>">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <button type="submit"
                            onclick="return confirm('Complete this appointment?');">
                        Mark as Completed
                    </button>

                </form>

            <?php else: ?>

                No action

            <?php endif; ?>
        </td>
    </tr>

<?php endforeach; ?>


</table>

<?php endif; ?>

</body>
</html>