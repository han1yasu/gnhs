<?php
/**
 * GNHS Guidance System — Reach Evaluation & External Escalation Analyzer
 * Evaluates whether a student concern or teacher referral falls within school
 * guidance counseling scope ('within_reach') or outside reach ('outside_reach')
 * requiring external/specialized personnel referral.
 */
require_once __DIR__ . '/summarizer.php';

function analyzeGuidanceReach(array $record, string $sourceType = 'case'): array {
    $studentName = trim((string)($record['student_name'] ?? 'the student'));
    $concernType = trim((string)($record['concern_type'] ?? 'general'));
    $urgencyOrPrio = trim((string)($record['priority'] ?? ($record['urgency'] ?? 'medium')));
    $subject     = trim((string)($record['subject'] ?? ''));
    $detailsText = trim((string)($record['description'] ?? ($record['observations'] ?? '')));
    $witnesses   = trim((string)($record['witnesses'] ?? ''));

    // 1. Try Gemini AI with primary + backup API keys when Reach Analyzer AI is enabled
    if (isSystemAiFeatureEnabled('ai_enable_reach_analyzer')) {
        $aiResult = callGeminiReachAnalyzer($sourceType, $concernType, $urgencyOrPrio, $studentName, $subject, $detailsText, $witnesses);
        if (!empty($aiResult)) {
            return $aiResult;
        }
    }

    // 2. Deterministic Guidance Reach Heuristic Engine fallback
    return smartAnalyzeGuidanceReach($sourceType, $concernType, $urgencyOrPrio, $studentName, $subject, $detailsText);
}

function callGeminiReachAnalyzer(
    string $sourceType,
    string $concernType,
    string $urgencyOrPrio,
    string $studentName,
    string $subject,
    string $detailsText,
    string $witnesses
): array {
    if (empty(getGeminiApiKeys()) || !function_exists('curl_init') || $detailsText === '') {
        return [];
    }

    $srcLabel = $sourceType === 'referral' ? 'Teacher Referral' : 'Student Concern';
    $typeLabel = ucfirst(str_replace('_', ' ', $concernType));

    $prompt = "You are a Guidance Counselor and Child Protection evaluator at Guinayang National High School (Junior High School).\n"
        . "Analyze this {$srcLabel} and decide Step 3 of the guidance workflow: Can the Guidance Officer handle this within school guidance counseling reach ('within_reach'), OR is it outside guidance reach requiring referral to specialized/authorized personnel or external service ('outside_reach')?\n\n"
        . "Outside Guidance Reach criteria include: self-harm/suicidal ideation/psychiatric crisis, sexual/physical child abuse or domestic violence, criminal/illegal acts or weapons, severe substance abuse/addiction, acute medical/psychiatric disorders, severe exploitation/trafficking, or formal Child Protection / Principal legal disciplinary escalation.\n"
        . "Within Guidance Reach criteria include: academic stress, study habits, attendance/tardiness monitoring, mild/moderate peer conflict or bullying mediation, family adjustment counseling, emotional stress, and behavioral coaching.\n\n"
        . "Respond STRICTLY with valid JSON only (no markdown code fences) matching these exact keys:\n"
        . "{\n"
        . "  \"reach\": \"within_reach\" or \"outside_reach\",\n"
        . "  \"confidence\": \"High\" or \"Moderate\",\n"
        . "  \"analysis_summary\": \"Concise 2-sentence explanation of why this is within or outside guidance reach.\",\n"
        . "  \"suggested_reason\": \"Specific reason for external referral (empty string if within_reach).\",\n"
        . "  \"suggested_destination\": \"One of: Within Guidance Office Counseling | DSWD (Social Welfare) | PNP - Women & Children Protection Desk (WCPD) | Barangay VAWC / Lupon Tagapamayapa | Licensed Clinical Psychologist / Psychiatrist | Medical Clinic / Rural Health Unit (RHU) | School Principal / Child Protection Committee (CPC)\",\n"
        . "  \"suggested_remarks\": \"Guidance Officer recommended remarks and action step (1-2 sentences).\"\n"
        . "}\n\n"
        . "Source: {$srcLabel}\n"
        . "Concern Category: {$typeLabel}\n"
        . "Urgency / Priority: {$urgencyOrPrio}\n"
        . ($subject !== '' ? "Subject: {$subject}\n" : '')
        . "Narrative / Observations:\n{$detailsText}\n"
        . ($witnesses !== '' ? "Witnesses: {$witnesses}\n" : '');

    $raw = executeGeminiPromptWithFallback($prompt);
    if ($raw === '') {
        return [];
    }

    $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($raw));
    $decoded = json_decode($cleaned, true);
    if (!is_array($decoded) || empty($decoded['reach'])) {
        if (preg_match('/\{.*\}/s', $cleaned, $m)) {
            $decoded = json_decode($m[0], true);
        }
    }

    if (!is_array($decoded) || !in_array($decoded['reach'] ?? '', ['within_reach', 'outside_reach'], true)) {
        return [];
    }

    return [
        'success'               => true,
        'reach'                 => $decoded['reach'],
        'confidence'            => $decoded['confidence'] ?? 'Moderate',
        'analysis_summary'      => trim((string)($decoded['analysis_summary'] ?? '')),
        'suggested_reason'      => trim((string)($decoded['suggested_reason'] ?? '')),
        'suggested_destination' => trim((string)($decoded['suggested_destination'] ?? '')),
        'suggested_remarks'     => trim((string)($decoded['suggested_remarks'] ?? '')),
        'source'                => 'gemini_ai',
    ];
}

