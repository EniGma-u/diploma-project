<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
require 'db.php';
try {
    $query = "SELECT 
                c.*, 
                u.username as author_name,
                (SELECT COUNT(*) FROM topics t WHERE t.course_id = c.id) as tests_count
              FROM courses c
              LEFT JOIN users u ON c.author_id = u.id
              ORDER BY c.created_at DESC";
    $stmt = $pdo->query($query);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($courses, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) { 
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}