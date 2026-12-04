<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin() {

    if (empty($_SESSION['user_id'])) {
        header("Location: /SmartClinic/services/login.php");
        exit;
    }
}

function requireRole($role) {

    requireLogin();

    if (($_SESSION['role'] ?? '') !== $role) {
        http_response_code(403);
        exit("Access denied.");
    }
}