function smartAnalyzeGuidanceReach(
    string $sourceType,
    string $concernType,
    string $urgencyOrPrio,
    string $studentName,
    string $subject,
    string $detailsText
): array {
    $text = strtolower(trim($concernType . ' ' . $subject . ' ' . $detailsText));

    $rules = [
        [
            'pattern'     => '/\b(suicid\w*|self[- ]?harm|cut(?:ting)?\s+(?:my|his|her|their)?self|kill\s+(?:my|him|her|them)?self|end\s+my\s+life|want\s+to\s+die|overdos\w*|hallucinat\w*|psychos\w*|severe\s+depress\w*|panic\s+disorder|psychiatric)\b/i',
            'destination' => 'Licensed Clinical Psychologist / Psychiatrist',
            'reason'      => 'Mental health crisis / self-harm risk indicators exceed school counseling clinical scope and require licensed clinical psychiatric evaluation.',
            'remarks'     => 'Immediate safety monitoring, parent/guardian notification, and urgent handoff to a licensed clinical psychologist or psychiatrist.',
        ],
        [
            'pattern'     => '/\b(sexual\s+(?:abuse|assault|harass\w*|molest\w*)|rape|incest|child\s+abuse|child\s+labor|neglect|abandon\w*|domestic\s+violence|beaten\s+at\s+home|physically\s+abused|battered|traffick\w*|exploit\w*)\b/i',
            'destination' => 'DSWD (Social Welfare)',
            'reason'      => 'Suspected child abuse, neglect, or domestic endangerment requires statutory Child Protection & DSWD social worker intervention.',
            'remarks'     => 'Coordinate confidentially with the Child Protection Committee and endorse intake documentation to DSWD and WCPD under DepEd Child Protection Policy.',
        ],
        [
            'pattern'     => '/\b(weapon|knife|gun|blade|stab\w*|extort\w*|gang|fraternit\w*|robbery|theft|stole|cybercrime|nudes|sextortion|blackmail|death\s+threat|assaulted|police|illegal\s+drugs?|shabu|marijuana|vape\s+dealer|selling\s+drugs?)\b/i',
            'destination' => 'PNP - Women & Children Protection Desk (WCPD)',
            'reason'      => 'Potential criminal offense, weapon possession, illegal substance involvement, or severe safety threat requires law enforcement / legal authority.',
            'remarks'     => 'Preserve reported facts/evidence and refer formally to PNP-WCPD / Barangay authorities alongside School Principal oversight.',
        ],
        [
            'pattern'     => '/\b(pregnant|pregnancy|miscarriage|seizure|faint\w*|asthma\s+attack|bleeding|fracture|concussion|chronic\s+illness|hospital\w*|emergency\s+medical|eating\s+disorder|severe\s+malnutrition)\b/i',
            'destination' => 'Medical Clinic / Rural Health Unit (RHU)',
            'reason'      => 'Medical symptoms or physical health emergency require qualified clinical / physician assessment beyond guidance counseling.',
            'remarks'     => 'Refer promptly to the School Nurse / Rural Health Unit (RHU) and inform parents/guardians for medical clearance.',
        ],
        [
            'pattern'     => '/\b(chronic\s+vandal\w*|arson|expulsion|suspension|repeated\s+violence|teacher\s+misconduct|harassment\s+by\s+(?:a\s+)?teacher|against\s+(?:my\s+)?adviser)\b/i',
            'destination' => 'School Principal / Child Protection Committee (CPC)',
            'reason'      => 'Administrative, personnel, or serious disciplinary jurisdiction falls under the School Principal and Child Protection Committee.',
            'remarks'     => 'Elevate report to the Office of the School Principal / Child Protection Committee for formal administrative action while safeguarding the student.',
        ],
    ];

    foreach ($rules as $rule) {
        if (preg_match($rule['pattern'], $text)) {
            return [
                'success'               => true,
                'reach'                 => 'outside_reach',
                'confidence'            => 'High',
                'analysis_summary'      => "Risk and jurisdiction indicators detected in this {$sourceType}: {$rule['reason']}",
                'suggested_reason'      => $rule['reason'],
                'suggested_destination' => $rule['destination'],
                'suggested_remarks'     => $rule['remarks'],
                'source'                => 'reach_engine',
            ];
        }
    }

    return [
        'success'               => true,
        'reach'                 => 'within_reach',
        'confidence'            => 'High',
        'analysis_summary'      => 'No external legal, clinical crisis, child abuse, or emergency medical indicators were detected. The concern can be handled directly through School Guidance Counseling, mediation, and progress monitoring.',
        'suggested_reason'      => '',
        'suggested_destination' => 'Within Guidance Office Counseling',
        'suggested_remarks'     => 'Handle internally via guidance intake counseling, behavioral/academic support plan, and follow-up check-ins.',
        'source'                => 'reach_engine',
    ];
}

