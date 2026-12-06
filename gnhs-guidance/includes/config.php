<?php
// ── GNHS Guidance System — Config & DB ────────────────────────
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/security.php';

// 1. Load .env configuration files first (API keys & encryption secret stay outside PHP files)
$docRoot = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
$dotEnvLocations = array_filter([
    dirname(__DIR__) . '/.env',
    dirname(__DIR__, 2) . '/.env',
    dirname(__DIR__, 3) . '/.env',
    $docRoot !== '' ? $docRoot . '/.env' : '',
    $docRoot !== '' ? $docRoot . '/gnhs-guidance/.env' : '',
    $docRoot !== '' ? dirname($docRoot) . '/.env' : '',
]);
$dotEnvLoaded = false;
foreach ($dotEnvLocations as $dotEnvPath) {
    if (!empty($dotEnvPath) && @is_file($dotEnvPath) && @is_readable($dotEnvPath)) {
        loadEnvFile($dotEnvPath);
        $dotEnvLoaded = true;
        break;
    }
}

// 2. Fallback to env.php only when .env is absent on a host without .env support
if (!$dotEnvLoaded) {
    $envLocations = [
        __DIR__ . '/env.php',
        dirname(__DIR__) . '/includes/env.php',
        dirname(__DIR__, 2) . '/includes/env.php',
        ($_SERVER['DOCUMENT_ROOT'] ?? '') . '/includes/env.php',
        ($_SERVER['DOCUMENT_ROOT'] ?? '') . '/gnhs-guidance/includes/env.php',
    ];
    foreach ($envLocations as $envPath) {
        if (!empty($envPath) && file_exists($envPath)) {
            require_once $envPath;
            break;
        }
    }
}

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'gnhs_guidance');

function isMysqlGoneAwayError(Throwable $e): bool {
    $msg = strtolower($e->getMessage());
    return str_contains($msg, '2006')
        || str_contains($msg, 'gone away')
        || str_contains($msg, 'lost connection')
        || str_contains($msg, '2013');
}

