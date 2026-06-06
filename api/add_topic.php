<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }
require 'db.php';
$data = json_decode(file_get_contents("php://input"), true);
if (!empty($data['title']) && !empty($data['course_id'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO topics (title, course_id, time_limit) VALUES (?, ?, ?)");
        $stmt->execute([
            $data['title'],
            $data['course_id'],
            $data['time_limit'] ?? 10
        ]);
        echo json_encode(['status' => 'success', 'id' => $pdo->lastInsertId()]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'error' => 'Missing title or course_id']);
}