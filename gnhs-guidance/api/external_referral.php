<?php
require_once __DIR__ . '/../includes/config.php';
$user = requireLogin('admin');
header('Content-Type: application/json');

try {
    $db = getDB();
    ensureExternalReferralsTable($db);
    ensureReferralNotesTable($db);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $sourceType = trim($_GET['source_type'] ?? '');
        $sourceId   = (int)($_GET['source_id'] ?? 0);
        if ($sourceType && $sourceId) {
            $stmt = $db->prepare("SELECT er.*, CONCAT(u.first_name, ' ', u.last_name) AS officer_name
                FROM external_referrals er
                LEFT JOIN users u ON er.created_by = u.id
                WHERE er.source_type = ? AND er.source_id = ? LIMIT 1");
            $stmt->execute([$sourceType, $sourceId]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);
            jsonOut(['success' => true, 'external_referral' => $record ?: null]);
        }

        $rows = $db->query("SELECT er.*, CONCAT(u.first_name, ' ', u.last_name) AS officer_name
            FROM external_referrals er
            LEFT JOIN users u ON er.created_by = u.id
            ORDER BY er.referral_date DESC, er.id DESC")->fetchAll(PDO::FETCH_ASSOC);
        jsonOut(['success' => true, 'external_referrals' => $rows]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonOut(['success' => false, 'message' => 'Method not allowed.'], 405);
    }

    $raw    = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $action = trim($raw['action'] ?? 'save_referral');
    $officerName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: 'Guidance Officer';

    if ($action === 'evaluate_within') {
        $sourceType = trim($raw['source_type'] ?? '');
        $sourceId   = (int)($raw['source_id'] ?? 0);
        $remarks    = trim($raw['guidance_remarks'] ?? '');

        if (!in_array($sourceType, ['case', 'referral'], true) || !$sourceId) {
            jsonOut(['success' => false, 'message' => 'Invalid source_type or source_id.'], 400);
        }

        if ($sourceType === 'case') {
            $db->prepare("UPDATE cases SET guidance_scope = 'within_reach', updated_at = NOW() WHERE id = ?")->execute([$sourceId]);
            $noteTxt = "Reach Evaluation (4A — Handle Within Guidance Scope) by {$officerName}." . ($remarks ? "\nRemarks: {$remarks}" : '');
            $db->prepare("INSERT INTO case_notes (case_id, author_id, note_type, content, is_visible_to_student, created_at) VALUES (?, ?, 'reach_eval', ?, 0, NOW())")
               ->execute([$sourceId, $user['id'], encryptSensitive($noteTxt)]);
        } else {
            $db->prepare("UPDATE referrals SET guidance_scope = 'within_reach' WHERE id = ?")->execute([$sourceId]);
            $noteTxt = "Reach Evaluation (4A — Handle Within Guidance Scope) by {$officerName}." . ($remarks ? "\nRemarks: {$remarks}" : '');
            $db->prepare("INSERT INTO referral_notes (referral_id, author_id, note_type, content, is_visible_to_student, created_at) VALUES (?, ?, 'reach_eval', ?, 0, NOW())")
               ->execute([$sourceId, $user['id'], encryptSensitive($noteTxt)]);
        }

        // Clean up any stale external referral row only if none was completed yet
        $db->prepare("DELETE FROM external_referrals WHERE source_type = ? AND source_id = ? AND status = 'referred'")->execute([$sourceType, $sourceId]);
        logAuditEvent($db, $user, 'EVALUATE_REACH_WITHIN', $sourceType, $sourceId, '', 'Evaluated as Within Guidance Reach (4A).');

        jsonOut(['success' => true, 'reach' => 'within_reach', 'message' => 'Marked as Within Guidance Reach (4A — Handle Case Internally).']);
    }

    if ($action === 'update_outcome') {
        $extId        = (int)($raw['id'] ?? 0);
        $status       = trim($raw['status'] ?? 'in_coordination');
        $followup     = trim($raw['followup_notes'] ?? '');
        $outcome      = trim($raw['outcome'] ?? '');
        $remarks      = trim($raw['guidance_remarks'] ?? '');

        if (!$extId) {
            jsonOut(['success' => false, 'message' => 'External referral ID required.'], 400);
        }
        if (!in_array($status, ['referred', 'in_coordination', 'completed'], true)) {
            jsonOut(['success' => false, 'message' => 'Invalid referral status.'], 400);
        }
        if ($status === 'completed' && $outcome === '') {
            jsonOut(['success' => false, 'message' => 'Please document the final outcome when marking the referral Completed.'], 400);
        }

        $chk = $db->prepare("SELECT * FROM external_referrals WHERE id = ? LIMIT 1");
        $chk->execute([$extId]);
        $existing = $chk->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            jsonOut(['success' => false, 'message' => 'External referral record not found.'], 404);
        }

        $db->prepare("UPDATE external_referrals
            SET status = ?, followup_notes = ?, outcome = ?, guidance_remarks = COALESCE(NULLIF(?, ''), guidance_remarks), updated_by = ?, updated_at = NOW()
            WHERE id = ?")
           ->execute([$status, $followup ?: null, $outcome ?: null, $remarks, $user['id'], $extId]);

        $statusLabel = ['referred' => 'Referred', 'in_coordination' => 'In Coordination', 'completed' => 'Completed'][$status] ?? ucfirst($status);
        $logText = "External Referral ({$existing['destination']}) updated to {$statusLabel} by {$officerName}.";
        if ($followup) $logText .= "\n• Follow-up Notes: {$followup}";
        if ($outcome)  $logText .= "\n• Documented Outcome: {$outcome}";

        if ($existing['source_type'] === 'case') {
            $db->prepare("INSERT INTO case_notes (case_id, author_id, note_type, content, is_visible_to_student, created_at) VALUES (?, ?, 'external_outcome', ?, 0, NOW())")
               ->execute([(int)$existing['source_id'], $user['id'], encryptSensitive($logText)]);
        } else {
            $db->prepare("INSERT INTO referral_notes (referral_id, author_id, note_type, content, is_visible_to_student, created_at) VALUES (?, ?, 'external_outcome', ?, 0, NOW())")
               ->execute([(int)$existing['source_id'], $user['id'], encryptSensitive($logText)]);
        }
        logAuditEvent($db, $user, 'UPDATE_EXTERNAL_OUTCOME', (string)$existing['source_type'], (int)$existing['source_id'], (string)$existing['reference_number'], "Status: {$statusLabel}");

        jsonOut(['success' => true, 'message' => 'Follow-up notes and outcome saved!']);
    }

    // Default action: save_referral (4B — Outside Guidance Reach / Refer Externally)
    $sourceType    = trim($raw['source_type'] ?? '');
    $sourceId      = (int)($raw['source_id'] ?? 0);
    $reason        = trim($raw['referral_reason'] ?? '');
    $destination   = trim($raw['destination'] ?? '');
    $recipientName = trim($raw['recipient_name'] ?? '');
    $refDate       = trim($raw['referral_date'] ?? date('Y-m-d'));
    $remarks       = trim($raw['guidance_remarks'] ?? '');
    $status        = trim($raw['status'] ?? 'referred');
    $followupNotes = trim($raw['followup_notes'] ?? '');
    $outcome       = trim($raw['outcome'] ?? '');
    $aiAnalysis    = trim($raw['ai_analysis'] ?? '');

    if (!in_array($sourceType, ['case', 'referral'], true) || !$sourceId) {
        jsonOut(['success' => false, 'message' => 'Valid source_type and source_id are required.'], 400);
    }
    if (!$reason || !$destination || !$refDate) {
        jsonOut(['success' => false, 'message' => 'Referral reason, destination/authorized recipient, and date of referral are required.'], 400);
    }
    if (!in_array($status, ['referred', 'in_coordination', 'completed'], true)) {
        $status = 'referred';
    }

    if ($sourceType === 'case') {
        $s = $db->prepare("SELECT c.id, c.case_number AS ref_num, c.student_id, c.is_anonymous,
            CASE WHEN c.is_anonymous = 1 THEN 'Anonymous Student' ELSE CONCAT(u.first_name, ' ', u.last_name) END AS student_name,
            CASE WHEN c.is_anonymous = 1 THEN 'Confidential' ELSE u.grade_section END AS grade_section
            FROM cases c LEFT JOIN users u ON c.student_id = u.id WHERE c.id = ? LIMIT 1");
        $s->execute([$sourceId]);
        $srcRow = $s->fetch(PDO::FETCH_ASSOC);
    } else {
        $s = $db->prepare("SELECT r.id, r.ref_number AS ref_num, r.student_id, r.teacher_id, r.student_name, r.grade_section, 0 AS is_anonymous
            FROM referrals r WHERE r.id = ? LIMIT 1");
        $s->execute([$sourceId]);
        $srcRow = $s->fetch(PDO::FETCH_ASSOC);
    }

    if (!$srcRow) {
        jsonOut(['success' => false, 'message' => ucfirst($sourceType) . ' not found.'], 404);
    }

    $upsert = $db->prepare("INSERT INTO external_referrals
        (source_type, source_id, reference_number, student_id, student_name, grade_section, reach_decision, referral_reason, destination, recipient_name, referral_date, guidance_remarks, status, followup_notes, outcome, ai_analysis, created_by, updated_by)
        VALUES (?, ?, ?, ?, ?, ?, 'outside_reach', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
        referral_reason = VALUES(referral_reason),
        destination = VALUES(destination),
        recipient_name = VALUES(recipient_name),
        referral_date = VALUES(referral_date),
        guidance_remarks = VALUES(guidance_remarks),
        status = VALUES(status),
        followup_notes = VALUES(followup_notes),
        outcome = VALUES(outcome),
        ai_analysis = COALESCE(NULLIF(VALUES(ai_analysis), ''), ai_analysis),
        updated_by = VALUES(updated_by),
        updated_at = NOW()");

    $upsert->execute([
        $sourceType,
        $sourceId,
        $srcRow['ref_num'],
        $srcRow['student_id'] ?: null,
        $srcRow['student_name'] ?: 'Student',
        $srcRow['grade_section'] ?: null,
        $reason,
        $destination,
        $recipientName ?: null,
        $refDate,
        $remarks ?: null,
        $status,
        $followupNotes ?: null,
        $outcome ?: null,
        $aiAnalysis ?: null,
        $user['id'],
        $user['id'],
    ]);

    if ($sourceType === 'case') {
        $db->prepare("UPDATE cases SET guidance_scope = 'outside_reach', status = IF(status='pending', 'ongoing', status), updated_at = NOW() WHERE id = ?")
           ->execute([$sourceId]);
        $noteContent = "Case Evaluated Outside Guidance Reach & Externally Referred (4B) by {$officerName}.\n• Destination: {$destination}"
            . ($recipientName ? " ({$recipientName})" : '')
            . "\n• Date of Referral: {$refDate}\n• Reason: {$reason}"
            . ($remarks ? "\n• Guidance Remarks: {$remarks}" : '')
            . ($followupNotes ? "\n• Follow-up Notes: {$followupNotes}" : '')
            . ($outcome ? "\n• Outcome: {$outcome}" : '');
        $db->prepare("INSERT INTO case_notes (case_id, author_id, note_type, content, is_visible_to_student, created_at) VALUES (?, ?, 'external_referral', ?, 0, NOW())")
           ->execute([$sourceId, $user['id'], encryptSensitive($noteContent)]);

        logAuditEvent($db, $user, 'EXTERNAL_REFERRAL', 'case', $sourceId, (string)$srcRow['ref_num'], "Referred externally to {$destination}");

        if (!empty($srcRow['student_id'])) {
            $nMsg = "Your case #{$srcRow['ref_num']} has been endorsed to {$destination} ({$refDate}) for specialized support.\n\nRemarks: " . ($remarks ?: $reason);
            $db->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'external_referral', 0, NOW())")
               ->execute([(int)$srcRow['student_id'], "Case #{$srcRow['ref_num']} Referred for Specialized Support", $nMsg]);
        }
    } else {
        $db->prepare("UPDATE referrals SET guidance_scope = 'outside_reach', status = IF(status='pending', 'ongoing', status) WHERE id = ?")
           ->execute([$sourceId]);
        $noteContent = "Teacher Referral Evaluated Outside Guidance Reach & Externally Referred (4B) by {$officerName}.\n• Destination: {$destination}"
            . ($recipientName ? " ({$recipientName})" : '')
            . "\n• Date of Referral: {$refDate}\n• Reason: {$reason}"
            . ($remarks ? "\n• Guidance Remarks: {$remarks}" : '')
            . ($followupNotes ? "\n• Follow-up Notes: {$followupNotes}" : '')
            . ($outcome ? "\n• Outcome: {$outcome}" : '');
        $db->prepare("INSERT INTO referral_notes (referral_id, author_id, note_type, content, is_visible_to_student, created_at) VALUES (?, ?, 'external_referral', ?, 0, NOW())")
           ->execute([$sourceId, $user['id'], encryptSensitive($noteContent)]);

        logAuditEvent($db, $user, 'EXTERNAL_REFERRAL', 'referral', $sourceId, (string)$srcRow['ref_num'], "Referred externally to {$destination}");

        if (!empty($srcRow['teacher_id'])) {
            $tMsg = "Referral #{$srcRow['ref_num']} for {$srcRow['student_name']} was assessed as outside school counseling scope and endorsed to {$destination} on {$refDate}.\n\nGuidance Remarks: " . ($remarks ?: $reason);
            $db->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'external_referral', 0, NOW())")
               ->execute([(int)$srcRow['teacher_id'], "Referral #{$srcRow['ref_num']} Endorsed to {$destination}", $tMsg]);
        }
    }

    jsonOut(['success' => true, 'reach' => 'outside_reach', 'message' => "External referral saved and endorsed to {$destination}."]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
