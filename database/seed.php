<?php

// Allow execution from terminal only
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Access denied.");
}

require_once __DIR__ . '/../config/database.php';

$accounts = [
    [
        "Dr. James Wilson",
        "james@example.com",
        "doctor",
        "General Medicine"
    ],
    [
        "Dr. Sarah Ahmed",
        "sarah@example.com",
        "doctor",
        "Dentistry"
    ],
    [
        "Dr. Emily Brown",
        "emily@example.com",
        "doctor",
        "Dermatology"
    ],
    [
        "SmartClinic Admin",
        "admin@example.com",
        "admin",
        null
    ]
];

try {
    $pdo->beginTransaction();

    foreach ($accounts as $account) {

        $password = bin2hex(random_bytes(12));

        $hash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $stmt = $pdo->prepare(
            "INSERT INTO users
            (full_name, email, password_hash, role)
            VALUES (?, ?, ?, ?)"
        );

        $stmt->execute([
            $account[0],
            $account[1],
            $hash,
            $account[2]
        ]);

        $userId = $pdo->lastInsertId();

        if ($account[2] === "doctor") {

            $stmt = $pdo->prepare(
                "INSERT INTO doctors
                (user_id, specialisation)
                VALUES (?, ?)"
            );

            $stmt->execute([
                $userId,
                $account[3]
            ]);
        }

        echo $account[1] . PHP_EOL;
        echo "Password: " . $password . PHP_EOL;
        echo PHP_EOL;
    }

    $pdo->commit();

    echo "Sample accounts created successfully!";

} catch (PDOException $e) {

    $pdo->rollBack();

    echo "Account creation failed.";
}