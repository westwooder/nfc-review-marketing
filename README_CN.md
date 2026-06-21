# 🎯 NFC 多平台点评营销系统

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![PHP Version](https://img.shields.io/badge/PHP-8.0%2B-blue)](https://www.php.net/)
[![PRs Welcome](https://img.shields.io/badge/PRs-welcome-brightgreen.svg)](https://github.com/magic/nfc-review-marketing/pulls)

> **⚠️ 学习交流项目**: 本项目仅供学习和技术交流使用，展示 NFC 营销、短链接和多平台跳转的实现思路。如需商业使用，请遵循 MIT 协议保留作者署名。

一个轻量级的 **NFC 卡片/二维码营销系统**，帮助本地商家（餐厅、咖啡店、美容院等）引导顾客在**多个点评平台**留下好评，提升线上口碑。

## ✨ 核心特性

### 🎨 多平台支持
- ✅ **大众点评** - 支持 App 直跳（需填写店铺数字 ID）
- ✅ **美团** - 自动唤起 App
- ✅ **抖音** - 短链接唤醒
- ✅ **小红书** - xhslink 短链接唤醒
- ✅ **快手** - 主页跳转

### 🚀 一键好评流程
1. 顾客扫描 NFC 卡片或二维码
2. 自动复制预设好评模板到剪贴板
3. 选择平台后跳转到对应 App
4. 长按粘贴，一键发布好评

### 📊 后台管理
- 店铺管理（短链接生成、多平台链接配置）
- 扫码统计（扫码次数、点击次数、转化率）
- 自定义好评模板
- 二维码/NFC 写入链接生成

### 🛠️ 技术亮点
- **零依赖部署** - 纯 PHP + MySQL，无需 Composer 或 Node.js
- **共享主机友好** - 为 Freehostia 等廉价主机优化，也适用于任何支持 PHP 的环境
- **自动 Schema 迁移** - 数据库表结构自动检测和升级
- **双路由兼容** - 同时支持 mod_rewrite 美化 URL 和原生 PATH_INFO
- **客户端二维码生成** - 使用浏览器端 JS 库，零服务器负载

## 📸 预览

```
┌─────────────────────────────────────┐
│      🏪 欢迎光临 XX 咖啡店            │
│                                     │
│   ⭐⭐⭐⭐⭐                          │
│   扫码即可获得专属优惠                │
│   顺便帮我们点个好评吧 😊             │
│                                     │
│  [去大众点评点评] 🟠                 │
│  [去美团点评]     🟡                 │
│  [去抖音点评]     ⚫                 │
│                                     │
│  ✅ 好评模板已自动复制！              │
└─────────────────────────────────────┘
```

## 🚀 快速开始

### 环境要求
- PHP 8.0+（推荐 8.3）
- MySQL 5.7+ / MariaDB 10.3+
- Apache with mod_rewrite（可选，用于美化 URL）

### 部署步骤

1. **创建数据库**
   ```sql
   CREATE DATABASE nfc_review CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. **上传文件**
   - 将所有文件（含 `.htaccess`）上传到网站根目录或子目录
   - 复制 `config.example.php` 为 `config.php`
   - 编辑 `config.php`，填入数据库信息

3. **首次访问**
   - 打开浏览器访问站点，系统自动创建数据库表
   - 默认管理员账号：`admin` / `change-this-password`（请在 `config.php` 中修改）

4. **登录后台**
   - 访问 `https://yourdomain.com/admin`（或 `https://yourdomain.com/index.php/admin`）
   - 创建店铺、配置平台链接、生成 NFC 写入 URL

详细部署文档见 [README.md](README.md)

## 📁 目录结构

```
nfc-review-marketing/
├── index.php              # 前端控制器（路由 + 业务逻辑）
├── config.php             # 配置文件（需自行创建）
├── config.example.php     # 配置模板
├── db.php                 # 数据库初始化 + Schema 迁移
├── helpers.php            # 工具函数（平台注册表、URL 构建等）
├── .htaccess              # Apache 路由规则
├── views/                 # 视图模板
│   ├── landing.php        # 顾客扫码落地页
│   ├── dashboard.php      # 管理后台首页
│   ├── shop_form.php      # 店铺编辑表单
│   ├── shop_detail.php    # 店铺详情 + 统计
│   └── ...
└── static/                # 静态资源
    └── css/style.css
```

## 🎯 使用场景

- **餐饮店** - 结账时递上 NFC 卡，引导顾客好评返现
- **咖啡店** - 桌贴二维码，扫码留评送下次折扣券
- **美容美发** - 服务后邀请扫码，累积线上口碑
- **民宿酒店** - 退房前引导点评，提升平台排名
- **零售门店** - 收银台 NFC 标签，提升复购率

## 🤝 关于作者 & 交流

👋 我是一名独立开发者，对**本地商家数字化转型**和**智能营销工具**充满热情。这个项目源于真实场景的观察——很多小商家想做线上营销，但缺少简单好用的工具。

### 💬 寻找真实需求
如果你是：
- 🏪 **商家** - 在用类似工具遇到痛点，或有新的需求想法
- 💡 **营销从业者** - 想探讨 NFC/二维码营销的更多玩法
- 👨‍💻 **开发者** - 想一起完善这个项目

欢迎来小红书找我聊：

<div align="center">

### 📱 小红书：**智慧小店Lab**

**账号简介**：探索 NFC 营销、扫码技术、本地商家数字化的实战案例与开源工具  
**头像设计**：蓝紫渐变背景 + 白色 NFC 芯片图标 + "Lab" 字样  
（详细设计方案见下方👇）

</div>

## 🔧 配置商业署名（商用必读）

根据 MIT 协议，如果你将本系统用于商业用途，请在网站底部保留作者署名：

### 方法 1：修改 `views/layout.php`

在 `</body>` 标签前添加：

```html
<footer class="text-center py-3 mt-5 border-top">
    <small class="text-muted">
        Powered by <a href="https://github.com/magic/nfc-review-marketing" target="_blank">NFC Review Marketing System</a>
        | Made with ❤️ by <a href="https://github.com/magic" target="_blank">@magic</a>
    </small>
</footer>
```

### 方法 2：在现有页脚追加

如果你已有自定义页脚，只需添加这行：

```html
<a href="https://github.com/magic/nfc-review-marketing">营销系统 by @magic</a>
```

**商用提示**：保留署名是对开源作者的尊重，也让更多人发现好用的工具 🙏

## 📝 开发计划

- [ ] 微信小程序/公众号跳转支持
- [ ] 好评数据可视化仪表盘
- [ ] 短信/邮件通知（扫码提醒）
- [ ] 多商户 SaaS 模式
- [ ] API 接口（供第三方系统集成）

## 🐛 问题反馈

遇到 Bug 或有功能建议？欢迎提 [Issue](https://github.com/magic/nfc-review-marketing/issues)

## 📄 开源协议

本项目采用 [MIT License](LICENSE) 开源，**商业使用需保留作者署名**（详见 LICENSE 文件）。

---

<div align="center">

**⚠️ 再次提醒：本项目仅供学习交流，请遵守各平台服务条款**

如果觉得有用，给个 ⭐ Star 吧！

Made with ❤️ by [magic](https://github.com/magic)

</div>
