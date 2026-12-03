<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../src/PureOTP.php';

startSession();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['success'=>false, 'message'=>'Method not allowed.'], 405);
}

if (empty($_SESSION['pending_user'])) {
    jsonOut(['success'=>false, 'message'=>'Session expired. Please log in again.']);
}

$raw = json_decode(file_get_contents('php://input'), true);
// Handle both JSON payload or standard POST array
$code = $raw['code'] ?? $_POST['code'] ?? '';
$code = preg_replace('/[^0-9]/', '', $code); // Clean input to just digits

if (empty($code) || strlen($code) !== 6) {
    jsonOut(['success'=>false, 'message'=>'Please enter a valid 6-digit code.']);
}

try {
    $db = getDB();
    $userId = $_SESSION['pending_user']['id'];
    
    // Fetch the user's secret and totp_enabled status from the database
    $stmt = $db->prepare("SELECT totp_secret, totp_enabled FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user || empty($user['totp_secret'])) {
        jsonOut(['success'=>false, 'message'=>'2FA is not properly configured for this account.']);
    }

    $secret = trim((string)$user['totp_secret']);

    // Allow +/- 60s clock drift window (2 time steps) so freshly scanned QR/manual authenticator codes validate reliably
    if (PureOTP::verifyCode($secret, $code, 2)) {
        $_SESSION['totp_failed_attempts'] = 0;
        if (empty($user['totp_enabled'])) {
            $db->prepare("UPDATE users SET totp_enabled = 1, totp_reset_requested = 0 WHERE id = ?")->execute([$userId]);
            $_SESSION['pending_user']['totp_enabled'] = 1;
        } else {
            $db->prepare("UPDATE users SET totp_reset_requested = 0 WHERE id = ?")->execute([$userId]);
        }
        $_SESSION['pending_user']['totp_reset_requested'] = 0;

        $_SESSION['user'] = $_SESSION['pending_user'];
        $_SESSION['last_activity'] = time();
        unset($_SESSION['pending_user']);
        logAuditEvent($db, $_SESSION['user'], 'LOGIN_SUCCESS_2FA', 'user', (int)$userId, (string)($_SESSION['user']['id_number'] ?? ''), 'User verified TOTP 2FA and signed in.');
        
        $role = $_SESSION['user']['role'];
        $redirectMap = [
            'student'     => '/gnhs-guidance/pages/student-dashboard.php',
            'teacher'     => '/gnhs-guidance/pages/teacher-dashboard.php',
            'admin'       => '/gnhs-guidance/pages/admin-dashboard.php',
            'super_admin' => '/gnhs-guidance/pages/admin-dashboard.php',
        ];
        
        $redirectUrl = $redirectMap[$role] ?? '/gnhs-guidance/index.html';
        if ($role === 'student' && empty($_SESSION['user']['is_setup_complete'])) {
            $redirectUrl = '/gnhs-guidance/pages/student-setup.php';
        } else if ($role === 'teacher' && empty($_SESSION['user']['is_setup_complete'])) {
            $redirectUrl = '/gnhs-guidance/pages/teacher-setup.php';
        }
        
        jsonOut(['success'=>true, 'redirect'=>$redirectUrl]);
    } else {
        // Security: Limit 2FA token entry to maximum 3 incorrect attempts
        $attempts = (int)($_SESSION['totp_failed_attempts'] ?? 0) + 1;
        $_SESSION['totp_failed_attempts'] = $attempts;
        $maxAttempts = 3;
        if ($attempts >= $maxAttempts) {
            unset($_SESSION['pending_user'], $_SESSION['totp_failed_attempts']);
            logAuditEvent($db, ['id' => (int)$userId, 'role' => 'user'], '2FA_MAX_ATTEMPTS_LOCKOUT', 'user', (int)$userId, '', 'Exceeded 3 incorrect 2FA token verification attempts.');
            jsonOut([
                'success' => false,
                'locked' => true,
                'attempts_remaining' => 0,
                'message' => 'Maximum 3 verification attempts reached. For your security, please return to the login page and sign in again.'
            ]);
        }
        $remaining = $maxAttempts - $attempts;
        jsonOut([
            'success' => false,
            'attempts_remaining' => $remaining,
            'message' => "Incorrect verification code. {$remaining} attempt" . ($remaining > 1 ? 's' : '') . " remaining."
        ]);
    }

} catch (Exception $e) {
    jsonOut(['success'=>false, 'message'=>'Server error: ' . $e->getMessage()], 500);
}



