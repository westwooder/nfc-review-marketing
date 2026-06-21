# NFC Multi-Platform Review Marketing System

[中文文档](README_CN.md) | English

> **⚠️ For Learning & Communication Only**: This project is for learning and technical exchange purposes, demonstrating NFC marketing, short links, and multi-platform redirection implementation. For commercial use, please follow the MIT License and retain author attribution.

A lightweight **NFC card/QR code marketing system** designed for local businesses (restaurants, cafes, salons, etc.) to guide customers to leave reviews on **multiple platforms** and boost online reputation.

**PHP + MySQL shared hosting** optimized, zero dependencies (QR codes generated client-side).

## 部署步骤

### 1. 在 Freehostia 控制面板创建 MySQL 数据库
- 进入控制面板 → MySQL Databases（或 Databases Manager）
- 新建一个数据库，记下：**数据库名 / 用户名 / 密码 / 主机名**
  - 主机名通常是 `mysql.freehostia.com` 之类，以面板显示为准

### 2. 修改 config.php
打开 `config.php`，填入第 1 步拿到的数据库信息，并改掉默认管理员密码：
```php
'db' => [
    'host' => 'mysql.freehostia.com',   // 改成面板里的主机名
    'name' => 'abc12345_dianping',      // 你的数据库名
    'user' => 'abc12345_dp',            // 你的数据库用户名
    'pass' => '你的数据库密码',
    'charset' => 'utf8mb4',
],
'admin' => [
    'username' => 'admin',
    'password' => '改成你自己的强密码',   // 上线前务必改
],
'base_url' => '',   // 留空自动识别域名，推荐留空
'secret_key' => '改成一串随机字符',
```

### 3. 上传文件到主机
用 Freehostia 的「File Manager」或 FTP（如 FileZilla），把 `dianping-php`
目录下的**全部文件**（含 `.htaccess`）上传到网站根目录：

- 如果这是主域名的主站 → 上传到 `/www` 或 `/public_html`（以面板为准）的根目录
- 如果想放在子目录（如 `域名/dianping`）→ 上传到对应子目录即可，代码会自动适配路径

> 注意：`.htaccess` 是隐藏文件，File Manager 里要开启「显示隐藏文件」才能看到/上传。

上传后的目录结构应是：
```
（网站根或子目录）/
├── index.php
├── config.php
├── db.php
├── helpers.php
├── .htaccess
├── views/
│   └── *.php
└── static/css/style.css
```

### 4. 首次访问
浏览器打开你的域名（或 `域名/子目录`）：
- 程序会**自动建表 + 创建管理员账号**
- 会自动跳转到 `/login` 登录页
- 用 config.php 里设置的管理员账号登录

### 5. 创建店铺 → 写 NFC 标签
1. 登录后台 →「新建店铺」，填店铺名、大众点评链接、好评模板
2. 保存后进入店铺详情页，会看到**二维码**和 **NFC 写入链接**
3. 用手机上的「NFC Tools」App，把那条 NFC 链接（`域名/s/xxxxxx`）写入 NFC 标签
4. 顾客手机碰一下标签 → 打开落地页 → 点「一键好评」→ 复制好评 + 跳大众点评

---

## 常见问题

**Q: 打开后显示「数据库连接失败」**
A: 检查 config.php 里的 4 项数据库信息是否和面板完全一致，主机名尤其容易填错。

**Q: 后台能打开，但点链接 404 / 样式丢失**
A: mod_rewrite 没生效。确认 `.htaccess` 已上传；若装在子目录，打开 `.htaccess`
把 `# RewriteBase /dianping/` 那行取消注释并改成你的子目录名。

**Q: 二维码不显示**
A: 二维码用 CDN 的 qrcode 库在浏览器生成，确认能访问 jsdelivr CDN（国内偶尔慢，
刷新或稍等即可）。

**Q: 换了域名后老的 NFC 标签失效了**
A: NFC 链接里写死了域名。换域名后已写入的标签需要重写。建议域名定下来再批量写标签。

