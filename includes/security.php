<?php
/**
 * GNHS Guidance System — Security, AES-256 Encryption, Audit Trail,
 * Soft-Delete Helpers, Environment Loader & Counselor Workload Balancer.
 */

function loadEnvFile(string $path): void {
    if (!is_file($path) || !is_readable($path)) {
        return;
    }
    $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));
        if (strlen($val) >= 2 && (
            ($val[0] === '"' && $val[strlen($val) - 1] === '"') ||
            ($val[0] === "'" && $val[strlen($val) - 1] === "'")
        )) {
            $val = substr($val, 1, -1);
        }
        if ($key !== '') {
            $_ENV[$key] = $val;
            $_SERVER[$key] = $val;
            @putenv("{$key}={$val}");
        }
    }
}

function getEncryptionKeyBinary(): string {
    $envKey = getenv('APP_ENCRYPTION_KEY');
    if ($envKey === false || $envKey === '') {
        $envKey = $_ENV['APP_ENCRYPTION_KEY'] ?? (defined('APP_ENCRYPTION_KEY') ? (string)constant('APP_ENCRYPTION_KEY') : '');
    }
    $envKey = trim((string)$envKey);
    if ($envKey !== '') {
        if (preg_match('/^[a-f0-9]{64}$/i', $envKey)) {
            $bin = @hex2bin($envKey);
            if ($bin !== false && strlen($bin) === 32) {
                return $bin;
            }
        }
        return hash('sha256', $envKey, true);
    }
    // Environment-derived fallback when .env has not yet been copied on a fresh host
    return hash('sha256', DB_HOST . '|' . DB_NAME . '|' . dirname(__DIR__), true);
}

/**
 * Encrypt sensitive guidance text at rest using AES-256-GCM (Data Privacy Act of 2012).
 */
