<?php
// Shared helpers: config access, session/auth, CSRF, escaping, URL building.

// ---- Polyfills for PHP < 8.0 (some shared hosts still run 7.x) ----
if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle): bool
    {
        return $needle === '' || strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}
if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

function config(?string $key = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/config.php';
    }
    if ($key === null) {
        return $cfg;
    }
    return $cfg[$key] ?? null;
}

// HTML-escape output. Use everywhere user data is printed.
function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

// ---- Review platform registry ----
// Single source of truth for every supported platform. Drives the shop form,
// the landing-page jump buttons, and the shop-detail link list. Each shop
// stores one URL per platform in the column "{key}_url" (e.g. meituan_url).
// To add another platform later: add an entry here + the matching column.
function platforms(): array
{
    return [
        'dianping'    => ['label' => '大众点评', 'color' => '#FF6633', 'icon' => 'bi-star-fill',          'placeholder' => 'https://www.dianping.com/shop/xxxxx'],
        'meituan'     => ['label' => '美团',     'color' => '#FFB000', 'icon' => 'bi-shop',                'placeholder' => 'https://www.meituan.com/...'],
        'douyin'      => ['label' => '抖音',     'color' => '#161823', 'icon' => 'bi-music-note-beamed',   'placeholder' => 'https://v.douyin.com/xxxxx'],
        'xiaohongshu' => ['label' => '小红书',   'color' => '#FF2442', 'icon' => 'bi-book-half',           'placeholder' => 'https://www.xiaohongshu.com/... 或 http://xhslink.com/xxxxx'],
        'kuaishou'    => ['label' => '快手',     'color' => '#FF7300', 'icon' => 'bi-camera-reels',        'placeholder' => 'https://www.kuaishou.com/...'],
    ];
}

// Start session once, with a stable name.
function boot_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('nfc_admin');
        session_start();
    }
}

function is_logged_in(): bool
{
    boot_session();
    return !empty($_SESSION['user_id']);
}

function current_username(): string
{
    boot_session();
    return $_SESSION['username'] ?? '';
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('/login');
    }
}

// ---- CSRF protection for POST forms ----
function csrf_token(): string
{
    boot_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    boot_session();
    $sent = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(403);
        die('表单已过期，请刷新页面重试。');
    }
}

// ---- Flash messages (one-shot notices across redirects) ----
function flash(string $category, string $message): void
{
    boot_session();
    $_SESSION['flash'][] = ['category' => $category, 'message' => $message];
}

function take_flashes(): array
{
    boot_session();
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---- Short code generation (lowercase letters + digits, length 6) ----
function generate_short_code(int $length = 6): string
{
    $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
    $out = '';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $out .= $chars[random_int(0, $max)];
    }
    return $out;
}

// ---- URL helpers ----
// This app does NOT rely on mod_rewrite / .htaccess. All app URLs are routed
// through index.php using PATH_INFO, e.g.  https://host/index.php/admin
// That works on Apache, nginx, or any server, with or without URL rewriting.

// Path of the front controller script, e.g. "/index.php" or "/sub/index.php".
function script_name(): string
{
    return str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
}

// Directory the app lives in, e.g. "" at domain root or "/sub" in a subfolder.
// Used for static assets (css), which are served directly by the web server.
function base_dir(): string
{
    return rtrim(str_replace('\\', '/', dirname(script_name())), '/');
}

// Scheme + host only (no path), e.g. "https://270318.xyz".
function base_host(): string
{
    $override = config('base_url');
    if (!empty($override)) {
        // Keep only scheme://host from an override like https://host/whatever
        if (preg_match('#^(https?://[^/]+)#', $override, $m)) {
            return $m[1];
        }
        return rtrim($override, '/');
    }
    $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443)
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host;
}

// Build a full app URL for a route, e.g. url('/admin') -> https://host/index.php/admin
function url(string $route): string
{
    if ($route === '' || $route[0] !== '/') {
        $route = '/' . $route;
    }
    if ($route === '/') {
        $route = '';
    }
    return base_host() . script_name() . $route;
}

// Build a URL for a static asset (served directly, not through index.php).
function asset(string $path): string
{
    if ($path === '' || $path[0] !== '/') {
        $path = '/' . $path;
    }
    return base_dir() . $path;
}

// Parse the requested route path from the current request, independent of
// whether the server rewrites URLs. Returns something like "/" or "/admin".
function route_path(): string
{
    $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $reqPath = $reqPath !== null ? $reqPath : '/';
    $script  = script_name();                 // /index.php  (or /sub/index.php)

    if (str_starts_with($reqPath, $script)) {
        // PATH_INFO style: /index.php/admin  ->  /admin
        $route = substr($reqPath, strlen($script));
    } else {
        // Pretty/rewrite style or bare directory: strip the base directory.
        $bd = base_dir();                     // "" or /sub
        if ($bd !== '' && str_starts_with($reqPath, $bd)) {
            $route = substr($reqPath, strlen($bd));
        } else {
            $route = $reqPath;
        }
    }

    $route = '/' . trim($route, '/');
    return $route;
}

function redirect(string $path): void
{
    // Absolute URL -> use as-is; otherwise treat as an app route.
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

function user_agent(): string
{
    return substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
}
