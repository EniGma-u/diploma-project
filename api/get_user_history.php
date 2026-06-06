<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
require 'db.php';
$user_id = $_GET['user_id'] ?? null;
if (!$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'User ID is required']);
    exit;
}
try {
    $stmt = $pdo->prepare("
        SELECT r.*, t.title as topic_title 
        FROM user_results r
        JOIN topics t ON r.topic_id = t.id
        WHERE r.user_id = ?
        ORDER BY r.passed_at DESC
    ");
    $stmt->execute([$user_id]);
    $results = $stmt->fetchAll();
    echo json_encode($results);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}