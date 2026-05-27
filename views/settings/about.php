<?php $systemVersion = '1.0.0'; ?>
<h3 class="text-lg font-bold text-gray-800 flex items-center gap-2 mb-4">
    <i class="fa fa-circle-info text-primary"></i>
    关于本站
    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-primary/10 text-primary">v<?php echo htmlspecialchars($systemVersion, ENT_QUOTES, 'UTF-8'); ?></span>
</h3>

<div class="space-y-4">

    <div class="bg-gradient-to-br from-gray-50 to-white rounded-xl border border-gray-100 p-4">
        <h4 class="text-sm font-semibold text-gray-800 mb-2 flex items-center gap-2">
            <i class="fa fa-globe text-primary/70 w-4 text-center"></i>
            程序介绍
        </h4>
        <p class="text-sm text-gray-600 leading-relaxed">
            本系统是基于 PHP 构建的 VR 全景内容管理与展示系统，支持全景图上传、自动切片、多场景编辑、社区分享、文章发布、用户管理、会员兑换等丰富功能。
            采用前后端一体化架构与单一入口设计，通过 Tailwind CSS CDN 实现响应式布局，兼容桌面与移动端。
        </p>
    </div>

    <div class="bg-gradient-to-br from-gray-50 to-white rounded-xl border border-gray-100 p-4">
        <h4 class="text-sm font-semibold text-gray-800 mb-2 flex items-center gap-2">
            <i class="fa fa-server text-primary/70 w-4 text-center"></i>
            环境要求
        </h4>
        <div class="text-sm text-gray-600 space-y-1">
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span>PHP >= 7.4（推荐 8.0+），需开启 pdo、pdo_mysql、mbstring、json、openssl、session、filter、hash 扩展</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span>MySQL 5.7+ / MariaDB，utf8mb4 字符集</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span>Vips PHP 扩展 + Krpano Kubi 命令行工具（全景切片必需）</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span>exec() / shell_exec() 函数可用（切片任务调度必需）</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span>网站根目录指向 public/，需配置伪静态将所有请求转发至 index.php</span></div>
        </div>
    </div>

    <div class="bg-gradient-to-br from-gray-50 to-white rounded-xl border border-gray-100 p-4">
        <h4 class="text-sm font-semibold text-gray-800 mb-2 flex items-center gap-2">
            <i class="fa fa-download text-primary/70 w-4 text-center"></i>
            安装向导
        </h4>
        <p class="text-sm text-gray-600 leading-relaxed mb-2">
            系统提供三步式可视化安装向导（install.php），部署后访问即可自动进入：
        </p>
        <div class="text-sm text-gray-600 space-y-1">
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">1.</span><span><strong>系统环境检测</strong> — 自动检测 PHP 版本、必需扩展、目录权限、Vips 扩展、Kubi 工具和文件上传限制，全部通过后方可继续</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">2.</span><span><strong>数据库配置</strong> — 填写数据库连接信息，自动建库（utf8mb4 字符集）并导入全部数据表结构</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">3.</span><span><strong>创建管理员</strong> — 设置超级管理员账号，系统自动写入数据库配置文件并生成安装锁，完成安装</span></div>
        </div>
        <p class="text-xs text-gray-500 mt-2">
            <i class="fa fa-exclamation-triangle text-amber-500 w-3 text-center mr-1"></i>
            安装完成后请及时删除 install.php 以确保安全。
        </p>
    </div>

    <div class="bg-gradient-to-br from-gray-50 to-white rounded-xl border border-gray-100 p-4">
        <h4 class="text-sm font-semibold text-gray-800 mb-2 flex items-center gap-2">
            <i class="fa fa-rotate-right text-primary/70 w-4 text-center"></i>
            重新安装
        </h4>
        <p class="text-sm text-gray-600 leading-relaxed mb-2">
            系统未提供一键重置功能，如需重新安装请按以下步骤操作：
        </p>
        <div class="text-sm text-gray-600 space-y-1">
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">1.</span><span>删除 <code class="text-xs bg-gray-100 px-1 rounded">config/.installed</code> 安装锁文件</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">2.</span><span>删除 <code class="text-xs bg-gray-100 px-1 rounded">config/database.local.php</code> 数据库配置文件</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">3.</span><span>建议清空 <code class="text-xs bg-gray-100 px-1 rounded">public/uploads/</code> 目录下的所有文件</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">4.</span><span>刷新 install.php 即可重新执行安装向导</span></div>
        </div>
    </div>

    <div class="bg-gradient-to-br from-gray-50 to-white rounded-xl border border-gray-100 p-4">
        <h4 class="text-sm font-semibold text-gray-800 mb-2 flex items-center gap-2">
            <i class="fa fa-list-check text-primary/70 w-4 text-center"></i>
            主要功能
        </h4>
        <div class="text-sm text-gray-600 space-y-1">
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span><strong>全景项目</strong> — 上传 2:1 全景图，通过 Kubi + Vips 自动切片生成多层级瓦片，支持多场景编辑、热点标注、背景音乐与字幕，基于 Marzipano 引擎流畅渲染</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span><strong>社区展示</strong> — 公开全景项目至社区，支持按分类筛选、关键词搜索、多维度排序（最新/最热/最近更新），支持密码保护分享与二维码生成</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span><strong>工作台</strong> — 统一管理全景、图片、视频、音频、文章五类素材，支持文件夹组织、回收站软删除、素材空间统计</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span><strong>文章系统</strong> — 基于 TipTap 编辑器的所见即所得富文本编辑，支持 Markdown 与 HTML 格式</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span><strong>用户系统</strong> — 注册/登录/密码重置，支持注册审核、登录频率限制、多设备管理、记住我功能</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span><strong>人机验证</strong> — 可选阿里云验证码 2.0、极验 v4 或 Cloudflare Turnstile，支持登录/注册分别控制</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span><strong>用户组与权限</strong> — 自定义用户组、细粒度权限控制（创作/管理/审核等），支持存储空间限额、用户组禁用</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span><strong>会员兑换</strong> — 管理员生成兑换码，用户兑换后变更用户组并获取会员时长，支持阶段叠加与自动到期回退</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span><strong>邮件通知</strong> — SMTP 配置，支持密码重置验证码、注册审核结果通知等场景</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span><strong>主题切换</strong> — 日间/夜间/自动三种模式，localStorage 持久化，页面加载前注入防闪烁</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span><strong>外部资源</strong> — Tailwind CSS / Font Awesome / TipTap 支持官方 CDN、公共 CDN、本地、自定义四种部署模式及主备切换</span></div>
            <div class="flex items-start gap-2"><span class="text-gray-400 mt-0.5 flex-shrink-0">•</span><span><strong>安全机制</strong> — CSRF Token 防护、密码哈希存储、Session Version 强制下线、登录频率限制</span></div>
        </div>
    </div>

    <div class="bg-gradient-to-br from-gray-50 to-white rounded-xl border border-gray-100 p-4">
        <h4 class="text-sm font-semibold text-gray-800 mb-2 flex items-center gap-2">
            <i class="fa fa-cubes text-primary/70 w-4 text-center"></i>
            引用项目
        </h4>
        <div class="space-y-1">
            <div class="flex items-start gap-2 p-2 rounded-lg hover:bg-white transition-colors">
                <div class="w-8 h-8 rounded-lg bg-sky-50 flex items-center justify-center flex-shrink-0">
                    <i class="fa fa-paint-brush text-sky-500 text-sm"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-800">Tailwind CSS</p>
                    <p class="text-xs text-gray-500 mt-0.5">实用优先的 CSS 框架，通过 Browser CDN 加载实现全站样式，无需构建工具。</p>
                </div>
            </div>
            <div class="flex items-start gap-2 p-2 rounded-lg hover:bg-white transition-colors">
                <div class="w-8 h-8 rounded-lg bg-amber-50 flex items-center justify-center flex-shrink-0">
                    <i class="fa fa-font-awesome text-amber-500 text-sm"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-800">Font Awesome</p>
                    <p class="text-xs text-gray-500 mt-0.5">全球最流行的图标库之一，为本系统提供统一的视觉符号体系。</p>
                </div>
            </div>
            <div class="flex items-start gap-2 p-2 rounded-lg hover:bg-white transition-colors">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 flex items-center justify-center flex-shrink-0">
                    <i class="fa fa-image text-emerald-500 text-sm"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-800">Vips</p>
                    <p class="text-xs text-gray-500 mt-0.5">高性能图像处理库，通过 PHP 扩展调用 dzsave 命令生成多层级 Google 布局瓦片。</p>
                </div>
            </div>
            <div class="flex items-start gap-2 p-2 rounded-lg hover:bg-white transition-colors">
                <div class="w-8 h-8 rounded-lg bg-purple-50 flex items-center justify-center flex-shrink-0">
                    <i class="fa fa-cube text-purple-500 text-sm"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-800">Kubi（Krpano 命令行工具）</p>
                    <p class="text-xs text-gray-500 mt-0.5">Krpano 工具套件的切片工具，将 2:1 全景图拆分为六面立方体，支持直接输出或配合 Vips 并行切片。</p>
                </div>
            </div>
            <div class="flex items-start gap-2 p-2 rounded-lg hover:bg-white transition-colors">
                <div class="w-8 h-8 rounded-lg bg-blue-50 flex items-center justify-center flex-shrink-0">
                    <i class="fa fa-vr-cardboard text-blue-500 text-sm"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-800">Marzipano</p>
                    <p class="text-xs text-gray-500 mt-0.5">Google 开源的 WebGL 全景查看器，支持多分辨率立方体贴图高性能渲染，为核心全景展示引擎。</p>
                </div>
            </div>
            <div class="flex items-start gap-2 p-2 rounded-lg hover:bg-white transition-colors">
                <div class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center flex-shrink-0">
                    <i class="fa fa-font text-rose-500 text-sm"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-800">Tiptap</p>
                    <p class="text-xs text-gray-500 mt-0.5">基于 ProseMirror 的现代富文本编辑器框架，为文章编辑工作台提供所见即所得体验。</p>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-gradient-to-br from-gray-50 to-white rounded-xl border border-gray-100 p-4">
        <h4 class="text-sm font-semibold text-gray-800 mb-2 flex items-center gap-2">
            <i class="fa fa-user text-primary/70 w-4 text-center"></i>
            作者信息
        </h4>
        <p class="text-sm text-gray-600 leading-relaxed">
            本程序由刘涛使用AI工具进行开发与维护。
            如有问题或建议，欢迎通过网站联系方式与作者取得联系。
        </p>
        <div class="mt-2">
            <a href="https://www.liutao91.cn/" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-sm text-primary hover:text-primary/80 transition-colors">
                <i class="fa fa-link w-3 text-center"></i>
                <span>Liutao Blog</span>
                <i class="fa fa-external-link text-xs"></i>
            </a>
        </div>
    </div>

</div>
