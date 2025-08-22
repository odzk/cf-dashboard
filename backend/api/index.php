<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/SSHManager.php';
require_once __DIR__ . '/../classes/CronManager.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    $cronManager = new CronManager($db);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed', 'message' => $e->getMessage()]);
    exit;
}

$request = $_SERVER['REQUEST_URI'];
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($request, PHP_URL_PATH);

$path = str_replace('/backend/api', '', $path);
$path = rtrim($path, '/');

$pathSegments = array_filter(explode('/', $path));
$endpoint = $pathSegments[0] ?? '';

$input = json_decode(file_get_contents('php://input'), true) ?? [];

function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

function sendError($message, $statusCode = 400, $details = null) {
    $error = ['error' => $message];
    if ($details) {
        $error['details'] = $details;
    }
    sendResponse($error, $statusCode);
}

function validateRequired($data, $required) {
    $missing = [];
    foreach ($required as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            $missing[] = $field;
        }
    }
    if (!empty($missing)) {
        sendError('Missing required fields: ' . implode(', ', $missing), 400);
    }
}

try {
    switch ($endpoint) {
        
        case 'servers':
            if ($method === 'GET') {
                $stmt = $db->query("SELECT id, name, hostname, ssh_port, ssh_username, cpanel_username, status, created_at FROM servers ORDER BY name");
                sendResponse($stmt->fetchAll(PDO::FETCH_ASSOC));
                
            } elseif ($method === 'POST') {
                validateRequired($input, ['name', 'hostname', 'ssh_username']);
                
                $query = "INSERT INTO servers (name, hostname, ssh_port, ssh_username, ssh_password, ssh_key_path, cpanel_username, cpanel_password) 
                          VALUES (:name, :hostname, :ssh_port, :ssh_username, :ssh_password, :ssh_key_path, :cpanel_username, :cpanel_password)";
                
                $stmt = $db->prepare($query);
                $stmt->execute([
                    ':name' => $input['name'],
                    ':hostname' => $input['hostname'],
                    ':ssh_port' => $input['ssh_port'] ?? 22,
                    ':ssh_username' => $input['ssh_username'],
                    ':ssh_password' => $input['ssh_password'] ?? '',
                    ':ssh_key_path' => $input['ssh_key_path'] ?? '',
                    ':cpanel_username' => $input['cpanel_username'] ?? '',
                    ':cpanel_password' => $input['cpanel_password'] ?? ''
                ]);
                
                sendResponse(['success' => true, 'server_id' => $db->lastInsertId()], 201);
            }
            break;
            
        case 'cron-jobs':
            if ($method === 'GET') {
                $serverId = $_GET['server_id'] ?? null;
                $jobs = $cronManager->getCronJobs($serverId);
                sendResponse($jobs);
                
            } elseif ($method === 'POST') {
                validateRequired($input, ['server_id', 'name', 'command', 'schedule']);
                
                $result = $cronManager->addCronJob(
                    $input['server_id'],
                    $input['name'],
                    $input['command'],
                    $input['schedule'],
                    $input['description'] ?? ''
                );
                
                if ($result) {
                    sendResponse(['success' => true, 'message' => 'Cron job created successfully'], 201);
                } else {
                    sendError('Failed to create cron job', 500);
                }
            }
            break;
            
        case 'execute-cron':
            if ($method === 'POST') {
                validateRequired($input, ['cron_job_id']);
                
                $result = $cronManager->executeCronJob($input['cron_job_id']);
                
                if ($result['success']) {
                    sendResponse($result);
                } else {
                    sendError($result['error'], 500, $result);
                }
            }
            break;
            
        case 'executions':
            if ($method === 'GET') {
                $cronJobId = $_GET['cron_job_id'] ?? null;
                $limit = $_GET['limit'] ?? 50;
                $executions = $cronManager->getCronExecutions($cronJobId, $limit);
                sendResponse($executions);
            }
            break;
            
        case 'ssh-command':
            if ($method === 'POST') {
                validateRequired($input, ['server_id', 'command']);
                
                $stmt = $db->prepare("SELECT * FROM servers WHERE id = :id");
                $stmt->execute([':id' => $input['server_id']]);
                $server = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$server) {
                    sendError('Server not found', 404);
                }
                
                if ($server['status'] !== 'active') {
                    sendError('Server is not active', 400);
                }
                
                $sshManager = new SSHManager();
                
                try {
                    $sshManager->connect(
                        $server['hostname'],
                        $server['ssh_port'],
                        $server['ssh_username'],
                        $server['ssh_password'],
                        $server['ssh_key_path']
                    );
                    
                    $result = $sshManager->executeCommand($input['command']);
                    $sshManager->disconnect();
                    
                    $logStmt = $db->prepare("INSERT INTO ssh_logs (server_id, command, output, status, execution_time) 
                                           VALUES (:server_id, :command, :output, :status, :execution_time)");
                    $logStmt->execute([
                        ':server_id' => $input['server_id'],
                        ':command' => $input['command'],
                        ':output' => $result['output'] . ($result['error'] ? "\nERROR: " . $result['error'] : ''),
                        ':status' => $result['status'],
                        ':execution_time' => $result['execution_time']
                    ]);
                    
                    sendResponse($result);
                    
                } catch (Exception $e) {
                    sendError('SSH execution failed: ' . $e->getMessage(), 500);
                }
            }
            break;
            
        case 'ssh-logs':
            if ($method === 'GET') {
                $serverId = $_GET['server_id'] ?? null;
                $limit = $_GET['limit'] ?? 50;
                
                $query = "SELECT sl.*, s.name as server_name 
                          FROM ssh_logs sl 
                          JOIN servers s ON sl.server_id = s.id";
                
                if ($serverId) {
                    $query .= " WHERE sl.server_id = :server_id";
                }
                
                $query .= " ORDER BY sl.executed_at DESC LIMIT :limit";
                
                $stmt = $db->prepare($query);
                
                if ($serverId) {
                    $stmt->bindValue(':server_id', $serverId, PDO::PARAM_INT);
                }
                
                $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
                $stmt->execute();
                
                sendResponse($stmt->fetchAll(PDO::FETCH_ASSOC));
            }
            break;
            
        case 'statistics':
        case 'stats':
            if ($method === 'GET') {
                $stats = $cronManager->getStatistics();
                
                $serverStats = $db->query("SELECT 
                    COUNT(*) as total_servers,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_servers
                    FROM servers")->fetch();
                
                $stats = array_merge($stats, $serverStats);
                
                sendResponse($stats);
            }
            break;
            
        case 'test-connection':
            if ($method === 'POST') {
                validateRequired($input, ['server_id']);
                
                $stmt = $db->prepare("SELECT * FROM servers WHERE id = :id");
                $stmt->execute([':id' => $input['server_id']]);
                $server = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$server) {
                    sendError('Server not found', 404);
                }
                
                $sshManager = new SSHManager();
                
                try {
                    $sshManager->connect(
                        $server['hostname'],
                        $server['ssh_port'],
                        $server['ssh_username'],
                        $server['ssh_password'],
                        $server['ssh_key_path']
                    );
                    
                    $result = $sshManager->testConnection();
                    $sysInfo = $sshManager->getSystemInfo();
                    $sshManager->disconnect();
                    
                    sendResponse([
                        'connection' => $result,
                        'system_info' => $sysInfo,
                        'server' => $server['name']
                    ]);
                    
                } catch (Exception $e) {
                    sendError('Connection test failed: ' . $e->getMessage(), 500);
                }
            }
            break;
            
        case 'health':
        case '':
            if ($method === 'GET') {
                $health = [
                    'status' => 'healthy',
                    'timestamp' => date('Y-m-d H:i:s'),
                    'version' => '1.0.0',
                    'services' => [
                        'database' => $database->testConnection(),
                        'ssh2' => extension_loaded('ssh2')
                    ]
                ];
                
                sendResponse($health);
            }
            break;
            
        case 'cron-job':
            $jobId = $pathSegments[1] ?? null;
            
            if (!$jobId) {
                sendError('Cron job ID required', 400);
            }
            
            if ($method === 'PUT') {
                validateRequired($input, ['is_active']);
                
                $result = $cronManager->updateCronJobStatus($jobId, $input['is_active']);
                
                if ($result) {
                    sendResponse(['success' => true, 'message' => 'Cron job updated']);
                } else {
                    sendError('Failed to update cron job', 500);
                }
                
            } elseif ($method === 'DELETE') {
                $result = $cronManager->deleteCronJob($jobId);
                
                if ($result) {
                    sendResponse(['success' => true, 'message' => 'Cron job deleted']);
                } else {
                    sendError('Failed to delete cron job', 500);
                }
            }
            break;
            
        default:
            sendError('Endpoint not found: ' . $endpoint, 404);
    }
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    sendError('Database error occurred', 500);
    
} catch (Exception $e) {
    error_log("General error: " . $e->getMessage());
    sendError('An error occurred: ' . $e->getMessage(), 500);
}
?>
