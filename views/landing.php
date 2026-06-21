<?php $page_title = $shop['name'] . ' - 欢迎光临'; ?>
<?php
// Build the list of platforms this shop has configured (non-empty URL).
// Each entry carries an optional deep-link "scheme" to launch the native app;
// only Dianping has a reliable scheme (via the numeric shop id) for now.
$enabled_platforms = [];
foreach (platforms() as $key => $meta) {
    $platform_url = trim((string) ($shop[$key . '_url'] ?? ''));
    if ($platform_url === '') {
        continue;
    }
    $scheme = '';
    if ($key === 'dianping' && !empty($shop['dianping_shop_id'])) {
        $scheme = 'dianping://shopinfo?id=' . rawurlencode((string) $shop['dianping_shop_id']);
    }
    $enabled_platforms[] = [
        'key'    => $key,
        'label'  => $meta['label'],
        'color'  => $meta['color'],
        'icon'   => $meta['icon'],
        'url'    => $platform_url,
        'scheme' => $scheme,
    ];
}
?>
<?php ob_start(); ?>
<style>
    body {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .landing-card { max-width: 500px; width: 100%; animation: fadeInUp 0.6s ease; }
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .shop-logo {
        width: 120px; height: 120px; object-fit: cover; border-radius: 50%;
        border: 5px solid white; box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    }
    .btn-review {
        font-size: 1.15rem; padding: 14px 24px; border-radius: 50px; color: #fff;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2); transition: all 0.3s ease; border: none;
    }
    .btn-review:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0,0,0,0.3); color: #fff; }
    .btn-review:disabled { opacity: 0.65; transform: none; }
    .stars { font-size: 2rem; color: #ffc107; animation: pulse 1.5s ease infinite; }
    @keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.1); } }
</style>
<?php $head_extra = ob_get_clean(); ?>

<div class="container">
    <div class="landing-card">
        <div class="card shadow-lg">
            <div class="card-body text-center p-5">
                <!-- Logo -->
                <?php if (!empty($shop['logo_url'])): ?>
                    <img src="<?= e($shop['logo_url']) ?>" alt="<?= e($shop['name']) ?>" class="shop-logo mb-4">
                <?php else: ?>
                    <div class="mb-4"><i class="bi bi-shop" style="font-size: 5rem; color: #667eea;"></i></div>
                <?php endif; ?>

                <h2 class="mb-4"><?= e($shop['name']) ?></h2>

                <div class="stars mb-4">⭐⭐⭐⭐⭐</div>

                <p class="lead mb-4">
                    <?php if (!empty($shop['description'])): ?>
                        <?= e($shop['description']) ?>
                    <?php else: ?>
                        感谢您的光临！<br>请为我们点评，您的支持是我们前进的动力！
                    <?php endif; ?>
                </p>

                <?php if (!empty($shop['review_template'])): ?>
                <div class="alert alert-info text-start mb-4" style="font-size:0.95rem;">
                    <strong>💡 好评模板（点击按钮后自动复制）：</strong><br>
                    <span class="text-dark"><?= e($shop['review_template']) ?></span>
                </div>
                <?php endif; ?>

                <?php if (!empty($enabled_platforms)): ?>
                    <p class="text-muted mb-2"><small>请选择您要点评的平台：</small></p>
                    <div class="d-grid gap-3 mb-3">
                        <?php foreach ($enabled_platforms as $p): ?>
                        <button type="button"
                                class="btn btn-review btn-lg review-btn"
                                style="background-color: <?= e($p['color']) ?>;"
                                data-url="<?= e($p['url']) ?>"
                                data-scheme="<?= e($p['scheme']) ?>">
                            <i class="bi <?= e($p['icon']) ?>"></i> 去<?= e($p['label']) ?>点评
                        </button>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">店铺点评链接未配置，请联系商家。</div>
                <?php endif; ?>

                <div id="successTip" style="display:none;" class="alert alert-success">
                    <strong>✅ 好评已复制到剪贴板！</strong><br>
                    <small>打开 App 后，长按评价框粘贴即可</small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<script>
