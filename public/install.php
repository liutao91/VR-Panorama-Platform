<?php
declare(strict_types=1);

session_name('INSTALL_SID');
session_start();

const INSTALL_STEPS = ['环境检测', '数据库配置', '创建管理员'];
define('INSTALL_BASE_DIR', dirname(__DIR__));
define('INSTALL_CONFIG_DIR', INSTALL_BASE_DIR . DIRECTORY_SEPARATOR . 'config');
define('INSTALL_SCHEMA_FILE', INSTALL_BASE_DIR . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'schema.sql');
define('INSTALL_LOCAL_DB_FILE', INSTALL_CONFIG_DIR . DIRECTORY_SEPARATOR . 'database.local.php');
define('INSTALL_LOCK_FILE', INSTALL_CONFIG_DIR . DIRECTORY_SEPARATOR . '.installed');

if (file_exists(INSTALL_LOCK_FILE) || file_exists(INSTALL_LOCAL_DB_FILE)) {
    header('HTTP/1.1 403 Forbidden');
    echo '<!DOCTYPE html><html lang="zh"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>禁止访问</title><style>*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}body{font-family:"Inter",-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;background:linear-gradient(135deg,#f8fafc 0%,#f1f5f9 50%,#eef2ff 100%);color:#1e293b;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:28px}.lock-card{position:relative;z-index:1;background:#fff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 1px 3px rgba(0,0,0,.04),0 20px 60px rgba(0,0,0,.08);padding:40px 36px;max-width:500px;width:100%}.lock-icon{width:56px;height:56px;border-radius:16px;background:#fef2f2;border:1px solid #fecaca;display:flex;align-items:center;justify-content:center;font-size:26px;margin:0 auto 16px}.lock-card h1{font-size:18px;font-weight:700;color:#1e293b;text-align:center;margin-bottom:6px;letter-spacing:-.01em}.lock-card .installed-tag{display:inline-block;font-size:10px;padding:3px 10px;border-radius:20px;background:#dcfce7;color:#16a34a;text-transform:uppercase;letter-spacing:.06em;font-weight:600;margin-bottom:16px}.lock-card .section-label{font-size:11px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em;margin-bottom:6px}.lock-card .file-list{list-style:none;padding:0;margin:0 0 16px;display:flex;flex-direction:column;gap:5px}.lock-card .file-list li{font-size:13px;color:#475569;padding:7px 12px;background:#f8fafc;border:1px solid #f1f5f9;border-radius:8px;font-family:"SF Mono","Fira Code","Consolas",monospace;letter-spacing:.02em}.lock-card .file-list li .path-sep{color:#cbd5e1}.lock-card .btn{display:inline-flex;align-items:center;justify-content:center;height:42px;padding:0 32px;border-radius:10px;font-size:14px;font-weight:600;text-decoration:none;transition:all .25s;cursor:pointer}.lock-card .btn-primary{background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;width:100%;box-shadow:0 2px 10px rgba(99,102,241,.2)}.lock-card .btn-primary:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(99,102,241,.3)}</style></head><body><div class="lock-card"><div style="text-align:center;margin-bottom:4px;"><span class="installed-tag">系统已安装</span></div><div class="lock-icon">🔒</div><h1>安装向导已锁定</h1><p style="text-align:center;color:#64748b;font-size:13px;margin-bottom:20px;line-height:1.6;">系统已完成安装，如需重新安装请按以下步骤操作：</p><p class="section-label">1. 删除以下文件</p><ul class="file-list"><li><span style="color:#94a3b8">config</span><span class="path-sep">/</span>.installed</li><li><span style="color:#94a3b8">config</span><span class="path-sep">/</span>database.local.php</li></ul><p class="section-label">2. 建议清空上传目录</p><ul class="file-list" style="margin-bottom:24px;"><li><span style="color:#94a3b8">public</span><span class="path-sep">/</span>uploads<span class="path-sep">/</span></li></ul><a href="./" class="btn btn-primary">← 返回首页</a></div></body></html>';
    exit;
}

$step = max(1, min(3, (int) ($_POST['step'] ?? $_SESSION['install_step'] ?? 1)));

$isBack = false;
if (isset($_GET['ref']) && $step > 1 && empty($_POST)) {
    $step--;
    $isBack = true;
    if ($step < (int)($_SESSION['install_step'] ?? 1)) {
        $_SESSION['install_step'] = $step;
    }
}

