<?php
// Database connection + schema bootstrap.
// Creates tables and the default admin user automatically on first run.

require_once __DIR__ . '/helpers.php';

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $cfg = config('db');
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['name'],
        $cfg['charset']
    );

    try {
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        // Avoid leaking credentials; show a friendly hint.
        http_response_code(500);
        die('数据库连接失败，请检查 config.php 中的数据库配置。');
    }

    return $pdo;
}

// Create tables if they don't exist, and seed the admin user.
function init_db(): void
{
    $db = get_db();

    $db->exec("
        CREATE TABLE IF NOT EXISTS shops (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(200) NOT NULL,
            short_code VARCHAR(10) NOT NULL UNIQUE,
            dianping_shop_id VARCHAR(50) NULL,
            dianping_url TEXT NULL,
            meituan_url TEXT NULL,
            douyin_url TEXT NULL,
            xiaohongshu_url TEXT NULL,
            kuaishou_url TEXT NULL,
            review_template TEXT NULL,
            description TEXT NULL,
            logo_url VARCHAR(500) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX idx_short_code (short_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $db->exec("
        CREATE TABLE IF NOT EXISTS visits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            shop_id INT NOT NULL,
            ip_address VARCHAR(50) NULL,
            user_agent VARCHAR(500) NULL,
            clicked TINYINT(1) NOT NULL DEFAULT 0,
            visited_at DATETIME NOT NULL,
            clicked_at DATETIME NULL,
            INDEX idx_shop_id (shop_id),
            CONSTRAINT fk_visit_shop FOREIGN KEY (shop_id)
                REFERENCES shops(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $db->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(80) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Seed admin user if missing.
    $admin = config('admin');
    $stmt = $db->prepare('SELECT id FROM users WHERE username = ?');
    $stmt->execute([$admin['username']]);
    if (!$stmt->fetch()) {
        $ins = $db->prepare('INSERT INTO users (username, password) VALUES (?, ?)');
        $ins->execute([
            $admin['username'],
            password_hash($admin['password'], PASSWORD_DEFAULT),
        ]);
    }

    // Migrate older installs: add per-platform URL columns if they are missing.
    ensure_shop_columns($db);
}

// Add any missing platform URL columns to an existing `shops` table.
// Safe to run on every request (only ALTERs when a column is actually absent).
function ensure_shop_columns(PDO $db): void
{
    $existing = [];
    foreach ($db->query('SHOW COLUMNS FROM shops')->fetchAll() as $col) {
        $existing[$col['Field']] = true;
    }

    $wanted = [
        'meituan_url'     => 'ADD COLUMN meituan_url TEXT NULL',
        'douyin_url'      => 'ADD COLUMN douyin_url TEXT NULL',
        'xiaohongshu_url' => 'ADD COLUMN xiaohongshu_url TEXT NULL',
        'kuaishou_url'    => 'ADD COLUMN kuaishou_url TEXT NULL',
    ];

    $adds = [];
    foreach ($wanted as $name => $clause) {
        if (!isset($existing[$name])) {
            $adds[] = $clause;
        }
    }
    if ($adds) {
        $db->exec('ALTER TABLE shops ' . implode(', ', $adds));
    }
}
