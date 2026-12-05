<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/layout.php';
$user = requireLogin('student');
$todayDate = date('Y-m-d');
$stuUid = (int)($user['id'] ?? 0);

$content = <<<HTML
<div class="form-layout">
  <div>
    <div class="content-card">
      <div class="card-header" style="flex-wrap:wrap;gap:10px">
        <h3 id="lblHeaderTitle"><i class="fas fa-file-medical"></i> Submit a Concern</h3>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
          <span id="draftSaveStatus" style="font-size:11.5px;font-weight:700;color:#15803d;background:#dcfce7;border:1px solid #86efac;padding:4px 10px;border-radius:999px;display:inline-flex;align-items:center;gap:5px">
            <i class="fas fa-cloud-check"></i> <span id="draftStatusText">Auto-Save Ready</span>
          </span>
          <button type="button" id="btnClearDraft" onclick="clearConcernDraft(true)" class="btn-sm-outline" style="display:none;font-size:11.5px;padding:4px 10px" title="Discard saved draft">
            <i class="fas fa-eraser"></i> <span id="lblClearDraftText">Clear Draft</span>
          </button>
          <div style="display:inline-flex;border:1px solid var(--border);border-radius:8px;overflow:hidden;background:var(--bg2)" role="group" aria-label="Language toggle">
            <button type="button" id="langBtnEn" onclick="setSubmitLanguage('en')" style="border:none;padding:5px 10px;font-size:11.5px;font-weight:800;cursor:pointer;background:var(--maroon);color:#fff">EN</button>
            <button type="button" id="langBtnTl" onclick="setSubmitLanguage('tl')" style="border:none;padding:5px 10px;font-size:11.5px;font-weight:800;cursor:pointer;background:transparent;color:var(--text-2)">Tagalog</button>
          </div>
        </div>
      </div>
      <div id="submitMsg" style="display:none"></div>

      <!-- Report Scope / Target: Personal vs For Other Student -->
      <div class="form-group" style="background:var(--bg2);padding:14px 16px;border-radius:10px;border:1px solid var(--border);margin-bottom:18px">
        <label style="font-weight:700;font-size:13px;color:var(--text);margin-bottom:8px;display:block">
          <i class="fas fa-user-check" style="color:var(--maroon);margin-right:6px"></i> <span id="lblWhoFor">Who are you submitting this concern for?</span> <span class="req">*</span>
        </label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          <label class="report-scope-card" id="scopeCardSelf" style="cursor:pointer;display:flex;align-items:flex-start;gap:10px;padding:12px;border-radius:8px;border:1.5px solid var(--maroon);background:var(--card-bg,#fff);transition:.2s">
            <input type="radio" name="reportScope" value="self" checked onchange="toggleReportScope('self')" style="margin-top:3px;accent-color:var(--maroon)"/>
            <div>
              <strong id="lblScopeSelfTitle" style="display:block;font-size:13px;color:var(--maroon)"><i class="fas fa-user"></i> Personal Concern</strong>
              <span id="lblScopeSelfDesc" style="font-size:11.5px;color:var(--text-2);line-height:1.3;display:block">I am directly affected by this issue.</span>
            </div>
          </label>
          <label class="report-scope-card" id="scopeCardOther" style="cursor:pointer;display:flex;align-items:flex-start;gap:10px;padding:12px;border-radius:8px;border:1.5px solid var(--border);background:var(--bg);transition:.2s">
            <input type="radio" name="reportScope" value="other" onchange="toggleReportScope('other')" style="margin-top:3px;accent-color:var(--maroon)"/>
            <div>
              <strong id="lblScopeOtherTitle" style="display:block;font-size:13px;color:var(--text)"><i class="fas fa-hand-holding-heart"></i> Another Student</strong>
              <span id="lblScopeOtherDesc" style="font-size:11.5px;color:var(--text-2);line-height:1.3;display:block">I am reporting for someone who needs help.</span>
            </div>
          </label>
        </div>
      </div>

      <!-- Other Student Information Fields (Revealed if 'other' is selected) -->
      <div id="otherStudentSection" style="display:none;background:#fdf2f8;border:1.5px solid #fbcfe8;border-radius:10px;padding:16px;margin-bottom:18px">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px">
          <i class="fas fa-user-shield" style="color:#db2777;font-size:16px"></i>
          <div>
            <strong id="lblOtherBoxTitle" style="color:#9d174d;font-size:13.5px;display:block">Student Needing Support (Affected Student)</strong>
            <span id="lblOtherBoxDesc" style="font-size:12px;color:#be185d">Provide details of the student you are reporting for so counselors can reach out properly.</span>
          </div>
        </div>

        <div class="form-group" style="margin-bottom:12px">
          <label style="color:#9d174d"><span id="lblAffectedName">Affected Student's Full Name</span> <span class="req">*</span></label>
          <div class="input-wrap">
            <i class="fas fa-user" style="color:#db2777"></i>
            <input type="text" id="reportedStudentName" placeholder="Full name of the student who is affected" style="background:#fff"/>
          </div>
        </div>

        <div class="form-group" style="margin-bottom:0">
          <label style="color:#9d174d"><span id="lblAffectedGrade">Affected Student's Grade &amp; Section</span> <span class="opt-tag" id="lblIfKnown">(If known)</span></label>
          <div class="input-wrap">
            <i class="fas fa-graduation-cap" style="color:#db2777"></i>
            <input type="text" id="reportedStudentGrade" placeholder="e.g. Grade 10 - Rizal (Optional)" style="background:#fff"/>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label><span id="lblConcernType">Type of Concern</span> <span class="req">*</span></label>
        <div class="select-wrap"><i class="fas fa-tag"></i>
          <select id="concernType" onchange="onConcernTypeChange(this.value)">
            <option value="">Select Concern Type</option>
            <option value="bullying">Bullying</option>
            <option value="academic_stress">Academic Stress</option>
            <option value="emotional">Emotional / Mental Health</option>
            <option value="family">Family Issues</option>
            <option value="peer_conflict">Peer Conflict</option>
            <option value="behavioral">Behavioral</option>
            <option value="other">Other</option>
          </select>
        </div>
      </div>

      <div class="form-group" id="otherConcernGroup" style="display:none">
        <label><span id="lblOtherSpecify">Please Specify</span> <span class="req">*</span></label>
        <div class="input-wrap"><i class="fas fa-edit"></i><input type="text" id="otherConcern" placeholder="Specify your concern type"/></div>
      </div>

      <!-- Adviser / Teacher Concern Protection Section -->
      <div class="form-group" style="background:var(--bg2);padding:14px 16px;border-radius:10px;border:1px solid var(--border);margin-bottom:18px">
        <label style="font-weight:700;font-size:13px;color:var(--text);display:flex;align-items:center;gap:10px;cursor:pointer;margin:0">
          <input type="checkbox" id="chkTeacherConcern" onchange="toggleTeacherConcern(this.checked)" style="accent-color:var(--maroon);width:16px;height:16px;cursor:pointer"/>
          <span><i class="fas fa-user-shield" style="color:var(--maroon)"></i> <span id="lblTeacherChk">This concern involves my Class Adviser or a Subject Teacher</span></span>
        </label>
        <div id="teacherConcernWrap" style="display:none;margin-top:10px;padding-top:10px;border-top:1px dashed var(--border)">
          <div id="lblTeacherNotice" style="background:#fff1f2;border:1px solid #fecdd3;border-radius:8px;padding:8px 12px;margin-bottom:10px;font-size:12px;color:#9f1239">
            <i class="fas fa-lock"></i> <strong>Adviser Confidentiality Protection:</strong> Your class adviser will be strictly restricted from seeing this concern in their advisory portal. Only authorized Guidance Counselors will have access.
          </div>
          <div class="input-wrap">
            <i class="fas fa-chalkboard-teacher" style="color:var(--maroon)"></i>
            <input type="text" id="reportedTeacherName" placeholder="Name of Teacher / Adviser involved (Optional)"/>
          </div>
        </div>
      </div>

      <!-- Bullying Guidance Tip -->
      <div id="bullyingTip" class="evidence-tip-banner" style="display:none">
        <div class="etb-icon"><i class="fas fa-shield-alt"></i></div>
        <div class="etb-body">
          <strong id="lblBullyingTipTitle">Notice for Bullying / Harassment Reports</strong>
          <p id="lblBullyingTipBody">If you have any evidence such as photos, screenshots of chat messages, or video clips, or if there were witnesses who saw what happened, you may provide them below. Both are <em>completely optional</em> — you do not have to provide any files or witnesses if you do not have them.</p>
        </div>
      </div>

      <div class="form-group">
        <label><span id="lblSubject">Subject / Title</span> <span class="req">*</span></label>
        <div class="input-wrap"><i class="fas fa-heading"></i><input type="text" id="subject" placeholder="Brief title of your concern"/></div>
      </div>

      <div class="form-group">
        <label><span id="lblIncidentDate">Incident Date</span> <span class="opt-tag" id="lblIncidentHint">(Cannot be future date)</span></label>
        <div class="input-wrap"><i class="fas fa-calendar"></i><input type="date" id="incidentDate" max="$todayDate"/></div>
      </div>

      <div class="form-group">
        <label><span id="lblDescTitle">Describe Your Concern</span> <span class="req">*</span></label>
        <textarea id="description" rows="6" maxlength="4000" placeholder="Please describe your concern in detail (minimum 100 characters, max 400 words). Everything you share is confidential."></textarea>
        <div class="word-count-bar" style="display:flex;justify-content:space-between;align-items:center;font-size:12.5px;margin-top:7px;padding:4px 2px;position:static">
          <span id="wordCountNotice" style="color:var(--text-3)"><i class="fas fa-info-circle"></i> Minimum 100 characters required (<span id="charCountLive">0</span> / 100 chars)</span>
          <span id="wordCountBadge" style="font-weight:700;color:var(--text-2)"><span id="wordCount">0</span> / 400 words</span>
        </div>
      </div>

      <!-- Optional Witnesses Field -->
      <div class="form-group">
        <label style="display:flex;align-items:center;justify-content:space-between">
          <span><i class="fas fa-users" style="color:var(--maroon);margin-right:6px"></i> <span id="lblWitnessTitle">Witnesses</span> <span class="opt-tag" id="lblWitnessOpt">(Optional)</span></span>
          <span id="witnessCountBadge" style="font-size:12px;font-weight:700;color:var(--text-3)"><span id="witnessCharCount">0</span> / 100 <span id="lblWitCharUnit">characters</span></span>
        </label>
        <div class="input-wrap"><i class="fas fa-user-friends"></i><input type="text" id="witnesses" maxlength="100" placeholder="Full name of witness (e.g., Juan Dela Cruz) — Max 100 characters" oninput="updateWitnessCount(this)"/></div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-top:4px">
          <span class="field-hint" id="lblWitnessHint" style="margin:0">Leave blank if no one else was present or if you do not wish to specify.</span>
          <span id="witnessWordBadge" style="font-size:11px;color:var(--text-3);white-space:nowrap"><span id="witnessWordCount">0</span> / 15 <span id="lblWitWordUnit">words</span></span>
        </div>
      </div>

      <!-- Optional Pictures & Videos Upload -->
      <div class="form-group">
        <label style="display:flex;align-items:center;justify-content:space-between">
          <span><i class="fas fa-photo-film" style="color:var(--maroon);margin-right:6px"></i> <span id="lblEvidenceTitle">Photos &amp; Videos Evidence</span> <span class="opt-tag" id="lblEvidenceOpt">(Optional)</span></span>
          <span id="lblMaxPerFile" style="font-size:12px;font-weight:500;color:var(--text-3)">Max 100MB per file</span>
        </label>

        <input type="file" id="evidenceFiles" name="evidence[]" accept="image/*,video/*,.jpg,.jpeg,.png,.webp,.gif,.heic,.heif,.mp4,.mov,.webm,.mkv,.avi,.3gp,.m4v" multiple style="display:none" onchange="handleFileSelect(this.files)"/>
        <label for="evidenceFiles" class="evidence-dropzone" id="evidenceDropzone" style="display:block;cursor:pointer">
          <div class="ed-icon"><i class="fas fa-cloud-arrow-up"></i></div>
          <div class="ed-main" id="lblDropzoneMain"><strong>Choose files</strong>, drag &amp; drop, or <strong>paste (Ctrl+V)</strong> photos / videos here</div>
          <div class="ed-sub" id="lblDropzoneSub">Supports JPG, PNG, WEBP, GIF, MP4, MOV, WEBM, MKV, HEIC (Max 100MB per file)</div>
          <div style="margin-top:10px">
            <span class="btn-sm-primary" id="lblBrowseFilesBtn" style="display:inline-flex;align-items:center;gap:6px"><i class="fas fa-folder-open"></i> Browse Files</span>
          </div>
          <div id="dropzoneCountBadge" style="display:none;margin-top:12px;">
            <span style="display:inline-flex;align-items:center;gap:6px;background:var(--maroon-pale);color:var(--maroon);font-weight:700;font-size:13px;padding:5px 14px;border-radius:20px;border:1px solid var(--maroon-tint)">
              <i class="fas fa-paperclip"></i> <span id="dropzoneCountText">0 file(s) attached</span>
            </span>
          </div>
        </label>

        <!-- Preview Grid -->
        <div id="evidencePreviewGrid" class="evidence-previews-grid" style="display:none"></div>
      </div>

      <div class="form-group">
        <label id="lblPriority">Priority Level</label>
        <div class="prio-group">
          <div class="prio-opt low-opt" id="prioOptLow" onclick="selectPrio(this,'low')"><i class="fas fa-circle"></i> <span id="lblPrioLow">Low</span></div>
          <div class="prio-opt med-opt selected" id="prioOptMed" onclick="selectPrio(this,'medium')"><i class="fas fa-circle"></i> <span id="lblPrioMed">Medium</span></div>
          <div class="prio-opt high-opt" id="prioOptHigh" onclick="selectPrio(this,'high')"><i class="fas fa-circle"></i> <span id="lblPrioHigh">High</span></div>
        </div>
      </div>

      <div class="form-group">
        <label id="lblContactMethod">Preferred Contact Method</label>
        <div class="select-wrap"><i class="fas fa-comments"></i>
          <select id="preferredContact">
            <option value="in_person">In Person</option>
            <option value="online">Online</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="checkbox-label" style="font-size:14px">
          <input type="checkbox" id="isAnonymous"> <span id="lblAnonOpt">Submit anonymously (your name will not be attached)</span>
        </label>
      </div>

      <div class="form-actions">
        <button class="btn-secondary" id="btnCancelForm" onclick="history.back()">Cancel</button>
        <button class="btn-primary" id="submitBtn" onclick="submitConcern()"><i class="fas fa-paper-plane"></i> <span id="lblSubmitBtnText">Submit Concern</span> <span id="submitBtnEvidenceCount" style="display:none;font-size:12px;opacity:0.9;margin-left:4px"></span></button>
      </div>
    </div>
  </div>

  <div class="form-sidebar">
    <div class="content-card info-card">
      <h4 id="lblSideConfTitle"><i class="fas fa-shield-heart" style="color:var(--maroon)"></i> Confidentiality</h4>
      <p id="lblSideConfDesc">Everything you share here, including photos, videos, and witness notes, is strictly confidential and accessible only to guidance counselors.</p>
    </div>
    <div class="content-card info-card urgent-card">
      <h4 id="lblSideDangerTitle"><i class="fas fa-exclamation-triangle"></i> In Immediate Danger?</h4>
      <p id="lblSideDangerDesc">If you or someone else is in immediate danger, please seek help right away.</p>
      <div class="urgent-contact" id="lblSideDangerAction"><i class="fas fa-phone"></i> Contact a teacher immediately</div>
    </div>
    <div class="content-card info-card">
      <h4 id="lblSideNextTitle"><i class="fas fa-question-circle" style="color:var(--maroon)"></i> What Happens Next?</h4>
      <p id="lblSideNextDesc">A counselor will review your concern and respond within 1-3 school days. You'll receive a notification when there's an update.</p>
    </div>
  </div>
