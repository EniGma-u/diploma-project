<?php
error_reporting(0);
ini_set('display_errors', 0);
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=utf-8");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
require 'db.php';
$topic_id = isset($_GET['topic_id']) ? intval($_GET['topic_id']) : null;
try {
    if ($topic_id) {
        $stmtTopic = $pdo->prepare("SELECT id, title, time_limit FROM topics WHERE id = ?");
        $stmtTopic->execute([$topic_id]);
        $topicInfo = $stmtTopic->fetch(PDO::FETCH_ASSOC);
        if (!$topicInfo) {
            echo json_encode(['status' => 'error', 'message' => 'Тема не найдена']);
            exit;
        }
        $stmtQ = $pdo->prepare("SELECT * FROM questions WHERE topic_id = ? ORDER BY id ASC");
        $stmtQ->execute([$topic_id]);
        $questions = $stmtQ->fetchAll(PDO::FETCH_ASSOC);
        foreach ($questions as &$q) {
            if (empty($q['type'])) {
                $q['type'] = 'single';
            }
            $q['id'] = (int)$q['id'];
            $q['topic_id'] = (int)$q['topic_id'];
        }
        $response = [
            "topic_info" => [
                "id" => (int)$topicInfo['id'],
                "title" => $topicInfo['title'],
                "time_limit" => (int)($topicInfo['time_limit'] ?? 10)
            ],
            "questions" => $questions
        ];
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
    } else {
        $stmt = $pdo->query("SELECT * FROM questions ORDER BY id ASC");
        $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($questions, JSON_UNESCAPED_UNICODE);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}