/**
 * Deterministic bilingual (English + Tagalog) safety & sentiment classifier.
 */
function smartAnalyzeStudentSentimentHeuristic(string $text): array {
    $lower = mb_strtolower($text, 'UTF-8');
    $flags = [];
    $score = 25;
    $label = 'Moderate Concern';
    $urgent = false;

    if (preg_match('/\b(suicid\w*|kill\s*my\s*self|end\s*my\s*life|self[- ]?harm|cut(?:ting)?\s*(?:my\s*self|wrists?)|want\s*to\s*die|no\s*reason\s*to\s*live|magpakamatay|ayoko\s+na\s+mabuhay|saktan\s+(?:ang\s+)?sarili|tapusin\s+ang\s+buhay|gusto\s+(?:ko\s+)?nang?\s+mamatay)\b/iu', $lower)) {
        $flags[] = 'self_harm';
        $score = max($score, 96);
        $label = 'Crisis / Self-Harm';
        $urgent = true;
    }
    if (preg_match('/\b(beaten|sexually|rape|molest\w*|abused|hit(?:ting)?\s*me|threaten\w*|hurt(?:ing)?\s*me|sinasaktan\s+ako|binubugbog|ginagahasa|hinhipo|tinatakot\s+ako)\b/iu', $lower)) {
        $flags[] = 'abuse_risk';
        $score = max($score, 90);
        if ($label !== 'Crisis / Self-Harm') $label = 'High Distress';
        $urgent = true;
    }
    if (preg_match('/\b(hopeless|worthless|crying\s*every|cannot\s*take\s*(?:it|this)\s*anymore|overwhelmed|terrified|scared\s+(?:for\s*my|to\s*go|going)|depress\w*|panic\w*|sobrang\s+lungkot|walang\s+pag[- ]?asa|di\s+ko\s+na\s+kaya|hindi\s+ko\s+na\s+kaya|laging\s+umiiyak|takot\s+na\s+takot)\b/iu', $lower)) {
        $flags[] = 'high_distress';
        $score = max($score, 78);
        if ($label !== 'Crisis / Self-Harm') $label = 'High Distress';
        $urgent = true;
    }
    if (preg_match('/\b(papatayin|kill\s*(?:him|her|them)|revenge|weapon|knife|blade|beat\s*(?:him|her|them)|galit\s+na\s+galit|gusto\s+kong\s+manakit|susugurin|ganti)\b/iu', $lower)) {
        $flags[] = 'severe_anger';
        $score = max($score, 82);
        if ($label === 'Moderate Concern') $label = 'Severe Anger';
        $urgent = true;
    }

    return [
        'sentiment_label'      => $label,
        'sentiment_score'      => $score,
        'flags'                => array_values(array_unique($flags)),
        'auto_escalate_urgent' => $urgent,
        'summary'              => $urgent ? "Bilingual sentiment screening detected {$label} indicators requiring immediate counselor review." : 'No severe crisis sentiment detected.',
    ];
}

