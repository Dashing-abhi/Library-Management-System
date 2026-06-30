<?php
// Database Connection Class
class Database {
    private $host = DB_HOST;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $dbname = DB_NAME;
    
    public $conn;
    
    public function __construct() {
        $this->connect();
    }
    
    // Create database connection
    private function connect() {
        try {
            $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->dbname);
            
            if ($this->conn->connect_error) {
                throw new Exception("Connection failed: " . $this->conn->connect_error);
            }
            
            // Set charset
            $this->conn->set_charset("utf8");
            
        } catch (Exception $e) {
            die("Database connection error: " . $e->getMessage());
        }
    }
    
    // Prepare statement
    public function prepare($sql) {
        return $this->conn->prepare($sql);
    }
    
    // Execute query
    public function query($sql) {
        return $this->conn->query($sql);
    }
    
    // Get last insert ID
    public function lastInsertId() {
        return $this->conn->insert_id;
    }
    
    // Escape string
    public function escape($string) {
        return $this->conn->real_escape_string($string);
    }
    
    // Close connection
    public function close() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
    
    // Begin transaction
    public function beginTransaction() {
        $this->conn->begin_transaction();
    }
    
    // Commit transaction
    public function commit() {
        $this->conn->commit();
    }
    
    // Rollback transaction
    public function rollback() {
        $this->conn->rollback();
    }
}

// Create database instance
$database = new Database();
?>
