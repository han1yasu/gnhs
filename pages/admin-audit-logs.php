<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/layout.php';
$user = requireLogin('admin');
$db   = getDB();
ensureCapstoneSecurityTables($db);

$filterAction = trim($_GET['action'] ?? '');
$search       = trim($_GET['q'] ?? '');

$where = "WHERE 1=1";
$params = [];
if ($filterAction !== '') {
    $where .= " AND action = ?";
    $params[] = $filterAction;
}
if ($search !== '') {
    $where .= " AND (LOWER(user_name) LIKE LOWER(?) OR LOWER(action) LIKE LOWER(?) OR LOWER(COALESCE(target_ref,'')) LIKE LOWER(?) OR LOWER(COALESCE(details,'')) LIKE LOWER(?))";
    $like = '%' . $search . '%';
    $params = array_merge($params, [$like, $like, $like, $like]);
}

$stmt = $db->prepare("SELECT * FROM audit_logs $where ORDER BY created_at DESC, id DESC LIMIT 200");
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$actionsList = $db->query("SELECT DISTINCT action FROM audit_logs ORDER BY action ASC")->fetchAll(PDO::FETCH_COLUMN);
$actionOpts = "<option value=''>All Actions</option>";
foreach ($actionsList as $act) {
    $sel = ($filterAction === $act) ? 'selected' : '';
    $actionOpts .= "<option value=\"" . htmlspecialchars($act, ENT_QUOTES) . "\" $sel>" . htmlspecialchars($act) . "</option>";
}

$rowsHtml = '';
foreach ($logs as $l) {
    $act = htmlspecialchars($l['action']);
    $badgeStyle = 'background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe';
    if (str_contains($act, 'VIEW_')) $badgeStyle = 'background:#f0fdf4;color:#15803d;border:1px solid #86efac';
    elseif (str_contains($act, 'SOFT_DELETE') || str_contains($act, 'EXTERNAL')) $badgeStyle = 'background:#ffedd5;color:#c2410c;border:1px solid #fdba74';
    elseif (str_contains($act, 'PASSWORD')) $badgeStyle = 'background:#fef3c7;color:#92400e;border:1px solid #fde68a';
    elseif (str_contains($act, 'RESOLVE') || str_contains($act, 'ASSIGN')) $badgeStyle = 'background:#faf5ff;color:#7e22ce;border:1px solid #e9d5ff';

    $ts = $l['created_at'] ? date('M d, Y g:i:s A', strtotime($l['created_at'])) : '—';
    $targetInfo = ($l['target_type'] || $l['target_ref'])
        ? htmlspecialchars(strtoupper((string)$l['target_type']) . ($l['target_ref'] ? ' #' . $l['target_ref'] : ($l['target_id'] ? ' #' . $l['target_id'] : '')))
        : '—';
    $rowsHtml .= "<tr>
        <td style='white-space:nowrap;font-size:12px;color:var(--text-2)'>$ts</td>
        <td><strong>" . htmlspecialchars($l['user_name'] ?: 'System') . "</strong><div style='font-size:11px;color:var(--text-3)'>" . htmlspecialchars($l['user_role'] ?: '') . "</div></td>
        <td><span class='status-badge' style='$badgeStyle;font-size:11px;font-weight:700'>$act</span></td>
        <td style='font-size:12.5px;font-weight:700;color:var(--maroon)'>$targetInfo</td>
        <td style='font-size:12.5px;color:var(--text)'>" . htmlspecialchars($l['details'] ?: '—') . "</td>
        <td style='font-size:11.5px;color:var(--text-3)'><code>" . htmlspecialchars($l['ip_address'] ?: '—') . "</code></td>
    </tr>";
}
if (!$rowsHtml) {
    $rowsHtml = "<tr><td colspan='6' style='text-align:center;padding:40px;color:var(--text-3)'>No audit log entries match the current filter.</td></tr>";
}

$qSafe = htmlspecialchars($search);
$totalRows = count($logs);

$content = <<<HTML
<div class="cases-page-header" style="margin-bottom:18px">
  <div class="cph-info-row">
    <div class="cph-icon-box" style="background:rgba(37,99,235,0.12);color:#2563eb"><i class="fas fa-clipboard-list"></i></div>
    <div class="cph-text-col">
      <h2 class="cph-title">Action-Level Audit Trail</h2>
      <p class="cph-desc">Internal accountability log tracking logins, case profile views, counselor assignments, soft deletes, and record updates ($totalRows recent entries).</p>
    </div>
  </div>
</div>

<div class="content-card">
  <form method="GET" class="filter-bar" style="margin-bottom:16px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <div class="input-wrap" style="flex:1;min-width:220px">
      <i class="fas fa-search"></i>
      <input type="text" name="q" value="$qSafe" placeholder="Search by actor, case #, or details..."/>
    </div>
    <select name="action" class="status-select" onchange="this.form.submit()">$actionOpts</select>
    <button type="submit" class="btn-sm-primary"><i class="fas fa-search"></i> Filter</button>
    <a href="admin-audit-logs.php" class="btn-sm-outline" style="text-decoration:none"><i class="fas fa-times"></i> Clear</a>
  </form>

  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Date &amp; Time</th>
          <th>User / Actor</th>
          <th>Action</th>
          <th>Target Record</th>
          <th>Details</th>
          <th>IP Address</th>
        </tr>
      </thead>
      <tbody>$rowsHtml</tbody>
    </table>
  </div>
</div>
HTML;

renderLayout($user, 'Audit Trail', 'audit_logs', $content);
