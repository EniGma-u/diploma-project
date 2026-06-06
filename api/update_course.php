<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }
require 'db.php';
$data = json_decode(file_get_contents("php://input"), true);
if (!empty($data['id'])) {
    try {
        $stmt = $pdo->prepare("UPDATE courses SET title = ?, category = ?, description = ? WHERE id = ?");
        $stmt->execute([
            $data['title'],
            $data['category'],
            $data['description'],
            $data['id']
        ]);
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'error' => 'ID курса не указан']);
}