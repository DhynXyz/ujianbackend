<?php
/**
 * Manual Database Setup - Pure SQL (tanpa Laravel console & tanpa migration class)
 * Upload ke public/ lalu akses: https://domainkamu.com/db-setup.php
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

$PASSWORD = 'GANTI_PASSWORD_INI_123';

// Auth
if (!isset($_COOKIE['dbsetup_auth']) || $_COOKIE['dbsetup_auth'] !== hash('sha256', $PASSWORD)) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
        if (hash('sha256', $_POST['password']) === hash('sha256', $PASSWORD)) {
            setcookie('dbsetup_auth', hash('sha256', $PASSWORD), time() + 3600, '/');
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
        $loginError = true;
    }
    ?>
    <!DOCTYPE html><html><head><title>DB Setup</title>
    <style>body{font-family:system-ui;max-width:400px;margin:100px auto;padding:20px}input{width:100%;padding:12px;margin:10px 0;box-sizing:border-box}button{width:100%;padding:12px;background:#2563eb;color:white;border:none;border-radius:8px;cursor:pointer}</style>
    </head><body><h2>DB Setup - Ujian Online</h2><form method="POST"><input type="password" name="password" required><button>Masuk</button></form>
    <?php if(!empty($loginError)) echo '<p style="color:red">Password salah</p>'; ?></body></html>
    <?php
    exit;
}

// Load .env
$basePath = dirname(__DIR__);
$envFile = $basePath . '/.env';
if (!file_exists($envFile)) {
    die('<h1>ERROR:</h1><p>File .env tidak ditemukan</p>');
}

function envVal($key, $content) {
    preg_match('/^' . preg_quote($key, '/') . '=(.*)$/m', $content, $m);
    return trim($m[1] ?? '');
}

$envContent = file_get_contents($envFile);
$dbHost = envVal('DB_HOST', $envContent);
$dbPort = envVal('DB_PORT', $envContent);
$dbName = envVal('DB_DATABASE', $envContent);
$dbUser = envVal('DB_USERNAME', $envContent);
$dbPass = envVal('DB_PASSWORD', $envContent);

// Connect
try {
    $pdo = new PDO("mysql:host=$dbHost;port=$dbPort;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    die('<h1>DB Connection Failed</h1><pre>' . htmlspecialchars($e->getMessage()) . '</pre>');
}

$action = $_GET['action'] ?? '';
$output = [];

// === ACTION: DROP ALL TABLES ===
if ($action === 'drop-all') {
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        try {
            $pdo->exec("DROP TABLE IF EXISTS `$table`");
            $output[] = "DROP TABLE $table — OK";
        } catch (PDOException $e) {
            $output[] = "DROP TABLE $table — FAIL: " . $e->getMessage();
        }
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
}

// === ACTION: CREATE ALL TABLES (Pure SQL) ===
if ($action === 'create-tables') {
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');

    $sqls = [
        'migrations' => "CREATE TABLE IF NOT EXISTS `migrations` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `migration` VARCHAR(255) NOT NULL,
            `batch` INT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'admins' => "CREATE TABLE IF NOT EXISTS `admins` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `username` VARCHAR(255) NOT NULL UNIQUE,
            `password_hash` VARCHAR(255) NOT NULL,
            `role` ENUM('admin') DEFAULT 'admin',
            `created_at` TIMESTAMP NULL,
            `updated_at` TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'peserta' => "CREATE TABLE IF NOT EXISTS `peserta` (
            `no_peserta` VARCHAR(20) NOT NULL PRIMARY KEY,
            `nama` VARCHAR(100) NOT NULL,
            `kelas` VARCHAR(10) NOT NULL,
            `jurusan` VARCHAR(50) NOT NULL,
            `nilai_matematika` DECIMAL(5,2) NULL,
            `nilai_b_indonesia` DECIMAL(5,2) NULL,
            `nilai_b_inggris` DECIMAL(5,2) NULL,
            `nilai_pkk` DECIMAL(5,2) NULL,
            `created_at` TIMESTAMP NULL,
            `updated_at` TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'sesi' => "CREATE TABLE IF NOT EXISTS `sesi` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `mapel` VARCHAR(50) NOT NULL,
            `pin` VARCHAR(6) NOT NULL UNIQUE,
            `durasi_menit` INT NOT NULL,
            `status` TINYINT(1) DEFAULT 0,
            `created_at` TIMESTAMP NULL,
            `updated_at` TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'pelanggaran' => "CREATE TABLE IF NOT EXISTS `pelanggaran` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `no_peserta` VARCHAR(20) NOT NULL,
            `mapel` VARCHAR(50) NOT NULL,
            `tipe` VARCHAR(50) NOT NULL,
            `timestamp` DATETIME NOT NULL,
            INDEX `idx_peserta` (`no_peserta`),
            INDEX `idx_mapel` (`mapel`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'personal_access_tokens' => "CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `tokenable_type` VARCHAR(255) NOT NULL,
            `tokenable_id` BIGINT UNSIGNED NOT NULL,
            `name` TEXT NOT NULL,
            `token` VARCHAR(64) NOT NULL UNIQUE,
            `abilities` TEXT NULL,
            `last_used_at` TIMESTAMP NULL,
            `expires_at` TIMESTAMP NULL,
            `created_at` TIMESTAMP NULL,
            `updated_at` TIMESTAMP NULL,
            INDEX `tokenable` (`tokenable_type`, `tokenable_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($sqls as $name => $sql) {
        try {
            $pdo->exec($sql);
            $output[] = "CREATE TABLE $name — OK";
        } catch (PDOException $e) {
            $output[] = "CREATE TABLE $name — FAIL: " . $e->getMessage();
        }
    }

    // Dynamic soal & rekap tables per mapel
    $mapelList = [
        'Matematika' => 'matematika',
        'B. Indonesia' => 'b_indonesia',
        'B. Inggris' => 'b_inggris',
        'PKK' => 'pkk',
    ];

    foreach ($mapelList as $nama => $slug) {
        // soal_{slug}
        $soalTable = "soal_{$slug}";
        $soalSql = "CREATE TABLE IF NOT EXISTS `$soalTable` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `no` INT NOT NULL,
            `soal` TEXT NOT NULL,
            `gambar` VARCHAR(255) NULL,
            `opsi_a` VARCHAR(255) NOT NULL,
            `opsi_b` VARCHAR(255) NOT NULL,
            `opsi_c` VARCHAR(255) NOT NULL,
            `opsi_d` VARCHAR(255) NOT NULL,
            `opsi_e` VARCHAR(255) NOT NULL,
            `kunci` ENUM('A','B','C','D','E') NOT NULL,
            `created_at` TIMESTAMP NULL,
            `updated_at` TIMESTAMP NULL,
            UNIQUE KEY `unique_no` (`no`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        try {
            $pdo->exec($soalSql);
            $output[] = "CREATE TABLE $soalTable — OK";
        } catch (PDOException $e) {
            $output[] = "CREATE TABLE $soalTable — FAIL: " . $e->getMessage();
        }

        // rekap_{slug}
        $rekapTable = "rekap_{$slug}";
        $rekapSql = "CREATE TABLE IF NOT EXISTS `$rekapTable` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `no_peserta` VARCHAR(20) NOT NULL,
            `nama` VARCHAR(100) NOT NULL,
            `kelas` VARCHAR(10) NOT NULL,
            `jurusan` VARCHAR(50) NOT NULL,
            `nilai` DECIMAL(5,2) NOT NULL,
            `jumlah_benar` INT NOT NULL,
            `jumlah_salah` INT NOT NULL,
            `tidak_dijawab` INT NOT NULL,
            `pelanggaran` INT DEFAULT 0,
            `submitted_at` DATETIME NOT NULL,
            INDEX `idx_peserta` (`no_peserta`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        try {
            $pdo->exec($rekapSql);
            $output[] = "CREATE TABLE $rekapTable — OK";
        } catch (PDOException $e) {
            $output[] = "CREATE TABLE $rekapTable — FAIL: " . $e->getMessage();
        }
    }

    // Record migrations
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    try {
        $pdo->exec("INSERT INTO migrations (migration, batch) VALUES
            ('2024_01_01_000001_create_admins_table', 1),
            ('2024_01_01_000002_create_peserta_table', 1),
            ('2024_01_01_000003_create_sesi_table', 1),
            ('2024_01_01_000004_create_pelanggaran_table', 1),
            ('2024_01_01_000005_create_soal_rekap_per_mapel_tables', 1),
            ('2026_05_18_215027_create_personal_access_tokens_table', 1)
        ");
        $output[] = "Record migrations — OK";
    } catch (PDOException $e) {
        $output[] = "Record migrations — SKIP: " . $e->getMessage();
    }
}

// === ACTION: SEED ADMIN ===
if ($action === 'seed-admin') {
    $allTables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('admins', $allTables)) {
        $adminCount = $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
        if ($adminCount == 0) {
            $hash = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12]);
            $now = date('Y-m-d H:i:s');
            $pdo->exec("INSERT INTO admins (username, password_hash, role, created_at, updated_at) VALUES ('admin', '$hash', 'admin', '$now', '$now')");
            $output[] = "Admin created: admin / admin123";
        } else {
            $output[] = "Admin already exists ($adminCount user)";
        }
    } else {
        $output[] = "FAIL: Table 'admins' tidak ada. Jalankan 'Create Tables' dulu.";
    }
}

// === ACTION: FULL SETUP ===
if ($action === 'full') {
    // Step 1: Drop
    $output[] = "=== STEP 1: DROP ALL TABLES ===";
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        try {
            $pdo->exec("DROP TABLE IF EXISTS `$table`");
            $output[] = "  DROP $table — OK";
        } catch (PDOException $e) {
            $output[] = "  DROP $table — FAIL: " . $e->getMessage();
        }
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');

    // Step 2: Create
    $output[] = "\n=== STEP 2: CREATE ALL TABLES ===";
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');

    $sqls = [
        'migrations' => "CREATE TABLE IF NOT EXISTS `migrations` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `migration` VARCHAR(255) NOT NULL, `batch` INT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'admins' => "CREATE TABLE IF NOT EXISTS `admins` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `username` VARCHAR(255) NOT NULL UNIQUE, `password_hash` VARCHAR(255) NOT NULL, `role` ENUM('admin') DEFAULT 'admin', `created_at` TIMESTAMP NULL, `updated_at` TIMESTAMP NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'peserta' => "CREATE TABLE IF NOT EXISTS `peserta` (`no_peserta` VARCHAR(20) NOT NULL PRIMARY KEY, `nama` VARCHAR(100) NOT NULL, `kelas` VARCHAR(10) NOT NULL, `jurusan` VARCHAR(50) NOT NULL, `nilai_matematika` DECIMAL(5,2) NULL, `nilai_b_indonesia` DECIMAL(5,2) NULL, `nilai_b_inggris` DECIMAL(5,2) NULL, `nilai_pkk` DECIMAL(5,2) NULL, `created_at` TIMESTAMP NULL, `updated_at` TIMESTAMP NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'sesi' => "CREATE TABLE IF NOT EXISTS `sesi` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `mapel` VARCHAR(50) NOT NULL, `pin` VARCHAR(6) NOT NULL UNIQUE, `durasi_menit` INT NOT NULL, `status` TINYINT(1) DEFAULT 0, `created_at` TIMESTAMP NULL, `updated_at` TIMESTAMP NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'pelanggaran' => "CREATE TABLE IF NOT EXISTS `pelanggaran` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `no_peserta` VARCHAR(20) NOT NULL, `mapel` VARCHAR(50) NOT NULL, `tipe` VARCHAR(50) NOT NULL, `timestamp` DATETIME NOT NULL, INDEX `idx_peserta` (`no_peserta`), INDEX `idx_mapel` (`mapel`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'personal_access_tokens' => "CREATE TABLE IF NOT EXISTS `personal_access_tokens` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `tokenable_type` VARCHAR(255) NOT NULL, `tokenable_id` BIGINT UNSIGNED NOT NULL, `name` TEXT NOT NULL, `token` VARCHAR(64) NOT NULL UNIQUE, `abilities` TEXT NULL, `last_used_at` TIMESTAMP NULL, `expires_at` TIMESTAMP NULL, `created_at` TIMESTAMP NULL, `updated_at` TIMESTAMP NULL, INDEX `tokenable` (`tokenable_type`, `tokenable_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($sqls as $name => $sql) {
        try {
            $pdo->exec($sql);
            $output[] = "  CREATE $name — OK";
        } catch (PDOException $e) {
            $output[] = "  CREATE $name — FAIL: " . $e->getMessage();
        }
    }

    // Dynamic soal & rekap
    $mapelList = ['Matematika' => 'matematika', 'B. Indonesia' => 'b_indonesia', 'B. Inggris' => 'b_inggris', 'PKK' => 'pkk'];
    foreach ($mapelList as $nama => $slug) {
        $soalSql = "CREATE TABLE IF NOT EXISTS `soal_{$slug}` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `no` INT NOT NULL, `soal` TEXT NOT NULL, `gambar` VARCHAR(255) NULL, `opsi_a` VARCHAR(255) NOT NULL, `opsi_b` VARCHAR(255) NOT NULL, `opsi_c` VARCHAR(255) NOT NULL, `opsi_d` VARCHAR(255) NOT NULL, `opsi_e` VARCHAR(255) NOT NULL, `kunci` ENUM('A','B','C','D','E') NOT NULL, `created_at` TIMESTAMP NULL, `updated_at` TIMESTAMP NULL, UNIQUE KEY `unique_no` (`no`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        try { $pdo->exec($soalSql); $output[] = "  CREATE soal_{$slug} — OK"; } catch (PDOException $e) { $output[] = "  CREATE soal_{$slug} — FAIL: " . $e->getMessage(); }

        $rekapSql = "CREATE TABLE IF NOT EXISTS `rekap_{$slug}` (`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `no_peserta` VARCHAR(20) NOT NULL, `nama` VARCHAR(100) NOT NULL, `kelas` VARCHAR(10) NOT NULL, `jurusan` VARCHAR(50) NOT NULL, `nilai` DECIMAL(5,2) NOT NULL, `jumlah_benar` INT NOT NULL, `jumlah_salah` INT NOT NULL, `tidak_dijawab` INT NOT NULL, `pelanggaran` INT DEFAULT 0, `submitted_at` DATETIME NOT NULL, INDEX `idx_peserta` (`no_peserta`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        try { $pdo->exec($rekapSql); $output[] = "  CREATE rekap_{$slug} — OK"; } catch (PDOException $e) { $output[] = "  CREATE rekap_{$slug} — FAIL: " . $e->getMessage(); }
    }

    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');

    // Record migrations
    try {
        $pdo->exec("INSERT INTO migrations (migration, batch) VALUES
            ('2024_01_01_000001_create_admins_table', 1),
            ('2024_01_01_000002_create_peserta_table', 1),
            ('2024_01_01_000003_create_sesi_table', 1),
            ('2024_01_01_000004_create_pelanggaran_table', 1),
            ('2024_01_01_000005_create_soal_rekap_per_mapel_tables', 1),
            ('2026_05_18_215027_create_personal_access_tokens_table', 1)");
        $output[] = "  Record migrations — OK";
    } catch (PDOException $e) {
        $output[] = "  Record migrations — SKIP";
    }

    // Step 3: Seed
    $output[] = "\n=== STEP 3: SEED ADMIN ===";
    $adminCount = $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
    if ($adminCount == 0) {
        $hash = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12]);
        $now = date('Y-m-d H:i:s');
        $pdo->exec("INSERT INTO admins (username, password_hash, role, created_at, updated_at) VALUES ('admin', '$hash', 'admin', '$now', '$now')");
        $output[] = "  Admin created: admin / admin123";
    } else {
        $output[] = "  Admin already exists";
    }

    // Step 4: Summary
    $output[] = "\n=== STEP 4: SUMMARY ===";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $output[] = "  Total tables: " . count($tables);
    foreach ($tables as $t) {
        $count = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        $output[] = "  - $t ($count rows)";
    }
}

// Check status
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
$migrationCount = 0;
if (in_array('migrations', $tables)) {
    $migrationCount = $pdo->query("SELECT COUNT(*) FROM migrations")->fetchColumn();
}
$adminCount = 0;
if (in_array('admins', $tables)) {
    $adminCount = $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DB Setup - Ujian Online</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:system-ui,sans-serif;background:#f1f5f9;color:#1e293b;line-height:1.6}
        .container{max-width:800px;margin:40px auto;padding:0 20px}
        .header{background:#1e293b;color:white;padding:20px 30px;border-radius:12px 12px 0 0}
        .header h1{font-size:24px}
        .header p{color:#94a3b8;font-size:14px}
        .card{background:white;padding:24px;border-radius:0 0 12px 12px;margin-bottom:20px;box-shadow:0 1px 3px rgba(0,0,0,0.1)}
        .status{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid #e2e8f0}
        .status:last-child{border-bottom:none}
        .dot{width:12px;height:12px;border-radius:50%}
        .dot.green{background:#22c55e}
        .dot.red{background:#ef4444}
        .btn{display:inline-block;padding:10px 20px;border-radius:8px;text-decoration:none;font-weight:500;font-size:14px;cursor:pointer;border:none}
        .btn-primary{background:#2563eb;color:white}
        .btn-primary:hover{background:#1d4ed8}
        .btn-danger{background:#dc2626;color:white}
        .btn-success{background:#16a34a;color:white}
        .btn-success:hover{background:#15803d}
        .btn-group{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}
        pre{background:#f8fafc;padding:16px;border-radius:8px;overflow-x:auto;font-size:13px;margin-top:12px;border:1px solid #e2e8f0;white-space:pre-wrap}
        .alert{padding:16px;border-radius:8px;margin-bottom:20px}
        .alert-warning{background:#fef3c7;border:1px solid #f59e0b;color:#92400e}
        .alert-success{background:#dcfce7;border:1px solid #22c55e;color:#166534}
        h3{margin-bottom:12px}
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>DB Setup - Ujian Online</h1>
            <p>Setup database dengan Pure SQL (tanpa Laravel console)</p>
        </div>

        <div class="card">
            <h3>Status Database</h3>
            <div class="status">
                <span class="dot <?= count($tables) >= 14 ? 'green' : 'red' ?>"></span>
                <span>Tables: <?= count($tables) ?> / 14</span>
            </div>
            <div class="status">
                <span class="dot <?= $migrationCount > 0 ? 'green' : 'red' ?>"></span>
                <span>Migrations recorded: <?= $migrationCount ?></span>
            </div>
            <div class="status">
                <span class="dot <?= $adminCount > 0 ? 'green' : 'red' ?>"></span>
                <span>Admin users: <?= $adminCount ?></span>
            </div>
        </div>

        <?php if (count($tables) >= 14 && $adminCount > 0): ?>
        <div class="alert alert-success">
            <strong>Database sudah siap!</strong> Semua 14 tabel sudah ada dan admin sudah dibuat.
        </div>
        <?php endif; ?>

        <div class="alert alert-warning">
            <strong>PERINGATAN:</strong> "Full Setup" akan DROP semua tabel dan buat ulang. Data akan hilang!
        </div>

        <?php if (!empty($output)): ?>
        <div class="card">
            <h3>Output</h3>
            <pre><?= htmlspecialchars(implode("\n", $output)) ?></pre>
        </div>
        <?php endif; ?>

        <div class="card">
            <h3>Full Setup (Drop + Create + Seed)</h3>
            <div class="btn-group">
                <a href="?action=full" class="btn btn-success" onclick="return confirm('SEMUA DATA AKAN DIHAPUS! Lanjutkan?')">Full Setup</a>
            </div>
        </div>

        <div class="card">
            <h3>Per Langkah</h3>
            <div class="btn-group">
                <a href="?action=drop-all" class="btn btn-danger" onclick="return confirm('Drop semua tabel?')">1. Drop All Tables</a>
                <a href="?action=create-tables" class="btn btn-primary">2. Create All Tables</a>
                <a href="?action=seed-admin" class="btn btn-primary">3. Seed Admin</a>
            </div>
        </div>

        <div class="card">
            <h3>Default Admin</h3>
            <p>Username: <code>admin</code>, Password: <code>admin123</code></p>
        </div>

        <div class="card" style="text-align:center">
            <a href="?logout" class="btn btn-danger" onclick="document.cookie='dbsetup_auth=;expires=Thu,01 Jan 1970 00:00:00 UTC;path=/';">Logout</a>
        </div>
    </div>
</body>
</html>
