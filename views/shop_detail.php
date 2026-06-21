<?php $page_title = '店铺详情 - ' . $shop['name']; ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= e(url('/admin')) ?>">
            <i class="bi bi-shop"></i> NFC 营销系统
        </a>
    </div>
</nav>

<div class="container mt-4">
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-info-circle"></i> 店铺信息</h5>
            <div>
                <a href="<?= e(url('/admin/shop/' . $shop['id'] . '/edit')) ?>" class="btn btn-warning btn-sm">
                    <i class="bi bi-pencil"></i> 编辑
                </a>
                <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal">
                    <i class="bi bi-trash"></i> 删除
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table">
                        <tr><th>店铺名称:</th><td><?= e($shop['name']) ?></td></tr>
                        <tr>
                            <th>状态:</th>
                            <td>
                                <?php if ($shop['is_active']): ?>
                                    <span class="badge bg-success">启用</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">禁用</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>点评平台链接:</th>
                            <td>
                                <?php
                                $any_platform = false;
                                foreach (platforms() as $pkey => $pmeta):
                                    $purl = trim((string) ($shop[$pkey . '_url'] ?? ''));
                                    if ($purl === '') {
                                        continue;
                                    }
                                    $any_platform = true;
                                ?>
                                    <div class="mb-1">
                                        <span class="badge" style="background-color: <?= e($pmeta['color']) ?>;">
                                            <i class="bi <?= e($pmeta['icon']) ?>"></i> <?= e($pmeta['label']) ?>
                                        </span>
                                        <a href="<?= e($purl) ?>" target="_blank">查看 <i class="bi bi-box-arrow-up-right"></i></a>
                                        <?php if ($pkey === 'dianping' && !empty($shop['dianping_shop_id'])): ?>
                                            <small class="text-muted">（App ID: <?= e($shop['dianping_shop_id']) ?>）</small>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (!$any_platform): ?>
                                    <span class="text-muted">未配置任何平台链接</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>NFC 写入链接:</th>
                            <td>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="nfcUrl" value="<?= e($shop['nfc_url']) ?>" readonly>
                                    <button class="btn btn-outline-secondary" type="button" onclick="copyNfcUrl(event)">
                                        <i class="bi bi-clipboard"></i> 复制
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <th>落地页预览:</th>
                            <td><a href="<?= e(url('/s/' . $shop['short_code'])) ?>" target="_blank">打开 <i class="bi bi-box-arrow-up-right"></i></a></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6 text-center">
                    <h6>NFC 写入二维码</h6>
                    <div id="qrcode" style="display:inline-block; padding:10px; background:#fff;"></div>
                    <p class="text-muted mt-2"><small>使用 NFC 工具 App 扫描此二维码，可直接写入链接到 NFC 标签</small></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0"><i class="bi bi-graph-up"></i> 数据统计</h5></div>
        <div class="card-body">
            <div class="row text-center">
                <div class="col-md-4"><h3><?= (int) $shop['scan_count'] ?></h3><p class="text-muted">总扫码数</p></div>
                <div class="col-md-4"><h3><?= (int) $shop['click_count'] ?></h3><p class="text-muted">总点击数</p></div>
                <div class="col-md-4"><h3><?= e((string) $shop['click_rate']) ?>%</h3><p class="text-muted">点击率</p></div>
            </div>
        </div>
    </div>

    <!-- Recent Visits -->
    <div class="card">
        <div class="card-header"><h5 class="mb-0"><i class="bi bi-clock-history"></i> 最近访问记录</h5></div>
        <div class="card-body">
            <?php if (!empty($recent_visits)): ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr><th>时间</th><th>IP</th><th>设备</th><th>是否点击</th><th>点击时间</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_visits as $v): ?>
                            <tr>
                                <td><?= e(date('m-d H:i:s', strtotime($v['visited_at']))) ?></td>
                                <td><?= e($v['ip_address']) ?></td>
                                <td><small><?= e(mb_substr((string) $v['user_agent'], 0, 50)) ?>...</small></td>
                                <td>
                                    <?php if ($v['clicked']): ?>
                                        <span class="badge bg-success">是</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">否</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $v['clicked_at'] ? e(date('m-d H:i:s', strtotime($v['clicked_at']))) : '-' ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted text-center">暂无访问记录</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-3">
        <a href="<?= e(url('/admin')) ?>" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> 返回列表
        </a>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">确认删除</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                确定要删除店铺 "<?= e($shop['name']) ?>" 吗？此操作无法撤销，所有相关的访问数据也会被删除。
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                <form method="POST" action="<?= e(url('/admin/shop/' . $shop['id'] . '/delete')) ?>" style="display:inline;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger">确认删除</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<!-- QR code generated client-side; no server library needed -->
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
new QRCode(document.getElementById('qrcode'), {
    text: <?= json_encode($shop['nfc_url'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    width: 256,
    height: 256,
    correctLevel: QRCode.CorrectLevel.L
});

function copyNfcUrl(event) {
    const input = document.getElementById('nfcUrl');
    input.select();
    document.execCommand('copy');
    const btn = event.target.closest('button');
    const original = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-check"></i> 已复制';
    setTimeout(() => { btn.innerHTML = original; }, 2000);
}
</script>
<?php $scripts_extra = ob_get_clean(); ?>
