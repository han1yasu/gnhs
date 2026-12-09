<?php
function renderLayout(array $user, string $pageTitle, string $activeNav, string $content): void {
    $role     = $user['role'];
    $isTopAdmin = isTopAdminRole($role);
    $isAnyAdmin = isAdminRole($role);
    $initials = htmlspecialchars($user['avatar_initials'] ?? strtoupper($user['first_name'][0]));
    $fullName = htmlspecialchars($user['first_name'].' '.$user['last_name']);
    $roleLabel = [
        'student'     => 'Student',
        'teacher'     => 'Teacher',
        'admin'       => !empty($user['position']) ? $user['position'] : 'Guidance Counselor',
        'super_admin' => !empty($user['position']) ? $user['position'] : 'System Admin',
    ][$role] ?? $role;
    $email    = htmlspecialchars($user['email'] ?? '');
    $idNumber = htmlspecialchars($user['id_number'] ?? '');
    $grade    = htmlspecialchars($user['grade_section'] ?? '');
    $avatarPhoto = $user['avatar_photo'] ?? null;
    $avatarOnError = "onerror=\"handleAvatarError(this)\"";

    // Sidebar links grouped by category per role
    $navLinks = [
        'student' => [
            [
                'section' => null,
                'items' => [
                    ['icon'=>'fa-home',         'label'=>'Dashboard',       'href'=>'student-dashboard.php', 'key'=>'dashboard'],
                ]
            ],
            [
                'section' => 'Counseling & Concerns',
                'items' => [
                    ['icon'=>'fa-file-medical', 'label'=>'Submit Concern',  'href'=>'student-submit.php',    'key'=>'submit'],
                    ['icon'=>'fa-folder-open',  'label'=>'My Cases & Referrals', 'href'=>'student-cases.php', 'key'=>'cases'],
                    ['icon'=>'fa-comments',     'label'=>'Cases Chat',      'href'=>'student-chats.php',     'key'=>'chats'],
                    ['icon'=>'fa-calendar-alt', 'label'=>'My Sessions',     'href'=>'student-sessions.php',  'key'=>'sessions'],
                ]
            ],
            [
                'section' => 'History & Archives',
                'items' => [
                    ['icon'=>'fa-archive',      'label'=>'Case Archive',     'href'=>'student-archive.php',          'key'=>'archive'],
                    ['icon'=>'fa-history',      'label'=>'Chat Archive',     'href'=>'student-chat-archive.php',     'key'=>'chat_archive'],
                    ['icon'=>'fa-calendar-check','label'=>'Sessions Archive', 'href'=>'student-sessions-archive.php', 'key'=>'sessions_archive'],
                ]
            ],
        ],
        'teacher' => [
            [
                'section' => null,
                'items' => [
                    ['icon'=>'fa-home',         'label'=>'Dashboard',       'href'=>'teacher-dashboard.php', 'key'=>'dashboard'],
                ]
            ],
            [
                'section' => 'Students',
                'items' => [
                    ['icon'=>'fa-users',        'label'=>'Advisory Class',  'href'=>'teacher-advisory.php',    'key'=>'advisory'],
                    ['icon'=>'fa-user-plus',    'label'=>'Add Student',     'href'=>'teacher-add-student.php', 'key'=>'add_student'],
                ]
            ],
            [
                'section' => 'Referrals',
                'items' => [
                    ['icon'=>'fa-paper-plane',  'label'=>'Submit Referral', 'href'=>'teacher-referral.php',          'key'=>'referral'],
                    ['icon'=>'fa-list-alt',     'label'=>'My Referrals',    'href'=>'teacher-referrals.php',         'key'=>'referrals'],
                    ['icon'=>'fa-comments',     'label'=>'Referrals Chat',  'href'=>'teacher-referrals-chat.php',    'key'=>'referrals_chat'],
                    ['icon'=>'fa-archive',      'label'=>'Referrals Archive','href'=>'teacher-referrals-archive.php','key'=>'referrals_archive'],
                ]
            ],
        ],
        'admin' => [
            [
                'section' => null,
                'items' => [
                    ['icon'=>'fa-home',         'label'=>'Dashboard',       'href'=>'admin-dashboard.php',   'key'=>'dashboard'],
                ]
            ],
            [
                'section' => 'Case Management',
                'items' => [
                    ['icon'=>'fa-folder-open',  'label'=>'All Cases',       'href'=>'admin-cases.php',       'key'=>'cases'],
                    ['icon'=>'fa-comments',     'label'=>'Cases Chat',      'href'=>'admin-chats.php',       'key'=>'chats'],
                    ['icon'=>'fa-reply-all',    'label'=>'Follow Ups',      'href'=>'admin-followups.php',   'key'=>'followups'],
                    ['icon'=>'fa-calendar-alt', 'label'=>'Sessions',        'href'=>'admin-sessions.php',    'key'=>'sessions'],
                ]
            ],
            [
                'section' => 'Referrals',
                'items' => [
                    ['icon'=>'fa-exchange-alt', 'label'=>'Referrals',           'href'=>'admin-referrals.php',          'key'=>'referrals'],
                    ['icon'=>'fa-share-square', 'label'=>'External Referrals',  'href'=>'admin-external-referrals.php', 'key'=>'external_referrals'],
                    ['icon'=>'fa-comments',     'label'=>'Referrals Chat',      'href'=>'admin-referrals-chat.php',     'key'=>'referrals_chat'],
                ]
            ],
            [
                'section' => 'Archives',
                'items' => [
                    [
                        'icon'=>'fa-archive',
                        'label'=>'Archive',
                        'key'=>'archive_group',
                        'children'=>[
                            ['icon'=>'fa-folder',         'label'=>'Cases Archive',     'href'=>'admin-archive.php',          'key'=>'archive'],
                            ['icon'=>'fa-history',        'label'=>'Chat Archive',      'href'=>'admin-chat-archive.php',     'key'=>'chat_archive'],
                            ['icon'=>'fa-exchange-alt',   'label'=>'Referrals Archive', 'href'=>'admin-referrals-archive.php','key'=>'referrals_archive'],
                            ['icon'=>'fa-calendar-check', 'label'=>'Sessions Archive',  'href'=>'admin-sessions-archive.php', 'key'=>'sessions_archive'],
                        ]
                    ],
                ]
            ],
            [
                'section' => 'Administration',
                'items' => [
                    ['icon'=>'fa-users-cog',      'label'=>'User Accounts',   'href'=>'admin-users.php',           'key'=>'users'],
                    ['icon'=>'fa-chart-bar',      'label'=>'Analytics',       'href'=>'admin-analytics.php',       'key'=>'analytics'],
                    ['icon'=>'fa-user-plus',      'label'=>'Add Student',     'href'=>'admin-add-student.php',     'key'=>'add_student'],
                    ['icon'=>'fa-shield-alt',     'label'=>'2FA Requests',    'href'=>'admin-2fa-requests.php',    'key'=>'2fa_requests'],
                    ['icon'=>'fa-clipboard-list', 'label'=>'Audit Trail',     'href'=>'admin-audit-logs.php',      'key'=>'audit_logs'],
                ]
            ],
        ],
    ];
    $navLinks['super_admin'] = $navLinks['admin'];
    $navLinks['super_admin'][4]['items'][0]['label'] = 'User Hierarchy';
    $navLinks['super_admin'][4]['items'][2]['label'] = 'Add Account';

    $pending2faCount = 0;
    if ($isAnyAdmin) {
        try {
            $db = getDB();
            $pending2faCount = (int)$db->query("SELECT COUNT(*) FROM users WHERE totp_reset_requested = 1")->fetchColumn();
        } catch(Exception $e){}
    }

    $sections = $navLinks[$role] ?? [];
    $sidebarLinks = '';
    foreach ($sections as $sec) {
        if (!empty($sec['section'])) {
            $secTitle = htmlspecialchars($sec['section']);
            $sidebarLinks .= "<div class='nav-section-title'>{$secTitle}</div>";
        }
        foreach ($sec['items'] as $l) {
            if (!empty($l['children'])) {
                $childKeys = array_column($l['children'], 'key');
                $isGroupActive = in_array($activeNav, $childKeys);
                $openClass = $isGroupActive ? 'open' : '';
                $showClass = $isGroupActive ? 'show' : '';
                $activeClass = $isGroupActive ? 'active active-parent' : '';
                $ariaExpanded = $isGroupActive ? 'true' : 'false';
                $groupId = 'sb-group-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $l['key']);

                $sublinksHtml = '';
                foreach ($l['children'] as $child) {
                    $cActive = ($child['key'] === $activeNav) ? 'active' : '';
                    $sublinksHtml .= "<a href='{$child['href']}' class='sb-sublink $cActive' id='sb-link-{$child['key']}' data-nav-key='{$child['key']}'><i class='fas {$child['icon']}'></i><span>{$child['label']}</span></a>";
                }

                $sidebarLinks .= "
                <div class='sb-dropdown-group $openClass' id='{$groupId}-wrap' data-nav-key='{$l['key']}'>
                  <button type='button' class='sb-link sb-dropdown-btn $activeClass $openClass' onclick='toggleSbDropdown(\"{$groupId}\")' aria-expanded='$ariaExpanded' id='{$groupId}-btn'>
                    <i class='fas {$l['icon']}'></i>
                    <span>{$l['label']}</span>
                    <i class='fas fa-chevron-down sb-chevron'></i>
                  </button>
                  <div class='sb-submenu $showClass' id='{$groupId}-menu'>
                    $sublinksHtml
                  </div>
                </div>";
            } else {
                $active = $l['key']===$activeNav ? 'active' : '';
                $badge = '';
                if ($l['key'] === '2fa_requests' && $pending2faCount > 0) {
                    $badge = "<span class='badge-notif' style='margin-left:auto;background:var(--danger);color:#fff;font-size:10px;font-weight:800;padding:2px 7px;border-radius:50px;min-width:20px;text-align:center'>$pending2faCount</span>";
                }
                $sidebarLinks .= "<a href='{$l['href']}' class='sb-link $active' id='sb-link-{$l['key']}' data-nav-key='{$l['key']}'><i class='fas {$l['icon']}'></i><span>{$l['label']}</span>$badge</a>";
            }
        }
    }

    // Split grade_section into grade and section display
    $gradeRow = '';
    if ($grade) {
        // Expected format: "Grade 9 - Mabini"
        $parts = explode(' - ', $grade, 2);
        $gradeDisplay   = htmlspecialchars(trim($parts[0] ?? $grade));
        $sectionDisplay = htmlspecialchars(trim($parts[1] ?? ''));
        $gradeRow = "
        <div class='profile-info-item'>
          <i class='fas fa-layer-group'></i>
          <div><label>Grade Level</label><span>$gradeDisplay</span></div>
        </div>";
        if ($sectionDisplay) {
            $gradeRow .= "
        <div class='profile-info-item'>
          <i class='fas fa-users'></i>
          <div><label>Section</label><span>$sectionDisplay</span></div>
        </div>";
        }
    }

    $dashboardUrl = ($role === 'teacher') 
        ? 'teacher-dashboard.php' 
        : ($isAnyAdmin ? 'admin-dashboard.php' : 'student-dashboard.php');

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title><?= htmlspecialchars($pageTitle) ?> — GNHS Guidance</title>
  <link rel="icon" type="image/png" href="/gnhs-guidance/favicon.png?v=3"/>
  <link rel="icon" type="image/x-icon" href="/gnhs-guidance/favicon.ico?v=3"/>
  <link rel="shortcut icon" type="image/x-icon" href="/gnhs-guidance/favicon.ico?v=3"/>
  <link rel="apple-touch-icon" href="/gnhs-guidance/gnhs.png?v=3"/>
  <link rel="stylesheet" href="/gnhs-guidance/style.css?v=<?= @filemtime(__DIR__ . '/../style.css') ?: '4.0' ?>"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&family=Lora:ital,wght@0,400;0,600;1,400&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css" rel="stylesheet"/>
  <script>
    window.handleAvatarError = function(img) {
      if (!img) return;
      var step = parseInt(img.dataset.errStep || '0', 10);
      var src = img.getAttribute('src') || '';
      var candidates = [];
      if (src.indexOf('/gnhs-guidance/gnhs-guidance/uploads/') !== -1) {
        candidates.push(src.replace('/gnhs-guidance/gnhs-guidance/uploads/', '/gnhs-guidance/uploads/'));
        candidates.push(src.replace('/gnhs-guidance/gnhs-guidance/uploads/', '/uploads/'));
      } else if (src.indexOf('/gnhs-guidance/uploads/') !== -1) {
        candidates.push(src.replace('/gnhs-guidance/uploads/', '/gnhs-guidance/gnhs-guidance/uploads/'));
        candidates.push(src.replace('/gnhs-guidance/uploads/', '/uploads/'));
      } else if (src.indexOf('/uploads/') !== -1) {
        candidates.push(src.replace('/uploads/', '/gnhs-guidance/uploads/'));
        candidates.push(src.replace('/uploads/', '/gnhs-guidance/gnhs-guidance/uploads/'));
      }
      if (step < candidates.length) {
        img.dataset.errStep = String(step + 1);
        img.src = candidates[step];
        return;
      }
      img.style.display = 'none';
      if (img.parentElement) {
        var fb = img.parentElement.querySelector('.avatar-fallback');
        if (fb) fb.style.display = 'flex';
      }
    };
  </script>
  <style>
    /* Critical global dark mode safeguards */
    [data-theme="dark"] .user-card,
    [data-theme="dark"] .notif-dropdown,
    [data-theme="dark"] .notif-panel,
    [data-theme="dark"] .content-card,
    [data-theme="dark"] .sum-card,
    [data-theme="dark"] .modal-box {
      background: var(--bg2) !important;
      background-color: #1e1e1e !important;
      border-color: var(--border) !important;
      color: var(--text) !important;
    }
    [data-theme="dark"] .user-card-name,
    [data-theme="dark"] .notif-header,
    [data-theme="dark"] .notif-header strong {
      color: var(--text) !important;
    }
    [data-theme="dark"] .notif-item {
      border-bottom: 1px solid var(--border) !important;
      color: var(--text) !important;
    }
    [data-theme="dark"] .notif-msg {
      color: var(--text-2) !important;
    }
  </style>
  <script>
    (function(){
      var t = localStorage.getItem('theme') || 'light';
      document.documentElement.setAttribute('data-theme', t);
      document.documentElement.setAttribute('data-color', 'maroon');
      localStorage.setItem('colorTheme', 'maroon');
      window.currentUserRole = <?= json_encode($role) ?>;
      window.isTopAdminUser = <?= json_encode($isTopAdmin) ?>;
      window.currentUserName = <?= json_encode($fullName) ?>;
      window.currentUserAdvisory = <?= json_encode($user['advisory_class'] ?? '') ?>;
    })();
  </script>
</head>
<body class="dashboard-page">

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <a href="<?= $dashboardUrl ?>" class="sb-brand" title="Go to Dashboard">
    <img src="/gnhs-guidance/gnhs.png" alt="GNHS Logo" class="sb-logo-img"/>
    <div>
      <div class="sb-school">GNHS</div>
      <div class="sb-sub">Guidance System</div>
    </div>
  </a>
  <nav class="sb-nav">
    <?= $sidebarLinks ?>
  </nav>
  <div class="sb-user" id="sidebarUserBtn" onclick="openProfileModal()" style="cursor:pointer;padding-bottom:max(22px, calc(env(safe-area-inset-bottom, 16px) + 14px));margin-bottom:6px;" title="View Profile / Change Password">
    <div style="width:36px;height:36px;min-width:36px;min-height:36px;border-radius:10px;overflow:hidden;flex-shrink:0;border:2px solid rgba(255,255,255,.25);position:relative;">
      <?php if ($avatarPhoto): ?>
        <img src="<?= htmlspecialchars($avatarPhoto) ?>" alt="Avatar" <?= $avatarOnError ?> style="width:36px;height:36px;object-fit:cover;object-position:center top;display:block;"/>
        <div class="sb-avatar avatar-fallback" style="display:none;"><?= $initials ?></div>
      <?php else: ?>
        <div class="sb-avatar"><?= $initials ?></div>
      <?php endif; ?>
    </div>
    <div class="sb-user-info">
      <div class="sb-user-name"><?= $fullName ?></div>
      <div class="sb-user-role"><?= $roleLabel ?></div>
    </div>
    <a href="#" class="sb-logout" title="Logout" onclick="event.stopPropagation();event.preventDefault();confirmLogout()">
      <i class="fas fa-sign-out-alt"></i>
    </a>
  </div>
</aside>

<!-- SIDEBAR BACKDROP FOR MOBILE -->
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar(false)"></div>

<!-- MAIN -->
<div class="main-content">
  <header class="topbar">
    <div class="topbar-left">
      <button class="topbar-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
      </button>
      <a href="<?= $dashboardUrl ?>" class="topbar-brand" id="topbarBrand" title="Go to Dashboard">
        <img src="/gnhs-guidance/gnhs.png" alt="GNHS Logo" class="topbar-logo-img"/>
        <div class="topbar-school-info">
          <span class="topbar-school-name">Guinayang National High School</span>
          <span class="topbar-page-title"><?= htmlspecialchars($pageTitle) ?></span>
        </div>
      </a>
      <?php if ($isTopAdmin): ?>
      <button type="button" class="topbar-ai-settings-btn" id="topAdminAiSettingsBtn" onclick="openTopAdminAiSettingsModal()" title="AI &amp; System Settings (Developer / Principal)">
        <i class="fas fa-sliders-h"></i>
        <span class="ai-settings-btn-text">AI Settings</span>
      </button>
      <?php endif; ?>
    </div>
    <div class="topbar-right">
      <button type="button" class="help-tour-btn" id="tourTriggerBtn" onclick="startSystemTour()" title="Walk Me Through the System">
        <i class="fas fa-compass"></i>
        <span class="tour-btn-text">Guide Me</span>
      </button>
      <button type="button" class="theme-toggle-btn" id="themeToggleBtn" onclick="toggleTheme()" title="Toggle Dark / Light Mode" aria-label="Toggle Theme">
        <i class="fas fa-moon" id="themeToggleIcon"></i>
      </button>
      <button class="notif-btn" id="topbarNotifBtn" onclick="toggleNotifs()" title="Notifications">
        <i class="fas fa-bell"></i>
        <span class="notif-dot hidden" id="notifDot"></span>
      </button>
      <div class="topbar-user" id="topbarUserBtn" onclick="toggleProfileMenu(event)" style="cursor:pointer;position:relative">
        <div style="width:32px;height:32px;min-width:32px;min-height:32px;border-radius:8px;overflow:hidden;flex-shrink:0;position:relative;">
          <?php if ($avatarPhoto): ?>
            <img src="<?= htmlspecialchars($avatarPhoto) ?>" alt="Avatar" <?= $avatarOnError ?> style="width:32px;height:32px;object-fit:cover;object-position:center top;display:block;"/>
            <div class="tb-avatar avatar-fallback" style="display:none;"><?= $initials ?></div>
          <?php else: ?>
            <div class="tb-avatar"><?= $initials ?></div>
          <?php endif; ?>
        </div>
        <span class="tb-user-name-text"><?= $fullName ?></span>
        <i class="fas fa-chevron-down" style="font-size:11px;color:var(--text-3);margin-left:4px"></i>
        <div class="profile-dropdown hidden" id="profileDropdown">
          <div class="pd-header">
            <div style="width:40px;height:40px;min-width:40px;min-height:40px;border-radius:10px;overflow:hidden;flex-shrink:0;border:2px solid rgba(255,255,255,.3);position:relative;">
              <?php if ($avatarPhoto): ?>
                <img src="<?= htmlspecialchars($avatarPhoto) ?>" alt="Avatar" <?= $avatarOnError ?> style="width:40px;height:40px;object-fit:cover;object-position:center top;display:block;"/>
                <div class="pd-avatar avatar-fallback" style="display:none;"><?= $initials ?></div>
              <?php else: ?>
                <div class="pd-avatar"><?= $initials ?></div>
              <?php endif; ?>
            </div>
            <div>
              <div class="pd-name"><?= $fullName ?></div>
              <div class="pd-role"><?= $roleLabel ?></div>
            </div>
          </div>
          <div class="pd-divider"></div>
          <button class="pd-item" onclick="event.stopPropagation();openProfileModal()"><i class="fas fa-user"></i> My Profile</button>
          <button class="pd-item" onclick="toggleProfileMenu(); startSystemTour();"><i class="fas fa-compass" style="color:var(--maroon)"></i> Walk Me Through</button>
          <button class="pd-item pd-logout" onclick="confirmLogout()"><i class="fas fa-sign-out-alt"></i> Logout</button>
        </div>
      </div>
    </div>
  </header>

  <!-- Notification Dropdown -->
  <div class="notif-dropdown hidden" id="notifDropdown">
    <div class="notif-header">
      <strong>Notifications</strong>
      <div style="display:flex;align-items:center;gap:8px">
        <?php if ($isAnyAdmin || $role === 'teacher'): ?>
        <button type="button" id="pushPermBtn" onclick="event.stopPropagation(); requestUrgentPushPermission(event);" style="display:none;font-size:11px;font-weight:700;background:#ffedd5;color:#c2410c;border:1px solid #fdba74;padding:3px 8px;border-radius:6px;cursor:pointer;align-items:center;gap:4px" title="Receive real-time OS browser push notifications even when minimized">
          <i class="fas fa-bell"></i> Enable Push
        </button>
        <?php endif; ?>
        <button onclick="markAllRead()">Mark all read</button>
      </div>
    </div>
    <div id="notifList" style="max-height:420px;overflow-y:auto"><div style="padding:20px;text-align:center;color:var(--text-3)">Loading…</div></div>
  </div>

  <!-- Notification Overview Modal -->
  <div class="modal-overlay hidden" id="notifOverviewModal" onclick="closeNotifOverviewOnBackdrop(event)" style="z-index: 2500;">
    <div class="modal-box" style="max-width: 580px; width: 95%; border-radius: 20px; padding: 0; overflow: hidden; box-shadow: var(--shadow-lg);">
      <div style="background: var(--bg2); padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; align-items: flex-start; justify-content: space-between; gap: 16px;">
        <div style="display: flex; gap: 14px; align-items: center;">
          <div id="notifModalIconBox" style="width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; background: var(--maroon-tint); color: var(--maroon);">
            <i class="fas fa-bell"></i>
          </div>
          <div>
            <div id="notifModalBadge" style="display: inline-block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; padding: 2px 8px; border-radius: 6px; margin-bottom: 4px; background: #fff0f0; color: var(--maroon);">Notification</div>
            <h3 id="notifModalTitle" style="font-size: 17px; font-weight: 800; color: var(--text); margin: 0; line-height: 1.3;">Notification Overview</h3>
          </div>
        </div>
        <button type="button" class="modal-close" onclick="closeNotifOverview()" style="background: none; border: none; font-size: 18px; color: var(--text-3); cursor: pointer; padding: 6px; border-radius: 6px;" title="Close">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <div style="padding: 22px 24px; max-height: calc(85vh - 160px); overflow-y: auto;">
        <!-- Action Date & Time -->
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; background: var(--bg2); border: 1px solid var(--border); border-radius: 10px; padding: 12px 16px; margin-bottom: 18px;">
          <div style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text-2);">
            <i class="fas fa-clock" style="color: var(--maroon); font-size: 15px;"></i>
            <strong>Action Date &amp; Time:</strong>
            <span id="notifModalDateTime" style="font-weight: 600; color: var(--text);"></span>
          </div>
          <div id="notifModalTimeAgo" style="font-size: 12px; font-weight: 600; color: var(--text-3); background: var(--bg); padding: 3px 10px; border-radius: 20px; border: 1px solid var(--border);"></div>
        </div>

        <!-- Overview Content -->
        <div style="margin-bottom: 18px;">
          <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px; color: var(--text-3); display: block; margin-bottom: 8px;">
            Overview &amp; Details
          </label>
          <div id="notifModalMessage" style="font-size: 14.5px; line-height: 1.65; color: var(--text); background: var(--bg); border: 1px solid var(--border); border-radius: 10px; padding: 16px; white-space: pre-line;"></div>
        </div>

        <!-- Structured Details Grid -->
        <div id="notifModalDetailsCard" class="hidden" style="background: var(--bg2); border: 1px solid var(--border); border-radius: 10px; padding: 16px; margin-bottom: 8px;">
          <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; color: var(--text-2); margin-bottom: 12px; display: flex; align-items: center; gap: 6px;">
            <i class="fas fa-info-circle" style="color: #2563eb;"></i> Quick Summary
          </div>
          <div id="notifModalDetailsList" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; font-size: 13px;"></div>
        </div>
      </div>

      <div style="background: var(--bg2); padding: 16px 24px; border-top: 1px solid var(--border); display: flex; align-items: center; justify-content: flex-end; gap: 12px;">
        <button type="button" class="btn-secondary" onclick="closeNotifOverview()" style="padding: 8px 18px; font-size: 13px;">Close</button>
        <a id="notifModalActionBtn" href="#" class="btn-primary" style="padding: 8px 20px; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;">
          <span>View Details</span> <i class="fas fa-arrow-right"></i>
        </a>
      </div>
    </div>
  </div>

  <!-- Logout Confirmation Modal -->
  <div class="modal-overlay hidden" id="logoutModal">
    <div class="modal-box" style="max-width:380px;text-align:center">
      <div style="width:64px;height:64px;border-radius:50%;background:#fef2f2;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:28px;color:#dc2626">
        <i class="fas fa-sign-out-alt"></i>
      </div>
      <h2 class="modal-title" style="font-size:20px">Confirm Logout</h2>
      <p style="color:var(--text-2);font-size:14px;margin-bottom:24px">Are you sure you want to log out of your account?</p>
      <div style="display:flex;gap:12px">
        <button class="btn-secondary" style="flex:1" onclick="document.getElementById('logoutModal').classList.add('hidden')">
          <i class="fas fa-times"></i> Cancel
        </button>
        <a href="/gnhs-guidance/api/logout.php" class="btn-primary" style="flex:1;justify-content:center;text-decoration:none;display:inline-flex;align-items:center;gap:8px">
          <i class="fas fa-sign-out-alt"></i> Yes, Logout
        </a>
      </div>
    </div>
  </div>

  <!-- Profile Modal -->
  <div class="modal-overlay hidden" id="profileModal" onclick="if(event.target.id==='profileModal')closeProfileModal()">
    <div class="modal-box" style="max-width:480px;padding:26px 28px">
      <button class="modal-close" onclick="closeProfileModal()"><i class="fas fa-times"></i></button>

      <!-- Tab 1: Profile Info -->
      <div id="pTabContentInfo">
        <div style="text-align:center;margin-bottom:20px">
          <!-- Avatar circle — click overlay to change -->
          <div class="profile-avatar-wrap" onclick="document.getElementById('avatarFileInput').click()" title="Click to change photo">
            <?php if ($avatarPhoto): ?>
              <img src="<?= htmlspecialchars($avatarPhoto) ?>" alt="Avatar" <?= $avatarOnError ?> class="profile-big-avatar-img" id="profileAvatarPreview"/>
              <div class="profile-big-avatar avatar-fallback" id="profileAvatarPreviewFallback" style="display:none;"><?= $initials ?></div>
            <?php else: ?>
              <div class="profile-big-avatar" id="profileAvatarPreview"><?= $initials ?></div>
            <?php endif; ?>
            <div class="profile-avatar-overlay">
              <i class="fas fa-camera"></i>
              <span>Change</span>
            </div>
          </div>
          <input type="file" id="avatarFileInput" accept="image/jpeg,image/png,image/webp" style="display:none" onchange="uploadAvatar(this)"/>
          <!-- Buttons row -->
          <div class="profile-avatar-actions">
            <button class="profile-change-photo" onclick="document.getElementById('avatarFileInput').click()">
              <i class="fas fa-camera"></i> Change Photo
            </button>
            <?php if ($avatarPhoto): ?>
              <button class="profile-remove-photo" id="removePhotoBtn" onclick="removeAvatar()">
                <i class="fas fa-trash-alt"></i> Remove
              </button>
            <?php else: ?>
              <button class="profile-remove-photo" id="removePhotoBtn" onclick="removeAvatar()" style="display:none">
                <i class="fas fa-trash-alt"></i> Remove
              </button>
            <?php endif; ?>
          </div>
          <h2 style="font-size:20px;font-weight:900;margin-top:12px"><?= $fullName ?></h2>
          <span class="profile-role-badge"><?= $roleLabel ?></span>
        </div>
        <div class="profile-info-grid">
          <div class="profile-info-item">
            <i class="fas fa-envelope"></i>
            <div><label>Email Address</label><span><?= $email ?></span></div>
          </div>
          <div class="profile-info-item">
            <i class="fas fa-id-card"></i>
            <div><label>ID Number</label><span><?= $idNumber ?></span></div>
          </div>
          <div class="profile-info-item">
            <i class="fas fa-user-tag"></i>
            <div><label>Role</label><span><?= $roleLabel ?></span></div>
          </div>
          <?= $gradeRow ?>
        </div>
        <div style="display:flex;gap:10px;margin-top:20px">
          <button type="button" class="btn-secondary" style="flex:1;display:inline-flex;align-items:center;justify-content:center;gap:6px" onclick="switchProfileModalTab('security')">
            <i class="fas fa-key"></i> Change Password
          </button>
          <button type="button" class="btn-primary" style="flex:1;display:inline-flex;align-items:center;justify-content:center;gap:6px" onclick="confirmLogout()">
            <i class="fas fa-sign-out-alt"></i> Logout
          </button>
        </div>
      </div>

      <!-- Tab 2: Change Password -->
      <div id="pTabContentSecurity" class="hidden">
        <div style="display:flex;align-items:center;justify-content:flex-start;margin-bottom:12px">
          <button type="button" class="modal-back" onclick="switchProfileModalTab('info')" style="margin:0;cursor:pointer;background:none;border:none;color:var(--text-3);font-size:13px;display:inline-flex;align-items:center;gap:6px;font-weight:600">
            <i class="fas fa-arrow-left"></i> Back to Profile
          </button>
        </div>
        <div style="text-align:center;margin-bottom:18px">
          <div style="width:52px;height:52px;border-radius:14px;background:var(--maroon-pale);color:var(--maroon);display:flex;align-items:center;justify-content:center;margin:0 auto 10px;font-size:22px">
            <i class="fas fa-shield-alt"></i>
          </div>
          <h2 style="font-size:19px;font-weight:900;color:var(--text);margin-bottom:4px">Change Password</h2>
          <span style="font-size:12.5px;color:var(--text-3)">Update your account password. Choose at least 8 characters.</span>
        </div>

        <div id="cpAlertMsg" style="display:none;margin-bottom:14px"></div>

        <form id="profileChangePassForm" onsubmit="event.preventDefault();submitChangePassword();">
          <div class="form-group" style="margin-bottom:14px">
            <label style="font-size:12px;font-weight:700;color:var(--text-2);margin-bottom:5px;display:block">
              Current Password <span style="color:#dc2626">*</span>
            </label>
            <div class="input-wrap" style="position:relative">
              <i class="fas fa-lock"></i>
              <input type="password" id="cpCurrentPass" placeholder="Enter your current password" required autocomplete="current-password" style="width:100%;padding-right:40px"/>
              <button type="button" class="toggle-pass" onclick="togglePassVisibility('cpCurrentPass', this)" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-3);cursor:pointer">
                <i class="fas fa-eye"></i>
              </button>
            </div>
          </div>

          <div class="form-group" style="margin-bottom:14px">
            <label style="font-size:12px;font-weight:700;color:var(--text-2);margin-bottom:5px;display:block">
              New Password <span style="color:#dc2626">*</span>
            </label>
            <div class="input-wrap" style="position:relative">
              <i class="fas fa-key"></i>
              <input type="password" id="cpNewPass" placeholder="Minimum 8 characters" minlength="8" required autocomplete="new-password" oninput="checkProfilePassStrength()" style="width:100%;padding-right:40px"/>
              <button type="button" class="toggle-pass" onclick="togglePassVisibility('cpNewPass', this)" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-3);cursor:pointer">
                <i class="fas fa-eye"></i>
              </button>
            </div>
            <div id="cpStrengthIndicator" style="font-size:11.5px;color:var(--text-3);margin-top:4px">
              <i class="fas fa-info-circle"></i> Must be at least 8 characters
            </div>
          </div>

          <div class="form-group" style="margin-bottom:18px">
            <label style="font-size:12px;font-weight:700;color:var(--text-2);margin-bottom:5px;display:block">
              Confirm New Password <span style="color:#dc2626">*</span>
            </label>
            <div class="input-wrap" style="position:relative">
              <i class="fas fa-check-double"></i>
              <input type="password" id="cpConfirmPass" placeholder="Re-type new password" minlength="8" required autocomplete="new-password" oninput="checkProfilePassStrength()" style="width:100%;padding-right:40px"/>
              <button type="button" class="toggle-pass" onclick="togglePassVisibility('cpConfirmPass', this)" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-3);cursor:pointer">
                <i class="fas fa-eye"></i>
              </button>
            </div>
            <div id="cpMatchIndicator" style="font-size:11.5px;color:var(--text-3);margin-top:4px"></div>
          </div>

          <div style="display:flex;gap:10px">
            <button type="button" class="btn-secondary" style="flex:1" onclick="switchProfileModalTab('info')">
              Cancel
            </button>
            <button type="submit" class="btn-primary" id="btnSubmitChangePass" style="flex:1.5;background:var(--maroon);display:inline-flex;align-items:center;justify-content:center;gap:6px">
              <i class="fas fa-check-circle"></i> Update Password
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <main class="page-content">
    <?= $content ?>
  </main>
  <!-- Cropper Modal -->
  <div class="modal-overlay hidden" id="cropperModal" style="z-index: 2000;">
    <div class="modal-box" style="max-width:500px;text-align:center;">
      <h2 class="modal-title" style="margin-bottom: 16px;">Crop Profile Picture</h2>
      <div style="max-height:400px;overflow:hidden;margin-bottom:20px;background:#f0f0f2;border-radius:8px;">
        <img id="cropperImage" src="" style="max-width:100%; display:block;" />
      </div>
      <div style="display:flex;gap:12px">
        <button class="btn-secondary" style="flex:1" onclick="cancelCrop()">
          <i class="fas fa-times"></i> Cancel
        </button>
        <button class="btn-primary" style="flex:1;justify-content:center" onclick="confirmCrop()">
          <i class="fas fa-crop"></i> Crop & Save
        </button>
      </div>
    </div>
  </div>

  <!-- Bulk CSV & Excel Import Modal (Available for Top Admins [All Users], Guidance Counselors [Students/Teachers] & Teachers [Students]) -->
  <?php if ($isAnyAdmin || $role === 'teacher'):
    $isCsvAdmin = $isAnyAdmin;
    $isTopCsvAdmin = $isTopAdmin;
    $tplBase = (strpos($_SERVER['REQUEST_URI'] ?? '', '/pages/') !== false ? '../api/download_student_template.php' : 'api/download_student_template.php');
  ?>
  <div class="modal-overlay hidden" id="csvImportModal" style="z-index: 2100;" onclick="if(event.target.id==='csvImportModal')closeCsvImportModal()">
    <div class="modal-box" style="max-width:820px;width:95vw;max-height:90vh;display:flex;flex-direction:column;padding:24px 26px;text-align:left;overflow-y:auto">
      
      <!-- Modal Header -->
      <div style="display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--border);padding-bottom:14px;margin-bottom:18px">
        <div style="display:flex;align-items:center;gap:12px">
          <div style="width:44px;height:44px;border-radius:12px;background:rgba(22,163,74,0.12);color:#16a34a;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0">
            <i class="fas fa-file-excel"></i>
          </div>
          <div>
            <h2 class="modal-title" style="margin:0;font-size:18px;text-align:left;display:flex;align-items:center;gap:8px">
              <?= $isCsvAdmin ? 'Import Users via CSV / Excel' : 'Import Students via CSV / Excel' ?>
            </h2>
            <div style="font-size:12px;color:var(--text-3);margin-top:2px">
              <?= $isCsvAdmin ? 'Select an Excel (<code>.xlsx</code>/<code>.xls</code>) or <code>.csv</code> file to bulk-create Student, Teacher, or Guidance/Admin accounts' : 'Select an Excel (<code>.xlsx</code>/<code>.xls</code>) or <code>.csv</code> spreadsheet to enroll multiple student accounts' ?>
            </div>
          </div>
        </div>
        <button type="button" class="modal-close" onclick="closeCsvImportModal()" style="position:static"><i class="fas fa-times"></i></button>
      </div>

      <div id="csvModalInlineErr" class="error-msg" style="display:none;margin-bottom:14px"></div>

      <!-- Native OS File Manager Input (Filtered strictly to Excel & CSV) -->
      <input type="file" id="globalCsvFileInput" accept=".csv, .xlsx, .xls, text/csv, application/vnd.ms-excel, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);border:0;opacity:0" onchange="handleGlobalCsvSelect(this)" />

      <!-- Step 1: Upload / Dropzone Screen -->
      <div id="csvModalUploadStep">
        <?php if ($isCsvAdmin): ?>
        <div style="background:var(--bg2);border:1px solid var(--border);border-radius:10px;padding:12px 14px;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
          <div style="font-size:12.5px;font-weight:700;color:var(--text)">
            <i class="fas fa-users-cog" style="color:var(--maroon);margin-right:6px"></i> Default User Role (used when CSV has no <code>role</code> column):
          </div>
          <select id="csvDefaultRoleSel" class="status-select" style="min-width:210px">
            <option value="student">Student</option>
            <option value="teacher">Teacher</option>
            <?php if ($isTopCsvAdmin): ?>
            <option value="admin">Guidance Counselor</option>
            <option value="super_admin">Top Admin (Principal / Developer)</option>
            <?php endif; ?>
          </select>
        </div>
        <?php endif; ?>

        <!-- Guidelines banner -->
        <div style="background:var(--maroon-pale, #fff0f0);border:1px solid rgba(85,0,0,0.12);border-radius:12px;padding:14px 16px;margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
          <div style="font-size:12.5px;color:var(--text-2);line-height:1.5;max-width:480px">
            <strong style="color:var(--maroon);display:block;margin-bottom:2px"><i class="fas fa-info-circle"></i> Spreadsheet Column Headers:</strong>
            <?php if ($isCsvAdmin): ?>
              <code>first_name</code>, <code>last_name</code>, <code>id_number</code> (or <code>lrn</code>), <code>email</code>, plus optional <code>role</code> (<?= $isTopCsvAdmin ? '<code>super_admin</code> / <code>admin</code> / <code>teacher</code> / <code>student</code>' : '<code>student</code> / <code>teacher</code>' ?>), <code>position</code>, <code>grade_level</code>, <code>section</code>
            <?php else: ?>
              <code>first_name</code>, <code>last_name</code>, <code>lrn</code> (strictly 12 digits), <code>email</code>, <code>grade_level</code>, <code>section</code>
              <?= !empty($user['advisory_class']) ? '<br><span style="font-size:11.5px;color:var(--text-3)">Blank grade/section entries default to your advisory class: <strong>' . htmlspecialchars($user['advisory_class']) . '</strong></span>' : '' ?>
            <?php endif; ?>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <?php if ($isCsvAdmin): ?>
            <a href="<?= $tplBase ?>?scope=all" class="btn-sm-primary" style="background:var(--maroon);text-decoration:none;display:inline-flex;align-items:center;gap:6px;font-size:12px;padding:8px 12px;white-space:nowrap">
              <i class="fas fa-file-download"></i> All-Users Template
            </a>
            <?php endif; ?>
            <a href="<?= $tplBase ?>" class="btn-sm-primary" style="background:#2563eb;text-decoration:none;display:inline-flex;align-items:center;gap:6px;font-size:12px;padding:8px 12px;white-space:nowrap">
              <i class="fas fa-file-download"></i> Student Template
            </a>
          </div>
        </div>

        <!-- File Manager Dropzone / Click Box -->
        <label for="globalCsvFileInput" class="csv-dropzone" id="csvModalDropzone" ondragover="handleGlobalCsvDragOver(event)" ondragleave="handleGlobalCsvDragLeave(event)" ondrop="handleGlobalCsvDrop(event)" style="display:block;border:2px dashed #cbd5e1;border-radius:14px;padding:38px 20px;text-align:center;background:var(--bg2, #f8fafc);cursor:pointer;transition:all .2s">
          <i class="fas fa-file-excel" style="font-size:46px;color:#16a34a;margin-bottom:12px;display:block"></i>
          <div style="font-size:16px;font-weight:800;color:var(--text);margin-bottom:4px">Click to Open File Manager</div>
          <div style="font-size:13px;color:var(--text-3);margin-bottom:16px">Filters exclusively for Excel (<code>.xlsx</code>, <code>.xls</code>) and <code>.csv</code> spreadsheet files</div>
          <button type="button" class="btn-primary" onclick="event.preventDefault(); document.getElementById('globalCsvFileInput').click();" style="display:inline-flex;align-items:center;gap:8px;padding:10px 24px;font-size:14px;pointer-events:auto;background:var(--maroon);color:#fff;border-radius:8px">
            <i class="fas fa-folder-open"></i> Browse Files in File Manager
          </button>
        </label>
      </div>

      <!-- Step 2: Live Preview & Validation Screen -->
      <div id="csvModalPreviewStep" style="display:none">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:12px">
          <div>
            <h4 style="margin:0;font-size:14.5px;font-weight:800;color:var(--text);display:flex;align-items:center;gap:8px">
              <i class="fas fa-table" style="color:var(--maroon)"></i>
              <span>File: <span id="csvModalFileName" style="color:var(--maroon)"></span></span>
            </h4>
            <div style="font-size:12px;color:var(--text-3);margin-top:2px" id="csvModalMetaText"></div>
          </div>
          <div style="display:flex;gap:8px">
            <span class="badge-valid" id="csvModalValidBadge" style="background:#dcfce7;color:#166534;padding:4px 12px;border-radius:50px;font-size:12px;font-weight:700">
              <i class="fas fa-check-circle"></i> 0 Ready
            </span>
            <span class="badge-invalid" id="csvModalErrorBadge" style="background:#fee2e2;color:#991b1b;padding:4px 12px;border-radius:50px;font-size:12px;font-weight:700">
              <i class="fas fa-exclamation-circle"></i> 0 Errors
            </span>
          </div>
        </div>

        <div style="border:1px solid var(--border);border-radius:10px;overflow:hidden;max-height:300px;overflow-y:auto;overflow-x:auto;margin-bottom:16px">
          <table style="width:100%;border-collapse:collapse;font-size:12px" id="csvModalPreviewTable">
            <thead>
              <tr style="background:var(--bg2, #f8fafc);border-bottom:1px solid var(--border);color:var(--text-2);text-align:left">
                <th style="padding:10px 12px;width:35px;text-align:center">#</th>
                <th style="padding:10px 12px">Name</th>
                <th style="padding:10px 12px">Role / Position</th>
                <th style="padding:10px 12px;width:120px">ID / LRN</th>
                <th style="padding:10px 12px">Email Address</th>
                <th style="padding:10px 12px">Grade / Class</th>
                <th style="padding:10px 12px;width:105px">Status</th>
              </tr>
            </thead>
            <tbody id="csvModalPreviewTbody"></tbody>
          </table>
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;border-top:1px solid var(--border);padding-top:14px">
          <button type="button" class="btn-secondary" onclick="resetGlobalCsvModal()">
            <i class="fas fa-redo"></i> Choose Different File
          </button>
          <button type="button" class="btn-primary" id="btnConfirmGlobalImport" onclick="executeGlobalCsvModalImport()" style="background:linear-gradient(135deg,var(--maroon) 0%,#7a0c0c 100%);display:inline-flex;align-items:center;gap:8px;padding:10px 22px;font-size:13.5px">
            <i class="fas fa-user-check"></i> Import Valid Users (<span id="csvModalImportCountText">0</span>)
          </button>
        </div>
      </div>

      <!-- Step 3: Success Screen -->
      <div id="csvModalSuccessStep" style="display:none;text-align:center;padding:24px 12px">
        <div style="width:60px;height:60px;border-radius:50%;background:#dcfce7;color:#16a34a;display:inline-flex;align-items:center;justify-content:center;font-size:28px;margin-bottom:14px">
          <i class="fas fa-check"></i>
        </div>
        <h3 style="font-size:20px;font-weight:900;color:var(--text);margin:0 0 6px" id="csvModalSuccessTitle">Import Completed!</h3>
        <p style="font-size:13.5px;color:var(--text-2);margin:0 0 20px" id="csvModalSuccessDesc"></p>
        <div style="display:flex;gap:12px;justify-content:center">
          <button type="button" class="btn-secondary" onclick="resetGlobalCsvModal()">
            <i class="fas fa-plus"></i> Import Another File
          </button>
          <button type="button" class="btn-primary" onclick="closeCsvImportModalAndReload()" style="background:#16a34a;display:inline-flex;align-items:center;gap:8px">
            <i class="fas fa-sync-alt"></i> Done &amp; Refresh Roster
          </button>
        </div>
      </div>

    </div>
  </div>
  <?php endif; ?>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
