<?php
require_once __DIR__ . '/../includes/config.php';
$user = requireLogin('admin');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$raw        = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$action     = trim($raw['action'] ?? 'soft_delete'); // 'soft_delete' or 'restore'
$sourceType = trim($raw['source_type'] ?? '');       // 'case' or 'referral'
$sourceId   = (int)($raw['source_id'] ?? 0);

if (!in_array($sourceType, ['case', 'referral'], true) || !$sourceId) {
    jsonOut(['success' => false, 'message' => 'Valid source_type (case|referral) and source_id are required.'], 400);
}

try {
    $db = getDB();
    ensureCapstoneSecurityTables($db);

    $table = $sourceType === 'case' ? 'cases' : 'referrals';
    $refCol = $sourceType === 'case' ? 'case_number' : 'ref_number';

    $chk = $db->prepare("SELECT id, {$refCol} AS ref_num, deleted_at FROM {$table} WHERE id = ? LIMIT 1");
    $chk->execute([$sourceId]);
    $row = $chk->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        jsonOut(['success' => false, 'message' => ucfirst($sourceType) . ' record not found.'], 404);
    }

    if ($action === 'restore') {
        $reopenReason = trim((string)($raw['reopen_reason'] ?? ''));
        $targetStatus = trim((string)($raw['target_status'] ?? 'pending'));
        if (mb_strlen($reopenReason) < 5) {
            jsonOut(['success' => false, 'message' => 'Please provide a clear reason for restoring and reopening this record (at least 5 characters).'], 400);
        }
        if (!in_array($targetStatus, ['pending', 'ongoing'], true)) {
            $targetStatus = 'pending';
        }

        if ($sourceType === 'case') {
            try { $db->exec("ALTER TABLE cases ADD COLUMN IF NOT EXISTS reopen_reason TEXT DEFAULT NULL"); } catch (Exception $e) {}
            try { $db->exec("ALTER TABLE cases ADD COLUMN IF NOT EXISTS reopened_at DATETIME DEFAULT NULL"); } catch (Exception $e) {}
            $db->prepare("UPDATE cases SET deleted_at = NULL, deleted_by = NULL, status = ?, reopen_reason = ?, reopened_at = NOW(), updated_at = NOW() WHERE id = ?")
               ->execute([$targetStatus, encryptSensitive($reopenReason), $sourceId]);
            $db->prepare("UPDATE case_notes SET deleted_at = NULL WHERE case_id = ?")->execute([$sourceId]);
            $db->prepare("UPDATE counseling_sessions SET deleted_at = NULL WHERE case_id = ?")->execute([$sourceId]);
            try {
                $db->prepare("INSERT INTO case_notes (case_id, author_id, note_type, content, is_visible_to_student) VALUES (?, ?, 'system', ?, 0)")
                   ->execute([$sourceId, $user['id'], encryptSensitive("Restored & Reopened from Soft-Deleted History (Reason: {$reopenReason})")]);
            } catch (Exception $e) {}
        } else {
            try { $db->exec("ALTER TABLE referrals ADD COLUMN IF NOT EXISTS reopen_reason TEXT DEFAULT NULL"); } catch (Exception $e) {}
            try { $db->exec("ALTER TABLE referrals ADD COLUMN IF NOT EXISTS reopened_at DATETIME DEFAULT NULL"); } catch (Exception $e) {}
            $db->prepare("UPDATE referrals SET deleted_at = NULL, deleted_by = NULL, status = ?, reopen_reason = ?, reopened_at = NOW() WHERE id = ?")
               ->execute([$targetStatus, encryptSensitive($reopenReason), $sourceId]);
            $db->prepare("UPDATE counseling_sessions SET deleted_at = NULL WHERE referral_id = ?")->execute([$sourceId]);
            try {
                ensureReferralNotesTable($db);
                $db->prepare("INSERT INTO referral_notes (referral_id, author_id, note_type, content, is_visible_to_student) VALUES (?, ?, 'system', ?, 0)")
                   ->execute([$sourceId, $user['id'], encryptSensitive("Restored & Reopened from Soft-Deleted History (Reason: {$reopenReason})")]);
            } catch (Exception $e) {}
        }

        logAuditEvent($db, $user, 'RESTORE_' . strtoupper($sourceType), $sourceType, $sourceId, (string)$row['ref_num'], "Restored & reopened to {$targetStatus}. Reason: {$reopenReason}");
        jsonOut(['success' => true, 'message' => ucfirst($sourceType) . ' #' . $row['ref_num'] . ' restored and reopened cleanly.']);
    }

    // Soft Delete: archive deleted_at & preserve full record history
    $db->prepare("UPDATE {$table} SET deleted_at = NOW(), deleted_by = ? WHERE id = ?")->execute([$user['id'], $sourceId]);
    if ($sourceType === 'case') {
        $db->prepare("UPDATE case_notes SET deleted_at = COALESCE(deleted_at, NOW()) WHERE case_id = ?")->execute([$sourceId]);
        $db->prepare("UPDATE counseling_sessions SET deleted_at = COALESCE(deleted_at, NOW()) WHERE case_id = ?")->execute([$sourceId]);
    } else {
        $db->prepare("UPDATE counseling_sessions SET deleted_at = COALESCE(deleted_at, NOW()) WHERE referral_id = ?")->execute([$sourceId]);
    }
    logAuditEvent($db, $user, 'SOFT_DELETE_' . strtoupper($sourceType), $sourceType, $sourceId, (string)$row['ref_num'], 'Soft-deleted record (preserved in database with deleted_at timestamp).');
    jsonOut(['success' => true, 'message' => ucfirst($sourceType) . ' #' . $row['ref_num'] . ' moved to Soft-Deleted History (record preserved).']);
} catch (Exception $e) {
    jsonOut(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
