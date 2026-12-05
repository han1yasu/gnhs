<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/layout.php';
$user = requireLogin('admin');
$db   = getDB();
ensureExternalReferralsTable($db);

$filterStatus   = $_GET['status']   ?? '';
$filterPriority = $_GET['priority'] ?? '';
$filterType     = $_GET['type']     ?? '';
$filterGrade    = $_GET['grade']    ?? '';
$filterSection  = $_GET['section']  ?? '';
$showDeleted    = !empty($_GET['show_deleted']);
$search         = trim($_GET['q']   ?? '');

// Active cases only (not resolved/closed) — soft-deleted hidden unless ?show_deleted=1
$where = $showDeleted
    ? "WHERE c.deleted_at IS NOT NULL"
    : "WHERE c.deleted_at IS NULL AND c.status NOT IN ('resolved','closed')";
if ($filterStatus)   $where .= " AND c.status='".addslashes($filterStatus)."'";
if ($filterPriority) $where .= " AND c.priority='".addslashes($filterPriority)."'";
if ($filterType)     $where .= " AND c.concern_type='".addslashes($filterType)."'";
if ($filterGrade && $filterSection) {
    // Match both "Grade X - Section" and "Grade X – Section" (em dash vs hyphen)
    $g = addslashes($filterGrade);
    $s = addslashes($filterSection);
    $where .= " AND COALESCE(c.is_anonymous, 0) = 0 AND (s.grade_section='Grade $g - $s' OR s.grade_section='Grade $g – $s' OR s.grade_section LIKE 'Grade $g%$s%')";
} elseif ($filterGrade) {
    $g = addslashes($filterGrade);
    // Match "Grade 9 - X", "Grade 9 – X", or just starts with "Grade 9"
    $where .= " AND COALESCE(c.is_anonymous, 0) = 0 AND (s.grade_section LIKE 'Grade $g -%' OR s.grade_section LIKE 'Grade $g –%' OR s.grade_section LIKE 'Grade $g%')";
} elseif ($filterSection) {
    $s = addslashes($filterSection);
    $where .= " AND COALESCE(c.is_anonymous, 0) = 0 AND s.grade_section LIKE '%$s%'";
}
if ($search) {
    $sq = addslashes($search);
    $sqUnderscore = addslashes(str_replace(' ', '_', $search));

    if (preg_match('/^#?(?:c-)?(\d+)$/i', $search, $cm)) {
        $numOnly = ltrim($cm[1], '0');
        $numOnly = $numOnly === '' ? '0' : $numOnly;
        $padded4 = str_pad($numOnly, 4, '0', STR_PAD_LEFT);
        $where .= " AND (LOWER(c.case_number) = LOWER('C-" . addslashes($padded4) . "') OR LOWER(c.case_number) = LOWER('" . addslashes($sq) . "') OR CAST(REPLACE(UPPER(c.case_number), 'C-', '') AS UNSIGNED) = " . (int)$numOnly . ")";
    } else {
        // Detect if search term matches any known concern type or badge keyword
        $isTypeSearch = false;
        $concernTypes = ['bullying', 'bully', 'academic', 'stress', 'academic_stress', 'emotional', 'family', 'peer', 'peer_conflict', 'behavioral', 'behavior', 'other'];
        foreach ($concernTypes as $ct) {
            if (stripos($sq, $ct) !== false || stripos($ct, $sq) !== false) {
                $isTypeSearch = true;
                break;
            }
        }

        $where .= " AND (
            LOWER(c.case_number) LIKE LOWER('%$sq%')
            OR LOWER(c.concern_type) LIKE LOWER('%$sq%')
            OR LOWER(c.concern_type) LIKE LOWER('%$sqUnderscore%')
            OR LOWER(REPLACE(c.concern_type, '_', ' ')) LIKE LOWER('%$sq%')
            OR (COALESCE(c.is_anonymous, 0) = 0 AND (
                LOWER(s.first_name) LIKE LOWER('%$sq%')
                OR LOWER(s.last_name) LIKE LOWER('%$sq%')
                OR LOWER(CONCAT(s.first_name,' ',s.last_name)) LIKE LOWER('%$sq%')
                OR LOWER(s.grade_section) LIKE LOWER('%$sq%')
            ))
            OR LOWER(COALESCE(c.reported_student_name, '')) LIKE LOWER('%$sq%')
            OR LOWER(COALESCE(c.reported_student_grade, '')) LIKE LOWER('%$sq%')
            OR LOWER(c.status) LIKE LOWER('%$sq%')
            OR LOWER(c.priority) LIKE LOWER('%$sq%')
            OR (c.is_anonymous=1 AND LOWER('anonymous') LIKE LOWER('%$sq%'))
            OR (c.is_peer_report=1 AND LOWER('peer') LIKE LOWER('%$sq%'))
            OR (c.witnesses IS NOT NULL AND c.witnesses != '' AND LOWER('witness') LIKE LOWER('%$sq%'))
            OR (c.evidence_files IS NOT NULL AND c.evidence_files != '' AND c.evidence_files != '[]' AND LOWER('media') LIKE LOWER('%$sq%'))
            " . (!$isTypeSearch ? "OR LOWER(c.subject) LIKE LOWER('%$sq%')" : "") . "
        )";
    }
}

