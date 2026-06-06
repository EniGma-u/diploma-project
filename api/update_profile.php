<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
require 'db.php';
$data = json_decode(file_get_contents("php://input"), true);
if (isset($data['user_id'], $data['username'])) {
    $user_id = intval($data['user_id']);
    $username = trim($data['username']);

    if (empty($username)) {
        echo json_encode(["status" => "error", "message" => "Имя не может быть пустым"]);
        exit;
    }
    try {
        $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
        $stmt->execute([$username, $user_id]);

        echo json_encode(["status" => "success", "message" => "Профиль обновлен"]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Неполные данные"]);
}