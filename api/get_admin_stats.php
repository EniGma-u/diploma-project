<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
require 'db.php';
try {
    $u = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $c = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
    $r = $pdo->query("SELECT COUNT(*) FROM test_results")->fetchColumn();
$sql = "SELECT 
            r.id, 
            u.username,
            t.title as topic_name, 
            r.score, 
            r.total_questions, 
            r.completed_at 
        FROM test_results r
        LEFT JOIN users u ON r.user_id = u.id
        LEFT JOIN topics t ON r.topic_id = t.id
        ORDER BY r.completed_at DESC";
    $stmt = $pdo->query($sql);
    $recent = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $pdo->query($sql);
    $recent = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode([
        "status" => "success",
        "summary" => [
            "total_users" => (int)$u,
            "total_courses" => (int)$c,
            "total_results" => (int)$r
        ],
        "recent" => $recent
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}