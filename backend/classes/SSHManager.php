<?php
class SSHManager {
    private $connection;
    
    public function __construct() {
        // Don't fail if SSH2 is not loaded, just log it
        if (!extension_loaded('ssh2')) {
            error_log("Warning: SSH2 extension is not loaded");
        }
    }
    
    public function connect($hostname, $port, $username, $password, $privateKey = null) {
        if (!extension_loaded('ssh2')) {
            throw new Exception("SSH2 extension is not available");
        }
        
        $this->connection = ssh2_connect($hostname, $port);
        
        if (!$this->connection) {
            throw new Exception("Failed to connect to SSH server: {$hostname}:{$port}");
        }
        
        $auth_success = false;
        
        if ($privateKey && file_exists($privateKey)) {
            $publicKey = $privateKey . '.pub';
            if (file_exists($publicKey)) {
                $auth_success = ssh2_auth_pubkey_file($this->connection, $username, $publicKey, $privateKey);
            }
        }
        
        if (!$auth_success && $password) {
            $auth_success = ssh2_auth_password($this->connection, $username, $password);
        }
        
        if (!$auth_success) {
            $this->disconnect();
            throw new Exception("SSH authentication failed for user: {$username}");
        }
        
        return true;
    }
    
    public function executeCommand($command, $timeout = 30) {
        if (!extension_loaded('ssh2')) {
            return [
                'output' => '',
                'error' => 'SSH2 extension not available',
                'execution_time' => 0,
                'status' => 'failed',
                'command' => $command,
                'timestamp' => date('Y-m-d H:i:s')
            ];
        }
        
        if (!$this->connection) {
            throw new Exception("No SSH connection established");
        }
        
        $start_time = microtime(true);
        $stream = ssh2_exec($this->connection, $command);
        
        if (!$stream) {
            throw new Exception("Failed to execute command: {$command}");
        }
        
        $errorStream = ssh2_fetch_stream($stream, SSH2_STREAM_STDERR);
        
        stream_set_blocking($stream, true);
        stream_set_blocking($errorStream, true);
        
        $output = stream_get_contents($stream);
        $error = stream_get_contents($errorStream);
        $execution_time = microtime(true) - $start_time;
        
        fclose($stream);
        fclose($errorStream);
        
        return [
            'output' => $output ?: '',
            'error' => $error ?: '',
            'execution_time' => round($execution_time, 4),
            'status' => empty($error) ? 'success' : 'failed',
            'command' => $command,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    public function testConnection() {
        if (!extension_loaded('ssh2')) {
            return [
                'output' => '',
                'error' => 'SSH2 extension not available',
                'execution_time' => 0,
                'status' => 'failed',
                'command' => 'connection_test',
                'timestamp' => date('Y-m-d H:i:s')
            ];
        }
        
        try {
            return $this->executeCommand('echo "SSH connection test successful"');
        } catch (Exception $e) {
            return [
                'output' => '',
                'error' => $e->getMessage(),
                'execution_time' => 0,
                'status' => 'failed',
                'command' => 'connection_test',
                'timestamp' => date('Y-m-d H:i:s')
            ];
        }
    }
    
    public function getSystemInfo() {
        if (!extension_loaded('ssh2')) {
            return ['error' => 'SSH2 extension not available'];
        }
        
        $commands = [
            'hostname' => 'hostname',
            'uptime' => 'uptime',
            'disk_usage' => 'df -h /',
            'memory' => 'free -h'
        ];
        
        $info = [];
        foreach ($commands as $key => $command) {
            try {
                $result = $this->executeCommand($command);
                $info[$key] = $result['status'] === 'success' ? trim($result['output']) : 'N/A';
            } catch (Exception $e) {
                $info[$key] = 'Error: ' . $e->getMessage();
            }
        }
        
        return $info;
    }
    
    public function disconnect() {
        if ($this->connection && extension_loaded('ssh2')) {
            ssh2_disconnect($this->connection);
            $this->connection = null;
        }
    }
    
    public function __destruct() {
        $this->disconnect();
    }
}
?>
