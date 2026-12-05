<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/layout.php';
$user = requireLogin('teacher');
$db   = getDB();
$teacherUid = (int)($user['id'] ?? 0);

$students = $db->query("SELECT id, first_name, last_name, grade_section FROM users WHERE role='student' AND is_active=1 ORDER BY first_name ASC, last_name ASC")->fetchAll();
$studentOpts = '';
foreach ($students as $s) {
    $fullName = htmlspecialchars(trim($s['first_name'] . ' ' . $s['last_name']));
    $gs = htmlspecialchars($s['grade_section'] ?? '');
    $studentOpts .= "<option value=\"{$fullName}\" data-id=\"{$s['id']}\" data-grade-section=\"{$gs}\">{$fullName}" . ($gs ? " ({$gs})" : "") . "</option>";
}

$content = <<<HTML
<div class="form-layout">
  <div>
    <div class="content-card">
      <div class="card-header" style="flex-wrap:wrap;gap:10px">
        <h3><i class="fas fa-user-plus"></i> Submit a Student Referral</h3>
        <div style="display:flex;align-items:center;gap:8px">
          <span id="refDraftStatus" style="font-size:11.5px;font-weight:700;color:#15803d;background:#dcfce7;border:1px solid #86efac;padding:4px 10px;border-radius:999px;display:inline-flex;align-items:center;gap:5px">
            <i class="fas fa-cloud-check"></i> <span id="refDraftText">Auto-Save Ready</span>
          </span>
          <button type="button" id="btnClearRefDraft" onclick="clearRefDraft(true)" class="btn-sm-outline" style="display:none;font-size:11.5px;padding:4px 10px"><i class="fas fa-eraser"></i> Clear Draft</button>
        </div>
      </div>
      <div id="refMsg" style="display:none"></div>

      <div class="form-group">
        <label>Student Full Name <span class="req">*</span></label>
        <div class="input-wrap"><i class="fas fa-user-graduate"></i>
          <input type="hidden" id="studentId" value=""/>
          <input type="text" id="studentName" list="studentDataList" placeholder="e.g. Juan Dela Cruz" oninput="onStudentInput(this.value)" autocomplete="off"/>
          <datalist id="studentDataList">
            $studentOpts
          </datalist>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Grade <span class="req">*</span></label>
          <div class="select-wrap"><i class="fas fa-layer-group"></i>
            <select id="gradeLevel" onchange="updateSections('sectionName')">
              <option value="">Select Grade</option>
              <option value="7">Grade 7</option>
              <option value="8">Grade 8</option>
              <option value="9">Grade 9</option>
              <option value="10">Grade 10</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label>Section <span class="req">*</span></label>
          <div class="select-wrap"><i class="fas fa-users"></i>
            <select id="sectionName">
              <option value="">Select Grade First</option>
            </select>
          </div>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Type of Concern <span class="req">*</span></label>
          <div class="select-wrap"><i class="fas fa-tag"></i>
            <select id="concernType" onchange="document.getElementById('otherConcernGroup').style.display = this.value === 'other' ? 'block' : 'none'">
              <option value="">Select</option>
              <option value="bullying">Bullying</option>
              <option value="academic">Academic</option>
              <option value="behavioral">Behavioral</option>
              <option value="emotional">Emotional / Mental Health</option>
              <option value="family">Family Issues</option>
              <option value="attendance">Attendance</option>
              <option value="other">Other</option>
            </select>
          </div>
        </div>
        <div class="form-group" id="otherConcernGroup" style="display:none; width: 100%;">
          <label>Please Specify <span class="req">*</span></label>
          <div class="input-wrap"><i class="fas fa-edit"></i><input type="text" id="otherConcern" placeholder="Specify your concern type"/></div>
        </div>
        <div class="form-group">
          <label>Urgency Level <span class="req">*</span></label>
          <div class="select-wrap"><i class="fas fa-exclamation-circle"></i>
            <select id="urgency">
              <option value="low">Low — Not time-sensitive</option>
              <option value="moderate" selected>Moderate — Needs attention soon</option>
              <option value="urgent">Urgent — Immediate intervention needed</option>
            </select>
          </div>
        </div>
      </div>

      <div class="form-group" style="margin-bottom:20px;">
        <label>Observations / Reason for Referral <span class="req">*</span></label>
        <textarea id="observations" rows="6" maxlength="4000" placeholder="Describe your observations in detail (at least 30 characters, max 400 words). Be as specific as possible."></textarea>
        <div class="char-count-bar" style="display:flex;justify-content:space-between;align-items:center;font-size:12px;margin-top:8px;position:relative!important;width:100%;">
          <span id="charCountNotice" style="color:var(--text-3)"><i class="fas fa-info-circle"></i> Minimum 30 characters required (<span id="charCount">0</span> chars)</span>
          <span id="wordCountBadge" style="font-weight:700;color:var(--text-2)"><span id="wordCount">0</span> / 400 words</span>
        </div>
      </div>

      <div class="form-actions" style="margin-top:28px;clear:both;position:relative;">
        <button class="btn-secondary" onclick="history.back()">Cancel</button>
        <button class="btn-primary" id="submitBtn" onclick="submitReferral()">
          <i class="fas fa-paper-plane"></i> Submit Referral
        </button>
      </div>
    </div>
  </div>

  <div class="form-sidebar">
    <div class="content-card info-card">
      <h4><i class="fas fa-info-circle" style="color:var(--maroon)"></i> About Referrals</h4>
      <p>Referrals are reviewed by the guidance counselor. You will be notified once the student has been contacted.</p>
    </div>
    <div class="content-card info-card urgent-card">
      <h4><i class="fas fa-exclamation-triangle"></i> Urgent Cases</h4>
      <p>For cases requiring immediate intervention, mark the urgency as <strong>Urgent</strong> so the counselor can prioritize.</p>
    </div>
    <div class="content-card info-card">
      <h4><i class="fas fa-lock" style="color:var(--maroon)"></i> Confidentiality</h4>
      <p>All referral information is kept confidential and only shared with authorized guidance personnel.</p>
    </div>
  </div>
