<?php $page_title = '后台管理 - NFC 营销系统'; ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= e(url('/admin')) ?>">
            <i class="bi bi-shop"></i> NFC 营销系统
        </a>
        <div class="navbar-nav ms-auto">
            <span class="navbar-text me-3">
                <i class="bi bi-person-circle"></i> <?= e(current_username()) ?>
            </span>
            <a class="btn btn-outline-light btn-sm" href="<?= e(url('/logout')) ?>">
                <i class="bi bi-box-arrow-right"></i> 退出
            </a>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['category']) ?> alert-dismissible fade show" role="alert">
            <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5 class="card-title">总店铺数</h5>
                    <h2><?= (int) $stats['total_shops'] ?></h2>
                    <small>活跃: <?= (int) $stats['active_shops'] ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">总扫码数</h5>
                    <h2><?= (int) $stats['total_scans'] ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <h5 class="card-title">总点击数</h5>
                    <h2><?= (int) $stats['total_clicks'] ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5 class="card-title">点击率</h5>
                    <h2><?= e((string) $stats['click_rate']) ?>%</h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Shop List -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-list-ul"></i> 店铺列表</h5>
            <a href="<?= e(url('/admin/shop/new')) ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle"></i> 新建店铺
            </a>
        </div>
        <div class="card-body">
            <?php if (!empty($shops)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th><th>店铺名称</th><th>短链接</th><th>扫码数</th>
                                <th>点击数</th><th>点击率</th><th>状态</th><th>创建时间</th><th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($shops as $shop): ?>
                            <tr>
                                <td><?= (int) $shop['id'] ?></td>
                                <td><?= e($shop['name']) ?></td>
                                <td><code>/s/<?= e($shop['short_code']) ?></code></td>
                                <td><?= (int) $shop['scan_count'] ?></td>
                                <td><?= (int) $shop['click_count'] ?></td>
                                <td><?= e((string) $shop['click_rate']) ?>%</td>
                                <td>
                                    <?php if ($shop['is_active']): ?>
                                        <span class="badge bg-success">启用</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">禁用</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(date('Y-m-d H:i', strtotime($shop['created_at']))) ?></td>
                                <td>
                                    <a href="<?= e(url('/admin/shop/' . $shop['id'])) ?>" class="btn btn-sm btn-info">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?= e(url('/admin/shop/' . $shop['id'] . '/edit')) ?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                    <p class="text-muted mt-3">还没有店铺，<a href="<?= e(url('/admin/shop/new')) ?>">立即创建</a></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
