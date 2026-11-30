<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/layout.php';
$user = requireLogin('admin');
$db   = getDB();
ensureExternalReferralsTable($db);

$filterStatus = trim($_GET['status'] ?? '');
$filterSource = trim($_GET['source'] ?? '');
$search       = trim($_GET['q'] ?? '');

$where = "WHERE 1=1";
$params = [];
if ($filterStatus && in_array($filterStatus, ['referred', 'in_coordination', 'completed'], true)) {
    $where .= " AND er.status = ?";
    $params[] = $filterStatus;
}
if ($filterSource && in_array($filterSource, ['case', 'referral'], true)) {
    $where .= " AND er.source_type = ?";
    $params[] = $filterSource;
}
if ($search !== '') {
    $where .= " AND (LOWER(er.reference_number) LIKE LOWER(?) OR LOWER(er.student_name) LIKE LOWER(?) OR LOWER(er.destination) LIKE LOWER(?) OR LOWER(er.referral_reason) LIKE LOWER(?))";
    $like = '%' . $search . '%';
    $params = array_merge($params, [$like, $like, $like, $like]);
}

$stmt = $db->prepare("SELECT er.*, CONCAT(u.first_name, ' ', u.last_name) AS officer_name
    FROM external_referrals er
    LEFT JOIN users u ON er.created_by = u.id
    $where
    ORDER BY FIELD(er.status, 'referred', 'in_coordination', 'completed'), er.referral_date DESC, er.id DESC");
$stmt->execute($params);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

$countsRaw = $db->query("SELECT status, COUNT(*) FROM external_referrals GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$cntReferred  = (int)($countsRaw['referred'] ?? 0);
$cntCoord     = (int)($countsRaw['in_coordination'] ?? 0);
$cntCompleted = (int)($countsRaw['completed'] ?? 0);
$cntTotal     = $cntReferred + $cntCoord + $cntCompleted;

function extStatusBadge(string $s): string {
    $map = [
        'referred'        => ['Referred', 'background:#ffedd5;color:#c2410c;border:1px solid #fdba74'],
        'in_coordination' => ['In Coordination', 'background:#dbeafe;color:#1d4ed8;border:1px solid #93c5fd'],
        'completed'       => ['Completed', 'background:#dcfce7;color:#15803d;border:1px solid #86efac'],
    ];
    $cfg = $map[$s] ?? ['Referred', 'background:#ffedd5;color:#c2410c;border:1px solid #fdba74'];
    return "<span class='status-badge' style='{$cfg[1]};font-weight:700'>{$cfg[0]}</span>";
}

$rowsHtml = '';
foreach ($records as $r) {
    $srcBadge = $r['source_type'] === 'case'
        ? "<span class='status-badge' style='background:#fff0f0;color:var(--maroon);border:1px solid var(--maroon-tint)'><i class='fas fa-folder-open'></i> Student Case</span>"
        : "<span class='status-badge' style='background:#fef3c7;color:#b45309;border:1px solid #fde68a'><i class='fas fa-exchange-alt'></i> Teacher Referral</span>";
    $refDate = $r['referral_date'] ? date('M d, Y', strtotime($r['referral_date'])) : '—';
    $payload = htmlspecialchars(json_encode($r, JSON_HEX_QUOT | JSON_HEX_APOS), ENT_QUOTES);
    $outcomeSnippet = $r['outcome']
        ? "<div style='font-size:12px;color:#15803d;font-weight:600'>" . htmlspecialchars(mb_strimwidth($r['outcome'], 0, 80, '...')) . "</div>"
        : "<span style='font-size:12px;color:var(--text-3)'>Pending follow-up documentation</span>";
    $followupSnippet = $r['followup_notes']
        ? "<div style='font-size:11.5px;color:var(--text-2);margin-top:3px'>" . htmlspecialchars(mb_strimwidth($r['followup_notes'], 0, 75, '...')) . "</div>"
        : '';

    $rowsHtml .= "<tr>
        <td><strong style='color:var(--maroon)'>" . htmlspecialchars($r['reference_number']) . "</strong></td>
        <td>{$srcBadge}</td>
        <td><strong>" . htmlspecialchars($r['student_name']) . "</strong>" . ($r['grade_section'] ? "<div style='font-size:11.5px;color:var(--text-3)'>" . htmlspecialchars($r['grade_section']) . "</div>" : '') . "</td>
        <td style='max-width:220px'><div style='font-size:12.5px;color:var(--text)'>" . htmlspecialchars(mb_strimwidth($r['referral_reason'], 0, 95, '...')) . "</div></td>
        <td><strong>" . htmlspecialchars($r['destination']) . "</strong>" . ($r['recipient_name'] ? "<div style='font-size:11.5px;color:var(--text-3)'>" . htmlspecialchars($r['recipient_name']) . "</div>" : '') . "</td>
        <td style='white-space:nowrap;font-size:12.5px'>{$refDate}</td>
        <td>" . extStatusBadge($r['status']) . "</td>
        <td style='max-width:240px'>{$outcomeSnippet}{$followupSnippet}</td>
        <td>
          <button type='button' class='btn-sm-outline' onclick='openExtOutcomeModal(this)' data-ext=\"{$payload}\" style='white-space:nowrap'>
            <i class='fas fa-clipboard-check'></i> Follow-up &amp; Outcome
          </button>
        </td>
    </tr>";
}
if (!$rowsHtml) {
    $rowsHtml = "<tr><td colspan='9' style='text-align:center;padding:42px;color:var(--text-3)'><i class='fas fa-share-square' style='font-size:26px;opacity:0.35;display:block;margin-bottom:8px'></i>No external referrals recorded yet. Evaluate any Student Case or Teacher Referral inside All Cases or Referrals to escalate out-of-reach concerns.</td></tr>";
}

$selStAll  = $filterStatus === '' ? 'selected' : '';
$selStRef  = $filterStatus === 'referred' ? 'selected' : '';
$selStCoo  = $filterStatus === 'in_coordination' ? 'selected' : '';
$selStCom  = $filterStatus === 'completed' ? 'selected' : '';
$selSrcAll = $filterSource === '' ? 'selected' : '';
$selSrcCas = $filterSource === 'case' ? 'selected' : '';
$selSrcRef = $filterSource === 'referral' ? 'selected' : '';
$qVal      = htmlspecialchars($search);

$content = <<<HTML
<div class="cases-page-header" style="margin-bottom:18px">
  <div class="cph-info-row">
    <div class="cph-icon-box" style="background:rgba(194,65,12,0.12);color:#c2410c"><i class="fas fa-share-square"></i></div>
    <div class="cph-text-col">
      <h2 class="cph-title">External Referrals &amp; Reach Escalations</h2>
      <p class="cph-desc">Cases &amp; teacher referrals evaluated outside Guidance reach, referred to authorized personnel or external agencies with documented outcomes.</p>
    </div>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <a href="admin-cases.php" class="btn-sm-outline" style="text-decoration:none"><i class="fas fa-folder-open"></i> All Cases</a>
    <a href="admin-referrals.php" class="btn-sm-outline" style="text-decoration:none"><i class="fas fa-exchange-alt"></i> Teacher Referrals</a>
  </div>
</div>

<div class="summary-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:20px">
  <div class="sum-card"><div class="sum-icon" style="background:#fff0f0;color:var(--maroon)"><i class="fas fa-share-square"></i></div><div><div class="sum-num">$cntTotal</div><div class="sum-label">Total Escalated</div></div></div>
  <div class="sum-card"><div class="sum-icon" style="background:#ffedd5;color:#c2410c"><i class="fas fa-paper-plane"></i></div><div><div class="sum-num">$cntReferred</div><div class="sum-label">Referred</div></div></div>
  <div class="sum-card"><div class="sum-icon" style="background:#dbeafe;color:#1d4ed8"><i class="fas fa-handshake"></i></div><div><div class="sum-num">$cntCoord</div><div class="sum-label">In Coordination</div></div></div>
  <div class="sum-card"><div class="sum-icon" style="background:#dcfce7;color:#15803d"><i class="fas fa-check-double"></i></div><div><div class="sum-num">$cntCompleted</div><div class="sum-label">Outcome Completed</div></div></div>
</div>

<div class="content-card">
  <form method="GET" class="filter-bar" style="margin-bottom:18px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <div class="input-wrap" style="flex:1;min-width:220px">
      <i class="fas fa-search"></i>
      <input type="text" name="q" value="$qVal" placeholder="Search by reference #, student, reason, or agency..."/>
    </div>
    <select name="source" class="status-select" onchange="this.form.submit()">
      <option value="" $selSrcAll>All Sources</option>
      <option value="case" $selSrcCas>Student Cases</option>
      <option value="referral" $selSrcRef>Teacher Referrals</option>
    </select>
    <select name="status" class="status-select" onchange="this.form.submit()">
      <option value="" $selStAll>All Referral Status</option>
      <option value="referred" $selStRef>Referred</option>
      <option value="in_coordination" $selStCoo>In Coordination</option>
      <option value="completed" $selStCom>Completed</option>
    </select>
    <button type="submit" class="btn-sm-primary"><i class="fas fa-search"></i> Filter</button>
    <a href="admin-external-referrals.php" class="btn-sm-outline" style="text-decoration:none"><i class="fas fa-times"></i> Clear</a>
  </form>

  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Ref / Case #</th>
          <th>Source</th>
          <th>Student</th>
          <th>Referral Reason</th>
          <th>Destination / Recipient</th>
          <th>Referral Date</th>
          <th>Status</th>
          <th>Follow-Up &amp; Outcome</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>$rowsHtml</tbody>
    </table>
  </div>
</div>

<!-- Outcome & Follow-up Modal (Workflow Step 5) -->
<div class="modal-overlay hidden" id="extOutcomeModal" onclick="if(event.target.id==='extOutcomeModal')closeExtOutcomeModal()">
  <div class="modal-box" style="max-width:600px;width:95%">
    <button class="modal-close" onclick="closeExtOutcomeModal()"><i class="fas fa-times"></i></button>
    <div class="modal-logo" style="background:#ffedd5;color:#c2410c"><i class="fas fa-clipboard-check"></i></div>
    <h2 class="modal-title">Document External Referral Follow-Up &amp; Outcome</h2>
    <p class="modal-sub" id="extOutSubtitle"></p>
    <input type="hidden" id="extOutId">

    <div style="background:var(--bg2);border:1px solid var(--border);border-radius:10px;padding:12px 14px;margin-bottom:16px;font-size:12.5px">
      <div><strong>Destination / Recipient:</strong> <span id="extOutDest"></span></div>
      <div style="margin-top:4px"><strong>Referral Reason:</strong> <span id="extOutReason"></span></div>
    </div>

    <div class="form-group">
      <label>Referral Status <span class="req">*</span></label>
      <div class="select-wrap"><i class="fas fa-tasks"></i>
        <select id="extOutStatus">
          <option value="referred">Referred (Pending Coordination)</option>
          <option value="in_coordination">In Coordination with Recipient / Agency</option>
          <option value="completed">Completed / Outcome Documented</option>
        </select>
      </div>
    </div>

    <div class="form-group">
      <label>Guidance Officer's Remarks</label>
      <textarea id="extOutRemarks" rows="2" class="form-control" style="width:100%;padding:10px;border-radius:8px;border:1.5px solid var(--border);box-sizing:border-box"></textarea>
    </div>

    <div class="form-group">
      <label>Follow-up Notes</label>
      <textarea id="extOutFollowup" rows="3" class="form-control" style="width:100%;padding:10px;border-radius:8px;border:1.5px solid var(--border);box-sizing:border-box" placeholder="Updates from coordination calls, parent conference, or agency feedback..."></textarea>
    </div>

    <div class="form-group">
      <label>Documented Outcome</label>
      <textarea id="extOutOutcome" rows="3" class="form-control" style="width:100%;padding:10px;border-radius:8px;border:1.5px solid var(--border);box-sizing:border-box" placeholder="Final resolution / intervention result (required when marking Completed)..."></textarea>
    </div>

    <div id="extOutErr" class="error-msg" style="display:none;margin-bottom:12px"></div>

    <div class="form-actions">
      <button type="button" class="btn-secondary" onclick="closeExtOutcomeModal()">Cancel</button>
      <button type="button" class="btn-primary" id="btnSaveExtOut" onclick="submitExtOutcome()"><i class="fas fa-save"></i> Save Follow-Up &amp; Outcome</button>
    </div>
  </div>
</div>

<script>
function openExtOutcomeModal(btn) {
  const row = JSON.parse(btn.getAttribute('data-ext') || '{}');
  document.getElementById('extOutId').value = row.id || '';
  document.getElementById('extOutSubtitle').textContent = (row.reference_number || '') + ' — ' + (row.student_name || '');
  document.getElementById('extOutDest').textContent = (row.destination || '') + (row.recipient_name ? ' (' + row.recipient_name + ')' : '');
  document.getElementById('extOutReason').textContent = row.referral_reason || '';
  document.getElementById('extOutStatus').value = row.status || 'referred';
  document.getElementById('extOutRemarks').value = row.guidance_remarks || '';
  document.getElementById('extOutFollowup').value = row.followup_notes || '';
  document.getElementById('extOutOutcome').value = row.outcome || '';
  document.getElementById('extOutErr').style.display = 'none';
  const m = document.getElementById('extOutcomeModal');
  if (m) {
    if (m.parentElement !== document.body) document.body.appendChild(m);
    m.classList.remove('hidden');
    m.style.display = 'flex';
  }
}
function closeExtOutcomeModal() {
  const m = document.getElementById('extOutcomeModal');
  if (m) {
    m.classList.add('hidden');
    m.style.display = 'none';
  }
}
async function submitExtOutcome() {
  const errEl = document.getElementById('extOutErr');
  errEl.style.display = 'none';
  const id = document.getElementById('extOutId').value;
  const status = document.getElementById('extOutStatus').value;
  const remarks = document.getElementById('extOutRemarks').value.trim();
  const followup = document.getElementById('extOutFollowup').value.trim();
  const outcome = document.getElementById('extOutOutcome').value.trim();
  if (status === 'completed' && !outcome) {
    errEl.textContent = 'Please document the final outcome when marking status as Completed.';
    errEl.style.display = 'block';
    return;
  }
  const btn = document.getElementById('btnSaveExtOut');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Saving...';
  try {
    const isDouble = window.location.pathname.includes('/gnhs-guidance/gnhs-guidance/');
    const isSingle = !isDouble && window.location.pathname.startsWith('/gnhs-guidance/');
    const url = (isDouble ? '/gnhs-guidance/gnhs-guidance' : (isSingle ? '/gnhs-guidance' : '')) + '/api/external_referral.php';
    const r = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'update_outcome', id, status, guidance_remarks: remarks, followup_notes: followup, outcome })
    });
    const d = await r.json();
    if (d.success) {
      if (typeof showToast === 'function') showToast(d.message || 'Outcome saved!', 'success');
      closeExtOutcomeModal();
      setTimeout(() => location.reload(), 200);
    } else {
      errEl.textContent = d.message || 'Failed to save outcome.';
      errEl.style.display = 'block';
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-save"></i> Save Follow-Up &amp; Outcome';
    }
  } catch (e) {
    errEl.textContent = 'Network error saving follow-up.';
    errEl.style.display = 'block';
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-save"></i> Save Follow-Up &amp; Outcome';
  }
}
</script>
HTML;

renderLayout($user, 'External Referrals', 'external_referrals', $content);
