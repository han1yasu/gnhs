<?php
require_once __DIR__ . '/../includes/config.php';
$user = requireLogin();
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$caseId = (int)($_GET['case_id'] ?? 0);

if (!$caseId) {
    jsonOut(['success'=>false,'message'=>'Case ID required.']);
}

try {
    $db = getDB();

    // Verify access to the case
    if ($user['role'] === 'student') {
        $stmt = $db->prepare("SELECT id FROM cases WHERE id=? AND student_id=?");
        $stmt->execute([$caseId, $user['id']]);
        if (!$stmt->fetch()) jsonOut(['success'=>false,'message'=>'Access denied.'], 403);
    } else if (!isAdminRole($user['role'] ?? '')) {
        jsonOut(['success'=>false,'message'=>'Access denied.'], 403);
    }

    // Check case details and enforce confidential 1-on-1 counselor assignment boundary
    $caseStmt = $db->prepare("SELECT c.*, 
        CASE WHEN c.is_anonymous = 1 THEN 'Anonymous Student' ELSE CONCAT(su.first_name, ' ', su.last_name) END as student_name,
        CASE WHEN c.is_anonymous = 1 THEN NULL ELSE su.avatar_photo END as student_avatar,
        CASE WHEN c.is_anonymous = 1 THEN 'Confidential' ELSE su.grade_section END as grade_section,
        COALESCE(CONCAT(cu.first_name, ' ', cu.last_name), 'Guidance Counselor') as counselor_name,
        cu.avatar_photo as counselor_avatar
        FROM cases c
        LEFT JOIN users su ON c.student_id = su.id
        LEFT JOIN users cu ON c.assigned_to = cu.id
        WHERE c.id = ?");
    $caseStmt->execute([$caseId]);
    $caseInfo = $caseStmt->fetch(PDO::FETCH_ASSOC);
    if (!$caseInfo) {
        jsonOut(['success'=>false,'message'=>'Case not found.'], 404);
    }
    if (isAdminRole($user['role'] ?? '') && !empty($caseInfo['assigned_to']) && (int)$caseInfo['assigned_to'] !== (int)$user['id']) {
        jsonOut(['success'=>false,'message'=>'Confidentiality restriction: This private 1-on-1 case chat is strictly assigned to another guidance counselor.'], 403);
    }
    $isCaseAnon = !empty($caseInfo['is_anonymous']);
    if ($isCaseAnon && isAdminRole($user['role'] ?? '')) {
        $caseInfo['student_id'] = null;
        $caseInfo['student_name'] = 'Anonymous Student';
        $caseInfo['student_avatar'] = null;
        $caseInfo['grade_section'] = 'Confidential';
    }

    // Mark messages from others as read and record seen timestamp
    $db->prepare("UPDATE case_messages SET is_read=1, read_at=COALESCE(read_at, NOW()) WHERE case_id=? AND sender_id != ? AND (is_read=0 OR is_read IS NULL)")
       ->execute([$caseId, $user['id']]);

    // Get messages with is_read and read_at tracking for seen indicator
    $stmt = $db->prepare("
        SELECT m.id, m.sender_id, m.message, m.created_at, m.is_read, m.read_at,
               CONCAT(u.first_name, ' ', u.last_name) as sender_name, 
               u.role as sender_role,
               u.avatar_photo as sender_avatar
        FROM case_messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.case_id = ?
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$caseId]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If viewer is counselor and case is anonymous, mask student sender name and avatar
    if ($isCaseAnon && isAdminRole($user['role'] ?? '')) {
        foreach ($messages as &$m) {
            if ($m['sender_role'] === 'student') {
                $m['sender_name'] = 'Anonymous Student';
                $m['sender_avatar'] = null;
            }
        }
        unset($m);
    }

    jsonOut([
        'success' => true,
        'messages' => $messages,
        'case_info' => $caseInfo,
        'current_user_id' => $user['id'],
        'is_anonymous' => $isCaseAnon
    ]);
} catch (Exception $e) {
    jsonOut(['success'=>false,'message'=>$e->getMessage()], 500);
}
