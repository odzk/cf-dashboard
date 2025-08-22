<?php
class Database {
    private $host = 'localhost';
    private $db_name = 'cpanel_dashboard';
    private $username = 'dashboard_user';
    private $password = 'dashboard_password';
    private $conn;

    public function getConnection() {
        $this->conn = null;
        
        if (!extension_loaded('pdo_mysql')) {
            throw new Exception("PDO MySQL extension is not loaded");
        }
        
        // Try multiple connection methods
        $connection_attempts = [
            // Method 1: TCP connection
            "mysql:host=127.0.0.1;port=3306;dbname=" . $this->db_name . ";charset=utf8mb4",
            // Method 2: localhost
            "mysql:host=localhost;dbname=" . $this->db_name . ";charset=utf8mb4",
            // Method 3: explicit socket
            "mysql:unix_socket=/var/run/mysqld/mysqld.sock;dbname=" . $this->db_name . ";charset=utf8mb4"
        ];
        
        $last_error = '';
        
        foreach ($connection_attempts as $dsn) {
            try {
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 5
                ];
                
                $this->conn = new PDO($dsn, $this->username, $this->password, $options);
                
                // Test the connection
                $this->conn->query("SELECT 1");
                
                // If we get here, connection worked
                error_log("Database connected successfully using: " . $dsn);
                break;
                
            } catch(PDOException $exception) {
                $last_error = $exception->getMessage();
                error_log("Database connection attempt failed with DSN $dsn: " . $last_error);
                continue;
            }
        }
        
        if (!$this->conn) {
            $error_msg = "Database connection failed after all attempts. Last error: " . $last_error;
            error_log($error_msg);
            throw new Exception($error_msg);
        }
        
        return $this->conn;
    }
    
    public function testConnection() {
        try {
            $conn = $this->getConnection();
            $stmt = $conn->query("SELECT 1");
            return $stmt !== false;
        } catch(Exception $e) {
            error_log("Database test failed: " . $e->getMessage());
            return false;
        }
    }
}
?>
