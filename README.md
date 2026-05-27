# VR 全景漫游管理与用户系统 (VR_Panorama_Platform)

## 📖 项目简介

本项目是一个基于 PHP + MySQL 开发的**VR全景漫游管理与用户系统**。
系统集成了全景项目的创建、编辑、场景管理、文章管理、媒体库（素材）管理等核心业务模块；提供强大的前端交互体验，支持整站**日间 / 夜间 / 自动主题模式**平滑切换，内置工作台、全景社区展示和作品搜索等功能。

### 🌟 核心特性

- **全景项目创作**：在 Web 端直接上传全景图，生成多场景切片，设置视角、热点并发布。
- **完善的用户系统**：用户注册、登录、密码找回，支持阿里云验证码 2.0 / 极验等多种人机验证。
- **工作台与素材管理**：强大的文件管理器，支持多级文件夹软删除、移动、重命名及素材统计。
- **现代化 UI 设计**：基于 Tailwind CSS，整站深度适配 Dark Mode（夜间模式），提供极其平滑的交互动画与微动效。
- **伪静态与路由**：单一入口 `public/index.php` 架构，支持全站自定义伪静态规则与友好的 URL（如 `/vr/短码`）。

***

## 🛠 技术栈

- **后端语言**：PHP 7.4+
- **数据库**：MySQL 5.7+ / MariaDB
- **Web 服务器**：Nginx / OpenResty

### 引用项目

| 项目               | 用途     | 说明                                                     |
| ---------------- | ------ | ------------------------------------------------------ |
| **Tailwind CSS** | 前端样式框架 | 实用优先的 CSS 框架，通过 Browser CDN 加载实现全站样式，无需本地构建工具          |
| **Font Awesome** | 图标库    | 全球最流行的矢量图标库，为本系统提供统一的视觉符号体系                            |
| **Vips**         | 图像处理引擎 | 高性能图像处理库，通过 PHP 扩展调用 `dzsave` 命令生成多层级 Google 布局瓦片      |
| **Kubi**         | 全景切片工具 | Krpano 命令行工具，将 2:1 等距柱状全景图拆分为六面立方体，支持直接输出或配合 Vips 并行切片 |
| **Marzipano**    | 全景查看器  | Google 开源的 WebGL 全景图查看器，支持多分辨率立方体贴图高性能渲染，为本系统核心全景展示引擎  |
| **Tiptap**       | 富文本编辑器 | 基于 ProseMirror 构建的现代富文本编辑器框架，为文章编辑工作台提供所见即所得的编辑体验      |

***

## 📂 目录结构说明

```text
/
├── app/                  # 后端核心业务逻辑与服务类 (Service层)
│   ├── Database.php      # PDO 数据库单例
│   ├── AuthService.php   # 用户认证相关
│   ├── WorkbenchContentService.php # 工作台与素材管理
│   └── ...
├── config/               # 配置文件目录
│   ├── database.php           # 数据库连接配置模板
│   └── database.local.php     # 安装后生成的本地数据库配置（安装向导自动写入，请勿手动编辑）
├── database/             # 数据库结构与迁移脚本
│   └── schema.sql        # 数据库初始化表结构
├── public/               # Web 服务器的【运行根目录】
│   ├── index.php         # 全站唯一入口文件 (路由分发与模板渲染)
│   ├── assets/           # 静态资源 (CSS/JS/图片/第三方插件)
│   └── ...
├── views/                # 前端 PHP 模板目录
│   ├── home/             # 首页模板
│   ├── community/        # 全景社区模板
│   ├── workbench/        # 工作台与全景编辑器模板
│   └── partials/         # 公共组件 (头部、底部、主题切换等)
└── README.md             # 本说明文件
```

***

## ⚙️ 环境要求

1. **PHP** >= 7.4 (建议 PHP 8.0+)
   - 必须开启的 PHP 扩展：`pdo`, `pdo_mysql`, `mbstring`, `json`, `vips`。
   - 🚨 **图像处理与全景切片核心依赖（必装项）**：
     - **Vips 扩展**：项目重度依赖 PHP 的 `vips` 扩展进行高性能图像处理。
     - **Kubi 工具**：必须在服务器系统中安装并配置 Kubi 命令行工具，用于将全景图切片生成多层级的瓦片地图。如果未安装这两者，全景项目将无法正常生成和发布。