</div>

<!-- Success Modal -->
<div class="modal-overlay hidden" id="successModal">
  <div class="modal-box success-modal" style="max-width:500px">
    <div class="success-icon"><i class="fas fa-check-circle"></i></div>
    <h2 class="modal-title">Concern Submitted!</h2>
    <p style="color:var(--text-2);margin-bottom:16px">Your concern has been submitted and a guidance counselor will review it shortly.</p>
    <div class="success-info">
      <div class="si-row"><label>Case Number</label><strong id="successCaseNum" style="color:var(--maroon)">—</strong></div>
      <div class="si-row"><label>Status</label><span class="status-badge status-pending">Pending</span></div>
      <div class="si-row" id="siEvidenceRow" style="display:none"><label>Attachments</label><span id="siEvidenceCount" style="font-size:13px;font-weight:700;color:var(--blue)">0 file(s)</span></div>
      <div class="si-row" id="siWitnessRow" style="display:none"><label>Witnesses</label><span style="font-size:13px;font-weight:700;color:var(--text-2)">Provided</span></div>
    </div>

    <!-- Attached Media Preview inside Confirmation Modal -->
    <div id="siEvidenceGallery" style="display:none;margin-top:14px;background:var(--bg2);padding:14px;border-radius:10px;border:1px solid var(--border);text-align:left">
      <div style="font-size:12px;font-weight:800;color:var(--text-2);margin-bottom:8px;text-transform:uppercase;letter-spacing:0.5px">
        <i class="fas fa-photo-film" style="color:var(--maroon)"></i> Attached Media (<span id="siEvidencePreviewCount">0</span>)
      </div>
      <div id="siEvidenceThumbs" style="display:grid;grid-template-columns:repeat(auto-fill, minmax(80px, 1fr));gap:8px"></div>
    </div>

    <div style="display:flex;gap:10px;margin-top:18px">
      <button class="btn-secondary" style="flex:1" onclick="window.location.href='student-cases.php'">My Cases</button>
      <button class="btn-primary" style="flex:1;justify-content:center" id="successViewCaseBtn" onclick="window.location.href='student-cases.php'"><i class="fas fa-eye"></i> View Case Now</button>
    </div>
  </div>
