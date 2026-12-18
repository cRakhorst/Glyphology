<?php

class Database
{
    public static function connect(): PDO
    {
        $conn = null;
        $config = require ROOT_PATH . "/config/database.php";
        try {
            $conn = new PDO(
                "mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4",
                $config['username'],
                $config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            throw new PDOException("connection failed: " . $e->getmessage());
        }
        return $conn;
    }
}