/**
 * Combined fast intake analyzer (single Gemini round-trip returning both Sentiment + Case Summary).
 */
function analyzeCaseIntakeFast(string $concernType, string $subject, string $description, string $priority = 'medium'): array {
    $description = trim($description);
    if (function_exists('validateContentQuality')) {
        $qCheck = validateContentQuality($description, 1, 1000);
        if (!$qCheck['valid']) {
            return [
                'ai_summary'           => 'Entry flagged for non-standard or placeholder text; manual counselor verification advised.',
                'sentiment_label'      => 'Calm / Neutral',
                'sentiment_score'      => 10,
                'flags'                => [],
                'auto_escalate_urgent' => false,
            ];
        }
    }
    $heuristic = smartAnalyzeStudentSentimentHeuristic($subject . "\n" . $description);
    $allowAutoEscalate = isSystemAiFeatureEnabled('ai_auto_escalate_urgent');

    if (isSystemAiFeatureEnabled('ai_enable_case_intake') && !empty(getGeminiApiKeys()) && function_exists('curl_init') && $description !== '') {
        $typeLabel = ucfirst(str_replace('_', ' ', $concernType));
        $prompt = "You are a guidance counselor at Guinayang National High School.\n"
            . "Perform TWO tasks on this student concern (supports English & Tagalog/Taglish) and respond STRICTLY with valid JSON only (no markdown fences):\n"
            . "IMPORTANT: Do NOT infer High Distress or Crisis for Lorem Ipsum, spam, test text, or mundane statements; rate those 0-20 Calm / Neutral with auto_escalate_urgent=false.\n"
            . "{\n"
            . "  \"ai_summary\": \"1-2 formal objective sentences (max 45 words). Always refer to 'The student' (never generic 'They').\",\n"
            . "  \"sentiment_label\": \"Crisis / Self-Harm\" | \"High Distress\" | \"Severe Anger\" | \"Moderate Concern\" | \"Calm / Neutral\",\n"
            . "  \"sentiment_score\": integer 0-100,\n"
            . "  \"flags\": [\"self_harm\" | \"high_distress\" | \"severe_anger\" | \"abuse_risk\"],\n"
            . "  \"auto_escalate_urgent\": true or false\n"
            . "}\n\n"
            . "Category: {$typeLabel}\nPriority: {$priority}\nSubject: {$subject}\nDescription:\n{$description}";

        $raw = executeGeminiPromptWithFallback($prompt);
        if ($raw !== '') {
            $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($raw));
            $dec = json_decode($cleaned, true);
            if (!is_array($dec) && preg_match('/\{.*\}/s', $cleaned, $m)) {
                $dec = json_decode($m[0], true);
            }
            if (is_array($dec) && !empty($dec['sentiment_label'])) {
                $score = max((int)$heuristic['sentiment_score'], max(0, min(100, (int)($dec['sentiment_score'] ?? 0))));
                $flags = is_array($dec['flags'] ?? null) ? array_values(array_filter(array_map('strval', $dec['flags']))) : [];
                $mergedFlags = array_values(array_unique(array_merge($heuristic['flags'], $flags)));
                $aiSummary = trim((string)($dec['ai_summary'] ?? ''));
                if ($aiSummary === '') {
                    $aiSummary = smartSummarizeCase($concernType, $subject, $description);
                }
                return [
                    'ai_summary'           => $aiSummary,
                    'sentiment_label'      => (string)$dec['sentiment_label'],
                    'sentiment_score'      => $score,
                    'flags'                => $mergedFlags,
                    'auto_escalate_urgent' => $allowAutoEscalate && (!empty($dec['auto_escalate_urgent']) || !empty($heuristic['auto_escalate_urgent']) || $score >= 75),
                ];
            }
        }
    }

    return [
        'ai_summary'           => smartSummarizeCase($concernType, $subject, $description),
        'sentiment_label'      => $heuristic['sentiment_label'],
        'sentiment_score'      => $heuristic['sentiment_score'],
        'flags'                => $heuristic['flags'],
        'auto_escalate_urgent' => $allowAutoEscalate && !empty($heuristic['auto_escalate_urgent']),
    ];
}

