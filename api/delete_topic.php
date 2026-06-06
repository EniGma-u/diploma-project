<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
require 'db.php';
$data = json_decode(file_get_contents('php://input'), true);
$topic_id = isset($data['id']) ? intval($data['id']) : null;
if (!$topic_id) {
    echo json_encode(['status' => 'error', 'message' => 'ID темы не передан']);
    exit;
}
try {
    $pdo->beginTransaction();
    $stmt1 = $pdo->prepare("DELETE FROM questions WHERE topic_id = ?");
    $stmt1->execute([$topic_id]);
    $stmt2 = $pdo->prepare("DELETE FROM topics WHERE id = ?");
    $stmt2->execute([$topic_id]);
    $pdo->commit();
    echo json_encode(['status' => 'success']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}