<script src="/gnhs-guidance/theme.js?v=<?= @filemtime(__DIR__ . '/../theme.js') ?: '1.2' ?>"></script>
<script src="/gnhs-guidance/app.js?v=<?= @filemtime(__DIR__ . '/../app.js') ?: '3.1' ?>"></script>
<script src="/gnhs-guidance/tour.js?v=<?= @filemtime(__DIR__ . '/../tour.js') ?: '2.0' ?>"></script>
<script>
function toggleSidebar(forceState) {
  const sb = document.getElementById('sidebar');
  const bd = document.getElementById('sidebarBackdrop');
  if (!sb) return;
  const shouldOpen = (forceState !== undefined) ? forceState : !sb.classList.contains('open');
  sb.classList.toggle('open', shouldOpen);
  if (bd) bd.classList.toggle('active', shouldOpen);
}

document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.sb-nav a').forEach(function(a) {
    a.addEventListener('click', function() {
      if (window.innerWidth <= 992) {
        toggleSidebar(false);
      }
    });
  });
});

function showToast(msg, type) {
  type = type || 'success';
  let c = document.getElementById('toast-container');
  if (!c) {
    c = document.createElement('div');
    c.id = 'toast-container';
    document.body.appendChild(c);
  }
  const t = document.createElement('div');
  t.className = 'toast toast-' + type;
  const icons = { success: 'check-circle', error: 'times-circle', info: 'info-circle' };
  const iconName = icons[type] || 'info-circle';
  t.innerHTML = '<i class="fas fa-' + iconName + '"></i>' + msg;
  c.appendChild(t);
  setTimeout(() => {
    t.style.opacity = '0';
    t.style.transition = 'opacity .3s';
    setTimeout(() => t.remove(), 300);
  }, 3200);
}

