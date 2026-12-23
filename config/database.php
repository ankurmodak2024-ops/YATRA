<?php
$host = "localhost";
$dbname = "yatra_db";
$username = "root";
$password = "";

$pdo = null;
$dbError = "";

try {
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 3,
    ];

    try {
        $pdo = new PDO(
            "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
            $username,
            $password,
            $options
        );
    } catch (PDOException $inner) {
        // If database does not exist yet (SQLSTATE[HY000] [1049]), create it automatically
        $rootPdo = new PDO(
            "mysql:host=$host;charset=utf8mb4",
            $username,
            $password,
            $options
        );
        $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $rootPdo->exec("USE `$dbname`");
        $pdo = $rootPdo;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS train_bookings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_ref VARCHAR(32) NOT NULL UNIQUE,
            order_id VARCHAR(64) NOT NULL,
            payment_id VARCHAR(64) NOT NULL,
            train_no VARCHAR(16) NOT NULL,
            train_name VARCHAR(150) NOT NULL,
            from_code VARCHAR(16) NOT NULL,
            to_code VARCHAR(16) NOT NULL,
            journey_date DATE NOT NULL,
            coach_class VARCHAR(16) NOT NULL,
            quota VARCHAR(16) NOT NULL,
            passengers INT NOT NULL DEFAULT 1,
            total_amount DECIMAL(10,2) NOT NULL,
            passenger_name VARCHAR(120) NOT NULL,
            passenger_email VARCHAR(190) NOT NULL,
            passenger_phone VARCHAR(20) NOT NULL,
            payment_status VARCHAR(24) NOT NULL DEFAULT 'PAID',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (PDOException $e) {
    $pdo = null;
    $dbError = "Database connection failed. Please ensure MySQL is running.";
}