</div>

<!-- Success Modal -->
<div class="modal-overlay hidden" id="successModal">
  <div class="modal-box success-modal" style="max-width:460px">
    <div class="success-icon"><i class="fas fa-check-circle"></i></div>
    <h2 class="modal-title">Referral Submitted!</h2>
    <p style="color:var(--text-2);margin-bottom:16px">The guidance counselor has been notified and will act on this referral shortly.</p>
    <div class="success-info">
      <div class="si-row"><label>Referral #</label><strong id="successRefNum" style="color:var(--maroon)">—</strong></div>
      <div class="si-row"><label>Status</label><span class="status-badge status-pending">Pending</span></div>
    </div>
    <div style="display:flex;gap:10px;margin-top:4px">
      <button class="btn-secondary" style="flex:1" onclick="resetForm()">Submit Another</button>
      <button class="btn-primary" style="flex:1" onclick="window.location.href='teacher-referrals.php'">
        View Referrals <i class="fas fa-arrow-right"></i>
      </button>
    </div>
  </div>
</div>

<script>
const GNHS_GRADE_SECTIONS = {
  '7':  ['Bonifacio', 'Burgos', 'Del Pilar', 'Diego Silang', 'Luna', 'Mabini', 'Malvar', 'Rizal'],
  '8':  ['Abrahams', 'Basho', 'Confucius', 'Ghandi', 'Goswami', 'Kalidasa', 'Mandela', 'Mencius', 'Tagore', 'Valmiki', 'Voltaire'],
  '9':  ['Bohr', 'Curie', 'Dalton', 'Darwin', 'Einstein', 'Faraday', 'Galileo', 'Newton'],
  '10': ['Aguinaldo', 'Aquino', 'Garcia', 'Laurel', 'Macapagal', 'Magsaysay']
};

