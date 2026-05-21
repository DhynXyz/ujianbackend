<?php
/**
 * Diagnostic script - cek kenapa 500 error
 * Upload ke public/ lalu akses: https://domainkamu.com/diag.php
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Diagnostic - Ujian Online</h1>";
echo "<pre>";

echo "=== PHP Info ===\n";
echo "PHP Version: " . PHP_VERSION . "\n";
echo "Document Root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'N/A') . "\n";
echo "Script Path: " . __FILE__ . "\n";
echo "Current Dir: " . getcwd() . "\n\n";

echo "=== Disabled Functions ===\n";
$disabled = ini_get('disable_functions');
echo $disabled ? $disabled : "None\n\n";

echo "=== Required Extensions ===\n";
$exts = ['pdo', 'pdo_mysql', 'mbstring', 'xml', 'curl', 'zip', 'json', 'openssl', 'ctype', 'tokenizer'];
foreach ($exts as $ext) {
    echo ($ext . ': ' . (extension_loaded($ext) ? 'OK' : 'MISSING')) . "\n";
}
echo "\n";

echo "=== File Structure ===\n";
$basePath = dirname(__DIR__);
echo "Base Path: $basePath\n";
echo "vendor/autoload.php: " . (file_exists($basePath . '/vendor/autoload.php') ? 'EXISTS' : 'MISSING') . "\n";
echo "bootstrap/app.php: " . (file_exists($basePath . '/bootstrap/app.php') ? 'EXISTS' : 'MISSING') . "\n";
echo ".env: " . (file_exists($basePath . '/.env') ? 'EXISTS' : 'MISSING') . "\n";
echo ".env.example: " . (file_exists($basePath . '/.env.example') ? 'EXISTS' : 'MISSING') . "\n";
echo "storage/ writable: " . (is_writable($basePath . '/storage') ? 'YES' : 'NO') . "\n";
echo "bootstrap/cache/ writable: " . (is_writable($basePath . '/bootstrap/cache') ? 'YES' : 'NO') . "\n\n";

echo "=== .env Content (masked) ===\n";
if (file_exists($basePath . '/.env')) {
    $lines = file($basePath . '/.env');
    foreach ($lines as $line) {
        $line = trim($line);
        if (strpos($line, 'PASSWORD') !== false || strpos($line, 'SECRET') !== false || strpos($line, 'KEY') !== false) {
            $parts = explode('=', $line, 2);
            echo $parts[0] . '=***\n';
        } elseif ($line && $line[0] !== '#') {
            echo $line . "\n";
        }
    }
} else {
    echo ".env NOT FOUND\n";
}
echo "\n";

echo "=== Database Connection Test ===\n";
$envContent = file_exists($basePath . '/.env') ? file_get_contents($basePath . '/.env') : '';
function getEnvVal($key, $content) {
    preg_match('/^' . preg_quote($key, '/') . '=(.*)$/m', $content, $m);
    return trim($m[1] ?? '');
}

$dbHost = getEnvVal('DB_HOST', $envContent);
$dbPort = getEnvVal('DB_PORT', $envContent);
$dbName = getEnvVal('DB_DATABASE', $envContent);
$dbUser = getEnvVal('DB_USERNAME', $envContent);
$dbPass = getEnvVal('DB_PASSWORD', $envContent);

echo "Host: $dbHost\n";
echo "Port: $dbPort\n";
echo "Database: $dbName\n";
echo "Username: $dbUser\n";

try {
    $dsn = "mysql:host=$dbHost;port=$dbPort;dbname=$dbName;charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo "Connection: SUCCESS\n";
    
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables found: " . count($tables) . "\n";
    foreach ($tables as $t) {
        echo "  - $t\n";
    }
} catch (PDOException $e) {
    echo "Connection: FAILED\n";
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\n=== Try Loading Laravel ===\n";
if (file_exists($basePath . '/vendor/autoload.php')) {
    try {
        define('LARAVEL_START', microtime(true));
        require $basePath . '/vendor/autoload.php';
        echo "Autoload: OK\n";
        
        $app = require_once $basePath . '/bootstrap/app.php';
        echo "Bootstrap: OK\n";
        
        $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
        echo "Kernel: OK\n";
        
        echo "\nTrying migrate --force:\n";
        ob_start();
        $code = $kernel->call('migrate', ['--force' => true]);
        $output = ob_get_clean();
        echo "Exit code: $code\n";
        echo "Output: $output\n";
        
    } catch (Throwable $e) {
        echo "FAILED: " . $e->getMessage() . "\n";
        echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
        echo "\nTrace:\n" . $e->getTraceAsString() . "\n";
    }
} else {
    echo "vendor/autoload.php not found\n";
}

echo "\n=== Done ===\n";
echo "</pre>";