$cases = $db->query("SELECT c.*,
    CASE WHEN c.is_anonymous=1 THEN 'Anonymous' ELSE CONCAT(s.first_name,' ',s.last_name) END AS student_name,
    CASE WHEN c.is_anonymous=1 THEN 'Confidential' ELSE s.grade_section END AS grade_section,
    er.destination AS ext_destination, er.status AS ext_status
    FROM cases c LEFT JOIN users s ON c.student_id=s.id
    LEFT JOIN external_referrals er ON er.source_type='case' AND er.source_id=c.id
    $where ORDER BY c.submitted_at DESC, c.id DESC")->fetchAll();

if (!function_exists('badge')) {
    function badge(string $s): string {
        $map=['pending'=>'status-pending','ongoing'=>'status-ongoing','resolved'=>'status-resolved'];
        return "<span class='status-badge ".($map[$s]??'status-pending')."'>".ucwords(str_replace('_',' ',$s))."</span>";
    }
}
if (!function_exists('prioBadge')) {
    function prioBadge(string $p): string {
        $map=['high'=>'priority-high','medium'=>'priority-medium','low'=>'priority-low'];
        return "<span class='priority-badge ".($map[$p]??'priority-low')."'><i class='fas fa-circle'></i>".ucfirst($p)."</span>";
    }
}

$highlightCase = trim($_GET['case'] ?? '');
$isReopenedBanner = !empty($_GET['reopened']);
$reopenedBannerHtml = '';
if ($isReopenedBanner) {
    $hlCaseSafe = htmlspecialchars($highlightCase ?: 'selected');
    $reopenedBannerHtml = <<<HTML
<div style="background:#fdf4ff;border:1.5px solid #d8b4fe;border-radius:12px;padding:14px 18px;margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;gap:12px;box-shadow:0 2px 10px rgba(126,34,206,0.08);animation:fadeIn .3s ease">
  <div style="display:flex;align-items:center;gap:12px">
    <div style="width:38px;height:38px;border-radius:10px;background:#fae8ff;color:#7e22ce;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0">
      <i class="fas fa-reply-all"></i>
    </div>
    <div>
      <div style="font-weight:700;font-size:14px;color:#581c87">Case {$hlCaseSafe} Reopened Successfully!</div>
      <div style="font-size:12.5px;color:#7e22ce">This case has been restored to active status from follow-up appeals and is prioritized below at the top of All Cases.</div>
    </div>
  </div>
  <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;color:#7e22ce;font-size:16px;cursor:pointer;padding:4px" title="Dismiss"><i class="fas fa-times"></i></button>
</div>
HTML;
}

$rows = '';
foreach ($cases as $c) {
    $rawType = strtolower($c['concern_type']);
    $type = ucfirst(str_replace('_',' ',$c['concern_type']));
    $mediaBadges = '';
    $hasMedia = (!empty($c['evidence_files']) && $c['evidence_files'] !== '[]');
    $hasWitness = !empty($c['witnesses']);
    $isPeer = !empty($c['is_peer_report']);
    $isReopened = ((!empty($c['follow_up_msg']) || !empty($c['reopen_reason'])) && empty($c['is_follow_up']) && in_array($c['status'], ['pending', 'ongoing']));

    if ($isReopened) {
        $rTitle = !empty($c['reopen_reason']) ? htmlspecialchars('Reopened: ' . $c['reopen_reason'], ENT_QUOTES) : 'Appealed by student and reopened by Guidance';
        $mediaBadges .= "<span class='badge-witness' style='background:#fdf4ff;color:#7e22ce;border-color:#e9d5ff' title='{$rTitle}'><i class='fas fa-reply-all'></i> Reopened</span>";
    }
    if ($hasMedia) {
        $evArray = is_string($c['evidence_files']) ? json_decode($c['evidence_files'], true) : $c['evidence_files'];
        $cnt = is_array($evArray) ? count($evArray) : 1;
        $mediaBadges .= "<span class='badge-evidence' title='{$cnt} attached photo/video evidence file(s)'><i class='fas fa-paperclip'></i> {$cnt} Media</span>";
    }
    if ($hasWitness) {
        $mediaBadges .= "<span class='badge-witness' title='Witnesses mentioned in case report'><i class='fas fa-user-group'></i> Witness</span>";
    }
    if ($isPeer) {
        $mediaBadges .= "<span class='badge-witness' style='background:#fdf2f8;color:#be185d;border-color:#fbcfe8' title='Peer Report: submitted on behalf of another student'><i class='fas fa-hand-holding-heart'></i> Peer</span>";
    }
    if (($c['guidance_scope'] ?? '') === 'outside_reach' || !empty($c['ext_destination'])) {
        $destShort = htmlspecialchars($c['ext_destination'] ?: 'External Service');
        $mediaBadges .= "<span class='badge-witness' style='background:#ffedd5;color:#c2410c;border-color:#fdba74' title='Outside Guidance Reach — Referred to {$destShort}'><i class='fas fa-share-square'></i> Outside Reach: {$destShort}</span>";
    } elseif (($c['guidance_scope'] ?? '') === 'within_reach') {
        $mediaBadges .= "<span class='badge-witness' style='background:#dcfce7;color:#15803d;border-color:#86efac' title='Evaluated Within Guidance Reach'><i class='fas fa-check-circle'></i> Within Reach</span>";
    }
    if (!empty($c['sentiment_label']) && ((int)($c['sentiment_score'] ?? 0) >= 70 || preg_match('/crisis|self|distress|anger/i', (string)$c['sentiment_label']))) {
        $sLbl = htmlspecialchars($c['sentiment_label']);
        $mediaBadges .= "<span class='badge-witness' style='background:#fee2e2;color:#b91c1c;border-color:#fca5a5' title='AI Sentiment Screening Alert'><i class='fas fa-heart-pulse'></i> {$sLbl}</span>";
    }
    $date = date('M d, Y', strtotime($c['submitted_at']));

    if ($isPeer) {
        $targetName = htmlspecialchars($c['reported_student_name'] ?: 'Other Student');
        $targetGrade = !empty($c['reported_student_grade']) ? " <span style='font-size:11px;color:var(--text-3)'>(".htmlspecialchars($c['reported_student_grade']).")</span>" : "";
        $studentDisplay = "<div>
            <strong style='color:var(--text)'>$targetName</strong>$targetGrade
            <div style='font-size:11px;color:var(--text-3);margin-top:2px'>
              <i class='fas fa-user-tag' style='color:var(--maroon)'></i> Rep by: ".htmlspecialchars($c['student_name'])."
            </div>
          </div>";
    } else {
        $studentDisplay = htmlspecialchars($c['student_name']);
    }

    $gradeDisplay = htmlspecialchars($c['grade_section'] ?? '—');
    if ($isPeer && !empty($c['reported_student_grade'])) {
        $gradeDisplay = htmlspecialchars($c['reported_student_grade']);
    }

    // Build rich searchable text for client-side live filter
    $searchTokens = [
        $c['case_number'],
        $c['student_name'],
        $c['reported_student_name'] ?? '',
        $c['grade_section'] ?? '',
        $c['reported_student_grade'] ?? '',
        $rawType,
        str_replace('_', ' ', $rawType),
        $type,
        $c['status'],
        str_replace('_', ' ', $c['status']),
        $c['priority'],
        $isReopened ? 'reopened appeal follow-up' : '',
        $isPeer ? 'peer peer-report' : '',
        $hasWitness ? 'witness' : '',
        $hasMedia ? 'media evidence' : '',
        $c['is_anonymous'] ? 'anonymous anon' : '',
        $date
    ];
    $searchData = htmlspecialchars(strtolower(implode(' ', array_filter($searchTokens))), ENT_QUOTES);

    $isHighlighted = ($highlightCase && $c['case_number'] === $highlightCase);
    $rowClass = 'case-row' . ($isHighlighted ? ' case-row-highlighted' : '');
    $rowStyle = $isHighlighted ? "style='background:rgba(126,34,206,0.07);border-left:4px solid #7e22ce'" : "";
    $caseNumAttr = htmlspecialchars(strtolower($c['case_number']), ENT_QUOTES);

    $rows .= "<tr class='$rowClass' data-case-id='{$c['id']}' data-case-num='$caseNumAttr' data-search=\"$searchData\" $rowStyle>
        <td class='cell-case-num'><span class='case-num-text'>{$c['case_number']}</span></td>
        <td class='cell-student'>$studentDisplay</td>
        <td class='cell-grade'>$gradeDisplay</td>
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
            " . ($showDeleted
              ? "<button type='button' class='btn-row-action' style='border-color:#16a34a;color:#15803d' data-case-id='{$c['id']}' data-case-num='".htmlspecialchars($c['case_number'], ENT_QUOTES)."' data-student-name='".htmlspecialchars($c['student_name'] ?: 'Student', ENT_QUOTES)."' onclick='openRestoreSoftDeletedModal(this)'><i class='fas fa-undo'></i> Restore &amp; Reopen</button>"
              : "<button type='button' class='btn-row-action' onclick='openCaseReview({$c['id']})'><i class='fas fa-file-lines'></i> Review</button>
            <button type='button' class='btn-row-action btn-action-chat' onclick=\"window.location.href='admin-chats.php?case_id={$c['id']}'\"><i class='fas fa-comment-dots'></i> Chat</button>") . "
          </div>
        </td>
    </tr>";
}
if (!$rows) $rows = "<tr class='no-active-cases-row'><td colspan='8' style='text-align:center;color:var(--text-3);padding:40px'>".
    ($search ? "No cases found matching \"".htmlspecialchars($search)."\"." : "No active cases found.")."</td></tr>";

