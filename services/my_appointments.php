
<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('patient');
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
header("Cache-Control: no-store");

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

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Appointments - SmartClinic</title>
</head>

<body>

<h1>SmartClinic</h1>
<h2>My Appointments</h2>
<?php if (isset($_SESSION['message'])): ?>

<p>
    <?= htmlspecialchars($_SESSION['message']) ?>
</p>

<?php unset($_SESSION['message']); ?>

<?php endif; ?>
<a href="dashboard.php">Back to Dashboard</a> |
<a href="book_appointment.php">Book Appointment</a>

<br><br>

<?php if (empty($appointments)): ?>

    <p>You have no appointments.</p>

<?php else: ?>

<table border="1" cellpadding="10" cellspacing="0">

    <tr>
        <th>Appointment ID</th>
        <th>Doctor</th>
        <th>Specialisation</th>
        <th>Service</th>
        <th>Date</th>
        <th>Start Time</th>
        <th>End Time</th>
        <th>Status</th>
        <th>Action</th>
    </tr>

    <?php foreach ($appointments as $appointment): ?>

    <tr>
        <td><?= (int)$appointment['appointment_id'] ?></td>
        <td><?= htmlspecialchars($appointment['doctor_name']) ?></td>
        <td><?= htmlspecialchars($appointment['specialisation']) ?></td>
        <td><?= htmlspecialchars($appointment['service_name']) ?></td>
        <td><?= htmlspecialchars($appointment['slot_date']) ?></td>
        <td><?= htmlspecialchars($appointment['start_time']) ?></td>
        <td><?= htmlspecialchars($appointment['end_time']) ?></td>
        <td><?= htmlspecialchars($appointment['status']) ?></td>

<td>

<?php if (
    $appointment['status'] === 'booked' &&
    strtotime($appointment['slot_date'] . ' ' .
    $appointment['start_time']) > time()
): ?>

<form method="POST"
      action="cancel_appointment.php"
      onsubmit="return confirm('Cancel this appointment?');">

    <input type="hidden"
           name="appointment_id"
           value="<?= (int)$appointment['appointment_id'] ?>">

    <input type="hidden"
           name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <button type="submit">Cancel</button>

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
