<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$response = ['status' => 'testing'];

// Test 1: PHP extensions
$response['extensions'] = [
    'pdo' => extension_loaded('pdo'),
    'pdo_mysql' => extension_loaded('pdo_mysql'),
    'ssh2' => extension_loaded('ssh2')
];

// Test 2: Database
try {
    require_once __DIR__ . '/config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->query("SELECT COUNT(*) as count FROM servers");
    $result = $stmt->fetch();
    
    $response['database'] = 'connected';
    $response['server_count'] = $result['count'];
    
} catch (Exception $e) {
    $response['database'] = 'failed: ' . $e->getMessage();
}

// Test 3: Classes
try {
    require_once __DIR__ . '/classes/SSHManager.php';
    require_once __DIR__ . '/classes/CronManager.php';
    
    $cronManager = new CronManager($conn);
    $response['classes'] = 'loaded';
    
} catch (Exception $e) {
    $response['classes'] = 'failed: ' . $e->getMessage();
}

$response['timestamp'] = date('Y-m-d H:i:s');

echo json_encode($response, JSON_PRETTY_PRINT);
?>