$sqVal = htmlspecialchars($search);
$ss1 = $filterStatus==='pending'        ? 'selected' : '';
$ss3 = $filterStatus==='ongoing'        ? 'selected' : '';
$sp1 = $filterPriority==='high'         ? 'selected' : '';
$sp2 = $filterPriority==='medium'       ? 'selected' : '';
$sp3 = $filterPriority==='low'          ? 'selected' : '';
$st1 = $filterType==='bullying'         ? 'selected' : '';
$st2 = $filterType==='academic_stress'  ? 'selected' : '';
$st3 = $filterType==='emotional'        ? 'selected' : '';
$st4 = $filterType==='family'           ? 'selected' : '';
$st5 = $filterType==='peer_conflict'    ? 'selected' : '';
$st6 = $filterType==='behavioral'       ? 'selected' : '';
$st7 = $filterType==='other'            ? 'selected' : '';
$sg7  = $filterGrade==='7'              ? 'selected' : '';
$sg8  = $filterGrade==='8'              ? 'selected' : '';
$sg9  = $filterGrade==='9'              ? 'selected' : '';
$sg10 = $filterGrade==='10'             ? 'selected' : '';

$currentGradeJs   = json_encode($filterGrade);
$currentSectionJs = json_encode($filterSection);

$totalActive = count($cases);
$softDeletedCount = (int)$db->query("SELECT COUNT(*) FROM cases WHERE deleted_at IS NOT NULL")->fetchColumn();
$pageHeaderTitle = $showDeleted ? 'Soft-Deleted Cases (Legal History)' : 'All Active Cases';
$pageHeaderSub   = $showDeleted
    ? 'Preserved database history with deleted_at timestamps. Records are never erased.'
    : 'Review, manage, and filter guidance cases';
