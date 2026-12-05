<?php
require_once __DIR__ . '/../includes/config.php';
$adminUser = requireLogin('admin');
header('Content-Type: application/json');

$raw = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$action = $_GET['action'] ?? ($raw['action'] ?? '');
$id     = (int)($_GET['id'] ?? ($raw['id'] ?? ($raw['user_id'] ?? 0)));

if (!$id) jsonOut(['success'=>false, 'message'=>'User ID required.']);

try {
    $db = getDB();
    ensureCapstoneSecurityTables($db);
    $chkTarget = $db->prepare("SELECT id, email, first_name, last_name, role FROM users WHERE id=? LIMIT 1");
    $chkTarget->execute([$id]);
    $targetUser = $chkTarget->fetch();
    if (!$targetUser) {
        jsonOut(['success'=>false, 'message'=>'User account not found.'], 404);
    }

    $isActorTop = isTopAdminRole($adminUser['role'] ?? '');
    if (in_array($targetUser['role'], ['super_admin', 'admin'], true) && !$isActorTop) {
        jsonOut(['success'=>false, 'message'=>'Only Top Administrators (Principal / Developer) can modify or delete admin/guidance accounts.'], 403);
    }

    if ($action === 'deactivate') {
        if ($id === (int)$adminUser['id']) {
            jsonOut(['success'=>false, 'message'=>'You cannot deactivate your own active account while signed in.'], 400);
        }
        $db->prepare("UPDATE users SET is_active=0 WHERE id=?")->execute([$id]);
        logAuditEvent($db, $adminUser, 'DEACTIVATE_USER', 'user', $id, (string)($targetUser['email'] ?? ''), 'Deactivated user account (' . trim($targetUser['first_name'] . ' ' . $targetUser['last_name']) . ').');
        jsonOut(['success'=>true, 'message'=>'User deactivated.']);
    } elseif ($action === 'activate') {
        $db->prepare("UPDATE users SET is_active=1 WHERE id=?")->execute([$id]);
        logAuditEvent($db, $adminUser, 'ACTIVATE_USER', 'user', $id, (string)($targetUser['email'] ?? ''), 'Activated user account (' . trim($targetUser['first_name'] . ' ' . $targetUser['last_name']) . ').');
        jsonOut(['success'=>true, 'message'=>'User activated.']);
    } elseif ($action === 'delete') {
        if ($id === (int)$adminUser['id']) {
            jsonOut(['success'=>false, 'message'=>'You cannot delete your own active administrator account while signed in.'], 400);
        }

        $db->beginTransaction();
        try {
            // Reassign/clear counselor or assigned references
            $db->prepare("UPDATE cases SET assigned_to=NULL WHERE assigned_to=?")->execute([$id]);
            $db->prepare("UPDATE counseling_sessions SET counselor_id=NULL WHERE counselor_id=?")->execute([$id]);
            $db->prepare("UPDATE referrals SET student_id=NULL WHERE student_id=?")->execute([$id]);

            // Remove messages, notes, notifications, and reset requests linked directly to user
            $db->prepare("DELETE FROM notifications WHERE user_id=?")->execute([$id]);
            try { $db->prepare("DELETE FROM password_reset_requests WHERE user_id=?")->execute([$id]); } catch (Exception $e) {}
            try { $db->prepare("DELETE FROM password_resets WHERE email=?")->execute([$targetUser['email']]); } catch (Exception $e) {}
            try { $db->prepare("DELETE FROM case_messages WHERE sender_id=?")->execute([$id]); } catch (Exception $e) {}
            try { $db->prepare("DELETE FROM case_notes WHERE author_id=?")->execute([$id]); } catch (Exception $e) {}
            try { $db->prepare("DELETE FROM referral_messages WHERE sender_id=?")->execute([$id]); } catch (Exception $e) {}
            try { $db->prepare("DELETE FROM referral_notes WHERE author_id=?")->execute([$id]); } catch (Exception $e) {}
            // Preserve institutional case & session history via Soft Delete (Item 2) rather than hard erasing
            $db->prepare("UPDATE cases SET deleted_at = COALESCE(deleted_at, NOW()), deleted_by = ? WHERE student_id = ?")->execute([$adminUser['id'], $id]);
            $db->prepare("UPDATE case_notes cn JOIN cases c ON cn.case_id = c.id SET cn.deleted_at = COALESCE(cn.deleted_at, NOW()) WHERE c.student_id = ?")->execute([$id]);
            $db->prepare("UPDATE counseling_sessions SET deleted_at = COALESCE(deleted_at, NOW()) WHERE student_id = ?")->execute([$id]);
            $db->prepare("UPDATE referrals SET deleted_at = COALESCE(deleted_at, NOW()), deleted_by = ? WHERE teacher_id = ?")->execute([$adminUser['id'], $id]);

            $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
            $db->commit();
            logAuditEvent($db, $adminUser, 'DELETE_USER_SOFT_ARCHIVE_RECORDS', 'user', $id, (string)($targetUser['email'] ?? ''), 'User deleted; historical cases preserved via deleted_at.');
            jsonOut(['success'=>true, 'message'=>'User account deleted. Historical guidance records preserved in institutional archive.']);
        } catch (Exception $inner) {
            if ($db->inTransaction()) $db->rollBack();
            throw $inner;
        }
    } elseif ($action === 'reset_password') {
        $password = trim($raw['password'] ?? $_GET['password'] ?? '');
        if (strlen($password) < 8) {
            jsonOut(['success'=>false, 'message'=>'Password must be at least 8 characters long.']);
        }
        $stmt = $db->prepare("SELECT id, first_name, last_name, email FROM users WHERE id=? LIMIT 1");
        $stmt->execute([$id]);
        $targetUser = $stmt->fetch();
        if (!$targetUser) {
            jsonOut(['success'=>false, 'message'=>'User not found.']);
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $db->prepare("UPDATE users SET password=?, failed_attempts=0, lockout_until=NULL, is_active=1 WHERE id=?")->execute([$hash, $id]);
        try {
            $db->prepare("DELETE FROM password_resets WHERE email=?")->execute([$targetUser['email']]);
        } catch (Exception $e) {}
        try {
            $notif = $db->prepare("INSERT INTO notifications (user_id, title, message, type, is_read) VALUES (?, ?, ?, 'system', 0)");
            $notif->execute([
                $id,
                'Password Reset by School IT',
                'Your account password was updated by School IT Administrator ' . htmlspecialchars($adminUser['first_name'] . ' ' . $adminUser['last_name']) . '.'
            ]);
        } catch (Exception $e) {}
        logAuditEvent($db, $adminUser, 'ADMIN_RESET_PASSWORD', 'user', $id, (string)($targetUser['email'] ?? ''), 'Reset password for ' . trim($targetUser['first_name'] . ' ' . $targetUser['last_name']) . '.');
        jsonOut(['success'=>true, 'message'=>'Password reset successfully.']);
    } else {
        jsonOut(['success'=>false, 'message'=>'Unknown action.']);
    }
} catch (Exception $e) {
    jsonOut(['success'=>false, 'message'=>$e->getMessage()], 500);
}
