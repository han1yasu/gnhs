<?php
require_once __DIR__ . '/../includes/config.php';

$user = requireLogin();
$db = getDB();

$isCounselor = isAdminRole($user['role'] ?? '');
$archiveId = (int)($_GET['archive_id'] ?? 0);
$caseId = (int)($_GET['case_id'] ?? 0);

if ($isCounselor) {
    $counselorScope = "(c.assigned_to = ? OR c.assigned_to IS NULL)";
    if ($archiveId) {
        $whereClause = "c.id = ? AND {$counselorScope}";
        $params = [$user['id'], $archiveId, $user['id']];
    } elseif ($caseId) {
        $whereClause = "(c.id = ? OR c.status != 'resolved') AND c.deleted_at IS NULL AND {$counselorScope}";
        $params = [$user['id'], $caseId, $user['id']];
    } else {
        $whereClause = "c.status != 'resolved' AND c.deleted_at IS NULL AND {$counselorScope}";
        $params = [$user['id'], $user['id']];
    }
    
    $orderClause = $caseId ? "(c.id = $caseId) DESC, latest_message_time DESC, c.updated_at DESC" : "latest_message_time DESC, c.updated_at DESC";

    $sql = "SELECT c.id, c.case_number, c.subject, c.description, c.concern_type, c.priority, c.status, c.is_anonymous,
            c.evidence_files, c.witnesses, c.submitted_at, c.updated_at,
            CASE WHEN c.is_anonymous = 1 THEN 'Anonymous Student' ELSE CONCAT(u.first_name, ' ', u.last_name) END as student_name,
            CASE WHEN c.is_anonymous = 1 THEN NULL ELSE u.avatar_photo END as student_avatar,
            CASE WHEN c.is_anonymous = 1 THEN 'Confidential' ELSE u.grade_section END as grade_section,
            (SELECT message FROM case_messages WHERE case_id = c.id ORDER BY created_at DESC LIMIT 1) as latest_message,
            (SELECT created_at FROM case_messages WHERE case_id = c.id ORDER BY created_at DESC LIMIT 1) as latest_message_time,
            (SELECT COUNT(*) FROM case_messages WHERE case_id = c.id AND sender_id != ? AND is_read = 0) as unread_count
            FROM cases c
            LEFT JOIN users u ON c.student_id = u.id
            WHERE $whereClause
            ORDER BY $orderClause";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
} else {
    // For students
    if ($archiveId) {
        $whereClause = "c.id = ? AND c.student_id = ?";
        $params = [$user['id'], $archiveId, $user['id']];
    } elseif ($caseId) {
        $whereClause = "(c.id = ? OR c.status != 'resolved') AND c.student_id = ?";
        $params = [$user['id'], $caseId, $user['id']];
    } else {
        $whereClause = "c.status != 'resolved' AND c.student_id = ?";
        $params = [$user['id'], $user['id']];
    }
    
    $orderClause = $caseId ? "(c.id = $caseId) DESC, latest_message_time DESC, c.updated_at DESC" : "latest_message_time DESC, c.updated_at DESC";

    $sql = "SELECT c.id, c.case_number, c.subject, c.description, c.concern_type, c.priority, c.status, c.is_anonymous,
            c.evidence_files, c.witnesses, c.submitted_at, c.updated_at,
            COALESCE(CONCAT(cu.first_name, ' ', cu.last_name), 'Guidance Counselor') as counselor_name,
            cu.avatar_photo as counselor_avatar,
            'Counselor' as student_name,
            (SELECT message FROM case_messages WHERE case_id = c.id ORDER BY created_at DESC LIMIT 1) as latest_message,
            (SELECT created_at FROM case_messages WHERE case_id = c.id ORDER BY created_at DESC LIMIT 1) as latest_message_time,
            (SELECT COUNT(*) FROM case_messages WHERE case_id = c.id AND sender_id != ? AND is_read = 0) as unread_count
            FROM cases c
            LEFT JOIN users cu ON c.assigned_to = cu.id
            WHERE $whereClause
            ORDER BY $orderClause";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
}

$inbox = array_map(fn($row) => decryptRowFields($row, ['description']), $stmt->fetchAll(PDO::FETCH_ASSOC));

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
echo json_encode(['success' => true, 'inbox' => $inbox]);