$deletedToggleBtn = $showDeleted
    ? "<a href=\"admin-cases.php\" class=\"cph-action-btn\"><i class=\"fas fa-arrow-left\"></i> Back to Active Cases</a>"
    : "<a href=\"admin-cases.php?show_deleted=1\" class=\"btn-deleted-history\" title=\"View soft-deleted case legal archive\"><i class=\"fas fa-box-archive\"></i> Deleted History ($softDeletedCount)</a>";

$content = <<<HTML
$reopenedBannerHtml

<!-- Page Header Card (matching modern reference UI) -->
<div class="cases-page-header">
  <div class="cph-info-row">
    <div class="cph-icon-box">
      <i class="fas fa-folder-open"></i>
    </div>
    <div class="cph-text-col">
      <h2 class="cph-title">$pageHeaderTitle</h2>
      <p class="cph-desc">$pageHeaderSub <span class="cph-count-pill" id="activeCasesCount">($totalActive Records)</span></p>
    </div>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    $deletedToggleBtn
    <a href="admin-archive.php" class="cph-action-btn">
      <i class="fas fa-archive"></i> View Cases Archive
    </a>
  </div>
</div>

<!-- Filter Card (6 Equal-Sized Filter Boxes divided by 2 on Mobile) -->
<div class="cases-filter-card">
  <!-- Search Row -->
  <div class="filter-search-row">
    <div class="filter-search-box-wrap">
      <i class="fas fa-search filter-search-ico"></i>
      <input type="text" class="filter-search-input-field" id="searchQ" value="$sqVal" placeholder="Search by name, case #, type, grade, status…"
        autocomplete="off"
        onkeydown="if(event.key==='Enter'){event.preventDefault();doSearch();}"/>
    </div>
    <button type="button" class="btn-search-trigger" onclick="doSearch()"><i class="fas fa-search"></i> Search</button>
  </div>

  <!-- 6 Equal-Sized Filter Boxes (Divided by 2) -->
  <div class="filter-six-grid">
    <!-- 1. Status -->
    <div class="filter-equal-box">
      <select class="filter-equal-control" onchange="applyFilter('status',this.value)">
        <option value="">All Status</option>
        <option value="pending"      $ss1>Pending</option>
        <option value="ongoing"      $ss3>Ongoing</option>
      </select>
    </div>

    <!-- 2. Priority -->
    <div class="filter-equal-box">
      <select class="filter-equal-control" onchange="applyFilter('priority',this.value)">
        <option value="">All Priority</option>
        <option value="high"   $sp1>High</option>
        <option value="medium" $sp2>Medium</option>
        <option value="low"    $sp3>Low</option>
      </select>
    </div>

    <!-- 3. Types -->
    <div class="filter-equal-box">
      <select class="filter-equal-control" onchange="applyFilter('type',this.value)">
        <option value="">All Types</option>
        <option value="bullying"        $st1>Bullying</option>
        <option value="academic_stress" $st2>Academic Stress</option>
        <option value="emotional"       $st3>Emotional</option>
        <option value="family"          $st4>Family</option>
        <option value="peer_conflict"   $st5>Peer Conflict</option>
        <option value="behavioral"      $st6>Behavioral</option>
        <option value="other"           $st7>Other</option>
      </select>
    </div>

    <!-- 4. Grades -->
    <div class="filter-equal-box">
      <select class="filter-equal-control" id="gradeFilterSel" onchange="gradeFilterChange()">
        <option value="">All Grades</option>
        <option value="7"  $sg7>Grade 7</option>
        <option value="8"  $sg8>Grade 8</option>
        <option value="9"  $sg9>Grade 9</option>
        <option value="10" $sg10>Grade 10</option>
      </select>
    </div>

    <!-- 5. Section -->
    <div class="filter-equal-box">
      <select class="filter-equal-control" id="sectionFilterSel" onchange="applyFilter('section',this.value)">
        <option value="">All Sections</option>
      </select>
    </div>

    <!-- 6. Reset -->
    <div class="filter-equal-box">
      <button type="button" class="filter-equal-control filter-equal-reset" onclick="clearFilters()">
        <i class="fas fa-rotate-left"></i> Reset
      </button>
    </div>
  </div>
