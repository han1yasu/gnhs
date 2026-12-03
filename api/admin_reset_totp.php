<?php
require_once __DIR__ . '/../includes/config.php';
$adminUser = requireLogin('admin');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['success'=>false, 'message'=>'Method not allowed.'], 405);
}

$raw = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$userId = (int)($raw['user_id'] ?? $raw['id'] ?? 0);

if (!$userId) {
    jsonOut(['success'=>false, 'message'=>'User ID is required.']);
}

try {
    $db = getDB();
    
    // Check if target user exists
    $stmt = $db->prepare("SELECT id, first_name, last_name, email, role FROM users WHERE id=? LIMIT 1");
    $stmt->execute([$userId]);
    $targetUser = $stmt->fetch();
    
    if (!$targetUser) {
        jsonOut(['success'=>false, 'message'=>'User not found.']);
    }
    if (in_array($targetUser['role'], ['super_admin', 'admin'], true) && !isTopAdminRole($adminUser['role'] ?? '') && (int)$targetUser['id'] !== (int)$adminUser['id']) {
        jsonOut(['success'=>false, 'message'=>'Only Top Administrators (Principal / Developer) can reset 2FA for admin or guidance accounts.'], 403);
    }
    
    $action = trim($raw['action'] ?? $_GET['action'] ?? 'reset'); // 'reset' or 'dismiss'
    $itAdminName = $adminUser['first_name'] . ' ' . $adminUser['last_name'];
    
    if ($action === 'dismiss') {
        // Just clear the reset request flag without resetting their authenticator
        $updateStmt = $db->prepare("UPDATE users SET totp_reset_requested = 0 WHERE id = ?");
        $updateStmt->execute([$userId]);
        
        try {
            $notifStmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'system', 0, NOW())");
            $notifStmt->execute([
                $userId,
                '2FA Reset Request Update',
                "Your 2FA reset request was reviewed by Counselor $itAdminName. If you still require assistance, please visit the Guidance Office."
            ]);
        } catch (Exception $e) {}

        logAuditEvent($db, $adminUser, 'DISMISS_2FA_RESET', 'user', $userId, (string)($targetUser['email'] ?? ''), 'Dismissed 2FA reset request.');
        jsonOut([
            'success' => true,
            'message' => '2FA reset request for ' . $targetUser['first_name'] . ' ' . $targetUser['last_name'] . ' was dismissed.'
        ]);
    } else {
        // Generate brand-new Base32 TOTP secret immediately so waiting user receives working QR + key in real time
        require_once __DIR__ . '/../src/PureOTP.php';
        $newSecret = PureOTP::generateSecret(16);
        $updateStmt = $db->prepare("UPDATE users SET totp_secret = ?, totp_enabled = 0, totp_reset_requested = 0 WHERE id = ?");
        $updateStmt->execute([$newSecret, $userId]);
        
        // Add in-app notification for the target user
        try {
            $notifStmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'system', 0, NOW())");
            $notifStmt->execute([
                $userId,
                '2FA Authenticator Reset Approved',
                "Your Two-Factor Authenticator (2FA) was reset by Guidance Counselor $itAdminName. Your new QR code and manual key are ready."
            ]);
        } catch (Exception $e) {}

        logAuditEvent($db, $adminUser, 'APPROVE_2FA_RESET', 'user', $userId, (string)($targetUser['email'] ?? ''), 'Reset 2FA authenticator secret for user.');
        jsonOut([
            'success' => true,
            'message' => '2FA has been successfully reset for ' . $targetUser['first_name'] . ' ' . $targetUser['last_name'] . '. A brand-new QR code and setup key are now active.'
        ]);
    }
} catch (Exception $e) {
    jsonOut(['success'=>false, 'message'=>'Database error: ' . $e->getMessage()], 500);
}