// Copy + jump logic — triggered by user click on a platform button.
const visitId = <?= (int) $visit_id ?>;
const reviewText = <?= json_encode($shop['review_template'] ?? '', JSON_UNESCAPED_UNICODE) ?>;
const trackUrl = <?= json_encode(url('/api/track/' . (int) $visit_id), JSON_UNESCAPED_UNICODE) ?>;

function trackClick() {
    fetch(trackUrl, { method: 'POST' }).catch(() => {});
}

function copyToClipboard(text) {
    return new Promise((resolve, reject) => {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text)
                .then(() => resolve('clipboard-api'))
                .catch(() => { copyViaExecCommand(text).then(resolve).catch(reject); });
        } else {
            copyViaExecCommand(text).then(resolve).catch(reject);
        }
    });
}

function copyViaExecCommand(text) {
    return new Promise((resolve, reject) => {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.top = '0';
        textarea.style.left = '0';
        textarea.style.width = '1px';
        textarea.style.height = '1px';
        textarea.style.padding = '0';
        textarea.style.border = 'none';
        textarea.style.outline = 'none';
        textarea.style.boxShadow = 'none';
        textarea.style.background = 'transparent';
        document.body.appendChild(textarea);
        textarea.focus();
        textarea.select();
        try {
            const ok = document.execCommand('copy');
            document.body.removeChild(textarea);
            ok ? resolve('execCommand') : reject(new Error('execCommand failed'));
        } catch (err) {
            document.body.removeChild(textarea);
            reject(err);
        }
    });
}

// Wire every platform button: copy the review template, then jump to that platform.
document.querySelectorAll('.review-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const url = btn.getAttribute('data-url');
        const scheme = btn.getAttribute('data-scheme');
        const original = btn.innerHTML;

        // Disable all buttons during the handoff to avoid double taps.
        document.querySelectorAll('.review-btn').forEach(function (b) { b.disabled = true; });
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>处理中...';
        trackClick();

        const go = function () { jumpTo(scheme, url); };

        if (reviewText) {
            copyToClipboard(reviewText)
                .then(() => {
                    document.getElementById('successTip').style.display = 'block';
                    btn.innerHTML = '✅ 已复制，正在跳转...';
                    setTimeout(go, 800);
                })
                .catch(() => {
                    btn.innerHTML = '复制失败，直接跳转...';
                    setTimeout(go, 1000);
                });
        } else {
            go();
        }
    });
});

function jumpTo(scheme, url) {
    // Prefer launching the native app via its deep-link scheme so the customer
    // lands inside the app. Fall back to the web URL if the app isn't installed.
    if (scheme) {
        openAppWithFallback(scheme, url);
    } else if (url) {
        window.location.href = url;
    } else {
        alert('店铺链接未配置');
    }
}

// Try to open an app via a custom URL scheme. If the page is still visible
// after `timeout` ms (i.e. the app didn't take over), go to the fallback URL.
function openAppWithFallback(scheme, fallbackUrl, timeout) {
    timeout = timeout || 2000;
    let switched = false;
    const markSwitched = function () { switched = true; };

    // These fire when the app opens and the browser tab is backgrounded.
    document.addEventListener('visibilitychange', markSwitched);
    window.addEventListener('pagehide', markSwitched);
    window.addEventListener('blur', markSwitched);

    // Attempt to launch the app.
    window.location.href = scheme;

    setTimeout(function () {
        document.removeEventListener('visibilitychange', markSwitched);
        window.removeEventListener('pagehide', markSwitched);
        window.removeEventListener('blur', markSwitched);
        // App didn't open (page never hidden) -> use the web fallback.
        if (!switched && !document.hidden && fallbackUrl) {
            window.location.href = fallbackUrl;
        }
    }, timeout);
}
</script>
<?php $scripts_extra = ob_get_clean(); ?>
