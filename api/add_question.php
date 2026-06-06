<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
require 'db.php';
$data = json_decode(file_get_contents('php://input'), true);
$requiredFields = ['question', 'correct_answer', 'question_type'];
foreach ($requiredFields as $field) {
    if (empty($data[$field])) {
        echo json_encode(['status' => 'error', 'message' => "Отсутствует поле: $field"]);
        exit;
    }
}
$validTypes = ['single_choice', 'multiple_choice', 'text_answer'];
if (!in_array($data['question_type'], $validTypes)) {
    echo json_encode(['status' => 'error', 'message' => 'Недопустимый тип вопроса']);
    exit;
}
try {
    $stmt = $pdo->prepare("
        INSERT INTO questions (
            question,
            answer_1,
            answer_2,
            answer_3,
            answer_4,
            correct_answer,
            question_type,
            explanation
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $data['question'],
        $data['answer_1'] ?? '',
        $data['answer_2'] ?? '',
        $data['answer_3'] ?? '',
        $data['answer_4'] ?? '',
        $data['correct_answer'],
        $data['question_type'],
        $data['explanation'] ?? null
    ]);
    echo json_encode(['status' => 'success']);
} catch (PDOException $e) {
    file_put_contents(__DIR__ . '/debug_log.txt', date('[Y-m-d H:i:s] ') . $e->getMessage() . "\n", FILE_APPEND);
    echo json_encode(['status' => 'error', 'message' => 'Ошибка при добавлении в БД']);
}
?>
