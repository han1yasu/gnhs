<?php
require_once __DIR__ . '/../includes/config.php';
startSession();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['success'=>false,'message'=>'Method not allowed.'],405);

// Check if request is multipart/form-data or json
$isFormData = !empty($_POST) || !empty($_FILES);
$raw = $isFormData ? $_POST : json_decode(file_get_contents('php://input'), true);
if (!is_array($raw)) $raw = [];

$isAnon = false;
if (isset($raw['is_anonymous'])) {
    $val = $raw['is_anonymous'];
    $isAnon = ($val === true || $val === 'true' || $val === 1 || $val === '1' || $val === 'on');
}

$concernType = trim($raw['concern_type']      ?? '');
$subject     = trim($raw['subject']           ?? '');
$description = trim($raw['description']       ?? '');
$priority    = trim($raw['priority']          ?? 'medium');
$incidentDate= trim($raw['incident_date']     ?? '');
$rawContact  = trim($raw['preferred_contact'] ?? 'in_person');
$contact     = in_array($rawContact, ['in_person', 'online'], true) ? $rawContact : 'in_person';
$witnesses   = trim($raw['witnesses']         ?? '');
$isPeerReport = isset($raw['is_peer_report']) ? (int)($raw['is_peer_report'] === '1' || $raw['is_peer_report'] === true || $raw['is_peer_report'] === 'true' || $raw['is_peer_report'] === 1) : 0;
$reportedStudentName = trim($raw['reported_student_name'] ?? '');
$reportedStudentGrade = trim($raw['reported_student_grade'] ?? '');
$isAgainstAdviser = isset($raw['is_against_adviser']) ? (int)($raw['is_against_adviser'] === '1' || $raw['is_against_adviser'] === true || $raw['is_against_adviser'] === 'true' || $raw['is_against_adviser'] === 1) : 0;
$reportedTeacherName = trim($raw['reported_teacher_name'] ?? '');

if ($isPeerReport && empty($reportedStudentName)) {
    jsonOut(['success'=>false, 'message'=>'Please provide the name of the student you are reporting for.']);
}

if (!empty($incidentDate)) {
    $today = date('Y-m-d');
    if ($incidentDate > $today) {
        jsonOut(['success'=>false, 'message'=>"Incident date cannot be in the future. Today is {$today}."]);
    }
}

if (!$concernType || !$subject || !$description) {
    jsonOut(['success'=>false,'message'=>'Concern type, subject and description are required.']);
}

require_once __DIR__ . '/../includes/summarizer.php';
require_once __DIR__ . '/../includes/reach_analyzer.php';

// Validate description quality: min 100 chars, max 400 words, spam/gibberish detection
$quality = validateContentQuality($description, 100, 400);
if (!$quality['valid']) {
    jsonOut(['success'=>false, 'message'=>$quality['message']]);
}

$descCharCount = mb_strlen(trim($description));
if ($descCharCount < 100) {
    jsonOut(['success'=>false, 'message'=>"Description must be at least 100 characters long (currently {$descCharCount} characters). Please provide more detail about your concern."]);
}
$descWords = preg_split('/\s+/u', trim($description), -1, PREG_SPLIT_NO_EMPTY);
$descWordCount = count($descWords);
if ($descWordCount > 400) {
    jsonOut(['success'=>false, 'message'=>"Description must not exceed 400 words (currently {$descWordCount} words). Please shorten your description."]);
}

// Check subject, witness, and reported student fields for placeholder / spam / gibberish regardless of length
$subjCheck = validateContentQuality($subject, 4, 50);
if (!$subjCheck['valid']) {
    jsonOut(['success'=>false, 'message'=>'Subject contains placeholder text, random letters, gibberish, or spam. Please write a meaningful subject.']);
}
if ($isPeerReport && !empty($reportedStudentName)) {
    $repCheck = validateContentQuality($reportedStudentName, 2, 20);
    if (!$repCheck['valid']) {
        jsonOut(['success'=>false, 'message'=>'Affected student name contains invalid or spam text. Please enter a real student name.']);
    }
}