/**
 * Advanced Sentiment Analysis (Item 4):
 * Flags high distress, self-harm risk, or severe anger regardless of student-chosen category.
 */
function analyzeStudentSentiment(string $subject, string $description, string $concernType = ''): array {
    $text = trim($subject . "\n" . $description);
    if (function_exists('validateContentQuality')) {
        $qCheck = validateContentQuality($description, 1, 1000);
        if (!$qCheck['valid']) {
            return [
                'sentiment_label'      => 'Calm / Neutral',
                'sentiment_score'      => 10,
                'flags'                => [],
                'auto_escalate_urgent' => false,
                'summary'              => 'Low-quality, spam, or placeholder text detected; no genuine crisis sentiment verified.',
            ];
        }
    }
    $heuristic = smartAnalyzeStudentSentimentHeuristic($text);
    $allowAutoEscalate = isSystemAiFeatureEnabled('ai_auto_escalate_urgent');
    if (isSystemAiFeatureEnabled('ai_enable_case_intake') && !empty(getGeminiApiKeys()) && function_exists('curl_init') && $text !== '') {
        $prompt = "You are a school mental-health sentiment screening assistant.\n"
            . "Analyze the emotional sentiment and safety urgency of this student submission (supports English and Tagalog/Taglish), IGNORING the student's chosen category dropdown.\n"
            . "IMPORTANT: Do NOT infer High Distress or Crisis for Lorem Ipsum, spam, placeholder, or mundane text; return score 0-20 Calm / Neutral with auto_escalate_urgent=false.\n"
            . "Look specifically for: self_harm / suicidal ideation, high emotional distress / hopelessness / abuse, or severe anger / violence threat.\n\n"
            . "Respond STRICTLY with JSON only (no markdown fences):\n"
            . "{\n"
            . "  \"sentiment_label\": \"Crisis / Self-Harm\" | \"High Distress\" | \"Severe Anger\" | \"Moderate Concern\" | \"Calm / Neutral\",\n"
            . "  \"sentiment_score\": integer 0-100,\n"
            . "  \"flags\": [\"self_harm\" | \"high_distress\" | \"severe_anger\" | \"abuse_risk\"],\n"
            . "  \"auto_escalate_urgent\": true or false,\n"
            . "  \"summary\": \"One concise sentence explaining emotional indicators found.\"\n"
            . "}\n\n"
            . "Selected Category: {$concernType}\n"
            . "Subject: {$subject}\n"
            . "Statement:\n{$description}";
        $raw = executeGeminiPromptWithFallback($prompt);
        if ($raw !== '') {
            $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($raw));
            $dec = json_decode($cleaned, true);
            if (!is_array($dec) && preg_match('/\{.*\}/s', $cleaned, $m)) {
                $dec = json_decode($m[0], true);
            }
            if (is_array($dec) && !empty($dec['sentiment_label'])) {
                $score = max((int)$heuristic['sentiment_score'], max(0, min(100, (int)($dec['sentiment_score'] ?? 0))));
                $flags = is_array($dec['flags'] ?? null) ? array_values(array_filter(array_map('strval', $dec['flags']))) : [];
                return [
                    'sentiment_label'      => (string)$dec['sentiment_label'],
                    'sentiment_score'      => $score,
                    'flags'                => array_values(array_unique(array_merge($heuristic['flags'], $flags))),
                    'auto_escalate_urgent' => $allowAutoEscalate && (!empty($dec['auto_escalate_urgent']) || !empty($heuristic['auto_escalate_urgent']) || $score >= 75),
                    'summary'              => trim((string)($dec['summary'] ?? '')),
                ];
            }
        }
    }

    $heuristic['auto_escalate_urgent'] = $allowAutoEscalate && !empty($heuristic['auto_escalate_urgent']);
    return $heuristic;
}

/**
 * Deterministic Recommended Guidance Actions synthesizer (no external API delay).
 * Produces concrete recommended steps for Blotter Narrative Reports & Case Reviews,
 * blending documented counselor recommendations, external agency actions, and case context.
 */
