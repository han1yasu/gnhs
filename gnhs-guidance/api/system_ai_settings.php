<?php
require_once __DIR__ . '/../includes/config.php';
$user = requireLogin('admin');
header('Content-Type: application/json; charset=utf-8');

if (!isTopAdminRole($user['role'] ?? '')) {
    jsonOut(['success' => false, 'message' => 'Access denied. Top Admin privileges (Developer or Principal) are required.'], 403);
}

/**
 * Strip any accidental key material from error strings before returning or logging.
 */
function redactGeminiKeyFromError(string $err, string $key): string {
    $clean = trim($err);
    if ($clean === '') return '';
    if ($key !== '') {
        $clean = str_replace([$key, urlencode($key)], '[REDACTED]', $clean);
    }
    return preg_replace('/key=[^&\s]+/i', 'key=[REDACTED]', $clean);
}

/**
 * Probe a single Gemini API key against the specified model without exposing key content.
 */
function testSingleGeminiKeyConnection(string $apiKey, string $model, string $source): array {
    if ($apiKey === '') {
        return [
            'configured'   => false,
            'source'       => 'none',
            'masked'       => '',
            'ok'           => false,
            'http_code'    => 0,
            'latency_ms'   => 0,
            'status_label' => 'Not Configured',
            'error'        => 'No key set in Database override or .env',
        ];
    }

    if (!function_exists('curl_init')) {
        return [
            'configured'   => true,
            'source'       => $source,
            'masked'       => maskApiKeyForDisplay($apiKey),
            'ok'           => false,
            'http_code'    => 0,
            'latency_ms'   => 0,
            'status_label' => 'cURL Missing',
            'error'        => 'PHP cURL extension is unavailable.',
        ];
    }

    $t0 = microtime(true);
    $payload = [
        'contents'         => [['role' => 'user', 'parts' => [['text' => 'Reply OK']]]],
        'generationConfig' => ['maxOutputTokens' => 16, 'temperature' => 0.1],
    ];
    if (!str_contains($model, 'lite')) {
        $payload['generationConfig']['thinkingConfig'] = ['thinkingBudget' => 0];
    }

    $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    ]);

    $response = curl_exec($ch);
    $curlErr  = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $latencyMs = (int)round((microtime(true) - $t0) * 1000);

    $decoded = is_string($response) ? json_decode($response, true) : null;
    $hasText = ($httpCode === 200 && isset($decoded['candidates'][0]['content']['parts'][0]['text']));

    if ($hasText) {
        return [
            'configured'   => true,
            'source'       => $source,
            'masked'       => maskApiKeyForDisplay($apiKey),
            'ok'           => true,
            'http_code'    => $httpCode,
            'latency_ms'   => $latencyMs,
            'status_label' => "Connected ({$latencyMs} ms)",
            'error'        => '',
        ];
    }

    $rawErr = $curlErr !== ''
        ? $curlErr
        : (string)($decoded['error']['message'] ?? ($httpCode ? "HTTP {$httpCode}" : 'No response'));
    $safeErr = redactGeminiKeyFromError(mb_substr($rawErr, 0, 140, 'UTF-8'), $apiKey);

    $label = "Error (HTTP {$httpCode})";
    if ($httpCode === 429) $label = 'Quota / Rate Limited (429)';
    elseif ($httpCode === 401 || $httpCode === 403) $label = 'Invalid / Unauthorized Key';
    elseif ($httpCode === 503) $label = 'Model Busy (503)';
    elseif ($httpCode === 0) $label = 'Connection Timeout';

    return [
        'configured'   => true,
        'source'       => $source,
        'masked'       => maskApiKeyForDisplay($apiKey),
        'ok'           => false,
        'http_code'    => $httpCode,
        'latency_ms'   => $latencyMs,
        'status_label' => $label,
        'error'        => $safeErr,
    ];
}

