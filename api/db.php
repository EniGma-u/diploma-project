<?php
$host = 'sql301.infinityfree.com';
$db = 'if0_42105667_webtest';
$user = 'if0_42105667';
$pass = 'Oj4mceyr6KBeAf';

$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

try {
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo 'Ошибка подключения: ' . $e->getMessage();
}
?>