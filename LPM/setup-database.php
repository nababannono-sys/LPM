<?php
/**
 * Database Setup Script for LPM University System
 * This script will create the database and tables if they don't exist
 */

echo "LPM University System - Database Setup\n";
echo "=====================================\n\n";

// Check if config file exists
if (!file_exists(__DIR__ . '/config/config.php')) {
    die("ERROR: config/config.php not found. Please create the configuration file first.\n");
}

require_once __DIR__ . '/config/config.php';

try {
    // Connect to MySQL server (without selecting database)
    $dsn = "mysql:host=" . DB_HOST . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    echo "✓ Connected to MySQL server\n";
    
    // Create database if it doesn't exist
    $sql = "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    $pdo->exec($sql);
    echo "✓ Database '" . DB_NAME . "' created or already exists\n";
    
    // Select the database
    $pdo->exec("USE `" . DB_NAME . "`");
    echo "✓ Database selected\n";
    
    // Read and execute SQL file
    $sqlFile = __DIR__ . '/database/lpm_university.sql';
    if (!file_exists($sqlFile)) {
        die("ERROR: database/lpm_university.sql not found.\n");
    }
    
    echo "✓ Reading SQL file...\n";
    $sqlContent = file_get_contents($sqlFile);
    
    // Split SQL content into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sqlContent)));
    
    echo "✓ Executing SQL statements...\n";
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($statements as $statement) {
        if (empty($statement)) continue;
        
        try {
            $pdo->exec($statement);
            $successCount++;
        } catch (PDOException $e) {
            $errorCount++;
            echo "✗ Error executing statement: " . substr($statement, 0, 50) . "...\n";
            echo "  Error: " . $e->getMessage() . "\n";
        }
    }
    
    echo "✓ SQL execution completed\n";
    echo "  - Successful statements: $successCount\n";
    echo "  - Failed statements: $errorCount\n";
    
    // Verify admin user exists
    echo "\n✓ Verifying admin user...\n";
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE username = 'admin'");
    $adminCount = $stmt->fetchColumn();
    
    if ($adminCount > 0) {
        echo "✓ Admin user exists\n";
    } else {
        echo "✗ Admin user not found\n";
    }
    
    // Check table structure
    echo "\n✓ Verifying table structure...\n";
    $requiredTables = [
        'users', 'roles', 'permissions', 'accreditation_programs',
        'evaluation_criteria', 'evaluations', 'reports', 'notifications'
    ];
    
    foreach ($requiredTables as $table) {
        try {
            $stmt = $pdo->query("SELECT 1 FROM `$table` LIMIT 1");
            echo "✓ Table '$table' exists\n";
        } catch (PDOException $e) {
            echo "✗ Table '$table' missing\n";
        }
    }
    
    echo "\n=====================================\n";
    echo "Database setup completed!\n";
    echo "You can now access the system at: http://localhost:8080\n";
    echo "Default login: admin / admin123\n";
    echo "=====================================\n";
    
} catch (PDOException $e) {
    die("ERROR: " . $e->getMessage() . "\n");
} catch (Exception $e) {
    die("ERROR: " . $e->getMessage() . "\n");
}
?>