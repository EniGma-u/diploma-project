<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=utf-8");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
require 'db.php';
$data = json_decode(file_get_contents('php://input'), true);
$user = trim($data['username'] ?? '');
$pass = trim($data['password'] ?? '');
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$user]);
$foundUser = $stmt->fetch(PDO::FETCH_ASSOC);
if ($foundUser && password_verify($pass, $foundUser['password'])) {
    unset($foundUser['password']);
    echo json_encode([
        'status' => 'success',
        'user' => $foundUser
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Неверный логин или пароль']);
}