</div>

<script>
let uploadedFiles = [];
window.uploadedFiles = uploadedFiles;

function onConcernTypeChange(val) {
  document.getElementById('otherConcernGroup').style.display = (val === 'other') ? 'block' : 'none';
  const bullyingTip = document.getElementById('bullyingTip');
  if (bullyingTip) {
    bullyingTip.style.display = (val === 'bullying') ? 'flex' : 'none';
  }
}

document.getElementById('description')?.addEventListener('input', function(){
  const val = this.value;
  const charCount = val.trim().length;
  const words = val.trim().split(/\s+/).filter(w => w.length > 0);
  const wordCount = words.length;
  
  const charLiveEl = document.getElementById('charCountLive');
  const wordEl = document.getElementById('wordCount');
  const noticeEl = document.getElementById('wordCountNotice');
  const badgeEl = document.getElementById('wordCountBadge');
  
  if (charLiveEl) charLiveEl.textContent = charCount;
  if (wordEl) wordEl.textContent = wordCount;
  
  if (noticeEl) {
    if (charCount < 100) {
      noticeEl.style.color = '#dc2626';
      noticeEl.innerHTML = '<i class="fas fa-exclamation-circle"></i> Minimum 100 characters required (' + charCount + ' / 100 chars)';
    } else if (wordCount > 400) {
      noticeEl.style.color = '#dc2626';
      noticeEl.innerHTML = '<i class="fas fa-exclamation-circle"></i> Word limit exceeded (' + wordCount + ' / 400 words)';
    } else {
      noticeEl.style.color = '#16a34a';
      noticeEl.innerHTML = '<i class="fas fa-check-circle"></i> Length requirement met (' + charCount + ' chars · ' + wordCount + ' words)';
    }
  }
  
  if (badgeEl) {
    if (wordCount > 400 || charCount < 100) {
      badgeEl.style.color = '#dc2626';
    } else {
      badgeEl.style.color = '#16a34a';
    }
  }
});

function updateWitnessCount(el) {
  const val = el ? el.value || '' : '';
  const chars = val.length;
  const words = val.trim() ? val.trim().split(/\s+/).filter(w => w.length > 0).length : 0;
  const charEl = document.getElementById('witnessCharCount');
  const wordEl = document.getElementById('witnessWordCount');
  const badgeEl = document.getElementById('witnessCountBadge');
  if (charEl) charEl.textContent = chars;
  if (wordEl) wordEl.textContent = words;
  if (badgeEl) {
    if (chars > 100 || words > 15) {
      badgeEl.style.color = '#dc2626';
    } else {
      badgeEl.style.color = 'var(--text-3)';
    }
  }
}

function validateConcernSpam(text) {
  const clean = (text || '').trim();
  const words = clean.split(/\\s+/).filter(w => w.length > 0);
  if (clean.length < 100) {
    return { valid: false, message: 'Description must be at least 100 characters long to provide sufficient detail (currently ' + clean.length + ' characters). Please describe your concern in more detail.' };
  }
  if (words.length > 400) {
    return { valid: false, message: 'Description exceeds the 400-word ceiling (currently ' + words.length + ' words). Please shorten your description.' };
  }
  // Reject Lorem Ipsum & boilerplate placeholder text
  if (/\\b(lorem\\s+ipsum|dolor\\s+sit\\s+amet|consectetur\\s+adipiscing|eiusmod\\s+tempor|incididunt\\s+ut\\s+labore|et\\s+dolore\\s+magna|quis\\s+nostrud\\s+exercitation|ullamco\\s+laboris|duis\\s+aute\\s+irure|excepteur\\s+sint\\s+occaecat|the\\s+quick\\s+brown\\s+fox)\\b/i.test(clean)) {
    return { valid: false, message: 'Submission rejected: Placeholder text (such as Lorem Ipsum) is not accepted. Please write your genuine concern.' };
  }
  // Reject excessive symbols / non-text characters
  const nonWs = clean.replace(/\\s+/g, '');
  if (nonWs.length >= 10) {
    const alnum = clean.replace(/[^a-zA-Z0-9]/g, '');
    if ((alnum.length / nonWs.length) < 0.55) {
      return { valid: false, message: 'Submission rejected: Description contains excessive symbols or non-text characters.' };
    }
  }
  // Repeated characters 5+ consecutively
  if (/(.)\\1{4,}/u.test(clean)) {
    return { valid: false, message: 'Submission rejected: Description contains repeated characters or symbols. Please write a meaningful description of your concern.' };
  }
  // Repeating patterns (e.g. asdfasdfasdf)
  if (/(.{2,8})\\1{3,}/i.test(clean)) {
    return { valid: false, message: 'Submission rejected: Description contains repeated patterns or spam. Please write a clear description in normal words.' };
  }
  // Consecutive triple identical words (e.g. 'spam spam spam', 'poop poop poop')
  if (/\\b([a-zA-Z0-9]{2,})\\s+\\1\\s+\\1\\b/i.test(clean)) {
    return { valid: false, message: 'Submission rejected: Description contains repeatedly pasted spam words. Please write a genuine concern.' };
  }
  // Spam / placeholder / filler words lexicon
  const spamLexicon = new Set(['lorem','ipsum','dolor','amet','consectetur','adipiscing','elit','eiusmod','tempor','incididunt','labore','dolore','magna','aliqua','enim','minim','veniam','quis','nostrud','exercitation','ullamco','laboris','nisi','aliquip','commodo','consequat','irure','reprehenderit','voluptate','velit','esse','cillum','fugiat','nulla','pariatur','excepteur','occaecat','cupidatat','proident','culpa','deserunt','mollit','poop','poops','poopoo','peepee','fart','farts','crap','blah','blabla','bleh','spam','spams','spamming','asdf','qwer','zxcv','hjkl','foo','bar','baz','qux','placeholder','dummy','skibidi','gyatt']);
  let junkHits = 0;
  for (const w of words) {
    const tok = w.replace(/[^a-zA-Z]/g, '').toLowerCase();
    if (tok && spamLexicon.has(tok)) junkHits++;
  }
  if (junkHits >= 3 || (words.length > 0 && (junkHits / words.length) >= 0.30 && junkHits >= 2)) {
    return { valid: false, message: 'Submission rejected: Description contains placeholder, nonsense, or spam wording. Please write a genuine description.' };
  }
  // Vowel ratio
  const letters = clean.replace(/[^a-zA-Z]/g, '');
  if (letters.length >= 16) {
    const vowels = (letters.match(/[aeiouAEIOU]/g) || []).length;
    const ratio = vowels / letters.length;
    if (ratio < 0.15) {
      return { valid: false, message: 'Submission rejected: Description contains random letters or keyboard mash. Please write meaningful sentences.' };
    }
    if (ratio > 0.85) {
      return { valid: false, message: 'Submission rejected: Description contains abnormal character patterns. Please describe your concern clearly.' };
    }
  }
  // Repeated words
  if (words.length >= 6) {
    const unique = new Set(words.map(w => w.toLowerCase()));
    if (unique.size / words.length < 0.40) {
      return { valid: false, message: 'Submission rejected: Description contains excessively repeated words. Please write a detailed concern description.' };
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
    return { valid: false, message: 'Submission rejected: Description contains random letters, gibberish, or meaningless keyboard mash. Please write a valid concern.' };
  }
  if (checkedWords >= 2 && checkedWords <= 3 && gibberishWords >= 2) {
    return { valid: false, message: 'Submission rejected: Description contains random letters, gibberish, or meaningless keyboard mash. Please write a valid concern.' };
  }
  if (checkedWords === 1 && gibberishWords === 1) {
    return { valid: false, message: 'Submission rejected: Description contains gibberish or meaningless text. Please write a valid concern.' };
  }
  return { valid: true, message: '' };
}

// Max date setup and prevent future dates
const incidentDateEl = document.getElementById('incidentDate');
if (incidentDateEl) {
  const maxToday = '$todayDate';
  incidentDateEl.max = maxToday;
  incidentDateEl.addEventListener('change', function() {
    if (this.value && this.value > maxToday) {
      alert('Incident date cannot be in the future. Please select today (' + maxToday + ') or an earlier date.');
      this.value = maxToday;
    }
  });
}

// Dropzone Drag & Drop
const dropzone = document.getElementById('evidenceDropzone');
if (dropzone) {
  ['dragenter', 'dragover'].forEach(eventName => {
    dropzone.addEventListener(eventName, (e) => {
      e.preventDefault(); e.stopPropagation();
      dropzone.classList.add('drag-active');
    }, false);
  });
  ['dragleave', 'drop'].forEach(eventName => {
    dropzone.addEventListener(eventName, (e) => {
      e.preventDefault(); e.stopPropagation();
      dropzone.classList.remove('drag-active');
    }, false);
  });
  dropzone.addEventListener('drop', (e) => {
    const dt = e.dataTransfer;
    if (dt && dt.files && dt.files.length) {
      handleFileSelect(dt.files);
    }
  }, false);
}

// Drag & drop directly onto description textarea
const descArea = document.getElementById('description');
if (descArea) {
  descArea.addEventListener('dragover', (e) => { e.preventDefault(); e.stopPropagation(); });
  descArea.addEventListener('drop', (e) => {
    e.preventDefault(); e.stopPropagation();
    if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
      handleFileSelect(e.dataTransfer.files);
    }
  });
}

