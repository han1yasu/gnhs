<?php
require_once __DIR__ . '/../includes/config.php';
$user = requireLogin('admin');
header('Content-Type: application/json');

try {
    $db = getDB();
    $counselors = getCounselorWorkloadList($db);
    jsonOut(['success' => true, 'counselors' => $counselors]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'message' => $e->getMessage()], 500);
}
