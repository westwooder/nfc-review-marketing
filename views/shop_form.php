<?php $page_title = ($shop ? '编辑' : '新建') . '店铺 - NFC 营销系统'; ?>
<?php
// Default texts for the create form (match the original Flask version).
$default_review = '服务态度非常好，环境优雅，菜品味道绝佳，强烈推荐！下次还会再来！';
$default_desc   = '感谢您的光临！请为我们点评，您的支持是我们前进的动力！';
$action = $shop
    ? url('/admin/shop/' . $shop['id'] . '/edit')
    : url('/admin/shop/new');
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= e(url('/admin')) ?>">
            <i class="bi bi-shop"></i> NFC 营销系统
        </a>
    </div>
</nav>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <?php if ($shop): ?>
                            <i class="bi bi-pencil"></i> 编辑店铺
                        <?php else: ?>
                            <i class="bi bi-plus-circle"></i> 新建店铺
                        <?php endif; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?= e($action) ?>">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="name" class="form-label">店铺名称 *</label>
                            <input type="text" class="form-control" id="name" name="name"
                                   value="<?= e($shop['name'] ?? '') ?>" required>
                        </div>

                        <hr>
                        <h6 class="mb-2"><i class="bi bi-link-45deg"></i> 各平台点评链接</h6>
                        <p class="form-text mt-0 mb-3">
                            按需填写，<strong>至少填写一个平台</strong>。落地页会为每个已填写的平台显示一个跳转按钮，
                            顾客点击后会自动复制好评模板并跳转到对应平台。留空的平台不显示。
                        </p>

                        <div class="mb-3">
                            <label for="dianping_url" class="form-label">大众点评店铺链接</label>
                            <input type="url" class="form-control" id="dianping_url" name="dianping_url"
                                   value="<?= e($shop['dianping_url'] ?? '') ?>"
                                   placeholder="https://www.dianping.com/shop/xxxxx">
                            <div class="form-text">
                                店铺在大众点评的网页链接，作为<strong>未安装 App 时的兜底</strong>跳转地址。
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="dianping_shop_id" class="form-label">大众点评店铺数字 ID（强烈建议填写）</label>
                            <input type="text" class="form-control" id="dianping_shop_id" name="dianping_shop_id"
                                   value="<?= e($shop['dianping_shop_id'] ?? '') ?>" placeholder="1014218647855941">
                            <div class="form-text">填写后扫码会<strong>直接唤起大众点评 App 的店铺页</strong>（顾客点"写评价"即可，好评已自动复制）。留空则只能跳网页，可能显示空白页。获取方式：在大众点评商家后台或店铺页查看纯数字 ID。</div>
                        </div>

                        <div class="mb-3">
                            <label for="meituan_url" class="form-label">美团店铺链接</label>
                            <input type="url" class="form-control" id="meituan_url" name="meituan_url"
                                   value="<?= e($shop['meituan_url'] ?? '') ?>"
                                   placeholder="https://www.meituan.com/...">
                            <div class="form-text">美团 App 内分享出来的店铺链接，手机点击通常会自动唤起美团 App。</div>
                        </div>

                        <div class="mb-3">
                            <label for="douyin_url" class="form-label">抖音店铺/主页链接</label>
                            <input type="url" class="form-control" id="douyin_url" name="douyin_url"
                                   value="<?= e($shop['douyin_url'] ?? '') ?>"
                                   placeholder="https://v.douyin.com/xxxxx">
                            <div class="form-text">抖音「分享」得到的链接（v.douyin.com 短链最佳），点击会唤起抖音 App。</div>
                        </div>

                        <div class="mb-3">
                            <label for="xiaohongshu_url" class="form-label">小红书店铺/笔记链接</label>
                            <input type="url" class="form-control" id="xiaohongshu_url" name="xiaohongshu_url"
                                   value="<?= e($shop['xiaohongshu_url'] ?? '') ?>"
                                   placeholder="http://xhslink.com/xxxxx">
                            <div class="form-text">小红书「分享」复制出的链接（xhslink.com 短链最佳），点击会唤起小红书 App。</div>
                        </div>

                        <div class="mb-3">
                            <label for="kuaishou_url" class="form-label">快手店铺/主页链接</label>
                            <input type="url" class="form-control" id="kuaishou_url" name="kuaishou_url"
                                   value="<?= e($shop['kuaishou_url'] ?? '') ?>"
                                   placeholder="https://www.kuaishou.com/...">
                            <div class="form-text">快手「分享」得到的链接，点击会唤起快手 App。</div>
                        </div>
                        <hr>

                        <div class="mb-3">
                            <label for="review_template" class="form-label">预设好评模板 *</label>
                            <textarea class="form-control" id="review_template" name="review_template" rows="3" required><?= e($shop['review_template'] ?? $default_review) ?></textarea>
                            <div class="form-text">这段文字会自动复制到用户剪贴板，方便粘贴评价</div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">落地页文案</label>
                            <textarea class="form-control" id="description" name="description" rows="4"><?= e($shop['description'] ?? $default_desc) ?></textarea>
                            <div class="form-text">这段文字会显示在扫码后的落地页，引导用户点击评价</div>
                        </div>

                        <div class="mb-3">
                            <label for="logo_url" class="form-label">店铺 Logo（选填）</label>
                            <input type="url" class="form-control" id="logo_url" name="logo_url"
                                   value="<?= e($shop['logo_url'] ?? '') ?>"
                                   placeholder="https://example.com/logo.png">
                            <div class="form-text">显示在落地页顶部的店铺 Logo 图片链接</div>
                        </div>

                        <?php if ($shop): ?>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                                       <?= $shop['is_active'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_active">启用此店铺</label>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between">
                            <a href="<?= e(url('/admin')) ?>" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> 返回
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> 保存
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