$_SESSION['install_step'] = $step;

$errors = [];
$success = '';

$serverCheck = getServerCheckResult();
$phpVersionOk = $serverCheck['php_version_ok'];
$extensionsOk = $serverCheck['extensions_ok'];
$dirsOk = $serverCheck['dirs_ok'];
$vipsOk = $serverCheck['vips_ok'];
$krpanoOkStrict = $serverCheck['krpano_ok'] === true;
$allChecksOk = $phpVersionOk && $extensionsOk && $dirsOk && $vipsOk && $krpanoOkStrict;
$execAvailable = $serverCheck['exec_available'];
$krpanoOk = $serverCheck['krpano_ok'];
$krpanoPath = $serverCheck['krpano_path'];
$uploadMaxOk = $serverCheck['upload_max_ok'];
$uploadMaxSize = $serverCheck['upload_max_size'];
$postMaxOk = $serverCheck['post_max_ok'];
$postMaxSize = $serverCheck['post_max_size'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 2 && isset($_POST['db_host'])) {
        $dbHost = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
        $dbPort = trim((string) ($_POST['db_port'] ?? '3306'));
        $dbName = trim((string) ($_POST['db_name'] ?? ''));
        $dbUser = trim((string) ($_POST['db_user'] ?? ''));
        $dbPass = (string) ($_POST['db_pass'] ?? '');

        if ($dbHost === '') $errors[] = '请输入数据库主机地址';
        if ($dbName === '') $errors[] = '请输入数据库名称';
        if ($dbUser === '') $errors[] = '请输入数据库用户名';

        if (empty($errors)) {
            try {
                $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $dbHost, $dbPort);
                $testPdo = new PDO($dsn, $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 5,
                ]);

                $testPdo->exec(sprintf('CREATE DATABASE IF NOT EXISTS `%s` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', addslashes($dbName)));
                $testPdo->exec(sprintf('USE `%s`', addslashes($dbName)));

                $schemaSql = file_exists(INSTALL_SCHEMA_FILE) ? file_get_contents(INSTALL_SCHEMA_FILE) : '';
                if ($schemaSql !== '' && $schemaSql !== false) {
                    $testPdo->exec($schemaSql);
                }

                $_SESSION['install_db'] = [
                    'host' => $dbHost,
                    'port' => $dbPort,
                    'name' => $dbName,
                    'user' => $dbUser,
                    'pass' => $dbPass,
                ];

                $_SESSION['install_step'] = 3;
                header('Location: install.php');
                exit;
            } catch (Throwable $e) {
                $errors[] = '数据库连接失败，请检查主机地址、端口、用户名和密码是否正确。';
            }
        }
    }

    if ($step === 3 && isset($_POST['admin_username'])) {
        $adminUser = trim((string) ($_POST['admin_username'] ?? ''));
        $adminEmail = trim((string) ($_POST['admin_email'] ?? ''));
        $adminPass = (string) ($_POST['admin_pass'] ?? '');
        $adminPass2 = (string) ($_POST['admin_pass2'] ?? '');

        if ($adminUser === '') $errors[] = '请输入管理员用户名';
        if (mb_strlen($adminUser) < 3 || mb_strlen($adminUser) > 30) $errors[] = '用户名需要 3-30 个字符';
        if (!preg_match('/^[a-zA-Z0-9_\x{4e00}-\x{9fa5}]+$/u', $adminUser)) $errors[] = '用户名只能包含字母、数字、下划线和中文';

        if ($adminEmail === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) $errors[] = '请输入有效的邮箱地址';

        if ($adminPass === '') $errors[] = '请输入密码';
        if (mb_strlen($adminPass) < 6) $errors[] = '密码至少需要 6 个字符';
        if ($adminPass !== $adminPass2) $errors[] = '两次输入的密码不一致';

        if (empty($errors) && !empty($_SESSION['install_db'])) {
            try {
                $db = $_SESSION['install_db'];
                $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $db['host'], $db['port'], $db['name']);
                $pdo = new PDO($dsn, $db['user'], $db['pass'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);

                $pdo->exec("INSERT IGNORE INTO user_groups (id, name, permissions, is_system) VALUES 
                    (1, '超级管理员', '{\"all\":true}', 1),
                    (2, '普通用户', '{\"login\":true}', 1),
                    (3, '管理员', '{\"login\":true,\"create\":true,\"manage_users\":true,\"manage_groups\":true,\"manage_categories\":true,\"approve_users\":true,\"manage_articles\":true}', 1)");

                $passwordHash = password_hash($adminPass, PASSWORD_DEFAULT);
                try {
                    $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash, group_id, status, created_at, updated_at) VALUES (?, ?, ?, 1, 1, NOW(), NOW())');
                    $stmt->execute([$adminUser, $adminEmail, $passwordHash]);
                } catch (Throwable $dupEx) {
                    if (stripos($dupEx->getMessage(), 'Duplicate') === false && stripos($dupEx->getMessage(), 'UNIQUE') === false) {
                        throw $dupEx;
                    }
                }

                $localDbContent = "<?php\nreturn [\n"
                    . "    'host' => '" . addcslashes($db['host'], "'\\") . "',\n"
                    . "    'port' => '" . addcslashes($db['port'], "'\\") . "',\n"
                    . "    'database' => '" . addcslashes($db['name'], "'\\") . "',\n"
                    . "    'username' => '" . addcslashes($db['user'], "'\\") . "',\n"
                    . "    'password' => '" . addcslashes($db['pass'], "'\\") . "',\n"
                    . "];\n";

                file_put_contents(INSTALL_LOCAL_DB_FILE, $localDbContent, LOCK_EX);
                @touch(INSTALL_LOCK_FILE);

                session_destroy();
                $success = 'ok';
            } catch (Throwable $e) {
                $errors[] = '安装失败，请检查数据库配置是否正确，或稍后重试。';
            }
        }
    }
}