// Global Clipboard Paste (Ctrl+V for Snipping Tool / copied screenshots / images)
document.addEventListener('paste', function(e) {
  const items = (e.clipboardData || window.clipboardData)?.items;
  if (!items) return;
  const pastedFiles = [];
  for (let i = 0; i < items.length; i++) {
    const item = items[i];
    if (item.kind === 'file' || (item.type && (item.type.startsWith('image/') || item.type.startsWith('video/')))) {
      const blob = item.getAsFile();
      if (blob) {
        const ext = (blob.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
        const filename = 'pasted_evidence_' + Date.now() + '_' + (i + 1) + '.' + ext;
        const file = new File([blob], filename, { type: blob.type || 'image/png' });
        pastedFiles.push(file);
      }
    }
  }
  if (pastedFiles.length > 0) {
    handleFileSelect(pastedFiles);
    const dz = document.getElementById('evidenceDropzone');
    if (dz) {
      dz.classList.add('drag-active');
      setTimeout(() => dz.classList.remove('drag-active'), 800);
    }
  }
});

function updateFileCountBadge() {
  const badgeWrap = document.getElementById('dropzoneCountBadge');
  const countText = document.getElementById('dropzoneCountText');
  const submitCount = document.getElementById('submitBtnEvidenceCount');
  if (!badgeWrap || !countText) return;
  if (uploadedFiles.length > 0) {
    badgeWrap.style.display = 'block';
    countText.textContent = uploadedFiles.length + ' file' + (uploadedFiles.length > 1 ? 's' : '') + ' attached';
    if (submitCount) {
      submitCount.style.display = 'inline-flex';
      submitCount.textContent = '(' + uploadedFiles.length + ' attached)';
    }
  } else {
    badgeWrap.style.display = 'none';
    if (submitCount) {
      submitCount.style.display = 'none';
      submitCount.textContent = '';
    }
  }
}

function handleFileSelect(files) {
  if (!files || !files.length) return;
  const maxPerFile = 100 * 1024 * 1024; // 100MB
  const allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'heif', 'jfif', 'mp4', 'webm', 'mov', 'mkv', 'avi', '3gp', 'm4v'];

  for (let i = 0; i < files.length; i++) {
    const file = files[i];
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    const isImage = file.type.startsWith('image/') || ['jpg','jpeg','png','webp','gif','heic','heif','jfif'].includes(ext);
    const isVideo = file.type.startsWith('video/') || ['mp4','webm','mov','mkv','avi','3gp','m4v'].includes(ext);

    if (!isImage && !isVideo && !allowedExts.includes(ext)) {
      alert('Unsupported file format for "' + file.name + '". Supported files: Images (JPG, PNG, WEBP, GIF, HEIC) and Videos (MP4, WEBM, MOV, MKV).');
      continue;
    }
    if (file.size > maxPerFile) {
      alert('File "' + file.name + '" (' + formatBytes(file.size) + ') exceeds the maximum 100MB size limit.');
      continue;
    }
    if (file.size <= 0) {
      alert('File "' + file.name + '" is empty (0 bytes) and cannot be attached.');
      continue;
    }
    // Check if already added
    const exists = uploadedFiles.some(f => f.name === file.name && f.size === file.size);
    if (!exists) {
      uploadedFiles.push(file);
    }
  }
  window.uploadedFiles = uploadedFiles;
  const inputEl = document.getElementById('evidenceFiles');
  if (inputEl) inputEl.value = '';

  renderEvidencePreviews();
  updateFileCountBadge();
}

function removeEvidenceFile(index) {
  uploadedFiles.splice(index, 1);
  window.uploadedFiles = uploadedFiles;
  const inputEl = document.getElementById('evidenceFiles');
  if (inputEl) inputEl.value = '';
  renderEvidencePreviews();
  updateFileCountBadge();
}

function formatBytes(bytes) {
  if (bytes === 0) return '0 B';
  const k = 1024, dm = 1;
  const sizes = ['B', 'KB', 'MB', 'GB'];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
}

function escapeHtml(str) {
  if (!str) return '';
  return String(str).replace(/[&<>"']/g, function(m) {
    return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
  });
}

function toggleTeacherConcern(checked) {
  const wrap = document.getElementById('teacherConcernWrap');
  if (wrap) wrap.style.display = checked ? 'block' : 'none';
}

function resolveEvidenceUrl(path) {
  if (!path) return '';
  if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('data:') || path.startsWith('blob:')) {
    return path;
  }
  const loc = window.location.pathname;
  let basePrefix = '/gnhs-guidance';
  if (loc.startsWith('/gnhs-guidance/gnhs-guidance/')) {
    basePrefix = '/gnhs-guidance/gnhs-guidance';
  }
  if (path.startsWith('/gnhs-guidance/uploads/')) {
    return basePrefix + path.substring('/gnhs-guidance'.length);
  }
  if (path.startsWith('uploads/')) {
    return basePrefix + '/' + path;
  }
  if (!path.startsWith('/')) {
    return basePrefix + '/' + path;
  }
  return path;
}

