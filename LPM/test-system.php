<?php
/**
 * System Test Script for LPM University System
 * This script will test various system components and configurations
 */

echo "LPM University System - System Test\n";
echo "====================================\n\n";

$testsPassed = 0;
$testsFailed = 0;
$testResults = [];

// Test 1: PHP Version
echo "1. Testing PHP Version... ";
if (version_compare(PHP_VERSION, '8.0.0', '>=')) {
    echo "✓ PASSED (PHP " . PHP_VERSION . ")\n";
    $testsPassed++;
    $testResults['php_version'] = ['status' => 'passed', 'value' => PHP_VERSION];
} else {
    echo "✗ FAILED (PHP " . PHP_VERSION . " - Requires 8.0+)\n";
    $testsFailed++;
    $testResults['php_version'] = ['status' => 'failed', 'value' => PHP_VERSION];
}

// Test 2: Required PHP Extensions
echo "\n2. Testing Required PHP Extensions:\n";
$requiredExtensions = ['pdo', 'pdo_mysql', 'mbstring', 'openssl', 'gd', 'json', 'curl', 'session'];
$extensionResults = [];

foreach ($requiredExtensions as $ext) {
    echo "   - $ext... ";
    if (extension_loaded($ext)) {
        echo "✓\n";
        $extensionResults[$ext] = 'loaded';
    } else {
        echo "✗ MISSING\n";
        $extensionResults[$ext] = 'missing';
        $testsFailed++;
    }
}

$allExtensionsLoaded = !in_array('missing', $extensionResults);
if ($allExtensionsLoaded) {
    $testsPassed++;
    echo "   Result: ✓ All required extensions loaded\n";
} else {
    echo "   Result: ✗ Some extensions missing\n";
}

// Test 3: Configuration Files
echo "\n3. Testing Configuration Files:\n";
$configFiles = [
    'config/config.php' => 'Configuration file',
    'includes/functions.php' => 'Functions file',
    'includes/auth_functions.php' => 'Auth functions file',
    'database/lpm_university.sql' => 'Database schema file'
];

$configResults = [];
foreach ($configFiles as $file => $description) {
    echo "   - $description ($file)... ";
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "✓ EXISTS\n";
        $configResults[$file] = 'exists';
        $testsPassed++;
    } else {
        echo "✗ MISSING\n";
        $configResults[$file] = 'missing';
        $testsFailed++;
    }
}

// Test 4: Directory Permissions
echo "\n4. Testing Directory Permissions:\n";
$directories = [
    'uploads' => 'Upload directory',
    'cache' => 'Cache directory',
    'logs' => 'Logs directory',
    'assets/css' => 'CSS assets directory',
    'assets/js' => 'JS assets directory'
];

$dirResults = [];
foreach ($directories as $dir => $description) {
    echo "   - $description ($dir)... ";
    $fullPath = __DIR__ . '/' . $dir;
    
    if (!is_dir($fullPath)) {
        echo "✗ DIRECTORY NOT FOUND\n";
        $dirResults[$dir] = 'not_found';
        $testsFailed++;
        continue;
    }
    
    if (is_writable($fullPath)) {
        echo "✓ WRITABLE\n";
        $dirResults[$dir] = 'writable';
        $testsPassed++;
    } else {
        echo "✗ NOT WRITABLE\n";
        $dirResults[$dir] = 'not_writable';
        $testsFailed++;
    }
}

// Test 5: Database Connection
echo "\n5. Testing Database Connection... ";
try {
    if (file_exists(__DIR__ . '/config/config.php')) {
        require_once __DIR__ . '/config/config.php';
        
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        
        // Test query
        $stmt = $pdo->query("SELECT 1");
        if ($stmt) {
            echo "✓ CONNECTED\n";
            $testResults['database'] = ['status' => 'connected', 'host' => DB_HOST, 'database' => DB_NAME];
            $testsPassed++;
        } else {
            echo "✗ QUERY FAILED\n";
            $testResults['database'] = ['status' => 'query_failed'];
            $testsFailed++;
        }
    } else {
        echo "✗ CONFIG NOT FOUND\n";
        $testResults['database'] = ['status' => 'config_missing'];
        $testsFailed++;
    }
} catch (PDOException $e) {
    echo "✗ CONNECTION FAILED (" . $e->getMessage() . ")\n";
    $testResults['database'] = ['status' => 'connection_failed', 'error' => $e->getMessage()];
    $testsFailed++;
} catch (Exception $e) {
    echo "✗ ERROR (" . $e->getMessage() . ")\n";
    $testResults['database'] = ['status' => 'error', 'error' => $e->getMessage()];
    $testsFailed++;
}