function getServerCheckResult(): array
{
    $phpVersionOk = version_compare(PHP_VERSION, '7.4.0', '>=');

    $requiredExtensions = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'openssl', 'session', 'filter', 'hash'];
    $missingExtensions = [];
    foreach ($requiredExtensions as $ext) {
        if (!extension_loaded($ext)) $missingExtensions[] = $ext;
    }
    $extensionsOk = count($missingExtensions) === 0;

    $checkDirs = [
        'config/' => INSTALL_CONFIG_DIR,
        'public/uploads/' => INSTALL_BASE_DIR . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads',
    ];
    $unwritableDirs = [];
    foreach ($checkDirs as $label => $dir) {
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        if (!is_writable($dir)) $unwritableDirs[] = $label;
    }
    $dirsOk = count($unwritableDirs) === 0;

    $vipsOk = extension_loaded('vips');

    $disabledFuncs = array_map('trim', explode(',', ini_get('disable_functions') ?: ''));
    $execAvailable = function_exists('exec') && !in_array('exec', $disabledFuncs, true);
    $shellExecAvailable = function_exists('shell_exec') && !in_array('shell_exec', $disabledFuncs, true);

    $krpanoOk = null;
    $krpanoPath = null;
    if ($execAvailable || $shellExecAvailable) {
        $foundPath = '';

        if ($foundPath === '' && $shellExecAvailable) {
            $foundPath = trim((string) @shell_exec('command -v kubi 2>/dev/null'));
        }
        if ($foundPath === '' && $execAvailable) {
            @exec('command -v kubi 2>/dev/null', $execOut);
            $foundPath = trim(implode("\n", $execOut));
        }
        if ($foundPath === '' && $shellExecAvailable) {
            $foundPath = trim((string) @shell_exec('which kubi 2>/dev/null'));
        }
        if ($foundPath === '' && $execAvailable) {
            @exec('which kubi 2>/dev/null', $execOut);
            $foundPath = trim(implode("\n", $execOut));
        }

        if ($foundPath === '' || !@is_executable($foundPath)) {
            $commonPaths = [
                '/usr/local/bin/kubi',
                '/usr/bin/kubi',
                '/opt/krpano/kubi',
                '/opt/kubi/kubi',
                '/opt/krpano/krpanotools',
                '/usr/local/krpano/kubi',
                '/home/krpano/kubi',
            ];
            foreach ($commonPaths as $testPath) {
                if (@is_executable($testPath)) {
                    $foundPath = $testPath;
                    break;
                }
            }
        }

        if ($foundPath !== '' && @is_executable($foundPath)) {
            $krpanoOk = true;
            $krpanoPath = $foundPath;
        } else {
            $krpanoOk = false;
        }
    }

    $execAvailable = $execAvailable || $shellExecAvailable;

    $uploadMaxSize = ini_get('upload_max_filesize') ?: '2M';
    $uploadMaxBytes = parseSizeString($uploadMaxSize);
    $uploadMaxOk = $uploadMaxBytes >= 50 * 1024 * 1024;

    $postMaxSize = ini_get('post_max_size') ?: '8M';
    $postMaxBytes = parseSizeString($postMaxSize);
    $postMaxOk = $postMaxBytes >= 50 * 1024 * 1024;

    return [
        'php_version' => PHP_VERSION,
        'php_version_ok' => $phpVersionOk,
        'missing_extensions' => $missingExtensions,
        'extensions_ok' => $extensionsOk,
        'unwritable_dirs' => $unwritableDirs,
        'dirs_ok' => $dirsOk,
        'vips_ok' => $vipsOk,
        'exec_available' => $execAvailable,
        'krpano_ok' => $krpanoOk,
        'krpano_path' => $krpanoPath,
        'upload_max_size' => $uploadMaxSize,
        'upload_max_ok' => $uploadMaxOk,
        'post_max_size' => $postMaxSize,
        'post_max_ok' => $postMaxOk,
    ];
}

