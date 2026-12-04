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

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Book Appointment | SmartClinic</title>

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
            PATIENT PORTAL
        </div>

        <nav class="sc-navigation">

            <a href="dashboard.php">
                ▦ &nbsp; Dashboard
            </a>

            <a href="book_appointment.php"
               class="sc-active">
                + &nbsp; Book Appointment
            </a>

            <a href="my_appointments.php">
                ▤ &nbsp; My Appointments
            </a>

        </nav>

        <div class="sc-sidebar-bottom">

            <p>SmartClinic Healthcare</p>

            <form method="POST" action="logout.php">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <button type="submit"
                        class="sc-logout">
                    ↪ &nbsp; Sign Out
                </button>

            </form>

        </div>

    </aside>

    <main class="sc-main">

        <header class="sc-topbar">

            <div>
                <h2>Book Appointment</h2>
                <p>Schedule your next healthcare visit.</p>
            </div>

            <div class="sc-profile">

                <div class="sc-avatar">
                    <?= htmlspecialchars(
                        strtoupper(substr($_SESSION['full_name'], 0, 1))
                    ) ?>
                </div>

                <div>
                    <strong>
                        <?= htmlspecialchars($_SESSION['full_name']) ?>
                    </strong>

                    <small>Patient</small>
                </div>

            </div>

        </header>

        <section class="sc-welcome">

            <span class="sc-eyebrow">
                APPOINTMENT BOOKING
            </span>

            <h1>Your health comes first.</h1>

            <p>
                Choose your preferred healthcare service
                and an available appointment with a doctor.
            </p>

        </section>

        <section class="sc-booking-card">

            <div class="sc-booking-heading">

                <div class="sc-stat-icon sc-green">
                    +
                </div>

                <div>
                    <h2>Appointment Details</h2>
                    <p>Complete the information below.</p>
                </div>

            </div>

            <?php if (!empty($message)): ?>

                <div role="status"
                     class="sc-booking-message
                     <?= $message === 'Appointment booked successfully!'
                         ? 'sc-message-success'
                         : 'sc-message-error' ?>">

                    <?= htmlspecialchars($message) ?>

                    <?php if ($message === 'Appointment booked successfully!'): ?>

                        <a href="my_appointments.php">
                            View My Appointments →
                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

            <form method="POST"
                  class="sc-booking-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <div class="sc-field">

                    <label for="service">
                        <span class="sc-step">01</span>
                        Select Healthcare Service
                    </label>

                    <p>
                        Choose the service you require.
                    </p>

                    <select name="service_id"
                            id="service" required>

                        <option value="">
                            Choose a service
                        </option>

                        <?php foreach ($services as $service): ?>

                            <option value="<?= (int)$service['service_id'] ?>">

                                <?= htmlspecialchars(
                                    $service['service_name']
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="sc-field">

                    <label for="slot">

                        <span class="sc-step">02</span>

                        Choose Doctor, Date and Time

                    </label>

                    <p>
                        Select an available appointment.
                    </p>

                    <select name="slot_id"
                            id="slot" required>

                        <option value="">
                            Choose an available appointment
                        </option>

                        <?php foreach ($slots as $slot): ?>

                            <option value="<?= (int)$slot['slot_id'] ?>">

                                <?= htmlspecialchars(
                                    $slot['full_name'] . " - " .
                                    $slot['specialisation'] . " | " .
                                    date('d M Y', strtotime($slot['slot_date'])) . " | " .
                                    date('H:i', strtotime($slot['start_time'])) . " - " .
                                    date('H:i', strtotime($slot['end_time']))
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="sc-booking-info">

                    <?php if (empty($slots)): ?>

                        No appointments are currently available.
                        Please check again later.

                    <?php else: ?>

                        Only available future appointments
                        are displayed. Please check your
                        selected details before confirming.

                    <?php endif; ?>

                </div>

                <button type="submit"
                        class="sc-confirm-button"
                        <?= empty($slots) || empty($services)
                            ? 'disabled'
                            : '' ?>>

                    Confirm Appointment →

                </button>

                <a href="dashboard.php"
                   class="sc-back-link">

                    ← Back to Dashboard

                </a>

            </form>

        </section>

        <footer class="sc-footer">

            © <?= date('Y') ?> SmartClinic.
            Academic Healthcare Prototype.

        </footer>

    </main>

</div>

</body>
</html>