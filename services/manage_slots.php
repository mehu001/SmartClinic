<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('admin');
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
header('Cache-Control: no-store');

if (empty($_SESSION['slot_csrf'])) {
    $_SESSION['slot_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['slot_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $doctorId = filter_var(
        $_POST['doctor_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $date = $_POST['slot_date'] ?? '';
    $start = $_POST['start_time'] ?? '';
    $end = $_POST['end_time'] ?? '';

    try {

        if (!$doctorId || $doctorId < 1 ||
            !$date || !$start || !$end) {
            throw new RuntimeException('All fields are required.');
        }

        $startDate = DateTime::createFromFormat(
            '!Y-m-d H:i', "$date $start"
        );

        $endDate = DateTime::createFromFormat(
            '!Y-m-d H:i', "$date $end"
        );

        if (!$startDate || !$endDate ||
            $startDate->format('Y-m-d H:i') !== "$date $start" ||
            $endDate->format('Y-m-d H:i') !== "$date $end") {
            throw new RuntimeException('Invalid date or time.');
        }

        if ($endDate <= $startDate) {
            throw new RuntimeException(
                'End time must be after start time.'
            );
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT doctor_id FROM doctors
             WHERE doctor_id = ? FOR UPDATE"
        );

        $stmt->execute([$doctorId]);

        if (!$stmt->fetch()) {
            throw new RuntimeException('Doctor not found.');
        }

        $stmt = $pdo->prepare(
            "SELECT TIMESTAMP(?, ?) > NOW()"
        );

        $stmt->execute([$date, $start]);

        if (!$stmt->fetchColumn()) {
            throw new RuntimeException(
                'Past time slots are not allowed.'
            );
        }

        $stmt = $pdo->prepare(
            "SELECT slot_id FROM time_slots
             WHERE doctor_id = ?
             AND slot_date = ?
             AND start_time < ?
             AND end_time > ?
             FOR UPDATE"
        );

        $stmt->execute([
            $doctorId, $date, $end, $start
        ]);

        if ($stmt->fetch()) {
            throw new RuntimeException(
                'This time slot overlaps an existing slot.'
            );
        }

        $stmt = $pdo->prepare(
            "INSERT INTO time_slots
             (doctor_id, slot_date, start_time, end_time)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->execute([
            $doctorId, $date, $start, $end
        ]);

        $pdo->commit();

        $message = 'Time slot created successfully.';

    } catch (PDOException $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if (($ex->errorInfo[1] ?? 0) == 1062) {
            $error = 'This time slot already exists.';
        } else {
            error_log($ex->getMessage());
            $error = 'Database operation failed.';
        }

    } catch (RuntimeException $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $ex->getMessage();
    }
}

$doctors = $pdo->query(
    "SELECT d.doctor_id, u.full_name, d.specialisation
     FROM doctors d
     JOIN users u ON d.user_id = u.user_id
     WHERE u.role = 'doctor'
     ORDER BY u.full_name"
)->fetchAll();

$slots = $pdo->query(
    "SELECT t.*, u.full_name,
     CASE
         WHEN EXISTS (
             SELECT 1 FROM appointments a
             WHERE a.slot_id = t.slot_id
             AND a.status = 'booked'
         ) THEN 'Booked'
         WHEN TIMESTAMP(t.slot_date, t.start_time) <= NOW()
         THEN 'Expired'
         ELSE 'Available'
     END AS slot_status
     FROM time_slots t
     JOIN doctors d ON t.doctor_id = d.doctor_id
     JOIN users u ON d.user_id = u.user_id
     ORDER BY t.slot_date DESC, t.start_time DESC"
)->fetchAll();

$total = count($slots);
$available = 0;
$booked = 0;
$expired = 0;

foreach ($slots as $slot) {
    if ($slot['slot_status'] === 'Available') {
        $available++;
    } elseif ($slot['slot_status'] === 'Booked') {
        $booked++;
    } else {
        $expired++;
    }
}

$today = $pdo->query("SELECT CURDATE()")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Time Slots | SmartClinic</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f4f7f9;
    color: #243746;
    font-family: Arial, sans-serif;
}

.slot-sidebar {
    position: fixed;
    left: 0;
    top: 0;
    bottom: 0;
    width: 230px;
    background: #174b52;
    padding: 30px 20px;
    overflow-y: auto;
}

.slot-sidebar h2 {
    color: white;
    margin-bottom: 10px;
}

.slot-sidebar p {
    color: #c3d9dc;
    font-size: 13px;
    margin-bottom: 35px;
}

.slot-sidebar a {
    display: block;
    color: white;
    padding: 14px;
    margin-bottom: 8px;
    border-radius: 8px;
    text-decoration: none;
}

.slot-sidebar a:hover,
.slot-sidebar a.active {
    background: #287078;
}

.slot-main {
    margin-left: 230px;
    padding: 35px;
    min-width: 0;
}

.slot-main h1 {
    margin-bottom: 8px;
    color: #243746;
}

.slot-subtitle {
    color: #657786;
    margin-bottom: 28px;
}

.slot-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.slot-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    border: 1px solid #e4eaee;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

.slot-card span {
    color: #657786;
    font-size: 14px;
}

.slot-card strong {
    display: block;
    font-size: 30px;
    color: #216869;
    margin-top: 15px;
}

.slot-panel {
    background: white;
    border-radius: 14px;
    padding: 25px;
    margin-bottom: 25px;
    border: 1px solid #e4eaee;
}

.slot-panel h2 {
    margin-top: 0;
    color: #174b52;
}

.slot-panel form {
    width: 100%;
    max-width: none;
    margin: 0;
    padding: 0;
    box-shadow: none;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.slot-panel label {
    display: block;
    font-weight: 600;
    font-size: 14px;
}

.slot-panel input:not([type="hidden"]),
.slot-panel select {
    display: block;
    width: 100%;
    padding: 12px;
    margin-top: 8px;
    border: 1px solid #dce4e8;
    border-radius: 8px;
    background: white;
}

.slot-panel button {
    background: #216869;
    color: white;
    border: none;
    padding: 14px;
    border-radius: 8px;
    font-weight: bold;
    cursor: pointer;
}

.slot-panel button:hover {
    background: #174b52;
}

.slot-table-wrap {
    overflow-x: auto;
}

.slot-panel table {
    width: 100%;
    border-collapse: collapse;
}

.slot-panel th {
    background: #edf3f5;
    color: #243746;
    text-align: left;
    padding: 15px;
}

.slot-panel td {
    padding: 15px;
    border-bottom: 1px solid #edf0f2;
    white-space: nowrap;
}

.slot-badge {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.slot-badge.available {
    background: #dff3e6;
    color: #24633b;
}

.slot-badge.booked {
    background: #dceafa;
    color: #24548b;
}

.slot-badge.expired {
    background: #eeeeee;
    color: #555555;
}

.slot-success {
    padding: 15px;
    background: #dff3e6;
    color: #24633b;
    border-radius: 8px;
    margin-bottom: 20px;
}

.slot-error {
    padding: 15px;
    background: #fce4e4;
    color: #a12626;
    border-radius: 8px;
    margin-bottom: 20px;
}

.slot-footer {
    text-align: center;
    color: #657786;
    font-size: 13px;
    padding: 20px;
}

@media (max-width: 900px) {
    .slot-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 650px) {
    .slot-sidebar {
        position: static;
        width: 100%;
    }

    .slot-main {
        margin-left: 0;
        padding: 15px;
    }

    .slot-panel form {
        grid-template-columns: 1fr;
    }
}
.slot-sidebar form[action="logout.php"] {
    background: transparent !important;
    padding: 0 !important;
    margin: 15px 0 0 !important;
    box-shadow: none !important;
    border: none !important;
    width: 100% !important;
}

.slot-sidebar form[action="logout.php"] button {
    background: rgba(255,255,255,0.12) !important;
    color: white !important;
    padding: 12px !important;
    border: 1px solid rgba(255,255,255,0.2) !important;
    border-radius: 8px;
    width: 100%;
    font-weight: 600 !important;
}
</style>
</head>

<body>

<aside class="slot-sidebar">

    <h2>SmartClinic</h2>
    <p>Administration Panel</p>

    <a href="admin_dashboard.php">Dashboard</a>
    <a href="manage_doctors.php">Manage Doctors</a>
    <a href="manage_slots.php" class="active">Manage Time Slots</a>
    <form action="logout.php" method="POST" style="margin:0;">
    <input type="hidden" name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

    <button type="submit" style="background:none; border:none; color:inherit; font:inherit; cursor:pointer; padding:0;">
        Sign Out
    </button>
</form>

</aside>

<main class="slot-main">

    <h1>Time Slot Management</h1>

    <p class="slot-subtitle">
        Manage doctor availability and appointment schedules.
    </p>

    <div class="slot-stats">

        <div class="slot-card">
            <span>Total Time Slots</span>
            <strong><?= $total ?></strong>
        </div>

        <div class="slot-card">
            <span>Available Slots</span>
            <strong><?= $available ?></strong>
        </div>

        <div class="slot-card">
            <span>Booked Slots</span>
            <strong><?= $booked ?></strong>
        </div>

        <div class="slot-card">
            <span>Expired Slots</span>
            <strong><?= $expired ?></strong>
        </div>

    </div>

    <?php if ($message): ?>
        <div class="slot-success" role="status">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="slot-error" role="alert">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <section class="slot-panel">

        <h2>Create New Time Slot</h2>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION['slot_csrf']) ?>">

            <label>
                Select Doctor

                <select name="doctor_id" required>

                    <option value="">Choose a doctor</option>

                    <?php foreach ($doctors as $doctor): ?>

                        <option value="<?= e($doctor['doctor_id']) ?>">
                            <?= e($doctor['full_name']) ?>
                            - <?= e($doctor['specialisation']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </label>

            <label>
                Appointment Date

                <input type="date" name="slot_date"
                       min="<?= e($today) ?>" required>
            </label>

            <label>
                Start Time

                <input type="time" name="start_time" required>
            </label>

            <label>
                End Time

                <input type="time" name="end_time" required>
            </label>

            <button type="submit">Create Time Slot</button>

        </form>

    </section>

    <section class="slot-panel">

        <h2>All Time Slots</h2>

        <div class="slot-table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Doctor</th>
                        <th>Date</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!$slots): ?>

                    <tr>
                        <td colspan="6">No time slots found.</td>
                    </tr>

                <?php endif; ?>

                <?php foreach ($slots as $slot): ?>

                    <tr>

                        <td>#<?= e($slot['slot_id']) ?></td>

                        <td><?= e($slot['full_name']) ?></td>

                        <td><?= e($slot['slot_date']) ?></td>

                        <td><?= e(substr($slot['start_time'], 0, 5)) ?></td>

                        <td><?= e(substr($slot['end_time'], 0, 5)) ?></td>

                        <td>

                            <span class="slot-badge <?= e(strtolower($slot['slot_status'])) ?>">

                                <?= e($slot['slot_status']) ?>

                            </span>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </section>

    <footer class="slot-footer">
        SmartClinic | Healthcare Appointment Management
    </footer>

</main>

</body>
</html>