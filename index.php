<?php
// Front controller — single entry point for all routes.
// Mirrors the original Flask app.py route table.

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';

// Ensure schema + admin exist (cheap: CREATE TABLE IF NOT EXISTS).
init_db();

// ---- Resolve the route path (works with or without URL rewriting) ----
$uri    = route_path();              // e.g. "/", "/admin", "/s/abc123"
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$db     = get_db();

// ---- Tiny router: match METHOD + path (with optional capture) ----
function route(string $method, string $pattern, string $uri, callable $handler): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        return;
    }
    // Convert pattern like /s/{code} into a regex.
    $regex = '#^' . preg_replace('#\{[a-z_]+\}#', '([^/]+)', $pattern) . '$#';
    if (preg_match($regex, $uri, $m)) {
        array_shift($m);
        $handler(...$m);
        exit;
    }
}

// =================== Public routes ===================

// Home -> admin dashboard
route('GET', '/', $uri, function () {
    redirect('/admin');
});

// Landing page — NFC scan destination
route('GET', '/s/{code}', $uri, function ($code) use ($db) {
    $stmt = $db->prepare('SELECT * FROM shops WHERE short_code = ? AND is_active = 1');
    $stmt->execute([$code]);
    $shop = $stmt->fetch();
    if (!$shop) {
        http_response_code(404);
        die('店铺不存在或已停用');
    }

    // Record the visit.
    $now = date('Y-m-d H:i:s');
    $ins = $db->prepare(
        'INSERT INTO visits (shop_id, ip_address, user_agent, clicked, visited_at)
         VALUES (?, ?, ?, 0, ?)'
    );
    $ins->execute([$shop['id'], client_ip(), user_agent(), $now]);
    $visit_id = (int) $db->lastInsertId();

    render('landing', ['shop' => $shop, 'visit_id' => $visit_id]);
});

// AJAX click tracking (called by the landing page button)
route('POST', '/api/track/{id}', $uri, function ($id) use ($db) {
    mark_clicked($db, (int) $id);
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
});

// Direct click tracking + redirect (fallback, no-JS path)
route('GET', '/click/{id}', $uri, function ($id) use ($db) {
    $stmt = $db->prepare(
        'SELECT v.id, s.* FROM visits v
         JOIN shops s ON s.id = v.shop_id WHERE v.id = ?'
    );
    $stmt->execute([(int) $id]);
    $row = $stmt->fetch();
    if (!$row) {
        http_response_code(404);
        die('记录不存在');
    }
    mark_clicked($db, (int) $id);
    // Redirect to the first configured platform URL (web fallback when JS is off).
    $target = '';
    foreach (platforms() as $pkey => $_meta) {
        $u = trim((string) ($row[$pkey . '_url'] ?? ''));
        if ($u !== '') {
            $target = $u;
            break;
        }
    }
    if ($target === '') {
        http_response_code(404);
        die('店铺链接未配置');
    }
    redirect($target);
});

// =================== Admin routes ===================

// Login
route('GET', '/login', $uri, function () use ($db) {
    if (is_logged_in()) {
        redirect('/admin');
    }
    render('login', []);
});

route('POST', '/login', $uri, function () use ($db) {
    check_csrf();
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $db->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        boot_session();
        session_regenerate_id(true);
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        flash('success', '登录成功');
        redirect('/admin');
    }
    flash('danger', '用户名或密码错误');
    redirect('/login');
});

// Logout
route('GET', '/logout', $uri, function () {
    require_login();
    boot_session();
    $_SESSION = [];
    session_destroy();
    redirect('/login');
});

