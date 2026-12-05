<?php
// TEMPORARY DEBUG FILE — loads credentials from .env via config.php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: text/html; charset=utf-8');

echo "<h2>AI Summary Debug Test</h2>";

// Check cURL
echo "<p><strong>cURL available:</strong> " . (function_exists('curl_init') ? '✅ YES' : '❌ NO') . "</p>";

$apiKey = trim((string)(getenv('ANTHROPIC_API_KEY') ?: ($_ENV['ANTHROPIC_API_KEY'] ?? ($_SERVER['ANTHROPIC_API_KEY'] ?? ''))));
if ($apiKey === '' || $apiKey === 'YOUR_ANTHROPIC_API_KEY') {
    echo "<p style='color:red'><strong>Error:</strong> ANTHROPIC_API_KEY is not configured in .env.</p>";
    exit;
}

$payload = json_encode([
    'model'      => 'claude-haiku-4-5-20251001',
    'max_tokens' => 100,
    'messages'   => [['role'=>'user','content'=>'Say hello in one sentence.']]
]);

$ch = curl_init('https://api.anthropic.com/v1/messages');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_TIMEOUT        => 20,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'x-api-key: '.$apiKey,
        'anthropic-version: 2023-06-01',
    ],
]);

$response = curl_exec($ch);
$err      = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<p><strong>HTTP Code:</strong> $httpCode</p>";
echo "<p><strong>cURL Error:</strong> " . ($err ? htmlspecialchars($err) : '(none)') . "</p>";
echo "<p><strong>Raw Response:</strong></p>";
echo "<pre style='background:#f4f4f4;padding:16px;border-radius:8px;overflow:auto'>" . htmlspecialchars((string)$response) . "</pre>";

$data = json_decode((string)$response, true);
$text = $data['content'][0]['text'] ?? null;
echo "<p><strong>Parsed Text:</strong> " . ($text ? htmlspecialchars($text) : '❌ Could not parse') . "</p>";
echo "<hr><p style='color:red'><b>⚠️ DELETE this file after testing!</b></p>";