function deriveRecommendedActions(array $record, string $sourceType = 'case', ?array $extRef = null): array {
    $studentName  = !empty($record['is_anonymous']) ? 'the student' : trim((string)($record['student_name'] ?? 'the student'));
    $concernType  = trim((string)($record['concern_type'] ?? 'general'));
    $prioOrUrg    = strtolower(trim((string)($record['priority'] ?? ($record['case_priority'] ?? ($record['urgency'] ?? 'medium')))));
    $status       = strtolower(trim((string)($record['case_status'] ?? ($record['status'] ?? 'pending'))));
    $subject      = trim((string)($record['subject'] ?? ($record['case_subject'] ?? '')));
    $detailsText  = trim((string)($record['description'] ?? ($record['case_description'] ?? ($record['observations'] ?? ''))));
    $savedRecs    = trim((string)($record['guidance_recommendations'] ?? ($record['recommendations'] ?? '')));
    $sanctions    = trim((string)($record['sanctions'] ?? ''));
    $isAgainstAdv = !empty($record['is_against_adviser']);

    $reach = smartAnalyzeGuidanceReach($sourceType, $concernType, $prioOrUrg, $studentName, $subject, $detailsText);
    $explicitScope = trim((string)($record['guidance_scope'] ?? ''));
    $isOutside = ($explicitScope === 'outside_reach') || (!empty($extRef['destination'])) || ($reach['reach'] === 'outside_reach');

    $actions = [];

    if ($savedRecs !== '') {
        $actions[] = "Documented Counselor Recommendation: " . $savedRecs;
    }

    if ($extRef && !empty($extRef['destination'])) {
        $dest = trim((string)$extRef['destination']);
        $rem  = trim((string)($extRef['guidance_remarks'] ?? ''));
        $extSt = ucwords(str_replace('_', ' ', (string)($extRef['status'] ?? 'referred')));
        $line = "External Escalation ({$dest} — {$extSt})";
        if ($rem !== '') $line .= ": {$rem}";
        elseif (!empty($extRef['referral_reason'])) $line .= ": " . trim((string)$extRef['referral_reason']);
        $actions[] = $line;
    } elseif ($isOutside && !empty($reach['suggested_destination']) && $reach['suggested_destination'] !== 'Within Guidance Office Counseling') {
        $reason = trim((string)($reach['suggested_reason'] ?? 'Requires specialized external intervention.'));
        $actions[] = "Initiate External Referral to {$reach['suggested_destination']}: {$reason}";
    }

    if (($prioOrUrg === 'high' || $prioOrUrg === 'urgent' || (int)($record['sentiment_score'] ?? 0) >= 75) && !in_array($status, ['resolved', 'closed', 'completed'], true)) {
        $actions[] = "Prioritize immediate counselor intake/safety check within 24 hours and coordinate guardian conference where safe and appropriate.";
    }

    if ($isAgainstAdv) {
        $actions[] = "Enforce strict Class Adviser confidentiality barrier; keep follow-up communication exclusively between Student, Guidance Counselor, and School Head.";
    }

    if (in_array($status, ['resolved', 'closed', 'completed'], true)) {
        if ($savedRecs === '') {
            $actions[] = "Conduct periodic post-closure wellness check-in to confirm sustained improvement and prevent recurrence.";
        }
    } elseif ($status === 'ongoing') {
        $actions[] = "Continue scheduled guidance counseling check-ins and update session progress notes until clear stability criteria are met.";
    } else {
        $actions[] = "Schedule initial intake counseling session, clarify facts with involved parties/witnesses, and establish a written support plan.";
    }

    $engineRemark = trim((string)($reach['suggested_remarks'] ?? ''));
    if ($engineRemark !== '' && stripos(implode(' ', $actions), $engineRemark) === false && !in_array($status, ['resolved', 'closed', 'completed'], true)) {
        $actions[] = $engineRemark;
    }

    if ($sanctions !== '' && stripos(implode(' ', $actions), $sanctions) === false) {
        $actions[] = "Ensure compliance monitoring for imposed school rule measure: {$sanctions}.";
    }

    $numbered = [];
    foreach ($actions as $idx => $act) {
        $numbered[] = ($idx + 1) . ". " . $act;
    }

    return [
        'reach'       => $isOutside ? 'outside_reach' : 'within_reach',
        'reach_label' => $isOutside ? '4B. Outside Guidance Reach' : '4A. Within Guidance Reach',
        'destination' => $extRef['destination'] ?? ($reach['suggested_destination'] ?? 'Within Guidance Office Counseling'),
        'actions'     => $actions,
        'text'        => implode("\n", $numbered),
    ];
}