// Test 6: Session Configuration
echo "\n6. Testing Session Configuration... ";
if (session_start()) {
    echo "✓ SESSION STARTED\n";
    $testResults['session'] = ['status' => 'started'];
    $testsPassed++;
    session_destroy();
} else {
    echo "✗ SESSION FAILED\n";
    $testResults['session'] = ['status' => 'failed'];
    $testsFailed++;
}

// Test 7: File Upload Configuration
echo "\n7. Testing File Upload Configuration:\n";
$uploadConfig = [
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_file_uploads' => ini_get('max_file_uploads'),
    'file_uploads' => ini_get('file_uploads')
];

foreach ($uploadConfig as $setting => $value) {
    echo "   - $setting: $value\n";
}

if ($uploadConfig['file_uploads'] == '1') {
    echo "   Result: ✓ File uploads enabled\n";
    $testResults['file_uploads'] = ['status' => 'enabled', 'config' => $uploadConfig];
    $testsPassed++;
} else {
    echo "   Result: ✗ File uploads disabled\n";
    $testResults['file_uploads'] = ['status' => 'disabled'];
    $testsFailed++;
}

// Test 8: Memory and Execution Limits
echo "\n8. Testing Memory and Execution Limits:\n";
$limits = [
    'memory_limit' => ini_get('memory_limit'),
    'max_execution_time' => ini_get('max_execution_time'),
    'max_input_time' => ini_get('max_input_time')
];

foreach ($limits as $limit => $value) {
    echo "   - $limit: $value\n";
}

// Test 9: Security Headers
echo "\n9. Testing Security Headers:\n";
$headers = [
    'X-Content-Type-Options' => 'nosniff',
    'X-Frame-Options' => 'SAMEORIGIN',
    'X-XSS-Protection' => '1; mode=block'
];

foreach ($headers as $header => $expectedValue) {
    echo "   - $header... ";
    // Note: This is a basic check, actual headers need to be set in web server config
    echo "CHECK WEB SERVER CONFIG\n";
}

// Summary
echo "\n====================================\n";
echo "TEST SUMMARY\n";
echo "====================================\n";
echo "Tests Passed: $testsPassed\n";
echo "Tests Failed: $testsFailed\n";
echo "Total Tests: " . ($testsPassed + $testsFailed) . "\n";
echo "Success Rate: " . round(($testsPassed / ($testsPassed + $testsFailed)) * 100, 2) . "%\n";

if ($testsFailed > 0) {
    echo "\nFAILED TESTS:\n";
    foreach ($testResults as $test => $result) {
        if (isset($result['status']) && $result['status'] === 'failed') {
            echo "- $test: " . json_encode($result) . "\n";
        }
    }
}

echo "\n====================================\n";
echo "RECOMMENDATIONS:\n";

if (!$allExtensionsLoaded) {
    echo "- Install missing PHP extensions\n";
}

if (in_array('missing', $configResults)) {
    echo "- Create missing configuration files\n";
}

if (in_array('not_writable', $dirResults)) {
    echo "- Fix directory permissions\n";
}

if (isset($testResults['database']) && $testResults['database']['status'] !== 'connected') {
    echo "- Fix database connection issues\n";
}

if ($uploadConfig['file_uploads'] !== '1') {
    echo "- Enable file uploads in php.ini\n";
}

echo "====================================\n";

// Return exit code based on test results
exit($testsFailed > 0 ? 1 : 0);
?>