function renderEvidencePreviews() {
  const container = document.getElementById('evidencePreviewGrid');
  if (!uploadedFiles.length) {
    container.style.display = 'none';
    container.innerHTML = '';
    return;
  }
  container.style.display = 'grid';
  container.innerHTML = uploadedFiles.map((file, idx) => {
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    const videoExts = ['mp4', 'mov', 'webm', 'mkv', 'avi', '3gp', 'ogg', 'm4v'];
    const isVideo = (file.type && file.type.startsWith('video/')) || videoExts.includes(ext);
    
    let thumbHtml;
    const previewUrl = URL.createObjectURL(file);
    if (isVideo) {
      thumbHtml = '<video src="' + previewUrl + '" muted preload="metadata" style="width:100%;height:100%;object-fit:cover;pointer-events:none"></video>'
                + '<div class="epc-video-badge"><i class="fas fa-play"></i></div>';
    } else {
      thumbHtml = '<img src="' + previewUrl + '" alt="' + escapeHtml(file.name) + '"/>';
    }
    const tagHtml = isVideo ? '<span class="epc-tag video">Video</span>' : '<span class="epc-tag image">Photo</span>';

    return '<div class="evidence-preview-card">'
      + '<div class="epc-thumb">' + thumbHtml + '</div>'
      + '<div class="epc-info">'
      + '  <div class="epc-name" title="' + escapeHtml(file.name) + '">' + escapeHtml(file.name) + '</div>'
      + '  <div class="epc-meta">' + tagHtml + ' ' + formatBytes(file.size) + '</div>'
      + '</div>'
      + '<button type="button" class="epc-remove" onclick="removeEvidenceFile(' + idx + ')" title="Remove file">&times;</button>'
      + '</div>';
  }).join('');
}

function toggleReportScope(val) {
  const isOther = (val === 'other');
  const otherSection = document.getElementById('otherStudentSection');
  if (otherSection) otherSection.style.display = isOther ? 'block' : 'none';
  const cardSelf = document.getElementById('scopeCardSelf');
  const cardOther = document.getElementById('scopeCardOther');
  if (cardSelf && cardOther) {
    if (isOther) {
      cardOther.style.borderColor = 'var(--maroon)';
      cardOther.style.background = '#fff';
      cardOther.querySelector('strong').style.color = 'var(--maroon)';
      cardSelf.style.borderColor = 'var(--border)';
      cardSelf.style.background = 'var(--bg)';
      cardSelf.querySelector('strong').style.color = 'var(--text)';
    } else {
      cardSelf.style.borderColor = 'var(--maroon)';
      cardSelf.style.background = '#fff';
      cardSelf.querySelector('strong').style.color = 'var(--maroon)';
      cardOther.style.borderColor = 'var(--border)';
      cardOther.style.background = 'var(--bg)';
      cardOther.querySelector('strong').style.color = 'var(--text)';
    }
  }
}

async function submitConcern() {
  const reportScope = document.querySelector('input[name="reportScope"]:checked')?.value || 'self';
  const isPeerReport = (reportScope === 'other');
  let reportedStudentName = '';
  let reportedStudentGrade = '';
  if (isPeerReport) {
    reportedStudentName = document.getElementById('reportedStudentName').value.trim();
    reportedStudentGrade = document.getElementById('reportedStudentGrade')?.value.trim() || '';
    if (!reportedStudentName) {
      showMsg('submitMsg', 'Please provide the full name of the student you are reporting for.');
      document.getElementById('reportedStudentName').focus();
      return;
    }
  }

  let concernType = document.getElementById('concernType').value;
  if (concernType === 'other') {
    const otherVal = document.getElementById('otherConcern').value.trim();
    if (!otherVal) { showMsg('submitMsg', 'Please specify your other concern.'); return; }
    concernType = 'Other: ' + otherVal;
  }
  const subject     = document.getElementById('subject').value.trim();
  const description = document.getElementById('description').value.trim();
  const priority    = document.querySelector('.prio-opt.selected')?.classList.contains('high-opt') ? 'high' :
                      document.querySelector('.prio-opt.selected')?.classList.contains('low-opt')  ? 'low' : 'medium';
  const isAnonymous = document.getElementById('isAnonymous').checked;
  const incidentDate= document.getElementById('incidentDate').value;
  const preferredContact = document.getElementById('preferredContact').value;
  const witnesses   = document.getElementById('witnesses')?.value.trim() || '';

  if (!concernType || !subject || !description) {
    showMsg('submitMsg', 'Please fill in all required fields.'); return;
  }

  if (subject.length < 4) {
    showMsg('submitMsg', 'Subject title must be at least 4 characters long.');
    document.getElementById('subject').focus();
    return;
  }
  const subLow = subject.toLowerCase();
  if (/\\b(lorem|ipsum|poop|spam|asdf|qwer|zxcv|dummy|placeholder)\\b/i.test(subLow) || /(.)\\1{4,}/.test(subLow)) {
    showMsg('submitMsg', 'Subject title cannot contain placeholder, spam, or gibberish text.');
    document.getElementById('subject').focus();
    return;
  }

  // Pre-submission validation: 100 chars minimum, 400-word ceiling, spam / gibberish rejection
  const quality = validateConcernSpam(description);
  if (!quality.valid) {
    showMsg('submitMsg', quality.message);
    document.getElementById('description').focus();
    return;
  }

  const todayStr = '$todayDate';
  if (incidentDate && incidentDate > todayStr) {
    showMsg('submitMsg', 'Incident date cannot be in the future. Please select today (' + todayStr + ') or an earlier date.');
    return;
  }

  if (witnesses) {
    if (witnesses.length > 100) {
      showMsg('submitMsg', 'Witnesses field cannot exceed 100 characters. Please provide the full name(s) of the witness(es).');
      document.getElementById('witnesses')?.focus();
      return;
    }
    const witWords = witnesses.trim().split(/\s+/).filter(w => w.length > 0).length;
    if (witWords > 15) {
      showMsg('submitMsg', 'Witnesses field cannot exceed 15 words. Please provide just the full name(s).');
      document.getElementById('witnesses')?.focus();
      return;
    }
  }

  const btn = document.getElementById('submitBtn');
  setLoading(btn, true); hideEl('submitMsg');

  try {
    const formData = new FormData();
    formData.append('concern_type', concernType);
    formData.append('subject', subject);
    formData.append('description', description);
    formData.append('priority', priority);
    formData.append('is_anonymous', isAnonymous ? '1' : '0');
    formData.append('incident_date', incidentDate);
    formData.append('preferred_contact', preferredContact);
    formData.append('is_peer_report', isPeerReport ? '1' : '0');
    if (isPeerReport) {
      formData.append('reported_student_name', reportedStudentName);
      formData.append('reported_student_grade', reportedStudentGrade);
    }
    if (witnesses) {
      formData.append('witnesses', witnesses);
    }

    const isAgainstAdviser = document.getElementById('chkTeacherConcern')?.checked;
    const reportedTeacherName = (document.getElementById('reportedTeacherName')?.value || '').trim();
    if (isAgainstAdviser) {
      formData.append('is_against_adviser', '1');
    }
    if (reportedTeacherName) {
      formData.append('reported_teacher_name', reportedTeacherName);
    }
    
    // Synchronize from input files if any are still pending
    const inputEl = document.getElementById('evidenceFiles');
    if (inputEl && inputEl.files && inputEl.files.length > 0) {
      for (let i = 0; i < inputEl.files.length; i++) {
        const f = inputEl.files[i];
        if (!uploadedFiles.some(u => u.name === f.name && u.size === f.size)) {
          uploadedFiles.push(f);
        }
      }
    }
    window.uploadedFiles = uploadedFiles;

    // Append all selected evidence files
    for (let i = 0; i < uploadedFiles.length; i++) {
      formData.append('evidence[]', uploadedFiles[i]);
    }

    const apiUrl = typeof gnhsApi === 'function'
      ? gnhsApi('submit_case.php')
      : '../api/submit_case.php';

    const response = await fetch(apiUrl, {
      method: 'POST',
      body: formData
    });
    const res = await response.json();

    if (res.success) {
      clearConcernDraft(false);
      document.getElementById('successCaseNum').textContent = res.case_number;
      const viewCaseBtn = document.getElementById('successViewCaseBtn');
      if (viewCaseBtn && res.case_id) {
        viewCaseBtn.onclick = function() {
          window.location.href = 'student-cases.php?open_case=' + res.case_id;
        };
      }
      if (res.evidence_count > 0) {
        document.getElementById('siEvidenceRow').style.display = 'flex';
        document.getElementById('siEvidenceCount').textContent = res.evidence_count + ' file(s) attached';

        const gallery = document.getElementById('siEvidenceGallery');
        const countPreview = document.getElementById('siEvidencePreviewCount');
        const thumbs = document.getElementById('siEvidenceThumbs');
        if (gallery && thumbs) {
          gallery.style.display = 'block';
          if (countPreview) countPreview.textContent = res.evidence_count;
          
          const filesToShow = (res.evidence_files && res.evidence_files.length) ? res.evidence_files : uploadedFiles;
          thumbs.innerHTML = filesToShow.map((item, idx) => {
            const isFile = item instanceof File;
            const isVideo = isFile 
              ? (item.type && item.type.startsWith('video/')) 
              : (item.file_type === 'video' || (item.mime_type && item.mime_type.startsWith('video/')));
            const srcUrl = isFile ? URL.createObjectURL(item) : resolveEvidenceUrl(item.file_path);
            const name = escapeHtml(item.name || ('Media ' + (idx + 1)));

            if (isVideo) {
              return '<div style="position:relative;height:75px;border-radius:8px;overflow:hidden;background:#0f172a;border:1px solid var(--border)">'
                + '<video src="' + srcUrl + '" style="width:100%;height:100%;object-fit:cover" muted></video>'
                + '<div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#fff;background:rgba(0,0,0,0.35);font-size:11px"><i class="fas fa-play"></i></div>'
                + '</div>';
            } else {
              return '<div style="height:75px;border-radius:8px;overflow:hidden;border:1px solid var(--border);background:var(--bg)">'
                + '<img src="' + srcUrl + '" alt="' + name + '" style="width:100%;height:100%;object-fit:cover"/>'
                + '</div>';
            }
          }).join('');
        }
      }
      if (res.has_witnesses) {
        document.getElementById('siWitnessRow').style.display = 'flex';
      }
      document.getElementById('successModal').classList.remove('hidden');
    } else {
      showMsg('submitMsg', res.message || 'Submission failed. Please try again.');
      setLoading(btn, false);
    }
  } catch(e) {
    showMsg('submitMsg', 'Connection error. Please check your server and try again.');
    setLoading(btn, false);
  }
}

