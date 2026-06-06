<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
require 'db.php';
$data = json_decode(file_get_contents("php://input"), true);
if (!empty($data['title']) && !empty($data['author_id'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO courses (title, description, author_id, image_url, category) VALUES (?, ?, ?, ?, ?)");   
        $stmt->execute([
            $data['title'],
            $data['description'] ?? '',
            $data['author_id'],
            $data['image_url'] ?? 'https://via.placeholder.com/300x180?text=Course',
            $data['category'] ?? 'Общее'
        ]);
        echo json_encode(['status' => 'success', 'message' => 'Курс успешно создан', 'id' => $pdo->lastInsertId()]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Не все поля заполнены']);
}