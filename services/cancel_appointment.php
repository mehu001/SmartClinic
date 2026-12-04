
<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('patient');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Invalid request.');
}

$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit('Invalid security token.');
}

$appointment_id = filter_var(
    $_POST['appointment_id'] ?? '',
    FILTER_VALIDATE_INT
);

$patient_id = $_SESSION['user_id'];

if (!$appointment_id || $appointment_id < 1) {
    exit('Invalid appointment.');
}

$sql = "UPDATE appointments a
        JOIN time_slots t ON a.slot_id = t.slot_id
        SET a.status = 'cancelled'
        WHERE a.appointment_id = ?
        AND a.patient_id = ?
        AND a.status = 'booked'
        AND TIMESTAMP(t.slot_date, t.start_time) > NOW()";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $appointment_id,
    $patient_id
]);

if ($stmt->rowCount() > 0) {
    $_SESSION['message'] = 'Appointment cancelled successfully!';
} else {
    $_SESSION['message'] = 'Appointment cannot be cancelled.';
}

header('Location: my_appointments.php');
exit;
