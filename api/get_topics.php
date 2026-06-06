<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');
require 'db.php';
try {
    $stmt = $pdo->query("SELECT * FROM topics");
    $topics = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($topics, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}