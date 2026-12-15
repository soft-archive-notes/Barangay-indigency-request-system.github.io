<?php

// EXAMPLE ONLY. Copy this to database.php and fill in your own details.
// Never upload database.php to GitHub.

$host = "your-mysql-hostname";
$dbname = "your-database-name";
$username = "your-database-username";
$password = "your-database-password";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Database connection failed.");
}