function updateSections(sectionId) {
  const grade = document.getElementById('gradeLevel').value;
  const sel   = document.getElementById(sectionId);
  const secs  = GNHS_GRADE_SECTIONS[grade] || [];
  sel.innerHTML = secs.length
    ? '<option value="">Select Section</option>' + secs.map(s => '<option value="'+s+'">'+s+'</option>').join('')
    : '<option value="">Select Grade First</option>';
}

document.getElementById('observations')?.addEventListener('input', function(){
  const val = this.value;
  const chars = val.length;
  const words = val.trim().split(/\s+/).filter(w => w.length > 0);
  const wordCount = words.length;

  const charEl = document.getElementById('charCount');
  const wordEl = document.getElementById('wordCount');
  const noticeEl = document.getElementById('charCountNotice');
  const badgeEl = document.getElementById('wordCountBadge');

  if (charEl) charEl.textContent = chars;
  if (wordEl) wordEl.textContent = wordCount;

  if (noticeEl) {
    if (chars < 30) {
      noticeEl.style.color = '#dc2626';
      noticeEl.innerHTML = '<i class="fas fa-exclamation-circle"></i> Minimum 30 characters required (' + chars + '/30)';
    } else {
      noticeEl.style.color = '#16a34a';
      noticeEl.innerHTML = '<i class="fas fa-check-circle"></i> Length requirement met (' + chars + ' characters)';
    }
  }

  if (badgeEl) {
    if (wordCount > 400) {
      badgeEl.style.color = '#dc2626';
    } else {
      badgeEl.style.color = 'var(--text-2)';
    }
  }
});