function upsertSystemSetting(PDO $db, string $key, string $value, bool $encrypt, int $userId): void {
    $stored = $encrypt ? encryptSensitive($value) : $value;
    $stmt = $db->prepare("INSERT INTO system_settings (setting_key, setting_value, is_encrypted, updated_by, updated_at)
        VALUES (?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), is_encrypted = VALUES(is_encrypted), updated_by = VALUES(updated_by), updated_at = NOW()");
    $stmt->execute([$key, $stored, $encrypt ? 1 : 0, $userId]);
}

try {
    $db = getDB();
    ensureSystemSettingsTable($db);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        jsonOut(['success' => true, 'settings' => getMaskedAiSettingsForUi($db, true)]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonOut(['success' => false, 'message' => 'Method not allowed.'], 405);
    }

    $raw = json_decode(file_get_contents('php://input'), true);
    if (!is_array($raw)) {
        $raw = $_POST;
    }
    $action = strtolower(trim((string)($raw['action'] ?? 'save')));
    $allowedModels = array_keys(getAllowedGeminiModels());

    if ($action === 'reset') {
        $db->exec("DELETE FROM system_settings");
        logAuditEvent($db, $user, 'RESET_AI_SETTINGS', 'system_settings', null, 'AI_CONFIG', 'Reset AI & system settings to .env and system defaults');
        jsonOut([
            'success'  => true,
            'message'  => 'Settings reset to .env keys and default configuration.',
            'settings' => getMaskedAiSettingsForUi($db, true),
        ]);
    }

    if ($action === 'test') {
        $cfg = getEffectiveAiRuntimeConfig($db, true);
        $model = trim((string)($raw['gemini_model'] ?? $cfg['gemini_model']));
        if (!in_array($model, $allowedModels, true)) {
            $model = $cfg['gemini_model'];
        }

        $candidatePrimary = trim((string)($raw['primary_api_key'] ?? ''));
        $useTypedPrimary = ($candidatePrimary !== '' && !str_contains($candidatePrimary, '•'));
        $primaryKey = $useTypedPrimary ? $candidatePrimary : $cfg['primary_key'];
        $primarySource = $useTypedPrimary ? 'unsaved_input' : $cfg['primary_source'];

        $candidateBackup = trim((string)($raw['backup_api_key'] ?? ''));
        $useTypedBackup = ($candidateBackup !== '' && !str_contains($candidateBackup, '•'));
        $backupKey = $useTypedBackup ? $candidateBackup : $cfg['backup_key'];
        $backupSource = $useTypedBackup ? 'unsaved_input' : $cfg['backup_source'];

        jsonOut([
            'success' => true,
            'model'   => $model,
            'primary' => testSingleGeminiKeyConnection($primaryKey, $model, $primarySource),
            'backup'  => testSingleGeminiKeyConnection($backupKey, $model, $backupSource),
        ]);
    }

    if ($action !== 'save') {
        jsonOut(['success' => false, 'message' => 'Invalid action specified.'], 400);
    }

    $uid = (int)($user['id'] ?? 0);
    $keySlots = [
        ['input' => 'primary_api_key', 'clear' => 'clear_primary_key', 'setting' => 'gemini_api_key_primary', 'label' => 'Primary key'],
        ['input' => 'backup_api_key',  'clear' => 'clear_backup_key',  'setting' => 'gemini_api_key_backup',  'label' => 'Backup key'],
    ];

    $keyChangeNotes = [];
    foreach ($keySlots as $slot) {
        $shouldClear = !empty($raw[$slot['clear']]);
        $typedVal = trim((string)($raw[$slot['input']] ?? ''));

        if ($shouldClear) {
            $db->prepare("DELETE FROM system_settings WHERE setting_key = ?")->execute([$slot['setting']]);
            $keyChangeNotes[] = "{$slot['label']} reverted to .env";
        } elseif ($typedVal !== '' && !str_contains($typedVal, '•')) {
            if (strlen($typedVal) < 12 || preg_match('/\s/', $typedVal) || isPlaceholderGeminiKey($typedVal)) {
                jsonOut(['success' => false, 'message' => "{$slot['label']} format looks invalid (must be at least 12 characters with no spaces)."], 400);
            }
            upsertSystemSetting($db, $slot['setting'], $typedVal, true, $uid);
            $keyChangeNotes[] = "{$slot['label']} updated (encrypted)";
        }
    }

    $defaults = getSystemSettingsDefaults();
    $model = trim((string)($raw['gemini_model'] ?? $defaults['gemini_model']));
    if (!in_array($model, $allowedModels, true)) {
        jsonOut(['success' => false, 'message' => 'Selected primary Gemini model is not supported.'], 400);
    }

    $fallbackModel = trim((string)($raw['gemini_fallback_model'] ?? $defaults['gemini_fallback_model']));
    if (!in_array($fallbackModel, $allowedModels, true)) {
        jsonOut(['success' => false, 'message' => 'Selected fallback Gemini model is not supported.'], 400);
    }

    $timeoutSec = max(2, min(10, (int)($raw['gemini_timeout_sec'] ?? $defaults['gemini_timeout_sec'])));
    $temperature = round(max(0.0, min(1.0, (float)($raw['gemini_temperature'] ?? $defaults['gemini_temperature']))), 2);

    $nonSecretMap = [
        'gemini_model'                   => $model,
        'gemini_fallback_model'          => $fallbackModel,
        'gemini_timeout_sec'             => (string)$timeoutSec,
        'gemini_temperature'             => number_format($temperature, 2, '.', ''),
        'ai_enable_case_intake'          => !empty($raw['ai_enable_case_intake']) ? '1' : '0',
        'ai_auto_escalate_urgent'        => !empty($raw['ai_auto_escalate_urgent']) ? '1' : '0',
        'ai_enable_referral_summary'     => !empty($raw['ai_enable_referral_summary']) ? '1' : '0',
        'ai_enable_reach_analyzer'       => !empty($raw['ai_enable_reach_analyzer']) ? '1' : '0',
        'ai_enable_resolution_assistant' => !empty($raw['ai_enable_resolution_assistant']) ? '1' : '0',
    ];

    foreach ($nonSecretMap as $k => $v) {
        upsertSystemSetting($db, $k, $v, false, $uid);
    }

    $auditSummary = "Model={$model}, Fallback={$fallbackModel}, Timeout={$timeoutSec}s, Temp={$nonSecretMap['gemini_temperature']}";
    if (!empty($keyChangeNotes)) {
        $auditSummary .= '; ' . implode(', ', $keyChangeNotes);
    }
    logAuditEvent($db, $user, 'UPDATE_AI_SETTINGS', 'system_settings', null, 'AI_CONFIG', $auditSummary);

    jsonOut([
        'success'  => true,
        'message'  => 'AI & system settings saved securely.',
        'settings' => getMaskedAiSettingsForUi($db, true),
    ]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'message' => 'Server error updating AI settings.'], 500);
}