let currentNotifsList = [];

function getNotifApiUrl(querySuffix) {
  const isDouble = window.location.pathname.includes('/gnhs-guidance/gnhs-guidance/');
  const isSingle = !isDouble && window.location.pathname.startsWith('/gnhs-guidance/');
  const base = isDouble
    ? '/gnhs-guidance/gnhs-guidance/api/get_notifications.php'
    : (isSingle ? '/gnhs-guidance/api/get_notifications.php' : '/api/get_notifications.php');
  return base + (querySuffix || '');
}

function getNotifPagePrefix() {
  const isDouble = window.location.pathname.includes('/gnhs-guidance/gnhs-guidance/');
  const isSingle = !isDouble && window.location.pathname.startsWith('/gnhs-guidance/');
  return isDouble
    ? '/gnhs-guidance/gnhs-guidance/pages/'
    : (isSingle ? '/gnhs-guidance/pages/' : '/pages/');
}

async function toggleNotifs() {
  refreshPushPermissionUi();
  const dd = document.getElementById('notifDropdown');
  if (!dd) return;
  dd.classList.toggle('hidden');
  if (!dd.classList.contains('hidden')) await loadNotifs();
}

async function loadNotifs(isBackgroundPoll = false) {
  try {
    const r = await fetch(getNotifApiUrl('?_t=' + Date.now()), { cache: 'no-store' });
    const d = await r.json();
    currentNotifsList = d.notifications || [];
    const dot = document.getElementById('notifDot');
    if (d.unread > 0 && dot) dot.classList.remove('hidden');
    else if (dot) dot.classList.add('hidden');

    // Item 3: Real-Time Browser Push Notifications for Urgent / Severe Alerts (even when tab is inactive)
    checkUrgentBrowserPushAlerts(currentNotifsList, isBackgroundPoll);

    const list = document.getElementById('notifList');
    if (!list) return;
    if (!currentNotifsList.length) {
      list.innerHTML = '<div style="padding:30px 20px;text-align:center;color:var(--text-3)"><i class="fas fa-bell-slash" style="font-size:24px;margin-bottom:8px;display:block;opacity:0.5"></i>No notifications</div>';
      return;
    }
    list.innerHTML = currentNotifsList.map(function(n, idx) {
      let icon = 'fa-bell';
      let iconBg = 'var(--maroon-tint)';
      let iconColor = 'var(--maroon)';

      const isAppealItem = (n.type === 'appeal' || n.type === 'follow_up' || n.type === 'followup' || 
                            (n.title && /appeal|follow.?up/i.test(n.title)) ||
                            (n.message && /appeal|follow.?up/i.test(n.message)));

      if (isAppealItem) {
        icon = 'fa-reply-all';
        iconBg = '#fae8ff';
        iconColor = '#9333ea';
      } else if (n.type === 'external_referral') {
        icon = 'fa-share-square';
        iconBg = '#ffedd5';
        iconColor = '#c2410c';
      } else if (n.type === 'session' || n.type === 'session_scheduled') {
        icon = 'fa-calendar-check';
        iconBg = '#dbeafe';
        iconColor = '#1d4ed8';
      } else if (n.type === 'case_update') {
        icon = 'fa-folder-open';
        iconBg = 'var(--maroon-tint)';
        iconColor = 'var(--maroon)';
      } else if (n.type === 'chat' || n.type === 'referral_chat') {
        icon = 'fa-comments';
        iconBg = '#d1fae5';
        iconColor = '#059669';
      } else if (n.type === 'referral') {
        icon = 'fa-exchange-alt';
        iconBg = '#fef3c7';
        iconColor = '#d97706';
      }

      const timeStr = n.formatted_full || formatNotifDate(n.created_at);
      const appealBadgeHtml = isAppealItem ? ' <span style="font-size:10px;font-weight:700;background:#fdf4ff;color:#7e22ce;padding:1px 6px;border-radius:4px;border:1px solid #e9d5ff;margin-left:4px">Follow-Up</span>' : '';

      return '<div class="notif-item' + (n.is_read ? '' : ' unread') + '" onclick="event.stopPropagation();openNotifOverview(' + idx + ')" style="cursor:pointer;transition:background 0.2s" title="Click to view full notification overview">'
        + '<div class="notif-icon" style="background:' + iconBg + ';color:' + iconColor + '"><i class="fas ' + icon + '"></i></div>'
        + '<div style="flex:1;overflow:hidden">'
        + '<div style="display:flex;justify-content:space-between;align-items:baseline;gap:6px">'
        + '<div class="notif-title" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + escapeHtmlNotif(n.title || 'Notification') + appealBadgeHtml + '</div>'
        + (!n.is_read ? '<span style="width:7px;height:7px;border-radius:50%;background:var(--maroon);flex-shrink:0" title="Unread"></span>' : '')
        + '</div>'
        + '<div class="notif-msg" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin-bottom:4px">' + escapeHtmlNotif(n.message || '') + '</div>'
        + '<div style="font-size:11px;color:var(--text-3);display:flex;align-items:center;gap:4px">'
        + '<i class="far fa-clock" style="font-size:10px"></i> ' + timeStr
        + '</div>'
        + '</div>'
        + '</div>';
    }).join('');
  } catch(e) {}
}

function openNotifOverview(index) {
  const n = currentNotifsList[index];
  if (!n) return;

  // Mark single notif as read in DB if unread
  if (!n.is_read) {
    n.is_read = 1;
    fetch(getNotifApiUrl('?mark_id=' + encodeURIComponent(n.id))).catch(()=>{});
    const items = document.querySelectorAll('.notif-item');
    if (items[index]) items[index].classList.remove('unread');
    
    const remainingUnread = currentNotifsList.filter(item => !item.is_read).length;
    const dot = document.getElementById('notifDot');
    if (dot) {
      if (remainingUnread > 0) dot.classList.remove('hidden');
      else dot.classList.add('hidden');
    }
  }

  const createdAt = String(n.created_at || '');
  let d = createdAt ? new Date(createdAt.replace(' ', 'T')) : new Date();
  if (isNaN(d.getTime()) && createdAt) {
    d = new Date(createdAt.replace(/-/g, '/'));
  }
  if (isNaN(d.getTime())) d = new Date();
  const dateFormatted = d.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
  const timeFormatted = d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
  const fullDateTime = `${dateFormatted} at ${timeFormatted}`;

  const diffSec = Math.max(0, Math.floor((new Date() - d) / 1000));
  let timeAgo = 'Just now';
  if (diffSec >= 86400) {
    const days = Math.floor(diffSec / 86400);
    timeAgo = days === 1 ? '1 day ago' : `${days} days ago`;
  } else if (diffSec >= 3600) {
    const hours = Math.floor(diffSec / 3600);
    timeAgo = hours === 1 ? '1 hour ago' : `${hours} hours ago`;
  } else if (diffSec >= 60) {
    const mins = Math.floor(diffSec / 60);
    timeAgo = mins === 1 ? '1 min ago' : `${mins} mins ago`;
  }

  const role = "<?= $role ?>";
  const isAdminSide = ['admin', 'super_admin'].includes(role);
  const pagePrefix = getNotifPagePrefix();
  const roleDashboard = isAdminSide ? (pagePrefix + 'admin-dashboard.php') : (role === 'teacher' ? (pagePrefix + 'teacher-dashboard.php') : (pagePrefix + 'student-dashboard.php'));

  let badgeText = 'System Notification';
  let badgeBg = '#f1f5f9';
  let badgeColor = '#475569';
  let iconHtml = '<i class="fas fa-bell"></i>';
  let iconBg = 'var(--maroon-tint)';
  let iconColor = 'var(--maroon)';
  let actionUrl = roleDashboard;
  let actionLabel = 'Open Dashboard';
  let actionIcon = 'fa-arrow-right';

  const type = n.type || '';
  const combinedText = ((n.title || '') + ' ' + (n.message || '')).toLowerCase();
  const isAppeal = (type === 'appeal' || type === 'follow_up' || type === 'followup' || 
                    (n.title && /appeal|follow.?up/i.test(n.title)) ||
                    (n.message && /appeal|follow.?up/i.test(n.message)));

  if (isAppeal) {
    badgeText = 'Case Appeal / Follow-Up';
    badgeBg = '#fdf4ff';
    badgeColor = '#7e22ce';
    iconHtml = '<i class="fas fa-reply-all"></i>';
    iconBg = '#fae8ff';
    iconColor = '#6b21a8';
    actionUrl = isAdminSide ? (pagePrefix + 'admin-followups.php') : (pagePrefix + 'student-cases.php');
    actionLabel = 'Go to Follow Ups Tab';
    actionIcon = 'fa-reply-all';
  } else if (type === 'external_referral') {
    badgeText = 'External Escalation';
    badgeBg = '#ffedd5';
    badgeColor = '#c2410c';
    iconHtml = '<i class="fas fa-share-square"></i>';
    iconBg = '#fed7aa';
    iconColor = '#9a3412';
    actionUrl = isAdminSide
      ? (pagePrefix + 'admin-external-referrals.php')
      : (role === 'teacher' ? (pagePrefix + 'teacher-referrals.php') : (pagePrefix + 'student-cases.php'));
    actionLabel = isAdminSide ? 'View External Referrals' : 'View Record Status';
    actionIcon = 'fa-share-square';
  } else if (type === 'session' || type === 'session_scheduled') {
    badgeText = 'Counseling Session';
    badgeBg = '#eff6ff';
    badgeColor = '#1d4ed8';
    iconHtml = '<i class="fas fa-calendar-check"></i>';
    iconBg = '#dbeafe';
    iconColor = '#1e40af';
    actionUrl = isAdminSide
      ? (pagePrefix + 'admin-sessions.php')
      : (role === 'teacher' ? (pagePrefix + 'teacher-referrals.php') : (pagePrefix + 'student-sessions.php'));
    actionLabel = 'View Counseling Sessions';
    actionIcon = 'fa-calendar-alt';
  } else if (type === 'case_update') {
    badgeText = 'Case Update';
    badgeBg = '#fff0f0';
    badgeColor = 'var(--maroon)';
    iconHtml = '<i class="fas fa-folder-open"></i>';
    iconBg = 'var(--maroon-tint)';
    iconColor = 'var(--maroon)';
    actionUrl = isAdminSide ? (pagePrefix + 'admin-cases.php') : (pagePrefix + 'student-cases.php');
    actionLabel = 'View Case Details';
    actionIcon = 'fa-folder-open';
  } else if (type === 'referral_chat' || (type === 'chat' && role === 'teacher')) {
    badgeText = 'Referral Messages';
    badgeBg = '#ecfdf5';
    badgeColor = '#047857';
    iconHtml = '<i class="fas fa-comments"></i>';
    iconBg = '#d1fae5';
    iconColor = '#065f46';
    actionUrl = isAdminSide ? (pagePrefix + 'admin-referrals-chat.php') : (pagePrefix + 'teacher-referrals-chat.php');
    actionLabel = 'Open Referral Chat';
    actionIcon = 'fa-comments';
  } else if (type === 'chat') {
    badgeText = 'Messages';
    badgeBg = '#ecfdf5';
    badgeColor = '#047857';
    iconHtml = '<i class="fas fa-comments"></i>';
    iconBg = '#d1fae5';
    iconColor = '#065f46';
    actionUrl = isAdminSide ? (pagePrefix + 'admin-chats.php') : (pagePrefix + 'student-chats.php');
    actionLabel = 'Open Chat Conversation';
    actionIcon = 'fa-comments';
  } else if (type === 'referral') {
    badgeText = 'Referral';
    badgeBg = '#fffbeb';
    badgeColor = '#b45309';
    iconHtml = '<i class="fas fa-exchange-alt"></i>';
    iconBg = '#fef3c7';
    iconColor = '#92400e';
    actionUrl = isAdminSide
      ? (pagePrefix + 'admin-referrals.php')
      : (role === 'teacher' ? (pagePrefix + 'teacher-referrals.php') : (pagePrefix + 'student-cases.php?tab=referrals'));
    actionLabel = 'View Referrals';
    actionIcon = 'fa-exchange-alt';
  } else if (combinedText.includes('2fa') || combinedText.includes('authenticator')) {
    badgeText = '2FA Account Notice';
    badgeBg = '#eff6ff';
    badgeColor = '#1d4ed8';
    iconHtml = '<i class="fas fa-shield-alt"></i>';
    iconBg = '#dbeafe';
    iconColor = '#1e40af';
    actionUrl = isAdminSide ? (pagePrefix + 'admin-2fa-requests.php') : roleDashboard;
    actionLabel = isAdminSide ? 'Open 2FA Requests' : 'Go to Dashboard';
    actionIcon = 'fa-shield-alt';
  } else if (combinedText.includes('password')) {
    badgeText = 'Account Security';
    badgeBg = '#fefce8';
    badgeColor = '#a16207';
    iconHtml = '<i class="fas fa-key"></i>';
    iconBg = '#fef9c3';
    iconColor = '#854d0e';
    actionUrl = isAdminSide ? (pagePrefix + 'admin-reset-requests.php') : roleDashboard;
    actionLabel = isAdminSide ? 'Open Reset Requests' : 'Go to Dashboard';
    actionIcon = 'fa-key';
  }

  document.getElementById('notifModalTitle').innerText = n.title || 'Notification';
  document.getElementById('notifModalBadge').innerText = badgeText;
  document.getElementById('notifModalBadge').style.background = badgeBg;
  document.getElementById('notifModalBadge').style.color = badgeColor;

  const iconBox = document.getElementById('notifModalIconBox');
  iconBox.innerHTML = iconHtml;
  iconBox.style.background = iconBg;
  iconBox.style.color = iconColor;

  document.getElementById('notifModalDateTime').innerText = fullDateTime;
  document.getElementById('notifModalTimeAgo').innerText = timeAgo;
  document.getElementById('notifModalMessage').innerHTML = escapeHtmlNotif(n.message || '');

  // Extract structured details if present in message (like Session Date, Mode, Location, Case #)
  const detailsCard = document.getElementById('notifModalDetailsCard');
  const detailsList = document.getElementById('notifModalDetailsList');
  let detailItems = [];

  const msg = n.message || '';
  const caseMatch = msg.match(/#([A-Za-z0-9-]+)/);
  if (caseMatch) {
    detailItems.push(`<div><strong style="color:var(--text-3);display:block;font-size:11px">CASE REFERENCE</strong><span style="font-weight:700;color:var(--maroon)">#${caseMatch[1]}</span></div>`);
  }
  const dateMatch = msg.match(/(?:scheduled on|Date & Time:)\s*([A-Za-z]+ \d{1,2}, \d{4}(?:\s+at\s+\d{1,2}:\d{2}\s*(?:AM|PM))?)/i);
  if (dateMatch) {
    detailItems.push(`<div><strong style="color:var(--text-3);display:block;font-size:11px">SESSION SCHEDULE</strong><span style="font-weight:700;color:var(--text)">${dateMatch[1]}</span></div>`);
  }
  const modeMatch = msg.match(/(?:Session Mode|Mode):\s*([^\n|•]+)/i);
  if (modeMatch) {
    detailItems.push(`<div><strong style="color:var(--text-3);display:block;font-size:11px">SESSION TYPE</strong><span style="font-weight:700;color:var(--text)">${modeMatch[1].trim()}</span></div>`);
  }
  const locMatch = msg.match(/(?:Location \/ Link|Location):\s*([^\n|•]+)/i);
  if (locMatch) {
    detailItems.push(`<div><strong style="color:var(--text-3);display:block;font-size:11px">LOCATION / LINK</strong><span style="font-weight:700;color:var(--text)">${locMatch[1].trim()}</span></div>`);
  }

  if (detailItems.length > 0) {
    detailsList.innerHTML = detailItems.join('');
    detailsCard.classList.remove('hidden');
  } else {
    detailsCard.classList.add('hidden');
  }

  const caseNumMatch = ((n.title || '') + ' ' + (n.message || '')).match(/\b(C-\d+)\b/i);
  const refNumMatch  = ((n.title || '') + ' ' + (n.message || '')).match(/\b(R-\d+)\b/i);
  if (isAdminSide && actionUrl.endsWith('admin-cases.php') && caseNumMatch) {
    actionUrl += '?open_case_num=' + encodeURIComponent(caseNumMatch[1].toUpperCase());
  } else if (isAdminSide && actionUrl.endsWith('admin-referrals.php') && refNumMatch) {
    actionUrl += '?open_ref_num=' + encodeURIComponent(refNumMatch[1].toUpperCase());
  } else if (role === 'teacher' && actionUrl.endsWith('teacher-referrals.php') && refNumMatch) {
    const isResolvedRef = /\bresolved\b/i.test((n.title || '') + ' ' + (n.message || ''));
    actionUrl += (isResolvedRef ? '?status=resolved&q=' : '?q=') + encodeURIComponent(refNumMatch[1].toUpperCase());
  }

  const actionBtn = document.getElementById('notifModalActionBtn');
  actionBtn.href = actionUrl;
  actionBtn.innerHTML = `<span>${actionLabel}</span> <i class="fas ${actionIcon}"></i>`;
  if (actionUrl === '#') actionBtn.style.display = 'none';
  else actionBtn.style.display = 'inline-flex';

  const notifOverviewModal = document.getElementById('notifOverviewModal');
  if (notifOverviewModal) {
    if (notifOverviewModal.parentElement !== document.body) document.body.appendChild(notifOverviewModal);
    notifOverviewModal.classList.remove('hidden');
    notifOverviewModal.style.display = 'flex';
  }
  document.getElementById('notifDropdown')?.classList.add('hidden');
}

function closeNotifOverview() {
  const notifOverviewModal = document.getElementById('notifOverviewModal');
  if (notifOverviewModal) {
    notifOverviewModal.classList.add('hidden');
    notifOverviewModal.style.display = 'none';
  }
}

function closeNotifOverviewOnBackdrop(e) {
  if (e && e.target && e.target.id === 'notifOverviewModal') {
    closeNotifOverview();
  }
}

function formatNotifDate(dtStr) {
  if (!dtStr) return '';
  const d = new Date(dtStr.replace(/-/g, '/'));
  return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) + ' • ' + d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
}

