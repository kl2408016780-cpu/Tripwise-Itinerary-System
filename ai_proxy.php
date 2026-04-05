<?php
session_start();
if (!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }

header('Content-Type: application/json');

// ============================================================
//  LETAK API KEY YOU DI SINI
//  Dapatkan dari: https://console.anthropic.com/
// ============================================================
$ANTHROPIC_API_KEY = 'YOUR_API_KEY_HERE';
// ============================================================

$dest  = trim($_POST['dest'] ?? '');
$state = trim($_POST['state'] ?? '');

if (empty($dest)) {
    echo json_encode(['error' => 'Destination required']); exit;
}

$prompt = "You are a Malaysian travel expert. Generate a detailed travel guide for \"$dest\", $state, Malaysia.

Return ONLY a valid JSON object with this exact structure (no markdown, no backticks, just raw JSON):
{
  \"tagline\": \"one catchy sentence about this destination\",
  \"best_time\": \"best months to visit\",
  \"attractions\": [
    {\"icon\": \"🏛\", \"name\": \"Place Name\", \"desc\": \"2 sentence description\", \"type\": \"Nature/History/Adventure/etc\", \"est_cost\": \"Free / RM10-30 / etc\"}
  ],
  \"food\": [
    {\"icon\": \"🍜\", \"name\": \"Dish or Restaurant Name\", \"desc\": \"2 sentence description\", \"type\": \"Local/Hawker/Restaurant\", \"price\": \"RM5-15\"}
  ],
  \"tips\": [
    \"Practical travel tip 1\",
    \"Practical travel tip 2\",
    \"Practical travel tip 3\",
    \"Practical travel tip 4\",
    \"Practical travel tip 5\"
  ],
  \"budget\": {
    \"budget\": \"RM X – Y per day\",
    \"mid\": \"RM X – Y per day\",
    \"luxury\": \"RM X – Y per day\"
  }
}

Include 5 attractions and 5 food items. Make it accurate and specific to $dest, Malaysia.";

$payload = json_encode([
    'model'      => 'claude-haiku-4-5-20251001',
    'max_tokens' => 1500,
    'messages'   => [['role' => 'user', 'content' => $prompt]]
]);

$ch = curl_init('https://api.anthropic.com/v1/messages');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'x-api-key: ' . $ANTHROPIC_API_KEY,
        'anthropic-version: 2023-06-01'
    ],
    CURLOPT_TIMEOUT => 30,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if (!$response) {
    echo json_encode(['error' => 'Failed to connect to AI service']); exit;
}

$data = json_decode($response, true);

if ($httpCode !== 200 || empty($data['content'][0]['text'])) {
    echo json_encode(['error' => 'AI service error: ' . ($data['error']['message'] ?? 'Unknown error')]); exit;
}

$text = $data['content'][0]['text'];
$text = preg_replace('/```json|```/', '', $text);
$text = trim($text);

$parsed = json_decode($text, true);
if (!$parsed) {
    echo json_encode(['error' => 'Failed to parse AI response']); exit;
}

echo json_encode(['success' => true, 'data' => $parsed]);