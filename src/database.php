<?php
/**
 * Database Connection for SQL Server
 * Sử dụng driver sqlsrv cho PHP
 */

require_once __DIR__ . '/../config/db_config.php';

class Database {
    private static ?Database $instance = null;
    private $conn;

    private function __construct() {
        $serverName = SERVER_NAME;
        $connectionOptions = [
            "Database" => DB_NAME,
            "Uid" => DB_USER,
            "PWD" => DB_PASS,
            "CharacterSet" => DB_CHARSET,
            "TrustServerCertificate" => true
        ];

        $this->conn = sqlsrv_connect($serverName, $connectionOptions);

        if ($this->conn === false) {
            $errors = sqlsrv_errors();
            $errorMsg = "Kết nối database thất bại: ";
            if ($errors) {
                foreach ($errors as $error) {
                    $errorMsg .= $error['message'] . " ";
                }
            }
            die($errorMsg);
        }
    }

    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->conn;
    }

    /**
     * Thực thi query SELECT và trả về kết quả
     */
    public function query(string $sql, array $params = []): array {
        $stmt = sqlsrv_query($this->conn, $sql, $params);
        
        if ($stmt === false) {
            $errors = sqlsrv_errors();
            throw new Exception("Query failed: " . print_r($errors, true));
        }

        $results = [];
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $results[] = $row;
        }
        
        sqlsrv_free_stmt($stmt);
        return $results;
    }

    /**
     * Thực thi query INSERT, UPDATE, DELETE
     */
    public function execute(string $sql, array $params = []): bool {
        $stmt = sqlsrv_query($this->conn, $sql, $params);
        
        if ($stmt === false) {
            $errors = sqlsrv_errors();
            throw new Exception("Execute failed: " . print_r($errors, true));
        }
        
        sqlsrv_free_stmt($stmt);
        return true;
    }

    /**
     * Lấy số dòng bị ảnh hưởng
     */
    public function rowsAffected($stmt): int {
        return sqlsrv_rows_affected($stmt);
    }

    public function __destruct() {
        if ($this->conn) {
            sqlsrv_close($this->conn);
        }
    }
}

// Hàm helper để lấy connection nhanh
function getDB() {
    return Database::getInstance()->getConnection();
}

function db(): Database {
    return Database::getInstance();
}
