<?php
/**
 * Database Connection Class
 */

require_once __DIR__ . '/config.php';

class Database {
    private $conn;
    private $result;
    
    public function __construct() {
        $this->connect();
    }
    
    public function connect() {
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        
        if ($this->conn->connect_error) {
            die('Connection Failed: ' . $this->conn->connect_error);
        }
        
        $this->conn->set_charset("utf8");
        return $this->conn;
    }
    
    public function query($sql) {
        $this->result = $this->conn->query($sql);
        
        if (!$this->result) {
            return false;
        }
        
        return $this;
    }
    
    public function prepare($sql) {
        return $this->conn->prepare($sql);
    }
    
    public function execute($stmt) {
        return $stmt->execute();
    }
    
    public function fetch($result = null) {
        $result = $result ?? $this->result;
        return $result->fetch_assoc();
    }
    
    public function fetchAll($result = null) {
        $result = $result ?? $this->result;
        $data = [];
        
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        
        return $data;
    }
    
    public function fetchOne($result = null) {
        $result = $result ?? $this->result;
        return $result->fetch_object();
    }
    
    public function numRows($result = null) {
        $result = $result ?? $this->result;
        return $result->num_rows;
    }
    
    public function insertId() {
        return $this->conn->insert_id;
    }
    
    public function affectedRows() {
        return $this->conn->affected_rows;
    }
    
    public function error() {
        return $this->conn->error;
    }
    
    public function beginTransaction() {
        return $this->conn->begin_transaction();
    }
    
    public function commit() {
        return $this->conn->commit();
    }
    
    public function rollback() {
        return $this->conn->rollback();
    }
    
    public function escapeString($string) {
        return $this->conn->real_escape_string($string);
    }
    
    public function close() {
        return $this->conn->close();
    }
}