// Witness field validation (capped at 100 characters / 15 words to cleanly fit person full names)
if (!empty($witnesses)) {
    if (mb_strlen($witnesses) > 100) {
        jsonOut(['success'=>false, 'message'=>'Witnesses field cannot exceed 100 characters. Please provide the full name(s) of the witness(es).']);
    }
    $witWords = preg_split('/\s+/u', trim($witnesses), -1, PREG_SPLIT_NO_EMPTY);
    if (count($witWords) > 15) {
        jsonOut(['success'=>false, 'message'=>'Witnesses field cannot exceed 15 words. Please provide just the full name(s).']);
    }
    $witCheck = validateContentQuality($witnesses, 2, 15);
    if (!$witCheck['valid']) {
        jsonOut(['success'=>false, 'message'=>'Witnesses field contains invalid, spam, or placeholder text.']);
    }
}

// Profanity filter
if (containsProfanity($subject) || containsProfanity($description) || ($witnesses && containsProfanity($witnesses))) {
    jsonOut(['success'=>false,'message'=>'Please remove inappropriate language or profanity from your submission.']);
}

// Always associate case with the submitting student's account if logged in
$studentId = $_SESSION['user']['id'] ?? null;
if (!$studentId && empty($_SESSION['user'])) {
    jsonOut(['success'=>false,'message'=>'Please log in to submit a concern.']);
}

// Process optional evidence files (pictures and videos)
$evidenceFiles = [];
$appRoot          = dirname(__DIR__);
$primaryUploadDir = $appRoot . '/uploads/evidence/';
$siblingUploadDir = null;
if (basename($appRoot) === 'gnhs-guidance' && is_dir(dirname($appRoot) . '/api')) {
    $siblingUploadDir = dirname($appRoot) . '/uploads/evidence/';
} elseif (is_dir($appRoot . '/gnhs-guidance/api')) {
    $siblingUploadDir = $appRoot . '/gnhs-guidance/uploads/evidence/';
}

if (!is_dir($primaryUploadDir)) @mkdir($primaryUploadDir, 0755, true);
if ($siblingUploadDir && !is_dir($siblingUploadDir)) @mkdir($siblingUploadDir, 0755, true);

if (!empty($_FILES['evidence'])) {
    $files = $_FILES['evidence'];
    $fileCount = is_array($files['name']) ? count($files['name']) : 1;

    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'heif', 'jfif', 'mp4', 'webm', 'mov', 'mkv', 'ogg', '3gp', 'avi', 'm4v'];
    $imageExts   = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'heif', 'jfif'];
    $videoExts   = ['mp4', 'webm', 'mov', 'mkv', 'ogg', '3gp', 'avi', 'm4v'];
    $maxFileSize = 100 * 1024 * 1024; // 100MB per file

    for ($i = 0; $i < $fileCount; $i++) {
        $origName = is_array($files['name'])     ? $files['name'][$i]     : $files['name'];
        if (empty($origName)) continue;

        $error    = is_array($files['error'])    ? $files['error'][$i]    : $files['error'];
        if ($error === UPLOAD_ERR_NO_FILE) continue;

        if ($error !== UPLOAD_ERR_OK) {
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                jsonOut(['success'=>false, 'message'=>"File '{$origName}' exceeds the maximum allowed upload size (100MB)."]);
            }
            jsonOut(['success'=>false, 'message'=>"Upload failed for '{$origName}' (code {$error}). Please try again."]);
        }

        $tmpName  = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
        $size     = is_array($files['size'])     ? $files['size'][$i]     : $files['size'];

        if ($size > $maxFileSize) {
            jsonOut(['success'=>false, 'message'=>"File '{$origName}' exceeds the 100MB limit."]);
        }
        if ($size <= 0) continue;

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts)) {
            jsonOut(['success'=>false, 'message'=>"File format (.{$ext}) for '{$origName}' is not supported. Please upload JPG, PNG, WEBP, GIF, MP4, MOV, or WEBM."]);
        }

        // Verify MIME type using Fileinfo if available
        $mime = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $tmpName);
            finfo_close($finfo);
        } else if (function_exists('mime_content_type')) {
            $mime = mime_content_type($tmpName);
        }

        $isImage = in_array($ext, $imageExts) || (strpos($mime, 'image/') === 0);
        $isVideo = in_array($ext, $videoExts) || (strpos($mime, 'video/') === 0);

        if (!$isImage && !$isVideo) {
            jsonOut(['success'=>false, 'message'=>"File '{$origName}' could not be verified as an image or video."]);
        }

        $newFileName = 'ev_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $destPath    = $primaryUploadDir . $newFileName;

        $saved = move_uploaded_file($tmpName, $destPath);
        if (!$saved && php_sapi_name() === 'cli') {
            $saved = copy($tmpName, $destPath);
        }

        if ($saved) {
            // Mirror to sibling directory if dual-tree layout exists so files resolve regardless of base path
            if ($siblingUploadDir && file_exists($destPath) && is_dir($siblingUploadDir)) {
                $mirrorDest = $siblingUploadDir . $newFileName;
                if ($mirrorDest !== $destPath) {
                    @copy($destPath, $mirrorDest);
                }
            }

            $evidenceFiles[] = [
                'name'        => basename($origName),
                'file_name'   => $newFileName,
                'file_path'   => '/gnhs-guidance/uploads/evidence/' . $newFileName,
                'file_type'   => $isVideo ? 'video' : 'image',
                'mime_type'   => $mime ?: ($isVideo ? 'video/mp4' : 'image/jpeg'),
                'size'        => $size,
                'uploaded_at' => date('Y-m-d H:i:s')
            ];
        } else {
            jsonOut(['success'=>false, 'message'=>"Failed to save file '{$origName}' on the server. Please check folder permissions."]);
        }
    }
}
$evidenceJson = !empty($evidenceFiles) ? json_encode($evidenceFiles, JSON_UNESCAPED_SLASHES) : null;

