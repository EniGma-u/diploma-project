<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
require 'db.php';
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
if ($user_id > 0) {
    try {
        $sql = "SELECT 
            r.id, 
            COALESCE(t.title, 'Удаленный тест') as topic_name, 
            r.score, 
            r.total_questions, 
            r.completed_at 
        FROM test_results r
        LEFT JOIN topics t ON r.topic_id = t.id
        WHERE r.user_id = ?
        ORDER BY r.completed_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode($results);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
} else {
    echo json_encode([]);
}