function encryptSensitive(?string $plaintext): ?string {
    if ($plaintext === null) {
        return null;
    }
    $clean = (string)$plaintext;
    if ($clean === '' || str_starts_with($clean, 'ENCv1:')) {
        return $clean;
    }
    if (!function_exists('openssl_encrypt')) {
        return $clean;
    }
    try {
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($clean, 'aes-256-gcm', getEncryptionKeyBinary(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($ciphertext === false || strlen($tag) !== 16) {
            return $clean;
        }
        return 'ENCv1:' . base64_encode($iv . $tag . $ciphertext);
    } catch (Exception $e) {
        return $clean;
    }
}

/**
 * Transparently decrypt AES-256-GCM ciphertext while preserving backward compatibility with legacy plaintext rows.
 */
function decryptSensitive(?string $value): string {
    if ($value === null || $value === '') {
        return '';
    }
    if (!str_starts_with($value, 'ENCv1:')) {
        return $value;
    }
    if (!function_exists('openssl_decrypt')) {
        return $value;
    }
    $raw = base64_decode(substr($value, 6), true);
    if ($raw === false || strlen($raw) <= 28) {
        return $value;
    }
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $ciphertext = substr($raw, 28);
    $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', getEncryptionKeyBinary(), OPENSSL_RAW_DATA, $iv, $tag);
    return ($plain === false) ? $value : $plain;
}

function decryptRowFields(array $row, array $fields): array {
    foreach ($fields as $f) {
        if (array_key_exists($f, $row) && $row[$f] !== null) {
            $row[$f] = decryptSensitive((string)$row[$f]);
        }
    }
    return $row;
}

function ensureCapstoneSecurityTables(PDO $db): void {
    static $done = false;
    if ($done) return;

    try {
        $db->exec("CREATE TABLE IF NOT EXISTS audit_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT NULL,
            user_name VARCHAR(150) DEFAULT NULL,
            user_role VARCHAR(30) DEFAULT NULL,
            action VARCHAR(60) NOT NULL,
            target_type VARCHAR(40) DEFAULT NULL,
            target_id INT DEFAULT NULL,
            target_ref VARCHAR(60) DEFAULT NULL,
            details TEXT DEFAULT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            user_agent VARCHAR(255) DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX(action),
            INDEX(user_id),
            INDEX(target_type, target_id),
            INDEX(created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Exception $e) {}

    $alters = [
        "ALTER TABLE cases ADD COLUMN IF NOT EXISTS deleted_at DATETIME DEFAULT NULL",
        "ALTER TABLE cases ADD COLUMN IF NOT EXISTS deleted_by INT DEFAULT NULL",
        "ALTER TABLE cases ADD COLUMN IF NOT EXISTS sentiment_label VARCHAR(40) DEFAULT 'neutral'",
        "ALTER TABLE cases ADD COLUMN IF NOT EXISTS sentiment_score INT DEFAULT 0",
        "ALTER TABLE cases ADD COLUMN IF NOT EXISTS sentiment_flags TEXT DEFAULT NULL",
        "ALTER TABLE referrals ADD COLUMN IF NOT EXISTS deleted_at DATETIME DEFAULT NULL",
        "ALTER TABLE referrals ADD COLUMN IF NOT EXISTS deleted_by INT DEFAULT NULL",
        "ALTER TABLE case_notes ADD COLUMN IF NOT EXISTS deleted_at DATETIME DEFAULT NULL",
        "ALTER TABLE counseling_sessions ADD COLUMN IF NOT EXISTS deleted_at DATETIME DEFAULT NULL",
    ];
    foreach ($alters as $sql) {
        try { $db->exec($sql); } catch (Exception $e) {}
    }

    $done = true;
}

function logAuditEvent(
    PDO $db,
    ?array $actor,
    string $action,
    string $targetType = '',
    $targetId = null,
    string $targetRef = '',
    string $details = ''
): void {
    try {
        ensureCapstoneSecurityTables($db);
        $uid = $actor ? (int)($actor['id'] ?? 0) : null;
        $uName = $actor ? trim(($actor['first_name'] ?? '') . ' ' . ($actor['last_name'] ?? '')) : 'System';
        $uRole = $actor['role'] ?? 'system';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);

        $stmt = $db->prepare("INSERT INTO audit_logs
            (user_id, user_name, user_role, action, target_type, target_id, target_ref, details, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $uid ?: null,
            $uName ?: 'System',
            $uRole,
            $action,
            $targetType ?: null,
            $targetId ? (int)$targetId : null,
            $targetRef ?: null,
            $details ?: null,
            $ip ?: null,
            $ua ?: null,
        ]);
    } catch (Exception $e) {}
}

/**
 * Counselor Workload Balancing Algorithm:
 * Counts Pending + Ongoing non-deleted cases per Guidance Counselor and recommends
 * the counselor with the fewest active cases to prevent overload/burnout.
 */
function getCounselorWorkloadList(PDO $db): array {
    ensureCapstoneSecurityTables($db);
    $rows = $db->query("
        SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.position,
               COALESCE(SUM(CASE WHEN c.deleted_at IS NULL AND c.status IN ('pending', 'ongoing') THEN 1 ELSE 0 END), 0) AS active_cases,
               COALESCE(SUM(CASE WHEN c.deleted_at IS NULL AND c.status IN ('resolved', 'closed') THEN 1 ELSE 0 END), 0) AS resolved_cases
        FROM users u
        LEFT JOIN cases c ON c.assigned_to = u.id
        WHERE u.role IN ('admin', 'super_admin') AND COALESCE(u.is_active, 1) = 1
        GROUP BY u.id
        ORDER BY FIELD(u.role, 'admin', 'super_admin'), active_cases ASC, resolved_cases ASC, u.first_name ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    if (empty($rows)) {
        return [];
    }

    // Prefer Guidance Counselors ('admin') first when picking the lowest-workload suggestion
    $candidates = array_filter($rows, fn($r) => $r['role'] === 'admin');
    if (empty($candidates)) {
        $candidates = $rows;
    }
    usort($candidates, function ($a, $b) {
        if ((int)$a['active_cases'] !== (int)$b['active_cases']) {
            return (int)$a['active_cases'] <=> (int)$b['active_cases'];
        }
        return (int)$a['id'] <=> (int)$b['id'];
    });
    $bestId = (int)$candidates[0]['id'];

    foreach ($rows as &$r) {
        $active = (int)$r['active_cases'];
        $r['id'] = (int)$r['id'];
        $r['active_cases'] = $active;
        $r['resolved_cases'] = (int)$r['resolved_cases'];
        $r['full_name'] = trim($r['first_name'] . ' ' . $r['last_name']);
        $r['suggested'] = ($r['id'] === $bestId);
        $r['load_status'] = $active >= 10 ? 'Heavy' : ($active >= 5 ? 'Moderate' : 'Optimal');
    }
    unset($r);

    // Put suggested counselor first, then Guidance Counselors by active_cases ASC, then Top Admins
    usort($rows, function ($a, $b) {
        if ($a['role'] !== $b['role']) {
            return $a['role'] === 'admin' ? -1 : 1;
        }
        if ($a['active_cases'] !== $b['active_cases']) {
            return $a['active_cases'] <=> $b['active_cases'];
        }
        return strcmp($a['full_name'], $b['full_name']);
    });

    return $rows;
}
