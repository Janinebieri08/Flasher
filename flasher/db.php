<?php
$host = 'localhost';
$port = '3306';
$dbname = 'isabel-gaechter_';
$user = 'flasher';
$pass = 'G8i@1y5ycv%yWXhk';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Verbindung zur Datenbank fehlgeschlagen: ' . htmlspecialchars($e->getMessage()));
}