function escapeHtmlNotif(str) {
  if (!str) return '';
  return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

async function markAllRead() {
  try {
    await fetch(getNotifApiUrl('?mark_read=1'));
  } catch (e) {}
  document.getElementById('notifDot')?.classList.add('hidden');
  document.querySelectorAll('.notif-item.unread').forEach(function(el){ el.classList.remove('unread'); });
  currentNotifsList.forEach(function(item){
    if (item && item.id) addDismissedUrgentId(item.id);
    item.is_read = 1;
  });
  saveActiveUrgentPopupsList([]);
  const cont = document.getElementById('urgentRightPopupContainer');
  if (cont) cont.innerHTML = '';
  location.reload();
}

// Ensure notification badge shows unread count on initial page load & keep polling silently for Urgent Browser Push Alerts
function refreshPushPermissionUi() {
  const btn = document.getElementById('pushPermBtn');
  if (!btn) return;
  if (!('Notification' in window)) {
    btn.style.display = 'inline-flex';
    btn.innerHTML = '<i class="fas fa-bell-slash"></i> Push N/A';
    btn.style.background = '#f3f4f6';
    btn.style.color = '#6b7280';
    btn.style.borderColor = '#d1d5db';
    btn.title = 'Desktop notifications are not supported by this browser. In-app urgent alerts remain active.';
    return;
  }
  const perm = Notification.permission;
  btn.style.display = 'inline-flex';
  if (perm === 'granted') {
    btn.innerHTML = '<i class="fas fa-check-circle"></i> Push On';
    btn.style.background = '#dcfce7';
    btn.style.color = '#15803d';
    btn.style.borderColor = '#86efac';
    btn.title = 'Desktop push notifications are enabled. Click to send a test alert.';
  } else if (perm === 'denied') {
    btn.innerHTML = '<i class="fas fa-bell-slash"></i> Push Blocked';
    btn.style.background = '#fee2e2';
    btn.style.color = '#b91c1c';
    btn.style.borderColor = '#fca5a5';
    btn.title = 'Notifications are blocked by your browser for this site. Click for steps to Allow notifications.';
  } else {
    btn.innerHTML = '<i class="fas fa-bell"></i> Enable Push';
    btn.style.background = '#ffedd5';
    btn.style.color = '#c2410c';
    btn.style.borderColor = '#fdba74';
    btn.title = window.currentUserRole === 'teacher'
      ? 'Click to allow browser desktop push notifications for your referral status updates.'
      : 'Click to allow browser desktop push alerts for Urgent / High-Priority cases.';
  }
}

function showPushPermissionHelpDialog(reasonMsg) {
  let m = document.getElementById('pushPermHelpModal');
  if (!m) {
    m = document.createElement('div');
    m.id = 'pushPermHelpModal';
    m.className = 'modal-overlay hidden';
    m.style.cssText = 'z-index:100450;';
    m.onclick = function(ev) { if (ev.target === m) { m.classList.add('hidden'); m.style.display = 'none'; } };
    const subDesc = window.currentUserRole === 'teacher'
      ? 'Allow desktop alerts for student referral updates'
      : 'Allow desktop alerts for High-Priority cases';
    m.innerHTML = `
      <div class="modal-box" style="max-width:450px;width:94%;padding:24px;border-radius:16px">
        <button type="button" class="modal-close" onclick="const pm=document.getElementById('pushPermHelpModal');if(pm){pm.classList.add('hidden');pm.style.display='none';}"><i class="fas fa-times"></i></button>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px">
          <div style="width:42px;height:42px;border-radius:12px;background:#ffedd5;color:#c2410c;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0">
            <i class="fas fa-bell"></i>
          </div>
          <div>
            <h3 style="margin:0;font-size:16.5px;font-weight:800;color:var(--text)">Browser Notification Permission</h3>
            <div style="font-size:12px;color:var(--text-3);margin-top:2px">${subDesc}</div>
          </div>
        </div>
        <p id="pushPermHelpText" style="font-size:13px;line-height:1.55;color:var(--text-2);margin:0 0 12px"></p>
        <div style="background:var(--bg2);border:1px solid var(--border);border-radius:10px;padding:12px 14px;font-size:12.5px;line-height:1.6;color:var(--text);margin-bottom:16px">
          <strong>How to enable the browser popup:</strong><br>
          1. Click the <strong>site settings / lock icon</strong> (<i class="fas fa-sliders-h"></i> or <i class="fas fa-lock"></i>) on the left side of the browser address bar.<br>
          2. Set <strong>Notifications</strong> to <strong>Allow</strong> (or click <em>Reset permission</em>).<br>
          3. Reload the page — or click <strong>Retry Prompt</strong> below.
        </div>
        <div style="display:flex;gap:8px;justify-content:flex-end">
          <button type="button" class="btn-secondary" onclick="const pm=document.getElementById('pushPermHelpModal');if(pm){pm.classList.add('hidden');pm.style.display='none';}">Close</button>
          <button type="button" class="btn-primary" onclick="const pm=document.getElementById('pushPermHelpModal');if(pm){pm.classList.add('hidden');pm.style.display='none';} requestUrgentPushPermission(event);">Retry Prompt</button>
        </div>
      </div>`;
    document.body.appendChild(m);
  }
  const txt = document.getElementById('pushPermHelpText');
  if (txt) txt.textContent = reasonMsg;
  m.classList.remove('hidden');
  m.style.display = 'flex';
}

function sendTestPushNotification() {
  const testBody = window.currentUserRole === 'teacher'
    ? 'You will receive real-time desktop alerts whenever your submitted referral changes status (Pending, Ongoing, Resolved).'
    : 'You will receive real-time desktop alerts for Urgent / High-Priority cases even when this tab is minimized.';
  try {
    new Notification('GNHS Guidance Push Alerts Active', {
      body: testBody,
      icon: '/gnhs-guidance/gnhs.png',
      tag: 'gnhs-push-test'
    });
  } catch (e) {
    if (typeof showToast === 'function') {
      showToast('Push permission is granted (desktop alerts will trigger on new updates).', 'success');
    }
  }
}

window.requestUrgentPushPermission = function(e) {
  if (e && typeof e.stopPropagation === 'function') e.stopPropagation();

  if (!('Notification' in window)) {
    if (typeof showToast === 'function') {
      showToast('Desktop notifications are not supported by this browser. In-app urgent popups are still active.', 'info');
    }
    return;
  }

  if (window.isSecureContext === false) {
    showPushPermissionHelpDialog('Browsers require an HTTPS (or localhost) connection before displaying the "Show notifications" permission prompt.');
    return;
  }

  if (Notification.permission === 'granted') {
    refreshPushPermissionUi();
    if (typeof showToast === 'function') showToast('Push notifications are already enabled!', 'success');
    sendTestPushNotification();
    return;
  }

  if (Notification.permission === 'denied') {
    refreshPushPermissionUi();
    showPushPermissionHelpDialog('Your browser currently has Notifications set to Block/Disabled for this site, so it cannot show the "Allow / Block" prompt again until reset in the address bar.');
    return;
  }

  // Trigger Notification.requestPermission synchronously inside the click gesture
  const requestedAt = Date.now();
  let handled = false;
  function handlePermResult(perm) {
    if (handled) return;
    handled = true;
    const elapsed = Date.now() - requestedAt;
    refreshPushPermissionUi();
    if (perm === 'granted') {
      if (typeof showToast === 'function') showToast('Real-time urgent push alerts enabled!', 'success');
      sendTestPushNotification();
    } else if (perm === 'denied') {
      showPushPermissionHelpDialog('Notifications were blocked or silenced by the browser. Reset Notifications to Allow/Ask in the address bar site settings to enable push alerts.');
    } else if (elapsed < 180) {
      showPushPermissionHelpDialog('Your browser suppressed the notification permission popup automatically (quiet mode or site setting). Allow Notifications from the address bar icon to enable desktop alerts.');
    }
  }

  try {
    const maybePromise = Notification.requestPermission(handlePermResult);
    if (maybePromise && typeof maybePromise.then === 'function') {
      maybePromise.then(handlePermResult).catch(function() {
        showPushPermissionHelpDialog('Could not open the browser notification prompt. Please check your browser site settings for Notifications.');
      });
    }
  } catch (err) {
    showPushPermissionHelpDialog('Could not trigger browser notification prompt: ' + (err && err.message ? err.message : 'Unsupported context.'));
  }
};

function ensureUrgentRightPopupContainer() {
  if (!document.getElementById('urgentRightPopupStyle')) {
    const st = document.createElement('style');
    st.id = 'urgentRightPopupStyle';
    st.textContent = `
      #urgentRightPopupContainer {
        position: fixed;
        top: 76px;
        right: 20px;
        width: min(390px, calc(100vw - 24px));
        display: flex;
        flex-direction: column;
        gap: 12px;
        z-index: 100350;
        pointer-events: none;
      }
      .urgent-right-card {
        pointer-events: auto;
        background: var(--bg, #ffffff);
        color: var(--text, #111827);
        border: 1px solid #fecaca;
        border-left: 5px solid #dc2626;
        border-radius: 14px;
        box-shadow: 0 18px 40px rgba(220, 38, 38, 0.22), 0 4px 12px rgba(0, 0, 0, 0.08);
        overflow: hidden;
        animation: urgentSlideInRight 0.28s cubic-bezier(0.22, 1, 0.36, 1);
      }
      [data-theme="dark"] .urgent-right-card {
        background: var(--bg2, #1f2937);
        border-color: #7f1d1d;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.48);
      }
      @keyframes urgentSlideInRight {
        from { opacity: 0; transform: translateX(28px) scale(0.97); }
        to   { opacity: 1; transform: translateX(0) scale(1); }
      }
    `;
    document.head.appendChild(st);
  }
  let container = document.getElementById('urgentRightPopupContainer');
  if (!container) {
    container = document.createElement('div');
    container.id = 'urgentRightPopupContainer';
    document.body.appendChild(container);
  }
  return container;
}

function getUrgentPopupStorageKey() {
  return 'gnhs_active_urgent_popups_' + <?= json_encode((int)($user['id'] ?? 0)) ?>;
}

function saveActiveUrgentPopupsList(list) {
  try {
    sessionStorage.setItem(getUrgentPopupStorageKey(), JSON.stringify(list.slice(0, 3)));
  } catch (e) {}
}

function getActiveUrgentPopupsList() {
  try {
    const raw = sessionStorage.getItem(getUrgentPopupStorageKey());
    const parsed = raw ? JSON.parse(raw) : [];
    return Array.isArray(parsed) ? parsed : [];
  } catch (e) {
    return [];
  }
}

function playUrgentAlertChime() {
  try {
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return;
    const ctx = new AudioCtx();
    [880, 1046].forEach((freq, i) => {
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.value = freq;
      gain.gain.setValueAtTime(0.08, ctx.currentTime + i * 0.14);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + i * 0.14 + 0.22);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start(ctx.currentTime + i * 0.14);
      osc.stop(ctx.currentTime + i * 0.14 + 0.23);
    });
  } catch (e) {}
}

function renderUrgentRightPopupCard(notif) {
  if (!notif || !notif.id) return;
  const container = ensureUrgentRightPopupContainer();
  const cardId = 'urgent-right-card-' + notif.id;
  if (document.getElementById(cardId)) return;

  const txt = (notif.title || '') + ' ' + (notif.message || '');
  const isTeacher = window.currentUserRole === 'teacher';
  const nType = String(notif.type || '');
  const isRef = nType === 'referral' || nType === 'external_referral' || /\bR-\d{3,}\b/i.test(txt);

  let badgeText = isRef ? 'URGENT REFERRAL' : 'HIGH PRIORITY CONCERN';
  let headerGrad = 'linear-gradient(135deg,#991b1b,#dc2626)';
  let borderAccent = '#dc2626';
  let btnColor = '#dc2626';
  let headerIcon = 'fa-exclamation-triangle';
  let actionText = 'Review';

  if (isTeacher && isRef) {
    actionText = 'View Referral';
    if (/\bresolved\b/i.test(txt)) {
      badgeText = 'REFERRAL RESOLVED';
      headerGrad = 'linear-gradient(135deg,#15803d,#16a34a)';
      borderAccent = '#16a34a';
      btnColor = '#15803d';
      headerIcon = 'fa-check-circle';
    } else if (/\bongoing\b|session\s+scheduled/i.test(txt)) {
      badgeText = 'REFERRAL ONGOING';
      headerGrad = 'linear-gradient(135deg,#1d4ed8,#2563eb)';
      borderAccent = '#2563eb';
      btnColor = '#1d4ed8';
      headerIcon = 'fa-spinner';
    } else {
      badgeText = 'REFERRAL STATUS UPDATE';
      headerGrad = 'linear-gradient(135deg,#550000,#7f1d1d)';
      borderAccent = '#7f1d1d';
      btnColor = '#550000';
      headerIcon = 'fa-exchange-alt';
    }
  }

  const card = document.createElement('div');
  card.id = cardId;
  card.className = 'urgent-right-card';
  card.style.borderLeftColor = borderAccent;
  card.innerHTML = `
    <div style="background:${headerGrad};color:#fff;padding:10px 14px;display:flex;align-items:center;justify-content:space-between;gap:10px;">
      <div style="display:flex;align-items:center;gap:8px;min-width:0;">
        <span style="width:26px;height:26px;border-radius:8px;background:rgba(255,255,255,0.2);display:inline-flex;align-items:center;justify-content:center;font-size:13px;flex-shrink:0;">
          <i class="fas ${headerIcon}"></i>
        </span>
        <span style="font-size:11px;font-weight:800;letter-spacing:0.6px;text-transform:uppercase;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${escapeHtmlNotif(badgeText)}</span>
      </div>
      <button type="button" onclick="dismissUrgentRightPopup(${Number(notif.id)})" style="background:rgba(255,255,255,0.18);border:none;color:#fff;width:24px;height:24px;border-radius:6px;cursor:pointer;font-size:12px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;" title="Dismiss">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div style="padding:12px 14px;">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px;">
        <div style="font-size:13.5px;font-weight:800;color:var(--text,#111827);line-height:1.3;">${escapeHtmlNotif(notif.title || 'Status Update')}</div>
      </div>
      <div style="font-size:12.5px;line-height:1.45;color:var(--text-2,#374151);margin-bottom:10px;">${escapeHtmlNotif(notif.message || 'You have a new update.')}</div>
      <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
        <span style="font-size:11px;color:var(--text-3,#6b7280);font-weight:600;"><i class="far fa-clock"></i> ${escapeHtmlNotif(notif.formatted_time || 'Just now')}</span>
        <div style="display:flex;gap:6px;">
          <button type="button" onclick="dismissUrgentRightPopup(${Number(notif.id)})" style="padding:5px 10px;border-radius:7px;border:1px solid var(--border,#d1d5db);background:transparent;color:var(--text-2,#4b5563);font-size:11.5px;font-weight:700;cursor:pointer;">Dismiss</button>
          <button type="button" onclick="reviewUrgentRightPopup(${Number(notif.id)})" style="padding:5px 11px;border-radius:7px;border:none;background:${btnColor};color:#fff;font-size:11.5px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:5px;">
            <i class="fas fa-folder-open"></i> ${actionText}
          </button>
        </div>
      </div>
    </div>
  `;

  while (container.children.length >= 3) {
    container.removeChild(container.lastElementChild);
  }
  container.prepend(card);
}

