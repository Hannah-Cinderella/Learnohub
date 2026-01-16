<?php
$apiKey = getenv('OPENAI_API_KEY');

header('Content-Type: text/plain');

// ✅ Use $_POST for FormData
if (!isset($_POST['question']) || empty(trim($_POST['question']))) {
    http_response_code(400);
    echo "❌ Invalid question input.";
    exit;
}

$question = trim($_POST['question']);

$data = [
    "model" => "gpt-3.5-turbo",
    "messages" => [
        [
            "role" => "system",
            "content" => "You are a helpful AI tutor providing hints to students. Do not give direct answers. Use 1–2 line hints starting with phrases like 'Think about..' or 'Consider..'. Avoid exact definitions."
        ],
        [
            "role" => "user",
            "content" => $question
        ]
    ],
    "temperature" => 0.7,
    "max_tokens" => 60
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api.openai.com/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: ' . 'Bearer ' . $apiKey
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

$response = curl_exec($ch);

if (curl_errno($ch)) {
    http_response_code(500);
    echo "Error: " . curl_error($ch);
    curl_close($ch);
    exit;
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode >= 400) {
    http_response_code($httpCode);
    echo "❌ OpenAI API Error";
    exit;
}

// Extract and echo just the hint message
$responseData = json_decode($response, true);
$hint = $responseData['choices'][0]['message']['content'] ?? "⚠️ No hint generated.";
echo $hint;
