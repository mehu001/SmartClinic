<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('patient');

header("Cache-Control: no-store");

$message = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    $slot_id = filter_var(
        $_POST['slot_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $service_id = filter_var(
        $_POST['service_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        $message = "Invalid request.";

    } elseif (!$slot_id || !$service_id) {

        $message = "Please select a service and time slot.";

    } else {

        try {

            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT slot_id FROM time_slots
                 WHERE slot_id = ?
                 AND TIMESTAMP(slot_date, start_time) > NOW()
                 FOR UPDATE"
            );

            $stmt->execute([$slot_id]);

            if (!$stmt->fetch()) {
                throw new RuntimeException(
                    "Invalid or expired time slot."
                );
            }

            $stmt = $pdo->prepare(
                "SELECT service_id FROM services
                 WHERE service_id = ?"
            );

            $stmt->execute([$service_id]);

            if (!$stmt->fetch()) {
                throw new RuntimeException(
                    "Invalid service."
                );
            }

            $stmt = $pdo->prepare(
                "SELECT appointment_id FROM appointments
                 WHERE slot_id = ?
                 AND status = 'booked'"
            );

            $stmt->execute([$slot_id]);

            if ($stmt->fetch()) {
                throw new RuntimeException(
                    "This time slot is already booked."
                );
            }

            $stmt = $pdo->prepare(
                "INSERT INTO appointments
                 (patient_id, slot_id, service_id, status)
                 VALUES (?, ?, ?, 'booked')"
            );

            $stmt->execute([
                $_SESSION['user_id'],
                $slot_id,
                $service_id
            ]);

            $pdo->commit();

            $message = "Appointment booked successfully!";

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if (($e->errorInfo[1] ?? 0) == 1062) {
                $message = "This time slot is already booked.";
            } else {
                error_log($e->getMessage());
                $message = "Booking failed. Please try again.";
            }

        } catch (RuntimeException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = $e->getMessage();
        }
    }
}

$services = $pdo->query(
    "SELECT service_id, service_name
     FROM services
     ORDER BY service_name"
)->fetchAll();

$slots = $pdo->query(
    "SELECT t.slot_id, t.slot_date,
            t.start_time, t.end_time,
            u.full_name, d.specialisation
     FROM time_slots t
     JOIN doctors d ON t.doctor_id = d.doctor_id
     JOIN users u ON d.user_id = u.user_id
     WHERE TIMESTAMP(t.slot_date, t.start_time) > NOW()
     AND NOT EXISTS (
         SELECT 1 FROM appointments a
         WHERE a.slot_id = t.slot_id
         AND a.status = 'booked'
     )
     ORDER BY t.slot_date, t.start_time"
)->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book Appointment</title>
</head>
<body>

<h1>SmartClinic</h1>
<h2>Book Appointment</h2>

<p role="status">
    <?= htmlspecialchars($message) ?>
</p>

<form method="POST">

    <input type="hidden" name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <label for="service">Select Service:</label>
    <br>

    <select name="service_id" id="service" required>

        <option value="">Choose Service</option>

        <?php foreach ($services as $service): ?>

            <option value="<?= (int)$service['service_id'] ?>">
                <?= htmlspecialchars($service['service_name']) ?>
            </option>

        <?php endforeach; ?>

    </select>

    <br><br>

    <label for="slot">Select Doctor, Date and Time:</label>
    <br>

    <select name="slot_id" id="slot" required>

        <option value="">Choose Available Slot</option>

        <?php foreach ($slots as $slot): ?>

            <option value="<?= (int)$slot['slot_id'] ?>">

                <?= htmlspecialchars(
                    $slot['full_name'] . " - " .
                    $slot['specialisation'] . " | " .
                    $slot['slot_date'] . " | " .
                    $slot['start_time']
                ) ?>

            </option>

        <?php endforeach; ?>

    </select>

    <br><br>

    <button type="submit">Book Appointment</button>

</form>

<p>
    <a href="dashboard.php">Back to Dashboard</a>
</p>

</body>
</html>