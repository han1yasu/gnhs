<?php
require_once __DIR__ . '/../includes/config.php';
$user = requireLogin('admin');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$raw         = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$caseId      = (int)($raw['case_id'] ?? 0);
$counselorId = (int)($raw['counselor_id'] ?? 0);

if (!$caseId || !$counselorId) {
    jsonOut(['success' => false, 'message' => 'Case ID and Counselor ID are required.'], 400);
}

try {
    $db = getDB();
    ensureCapstoneSecurityTables($db);

    $cStmt = $db->prepare("SELECT id, case_number, assigned_to FROM cases WHERE id = ? AND deleted_at IS NULL LIMIT 1");
    $cStmt->execute([$caseId]);
    $case = $cStmt->fetch(PDO::FETCH_ASSOC);
    if (!$case) {
        jsonOut(['success' => false, 'message' => 'Case not found.'], 404);
    }

    $uStmt = $db->prepare("SELECT id, first_name, last_name, role FROM users WHERE id = ? AND role IN ('admin','super_admin') AND COALESCE(is_active,1)=1 LIMIT 1");
    $uStmt->execute([$counselorId]);
    $counselor = $uStmt->fetch(PDO::FETCH_ASSOC);
    if (!$counselor) {
        jsonOut(['success' => false, 'message' => 'Target counselor account not found or inactive.'], 404);
    }

    $db->prepare("UPDATE cases SET assigned_to = ?, updated_at = NOW() WHERE id = ?")->execute([$counselorId, $caseId]);
    $cName = trim($counselor['first_name'] . ' ' . $counselor['last_name']);

    logAuditEvent($db, $user, 'ASSIGN_COUNSELOR', 'case', $caseId, (string)$case['case_number'], "Assigned to {$cName} via Counselor Workload Balancer");

    $db->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'case_update', 0, NOW())")
       ->execute([$counselorId, "Case Assigned: {$case['case_number']}", "Case #{$case['case_number']} has been assigned to you via Counselor Workload Balancing."]);

    jsonOut(['success' => true, 'assigned_to' => $counselorId, 'counselor_name' => $cName, 'message' => "Case #{$case['case_number']} assigned to {$cName}."]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'message' => $e->getMessage()], 500);
}
