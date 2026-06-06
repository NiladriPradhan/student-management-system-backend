<?php
// config/db.php - Alternative simple database connection

function getDBConnection(): \PDO {
    static $conn = null;
    
    if ($conn === null) {
        $host = 'localhost';
        $dbname = 'student_management_system';
        $username = 'root';
        $password = '';
        
        try {
            $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
            $conn = new \PDO($dsn, $username, $password);
            $conn->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $conn->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    return $conn;
}