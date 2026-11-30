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

    // 1. Try Gemini AI with primary + backup API keys
    $aiResult = callGeminiReachAnalyzer($sourceType, $concernType, $urgencyOrPrio, $studentName, $subject, $detailsText, $witnesses);
    if (!empty($aiResult)) {
        return $aiResult;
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
