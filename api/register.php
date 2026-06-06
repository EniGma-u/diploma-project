<?php
// 1. Заголовки ДОЛЖНЫ быть в самом верху
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}
require 'db.php';
$data = json_decode(file_get_contents("php://input"), true);
$user = isset($data['username']) ? trim($data['username']) : '';
$pass = isset($data['password']) ? trim($data['password']) : '';
if (empty($user) || empty($pass)) {
    echo json_encode(["status" => "error", "message" => "Логин и пароль обязательны"]);
    exit;
}
try {
    $hashed = password_hash($pass, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
    $stmt->execute([$user, $hashed]);
    echo json_encode(["status" => "success"]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}