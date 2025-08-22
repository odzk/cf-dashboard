<?php
require_once __DIR__ . '/SSHManager.php';

class CronManager {
    private $db;
    private $sshManager;
    
    public function __construct($database) {
        $this->db = $database;
        // Don't fail if SSH2 is not available
        try {
            $this->sshManager = new SSHManager();
        } catch (Exception $e) {
            error_log("SSH Manager initialization failed: " . $e->getMessage());
        }
    }
    
    public function addCronJob($serverId, $name, $command, $schedule, $description = '') {
        try {
            $query = "INSERT INTO cron_jobs (server_id, name, command, schedule, description) 
                      VALUES (:server_id, :name, :command, :schedule, :description)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':server_id', $serverId, PDO::PARAM_INT);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':command', $command);
            $stmt->bindParam(':schedule', $schedule);
            $stmt->bindParam(':description', $description);
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error adding cron job: " . $e->getMessage());
            return false;
        }
    }
    
    public function getCronJobs($serverId = null, $activeOnly = true) {
        try {
            $query = "SELECT cj.*, s.name as server_name FROM cron_jobs cj 
                      JOIN servers s ON cj.server_id = s.id";
            
            $conditions = [];
            $params = [];
            
            if ($serverId) {
                $conditions[] = "cj.server_id = :server_id";
                $params[':server_id'] = $serverId;
            }
            
            if ($activeOnly) {
                $conditions[] = "cj.is_active = 1";
                $conditions[] = "s.status = 'active'";
            }
            
            if (!empty($conditions)) {
                $query .= " WHERE " . implode(" AND ", $conditions);
            }
            
            $query .= " ORDER BY cj.created_at DESC";
            
            $stmt = $this->db->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error getting cron jobs: " . $e->getMessage());
            return [];
        }
    }
    
    public function getStatistics() {
        try {
            $stats = [];
            
            $stmt = $this->db->query("SELECT COUNT(*) as total FROM cron_jobs");
            $stats['total_jobs'] = $stmt->fetch()['total'];
            
            $stmt = $this->db->query("SELECT COUNT(*) as active FROM cron_jobs WHERE is_active = 1");
            $stats['active_jobs'] = $stmt->fetch()['active'];
            
            return $stats;
        } catch (Exception $e) {
            error_log("Error getting statistics: " . $e->getMessage());
            return [];
        }
    }
    
    public function executeCronJob($cronJobId) {
        return ['success' => false, 'error' => 'SSH execution requires SSH2 extension'];
    }
    
    public function getCronExecutions($cronJobId = null, $limit = 50) {
        return [];
    }
    
    public function updateCronJobStatus($cronJobId, $isActive) {
        try {
            $query = "UPDATE cron_jobs SET is_active = :is_active WHERE id = :cron_job_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':cron_job_id', $cronJobId, PDO::PARAM_INT);
            $stmt->bindParam(':is_active', $isActive, PDO::PARAM_BOOL);
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error updating cron job status: " . $e->getMessage());
            return false;
        }
    }
    
    public function deleteCronJob($cronJobId) {
        try {
            $query = "DELETE FROM cron_jobs WHERE id = :cron_job_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':cron_job_id', $cronJobId, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error deleting cron job: " . $e->getMessage());
            return false;
        }
    }
}
?>