</div>

<!-- Case Records Table Card -->
<div class="cases-table-card">
  <div class="cases-table-card-header">
    <div class="ctc-title"><i class="fas fa-table-list" style="color:var(--maroon)"></i> Case Records</div>
    <div class="ctc-hint"><i class="fas fa-arrows-left-right"></i> Swipe table horizontally to see all columns</div>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:90px">Case #</th>
          <th>Student</th>
          <th style="width:125px">Grade</th>
          <th>Type</th>
          <th style="width:115px">Status</th>
          <th style="width:95px">Priority</th>
          <th style="width:100px">Date</th>
          <th style="width:145px">Action</th>
        </tr>
      </thead>
      <tbody>$rows</tbody>
    </table>
  </div>
</div>

<div class="modal-overlay hidden" id="caseReviewModal" onclick="closeCaseReview(event)">
  <div class="modal-box" style="max-width:1120px;width:95%;padding:28px">
    <button class="modal-close" onclick="if(typeof closeCaseReview==='function'){closeCaseReview();}else{document.getElementById('caseReviewModal').classList.add('hidden');}"><i class="fas fa-times"></i></button>
    <h2 class="modal-title">Review Case</h2>
    <div id="caseReviewBody"></div>
  </div>
</div>

<!-- Restore & Reopen from Soft-Deleted History Modal (Requires Reason) -->
<div class="modal-overlay hidden" id="restoreSoftDeletedModal" onclick="if(event.target.id==='restoreSoftDeletedModal')closeRestoreSoftDeletedModal()">
  <div class="modal-box" style="max-width:500px;width:95%;padding:24px;border-radius:16px">
    <button class="modal-close" onclick="closeRestoreSoftDeletedModal()"><i class="fas fa-times"></i></button>
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px">
      <div style="width:42px;height:42px;border-radius:12px;background:#dcfce7;color:#15803d;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0">
        <i class="fas fa-undo"></i>
      </div>
      <div>
        <h3 style="margin:0;font-size:17px;font-weight:800;color:var(--text)">Restore &amp; Reopen Case</h3>
        <div id="restoreCaseSub" style="font-size:12.5px;color:var(--text-3);margin-top:2px"></div>
      </div>
    </div>
    <div id="restoreCaseErr" style="display:none;background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;padding:10px 12px;border-radius:8px;font-size:12.5px;margin-bottom:12px"></div>
    <div class="form-group" style="margin-bottom:12px">
      <label style="font-size:12.5px;font-weight:700;color:var(--text-2);display:block;margin-bottom:6px">Restore Status To</label>
      <select id="restoreCaseTargetStatus" class="status-select" style="width:100%">
        <option value="pending">Pending</option>
        <option value="ongoing">Ongoing</option>
      </select>
    </div>
    <div class="form-group" style="margin-bottom:16px">
      <label style="font-size:12.5px;font-weight:700;color:var(--text-2);display:block;margin-bottom:6px">Reason for Reopening / Restoring <span style="color:#dc2626">*</span></label>
      <textarea id="restoreCaseReasonInput" rows="4" placeholder="Explain why this soft-deleted record is being restored and reopened (recorded in Case Notes &amp; Audit Trail)..." style="width:100%;padding:10px 12px;border-radius:8px;border:1.5px solid var(--border);background:var(--bg);color:var(--text);font-size:13px;resize:vertical;box-sizing:border-box"></textarea>
    </div>
    <div style="display:flex;gap:10px;justify-content:flex-end">
      <button type="button" class="btn-secondary" onclick="closeRestoreSoftDeletedModal()">Cancel</button>
      <button type="button" class="btn-primary" id="btnConfirmRestoreCase" style="background:#16a34a;border-color:#16a34a" onclick="submitRestoreSoftDeletedCase()">
        <i class="fas fa-undo"></i> Confirm Restore &amp; Reopen
      </button>
    </div>
  </div>