// Bind to window to ensure app.js cannot override it
window.submitStudentConcern = submitConcern;
window.submitConcern = submitConcern;

// ── Item 7: Auto-Save Draft to LocalStorage + Item 11: English / Tagalog Language Toggle ──
const CONCERN_DRAFT_KEY = 'gnhs_case_draft_{$stuUid}';
const CONCERN_LANG_KEY  = 'gnhs_submit_lang_{$stuUid}';
const SUBMIT_I18N = {
  en: {
    headerTitle: '<i class="fas fa-file-medical"></i> Submit a Concern',
    draftReady: 'Auto-Save Ready',
    clearDraft: 'Clear Draft',
    whoFor: 'Who are you submitting this concern for?',
    scopeSelfTitle: '<i class="fas fa-user"></i> Personal Concern',
    scopeSelfDesc: 'I am directly affected by this issue.',
    scopeOtherTitle: '<i class="fas fa-hand-holding-heart"></i> Another Student',
    scopeOtherDesc: 'I am reporting for someone who needs help.',
    otherBoxTitle: 'Student Needing Support (Affected Student)',
    otherBoxDesc: 'Provide details of the student you are reporting for so counselors can reach out properly.',
    affectedName: "Affected Student's Full Name",
    affectedNamePh: 'Full name of the student who is affected',
    affectedGrade: "Affected Student's Grade & Section",
    ifKnown: '(If known)',
    affectedGradePh: 'e.g. Grade 10 - Rizal (Optional)',
    concernType: 'Type of Concern',
    concernOpts: {
      '': 'Select Concern Type',
      bullying: 'Bullying',
      academic_stress: 'Academic Stress',
      emotional: 'Emotional / Mental Health',
      family: 'Family Issues',
      peer_conflict: 'Peer Conflict',
      behavioral: 'Behavioral',
      other: 'Other'
    },
    otherSpecify: 'Please Specify',
    otherPh: 'Specify your concern type',
    teacherChk: 'This concern involves my Class Adviser or a Subject Teacher',
    teacherNotice: '<i class="fas fa-lock"></i> <strong>Adviser Confidentiality Protection:</strong> Your class adviser will be strictly restricted from seeing this concern in their advisory portal. Only authorized Guidance Counselors will have access.',
    teacherNamePh: 'Name of Teacher / Adviser involved (Optional)',
    bullyingTipTitle: 'Notice for Bullying / Harassment Reports',
    bullyingTipBody: 'If you have any evidence such as photos, screenshots of chat messages, or video clips, or if there were witnesses who saw what happened, you may provide them below. Both are <em>completely optional</em> — you do not have to provide any files or witnesses if you do not have them.',
    subject: 'Subject / Title',
    subjectPh: 'Brief title of your concern',
    incidentDate: 'Incident Date',
    incidentHint: '(Cannot be future date)',
    descTitle: 'Describe Your Concern',
    descPh: 'Please describe your concern in detail (minimum 100 characters, max 400 words). Everything you share is confidential.',
    witnessTitle: 'Witnesses',
    optTag: '(Optional)',
    witCharUnit: 'characters',
    witWordUnit: 'words',
    witnessPh: 'Full name of witness (e.g., Juan Dela Cruz) — Max 100 characters',
    witnessHint: 'Leave blank if no one else was present or if you do not wish to specify.',
    evidenceTitle: 'Photos & Videos Evidence',
    maxPerFile: 'Max 100MB per file',
    dropzoneMain: '<strong>Choose files</strong>, drag &amp; drop, or <strong>paste (Ctrl+V)</strong> photos / videos here',
    dropzoneSub: 'Supports JPG, PNG, WEBP, GIF, MP4, MOV, WEBM, MKV, HEIC (Max 100MB per file)',
    browseFilesBtn: '<i class="fas fa-folder-open"></i> Browse Files',
    priority: 'Priority Level',
    prioLow: 'Low',
    prioMed: 'Medium',
    prioHigh: 'High',
    contactMethod: 'Preferred Contact Method',
    contactOpts: {
      in_person: 'In Person',
      online: 'Online'
    },
    anonOpt: 'Submit anonymously (your name will not be attached)',
    cancelBtn: 'Cancel',
    submitBtn: 'Submit Concern',
    sideConfTitle: '<i class="fas fa-shield-heart" style="color:var(--maroon)"></i> Confidentiality',
    sideConfDesc: 'Everything you share here, including photos, videos, and witness notes, is strictly confidential and accessible only to guidance counselors.',
    sideDangerTitle: '<i class="fas fa-exclamation-triangle"></i> In Immediate Danger?',
    sideDangerDesc: 'If you or someone else is in immediate danger, please seek help right away.',
    sideDangerAction: '<i class="fas fa-phone"></i> Contact a teacher immediately',
    sideNextTitle: '<i class="fas fa-question-circle" style="color:var(--maroon)"></i> What Happens Next?',
    sideNextDesc: "A counselor will review your concern and respond within 1-3 school days. You'll receive a notification when there's an update."
  },
  tl: {
    headerTitle: '<i class="fas fa-file-medical"></i> Magpasa ng Concern o Problema',
    draftReady: 'Handa ang Auto-Save',
    clearDraft: 'Burahin ang Draft',
    whoFor: 'Para kanino ang concern o ulat na ito?',
    scopeSelfTitle: '<i class="fas fa-user"></i> Personal na Concern',
    scopeSelfDesc: 'Ako mismo ang direktang naaapektuhan ng problemang ito.',
    scopeOtherTitle: '<i class="fas fa-hand-holding-heart"></i> Para sa Ibang Estudyante',
    scopeOtherDesc: 'Nagrereport ako para tulungan ang isang kaklase o kamag-aral.',
    otherBoxTitle: 'Estudyanteng Nangangailangan ng Tulong',
    otherBoxDesc: 'Ilagay ang detalye ng estudyanteng iyong tinutulungan upang maabutan siya ng tamang gabay mula sa Guidance Counselor.',
    affectedName: 'Buong Pangalan ng Estudyanteng Apektado',
    affectedNamePh: 'Buong pangalan ng estudyanteng apektado o nangangailangan ng tulong',
    affectedGrade: 'Baitang at Seksyon ng Estudyanteng Apektado',
    ifKnown: '(Kung alam)',
    affectedGradePh: 'hal. Grade 10 - Rizal (Opsyonal)',
    concernType: 'Uri ng Concern',
    concernOpts: {
      '': 'Piliin ang Uri ng Concern',
      bullying: 'Pambu-bully / Pang-aapi',
      academic_stress: 'Stress sa Pag-aaral',
      emotional: 'Emosyonal / Kalusugang Pangkaisipan',
      family: 'Problema sa Pamilya',
      peer_conflict: 'Alitan sa Kamag-aral o Kaibigan',
      behavioral: 'Problema sa Pag-uugali',
      other: 'Iba Pa'
    },
    otherSpecify: 'Pakilagay o Tukuyin',
    otherPh: 'Tukuyin ang iyong concern',
    teacherChk: 'Ang concern na ito ay may kinalaman sa aking Class Adviser o Guro',
    teacherNotice: '<i class="fas fa-lock"></i> <strong>Proteksyon sa Kumpidensyalidad:</strong> Mahigpit na ipagbabawal na makita ng iyong Class Adviser ang sumbong na ito sa kanyang portal. Tanging mga awtorisadong Guidance Counselor lamang ang makakabasa.',
    teacherNamePh: 'Pangalan ng Guro / Adviser na sangkot (Opsyonal)',
    bullyingTipTitle: 'Paalala para sa Ulat ng Pambu-bully / Harassment',
    bullyingTipBody: 'Kung mayroon kang ebidensya tulad ng mga larawan, screenshot ng chat, o video, o kung may mga nakasaksi sa pangyayari, maaari mo itong ilagay sa ibaba. Ang mga ito ay <em>ganap na opsyonal</em> — hindi kailangang magpasa kung wala.',
    subject: 'Paksa / Pamagat',
    subjectPh: 'Maikling pamagat ng iyong concern',
    incidentDate: 'Petsa ng Pangyayari',
    incidentHint: '(Hindi maaaring petsa sa hinaharap)',
    descTitle: 'Ilarawan ang Iyong Concern',
    descPh: 'Ikwento nang detalyado ang nangyari (hindi bababa sa 100 karakter, hanggang 400 salita). Kumpidensyal ang lahat ng iyong ibabahagi.',
    witnessTitle: 'Mga Saksi / Nakakita',
    optTag: '(Opsyonal)',
    witCharUnit: 'karakter',
    witWordUnit: 'salita',
    witnessPh: 'Buong pangalan ng saksi (hal. Juan Dela Cruz) — Max 100 karakter',
    witnessHint: 'Iwanang blangko kung walang ibang nakasaksi o kung ayaw pang tukuyin.',
    evidenceTitle: 'Mga Larawan at Video na Ebidensya',
    maxPerFile: 'Max 100MB bawat file',
    dropzoneMain: '<strong>Pumili ng file</strong>, i-drag at i-drop, o i-<strong>paste (Ctrl+V)</strong> ang mga larawan o video rito',
    dropzoneSub: 'Tumatanggap ng JPG, PNG, WEBP, GIF, MP4, MOV, WEBM, MKV, HEIC (Max 100MB bawat file)',
    browseFilesBtn: '<i class="fas fa-folder-open"></i> Pumili ng mga File',
    priority: 'Antas ng Prayoridad',
    prioLow: 'Mababa',
    prioMed: 'Katamtaman',
    prioHigh: 'Mataas',
    contactMethod: 'Nais na Paraan ng Pakikipag-ugnayan',
    contactOpts: {
      in_person: 'Personal (Sa Opisina)',
      online: 'Online Chat'
    },
    anonOpt: 'Ipasa nang anonymous (hindi ilalagay ang iyong pangalan)',
    cancelBtn: 'Kanselahin',
    submitBtn: 'Ipasa ang Concern',
    sideConfTitle: '<i class="fas fa-shield-heart" style="color:var(--maroon)"></i> Kumpidensyalidad',
    sideConfDesc: 'Lahat ng iyong ibinabahagi rito — kabilang ang mga larawan, video, at pangalan ng saksi — ay mahigpit na kumpidensyal at mga Guidance Counselor lamang ang makakakita.',
    sideDangerTitle: '<i class="fas fa-exclamation-triangle"></i> Nasa Panganib ba Ngayon?',
    sideDangerDesc: 'Kung ikaw o ang ibang estudyante ay nasa agarang panganib, humingi agad ng tulong.',
    sideDangerAction: '<i class="fas fa-phone"></i> Makipag-ugnayan agad sa guro',
    sideNextTitle: '<i class="fas fa-question-circle" style="color:var(--maroon)"></i> Ano ang Susunod na Mangyayari?',
    sideNextDesc: 'Susuriin ng Guidance Counselor ang iyong ulat at tutugon sa loob ng 1-3 araw ng klase. Makakatanggap ka ng abiso kapag may bagong tugon.'
  }
};