// Run single fast AI call BEFORE touching the database so MySQL never idles or drops (2006)
$intake = analyzeCaseIntakeFast($concernType, $subject, $description, $priority);
$sentimentLabel = $intake['sentiment_label'] ?? 'Moderate Concern';
$sentimentScore = (int)($intake['sentiment_score'] ?? 25);
$sentimentFlagsJson = !empty($intake['flags']) ? json_encode($intake['flags']) : null;
$aiSummary = $intake['ai_summary'] ?? '';
if (!empty($intake['auto_escalate_urgent'])) {
    $priority = 'high';
}

// Auto-flag is_against_adviser if text references teacher/adviser/instructor
if (stripos($concernType, 'teacher') !== false || stripos($concernType, 'adviser') !== false ||
    stripos($subject, 'teacher') !== false || stripos($subject, 'adviser') !== false ||
    stripos($description, 'teacher') !== false || stripos($description, 'adviser') !== false ||
    !empty($reportedTeacherName)) {
    $isAgainstAdviser = 1;
}

// Encrypt student personal statement at rest using AES-256-GCM (Item 1)
$encryptedDescription = encryptSensitive($description);
$anonToken = $isAnon ? bin2hex(random_bytes(24)) : null;

$writeCase = function () use (
    $studentId, $isAnon, $anonToken, $concernType, $subject, $encryptedDescription, $aiSummary,
    $priority, $incidentDate, $contact, $witnesses, $evidenceJson, $isPeerReport,
    $reportedStudentName, $reportedStudentGrade, $isAgainstAdviser, $reportedTeacherName,
    $sentimentLabel, $sentimentScore, $sentimentFlagsJson, $intake, $evidenceFiles
) {
    $db = ensureLiveDB();
    ensureCapstoneSecurityTables($db);
    $caseNum = generateCaseNumber($db);

    // Counselor Workload Balancing Algorithm (Item 5): auto-assign to counselor with fewest Active/Ongoing cases
    $workloads  = getCounselorWorkloadList($db);
    $assignedTo = !empty($workloads) ? (int)$workloads[0]['id'] : null;
    $assignedName = !empty($workloads) ? trim(($workloads[0]['first_name'] ?? '') . ' ' . ($workloads[0]['last_name'] ?? '')) : 'Guidance Counselor';

    $stmt = $db->prepare("INSERT INTO cases
        (case_number,student_id,is_anonymous,anon_token,concern_type,subject,description,ai_summary,priority,status,incident_date,preferred_contact,witnesses,evidence_files,assigned_to,is_peer_report,reported_student_name,reported_student_grade,is_against_adviser,reported_teacher_name,sentiment_label,sentiment_score,sentiment_flags)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $caseNum, $studentId, (int)$isAnon, $anonToken,
        $concernType, $subject, $encryptedDescription, $aiSummary ?: null,
        $priority, 'pending', $incidentDate ?: null, $contact,
        $witnesses ?: null, $evidenceJson, $assignedTo,
        $isPeerReport, $reportedStudentName ?: null, $reportedStudentGrade ?: null,
        $isAgainstAdviser, $reportedTeacherName ?: null,
        $sentimentLabel, $sentimentScore, $sentimentFlagsJson
    ]);
    $caseId = $db->lastInsertId();

    logAuditEvent($db, $_SESSION['user'] ?? ['id' => $studentId, 'role' => 'student'], 'SUBMIT_CASE', 'case', $caseId, $caseNum, "Priority: {$priority}; Sentiment: {$sentimentLabel} ({$sentimentScore}%)");

    $peerTitle = $isPeerReport ? "Peer Report " : "";
    $isUrgentAlert = ($priority === 'high' || !empty($intake['auto_escalate_urgent']));
    $extraDetails = [];
    if ($isUrgentAlert) $extraDetails[] = "Sentiment Flag: {$sentimentLabel}";
    if ($isPeerReport && $reportedStudentName) $extraDetails[] = "Reported for: $reportedStudentName";
    if (!empty($evidenceFiles)) $extraDetails[] = count($evidenceFiles) . ' media evidence file(s)';
    if (!empty($witnesses)) $extraDetails[] = 'witness information';
    $extraStr = !empty($extraDetails) ? ' (' . implode(', ', $extraDetails) . ')' : '';

    $ns = $db->prepare("INSERT INTO notifications (user_id,title,message,type) VALUES (?,?,?,?)");
    if ($isUrgentAlert) {
        // Alert ALL active Guidance Admins immediately when a High Priority / Urgent case is raised
        $admins = $db->query("SELECT id FROM users WHERE role IN ('admin','super_admin') AND COALESCE(is_active,1)=1")->fetchAll();
        $alertTitle = "HIGH PRIORITY URGENT CASE — " . ($isAnon ? "Anonymous " : "") . $peerTitle . "Case: $caseNum";
        $baseMsg = "A new HIGH PRIORITY " . str_replace('_', ' ', $concernType) . " case ($caseNum) requires immediate attention$extraStr.";
        $notifiedIds = [];
        foreach ($admins as $adm) {
            $aid = (int)$adm['id'];
            $notifiedIds[] = $aid;
            $msg = ($assignedTo && $aid === $assignedTo)
                ? $baseMsg . " Assigned directly to you."
                : $baseMsg . " Assigned to {$assignedName}.";
            $ns->execute([$aid, $alertTitle, $msg, 'case_update']);
        }
        if ($assignedTo && !in_array($assignedTo, $notifiedIds, true)) {
            $ns->execute([$assignedTo, $alertTitle, $baseMsg, 'case_update']);
        }
    } elseif ($assignedTo) {
        $counselorNotifTitle = "New " . ($isAnon ? "Anonymous " : "") . $peerTitle . "Case: $caseNum";
        $ns->execute([$assignedTo, $counselorNotifTitle,
            "A new " . strtoupper($priority) . " priority " . str_replace('_', ' ', $concernType) . " case has been submitted$extraStr.",
            'case_update']);
    }

    // Notify student
    if ($studentId) {
        $studentNotifMsg = $isAnon
            ? "Your anonymous case $caseNum has been submitted. Your identity is kept confidential from the counselor."
            : "Your case $caseNum has been submitted and is pending review.";
        $db->prepare("INSERT INTO notifications (user_id,title,message,type) VALUES (?,?,?,?)")
           ->execute([$studentId, "Case Submitted", $studentNotifMsg, 'case_update']);
    }

    return ['case_number' => $caseNum, 'case_id' => $caseId];
};

try {
    try {
        $result = $writeCase();
    } catch (Throwable $firstErr) {
        if (isMysqlGoneAwayError($firstErr)) {
            getDB(true);
            $result = $writeCase();
        } else {
            throw $firstErr;
        }
    }

    jsonOut([
        'success'        => true,
        'case_number'    => $result['case_number'],
        'case_id'        => $result['case_id'],
        'anon_token'     => $anonToken,
        'ai_summary'     => $aiSummary,
        'evidence_count' => count($evidenceFiles),
        'evidence_files' => $evidenceFiles,
        'has_witnesses'  => !empty($witnesses)
    ]);

} catch (Exception $e) {
    jsonOut(['success'=>false,'message'=>'Server error: '.$e->getMessage()], 500);
}