function validateReferralSpam(text) {
  const clean = (text || '').trim();
  if (clean.length < 30) {
    return { valid: false, message: 'Observations must be at least 30 characters long to provide sufficient detail (currently ' + clean.length + ' characters).' };
  }
  const words = clean.split(/\\s+/).filter(w => w.length > 0);
  if (words.length > 400) {
    return { valid: false, message: 'Observations exceed the 400-word ceiling (currently ' + words.length + ' words). Please shorten your observations.' };
  }
  // Reject Lorem Ipsum & boilerplate placeholder phrases
  if (/\\b(lorem\\s+ipsum|dolor\\s+sit\\s+amet|consectetur\\s+adipiscing|eiusmod\\s+tempor|incididunt\\s+ut\\s+labore|et\\s+dolore\\s+magna|quis\\s+nostrud\\s+exercitation|ullamco\\s+laboris|duis\\s+aute\\s+irure|excepteur\\s+sint\\s+occaecat|the\\s+quick\\s+brown\\s+fox)\\b/i.test(clean)) {
    return { valid: false, message: 'Referral rejected: Placeholder text (such as Lorem Ipsum) is not accepted. Please write genuine observations.' };
  }
  // Reject excessive symbol / non-letter noise
  const nonWs = clean.replace(/\\s+/g, '');
  if (nonWs.length >= 10) {
    const alnum = clean.replace(/[^a-zA-Z0-9]/g, '');
    if ((alnum.length / nonWs.length) < 0.55) {
      return { valid: false, message: 'Referral rejected: Observations contain excessive symbols or non-text characters.' };
    }
  }
  // Repeated characters 5+ consecutively
  if (/(.)\\1{4,}/u.test(clean)) {
    return { valid: false, message: 'Referral rejected: Observations contain repeated characters or symbols. Please provide meaningful observations.' };
  }
  // Repeating patterns (e.g. asdfasdfasdf)
  if (/(.{2,8})\\1{3,}/i.test(clean)) {
    return { valid: false, message: 'Referral rejected: Observations contain repeated patterns or spam text. Please describe your observations in natural words.' };
  }
  // Triple consecutive identical words
  if (/\\b([a-zA-Z0-9]{2,})\\s+\\1\\s+\\1\\b/i.test(clean)) {
    return { valid: false, message: 'Referral rejected: Observations contain repeatedly pasted spam words.' };
  }
  // Spam / placeholder lexicon
  const spamLexicon = new Set(['lorem','ipsum','dolor','amet','consectetur','adipiscing','elit','eiusmod','tempor','incididunt','labore','dolore','magna','aliqua','enim','minim','veniam','quis','nostrud','exercitation','ullamco','laboris','nisi','aliquip','commodo','consequat','irure','reprehenderit','voluptate','velit','esse','cillum','fugiat','nulla','pariatur','excepteur','occaecat','cupidatat','proident','culpa','deserunt','mollit','poop','poops','poopoo','peepee','fart','farts','crap','blah','blabla','bleh','spam','spams','spamming','asdf','qwer','zxcv','hjkl','foo','bar','baz','qux','placeholder','dummy','skibidi','gyatt']);
  let junkHits = 0;
  for (const w of words) {
    const tok = w.replace(/[^a-zA-Z]/g, '').toLowerCase();
    if (tok && spamLexicon.has(tok)) junkHits++;
  }
  if (junkHits >= 3 || (words.length > 0 && (junkHits / words.length) >= 0.30 && junkHits >= 2) || (words.length <= 4 && junkHits >= 1)) {
    return { valid: false, message: 'Referral rejected: Observations contain placeholder, nonsense, or spam wording. Please enter genuine observations.' };
  }
  // Vowel ratio
  const letters = clean.replace(/[^a-zA-Z]/g, '');
  if (letters.length >= 16) {
    const vowels = (letters.match(/[aeiouAEIOU]/g) || []).length;
    const ratio = vowels / letters.length;
    if (ratio < 0.15) {
      return { valid: false, message: 'Referral rejected: Observations contain random consonants or keyboard mash. Please write meaningful sentences.' };
    }
    if (ratio > 0.85) {
      return { valid: false, message: 'Referral rejected: Observations contain abnormal character patterns. Please describe your observations clearly.' };
    }
  }
  // Repeated words
  if (words.length >= 6) {
    const unique = new Set(words.map(w => w.toLowerCase()));
    if (unique.size / words.length < 0.40) {
      return { valid: false, message: 'Referral rejected: Observations contain excessively repeated words. Please provide detailed observations.' };
    }
  }
  // Gibberish words & keyboard mash
  const keyboardPatterns = ['asdfgh','sdfghj','dfghjk','fghjkl','qwerty','wertyu','ertyui','rtyuio','tyuiop','zxcvbn','xcvbnm','lkjhgf','kjhgfd','jhgfdsa'];
  let gibberishWords = 0;
  let checkedWords = 0;
  for (const w of words) {
    const rawAlpha = w.replace(/[^a-zA-Z]/g, '');
    const cleanW = rawAlpha.toLowerCase();
    if (cleanW.length >= 4) {
      checkedWords++;
      let isGibberish = false;
      for (const kp of keyboardPatterns) {
        if (cleanW.includes(kp)) { isGibberish = true; break; }
      }
      const isShortAcronym = (rawAlpha.length <= 6 && /^[A-Z]+$/.test(rawAlpha));
      if (/[bcdfghjklmnpqrstvwxyz]{6,}/i.test(cleanW)) isGibberish = true;
      if (!isShortAcronym && cleanW.length >= 5 && !/[aeiouy]/i.test(cleanW)) isGibberish = true;
      if (isGibberish) gibberishWords++;
    }
  }
  if (checkedWords >= 4 && (gibberishWords / checkedWords) >= 0.40) {
    return { valid: false, message: 'Referral rejected: Observations contain random letters, gibberish words, or meaningless keyboard mash. Please write valid observations.' };
  }
  if (checkedWords >= 2 && checkedWords <= 3 && gibberishWords >= 2) {
    return { valid: false, message: 'Referral rejected: Observations contain random letters, gibberish words, or meaningless keyboard mash. Please write valid observations.' };
  }
  if (checkedWords === 1 && gibberishWords === 1) {
    return { valid: false, message: 'Referral rejected: Observations contain gibberish or meaningless text. Please write valid observations.' };
  }
  return { valid: true, message: '' };
}