// Dashboard
route('GET', '/admin', $uri, function () use ($db) {
    require_login();

    $shops = $db->query(
        'SELECT * FROM shops ORDER BY created_at DESC'
    )->fetchAll();

    // Attach per-shop stats.
    foreach ($shops as &$s) {
        attach_stats($db, $s);
    }
    unset($s);

    $total_scans  = (int) $db->query('SELECT COUNT(*) FROM visits')->fetchColumn();
    $total_clicks = (int) $db->query('SELECT COUNT(*) FROM visits WHERE clicked = 1')->fetchColumn();
    $active_shops = 0;
    foreach ($shops as $s) {
        if ($s['is_active']) {
            $active_shops++;
        }
    }

    $stats = [
        'total_shops'  => count($shops),
        'active_shops' => $active_shops,
        'total_scans'  => $total_scans,
        'total_clicks' => $total_clicks,
        'click_rate'   => $total_scans > 0 ? round($total_clicks / $total_scans * 100, 2) : 0,
    ];

    render('dashboard', ['shops' => $shops, 'stats' => $stats]);
});

// New shop (form)
route('GET', '/admin/shop/new', $uri, function () {
    require_login();
    render('shop_form', ['shop' => null]);
});

// New shop (submit)
route('POST', '/admin/shop/new', $uri, function () use ($db) {
    require_login();
    check_csrf();

    // Generate a unique short code.
    do {
        $code = generate_short_code();
        $chk = $db->prepare('SELECT id FROM shops WHERE short_code = ?');
        $chk->execute([$code]);
    } while ($chk->fetch());

    $now = date('Y-m-d H:i:s');
    $shop_id_raw = trim($_POST['dianping_shop_id'] ?? '');
    $stmt = $db->prepare(
        'INSERT INTO shops
         (name, short_code, dianping_shop_id, dianping_url,
          meituan_url, douyin_url, xiaohongshu_url, kuaishou_url,
          review_template, description, logo_url, is_active, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)'
    );
    $stmt->execute([
        $_POST['name'] ?? '',
        $code,
        $shop_id_raw !== '' ? $shop_id_raw : null,
        trim($_POST['dianping_url'] ?? ''),
        trim($_POST['meituan_url'] ?? ''),
        trim($_POST['douyin_url'] ?? ''),
        trim($_POST['xiaohongshu_url'] ?? ''),
        trim($_POST['kuaishou_url'] ?? ''),
        $_POST['review_template'] ?? '',
        $_POST['description'] ?? '',
        $_POST['logo_url'] ?? '',
        $now,
        $now,
    ]);
    $new_id = (int) $db->lastInsertId();
    flash('success', '店铺 "' . ($_POST['name'] ?? '') . '" 创建成功！');
    redirect('/admin/shop/' . $new_id);
});

// Shop detail
route('GET', '/admin/shop/{id}', $uri, function ($id) use ($db) {
    require_login();
    $stmt = $db->prepare('SELECT * FROM shops WHERE id = ?');
    $stmt->execute([(int) $id]);
    $shop = $stmt->fetch();
    if (!$shop) {
        http_response_code(404);
        die('店铺不存在');
    }
    attach_stats($db, $shop);

    $rv = $db->prepare(
        'SELECT * FROM visits WHERE shop_id = ? ORDER BY visited_at DESC LIMIT 20'
    );
    $rv->execute([(int) $id]);
    $recent = $rv->fetchAll();

    render('shop_detail', ['shop' => $shop, 'recent_visits' => $recent]);
});

// Edit shop (form)
route('GET', '/admin/shop/{id}/edit', $uri, function ($id) use ($db) {
    require_login();
    $stmt = $db->prepare('SELECT * FROM shops WHERE id = ?');
    $stmt->execute([(int) $id]);
    $shop = $stmt->fetch();
    if (!$shop) {
        http_response_code(404);
        die('店铺不存在');
    }
    render('shop_form', ['shop' => $shop]);
});