function getDB(bool $forceReconnect = false): PDO {
    static $pdo = null;
    if ($forceReconnect) {
        $pdo = null;
    }
    if (!$pdo) {
        $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        if (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
            $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET time_zone = '+08:00'";
        }
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        try {
            $pdo->exec("SET time_zone = '+08:00'");
        } catch(Exception $e) {}

        // Run heavy schema/data migrations only once per environment
        $schemaFlag = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gnhs_schema_v9_' . md5(__DIR__ . DB_NAME) . '.flag';
        if (!file_exists($schemaFlag)) {
        // Ensure database timestamps match Philippine Standard Time (PHT, UTC+8)
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS system_migrations (migration_key VARCHAR(100) PRIMARY KEY, migrated_at DATETIME)");
            $migrated = $pdo->query("SELECT 1 FROM system_migrations WHERE migration_key = 'fix_utc_messages_to_pht_v1'")->fetch();
            if (!$migrated) {
                $pdo->exec("UPDATE case_messages SET created_at = DATE_ADD(created_at, INTERVAL 8 HOUR) WHERE created_at <= DATE_SUB(NOW(), INTERVAL 7 HOUR) AND created_at >= '2026-11-08 00:00:00'");
                $pdo->exec("UPDATE case_messages SET read_at = DATE_ADD(read_at, INTERVAL 8 HOUR) WHERE read_at IS NOT NULL AND read_at <= DATE_SUB(NOW(), INTERVAL 7 HOUR) AND read_at >= '2026-11-08 00:00:00'");
                $pdo->exec("UPDATE referral_messages SET created_at = DATE_ADD(created_at, INTERVAL 8 HOUR) WHERE created_at <= DATE_SUB(NOW(), INTERVAL 7 HOUR) AND created_at >= '2026-11-08 00:00:00'");
                $pdo->exec("UPDATE referral_messages SET read_at = DATE_ADD(read_at, INTERVAL 8 HOUR) WHERE read_at IS NOT NULL AND read_at <= DATE_SUB(NOW(), INTERVAL 7 HOUR) AND read_at >= '2026-11-08 00:00:00'");
                $pdo->exec("INSERT INTO system_migrations (migration_key, migrated_at) VALUES ('fix_utc_messages_to_pht_v1', NOW())");
            }
        } catch(Exception $e) {}
        // Normalize em dash (–) to hyphen (-) in grade_section — run silently once
        try {
            $pdo->exec("UPDATE users SET grade_section = REPLACE(grade_section, ' – ', ' - ') WHERE grade_section LIKE '%–%'");
            $pdo->exec("UPDATE referrals SET grade_section = REPLACE(grade_section, ' – ', ' - ') WHERE grade_section LIKE '%–%'");
        } catch(Exception $e) {}

        // Ensure password_resets table exists with enough capacity for verified reset tokens
        $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(100) NOT NULL,
            token VARCHAR(128) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX(email)
        )");
        try { $pdo->exec("ALTER TABLE password_resets MODIFY COLUMN token VARCHAR(128) NOT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS middle_name VARCHAR(50) DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS suffix VARCHAR(10) DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS age INT DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS position VARCHAR(100) DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS contact_number VARCHAR(30) DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_setup_complete TINYINT(1) DEFAULT 0"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_secret VARCHAR(64) DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_enabled TINYINT(1) DEFAULT 0"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_reset_requested TINYINT(1) DEFAULT 0"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS failed_attempts INT DEFAULT 0"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS lockout_until DATETIME DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS security_question_1 VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS security_answer_1 VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS security_question_2 VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS security_answer_2 VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE cases ADD COLUMN IF NOT EXISTS is_against_adviser TINYINT(1) DEFAULT 0"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE cases ADD COLUMN IF NOT EXISTS reported_teacher_name VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE cases ADD COLUMN IF NOT EXISTS reopen_reason TEXT DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE cases ADD COLUMN IF NOT EXISTS reopened_at DATETIME DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE referrals ADD COLUMN IF NOT EXISTS reopen_reason TEXT DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE referrals ADD COLUMN IF NOT EXISTS reopened_at DATETIME DEFAULT NULL"); } catch(Exception $e){}
        try { ensureReferralNotesTable($pdo); } catch(Exception $e){}
        try { ensureExternalReferralsTable($pdo); } catch(Exception $e){}
        try { ensureCapstoneSecurityTables($pdo); } catch(Exception $e){}
        try {
            $m2 = $pdo->query("SELECT 1 FROM system_migrations WHERE migration_key = 'cleanup_statuses_and_admins_v3'")->fetch();
            if (!$m2) {
                $pdo->exec("UPDATE cases SET status='ongoing' WHERE status='under_review'");
                $pdo->exec("UPDATE referrals SET status='ongoing' WHERE status='under_review'");
                $pdo->exec("UPDATE referrals SET status='resolved' WHERE status='closed'");
                $pdo->exec("UPDATE users SET position='Guidance Counselor' WHERE role='admin' AND (position IS NULL OR TRIM(position)='')");
                require_once __DIR__ . '/../src/PureOTP.php';
                $seedAdmins = [
                    ['School', 'Principal', 'principal@gnhsguidance.com', 'ADMIN-PRINCIPAL-01', 'Principal@2026', 'Principal', 'SP'],
                    ['System', 'Developer', 'developer@gnhsguidance.com', 'ADMIN-DEV-01', 'Developer@2026', 'Developer', 'SD'],
                ];
                foreach ($seedAdmins as $sa) {
                    $chk = $pdo->prepare("SELECT id FROM users WHERE LOWER(email)=LOWER(?) OR id_number=? LIMIT 1");
                    $chk->execute([$sa[2], $sa[3]]);
                    if (!$chk->fetch()) {
                        $ins = $pdo->prepare("INSERT INTO users (first_name, last_name, email, id_number, password, role, position, avatar_initials, totp_secret, totp_enabled, is_setup_complete, is_active) VALUES (?, ?, ?, ?, ?, 'admin', ?, ?, ?, 0, 1, 1)");
                        $ins->execute([$sa[0], $sa[1], $sa[2], $sa[3], password_hash($sa[4], PASSWORD_BCRYPT), $sa[5], $sa[6], PureOTP::generateSecret(16)]);
                    }
                }
                $pdo->exec("INSERT INTO system_migrations (migration_key, migrated_at) VALUES ('cleanup_statuses_and_admins_v3', NOW())");
            }
        } catch(Exception $e){}
        try {
            $m4 = $pdo->query("SELECT 1 FROM system_migrations WHERE migration_key = 'cleanup_statuses_and_admins_v4'")->fetch();
            if (!$m4) {
                $pdo->exec("ALTER TABLE users MODIFY COLUMN role VARCHAR(30) NOT NULL DEFAULT 'student'");
                $pdo->exec("UPDATE users SET position='Guidance Counselor' WHERE role='admin' AND LOWER(email) NOT IN ('principal@gnhsguidance.com','developer@gnhsguidance.com') AND (position IS NULL OR TRIM(position)='' OR position IN ('Principal','Developer'))");
                require_once __DIR__ . '/../src/PureOTP.php';
                $topAdmins = [
                    ['School', 'Principal', 'principal@gnhsguidance.com', 'ADMIN-PRINCIPAL-01', 'Principal@2026', 'Principal', 'SP'],
                    ['System', 'Developer', 'developer@gnhsguidance.com', 'ADMIN-DEV-01', 'Developer@2026', 'Developer', 'SD'],
                ];
                foreach ($topAdmins as $ta) {
                    $chk = $pdo->prepare("SELECT id FROM users WHERE LOWER(email)=LOWER(?) OR id_number=? LIMIT 1");
                    $chk->execute([$ta[2], $ta[3]]);
                    $existing = $chk->fetch();
                    if ($existing) {
                        $pdo->prepare("UPDATE users SET role='super_admin', position=?, is_active=1 WHERE id=?")->execute([$ta[5], $existing['id']]);
                    } else {
                        $ins = $pdo->prepare("INSERT INTO users (first_name, last_name, email, id_number, password, role, position, avatar_initials, totp_secret, totp_enabled, is_setup_complete, is_active) VALUES (?, ?, ?, ?, ?, 'super_admin', ?, ?, ?, 0, 1, 1)");
                        $ins->execute([$ta[0], $ta[1], $ta[2], $ta[3], password_hash($ta[4], PASSWORD_BCRYPT), $ta[5], $ta[6], PureOTP::generateSecret(16)]);
                    }
                }
                $pdo->exec("INSERT INTO system_migrations (migration_key, migrated_at) VALUES ('cleanup_statuses_and_admins_v4', NOW())");
            }
        } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE case_messages ADD COLUMN IF NOT EXISTS read_at DATETIME DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE referral_messages ADD COLUMN IF NOT EXISTS read_at DATETIME DEFAULT NULL"); } catch(Exception $e){}
        try {
            $hasStudentId = $pdo->query("SHOW COLUMNS FROM referrals LIKE 'student_id'")->fetch();
            if (!$hasStudentId) {
                $pdo->exec("ALTER TABLE referrals ADD COLUMN student_id INT(11) NULL DEFAULT NULL AFTER teacher_id");
            }
        } catch(Exception $e){}
        try {
            $hasRefId = $pdo->query("SHOW COLUMNS FROM counseling_sessions LIKE 'referral_id'")->fetch();
            if (!$hasRefId) {
                $pdo->exec("ALTER TABLE counseling_sessions ADD COLUMN referral_id INT(11) NULL DEFAULT NULL AFTER case_id");
            }
        } catch(Exception $e){}
        try {
            $hasMeetingLink = $pdo->query("SHOW COLUMNS FROM counseling_sessions LIKE 'meeting_link'")->fetch();
            if (!$hasMeetingLink) {
                $pdo->exec("ALTER TABLE counseling_sessions ADD COLUMN meeting_link VARCHAR(255) NULL DEFAULT NULL AFTER location");
            }
        } catch(Exception $e){}
        try {
            $pdo->exec("ALTER TABLE counseling_sessions MODIFY COLUMN case_id INT(11) NULL DEFAULT NULL");
        } catch(Exception $e){}
        try {
            $hasIdx = $pdo->query("SHOW INDEX FROM users WHERE Key_name = 'uq_id_number'")->fetch();
            if (!$hasIdx) {
                $pdo->exec("ALTER TABLE users ADD UNIQUE KEY uq_id_number (id_number)");
            }
        } catch(Exception $e){}
        try {
            $hasEmailIdx = $pdo->query("SHOW INDEX FROM users WHERE Key_name = 'uq_email'")->fetch();
            if (!$hasEmailIdx) {
                $pdo->exec("ALTER TABLE users ADD UNIQUE KEY uq_email (email)");
            }
        } catch(Exception $e){}
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS password_reset_requests (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                email VARCHAR(150) NOT NULL,
                id_number VARCHAR(50) DEFAULT NULL,
                full_name VARCHAR(150) NOT NULL,
                role VARCHAR(30) DEFAULT 'student',
                grade_section VARCHAR(100) DEFAULT NULL,
                security_verified TINYINT(1) DEFAULT 1,
                status VARCHAR(30) DEFAULT 'pending',
                temp_password VARCHAR(255) DEFAULT NULL,
                admin_notes TEXT DEFAULT NULL,
                reviewed_by INT DEFAULT NULL,
                reviewed_at DATETIME DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX(user_id),
                INDEX(email),
                INDEX(status)
            )");
        } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar_photo VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS advisory_class VARCHAR(60) DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS birthday DATE DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE referrals ADD COLUMN IF NOT EXISTS ai_summary TEXT DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE cases ADD COLUMN IF NOT EXISTS is_follow_up TINYINT(1) DEFAULT 0"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE cases ADD COLUMN IF NOT EXISTS follow_up_msg TEXT DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE cases ADD COLUMN IF NOT EXISTS follow_up_date DATETIME DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE counseling_sessions ADD COLUMN IF NOT EXISTS session_type VARCHAR(50) DEFAULT 'in-person'"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE counseling_sessions ADD COLUMN IF NOT EXISTS location VARCHAR(100) DEFAULT 'Guidance Office'"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE cases ADD COLUMN IF NOT EXISTS resolution TEXT DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE cases ADD COLUMN IF NOT EXISTS resolution_process VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE cases ADD COLUMN IF NOT EXISTS sanctions TEXT DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE cases ADD COLUMN IF NOT EXISTS resolved_at DATETIME DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE counseling_sessions ADD COLUMN IF NOT EXISTS notes TEXT DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE counseling_sessions ADD COLUMN IF NOT EXISTS started_at DATETIME DEFAULT NULL"); } catch(Exception $e){}
        try { $pdo->exec("ALTER TABLE counseling_sessions ADD COLUMN IF NOT EXISTS ended_at DATETIME DEFAULT NULL"); } catch(Exception $e){}
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS referral_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                referral_id INT NOT NULL,
                user_id INT NOT NULL,
                message TEXT NOT NULL,
                is_read TINYINT(1) DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX(referral_id),
                INDEX(user_id)
            )");
            $pdo->exec("ALTER TABLE referral_messages ADD COLUMN IF NOT EXISTS is_read TINYINT(1) DEFAULT 0");
        } catch(Exception $e) {}
        @file_put_contents($schemaFlag, date('c'));
        }
    }
    return $pdo;
}