function onStudentInput(val) {
  const hiddenIdEl = document.getElementById('studentId');
  if (hiddenIdEl) hiddenIdEl.value = '';
  if (!val || val.length < 2) return;
  const opts = document.querySelectorAll('#studentDataList option');
  for (const opt of opts) {
    if (opt.value.toLowerCase() === val.trim().toLowerCase()) {
      if (hiddenIdEl) hiddenIdEl.value = opt.getAttribute('data-id') || '';
      const gs = opt.getAttribute('data-grade-section') || '';
      const match = gs.match(/Grade\s*(\d+)\s*[-–]\s*(.+)/i);
      if (match) {
        const gEl = document.getElementById('gradeLevel');
        if (gEl) {
          gEl.value = match[1];
          updateSections('sectionName');
          setTimeout(() => {
            const sEl = document.getElementById('sectionName');
            if (sEl) sEl.value = match[2].trim();
          }, 50);
        }
      }
      break;
    }
  }
}

async function submitReferral() {
  const studentName  = document.getElementById('studentName').value.trim();
  const studentId    = document.getElementById('studentId')?.value || null;
  const grade        = document.getElementById('gradeLevel').value;
  const section      = document.getElementById('sectionName').value;
  let concernType  = document.getElementById('concernType').value;
  if (concernType === 'other') {
    const otherVal = document.getElementById('otherConcern').value.trim();
    if (!otherVal) { showMsg('refMsg', 'Please specify your other concern.'); return; }
    concernType = 'Other: ' + otherVal;
  }
  const urgency      = document.getElementById('urgency').value;
  const observations = document.getElementById('observations').value.trim();

  if (!studentName)  { showMsg('refMsg','Please enter the student name.'); return; }
  if (studentName.length < 3) { showMsg('refMsg','Student name must be at least 3 characters.'); document.getElementById('studentName').focus(); return; }
  if (!grade)        { showMsg('refMsg','Please select a grade.'); return; }
  if (!section)      { showMsg('refMsg','Please select a section.'); return; }
  if (!concernType)  { showMsg('refMsg','Please select a concern type.'); return; }
  if (!observations) { showMsg('refMsg','Please describe your observations.'); return; }

  // Quality check: 30 chars min, 400 words max, spam / nonexistent wordings check
  const quality = validateReferralSpam(observations);
  if (!quality.valid) {
    showMsg('refMsg', quality.message);
    document.getElementById('observations').focus();
    return;
  }

  const gradeSection = 'Grade ' + grade + ' - ' + section;

  const btn = document.getElementById('submitBtn');
  setLoading(btn, true); hideEl('refMsg');

  try {
    const refApiUrl = typeof gnhsApi === 'function'
      ? gnhsApi('submit_referral.php')
      : '../api/submit_referral.php';
    const res = await apiPost(refApiUrl, {
      student_id: studentId,
      student_name: studentName, grade_section: gradeSection,
      concern_type: concernType, urgency, observations
    });
    if (res.success) {
      clearRefDraft(false);
      document.getElementById('successRefNum').textContent = res.ref_number;
      document.getElementById('successModal').classList.remove('hidden');
    } else {
      showMsg('refMsg', res.message || 'Submission failed. Please try again.');
      setLoading(btn, false);
    }
  } catch(e) {
    showMsg('refMsg', 'Connection error. Please ensure the server is running.');
    setLoading(btn, false);
  }
}

function resetForm() {
  document.getElementById('successModal').classList.add('hidden');
  document.getElementById('studentId').value = '';
  document.getElementById('studentName').value = '';
  document.getElementById('gradeLevel').value  = '';
  document.getElementById('sectionName').innerHTML = '<option value="">Select Grade First</option>';
  document.getElementById('concernType').value = '';
  document.getElementById('urgency').value     = 'moderate';
  document.getElementById('observations').value = '';
  document.getElementById('charCount').textContent = '0';
}