// Edit shop (submit)
route('POST', '/admin/shop/{id}/edit', $uri, function ($id) use ($db) {
    require_login();
    check_csrf();
    $shop_id_raw = trim($_POST['dianping_shop_id'] ?? '');
    $stmt = $db->prepare(
        'UPDATE shops SET name = ?, dianping_url = ?, dianping_shop_id = ?,
         meituan_url = ?, douyin_url = ?, xiaohongshu_url = ?, kuaishou_url = ?,
         review_template = ?, description = ?, logo_url = ?, is_active = ?,
         updated_at = ? WHERE id = ?'
    );
    $stmt->execute([
        $_POST['name'] ?? '',
        trim($_POST['dianping_url'] ?? ''),
        $shop_id_raw !== '' ? $shop_id_raw : null,
        trim($_POST['meituan_url'] ?? ''),
        trim($_POST['douyin_url'] ?? ''),
        trim($_POST['xiaohongshu_url'] ?? ''),
        trim($_POST['kuaishou_url'] ?? ''),
        $_POST['review_template'] ?? '',
        $_POST['description'] ?? '',
        $_POST['logo_url'] ?? '',
        (($_POST['is_active'] ?? '') === 'on') ? 1 : 0,
        date('Y-m-d H:i:s'),
        (int) $id,
    ]);
    flash('success', '店铺 "' . ($_POST['name'] ?? '') . '" 更新成功！');
    redirect('/admin/shop/' . (int) $id);
});

// Delete shop
route('POST', '/admin/shop/{id}/delete', $uri, function ($id) use ($db) {
    require_login();
    check_csrf();
    $stmt = $db->prepare('SELECT name FROM shops WHERE id = ?');
    $stmt->execute([(int) $id]);
    $shop = $stmt->fetch();
    $name = $shop['name'] ?? '';
    // Delete visits explicitly first, so cleanup works even if the table
    // engine doesn't enforce the ON DELETE CASCADE foreign key (e.g. MyISAM).
    $db->prepare('DELETE FROM visits WHERE shop_id = ?')->execute([(int) $id]);
    $del = $db->prepare('DELETE FROM shops WHERE id = ?');
    $del->execute([(int) $id]);
    flash('warning', '店铺 "' . $name . '" 已删除');
    redirect('/admin');
});

// ---- No route matched ----
http_response_code(404);
die('页面不存在');

// =================== Support functions ===================

// Mark a visit as clicked (idempotent).
function mark_clicked(PDO $db, int $visit_id): void
{
    $stmt = $db->prepare('SELECT clicked FROM visits WHERE id = ?');
    $stmt->execute([$visit_id]);
    $row = $stmt->fetch();
    if ($row && !$row['clicked']) {
        $upd = $db->prepare('UPDATE visits SET clicked = 1, clicked_at = ? WHERE id = ?');
        $upd->execute([date('Y-m-d H:i:s'), $visit_id]);
    }
}

// Compute scan/click/rate + nfc_url and attach onto a shop row.
function attach_stats(PDO $db, array &$shop): void
{
    $stmt = $db->prepare('SELECT COUNT(*) FROM visits WHERE shop_id = ?');
    $stmt->execute([$shop['id']]);
    $scan = (int) $stmt->fetchColumn();

    $stmt = $db->prepare('SELECT COUNT(*) FROM visits WHERE shop_id = ? AND clicked = 1');
    $stmt->execute([$shop['id']]);
    $click = (int) $stmt->fetchColumn();

    $shop['scan_count']  = $scan;
    $shop['click_count'] = $click;
    $shop['click_rate']  = $scan > 0 ? round($click / $scan * 100, 2) : 0;
    $shop['nfc_url']     = url('/s/' . $shop['short_code']);
}

// Render a view from /views with the layout wrapper.
function render(string $view, array $data): void
{
    extract($data, EXTR_SKIP);
    $flashes = take_flashes();

    ob_start();
    require __DIR__ . '/views/' . $view . '.php';
    $content = ob_get_clean();

    // Page <title> may be set by the view via $page_title.
    $title = $page_title ?? 'NFC 营销系统';
    require __DIR__ . '/views/layout.php';
}