function setSubmitLanguage(lang) {
  const dict = SUBMIT_I18N[lang] || SUBMIT_I18N.en;
  try { localStorage.setItem(CONCERN_LANG_KEY, lang); } catch (e) {}
  const btnEn = document.getElementById('langBtnEn');
  const btnTl = document.getElementById('langBtnTl');
  if (btnEn && btnTl) {
    btnEn.style.background = lang === 'en' ? 'var(--maroon)' : 'transparent';
    btnEn.style.color      = lang === 'en' ? '#fff' : 'var(--text-2)';
    btnTl.style.background = lang === 'tl' ? 'var(--maroon)' : 'transparent';
    btnTl.style.color      = lang === 'tl' ? '#fff' : 'var(--text-2)';
  }
  const setHtml = (id, v) => { const el = document.getElementById(id); if (el) el.innerHTML = v; };
  const setText = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
  const setPh   = (id, v) => { const el = document.getElementById(id); if (el) el.placeholder = v; };

  setHtml('lblHeaderTitle', dict.headerTitle);
  const stEl = document.getElementById('draftStatusText');
  if (stEl && (stEl.textContent === 'Auto-Save Ready' || stEl.textContent === 'Handa ang Auto-Save')) {
    stEl.textContent = dict.draftReady;
  }
  setText('lblClearDraftText', dict.clearDraft);
  setText('lblWhoFor', dict.whoFor);
  setHtml('lblScopeSelfTitle', dict.scopeSelfTitle);
  setText('lblScopeSelfDesc', dict.scopeSelfDesc);
  setHtml('lblScopeOtherTitle', dict.scopeOtherTitle);
  setText('lblScopeOtherDesc', dict.scopeOtherDesc);

  setText('lblOtherBoxTitle', dict.otherBoxTitle);
  setText('lblOtherBoxDesc', dict.otherBoxDesc);
  setText('lblAffectedName', dict.affectedName);
  setPh('reportedStudentName', dict.affectedNamePh);
  setText('lblAffectedGrade', dict.affectedGrade);
  setText('lblIfKnown', dict.ifKnown);
  setPh('reportedStudentGrade', dict.affectedGradePh);

  setText('lblConcernType', dict.concernType);
  const ctSel = document.getElementById('concernType');
  if (ctSel && dict.concernOpts) {
    Array.from(ctSel.options).forEach(opt => {
      if (Object.prototype.hasOwnProperty.call(dict.concernOpts, opt.value)) {
        opt.textContent = dict.concernOpts[opt.value];
      }
    });
  }
  setText('lblOtherSpecify', dict.otherSpecify);
  setPh('otherConcern', dict.otherPh);
  setText('lblTeacherChk', dict.teacherChk);
  setHtml('lblTeacherNotice', dict.teacherNotice);
  setPh('reportedTeacherName', dict.teacherNamePh);
  setText('lblBullyingTipTitle', dict.bullyingTipTitle);
  setHtml('lblBullyingTipBody', dict.bullyingTipBody);

  setText('lblSubject', dict.subject);
  setPh('subject', dict.subjectPh);
  setText('lblIncidentDate', dict.incidentDate);
  setText('lblIncidentHint', dict.incidentHint);
  setText('lblDescTitle', dict.descTitle);
  setPh('description', dict.descPh);

  setText('lblWitnessTitle', dict.witnessTitle);
  setText('lblWitnessOpt', dict.optTag);
  setText('lblWitCharUnit', dict.witCharUnit);
  setText('lblWitWordUnit', dict.witWordUnit);
  setPh('witnesses', dict.witnessPh);
  setText('lblWitnessHint', dict.witnessHint);

  setText('lblEvidenceTitle', dict.evidenceTitle);
  setText('lblEvidenceOpt', dict.optTag);
  setText('lblMaxPerFile', dict.maxPerFile);
  setHtml('lblDropzoneMain', dict.dropzoneMain);
  setText('lblDropzoneSub', dict.dropzoneSub);
  setHtml('lblBrowseFilesBtn', dict.browseFilesBtn);

  setText('lblPriority', dict.priority);
  setText('lblPrioLow', dict.prioLow);
  setText('lblPrioMed', dict.prioMed);
  setText('lblPrioHigh', dict.prioHigh);

  setText('lblContactMethod', dict.contactMethod);
  const pcSel = document.getElementById('preferredContact');
  if (pcSel && dict.contactOpts) {
    Array.from(pcSel.options).forEach(opt => {
      if (Object.prototype.hasOwnProperty.call(dict.contactOpts, opt.value)) {
        opt.textContent = dict.contactOpts[opt.value];
      }
    });
  }
  setText('lblAnonOpt', dict.anonOpt);
  setText('btnCancelForm', dict.cancelBtn);
  setText('lblSubmitBtnText', dict.submitBtn);

  setHtml('lblSideConfTitle', dict.sideConfTitle);
  setText('lblSideConfDesc', dict.sideConfDesc);
  setHtml('lblSideDangerTitle', dict.sideDangerTitle);
  setText('lblSideDangerDesc', dict.sideDangerDesc);
  setHtml('lblSideDangerAction', dict.sideDangerAction);
  setHtml('lblSideNextTitle', dict.sideNextTitle);
  setText('lblSideNextDesc', dict.sideNextDesc);
}

