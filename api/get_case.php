<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/reach_analyzer.php';
startSession();
header('Content-Type: application/json; charset=utf-8');

$id = (int)($_GET['id'] ?? 0);
if (!$id) jsonOut(['success'=>false,'message'=>'Case ID required.']);

try {
    $db = getDB();
    ensureExternalReferralsTable($db);
    ensureCapstoneSecurityTables($db);
    $stmt = $db->prepare("SELECT c.*,
        CASE WHEN c.is_anonymous=1 THEN 'Anonymous Student' ELSE CONCAT(s.first_name,' ',s.last_name) END AS student_name,
        CASE WHEN c.is_anonymous=1 THEN '—' ELSE s.grade_section END AS grade_section,
        s.id_number,
        CONCAT(a.first_name,' ',a.last_name) AS assigned_counselor
        FROM cases c
        LEFT JOIN users s ON c.student_id=s.id
        LEFT JOIN users a ON c.assigned_to=a.id
        WHERE c.id=? AND c.deleted_at IS NULL");
    $stmt->execute([$id]);
    $case = $stmt->fetch();
    if (!$case) jsonOut(['success'=>false,'message'=>'Case not found.']);

    // Decrypt sensitive AES-256 encrypted fields transparently & ensure clean UTF-8
    $case = decryptRowFields($case, ['description', 'resolution', 'follow_up_msg', 'guidance_recommendations', 'reopen_reason']);
    foreach (['subject', 'description', 'ai_summary', 'resolution', 'follow_up_msg', 'guidance_recommendations', 'reopen_reason', 'student_name', 'grade_section', 'witnesses', 'reported_student_name', 'reported_student_grade'] as $utfField) {
        if (!empty($case[$utfField]) && is_string($case[$utfField])) {
            $case[$utfField] = normalizeUtf8String($case[$utfField]);
        }
    }
    $case['sentiment_flags_list'] = !empty($case['sentiment_flags']) ? (json_decode((string)$case['sentiment_flags'], true) ?: []) : [];

    // Action-Level Audit Trail (Item 6): record who viewed which case profile and when
    if (!empty($_SESSION['user'])) {
        logAuditEvent($db, $_SESSION['user'], 'VIEW_CASE_PROFILE', 'case', (int)$case['id'], (string)$case['case_number'], 'Viewed case profile (' . ($case['student_name'] ?: 'Student') . ')');
    }

    // Access control and privacy masking
    if (!empty($_SESSION['user'])) {
        $u = $_SESSION['user'];
        if ($u['role']==='student') {
            if ($case['student_id'] != $u['id']) {
                jsonOut(['success'=>false,'message'=>'Access denied.']);
            }
            $case['is_own_anonymous'] = !empty($case['is_anonymous']);
        } else if ($u['role']==='teacher') {
            jsonOut(['success'=>false,'message'=>'Access denied. Detailed case records are confidential between the student and guidance staff.'], 403);
        } else if (isAdminRole($u['role'] ?? '')) {
            if (!empty($case['is_anonymous'])) {
                $case['student_name'] = 'Anonymous Student';
                $case['grade_section'] = 'Confidential';
                $case['id_number'] = 'Confidential';
            }
        }
    }

    // Notes
    $visFilter = empty($_SESSION['user']) || $_SESSION['user']['role']==='student' ? 'AND cn.is_visible_to_student=1' : '';
    $nStmt = $db->prepare("SELECT cn.*,CONCAT(u.first_name,' ',u.last_name) AS author_name, u.role AS author_role
        FROM case_notes cn JOIN users u ON cn.author_id=u.id
        WHERE cn.case_id=? AND cn.deleted_at IS NULL $visFilter ORDER BY cn.created_at ASC");
    $nStmt->execute([$id]);
    $notes = array_map(fn($n) => decryptRowFields($n, ['content']), $nStmt->fetchAll());

    // Session (active or most recent completed session for archived recommendations)
    $sStmt = $db->prepare("SELECT * FROM counseling_sessions WHERE case_id=? AND deleted_at IS NULL ORDER BY (status IN ('in_progress','scheduled','ongoing')) DESC, session_date DESC, id DESC LIMIT 1");
    $sStmt->execute([$id]);
    $session = $sStmt->fetch();
    if ($session) {
        $session = decryptRowFields($session, ['notes', 'recommendations']);
    }
    if (empty(trim((string)($case['guidance_recommendations'] ?? ''))) && $session && !empty(trim((string)($session['recommendations'] ?? '')))) {
        $case['guidance_recommendations'] = $session['recommendations'];
    }
    if ($session && !in_array($session['status'] ?? '', ['scheduled', 'in_progress', 'ongoing'], true)) {
        $session = false;
    }

    $extStmt = $db->prepare("SELECT * FROM external_referrals WHERE source_type='case' AND source_id=? LIMIT 1");
    $extStmt->execute([$id]);
    $externalReferral = $extStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($externalReferral) {
        $externalReferral = decryptRowFields($externalReferral, ['referral_reason', 'guidance_remarks', 'followup_notes', 'outcome']);
    }

    $recMeta = deriveRecommendedActions($case, 'case', $externalReferral);
    $case['recommended_actions_text'] = $recMeta['text'];
    $case['reach_label'] = $recMeta['reach_label'];

    // Fetch counselor / officer who resolved or last actioned the case for PDF/Print proof signatures
    $case['resolved_by_name'] = $case['assigned_counselor'] ?: null;
    $case['resolved_by_role'] = $case['assigned_counselor'] ? 'Guidance Counselor' : null;
    try {
        $audStmt = $db->prepare("SELECT user_name AS actor_name, user_role AS actor_role, created_at FROM audit_logs WHERE target_type='case' AND target_id=? AND action IN ('RESOLVE_CASE','RESOLVE_COUNSELING_SESSION','UPDATE_CASE_STATUS') ORDER BY id DESC LIMIT 1");
        $audStmt->execute([$id]);
        $audRow = $audStmt->fetch(PDO::FETCH_ASSOC);
        if ($audRow && !empty($audRow['actor_name'])) {
            $case['resolved_by_name'] = $audRow['actor_name'];
            $roleMap = ['super_admin' => 'School Administrator / Principal', 'admin' => 'Guidance Counselor', 'teacher' => 'Teacher'];
            $case['resolved_by_role'] = $roleMap[$audRow['actor_role'] ?? ''] ?? 'Guidance Counselor';
        }
    } catch (Exception $e) {}

    jsonOut(['success'=>true,'case'=>$case,'notes'=>$notes,'session'=>$session,'external_referral'=>$externalReferral]);
} catch (Exception $e) {
    jsonOut(['success'=>false,'message'=>$e->getMessage()],500);
}