function ensureLiveDB(): PDO {
    try {
        $pdo = getDB();
        $pdo->query("SELECT 1");
        return $pdo;
    } catch (Throwable $e) {
        return getDB(true);
    }
}

function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    // Check 15-minute inactivity timeout if a user is logged in
    checkSessionTimeout();
}

function checkSessionTimeout(): void {
    if (session_status() === PHP_SESSION_NONE || empty($_SESSION['user'])) {
        return;
    }
    $script = basename($_SERVER['PHP_SELF'] ?? '');
    $now = time();
    $last = (int)($_SESSION['last_activity'] ?? $now);

    // Allow keep_alive.php to renew the active session even right up to/during tab wake from the 60s prompt
    if ($script === 'keep_alive.php') {
        if (($now - $last) < 1800) {
            $_SESSION['last_activity'] = $now;
            return;
        }
    }

    // Do not destroy session from passive 6s/12s notification polling while user may be responding to 60s prompt
    $timeoutSeconds = in_array($script, ['get_notifications.php'], true) ? 1800 : 960;

    if (($now - $last) >= $timeoutSeconds) {
        $_SESSION = [];
        session_destroy();
        $isApi = (!empty($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))
              || (!empty($_SERVER['PHP_SELF']) && str_contains($_SERVER['PHP_SELF'], '/api/'));
        if ($isApi) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'timeout' => true, 'message' => 'Session expired due to 15 minutes of inactivity. Please log in again.']);
            exit;
        }
        $isDouble = str_contains($_SERVER['REQUEST_URI'] ?? '', '/gnhs-guidance/gnhs-guidance/');
        $loginUrl = $isDouble ? '/gnhs-guidance/gnhs-guidance/index.html?reason=timeout' : '/gnhs-guidance/index.html?reason=timeout';
        header('Location: ' . $loginUrl);
        exit;
    }

    // Do not let passive background notification polling reset the inactivity timer
    if ($script !== 'get_notifications.php') {
        $_SESSION['last_activity'] = $now;
    }
}

