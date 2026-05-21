<?php

/**
 * Laravel Installer Script (tanpa SSH)
 * 
 * Cara pakai:
 * 1. Upload file ini ke folder public/
 * 2. Akses https://domainkamu.com/install.php
 * 3. HAPUS file ini setelah selesai!
 * 
 * PENTING: Ganti password sebelum upload!
 */

// --- KONFIGURASI KEAMANAN ---
$INSTALL_PASSWORD = 'GANTI_PASSWORD_INI_123';

// --- ERROR HANDLING ---
error_reporting(E_ALL);
ini_set('display_errors', 1);

// --- CEK REQUIREMENT PHP ---
$phpErrors = [];
if (version_compare(PHP_VERSION, '8.2.0', '<')) {
    $phpErrors[] = "PHP version terlalu lama: " . PHP_VERSION . " (minimal 8.2.0)";
}

$requiredExtensions = ['pdo', 'pdo_mysql', 'mbstring', 'xml', 'curl', 'zip', 'json'];
$missingExtensions = [];
foreach ($requiredExtensions as $ext) {
    if (!extension_loaded($ext)) {
        $missingExtensions[] = $ext;
    }
}
if (!empty($missingExtensions)) {
    $phpErrors[] = "Extension missing: " . implode(', ', $missingExtensions);
}

