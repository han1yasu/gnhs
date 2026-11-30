<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/reach_analyzer.php';
$user = requireLogin('admin');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$raw = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$sourceType = trim($raw['source_type'] ?? '');
$sourceId   = (int)($raw['source_id'] ?? 0);

if (!in_array($sourceType, ['case', 'referral'], true) || !$sourceId) {
    jsonOut(['success' => false, 'message' => 'Valid source_type (case|referral) and source_id are required.'], 400);
}

try {
    $db = getDB();
    ensureExternalReferralsTable($db);

    if ($sourceType === 'case') {
        $stmt = $db->prepare("SELECT c.*, CASE WHEN c.is_anonymous = 1 THEN 'Anonymous Student' ELSE CONCAT(u.first_name, ' ', u.last_name) END AS student_name
            FROM cases c LEFT JOIN users u ON c.student_id = u.id WHERE c.id = ? LIMIT 1");
        $stmt->execute([$sourceId]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $stmt = $db->prepare("SELECT r.* FROM referrals r WHERE r.id = ? LIMIT 1");
        $stmt->execute([$sourceId]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$record) {
        jsonOut(['success' => false, 'message' => ucfirst($sourceType) . ' record not found.'], 404);
    }

    $result = analyzeGuidanceReach($record, $sourceType);
    jsonOut($result);
} catch (Exception $e) {
    jsonOut(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