function getUrgentDismissedStorageKey() {
  return 'gnhs_dismissed_urgent_ids_' + <?= json_encode((int)($user['id'] ?? 0)) ?>;
}

function getDismissedUrgentIds() {
  try {
    const raw = localStorage.getItem(getUrgentDismissedStorageKey());
    const arr = raw ? JSON.parse(raw) : [];
    return Array.isArray(arr) ? arr.map(Number) : [];
  } catch (e) {
    return [];
  }
}

function addDismissedUrgentId(id) {
  try {
    const numId = Number(id);
    if (!numId) return;
    const set = new Set(getDismissedUrgentIds());
    set.add(numId);
    const trimmed = Array.from(set).slice(-120);
    localStorage.setItem(getUrgentDismissedStorageKey(), JSON.stringify(trimmed));
  } catch (e) {}
}

function getPlayedChimeIds() {
  try {
    const uid = <?= json_encode((int)($user['id'] ?? 0)) ?>;
    const raw = sessionStorage.getItem('gnhs_chime_played_ids_' + uid);
    const arr = raw ? JSON.parse(raw) : [];
    return Array.isArray(arr) ? arr.map(Number) : [];
  } catch (e) {
    return [];
  }
}

function addPlayedChimeId(id) {
  try {
    const uid = <?= json_encode((int)($user['id'] ?? 0)) ?>;
    const set = new Set(getPlayedChimeIds());
    set.add(Number(id));
    sessionStorage.setItem('gnhs_chime_played_ids_' + uid, JSON.stringify(Array.from(set).slice(-120)));
  } catch (e) {}
}

function showUrgentCasePopup(notif, playChime = true) {
  if (!notif || !notif.id) return;
  const current = getActiveUrgentPopupsList().filter(x => Number(x.id) !== Number(notif.id));
  current.unshift({
    id: Number(notif.id),
    title: notif.title || '',
    message: notif.message || '',
    type: notif.type || 'case_update',
    formatted_time: notif.formatted_time || 'Just now'
  });
  saveActiveUrgentPopupsList(current);
  renderUrgentRightPopupCard(notif);
  if (playChime) playUrgentAlertChime();
}

window.dismissUrgentRightPopup = function(notifId) {
  addDismissedUrgentId(notifId);
  const card = document.getElementById('urgent-right-card-' + notifId);
  if (card) card.remove();
  const remaining = getActiveUrgentPopupsList().filter(x => Number(x.id) !== Number(notifId));
  saveActiveUrgentPopupsList(remaining);
};

window.reviewUrgentRightPopup = async function(notifId) {
  addDismissedUrgentId(notifId);
  const list = getActiveUrgentPopupsList();
  const n = list.find(x => Number(x.id) === Number(notifId))
    || currentNotifsList.find(x => Number(x.id) === Number(notifId))
    || { id: notifId, title: '', message: '', type: 'case_update' };
  const card = document.getElementById('urgent-right-card-' + notifId);
  if (card) card.remove();
  saveActiveUrgentPopupsList(list.filter(x => Number(x.id) !== Number(notifId)));
  try {
    await fetch(getNotifApiUrl('?mark_id=' + encodeURIComponent(notifId)));
  } catch (e) {}
  const txt = (n.title || '') + ' ' + (n.message || '');
  const refMatch  = txt.match(/\b(R-\d+)\b/i);
  const caseMatch = txt.match(/\b(C-\d+)\b/i);
  const isRef = String(n.type || '') === 'referral' || String(n.type || '') === 'external_referral' || !!refMatch;
  const base = window.location.pathname.includes('/gnhs-guidance/gnhs-guidance/')
    ? '/gnhs-guidance/gnhs-guidance/pages/'
    : (window.location.pathname.startsWith('/gnhs-guidance/') ? '/gnhs-guidance/pages/' : '/pages/');

  if (window.currentUserRole === 'teacher') {
    const isResolvedRef = /\bresolved\b/i.test(txt);
    const q = refMatch
      ? ((isResolvedRef ? '?status=resolved&q=' : '?q=') + encodeURIComponent(refMatch[1].toUpperCase()))
      : (isResolvedRef ? '?status=resolved' : '');
    window.location.href = base + 'teacher-referrals.php' + q;
    return;
  }

  if (isRef) {
    const q = refMatch ? ('?open_ref_num=' + encodeURIComponent(refMatch[1].toUpperCase())) : '';
    window.location.href = base + 'admin-referrals.php' + q;
  } else {
    const q = caseMatch ? ('?open_case_num=' + encodeURIComponent(caseMatch[1].toUpperCase())) : '';
    window.location.href = base + 'admin-cases.php' + q;
  }
};

function restorePendingUrgentPopups() {
  const isAdmin = ['admin', 'super_admin'].includes(window.currentUserRole);
  const isTeacher = window.currentUserRole === 'teacher';
  if (!isAdmin && !isTeacher) return;
  const dismissed = new Set(getDismissedUrgentIds());
  const saved = getActiveUrgentPopupsList().filter(x => !dismissed.has(Number(x.id)));
  saveActiveUrgentPopupsList(saved);
  if (!saved.length) return;
  saved.slice().reverse().forEach(item => renderUrgentRightPopupCard(item));
}

function checkUrgentBrowserPushAlerts(notifs, isBackgroundPoll) {
  if (!notifs || !notifs.length) return;
  const uid = <?= json_encode((int)($user['id'] ?? 0)) ?>;
  const userKey = 'gnhs_last_notif_id_' + uid;
  const urgentRegex = /\b(urgent|severe|crisis|self[- ]?harm|abuse|bullying|high\s*priority|priority:\s*high|high-priority)\b/i;
  const isAdmin = ['admin', 'super_admin'].includes(window.currentUserRole);
  const isTeacher = window.currentUserRole === 'teacher';
  const isTeacherReferralStatusNotif = (n) => {
    if (!isTeacher) return false;
    const t = String(n.type || '');
    if (t !== 'referral' && t !== 'external_referral') return false;
    const txt = (n.title || '') + ' ' + (n.message || '');
    return /\b(pending|ongoing|resolved|reopened|status|session|endorsed)\b/i.test(txt);
  };

  // Sync dismissed/read state so unread urgent alerts (admins) & referral status alerts (teachers) surface reliably
  if (isAdmin || isTeacher) {
    const dismissed = new Set(getDismissedUrgentIds());
    const playedSet = new Set(getPlayedChimeIds());
    const activePopups = notifs.filter(n => {
      const nid = Number(n.id || 0);
      if (!nid || Number(n.is_read || 0) === 1 || dismissed.has(nid)) return false;
      const txt = (n.title || '') + ' ' + (n.message || '');
      if (isAdmin) return urgentRegex.test(txt);
      return isTeacherReferralStatusNotif(n) || urgentRegex.test(txt);
    });

    // Clean up cards on screen that were marked read elsewhere
    const activeIds = new Set(activePopups.map(x => Number(x.id)));
    getActiveUrgentPopupsList().forEach(savedItem => {
      if (!activeIds.has(Number(savedItem.id))) {
        const el = document.getElementById('urgent-right-card-' + savedItem.id);
        if (el) el.remove();
      }
    });

    if (activePopups.length > 0) {
      let chimeTriggered = false;
      activePopups.slice(0, 3).reverse().forEach(n => {
        const nid = Number(n.id);
        const shouldChime = !playedSet.has(nid);
        if (shouldChime) {
          addPlayedChimeId(nid);
        }
        showUrgentCasePopup(n, shouldChime && !chimeTriggered);
        if (shouldChime) chimeTriggered = true;
      });
    } else {
      saveActiveUrgentPopupsList([]);
    }
  }

  // OS Desktop Push Notification tracking (only trigger desktop toast on newly arrived background notifications)
  const maxId = Math.max(...notifs.map(x => Number(x.id || 0)));
  const prevRaw = localStorage.getItem(userKey);
  if (prevRaw === null) {
    localStorage.setItem(userKey, String(maxId));
    return;
  }
  const prevId = Number(prevRaw) || 0;
  if (maxId <= prevId) return;
  localStorage.setItem(userKey, String(maxId));

  if (!isBackgroundPoll || !('Notification' in window) || Notification.permission !== 'granted') return;
  const newUnread = notifs.filter(n => Number(n.id || 0) > prevId && !Number(n.is_read || 0));
  newUnread.forEach(n => {
    const txt = (n.title || '') + ' ' + (n.message || '');
    if (urgentRegex.test(txt) || isAdmin || isTeacherReferralStatusNotif(n)) {
      try {
        const push = new Notification(n.title || 'GNHS Guidance Update', {
          body: (n.message || '').slice(0, 160),
          icon: '/gnhs-guidance/gnhs.png',
          tag: 'gnhs-alert-' + n.id,
          requireInteraction: urgentRegex.test(txt)
        });
        push.onclick = function() {
          window.focus();
          const idx = currentNotifsList.findIndex(item => Number(item.id) === Number(n.id));
          if (idx !== -1) openNotifOverview(idx);
          push.close();
        };
      } catch (e) {}
    }
  });
}

// Item 9: Responsive Data Tables mobile card data-label enhancer (supports dynamic row updates)
function applyDataTableLabels(table) {
  const headers = Array.from(table.querySelectorAll('thead th')).map(th => (th.textContent || '').trim());
  if (!headers.length) return;
  table.querySelectorAll('tbody tr').forEach(tr => {
    if (tr.querySelector('td[colspan]')) return;
    Array.from(tr.children).forEach((td, idx) => {
      if (headers[idx] && !td.getAttribute('data-label')) {
        td.setAttribute('data-label', headers[idx]);
      }
    });
  });
}

function initResponsiveDataTables() {
  document.querySelectorAll('table.data-table, table.totp-table').forEach(table => {
    applyDataTableLabels(table);
    const tbody = table.querySelector('tbody');
    if (tbody && !tbody.dataset.responsiveObserved && typeof MutationObserver !== 'undefined') {
      tbody.dataset.responsiveObserved = '1';
      const obs = new MutationObserver(() => applyDataTableLabels(table));
      obs.observe(tbody, { childList: true });
    }
  });
}
window.initResponsiveDataTables = initResponsiveDataTables;

document.addEventListener('DOMContentLoaded', function() {
  restorePendingUrgentPopups();
  loadNotifs(false);
  refreshPushPermissionUi();
  initResponsiveDataTables();
  const isAdmin = ['admin', 'super_admin'].includes(window.currentUserRole);
  const pollMs = isAdmin ? 6000 : (window.currentUserRole === 'teacher' ? 8000 : 12000);
  setInterval(() => loadNotifs(true), pollMs);
});

// Close notif dropdown on click outside
document.addEventListener('click', function(e) {
  const notifDropdown = document.getElementById('notifDropdown');
  const notifBtn = document.querySelector('[onclick="toggleNotifs()"]');
  if (notifDropdown && !notifDropdown.classList.contains('hidden')) {
    if (!notifDropdown.contains(e.target) && (!notifBtn || !notifBtn.contains(e.target))) {
      notifDropdown.classList.add('hidden');
    }
  }
});
function toggleProfileMenu(e) {
  if (e && e.stopPropagation) e.stopPropagation();
  const dd = document.getElementById('profileDropdown');
  if (dd) dd.classList.toggle('hidden');
}
function openProfileModal() {
  document.getElementById('profileDropdown')?.classList.add('hidden');
  switchProfileModalTab('info');
  document.getElementById('profileModal')?.classList.remove('hidden');
}

function closeProfileModal() {
  document.getElementById('profileModal')?.classList.add('hidden');
  switchProfileModalTab('info');
}

function switchProfileModalTab(tab) {
  const tabInfo = document.getElementById('pTabContentInfo');
  const tabSec = document.getElementById('pTabContentSecurity');
  const alertBox = document.getElementById('cpAlertMsg');
  if (alertBox) alertBox.style.display = 'none';

  if (tab === 'security') {
    tabInfo?.classList.add('hidden');
    tabSec?.classList.remove('hidden');
    setTimeout(() => document.getElementById('cpCurrentPass')?.focus(), 100);
  } else {
    tabInfo?.classList.remove('hidden');
    tabSec?.classList.add('hidden');
  }
}

function togglePassVisibility(inputId, btn) {
  const el = document.getElementById(inputId);
  if (!el) return;
  const isPass = el.type === 'password';
  el.type = isPass ? 'text' : 'password';
  const icon = btn.querySelector('i');
  if (icon) {
    icon.className = isPass ? 'fas fa-eye-slash' : 'fas fa-eye';
  }
}

function checkProfilePassStrength() {
  const p1 = document.getElementById('cpNewPass')?.value || '';
  const p2 = document.getElementById('cpConfirmPass')?.value || '';
  const lenEl = document.getElementById('cpStrengthIndicator');
  const matchEl = document.getElementById('cpMatchIndicator');

  if (lenEl) {
    if (p1.length === 0) {
      lenEl.innerHTML = '<i class="fas fa-info-circle"></i> Must be at least 8 characters';
      lenEl.style.color = 'var(--text-3)';
    } else if (p1.length < 8) {
      lenEl.innerHTML = '<i class="fas fa-times-circle" style="color:#dc2626"></i> Password is too short (' + p1.length + '/8 characters)';
      lenEl.style.color = '#dc2626';
    } else {
      lenEl.innerHTML = '<i class="fas fa-check-circle" style="color:#16a34a"></i> Password length meets minimum requirement (' + p1.length + ' chars)';
      lenEl.style.color = '#16a34a';
    }
  }

  if (matchEl) {
    if (p2.length === 0) {
      matchEl.innerHTML = '';
    } else if (p1 === p2) {
      matchEl.innerHTML = '<i class="fas fa-check-circle" style="color:#16a34a"></i> Passwords match!';
      matchEl.style.color = '#16a34a';
    } else {
      matchEl.innerHTML = '<i class="fas fa-times-circle" style="color:#dc2626"></i> Passwords do not match';
      matchEl.style.color = '#dc2626';
    }
  }
}

async function submitChangePassword() {
  const curPass = document.getElementById('cpCurrentPass')?.value || '';
  const newPass = document.getElementById('cpNewPass')?.value || '';
  const confPass = document.getElementById('cpConfirmPass')?.value || '';
  const alertBox = document.getElementById('cpAlertMsg');
  const btn = document.getElementById('btnSubmitChangePass');

  if (!curPass || !newPass || !confPass) {
    if (alertBox) {
      alertBox.style.display = 'block';
      alertBox.innerHTML = '<div style="background:#fee2e2;color:#991b1b;border:1px solid #fecaca;padding:10px 14px;border-radius:8px;font-size:13px;display:flex;align-items:center;gap:8px"><i class="fas fa-exclamation-circle"></i> Please fill in all password fields.</div>';
    }
    return;
  }

  if (newPass.length < 8) {
    if (alertBox) {
      alertBox.style.display = 'block';
      alertBox.innerHTML = '<div style="background:#fee2e2;color:#991b1b;border:1px solid #fecaca;padding:10px 14px;border-radius:8px;font-size:13px;display:flex;align-items:center;gap:8px"><i class="fas fa-exclamation-circle"></i> New password must be at least 8 characters long.</div>';
    }
    document.getElementById('cpNewPass')?.focus();
    return;
  }

  if (newPass !== confPass) {
    if (alertBox) {
      alertBox.style.display = 'block';
      alertBox.innerHTML = '<div style="background:#fee2e2;color:#991b1b;border:1px solid #fecaca;padding:10px 14px;border-radius:8px;font-size:13px;display:flex;align-items:center;gap:8px"><i class="fas fa-exclamation-circle"></i> New password and confirmation do not match.</div>';
    }
    document.getElementById('cpConfirmPass')?.focus();
    return;
  }

  const origBtnHtml = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating…';
  }
  if (alertBox) alertBox.style.display = 'none';

  try {
    const apiUrl = typeof gnhsApi === 'function'
      ? gnhsApi('change_password.php')
      : '../api/change_password.php';

    const res = await fetch(apiUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        current_password: curPass,
        new_password: newPass,
        confirm_password: confPass
      })
    });
    const data = await res.json();

    if (btn) {
      btn.disabled = false;
      btn.innerHTML = origBtnHtml;
    }

    if (data.success) {
      if (alertBox) {
        alertBox.style.display = 'block';
        alertBox.innerHTML = '<div style="background:#dcfce7;color:#166534;border:1px solid #86efac;padding:12px 14px;border-radius:8px;font-size:13.5px;font-weight:600;display:flex;align-items:center;gap:8px"><i class="fas fa-check-circle" style="font-size:16px"></i> ' + (data.message || 'Password changed successfully!') + '</div>';
      }
      document.getElementById('cpCurrentPass').value = '';
      document.getElementById('cpNewPass').value = '';
      document.getElementById('cpConfirmPass').value = '';
      if (document.getElementById('cpMatchIndicator')) document.getElementById('cpMatchIndicator').innerHTML = '';
      if (typeof showToast === 'function') {
        showToast('Password changed successfully!', 'success');
      }
      setTimeout(() => {
        switchProfileModalTab('info');
      }, 2000);
    } else {
      if (alertBox) {
        alertBox.style.display = 'block';
        alertBox.innerHTML = '<div style="background:#fee2e2;color:#991b1b;border:1px solid #fecaca;padding:10px 14px;border-radius:8px;font-size:13px;display:flex;align-items:center;gap:8px"><i class="fas fa-exclamation-circle"></i> ' + (data.message || 'Failed to change password.') + '</div>';
      }
    }
  } catch (err) {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = origBtnHtml;
    }
    if (alertBox) {
      alertBox.style.display = 'block';
      alertBox.innerHTML = '<div style="background:#fee2e2;color:#991b1b;border:1px solid #fecaca;padding:10px 14px;border-radius:8px;font-size:13px;display:flex;align-items:center;gap:8px"><i class="fas fa-exclamation-circle"></i> Network error. Please try again.</div>';
    }
  }
}

function confirmLogout() {
  document.getElementById('profileDropdown')?.classList.add('hidden');
  document.getElementById('profileModal')?.classList.add('hidden');
  document.getElementById('logoutModal')?.classList.remove('hidden');
}
document.addEventListener('click', function(e) {
  var dd = document.getElementById('notifDropdown');
  if (dd && !dd.classList.contains('hidden') && !e.target.closest('.notif-btn') && !e.target.closest('#notifDropdown')) {
    dd.classList.add('hidden');
  }
  var pd = document.getElementById('profileDropdown');
  if (pd && !pd.classList.contains('hidden') && !e.target.closest('.topbar-user')) {
    pd.classList.add('hidden');
  }
});
loadNotifs();

document.addEventListener('DOMContentLoaded', function() {
  const urlParams = new URLSearchParams(window.location.search);
  if (urlParams.get('profile') === '1' || window.location.hash === '#profile') {
    openProfileModal();
  } else if (urlParams.get('change_password') === '1' || window.location.hash === '#change-password') {
    openProfileModal();
    switchProfileModalTab('security');
  }
});

// ── Avatar Upload & Cropping ─────────────────────────────────────────────
let cropperInstance = null;
let currentAvatarFile = null;

