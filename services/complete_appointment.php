
<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('doctor');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Invalid request.');
}

// CSRF protection
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit('Invalid security token.');
}

// Validate appointment ID
$appointment_id = filter_var(
    $_POST['appointment_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$appointment_id || $appointment_id < 1) {
    exit('Invalid appointment ID.');
}

$user_id = $_SESSION['user_id'];

try {

    $sql = "UPDATE appointments a
            JOIN time_slots t
                ON a.slot_id = t.slot_id
            JOIN doctors d
                ON t.doctor_id = d.doctor_id
            SET a.status = 'completed'
            WHERE a.appointment_id = :appointment_id
            AND d.user_id = :user_id
            AND a.status = 'booked'
            AND TIMESTAMP(t.slot_date, t.end_time) <= NOW()";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'appointment_id' => $appointment_id,
        'user_id' => $user_id
    ]);

    if ($stmt->rowCount() === 1) {

        $_SESSION['doctor_message'] =
            'Appointment completed successfully!';

    } else {

        $_SESSION['doctor_message'] =
            'This appointment cannot be completed.';
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    $_SESSION['doctor_message'] =
        'Something went wrong. Please try again.';
}

header('Location: doctor_dashboard.php');
exit;
