<?php
$host = 'localhost';
$dbname = 'isabel-gaechter_';
$user = 'root';
$pass = '209jd3Z~b';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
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
