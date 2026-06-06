<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
$rawInput = file_get_contents('php://input');
$inputData = json_decode($rawInput, true);
$errors = $inputData['errors'] ?? [];
if (empty($errors)) {
    echo json_encode(["explanation" => "Ошибок не найдено! Ты молодец."]);
    exit;
}
$apiKey = "AIzaSyBtkss6VAM_mlodcIImynfl9K8jpjZQV3c";
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-latest:generateContent?key=" . $apiKey;

$promptText = "Проанализируй ошибки пользователя в тесте и кратко объясни правильные ответы.\n\n";
foreach ($errors as $index => $err) {
    $promptText .= ($index + 1) . ". Вопрос: " . $err['question'] . "\n";
    $promptText .= "Пользователь ответил: " . $err['userAnswer'] . "\n";
    $promptText .= "Правильный ответ: " . $err['correctAnswer'] . "\n\n";
}
$promptText .= "Напиши разбор по каждому пункту на русском языке. Будь дружелюбным, но лаконичным.";
$payload = [
    "contents" => [["parts" => [["text" => $promptText]]]]
];
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
$response = curl_exec($ch);
curl_close($ch);
$result = json_decode($response, true);
$explanation = $result['candidates'][0]['content']['parts'][0]['text'] ?? "Не удалось получить объяснение.";
echo json_encode(["explanation" => $explanation]);