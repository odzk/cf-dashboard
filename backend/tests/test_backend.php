<?php
// Backend Test Script

echo "🧪 Testing Backend Components...\n\n";

// Test 1: Database Connection
echo "1. Testing Database Connection:\n";
try {
    require_once __DIR__ . '/../config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    echo "   ✅ Database connection successful\n";
} catch (Exception $e) {
    echo "   ❌ Database connection failed: " . $e->getMessage() . "\n";
}

// Test 2: SSH2 Extension
echo "\n2. Testing SSH2 Extension:\n";
if (extension_loaded('ssh2')) {
    echo "   ✅ SSH2 extension is loaded\n";
} else {
    echo "   ❌ SSH2 extension is not loaded\n";
}

// Test 3: SSH Manager
echo "\n3. Testing SSH Manager Class:\n";
try {
    require_once __DIR__ . '/../classes/SSHManager.php';
    $sshManager = new SSHManager();
    echo "   ✅ SSH Manager class loaded successfully\n";
} catch (Exception $e) {
    echo "   ❌ SSH Manager class failed: " . $e->getMessage() . "\n";
}

// Test 4: Cron Manager
echo "\n4. Testing Cron Manager Class:\n";
try {
    require_once __DIR__ . '/../classes/CronManager.php';
    $cronManager = new CronManager($conn);
    echo "   ✅ Cron Manager class loaded successfully\n";
} catch (Exception $e) {
    echo "   ❌ Cron Manager class failed: " . $e->getMessage() . "\n";
}

// Test 5: API Health Check
echo "\n5. Testing API Health Check:\n";
$health = @file_get_contents('http://localhost/backend/api/health');
if ($health) {
    $data = json_decode($health, true);
    if ($data && $data['status'] === 'healthy') {
        echo "   ✅ API health check passed\n";
    } else {
        echo "   ❌ API health check failed\n";
    }
} else {
    echo "   ❌ Could not reach API endpoint\n";
}

echo "\n🏁 Backend testing completed!\n";
?>
