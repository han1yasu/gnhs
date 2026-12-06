<?php
require_once __DIR__ . '/../includes/config.php';
$user = requireLogin('admin');
header('Content-Type: application/json');

$raw      = json_decode(file_get_contents('php://input'), true);
$caseId   = (int)($raw['case_id']     ?? 0);
$priority = trim($raw['priority']     ?? '');
$status   = trim($raw['status']       ?? '');
$session  = trim($raw['session_date'] ?? '');
$sessionType = trim($raw['session_type'] ?? 'in-person');
$location = trim($raw['location'] ?? 'Guidance Office');
$meetingLink = trim($raw['meeting_link'] ?? '');

$resolution        = trim($raw['resolution'] ?? '');
$resolutionProcess = trim($raw['resolution_process'] ?? '');
$sanctions         = trim($raw['sanctions'] ?? '');
$reopenReason      = trim($raw['reopen_reason'] ?? '');
$completeSessions  = filter_var($raw['complete_sessions'] ?? true, FILTER_VALIDATE_BOOLEAN);
$requestedAssignTo = (int)($raw['assigned_to'] ?? 0);

if (!$caseId) jsonOut(['success'=>false,'message'=>'Case ID required.']);
if ($status && !in_array($status, ['pending', 'ongoing', 'resolved'], true)) {
    jsonOut(['success'=>false,'message'=>'Invalid case status selected.'], 400);
}

