<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('admin');
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
header('Cache-Control: no-store');

if (empty($_SESSION['doctor_csrf'])) {
    $_SESSION['doctor_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

function escape($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['doctor_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $action = $_POST['action'] ?? '';
    $name = trim($_POST['full_name'] ?? '');
    $specialisation = trim($_POST['specialisation'] ?? '');

    try {

        if ($name === '' || $specialisation === '') {
            throw new RuntimeException('All fields are required.');
        }

        if (strlen($name) > 100 || strlen($specialisation) > 100) {
            throw new RuntimeException('Input is too long.');
        }

        if ($action === 'add') {

            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)
                || strlen($email) > 150) {
                throw new RuntimeException('Invalid email address.');
            }

            if (strlen($password) < 12 || strlen($password) > 72) {
                throw new RuntimeException(
                    'Password must contain 12 to 72 characters.'
                );
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO users
                (full_name, email, password_hash, role)
                VALUES (?, ?, ?, 'doctor')"
            );

            $stmt->execute([$name, $email, $hash]);

            $userId = $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                "INSERT INTO doctors
                (user_id, specialisation)
                VALUES (?, ?)"
            );

            $stmt->execute([$userId, $specialisation]);

            $pdo->commit();

            $message = 'Doctor added successfully.';

        } elseif ($action === 'edit') {

            $doctorId = filter_var(
                $_POST['doctor_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            if (!$doctorId || $doctorId < 1) {
                throw new RuntimeException('Invalid doctor.');
            }

            $stmt = $pdo->prepare(
                "SELECT doctor_id FROM doctors
                 WHERE doctor_id = ?"
            );

            $stmt->execute([$doctorId]);

            if (!$stmt->fetch()) {
                throw new RuntimeException('Doctor not found.');
            }

            $stmt = $pdo->prepare(
                "UPDATE doctors d
                JOIN users u ON d.user_id = u.user_id
                SET u.full_name = ?,
                    d.specialisation = ?
                WHERE d.doctor_id = ?
                AND u.role = 'doctor'"
            );

            $stmt->execute([
                $name,
                $specialisation,
                $doctorId
            ]);

            $message = 'Doctor updated successfully.';

        } else {
            throw new RuntimeException('Invalid action.');
        }

    } catch (PDOException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if (($e->errorInfo[1] ?? 0) == 1062) {
            $error = 'Email already registered.';
        } else {
            error_log($e->getMessage());
            $error = 'Database operation failed.';
        }

    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

$doctors = $pdo->query(
    "SELECT d.doctor_id, u.full_name,
            u.email, d.specialisation
     FROM doctors d
     JOIN users u ON d.user_id = u.user_id
     WHERE u.role = 'doctor'
     ORDER BY d.doctor_id"
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Doctors | SmartClinic</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
body {
    background: #f4f7f9;
    font-family: Arial, sans-serif;
    color: #243746;
}

.doctor-layout {
    max-width: 1200px;
    margin: 40px auto;
    padding: 25px;
}

.doctor-header {
    background: #174b52;
    color: white;
    padding: 28px;
    border-radius: 14px;
    margin-bottom: 25px;
}

.doctor-header h1,
.doctor-header h2 {
    color: white;
    margin: 8px 0;
}

.doctor-header a {
    color: white;
    text-decoration: none;
    margin-right: 15px;
}

.doctor-layout form {
    max-width: none;
    width: 100%;
    margin: 15px 0;
    padding: 25px;
    background: white;
    border-radius: 12px;
    box-sizing: border-box;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.doctor-layout input:not([type="hidden"]) {
    width: 100%;
    padding: 12px;
    margin-top: 8px;
    border: 1px solid #dce4e8;
    border-radius: 8px;
    box-sizing: border-box;
}

.doctor-layout button {
    background: #216869;
    color: white;
    border: none;
    padding: 13px 22px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
}

.doctor-layout button:hover {
    background: #174b52;
}

@media (max-width: 700px) {
    .doctor-layout form {
        grid-template-columns: 1fr;
    }
}
.doctor-header form[action="logout.php"] {
    background: transparent !important;
    padding: 0 !important;
    margin: 0 !important;
    box-shadow: none !important;
    border: none !important;
    width: auto !important;
    flex: 0 0 auto;
}

.doctor-header form[action="logout.php"] button {
    background: rgba(255,255,255,0.12) !important;
    color: white !important;
    padding: 12px 24px !important;
    border: 1px solid rgba(255,255,255,0.2) !important;
    border-radius: 8px;
    font-weight: 600 !important;
    white-space: nowrap;
}
</style>
</head>

<body>

<div class="doctor-layout">
    <div class="doctor-header">
    <h1>Doctor Management</h1>
    <p>Manage healthcare professionals and their specialisations.</p>

    <a href="admin_dashboard.php">← Admin Dashboard</a>
    <form action="logout.php" method="POST" style="margin:0;">
    <input type="hidden" name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

    <button type="submit" style="background:none; border:none; color:inherit; font:inherit; cursor:pointer; padding:0;">
        Sign Out
    </button>
</form>
</div>

    <?php if ($message): ?>
        <p role="status" style="color:green;">
            <?= escape($message) ?>
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p role="alert" style="color:red;">
            <?= escape($error) ?>
        </p>
    <?php endif; ?>

    <h2>Add New Doctor</h2>

    <form method="POST">

        <input type="hidden" name="action" value="add">

        <input type="hidden" name="csrf_token"
               value="<?= escape($_SESSION['doctor_csrf']) ?>">

        <label>Full Name
            <input type="text" name="full_name"
                   maxlength="100" required>
        </label>

        <label>Email Address
            <input type="email" name="email"
                   maxlength="150" required>
        </label>

        <label>Specialisation
            <input type="text" name="specialisation"
                   maxlength="100" required>
        </label>

        <label>Password
            <input type="password" name="password"
                   minlength="12" maxlength="72"
                   autocomplete="new-password" required>
        </label>

        <button type="submit">Add Doctor</button>

    </form>

    <hr>

    <h2>Registered Doctors</h2>

    <?php foreach ($doctors as $doctor): ?>

        <div style="padding:20px; margin:15px 0;
                    border:1px solid #ddd; border-radius:10px;">

            <h3><?= escape($doctor['full_name']) ?></h3>

            <p>Email: <?= escape($doctor['email']) ?></p>

            <form method="POST">

                <input type="hidden" name="action" value="edit">

                <input type="hidden" name="csrf_token"
                       value="<?= escape($_SESSION['doctor_csrf']) ?>">

                <input type="hidden" name="doctor_id"
                       value="<?= escape($doctor['doctor_id']) ?>">

                <label>Full Name
                    <input type="text" name="full_name"
                           maxlength="100"
                           value="<?= escape($doctor['full_name']) ?>"
                           required>
                </label>

                <label>Specialisation
                    <input type="text" name="specialisation"
                           maxlength="100"
                           value="<?= escape($doctor['specialisation']) ?>"
                           required>
                </label>

                <button type="submit">Update Doctor</button>

            </form>

        </div>

    <?php endforeach; ?>

    <p>SmartClinic | Healthcare Appointment Management</p>

</div>

</body>
</html>