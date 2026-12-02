
<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();

$apiKey = $_ENV['GEMINI_API_KEY'] ?? '';

if ($apiKey === '') {
    http_response_code(500);
    echo json_encode(['reply' => 'Gemini API key is missing.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$message = trim($data['message'] ?? '');

if ($message === '') {
    http_response_code(400);
    echo json_encode(['reply' => 'Please type a message.']);
    exit;
}

if (mb_strlen($message) > 2000) {
    http_response_code(400);
    echo json_encode(['reply' => 'Your message is too long.']);
    exit;
}

$prompt = "You are LostLink Assistant, the friendly AI helper for LostLink, a university campus lost-and-found website.

Help students understand how to:
- Report lost items.
- Report found items.
- Browse lost and found listings.
- Submit claims and answer proof questions.
- Use their student dashboard and profile.

Be friendly, concise, and beginner-friendly.
Only explain LostLink features you know.
Never claim you have searched the database, approved a claim, or performed an action.
If a student needs account-specific help, direct them to the appropriate LostLink page.

Student message: " . $message;

$payload = [
    'contents' => [
        [
            'parts' => [
                ['text' => $prompt]
            ]
        ]
    ],
    'generationConfig' => [
        'temperature' => 0.7,
        'maxOutputTokens' => 500
    ]
];

$ch = curl_init(
    'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent'
);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'x-goog-api-key: ' . $apiKey
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_TIMEOUT => 30
]);

$response = curl_exec($ch);
$error = curl_error($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

if ($response === false) {
    http_response_code(500);
    echo json_encode(['reply' => 'Connection error. Please try again.']);
    exit;
}

$result = json_decode($response, true);
$reply = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';

if ($status !== 200 || $reply === '') {
    http_response_code(500);
    echo json_encode([
        'reply' => 'Sorry, the AI could not respond. Please try again.',
        'error' => $result['error']['message'] ?? 'Unknown API error'
    ]);
    exit;
}

echo json_encode(['reply' => $reply]);