try {
    $db = getDB();

    // Retrieve existing case details first
    $caseStmt = $db->prepare("SELECT * FROM cases WHERE id=?");
    $caseStmt->execute([$caseId]);
    $caseData = $caseStmt->fetch();
    if (!$caseData) jsonOut(['success'=>false,'message'=>'Case not found.']);

    $oldStatus   = $caseData['status'];
    $oldPriority = $caseData['priority'];
    $rawStudentId = !empty($caseData['student_id']) ? (int)$caseData['student_id'] : null;
    $studentId    = null;
    if ($rawStudentId && $rawStudentId > 0) {
        $chk = $db->prepare("SELECT id FROM users WHERE id = ?");
        $chk->execute([$rawStudentId]);
        if ($chk->fetchColumn()) {
            $studentId = $rawStudentId;
        }
    }
    $caseNumber  = $caseData['case_number'];
    $caseSubject = $caseData['subject'] ?: 'Concern';

    $counselorName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
    if (!$counselorName) $counselorName = 'Guidance Counselor';

    // Validate optional workload assignment change sent alongside Save Status / Resolve
    $validAssignTo = 0;
    $validAssignName = '';
    if ($requestedAssignTo > 0 && $requestedAssignTo !== (int)($caseData['assigned_to'] ?? 0)) {
        $uAssignStmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE id = ? AND role IN ('admin','super_admin') AND COALESCE(is_active,1)=1 LIMIT 1");
        $uAssignStmt->execute([$requestedAssignTo]);
        $uAssignRow = $uAssignStmt->fetch(PDO::FETCH_ASSOC);
        if ($uAssignRow) {
            $validAssignTo = (int)$uAssignRow['id'];
            $validAssignName = trim(($uAssignRow['first_name'] ?? '') . ' ' . ($uAssignRow['last_name'] ?? ''));
        }
    }

    // ── IF RESOLVED: Validate and process resolution, process, and sanctions ──
    if ($status === 'resolved') {
        if (!$resolution && !empty($caseData['resolution'])) {
            $resolution = $caseData['resolution'];
        }
        if (!$resolution) {
            jsonOut(['success' => false, 'message' => 'Please provide the resolution summary to mark this case as resolved.'], 400);
        }

        if (!$resolutionProcess) {
            $resolutionProcess = !empty($caseData['resolution_process']) ? $caseData['resolution_process'] : 'Settled through Counseling Session';
        }

        $guidanceRec = trim($raw['guidance_recommendations'] ?? '');

        // Update cases table (encrypt sensitive resolution & recommendations at rest)
        $updates = ['status=?', 'resolution=?', 'guidance_recommendations=?', 'resolution_process=?', 'sanctions=?', 'resolved_at=NOW()', 'updated_at=NOW()'];
        $params  = ['resolved', encryptSensitive($resolution), $guidanceRec ? encryptSensitive($guidanceRec) : null, $resolutionProcess, $sanctions ?: null];
        if ($priority) {
            $updates[] = 'priority=?';
            $params[]  = $priority;
        }
        if ($validAssignTo > 0) {
            $updates[] = 'assigned_to=?';
            $params[]  = $validAssignTo;
        }
        $params[] = $caseId;
        $db->prepare("UPDATE cases SET " . implode(',', $updates) . " WHERE id=?")->execute($params);
        if ($validAssignTo > 0) {
            logAuditEvent($db, $user, 'ASSIGN_COUNSELOR', 'case', $caseId, (string)$caseNumber, "Assigned to {$validAssignName} via Case Status Save");
            $db->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'case_update', 0, NOW())")
               ->execute([$validAssignTo, "Case Assigned: {$caseNumber}", "Case #{$caseNumber} has been assigned to you."]);
        }

        // Conclude and archive any open counseling sessions for this case
        if ($completeSessions || stripos($resolutionProcess, 'counseling') !== false) {
            $completionNote = "Session concluded upon case resolution via {$resolutionProcess}.";
            $encCompletionNote = encryptSensitive($completionNote);
            $encRec = $guidanceRec ? encryptSensitive($guidanceRec) : null;
            $db->prepare("UPDATE counseling_sessions 
                SET status = 'completed', 
                    ended_at = NOW(), 
                    recommendations = CASE WHEN recommendations IS NULL OR recommendations = '' THEN ? ELSE recommendations END,
                    notes = CASE WHEN notes IS NULL OR notes = '' THEN ? ELSE ? END 
                WHERE case_id = ? AND status IN ('scheduled', 'in_progress', 'ongoing')")
               ->execute([$encRec, $encCompletionNote, $encCompletionNote, $caseId]);
        }

        // Add resolution record in case_notes (AES-256 encrypted)
        $noteLog = "Case officially RESOLVED by Counselor {$counselorName}.\n\n• Guidance Settlement Process: {$resolutionProcess}\n• Resolution Summary:\n{$resolution}";
        if ($sanctions) {
            $noteLog .= "\n\n• Regulated School Rule Sanction / Action Imposed:\n{$sanctions}";
        }
        if ($guidanceRec) {
            $noteLog .= "\n\n• Guidance Recommendations:\n{$guidanceRec}";
        }
        $db->prepare("INSERT INTO case_notes (case_id, author_id, note_type, content, is_visible_to_student, created_at) VALUES (?, ?, 'resolution', ?, 1, NOW())")
           ->execute([$caseId, $user['id'], encryptSensitive($noteLog)]);

        logAuditEvent($db, $user, 'RESOLVE_CASE', 'case', $caseId, (string)$caseNumber, "Resolved via {$resolutionProcess}");

        // Item 8: Referrer Feedback Loop (notify referring teachers on Resolved WITHOUT confidential notes)
        if ($studentId && empty($caseData['is_anonymous']) && empty($caseData['is_against_adviser'])) {
            try {
                $refTeachers = $db->prepare("SELECT DISTINCT teacher_id, ref_number, student_name FROM referrals WHERE student_id = ? AND COALESCE(deleted_at, '') = ''");
                $refTeachers->execute([$studentId]);
                foreach ($refTeachers->fetchAll(PDO::FETCH_ASSOC) as $rt) {
                    if (!empty($rt['teacher_id'])) {
                        $tMsg = "Your referred student {$rt['student_name']} ({$rt['ref_number']}) has reached RESOLVED status under Guidance Office support. Confidential counseling notes remain protected under school privacy policy.";
                        $db->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'referral', 0, NOW())")
                           ->execute([(int)$rt['teacher_id'], "Referrer Update ({$rt['ref_number']}): Resolved", $tMsg]);
                    }
                }
            } catch (Exception $e) {}
        }

        // Send student notification
        if ($studentId) {
            $statusTitle = "Case #{$caseNumber} Officially Resolved";
            $statusMsg   = "Your counseling case #{$caseNumber} (\"{$caseSubject}\") has been officially marked as RESOLVED by Counselor {$counselorName}.\n\n• Settlement Process:\n{$resolutionProcess}\n\n• Case Resolution:\n{$resolution}\n";
            if ($sanctions) {
                $statusMsg .= "\n• Regulated School Rule Sanction / Action Imposed:\n{$sanctions}\n";
            }
            $statusMsg .= "\nDate Resolved: " . date('F d, Y \a\t g:i A') . "\nThank you for working cooperatively with the Guidance Office.";

            $db->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'case_update', 0, NOW())")
               ->execute([$studentId, $statusTitle, $statusMsg]);
        }

        jsonOut([
            'success'            => true,
            'is_resolved'        => true,
            'resolution_process' => $resolutionProcess,
            'message'            => 'Case officially resolved, settlement process recorded, and sessions archived!'
        ]);
    }

    // ── IF OTHER STATUS: Check Reopen or Normal priority & status update ──
    $wasArchived = in_array($oldStatus, ['resolved', 'closed'], true);
    $isReopening = ($wasArchived && in_array($status, ['pending', 'ongoing'], true));
    if ($isReopening && mb_strlen($reopenReason) < 5) {
        jsonOut(['success' => false, 'message' => 'Please enter a reason for reopening this case (at least 5 characters).'], 400);
    }

    $updates = []; $params = [];
    if ($priority) { $updates[]='priority=?'; $params[]=$priority; }
    if ($status)   { $updates[]='status=?';   $params[]=$status;   }
    if ($validAssignTo > 0) { $updates[]='assigned_to=?'; $params[]=$validAssignTo; }
    if ($isReopening) {
        $updates[] = 'reopen_reason=?';
        $params[]  = $reopenReason;
        $updates[] = 'reopened_at=NOW()';
        $updates[] = 'is_follow_up=0';
    }
    if ($updates) {
        $updates[] = 'updated_at=NOW()';
        $params[] = $caseId;
        $db->prepare("UPDATE cases SET ".implode(',',$updates)." WHERE id=?")->execute($params);
    }
    if ($validAssignTo > 0) {
        logAuditEvent($db, $user, 'ASSIGN_COUNSELOR', 'case', $caseId, (string)$caseNumber, "Assigned to {$validAssignName} via Case Status Save");
        $db->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'case_update', 0, NOW())")
           ->execute([$validAssignTo, "Case Assigned: {$caseNumber}", "Case #{$caseNumber} has been assigned to you."]);
    }

    if ($isReopening) {
        $db->prepare("INSERT INTO case_notes (case_id, author_id, note_type, content, is_visible_to_student, created_at) VALUES (?, ?, 'case_reopened', ?, 1, NOW())")
           ->execute([$caseId, $user['id'], encryptSensitive("Case Reopened by Counselor {$counselorName}: " . $reopenReason)]);
    }

    logAuditEvent($db, $user, 'UPDATE_CASE_STATUS', 'case', $caseId, (string)$caseNumber, "Updated status to {$status}" . ($priority ? " / priority {$priority}" : ''));

    // Item 8: Referrer Feedback Loop (notify referring teachers on Ongoing WITHOUT confidential notes)
    if ($studentId && $status === 'ongoing' && empty($caseData['is_anonymous']) && empty($caseData['is_against_adviser'])) {
        try {
            $refTeachers = $db->prepare("SELECT DISTINCT teacher_id, ref_number, student_name FROM referrals WHERE student_id = ? AND deleted_at IS NULL");
            $refTeachers->execute([$studentId]);
            foreach ($refTeachers->fetchAll(PDO::FETCH_ASSOC) as $rt) {
                if (!empty($rt['teacher_id'])) {
                    $tMsg = "Guidance counseling intervention for your referred student {$rt['student_name']} ({$rt['ref_number']}) is now ONGOING. Confidential counseling notes remain protected.";
                    $db->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'referral', 0, NOW())")
                       ->execute([(int)$rt['teacher_id'], "Referrer Update ({$rt['ref_number']}): Ongoing", $tMsg]);
                }
            }
        } catch (Exception $e) {}
    }

    $statusLabels = [
        'pending'  => 'Pending',
        'ongoing'  => 'Ongoing',
        'resolved' => 'Resolved'
    ];
    $newStatusLabel = $statusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status));
    $oldStatusLabel = $statusLabels[$oldStatus] ?? ucfirst(str_replace('_', ' ', $oldStatus));

    // Send status notification to student
    if ($studentId && $status && ($status !== $oldStatus || empty($session))) {
        if ($isReopening) {
            $statusTitle = "Case #{$caseNumber} Reopened";
            $statusMsg   = "Your previously resolved case #{$caseNumber} (\"{$caseSubject}\") has been reopened to {$newStatusLabel} by Counselor {$counselorName}.\n\n• Reason for Reopening:\n{$reopenReason}";
        } else if ($status === 'ongoing') {
            $statusTitle = 'Case Status Updated: Ongoing';
            $statusMsg   = "Your case #{$caseNumber} (\"{$caseSubject}\") status has been set to Ongoing by Counselor {$counselorName}.\n\nGuidance interventions and support actions are actively in progress.";
        } else {
            $statusTitle = "Case Status Updated: {$newStatusLabel}";
            $statusMsg   = "Your case #{$caseNumber} (\"{$caseSubject}\") status has been updated from {$oldStatusLabel} to {$newStatusLabel} by Counselor {$counselorName}.";
        }

        $db->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'case_update', 0, NOW())")
           ->execute([$studentId, $statusTitle, $statusMsg]);
    }

    // Schedule counseling session if provided
    if ($session) {
        $sessionTimestamp = strtotime($session);
        if (!$sessionTimestamp || $sessionTimestamp < (time() - 60)) {
            jsonOut(['success'=>false, 'message'=>'Counseling session cannot be scheduled in the past. Please select a present or future date and time.']);
        }

        $db->prepare("INSERT INTO counseling_sessions (case_id,student_id,counselor_id,session_date,status,session_type,location,meeting_link,created_at) VALUES (?,?,?,?,'scheduled',?,?,?,NOW())")
           ->execute([$caseId, $studentId, $user['id'], $session, $sessionType, $location, $meetingLink ?: null]);

        if ($studentId) {
            $formattedDate = date('F d, Y \a\t g:i A', $sessionTimestamp);
            $formattedMode = ($sessionType === 'online' || $sessionType === 'virtual') ? 'Online / Virtual' : 'In-Person';

            $sessionTitle = 'Counseling Session Scheduled';
            $sessionMsg   = "A counseling session for Case #{$caseNumber} (\"{$caseSubject}\") has been scheduled with Counselor {$counselorName}.\n\n• Date & Time: {$formattedDate}\n• Session Mode: {$formattedMode}\n";
            if (($sessionType === 'online' || $sessionType === 'virtual') && !empty($meetingLink)) {
                $sessionMsg .= "• Virtual Meeting Link: {$meetingLink}\n";
            } else {
                $sessionMsg .= "• Location: {$location}\n";
            }
            $sessionMsg .= "\nPlease attend punctually at the scheduled date and time.";

            $db->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'session', 0, NOW())")
               ->execute([$studentId, $sessionTitle, $sessionMsg]);
        }
    }

    jsonOut(['success'=>true,'message'=>'Case updated successfully.']);
} catch (Exception $e) {
    jsonOut(['success'=>false,'message'=>$e->getMessage()], 500);
}