function parseSizeString(string $val): int
{
    $val = trim($val);
    $unit = strtoupper(substr($val, -1));
    $num = (float) $val;
    return match ($unit) {
        'G' => (int) ($num * 1024 * 1024 * 1024),
        'M' => (int) ($num * 1024 * 1024),
        'K' => (int) ($num * 1024),
        default => (int) $num,
    };
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>安装向导 - 全景作品展示系统</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:"Inter",-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;background:linear-gradient(135deg,#f8fafc 0%,#f1f5f9 50%,#eef2ff 100%);color:#1e293b;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;position:relative}

.install-card{position:relative;z-index:1;background:#fff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 1px 3px rgba(0,0,0,.04),0 20px 60px rgba(0,0,0,.08);width:100%;max-width:680px;overflow:hidden;animation:cardInRight .45s cubic-bezier(.22,1,.36,1)}
.install-card.card-back{animation-name:cardInLeft}
@keyframes cardInRight{from{opacity:0;transform:translateX(24px)}to{opacity:1;transform:translateX(0)}}
@keyframes cardInLeft{from{opacity:0;transform:translateX(-24px)}to{opacity:1;transform:translateX(0)}}

.install-body.anim-forward{animation:bodyInRight .35s cubic-bezier(.22,1,.36,1)}
.install-body.anim-back{animation:bodyInLeft .35s cubic-bezier(.22,1,.36,1)}
@keyframes bodyInRight{from{opacity:0;transform:translateX(20px)}to{opacity:1;transform:translateX(0)}}
@keyframes bodyInLeft{from{opacity:0;transform:translateX(-20px)}to{opacity:1;transform:translateX(0)}}
.install-body.anim-out{animation:bodyOut .12s both}
@keyframes bodyOut{to{opacity:0;transform:translateY(-4px)}}

.install-header{position:relative;padding:24px 36px 20px;text-align:center;overflow:hidden;background:linear-gradient(135deg,#fafbff 0%,#f0f4ff 100%)}
.install-header::after{content:'';position:absolute;bottom:0;left:50%;transform:translateX(-50%);width:60%;height:1px;background:linear-gradient(90deg,transparent,#e2e8f0,transparent)}
.install-header .logo-icon{position:relative;z-index:1;width:40px;height:40px;margin:0 auto 10px;border-radius:12px;background:linear-gradient(135deg,#6366f1,#a855f7);display:flex;align-items:center;justify-content:center;font-size:20px;box-shadow:0 6px 20px rgba(99,102,241,.2)}
.install-header h1{position:relative;z-index:1;font-size:18px;font-weight:700;letter-spacing:-.02em;color:#1e293b;margin-bottom:2px}
.install-header p{position:relative;z-index:1;font-size:12px;color:#94a3b8;letter-spacing:.04em;text-transform:uppercase;font-weight:500}

.install-steps{display:flex;padding:18px 36px 0;gap:0;position:relative}
.install-steps::before{content:'';position:absolute;top:34px;left:calc(16.67% + 20px);right:calc(16.67% + 20px);height:1px;background:#e2e8f0;z-index:0}
.install-step{flex:1;text-align:center;position:relative;padding-bottom:14px;z-index:1}
.install-step .step-dot{width:28px;height:28px;border-radius:50%;background:#f1f5f9;border:2px solid #e2e8f0;display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#94a3b8;position:relative;transition:all .4s cubic-bezier(.4,0,.2,1);animation:dotIn .4s cubic-bezier(.22,1,.36,1) both}
.install-step:nth-child(1) .step-dot{animation-delay:.05s}
.install-step:nth-child(2) .step-dot{animation-delay:.15s}
.install-step:nth-child(3) .step-dot{animation-delay:.25s}
@keyframes dotIn{from{opacity:0;transform:scale(.6)}to{opacity:1;transform:scale(1)}}
.install-step.active .step-dot{background:#6366f1;border-color:#6366f1;color:#fff;box-shadow:0 0 0 5px rgba(99,102,241,.12),0 4px 16px rgba(99,102,241,.2)}
.install-step.done .step-dot{background:#ecfdf5;border-color:#10b981;color:#10b981;box-shadow:0 0 0 5px rgba(16,185,129,.08)}
.install-step .step-label{font-size:11px;color:#94a3b8;margin-top:4px;font-weight:500;letter-spacing:.03em;text-transform:uppercase;transition:color .3s}
.install-step.active .step-label{color:#4f46e5;font-weight:600}
.install-step.done .step-label{color:#059669}

.install-body{padding:20px 36px 26px}
.install-body h2{font-size:16px;font-weight:700;color:#1e293b;margin-bottom:4px;letter-spacing:-.01em}
.install-body>.subtitle{font-size:12px;color:#94a3b8;margin-bottom:14px;line-height:1.5}

.form-group{margin-bottom:12px}
.form-group label{display:block;font-size:11px;font-weight:600;color:#64748b;margin-bottom:4px;letter-spacing:.02em;text-transform:uppercase}
.form-group input,.form-group select{width:100%;height:40px;padding:0 12px;border:1px solid #e2e8f0;border-radius:10px;font-size:13px;color:#1e293b;background:#f8fafc;transition:all .25s;outline:none}
.form-group input::placeholder{color:#cbd5e1}
.form-group input:focus,.form-group select:focus{border-color:#818cf8;box-shadow:0 0 0 3px rgba(99,102,241,.08);background:#fff}
.form-row{display:flex;gap:10px}
.form-row .form-group{flex:1}

.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:40px;padding:0 22px;border:none;border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;transition:all .25s cubic-bezier(.4,0,.2,1);letter-spacing:.01em;text-decoration:none}
.btn-primary{background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;width:100%;box-shadow:0 2px 10px rgba(99,102,241,.2)}
.btn-primary:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(99,102,241,.3)}
.btn-primary:disabled{opacity:.4;cursor:not-allowed;transform:none;box-shadow:none;filter:grayscale(.2)}
.btn-outline{background:#f8fafc;color:#475569;border:1px solid #e2e8f0}
.btn-outline:hover{background:#f1f5f9;color:#1e293b;border-color:#cbd5e1}

.alert{padding:10px 14px;border-radius:10px;font-size:12px;margin-bottom:14px;line-height:1.5;display:flex;align-items:center;gap:8px}
.alert::before{font-size:14px;flex-shrink:0}
.alert-error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.alert-error::before{content:'✕'}
.alert-success{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
.alert-success::before{content:'✓'}
.alert-warning{background:#fffbeb;color:#92400e;border:1px solid #fde68a}
.alert-warning::before{content:'⚠'}

.check-list{list-style:none;padding:0;display:flex;flex-direction:column;gap:4px;margin-bottom:14px}
.check-list li{display:flex;align-items:center;gap:10px;padding:8px 12px;font-size:12px;color:#475569;background:#f8fafc;border:1px solid #f1f5f9;border-radius:10px;transition:all .2s}
.check-list li:hover{background:#f1f5f9}
.check-list .icon{width:20px;height:20px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;flex-shrink:0}
.check-list .icon-ok{background:#dcfce7;color:#16a34a}
.check-list .icon-fail{background:#fee2e2;color:#dc2626}
.check-list .icon-warn{background:#fef3c7;color:#d97706}
.check-list .badge{font-size:9px;padding:2px 7px;border-radius:20px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;flex-shrink:0}
.check-list .badge-required{background:#fef3c7;color:#b45309}
.check-list .badge-optional{background:#f1f5f9;color:#94a3b8}
.check-list .badge-status{background:#fee2e2;color:#dc2626;margin-left:auto;margin-right:4px}
.check-list li.status-pass .badge-status{background:#dcfce7;color:#16a34a}

.success-hero{text-align:center;padding:24px 0 4px}
.success-hero .check-circle{width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#10b981,#059669);display:inline-flex;align-items:center;justify-content:center;font-size:32px;color:#fff;margin-bottom:14px;box-shadow:0 12px 35px rgba(16,185,129,.2);animation:successPulse 2s ease-in-out infinite}
@keyframes successPulse{0%,100%{box-shadow:0 12px 35px rgba(16,185,129,.2)}50%{box-shadow:0 12px 50px rgba(16,185,129,.35)}}
.success-hero h2{font-size:20px;color:#1e293b;margin-bottom:4px;font-weight:700}
.success-hero p{font-size:13px;color:#64748b;margin-bottom:6px;line-height:1.6}
.success-hero .delete-hint{color:#dc2626;font-weight:600;font-size:12px;margin-bottom:20px}

.btn-row{display:flex;gap:10px}
.btn-row>*{flex:1}
.btn-row form{margin:0}
.btn-row .btn,.btn-row button{width:100%}
</style>
</head>
<body>
<div class="install-card<?= $isBack ? ' card-back' : '' ?>">
    <div class="install-header">
        <div class="logo-icon">🌐</div>
        <h1>全景作品展示系统</h1>
        <p>安装向导</p>
    </div>
    <div class="install-steps">
        <?php for ($i = 1; $i <= 3; $i++):
            $cls = $i < $step ? 'done' : ($i === $step ? 'active' : '');
        ?>
        <div class="install-step <?= $cls ?>">
            <div class="step-dot"><?= $i < $step ? '✓' : $i ?></div>
            <div class="step-label"><?= INSTALL_STEPS[$i - 1] ?></div>
        </div>
        <?php endfor; ?>
    </div>

    <div class="install-body">
        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <div><?php foreach ($errors as $err): ?><div>• <?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?></div>
        </div>
        <?php endif; ?>

        <?php if ($success === 'ok'): ?>
        <div class="success-hero">
            <div class="check-circle">✓</div>
            <h2>安装完成！</h2>
            <p>超级管理员账号已创建，数据库配置已保存。</p>
            <p class="delete-hint">⚠ 请立即删除 <code>public/install.php</code> 以保证安全！</p>
            <a href="index.php" class="btn btn-primary" style="display:inline-flex;text-decoration:none;width:auto;padding:0 48px;">进入网站 →</a>
        </div>

        <?php elseif ($step === 1): ?>
        <h2>系统环境检测</h2>
        <p class="subtitle">验证服务器环境是否满足安装要求。</p>
        <ul class="check-list">
            <li class="<?= $phpVersionOk ? 'status-pass' : 'status-fail' ?>">
                <span class="icon <?= $phpVersionOk ? 'icon-ok' : 'icon-fail' ?>"><?= $phpVersionOk ? '✓' : '✕' ?></span>
                <span>PHP <?= htmlspecialchars($serverCheck['php_version']) ?>（需要 ≥ 7.4）</span>
                <span class="badge badge-status"><?= $phpVersionOk ? '通过' : '未通过' ?></span>
                <span class="badge badge-required">必需</span>
            </li>
            <li class="<?= $extensionsOk ? 'status-pass' : 'status-fail' ?>">
                <span class="icon <?= $extensionsOk ? 'icon-ok' : 'icon-fail' ?>"><?= $extensionsOk ? '✓' : '✕' ?></span>
                <span>PHP 扩展：<?= $extensionsOk ? '全部就绪' : '缺少' . implode(', ', $serverCheck['missing_extensions']) ?></span>
                <span class="badge badge-status"><?= $extensionsOk ? '通过' : '未通过' ?></span>
                <span class="badge badge-required">必需</span>
            </li>
            <li class="<?= $dirsOk ? 'status-pass' : 'status-fail' ?>">
                <span class="icon <?= $dirsOk ? 'icon-ok' : 'icon-fail' ?>"><?= $dirsOk ? '✓' : '✕' ?></span>
                <span>目录权限：<?= $dirsOk ? '全部可写' : '不可写：' . implode(', ', $serverCheck['unwritable_dirs']) ?></span>
                <span class="badge badge-status"><?= $dirsOk ? '通过' : '未通过' ?></span>
                <span class="badge badge-required">必需</span>
            </li>
            <li class="<?= $vipsOk ? 'status-pass' : 'status-fail' ?>">
                <span class="icon <?= $vipsOk ? 'icon-ok' : 'icon-fail' ?>"><?= $vipsOk ? '✓' : '✕' ?></span>
                <span>Vips 图像处理扩展<?= $vipsOk ? ' — 已安装' : ' — 未安装（全景图切片不可用）' ?></span>
                <span class="badge badge-status"><?= $vipsOk ? '通过' : '未通过' ?></span>
                <span class="badge badge-required">必需</span>
            </li>
            <li class="<?= $execAvailable ? 'status-pass' : 'status-fail' ?>">
                <span class="icon <?= $execAvailable ? 'icon-ok' : 'icon-warn' ?>"><?= $execAvailable ? '✓' : '⚠' ?></span>
                <span><code>exec()</code><?= $execAvailable ? ' — 可用' : ' — 已被禁用（Krpano 切片不可用）' ?></span>
                <span class="badge badge-status"><?= $execAvailable ? '通过' : '未通过' ?></span>
                <span class="badge badge-optional">可选</span>
            </li>
            <li class="<?= $krpanoOkStrict ? 'status-pass' : 'status-fail' ?>">
                <span class="icon <?= $krpanoOkStrict ? 'icon-ok' : 'icon-fail' ?>"><?= $krpanoOkStrict ? '✓' : '✕' ?></span>
                <span>Kubi 命令行工具<?= $krpanoOkStrict ? ' — 已找到（' . htmlspecialchars((string) $krpanoPath) . '）' : ($krpanoOk === false ? ' — 未找到（全景图切片不可用）' : ' — 无法检测') ?></span>
                <span class="badge badge-status"><?= $krpanoOkStrict ? '通过' : '未通过' ?></span>
                <span class="badge badge-required">必需</span>
            </li>
            <li class="<?= $uploadMaxOk ? 'status-pass' : 'status-fail' ?>">
                <span class="icon <?= $uploadMaxOk ? 'icon-ok' : 'icon-warn' ?>"><?= $uploadMaxOk ? '✓' : '⚠' ?></span>
                <span>文件上传限制：<?= htmlspecialchars($uploadMaxSize) ?>（建议 ≥ 50M）<?= !$uploadMaxOk ? ' — 大文件可能上传失败' : '' ?></span>
                <span class="badge badge-status"><?= $uploadMaxOk ? '通过' : '未通过' ?></span>
                <span class="badge badge-optional">可选</span>
            </li>
            <li class="<?= $postMaxOk ? 'status-pass' : 'status-fail' ?>">
                <span class="icon <?= $postMaxOk ? 'icon-ok' : 'icon-warn' ?>"><?= $postMaxOk ? '✓' : '⚠' ?></span>
                <span>POST 数据上限：<?= htmlspecialchars($postMaxSize) ?>（建议 ≥ 50M）<?= !$postMaxOk ? ' — 功能可能受影响' : '' ?></span>
                <span class="badge badge-status"><?= $postMaxOk ? '通过' : '未通过' ?></span>
                <span class="badge badge-optional">可选</span>
            </li>
        </ul>

        <?php if ($allChecksOk): ?>
        <div class="alert alert-success">核心环境检查通过，可以继续下一步。</div>
        <?php else: ?>
        <div class="alert alert-warning">请先解决标记为 ✕ 的问题，然后刷新重试。</div>
        <?php endif; ?>

        <div class="btn-row">
        <a href="install.php" class="btn btn-outline">↻ 刷新检测</a>
        <form method="post">
            <input type="hidden" name="step" value="2">
            <button type="submit" class="btn btn-primary" <?= !$allChecksOk ? 'disabled' : '' ?>>下一步：数据库配置 →</button>
        </form>
        </div>

        <?php elseif ($step === 2): ?>
        <h2>数据库配置</h2>
        <p class="subtitle">填写 MySQL 连接信息，数据库和数据表将自动创建。</p>
        <form method="post">
            <input type="hidden" name="step" value="2">
            <div class="form-row">
                <div class="form-group">
                    <label for="db_host">主机地址</label>
                    <input type="text" id="db_host" name="db_host" value="<?= htmlspecialchars($_POST['db_host'] ?? '127.0.0.1') ?>" placeholder="127.0.0.1" required>
                </div>
                <div class="form-group" style="max-width:120px">
                    <label for="db_port">端口</label>
                    <input type="text" id="db_port" name="db_port" value="<?= htmlspecialchars($_POST['db_port'] ?? '3306') ?>" placeholder="3306" required>
                </div>
            </div>
            <div class="form-group">
                <label for="db_name">数据库名称</label>
                <input type="text" id="db_name" name="db_name" value="<?= htmlspecialchars($_POST['db_name'] ?? '') ?>" placeholder="如不存在将自动创建" required>
            </div>
            <div class="form-group">
                <label for="db_user">数据库用户名</label>
                <input type="text" id="db_user" name="db_user" value="<?= htmlspecialchars($_POST['db_user'] ?? '') ?>" placeholder="数据库用户名" required>
            </div>
            <div class="form-group">
                <label for="db_pass">数据库密码</label>
                <input type="password" id="db_pass" name="db_pass" value="<?= htmlspecialchars($_POST['db_pass'] ?? '') ?>" placeholder="数据库密码">
            </div>
            <div class="btn-row">
            <a href="install.php?ref=back" class="btn btn-outline" style="flex:1;">← 返回上一步</a>
             <button type="submit" class="btn btn-primary" style="flex:1;">连接并创建数据表</button>
            </div>
        </form>

        <?php elseif ($step === 3 && empty($errors)): ?>
        <h2>创建超级管理员</h2>
        <p class="subtitle">数据库连接成功！创建第一个管理员账号。</p>
        <form method="post" autocomplete="off">
            <input type="hidden" name="step" value="3">
            <div class="form-group">
                <label for="admin_username">用户名</label>
                <input type="text" id="admin_username" name="admin_username" value="<?= htmlspecialchars($_POST['admin_username'] ?? 'admin') ?>" placeholder="3–30 个字符" minlength="3" maxlength="30" required>
            </div>
            <div class="form-group">
                <label for="admin_email">邮箱地址</label>
                <input type="email" id="admin_email" name="admin_email" value="<?= htmlspecialchars($_POST['admin_email'] ?? '') ?>" placeholder="admin@example.com" required>
            </div>
            <div class="form-group">
                <label for="admin_pass">密码（至少 6 位）</label>
                <input type="password" id="admin_pass" name="admin_pass" placeholder="至少 6 个字符" minlength="6" required>
            </div>
            <div class="form-group">
                <label for="admin_pass2">确认密码</label>
                <input type="password" id="admin_pass2" name="admin_pass2" placeholder="再次输入密码" minlength="6" required>
            </div>
            <div class="btn-row">
            <a href="install.php?ref=back" class="btn btn-outline" style="flex:1;">← 返回上一步</a>
             <button type="submit" class="btn btn-primary" style="flex:1;">完成安装</button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>
<script>
(function(){
var card=document.querySelector('.install-card');
var body=card.querySelector('.install-body');
var steps=card.querySelector('.install-steps');
var isBack=false;

function swapContent(newHTML,dir){
    body.classList.add('anim-out');
    body.addEventListener('animationend',function h(){
        body.removeEventListener('animationend',h);
        var tmp=document.createElement('div');tmp.innerHTML=newHTML;
        var b=tmp.querySelector('.install-body');
        var s=tmp.querySelector('.install-steps');
        if(b&&s){
            body.innerHTML=b.innerHTML;
            steps.innerHTML=s.innerHTML;
            body.classList.remove('anim-out');
            void body.offsetWidth;
            body.classList.add(dir==='back'?'anim-back':'anim-forward');
            body.addEventListener('animationend',function(){body.classList.remove('anim-back','anim-forward')},{once:true});
        }
    },{once:true});
}

card.addEventListener('submit',async function(e){
    var f=e.target.closest('form');
    if(!f || f.querySelector('[name="ref"]'))return;
    var btn=f.querySelector('button[type="submit"]');
    var dir=isBack?'back':'forward';
    e.preventDefault();
    if(btn)btn.disabled=true;
    try{
        var fd=new FormData(f);
        var r=await fetch('',{method:'POST',body:fd});
        var html=await r.text();
        isBack=false;
        swapContent(html,dir);
    }catch(err){
        alert('请求失败，请刷新后重试');
    }
    if(btn)btn.disabled=false;
});

card.addEventListener('click',function(e){
    var a=e.target.closest('a[href*="ref=back"]');
    if(a){
        e.preventDefault();
        isBack=true;
        fetch(a.href).then(function(r){return r.text()}).then(function(html){
            swapContent(html,'back');
        });
    }
});
})();
</script>
</body>
</html>
