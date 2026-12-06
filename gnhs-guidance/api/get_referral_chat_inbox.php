<?php
require_once __DIR__ . '/../includes/config.php';

$user = requireLogin();
$db = getDB();
ensureTeacherDirectChatTables($db);

$isCounselor = isAdminRole($user['role'] ?? '');
$isTeacher = ($user['role'] === 'teacher');
$archiveId = (int)($_GET['archive_id'] ?? 0);
$refId = (int)($_GET['ref_id'] ?? 0);
$caseId = (int)($_GET['case_id'] ?? 0);
$threadId = (int)($_GET['thread_id'] ?? 0);

if (!$isCounselor && !$isTeacher) {
    jsonOut(['success' => false, 'message' => 'Unauthorized'], 403);
}

$targetThreadKey = '';

// If opened from a specific case, find or create a normal Counselor-Teacher conversation (not a formal referral)
if ($isCounselor && $caseId > 0 && !$refId && !$threadId) {
    $cStmt = $db->prepare("SELECT c.*, CONCAT(s.first_name, ' ', s.last_name) AS full_student_name, s.grade_section AS student_grade_sec FROM cases c LEFT JOIN users s ON c.student_id = s.id WHERE c.id = ? LIMIT 1");
    $cStmt->execute([$caseId]);
    $caseData = $cStmt->fetch(PDO::FETCH_ASSOC);
    if (!$caseData) {
        jsonOut(['success' => false, 'message' => 'Case not found.'], 404);
    }
    if (!empty($caseData['is_anonymous'])) {
        jsonOut(['success' => false, 'message' => 'Student is anonymous, advisory teacher cannot be determined.']);
    }

    $isPeer = !empty($caseData['is_peer_report']) && !empty($caseData['reported_student_name']);
    $stName = trim((string)($isPeer ? $caseData['reported_student_name'] : ($caseData['full_student_name'] ?? 'Student')));
    $sec = trim((string)($isPeer ? ($caseData['reported_student_grade'] ?? '') : ($caseData['student_grade_sec'] ?? '')));

    $tdCheck = $db->prepare("SELECT id FROM teacher_direct_threads WHERE case_id = ? LIMIT 1");
    $tdCheck->execute([$caseId]);
    $existingThread = $tdCheck->fetch(PDO::FETCH_ASSOC);

    if ($existingThread) {
        $threadId = (int)$existingThread['id'];
    } else {
        $teacher = null;
        if ($sec !== '') {
            $normSec = trim((string)preg_replace('/\s+/', ' ', str_replace(['–', '—'], '-', $sec)));
            $tStmt = $db->prepare("SELECT id FROM users WHERE role = 'teacher' AND COALESCE(is_active, 1) = 1 AND REPLACE(REPLACE(LOWER(TRIM(COALESCE(advisory_class, ''))), '–', '-'), '—', '-') = LOWER(?) LIMIT 1");
            $tStmt->execute([$normSec]);
            $teacher = $tStmt->fetch(PDO::FETCH_ASSOC);
        }
        if (!$teacher) {
            $tStmt2 = $db->query("SELECT id FROM users WHERE role = 'teacher' AND COALESCE(is_active, 1) = 1 ORDER BY id ASC LIMIT 1");
            $teacher = $tStmt2->fetch(PDO::FETCH_ASSOC);
        }
        if (!$teacher) {
            $tStmt3 = $db->query("SELECT id FROM users WHERE role = 'teacher' ORDER BY id ASC LIMIT 1");
            $teacher = $tStmt3->fetch(PDO::FETCH_ASSOC);
        }
        if (!$teacher) {
            jsonOut(['success' => false, 'message' => 'No teacher accounts are available in the system.']);
        }

        $ins = $db->prepare("INSERT INTO teacher_direct_threads (case_id, counselor_id, teacher_id, student_id, student_name, grade_section, case_number, subject) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([
            $caseId,
            (int)$user['id'],
            (int)$teacher['id'],
            !empty($caseData['student_id']) ? (int)$caseData['student_id'] : null,
            $stName ?: 'Student',
            $sec ?: null,
            (string)($caseData['case_number'] ?? ('C-' . $caseId)),
            (string)($caseData['subject'] ?? ''),
        ]);
        $threadId = (int)$db->lastInsertId();
    }
    $targetThreadKey = 'direct_' . $threadId;
} elseif ($threadId > 0) {
    $targetThreadKey = 'direct_' . $threadId;
} elseif ($refId > 0) {
    $targetThreadKey = 'ref_' . $refId;
}