**Q: 数据存哪？会丢吗？**
A: 全部存在 MySQL 数据库，不会因重启丢失。建议定期在面板里导出数据库备份。

---

## 安全说明
- 表单都带 CSRF 校验，输出都做了 HTML 转义，密码用 `password_hash` 加密存储。
- `config.php`/`db.php`/`helpers.php` 已通过 `.htaccess` 禁止直接访问。
- 上线前务必：改默认管理员密码、改 `secret_key`。
- 后台是 HTTP Basic 登录态（PHP session），建议主机开启 HTTPS 后使用。

## ✨ Features

### 🎨 Multi-Platform Support
- ✅ **Dianping (大众点评)** - Direct app launch support (requires shop numeric ID)
- ✅ **Meituan (美团)** - Auto app wake-up
- ✅ **Douyin (抖音)** - Short link wake-up
- ✅ **Xiaohongshu (小红书)** - xhslink short link support
- ✅ **Kuaishou (快手)** - Homepage redirection

### 🚀 One-Click Review Flow
1. Customer scans NFC card or QR code
2. Pre-written review template auto-copied to clipboard
3. Select platform and jump to corresponding app
4. Long-press to paste, publish review instantly

### 📊 Admin Dashboard
- Shop management (short link generation, multi-platform URL config)
- Scan statistics (scan count, click count, conversion rate)
- Customizable review templates
- QR code / NFC write URL generation

### 🛠️ Technical Highlights
- **Zero dependency deployment** - Pure PHP + MySQL, no Composer or Node.js
- **Shared hosting friendly** - Optimized for Freehostia and similar budget hosts
- **Auto schema migration** - Database structure detection and upgrade
- **Dual routing compatibility** - Supports both mod_rewrite clean URLs and native PATH_INFO
- **Client-side QR generation** - Browser-based JS library, zero server load

## 🚀 Quick Start

See detailed deployment guide in the original Chinese documentation below.

### Requirements
- PHP 8.0+ (8.3 recommended)
- MySQL 5.7+ / MariaDB 10.3+
- Apache with mod_rewrite (optional, for clean URLs)

### Installation
1. Create database
2. Upload all files (including `.htaccess`)
3. Copy `config.example.php` to `config.php` and edit
4. Visit the site - tables auto-created
5. Login: `admin` / `change-this-password` (change in config.php)

## 🤝 About & Communication

👋 I'm an indie developer passionate about **local business digital transformation** and **smart marketing tools**. This project was born from real-world observations—many small businesses want online marketing but lack simple, effective tools.

### 💬 Looking for Real-World Requirements
If you are:
- 🏪 **Business owner** - Facing pain points with similar tools or have feature ideas
- 💡 **Marketing professional** - Want to explore more NFC/QR code marketing strategies
- 👨‍💻 **Developer** - Interested in contributing

Find me on Xiaohongshu (Little Red Book): **智慧小店Lab**

## 🔧 Commercial Attribution (Required for Commercial Use)

Per MIT License, if you use this system commercially, please retain author attribution in your website footer:

```html
<footer class="text-center py-3 mt-5 border-top">
    <small class="text-muted">
        Powered by <a href="https://github.com/magic/nfc-review-marketing" target="_blank">NFC Review Marketing System</a>
        | Made with ❤️ by <a href="https://github.com/magic" target="_blank">@magic</a>
    </small>
</footer>
```

## 📝 Roadmap

- [ ] WeChat Mini Program / Official Account redirect support
- [ ] Review data visualization dashboard
- [ ] SMS/Email notifications
- [ ] Multi-tenant SaaS mode
- [ ] REST API for third-party integration

## 📄 License

This project is licensed under the [MIT License](LICENSE). **Commercial use requires author attribution** (see LICENSE file for details).

---

<div align="center">

**⚠️ Reminder: For learning purposes only. Please comply with platform terms of service.**

If you find this useful, give it a ⭐ Star!

Made with ❤️ by [magic](https://github.com/magic)

</div>

---

## 原中文部署文档 / Original Chinese Deployment Guide

