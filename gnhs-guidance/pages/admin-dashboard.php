<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/layout.php';
$user = requireLogin('admin');
$db   = getDB();

// Summary stats (strictly excluding soft-deleted records for accurate KPI alignment)
$totalCases   = (int)$db->query("SELECT COUNT(*) FROM cases WHERE deleted_at IS NULL")->fetchColumn();
$pendingCases = (int)$db->query("SELECT COUNT(*) FROM cases WHERE deleted_at IS NULL AND status='pending'")->fetchColumn();
$resolved     = (int)$db->query("SELECT COUNT(*) FROM cases WHERE deleted_at IS NULL AND status IN ('resolved','closed')")->fetchColumn();
$highPrio     = (int)$db->query("SELECT COUNT(*) FROM cases WHERE deleted_at IS NULL AND priority='high' AND status NOT IN ('resolved','closed')")->fetchColumn();
$totalRefs    = (int)$db->query("SELECT COUNT(*) FROM referrals WHERE deleted_at IS NULL AND status='pending'")->fetchColumn();
$students     = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='student' AND is_active=1")->fetchColumn();

// Recent cases
$recentCases = $db->query("SELECT c.*,
    CASE WHEN c.is_anonymous=1 THEN 'Anonymous' ELSE CONCAT(s.first_name,' ',s.last_name) END AS student_name,
    CASE WHEN c.is_anonymous=1 THEN 'Confidential' ELSE s.grade_section END AS grade_section
    FROM cases c LEFT JOIN users s ON c.student_id=s.id
    WHERE c.deleted_at IS NULL
    ORDER BY c.submitted_at DESC, c.id DESC LIMIT 8")->fetchAll();

// Recent referrals
$recentRefs = $db->query("SELECT r.*,CONCAT(t.first_name,' ',t.last_name) AS teacher_name
    FROM referrals r JOIN users t ON r.teacher_id=t.id
    WHERE r.deleted_at IS NULL
    ORDER BY r.submitted_at DESC, r.id DESC LIMIT 5")->fetchAll();

function badge(string $s): string {
    $map=['pending'=>'status-pending','ongoing'=>'status-ongoing','resolved'=>'status-resolved'];
    return "<span class='status-badge ".($map[$s]??'status-pending')."'>".ucwords(str_replace('_',' ',$s))."</span>";
}
function prioBadge(string $p): string {
    $map=['high'=>'priority-high','medium'=>'priority-medium','low'=>'priority-low'];
    return "<span class='priority-badge ".($map[$p]??'priority-low')."'><i class='fas fa-circle'></i>".ucfirst($p)."</span>";
}
function urgencyBadge(string $u): string {
    $map=['urgent'=>'priority-high','moderate'=>'priority-medium','low'=>'priority-low'];
    return "<span class='priority-badge ".($map[$u]??'priority-low')."'><i class='fas fa-circle'></i>".ucfirst($u)."</span>";
}

$caseRows = '';
foreach ($recentCases as $c) {
    $type = ucfirst(str_replace('_',' ',$c['concern_type']));
    $mediaBadges = '';
    if (!empty($c['evidence_files']) && $c['evidence_files'] !== '[]') {
        $evArray = is_string($c['evidence_files']) ? json_decode($c['evidence_files'], true) : $c['evidence_files'];
        $cnt = is_array($evArray) ? count($evArray) : 1;
        $mediaBadges .= "<span class='badge-evidence' title='{$cnt} attached photo/video evidence file(s)'><i class='fas fa-paperclip'></i> {$cnt} Media</span>";
    }
    if (!empty($c['witnesses'])) {
        $mediaBadges .= "<span class='badge-witness' title='Witnesses mentioned in case report'><i class='fas fa-user-group'></i> Witness</span>";
    }
    if (!empty($c['is_peer_report'])) {
        $mediaBadges .= "<span class='badge-witness' style='background:#fdf2f8;color:#be185d;border-color:#fbcfe8' title='Peer Report: submitted on behalf of another student'><i class='fas fa-hand-holding-heart'></i> Peer</span>";
    }
    $date = date('M d, Y', strtotime($c['submitted_at']));
    if (!empty($c['is_peer_report'])) {
        $targetName = htmlspecialchars($c['reported_student_name'] ?: 'Other Student');
        $targetGrade = !empty($c['reported_student_grade']) ? " <span style='font-size:11px;color:var(--text-3)'>(".htmlspecialchars($c['reported_student_grade']).")</span>" : "";
        $student = "<div>
            <strong style='color:var(--text)'>$targetName</strong>$targetGrade
            <div style='font-size:11px;color:var(--text-3);margin-top:2px'>
              <i class='fas fa-user-tag' style='color:var(--maroon)'></i> Rep by: ".htmlspecialchars($c['student_name'])."
            </div>
          </div>";
    } else {
        $student = htmlspecialchars($c['student_name']);
    }
    $gs = htmlspecialchars($c['grade_section'] ?? '—');
    if (!empty($c['is_peer_report']) && !empty($c['reported_student_grade'])) {
        $gs = htmlspecialchars($c['reported_student_grade']);
    }
    $caseRows .= "<tr>
        <td class='cell-case-num'><span class='case-num-text'>{$c['case_number']}</span></td>
        <td class='cell-student'>$student</td>
        <td class='cell-grade'>$gs</td>
        <td>
          <div class='case-type-wrap'>
            <span class='case-type-label'>$type</span>
            $mediaBadges
          </div>
        </td>
        <td>".badge($c['status'])."</td>
        <td>".prioBadge($c['priority'])."</td>
        <td class='cell-date'>$date</td>
        <td class='cell-actions'>
          <div class='row-actions'>
            <button type='button' class='btn-row-action' onclick='openCaseReview({$c['id']})'>
              <i class='fas fa-file-lines'></i> Review</button>
            <button type='button' class='btn-row-action btn-action-chat' onclick=\"window.location.href='admin-chats.php?case_id={$c['id']}'\">
              <i class='fas fa-comment-dots'></i> Chat</button>
          </div>
        </td>
    </tr>";
}
if (!$caseRows) $caseRows = "<tr><td colspan='8' style='text-align:center;color:var(--text-3);padding:32px'>No cases submitted yet.</td></tr>";

$refRows = '';
foreach ($recentRefs as $r) {
    $type = ucfirst(str_replace('_',' ',$r['concern_type']));
    $date = date('M d, Y', strtotime($r['submitted_at']));
    $refRows .= "<tr>
        <td><strong style='color:var(--maroon)'>{$r['ref_number']}</strong></td>
        <td>".htmlspecialchars($r['student_name'])."</td>
        <td>".htmlspecialchars($r['grade_section'])."</td>
        <td>$type</td>
        <td>".urgencyBadge($r['urgency'])."</td>
        <td>".htmlspecialchars($r['teacher_name'])."</td>
        <td style='color:var(--text-3);font-size:12px'>$date</td>
        <td><a href='admin-referrals.php' class='btn-sm-outline'><i class='fas fa-eye'></i> View</a></td>
    </tr>";
}
if (!$refRows) $refRows = "<tr><td colspan='7' style='text-align:center;color:var(--text-3);padding:24px'>No referrals yet.</td></tr>";

$content = <<<HTML
<div class="summary-cards">
  <div class="sum-card">
    <div class="sum-icon" style="background:#fff0f0;color:var(--maroon)"><i class="fas fa-folder-open"></i></div>
    <div><div class="sum-num">$totalCases</div><div class="sum-label">Total Cases</div></div>
  </div>
  <div class="sum-card">
    <div class="sum-icon" style="background:#fffbeb;color:#d97706"><i class="fas fa-clock"></i></div>
    <div><div class="sum-num">$pendingCases</div><div class="sum-label">Pending Review</div></div>
  </div>
  <div class="sum-card">
    <div class="sum-icon" style="background:#fef2f2;color:#dc2626"><i class="fas fa-exclamation-triangle"></i></div>
    <div><div class="sum-num">$highPrio</div><div class="sum-label">High Priority</div></div>
  </div>
  <div class="sum-card">
    <div class="sum-icon" style="background:#f0fdf4;color:#16a34a"><i class="fas fa-check-circle"></i></div>
    <div><div class="sum-num">$resolved</div><div class="sum-label">Resolved</div></div>
  </div>
  <div class="sum-card">
    <div class="sum-icon" style="background:#eff6ff;color:#2563eb"><i class="fas fa-exchange-alt"></i></div>
    <div><div class="sum-num">$totalRefs</div><div class="sum-label">Pending Referrals</div></div>
  </div>
  <div class="sum-card">
    <div class="sum-icon" style="background:#fdf4ff;color:#7c3aed"><i class="fas fa-user-graduate"></i></div>
    <div><div class="sum-num">$students</div><div class="sum-label">Active Students</div></div>
  </div>
</div>

<div class="content-card" style="margin-bottom:22px">
  <div class="card-header">
    <h3><i class="fas fa-folder-open"></i> Recent Cases</h3>
    <a href="admin-cases.php" class="btn-sm-outline">View All <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Case #</th><th>Student</th><th>Grade</th><th>Type</th><th>Status</th><th>Priority</th><th>Date</th><th>Action</th></tr></thead>
      <tbody>$caseRows</tbody>
    </table>
  </div>
</div>

<div class="content-card">
  <div class="card-header">
    <h3><i class="fas fa-exchange-alt"></i> Recent Referrals</h3>
    <a href="admin-referrals.php" class="btn-sm-outline">View All <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Ref #</th><th>Student</th><th>Grade</th><th>Concern</th><th>Urgency</th><th>Referred By</th><th>Date</th><th>Action</th></tr></thead>
      <tbody>$refRows</tbody>
    </table>
  </div>
</div>

<!-- Case Review Modal -->
<div class="modal-overlay hidden" id="caseReviewModal" onclick="closeCaseReview(event)">
  <div class="modal-box" style="max-width:1120px;width:95%;padding:28px">
    <button class="modal-close" onclick="document.getElementById('caseReviewModal').classList.add('hidden')"><i class="fas fa-times"></i></button>
    <h2 class="modal-title">Review Case</h2>
    <div id="caseReviewBody"></div>
  </div>
</div>
HTML;

renderLayout($user, 'Admin Dashboard', 'dashboard', $content);




