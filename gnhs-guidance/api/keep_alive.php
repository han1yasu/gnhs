<?php
require_once __DIR__ . '/../includes/config.php';
startSession();
header('Content-Type: application/json');

if (empty($_SESSION['user'])) {
    jsonOut(['success' => false, 'timeout' => true, 'message' => 'Session expired. Please log in again.'], 401);
}

$_SESSION['last_activity'] = time();
jsonOut(['success' => true, 'last_activity' => $_SESSION['last_activity'], 'expires_in' => 900]);