</div>

<script>
const CURRENT_GRADE   = $currentGradeJs;
const CURRENT_SECTION = $currentSectionJs;

const CASE_SECTIONS = {
  '7':  ['Bonifacio', 'Burgos', 'Del Pilar', 'Diego Silang', 'Luna', 'Mabini', 'Malvar', 'Rizal'],
  '8':  ['Abrahams', 'Basho', 'Confucius', 'Ghandi', 'Goswami', 'Kalidasa', 'Mandela', 'Mencius', 'Tagore', 'Valmiki', 'Voltaire'],
  '9':  ['Bohr', 'Curie', 'Dalton', 'Darwin', 'Einstein', 'Faraday', 'Galileo', 'Newton'],
  '10': ['Aguinaldo', 'Aquino', 'Garcia', 'Laurel', 'Macapagal', 'Magsaysay', 'Marcos', 'Osmena', 'Quezon']
};

function populateSections(grade, selectedSec) {
  const sel = document.getElementById('sectionFilterSel');
  if (!sel) return;
  const secs = CASE_SECTIONS[grade] || [];
  let html = '<option value="">All Sections</option>';
  secs.forEach(function(s) {
    const selAttr = (s === selectedSec) ? ' selected' : '';
    html += '<option value="' + s + '"' + selAttr + '>' + s + '</option>';
  });
  sel.innerHTML = html;
}