// 1. Query formal referrals
if ($isCounselor) {
    if ($archiveId) {
        $whereClause = "r.id = ?";
        $params = [$user['id'], $archiveId];
    } elseif ($refId) {
        $whereClause = "(r.id = ? OR r.status NOT IN ('resolved', 'closed')) AND r.deleted_at IS NULL";
        $params = [$user['id'], $refId];
    } else {
        $whereClause = "r.status NOT IN ('resolved', 'closed') AND r.deleted_at IS NULL";
        $params = [$user['id']];
    }

    $sql = "SELECT r.id, r.ref_number, r.student_name, r.grade_section, r.concern_type, r.urgency, r.status,
            r.observations, r.submitted_at,
            CONCAT(t.first_name, ' ', t.last_name) as teacher_name,
            t.avatar_photo as teacher_avatar,
            t.email as teacher_email,
            (SELECT message FROM referral_messages WHERE referral_id = r.id ORDER BY created_at DESC LIMIT 1) as latest_message,
            (SELECT created_at FROM referral_messages WHERE referral_id = r.id ORDER BY created_at DESC LIMIT 1) as latest_message_time,
            (SELECT COUNT(*) FROM referral_messages WHERE referral_id = r.id AND user_id != ? AND is_read = 0) as unread_count
            FROM referrals r
            LEFT JOIN users t ON r.teacher_id = t.id
            WHERE $whereClause";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
} else {
    if ($archiveId) {
        $whereClause = "r.id = ? AND r.teacher_id = ?";
        $params = [$user['id'], $archiveId, $user['id']];
    } elseif ($refId) {
        $whereClause = "(r.id = ? OR r.status NOT IN ('resolved', 'closed')) AND r.teacher_id = ? AND r.deleted_at IS NULL";
        $params = [$user['id'], $refId, $user['id']];
    } else {
        $whereClause = "r.status NOT IN ('resolved', 'closed') AND r.teacher_id = ? AND r.deleted_at IS NULL";
        $params = [$user['id'], $user['id']];
    }

    $sql = "SELECT r.id, r.ref_number, r.student_name, r.grade_section, r.concern_type, r.urgency, r.status,
            r.observations, r.submitted_at,
            'Guidance Counselor' as counselor_name,
            CONCAT(t.first_name, ' ', t.last_name) as teacher_name,
            t.avatar_photo as teacher_avatar,
            (SELECT message FROM referral_messages WHERE referral_id = r.id ORDER BY created_at DESC LIMIT 1) as latest_message,
            (SELECT created_at FROM referral_messages WHERE referral_id = r.id ORDER BY created_at DESC LIMIT 1) as latest_message_time,
            (SELECT COUNT(*) FROM referral_messages WHERE referral_id = r.id AND user_id != ? AND is_read = 0) as unread_count
            FROM referrals r
            LEFT JOIN users t ON r.teacher_id = t.id
            WHERE $whereClause";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
}

$refRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($refRows as &$rr) {
    $rr['id'] = (int)$rr['id'];
    $rr['thread_type'] = 'referral';
    $rr['thread_key'] = 'ref_' . $rr['id'];
}
unset($rr);

// 2. Query direct counselor-teacher case conversations (normal conversations)
$directRows = [];
if (!$archiveId) {
    if ($isCounselor) {
        $tdSql = "SELECT td.id, td.case_id, td.case_number, td.student_id, td.student_name, td.grade_section,
                  td.subject, td.created_at as submitted_at, td.updated_at, td.teacher_id,
                  CONCAT(t.first_name, ' ', t.last_name) as teacher_name,
                  t.avatar_photo as teacher_avatar,
                  t.email as teacher_email,
                  (SELECT message FROM teacher_direct_messages WHERE thread_id = td.id ORDER BY created_at DESC LIMIT 1) as latest_message,
                  (SELECT created_at FROM teacher_direct_messages WHERE thread_id = td.id ORDER BY created_at DESC LIMIT 1) as latest_message_time,
                  (SELECT COUNT(*) FROM teacher_direct_messages WHERE thread_id = td.id AND user_id != ? AND is_read = 0) as unread_count
                  FROM teacher_direct_threads td
                  LEFT JOIN users t ON td.teacher_id = t.id";
        $tdStmt = $db->prepare($tdSql);
        $tdStmt->execute([$user['id']]);
    } else {
        $tdSql = "SELECT td.id, td.case_id, td.case_number, td.student_id, td.student_name, td.grade_section,
                  td.subject, td.created_at as submitted_at, td.updated_at, td.teacher_id,
                  'Guidance Counselor' as counselor_name,
                  CONCAT(t.first_name, ' ', t.last_name) as teacher_name,
                  t.avatar_photo as teacher_avatar,
                  (SELECT message FROM teacher_direct_messages WHERE thread_id = td.id ORDER BY created_at DESC LIMIT 1) as latest_message,
                  (SELECT created_at FROM teacher_direct_messages WHERE thread_id = td.id ORDER BY created_at DESC LIMIT 1) as latest_message_time,
                  (SELECT COUNT(*) FROM teacher_direct_messages WHERE thread_id = td.id AND user_id != ? AND is_read = 0) as unread_count
                  FROM teacher_direct_threads td
                  LEFT JOIN users t ON td.teacher_id = t.id
                  WHERE td.teacher_id = ?";
        $tdStmt = $db->prepare($tdSql);
        $tdStmt->execute([$user['id'], $user['id']]);
    }

    $directRows = $tdStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($directRows as &$dr) {
        $dr['id'] = (int)$dr['id'];
        $dr['case_id'] = (int)$dr['case_id'];
        $dr['thread_type'] = 'direct';
        $dr['thread_key'] = 'direct_' . $dr['id'];
        $dr['status'] = 'ongoing';
        $dr['concern_type'] = 'Direct Conversation';
        $dr['urgency'] = 'normal';
        $dr['ref_number'] = $dr['case_number'] ?: ('C-' . $dr['case_id']);
    }
    unset($dr);
}

$inbox = array_merge($directRows, $refRows);
usort($inbox, function ($a, $b) use ($targetThreadKey) {
    if ($targetThreadKey !== '') {
        if ($a['thread_key'] === $targetThreadKey && $b['thread_key'] !== $targetThreadKey) return -1;
        if ($b['thread_key'] === $targetThreadKey && $a['thread_key'] !== $targetThreadKey) return 1;
    }
    $ta = strtotime((string)($a['latest_message_time'] ?: ($a['updated_at'] ?? $a['submitted_at'] ?? '1970-01-01')));
    $tb = strtotime((string)($b['latest_message_time'] ?: ($b['updated_at'] ?? $b['submitted_at'] ?? '1970-01-01')));
    return $tb <=> $ta;
});

jsonOut(['success' => true, 'inbox' => $inbox, 'target_thread_key' => $targetThreadKey]);
