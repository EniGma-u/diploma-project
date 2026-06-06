<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
require 'db.php';
try {
    $sql = "SELECT 
                r.id, 
                u.username, 
                t.title as topic_name, 
                r.score, 
                r.total_questions, 
                r.completed_at 
            FROM test_results r
            JOIN users u ON r.user_id = u.id
            JOIN topics t ON r.topic_id = t.id
            ORDER BY r.completed_at DESC";
    $stmt = $pdo->query($sql);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($results);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}