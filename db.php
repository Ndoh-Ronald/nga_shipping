<?php
// db.php - PDO connection
$DB_HOST = '127.0.0.1';
$DB_PORT = '3306';
$DB_NAME = 'nga_marine';
$DB_USER = 'root';   // ✅ default MySQL user
$DB_PASS = '';       // ✅ no password for localhost setups

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4", 
        $DB_USER, 
        $DB_PASS, 
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('DB Connection failed: ' . $e->getMessage());
}
