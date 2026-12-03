<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../src/PureOTP.php';
startSession();
header('Content-Type: application/json');

if (empty($_SESSION['pending_user']['id'])) {
    jsonOut(['success' => false, 'expired' => true, 'message' => 'Pending 2FA session expired.']);
}

try {
    $db = getDB();
    $userId = (int)$_SESSION['pending_user']['id'];
    $stmt = $db->prepare("SELECT email, totp_secret, totp_enabled, totp_reset_requested FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$u) {
        jsonOut(['success' => false, 'expired' => true, 'message' => 'Account not found.']);
    }

    $secret = trim((string)($u['totp_secret'] ?? ''));
    if ($secret === '') {
        $secret = PureOTP::generateSecret(16);
        $db->prepare("UPDATE users SET totp_secret = ? WHERE id = ?")->execute([$secret, $userId]);
    }
    $_SESSION['pending_user']['totp_secret'] = $secret;
    $_SESSION['pending_user']['totp_enabled'] = (int)!empty($u['totp_enabled']);
    $_SESSION['pending_user']['totp_reset_requested'] = (int)!empty($u['totp_reset_requested']);

    // If admin approved reset, clear any prior OTP retry counter so user gets a clean attempt window
    if (empty($u['totp_enabled']) && empty($u['totp_reset_requested'])) {
        $_SESSION['totp_failed_attempts'] = 0;
    }

    $label = rawurlencode('GNHS Guidance System:' . ($u['email'] ?? ''));
    $issuer = rawurlencode('GNHS Guidance System');
    $otpauth = "otpauth://totp/{$label}?secret={$secret}&issuer={$issuer}&algorithm=SHA1&digits=6&period=30";
    $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($otpauth);

    jsonOut([
        'success' => true,
        'totp_enabled' => !empty($u['totp_enabled']),
        'totp_reset_requested' => !empty($u['totp_reset_requested']),
        'secret' => $secret,
        'secret_formatted' => trim(chunk_split($secret, 4, ' ')),
        'otpauth' => $otpauth,
        'qr_url' => $qrUrl,
    ]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'message' => $e->getMessage()], 500);
}