function gradeFilterChange() {
  const grade = document.getElementById('gradeFilterSel').value;
  const url = new URL(window.location);
  if (grade) {
    url.searchParams.set('grade', grade);
  } else {
    url.searchParams.delete('grade');
  }
  // When grade changes (or is cleared to All Grades), clear section from URL
  url.searchParams.delete('section');
  const q = document.getElementById('searchQ')?.value.trim();
  if (q) url.searchParams.set('q', q);
  window.location = url;
}

let searchDebounceTimer = null;

function filterCasesLive(query) {
  const q = (query || '').trim().toLowerCase();
  const rows = document.querySelectorAll('.data-table tbody tr.case-row');
  const countBadge = document.getElementById('activeCasesCount');
  const tbody = document.querySelector('.data-table tbody');
  
  if (!tbody) return;

  // Remove existing dynamic no-match row if any
  const existingNoMatch = tbody.querySelector('.live-no-match-row');
  if (existingNoMatch) existingNoMatch.remove();

  if (!rows || rows.length === 0) return;

  if (!q) {
    rows.forEach(r => r.style.display = '');
    if (countBadge) countBadge.textContent = '(' + rows.length + ')';
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(() => syncSearchUrl(''), 300);
    return;
  }

  const tokens = q.split(/\s+/).filter(Boolean);
  let visibleCount = 0;

  rows.forEach(r => {
    const searchData = r.getAttribute('data-search') || '';
    const caseNumVal = (r.getAttribute('data-case-num') || '').toLowerCase();
    const caseDigits = caseNumVal.replace(/[^0-9]/g, '');
    const matchesAll = tokens.every(tok => {
      const m = tok.match(/^#?(?:c-)?(\\d+)$/i);
      if (m) {
        const wantDigits = m[1];
        const wantNum = parseInt(wantDigits, 10);
        const haveNum = caseDigits ? parseInt(caseDigits, 10) : NaN;
        if (!Number.isNaN(wantNum) && !Number.isNaN(haveNum) && wantNum === haveNum) return true;
        if (wantDigits.length >= 2 && caseDigits.includes(wantDigits)) return true;
        return caseNumVal === tok.toLowerCase();
      }
      return searchData.includes(tok);
    });
    if (matchesAll) {
      r.style.display = '';
      visibleCount++;
    } else {
      r.style.display = 'none';
    }
  });

  if (visibleCount === 0) {
    const noMatchTr = document.createElement('tr');
    noMatchTr.className = 'live-no-match-row';
    noMatchTr.innerHTML = '<td colspan="8" style="text-align:center;color:var(--text-3);padding:40px">' +
      '<i class="fas fa-search" style="margin-right:8px;opacity:0.5;font-size:16px"></i>' +
      'No cases found matching "<strong>' + escapeHtml(query) + '</strong>".</td>';
    tbody.appendChild(noMatchTr);
  }

  if (countBadge) {
    countBadge.textContent = '(' + visibleCount + (visibleCount !== rows.length ? ' of ' + rows.length : '') + ')';
  }

  clearTimeout(searchDebounceTimer);
  searchDebounceTimer = setTimeout(() => syncSearchUrl(q), 400);
}

function syncSearchUrl(q) {
  try {
    const url = new URL(window.location);
    if (q) url.searchParams.set('q', q);
    else url.searchParams.delete('q');
    window.history.replaceState({}, '', url);
  } catch (e) {}
}

function doSearch() {
  const input = document.getElementById('searchQ');
  const val = input ? input.value.trim() : '';
  filterCasesLive(val);
  syncSearchUrl(val);
}

function applyFilter(key, val) {
  const url = new URL(window.location);
  if (val) url.searchParams.set(key, val);
  else url.searchParams.delete(key);
  const q = document.getElementById('searchQ')?.value.trim();
  if (q) url.searchParams.set('q', q);
  window.location = url;
}

function clearFilters() {
  window.location = 'admin-cases.php';
}

let _restoreCaseId = null;
function openRestoreSoftDeletedModal(btn) {
  if (!btn) return;
  _restoreCaseId = Number(btn.dataset.caseId || 0);
  const cNum = btn.dataset.caseNum || '';
  const sName = btn.dataset.studentName || 'Student';
  document.getElementById('restoreCaseSub').textContent = 'Case #' + cNum + ' • ' + sName;
  document.getElementById('restoreCaseReasonInput').value = '';
  document.getElementById('restoreCaseTargetStatus').value = 'pending';
  const errEl = document.getElementById('restoreCaseErr');
  if (errEl) { errEl.style.display = 'none'; errEl.textContent = ''; }
  const modal = document.getElementById('restoreSoftDeletedModal');
  if (modal) {
    if (modal.parentElement !== document.body) document.body.appendChild(modal);
    modal.classList.remove('hidden');
    setTimeout(() => document.getElementById('restoreCaseReasonInput')?.focus(), 100);
  }
}

function closeRestoreSoftDeletedModal() {
  document.getElementById('restoreSoftDeletedModal')?.classList.add('hidden');
}

async function submitRestoreSoftDeletedCase() {
  if (!_restoreCaseId) return;
  const reason = (document.getElementById('restoreCaseReasonInput')?.value || '').trim();
  const targetStatus = document.getElementById('restoreCaseTargetStatus')?.value || 'pending';
  const errEl = document.getElementById('restoreCaseErr');
  const btn = document.getElementById('btnConfirmRestoreCase');
  if (reason.length < 5) {
    if (errEl) {
      errEl.textContent = 'Please provide a clear reason for restoring and reopening this case (at least 5 characters).';
      errEl.style.display = 'block';
    }
    document.getElementById('restoreCaseReasonInput')?.focus();
    return;
  }
  if (errEl) { errEl.style.display = 'none'; errEl.textContent = ''; }
  if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner"></span> Restoring…'; }
  try {
    const r = await apiPost(gnhsApi('soft_delete_record.php'), {
      action: 'restore',
      source_type: 'case',
      source_id: _restoreCaseId,
      reopen_reason: reason,
      target_status: targetStatus
    });
    if (r.success) {
      showToast(r.message || 'Case restored and reopened!', 'success');
      closeRestoreSoftDeletedModal();
      setTimeout(() => window.location.href = 'admin-cases.php', 250);
    } else {
      if (errEl) { errEl.textContent = r.message || 'Restore failed.'; errEl.style.display = 'block'; }
      if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-undo"></i> Confirm Restore &amp; Reopen'; }
    }
  } catch (e) {
    if (errEl) { errEl.textContent = 'Error restoring case.'; errEl.style.display = 'block'; }
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-undo"></i> Confirm Restore &amp; Reopen'; }
  }
}

function escapeHtml(str) {
  if (!str) return '';
  return String(str).replace(/[&<>"']/g, function(m) {
    return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
  });
}

// Live typing listener + pre-population
document.addEventListener('DOMContentLoaded', function() {
  const input = document.getElementById('searchQ');
  if (input) {
    input.addEventListener('input', function() {
      filterCasesLive(this.value);
    });
    if (input.value.trim()) {
      filterCasesLive(input.value.trim());
    }
  }

  if (CURRENT_GRADE) {
    populateSections(CURRENT_GRADE, CURRENT_SECTION);
  } else {
    populateSections('', '');
  }

  // Auto-open target case modal when arriving from Notification Overview (?open_case_num=C-XXXX or ?open_case=ID)
  try {
    const params = new URLSearchParams(window.location.search);
    const openCaseId = parseInt(params.get('open_case') || '0', 10);
    const openCaseNum = (params.get('open_case_num') || '').trim().toLowerCase();
    if (openCaseId > 0 && typeof openCaseReview === 'function') {
      setTimeout(() => openCaseReview(openCaseId), 120);
    } else if (openCaseNum) {
      const wantDigits = openCaseNum.replace(/[^0-9]/g, '');
      const matchRow = Array.from(document.querySelectorAll('.data-table tbody tr.case-row')).find(row => {
        const cn = (row.getAttribute('data-case-num') || '').toLowerCase();
        if (cn === openCaseNum) return true;
        const rDigits = cn.replace(/[^0-9]/g, '');
        return wantDigits && rDigits && parseInt(wantDigits, 10) === parseInt(rDigits, 10);
      });
      if (matchRow) {
        const cid = parseInt(matchRow.getAttribute('data-case-id') || '0', 10);
        if (cid > 0 && typeof openCaseReview === 'function') {
          setTimeout(() => openCaseReview(cid), 120);
        }
      }
    }
    if ((openCaseId > 0 || openCaseNum) && typeof stripOneShotModalUrlParams === 'function') {
      stripOneShotModalUrlParams();
    }
  } catch (e) {}
});
</script>
HTML;

renderLayout($user, 'All Cases', 'cases', $content);