function uploadAvatar(input) {
  const file = input.files[0];
  if (!file) return;

  if (file.size > 3 * 1024 * 1024) {
    showToast('Image must be under 3MB.', 'error');
    input.value = '';
    return;
  }
  
  currentAvatarFile = file;
  const reader = new FileReader();
  reader.onload = function(e) {
    const cropperImage = document.getElementById('cropperImage');
    cropperImage.src = e.target.result;
    
    // Hide profile modal temporarily
    document.getElementById('profileModal').classList.add('hidden');
    document.getElementById('cropperModal').classList.remove('hidden');
    
    if (cropperInstance) cropperInstance.destroy();
    
    cropperInstance = new Cropper(cropperImage, {
      aspectRatio: 1,
      viewMode: 1,
      dragMode: 'move',
      autoCropArea: 1,
      restore: false,
      guides: true,
      center: true,
      highlight: false,
      cropBoxMovable: true,
      cropBoxResizable: true,
      toggleDragModeOnDblclick: false,
    });
  };
  reader.readAsDataURL(file);
}

function cancelCrop() {
  document.getElementById('cropperModal').classList.add('hidden');
  document.getElementById('profileModal').classList.remove('hidden');
  document.getElementById('avatarFileInput').value = '';
  if (cropperInstance) {
    cropperInstance.destroy();
    cropperInstance = null;
  }
}

async function confirmCrop() {
  if (!cropperInstance) return;
  
  const canvas = cropperInstance.getCroppedCanvas({
    width: 300,
    height: 300
  });
  
  if (!canvas) {
    showToast('Could not crop image.', 'error');
    return;
  }
  
  const src = canvas.toDataURL('image/jpeg', 0.9);
  
  // Preview immediately
  const preview = document.getElementById('profileAvatarPreview');
  if (preview) {
    let img;
    if (preview.tagName === 'IMG') {
      preview.src = src;
    } else {
      img = document.createElement('img');
      img.src = src;
      img.className = 'profile-big-avatar-img';
      img.id = 'profileAvatarPreview';
      preview.parentNode.replaceChild(img, preview);
    }
  }

  document.querySelectorAll('.sb-user > div[style*="overflow:hidden"]').forEach(box => {
    box.innerHTML = '<img src="'+src+'" alt="Avatar" style="width:36px;height:36px;object-fit:cover;object-position:center top;display:block;"/>';
  });
  document.querySelectorAll('.topbar-user > div[style*="overflow:hidden"]').forEach(box => {
    box.innerHTML = '<img src="'+src+'" alt="Avatar" style="width:32px;height:32px;object-fit:cover;object-position:center top;display:block;"/>';
  });
  document.querySelectorAll('.pd-header > div[style*="overflow:hidden"]').forEach(box => {
    box.innerHTML = '<img src="'+src+'" alt="Avatar" style="width:40px;height:40px;object-fit:cover;object-position:center top;display:block;"/>';
  });

  // Close cropper modal, show profile modal
  document.getElementById('cropperModal').classList.add('hidden');
  document.getElementById('profileModal').classList.remove('hidden');
  
  // Upload Blob
  canvas.toBlob(async (blob) => {
    const formData = new FormData();
    formData.append('avatar', blob, currentAvatarFile.name);

    const isDoubleNested = window.location.pathname.includes('/gnhs-guidance/gnhs-guidance/');
    const isSingleNested = !isDoubleNested && window.location.pathname.startsWith('/gnhs-guidance/');
    const apiBase = isDoubleNested
      ? '/gnhs-guidance/gnhs-guidance/api/'
      : (isSingleNested ? '/gnhs-guidance/api/' : '/api/');

    try {
      const res = await fetch(apiBase + 'upload_avatar.php', { method:'POST', body:formData });
      const data = await res.json();
      if (data.success) {
        showToast('Profile picture updated! Refreshing…', 'success');
        const removeBtn = document.getElementById('removePhotoBtn');
        if (removeBtn) removeBtn.style.display = 'inline-flex';
        setTimeout(() => location.reload(), 200);
      } else {
        showToast(data.message || 'Upload failed.', 'error');
      }
    } catch(e) {
      showToast('Upload error. Please try again.', 'error');
    }
  }, 'image/jpeg', 0.9);
  
  cropperInstance.destroy();
  cropperInstance = null;
  document.getElementById('avatarFileInput').value = '';
}

async function removeAvatar() {
  if (!confirm('Remove your profile picture?')) return;
  const isDoubleNested = window.location.pathname.includes('/gnhs-guidance/gnhs-guidance/');
  const isSingleNested = !isDoubleNested && window.location.pathname.startsWith('/gnhs-guidance/');
  const apiBase = isDoubleNested
    ? '/gnhs-guidance/gnhs-guidance/api/'
    : (isSingleNested ? '/gnhs-guidance/api/' : '/api/');
  try {
    const res  = await fetch(apiBase + 'remove_avatar.php');
    const data = await res.json();
    if (data.success) {
      showToast('Profile picture removed. Refreshing…', 'info');
      setTimeout(() => location.reload(), 200);
    } else {
      showToast(data.message || 'Failed to remove.', 'error');
    }
  } catch(e) {
    showToast('Error. Please try again.', 'error');
  }
}

// ── Global CSV & Excel Import Modal Engine ─────────────────────────────
let _globalCsvValidStudents = [];

function openCsvImportModal() {
  resetGlobalCsvModal();
  document.getElementById('csvImportModal')?.classList.remove('hidden');
}

function closeCsvImportModal() {
  document.getElementById('csvImportModal')?.classList.add('hidden');
}

function closeCsvImportModalAndReload() {
  closeCsvImportModal();
  window.location.reload();
}

function resetGlobalCsvModal() {
  _globalCsvValidStudents = [];
  const inp = document.getElementById('globalCsvFileInput');
  if (inp) inp.value = '';
  const errBox = document.getElementById('csvModalInlineErr');
  if (errBox) { errBox.style.display = 'none'; errBox.textContent = ''; }
  const upStep = document.getElementById('csvModalUploadStep');
  const prevStep = document.getElementById('csvModalPreviewStep');
  const succStep = document.getElementById('csvModalSuccessStep');
  if (upStep) upStep.style.display = 'block';
  if (prevStep) prevStep.style.display = 'none';
  if (succStep) succStep.style.display = 'none';
  const tbody = document.getElementById('csvModalPreviewTbody');
  if (tbody) tbody.innerHTML = '';
}

function showCsvInlineError(msg) {
  const errBox = document.getElementById('csvModalInlineErr');
  if (errBox) {
    errBox.textContent = msg;
    errBox.style.display = 'block';
  }
}

function handleGlobalCsvDragOver(e) {
  e.preventDefault();
  document.getElementById('csvModalDropzone')?.classList.add('dragover');
}

function handleGlobalCsvDragLeave(e) {
  document.getElementById('csvModalDropzone')?.classList.remove('dragover');
}

function handleGlobalCsvDrop(e) {
  e.preventDefault();
  document.getElementById('csvModalDropzone')?.classList.remove('dragover');
  if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
    processGlobalSpreadsheetFile(e.dataTransfer.files[0]);
  }
}

function handleGlobalCsvSelect(input) {
  if (input && input.files && input.files.length > 0) {
    processGlobalSpreadsheetFile(input.files[0]);
  }
}

function processGlobalSpreadsheetFile(file) {
  if (!file) return;
  const fName = file.name || '';
  const lower = fName.toLowerCase();
  if (!lower.endsWith('.csv') && !lower.endsWith('.xlsx') && !lower.endsWith('.xls') && file.type !== 'text/csv') {
    showCsvInlineError('Please select a valid Excel (.xlsx, .xls) or CSV spreadsheet file.');
    return;
  }

  // Reveal modal immediately
  document.getElementById('csvImportModal')?.classList.remove('hidden');

  if (typeof XLSX !== 'undefined') {
    const reader = new FileReader();
    reader.onload = function(e) {
      try {
        const data = new Uint8Array(e.target.result);
        const workbook = XLSX.read(data, { type: 'array' });
        const firstSheet = workbook.SheetNames[0];
        const worksheet = workbook.Sheets[firstSheet];
        const rows = XLSX.utils.sheet_to_json(worksheet, { header: 1, defval: '' });
        parseAndPreviewGlobalRows(rows, fName, file.size);
      } catch(err) {
        parseGlobalCsvPlainText(file, fName);
      }
    };
    reader.readAsArrayBuffer(file);
  } else {
    parseGlobalCsvPlainText(file, fName);
  }
}

function parseGlobalCsvPlainText(file, fName) {
  const reader = new FileReader();
  reader.onload = function(e) {
    const text = e.target.result || '';
    const rows = parseGlobalCsvLines(text);
    parseAndPreviewGlobalRows(rows, fName, file.size);
  };
  reader.readAsText(file);
}

function parseGlobalCsvLines(text) {
  const lines = [];
  let row = [];
  let cur = '';
  let inside = false;
  for (let i = 0; i < text.length; i++) {
    const c = text[i];
    const n = text[i + 1];
    if (c === '"') {
      if (inside && n === '"') { cur += '"'; i++; } else { inside = !inside; }
    } else if (c === ',' && !inside) {
      row.push(cur.trim()); cur = '';
    } else if ((c === '\r' || c === '\n') && !inside) {
      if (c === '\r' && n === '\n') i++;
      row.push(cur.trim());
      if (row.length > 1 || (row.length === 1 && row[0] !== '')) lines.push(row);
      row = []; cur = '';
    } else {
      cur += c;
    }
  }
  if (cur.length > 0 || row.length > 0) {
    row.push(cur.trim());
    if (row.length > 1 || (row.length === 1 && row[0] !== '')) lines.push(row);
  }
  return lines;
}

function parseAndPreviewGlobalRows(rawRows, fileName, fileSize) {
  const errBox = document.getElementById('csvModalInlineErr');
  if (errBox) { errBox.style.display = 'none'; errBox.textContent = ''; }

  if (!rawRows || rawRows.length < 2) {
    showCsvInlineError('The selected spreadsheet is empty or has no data rows.');
    return;
  }

  // Header mapping
  const headers = rawRows[0].map(h => String(h).toLowerCase().replace(/[^a-z0-9_]/g, ''));
  const findIdx = (names) => {
    for (let n of names) {
      const idx = headers.indexOf(n);
      if (idx !== -1) return idx;
    }
    return -1;
  };

  const idxRole     = findIdx(['role', 'userrole', 'user_role', 'accounttype', 'account_type', 'type']);
  const idxPosition = findIdx(['position', 'title', 'designation']);
  const idxFirst    = findIdx(['firstname', 'first_name', 'first', 'givenname', 'pangalan']);
  const idxLast     = findIdx(['lastname', 'last_name', 'last', 'surname', 'familyname', 'apelyido']);
  const idxMiddle   = findIdx(['middlename', 'middle_name', 'middle', 'mid']);
  const idxSuffix   = findIdx(['suffix', 'ext']);
  const idxLrn      = findIdx(['lrn', 'idnumber', 'id_number', 'employeeid', 'employee_id', 'staffid', 'staff_id', 'student_lrn', 'studentlrn', 'learnerreferencenumber']);
  const idxEmail    = findIdx(['email', 'emailaddress', 'email_address', 'student_email', 'studentemail']);
  const idxGrade    = findIdx(['gradelevel', 'grade_level', 'grade', 'level', 'baitang']);
  const idxSection  = findIdx(['section', 'pangkat', 'sec']);
  const idxPass     = findIdx(['temporarypassword', 'temporary_password', 'password', 'pass']);
  const idxFullName = findIdx(['name', 'fullname', 'studentname', 'student_name']);
  const idxGradeSec = findIdx(['gradesection', 'grade_section', 'class', 'gradeandsection']);

  if (idxFirst === -1 && idxFullName === -1) {
    showCsvInlineError('Spreadsheet is missing user name! Make sure your file contains first_name, last_name, id_number/lrn, and email.');
    return;
  }
  if (idxLrn === -1 || idxEmail === -1) {
    showCsvInlineError('Spreadsheet is missing required column headers! Make sure your file contains id_number (or lrn) and email.');
    return;
  }

  const defaultRoleEl = document.getElementById('csvDefaultRoleSel');
  const defaultRole = defaultRoleEl ? defaultRoleEl.value : 'student';

  // Teacher advisory defaults if present
  let defGrade = '';
  let defSec = '';
  if (window.currentUserAdvisory) {
    const parts = window.currentUserAdvisory.split('-');
    if (parts.length >= 2) {
      defGrade = parts[0].replace(/[^0-9]/g, '').trim();
      defSec = parts.slice(1).join('-').trim();
    }
  }

  _globalCsvValidStudents = [];
  const tbody = document.getElementById('csvModalPreviewTbody');
  if (tbody) tbody.innerHTML = '';

  let validCount = 0;
  let errorCount = 0;
  const seenLrns = new Set();
  const seenEmails = new Set();

  for (let i = 1; i < rawRows.length; i++) {
    const r = rawRows[i];
    if (!r || (r.length === 1 && !r[0])) continue;

    let first    = idxFirst !== -1 ? String(r[idxFirst] || '').trim() : '';
    let last     = idxLast !== -1 ? String(r[idxLast] || '').trim() : '';
    let middle   = idxMiddle !== -1 ? String(r[idxMiddle] || '').trim() : '';
    let suffix   = idxSuffix !== -1 ? String(r[idxSuffix] || '').trim() : '';
    let position = idxPosition !== -1 ? String(r[idxPosition] || '').trim() : '';
    let rawRole  = (defaultRoleEl && idxRole !== -1) ? String(r[idxRole] || '').trim().toLowerCase() : defaultRole;
    if (!rawRole) rawRole = defaultRole;

    let rowRole = 'student';
    if (defaultRoleEl) {
      const canTopRoles = !!defaultRoleEl.querySelector('option[value="admin"]');
      if (['teacher', 'faculty', 'adviser', 'instructor'].includes(rawRole)) {
        rowRole = 'teacher';
      } else if (['super_admin', 'super admin', 'system admin', 'principal', 'developer', 'it'].includes(rawRole)) {
        rowRole = canTopRoles ? 'super_admin' : 'student';
        if (!position) {
          position = (rawRole === 'developer' || rawRole === 'it') ? 'Developer' : 'Principal';
        }
      } else if (['admin', 'guidance', 'counselor', 'guidance counselor', 'staff'].includes(rawRole)) {
        rowRole = canTopRoles ? 'admin' : 'student';
        if (!position) position = 'Guidance Counselor';
      } else {
        rowRole = 'student';
      }
    }

    const rawIdVal = String(r[idxLrn] || '').trim();
    const idVal    = rowRole === 'student' ? rawIdVal.replace(/[^0-9]/g, '') : rawIdVal;
    const email    = String(r[idxEmail] || '').trim();
    let grade      = idxGrade !== -1 ? String(r[idxGrade] || '').trim() : '';
    let section    = idxSection !== -1 ? String(r[idxSection] || '').trim() : '';
    const defPwd   = rowRole === 'student' ? 'Student@2026' : 'Staff@2026';
    let pass       = idxPass !== -1 ? String(r[idxPass] || '').trim() : defPwd;
    if (!pass) pass = defPwd;

    // Full name fallback
    if ((!first || !last) && idxFullName !== -1) {
      const full = String(r[idxFullName] || '').trim();
      if (full.includes(',')) {
        const parts = full.split(',').map(p => p.trim());
        last = parts[0] || last;
        const firstParts = (parts[1] || '').split(' ').filter(Boolean);
        first = firstParts[0] || first;
        if (firstParts.length > 1) middle = firstParts.slice(1).join(' ');
      } else {
        const parts = full.split(' ').filter(Boolean);
        first = parts[0] || '';
        last = parts.length > 1 ? parts.slice(1).join(' ') : 'User';
      }
    }

    // Grade & Section fallback
    if ((!grade || !section) && idxGradeSec !== -1) {
      const gs = String(r[idxGradeSec] || '').trim();
      const parts = gs.split('-');
      if (parts.length >= 2) {
        if (!grade) grade = parts[0].replace(/[^0-9]/g, '').trim();
        if (!section) section = parts.slice(1).join('-').trim();
      }
    }

    if (rowRole === 'student') {
      if (!grade && defGrade) grade = defGrade;
      if (!section && defSec) section = defSec;
    }
    const gradeNum = grade.replace(/[^0-9]/g, '');

    // Validation
    const errors = [];
    if (!first) errors.push('Missing First Name');
    if (!last)  errors.push('Missing Last Name');
    if (rowRole === 'student') {
      if (!idVal || idVal.length !== 12) errors.push('LRN must be strictly 12 digits');
    } else {
      if (!idVal) errors.push('Missing ID Number');
    }
    if (idVal && seenLrns.has(idVal.toLowerCase())) errors.push('Duplicate ID / LRN in file');

    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.push('Invalid Email');
    else if (seenEmails.has(email.toLowerCase())) errors.push('Duplicate Email in file');

    if (rowRole === 'student') {
      if (!gradeNum || !['7','8','9','10'].includes(gradeNum)) errors.push('Grade must be 7-10');
      if (!section) errors.push('Missing Section');
    }

    const isValid = errors.length === 0;
    if (isValid) {
      validCount++;
      seenLrns.add(idVal.toLowerCase());
      seenEmails.add(email.toLowerCase());
      _globalCsvValidStudents.push({
        role: rowRole,
        position: position,
        first_name: first,
        last_name: last,
        middle_name: middle,
        suffix: suffix,
        lrn: idVal,
        id_number: idVal,
        email: email,
        grade_level: gradeNum,
        section: section,
        temporary_password: pass
      });
    } else {
      errorCount++;
    }

    const roleDisplay = rowRole === 'super_admin'
      ? (position || 'System Admin')
      : (rowRole === 'admin' ? (position || 'Guidance Counselor') : (rowRole === 'teacher' ? 'Teacher' : 'Student'));
    const gradeDisplay = rowRole === 'student' ? ('Grade ' + (gradeNum || '—') + (section ? ' - ' + section : '')) : (position || '—');

    if (tbody) {
      const tr = document.createElement('tr');
      tr.style.borderBottom = '1px solid var(--border)';
      if (!isValid) tr.style.background = '#fff5f5';

      tr.innerHTML = '<td style="padding:8px 12px;text-align:center;font-weight:700;color:var(--text-3)">' + i + '</td>'
        + '<td style="padding:8px 12px"><strong>' + escapeHtml(first) + ' ' + escapeHtml(last) + '</strong> ' + (suffix ? escapeHtml(suffix) : '') + '</td>'
        + '<td style="padding:8px 12px"><span class="user-card-role role-' + rowRole + '" style="font-size:10.5px;padding:2px 8px">' + escapeHtml(roleDisplay) + '</span></td>'
        + '<td style="padding:8px 12px"><code style="font-size:11.5px">' + escapeHtml(idVal || '—') + '</code></td>'
        + '<td style="padding:8px 12px;font-size:11.5px">' + escapeHtml(email || '—') + '</td>'
        + '<td style="padding:8px 12px;font-size:11.5px">' + escapeHtml(gradeDisplay) + '</td>'
        + '<td style="padding:8px 12px">'
        + (isValid 
            ? '<span style="background:#dcfce7;color:#166534;padding:3px 8px;border-radius:50px;font-size:11px;font-weight:700"><i class="fas fa-check"></i> Ready</span>' 
            : '<span style="background:#fee2e2;color:#991b1b;padding:3px 8px;border-radius:50px;font-size:11px;font-weight:700" title="' + escapeHtml(errors.join(', ')) + '"><i class="fas fa-times"></i> ' + escapeHtml(errors[0]) + '</span>')
        + '</td>';
      tbody.appendChild(tr);
    }
  }

  // Update Preview UI
  document.getElementById('csvModalFileName').textContent = fileName;
  const kb = Math.round(fileSize / 1024) || 1;
  document.getElementById('csvModalMetaText').textContent = (rawRows.length - 1) + ' user rows parsed • ' + kb + ' KB';
  document.getElementById('csvModalValidBadge').innerHTML = '<i class="fas fa-check-circle"></i> ' + validCount + ' Ready';
  document.getElementById('csvModalErrorBadge').innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + errorCount + ' Errors';
  document.getElementById('csvModalImportCountText').textContent = validCount;

  const btnConfirm = document.getElementById('btnConfirmGlobalImport');
  if (btnConfirm) btnConfirm.disabled = (validCount === 0);

  document.getElementById('csvModalUploadStep').style.display = 'none';
  document.getElementById('csvModalPreviewStep').style.display = 'block';
  document.getElementById('csvModalSuccessStep').style.display = 'none';
}