// Auto-fill from URL params (e.g. from Advisory Concern summary modal)
window.addEventListener('DOMContentLoaded', () => {
  const p = new URLSearchParams(window.location.search);
  const name = p.get('student_name');
  const grade = p.get('grade');
  const section = p.get('section');
  const concern = p.get('concern_type');
  if (name) {
    const nameEl = document.getElementById('studentName');
    if (nameEl) nameEl.value = name;
  }
  if (grade) {
    const gEl = document.getElementById('gradeLevel');
    if (gEl) {
      gEl.value = grade;
      updateSections('sectionName');
      if (section) {
        const sEl = document.getElementById('sectionName');
        if (sEl) sEl.value = section;
      }
    }
  }
  if (concern) {
    const cEl = document.getElementById('concernType');
    if (cEl) {
      // Map possible concern types
      const opt = cEl.querySelector('option[value="' + concern + '"]');
      if (opt) {
        cEl.value = concern;
      } else if (concern.includes('peer')) {
        cEl.value = 'behavioral';
      }
    }
  }
  restoreRefDraft();
  ['studentName','gradeLevel','sectionName','concernType','otherConcern','urgency','observations'].forEach(id => {
    const el = document.getElementById(id);
    if (el) {
      el.addEventListener('input', saveRefDraft);
      el.addEventListener('change', saveRefDraft);
    }
  });
});

const REF_DRAFT_KEY = 'gnhs_referral_draft_{$teacherUid}';
function saveRefDraft() {
  try {
    const d = {
      studentId: document.getElementById('studentId')?.value || '',
      studentName: document.getElementById('studentName')?.value || '',
      gradeLevel: document.getElementById('gradeLevel')?.value || '',
      sectionName: document.getElementById('sectionName')?.value || '',
      concernType: document.getElementById('concernType')?.value || '',
      otherConcern: document.getElementById('otherConcern')?.value || '',
      urgency: document.getElementById('urgency')?.value || 'moderate',
      observations: document.getElementById('observations')?.value || '',
      savedAt: new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })
    };
    if (!d.studentName && !d.observations && !d.concernType) return;
    localStorage.setItem(REF_DRAFT_KEY, JSON.stringify(d));
    const t = document.getElementById('refDraftText');
    const b = document.getElementById('btnClearRefDraft');
    if (t) t.textContent = 'Draft saved at ' + d.savedAt;
    if (b) b.style.display = 'inline-flex';
  } catch (e) {}
}
function restoreRefDraft() {
  try {
    if (new URLSearchParams(window.location.search).get('student_name')) return;
    const raw = localStorage.getItem(REF_DRAFT_KEY);
    if (!raw) return;
    const d = JSON.parse(raw);
    const setVal = (id, v) => { const el = document.getElementById(id); if (el && v !== undefined) el.value = v; };
    setVal('studentId', d.studentId);
    setVal('studentName', d.studentName);
    setVal('gradeLevel', d.gradeLevel);
    if (d.gradeLevel) {
      updateSections('sectionName');
      setVal('sectionName', d.sectionName);
    }
    setVal('concernType', d.concernType);
    if (d.concernType === 'other' && document.getElementById('otherConcernGroup')) {
      document.getElementById('otherConcernGroup').style.display = 'block';
    }
    setVal('otherConcern', d.otherConcern);
    setVal('urgency', d.urgency || 'moderate');
    setVal('observations', d.observations);
    document.getElementById('observations')?.dispatchEvent(new Event('input'));
    const t = document.getElementById('refDraftText');
    const b = document.getElementById('btnClearRefDraft');
    if (t) t.textContent = 'Draft restored (' + (d.savedAt || 'saved') + ')';
    if (b) b.style.display = 'inline-flex';
  } catch (e) {}
}
function clearRefDraft(resetInputs) {
  try { localStorage.removeItem(REF_DRAFT_KEY); } catch (e) {}
  const t = document.getElementById('refDraftText');
  const b = document.getElementById('btnClearRefDraft');
  if (t) t.textContent = 'Auto-Save Ready';
  if (b) b.style.display = 'none';
  if (resetInputs) {
    resetForm();
    if (typeof showToast === 'function') showToast('Saved referral draft cleared.', 'info');
  }
}
</script>
HTML;

renderLayout($user, 'Submit Referral', 'referral', $content);



