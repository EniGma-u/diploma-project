<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
require 'db.php';
$data = json_decode(file_get_contents("php://input"), true);
if (isset($data['user_id'], $data['topic_id'], $data['score'], $data['total'])) {
    try {
        // Начинаем транзакцию для безопасности данных
        $pdo->beginTransaction();
        // 1. Сохраняем результат теста
        $stmtResult = $pdo->prepare("INSERT INTO test_results (user_id, topic_id, score, total_questions) VALUES (?, ?, ?, ?)");
        $stmtResult->execute([
            $data['user_id'],
            $data['topic_id'],
            $data['score'],
            $data['total']
        ]);
        // 2. ГЕЙМИФИКАЦИЯ: Начисляем опыт (XP)
        // Формула: 10 XP за каждый правильный ответ
        $xp_to_add = intval($data['score']) * 10;  
        $stmtUser = $pdo->prepare("UPDATE users SET exp = exp + ? WHERE id = ?");
        $stmtUser->execute([$xp_to_add, $data['user_id']]);
        // 3. Получаем обновленные данные пользователя (чтобы вернуть на фронтенд)
        $stmtInfo = $pdo->prepare("SELECT exp FROM users WHERE id = ?");
        $stmtInfo->execute([$data['user_id']]);
        $userInfo = $stmtInfo->fetch(PDO::FETCH_ASSOC);
        // Фиксируем изменения в БД
        $pdo->commit();
        echo json_encode([
            "status" => "success", 
            "message" => "Результат сохранен, опыт начислен",
            "earned_xp" => $xp_to_add,
            "current_total_xp" => $userInfo['exp']
        ], JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        // Если что-то пошло не так — отменяем все изменения
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Неполные данные"]);
}