2. **MySQL** >= 5.7 (或同级别 MariaDB)
3. **Web Server**：Nginx (推荐) 或 Apache

***

## 🚀 安装与部署说明

### 第一步：获取代码并配置目录

将本项目代码上传至服务器。
⚠️ **极其重要**：必须将 Web 服务器的网站根目录（`Document Root`）指向本项目的 `public` 文件夹，而**不能**是项目根目录！

- 正确示例：`/www/wwwroot/vr_project/public`
- 错误示例：`/www/wwwroot/vr_project`

### 升级注意事项

后续升级项目代码时，请勿直接覆盖以下内容：

- `config/database.local.php`（安装向导生成的本地数据库连接配置）
- `public/uploads/`（用户上传素材、头像、全景切片及其他运行数据）

建议升级前先备份以上文件和目录，再覆盖其余程序文件，避免造成配置丢失或用户数据被覆盖。

### 第二步：运行安装向导

部署完成后，直接通过浏览器访问你的网站域名，系统会自动检测到尚未安装并跳转至安装向导页面（`install.php`）。

安装向导分为三步：

1. **系统环境检测** — 自动检测 PHP 版本、必需扩展、目录权限、Vips 扩展、Kubi 工具和文件上传限制，全部通过后方可继续。
2. **数据库配置** — 填写数据库连接信息（主机、端口、数据库名、用户名、密码），系统自动建库并导入全部数据表结构。
3. **创建管理员** — 设置超级管理员账号，系统自动写入配置到 `config/database.local.php` 并生成安装锁 `config/.installed`。

安装完成后，请**务必删除** **`install.php`** 以确保安全。

> 如需重新安装，请删除 `config/.installed` 和 `config/database.local.php`，并建议清空 `public/uploads/` 目录，然后刷新页面即可重新进入安装向导。

### 第三步：目录权限设置

确保 PHP 进程用户（如 `www` 或 `nginx`）对以下目录及其子目录拥有**读写权限**：

- `public/uploads/` (用户上传的素材、头像、全景切片文件均存放在此)

### 第四步：配置 Web 服务器伪静态 (Nginx/OpenResty)

因为系统采用单一入口 `index.php` 设计，所以**必须**配置伪静态规则，否则除了首页之外的所有链接（如 `/workbench`, `/community`）都会报 404 Not Found。

在你的 Nginx 站点配置文件（`server` 块）中添加如下规则：

```nginx
server {
    listen 80;
    server_name yourdomain.com; # 替换为你的域名
    
    # 网站根目录指向 public 文件夹
    root /www/wwwroot/vr_project/public;
    index index.php index.html;

    # 核心伪静态规则：所有不存在的文件或目录，都转发给 index.php 处理
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # PHP 解析配置 (根据你的实际 php-fpm 路径或端口调整)
    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000; # 或者是 unix:/tmp/php-cgi.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    # 静态资源缓存设置 (可选)
    location ~ .*\.(gif|jpg|jpeg|png|bmp|swf|flv|mp4|ico|webp)$ {
        expires 30d;
        access_log off;
    }
    location ~ .*\.(js|css)?$ {
        expires 7d;
        access_log off;
    }
}
```

**配置完成后，请重启或重载 Nginx 使其生效。**

***

## 🔧 常见问题与后续配置

1. **登录/注册验证码配置**：
   系统内置了阿里云验证码 2.0，部署成功后，请使用管理员账号登录（若无账号可先注册一个，并在数据库手动修改权限，或在“网站设置”中关闭验证码验证）。随后进入 `设置 -> 网站设置` 填写阿里云验证码的 `AccessKey` 和 `SceneId`。
2. **Kubi 切片工具配置**：
   请确保服务器系统中已正确安装该工具，并且 PHP 的 `exec()` / `shell_exec()` 函数拥有执行权限，未被 `disable_functions` 禁用。
3. **全景图伪静态短链 (`/vr/短码`) 404 问题**：
   请确保上述的 Nginx `try_files` 伪静态规则已生效，并在后台设置中将全景链接模式设置为“伪静态模式”。系统会自动将 `/vr/xxx` 路由交给 `index.php` 处理。
4. **上传文件大小限制**：
   由于全景图通常较大，请务必修改 `php.ini` 中的上传限制：
   - `upload_max_filesize = 100M` (或更大)
   - `post_max_size = 100M`
   - 同时修改 Nginx 配置中的 `client_max_body_size 100M;`