function saveConcernDraft() {
  try {
    const draft = {
      scope: document.querySelector('input[name="reportScope"]:checked')?.value || 'self',
      reportedStudentName: document.getElementById('reportedStudentName')?.value || '',
      reportedStudentGrade: document.getElementById('reportedStudentGrade')?.value || '',
      concernType: document.getElementById('concernType')?.value || '',
      otherConcern: document.getElementById('otherConcern')?.value || '',
      chkTeacherConcern: !!document.getElementById('chkTeacherConcern')?.checked,
      reportedTeacherName: document.getElementById('reportedTeacherName')?.value || '',
      subject: document.getElementById('subject')?.value || '',
      incidentDate: document.getElementById('incidentDate')?.value || '',
      description: document.getElementById('description')?.value || '',
      witnesses: document.getElementById('witnesses')?.value || '',
      preferredContact: document.getElementById('preferredContact')?.value || 'in_person',
      isAnonymous: !!document.getElementById('isAnonymous')?.checked,
      savedAt: new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })
    };
    const hasAny = draft.subject || draft.description || draft.concernType || draft.reportedStudentName || draft.witnesses;
    if (!hasAny) return;
    localStorage.setItem(CONCERN_DRAFT_KEY, JSON.stringify(draft));
    const st = document.getElementById('draftStatusText');
    const cl = document.getElementById('btnClearDraft');
    if (st) st.textContent = 'Draft saved at ' + draft.savedAt;
    if (cl) cl.style.display = 'inline-flex';
  } catch (e) {}
}

function restoreConcernDraft() {
  try {
    const raw = localStorage.getItem(CONCERN_DRAFT_KEY);
    if (!raw) return;
    const d = JSON.parse(raw);
    if (!d) return;
    if (d.scope && typeof toggleReportScope === 'function') {
      const r = document.querySelector('input[name="reportScope"][value="' + d.scope + '"]');
      if (r) { r.checked = true; toggleReportScope(d.scope); }
    }
    const setVal = (id, val) => { const el = document.getElementById(id); if (el && val !== undefined) el.value = val; };
    setVal('reportedStudentName', d.reportedStudentName);
    setVal('reportedStudentGrade', d.reportedStudentGrade);
    setVal('concernType', d.concernType);
    if (d.concernType) onConcernTypeChange(d.concernType);
    setVal('otherConcern', d.otherConcern);
    if (d.chkTeacherConcern) {
      const c = document.getElementById('chkTeacherConcern');
      if (c) { c.checked = true; if (typeof toggleTeacherConcern === 'function') toggleTeacherConcern(true); }
    }
    setVal('reportedTeacherName', d.reportedTeacherName);
    setVal('subject', d.subject);
    setVal('incidentDate', d.incidentDate);
    setVal('description', d.description);
    document.getElementById('description')?.dispatchEvent(new Event('input'));
    setVal('witnesses', d.witnesses);
    if (document.getElementById('witnesses')) updateWitnessCount(document.getElementById('witnesses'));
    const allowedContacts = ['in_person', 'online'];
    setVal('preferredContact', allowedContacts.includes(d.preferredContact) ? d.preferredContact : 'in_person');
    const anonEl = document.getElementById('isAnonymous');
    if (anonEl) anonEl.checked = !!d.isAnonymous;
    const st = document.getElementById('draftStatusText');
    const cl = document.getElementById('btnClearDraft');
    if (st) st.textContent = 'Draft restored (' + (d.savedAt || 'saved') + ')';
    if (cl) cl.style.display = 'inline-flex';
  } catch (e) {}
}

function clearConcernDraft(resetInputs) {
  try { localStorage.removeItem(CONCERN_DRAFT_KEY); } catch (e) {}
  const st = document.getElementById('draftStatusText');
  const cl = document.getElementById('btnClearDraft');
  if (st) st.textContent = 'Auto-Save Ready';
  if (cl) cl.style.display = 'none';
  if (resetInputs) {
    ['reportedStudentName','reportedStudentGrade','concernType','otherConcern','reportedTeacherName','subject','incidentDate','description','witnesses'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });
    const chk = document.getElementById('chkTeacherConcern');
    if (chk) { chk.checked = false; if (typeof toggleTeacherConcern === 'function') toggleTeacherConcern(false); }
    const anon = document.getElementById('isAnonymous');
    if (anon) anon.checked = false;
    document.getElementById('description')?.dispatchEvent(new Event('input'));
    if (typeof showToast === 'function') showToast('Saved draft cleared.', 'info');
  }
}

window.addEventListener('DOMContentLoaded', function() {
  const savedLang = localStorage.getItem(CONCERN_LANG_KEY) || 'en';
  setSubmitLanguage(savedLang);
  restoreConcernDraft();
  ['reportedStudentName','reportedStudentGrade','concernType','otherConcern','chkTeacherConcern','reportedTeacherName','subject','incidentDate','description','witnesses','preferredContact','isAnonymous'].forEach(id => {
    const el = document.getElementById(id);
    if (el) {
      el.addEventListener('input', saveConcernDraft);
      el.addEventListener('change', saveConcernDraft);
    }
  });
  document.querySelectorAll('input[name="reportScope"]').forEach(r => r.addEventListener('change', saveConcernDraft));
});
</script>
HTML;

renderLayout($user, 'Submit a Concern', 'submit', $content);