function ensureReferralNotesTable(PDO $db): void {
    static $done = false;
    if ($done) return;
    $db->exec("CREATE TABLE IF NOT EXISTS referral_notes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        referral_id INT NOT NULL,
        author_id INT NOT NULL,
        note_type VARCHAR(50) NOT NULL DEFAULT 'session_note',
        content TEXT NOT NULL,
        is_visible_to_student TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX(referral_id),
        INDEX(author_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    $done = true;
}

function ensureExternalReferralsTable(PDO $db): void {
    static $done = false;
    if ($done) return;
    $db->exec("CREATE TABLE IF NOT EXISTS external_referrals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        source_type VARCHAR(20) NOT NULL,
        source_id INT NOT NULL,
        reference_number VARCHAR(50) NOT NULL,
        student_id INT DEFAULT NULL,
        student_name VARCHAR(150) NOT NULL,
        grade_section VARCHAR(100) DEFAULT NULL,
        reach_decision VARCHAR(30) NOT NULL DEFAULT 'outside_reach',
        referral_reason TEXT NOT NULL,
        destination VARCHAR(180) NOT NULL,
        recipient_name VARCHAR(180) DEFAULT NULL,
        referral_date DATE NOT NULL,
        guidance_remarks TEXT DEFAULT NULL,
        status VARCHAR(30) NOT NULL DEFAULT 'referred',
        followup_notes TEXT DEFAULT NULL,
        outcome TEXT DEFAULT NULL,
        ai_analysis TEXT DEFAULT NULL,
        created_by INT NOT NULL,
        updated_by INT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_source (source_type, source_id),
        INDEX(status),
        INDEX(referral_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    try { $db->exec("ALTER TABLE cases ADD COLUMN IF NOT EXISTS guidance_scope VARCHAR(30) DEFAULT NULL"); } catch (Exception $e) {}
    try { $db->exec("ALTER TABLE referrals ADD COLUMN IF NOT EXISTS guidance_scope VARCHAR(30) DEFAULT NULL"); } catch (Exception $e) {}
    $done = true;
}

function isTopAdminRole(?string $role): bool {
    return $role === 'super_admin';
}

function isAdminRole(?string $role): bool {
    return in_array($role, ['admin', 'super_admin'], true);
}

function requireLogin($role = ''): array {
    startSession();
    checkSessionTimeout();
    if (empty($_SESSION['user'])) {
        $isJson = (!empty($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))
               || (!empty($_SERVER['PHP_SELF']) && str_contains($_SERVER['PHP_SELF'], '/api/'));
        if ($isJson) {
            jsonOut(['success' => false, 'message' => 'Unauthorized. Please log in.'], 401);
        } else {
            header('Location: /gnhs-guidance/index.html'); exit;
        }
    }
    $u = $_SESSION['user'];
    if (!empty($role)) {
        $allowed = is_array($role) ? $role : array_map('trim', explode(',', $role));
        if ($role === 'staff') {
            $allowed = ['super_admin', 'admin', 'teacher'];
        } elseif (in_array('admin', $allowed, true) && !in_array('super_admin', $allowed, true)) {
            $allowed[] = 'super_admin';
        }
        if (!in_array($u['role'], $allowed)) {
            $isJson = (!empty($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))
                   || (!empty($_SERVER['PHP_SELF']) && str_contains($_SERVER['PHP_SELF'], '/api/'));
            if ($isJson) {
                jsonOut(['success' => false, 'message' => 'Access restricted for your account role.'], 403);
            } else {
                $homeMap = [
                    'student'     => '/gnhs-guidance/pages/student-dashboard.php',
                    'teacher'     => '/gnhs-guidance/pages/teacher-dashboard.php',
                    'admin'       => '/gnhs-guidance/pages/admin-dashboard.php',
                    'super_admin' => '/gnhs-guidance/pages/admin-dashboard.php',
                ];
                $dest = $homeMap[$u['role']] ?? '/gnhs-guidance/index.html';
                header("Location: $dest");
                exit;
            }
        }
    }

    if ($u['role'] === 'student' && empty($u['is_setup_complete']) && basename($_SERVER['PHP_SELF']) !== 'student-setup.php' && strpos($_SERVER['PHP_SELF'], '/api/') === false) {
        header('Location: student-setup.php'); exit;
    }
    if ($u['role'] === 'teacher' && empty($u['is_setup_complete']) && basename($_SERVER['PHP_SELF']) !== 'teacher-setup.php' && strpos($_SERVER['PHP_SELF'], '/api/') === false) {
        header('Location: teacher-setup.php'); exit;
    }

    // Always refresh avatar_photo and advisory_class from DB so changes persist across pages
    try {
        $db   = getDB();
        $fresh = $db->prepare("SELECT role, position, avatar_photo, advisory_class, avatar_initials, first_name, last_name, grade_section FROM users WHERE id=? LIMIT 1");
        $fresh->execute([$u['id']]);
        $row = $fresh->fetch();
        if ($row) {
            $_SESSION['user']['role']            = $row['role'];
            $_SESSION['user']['position']        = $row['position'] ?? null;
            $_SESSION['user']['avatar_photo']    = $row['avatar_photo']   ?? null;
            $_SESSION['user']['advisory_class']  = $row['advisory_class'] ?? null;
            $_SESSION['user']['avatar_initials'] = $row['avatar_initials'] ?: strtoupper($row['first_name'][0].($row['last_name'][0]??''));
            $_SESSION['user']['first_name']      = $row['first_name'];
            $_SESSION['user']['last_name']       = $row['last_name'];
            if (!empty($row['grade_section'])) {
                $_SESSION['user']['grade_section'] = $row['grade_section'];
            }
            $u = $_SESSION['user'];
        }
    } catch(Exception $e) {
        // Fail silently — don't break login over this
    }

    return $u;
}

function jsonOut(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        $json = json_encode(['success' => false, 'message' => 'Response encoding error.']);
    }
    echo $json;
    exit;
}

function generateCaseNumber(?PDO $db = null): string {
    $db = $db ?: ensureLiveDB();
    // Use MAX of existing number part to avoid duplicates even after deletions
    $max = (int)$db->query("SELECT COALESCE(MAX(CAST(SUBSTRING(case_number, 3) AS UNSIGNED)), 0) FROM cases")->fetchColumn();
    $next = $max + 1;
    // Loop until we find a number not already in use (safety check)
    $chk = $db->prepare("SELECT COUNT(*) FROM cases WHERE case_number = ?");
    do {
        $candidate = 'C-' . str_pad($next, 4, '0', STR_PAD_LEFT);
        $chk->execute([$candidate]);
        $exists = (int)$chk->fetchColumn();
        if ($exists) $next++;
    } while ($exists);
    return $candidate;
}

function generateRefNumber(?PDO $db = null): string {
    $db = $db ?: ensureLiveDB();
    // Use MAX of existing number part to avoid duplicates even after deletions
    $max = (int)$db->query("SELECT COALESCE(MAX(CAST(SUBSTRING(ref_number, 3) AS UNSIGNED)), 0) FROM referrals")->fetchColumn();
    $next = $max + 1;
    $chk = $db->prepare("SELECT COUNT(*) FROM referrals WHERE ref_number = ?");
    do {
        $candidate = 'R-' . str_pad($next, 4, '0', STR_PAD_LEFT);
        $chk->execute([$candidate]);
        $exists = (int)$chk->fetchColumn();
        if ($exists) $next++;
    } while ($exists);
    return $candidate;
}

function containsProfanity(string $text): bool {
    // List of common profanities and bad words in English and Tagalog
    $badWords = [
        'fuck', 'shit', 'bitch', 'asshole', 'cunt', 'dick', 'pussy', 'whore',
        'slut', 'bastard', 'motherfucker', 'fag', 'nigger', 'nigga', 'bullshit',
        'putangina', 'gago', 'tarantado', 'bobo', 'tangina', 'puta', 'ulol', 'pota', 'gaga',
        'inamo', 'bobo', 'tanga', 'inutil'
    ];
    $text = strtolower($text);
    foreach ($badWords as $word) {
        if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $text)) {
            return true;
        }
    }
    return false;
}

/**
 * Normalizes uploaded/CSV/form text to clean UTF-8, recovering Windows-1252 bytes
 * or double-encoded mojibake (e.g. "NuÃ±ez" -> "Nuñez") and stripping UTF-8 BOM.
 */
function normalizeUtf8String(string $str): string {
    if ($str === '') return '';
    // Strip UTF-8 BOM if present
    $str = preg_replace('/^\xEF\xBB\xBF/', '', $str);

    // If raw bytes are not valid UTF-8 (e.g. ANSI / Windows-1252 CSV from Excel), convert to UTF-8
    if (!mb_check_encoding($str, 'UTF-8')) {
        $converted = @mb_convert_encoding($str, 'UTF-8', 'Windows-1252');
        if ($converted !== false && $converted !== '') {
            $str = $converted;
        }
    }

    // Repair double-encoded UTF-8 sequences (e.g. "NuÃ±ez" -> "Nuñez")
    if (preg_match('/(?:Ã[\x80-\xBF]|Â[\x80-\xBF]|Ã\x{0091}|Ã±|Ã¡|Ã©|Ã­|Ã³|Ãº)/u', $str)) {
        $decoded = @mb_convert_encoding($str, 'Windows-1252', 'UTF-8');
        if ($decoded !== false && $decoded !== '' && mb_check_encoding($decoded, 'UTF-8') && $decoded !== $str) {
            // Confirm decoded version preserves printable content without introducing replacement chars
            if (!str_contains($decoded, '?') || str_contains($str, '?')) {
                $str = $decoded;
            }
        }
    }

    return $str;
}

/**
 * Validates text entries for concerns and referrals.
 * Enforces:
 * 1. Minimum character length (default 30 characters)
 * 2. Maximum word limit ceiling (default 400 words)
 * 3. Detection and rejection of placeholder/Lorem Ipsum, spam, random letters, gibberish, repeated characters, and meaningless text
 * 4. Allows valid short reports in English and Filipino
 */
function validateContentQuality(string $text, int $minChars = 30, int $maxWords = 400, int $minWords = 0): array {
    $clean = trim($text);
    $charCount = mb_strlen($clean);

    if ($charCount < $minChars) {
        return [
            'valid'   => false,
            'message' => "Description must be at least {$minChars} characters long to provide sufficient detail (currently {$charCount} characters)."
        ];
    }

    $words = preg_split('/\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY);
    $wordCount = count($words);

    if ($minWords > 0 && $wordCount < $minWords) {
        return [
            'valid'   => false,
            'message' => "Description must be at least {$minWords} words long (currently {$wordCount} words). Please elaborate on your concern."
        ];
    }

    if ($wordCount > $maxWords) {
        return [
            'valid'   => false,
            'message' => "Description must not exceed {$maxWords} words (currently {$wordCount} words)."
        ];
    }

    // 0a. Reject Lorem Ipsum and boilerplate placeholder text immediately
    if (preg_match('/\b(lorem\s+ipsum|dolor\s+sit\s+amet|consectetur\s+adipiscing|eiusmod\s+tempor|incididunt\s+ut\s+labore|et\s+dolore\s+magna|quis\s+nostrud\s+exercitation|ullamco\s+laboris|duis\s+aute\s+irure|excepteur\s+sint\s+occaecat|sunt\s+in\s+culpa|the\s+quick\s+brown\s+fox|jumps\s+over\s+the\s+lazy\s+dog)\b/iu', $clean)) {
        return [
            'valid'   => false,
            'message' => 'Placeholder text (such as Lorem Ipsum) is not accepted. Please write a genuine description in your own words.'
        ];
    }

    // 0b. Reject excessive symbols / non-alphanumeric noise
    $nonWsLen = mb_strlen(preg_replace('/\s+/u', '', $clean));
    if ($nonWsLen >= 10) {
        $alnumCount = mb_strlen(preg_replace('/[^a-zA-Z0-9\p{L}]/u', '', $clean));
        if (($alnumCount / $nonWsLen) < 0.55) {
            return [
                'valid'   => false,
                'message' => 'Entry contains excessive symbols or non-text characters. Please write clear sentences.'
            ];
        }
    }

    // 1. Single character repeated 5 or more times consecutively (e.g. 'aaaaa', 'zzzzz', '.....')
    if (preg_match('/(.)\1{4,}/u', $clean)) {
        return [
            'valid'   => false,
            'message' => 'Entry contains repeated characters or symbols. Please provide a clear and meaningful description.'
        ];
    }

    // 2. Repeating pattern / keyboard spam (e.g. 'asdfasdfasdf', '123123123', 'hahahahahaha')
    if (preg_match('/(.{2,8})\1{3,}/ui', $clean)) {
        return [
            'valid'   => false,
            'message' => 'Entry contains repeated patterns or spam text. Please describe your concern in natural words.'
        ];
    }

    // 2b. Triple identical adjacent words (e.g. 'spam spam spam', 'poop poop poop')
    if (preg_match('/\b([a-zA-Z0-9]{2,})\s+\1\s+\1\b/iu', $clean)) {
        return [
            'valid'   => false,
            'message' => 'Entry contains repeatedly pasted spam words. Please provide a genuine, meaningful description.'
        ];
    }

    // 2c. Spam / placeholder / juvenile filler tokens ratio
    $spamLexicon = [
        'lorem', 'ipsum', 'dolor', 'amet', 'consectetur', 'adipiscing', 'elit', 'eiusmod', 'tempor',
        'incididunt', 'labore', 'dolore', 'magna', 'aliqua', 'enim', 'minim', 'veniam', 'quis',
        'nostrud', 'exercitation', 'ullamco', 'laboris', 'nisi', 'aliquip', 'commodo', 'consequat',
        'irure', 'reprehenderit', 'voluptate', 'velit', 'esse', 'cillum', 'fugiat', 'nulla',
        'pariatur', 'excepteur', 'occaecat', 'cupidatat', 'proident', 'culpa', 'deserunt', 'mollit',
        'poop', 'poops', 'poopoo', 'peepee', 'fart', 'farts', 'crap', 'blah', 'blabla', 'bleh',
        'spam', 'spams', 'spamming', 'asdf', 'qwer', 'zxcv', 'hjkl', 'foo', 'bar', 'baz', 'qux',
        'placeholder', 'dummy', 'skibidi', 'gyatt'
    ];
    $junkHits = 0;
    foreach ($words as $w) {
        $tok = strtolower(preg_replace('/[^a-zA-Z]/', '', $w));
        if ($tok !== '' && in_array($tok, $spamLexicon, true)) {
            $junkHits++;
        }
    }
    if ($junkHits >= 3 || ($wordCount > 0 && ($junkHits / $wordCount) >= 0.30 && $junkHits >= 2) || ($wordCount <= 4 && $junkHits >= 1)) {
        return [
            'valid'   => false,
            'message' => 'Entry contains placeholder, nonsense, or spam wording. Please submit a genuine and respectful description.'
        ];
    }

    // 3. Vowel-to-consonant ratio check for sufficiently long letter sequences
    $lettersOnly = preg_replace('/[^a-zA-Z]/', '', $clean);
    $letterLen = strlen($lettersOnly);
    if ($letterLen >= 16) {
        $vowelsCount = preg_match_all('/[aeiouAEIOU]/', $lettersOnly);
        $vowelRatio = $vowelsCount / $letterLen;
        if ($vowelRatio < 0.15) {
            return [
                'valid'   => false,
                'message' => 'Entry contains mostly random consonants or meaningless characters. Please write meaningful sentences.'
            ];
        }
        if ($vowelRatio > 0.85) {
            return [
                'valid'   => false,
                'message' => 'Entry contains abnormal character patterns. Please describe your concern clearly.'
            ];
        }
    }

    // 4. Repeated word ratio (e.g. 'help help help help help help help help')
    if ($wordCount >= 6) {
        $lowerWords = array_map('mb_strtolower', $words);
        $uniqueWords = array_unique($lowerWords);
        if (count($uniqueWords) / $wordCount < 0.40) {
            return [
                'valid'   => false,
                'message' => 'Entry contains excessively repeated words. Please provide a complete and meaningful report.'
            ];
        }
    }

    // 5. Individual word gibberish and keyboard mash inspection
    $gibberishWords = 0;
    $checkedWords = 0;
    $keyboardPatterns = [
        'asdfgh', 'sdfghj', 'dfghjk', 'fghjkl',
        'qwerty', 'wertyu', 'ertyui', 'rtyuio', 'tyuiop',
        'zxcvbn', 'xcvbnm', 'lkjhgf', 'kjhgfd', 'jhgfdsa'
    ];

    foreach ($words as $w) {
        $wClean = preg_replace('/[^a-zA-Z]/', '', $w);
        if (strlen($wClean) >= 4) {
            $checkedWords++;
            $wLower = strtolower($wClean);
            $isWordGibberish = false;

            // Check keyboard mash sequence
            foreach ($keyboardPatterns as $kp) {
                if (str_contains($wLower, $kp)) {
                    $isWordGibberish = true;
                    break;
                }
            }

            // Extreme consonant cluster (6+ consecutive consonants like 'sdfghj', 'kjsdhf', 'bcdfgh')
            // Allows normal English/Tagalog clusters ('strengths') or single-letter typos ('prpblem')
            if (preg_match('/[bcdfghjklmnpqrstvwxyz]{6,}/i', $wLower)) {
                $isWordGibberish = true;
            }

            // Word of 5 or more letters with NO vowels whatsoever (allow short uppercase acronyms like LGBTQ, PTSD)
            $isShortAcronym = (strlen($wClean) <= 6 && ctype_upper($wClean));
            if (!$isShortAcronym && strlen($wLower) >= 5 && !preg_match('/[aeiouy]/i', $wLower)) {
                $isWordGibberish = true;
            }

            if ($isWordGibberish) {
                $gibberishWords++;
            }
        }
    }

    if ($checkedWords >= 4 && ($gibberishWords / $checkedWords) >= 0.40) {
        return [
            'valid'   => false,
            'message' => 'Entry contains random letters, gibberish words, or meaningless keyboard mash. Please submit a valid description.'
        ];
    }
    if ($checkedWords >= 2 && $checkedWords <= 3 && $gibberishWords >= 2) {
        return [
            'valid'   => false,
            'message' => 'Entry contains random letters, gibberish words, or meaningless keyboard mash. Please submit a valid description.'
        ];
    }
    if ($checkedWords === 1 && $gibberishWords === 1) {
        return [
            'valid'   => false,
            'message' => 'Entry contains random letters, gibberish words, or meaningless text. Please submit a valid description.'
        ];
    }

    return ['valid' => true, 'message' => ''];
}