async function executeGlobalCsvModalImport() {
  if (!_globalCsvValidStudents || _globalCsvValidStudents.length === 0) {
    showCsvInlineError('There are no valid user records to import.');
    return;
  }

  const btn = document.getElementById('btnConfirmGlobalImport');
  const defaultRoleEl = document.getElementById('csvDefaultRoleSel');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Importing Accounts...';

  try {
    const p = window.location.pathname;
    const idx = p.lastIndexOf('/pages/');
    const base = idx !== -1 ? p.substring(0, idx) : '';
    const apiPath = base + '/api/import_students.php';

    const resp = await fetch(apiPath, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        users: _globalCsvValidStudents,
        default_role: defaultRoleEl ? defaultRoleEl.value : 'student'
      })
    });

    const res = await resp.json();
    if (res.success) {
      document.getElementById('csvModalPreviewStep').style.display = 'none';
      document.getElementById('csvModalSuccessStep').style.display = 'block';
      document.getElementById('csvModalSuccessTitle').textContent = 'Success! ' + res.imported + ' User(s) Imported.';
      let desc = 'Successfully created ' + res.imported + ' portal account(s) in the database.';
      if (res.skipped > 0) {
        desc += ' (' + res.skipped + ' record(s) skipped as duplicates or invalid).';
      }
      document.getElementById('csvModalSuccessDesc').textContent = desc;
    } else {
      showCsvInlineError('Import failed: ' + (res.message || 'Unknown server error.'));
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-user-check"></i> Import Valid Users (' + _globalCsvValidStudents.length + ')';
    }
  } catch(err) {
    showCsvInlineError('Network error while executing import: ' + err.message);
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-user-check"></i> Import Valid Users (' + _globalCsvValidStudents.length + ')';
  }
}

// Global exports
window.openCsvImportModal = openCsvImportModal;
window.closeCsvImportModal = closeCsvImportModal;
window.closeCsvImportModalAndReload = closeCsvImportModalAndReload;
window.resetGlobalCsvModal = resetGlobalCsvModal;
window.handleGlobalCsvDragOver = handleGlobalCsvDragOver;
window.handleGlobalCsvDragLeave = handleGlobalCsvDragLeave;
window.handleGlobalCsvDrop = handleGlobalCsvDrop;
window.handleGlobalCsvSelect = handleGlobalCsvSelect;
window.executeGlobalCsvModalImport = executeGlobalCsvModalImport;
</script>
<?php if ($isAnyAdmin): ?>
<!-- Guidance Reach Evaluation & External Referral Modal (Workflow Steps 4B & 5) -->
<div class="modal-overlay hidden" id="extReferralModal" style="z-index:100050" onclick="if(event.target.id==='extReferralModal')closeExternalReferralModal()">
  <div class="modal-box" style="max-width:650px;width:95%">
    <button class="modal-close" onclick="closeExternalReferralModal()"><i class="fas fa-times"></i></button>
    <div class="modal-logo" style="background:#ffedd5;color:#c2410c"><i class="fas fa-share-square"></i></div>
    <h2 class="modal-title" style="margin-bottom:4px">4B. External Referral &amp; Escalation</h2>
    <p class="modal-sub" id="extRefModalSub" style="margin-bottom:14px">Refer outside Guidance Office reach to authorized personnel or external agency.</p>

    <input type="hidden" id="extRefSourceType">
    <input type="hidden" id="extRefSourceId">
    <input type="hidden" id="extRefAiAnalysis">

    <div id="extRefAiHintBox" style="display:none;background:rgba(37,99,235,0.08);border:1px solid rgba(37,99,235,0.28);border-radius:10px;padding:11px 14px;margin-bottom:14px;font-size:12.5px;color:var(--text)"></div>

    <div class="form-row" style="display:grid;grid-template-columns:1.4fr 1fr;gap:12px">
      <div class="form-group">
        <label>Referral Destination / Authorized Recipient <span class="req">*</span></label>
        <div class="select-wrap"><i class="fas fa-building"></i>
          <select id="extRefDestinationSel" onchange="toggleCustomExtDest(this.value)">
            <option value="DSWD (Social Welfare)">DSWD (Social Welfare)</option>
            <option value="PNP - Women & Children Protection Desk (WCPD)">PNP - Women &amp; Children Protection Desk (WCPD)</option>
            <option value="Barangay VAWC / Lupon Tagapamayapa">Barangay VAWC / Lupon Tagapamayapa</option>
            <option value="Licensed Clinical Psychologist / Psychiatrist">Licensed Clinical Psychologist / Psychiatrist</option>
            <option value="Medical Clinic / Rural Health Unit (RHU)">Medical Clinic / Rural Health Unit (RHU)</option>
            <option value="School Principal / Child Protection Committee (CPC)">School Principal / Child Protection Committee (CPC)</option>
            <option value="__custom__">Other Authorized Personnel / External Service...</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label>Date of Referral <span class="req">*</span></label>
        <div class="input-wrap"><i class="fas fa-calendar-day"></i>
          <input type="date" id="extRefDate">
        </div>
      </div>
    </div>

    <div class="form-group" id="extRefCustomDestGroup" style="display:none">
      <label>Specify Destination / Agency <span class="req">*</span></label>
      <div class="input-wrap"><i class="fas fa-pen"></i>
        <input type="text" id="extRefCustomDest" placeholder="Enter agency or authorized personnel title...">
      </div>
    </div>

    <div class="form-row" style="display:grid;grid-template-columns:1.2fr 1fr;gap:12px">
      <div class="form-group">
        <label>Authorized Recipient Name / Contact <span style="font-size:11px;font-weight:normal;color:var(--text-3)">(Optional)</span></label>
        <div class="input-wrap"><i class="fas fa-user-shield"></i>
          <input type="text" id="extRefRecipientName" placeholder="e.g. Social Worker / Officer / Doctor">
        </div>
      </div>
      <div class="form-group">
        <label>Referral Status <span class="req">*</span></label>
        <div class="select-wrap"><i class="fas fa-tasks"></i>
          <select id="extRefStatus">
            <option value="referred">Referred</option>
            <option value="in_coordination">In Coordination</option>
            <option value="completed">Completed</option>
          </select>
        </div>
      </div>
    </div>

    <div class="form-group">
      <label>Referral Reason (Why outside Guidance reach) <span class="req">*</span></label>
      <textarea id="extRefReason" rows="2" class="form-control" style="width:100%;padding:10px;border-radius:8px;border:1.5px solid var(--border);box-sizing:border-box" placeholder="State the clinical, legal, medical, or child protection reason requiring external referral..."></textarea>
    </div>

    <div class="form-group">
      <label>Guidance Officer's Remarks</label>
      <textarea id="extRefRemarks" rows="2" class="form-control" style="width:100%;padding:10px;border-radius:8px;border:1.5px solid var(--border);box-sizing:border-box" placeholder="Initial guidance evaluation and handoff notes..."></textarea>
    </div>

    <div class="form-row" style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
      <div class="form-group">
        <label>Follow-up Notes <span style="font-size:11px;font-weight:normal;color:var(--text-3)">(Step 5)</span></label>
        <textarea id="extRefFollowup" rows="2" class="form-control" style="width:100%;padding:10px;border-radius:8px;border:1.5px solid var(--border);box-sizing:border-box" placeholder="Parent coordination or agency follow-up log..."></textarea>
      </div>
      <div class="form-group">
        <label>Outcome <span style="font-size:11px;font-weight:normal;color:var(--text-3)">(Step 5)</span></label>
        <textarea id="extRefOutcome" rows="2" class="form-control" style="width:100%;padding:10px;border-radius:8px;border:1.5px solid var(--border);box-sizing:border-box" placeholder="Documented final outcome (optional until completed)..."></textarea>
      </div>
    </div>

    <div id="extRefErrMsg" class="error-msg" style="display:none;margin-bottom:12px"></div>

    <div class="form-actions">
      <button type="button" class="btn-secondary" onclick="closeExternalReferralModal()">Cancel</button>
      <button type="button" class="btn-primary" id="btnSubmitExtRef" style="background:#c2410c;border-color:#9a3412" onclick="submitExternalReferral()">
        <i class="fas fa-share-square"></i> Save External Referral
      </button>
    </div>
  </div>
</div>

<script>
window._reachLastSuggestion = {};

function getReachApiBase() {
  const isDouble = window.location.pathname.includes('/gnhs-guidance/gnhs-guidance/');
  const isSingle = !isDouble && window.location.pathname.startsWith('/gnhs-guidance/');
  return (isDouble ? '/gnhs-guidance/gnhs-guidance' : (isSingle ? '/gnhs-guidance' : '')) + '/api/';
}

window.buildReachWorkflowHtml = function(sourceType, sourceId, refNumber, studentName, gradeSec, currentScope, extRef) {
  const safeRef = escapeHtmlNotif(String(refNumber || ''));
  const safeName = escapeHtmlNotif(String(studentName || 'Student'));
  const safeGrade = escapeHtmlNotif(String(gradeSec || ''));
  const escJs = s => String(s || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");

  let statusPill = '<span style="font-size:11px;font-weight:700;padding:3px 9px;border-radius:999px;background:var(--bg);color:var(--text-3);border:1px solid var(--border)">Pending Evaluation</span>';
  if (currentScope === 'outside_reach' || (extRef && extRef.destination)) {
    const dest = escapeHtmlNotif((extRef && extRef.destination) || 'External Service');
    const stLbl = (extRef && extRef.status) ? extRef.status.replace('_', ' ').toUpperCase() : 'REFERRED';
    statusPill = '<span style="font-size:11px;font-weight:700;padding:3px 9px;border-radius:999px;background:#ffedd5;color:#c2410c;border:1px solid #fdba74"><i class="fas fa-share-square"></i> Outside Reach &rarr; ' + dest + ' (' + stLbl + ')</span>';
  } else if (currentScope === 'within_reach') {
    statusPill = '<span style="font-size:11px;font-weight:700;padding:3px 9px;border-radius:999px;background:#dcfce7;color:#15803d;border:1px solid #86efac"><i class="fas fa-check-circle"></i> 4A. Within Guidance Reach</span>';
  }

  return '<div id="reachWorkflowCard_' + sourceType + '_' + sourceId + '" style="margin-top:12px;margin-bottom:12px;padding:10px 12px;border-radius:8px;background:var(--bg);border:1px solid var(--border)">'
    + '<div style="display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap;margin-bottom:6px">'
    + '<strong style="font-size:11px;text-transform:uppercase;letter-spacing:0.4px;color:var(--text-2);display:flex;align-items:center;gap:5px"><i class="fas fa-code-branch" style="color:var(--maroon)"></i> Guidance Reach</strong>'
    + statusPill
    + '</div>'
    + '<div style="font-size:11.5px;color:var(--text-3);margin-bottom:8px;line-height:1.4">Step 3: Analyze whether Guidance handles this (4A) or refers externally (4B).</div>'
    + '<button type="button" class="btn-sm-outline" id="btnAnalyzeReach_' + sourceType + '_' + sourceId + '" onclick="analyzeRecordReach(\'' + sourceType + '\', ' + Number(sourceId) + ')" style="width:100%;margin-bottom:8px;border-color:#2563eb;color:#2563eb;display:flex;align-items:center;justify-content:center;gap:6px;padding:6px 8px;font-size:11.5px;font-weight:700">'
    + '<i class="fas fa-robot"></i> Analyze Concern Reach</button>'
    + '<div id="reachAiResult_' + sourceType + '_' + sourceId + '" style="display:none;margin-bottom:8px;padding:8px 10px;border-radius:8px;font-size:11.5px;line-height:1.4"></div>'
    + '<div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">'
    + '<button type="button" class="btn-sm-outline" onclick="markWithinGuidanceReach(\'' + sourceType + '\', ' + Number(sourceId) + ')" style="border-color:#16a34a;color:#15803d;padding:6px 5px;font-size:11px;font-weight:700;display:flex;align-items:center;justify-content:center;gap:4px" title="4A. Handle inside Guidance Office"><i class="fas fa-check"></i> 4A. Within</button>'
    + '<button type="button" class="btn-sm-outline" onclick="openExternalReferralModal(\'' + sourceType + '\', ' + Number(sourceId) + ', \'' + escJs(refNumber) + '\', \'' + escJs(studentName) + '\', \'' + escJs(gradeSec) + '\')" style="border-color:#c2410c;color:#c2410c;padding:6px 5px;font-size:11px;font-weight:700;display:flex;align-items:center;justify-content:center;gap:4px" title="4B. Escalate & refer externally"><i class="fas fa-share-square"></i> 4B. External</button>'
    + '</div>'
    + (extRef && extRef.destination ? '<div style="margin-top:6px;font-size:11px;color:var(--text-2);border-top:1px dashed var(--border);padding-top:6px"><strong>Reason:</strong> ' + escapeHtmlNotif(extRef.referral_reason || '') + ' &bull; <strong>Date:</strong> ' + escapeHtmlNotif(extRef.referral_date || '') + '</div>' : '')
    + '</div>';
};

window.analyzeRecordReach = async function(sourceType, sourceId) {
  const btn = document.getElementById('btnAnalyzeReach_' + sourceType + '_' + sourceId);
  const box = document.getElementById('reachAiResult_' + sourceType + '_' + sourceId);
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Evaluating Reach...'; }
  try {
    const r = await fetch(getReachApiBase() + 'analyze_guidance_reach.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ source_type: sourceType, source_id: sourceId })
    });
    const d = await r.json();
    if (d.success) {
      window._reachLastSuggestion[sourceType + '_' + sourceId] = d;
      const isOut = (d.reach === 'outside_reach');
      if (box) {
        box.style.display = 'block';
        box.style.background = isOut ? 'rgba(194,65,12,0.1)' : 'rgba(22,163,74,0.1)';
        box.style.border = isOut ? '1px solid rgba(251,146,60,0.6)' : '1px solid rgba(74,222,128,0.6)';
        box.innerHTML = '<div style="font-weight:800;margin-bottom:4px;color:' + (isOut ? '#c2410c' : '#15803d') + '">'
          + '<i class="fas ' + (isOut ? 'fa-exclamation-triangle' : 'fa-check-circle') + '"></i> '
          + (isOut ? 'Recommended: 4B. OUTSIDE Guidance Reach (Refer Externally)' : 'Recommended: 4A. WITHIN Guidance Reach (Handle Internally)')
          + '</div>'
          + '<div style="color:var(--text)">' + escapeHtmlNotif(d.analysis_summary || '') + '</div>'
          + (isOut && d.suggested_destination ? '<div style="margin-top:5px;font-weight:700;color:#9a3412">Suggested Recipient: ' + escapeHtmlNotif(d.suggested_destination) + '</div>' : '');
      }
    } else if (typeof showToast === 'function') {
      showToast(d.message || 'Unable to analyze reach.', 'error');
    }
  } catch (e) {
    if (typeof showToast === 'function') showToast('Error running reach analysis.', 'error');
  } finally {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-robot"></i> Re-Analyze Concern Reach'; }
  }
};

window.markWithinGuidanceReach = async function(sourceType, sourceId) {
  const key = sourceType + '_' + sourceId;
  const remarks = (window._reachLastSuggestion[key] && window._reachLastSuggestion[key].suggested_remarks) || '';
  try {
    const r = await fetch(getReachApiBase() + 'external_referral.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'evaluate_within', source_type: sourceType, source_id: sourceId, guidance_remarks: remarks })
    });
    const d = await r.json();
    if (d.success) {
      if (typeof showToast === 'function') showToast(d.message || 'Marked Within Guidance Reach!', 'success');
      setTimeout(() => { if (typeof reloadCleanPage === 'function') reloadCleanPage(); else location.reload(); }, 250);
    } else if (typeof showToast === 'function') {
      showToast(d.message || 'Failed to update evaluation.', 'error');
    }
  } catch (e) {
    if (typeof showToast === 'function') showToast('Network error updating reach decision.', 'error');
  }
};

window.toggleCustomExtDest = function(val) {
  const grp = document.getElementById('extRefCustomDestGroup');
  if (grp) grp.style.display = (val === '__custom__') ? 'block' : 'none';
};

window.openExternalReferralModal = async function(sourceType, sourceId, refNumber, studentName, gradeSec) {
  document.getElementById('extRefSourceType').value = sourceType;
  document.getElementById('extRefSourceId').value = sourceId;
  document.getElementById('extRefModalSub').textContent = (sourceType === 'case' ? 'Student Concern #' : 'Teacher Referral #') + refNumber + ' — ' + studentName + (gradeSec ? ' (' + gradeSec + ')' : '');
  document.getElementById('extRefErrMsg').style.display = 'none';

  const todayStr = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
  document.getElementById('extRefDate').value = todayStr;
  document.getElementById('extRefRecipientName').value = '';
  document.getElementById('extRefStatus').value = 'referred';
  document.getElementById('extRefReason').value = '';
  document.getElementById('extRefRemarks').value = '';
  document.getElementById('extRefFollowup').value = '';
  document.getElementById('extRefOutcome').value = '';
  document.getElementById('extRefAiAnalysis').value = '';
  document.getElementById('extRefCustomDestGroup').style.display = 'none';
  document.getElementById('extRefCustomDest').value = '';

  const ai = window._reachLastSuggestion[sourceType + '_' + sourceId];
  const hintBox = document.getElementById('extRefAiHintBox');
  if (ai && hintBox) {
    hintBox.style.display = 'block';
    hintBox.innerHTML = '<strong><i class="fas fa-magic"></i> AI Reach Evaluation:</strong> ' + escapeHtmlNotif(ai.analysis_summary || '');
    document.getElementById('extRefAiAnalysis').value = ai.analysis_summary || '';
    if (ai.suggested_reason) document.getElementById('extRefReason').value = ai.suggested_reason;
    if (ai.suggested_remarks) document.getElementById('extRefRemarks').value = ai.suggested_remarks;
    if (ai.suggested_destination) {
      const sel = document.getElementById('extRefDestinationSel');
      const opt = Array.from(sel.options).find(o => o.value === ai.suggested_destination);
      if (opt) sel.value = opt.value;
    }
  } else if (hintBox) {
    hintBox.style.display = 'none';
  }

  // Load saved external referral if it already exists
  try {
    const r = await fetch(getReachApiBase() + 'external_referral.php?source_type=' + encodeURIComponent(sourceType) + '&source_id=' + encodeURIComponent(sourceId) + '&_t=' + Date.now());
    const d = await r.json();
    if (d.success && d.external_referral) {
      const er = d.external_referral;
      const sel = document.getElementById('extRefDestinationSel');
      const opt = Array.from(sel.options).find(o => o.value === er.destination);
      if (opt) {
        sel.value = opt.value;
        document.getElementById('extRefCustomDestGroup').style.display = 'none';
      } else if (er.destination) {
        sel.value = '__custom__';
        document.getElementById('extRefCustomDestGroup').style.display = 'block';
        document.getElementById('extRefCustomDest').value = er.destination;
      }
      if (er.referral_date) document.getElementById('extRefDate').value = er.referral_date;
      document.getElementById('extRefRecipientName').value = er.recipient_name || '';
      document.getElementById('extRefStatus').value = er.status || 'referred';
      document.getElementById('extRefReason').value = er.referral_reason || '';
      document.getElementById('extRefRemarks').value = er.guidance_remarks || '';
      document.getElementById('extRefFollowup').value = er.followup_notes || '';
      document.getElementById('extRefOutcome').value = er.outcome || '';
    }
  } catch (e) {}

  const m = document.getElementById('extReferralModal');
  if (m) {
    if (m.parentElement !== document.body) document.body.appendChild(m);
    m.classList.remove('hidden');
    m.style.display = 'flex';
  }
};

