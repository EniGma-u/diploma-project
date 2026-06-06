<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }
require 'db.php';
$input = json_decode(file_get_contents("php://input"), true);
if (isset($input['topic_id'])) {
    try {
        $pdo->beginTransaction();
        $course_id = !empty($input['course_id']) ? $input['course_id'] : 0;
        $stmt = $pdo->prepare("UPDATE topics SET title = ?, course_id = ?, time_limit = ? WHERE id = ?");
        $stmt->execute([
            $input['topic_title'],
            $course_id,
            $input['time_limit'] ?? 10,
            $input['topic_id']
        ]);
        $delete = $pdo->prepare("DELETE FROM questions WHERE topic_id = ?");
        $delete->execute([$input['topic_id']]);
        if (!empty($input['questions'])) {
            $insert = $pdo->prepare("INSERT INTO questions 
                (topic_id, question, answer_1, answer_2, answer_3, answer_4, correct_answer, question_type) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($input['questions'] as $q) {
                $insert->execute([
                    (int)$input['topic_id'],
                    (string)($q['question'] ?? ''),
                    (string)($q['answer_1'] ?? ''),
                    (string)($q['answer_2'] ?? ''),
                    (string)($q['answer_3'] ?? ''),
                    (string)($q['answer_4'] ?? ''),
                    (string)($q['correct_answer'] ?? ''),
                    (string)($q['question_type'] ?? 'single_choice')
                ]);
            }
        }
        $pdo->commit();
        echo json_encode(['status' => 'success', 'received_questions' => count($input['questions'] ?? [])]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'No topic_id provided']);
}