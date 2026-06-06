<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
$rawInput = file_get_contents('php://input');
$inputData = json_decode($rawInput, true);
$userPrompt = $inputData['prompt'] ?? 'Общие вопросы по IT';
$apiKey = "AIzaSyBtkss6VAM_mlodcIImynfl9K8jpjZQV3c";
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-latest:generateContent?key=" . $apiKey;
$schema = [
    "type" => "object",
    "properties" => [
        "questions" => [
            "type" => "array",
            "items" => [
                "type" => "object",
                "properties" => [
                    "question" => ["type" => "string"],
                    "question_type" => ["type" => "string", "enum" => ["single_choice", "multiple_choice", "text"]],
                    "answer_1" => ["type" => "string"],
                    "answer_2" => ["type" => "string"],
                    "answer_3" => ["type" => "string"],
                    "answer_4" => ["type" => "string"],
                    "correct_answer" => [
                        "type" => "string", 
                        "description" => "Номер правильного ответа (1, 2, 3 или 4)"
                    ]
                ],
                "required" => ["question", "question_type", "correct_answer", "answer_1", "answer_2", "answer_3", "answer_4"]
            ]
        ]
    ]
];
$payload = [
    "contents" => [[
        "parts" => [[
            "text" => "Создай тест на тему: " . $userPrompt . ". 
            ВАЖНО: В поле correct_answer запиши ТОЛЬКО ЦИФРУ (1, 2, 3 или 4), соответствующую номеру правильного ответа. 
            Например, если правильный ответ в поле answer_1, то correct_answer должен быть '1'."
        ]]
    ]],
    "generationConfig" => [
        "response_mime_type" => "application/json",
        "response_schema" => $schema
    ]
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
$aiText = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
$aiText = preg_replace('/^```json\s*/', '', $aiText);
$aiText = preg_replace('/```$/', '', $aiText);
$aiText = trim($aiText);
echo $aiText;