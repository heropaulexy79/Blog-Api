<?php
namespace App;

use PDO;
use PDOException;

class Database {
    private $conn;

    public function __construct() {
        $dotenv = parse_ini_file(__DIR__ . '/../.env');
        $host = $dotenv['DB_HOST'];
        $db   = $dotenv['DB_NAME'];
        $user = $dotenv['DB_USER'];
        $pass = $dotenv['DB_PASS'];

        try {
            $this->conn = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            die("DB Connection failed: " . $e->getMessage());
        }
    }

    public function getConnection() {
        return $this->conn;
    }
}