// --- AUTH (pure PHP, tanpa Laravel) ---
if (!isset($_COOKIE['install_auth']) || $_COOKIE['install_auth'] !== hash('sha256', $INSTALL_PASSWORD)) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
        if (hash('sha256', $_POST['password']) === hash('sha256', $INSTALL_PASSWORD)) {
            setcookie('install_auth', hash('sha256', $INSTALL_PASSWORD), time() + 3600, '/');
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
        $loginError = true;
    }
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Installer - Ujian Online</title>
        <style>
            body { font-family: system-ui, sans-serif; max-width: 400px; margin: 100px auto; padding: 20px; background: #f1f5f9; }
            .card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
            input { width: 100%; padding: 12px; margin: 10px 0; box-sizing: border-box; border: 1px solid #ccc; border-radius: 8px; }
            button { width: 100%; padding: 12px; background: #2563eb; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 16px; }
            button:hover { background: #1d4ed8; }
            .error { color: red; margin-top: 10px; }
            h2 { margin-bottom: 10px; }
            p { color: #64748b; font-size: 14px; }
        </style>
    </head>
    <body>
        <div class="card">
            <h2>Installer - Ujian Online</h2>
            <p>Masukkan password untuk melanjutkan</p>
            <form method="POST">
                <input type="password" name="password" placeholder="Password" required autofocus>
                <button type="submit">Masuk</button>
            </form>
            <?php if (isset($loginError)): ?>
                <p class="error">Password salah!</p>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// --- LOGOUT ---
if (isset($_GET['logout'])) {
    setcookie('install_auth', '', time() - 3600, '/');
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// --- LOADING LARAVEL ---
$basePath = dirname(__DIR__);
$autoloadPath = $basePath . '/vendor/autoload.php';
$bootstrapPath = $basePath . '/bootstrap/app.php';

$laravelError = null;

if (!file_exists($autoloadPath)) {
    $laravelError = 'Folder <code>vendor/</code> tidak ditemukan.<br>Jalankan <code>composer install</code> di lokal lalu upload folder <code>vendor/</code> ke server.';
} elseif (!file_exists($bootstrapPath)) {
    $laravelError = 'File <code>bootstrap/app.php</code> tidak ditemukan. Pastikan semua file Laravel sudah ter-upload.';
} else {
    try {
        define('LARAVEL_START', microtime(true));
        require $autoloadPath;
        $app = require_once $bootstrapPath;
        $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    } catch (Throwable $e) {
        $laravelError = 'Gagal memuat Laravel: <code>' . htmlspecialchars($e->getMessage()) . '</code><br><br>Stack trace:<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    }
}

// --- FUNGSI HELPER ---
function runCommand($kernel, $command, $params = []) {
    ob_start();
    $code = $kernel->call($command, $params);
    $output = ob_get_clean();
    return ['code' => $code, 'output' => $output ?: 'Command executed.'];
}

function formatOutput($text) {
    return '<pre>' . htmlspecialchars(trim($text)) . '</pre>';
}

// --- PROSES ACTION ---
$action = $_GET['action'] ?? '';
$message = '';

if (!$laravelError) {
    if ($action === 'key-generate') {
        $result = runCommand($kernel, 'key:generate', ['--force' => true]);
        $message = $result['code'] === 0
            ? '<h3>APP_KEY berhasil di-generate!</h3>' . formatOutput($result['output'])
            : '<h3>Gagal generate APP_KEY</h3>' . formatOutput($result['output']);
    }

    if ($action === 'migrate') {
        $result = runCommand($kernel, 'migrate:fresh', ['--force' => true]);
        $message = $result['code'] === 0
            ? '<h3>Migration fresh berhasil! (semua tabel di-reset)</h3>' . formatOutput($result['output'])
            : '<h3>Migration fresh gagal</h3>' . formatOutput($result['output']);
    }

    if ($action === 'migrate-fresh-seed') {
        $result = runCommand($kernel, 'migrate:fresh', ['--force' => true, '--seed' => true]);
        $message = $result['code'] === 0
            ? '<h3>Migration fresh + seed berhasil!</h3>' . formatOutput($result['output'])
            : '<h3>Migration fresh + seed gagal</h3>' . formatOutput($result['output']);
    }

    if ($action === 'seed') {
        $result = runCommand($kernel, 'db:seed', ['--force' => true]);
        $message = $result['code'] === 0
            ? '<h3>Database seeding berhasil!</h3>' . formatOutput($result['output'])
            : '<h3>Seeding gagal</h3>' . formatOutput($result['output']);
    }

    if ($action === 'cache-clear') {
        $allOutput = [];
        foreach (['config:clear', 'route:clear', 'view:clear', 'cache:clear'] as $cmd) {
            $r = runCommand($kernel, $cmd);
            $allOutput[] = "--- $cmd ---";
            $allOutput[] = trim($r['output']);
        }
        $message = '<h3>Cache berhasil dibersihkan!</h3>' . formatOutput(implode("\n", $allOutput));
    }

    if ($action === 'cache-optimize') {
        $allOutput = [];
        foreach (['config:cache', 'route:cache', 'view:cache'] as $cmd) {
            $r = runCommand($kernel, $cmd);
            $allOutput[] = "--- $cmd ---";
            $allOutput[] = trim($r['output']);
        }
        $message = '<h3>Cache optimization berhasil!</h3>' . formatOutput(implode("\n", $allOutput));
    }

    if ($action === 'install-all') {
        $steps = [];
        
        $steps[] = '<h4>Step 1: Generate APP_KEY</h4>';
        $r = runCommand($kernel, 'key:generate', ['--force' => true]);
        $steps[] = $r['code'] === 0 ? '<span style="color:green">BERHASIL</span>' : '<span style="color:red">GAGAL</span>';
        $steps[] = formatOutput($r['output']);

        $steps[] = '<h4>Step 2: Migrate Fresh + Seed (drop & recreate all tables)</h4>';
        $r = runCommand($kernel, 'migrate:fresh', ['--force' => true, '--seed' => true]);
        $steps[] = $r['code'] === 0 ? '<span style="color:green">BERHASIL</span>' : '<span style="color:red">GAGAL</span>';
        $steps[] = formatOutput($r['output']);

        $steps[] = '<h4>Step 3: Clear Cache</h4>';
        foreach (['config:clear', 'route:clear', 'view:clear', 'cache:clear'] as $cmd) {
            $r = runCommand($kernel, $cmd);
            $steps[] = "$cmd: " . ($r['code'] === 0 ? '<span style="color:green">OK</span>' : '<span style="color:red">FAIL</span>');
        }

        $message = '<h3>Full Installation Complete!</h3>' . implode("\n", $steps);
    }
}

// --- CEK STATUS ---
$envPath = $basePath . '/.env';
$envExists = file_exists($envPath);
$envContent = $envExists ? file_get_contents($envPath) : '';

$appKey = null;
if ($envExists) {
    preg_match('/^APP_KEY=(.*)$/m', $envContent, $matches);
    $appKey = !empty($matches[1]) && $matches[1] !== 'base64:' ? trim($matches[1]) : null;
}

$dbOk = false;
$dbError = null;
if (!$laravelError) {
    try {
        $pdo = DB::connection()->getPdo();
        $dbOk = true;
    } catch (Throwable $e) {
        $dbError = $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installer - Ujian Online</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #1e293b; line-height: 1.6; }
        .container { max-width: 800px; margin: 40px auto; padding: 0 20px; }
        .header { background: #1e293b; color: white; padding: 20px 30px; border-radius: 12px 12px 0 0; }
        .header h1 { font-size: 24px; }
        .header p { color: #94a3b8; font-size: 14px; }
        .card { background: white; padding: 24px; border-radius: 0 0 12px 12px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .status { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid #e2e8f0; }
        .status:last-child { border-bottom: none; }
        .dot { width: 12px; height: 12px; border-radius: 50%; }
        .dot.green { background: #22c55e; }
        .dot.red { background: #ef4444; }
        .dot.yellow { background: #eab308; }
        .btn { display: inline-block; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 500; font-size: 14px; cursor: pointer; border: none; }
        .btn-primary { background: #2563eb; color: white; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-danger { background: #dc2626; color: white; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-success { background: #16a34a; color: white; }
        .btn-success:hover { background: #15803d; }
        .btn-group { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 16px; }
        pre { background: #f8fafc; padding: 16px; border-radius: 8px; overflow-x: auto; font-size: 13px; margin-top: 12px; border: 1px solid #e2e8f0; white-space: pre-wrap; }
        .alert { padding: 16px; border-radius: 8px; margin-bottom: 20px; }
        .alert-warning { background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; }
        .alert-danger { background: #fee2e2; border: 1px solid #ef4444; color: #991b1b; }
        .alert-success { background: #dcfce7; border: 1px solid #22c55e; color: #166534; }
        h3 { margin-bottom: 12px; }
        h4 { margin: 12px 0 8px; color: #475569; }
        .php-info { background: #f8fafc; padding: 12px; border-radius: 8px; font-size: 13px; margin-bottom: 16px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Installer - Ujian Online</h1>
            <p>Setup aplikasi tanpa SSH</p>
        </div>

        <div class="card">
            <h3>Info Server</h3>
            <div class="php-info">
                <strong>PHP Version:</strong> <?= PHP_VERSION ?><br>
                <strong>Loaded Extensions:</strong> <?= implode(', ', get_loaded_extensions()) ?>
            </div>

            <?php if (!empty($phpErrors)): ?>
            <div class="alert alert-danger">
                <strong>Server tidak memenuhi syarat:</strong>
                <ul>
                    <?php foreach ($phpErrors as $err): ?>
                        <li><?= $err ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <h3>Status Sistem</h3>
            <div class="status">
                <span class="dot <?= $appKey ? 'green' : 'red' ?>"></span>
                <span>APP_KEY: <?= $appKey ? 'Sudah ada' : 'BELUM ADA' ?></span>
            </div>
            <div class="status">
                <span class="dot <?= $envExists ? 'green' : 'red' ?>"></span>
                <span>File .env: <?= $envExists ? 'Ada' : 'TIDAK ADA' ?></span>
            </div>
            <div class="status">
                <span class="dot <?= $laravelError ? 'red' : 'green' ?>"></span>
                <span>Laravel: <?= $laravelError ? 'ERROR' : 'OK' ?></span>
            </div>
            <?php if ($dbOk): ?>
            <div class="status">
                <span class="dot green"></span>
                <span>Database: Terhubung</span>
            </div>
            <?php elseif ($dbError): ?>
            <div class="status">
                <span class="dot red"></span>
                <span>Database: GAGAL - <?= htmlspecialchars($dbError) ?></span>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($laravelError): ?>
        <div class="alert alert-danger">
            <strong>Laravel Error:</strong><br>
            <?= $laravelError ?>
        </div>
        <?php endif; ?>

        <?php if ($dbError && !$laravelError): ?>
        <div class="alert alert-danger">
            <strong>Database Error:</strong> Pastikan file <code>.env</code> sudah diisi dengan konfigurasi database yang benar.
        </div>
        <?php endif; ?>

        <div class="alert alert-warning">
            <strong>PENTING:</strong> Hapus file <code>install.php</code> setelah instalasi selesai untuk keamanan!
        </div>

        <?php if ($message): ?>
        <div class="card">
            <?= $message ?>
        </div>
        <?php endif; ?>

        <?php if (!$laravelError): ?>
        <div class="card">
            <h3>Setup Instan (Rekomendasi)</h3>
            <p>Drop semua tabel, create ulang, + isi data admin default.</p>
            <div class="btn-group">
                <a href="?action=install-all" class="btn btn-success" onclick="return confirm('PERINGATAN: Semua data akan dihapus dan di-reset! Lanjutkan?')">Install Semua (Migrate Fresh + Seed)</a>
            </div>
        </div>

        <div class="card">
            <h3>Setup Per Langkah</h3>
            <div class="btn-group">
                <a href="?action=key-generate" class="btn btn-primary">1. Generate APP_KEY</a>
                <a href="?action=migrate-fresh-seed" class="btn btn-primary">2. Migrate Fresh + Seed</a>
                <a href="?action=cache-clear" class="btn btn-primary">3. Clear Cache</a>
                <a href="?action=cache-optimize" class="btn btn-primary">4. Optimize Cache (Production)</a>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <h3>Informasi Default</h3>
            <p><strong>Admin:</strong> username <code>admin</code>, password <code>admin123</code></p>
            <p style="margin-top: 8px;">Ganti password admin setelah login pertama kali.</p>
        </div>

        <div class="card" style="text-align: center;">
            <a href="?logout" class="btn btn-danger">Logout</a>
        </div>
    </div>
</body>
</html>
