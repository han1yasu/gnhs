<?php
require_once __DIR__ . '/../includes/config.php';
$user = requireLogin();
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$threadType = trim($_GET['thread_type'] ?? 'referral');
$refId = (int)($_GET['thread_id'] ?? $_GET['referral_id'] ?? 0);
if (!$refId) {
    jsonOut(['success' => false, 'message' => 'Invalid thread ID'], 400);
}

try {
    $db = getDB();
    ensureTeacherDirectChatTables($db);

    if ($threadType === 'direct') {
        $stmt = $db->prepare("SELECT td.*, td.created_at as submitted_at,
            CONCAT(t.first_name, ' ', t.last_name) as teacher_name,
            t.avatar_photo as teacher_avatar,
            t.email as teacher_email
            FROM teacher_direct_threads td
            LEFT JOIN users t ON td.teacher_id = t.id
            WHERE td.id = ? LIMIT 1");
        $stmt->execute([$refId]);
        $thread = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$thread) {
            jsonOut(['success' => false, 'message' => 'Conversation not found'], 404);
        }
        if ($user['role'] === 'teacher' && (int)$thread['teacher_id'] !== (int)$user['id']) {
            jsonOut(['success' => false, 'message' => 'Unauthorized'], 403);
        }
        if ($user['role'] !== 'teacher' && !isAdminRole($user['role'] ?? '')) {
            jsonOut(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $db->prepare("UPDATE teacher_direct_messages SET is_read = 1, read_at = COALESCE(read_at, NOW()) WHERE thread_id = ? AND user_id != ? AND (is_read = 0 OR is_read IS NULL)")
           ->execute([$refId, $user['id']]);

        $msgStmt = $db->prepare("
            SELECT m.id, m.message, m.created_at, m.is_read, m.read_at, u.first_name, u.last_name, u.role, u.avatar_photo, u.avatar_initials, m.user_id
            FROM teacher_direct_messages m
            JOIN users u ON m.user_id = u.id
            WHERE m.thread_id = ?
            ORDER BY m.created_at ASC
        ");
        $msgStmt->execute([$refId]);
        $messages = $msgStmt->fetchAll(PDO::FETCH_ASSOC);

        $thread['id'] = (int)$thread['id'];
        $thread['case_id'] = (int)$thread['case_id'];
        $thread['thread_type'] = 'direct';
        $thread['thread_key'] = 'direct_' . $thread['id'];
        $thread['status'] = 'ongoing';
        $thread['concern_type'] = 'Direct Conversation';
        $thread['ref_number'] = $thread['case_number'] ?: ('C-' . $thread['case_id']);

        jsonOut([
            'success' => true,
            'messages' => $messages,
            'referral_info' => $thread,
            'current_user_id' => $user['id']
        ]);
    }
    
    // Check if user has access to this referral
    $stmt = $db->prepare("SELECT r.*, 
        CONCAT(t.first_name, ' ', t.last_name) as teacher_name, 
        t.avatar_photo as teacher_avatar,
        t.email as teacher_email
        FROM referrals r
        LEFT JOIN users t ON r.teacher_id = t.id
        WHERE r.id = ?");
    $stmt->execute([$refId]);
    $referral = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$referral) {
        jsonOut(['success' => false, 'message' => 'Referral not found'], 404);
    }
    
    // If teacher, they can only view their own referrals. Admin can view all.
    if ($user['role'] === 'teacher' && $referral['teacher_id'] != $user['id']) {
        jsonOut(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    // Mark messages from others as read and record seen timestamp
    $updateStmt = $db->prepare("UPDATE referral_messages SET is_read = 1, read_at = COALESCE(read_at, NOW()) WHERE referral_id = ? AND user_id != ? AND (is_read = 0 OR is_read IS NULL)");
    $updateStmt->execute([$refId, $user['id']]);

    $stmt = $db->prepare("
        SELECT m.id, m.message, m.created_at, m.is_read, m.read_at, u.first_name, u.last_name, u.role, u.avatar_photo, u.avatar_initials, m.user_id 
        FROM referral_messages m 
        JOIN users u ON m.user_id = u.id 
        WHERE m.referral_id = ? 
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$refId]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    jsonOut([
        'success' => true, 
        'messages' => $messages, 
        'referral_info' => $referral,
        'current_user_id' => $user['id']
    ]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
