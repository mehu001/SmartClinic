<?php

require_once __DIR__ . '/../config/database.php';

$result = $pdo->query("SELECT COUNT(*) FROM services");

$total = $result->fetchColumn();

echo "SmartClinic database connected successfully!";
echo "<br>";
echo "Total clinic services: " . $total;