window.closeExternalReferralModal = function() {
  const m = document.getElementById('extReferralModal');
  if (m) {
    m.classList.add('hidden');
    m.style.display = 'none';
  }
};

window.submitExternalReferral = async function() {
  const errEl = document.getElementById('extRefErrMsg');
  errEl.style.display = 'none';
  const selDest = document.getElementById('extRefDestinationSel').value;
  const destination = selDest === '__custom__' ? document.getElementById('extRefCustomDest').value.trim() : selDest;
  const payload = {
    action: 'save_referral',
    source_type: document.getElementById('extRefSourceType').value,
    source_id: document.getElementById('extRefSourceId').value,
    destination: destination,
    recipient_name: document.getElementById('extRefRecipientName').value.trim(),
    referral_date: document.getElementById('extRefDate').value,
    status: document.getElementById('extRefStatus').value,
    referral_reason: document.getElementById('extRefReason').value.trim(),
    guidance_remarks: document.getElementById('extRefRemarks').value.trim(),
    followup_notes: document.getElementById('extRefFollowup').value.trim(),
    outcome: document.getElementById('extRefOutcome').value.trim(),
    ai_analysis: document.getElementById('extRefAiAnalysis').value.trim()
  };

  if (!payload.destination || !payload.referral_date || !payload.referral_reason) {
    errEl.textContent = 'Please provide destination/authorized recipient, referral date, and referral reason.';
    errEl.style.display = 'block';
    return;
  }

  const btn = document.getElementById('btnSubmitExtRef');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Saving...';
  try {
    const r = await fetch(getReachApiBase() + 'external_referral.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const d = await r.json();
    if (d.success) {
      if (typeof showToast === 'function') showToast(d.message || 'External referral recorded!', 'success');
      closeExternalReferralModal();
      setTimeout(() => { if (typeof reloadCleanPage === 'function') reloadCleanPage(); else location.reload(); }, 250);
    } else {
      errEl.textContent = d.message || 'Failed to save external referral.';
      errEl.style.display = 'block';
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-share-square"></i> Save External Referral';
    }
  } catch (e) {
    errEl.textContent = 'Network error saving external referral.';
    errEl.style.display = 'block';
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-share-square"></i> Save External Referral';
  }
};
</script>
<?php endif; ?>

<!-- Item 10: 15-Minute Session Timeout with 60-Second Keep-Alive Warning Modal -->
<div class="modal-overlay hidden" id="sessionTimeoutModal" style="z-index:100200">
  <div class="modal-box" style="max-width:430px;text-align:center;padding:28px 24px">
    <div style="width:58px;height:58px;border-radius:16px;background:#fef3c7;color:#d97706;display:flex;align-items:center;justify-content:center;font-size:26px;margin:0 auto 14px;border:1px solid #fcd34d">
      <i class="fas fa-hourglass-half"></i>
    </div>
    <h3 style="margin:0 0 8px;font-size:19px;font-weight:800;color:var(--text)">Session Expiring Soon</h3>
    <p style="font-size:13.5px;color:var(--text-2);line-height:1.55;margin-bottom:14px">
      You have been inactive for 14 minutes. You will be automatically signed out in:
    </p>
    <div style="font-size:32px;font-weight:900;color:var(--maroon);margin-bottom:18px" id="sessionCountdownText">60s</div>
    <div style="display:flex;gap:10px;justify-content:center">
      <a href="/gnhs-guidance/api/logout.php" class="btn-secondary" style="flex:1;text-decoration:none;display:inline-flex;align-items:center;justify-content:center">Logout Now</a>
      <button type="button" class="btn-primary" id="btnKeepSessionAlive" onclick="keepSessionAlive()" style="flex:1.4;justify-content:center">
        <i class="fas fa-shield-alt"></i> Stay Signed In
      </button>
    </div>
  </div>
</div>

<script>
(function() {
  const WARN_AFTER_MS    = 14 * 60 * 1000; // Alert only after 14 mins inactivity (almost 15 mins)
  const LOGOUT_AFTER_MS  = 15 * 60 * 1000; // Auto-logout at 15 mins inactivity
  const STORAGE_KEY      = 'gnhs_last_active_ts_' + <?= json_encode((int)($user['id'] ?? 0)) ?>;
  let tickerInterval = null;
  let isWarnOpen = false;
  let isLoggingOut = false;

  // Fresh page navigation proves active session; sync baseline wall-clock time
  let lastActiveAt = Date.now();
  try { localStorage.setItem(STORAGE_KEY, String(lastActiveAt)); } catch (e) {}

  function getTimeoutBase() {
    const isDouble = window.location.pathname.includes('/gnhs-guidance/gnhs-guidance/');
    const isSingle = !isDouble && window.location.pathname.startsWith('/gnhs-guidance/');
    return isDouble ? '/gnhs-guidance/gnhs-guidance' : (isSingle ? '/gnhs-guidance' : '');
  }

  function recordUserActivity() {
    if (isWarnOpen || isLoggingOut) return;
    lastActiveAt = Date.now();
    try { localStorage.setItem(STORAGE_KEY, String(lastActiveAt)); } catch (e) {}
  }

  function checkWallClockTimeout() {
    if (isLoggingOut) return;
    try {
      const stored = Number(localStorage.getItem(STORAGE_KEY) || 0);
      if (stored > lastActiveAt) lastActiveAt = stored;
    } catch (e) {}

    const elapsedMs = Date.now() - lastActiveAt;
    if (elapsedMs >= LOGOUT_AFTER_MS) {
      if (isWarnOpen) {
        isLoggingOut = true;
        clearInterval(tickerInterval);
        window.location.href = getTimeoutBase() + '/api/logout.php?reason=timeout';
        return;
      }
      // Tab just woke past 15 mins without warning shown yet: still show prompt briefly with 10s grace or log out cleanly
      showTimeoutWarning(Math.max(5, Math.ceil((LOGOUT_AFTER_MS + 10000 - elapsedMs) / 1000)));
      if (elapsedMs >= LOGOUT_AFTER_MS + 10000) {
        isLoggingOut = true;
        clearInterval(tickerInterval);
        window.location.href = getTimeoutBase() + '/api/logout.php?reason=timeout';
      }
      return;
    }

    if (elapsedMs >= WARN_AFTER_MS) {
      const remainingSec = Math.max(0, Math.ceil((LOGOUT_AFTER_MS - elapsedMs) / 1000));
      if (!isWarnOpen) {
        showTimeoutWarning(remainingSec);
      } else {
        const txt = document.getElementById('sessionCountdownText');
        if (txt) txt.textContent = remainingSec + 's';
      }
    } else if (isWarnOpen) {
      // Another tab extended the session
      closeTimeoutWarningUi();
    }
  }

  function showTimeoutWarning(initialSec) {
    isWarnOpen = true;
    const modal = document.getElementById('sessionTimeoutModal');
    const txt   = document.getElementById('sessionCountdownText');
    if (txt) txt.textContent = Math.max(0, initialSec) + 's';
    if (modal) {
      if (modal.parentElement !== document.body) document.body.appendChild(modal);
      modal.classList.remove('hidden');
      modal.style.display = 'flex';
    }
  }

  function closeTimeoutWarningUi() {
    isWarnOpen = false;
    const modal = document.getElementById('sessionTimeoutModal');
    if (modal) {
      modal.classList.add('hidden');
      modal.style.display = 'none';
    }
  }

  window.keepSessionAlive = async function() {
    const btn = document.getElementById('btnKeepSessionAlive');
    if (btn) btn.disabled = true;
    try {
      const res = await fetch(getTimeoutBase() + '/api/keep_alive.php', { method: 'POST' });
      const data = await res.json().catch(() => ({}));
      if (res.status === 401 || data.timeout) {
        window.location.href = getTimeoutBase() + '/index.html?reason=timeout';
        return;
      }
    } catch (e) {}
    lastActiveAt = Date.now();
    try { localStorage.setItem(STORAGE_KEY, String(lastActiveAt)); } catch (e) {}
    closeTimeoutWarningUi();
    if (btn) btn.disabled = false;
    if (typeof showToast === 'function') showToast('Session extended cleanly.', 'success');
  };

  let lastThrottle = 0;
  ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach(evt => {
    document.addEventListener(evt, () => {
      if (isWarnOpen) return;
      const now = Date.now();
      if (now - lastThrottle > 5000) {
        lastThrottle = now;
        recordUserActivity();
      }
    }, { passive: true });
  });

  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) checkWallClockTimeout();
  });

  document.addEventListener('DOMContentLoaded', () => {
    clearInterval(tickerInterval);
    tickerInterval = setInterval(checkWallClockTimeout, 1000);
  });
})();
</script>

<!-- Official Print / Save as PDF Institutional Guidance Document Preview -->
<style>
  #printableReportOverlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.72);
    z-index: 100400;
    display: none;
    flex-direction: column;
    align-items: center;
    padding: 18px;
    overflow-y: auto;
  }
  #printableReportOverlay.open {
    display: flex;
  }
  .printable-toolbar {
    width: 100%;
    max-width: 820px;
    background: #1e293b;
    color: #f8fafc;
    padding: 12px 16px;
    border-radius: 12px;
    margin-bottom: 14px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
    box-shadow: 0 8px 24px rgba(0,0,0,0.3);
  }
  .printable-paper {
    width: 100%;
    max-width: 820px;
    background: #ffffff;
    color: #111827;
    padding: 36px 40px;
    border-radius: 8px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.35);
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
    box-sizing: border-box;
  }
  .printable-sig-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-top: 28px;
    padding-top: 18px;
    border-top: 2px solid #e5e7eb;
  }
  .printable-sig-box {
    text-align: center;
    padding: 8px 6px;
  }
  .printable-sig-line {
    border-bottom: 1.5px solid #111827;
    height: 36px;
    margin-bottom: 6px;
  }
  @media (max-width: 680px) {
    .printable-paper {
      padding: 20px 16px;
    }
    .printable-sig-grid {
      grid-template-columns: 1fr;
      gap: 14px;
    }
  }
  @media print {
    @page {
      size: A4 portrait;
      margin: 12mm;
    }
    body > *:not(#printableReportOverlay) {
      display: none !important;
    }
    #printableReportOverlay {
      position: static !important;
      display: block !important;
      background: #ffffff !important;
      padding: 0 !important;
      overflow: visible !important;
    }
    .printable-toolbar,
    .no-print {
      display: none !important;
    }
    .printable-paper {
      max-width: 100% !important;
      box-shadow: none !important;
      padding: 0 !important;
      border-radius: 0 !important;
    }
    .printable-sig-grid {
      page-break-inside: avoid;
      break-inside: avoid;
      grid-template-columns: repeat(3, 1fr) !important;
    }
  }
</style>

<div id="printableReportOverlay" aria-hidden="true">
  <div class="printable-toolbar no-print">
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
      <strong style="font-size:14px"><i class="fas fa-file-pdf" style="color:#f87171;margin-right:6px"></i> Official Guidance Document Preview</strong>
      <span style="font-size:11.5px;color:#cbd5e1;background:rgba(255,255,255,0.1);padding:3px 9px;border-radius:999px">
        Tip: Choose <strong>"Save as PDF"</strong> in the print dialog to export PDF
      </span>
    </div>
    <div style="display:flex;gap:8px;align-items:center">
      <button type="button" onclick="triggerPrintableReportSavePdf()" style="background:#dc2626;color:#fff;border:none;border-radius:8px;padding:8px 14px;font-size:12.5px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px">
        <i class="fas fa-file-pdf"></i> Save as PDF / Print
      </button>
      <button type="button" onclick="closePrintableGuidancePdfReport()" style="background:#334155;color:#fff;border:none;border-radius:8px;padding:8px 12px;font-size:12.5px;font-weight:700;cursor:pointer">
        Close
      </button>
    </div>
  </div>
  <div class="printable-paper" id="printableReportPaper"></div>
</div>

<script>
window._activePdfDocumentTitle = '';
window.openPrintableGuidancePdfReport = function(doc) {
  const overlay = document.getElementById('printableReportOverlay');
  const paper   = document.getElementById('printableReportPaper');
  if (!overlay || !paper || !doc) return;

  const esc = s => String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  const logoSrc = window.location.pathname.includes('/gnhs-guidance/gnhs-guidance/')
    ? '/gnhs-guidance/gnhs-guidance/gnhs.png'
    : '/gnhs-guidance/gnhs.png';

  const printedNow = new Date().toLocaleString('en-US', {
    month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true
  });

  const metaRows = (Array.isArray(doc.meta) ? doc.meta : []).map(item => `
    <div style="border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px;background:#f9fafb">
      <div style="font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:0.5px;color:#6b7280;margin-bottom:2px">${esc(item.label)}</div>
      <div style="font-size:12.5px;font-weight:700;color:#111827">${esc(item.value || '—')}</div>
    </div>
  `).join('');

  const sectionsHtml = (Array.isArray(doc.sections) ? doc.sections : [])
    .filter(sec => sec && String(sec.body || '').trim() !== '')
    .map(sec => `
      <div style="margin-top:14px;border:1px solid ${esc(sec.borderColor || '#e5e7eb')};border-left:4px solid ${esc(sec.accentColor || '#550000')};background:${esc(sec.bgColor || '#ffffff')};border-radius:6px;padding:12px 14px;page-break-inside:avoid;">
        <div style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.6px;color:${esc(sec.accentColor || '#550000')};margin-bottom:6px;display:flex;justify-content:space-between;align-items:center;gap:8px">
          <span>${esc(sec.title)}</span>
          ${sec.badge ? `<span style="font-size:9.5px;padding:2px 8px;border-radius:999px;background:#ffffff;border:1px solid ${esc(sec.borderColor || '#bfdbfe')};color:${esc(sec.accentColor || '#1d4ed8')};font-weight:800">${esc(sec.badge)}</span>` : ''}
        </div>
        <div style="font-size:12.5px;line-height:1.6;color:#1f2937;white-space:pre-wrap">${esc(sec.body)}</div>
      </div>
    `).join('');

  const isBlotterFormat = doc.format === 'blotter';
  const blotterTagHtml = isBlotterFormat
    ? `<div style="display:inline-block;margin-bottom:6px;padding:3px 10px;border-radius:999px;background:#fff1f2;border:1px solid #fecdd3;color:#9f1239;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:0.7px">Official Guidance Blotter Entry &amp; Narrative Record</div>`
    : '';

  const sig = doc.signatures || {};
  const sig1Name  = sig.initiatorName || '—';
  const sig1Role  = sig.initiatorRole || 'Initiated / Submitted By';
  const sig1Date  = sig.initiatorDate || doc.submittedAt || '—';
  const sig2Name  = sig.counselorName || (window.currentUserName || 'Guidance Officer');
  const sig2Role  = sig.counselorRole || 'Attending / Resolving Guidance Officer';
  const sig2Date  = sig.counselorDate || doc.resolvedAt || printedNow;
  const sig3Name  = sig.verifierName || 'Office of the School Principal / Guidance Head';
  const sig3Role  = sig.verifierRole || 'Noted & Verified By';

  window._activePdfDocumentTitle = doc.pdfFileName || ('GNHS_Guidance_' + (doc.refNumber || 'Report'));

  paper.innerHTML = `
    <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;padding-bottom:14px;border-bottom:2.5px solid #550000;margin-bottom:16px;">
      <div style="display:flex;align-items:center;gap:12px;">
        <img src="${logoSrc}" alt="GNHS Seal" style="width:56px;height:56px;object-fit:contain;">
        <div>
          <div style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.7px;color:#6b7280;">Republic of the Philippines &bull; Department of Education</div>
          <div style="font-size:17px;font-weight:900;color:#550000;line-height:1.2;">Guinayang National High School</div>
          <div style="font-size:12px;font-weight:600;color:#374151;">Office of the Guidance Counselor &bull; San Mateo, Rizal</div>
        </div>
      </div>
      <div style="text-align:right;">
        <div style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.6px;color:#6b7280;">Official Reference</div>
        <div style="font-size:17px;font-weight:900;color:#550000;">#${esc(doc.refNumber || '—')}</div>
        <div style="font-size:10.5px;color:#6b7280;">Generated: ${esc(printedNow)}</div>
      </div>
    </div>

    <div style="text-align:center;margin-bottom:16px;">
      ${blotterTagHtml}
      <h2 style="margin:0;font-size:16px;font-weight:900;text-transform:uppercase;letter-spacing:0.7px;color:#111827;">${esc(doc.docTitle || 'Official Guidance Document')}</h2>
      ${doc.docSubtitle ? `<div style="font-size:12px;color:#4b5563;margin-top:3px;">${esc(doc.docSubtitle)}</div>` : ''}
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));gap:8px;margin-bottom:14px;">
      ${metaRows}
    </div>

    ${sectionsHtml}

    <div class="printable-sig-grid">
      <div class="printable-sig-box">
        <div style="font-size:10px;font-weight:800;text-transform:uppercase;color:#6b7280;margin-bottom:4px">Initiated / Submitted By</div>
        ${/confidential|anonymous/i.test(sig1Name) ? `<div style="height:36px;display:flex;align-items:center;justify-content:center;font-size:10.5px;font-weight:700;color:#6b7280;font-style:italic">[Identity Masked — Anonymous Report]</div>` : `<div class="printable-sig-line"></div>`}
        <div style="font-size:12.5px;font-weight:800;color:#111827">${esc(sig1Name)}</div>
        <div style="font-size:10.5px;color:#4b5563">${esc(sig1Role)}</div>
        <div style="font-size:10px;color:#6b7280;margin-top:2px">Date: ${esc(sig1Date)}</div>
      </div>
      <div class="printable-sig-box">
        <div style="font-size:10px;font-weight:800;text-transform:uppercase;color:#6b7280;margin-bottom:4px">Processed / Actioned By (Digital Audit Proof)</div>
        <div class="printable-sig-line"></div>
        <div style="font-size:12.5px;font-weight:800;color:#111827">${esc(sig2Name)}</div>
        <div style="font-size:10.5px;color:#4b5563">${esc(sig2Role)}</div>
        <div style="font-size:10px;color:#6b7280;margin-top:2px">Date: ${esc(sig2Date)}</div>
      </div>
      <div class="printable-sig-box">
        <div style="font-size:10px;font-weight:800;text-transform:uppercase;color:#6b7280;margin-bottom:4px">Noted / Verified By (Wet / Official Signature)</div>
        <div class="printable-sig-line"></div>
        <div style="font-size:12.5px;font-weight:800;color:#111827">${esc(sig3Name)}</div>
        <div style="font-size:10.5px;color:#4b5563">${esc(sig3Role)}</div>
        <div style="font-size:10px;color:#6b7280;margin-top:2px">GNHS Official Proof Seal</div>
      </div>
    </div>

    <div style="margin-top:18px;padding-top:10px;border-top:1px dashed #d1d5db;display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:10px;color:#6b7280;">
      <span>Printed / Exported by: <strong>${esc(window.currentUserName || 'Guidance Administrator')}</strong></span>
      <span>CONFIDENTIAL INSTITUTIONAL RECORD &bull; GNHS Guidance Management System &bull; Ref #${esc(doc.refNumber || '')}</span>
    </div>
  `;

  if (overlay.parentElement !== document.body) document.body.appendChild(overlay);
  overlay.classList.add('open');
};

window.triggerPrintableReportSavePdf = function() {
  const prevTitle = document.title;
  if (window._activePdfDocumentTitle) {
    document.title = window._activePdfDocumentTitle;
  }
  window.print();
  setTimeout(() => { document.title = prevTitle; }, 400);
};

window.closePrintableGuidancePdfReport = function() {
  const overlay = document.getElementById('printableReportOverlay');
  if (overlay) overlay.classList.remove('open');
};
</script>
</body>
</html>
<?php
} // end renderLayout








