<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
require 'db.php';
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($course_id === 0) {
    echo json_encode(['error' => 'Некорректный ID курса']);
    exit;
}
try {
    $stmt_course = $pdo->prepare("SELECT c.*, u.username as author_name 
                                  FROM courses c 
                                  LEFT JOIN users u ON c.author_id = u.id 
                                  WHERE c.id = ?");
    $stmt_course->execute([$course_id]);
    $course = $stmt_course->fetch(PDO::FETCH_ASSOC);
    if (!$course) {
        echo json_encode(['error' => 'Курс не найден']);
        exit;
    }
    $stmt_topics = $pdo->prepare("SELECT id, title, description, time_limit 
                                  FROM topics 
                                  WHERE course_id = ? 
                                  ORDER BY id ASC");
    $stmt_topics->execute([$course_id]);
    $topics = $stmt_topics->fetchAll(PDO::FETCH_ASSOC);
    $course['topics'] = $topics;
    echo json_encode($course, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
