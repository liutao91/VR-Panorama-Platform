<?php
declare(strict_types=1);

use App\AuthService;
use App\Database;
use App\SettingService;
use App\SmtpMailer;
use App\ViewResolver;
use App\WorkbenchContentService;
use App\WorkbenchPanoramaService;
use App\UserService;

session_start();
if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/AuthService.php';
require_once __DIR__ . '/../app/SettingService.php';
require_once __DIR__ . '/../app/SmtpMailer.php';
require_once __DIR__ . '/../app/ViewResolver.php';
require_once __DIR__ . '/../app/WorkbenchContentService.php';
require_once __DIR__ . '/../app/WorkbenchPanoramaService.php';
require_once __DIR__ . '/../app/UserService.php';

$dbConfig = require __DIR__ . '/../config/database.php';
$dbError = null;
$currentUser = null;
$authService = null;
$contentService = null;
$panoramaService = null;
$userService = null;
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestPath = parse_url($requestUri, PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$requestScheme = strtolower((string) ($_SERVER['REQUEST_SCHEME'] ?? ''));
$httpsFlag = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
$forwardedProto = strtolower(trim((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
$isHttps = $requestScheme === 'https' || $httpsFlag === 'on' || $httpsFlag === '1' || $forwardedProto === 'https';

$scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php');
$baseScript = $scriptName !== '' ? $scriptName : '/index.php';
$routeUrl = static function (string $route = '/', array $params = []) use ($baseScript): string {
    $baseDir = rtrim(str_replace('\\', '/', dirname($baseScript)), '/');
    $prefix = ($baseDir === '' || $baseDir === '.') ? '' : $baseDir;
    $normalized = trim($route, '/');
    if ($normalized === '') {
        $url = ($prefix !== '' ? $prefix : '') . '/';
    } else {
        $segments = array_values(array_filter(explode('/', $normalized), static fn (string $segment): bool => $segment !== ''));
        $encodedSegments = array_map(static fn (string $segment): string => rawurlencode($segment), $segments);
        $url = ($prefix !== '' ? $prefix : '') . '/' . implode('/', $encodedSegments);
    }
    if ($params !== []) {
        $query = http_build_query($params);
        if ($query !== '') {
            $url .= (str_contains($url, '?') ? '&' : '?') . $query;
        }
    }
    return $url;
};
$panoramaPermalinkAlphabet = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
$encodePanoramaProjectId = static function (int $projectId) use ($panoramaPermalinkAlphabet): string {
    if ($projectId <= 0) {
        return '';
    }
    $base = strlen($panoramaPermalinkAlphabet);
    $token = '';
    $value = $projectId;
    while ($value > 0) {
        $remainder = $value % $base;
        $token = $panoramaPermalinkAlphabet[$remainder] . $token;
        $value = intdiv($value, $base);
    }
    return $token !== '' ? $token : '0';
};
$decodePanoramaProjectToken = static function (string $token) use ($panoramaPermalinkAlphabet): int {
    $token = trim($token);
    if ($token === '') {
        return 0;
    }
    $base = strlen($panoramaPermalinkAlphabet);
    $map = [];
    for ($i = 0; $i < $base; $i++) {
        $map[$panoramaPermalinkAlphabet[$i]] = $i;
    }
    $value = 0;
    $length = strlen($token);
    for ($i = 0; $i < $length; $i++) {
        $char = $token[$i];
        if (!isset($map[$char])) {
            return 0;
        }
        $value = ($value * $base) + $map[$char];
    }
    return $value > 0 ? $value : 0;
};

$verifyGeetestV4 = static function (string $captchaId, string $captchaKey, string $lotNumber, string $captchaOutput, string $passToken, string $genTime): bool {
    $signToken = hash_hmac('sha256', $lotNumber, $captchaKey);
    $post = [
        'captcha_id' => $captchaId,
        'lot_number' => $lotNumber,
        'captcha_output' => $captchaOutput,
        'pass_token' => $passToken,
        'gen_time' => $genTime,
        'sign_token' => $signToken,
    ];
    $url = 'https://gcaptcha4.geetest.com/validate';

    $resp = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $resp = curl_exec($ch);
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => http_build_query($post),
                'timeout' => 5,
            ],
        ]);
        $resp = @file_get_contents($url, false, $context);
    }

    if (!$resp) {
        return false;
    }
    $result = json_decode($resp, true);
    return is_array($result) && isset($result['result']) && $result['result'] === 'success';
};

$verifyTurnstile = static function (string $secretKey, string $response, ?string $remoteIp = null): bool {
    $post = [
        'secret' => $secretKey,
        'response' => $response,
    ];
    if ($remoteIp) {
        $post['remoteip'] = $remoteIp;
    }
    $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    $resp = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $resp = curl_exec($ch);
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => http_build_query($post),
                'timeout' => 5,
            ],
        ]);
        $resp = @file_get_contents($url, false, $context);
    }

    if (!$resp) {
        return false;
    }
    $result = json_decode($resp, true);
    return is_array($result) && isset($result['success']) && $result['success'] === true;
};

$aliyunRpcPercentEncode = static function (string $value): string {
    $encoded = rawurlencode($value);
    $encoded = str_replace('%7E', '~', $encoded);
    return $encoded;
};

$verifyAliyunCaptcha = static function (string $accessKeyId, string $accessKeySecret, string $sceneId, string $captchaVerifyParam) use ($aliyunRpcPercentEncode): bool {
    $accessKeyId = trim($accessKeyId);
    $accessKeySecret = trim($accessKeySecret);
    $sceneId = trim($sceneId);
    $captchaVerifyParam = trim($captchaVerifyParam);
    if ($accessKeyId === '' || $accessKeySecret === '' || $sceneId === '' || $captchaVerifyParam === '') {
        return false;
    }

    $params = [
        'AccessKeyId' => $accessKeyId,
        'Action' => 'VerifyIntelligentCaptcha',
        'Format' => 'JSON',
        'SceneId' => $sceneId,
        'CaptchaVerifyParam' => $captchaVerifyParam,
        'RegionId' => 'cn-shanghai',
        'SignatureMethod' => 'HMAC-SHA1',
        'SignatureNonce' => bin2hex(random_bytes(16)),
        'SignatureVersion' => '1.0',
        'Timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
        'Version' => '2023-03-05',
    ];

    ksort($params);
    $pairs = [];
    foreach ($params as $key => $value) {
        $pairs[] = $aliyunRpcPercentEncode((string) $key) . '=' . $aliyunRpcPercentEncode((string) $value);
    }
    $canonicalizedQueryString = implode('&', $pairs);
    $stringToSign = 'POST&%2F&' . $aliyunRpcPercentEncode($canonicalizedQueryString);
    $signature = base64_encode(hash_hmac('sha1', $stringToSign, $accessKeySecret . '&', true));
    $params['Signature'] = $signature;

    $url = 'https://captcha.cn-shanghai.aliyuncs.com/';
    $resp = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        $resp = curl_exec($ch);
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => http_build_query($params),
                'timeout' => 8,
            ],
        ]);
        $resp = @file_get_contents($url, false, $context);
    }

    if (!$resp) {
        return false;
    }
    $result = json_decode($resp, true);
    return is_array($result)
        && ($result['Success'] ?? false) === true
        && (($result['Result']['VerifyResult'] ?? false) === true);
};

$routeParam = trim((string) ($_GET['route'] ?? ''), '/');
$path = '/';
if ($routeParam !== '') {
    $path = '/' . $routeParam;
} else {
    $candidatePath = $requestPath;
    if (str_ends_with($candidatePath, '/index.php')) {
        $candidatePath = '/';
    } elseif ($candidatePath === $baseScript) {
        $candidatePath = '/';
    }
    $path = $candidatePath === '' ? '/' : $candidatePath;
}

try {
    $database = new Database($dbConfig);
    $authService = new AuthService($database->pdo());
    $settingService = new SettingService($database->pdo());
    $contentService = new WorkbenchContentService($database->pdo(), __DIR__);
    $panoramaService = new WorkbenchPanoramaService($database->pdo(), __DIR__);
    $userService = new UserService($database->pdo());
    
    // Check and revert expired memberships randomly or on every request
    if (mt_rand(1, 10) === 1) { // 10% chance to run it to save resources
        $userService->checkAndRevertExpiredMemberships();
    }
} catch (Throwable $throwable) {
    $dbError = '数据库初始化失败，请稍后重试';
    error_log((string) $throwable->getMessage());
}

if ($dbError === null && !defined('INSTALL_WIZARD')) {
    try {
        $tableCheck = $database->pdo()->query("SHOW TABLES LIKE 'users'");
        if ($tableCheck && $tableCheck->rowCount() === 0) {
            $dbError = '数据库为空，需要初始化';
        }
    } catch (Throwable $throwable) {
        $dbError = '数据库初始化失败，请稍后重试';
        error_log((string) $throwable->getMessage());
    }
}

if ($dbError !== null && !defined('INSTALL_WIZARD')) {
    $installFile = __DIR__ . '/install.php';
    if (file_exists($installFile) && ($requestPath !== '/install.php')) {
        $isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json'
            || stripos((string) ($requestPath), '/api/') === 0;
        if (!$isAjax) {
            header('Location: ' . (($requestScheme ?: 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/install.php'));
            exit;
        }
    }
    define('INSTALL_WIZARD', true);
}

$siteSettings = [];
if ($settingService instanceof SettingService) {
    try {
        $siteSettings = $settingService->all();
    } catch (Throwable $throwable) {
        // 忽略设置读取错误
    }
}
$resolveExternalSourceMode = static function (array $settings, string $key, string $default = 'official'): string {
    $mode = trim((string) ($settings[$key] ?? $default));
    return in_array($mode, ['none', 'official', 'public', 'local', 'custom'], true) ? $mode : $default;
};
$resolveExternalUrl = static function (string $mode, string $official, string $local, string $custom, bool $trimTrailingSlash = false): string {
    if ($mode === 'none') {
        return '';
    }
    $selected = $official;
    if ($mode === 'local' && trim($local) !== '') {
        $selected = trim($local);
    } elseif ($mode === 'custom' && trim($custom) !== '') {
        $selected = trim($custom);
    }
    return $trimTrailingSlash ? rtrim($selected, '/') : $selected;
};
$resolvePublicProvider = static function (array $settings, string $key, array $allowed, string $default): string {
    $provider = trim((string) ($settings[$key] ?? $default));
    return in_array($provider, $allowed, true) ? $provider : $default;
};
$tailwindPublicProvider = $resolvePublicProvider($siteSettings, 'external_tailwind_primary_public_provider', ['elemecdn', 'unpkg'], 'elemecdn');
$tailwindBackupPublicProvider = $resolvePublicProvider($siteSettings, 'external_tailwind_backup_public_provider', ['elemecdn', 'unpkg'], 'unpkg');
$buildTailwindPublicUrl = static function (string $provider): string {
    if ($provider === 'unpkg') {
        return 'https://unpkg.com/@tailwindcss/browser@4';
    }
    return 'https://npm.elemecdn.com/@tailwindcss/browser@4';
};
$fontAwesomePublicProvider = $resolvePublicProvider($siteSettings, 'external_fontawesome_primary_public_provider', ['elemecdn', 'unpkg'], 'elemecdn');
$fontAwesomeBackupPublicProvider = $resolvePublicProvider($siteSettings, 'external_fontawesome_backup_public_provider', ['elemecdn', 'unpkg'], 'unpkg');
$buildFontAwesomePublicBaseUrl = static function (string $provider): string {
    if ($provider === 'unpkg') {
        return 'https://unpkg.com/@fortawesome/fontawesome-free@7.2.0';
    }
    return 'https://npm.elemecdn.com/@fortawesome/fontawesome-free@7.2.0';
};
$tiptapPublicProvider = $resolvePublicProvider($siteSettings, 'external_tiptap_primary_public_provider', ['esm_run', 'jspm'], 'esm_run');
$tiptapBackupPublicProvider = $resolvePublicProvider($siteSettings, 'external_tiptap_backup_public_provider', ['esm_run', 'jspm'], 'jspm');
$buildTiptapPublicBaseUrl = static function (string $provider): string {
    if ($provider === 'jspm') {
        return 'https://jspm.dev';
    }
    return 'https://esm.run';
};

$tailwindPrimarySourceMode = $resolveExternalSourceMode(
    ['mode' => (string) ($siteSettings['external_tailwind_primary_source_mode'] ?? ($siteSettings['external_frontend_primary_source_mode'] ?? ($siteSettings['external_frontend_source_mode'] ?? 'official')))],
    'mode'
);
$tailwindBackupSourceMode = $resolveExternalSourceMode(
    ['mode' => (string) ($siteSettings['external_tailwind_backup_source_mode'] ?? ($siteSettings['external_frontend_backup_source_mode'] ?? 'none'))],
    'mode',
    'none'
);
$tailwindPrimaryLocalUrl = trim((string) ($siteSettings['external_tailwind_primary_local_url'] ?? ($siteSettings['external_tailwind_local_url'] ?? '/assets/vendor/tailwindcss/browser@4')));
$tailwindPrimaryCustomUrl = trim((string) ($siteSettings['external_tailwind_primary_custom_url'] ?? ($siteSettings['external_tailwind_custom_url'] ?? '')));
$tailwindBackupLocalUrl = trim((string) ($siteSettings['external_tailwind_backup_local_url'] ?? ($siteSettings['external_tailwind_local_url'] ?? '/assets/vendor/tailwindcss/browser@4')));
$tailwindBackupCustomUrl = trim((string) ($siteSettings['external_tailwind_backup_custom_url'] ?? ($siteSettings['external_tailwind_custom_url'] ?? '')));
$tailwindBrowserUrls = array_values(array_unique(array_filter([
    $tailwindPrimarySourceMode === 'public'
        ? $buildTailwindPublicUrl($tailwindPublicProvider)
        : $resolveExternalUrl($tailwindPrimarySourceMode, 'https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4', $tailwindPrimaryLocalUrl, $tailwindPrimaryCustomUrl),
    $tailwindBackupSourceMode === 'public'
        ? $buildTailwindPublicUrl($tailwindBackupPublicProvider)
        : $resolveExternalUrl($tailwindBackupSourceMode, 'https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4', $tailwindBackupLocalUrl, $tailwindBackupCustomUrl),
], static fn ($value) => trim((string) $value) !== '')));
$tailwindBrowserUrl = $tailwindBrowserUrls[0] ?? 'https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4';
$tailwindBrowserBackupUrl = $tailwindBrowserUrls[1] ?? '';

$fontAwesomePrimarySourceMode = $resolveExternalSourceMode(
    ['mode' => (string) ($siteSettings['external_fontawesome_primary_source_mode'] ?? ($siteSettings['external_frontend_primary_source_mode'] ?? ($siteSettings['external_frontend_source_mode'] ?? 'official')))],
    'mode'
);
$fontAwesomeBackupSourceMode = $resolveExternalSourceMode(
    ['mode' => (string) ($siteSettings['external_fontawesome_backup_source_mode'] ?? ($siteSettings['external_frontend_backup_source_mode'] ?? 'none'))],
    'mode',
    'none'
);
$fontAwesomePrimaryLocalBaseUrl = rtrim(trim((string) ($siteSettings['external_fontawesome_primary_local_base_url'] ?? ($siteSettings['external_fontawesome_local_base_url'] ?? '/assets/vendor/fontawesome-free@7.2.0'))), '/');
$fontAwesomePrimaryCustomBaseUrl = rtrim(trim((string) ($siteSettings['external_fontawesome_primary_custom_base_url'] ?? ($siteSettings['external_fontawesome_custom_base_url'] ?? ''))), '/');
$fontAwesomeBackupLocalBaseUrl = rtrim(trim((string) ($siteSettings['external_fontawesome_backup_local_base_url'] ?? ($siteSettings['external_fontawesome_local_base_url'] ?? '/assets/vendor/fontawesome-free@7.2.0'))), '/');
$fontAwesomeBackupCustomBaseUrl = rtrim(trim((string) ($siteSettings['external_fontawesome_backup_custom_base_url'] ?? ($siteSettings['external_fontawesome_custom_base_url'] ?? ''))), '/');
$fontAwesomeBaseUrls = array_values(array_unique(array_filter([
    $fontAwesomePrimarySourceMode === 'public'
        ? $buildFontAwesomePublicBaseUrl($fontAwesomePublicProvider)
        : $resolveExternalUrl($fontAwesomePrimarySourceMode, 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@7.2.0', $fontAwesomePrimaryLocalBaseUrl, $fontAwesomePrimaryCustomBaseUrl, true),
    $fontAwesomeBackupSourceMode === 'public'
        ? $buildFontAwesomePublicBaseUrl($fontAwesomeBackupPublicProvider)
        : $resolveExternalUrl($fontAwesomeBackupSourceMode, 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@7.2.0', $fontAwesomeBackupLocalBaseUrl, $fontAwesomeBackupCustomBaseUrl, true),
], static fn ($value) => trim((string) $value) !== '')));
$fontAwesomeBaseUrl = $fontAwesomeBaseUrls[0] ?? 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@7.2.0';
$fontAwesomeBackupBaseUrl = $fontAwesomeBaseUrls[1] ?? '';
$fontAwesomeCssUrl = $fontAwesomeBaseUrl . '/css/all.min.css';
$fontAwesomeV4ShimsCssUrl = $fontAwesomeBaseUrl . '/css/v4-shims.min.css';
$fontAwesomeMetadataBaseUrl = $fontAwesomeBaseUrl . '/metadata';
$fontAwesomeBackupCssUrl = $fontAwesomeBackupBaseUrl !== '' ? $fontAwesomeBackupBaseUrl . '/css/all.min.css' : '';
$fontAwesomeBackupV4ShimsCssUrl = $fontAwesomeBackupBaseUrl !== '' ? $fontAwesomeBackupBaseUrl . '/css/v4-shims.min.css' : '';
$fontAwesomeBackupMetadataBaseUrl = $fontAwesomeBackupBaseUrl !== '' ? $fontAwesomeBackupBaseUrl . '/metadata' : '';

$tiptapPrimarySourceMode = $resolveExternalSourceMode(
    ['mode' => (string) ($siteSettings['external_tiptap_primary_source_mode'] ?? ($siteSettings['external_tiptap_source_mode'] ?? 'official'))],
    'mode'
);
$tiptapBackupSourceMode = $resolveExternalSourceMode(
    ['mode' => (string) ($siteSettings['external_tiptap_backup_source_mode'] ?? 'none')],
    'mode',
    'none'
);
$tiptapPrimaryLocalBaseUrl = rtrim(trim((string) ($siteSettings['external_tiptap_primary_local_base_url'] ?? ($siteSettings['external_tiptap_local_base_url'] ?? '/assets/vendor/tiptap'))), '/');
$tiptapPrimaryCustomBaseUrl = rtrim(trim((string) ($siteSettings['external_tiptap_primary_custom_base_url'] ?? ($siteSettings['external_tiptap_custom_base_url'] ?? ''))), '/');
$tiptapBackupLocalBaseUrl = rtrim(trim((string) ($siteSettings['external_tiptap_backup_local_base_url'] ?? ($siteSettings['external_tiptap_local_base_url'] ?? '/assets/vendor/tiptap'))), '/');
$tiptapBackupCustomBaseUrl = rtrim(trim((string) ($siteSettings['external_tiptap_backup_custom_base_url'] ?? ($siteSettings['external_tiptap_custom_base_url'] ?? ''))), '/');
$buildTiptapModuleBaseUrl = static function (string $mode, string $localBaseUrl, string $customBaseUrl) use ($resolveExternalUrl): string {
    $resolved = $resolveExternalUrl(
        $mode,
        'https://esm.sh',
        $localBaseUrl,
        $customBaseUrl,
        true
    );
    return $resolved;
};
$tiptapModuleBaseUrls = array_values(array_unique(array_filter([
    $tiptapPrimarySourceMode === 'public'
        ? $buildTiptapPublicBaseUrl($tiptapPublicProvider)
        : $buildTiptapModuleBaseUrl($tiptapPrimarySourceMode, $tiptapPrimaryLocalBaseUrl, $tiptapPrimaryCustomBaseUrl),
    $tiptapBackupSourceMode === 'public'
        ? $buildTiptapPublicBaseUrl($tiptapBackupPublicProvider)
        : $buildTiptapModuleBaseUrl($tiptapBackupSourceMode, $tiptapBackupLocalBaseUrl, $tiptapBackupCustomBaseUrl),
], static fn ($value) => trim((string) $value) !== '')));
$tiptapModuleBaseUrl = $tiptapModuleBaseUrls[0] ?? 'https://esm.sh';
$tiptapModuleBackupBaseUrl = $tiptapModuleBaseUrls[1] ?? '';

$normalizeQrSourceMode = static function (string $value): string {
    return in_array($value, ['none', 'official', 'local', 'custom'], true) ? $value : 'official';
};
$normalizeQrOfficialProvider = static function (string $value): string {
    return in_array($value, ['quickchart', 'qrserver'], true) ? $value : 'quickchart';
};
$buildQrProviderConfig = static function (array $settings, string $slot, callable $modeNormalizer, callable $providerNormalizer): array {
    $mode = $modeNormalizer(trim((string) ($settings['external_qr_' . $slot . '_source_mode'] ?? 'official')));
    return [
        'mode' => $mode,
        'provider' => $providerNormalizer(trim((string) ($settings['external_qr_' . $slot . '_official_provider'] ?? ($slot === 'backup' ? 'qrserver' : 'quickchart')))),
        'template' => $mode === 'none' ? '' : trim((string) ($settings['external_qr_' . $slot . '_' . $mode . '_url'] ?? '')),
    ];
};
$shareQrProviderConfigs = [
    $buildQrProviderConfig($siteSettings, 'main', $normalizeQrSourceMode, $normalizeQrOfficialProvider),
    $buildQrProviderConfig($siteSettings, 'backup', $normalizeQrSourceMode, $normalizeQrOfficialProvider),
];
$panoramaPermalinkMode = in_array((string) ($siteSettings['panorama_permalink_mode'] ?? 'query'), ['query', 'rewrite'], true)
    ? (string) ($siteSettings['panorama_permalink_mode'] ?? 'query')
    : 'query';
$panoramaBaseDir = str_replace('\\', '/', dirname($baseScript));
if ($panoramaBaseDir === '/' || $panoramaBaseDir === '.' || $panoramaBaseDir === '\\') {
    $panoramaBaseDir = '';
}
$panoramaRewritePrefix = '/vr';
$panoramaRewriteBasePath = ($panoramaBaseDir !== '' && rtrim($panoramaBaseDir, '/') === rtrim($panoramaRewritePrefix, '/'))
    ? $panoramaBaseDir
    : (($panoramaBaseDir !== '' ? $panoramaBaseDir : '') . $panoramaRewritePrefix);
$buildPanoramaPermalink = static function (int $projectId, ?string $mode = null) use ($baseScript, $panoramaPermalinkMode, $panoramaRewriteBasePath, $contentService): string {
    if ($projectId <= 0) {
        return $baseScript;
    }
    static $tokenCache = [];
    $token = (string) ($tokenCache[$projectId] ?? '');
    if ($token === '' && $contentService instanceof WorkbenchContentService) {
        try {
            $token = $contentService->ensurePanoramaProjectPublicToken($projectId);
            $tokenCache[$projectId] = $token;
        } catch (Throwable $throwable) {
            $token = '';
        }
    }
    if ($token === '') {
        return $baseScript . '?project_id=' . $projectId;
    }
    $resolvedMode = in_array((string) $mode, ['query', 'rewrite'], true) ? (string) $mode : $panoramaPermalinkMode;
    if ($resolvedMode === 'rewrite') {
        return $panoramaRewriteBasePath . '/' . rawurlencode($token);
    }
    return $baseScript . '?id=' . rawurlencode($token);
};
$relativeRequestPath = $requestPath;
if ($panoramaBaseDir !== '' && str_starts_with($relativeRequestPath, $panoramaBaseDir . '/')) {
    $relativeRequestPath = substr($relativeRequestPath, strlen($panoramaBaseDir));
} elseif ($panoramaBaseDir !== '' && $relativeRequestPath === $panoramaBaseDir) {
    $relativeRequestPath = '/';
}
$relativeRequestPath = $relativeRequestPath === '' ? '/' : $relativeRequestPath;
$panoramaPermalinkToken = '';
if ($routeParam === '' && $method === 'GET' && !isset($_GET['route']) && !isset($_GET['wb'])) {
    $queryId = trim((string) ($_GET['id'] ?? ''));
    if ($queryId !== '') {
        $panoramaPermalinkToken = $queryId;
    } else {
        $rewritePrefixPath = $panoramaRewriteBasePath;
        if ($panoramaBaseDir !== '' && rtrim($panoramaBaseDir, '/') === rtrim($panoramaRewritePrefix, '/')) {
            $rewritePrefixPath = '/';
        }
        $rewritePrefixPath = rtrim($rewritePrefixPath, '/') . '/';
        if (str_starts_with($relativeRequestPath, $rewritePrefixPath)) {
            $prettyCandidate = trim(substr($relativeRequestPath, strlen($rewritePrefixPath)), '/');
            if ($prettyCandidate !== '' && strpos($prettyCandidate, '/') === false && !str_contains($prettyCandidate, '.')) {
                $panoramaPermalinkToken = $prettyCandidate;
                $_GET['id'] = $prettyCandidate;
            }
        }
    }
    if ($panoramaPermalinkToken !== '') {
        $_GET['panorama_permalink'] = '1';
        $path = '/panorama-link-view';
    }
}

// 处理记住我功能
if ($authService instanceof AuthService && !isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    try {
        $rememberToken = $_COOKIE['remember_token'];
        $user = $authService->findUserByRememberToken($rememberToken);
        if ($user) {
            $maxLoginDevices = min(10, max(1, (int) ($siteSettings['max_login_devices'] ?? 3)));
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['session_version'] = $user['session_version'] ?? 0;
            $authService->registerLoginSession((int) $user['id'], session_id(), $maxLoginDevices);
            $currentUser = $user;
            $renewedRememberToken = bin2hex(random_bytes(32));
            $authService->createRememberToken((int) $user['id'], $renewedRememberToken, 30);
            $authService->deleteRememberToken($rememberToken);
            setcookie('remember_token', $renewedRememberToken, [
                'expires' => time() + (30 * 24 * 60 * 60),
                'path' => '/',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Strict',
            ]);
        } else {
            // Token 无效或过期，清除 cookie
            setcookie('remember_token', '', [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Strict',
            ]);
        }
    } catch (Throwable $throwable) {
        // 忽略错误
    }
}

if ($authService instanceof AuthService && isset($_SESSION['user_id']) && !$currentUser) {
    try {
        $forceLogoutReason = (string) ($_SESSION['force_logout_reason'] ?? '');
        $currentUser = $authService->findUserById((int) $_SESSION['user_id']);
        if (!$currentUser) {
            $_SESSION['force_logout_reason'] = 'user_deleted';
        } else {
            $currentStatus = (int) ($currentUser['status'] ?? 0);
            if ($currentStatus !== 1) {
                $_SESSION['account_status_force_logout'] = true;
                if ($forceLogoutReason === '') {
                    $_SESSION['force_logout_reason'] = 'account_status';
                    $forceLogoutReason = 'account_status';
                }
            }
        }
        if ($currentUser) {
            // 检查用户组是否被禁用
            $pdo = $database->pdo();
            $groupStmt = $pdo->prepare('SELECT disabled FROM user_groups WHERE id = :id LIMIT 1');
            $groupStmt->execute(['id' => $currentUser['group_id']]);
            $group = $groupStmt->fetch();
            if ($group && (int)$group['disabled'] === 1) {
                $_SESSION['group_disabled_force_logout'] = true;
                $_SESSION['force_logout_reason'] = 'group_disabled';
                $forceLogoutReason = 'group_disabled';
            }

            $currentSessionId = session_id();
            if ($currentSessionId !== '') {
                $maxLoginDevices = min(10, max(1, (int) ($siteSettings['max_login_devices'] ?? 3)));
                if (!$authService->hasLoginSessions((int) $currentUser['id'])) {
                    $authService->registerLoginSession((int) $currentUser['id'], $currentSessionId, $maxLoginDevices);
                }
                if (!$authService->isLoginSessionValid((int) $currentUser['id'], $currentSessionId)) {
                    $_SESSION['session_limit_force_logout'] = true;
                    if ($forceLogoutReason === '') {
                        $_SESSION['force_logout_reason'] = 'session_limit';
                        $forceLogoutReason = 'session_limit';
                    }
                } else {
                    $authService->touchLoginSession((int) $currentUser['id'], $currentSessionId);
                }
            }
        }
    } catch (Throwable $throwable) {
        unset($_SESSION['user_id']);
        $dbError = '数据库初始化失败，请稍后重试';
        error_log((string) $throwable->getMessage());
    }
}

if ($currentUser && isset($_SESSION['session_version']) && (int) ($currentUser['session_version'] ?? 0) !== (int) ($_SESSION['session_version'] ?? 0)) {
    $_SESSION['session_version_force_logout'] = true;
    if (!isset($_SESSION['force_logout_reason']) || (string) $_SESSION['force_logout_reason'] === '') {
        $_SESSION['force_logout_reason'] = 'session_version';
    }
}

$resolvedForceLogoutReason = (string) ($_SESSION['force_logout_reason'] ?? '');
if ($resolvedForceLogoutReason === '') {
    if (!empty($_SESSION['group_disabled_force_logout'])) {
        $resolvedForceLogoutReason = 'group_disabled';
    } elseif (!empty($_SESSION['account_status_force_logout'])) {
        $resolvedForceLogoutReason = 'account_status';
    } elseif (!empty($_SESSION['session_limit_force_logout'])) {
        $resolvedForceLogoutReason = 'session_limit';
    } elseif (!empty($_SESSION['session_version_force_logout'])) {
        $resolvedForceLogoutReason = 'session_version';
    }
}
if ($resolvedForceLogoutReason !== '') {
    if (isset($redirectAfterForcedLogout)) {
        $redirectAfterForcedLogout($resolvedForceLogoutReason);
    } else {
        unset(
            $_SESSION['force_logout_reason'],
            $_SESSION['group_disabled_force_logout'],
            $_SESSION['account_status_force_logout'],
            $_SESSION['session_limit_force_logout'],
            $_SESSION['session_version_force_logout']
        );
    }
}

$successMessage = $_SESSION['flash_success'] ?? null;
$errors = $_SESSION['flash_errors'] ?? [];
$suppressModal = (($_GET['_suppress_modal'] ?? '0') === '1');
unset($_SESSION['flash_success'], $_SESSION['flash_errors']);

$groupIconKeys = ['user-shield', 'star', 'star-half-stroke', 'medal', 'award', 'crown', 'gem', 'fire', 'bolt', 'shield-halved'];
$groupIconClassMap = [];
foreach ($groupIconKeys as $iconKey) {
    $groupIconClassMap[$iconKey] = 'fa-solid fa-' . $iconKey;
}
$currentGroupIconKey = trim((string) ($currentUser['group_icon'] ?? ''));
$currentGroupIconClass = $groupIconClassMap[$currentGroupIconKey] ?? 'fa-solid fa-user';

$formData = [
    'identity' => '',
    'username' => '',
    'email' => '',
];
$modalMessage = null;
$modalType = 'info';
$modalTitle = '提示';
$modalUser = null;

$isSameOriginRequest = static function (): bool {
    $host = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
    if ($host === '') {
        return false;
    }
    foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $headerKey) {
        $headerValue = trim((string) ($_SERVER[$headerKey] ?? ''));
        if ($headerValue === '') {
            continue;
        }
        $headerHost = strtolower((string) parse_url($headerValue, PHP_URL_HOST));
        if ($headerHost === '' || $headerHost !== preg_replace('/:\d+$/', '', $host)) {
            return false;
        }
        return true;
    }
    return false;
};

$isAjaxRequest = static function (): bool {
    return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
        || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
        || ((string) ($_POST['is_ajax'] ?? '0') === '1');
};

$jsonExit = static function (array $payload, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
};

$redirectExit = static function (callable $routeUrlBuilder, string $route, ?array $flashErrors = null, ?string $flashSuccess = null): void {
    if (is_array($flashErrors) && $flashErrors) {
        $_SESSION['flash_errors'] = $flashErrors;
    }
    if (is_string($flashSuccess) && $flashSuccess !== '') {
        $_SESSION['flash_success'] = $flashSuccess;
    }
    header('Location: ' . $routeUrlBuilder($route));
    exit;
};

$reportThrowable = static function (Throwable $throwable): void {
    error_log((string) $throwable->getMessage());
};

$getClientIp = static function (): string {
    $clientIp = trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
    if ($clientIp !== '' && str_contains($clientIp, ',')) {
        $clientIp = trim((string) explode(',', $clientIp)[0]);
    }
    if ($clientIp === '') {
        $clientIp = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    }
    return $clientIp;
};

$clearRememberCookie = static function () use ($isHttps): void {
    setcookie('remember_token', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    unset($_COOKIE['remember_token']);
};

$clearCurrentAuthState = static function (?array $user, ?AuthService $authService, bool $clearRememberToken, bool $logActiveLogout = false) use (&$currentUser, $getClientIp, $clearRememberCookie): void {
    if ($authService instanceof AuthService && $user) {
        try {
            $authService->removeLoginSession((int) ($user['id'] ?? 0), session_id());
            if ($logActiveLogout) {
                $authService->logUserAuthEvent((int) ($user['id'] ?? 0), 'logout', '主动退出登录', $getClientIp());
            }
        } catch (Throwable $throwable) {
        }
    }
    if ($clearRememberToken && isset($_COOKIE['remember_token']) && $authService instanceof AuthService) {
        try {
            $authService->deleteRememberToken((string) $_COOKIE['remember_token']);
        } catch (Throwable $throwable) {
        }
        $clearRememberCookie();
    }
    unset(
        $_SESSION['user_id'],
        $_SESSION['session_version'],
        $_SESSION['user_deleted_recently'],
        $_SESSION['group_disabled_force_logout'],
        $_SESSION['account_status_force_logout'],
        $_SESSION['session_limit_force_logout'],
        $_SESSION['session_version_force_logout'],
        $_SESSION['force_logout_reason']
    );
    $currentUser = null;
};

$forceLogoutMessageMap = [
    'group_disabled' => '您所属的用户组已被禁用，已被强制下线',
    'account_status' => '账号状态异常，已被强制下线',
    'session_limit' => '登录设备数量已超出限制，您已被自动下线',
    'session_version' => '管理员修改了您的信息，请重新登录',
    'login_permission' => '您的账户没有登录权限或已被封禁',
    'user_deleted' => '当前用户不存在或已被删除，请重新登录',
];

$redirectAfterForcedLogout = static function (string $reason) use (&$currentUser, $authService, $clearCurrentAuthState, $forceLogoutMessageMap, $isAjaxRequest, $jsonExit, $routeUrl): void {
    $message = $forceLogoutMessageMap[$reason] ?? '登录状态已失效，请重新登录';
    $clearCurrentAuthState($currentUser, $authService, true, false);
    if ($isAjaxRequest()) {
        $jsonExit([
            'success' => false,
            'status' => 'force_logout',
            'message' => $message,
            'type' => 'error',
        ], 401);
    }
    $_SESSION['flash_errors'] = [$message];
    header('Location: ' . $routeUrl('/login'));
    exit;
};

if ($method === 'POST') {
    $requestCsrfToken = (string) ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    $hasValidCsrfToken = $requestCsrfToken !== '' && hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $requestCsrfToken);
    if (!$hasValidCsrfToken) {
        if ($isAjaxRequest()) {
            $jsonExit([
                'success' => false,
                'message' => '请求已被安全策略拦截，请刷新页面后重试',
                'type' => 'error',
            ], 403);
        }
        $redirectExit($routeUrl, '/login', ['请求已过期或非法，请刷新页面后重试']);
    }
}

if ($authService instanceof AuthService && ($path === '/register' || $path === '/auth/register') && $method === 'POST') {
    if ($settingService instanceof SettingService && ($settingService->get('registration_enabled', '1') ?? '1') !== '1') {
        $errors[] = '当前未开启注册功能';
        $isAjax = $isAjaxRequest();
        if ($isAjax) {
            $jsonExit([
                'success' => false,
                'message' => implode('；', $errors),
                'type' => 'error',
            ]);
        }
        $redirectExit($routeUrl, '/login', $errors);
    }
    $isAjax = $isAjaxRequest();
    $successMessage = '';
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    $formData['username'] = $username;
    $formData['email'] = $email;

    if ($username === '' || $email === '' || $password === '') {
        $errors[] = '注册信息不完整';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = '邮箱格式不正确';
    }

    if (mb_strlen($password) < 6) {
        $errors[] = '密码至少 6 位';
    }

    if ($confirmPassword === '' || $confirmPassword !== $password) {
        $errors[] = '两次密码输入不一致';
    }

    if ($userService instanceof UserService && $userService->isBlacklisted($username, $email)) {
        $errors[] = '该账号或邮箱已被拉黑，无法注册';
    }

    $geetestEnabled = (($settingService->get('geetest_v4_enabled', '0') ?? '0') === '1');
    $geetestId = trim((string) ($settingService->get('geetest_id', '') ?? ''));
    $geetestKey = trim((string) ($settingService->get('geetest_key', '') ?? ''));
    $turnstileEnabled = (($settingService->get('turnstile_enabled', '0') ?? '0') === '1');
    $turnstileSecretKey = trim((string) ($settingService->get('turnstile_secret_key', '') ?? ''));
    $aliyunCaptchaEnabled = (($settingService->get('aliyun_captcha_enabled', '0') ?? '0') === '1');
    $aliyunCaptchaSceneId = trim((string) ($settingService->get('aliyun_captcha_scene_id', '') ?? ''));
    $aliyunCaptchaAccessKeyId = trim((string) ($settingService->get('aliyun_captcha_access_key_id', '') ?? ''));
    $aliyunCaptchaAccessKeySecret = trim((string) ($settingService->get('aliyun_captcha_access_key_secret', '') ?? ''));

    if ($geetestEnabled && $geetestId !== '' && $geetestKey !== '') {
        $lotNumber = (string) ($_POST['lot_number'] ?? '');
        $captchaOutput = (string) ($_POST['captcha_output'] ?? '');
        $passToken = (string) ($_POST['pass_token'] ?? '');
        $genTime = (string) ($_POST['gen_time'] ?? '');
        if ($lotNumber === '' || $captchaOutput === '' || $passToken === '' || $genTime === '') {
            $errors[] = '请完成验证码';
        } else {
            try {
                if (!$verifyGeetestV4($geetestId, $geetestKey, $lotNumber, $captchaOutput, $passToken, $genTime)) {
                    $errors[] = '验证码校验失败';
                }
            } catch (Throwable $throwable) {
                $errors[] = '验证码校验失败';
            }
        }
    } elseif ($turnstileEnabled && $turnstileSecretKey !== '') {
        $turnstileResponse = (string) ($_POST['cf-turnstile-response'] ?? '');
        if ($turnstileResponse === '') {
            $errors[] = '请完成验证码';
        } else {
            try {
                $remoteIp = $_SERVER['REMOTE_ADDR'] ?? null;
                if (!$verifyTurnstile($turnstileSecretKey, $turnstileResponse, $remoteIp)) {
                    $errors[] = '验证码校验失败';
                }
            } catch (Throwable $throwable) {
                $errors[] = '验证码校验失败';
            }
        }
    } elseif ($aliyunCaptchaEnabled && $aliyunCaptchaSceneId !== '' && $aliyunCaptchaAccessKeyId !== '' && $aliyunCaptchaAccessKeySecret !== '') {
        $aliyunCaptchaVerifyParam = trim((string) ($_POST['aliyun_captcha_verify_param'] ?? ''));
        if ($aliyunCaptchaVerifyParam === '') {
            $errors[] = '请完成验证码';
        } else {
            try {
                if (!$verifyAliyunCaptcha($aliyunCaptchaAccessKeyId, $aliyunCaptchaAccessKeySecret, $aliyunCaptchaSceneId, $aliyunCaptchaVerifyParam)) {
                    $errors[] = '验证码校验失败';
                }
            } catch (Throwable $throwable) {
                $errors[] = '验证码校验失败';
            }
        }
    }

    if (!$errors) {
        try {
            $reviewEnabled = ($settingService instanceof SettingService && ($settingService->get('registration_review', '0') ?? '0') === '1');
            $status = $reviewEnabled ? 0 : 1;
            
            $userId = $authService->register($username, $email, $password, $status);
            
            if ($status === 1) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $userId;
                $_SESSION['session_version'] = 0;
            }
            
            $successMsg = $status === 0 ? '注册成功，请等待管理员审核通过后登录' : '注册成功';
            
            if ($isAjax) {
                // 如果开启了邮件通知，由于发送邮件会阻塞较长时间，先响应客户端
                // 只有在使用 php-fpm 且支持 fastcgi_finish_request 的环境下才能完美实现异步
                // 如果不支持，就只能等待邮件发送完成
                if (function_exists('fastcgi_finish_request')) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'success' => true,
                        'message' => $successMsg,
                        'type' => 'success',
                        'redirect' => $status === 0 ? $routeUrl('/login') : $routeUrl('/'),
                        'redirect_delay' => 2000
                    ]);
                    fastcgi_finish_request();
                }
            }
            
            try {
                if (($settingService->get('smtp_enabled', '0') ?? '0') === '1') {
                    $notifyTo = trim((string) ($settingService->get('smtp_notify_email', '') ?? ''));
                    $smtpHost = trim((string) ($settingService->get('smtp_host', '') ?? ''));
                    $smtpPort = (int) ($settingService->get('smtp_port', '587') ?? '587');
                    $smtpEnc = trim((string) ($settingService->get('smtp_encryption', 'tls') ?? 'tls'));
                    $smtpUsername = trim((string) ($settingService->get('smtp_username', '') ?? ''));
                    $smtpPassword = (string) ($settingService->get('smtp_password', '') ?? '');
                    $fromEmail = trim((string) ($settingService->get('smtp_from_email', '') ?? ''));
                    $fromName = trim((string) ($settingService->get('smtp_from_name', '') ?? ''));
                    if ($notifyTo !== '' && filter_var($notifyTo, FILTER_VALIDATE_EMAIL) && $smtpHost !== '' && $smtpUsername !== '' && $smtpPassword !== '') {
                        $fromEmailFinal = $fromEmail !== '' ? $fromEmail : $smtpUsername;
                        if (filter_var($fromEmailFinal, FILTER_VALIDATE_EMAIL)) {
                            $mailer = new SmtpMailer($smtpHost, $smtpPort, $smtpEnc, $smtpUsername, $smtpPassword);
                            $subject = '新用户注册提醒';
                            $body = '<p>有新用户注册：</p><ul><li>用户名：' . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . '</li><li>邮箱：' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '</li></ul>';
                            
                            if ($status === 0 && $userService instanceof UserService) {
                                $body .= '<p>该用户目前处于待审核状态，你可以点击以下链接快速审核：</p>';
                                $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
                                
                                $emailActionPath = $routeUrl('/email-action');
                                $separator = strpos($emailActionPath, '?') !== false ? '&' : '?';
                                
                                $body .= '<div style="margin-top:15px;"><strong>审核通过并设为：</strong><ul>';
                                
                                $groups = $userService->listGroups();
                                foreach ($groups as $g) {
                                    if ($g['id'] == 1) continue; // 排除超级管理员
                                    $tApprove = $userService->createEmailActionToken($userId, 'approve', 'group_' . $g['id']);
                                    $approveUrl = $baseUrl . $emailActionPath . $separator . 'token=' . urlencode($tApprove);
                                    $body .= '<li><a href="' . htmlspecialchars($approveUrl, ENT_QUOTES, 'UTF-8') . '" style="color: #10b981; font-weight: bold; text-decoration: none;">通过 -> ' . htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8') . '</a></li>';
                                }
                                $body .= '</ul></div>';

                                $tReject = $userService->createEmailActionToken($userId, 'reject', 'banned');
                                $rejectUrl = $baseUrl . $emailActionPath . $separator . 'token=' . urlencode($tReject);
                                
                                $body .= '<div style="margin-top:15px; border-top:1px solid #eee; padding-top:10px;">';
                                $body .= '<a href="' . htmlspecialchars($rejectUrl, ENT_QUOTES, 'UTF-8') . '" style="color: #ef4444; font-weight: bold; text-decoration: none;">拒绝并拉黑此用户</a>';
                                $body .= '</div>';
                            }
                            
                            $mailer->send($fromEmailFinal, $fromName !== '' ? $fromName : ($siteSettings['site_name'] ?? '系统通知'), $notifyTo, '', $subject, $body);
                        }
                    }
                }
            } catch (Throwable $ignored) {
            }
            
            if ($isAjax && !function_exists('fastcgi_finish_request')) {
                $jsonExit([
                    'success' => true,
                    'message' => $successMsg,
                    'type' => 'success',
                    'redirect' => $status === 0 ? $routeUrl('/login') : $routeUrl('/'),
                    'redirect_delay' => 2000
                ]);
            } elseif (!$isAjax) {
                $redirectExit($routeUrl, $status === 0 ? '/login' : '/', null, $successMsg);
            } else {
                exit;
            }
        } catch (Throwable $throwable) {
            $reportThrowable($throwable);
            $msg = $throwable->getMessage();
            if (str_contains($msg, '已存在') || str_contains($msg, '已被注册')) {
                $errors[] = $msg;
            } else {
                $errors[] = '注册失败，请稍后重试';
            }
        }
    }
    if (!$isAjax && !empty($errors)) {
        $redirectExit($routeUrl, '/register', $errors);
    }
    if ($isAjax) {
        $jsonExit([
            'success' => false,
            'message' => implode('；', $errors),
            'type' => 'error',
        ]);
    }
}

if ($authService instanceof AuthService && ($path === '/login' || $path === '/auth/login') && $method === 'POST') {
    $isAjax = $isAjaxRequest();
    $action = trim((string) ($_POST['action'] ?? 'login'));

    if ($action === 'send_reset_code') {
        $email = trim((string) ($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = '邮箱格式不正确';
        }

        $geetestEnabled = (($siteSettings['geetest_v4_enabled'] ?? '0') === '1');
        $geetestId = trim((string) ($siteSettings['geetest_id'] ?? ''));
        $geetestKey = trim((string) ($siteSettings['geetest_key'] ?? ''));
        $turnstileEnabled = (($siteSettings['turnstile_enabled'] ?? '0') === '1');
        $turnstileSecretKey = trim((string) ($siteSettings['turnstile_secret_key'] ?? ''));
        $aliyunCaptchaEnabled = (($siteSettings['aliyun_captcha_enabled'] ?? '0') === '1');
        $aliyunCaptchaSceneId = trim((string) ($siteSettings['aliyun_captcha_scene_id'] ?? ''));
        $aliyunCaptchaAccessKeyId = trim((string) ($siteSettings['aliyun_captcha_access_key_id'] ?? ''));
        $aliyunCaptchaAccessKeySecret = trim((string) ($siteSettings['aliyun_captcha_access_key_secret'] ?? ''));
        if ($geetestEnabled && $geetestId !== '' && $geetestKey !== '') {
            $lotNumber = (string) ($_POST['lot_number'] ?? '');
            $captchaOutput = (string) ($_POST['captcha_output'] ?? '');
            $passToken = (string) ($_POST['pass_token'] ?? '');
            $genTime = (string) ($_POST['gen_time'] ?? '');
            if ($lotNumber === '' || $captchaOutput === '' || $passToken === '' || $genTime === '') {
                $errors[] = '请先完成验证码';
            } else {
                try {
                    if (!$verifyGeetestV4($geetestId, $geetestKey, $lotNumber, $captchaOutput, $passToken, $genTime)) {
                        $errors[] = '验证码校验失败';
                    }
                } catch (Throwable $throwable) {
                    $errors[] = '验证码校验失败';
                }
            }
        } elseif ($turnstileEnabled && $turnstileSecretKey !== '') {
            $turnstileResponse = (string) ($_POST['cf-turnstile-response'] ?? '');
            if ($turnstileResponse === '') {
                $errors[] = '请先完成验证码';
            } else {
                try {
                    $remoteIp = $_SERVER['REMOTE_ADDR'] ?? null;
                    if (!$verifyTurnstile($turnstileSecretKey, $turnstileResponse, $remoteIp)) {
                        $errors[] = '验证码校验失败';
                    }
                } catch (Throwable $throwable) {
                    $errors[] = '验证码校验失败';
                }
            }
        } elseif ($aliyunCaptchaEnabled && $aliyunCaptchaSceneId !== '' && $aliyunCaptchaAccessKeyId !== '' && $aliyunCaptchaAccessKeySecret !== '') {
            $aliyunCaptchaVerifyParam = trim((string) ($_POST['aliyun_captcha_verify_param'] ?? ''));
            if ($aliyunCaptchaVerifyParam === '') {
                $errors[] = '请先完成验证码';
            } else {
                try {
                    if (!$verifyAliyunCaptcha($aliyunCaptchaAccessKeyId, $aliyunCaptchaAccessKeySecret, $aliyunCaptchaSceneId, $aliyunCaptchaVerifyParam)) {
                        $errors[] = '验证码校验失败';
                    }
                } catch (Throwable $throwable) {
                    $errors[] = '验证码校验失败';
                }
            }
        }

        if (!$errors) {
            $smtpEnabled = (string) ($siteSettings['smtp_enabled'] ?? '0');
            $smtpHost = trim((string) ($siteSettings['smtp_host'] ?? ''));
            $smtpPort = (int) ($siteSettings['smtp_port'] ?? '587');
            $smtpEnc = trim((string) ($siteSettings['smtp_encryption'] ?? 'tls'));
            $smtpUsername = trim((string) ($siteSettings['smtp_username'] ?? ''));
            $smtpPassword = (string) ($siteSettings['smtp_password'] ?? '');
            $smtpFromEmail = trim((string) ($siteSettings['smtp_from_email'] ?? ''));
            $smtpFromName = trim((string) ($siteSettings['smtp_from_name'] ?? ''));
            if ($smtpEnabled !== '1' || $smtpHost === '' || $smtpUsername === '' || trim($smtpPassword) === '') {
                $errors[] = '系统未启用找回密码邮件功能';
            } elseif (!in_array($smtpEnc, ['none', 'tls', 'ssl'], true) || $smtpPort < 1 || $smtpPort > 65535) {
                $errors[] = '系统邮件配置异常';
            }

            if (!$errors) {
                try {
                    $user = $authService->findUserByEmail($email);
                    if ($user && (int) ($user['id'] ?? 0) > 0) {
                        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                        $authService->createPasswordResetCode((int) $user['id'], $email, $code, 10);
                        $mailer = new SmtpMailer($smtpHost, $smtpPort, $smtpEnc, $smtpUsername, $smtpPassword);
                        $fromEmailFinal = $smtpFromEmail !== '' ? $smtpFromEmail : $smtpUsername;
                        $siteName = (string) ($siteSettings['site_name'] ?? '用户系统');
                        $subject = '重置密码验证码';
                        $content = '您正在找回密码，验证码为：<strong style="font-size: 20px; letter-spacing: 2px;">' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '</strong><br>验证码 10 分钟内有效。若非本人操作请忽略此邮件。';
                        $mailer->send(
                            $fromEmailFinal,
                            $smtpFromName !== '' ? $smtpFromName : $siteName,
                            $email,
                            '',
                            $subject,
                            $content
                        );
                    }
                    if ($isAjax) {
                        $jsonExit([
                            'success' => true,
                            'message' => '验证码已发送到邮箱，请查收',
                            'type' => 'success',
                        ]);
                    }
                    $redirectExit($routeUrl, '/login', null, '验证码已发送到邮箱，请查收');
                } catch (Throwable $throwable) {
                    $reportThrowable($throwable);
                    $errors[] = '验证码发送失败，请稍后重试';
                }
            }
        }
    } elseif ($action === 'reset_password') {
        $email = trim((string) ($_POST['email'] ?? ''));
        $code = trim((string) ($_POST['reset_code'] ?? ''));
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = '邮箱格式不正确';
        }
        if (!preg_match('/^\d{6}$/', $code)) {
            $errors[] = '验证码格式不正确';
        }
        if (mb_strlen($newPassword) < 6) {
            $errors[] = '新密码至少 6 位';
        }
        if ($newPassword !== $confirmPassword) {
            $errors[] = '两次输入的新密码不一致';
        }
        if (!$errors) {
            try {
                $resetOk = $authService->resetPasswordByEmailCode($email, $code, $newPassword);
                if (!$resetOk) {
                    $errors[] = '验证码错误或已过期';
                } else {
                    if ($isAjax) {
                        $jsonExit([
                            'success' => true,
                            'message' => '密码重置成功，请使用新密码登录',
                            'type' => 'success',
                        ]);
                    }
                    $redirectExit($routeUrl, '/login', null, '密码重置成功，请使用新密码登录');
                }
            } catch (Throwable $throwable) {
                $reportThrowable($throwable);
                $errors[] = '重置密码失败，请稍后重试';
            }
        }
    } else {
        $identity = trim((string) ($_POST['identity'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $rememberMe = isset($_POST['remember_me']) && $_POST['remember_me'] === '1';
        $formData['identity'] = $identity;
        $loginGeetestEnabled = (($siteSettings['geetest_v4_enabled'] ?? '0') === '1')
            && (($siteSettings['geetest_login_enabled'] ?? '0') === '1');
        $loginGeetestId = trim((string) ($siteSettings['geetest_id'] ?? ''));
        $loginGeetestKey = trim((string) ($siteSettings['geetest_key'] ?? ''));
        $loginTurnstileEnabled = (($siteSettings['turnstile_enabled'] ?? '0') === '1')
            && (($siteSettings['turnstile_login_enabled'] ?? '0') === '1');
        $loginTurnstileSecretKey = trim((string) ($siteSettings['turnstile_secret_key'] ?? ''));
        $loginAliyunCaptchaEnabled = (($siteSettings['aliyun_captcha_enabled'] ?? '0') === '1')
            && (($siteSettings['aliyun_captcha_login_enabled'] ?? '0') === '1');
        $loginAliyunCaptchaSceneId = trim((string) ($siteSettings['aliyun_captcha_scene_id'] ?? ''));
        $loginAliyunCaptchaAccessKeyId = trim((string) ($siteSettings['aliyun_captcha_access_key_id'] ?? ''));
        $loginAliyunCaptchaAccessKeySecret = trim((string) ($siteSettings['aliyun_captcha_access_key_secret'] ?? ''));

        if ($identity === '' || $password === '') {
            $errors[] = '登录信息不完整';
        } else {
            $loginRateStore = is_array($_SESSION['login_rate'] ?? null) ? $_SESSION['login_rate'] : [];
            $loginRateKey = sha1(strtolower($identity) . '|' . (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
            $loginRateData = $loginRateStore[$loginRateKey] ?? ['count' => 0, 'started_at' => time()];
            $rateWindow = 600;
            $rateMaxAttempts = 10;
            $nowTs = time();
            if (($nowTs - (int) ($loginRateData['started_at'] ?? 0)) > $rateWindow) {
                $loginRateData = ['count' => 0, 'started_at' => $nowTs];
            }
            if ((int) ($loginRateData['count'] ?? 0) >= $rateMaxAttempts) {
                $errors[] = '登录尝试过于频繁，请稍后再试';
            }
            if ($loginGeetestEnabled && $loginGeetestId !== '' && $loginGeetestKey !== '') {
                $lotNumber = (string) ($_POST['lot_number'] ?? '');
                $captchaOutput = (string) ($_POST['captcha_output'] ?? '');
                $passToken = (string) ($_POST['pass_token'] ?? '');
                $genTime = (string) ($_POST['gen_time'] ?? '');
                if ($lotNumber === '' || $captchaOutput === '' || $passToken === '' || $genTime === '') {
                    $errors[] = '请先完成验证码';
                } else {
                    try {
                        if (!$verifyGeetestV4($loginGeetestId, $loginGeetestKey, $lotNumber, $captchaOutput, $passToken, $genTime)) {
                            $errors[] = '验证码校验失败';
                        }
                    } catch (Throwable $throwable) {
                        $errors[] = '验证码校验失败';
                    }
                }
            } elseif ($loginTurnstileEnabled && $loginTurnstileSecretKey !== '') {
                $turnstileResponse = (string) ($_POST['login_turnstile_response'] ?? '');
                if ($turnstileResponse === '') {
                    $errors[] = '请先完成验证码';
                } else {
                    try {
                        $remoteIp = $_SERVER['REMOTE_ADDR'] ?? null;
                        if (!$verifyTurnstile($loginTurnstileSecretKey, $turnstileResponse, $remoteIp)) {
                            $errors[] = '验证码校验失败';
                        }
                    } catch (Throwable $throwable) {
                        $errors[] = '验证码校验失败';
                    }
                }
            } elseif ($loginAliyunCaptchaEnabled && $loginAliyunCaptchaSceneId !== '' && $loginAliyunCaptchaAccessKeyId !== '' && $loginAliyunCaptchaAccessKeySecret !== '') {
                $aliyunCaptchaVerifyParam = trim((string) ($_POST['login_aliyun_captcha_verify_param'] ?? ''));
                if ($aliyunCaptchaVerifyParam === '') {
                    $errors[] = '请先完成验证码';
                } else {
                    try {
                        if (!$verifyAliyunCaptcha($loginAliyunCaptchaAccessKeyId, $loginAliyunCaptchaAccessKeySecret, $loginAliyunCaptchaSceneId, $aliyunCaptchaVerifyParam)) {
                            $errors[] = '验证码校验失败';
                        }
                    } catch (Throwable $throwable) {
                        $errors[] = '验证码校验失败';
                    }
                }
            }
        }

        if (!$errors) {
            try {
                $user = $authService->login($identity, $password);
                if ($user) {
                    $maxLoginDevices = min(10, max(1, (int) ($siteSettings['max_login_devices'] ?? 3)));
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['session_version'] = $user['session_version'] ?? 0;
                    $authService->registerLoginSession((int) $user['id'], session_id(), $maxLoginDevices);
                    $loginRateStore = is_array($_SESSION['login_rate'] ?? null) ? $_SESSION['login_rate'] : [];
                    $loginRateKey = sha1(strtolower($identity) . '|' . (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
                    unset($loginRateStore[$loginRateKey]);
                    $_SESSION['login_rate'] = $loginRateStore;
                    $loginIp = trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
                    if ($loginIp !== '' && str_contains($loginIp, ',')) {
                        $loginIp = trim((string) explode(',', $loginIp)[0]);
                    }
                    if ($loginIp === '') {
                        $loginIp = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
                    }
                    try {
                        $authService->logUserAuthEvent((int) $user['id'], 'login', '登录成功', $loginIp);
                    } catch (Throwable $throwable) {
                    }

                    if ($rememberMe) {
                        $token = bin2hex(random_bytes(32));
                        $authService->createRememberToken($user['id'], $token, 30);
                        setcookie('remember_token', $token, [
                            'expires' => time() + (30 * 24 * 60 * 60),
                            'path' => '/',
                            'secure' => $isHttps,
                            'httponly' => true,
                            'samesite' => 'Strict',
                        ]);
                    }

                    if ($isAjax) {
                        $jsonExit([
                            'success' => true,
                            'message' => '',
                            'type' => 'success',
                            'redirect' => $routeUrl('/'),
                        ]);
                    }
                    $redirectExit($routeUrl, '/', null, '登录成功');
                }
                $loginRateStore = is_array($_SESSION['login_rate'] ?? null) ? $_SESSION['login_rate'] : [];
                $loginRateKey = sha1(strtolower($identity) . '|' . (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
                $currentRateData = $loginRateStore[$loginRateKey] ?? ['count' => 0, 'started_at' => time()];
                $currentRateData['count'] = (int) ($currentRateData['count'] ?? 0) + 1;
                $loginRateStore[$loginRateKey] = $currentRateData;
                $_SESSION['login_rate'] = $loginRateStore;
                $errors[] = '账号或密码错误';
            } catch (Throwable $throwable) {
                $reportThrowable($throwable);
                $message = trim((string) $throwable->getMessage());
                if ($throwable instanceof RuntimeException && $message !== '') {
                    $errors[] = $message;
                } else {
                    $errors[] = '登录失败，请稍后重试';
                }
            }
        }
    }

    if (!$isAjax && !empty($errors)) {
        $redirectExit($routeUrl, '/login', $errors);
    }
    if ($isAjax) {
        $jsonExit([
            'success' => false,
            'message' => implode('；', $errors),
            'type' => 'error',
        ]);
    }
}

if ($path === '/logout' || $path === '/auth/logout') {
    if ($method !== 'POST') {
        if ($isAjaxRequest()) {
            $jsonExit([
                'success' => false,
                'message' => '请使用安全退出方式',
                'type' => 'error',
            ], 405);
        }
        $_SESSION['flash_errors'] = ['请使用安全退出方式'];
        header('Location: ' . $routeUrl('/'));
        exit;
    }
    $clearCurrentAuthState($currentUser, $authService, true, true);
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    header('Location: ' . $routeUrl('/'));
    exit;
}

$allowedPaths = ['/', '/search', '/community', '/workbench', '/settings', '/create', '/login', '/register', '/logout', '/auth/login', '/auth/register', '/auth/logout', '/article/view', '/users', '/api/check-user-status', '/email-action', '/profile', '/panorama-link-view', '/panorama-viewer'];
if (!in_array($path, $allowedPaths, true)) {
    $path = '/';
}

if ($path === '/email-action') {
    $token = $_GET['token'] ?? '';
    $emailActionResult = ['success' => false, 'message' => ''];
    
    if (!$token || !$userService instanceof UserService) {
        $emailActionResult['message'] = '无效的链接或服务不可用';
    } else {
        $tokenData = $userService->consumeEmailActionToken($token);
        if (!$tokenData) {
            $emailActionResult['message'] = '链接无效或已过期，请前往管理后台操作';
        } else {
            $targetUserId = (int)$tokenData['user_id'];
            $action = $tokenData['action'];
            $targetUser = $authService->findUserById($targetUserId);
            
            if (!$targetUser) {
                $emailActionResult['message'] = '用户不存在';
            } elseif ((int)$targetUser['status'] !== 0) {
                $emailActionResult['message'] = '该用户已被处理过，无需重复操作';
            } else {
                if ($action === 'approve') {
                    $role = $tokenData['role'];
                    $groupId = 2; // Default to user group
                    if (str_starts_with($role, 'group_')) {
                        $groupId = (int) substr($role, 6);
                    } elseif ($role === 'admin') {
                        $groupId = 3;
                    } elseif ($role === 'user') {
                        $groupId = 2;
                    }
                    
                    $userService->updateUserStatus($targetUserId, 1, 0); // 0 means system action
                    $userService->updateUser($targetUserId, $targetUser['username'], $targetUser['email'], $groupId, '', 0);
                    
                    $assignedGroupName = '未知用户组';
                    $groupInfo = $userService->getGroupById($groupId);
                    if ($groupInfo) {
                        $assignedGroupName = $groupInfo['name'];
                    }
                    
                    $emailActionResult['success'] = true;
                    $emailActionResult['message'] = '操作成功：已审核通过并设为【' . $assignedGroupName . '】';
                    
                    // 发送通知邮件给用户
                    if (($siteSettings['smtp_enabled'] ?? '0') === '1' && ($siteSettings['smtp_review_result_enabled'] ?? '0') === '1') {
                        try {
                            $mailer = new SmtpMailer($siteSettings['smtp_host'], (int)$siteSettings['smtp_port'], $siteSettings['smtp_encryption'], $siteSettings['smtp_username'], $siteSettings['smtp_password']);
                            $subject = ($siteSettings['site_name'] ?? '网站') . ' - 注册审核结果';
                            $body = '<p>你好，' . htmlspecialchars($targetUser['username'], ENT_QUOTES, 'UTF-8') . '</p>';
                            $body .= '<p>你的注册申请已审核通过。你现在可以登录使用了。</p>';
                            $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
                            $body .= '<p><a href="' . $baseUrl . $routeUrl('/login') . '">前往登录</a></p>';
                            $mailer->send($siteSettings['smtp_from_email'] ?: $siteSettings['smtp_username'], $siteSettings['smtp_from_name'] ?: ($siteSettings['site_name'] ?? '系统通知'), $targetUser['email'], $targetUser['username'], $subject, $body);
                        } catch (\Throwable $e) {}
                    }
                } elseif ($action === 'reject') {
                    $userService->updateUserStatus($targetUserId, -2, 0);
                    $userService->addToBlacklist($targetUser['username'], $targetUser['email'], '注册审核被拒绝');
                    
                    $emailActionResult['success'] = true;
                    $emailActionResult['message'] = '操作成功：已拒绝并拉黑该用户';
                    
                    if (($siteSettings['smtp_enabled'] ?? '0') === '1' && ($siteSettings['smtp_review_result_enabled'] ?? '0') === '1') {
                        try {
                            $mailer = new SmtpMailer($siteSettings['smtp_host'], (int)$siteSettings['smtp_port'], $siteSettings['smtp_encryption'], $siteSettings['smtp_username'], $siteSettings['smtp_password']);
                            $subject = ($siteSettings['site_name'] ?? '网站') . ' - 注册审核结果';
                            $body = '<p>你好，' . htmlspecialchars($targetUser['username'], ENT_QUOTES, 'UTF-8') . '</p>';
                            $body .= '<p>很抱歉，你的注册申请未通过审核。如有疑问请联系管理员。</p>';
                            $mailer->send($siteSettings['smtp_from_email'] ?: $siteSettings['smtp_username'], $siteSettings['smtp_from_name'] ?: ($siteSettings['site_name'] ?? '系统通知'), $targetUser['email'], $targetUser['username'], $subject, $body);
                        } catch (\Throwable $e) {}
                    }
                } else {
                    $emailActionResult['message'] = '未知的操作类型';
                }
            }
        }
    }
}

if ($path === '/api/check-user-status') {
    header('Content-Type: application/json; charset=utf-8');
    
    if (isset($_SESSION['user_deleted_recently']) && $_SESSION['user_deleted_recently']) {
        unset($_SESSION['user_deleted_recently']);
        echo json_encode(['status' => 'deleted', 'message' => '您的账号已被删除']);
        exit;
    }
    
    if (!$currentUser) {
        echo json_encode(['status' => 'not_logged_in']);
        exit;
    }
    
    if ($authService instanceof AuthService) {
        $user = $authService->findUserById((int) $currentUser['id']);
        if (!$user) {
            echo json_encode(['status' => 'deleted', 'message' => '您的账号已被删除']);
            exit;
        }
        
        if ((int)$user['status'] === -1) {
            echo json_encode(['status' => 'inactive', 'message' => '您的账号已被禁用']);
            exit;
        }
        
        if ((int)$user['status'] === -2) {
            echo json_encode(['status' => 'banned', 'message' => '您的账号已被拉黑']);
            exit;
        }

        // 检查用户组是否被禁用
        $pdo = $database->pdo();
        $groupStmt = $pdo->prepare('SELECT disabled FROM user_groups WHERE id = :id LIMIT 1');
        $groupStmt->execute(['id' => $user['group_id']]);
        $group = $groupStmt->fetch();
        if ($group && (int)$group['disabled'] === 1) {
            echo json_encode(['status' => 'group_disabled', 'message' => '您所属的用户组已被禁用，已被强制下线']);
            exit;
        }

        if (!($user['permissions']['all'] ?? false) && !($user['permissions']['login'] ?? false)) {
            echo json_encode(['status' => 'no_permission', 'message' => '您的账户没有登录权限']);
            exit;
        }

        // 检查 session_version
        $currentSessionVersion = $_SESSION['session_version'] ?? 0;
        if ((int)$user['session_version'] !== (int)$currentSessionVersion) {
            echo json_encode(['status' => 'force_logout', 'message' => '管理员修改了您的信息，请重新登录']);
            exit;
        }

        if (!$authService->isLoginSessionValid((int) $user['id'], session_id())) {
            echo json_encode(['status' => 'force_logout', 'message' => '登录设备数量已超出限制，您已被自动下线']);
            exit;
        }
    }
    
    echo json_encode(['status' => 'ok']);
    exit;
}

if ($currentUser && ($path === '/login' || $path === '/register')) {
    header('Location: ' . $routeUrl('/'));
    exit;
}

// 检查是否被封禁/无登录权限
if ($currentUser && !($currentUser['permissions']['all'] ?? false) && !($currentUser['permissions']['login'] ?? false)) {
    $redirectAfterForcedLogout('login_permission');
}

if ($path === '/register' && ($siteSettings['registration_enabled'] ?? '1') !== '1') {
    $_SESSION['flash_errors'] = ['当前未开启注册功能'];
    header('Location: ' . $routeUrl('/login'));
    exit;
}

$isWorkbenchPage = $path === '/workbench';
$isCommunityPage = $path === '/community';
$isPanoramaViewerPage = $path === '/panorama-viewer';
$isSettingsPage = $path === '/settings';
$isUsersPage = $path === '/users';
$isArticleViewPage = $path === '/article/view';
$isProfilePage = $path === '/profile';
$workbenchTab = trim((string) ($_GET['wb'] ?? 'panorama'));
$workbenchAction = trim((string) ($_GET['action'] ?? ''));
$isWorkbenchPanoramaProjectView = $isWorkbenchPage && $workbenchTab === 'panorama-view';
$isWorkbenchInternalPreview = $isWorkbenchPanoramaProjectView && (string) ($_GET['internal_preview'] ?? '') === '1';
$isPublicPanoramaProjectView = $isWorkbenchPanoramaProjectView && !$isWorkbenchInternalPreview;
$isPublicPanoramaProjectSceneView = $isWorkbenchPage
    && $workbenchTab === 'pano-image'
    && $workbenchAction === 'viewer'
    && (int) ($_GET['project_id'] ?? 0) > 0
    && !$currentUser;

// 检查登录状态
if ((($isWorkbenchPage && !$isPublicPanoramaProjectView && !$isPublicPanoramaProjectSceneView) || $isPanoramaViewerPage || $isSettingsPage || $isUsersPage || $isProfilePage) && !$currentUser) {
    header('Location: ' . $routeUrl('/login'));
    exit;
}

// 检查工作台权限 - 没有 create 权限的用户不能访问工作台
if ($isWorkbenchPage && !$isPublicPanoramaProjectView && !$isPublicPanoramaProjectSceneView && $currentUser) {
    $hasWorkbenchPermission = ($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['create'] ?? false);
    if (!$hasWorkbenchPermission) {
        $_SESSION['flash_errors'] = ['您没有访问工作台的权限'];
        header('Location: ' . $routeUrl('/profile'));
        exit;
    }

    // 检查细分素材权限
    $mediaPermMap = [
        'pano-image' => 'create_image',
        'image' => 'create_image',
        'video' => 'create_video',
        'audio' => 'create_audio',
        'article' => 'create_article',
    ];
    if (isset($mediaPermMap[$workbenchTab])) {
        $requiredPerm = $mediaPermMap[$workbenchTab];
        $hasMediaPerm = ($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions'][$requiredPerm] ?? false);
        if (!$hasMediaPerm) {
            $_SESSION['flash_errors'] = ['您没有访问该素材管理页面的权限'];
            header('Location: ' . $routeUrl('/workbench'));
            exit;
        }
    }
}

if (!$currentUser && ($siteSettings['guest_can_browse'] ?? '1') !== '1' && ($path === '/' || $path === '/search' || $path === '/community')) {
    $_SESSION['flash_errors'] = ['请先登录后浏览'];
    header('Location: ' . $routeUrl('/login'));
    exit;
}

if ($currentUser && $path === '/create') {
    if (!(($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['create'] ?? false))) {
        $_SESSION['flash_errors'] = ['您没有创作内容的权限'];
        header('Location: ' . $routeUrl('/workbench'));
        exit;
    }
}

// 处理个人中心页面 (/profile) 的 POST 请求
if ($authService instanceof AuthService && $path === '/profile' && $method === 'POST' && $currentUser) {
    $isAjax = $isAjaxRequest();
    $action = trim((string) ($_POST['action'] ?? ''));

    if ($action === 'redeem_code') {
        $errors = [];
        $successMessage = '';
        $code = trim((string) ($_POST['code'] ?? ''));
        $forceExtend = isset($_POST['force_extend']) && (string)$_POST['force_extend'] === '1';
        $forceStackConfirm = isset($_POST['force_stack_confirm']) && (string)$_POST['force_stack_confirm'] === '1';
        try {
            if ($code === '') {
                throw new \RuntimeException('兑换码不能为空');
            }
            $userService->redeemCode($code, (int)$currentUser['id'], $forceExtend, $forceStackConfirm);
            $successMessage = '兑换成功';
        } catch (\Throwable $e) {
            if ($e->getMessage() === '__SAME_GROUP_CONFIRM_REQUIRED__') {
                if ($isAjax) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'success' => false,
                        'need_confirm' => true,
                        'type' => 'warning',
                        'message' => '您当前已经是该用户组，是否继续使用以延长当前用户组的权限时长？'
                    ]);
                    exit;
                }
                $errors[] = '您当前已经是该用户组，是否继续使用以延长当前用户组的权限时长？';
            } elseif (str_starts_with($e->getMessage(), '__STACK_CONFIRM_REQUIRED__')) {
                $rawPayload = substr($e->getMessage(), strlen('__STACK_CONFIRM_REQUIRED__'));
                $payload = json_decode($rawPayload, true);
                if ($isAjax) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'success' => false,
                        'need_stack_confirm' => true,
                        'type' => 'info',
                        'target_group_name' => $payload['target_group_name'] ?? '未知',
                        'effective_at' => $payload['effective_at'] ?? '',
                        'expires_at' => $payload['expires_at'] ?? '',
                        'message' => '当前已有生效阶段，确认后将按阶段叠加。'
                    ]);
                    exit;
                }
                $errors[] = '当前已有生效阶段，确认后将按阶段叠加。';
            } else {
                if ($e instanceof \RuntimeException && trim((string) $e->getMessage()) !== '') {
                    $errors[] = (string) $e->getMessage();
                } else {
                    $reportThrowable($e);
                    $errors[] = '兑换失败，请稍后重试';
                }
            }
        }
        
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            if ($errors) {
                echo json_encode(['success' => false, 'message' => implode('；', $errors), 'type' => 'error']);
            } else {
                echo json_encode(['success' => true, 'message' => $successMessage, 'type' => 'success']);
            }
            exit;
        }
        if ($errors) {
            $_SESSION['flash_errors'] = $errors;
        } else {
            $_SESSION['flash_success'] = $successMessage;
        }
        header('Location: ' . $routeUrl('/profile', ['tab' => 'membership']));
        exit;
    }

    $allowProfileUsernameEdit = (($siteSettings['profile_username_editable'] ?? '1') === '1');
    $allowProfileEmailEdit = (($siteSettings['profile_email_editable'] ?? '1') === '1');
    $usernameInput = trim((string) ($_POST['username'] ?? ''));
    $emailInput = trim((string) ($_POST['email'] ?? ''));
    $username = $allowProfileUsernameEdit ? $usernameInput : (string) ($currentUser['username'] ?? '');
    $email = $allowProfileEmailEdit ? $emailInput : (string) ($currentUser['email'] ?? '');
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    $removeAvatar = isset($_POST['remove_avatar']) && $_POST['remove_avatar'] === '1';
    $profileChanged = $username !== ($currentUser['username'] ?? '') || $email !== ($currentUser['email'] ?? '');
    $avatarChanged = false;
    $deleteAvatarFile = static function (string $avatar): void {
        $raw = trim($avatar);
        if ($raw === '' || preg_match('#^[a-z][a-z0-9+\-.]*://#i', $raw)) {
            return;
        }
        $relative = ltrim(str_replace('\\', '/', $raw), '/');
        if (!str_starts_with($relative, 'uploads/avatars/') || str_contains($relative, '../')) {
            return;
        }
        $absolute = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    };

    if ($allowProfileUsernameEdit && $username === '') {
        $errors[] = '用户名不能为空';
    }
    if ($allowProfileEmailEdit && $email === '') {
        $errors[] = '邮箱不能为空';
    } elseif ($allowProfileEmailEdit && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = '邮箱格式不正确';
    }

    // 处理头像上传
    $avatarPath = null;
    if (!$errors && !empty($_FILES['avatar']['name']) && !$removeAvatar) {
        $avatarMaxSize = (int) ($siteSettings['avatar_max_size'] ?? 2) * 1024 * 1024; // MB to bytes
        $avatarMaxPixel = (int) ($siteSettings['avatar_max_size_pixel'] ?? 200);

        if ($_FILES['avatar']['size'] > $avatarMaxSize) {
            $errors[] = '头像文件大小超过限制';
        } else {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $fileType = (string) (@mime_content_type($_FILES['avatar']['tmp_name']) ?: '');
            if (!in_array($fileType, $allowedTypes, true)) {
                $errors[] = '头像格式不支持';
            } else {
                $uploadDir = __DIR__ . '/uploads/avatars';
                if (!file_exists($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }

                $extension = match ($fileType) {
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/gif' => 'gif',
                    'image/webp' => 'webp',
                    default => 'jpg',
                };
                $filename = 'avatar_' . $currentUser['id'] . '_' . time() . '.' . $extension;
                $targetPath = $uploadDir . '/' . $filename;
                $processed = false;
                $quality = max(1, min(100, (int) ($siteSettings['image_quality'] ?? 85)));
                if (function_exists('getimagesize') && function_exists('imagecreatetruecolor') && function_exists('imagecopyresampled')) {
                    $imageInfo = @getimagesize($_FILES['avatar']['tmp_name']);
                    $width = is_array($imageInfo) ? (int) ($imageInfo[0] ?? 0) : 0;
                    $height = is_array($imageInfo) ? (int) ($imageInfo[1] ?? 0) : 0;
                    if ($width > 0 && $height > 0) {
                        $sourceImage = null;
                        if ($fileType === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
                            $sourceImage = @imagecreatefromjpeg($_FILES['avatar']['tmp_name']);
                        } elseif ($fileType === 'image/png' && function_exists('imagecreatefrompng')) {
                            $sourceImage = @imagecreatefrompng($_FILES['avatar']['tmp_name']);
                        } elseif ($fileType === 'image/gif' && function_exists('imagecreatefromgif')) {
                            $sourceImage = @imagecreatefromgif($_FILES['avatar']['tmp_name']);
                        } elseif ($fileType === 'image/webp' && function_exists('imagecreatefromwebp')) {
                            $sourceImage = @imagecreatefromwebp($_FILES['avatar']['tmp_name']);
                        }
                        if ($sourceImage) {
                            $targetSize = max(1, $avatarMaxPixel);
                            $resizedImage = imagecreatetruecolor($targetSize, $targetSize);
                            if (in_array($fileType, ['image/png', 'image/gif', 'image/webp'], true)) {
                                imagealphablending($resizedImage, false);
                                imagesavealpha($resizedImage, true);
                                $transparent = imagecolorallocatealpha($resizedImage, 0, 0, 0, 127);
                                imagefilledrectangle($resizedImage, 0, 0, $targetSize, $targetSize, $transparent);
                            }
                            imagecopyresampled($resizedImage, $sourceImage, 0, 0, 0, 0, $targetSize, $targetSize, $width, $height);
                            if ($fileType === 'image/jpeg' && function_exists('imagejpeg')) {
                                $processed = (bool) @imagejpeg($resizedImage, $targetPath, $quality);
                            } elseif ($fileType === 'image/png' && function_exists('imagepng')) {
                                $processed = (bool) @imagepng($resizedImage, $targetPath, 9 - (int) round($quality / 100 * 9));
                            } elseif ($fileType === 'image/gif' && function_exists('imagegif')) {
                                $processed = (bool) @imagegif($resizedImage, $targetPath);
                            } elseif ($fileType === 'image/webp' && function_exists('imagewebp')) {
                                $processed = (bool) @imagewebp($resizedImage, $targetPath, $quality);
                            }
                            imagedestroy($sourceImage);
                            imagedestroy($resizedImage);
                        }
                    }
                }
                if (!$processed) {
                    if (!@move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
                        $errors[] = '头像上传失败';
                    }
                }

                if (file_exists($targetPath)) {
                    $deleteAvatarFile((string) ($currentUser['avatar'] ?? ''));
                    $avatarPath = 'uploads/avatars/' . $filename;
                    $avatarChanged = true;
                }
            }
        }
    }

    // 处理删除头像
    if (!$errors && $removeAvatar) {
        $deleteAvatarFile((string) ($currentUser['avatar'] ?? ''));
        $avatarPath = '';
        $avatarChanged = true;
    }

    $hasPasswordChange = $currentPassword !== '' || $newPassword !== '' || $confirmPassword !== '';
    if ($hasPasswordChange) {
        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $errors[] = '修改密码需要填写完整';
        } elseif (mb_strlen($newPassword) < 6) {
            $errors[] = '新密码至少 6 位';
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = '两次密码输入不一致';
        } elseif (!$authService->verifyPassword((int) $currentUser['id'], $currentPassword)) {
            $errors[] = '当前密码不正确';
        }
    }

    if (!$errors && ($profileChanged || $hasPasswordChange || $avatarChanged)) {
        try {
            if ($profileChanged) {
                $authService->updateProfile((int) $currentUser['id'], $username, $email);
            }
            if ($hasPasswordChange) {
                $authService->updatePassword((int) $currentUser['id'], $newPassword);
            }
            if ($avatarChanged) {
                $authService->updateAvatar((int) $currentUser['id'], $avatarPath);
            }
            $currentUser = $authService->findUserById((int) $currentUser['id']);
            $successMessage = '保存成功';
            $modalUser = $currentUser;
        } catch (Throwable $throwable) {
            $msg = $throwable->getMessage();
            if (str_contains($msg, '已被使用')) {
                $errors[] = $msg;
            } else {
                $errors[] = '保存失败：' . $msg;
            }
        }
    }

    if (!$isAjax) {
        if (!empty($errors)) {
            $_SESSION['flash_errors'] = $errors;
        } elseif ($successMessage) {
            $_SESSION['flash_success'] = $successMessage;
        }
        header('Location: ' . $routeUrl('/profile'));
        exit;
    }

    if ($isAjax) {
        $hasChanges = $profileChanged || $hasPasswordChange || $avatarChanged;
        $response = [
            'success' => empty($errors) && $hasChanges,
            'message' => empty($errors) ? ($hasChanges ? $successMessage : '未修改任何信息') : implode('；', $errors),
            'type' => empty($errors) ? ($hasChanges ? 'success' : 'info') : 'error',
        ];
        if ($modalUser) {
            $response['user'] = [
                'username' => $modalUser['username'],
                'email' => $modalUser['email'],
                'avatar' => $modalUser['avatar'] ?? '',
                'created_at' => $modalUser['created_at'] ?? null,
            ];
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response);
        exit;
    }
}

if ($authService instanceof AuthService && $path === '/workbench' && $method === 'POST' && $currentUser) {
    $workbenchTab = trim((string) ($_GET['wb'] ?? 'panorama'));
    if ($workbenchTab === 'profile') {
        $isAjax = $isAjaxRequest();
        $allowProfileUsernameEdit = (($siteSettings['profile_username_editable'] ?? '1') === '1');
        $allowProfileEmailEdit = (($siteSettings['profile_email_editable'] ?? '1') === '1');
        $usernameInput = trim((string) ($_POST['username'] ?? ''));
        $emailInput = trim((string) ($_POST['email'] ?? ''));
        $username = $allowProfileUsernameEdit ? $usernameInput : (string) ($currentUser['username'] ?? '');
        $email = $allowProfileEmailEdit ? $emailInput : (string) ($currentUser['email'] ?? '');
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        $removeAvatar = isset($_POST['remove_avatar']) && $_POST['remove_avatar'] === '1';
        $profileChanged = $username !== ($currentUser['username'] ?? '') || $email !== ($currentUser['email'] ?? '');
        $avatarChanged = false;
        $deleteAvatarFile = static function (string $avatar): void {
            $raw = trim($avatar);
            if ($raw === '' || preg_match('#^[a-z][a-z0-9+\-.]*://#i', $raw)) {
                return;
            }
            $relative = ltrim(str_replace('\\', '/', $raw), '/');
            if (!str_starts_with($relative, 'uploads/avatars/') || str_contains($relative, '../')) {
                return;
            }
            $absolute = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (is_file($absolute)) {
                @unlink($absolute);
            }
        };

        if ($allowProfileUsernameEdit && $username === '') {
            $errors[] = '用户名不能为空';
        }
        if ($allowProfileEmailEdit && $email === '') {
            $errors[] = '邮箱不能为空';
        } elseif ($allowProfileEmailEdit && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = '邮箱格式不正确';
        }

        // 处理头像上传
        $avatarPath = null;
        if (!$errors && !empty($_FILES['avatar']['name']) && !$removeAvatar) {
            $avatarMaxSize = (int) ($siteSettings['avatar_max_size'] ?? 2) * 1024 * 1024; // MB to bytes
            $avatarMaxPixel = (int) ($siteSettings['avatar_max_size_pixel'] ?? 200);
            
            if ($_FILES['avatar']['size'] > $avatarMaxSize) {
                $errors[] = '头像文件大小超过限制';
            } else {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $fileType = (string) (@mime_content_type($_FILES['avatar']['tmp_name']) ?: '');
                if (!in_array($fileType, $allowedTypes, true)) {
                    $errors[] = '头像格式不支持';
                } else {
                    $uploadDir = __DIR__ . '/uploads/avatars';
                    if (!file_exists($uploadDir)) {
                        @mkdir($uploadDir, 0755, true);
                    }
                    
                    $extension = match ($fileType) {
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/gif' => 'gif',
                        'image/webp' => 'webp',
                        default => 'jpg',
                    };
                    $filename = 'avatar_' . $currentUser['id'] . '_' . time() . '.' . $extension;
                    $targetPath = $uploadDir . '/' . $filename;
                    $processed = false;
                    $quality = max(1, min(100, (int) ($siteSettings['image_quality'] ?? 85)));
                    if (function_exists('getimagesize') && function_exists('imagecreatetruecolor') && function_exists('imagecopyresampled')) {
                        $imageInfo = @getimagesize($_FILES['avatar']['tmp_name']);
                        $width = is_array($imageInfo) ? (int) ($imageInfo[0] ?? 0) : 0;
                        $height = is_array($imageInfo) ? (int) ($imageInfo[1] ?? 0) : 0;
                        if ($width > 0 && $height > 0) {
                            $sourceImage = null;
                            if ($fileType === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
                                $sourceImage = @imagecreatefromjpeg($_FILES['avatar']['tmp_name']);
                            } elseif ($fileType === 'image/png' && function_exists('imagecreatefrompng')) {
                                $sourceImage = @imagecreatefrompng($_FILES['avatar']['tmp_name']);
                            } elseif ($fileType === 'image/gif' && function_exists('imagecreatefromgif')) {
                                $sourceImage = @imagecreatefromgif($_FILES['avatar']['tmp_name']);
                            } elseif ($fileType === 'image/webp' && function_exists('imagecreatefromwebp')) {
                                $sourceImage = @imagecreatefromwebp($_FILES['avatar']['tmp_name']);
                            }
                            if ($sourceImage) {
                                $targetSize = max(1, $avatarMaxPixel);
                                $resizedImage = imagecreatetruecolor($targetSize, $targetSize);
                                if (in_array($fileType, ['image/png', 'image/gif', 'image/webp'], true)) {
                                    imagealphablending($resizedImage, false);
                                    imagesavealpha($resizedImage, true);
                                    $transparent = imagecolorallocatealpha($resizedImage, 0, 0, 0, 127);
                                    imagefilledrectangle($resizedImage, 0, 0, $targetSize, $targetSize, $transparent);
                                }
                                imagecopyresampled($resizedImage, $sourceImage, 0, 0, 0, 0, $targetSize, $targetSize, $width, $height);
                                if ($fileType === 'image/jpeg' && function_exists('imagejpeg')) {
                                    $processed = (bool) @imagejpeg($resizedImage, $targetPath, $quality);
                                } elseif ($fileType === 'image/png' && function_exists('imagepng')) {
                                    $processed = (bool) @imagepng($resizedImage, $targetPath, 9 - (int) round($quality / 100 * 9));
                                } elseif ($fileType === 'image/gif' && function_exists('imagegif')) {
                                    $processed = (bool) @imagegif($resizedImage, $targetPath);
                                } elseif ($fileType === 'image/webp' && function_exists('imagewebp')) {
                                    $processed = (bool) @imagewebp($resizedImage, $targetPath, $quality);
                                }
                                imagedestroy($sourceImage);
                                imagedestroy($resizedImage);
                            }
                        }
                    }
                    if (!$processed) {
                        if (!@move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
                            $errors[] = '头像上传失败';
                        }
                    }
                    
                    if (file_exists($targetPath)) {
                        $deleteAvatarFile((string) ($currentUser['avatar'] ?? ''));
                        $avatarPath = 'uploads/avatars/' . $filename;
                        $avatarChanged = true;
                    }
                }
            }
        }
        
        // 处理删除头像
        if (!$errors && $removeAvatar) {
            $deleteAvatarFile((string) ($currentUser['avatar'] ?? ''));
            $avatarPath = '';
            $avatarChanged = true;
        }

        $hasPasswordChange = $currentPassword !== '' || $newPassword !== '' || $confirmPassword !== '';
        if ($hasPasswordChange) {
            if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
                $errors[] = '修改密码需要填写完整';
            } elseif (mb_strlen($newPassword) < 6) {
                $errors[] = '新密码至少 6 位';
            } elseif ($newPassword !== $confirmPassword) {
                $errors[] = '两次密码输入不一致';
            } elseif (!$authService->verifyPassword((int) $currentUser['id'], $currentPassword)) {
                $errors[] = '当前密码不正确';
            }
        }

        if (!$errors && ($profileChanged || $hasPasswordChange || $avatarChanged)) {
            try {
                if ($profileChanged) {
                    $authService->updateProfile((int) $currentUser['id'], $username, $email);
                }
                if ($hasPasswordChange) {
                    $authService->updatePassword((int) $currentUser['id'], $newPassword);
                }
                if ($avatarChanged) {
                    $authService->updateAvatar((int) $currentUser['id'], $avatarPath);
                }
                $currentUser = $authService->findUserById((int) $currentUser['id']);
                $successMessage = '保存成功';
                $modalUser = $currentUser;
            } catch (Throwable $throwable) {
                $msg = $throwable->getMessage();
                if (str_contains($msg, '已被使用')) {
                    $errors[] = $msg;
                } else {
                    $reportThrowable($throwable);
                    $errors[] = '保存失败，请稍后重试';
                }
            }
        }
        if (!$isAjax) {
            if (!empty($errors)) {
                $_SESSION['flash_errors'] = $errors;
            } elseif ($successMessage) {
                $_SESSION['flash_success'] = $successMessage;
            }
            header('Location: ' . $routeUrl('/profile'));
            exit;
        }

        if ($isAjax) {
            $hasChanges = $profileChanged || $hasPasswordChange || $avatarChanged;
            $response = [
                'success' => empty($errors) && $hasChanges,
                'message' => empty($errors) ? ($hasChanges ? $successMessage : '未修改任何信息') : implode('；', $errors),
                'type' => empty($errors) ? ($hasChanges ? 'success' : 'info') : 'error',
            ];
            if ($modalUser) {
                $response['user'] = [
                    'username' => $modalUser['username'],
                    'email' => $modalUser['email'],
                    'avatar' => $modalUser['avatar'] ?? '',
                    'created_at' => $modalUser['created_at'] ?? null,
                ];
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($response);
            exit;
        }
    }
    if ($contentService instanceof WorkbenchContentService && in_array($workbenchTab, ['panorama', 'pano-image', 'image', 'video', 'audio', 'article', 'recycle'], true)) {
        if (!(($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['create'] ?? false))) {
            $isAjaxAction = $isAjaxRequest();
            if ($isAjaxAction) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => '无创作权限', 'type' => 'error']);
                exit;
            }
            $_SESSION['flash_errors'] = ['您没有创作内容的权限'];
            header('Location: ' . $routeUrl('/workbench'));
            exit;
        }
        $contentService->ensureTables();
        $isAjaxAction = $isAjaxRequest();
        $redirectUrl = $routeUrl('/workbench', ['wb' => $workbenchTab]);
        $folderContext = trim((string) ($_POST['current_folder'] ?? ''));
        $searchContext = trim((string) ($_POST['current_search'] ?? ''));
        $sortContext = trim((string) ($_POST['current_sort'] ?? 'updated_desc'));
        $viewContext = trim((string) ($_POST['current_view'] ?? 'list'));
        if ($folderContext !== '') {
            $redirectUrl .= '&folder=' . rawurlencode($folderContext);
        }
        if ($searchContext !== '') {
            $redirectUrl .= '&search=' . rawurlencode($searchContext);
        }
        if ($sortContext !== '') {
            $redirectUrl .= '&sort=' . rawurlencode($sortContext);
        }
        if ($viewContext !== '') {
            $redirectUrl .= '&view=' . rawurlencode($viewContext);
        }

        try {
            $action = trim((string) ($_POST['action'] ?? ''));
            $folderId = isset($_POST['folder_id']) && $_POST['folder_id'] !== '' ? (int) $_POST['folder_id'] : null;

            if ($workbenchTab === 'recycle') {
                if ($action === 'empty_recycle_bin') {
                    $type = trim((string) ($_POST['type'] ?? ''));
                    if ($type !== 'panorama') {
                        if ($isAjaxAction) {
                            header('Content-Type: application/json; charset=utf-8');
                            echo json_encode(['success' => false, 'message' => '回收站类型不支持'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                            exit;
                        }
                        $_SESSION['flash_error'] = '回收站类型不支持';
                        header('Location: ' . $redirectUrl);
                        exit;
                    }
                    $contentService->emptyRecycleBin((int) $currentUser['id'], 'panorama');
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => '已清空回收站']);
                        exit;
                    }
                    $_SESSION['flash_success'] = '已清空回收站';
                } elseif ($action === 'batch_delete') {
                    $type = trim((string) ($_POST['type'] ?? ''));
                    if ($type !== 'panorama') {
                        if ($isAjaxAction) {
                            header('Content-Type: application/json; charset=utf-8');
                            echo json_encode(['success' => false, 'message' => '回收站类型不支持'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                            exit;
                        }
                        $_SESSION['flash_error'] = '回收站类型不支持';
                        header('Location: ' . $redirectUrl);
                        exit;
                    }
                    $ids = array_values(array_filter(array_map('intval', (array) ($_POST['selected_ids'] ?? []))));
                    $folderIds = array_values(array_filter(array_map('intval', (array) ($_POST['selected_folder_ids'] ?? []))));
                    $contentService->deleteFiles((int) $currentUser['id'], $ids);
                    if ($folderIds) {
                        $contentService->deleteFolders((int) $currentUser['id'], 'panorama', $folderIds);
                    }
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => '删除成功']);
                        exit;
                    }
                    $_SESSION['flash_success'] = '删除成功';
                } elseif ($action === 'restore_items') {
                    $type = trim((string) ($_POST['type'] ?? ''));
                    if ($type !== 'panorama') {
                        if ($isAjaxAction) {
                            header('Content-Type: application/json; charset=utf-8');
                            echo json_encode(['success' => false, 'message' => '回收站类型不支持'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                            exit;
                        }
                        $_SESSION['flash_error'] = '回收站类型不支持';
                        header('Location: ' . $redirectUrl);
                        exit;
                    }
                    $ids = array_values(array_filter(array_map('intval', (array) ($_POST['selected_ids'] ?? []))));
                    $folderIds = array_values(array_filter(array_map('intval', (array) ($_POST['selected_folder_ids'] ?? []))));
                    if ($folderIds) {
                        $contentService->restoreFoldersFromRecycleBin((int) $currentUser['id'], 'panorama', $folderIds);
                    }
                    if ($ids) {
                        $contentService->restoreFilesFromRecycleBin((int) $currentUser['id'], 'panorama', $ids);
                    }
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => '已还原']);
                        exit;
                    }
                    $_SESSION['flash_success'] = '已还原';
                }
            } elseif ($workbenchTab === 'panorama') {
                if ($action === 'create_folder') {
                    $contentService->createFolder((int) $currentUser['id'], 'panorama', (string) ($_POST['folder_name'] ?? ''), $folderId);
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => '文件夹创建成功']);
                        exit;
                    }
                    $_SESSION['flash_success'] = '文件夹创建成功';
                } elseif ($action === 'rename_folder') {
                    $contentService->renameFolder((int) $currentUser['id'], 'panorama', (int) ($_POST['folder_id'] ?? 0), (string) ($_POST['new_name'] ?? ''));
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => '重命名成功']);
                        exit;
                    }
                    $_SESSION['flash_success'] = '重命名成功';
                } elseif ($action === 'rename_file') {
                    $contentService->renameFile((int) $currentUser['id'], (int) ($_POST['file_id'] ?? 0), (string) ($_POST['new_name'] ?? ''));
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => '重命名成功']);
                        exit;
                    }
                    $_SESSION['flash_success'] = '重命名成功';
                } elseif ($action === 'save_project') {
                    $result = $contentService->savePanoramaProject((int) $currentUser['id'], [
                        'project_id' => isset($_POST['project_id']) ? (int) $_POST['project_id'] : 0,
                        'project_name' => (string) ($_POST['project_name'] ?? ''),
                        'project_desc' => (string) ($_POST['project_desc'] ?? ''),
                        'category_id' => (string) ($_POST['category_id'] ?? ''),
                        'category_name' => (string) ($_POST['category_name'] ?? ''),
                        'active_scene_id' => (string) ($_POST['active_scene_id'] ?? ''),
                        'editor_state' => (string) ($_POST['folder_state'] ?? ''),
                        'cover_thumb' => (string) ($_POST['cover_thumb'] ?? ''),
                        'community_visible' => (string) ($_POST['community_visible'] ?? '1')
                    ]);
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode([
                            'success' => true,
                            'message' => '项目已保存',
                            'data' => $result
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        exit;
                    }
                    $_SESSION['flash_success'] = '项目已保存';
                } elseif ($action === 'save_scene_cover') {
                    $result = $contentService->savePanoramaProjectSceneCover(
                        (int) $currentUser['id'],
                        (int) ($_POST['project_id'] ?? 0),
                        (string) ($_POST['scene_id'] ?? ''),
                        (string) ($_POST['scene_folder_id'] ?? ''),
                        (string) ($_POST['image_data_url'] ?? '')
                    );
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode([
                            'success' => true,
                            'message' => '场景封面已更新',
                            'data' => $result
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        exit;
                    }
                } elseif ($action === 'get_project_share') {
                    $result = $contentService->getPanoramaProjectShareSettings(
                        (int) $currentUser['id'],
                        (int) ($_POST['project_id'] ?? 0)
                    );
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        if (!$result) {
                            http_response_code(404);
                            echo json_encode(['success' => false, 'message' => '项目不存在或无权限']);
                        } else {
                            echo json_encode(['success' => true, 'data' => $result], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        }
                        exit;
                    }
                } elseif ($action === 'save_project_share') {
                    $result = $contentService->updatePanoramaProjectShareSettings(
                        (int) $currentUser['id'],
                        (int) ($_POST['project_id'] ?? 0),
                        (string) ($_POST['share_access_mode'] ?? 'allow'),
                        (string) ($_POST['share_password'] ?? '')
                    );
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => '分享设置已保存', 'data' => $result], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        exit;
                    }
                } elseif ($action === 'set_project_community_visibility') {
                    $projectId = (int) ($_POST['project_id'] ?? 0);
                    $visible = (string) ($_POST['community_visible'] ?? '1');
                    $visibleFlag = !in_array($visible, ['0', 'false', 'off', 'no'], true);
                    $result = $contentService->setPanoramaProjectCommunityVisible((int) $currentUser['id'], $projectId, $visibleFlag);
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => $visibleFlag ? '已开启社区展示' : '已关闭社区展示', 'data' => $result], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        exit;
                    }
                } elseif ($action === 'move_to_recycle_bin') {
                    $ids = array_values(array_filter(array_map('intval', (array) ($_POST['selected_ids'] ?? []))));
                    $folderIds = array_values(array_filter(array_map('intval', (array) ($_POST['selected_folder_ids'] ?? []))));
                    $contentService->moveFilesToRecycleBin((int) $currentUser['id'], 'panorama', $ids);
                    if ($folderIds) {
                        $contentService->moveFoldersToRecycleBin((int) $currentUser['id'], 'panorama', $folderIds);
                    }
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => '已移至回收站'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        exit;
                    }
                    $_SESSION['flash_success'] = '已移至回收站';
                } elseif ($action === 'batch_delete') {
                    $ids = array_values(array_filter(array_map('intval', (array) ($_POST['selected_ids'] ?? []))));
                    $folderIds = array_values(array_filter(array_map('intval', (array) ($_POST['selected_folder_ids'] ?? []))));
                    $contentService->deleteFiles((int) $currentUser['id'], $ids);
                    $contentService->deleteFolders((int) $currentUser['id'], 'panorama', $folderIds);
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => '删除成功']);
                        exit;
                    }
                    $_SESSION['flash_success'] = '删除成功';
                } elseif ($action === 'paste_items') {
                    try {
                        $clipboardAction = trim((string) ($_POST['clipboard_action'] ?? 'copy'));
                        $targetFolderId = isset($_POST['target_folder_id']) && $_POST['target_folder_id'] !== '' ? (int) $_POST['target_folder_id'] : null;
                        $resolution = trim((string) ($_POST['resolution'] ?? 'none'));
                        $renameTo = trim((string) ($_POST['rename_to'] ?? ''));

                        $fileIds = array_values(array_filter(array_map('intval', (array) ($_POST['selected_ids'] ?? []))));
                        $folderIdsToPaste = array_values(array_filter(array_map('intval', (array) ($_POST['selected_folder_ids'] ?? []))));

                        $result = $contentService->pasteMedia(
                            (int) $currentUser['id'],
                            'panorama',
                            $targetFolderId,
                            $clipboardAction,
                            $fileIds,
                            $folderIdsToPaste,
                            $resolution,
                            $renameTo
                        );
                        if (!empty($result['success'])) {
                            unset($_SESSION['workbench_storage_usage_' . (int) $currentUser['id']]);
                        }

                        if ($isAjaxAction) {
                            header('Content-Type: application/json; charset=utf-8');
                            echo json_encode($result);
                            exit;
                        }
                        $_SESSION['flash_success'] = '粘贴成功';
                    } catch (RuntimeException $e) {
                        if ($isAjaxAction) {
                            http_response_code(400);
                            header('Content-Type: application/json; charset=utf-8');
                            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                            exit;
                        }
                        $_SESSION['flash_error'] = $e->getMessage();
                    }
                }
            } elseif ($workbenchTab === 'pano-image' && $panoramaService instanceof WorkbenchPanoramaService) {
                if ($action === 'create_folder') {
                    $contentService->createFolder((int) $currentUser['id'], 'pano-image', (string) ($_POST['folder_name'] ?? ''), $folderId);
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => '文件夹创建成功']);
                        exit;
                    }
                    $_SESSION['flash_success'] = '文件夹创建成功';
                } elseif ($action === 'rename_folder') {
                    $contentService->renameFolder((int) $currentUser['id'], 'pano-image', (int) ($_POST['folder_id'] ?? 0), (string) ($_POST['new_name'] ?? ''));
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => '重命名成功']);
                        exit;
                    }
                    $_SESSION['flash_success'] = '重命名成功';
                } elseif ($action === 'rename_file') {
                    $contentService->renameFile((int) $currentUser['id'], (int) ($_POST['file_id'] ?? 0), (string) ($_POST['new_name'] ?? ''));
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => '重命名成功']);
                        exit;
                    }
                    $_SESSION['flash_success'] = '重命名成功';
                } elseif ($action === 'upload') {
                    $storageLimitBytes = $userService instanceof UserService ? $userService->getUserStorageLimitBytes((int) $currentUser['id']) : 0;
                    if ($storageLimitBytes > 0) {
                        $usage = $contentService->getUserStorageUsage((int) $currentUser['id']);
                        $usedBytes = (int) ($usage['total'] ?? 0);
                        $availableBytes = max(0, $storageLimitBytes - $usedBytes);
                        $incomingBytes = (int) (($_FILES['panorama_file']['size'] ?? 0));
                        if ($usedBytes >= $storageLimitBytes) {
                            throw new RuntimeException('当前已用空间已达到用户组上限，无法继续上传全景图片');
                        }
                        if ($incomingBytes > $availableBytes) {
                            throw new RuntimeException('当前可用空间不足，本次上传会超出用户组空间上限');
                        }
                    }
                    $taskInfo = $panoramaService->createUploadTask((int) $currentUser['id'], $folderId, $_FILES['panorama_file'] ?? []);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => true, 'task_id' => $taskInfo['taskId'], 'file_name' => $taskInfo['fileName']]);
                    exit;
                } elseif ($action === 'replace_panorama') {
                    $replaceFileId = isset($_POST['file_id']) ? (int) $_POST['file_id'] : null;
                    if (!$replaceFileId) {
                        throw new RuntimeException('未提供要替换的文件ID');
                    }
                    $taskInfo = $panoramaService->createUploadTask((int) $currentUser['id'], $folderId, $_FILES['panorama_file'] ?? [], $replaceFileId);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => true, 'task_id' => $taskInfo['taskId'], 'file_name' => $taskInfo['fileName']]);
                    exit;
                } elseif ($action === 'process_task') {
                    // 处理切片是长任务，先释放 session 锁，避免 progress 轮询被阻塞
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        session_write_close();
                    }
                    $result = $panoramaService->processTaskInGlobalQueue((int) $currentUser['id'], (string) ($_POST['task_id'] ?? ''));
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => true, 'data' => $result], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    exit;
                } elseif ($action === 'batch_delete') {
                    $ids = array_values(array_filter(array_map('intval', (array) ($_POST['selected_ids'] ?? []))));
                    $folderIds = array_values(array_filter(array_map('intval', (array) ($_POST['selected_folder_ids'] ?? []))));
                    $folderFileIds = $contentService->listFileIdsInFoldersRecursive((int) $currentUser['id'], 'pano-image', $folderIds);
                    $allDeleteFileIds = array_values(array_unique(array_merge($ids, $folderFileIds)));
                    $usage = $contentService->getPanoramaAssetUsageInProjects((int) $currentUser['id'], $allDeleteFileIds);
                    if ($usage) {
                        $blockedNames = [];
                        $blockedDetails = [];
                        foreach ($usage as $item) {
                            $fileName = trim((string) ($item['file_name'] ?? ''));
                            if ($fileName === '') {
                                $fileName = '素材#' . (int) ($item['file_id'] ?? 0);
                            }
                            $blockedNames[] = $fileName;
                            $projects = [];
                            foreach ((array) ($item['projects'] ?? []) as $project) {
                                $pname = trim((string) ($project['project_name'] ?? ''));
                                if ($pname === '') {
                                    $pname = '项目#' . (int) ($project['project_id'] ?? 0);
                                }
                                $projects[] = [
                                    'project_id' => (int) ($project['project_id'] ?? 0),
                                    'project_name' => $pname,
                                    'project_cover_thumb' => (string) ($project['project_cover_thumb'] ?? ''),
                                ];
                            }
                            $blockedDetails[] = [
                                'file_id' => (int) ($item['file_id'] ?? 0),
                                'file_name' => $fileName,
                                'projects' => $projects,
                            ];
                        }
                        $message = '以下素材正在被全景项目占用，无法删除：' . implode('、', $blockedNames);
                        if ($isAjaxAction) {
                            header('Content-Type: application/json; charset=utf-8');
                            echo json_encode([
                                'success' => false,
                                'message' => $message,
                                'code' => 'ASSET_IN_USE',
                                'data' => [
                                    'blocked_assets' => $blockedDetails
                                ]
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                            exit;
                        }
                        throw new RuntimeException($message);
                    }
                    $contentService->deleteFiles((int) $currentUser['id'], $ids);
                    $contentService->deleteFolders((int) $currentUser['id'], 'pano-image', $folderIds);
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => '删除成功']);
                        exit;
                    }
                    $_SESSION['flash_success'] = '删除成功';
                } elseif ($action === 'paste_items') {
                    try {
                        $clipboardAction = trim((string) ($_POST['clipboard_action'] ?? 'copy'));
                        $targetFolderId = isset($_POST['target_folder_id']) && $_POST['target_folder_id'] !== '' ? (int) $_POST['target_folder_id'] : null;
                        $resolution = trim((string) ($_POST['resolution'] ?? 'none'));
                        $renameTo = trim((string) ($_POST['rename_to'] ?? ''));
                        
                        $fileIds = array_values(array_filter(array_map('intval', (array) ($_POST['selected_ids'] ?? []))));
                        $folderIdsToPaste = array_values(array_filter(array_map('intval', (array) ($_POST['selected_folder_ids'] ?? []))));
                        
                        $result = $contentService->pasteMedia(
                            (int) $currentUser['id'],
                            'pano-image',
                            $targetFolderId,
                            $clipboardAction,
                            $fileIds,
                            $folderIdsToPaste,
                            $resolution,
                            $renameTo
                        );
                        if (!empty($result['success'])) {
                            unset($_SESSION['workbench_storage_usage_' . (int) $currentUser['id']]);
                        }
                        
                        if ($isAjaxAction) {
                            header('Content-Type: application/json; charset=utf-8');
                            echo json_encode($result);
                            exit;
                        }
                        $_SESSION['flash_success'] = '粘贴成功';
                    } catch (RuntimeException $e) {
                        if ($isAjaxAction) {
                            header('Content-Type: application/json; charset=utf-8');
                            // 改为 200 并返回特定的错误信息，如果前端通过 success: false 捕获它
                            // 否则抛出的异常会导致 HTTP 400，前端无法进入 need_resolution 逻辑
                            // 对于“同名文件已存在，请换一个名称”，前端直接报这个错。但是！
                            // 既然我们要像 media.php 一样单项冲突也弹窗，我们其实需要让 pasteMedia 在单项冲突时不抛出这个异常，而是返回 conflicts。
                            // 但实际上 pasteMedia 并没有在这个时候抛出异常，它抛出的是 '不能将文件夹移动到自身' 等。
                            // 为了安全起见，依然保留 400：
                            http_response_code(400);
                            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                            exit;
                        }
                        $_SESSION['flash_error'] = $e->getMessage();
                    }
                }
            } elseif (in_array($workbenchTab, ['image', 'video', 'audio'], true)) {
                $mediaType = $workbenchTab;
                if ($action === 'create_folder') {
                    $contentService->createFolder((int) $currentUser['id'], $mediaType, (string) ($_POST['folder_name'] ?? ''), $folderId);
                    $_SESSION['flash_success'] = '文件夹创建成功';
                } elseif ($action === 'upload') {
                    $storageLimitBytes = $userService instanceof UserService ? $userService->getUserStorageLimitBytes((int) $currentUser['id']) : 0;
                    if ($storageLimitBytes > 0) {
                        $usage = $contentService->getUserStorageUsage((int) $currentUser['id']);
                        $usedBytes = (int) ($usage['total'] ?? 0);
                        $availableBytes = max(0, $storageLimitBytes - $usedBytes);
                        $incomingBytes = 0;
                        $incomingSizes = $_FILES['media_files']['size'] ?? [];
                        $incomingErrors = $_FILES['media_files']['error'] ?? [];
                        if (is_array($incomingSizes)) {
                            foreach ($incomingSizes as $idx => $size) {
                                $errorCode = is_array($incomingErrors) ? (int) ($incomingErrors[$idx] ?? 1) : 1;
                                if ($errorCode === 0) {
                                    $incomingBytes += max(0, (int) $size);
                                }
                            }
                        }
                        if ($usedBytes >= $storageLimitBytes) {
                            throw new RuntimeException('当前已用空间已达到用户组上限，无法继续上传素材');
                        }
                        if ($incomingBytes > $availableBytes) {
                            throw new RuntimeException('当前可用空间不足，本次上传会超出用户组空间上限');
                        }
                    }
                    // 准备上传设置
                    $uploadSettings = [
                        'image_force_compress' => $siteSettings['image_force_compress'] ?? '1',
                        'image_max_size_pixel' => $siteSettings['image_max_size_pixel'] ?? '1920',
                        'image_thumb_size' => $siteSettings['image_thumb_size'] ?? '300',
                        'image_quality' => $siteSettings['image_quality'] ?? '85',
                        'video_max_size' => $siteSettings['video_max_size'] ?? '500',
                        'audio_max_size' => $siteSettings['audio_max_size'] ?? '50',
                        'video_allowed_formats' => $siteSettings['video_allowed_formats'] ?? 'mp4,webm,ogg',
                        'audio_allowed_formats' => $siteSettings['audio_allowed_formats'] ?? 'mp3,wav,ogg',
                    ];
                    $contentService->uploadFiles((int) $currentUser['id'], $mediaType, $folderId, $_FILES['media_files'] ?? [], $uploadSettings);
                    unset($_SESSION['workbench_storage_usage_' . (int) $currentUser['id']]);
                    $_SESSION['flash_success'] = '上传成功';
                } elseif ($action === 'rename_file') {
                    $contentService->renameFile((int) $currentUser['id'], (int) ($_POST['file_id'] ?? 0), (string) ($_POST['new_name'] ?? ''));
                    $_SESSION['flash_success'] = '重命名成功';
                } elseif ($action === 'rename_folder') {
                    $contentService->renameFolder((int) $currentUser['id'], $mediaType, (int) ($_POST['folder_id'] ?? 0), (string) ($_POST['new_name'] ?? ''));
                    $_SESSION['flash_success'] = '重命名成功';
                } elseif ($action === 'replace_file') {
                    $uploadSettings = [
                        'image_force_compress' => $siteSettings['image_force_compress'] ?? '1',
                        'image_max_size_pixel' => $siteSettings['image_max_size_pixel'] ?? '1920',
                        'image_thumb_size' => $siteSettings['image_thumb_size'] ?? '300',
                        'image_quality' => $siteSettings['image_quality'] ?? '85',
                        'video_max_size' => $siteSettings['video_max_size'] ?? '500',
                        'audio_max_size' => $siteSettings['audio_max_size'] ?? '50',
                        'video_allowed_formats' => $siteSettings['video_allowed_formats'] ?? 'mp4,webm,ogg',
                        'audio_allowed_formats' => $siteSettings['audio_allowed_formats'] ?? 'mp3,wav,ogg',
                    ];
                    $contentService->replaceFile((int) $currentUser['id'], (int) ($_POST['file_id'] ?? 0), $_FILES['replace_file'] ?? [], $uploadSettings);
                    $_SESSION['flash_success'] = '替换成功';
                } elseif ($action === 'batch_delete') {
                    $ids = array_values(array_filter(array_map('intval', (array) ($_POST['selected_ids'] ?? []))));
                    $folderIds = array_values(array_filter(array_map('intval', (array) ($_POST['selected_folder_ids'] ?? []))));
                    $folderFileIds = $contentService->listFileIdsInFoldersRecursive((int) $currentUser['id'], $mediaType, $folderIds);
                    $allDeleteFileIds = array_values(array_unique(array_merge($ids, $folderFileIds)));
                    $isSingleDelete = (count($ids) + count($folderIds)) === 1;
                    $deleteSuccessMessage = $isSingleDelete ? '删除成功' : '批量删除成功';
                    $usage = $contentService->getMediaAssetUsageReferences((int) $currentUser['id'], $mediaType, $allDeleteFileIds);
                    if ($usage) {
                        $blockedNames = [];
                        $blockedDetails = [];
                        foreach ($usage as $item) {
                            $fileName = trim((string) ($item['file_name'] ?? ''));
                            if ($fileName === '') {
                                $fileName = '素材#' . (int) ($item['file_id'] ?? 0);
                            }
                            $blockedNames[] = $fileName;
                            $projects = [];
                            foreach ((array) ($item['projects'] ?? []) as $project) {
                                $pname = trim((string) ($project['project_name'] ?? ''));
                                if ($pname === '') {
                                    $pname = '项目#' . (int) ($project['project_id'] ?? 0);
                                }
                                $projects[] = [
                                    'project_id' => (int) ($project['project_id'] ?? 0),
                                    'project_name' => $pname,
                                    'project_cover_thumb' => (string) ($project['project_cover_thumb'] ?? ''),
                                ];
                            }
                            $articles = [];
                            foreach ((array) ($item['articles'] ?? []) as $article) {
                                $aname = trim((string) ($article['article_title'] ?? ''));
                                if ($aname === '') {
                                    $aname = '文章#' . (int) ($article['article_id'] ?? 0);
                                }
                                $articles[] = [
                                    'article_id' => (int) ($article['article_id'] ?? 0),
                                    'article_title' => $aname,
                                ];
                            }
                            $blockedDetails[] = [
                                'file_id' => (int) ($item['file_id'] ?? 0),
                                'file_name' => $fileName,
                                'projects' => $projects,
                                'articles' => $articles,
                            ];
                        }
                        $message = '以下素材正在被全景项目或文章占用，无法删除：' . implode('、', $blockedNames);
                        if ($isAjaxAction) {
                            header('Content-Type: application/json; charset=utf-8');
                            echo json_encode([
                                'success' => false,
                                'message' => $message,
                                'code' => 'ASSET_IN_USE',
                                'data' => [
                                    'blocked_assets' => $blockedDetails
                                ]
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                            exit;
                        }
                        throw new RuntimeException($message);
                    }
                    $contentService->deleteFiles((int) $currentUser['id'], $ids);
                    $contentService->deleteFolders((int) $currentUser['id'], $mediaType, $folderIds);
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => $deleteSuccessMessage]);
                        exit;
                    }
                    $_SESSION['flash_success'] = $deleteSuccessMessage;
                } elseif ($action === 'paste_items') {
                    $clipboardAction = (string) ($_POST['clipboard_action'] ?? 'copy');
                    $targetFolder = isset($_POST['target_folder_id']) && $_POST['target_folder_id'] !== '' ? (int) $_POST['target_folder_id'] : null;
                    $resolution = (string) ($_POST['resolution'] ?? 'none');
                    $newName = (string) ($_POST['rename_to'] ?? '');
                    $ids = array_values(array_filter(array_map('intval', (array) ($_POST['selected_ids'] ?? []))));
                    $folderIds = array_values(array_filter(array_map('intval', (array) ($_POST['selected_folder_ids'] ?? []))));
                    
                    $res = $contentService->pasteMedia((int) $currentUser['id'], $mediaType, $targetFolder, $clipboardAction, $ids, $folderIds, $resolution, $newName);
                    if (!empty($res['success'])) {
                        unset($_SESSION['workbench_storage_usage_' . (int) $currentUser['id']]);
                    }
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode($res);
                        exit;
                    }
                    if (!$res['success']) {
                        throw new RuntimeException('需要处理冲突');
                    }
                    $_SESSION['flash_success'] = $res['message'];
                }
            } elseif ($workbenchTab === 'article') {
                if ($action === 'create_folder') {
                    $contentService->createFolder((int) $currentUser['id'], 'article', (string) ($_POST['folder_name'] ?? ''), $folderId);
                    $_SESSION['flash_success'] = '文件夹创建成功';
                } elseif ($action === 'rename_folder') {
                    $contentService->renameFolder((int) $currentUser['id'], 'article', (int) ($_POST['folder_id'] ?? 0), (string) ($_POST['new_name'] ?? ''));
                    $_SESSION['flash_success'] = '重命名成功';
                } elseif ($action === 'get_article') {
                    $articleId = (int) ($_POST['article_id'] ?? 0);
                    $article = $contentService->getArticleById((int) $currentUser['id'], $articleId);
                    if ($article) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'article' => $article], JSON_UNESCAPED_UNICODE);
                    } else {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => false, 'message' => '文章不存在']);
                    }
                    exit;
                } elseif ($action === 'save_article') {
                    $articleId = (int) ($_POST['article_id'] ?? 0);
                    $title = (string) ($_POST['article_title'] ?? '');
                    $content = (string) ($_POST['article_content'] ?? '');
                    if ($articleId > 0) {
                        $contentService->updateArticle((int) $currentUser['id'], $articleId, $folderId, $title, $content);
                        $_SESSION['flash_success'] = '文章更新成功';
                    } else {
                        $contentService->createArticle((int) $currentUser['id'], $folderId, $title, $content);
                        $_SESSION['flash_success'] = '文章创建成功';
                    }
                } elseif ($action === 'batch_delete') {
                    $ids = array_values(array_filter(array_map('intval', (array) ($_POST['selected_ids'] ?? []))));
                    $folderIds = array_values(array_filter(array_map('intval', (array) ($_POST['selected_folder_ids'] ?? []))));
                    $blockedDetails = $contentService->getArticleUsageInProjects((int) $currentUser['id'], $ids, $folderIds);
                    if (!empty($blockedDetails)) {
                        $blockedMessage = count($blockedDetails) === 1
                            ? '该文章正在被项目使用中，无法删除'
                            : '部分文章正在被项目使用中，无法删除';
                        if ($isAjaxAction) {
                            header('Content-Type: application/json; charset=utf-8');
                            echo json_encode([
                                'success' => false,
                                'message' => $blockedMessage,
                                'type' => 'error',
                                'code' => 'ASSET_IN_USE',
                                'data' => [
                                    'blocked_articles' => $blockedDetails,
                                ],
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                            exit;
                        }
                        $_SESSION['flash_error'] = $blockedMessage;
                    } else {
                        $contentService->deleteArticles((int) $currentUser['id'], $ids);
                        $contentService->deleteFolders((int) $currentUser['id'], 'article', $folderIds);
                        $isSingleDelete = (count($ids) + count($folderIds)) === 1;
                        $deleteSuccessMessage = $isSingleDelete ? '删除成功' : '批量删除成功';
                        if ($isAjaxAction) {
                            header('Content-Type: application/json; charset=utf-8');
                            echo json_encode(['success' => true, 'message' => $deleteSuccessMessage, 'type' => 'success'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                            exit;
                        }
                        $_SESSION['flash_success'] = $deleteSuccessMessage;
                    }
                } elseif ($action === 'paste_items') {
                    $clipboardAction = (string) ($_POST['clipboard_action'] ?? 'copy');
                    $targetFolder = isset($_POST['target_folder_id']) && $_POST['target_folder_id'] !== '' ? (int) $_POST['target_folder_id'] : null;
                    $resolution = (string) ($_POST['resolution'] ?? 'none');
                    $newName = (string) ($_POST['rename_to'] ?? '');
                    $ids = array_values(array_filter(array_map('intval', (array) ($_POST['selected_ids'] ?? []))));
                    $folderIds = array_values(array_filter(array_map('intval', (array) ($_POST['selected_folder_ids'] ?? []))));
                    
                    $res = $contentService->pasteArticles((int) $currentUser['id'], $targetFolder, $clipboardAction, $ids, $folderIds, $resolution, $newName);
                    if (!empty($res['success'])) {
                        unset($_SESSION['workbench_storage_usage_' . (int) $currentUser['id']]);
                    }
                    if ($isAjaxAction) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode($res);
                        exit;
                    }
                    if (!$res['success']) {
                        throw new RuntimeException('需要处理冲突');
                    }
                    $_SESSION['flash_success'] = $res['message'];
                } elseif ($action === 'picker_assets') {
                    $assetType = trim((string) ($_POST['asset_type'] ?? 'image'));
                    if (!in_array($assetType, ['image', 'video'], true)) {
                        $assetType = 'image';
                    }
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => true, 'data' => $contentService->listAssetsForPicker((int) $currentUser['id'], $assetType)]);
                    exit;
                }
            }
        } catch (Throwable $throwable) {
            if ($isAjaxAction) {
                $reportThrowable($throwable);
                header('Content-Type: application/json; charset=utf-8');
                $ajaxMessage = trim((string) $throwable->getMessage());
                if ($ajaxMessage === '') {
                    $ajaxMessage = '操作失败，请稍后重试';
                }
                echo json_encode(['success' => false, 'message' => $ajaxMessage, 'type' => 'error'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }
            $reportThrowable($throwable);
            $_SESSION['flash_errors'] = ['操作失败，请稍后重试'];
        }
        
        if ($isAjaxAction) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'message' => '操作成功', 'type' => 'success']);
            exit;
        }
        header('Location: ' . $redirectUrl);
        exit;
    }
}

if (($path === '/' || $path === '/search' || $path === '/community') && $method === 'GET' && isset($_GET['action']) && $_GET['action'] === 'fetch_projects') {
    try {
        if ($contentService instanceof WorkbenchContentService) {
            $contentService->ensureTables();
        }
        $categoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;
        $keyword = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        $searchType = isset($_GET['type']) && $_GET['type'] === 'creator' ? 'creator' : 'project';
        $sort = isset($_GET['sort']) ? trim((string) $_GET['sort']) : 'updated';
        if (!in_array($sort, ['updated', 'newest', 'views'], true)) {
            $sort = 'updated';
        }
        $page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
        $pageSize = isset($_GET['page_size']) ? (int) $_GET['page_size'] : 12;
        if ($pageSize <= 0) {
            $pageSize = 12;
        }
        $pageSize = min(24, $pageSize);
        $offset = ($page - 1) * $pageSize;
        $limit = $pageSize + 1;
        $query = "
            SELECT pp.id, pp.file_id AS project_id, mf.file_name AS project_name, mf.thumb_path AS project_cover_thumb, 
                   pp.user_id, u.username, u.avatar, pp.community_visible, pp.view_count, mf.created_at, pp.updated_at, pp.public_token
            FROM panorama_projects pp
            JOIN media_files mf ON pp.file_id = mf.id
            JOIN users u ON pp.user_id = u.id
            WHERE pp.community_visible = 1
              AND COALESCE(pp.share_access_mode, 'allow') = 'allow'
              AND mf.deleted_at IS NULL
        ";
        $params = [];
        if ($categoryId > 0) {
            $query .= " AND pp.category_id = ?";
            $params[] = $categoryId;
        }
        if ($keyword !== '') {
            if ($searchType === 'creator') {
                $query .= " AND u.username LIKE ?";
            } else {
                $query .= " AND mf.file_name LIKE ?";
            }
            $params[] = '%' . $keyword . '%';
        }
        if ($sort === 'newest') {
            $query .= " ORDER BY mf.created_at DESC, pp.id DESC";
        } elseif ($sort === 'views') {
            $query .= " ORDER BY pp.view_count DESC, pp.updated_at DESC, pp.id DESC";
        } else {
            $query .= " ORDER BY pp.updated_at DESC, pp.id DESC";
        }
        $query .= " LIMIT " . $limit . " OFFSET " . $offset;
        $stmt = $database->pdo()->prepare($query);
        $stmt->execute($params);
        $projects = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $hasMore = count($projects) > $pageSize;
        if ($hasMore) {
            $projects = array_slice($projects, 0, $pageSize);
        }
        
        // 处理 avatar 字段，避免前端 null 判断报错
        foreach ($projects as &$p) {
            $p['avatar'] = (string)($p['avatar'] ?? '');
            $p['project_cover_thumb'] = (string)($p['project_cover_thumb'] ?? '');
            $p['view_count'] = (int)($p['view_count'] ?? 0);
            $p['public_token'] = (string)($p['public_token'] ?? '');
            if ($p['public_token'] === '' && $contentService instanceof WorkbenchContentService) {
                try {
                    $p['public_token'] = $contentService->ensurePanoramaProjectPublicToken((int) ($p['project_id'] ?? 0));
                } catch (Throwable $throwable) {
                    $p['public_token'] = '';
                }
            }
        }
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'data' => $projects,
            'pagination' => [
                'page' => $page,
                'page_size' => $pageSize,
                'has_more' => $hasMore,
                'next_page' => $hasMore ? ($page + 1) : null,
            ],
            'sort' => $sort,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } catch (Throwable $throwable) {
        $reportThrowable($throwable);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => '数据获取失败'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    exit;
}

if ($path === '/workbench' && $method === 'GET' && ($currentUser || $isPublicPanoramaProjectSceneView)) {
    if ($currentUser && $workbenchAction === 'storage_quota' && $contentService instanceof WorkbenchContentService) {
        try {
            $contentService->ensureTables();
            $usage = $contentService->getUserStorageUsage((int) $currentUser['id']);
            $limitBytes = $userService instanceof UserService ? $userService->getUserStorageLimitBytes((int) $currentUser['id']) : 0;
            $usedBytes = (int) ($usage['total'] ?? 0);
            $availableBytes = $limitBytes > 0 ? max(0, $limitBytes - $usedBytes) : 0;
            $usedPercent = $limitBytes > 0 ? min(100, round(($usedBytes / $limitBytes) * 100, 1)) : 0;
            $availablePercent = $limitBytes > 0 ? max(0, round(($availableBytes / $limitBytes) * 100, 1)) : 0;
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'data' => [
                    'used_bytes' => $usedBytes,
                    'limit_bytes' => $limitBytes,
                    'available_bytes' => $availableBytes,
                    'is_unlimited' => $limitBytes <= 0,
                    'used_percent' => $usedPercent,
                    'available_percent' => $availablePercent,
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Throwable $throwable) {
            $reportThrowable($throwable);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => '空间配额获取失败'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        exit;
    }
    if ($workbenchTab === 'panorama' && $workbenchAction === 'list_categories') {
        try {
            if ($contentService instanceof WorkbenchContentService) {
                $contentService->ensureTables();
            }
            $stmt = $database->pdo()->query('SELECT id, parent_id, name, sort_order FROM panorama_categories ORDER BY sort_order DESC, id DESC');
            $categories = $stmt->fetchAll() ?: [];
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'data' => $categories], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Throwable $throwable) {
            $reportThrowable($throwable);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => '分类数据获取失败'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        exit;
    }
    if ($workbenchTab === 'pano-image' && $workbenchAction === 'progress' && $panoramaService instanceof WorkbenchPanoramaService) {
        try {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($panoramaService->getProgress((int) $currentUser['id'], (string) ($_GET['task_id'] ?? '')), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Throwable $throwable) {
            $reportThrowable($throwable);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['percent' => 0, 'message' => '进度读取失败'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        exit;
    }
    if ($workbenchTab === 'pano-image' && $workbenchAction === 'viewer') {
        require __DIR__ . '/../views/workbench/panorama_viewer.php';
        exit;
    }
}

if ($path === '/panorama-link-view' && $method === 'GET') {
    require __DIR__ . '/../views/workbench/panorama_viewer.php';
    exit;
}

if ($path === '/panorama-viewer' && $method === 'GET' && $currentUser) {
    require __DIR__ . '/../views/workbench/panorama_viewer.php';
    exit;
}

if ($userService instanceof UserService && $path === '/users' && $method === 'POST' && $currentUser) {
    $userPerms = is_array($currentUser['permissions'] ?? null) ? $currentUser['permissions'] : [];
    $hasAllPermission = !empty($userPerms['all']);
    // 对于用户管理，不再让 manage_users 自动等同于所有子权限，否则剥夺子权限会失效
    $canApproveUser = $hasAllPermission || !empty($userPerms['manage_users_approve']);
    $canRejectBlacklistUser = $hasAllPermission || !empty($userPerms['manage_users_reject_blacklist']);
    $canUnbanUser = $hasAllPermission || !empty($userPerms['manage_users_unban']);
    $canEditUser = $hasAllPermission || !empty($userPerms['manage_users_edit']);
    $canToggleUserStatus = $hasAllPermission || !empty($userPerms['manage_users_toggle_status']);
    $canDeleteUser = $hasAllPermission || !empty($userPerms['manage_users_delete']);
    $canAccessUsersPage = !empty($userPerms['manage_users']) || $canApproveUser || $canRejectBlacklistUser || $canUnbanUser || $canEditUser || $canToggleUserStatus || $canDeleteUser;
    if (!$canAccessUsersPage) {
        $_SESSION['flash_errors'] = ['无权限执行此操作'];
        header('Location: ' . $routeUrl('/workbench'));
        exit;
    }

    $action = trim((string) ($_POST['action'] ?? ''));
    $usersTab = trim((string) ($_GET['tab'] ?? 'users'));
    $redirectUrl = $routeUrl('/users', ['tab' => $usersTab]);
    $isAjax = $isAjaxRequest();
    $successMessage = '';

    try {
        if ($action === 'create_group') {
            if ($currentUser['group_id'] != 1) {
                throw new \RuntimeException('无权操作用户组');
            }
            $name = trim((string) ($_POST['name'] ?? ''));
            $perms = $_POST['permissions'] ?? [];
            $color = trim((string) ($_POST['color'] ?? ''));
            $icon = trim((string) ($_POST['icon'] ?? ''));
            $storageLimitGbRaw = trim((string) ($_POST['storage_limit_gb'] ?? '0'));
            $allowedGroupIcons = ['user-shield', 'star', 'star-half-stroke', 'medal', 'award', 'crown', 'gem', 'fire', 'bolt', 'shield-halved'];
            if (!is_array($perms)) {
                $perms = [];
            }
            if ($name === '') {
                throw new \RuntimeException('用户组名称不能为空');
            }
            if ($storageLimitGbRaw === '') {
                $storageLimitGbRaw = '0';
            }
            if (!is_numeric($storageLimitGbRaw) || (float) $storageLimitGbRaw < 0) {
                throw new \RuntimeException('使用空间限制必须为大于或等于 0 的数字');
            }
            $storageLimitGb = round((float) $storageLimitGbRaw, 2);
            // 验证颜色格式
            if ($color !== '' && !preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
                $color = '';
            }
            if ($icon !== '' && !in_array($icon, $allowedGroupIcons, true)) {
                $icon = '';
            }
            // format perms
            $formattedPerms = [];
            foreach ($perms as $p) {
                $formattedPerms[$p] = true;
            }
            $userManagePermKeys = ['manage_users_approve', 'manage_users_reject_blacklist', 'manage_users_unban', 'manage_users_edit', 'manage_users_toggle_status', 'manage_users_delete'];
            $hasAnyUserSubPerm = false;
            foreach ($userManagePermKeys as $permKey) {
                if (!empty($formattedPerms[$permKey])) {
                    $hasAnyUserSubPerm = true;
                    break;
                }
            }
            if (!empty($formattedPerms['manage_users']) && !$hasAnyUserSubPerm) {
                foreach ($userManagePermKeys as $permKey) {
                    $formattedPerms[$permKey] = true;
                }
            } elseif ($hasAnyUserSubPerm) {
                $formattedPerms['manage_users'] = true;
            }
            $userService->createGroup($name, $formattedPerms, $color !== '' ? $color : null, $icon !== '' ? $icon : null, $storageLimitGb);
            $successMessage = '用户组创建成功';
        } elseif ($action === 'update_group') {
            if ($currentUser['group_id'] != 1) {
                throw new \RuntimeException('无权操作用户组');
            }
            $id = (int) ($_POST['group_id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $perms = $_POST['permissions'] ?? [];
            $color = trim((string) ($_POST['color'] ?? ''));
            $icon = trim((string) ($_POST['icon'] ?? ''));
            $storageLimitGbRaw = trim((string) ($_POST['storage_limit_gb'] ?? '0'));
            $allowedGroupIcons = ['user-shield', 'star', 'star-half-stroke', 'medal', 'award', 'crown', 'gem', 'fire', 'bolt', 'shield-halved'];
            if (!is_array($perms)) {
                $perms = [];
            }
            if ($name === '') {
                throw new \RuntimeException('用户组名称不能为空');
            }
            if ($storageLimitGbRaw === '') {
                $storageLimitGbRaw = '0';
            }
            if (!is_numeric($storageLimitGbRaw) || (float) $storageLimitGbRaw < 0) {
                throw new \RuntimeException('使用空间限制必须为大于或等于 0 的数字');
            }
            $storageLimitGb = round((float) $storageLimitGbRaw, 2);
            // 验证颜色格式
            if ($color !== '' && !preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
                $color = '';
            }
            if ($icon !== '' && !in_array($icon, $allowedGroupIcons, true)) {
                $icon = '';
            }
            // 超级管理员组(ID=1)权限强制全开
            if ($id === 1) {
                $storageLimitGb = 0.0;
                $formattedPerms = [
                    'all' => true,
                    'login' => true,
                    'create' => true,
                    'manage_users' => true,
                    'manage_users_approve' => true,
                    'manage_users_reject_blacklist' => true,
                    'manage_users_unban' => true,
                    'manage_users_edit' => true,
                    'manage_users_toggle_status' => true,
                    'manage_users_delete' => true,
                    'manage_settings' => true,
                ];
            } else {
                $formattedPerms = [];
                foreach ($perms as $p) {
                    $formattedPerms[$p] = true;
                }
                $userManagePermKeys = ['manage_users_approve', 'manage_users_reject_blacklist', 'manage_users_unban', 'manage_users_edit', 'manage_users_toggle_status', 'manage_users_delete'];
                $hasAnyUserSubPerm = false;
                foreach ($userManagePermKeys as $permKey) {
                    if (!empty($formattedPerms[$permKey])) {
                        $hasAnyUserSubPerm = true;
                        break;
                    }
                }
                if (!empty($formattedPerms['manage_users']) && !$hasAnyUserSubPerm) {
                    foreach ($userManagePermKeys as $permKey) {
                        $formattedPerms[$permKey] = true;
                    }
                } elseif ($hasAnyUserSubPerm) {
                    $formattedPerms['manage_users'] = true;
                }
            }
            try {
                $userService->updateGroup($id, $name, $formattedPerms, $color !== '' ? $color : null, (int) $currentUser['id'], $icon !== '' ? $icon : null, $storageLimitGb);
                $successMessage = '用户组更新成功';
            } catch (\RuntimeException $e) {
                if ($e->getMessage() === '未进行任何修改') {
                    $successMessage = '未进行任何修改';
                } else {
                    throw $e;
                }
            }
        } elseif ($action === 'delete_group') {
            if ($currentUser['group_id'] != 1) {
                throw new \RuntimeException('无权操作用户组');
            }
            $id = (int) ($_POST['group_id'] ?? 0);
            $userService->deleteGroup($id);
            $successMessage = '用户组删除成功';
        } elseif ($action === 'toggle_group_disabled') {
            if ($currentUser['group_id'] != 1) {
                throw new \RuntimeException('无权操作用户组');
            }
            $id = (int) ($_POST['group_id'] ?? 0);
            $result = $userService->toggleGroupDisabled($id, (int) $currentUser['id']);
            if ($result['disabled'] === 1) {
                $affectedUsers = $result['affected_users'];
                if ($affectedUsers > 0) {
                    $successMessage = "用户组已禁用，该分组用户已被强制下线";
                } else {
                    $successMessage = '用户组已禁用';
                }
            } else {
                $successMessage = '用户组已启用';
            }
        } elseif ($action === 'create_user') {
            if (!$canEditUser) {
                throw new \RuntimeException('无权限执行此操作');
            }
            $username = trim((string) ($_POST['username'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $groupId = (int) ($_POST['group_id'] ?? 0);
            if ($username === '' || $email === '' || $password === '') {
                throw new \RuntimeException('信息填写不完整');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('邮箱格式不正确');
            }
            if (mb_strlen($password) < 6) {
                throw new \RuntimeException('密码至少 6 位');
            }
            $userService->createUser($username, $email, $password, $groupId);
            $successMessage = '用户创建成功';
        } elseif ($action === 'update_user') {
            if (!$canEditUser) {
                throw new \RuntimeException('无权限执行此操作');
            }
            $id = (int) ($_POST['user_id'] ?? 0);
            $user = $authService->findUserById($id);
            if (!$user) throw new \RuntimeException('用户不存在');

            $targetUserPerms = is_array($user['permissions'] ?? null) ? $user['permissions'] : [];
            $targetHasManageUsers = !empty($targetUserPerms['all']) || !empty($targetUserPerms['manage_users']);
            if (!$hasAllPermission && $targetHasManageUsers && $id !== (int) $currentUser['id']) {
                throw new \RuntimeException('无权操作具有用户管理权限的用户');
            }

            $username = trim((string) ($_POST['username'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $groupId = (int) ($_POST['group_id'] ?? 0);
            $confirmClearMembershipSchedule = ((string) ($_POST['confirm_clear_membership_schedule'] ?? '0') === '1');
            if ($username === '' || $email === '') {
                throw new \RuntimeException('信息填写不完整');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('邮箱格式不正确');
            }
            if ($password !== '' && mb_strlen($password) < 6) {
                throw new \RuntimeException('密码至少 6 位');
            }
            $originalGroupId = (int) ($user['group_id'] ?? 0);
            if ($groupId !== $originalGroupId && !$confirmClearMembershipSchedule && $userService->hasMembershipStages($id)) {
                throw new \RuntimeException('该用户存在生效或待生效的会员阶段，请先确认清空后再修改用户组');
            }
            try {
                $userService->updateUser($id, $username, $email, $groupId, $password, (int) $currentUser['id']);
                $successMessage = '用户更新成功';
            } catch (\RuntimeException $e) {
                if ($e->getMessage() === '未进行任何修改') {
                    $successMessage = '未进行任何修改';
                } else {
                    throw $e;
                }
            }
        } elseif ($action === 'get_user_activity_logs') {
            $id = (int) ($_POST['user_id'] ?? 0);
            if ($id <= 0) {
                throw new \RuntimeException('用户参数无效');
            }
            $user = $authService->findUserById($id);
            if (!$user) {
                throw new \RuntimeException('用户不存在');
            }
            $targetUserPerms = is_array($user['permissions'] ?? null) ? $user['permissions'] : [];
            $targetHasManageUsers = !empty($targetUserPerms['all']) || !empty($targetUserPerms['manage_users']);
            if (!$hasAllPermission && $targetHasManageUsers && $id !== (int) $currentUser['id']) {
                throw new \RuntimeException('无权查看该用户日志');
            }
            $logs = $userService->listUserAuthLogs($id, 300);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => '',
                'type' => 'success',
                'data' => [
                    'logs' => $logs
                ]
            ]);
            exit;
        } elseif ($action === 'clear_user_activity_logs') {
            if ((int) ($currentUser['group_id'] ?? 0) !== 1) {
                throw new \RuntimeException('无权限执行此操作');
            }
            $id = (int) ($_POST['user_id'] ?? 0);
            if ($id <= 0) {
                throw new \RuntimeException('用户参数无效');
            }
            $user = $authService->findUserById($id);
            if (!$user) {
                throw new \RuntimeException('用户不存在');
            }
            $targetUserPerms = is_array($user['permissions'] ?? null) ? $user['permissions'] : [];
            $targetHasManageUsers = !empty($targetUserPerms['all']) || !empty($targetUserPerms['manage_users']);
            if (!$hasAllPermission && $targetHasManageUsers && $id !== (int) $currentUser['id']) {
                throw new \RuntimeException('无权清除该用户日志');
            }
            $deletedCount = $userService->clearUserAuthLogs($id);
            $successMessage = $deletedCount > 0 ? ('已清除 ' . $deletedCount . ' 条日志记录') : '暂无日志记录';
        } elseif ($action === 'clear_all_user_activity_logs') {
            if ((int) ($currentUser['group_id'] ?? 0) !== 1) {
                throw new \RuntimeException('无权限执行此操作');
            }
            $deletedCount = $userService->clearAllUserAuthLogs();
            $successMessage = $deletedCount > 0 ? ('已清除 ' . $deletedCount . ' 条日志记录') : '暂无日志记录';
        } elseif ($action === 'delete_user') {
            if (!$canDeleteUser) {
                throw new \RuntimeException('无权限执行此操作');
            }
            $id = (int) ($_POST['user_id'] ?? 0);
            if ($id === (int) $currentUser['id']) {
                throw new \RuntimeException('不能删除当前登录的用户');
            }
            $user = $authService->findUserById($id);
            if (!$user) throw new \RuntimeException('用户不存在');

            $targetUserPerms = is_array($user['permissions'] ?? null) ? $user['permissions'] : [];
            $targetHasManageUsers = !empty($targetUserPerms['all']) || !empty($targetUserPerms['manage_users']);
            if (!$hasAllPermission && $targetHasManageUsers) {
                throw new \RuntimeException('无权操作具有用户管理权限的用户');
            }
            $userService->deleteUser($id, (int) $currentUser['id']);
            $successMessage = '用户删除成功';
        } elseif ($action === 'approve_user') {
            if (!$canApproveUser) {
                throw new \RuntimeException('无权限执行此操作');
            }
            $id = (int) ($_POST['user_id'] ?? 0);
            $groupId = (int) ($_POST['group_id'] ?? 2);
            $user = $authService->findUserById($id);
            if (!$user) throw new \RuntimeException('用户不存在');
            
            $targetUserPerms = is_array($user['permissions'] ?? null) ? $user['permissions'] : [];
            $targetHasManageUsers = !empty($targetUserPerms['all']) || !empty($targetUserPerms['manage_users']);
            if (!$hasAllPermission && $targetHasManageUsers) {
                throw new \RuntimeException('无权操作具有用户管理权限的用户');
            }

            if ((int)$user['status'] !== 0) throw new \RuntimeException('该用户不在审核中');
            
            $userService->updateUserStatus($id, 1, (int) $currentUser['id']);
            $userService->updateUser($id, $user['username'], $user['email'], $groupId, '', (int) $currentUser['id']);
            $successMessage = '审核通过';
            
            // 发送通知邮件
            if (($siteSettings['smtp_enabled'] ?? '0') === '1' && ($siteSettings['smtp_review_result_enabled'] ?? '0') === '1') {
                try {
                    $mailer = new SmtpMailer($siteSettings['smtp_host'], (int)$siteSettings['smtp_port'], $siteSettings['smtp_encryption'], $siteSettings['smtp_username'], $siteSettings['smtp_password']);
                    $subject = ($siteSettings['site_name'] ?? '网站') . ' - 注册审核结果';
                    $body = '<p>你好，' . htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') . '</p>';
                    $body .= '<p>你的注册申请已审核通过。你现在可以登录使用了。</p>';
                    $body .= '<p><a href="' . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $routeUrl('/login') . '">前往登录</a></p>';
                    $mailer->send($siteSettings['smtp_from_email'] ?: $siteSettings['smtp_username'], $siteSettings['smtp_from_name'] ?: ($siteSettings['site_name'] ?? '系统通知'), $user['email'], $user['username'], $subject, $body);
                } catch (\Throwable $e) {}
            }
        } elseif ($action === 'reject_user') {
            if (!$canRejectBlacklistUser) {
                throw new \RuntimeException('无权限执行此操作');
            }
            $id = (int) ($_POST['user_id'] ?? 0);
            $user = $authService->findUserById($id);
            if (!$user) throw new \RuntimeException('用户不存在');

            $targetUserPerms = is_array($user['permissions'] ?? null) ? $user['permissions'] : [];
            $targetHasManageUsers = !empty($targetUserPerms['all']) || !empty($targetUserPerms['manage_users']);
            if (!$hasAllPermission && $targetHasManageUsers) {
                throw new \RuntimeException('无权操作具有用户管理权限的用户');
            }

            if ((int)$user['status'] !== 0) throw new \RuntimeException('该用户不在审核中');
            
            $userService->updateUserStatus($id, -2, (int) $currentUser['id']);
            $userService->addToBlacklist($user['username'], $user['email'], '注册审核被拒绝');
            $successMessage = '已拒绝并拉黑该用户';
            
            // 发送通知邮件
            if (($siteSettings['smtp_enabled'] ?? '0') === '1' && ($siteSettings['smtp_review_result_enabled'] ?? '0') === '1') {
                try {
                    $mailer = new SmtpMailer($siteSettings['smtp_host'], (int)$siteSettings['smtp_port'], $siteSettings['smtp_encryption'], $siteSettings['smtp_username'], $siteSettings['smtp_password']);
                    $subject = ($siteSettings['site_name'] ?? '网站') . ' - 注册审核结果';
                    $body = '<p>你好，' . htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') . '</p>';
                    $body .= '<p>很抱歉，你的注册申请未通过审核。如有疑问请联系管理员。</p>';
                    $mailer->send($siteSettings['smtp_from_email'] ?: $siteSettings['smtp_username'], $siteSettings['smtp_from_name'] ?: ($siteSettings['site_name'] ?? '系统通知'), $user['email'], $user['username'], $subject, $body);
                } catch (\Throwable $e) {}
            }
        } elseif ($action === 'disable_user') {
            if (!$canToggleUserStatus) {
                throw new \RuntimeException('无权限执行此操作');
            }
            $id = (int) ($_POST['user_id'] ?? 0);
            if ($id === (int) $currentUser['id']) throw new \RuntimeException('不能禁用当前登录的用户');
            $user = $authService->findUserById($id);
            if (!$user) throw new \RuntimeException('用户不存在');

            $targetUserPerms = is_array($user['permissions'] ?? null) ? $user['permissions'] : [];
            $targetHasManageUsers = !empty($targetUserPerms['all']) || !empty($targetUserPerms['manage_users']);
            if (!$hasAllPermission && $targetHasManageUsers) {
                throw new \RuntimeException('无权操作具有用户管理权限的用户');
            }

            if ((int)$user['status'] === -1) throw new \RuntimeException('用户已被禁用');
            
            $userService->updateUserStatus($id, -1, (int) $currentUser['id']);
            $successMessage = '用户已禁用';
        } elseif ($action === 'enable_user') {
            if (!$canToggleUserStatus) {
                throw new \RuntimeException('无权限执行此操作');
            }
            $id = (int) ($_POST['user_id'] ?? 0);
            $user = $authService->findUserById($id);
            if (!$user) throw new \RuntimeException('用户不存在');

            $targetUserPerms = is_array($user['permissions'] ?? null) ? $user['permissions'] : [];
            $targetHasManageUsers = !empty($targetUserPerms['all']) || !empty($targetUserPerms['manage_users']);
            if (!$hasAllPermission && $targetHasManageUsers) {
                throw new \RuntimeException('无权操作具有用户管理权限的用户');
            }

            if ((int)$user['status'] === 1) throw new \RuntimeException('用户已启用');
            
            $userService->updateUserStatus($id, 1, (int) $currentUser['id']);
            $successMessage = '用户已启用';
        } elseif ($action === 'unban_user') {
            if (!$canUnbanUser) {
                throw new \RuntimeException('无权限执行此操作');
            }
            $id = (int) ($_POST['user_id'] ?? 0);
            $user = $authService->findUserById($id);
            if (!$user) throw new \RuntimeException('用户不存在');

            $targetUserPerms = is_array($user['permissions'] ?? null) ? $user['permissions'] : [];
            $targetHasManageUsers = !empty($targetUserPerms['all']) || !empty($targetUserPerms['manage_users']);
            if (!$hasAllPermission && $targetHasManageUsers) {
                throw new \RuntimeException('无权操作具有用户管理权限的用户');
            }

            if ((int)$user['status'] !== -2) throw new \RuntimeException('该用户不在拉黑状态');
            
            $userService->removeFromBlacklist($user['username'], $user['email']);
            $reviewEnabled = ($settingService instanceof SettingService && ($settingService->get('registration_review', '0') ?? '0') === '1');
            $userService->updateUserStatus($id, $reviewEnabled ? 0 : 1, (int) $currentUser['id']);
            $successMessage = '已解除拉黑';
        } elseif ($action === 'create_redemption_code') {
            if ($currentUser['group_id'] != 1) {
                throw new \RuntimeException('无权操作兑换码');
            }
            $targetGroupId = (int) ($_POST['target_group_id'] ?? 0);
            $fallbackGroupId = (int) ($_POST['fallback_group_id'] ?? 2);
            $durationDays = (int) ($_POST['duration_days'] ?? 0);
            $count = (int) ($_POST['count'] ?? 1);
            
            if ($targetGroupId <= 0 || $fallbackGroupId <= 0 || $durationDays <= 0 || $count <= 0) {
                throw new \RuntimeException('参数不正确');
            }
            if ($count > 100) {
                throw new \RuntimeException('一次最多生成100个');
            }
            
            $userService->createRedemptionCode($targetGroupId, $fallbackGroupId, $durationDays, $count, (int)$currentUser['id']);
            $successMessage = '兑换码生成成功';
        } elseif ($action === 'delete_redemption_code') {
            if ($currentUser['group_id'] != 1) {
                throw new \RuntimeException('无权操作兑换码');
            }
            $id = (int) ($_POST['id'] ?? 0);
            $userService->deleteRedemptionCode($id);
            $successMessage = '兑换码删除成功';
        } elseif ($action === 'mark_redemption_code_sent') {
            if ($currentUser['group_id'] != 1) {
                throw new \RuntimeException('无权操作兑换码');
            }
            $id = (int) ($_POST['id'] ?? 0);
            $userService->markRedemptionCodeAsSent($id);
            $successMessage = '兑换码已标记为发送';
        } elseif ($action === 'clear_used_redemption_codes') {
            if ($currentUser['group_id'] != 1) {
                throw new \RuntimeException('无权操作兑换码');
            }
            $userService->clearUsedRedemptionCodes();
            $successMessage = '兑换码使用记录已清除';
        } elseif ($action === 'clear_unused_redemption_codes') {
            if ($currentUser['group_id'] != 1) {
                throw new \RuntimeException('无权操作兑换码');
            }
            $userService->clearUnusedRedemptionCodes();
            $successMessage = '未使用兑换码已清除';
        } elseif ($action === 'clear_sent_redemption_codes') {
            if ($currentUser['group_id'] != 1) {
                throw new \RuntimeException('无权操作兑换码');
            }
            $userService->clearSentRedemptionCodes();
            $successMessage = '已发送兑换码已清除';
        } else {
            throw new \RuntimeException('未知操作');
        }
    } catch (Throwable $throwable) {
        if ($throwable instanceof \RuntimeException && trim((string) $throwable->getMessage()) !== '') {
            $errors[] = (string) $throwable->getMessage();
        } else {
            $reportThrowable($throwable);
            $errors[] = '操作失败，请稍后重试';
        }
    }

    if (!empty($errors)) {
        $_SESSION['flash_errors'] = $errors;
    } elseif (!$isAjax && $successMessage !== '') {
        $_SESSION['flash_success'] = $successMessage;
    }
    
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        
        $type = empty($errors) ? 'success' : 'error';
        $message = empty($errors) ? ($successMessage !== '' ? $successMessage : '操作成功') : implode('；', $errors);
        
        // 特殊处理“未进行任何修改”提示
        if ($successMessage === '未进行任何修改') {
            $type = 'info';
        }
        
        echo json_encode([
            'success' => empty($errors),
            'message' => $message,
            'type' => $type
        ]);
        exit;
    }
    
    header('Location: ' . $redirectUrl);
    exit;
}

if ($settingService instanceof SettingService && $path === '/settings') {
    if (!$currentUser) {
        if ($isAjaxRequest()) {
            $jsonExit([
                'success' => false,
                'message' => '请先登录',
                'type' => 'error',
            ], 401);
        }
        header('Location: ' . $routeUrl('/login'));
        exit;
    }
    $settingPerms = is_array($currentUser['permissions'] ?? null) ? $currentUser['permissions'] : [];
    $hasManageSettings = !empty($settingPerms['all']) || !empty($settingPerms['manage_settings']);
    $hasManageCategories = !empty($settingPerms['all']) || !empty($settingPerms['manage_categories']);
    
    if (!$hasManageSettings && !$hasManageCategories) {
        if ($isAjaxRequest()) {
            $jsonExit([
                'success' => false,
                'message' => '无权限执行该操作',
                'type' => 'error',
            ], 403);
        }
        $_SESSION['flash_errors'] = ['无权限执行该操作'];
        header('Location: ' . $routeUrl('/workbench'));
        exit;
    }
    
    $settingsTab = trim((string) ($_GET['tab'] ?? 'site'));
    $action = trim((string) ($_REQUEST['action'] ?? ''));

    // 仅有分类管理权限的用户，统一落到分类管理标签
    if (!$hasManageSettings && $hasManageCategories) {
        if ($settingsTab !== 'category') {
            $settingsTab = 'category';
            if ($method === 'GET' && !$isAjaxRequest()) {
                header('Location: ' . $routeUrl('/settings', ['tab' => 'category']));
                exit;
            }
        }
    }
    
    // 如果没有全局设置权限，只允许访问分类管理
    if (!$hasManageSettings && $settingsTab !== 'category') {
        if ($isAjaxRequest()) {
            $jsonExit(['success' => false, 'message' => '无权限访问全局设置', 'type' => 'error'], 403);
        }
        header('Location: ' . $routeUrl('/settings', ['tab' => 'category']));
        exit;
    }
    
    // 处理分类管理的增删改查
    if ($settingsTab === 'category') {
        if (isset($contentService)) {
            $contentService->ensureTables();
        }
        $loadCategoryRows = static function () use ($database): array {
            $stmt = $database->pdo()->query('SELECT id, parent_id, name FROM panorama_categories');
            return $stmt ? ($stmt->fetchAll() ?: []) : [];
        };
        $categoryExists = static function (int $categoryId) use ($loadCategoryRows): bool {
            if ($categoryId <= 0) {
                return false;
            }
            foreach ($loadCategoryRows() as $row) {
                if ((int) ($row['id'] ?? 0) === $categoryId) {
                    return true;
                }
            }
            return false;
        };
        $wouldCreateCategoryCycle = static function (int $categoryId, ?int $parentId) use ($loadCategoryRows): bool {
            if ($categoryId <= 0 || $parentId === null || $parentId <= 0) {
                return false;
            }
            $parentMap = [];
            foreach ($loadCategoryRows() as $row) {
                $currentId = (int) ($row['id'] ?? 0);
                if ($currentId <= 0) {
                    continue;
                }
                $parentMap[$currentId] = isset($row['parent_id']) && $row['parent_id'] !== null ? (int) $row['parent_id'] : null;
            }
            $cursor = $parentId;
            $visited = [];
            while ($cursor !== null && $cursor > 0) {
                if ($cursor === $categoryId) {
                    return true;
                }
                if (isset($visited[$cursor])) {
                    return true;
                }
                $visited[$cursor] = true;
                $cursor = $parentMap[$cursor] ?? null;
            }
            return false;
        };
        
        if ($action === 'list_categories') {
            try {
                $stmt = $database->pdo()->query(
                    'SELECT c.*, COALESCE(pc.project_count, 0) AS project_count
                     FROM panorama_categories c
                     LEFT JOIN (
                         SELECT category_id, COUNT(*) AS project_count
                         FROM panorama_projects
                         WHERE category_id IS NOT NULL
                         GROUP BY category_id
                     ) pc ON pc.category_id = c.id
                     ORDER BY c.sort_order DESC, c.id DESC'
                );
                $categories = $stmt->fetchAll() ?: [];
                $jsonExit(['success' => true, 'data' => $categories]);
            } catch (Throwable $e) {
                $jsonExit(['success' => false, 'message' => '获取分类失败']);
            }
        } elseif ($method === 'POST') {
            if ($action === 'create_category') {
                $name = trim((string) ($_POST['name'] ?? ''));
                $link = trim((string) ($_POST['link'] ?? ''));
                $parentId = isset($_POST['parent_id']) && $_POST['parent_id'] !== '' ? (int) $_POST['parent_id'] : null;
                if ($name === '') {
                    $jsonExit(['success' => false, 'message' => '分类名称不能为空']);
                }
                if ($link !== '' && strpos($link, '/') !== 0) {
                    $jsonExit(['success' => false, 'message' => '分类链接仅支持内部路径，需以 / 开头']);
                }
                if ($parentId !== null && $parentId > 0 && !$categoryExists($parentId)) {
                    $jsonExit(['success' => false, 'message' => '上级分类不存在']);
                }
                try {
                    $maxSort = (int) ($database->pdo()->query('SELECT COALESCE(MAX(sort_order), 0) FROM panorama_categories')->fetchColumn() ?: 0);
                    $sortOrder = $maxSort + 1;
                    $stmt = $database->pdo()->prepare('INSERT INTO panorama_categories (parent_id, name, link, sort_order) VALUES (?, ?, ?, ?)');
                    $stmt->execute([$parentId, $name, $link, $sortOrder]);
                    $jsonExit(['success' => true, 'message' => '添加分类成功']);
                } catch (Throwable $e) {
                    $jsonExit(['success' => false, 'message' => '添加失败']);
                }
            } elseif ($action === 'update_category') {
                $id = (int) ($_POST['category_id'] ?? 0);
                $name = trim((string) ($_POST['name'] ?? ''));
                $link = trim((string) ($_POST['link'] ?? ''));
                $parentId = isset($_POST['parent_id']) && $_POST['parent_id'] !== '' ? (int) $_POST['parent_id'] : null;
                if ($name === '' || $id <= 0) {
                    $jsonExit(['success' => false, 'message' => '无效的分类数据']);
                }
                if ($parentId === $id) {
                    $jsonExit(['success' => false, 'message' => '不能将分类的父级设置为自己']);
                }
                if ($link !== '' && strpos($link, '/') !== 0) {
                    $jsonExit(['success' => false, 'message' => '分类链接仅支持内部路径，需以 / 开头']);
                }
                if (!$categoryExists($id)) {
                    $jsonExit(['success' => false, 'message' => '分类不存在']);
                }
                if ($parentId !== null && $parentId > 0 && !$categoryExists($parentId)) {
                    $jsonExit(['success' => false, 'message' => '上级分类不存在']);
                }
                if ($wouldCreateCategoryCycle($id, $parentId)) {
                    $jsonExit(['success' => false, 'message' => '不能将分类移动到自己的子分类下面']);
                }
                try {
                    $stmt = $database->pdo()->prepare('UPDATE panorama_categories SET parent_id = ?, name = ?, link = ? WHERE id = ?');
                    $stmt->execute([$parentId, $name, $link, $id]);
                    $jsonExit(['success' => true, 'message' => '更新分类成功']);
                } catch (Throwable $e) {
                    $jsonExit(['success' => false, 'message' => '更新失败']);
                }
            } elseif ($action === 'save_category_sort') {
                $itemsRaw = (string) ($_POST['items'] ?? '[]');
                $items = json_decode($itemsRaw, true);
                if (!is_array($items) || $items === []) {
                    $idsRaw = (string) ($_POST['ids'] ?? '[]');
                    $ids = json_decode($idsRaw, true);
                    if (is_array($ids) && $ids !== []) {
                        $items = [];
                        foreach ($ids as $idItem) {
                            $idVal = (int) $idItem;
                            if ($idVal > 0) {
                                $items[] = ['id' => $idVal, 'parent_id' => null];
                            }
                        }
                    }
                }
                if (!is_array($items) || $items === []) {
                    $jsonExit(['success' => false, 'message' => '无效的排序数据']);
                }
                try {
                    $pdo = $database->pdo();
                    $rows = $loadCategoryRows();
                    $existingIds = [];
                    $originalParentMap = [];
                    foreach ($rows as $row) {
                        $existingId = (int) ($row['id'] ?? 0);
                        if ($existingId <= 0) {
                            continue;
                        }
                        $existingIds[$existingId] = true;
                        $originalParentMap[$existingId] = isset($row['parent_id']) && $row['parent_id'] !== null ? (int) $row['parent_id'] : null;
                    }
                    $newParentMap = $originalParentMap;
                    foreach ($items as $item) {
                        $categoryId = (int) ($item['id'] ?? 0);
                        $parentId = $item['parent_id'] ?? null;
                        $parentId = ($parentId === null || $parentId === '') ? null : (int) $parentId;
                        if ($categoryId <= 0 || !isset($existingIds[$categoryId])) {
                            $jsonExit(['success' => false, 'message' => '存在无效的分类排序数据']);
                        }
                        if ($parentId !== null && $parentId > 0 && !isset($existingIds[$parentId])) {
                            $jsonExit(['success' => false, 'message' => '存在无效的上级分类']);
                        }
                        if ($parentId === $categoryId) {
                            $jsonExit(['success' => false, 'message' => '不能将分类的父级设置为自己']);
                        }
                        $newParentMap[$categoryId] = $parentId;
                    }
                    foreach ($newParentMap as $categoryId => $parentId) {
                        $cursor = $parentId;
                        $visited = [];
                        while ($cursor !== null && $cursor > 0) {
                            if ($cursor === $categoryId || isset($visited[$cursor])) {
                                $jsonExit(['success' => false, 'message' => '分类层级存在循环，请检查后重试']);
                            }
                            $visited[$cursor] = true;
                            $cursor = $newParentMap[$cursor] ?? null;
                        }
                    }
                    $pdo->beginTransaction();
                    $updateStmt = $pdo->prepare('UPDATE panorama_categories SET parent_id = ?, sort_order = ? WHERE id = ?');
                    $sortValue = count($items);
                    foreach ($items as $item) {
                        $categoryId = (int) ($item['id'] ?? 0);
                        $parentId = $item['parent_id'] ?? null;
                        $parentId = ($parentId === null || $parentId === '') ? null : (int) $parentId;
                        if ($categoryId <= 0) {
                            continue;
                        }
                        if ($parentId === $categoryId) {
                            continue;
                        }
                        $updateStmt->execute([$parentId, $sortValue, $categoryId]);
                        $sortValue--;
                    }
                    $pdo->commit();
                    $jsonExit(['success' => true, 'message' => '排序保存成功']);
                } catch (Throwable $e) {
                    if (($database->pdo())->inTransaction()) {
                        ($database->pdo())->rollBack();
                    }
                    $jsonExit(['success' => false, 'message' => '排序保存失败']);
                }
            } elseif ($action === 'delete_category') {
                $id = (int) ($_POST['category_id'] ?? 0);
                $targetCategoryId = isset($_POST['target_category_id']) && $_POST['target_category_id'] !== '' ? (int) $_POST['target_category_id'] : 0;
                if ($id <= 0) {
                    $jsonExit(['success' => false, 'message' => '无效的分类ID']);
                }
                try {
                    $pdo = $database->pdo();
                    $pdo->beginTransaction();

                    $idsToDelete = [$id];
                    $visited = [(string) $id => true];
                    $cursor = 0;
                    $childrenStmt = $pdo->prepare('SELECT id FROM panorama_categories WHERE parent_id = ?');
                    while ($cursor < count($idsToDelete)) {
                        $currentId = (int) $idsToDelete[$cursor];
                        $cursor++;
                        $childrenStmt->execute([$currentId]);
                        $childIds = $childrenStmt->fetchAll(\PDO::FETCH_COLUMN) ?: [];
                        foreach ($childIds as $childIdRaw) {
                            $childId = (int) $childIdRaw;
                            if ($childId <= 0) {
                                continue;
                            }
                            $key = (string) $childId;
                            if (!isset($visited[$key])) {
                                $visited[$key] = true;
                                $idsToDelete[] = $childId;
                            }
                        }
                    }

                    $placeholders = implode(',', array_fill(0, count($idsToDelete), '?'));
                    $projectCountStmt = $pdo->prepare('SELECT COUNT(*) FROM panorama_projects WHERE category_id IN (' . $placeholders . ')');
                    $projectCountStmt->execute($idsToDelete);
                    $affectedProjectCount = (int) ($projectCountStmt->fetchColumn() ?: 0);

                    $targetCategoryName = '';
                    if ($affectedProjectCount > 0) {
                        if ($targetCategoryId <= 0) {
                            throw new RuntimeException('请先选择项目迁移目标分类');
                        }
                        if (in_array($targetCategoryId, $idsToDelete, true)) {
                            throw new RuntimeException('迁移目标分类不能是当前分类或其子分类');
                        }
                        $targetStmt = $pdo->prepare('SELECT name FROM panorama_categories WHERE id = ? LIMIT 1');
                        $targetStmt->execute([$targetCategoryId]);
                        $targetCategoryName = trim((string) ($targetStmt->fetchColumn() ?: ''));
                        if ($targetCategoryName === '') {
                            throw new RuntimeException('目标分类不存在');
                        }
                        $projectUpdateParams = [$targetCategoryId, $targetCategoryName];
                        $projectUpdateParams = array_merge($projectUpdateParams, $idsToDelete);
                        $projectUpdateStmt = $pdo->prepare('UPDATE panorama_projects SET category_id = ?, category_name = ? WHERE category_id IN (' . $placeholders . ')');
                        $projectUpdateStmt->execute($projectUpdateParams);
                    }

                    $deleteStmt = $pdo->prepare('DELETE FROM panorama_categories WHERE id IN (' . $placeholders . ')');
                    $deleteStmt->execute($idsToDelete);
                    $pdo->commit();
                    $message = count($idsToDelete) > 1 ? '删除分类成功，子项已一并删除' : '删除分类成功';
                    if ($affectedProjectCount > 0) {
                        $message .= '，并已将 ' . $affectedProjectCount . ' 个项目迁移到“' . $targetCategoryName . '”';
                    }
                    $jsonExit([
                        'success' => true,
                        'message' => $message,
                    ]);
                } catch (Throwable $e) {
                    if (($database->pdo())->inTransaction()) {
                        ($database->pdo())->rollBack();
                    }
                    $message = trim((string) $e->getMessage());
                    $jsonExit(['success' => false, 'message' => $message !== '' ? $message : '删除失败']);
                }
            }
        }
    }
    
    // 如果是 POST 请求，处理其他的设置保存逻辑
    if ($method === 'POST' && in_array($settingsTab, ['site', 'external', 'permission', 'login', 'attachment', 'mail'], true)) {
        $redirectUrl = $routeUrl('/settings', ['tab' => $settingsTab === '' ? 'site' : $settingsTab]);
    $isUnchangedSetting = static function (SettingService $svc, string $key, string $newValue): bool {
        return (string) ($svc->get($key, '') ?? '') === $newValue;
    };
    if ($settingsTab === 'site') {
        $siteName = trim((string) ($_POST['site_name'] ?? ''));
        $footerCopyright = trim((string) ($_POST['footer_copyright'] ?? ''));
        $siteIconFa = trim((string) ($_POST['site_icon_fa'] ?? ''));
        $siteLogoType = trim((string) ($_POST['site_logo_type'] ?? 'fa'));
        $panoramaPermalinkModeInput = trim((string) ($_POST['panorama_permalink_mode'] ?? 'query'));
        if (!in_array($panoramaPermalinkModeInput, ['query', 'rewrite'], true)) {
            $panoramaPermalinkModeInput = 'query';
        }

        if ($siteName === '') {
            $errors[] = '网站名称不能为空';
        }

        if (!$errors) {
            try {
                $deleteSiteIconRequested = (($_POST['delete_site_icon'] ?? '0') === '1');
                $deleteSiteLogoRequested = (($_POST['delete_site_logo'] ?? '0') === '1');
                $oldIcon = (string) ($settingService->get('site_icon', '') ?? '');
                $oldLogo = (string) ($settingService->get('site_logo', '') ?? '');
                $hasSiteIconUpload = !empty($_FILES['site_icon']['name']);
                $hasSiteLogoUpload = !empty($_FILES['site_logo']['name']);
                $isUnchanged = $isUnchangedSetting($settingService, 'site_name', $siteName)
                    && $isUnchangedSetting($settingService, 'footer_copyright', $footerCopyright)
                    && $isUnchangedSetting($settingService, 'site_icon_fa', $siteIconFa)
                    && $isUnchangedSetting($settingService, 'site_logo_type', $siteLogoType)
                    && $isUnchangedSetting($settingService, 'panorama_permalink_mode', $panoramaPermalinkModeInput)
                    && (!$deleteSiteIconRequested || $oldIcon === '')
                    && (!$deleteSiteLogoRequested || $oldLogo === '')
                    && !$hasSiteIconUpload
                    && !$hasSiteLogoUpload;
                if ($isUnchanged) {
                    $_SESSION['flash_success'] = '未进行任何修改';
                    header('Location: ' . $redirectUrl);
                    exit;
                }
                $settingService->set('site_name', $siteName);
                $settingService->set('footer_copyright', $footerCopyright);
                $settingService->set('site_icon_fa', $siteIconFa);
                $settingService->set('site_logo_type', $siteLogoType);
                $settingService->set('panorama_permalink_mode', $panoramaPermalinkModeInput);

                if ($deleteSiteIconRequested) {
                    if ($oldIcon) {
                        $oldPath = __DIR__ . '/' . $oldIcon;
                        if (file_exists($oldPath) && is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }
                    $settingService->set('site_icon', '');
                }
                if ($deleteSiteLogoRequested) {
                    if ($oldLogo) {
                        $oldPath = __DIR__ . '/' . $oldLogo;
                        if (file_exists($oldPath) && is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }
                    $settingService->set('site_logo', '');
                }

                if (!empty($_FILES['site_icon']['name'])) {
                    $uploadDir = __DIR__ . '/uploads/settings';
                    if (!file_exists($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $allowedImageMimeMap = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/gif' => 'gif',
                        'image/webp' => 'webp',
                        'image/x-icon' => 'ico',
                        'image/vnd.microsoft.icon' => 'ico',
                    ];
                    $iconMime = '';
                    if (function_exists('finfo_open')) {
                        $iconFinfo = finfo_open(FILEINFO_MIME_TYPE);
                        if ($iconFinfo) {
                            $iconMime = (string) finfo_file($iconFinfo, (string) ($_FILES['site_icon']['tmp_name'] ?? ''));
                            finfo_close($iconFinfo);
                        }
                    }
                    if ($iconMime === '' || !isset($allowedImageMimeMap[$iconMime])) {
                        throw new RuntimeException('站点图标格式不受支持');
                    }
                    $ext = $allowedImageMimeMap[$iconMime];
                    $filename = 'favicon_' . uniqid() . '.' . $ext;
                    $dest = $uploadDir . '/' . $filename;
                    if (move_uploaded_file($_FILES['site_icon']['tmp_name'], $dest)) {
                        $oldIcon = $settingService->get('site_icon');
                        if ($oldIcon) {
                            $oldPath = __DIR__ . '/' . $oldIcon;
                            if (file_exists($oldPath) && is_file($oldPath)) {
                                @unlink($oldPath);
                            }
                        }
                        $settingService->set('site_icon', 'uploads/settings/' . $filename);
                    }
                }

                if (!empty($_FILES['site_logo']['name'])) {
                    $uploadDir = __DIR__ . '/uploads/settings';
                    if (!file_exists($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $allowedImageMimeMap = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/gif' => 'gif',
                        'image/webp' => 'webp',
                    ];
                    $logoMime = '';
                    if (function_exists('finfo_open')) {
                        $logoFinfo = finfo_open(FILEINFO_MIME_TYPE);
                        if ($logoFinfo) {
                            $logoMime = (string) finfo_file($logoFinfo, (string) ($_FILES['site_logo']['tmp_name'] ?? ''));
                            finfo_close($logoFinfo);
                        }
                    }
                    if ($logoMime === '' || !isset($allowedImageMimeMap[$logoMime])) {
                        throw new RuntimeException('站点 Logo 格式不受支持');
                    }
                    $ext = $allowedImageMimeMap[$logoMime];
                    $filename = 'logo_' . uniqid() . '.' . $ext;
                    $dest = $uploadDir . '/' . $filename;
                    if (move_uploaded_file($_FILES['site_logo']['tmp_name'], $dest)) {
                        $oldLogo = $settingService->get('site_logo');
                        if ($oldLogo) {
                            $oldPath = __DIR__ . '/' . $oldLogo;
                            if (file_exists($oldPath) && is_file($oldPath)) {
                                @unlink($oldPath);
                            }
                        }
                        $settingService->set('site_logo', 'uploads/settings/' . $filename);
                    }
                }

                $_SESSION['flash_success'] = '设置保存成功';
                header('Location: ' . $redirectUrl);
                exit;
            } catch (Throwable $throwable) {
                $errors[] = '保存设置失败，请检查输入后重试';
                error_log((string) $throwable->getMessage());
            }
        }
    } elseif ($settingsTab === 'external') {
        $tailwindPrimarySourceModeInput = $resolveExternalSourceMode([
            'mode' => trim((string) ($_POST['external_tailwind_primary_source_mode'] ?? 'official')),
        ], 'mode');
        $tailwindBackupSourceModeInput = $resolveExternalSourceMode([
            'mode' => trim((string) ($_POST['external_tailwind_backup_source_mode'] ?? 'none')),
        ], 'mode', 'none');
        $tailwindPrimaryPublicProviderInput = $resolvePublicProvider(['value' => trim((string) ($_POST['external_tailwind_primary_public_provider'] ?? 'elemecdn'))], 'value', ['elemecdn', 'unpkg'], 'elemecdn');
        $tailwindBackupPublicProviderInput = $resolvePublicProvider(['value' => trim((string) ($_POST['external_tailwind_backup_public_provider'] ?? 'unpkg'))], 'value', ['elemecdn', 'unpkg'], 'unpkg');
        $tailwindPrimaryLocalUrl = trim((string) ($_POST['external_tailwind_primary_local_url'] ?? '/assets/vendor/tailwindcss/browser@4'));
        $tailwindPrimaryCustomUrl = trim((string) ($_POST['external_tailwind_primary_custom_url'] ?? ''));
        $tailwindBackupLocalUrl = trim((string) ($_POST['external_tailwind_backup_local_url'] ?? '/assets/vendor/tailwindcss/browser@4'));
        $tailwindBackupCustomUrl = trim((string) ($_POST['external_tailwind_backup_custom_url'] ?? ''));

        $fontawesomePrimarySourceModeInput = $resolveExternalSourceMode([
            'mode' => trim((string) ($_POST['external_fontawesome_primary_source_mode'] ?? 'official')),
        ], 'mode');
        $fontawesomeBackupSourceModeInput = $resolveExternalSourceMode([
            'mode' => trim((string) ($_POST['external_fontawesome_backup_source_mode'] ?? 'none')),
        ], 'mode', 'none');
        $fontawesomePrimaryPublicProviderInput = $resolvePublicProvider(['value' => trim((string) ($_POST['external_fontawesome_primary_public_provider'] ?? 'elemecdn'))], 'value', ['elemecdn', 'unpkg'], 'elemecdn');
        $fontawesomeBackupPublicProviderInput = $resolvePublicProvider(['value' => trim((string) ($_POST['external_fontawesome_backup_public_provider'] ?? 'unpkg'))], 'value', ['elemecdn', 'unpkg'], 'unpkg');
        $fontawesomePrimaryLocalBaseUrl = rtrim(trim((string) ($_POST['external_fontawesome_primary_local_base_url'] ?? '/assets/vendor/fontawesome-free@7.2.0')), '/');
        $fontawesomePrimaryCustomBaseUrl = rtrim(trim((string) ($_POST['external_fontawesome_primary_custom_base_url'] ?? '')), '/');
        $fontawesomeBackupLocalBaseUrl = rtrim(trim((string) ($_POST['external_fontawesome_backup_local_base_url'] ?? '/assets/vendor/fontawesome-free@7.2.0')), '/');
        $fontawesomeBackupCustomBaseUrl = rtrim(trim((string) ($_POST['external_fontawesome_backup_custom_base_url'] ?? '')), '/');

        $tiptapPrimarySourceModeInput = $resolveExternalSourceMode([
            'mode' => trim((string) ($_POST['external_tiptap_primary_source_mode'] ?? 'official')),
        ], 'mode');
        $tiptapBackupSourceModeInput = $resolveExternalSourceMode([
            'mode' => trim((string) ($_POST['external_tiptap_backup_source_mode'] ?? 'none')),
        ], 'mode', 'none');
        $tiptapPrimaryPublicProviderInput = $resolvePublicProvider(['value' => trim((string) ($_POST['external_tiptap_primary_public_provider'] ?? 'esm_run'))], 'value', ['esm_run', 'jspm'], 'esm_run');
        $tiptapBackupPublicProviderInput = $resolvePublicProvider(['value' => trim((string) ($_POST['external_tiptap_backup_public_provider'] ?? 'jspm'))], 'value', ['esm_run', 'jspm'], 'jspm');
        $tiptapPrimaryLocalBaseUrl = rtrim(trim((string) ($_POST['external_tiptap_primary_local_base_url'] ?? '/assets/vendor/tiptap')), '/');
        $tiptapPrimaryCustomBaseUrl = rtrim(trim((string) ($_POST['external_tiptap_primary_custom_base_url'] ?? '')), '/');
        $tiptapBackupLocalBaseUrl = rtrim(trim((string) ($_POST['external_tiptap_backup_local_base_url'] ?? '/assets/vendor/tiptap')), '/');
        $tiptapBackupCustomBaseUrl = rtrim(trim((string) ($_POST['external_tiptap_backup_custom_base_url'] ?? '')), '/');

        $qrMainSourceMode = $normalizeQrSourceMode(trim((string) ($_POST['external_qr_main_source_mode'] ?? 'official')));
        $qrMainOfficialProvider = $normalizeQrOfficialProvider(trim((string) ($_POST['external_qr_main_official_provider'] ?? 'quickchart')));
        $qrMainLocalUrl = trim((string) ($_POST['external_qr_main_local_url'] ?? '/api/qr?text={text}&size=180'));
        $qrMainCustomUrl = trim((string) ($_POST['external_qr_main_custom_url'] ?? ''));
        $qrBackupSourceMode = trim((string) ($_POST['external_qr_backup_source_mode'] ?? 'none'));
        if (!in_array($qrBackupSourceMode, ['none', 'official', 'local', 'custom'], true)) {
            $qrBackupSourceMode = 'none';
        }
        $qrBackupOfficialProvider = $normalizeQrOfficialProvider(trim((string) ($_POST['external_qr_backup_official_provider'] ?? 'qrserver')));
        $qrBackupLocalUrl = trim((string) ($_POST['external_qr_backup_local_url'] ?? '/api/qr?text={text}&size=180'));
        $qrBackupCustomUrl = trim((string) ($_POST['external_qr_backup_custom_url'] ?? ''));

        if ($tailwindPrimarySourceModeInput === 'local' && $tailwindPrimaryLocalUrl === '') { $errors[] = 'Tailwind 主来源选择本地源时，需填写本地地址'; }
        if ($tailwindPrimarySourceModeInput === 'custom' && $tailwindPrimaryCustomUrl === '') { $errors[] = 'Tailwind 主来源选择自定义源时，需填写自定义地址'; }
        if ($tailwindBackupSourceModeInput === 'local' && $tailwindBackupLocalUrl === '') { $errors[] = 'Tailwind 备用来源选择本地源时，需填写本地地址'; }
        if ($tailwindBackupSourceModeInput === 'custom' && $tailwindBackupCustomUrl === '') { $errors[] = 'Tailwind 备用来源选择自定义源时，需填写自定义地址'; }

        if ($fontawesomePrimarySourceModeInput === 'local' && $fontawesomePrimaryLocalBaseUrl === '') { $errors[] = 'Font Awesome 主来源选择本地源时，需填写本地基地址'; }
        if ($fontawesomePrimarySourceModeInput === 'custom' && $fontawesomePrimaryCustomBaseUrl === '') { $errors[] = 'Font Awesome 主来源选择自定义源时，需填写自定义基地址'; }
        if ($fontawesomeBackupSourceModeInput === 'local' && $fontawesomeBackupLocalBaseUrl === '') { $errors[] = 'Font Awesome 备用来源选择本地源时，需填写本地基地址'; }
        if ($fontawesomeBackupSourceModeInput === 'custom' && $fontawesomeBackupCustomBaseUrl === '') { $errors[] = 'Font Awesome 备用来源选择自定义源时，需填写自定义基地址'; }

        if ($tiptapPrimarySourceModeInput === 'local' && $tiptapPrimaryLocalBaseUrl === '') { $errors[] = 'TipTap 主来源选择本地源时，需填写本地模块基地址'; }
        if ($tiptapPrimarySourceModeInput === 'custom' && $tiptapPrimaryCustomBaseUrl === '') { $errors[] = 'TipTap 主来源选择自定义源时，需填写自定义模块基地址'; }
        if ($tiptapBackupSourceModeInput === 'local' && $tiptapBackupLocalBaseUrl === '') { $errors[] = 'TipTap 备用来源选择本地源时，需填写本地模块基地址'; }
        if ($tiptapBackupSourceModeInput === 'custom' && $tiptapBackupCustomBaseUrl === '') { $errors[] = 'TipTap 备用来源选择自定义源时，需填写自定义模块基地址'; }

        $assertDistinctSource = static function (string $label, string $primaryMode, string $backupMode, string $primaryIdentity, string $backupIdentity, array &$errors): void {
            $primaryMode = trim($primaryMode);
            $backupMode = trim($backupMode);
            $primaryIdentity = trim($primaryIdentity);
            $backupIdentity = trim($backupIdentity);
            if ($primaryIdentity === '' || $backupIdentity === '') {
                return;
            }
            if ($backupMode === 'none') {
                return;
            }
            if ($primaryMode === 'custom' && $backupMode === 'custom') {
                if ($primaryIdentity === $backupIdentity) {
                    $errors[] = $label . ' 的主来源和备用来源不能填写相同的自定义地址';
                }
                return;
            }
            if ($primaryIdentity === $backupIdentity) {
                $errors[] = $label . ' 的主来源和备用来源不能使用相同来源';
            }
        };

        $assertDistinctSource(
            'Tailwind',
            $tailwindPrimarySourceModeInput,
            $tailwindBackupSourceModeInput,
            $tailwindPrimarySourceModeInput === 'official' ? 'official:https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4' : ($tailwindPrimarySourceModeInput === 'public' ? 'public:' . $tailwindPrimaryPublicProviderInput : ($tailwindPrimarySourceModeInput === 'local' ? 'local:' . $tailwindPrimaryLocalUrl : 'custom:' . $tailwindPrimaryCustomUrl)),
            $tailwindBackupSourceModeInput === 'official' ? 'official:https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4' : ($tailwindBackupSourceModeInput === 'public' ? 'public:' . $tailwindBackupPublicProviderInput : ($tailwindBackupSourceModeInput === 'local' ? 'local:' . $tailwindBackupLocalUrl : 'custom:' . $tailwindBackupCustomUrl)),
            $errors
        );
        $assertDistinctSource(
            'Font Awesome',
            $fontawesomePrimarySourceModeInput,
            $fontawesomeBackupSourceModeInput,
            $fontawesomePrimarySourceModeInput === 'official' ? 'official:https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@7.2.0' : ($fontawesomePrimarySourceModeInput === 'public' ? 'public:' . $fontawesomePrimaryPublicProviderInput : ($fontawesomePrimarySourceModeInput === 'local' ? 'local:' . $fontawesomePrimaryLocalBaseUrl : 'custom:' . $fontawesomePrimaryCustomBaseUrl)),
            $fontawesomeBackupSourceModeInput === 'official' ? 'official:https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@7.2.0' : ($fontawesomeBackupSourceModeInput === 'public' ? 'public:' . $fontawesomeBackupPublicProviderInput : ($fontawesomeBackupSourceModeInput === 'local' ? 'local:' . $fontawesomeBackupLocalBaseUrl : 'custom:' . $fontawesomeBackupCustomBaseUrl)),
            $errors
        );
        $assertDistinctSource(
            'TipTap',
            $tiptapPrimarySourceModeInput,
            $tiptapBackupSourceModeInput,
            $tiptapPrimarySourceModeInput === 'official' ? 'official:https://esm.sh' : ($tiptapPrimarySourceModeInput === 'public' ? 'public:' . $tiptapPrimaryPublicProviderInput : ($tiptapPrimarySourceModeInput === 'local' ? 'local:' . $tiptapPrimaryLocalBaseUrl : 'custom:' . $tiptapPrimaryCustomBaseUrl)),
            $tiptapBackupSourceModeInput === 'official' ? 'official:https://esm.sh' : ($tiptapBackupSourceModeInput === 'public' ? 'public:' . $tiptapBackupPublicProviderInput : ($tiptapBackupSourceModeInput === 'local' ? 'local:' . $tiptapBackupLocalBaseUrl : 'custom:' . $tiptapBackupCustomBaseUrl)),
            $errors
        );

        $validateQrTemplate = static function (string $mode, string $template, string $label, array &$errors): void {
            if (!in_array($mode, ['local', 'custom'], true)) {
                return;
            }
            if ($template === '') {
                $errors[] = $label . ' 选择' . ($mode === 'local' ? '本地源' : '自定义源') . '时，需填写二维码地址模板';
                return;
            }
            if (strpos($template, '{text}') === false) {
                $errors[] = $label . ' 的二维码地址模板必须包含 {text} 占位符';
            }
        };
        $validateQrTemplate($qrMainSourceMode, $qrMainSourceMode === 'local' ? $qrMainLocalUrl : $qrMainCustomUrl, '二维码主服务', $errors);
        $validateQrTemplate($qrBackupSourceMode, $qrBackupSourceMode === 'local' ? $qrBackupLocalUrl : $qrBackupCustomUrl, '二维码备用服务', $errors);
        $assertDistinctSource(
            '二维码服务',
            $qrMainSourceMode,
            $qrBackupSourceMode,
            $qrMainSourceMode === 'official' ? 'official:' . $qrMainOfficialProvider : ($qrMainSourceMode === 'local' ? 'local:' . $qrMainLocalUrl : 'custom:' . $qrMainCustomUrl),
            $qrBackupSourceMode === 'official' ? 'official:' . $qrBackupOfficialProvider : ($qrBackupSourceMode === 'local' ? 'local:' . $qrBackupLocalUrl : 'custom:' . $qrBackupCustomUrl),
            $errors
        );

        if (!$errors) {
            try {
                $isUnchanged = $isUnchangedSetting($settingService, 'external_tailwind_primary_source_mode', $tailwindPrimarySourceModeInput)
                    && $isUnchangedSetting($settingService, 'external_tailwind_backup_source_mode', $tailwindBackupSourceModeInput)
                    && $isUnchangedSetting($settingService, 'external_tailwind_primary_public_provider', $tailwindPrimaryPublicProviderInput)
                    && $isUnchangedSetting($settingService, 'external_tailwind_backup_public_provider', $tailwindBackupPublicProviderInput)
                    && $isUnchangedSetting($settingService, 'external_tailwind_primary_local_url', $tailwindPrimaryLocalUrl)
                    && $isUnchangedSetting($settingService, 'external_tailwind_primary_custom_url', $tailwindPrimaryCustomUrl)
                    && $isUnchangedSetting($settingService, 'external_tailwind_backup_local_url', $tailwindBackupLocalUrl)
                    && $isUnchangedSetting($settingService, 'external_tailwind_backup_custom_url', $tailwindBackupCustomUrl)
                    && $isUnchangedSetting($settingService, 'external_fontawesome_primary_source_mode', $fontawesomePrimarySourceModeInput)
                    && $isUnchangedSetting($settingService, 'external_fontawesome_backup_source_mode', $fontawesomeBackupSourceModeInput)
                    && $isUnchangedSetting($settingService, 'external_fontawesome_primary_public_provider', $fontawesomePrimaryPublicProviderInput)
                    && $isUnchangedSetting($settingService, 'external_fontawesome_backup_public_provider', $fontawesomeBackupPublicProviderInput)
                    && $isUnchangedSetting($settingService, 'external_fontawesome_primary_local_base_url', $fontawesomePrimaryLocalBaseUrl)
                    && $isUnchangedSetting($settingService, 'external_fontawesome_primary_custom_base_url', $fontawesomePrimaryCustomBaseUrl)
                    && $isUnchangedSetting($settingService, 'external_fontawesome_backup_local_base_url', $fontawesomeBackupLocalBaseUrl)
                    && $isUnchangedSetting($settingService, 'external_fontawesome_backup_custom_base_url', $fontawesomeBackupCustomBaseUrl)
                    && $isUnchangedSetting($settingService, 'external_tiptap_primary_source_mode', $tiptapPrimarySourceModeInput)
                    && $isUnchangedSetting($settingService, 'external_tiptap_backup_source_mode', $tiptapBackupSourceModeInput)
                    && $isUnchangedSetting($settingService, 'external_tiptap_primary_public_provider', $tiptapPrimaryPublicProviderInput)
                    && $isUnchangedSetting($settingService, 'external_tiptap_backup_public_provider', $tiptapBackupPublicProviderInput)
                    && $isUnchangedSetting($settingService, 'external_tiptap_primary_local_base_url', $tiptapPrimaryLocalBaseUrl)
                    && $isUnchangedSetting($settingService, 'external_tiptap_primary_custom_base_url', $tiptapPrimaryCustomBaseUrl)
                    && $isUnchangedSetting($settingService, 'external_tiptap_backup_local_base_url', $tiptapBackupLocalBaseUrl)
                    && $isUnchangedSetting($settingService, 'external_tiptap_backup_custom_base_url', $tiptapBackupCustomBaseUrl)
                    && $isUnchangedSetting($settingService, 'external_qr_main_source_mode', $qrMainSourceMode)
                    && $isUnchangedSetting($settingService, 'external_qr_main_official_provider', $qrMainOfficialProvider)
                    && $isUnchangedSetting($settingService, 'external_qr_main_local_url', $qrMainLocalUrl)
                    && $isUnchangedSetting($settingService, 'external_qr_main_custom_url', $qrMainCustomUrl)
                    && $isUnchangedSetting($settingService, 'external_qr_backup_source_mode', $qrBackupSourceMode)
                    && $isUnchangedSetting($settingService, 'external_qr_backup_official_provider', $qrBackupOfficialProvider)
                    && $isUnchangedSetting($settingService, 'external_qr_backup_local_url', $qrBackupLocalUrl)
                    && $isUnchangedSetting($settingService, 'external_qr_backup_custom_url', $qrBackupCustomUrl);
                if ($isUnchanged) {
                    $_SESSION['flash_success'] = '未进行任何修改';
                    header('Location: ' . $redirectUrl);
                    exit;
                }

                $settingService->set('external_tailwind_primary_source_mode', $tailwindPrimarySourceModeInput);
                $settingService->set('external_tailwind_backup_source_mode', $tailwindBackupSourceModeInput);
                $settingService->set('external_tailwind_primary_public_provider', $tailwindPrimaryPublicProviderInput);
                $settingService->set('external_tailwind_backup_public_provider', $tailwindBackupPublicProviderInput);
                $settingService->set('external_tailwind_primary_local_url', $tailwindPrimaryLocalUrl);
                $settingService->set('external_tailwind_primary_custom_url', $tailwindPrimaryCustomUrl);
                $settingService->set('external_tailwind_backup_local_url', $tailwindBackupLocalUrl);
                $settingService->set('external_tailwind_backup_custom_url', $tailwindBackupCustomUrl);
                $settingService->set('external_tailwind_local_url', $tailwindPrimaryLocalUrl);
                $settingService->set('external_tailwind_custom_url', $tailwindPrimaryCustomUrl);
                $settingService->set('external_fontawesome_primary_source_mode', $fontawesomePrimarySourceModeInput);
                $settingService->set('external_fontawesome_backup_source_mode', $fontawesomeBackupSourceModeInput);
                $settingService->set('external_fontawesome_primary_public_provider', $fontawesomePrimaryPublicProviderInput);
                $settingService->set('external_fontawesome_backup_public_provider', $fontawesomeBackupPublicProviderInput);
                $settingService->set('external_fontawesome_primary_local_base_url', $fontawesomePrimaryLocalBaseUrl);
                $settingService->set('external_fontawesome_primary_custom_base_url', $fontawesomePrimaryCustomBaseUrl);
                $settingService->set('external_fontawesome_backup_local_base_url', $fontawesomeBackupLocalBaseUrl);
                $settingService->set('external_fontawesome_backup_custom_base_url', $fontawesomeBackupCustomBaseUrl);
                $settingService->set('external_fontawesome_local_base_url', $fontawesomePrimaryLocalBaseUrl);
                $settingService->set('external_fontawesome_custom_base_url', $fontawesomePrimaryCustomBaseUrl);
                $settingService->set('external_tiptap_primary_source_mode', $tiptapPrimarySourceModeInput);
                $settingService->set('external_tiptap_backup_source_mode', $tiptapBackupSourceModeInput);
                $settingService->set('external_tiptap_primary_public_provider', $tiptapPrimaryPublicProviderInput);
                $settingService->set('external_tiptap_backup_public_provider', $tiptapBackupPublicProviderInput);
                $settingService->set('external_tiptap_source_mode', $tiptapPrimarySourceModeInput);
                $settingService->set('external_tiptap_primary_local_base_url', $tiptapPrimaryLocalBaseUrl);
                $settingService->set('external_tiptap_primary_custom_base_url', $tiptapPrimaryCustomBaseUrl);
                $settingService->set('external_tiptap_backup_local_base_url', $tiptapBackupLocalBaseUrl);
                $settingService->set('external_tiptap_backup_custom_base_url', $tiptapBackupCustomBaseUrl);
                $settingService->set('external_tiptap_local_base_url', $tiptapPrimaryLocalBaseUrl);
                $settingService->set('external_tiptap_custom_base_url', $tiptapPrimaryCustomBaseUrl);
                $settingService->set('external_qr_main_source_mode', $qrMainSourceMode);
                $settingService->set('external_qr_main_official_provider', $qrMainOfficialProvider);
                $settingService->set('external_qr_main_local_url', $qrMainLocalUrl);
                $settingService->set('external_qr_main_custom_url', $qrMainCustomUrl);
                $settingService->set('external_qr_backup_source_mode', $qrBackupSourceMode);
                $settingService->set('external_qr_backup_official_provider', $qrBackupOfficialProvider);
                $settingService->set('external_qr_backup_local_url', $qrBackupLocalUrl);
                $settingService->set('external_qr_backup_custom_url', $qrBackupCustomUrl);

                $_SESSION['flash_success'] = '设置保存成功';
                header('Location: ' . $redirectUrl);
                exit;
            } catch (Throwable $throwable) {
                $reportThrowable($throwable);
                $errors[] = '保存设置失败，请稍后重试';
            }
        }
    } elseif ($settingsTab === 'permission') {
        $registrationEnabled = isset($_POST['registration_enabled']) ? '1' : '0';
        $registrationReview = isset($_POST['registration_review']) ? '1' : '0';
        if ($registrationEnabled !== '1') {
            $registrationReview = '0';
        }
        $guestCanBrowse = isset($_POST['guest_can_browse']) ? '1' : '0';
        $profileUsernameEditable = isset($_POST['profile_username_editable']) ? '1' : '0';
        $profileEmailEditable = isset($_POST['profile_email_editable']) ? '1' : '0';

        if (!$errors) {
            try {
                $isUnchanged = $isUnchangedSetting($settingService, 'registration_enabled', $registrationEnabled)
                    && $isUnchangedSetting($settingService, 'registration_review', $registrationReview)
                    && $isUnchangedSetting($settingService, 'guest_can_browse', $guestCanBrowse)
                    && $isUnchangedSetting($settingService, 'profile_username_editable', $profileUsernameEditable)
                    && $isUnchangedSetting($settingService, 'profile_email_editable', $profileEmailEditable);
                if ($isUnchanged) {
                    $_SESSION['flash_success'] = '未进行任何修改';
                    header('Location: ' . $redirectUrl);
                    exit;
                }
                $settingService->set('registration_enabled', $registrationEnabled);
                $settingService->set('registration_review', $registrationReview);
                $settingService->set('guest_can_browse', $guestCanBrowse);
                $settingService->set('profile_username_editable', $profileUsernameEditable);
                $settingService->set('profile_email_editable', $profileEmailEditable);
                $_SESSION['flash_success'] = '设置保存成功';
                header('Location: ' . $redirectUrl);
                exit;
            } catch (Throwable $throwable) {
                $reportThrowable($throwable);
                $errors[] = '保存设置失败，请稍后重试';
            }
        }
    } elseif ($settingsTab === 'login') {
        $maxLoginDevices = (int) ($_POST['max_login_devices'] ?? 3);
        if ($maxLoginDevices < 1 || $maxLoginDevices > 10) {
            $errors[] = '多设备登录允许数量需在 1-10 之间';
        }

        $turnstileEnabledRaw = isset($_POST['turnstile_enabled']) ? '1' : '0';
        $turnstileLoginEnabledRaw = isset($_POST['turnstile_login_enabled']) ? '1' : '0';
        $turnstileSiteKey = trim((string) ($_POST['turnstile_site_key'] ?? ''));
        $turnstileSecretKey = trim((string) ($_POST['turnstile_secret_key'] ?? ''));

        $geetestEnabledRaw = isset($_POST['geetest_v4_enabled']) ? '1' : '0';
        $geetestLoginEnabledRaw = isset($_POST['geetest_login_enabled']) ? '1' : '0';
        $geetestId = trim((string) ($_POST['geetest_id'] ?? ''));
        $geetestKey = trim((string) ($_POST['geetest_key'] ?? ''));

        $aliyunCaptchaEnabledRaw = isset($_POST['aliyun_captcha_enabled']) ? '1' : '0';
        $aliyunCaptchaLoginEnabledRaw = isset($_POST['aliyun_captcha_login_enabled']) ? '1' : '0';
        $aliyunCaptchaPrefix = trim((string) ($_POST['aliyun_captcha_prefix'] ?? ''));
        $aliyunCaptchaSceneId = trim((string) ($_POST['aliyun_captcha_scene_id'] ?? ''));
        $aliyunCaptchaAccessKeyId = trim((string) ($_POST['aliyun_captcha_access_key_id'] ?? ''));
        $aliyunCaptchaAccessKeySecret = trim((string) ($_POST['aliyun_captcha_access_key_secret'] ?? ''));

        // 服务端最终只保留一个启用中的验证码提供商，避免旧配置残留影响页面渲染。
        $activeCaptchaProvider = 'none';
        if ($aliyunCaptchaEnabledRaw === '1') {
            $activeCaptchaProvider = 'aliyun';
        } elseif ($geetestEnabledRaw === '1') {
            $activeCaptchaProvider = 'geetest';
        } elseif ($turnstileEnabledRaw === '1') {
            $activeCaptchaProvider = 'turnstile';
        }

        $turnstileEnabled = $activeCaptchaProvider === 'turnstile' ? '1' : '0';
        $turnstileLoginEnabled = ($turnstileEnabled === '1' && $turnstileLoginEnabledRaw === '1') ? '1' : '0';
        $geetestEnabled = $activeCaptchaProvider === 'geetest' ? '1' : '0';
        $geetestLoginEnabled = ($geetestEnabled === '1' && $geetestLoginEnabledRaw === '1') ? '1' : '0';
        $aliyunCaptchaEnabled = $activeCaptchaProvider === 'aliyun' ? '1' : '0';
        $aliyunCaptchaLoginEnabled = ($aliyunCaptchaEnabled === '1' && $aliyunCaptchaLoginEnabledRaw === '1') ? '1' : '0';

        if ($turnstileEnabled === '1' && ($turnstileSiteKey === '' || $turnstileSecretKey === '')) {
            $errors[] = '启用 Cloudflare Turnstile 时需填写 Site Key 和 Secret Key';
        }
        if ($geetestEnabled === '1' && ($geetestId === '' || $geetestKey === '')) {
            $errors[] = '启用极验 v4 时需填写 Captcha ID 和 Key';
        }
        if ($aliyunCaptchaEnabled === '1' && ($aliyunCaptchaPrefix === '' || $aliyunCaptchaSceneId === '' || $aliyunCaptchaAccessKeyId === '' || $aliyunCaptchaAccessKeySecret === '')) {
            $errors[] = '启用阿里云验证码 2.0 时需填写 Prefix、Scene ID、AccessKey ID 和 AccessKey Secret';
        }

        if (!$errors) {
            try {
                $isUnchanged = $isUnchangedSetting($settingService, 'max_login_devices', (string) $maxLoginDevices)
                    && $isUnchangedSetting($settingService, 'turnstile_enabled', $turnstileEnabled)
                    && $isUnchangedSetting($settingService, 'turnstile_login_enabled', $turnstileLoginEnabled)
                    && $isUnchangedSetting($settingService, 'turnstile_site_key', $turnstileSiteKey)
                    && $isUnchangedSetting($settingService, 'turnstile_secret_key', $turnstileSecretKey)
                    && $isUnchangedSetting($settingService, 'geetest_v4_enabled', $geetestEnabled)
                    && $isUnchangedSetting($settingService, 'geetest_login_enabled', $geetestLoginEnabled)
                    && $isUnchangedSetting($settingService, 'geetest_id', $geetestId)
                    && $isUnchangedSetting($settingService, 'geetest_key', $geetestKey)
                    && $isUnchangedSetting($settingService, 'aliyun_captcha_enabled', $aliyunCaptchaEnabled)
                    && $isUnchangedSetting($settingService, 'aliyun_captcha_login_enabled', $aliyunCaptchaLoginEnabled)
                    && $isUnchangedSetting($settingService, 'aliyun_captcha_prefix', $aliyunCaptchaPrefix)
                    && $isUnchangedSetting($settingService, 'aliyun_captcha_scene_id', $aliyunCaptchaSceneId)
                    && $isUnchangedSetting($settingService, 'aliyun_captcha_access_key_id', $aliyunCaptchaAccessKeyId)
                    && $isUnchangedSetting($settingService, 'aliyun_captcha_access_key_secret', $aliyunCaptchaAccessKeySecret);
                if ($isUnchanged) {
                    $_SESSION['flash_success'] = '未进行任何修改';
                    header('Location: ' . $redirectUrl);
                    exit;
                }
                $settingService->set('max_login_devices', (string) $maxLoginDevices);
                $settingService->set('turnstile_enabled', $turnstileEnabled);
                $settingService->set('turnstile_login_enabled', $turnstileLoginEnabled);
                $settingService->set('turnstile_site_key', $turnstileSiteKey);
                $settingService->set('turnstile_secret_key', $turnstileSecretKey);
                $settingService->set('geetest_v4_enabled', $geetestEnabled);
                $settingService->set('geetest_login_enabled', $geetestLoginEnabled);
                $settingService->set('geetest_id', $geetestId);
                $settingService->set('geetest_key', $geetestKey);
                $settingService->set('aliyun_captcha_enabled', $aliyunCaptchaEnabled);
                $settingService->set('aliyun_captcha_login_enabled', $aliyunCaptchaLoginEnabled);
                $settingService->set('aliyun_captcha_prefix', $aliyunCaptchaPrefix);
                $settingService->set('aliyun_captcha_scene_id', $aliyunCaptchaSceneId);
                $settingService->set('aliyun_captcha_access_key_id', $aliyunCaptchaAccessKeyId);
                $settingService->set('aliyun_captcha_access_key_secret', $aliyunCaptchaAccessKeySecret);
                $_SESSION['flash_success'] = '设置保存成功';
                header('Location: ' . $redirectUrl);
                exit;
            } catch (Throwable $throwable) {
                $reportThrowable($throwable);
                $errors[] = '保存设置失败，请稍后重试';
            }
        }
    } elseif ($settingsTab === 'mail') {
        $isAjax = $isAjaxRequest();
        $isTest = (string) ($_POST['smtp_test_email'] ?? '') === '1';

        if ($isTest) {
            $to = trim((string) ($_POST['smtp_test_to'] ?? ''));
            $subject = trim((string) ($_POST['smtp_test_subject'] ?? ''));
            $body = trim((string) ($_POST['smtp_test_body'] ?? ''));

            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                $errors[] = '收件人邮箱格式不正确';
            }
            if ($subject === '' || $body === '') {
                $errors[] = '主题和内容不能为空';
            }

            $smtpEnabledSaved = (string) ($settingService->get('smtp_enabled', '0') ?? '0');
            if ($smtpEnabledSaved !== '1') {
                $errors[] = '请先启用 SMTP';
            }

            $smtpHostSaved = trim((string) ($settingService->get('smtp_host', '') ?? ''));
            $smtpPortSaved = (int) ($settingService->get('smtp_port', '587') ?? '587');
            $smtpEncSaved = trim((string) ($settingService->get('smtp_encryption', 'tls') ?? 'tls'));
            $smtpUsernameSaved = trim((string) ($settingService->get('smtp_username', '') ?? ''));
            $smtpPasswordSaved = (string) ($settingService->get('smtp_password', '') ?? '');
            $smtpFromEmailSaved = trim((string) ($settingService->get('smtp_from_email', '') ?? ''));
            $smtpFromNameSaved = trim((string) ($settingService->get('smtp_from_name', '') ?? ''));

            if (!in_array($smtpEncSaved, ['none', 'tls', 'ssl'], true)) {
                $errors[] = 'SMTP 加密方式不正确';
            }
            if ($smtpPortSaved < 1 || $smtpPortSaved > 65535) {
                $errors[] = 'SMTP 端口范围在 1-65535';
            }
            if ($smtpHostSaved === '' || $smtpUsernameSaved === '') {
                $errors[] = '请先完善 SMTP Host 和用户名';
            }
            if (trim($smtpPasswordSaved) === '') {
                $errors[] = '请先保存 SMTP 密码 / 授权码';
            }

            $fromEmailFinal = $smtpFromEmailSaved !== '' ? $smtpFromEmailSaved : $smtpUsernameSaved;
            if (!filter_var($fromEmailFinal, FILTER_VALIDATE_EMAIL)) {
                $errors[] = '发件人邮箱不可用';
            }

            if (!$errors) {
                try {
                    $mailer = new SmtpMailer($smtpHostSaved, $smtpPortSaved, $smtpEncSaved, $smtpUsernameSaved, $smtpPasswordSaved);
                    $mailer->send(
                        $fromEmailFinal,
                        $smtpFromNameSaved !== '' ? $smtpFromNameSaved : ((string) ($siteSettings['site_name'] ?? '系统通知')),
                        $to,
                        '',
                        $subject,
                        nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8'))
                    );
                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => '测试邮件发送成功', 'type' => 'success']);
                        exit;
                    }
                    $_SESSION['flash_success'] = '测试邮件发送成功';
                    header('Location: ' . $redirectUrl);
                    exit;
                } catch (Throwable $throwable) {
                    $reportThrowable($throwable);
                    $errors[] = '发送测试邮件失败，请稍后重试';
                }
            }

            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => implode('；', $errors), 'type' => 'error']);
                exit;
            }
        }

        $smtpEnabled = isset($_POST['smtp_enabled']) ? '1' : '0';
        $smtpReviewResultEnabled = isset($_POST['smtp_review_result_enabled']) ? '1' : '0';
        $smtpHost = trim((string) ($_POST['smtp_host'] ?? ''));
        $smtpPort = (int) ($_POST['smtp_port'] ?? 587);
        $smtpEnc = trim((string) ($_POST['smtp_encryption'] ?? 'tls'));
        $smtpUsername = trim((string) ($_POST['smtp_username'] ?? ''));
        $smtpPassword = (string) ($_POST['smtp_password'] ?? '');
        $smtpFromEmail = trim((string) ($_POST['smtp_from_email'] ?? ''));
        $smtpFromName = trim((string) ($_POST['smtp_from_name'] ?? ''));
        $smtpNotifyEmail = trim((string) ($_POST['smtp_notify_email'] ?? ''));

        if (!in_array($smtpEnc, ['none', 'tls', 'ssl'], true)) {
            $errors[] = 'SMTP 加密方式不正确';
        }
        if ($smtpPort < 1 || $smtpPort > 65535) {
            $errors[] = 'SMTP 端口范围在 1-65535';
        }

        if ($smtpEnabled === '1') {
            if ($smtpHost === '' || $smtpUsername === '') {
                $errors[] = '启用 SMTP 时需填写 Host 和用户名';
            }
            if ($smtpFromEmail !== '' && !filter_var($smtpFromEmail, FILTER_VALIDATE_EMAIL)) {
                $errors[] = '发件人邮箱格式不正确';
            }
            if ($smtpNotifyEmail !== '' && !filter_var($smtpNotifyEmail, FILTER_VALIDATE_EMAIL)) {
                $errors[] = '通知收件人邮箱格式不正确';
            }
        }

        if (!$errors) {
            try {
                $savedSmtpPassword = (string) ($settingService->get('smtp_password', '') ?? '');
                $finalSmtpPassword = trim($smtpPassword) !== '' ? $smtpPassword : $savedSmtpPassword;
                $isUnchanged = $isUnchangedSetting($settingService, 'smtp_enabled', $smtpEnabled)
                    && $isUnchangedSetting($settingService, 'smtp_review_result_enabled', $smtpReviewResultEnabled)
                    && $isUnchangedSetting($settingService, 'smtp_host', $smtpHost)
                    && $isUnchangedSetting($settingService, 'smtp_port', (string) $smtpPort)
                    && $isUnchangedSetting($settingService, 'smtp_encryption', $smtpEnc)
                    && $isUnchangedSetting($settingService, 'smtp_username', $smtpUsername)
                    && $isUnchangedSetting($settingService, 'smtp_from_email', $smtpFromEmail)
                    && $isUnchangedSetting($settingService, 'smtp_from_name', $smtpFromName)
                    && $isUnchangedSetting($settingService, 'smtp_notify_email', $smtpNotifyEmail)
                    && $isUnchangedSetting($settingService, 'smtp_password', $finalSmtpPassword);
                if ($isUnchanged) {
                    $_SESSION['flash_success'] = '未进行任何修改';
                    header('Location: ' . $redirectUrl);
                    exit;
                }
                $settingService->set('smtp_enabled', $smtpEnabled);
                $settingService->set('smtp_review_result_enabled', $smtpReviewResultEnabled);
                $settingService->set('smtp_host', $smtpHost);
                $settingService->set('smtp_port', (string) $smtpPort);
                $settingService->set('smtp_encryption', $smtpEnc);
                $settingService->set('smtp_username', $smtpUsername);
                if (trim($smtpPassword) !== '') {
                    $settingService->set('smtp_password', $smtpPassword);
                }
                $settingService->set('smtp_from_email', $smtpFromEmail);
                $settingService->set('smtp_from_name', $smtpFromName);
                $settingService->set('smtp_notify_email', $smtpNotifyEmail);

                $_SESSION['flash_success'] = '设置保存成功';
                header('Location: ' . $redirectUrl);
                exit;
            } catch (Throwable $throwable) {
                $reportThrowable($throwable);
                $errors[] = '保存设置失败，请稍后重试';
            }
        }

        if ($isAjax && $isTest) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => implode('；', $errors), 'type' => 'error']);
            exit;
        }
    } elseif ($settingsTab === 'attachment') {
        // 头像设置
        $avatarMaxSizePixel = (int) ($_POST['avatar_max_size_pixel'] ?? 200);
        $avatarMaxSize = (int) ($_POST['avatar_max_size'] ?? 2);
        if ($avatarMaxSizePixel < 50 || $avatarMaxSizePixel > 1000) {
            $errors[] = '头像最大尺寸需在 50-1000 像素之间';
        }
        if ($avatarMaxSize < 1 || $avatarMaxSize > 10) {
            $errors[] = '头像最大文件大小需在 1-10 MB 之间';
        }

        // 图像附件设置
        $imageForceCompress = isset($_POST['image_force_compress']) ? '1' : '0';
        $imageMaxSizePixel = (int) ($_POST['image_max_size_pixel'] ?? 1920);
        $imageThumbSize = (int) ($_POST['image_thumb_size'] ?? 300);
        $imageQuality = (int) ($_POST['image_quality'] ?? 85);
        if ($imageMaxSizePixel < 100 || $imageMaxSizePixel > 5000) {
            $errors[] = '图片压缩后最大尺寸需在 100-5000 像素之间';
        }
        if ($imageThumbSize < 50 || $imageThumbSize > 1000) {
            $errors[] = '缩略图尺寸需在 50-1000 像素之间';
        }
        if ($imageQuality < 1 || $imageQuality > 100) {
            $errors[] = '图片压缩质量需在 1-100 之间';
        }

        // 视频附件设置
        $videoMaxSize = (int) ($_POST['video_max_size'] ?? 500);
        $videoFormats = isset($_POST['video_formats']) && is_array($_POST['video_formats']) ? $_POST['video_formats'] : [];
        $videoAllowedFormats = !empty($videoFormats) ? implode(',', array_filter($videoFormats, 'strval')) : 'mp4,webm,ogg';
        $videoCustomFormats = trim((string) ($_POST['video_custom_formats'] ?? ''));
        if ($videoMaxSize < 1 || $videoMaxSize > 2048) {
            $errors[] = '视频最大允许上传大小需在 1-2048 MB 之间';
        }

        // 音频附件设置
        $audioMaxSize = (int) ($_POST['audio_max_size'] ?? 50);
        $audioFormats = isset($_POST['audio_formats']) && is_array($_POST['audio_formats']) ? $_POST['audio_formats'] : [];
        $audioAllowedFormats = !empty($audioFormats) ? implode(',', array_filter($audioFormats, 'strval')) : 'mp3,wav,ogg';
        $audioCustomFormats = trim((string) ($_POST['audio_custom_formats'] ?? ''));
        if ($audioMaxSize < 1 || $audioMaxSize > 500) {
            $errors[] = '音频最大允许上传大小需在 1-500 MB 之间';
        }

        // 全站全景切片队列设置
        $panoGlobalQueueEnabled = isset($_POST['pano_global_queue_enabled']) ? '1' : '0';
        $panoGlobalQueueConcurrency = (int) ($_POST['pano_global_queue_concurrency'] ?? 1);
        if ($panoGlobalQueueConcurrency < 1 || $panoGlobalQueueConcurrency > 8) {
            $errors[] = '全景切片并发数量需在 1-8 之间';
        }

        if (!$errors) {
            try {
                $isUnchanged = $isUnchangedSetting($settingService, 'avatar_max_size_pixel', (string) $avatarMaxSizePixel)
                    && $isUnchangedSetting($settingService, 'avatar_max_size', (string) $avatarMaxSize)
                    && $isUnchangedSetting($settingService, 'image_force_compress', $imageForceCompress)
                    && $isUnchangedSetting($settingService, 'image_max_size_pixel', (string) $imageMaxSizePixel)
                    && $isUnchangedSetting($settingService, 'image_thumb_size', (string) $imageThumbSize)
                    && $isUnchangedSetting($settingService, 'image_quality', (string) $imageQuality)
                    && $isUnchangedSetting($settingService, 'video_max_size', (string) $videoMaxSize)
                    && $isUnchangedSetting($settingService, 'video_allowed_formats', $videoAllowedFormats)
                    && $isUnchangedSetting($settingService, 'video_custom_formats', $videoCustomFormats)
                    && $isUnchangedSetting($settingService, 'audio_max_size', (string) $audioMaxSize)
                    && $isUnchangedSetting($settingService, 'audio_allowed_formats', $audioAllowedFormats)
                    && $isUnchangedSetting($settingService, 'audio_custom_formats', $audioCustomFormats)
                    && $isUnchangedSetting($settingService, 'pano_global_queue_enabled', $panoGlobalQueueEnabled)
                    && $isUnchangedSetting($settingService, 'pano_global_queue_concurrency', (string) $panoGlobalQueueConcurrency);
                if ($isUnchanged) {
                    $_SESSION['flash_success'] = '未进行任何修改';
                    header('Location: ' . $redirectUrl);
                    exit;
                }
                // 保存头像设置
                $settingService->set('avatar_max_size_pixel', (string) $avatarMaxSizePixel);
                $settingService->set('avatar_max_size', (string) $avatarMaxSize);

                // 保存图像附件设置
                $settingService->set('image_force_compress', $imageForceCompress);
                $settingService->set('image_max_size_pixel', (string) $imageMaxSizePixel);
                $settingService->set('image_thumb_size', (string) $imageThumbSize);
                $settingService->set('image_quality', (string) $imageQuality);

                // 保存视频附件设置
                $settingService->set('video_max_size', (string) $videoMaxSize);
                $settingService->set('video_allowed_formats', $videoAllowedFormats);
                $settingService->set('video_custom_formats', $videoCustomFormats);

                // 保存音频附件设置
                $settingService->set('audio_max_size', (string) $audioMaxSize);
                $settingService->set('audio_allowed_formats', $audioAllowedFormats);
                $settingService->set('audio_custom_formats', $audioCustomFormats);

                // 保存全站全景切片队列设置
                $settingService->set('pano_global_queue_enabled', $panoGlobalQueueEnabled);
                $settingService->set('pano_global_queue_concurrency', (string) $panoGlobalQueueConcurrency);

                $_SESSION['flash_success'] = '设置保存成功';
                header('Location: ' . $redirectUrl);
                exit;
            } catch (Throwable $throwable) {
                $reportThrowable($throwable);
                $errors[] = '保存设置失败，请稍后重试';
            }
        }
    }

    if (!empty($errors)) {
        $_SESSION['flash_errors'] = $errors;
        header('Location: ' . $redirectUrl);
        exit;
    }
}
}

if ($dbError) {
    $modalMessage = $dbError;
    $modalType = 'error';
    $modalTitle = '错误';
}

if ($errors && !$suppressModal) {
    $modalMessage = implode('；', $errors);
    $modalType = 'error';
    $modalTitle = '错误';
}

if ($successMessage && !$modalMessage && !$suppressModal) {
    $modalMessage = $successMessage;
    if ($successMessage === '未进行任何修改') {
        $modalType = 'info';
        $modalTitle = '提示';
    } else {
        $modalType = 'success';
        $modalTitle = '成功';
    }
}

$workbenchStorageUsage = ['total' => 0, 'pano-image' => 0, 'image' => 0, 'video' => 0, 'audio' => 0, 'article' => 0];
if ($path === '/workbench' && $currentUser && $contentService instanceof WorkbenchContentService) {
    try {
        $usageCacheKey = 'workbench_storage_usage_' . (int) $currentUser['id'];
        $usageCacheTtl = 30;
        $shouldUseUsageCache = !$isAjaxRequest();
        $usageCached = $_SESSION[$usageCacheKey] ?? null;
        if ($shouldUseUsageCache && is_array($usageCached) && isset($usageCached['ts'], $usageCached['data']) && (time() - (int) $usageCached['ts'] < $usageCacheTtl)) {
            $workbenchStorageUsage = is_array($usageCached['data']) ? $usageCached['data'] : $workbenchStorageUsage;
        } else {
            $workbenchStorageUsage = $contentService->getUserStorageUsage((int) $currentUser['id']);
            if ($shouldUseUsageCache) {
                $_SESSION[$usageCacheKey] = [
                    'ts' => time(),
                    'data' => $workbenchStorageUsage,
                ];
            }
        }
    } catch (Throwable $throwable) {
        $workbenchStorageUsage = ['total' => 0, 'pano-image' => 0, 'image' => 0, 'video' => 0, 'audio' => 0, 'article' => 0];
    }
}

$workbenchStorageLimitBytes = 0;
$workbenchStorageLimitGb = 0.0;
if ($path === '/workbench' && $currentUser && $userService instanceof UserService) {
    try {
        $groupInfo = $userService->getGroupById((int) ($currentUser['group_id'] ?? 0));
        $workbenchStorageLimitGb = max(0, round((float) ($groupInfo['storage_limit_gb'] ?? 0), 2));
        $workbenchStorageLimitBytes = $workbenchStorageLimitGb > 0 ? (int) round($workbenchStorageLimitGb * 1024 * 1024 * 1024) : 0;
    } catch (Throwable $throwable) {
        $workbenchStorageLimitBytes = 0;
        $workbenchStorageLimitGb = 0.0;
    }
}

$resolvedRoute = ViewResolver::resolve($path, is_array($currentUser) ? $currentUser : null, __DIR__);
if (!empty($resolvedRoute['redirect_route'])) {
    $resolvedErrors = is_array($resolvedRoute['flash_errors'] ?? null) ? $resolvedRoute['flash_errors'] : [];
    if ($resolvedErrors) {
        $_SESSION['flash_errors'] = $resolvedErrors;
    }
    header('Location: ' . $routeUrl((string) $resolvedRoute['redirect_route']));
    exit;
}
$viewFile = is_string($resolvedRoute['view_file'] ?? null) ? $resolvedRoute['view_file'] : null;
$enableStylePreloadGuard = true;
$externalPreconnectOrigins = [];
foreach ([
    $tailwindBrowserUrl ?? '',
    $tailwindBrowserBackupUrl ?? '',
    $fontAwesomeCssUrl ?? '',
    $fontAwesomeBackupCssUrl ?? '',
    $tiptapModuleBaseUrl ?? '',
    $tiptapModuleBackupBaseUrl ?? '',
] as $preconnectCandidate) {
    $candidate = trim((string) $preconnectCandidate);
    if ($candidate === '' || !preg_match('#^https?://#i', $candidate)) {
        continue;
    }
    $parts = parse_url($candidate);
    if (empty($parts['scheme']) || empty($parts['host'])) {
        continue;
    }
    $origin = $parts['scheme'] . '://' . $parts['host'];
    if (!empty($parts['port'])) {
        $origin .= ':' . $parts['port'];
    }
    $externalPreconnectOrigins[$origin] = true;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php foreach (array_keys($externalPreconnectOrigins) as $preconnectOrigin): ?>
        <link rel="preconnect" href="<?php echo htmlspecialchars($preconnectOrigin, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endforeach; ?>
    <title><?php echo htmlspecialchars($siteSettings['site_name'] ?? '用户系统', ENT_QUOTES, 'UTF-8'); ?></title>
    <?php if (!empty($siteSettings['site_icon'])): ?>
        <link rel="icon" href="<?php echo htmlspecialchars($siteSettings['site_icon'], ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <script>
    (function(){
        try {
            var theme = localStorage.getItem('site_theme_mode') || 'auto';
            if (theme === 'dark' || (theme === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        } catch(e) {}
    })();
    </script>
    <?php if ($enableStylePreloadGuard): ?>
    <style id="tw-preload-style">html{background:#f9fafb}html.dark{background:#0f172a}body{visibility:hidden!important}body.tw-style-ready{visibility:visible!important}</style>
    <script>
    (function(){
        var startedAt = Date.now();
        var maxWait = 1500;
        var revealed = false;
        var reveal = function(){
            if (revealed) return;
            if (!document.body) return;
            revealed = true;
            document.body.classList.add('tw-style-ready');
            var preloadStyle = document.getElementById('tw-preload-style');
            if (preloadStyle && preloadStyle.parentNode) {
                preloadStyle.parentNode.removeChild(preloadStyle);
            }
        };
        var isReady = function(){
            if (!document.body) return false;
            var probe = document.createElement('div');
            probe.className = 'hidden';
            probe.style.position = 'absolute';
            probe.style.visibility = 'hidden';
            document.body.appendChild(probe);
            var ready = window.getComputedStyle(probe).display === 'none';
            document.body.removeChild(probe);
            return ready;
        };
        var waitReady = function(){
            if (isReady() || Date.now() - startedAt >= maxWait) {
                reveal();
                return;
            }
            setTimeout(waitReady, 16);
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', waitReady);
        } else {
            waitReady();
        }
        window.addEventListener('load', reveal, { once: true });
    })();
    </script>
    <?php endif; ?>
    <noscript><style>body{visibility:visible!important;opacity:1!important}</style></noscript>
    <?php include __DIR__ . '/../views/partials/assets.php'; ?>
</head>
<?php
    $bodyClass = 'bg-gradient-to-br from-gray-50 to-gray-100 text-gray-800 min-h-screen flex flex-col';
    $bodyStyle = 'margin: 0; min-height: 100vh; display: flex; flex-direction: column;';
    if ($path === '/settings' || $path === '/users' || $path === '/profile') {
        $bodyClass = 'bg-gradient-to-br from-gray-50 to-gray-100 text-gray-800 h-[100dvh] overflow-hidden flex flex-col';
        $bodyStyle = 'margin: 0; height: 100vh; height: 100dvh; display: flex; flex-direction: column; overflow: hidden;';
    }
    $pageRouteName = 'default';
    if ($path === '/') {
        $pageRouteName = 'home';
    } elseif ($path === '/community') {
        $pageRouteName = 'community';
    } elseif ($path === '/search') {
        $pageRouteName = 'search';
    } elseif ($path === '/settings') {
        $pageRouteName = 'settings';
    } elseif ($path === '/users') {
        $pageRouteName = 'users';
    } elseif ($path === '/profile') {
        $pageRouteName = 'profile';
    } elseif ($path === '/workbench') {
        $pageRouteName = 'workbench';
    } elseif ($path === '/article/view') {
        $pageRouteName = 'article-view';
    }
?>
<body class="<?php echo ($enableStylePreloadGuard ? 'tw-style-pending ' : '') . $bodyClass; ?>" style="<?php echo $bodyStyle; ?>" data-page-route="<?php echo htmlspecialchars($pageRouteName, ENT_QUOTES, 'UTF-8'); ?>">
    <style type="text/tailwindcss">
        @layer base {
            /* 暗黑模式全站样式映射 */
            html.dark {
                color-scheme: dark;
            }
            .dark body {
                background-color: #0f172a !important;
                color: #f3f4f6 !important;
            }
            
            /* 背景色映射 */
            .dark .bg-white {
                background-color: #1e293b !important;
            }
            .dark .bg-white\/90,
            .dark .bg-white.bg-opacity-90 {
                background-color: rgba(30, 41, 59, 0.9) !important;
            }
            .dark .bg-gray-50 {
                background-color: #0f172a !important;
            }
            .dark .bg-gray-100 {
                background-color: #1e293b !important;
            }
            .dark .bg-gray-200 {
                background-color: #334155 !important;
            }
            .dark .bg-gray-300 {
                background-color: #475569 !important;
            }
            
            /* Hover 背景映射 */
            .dark .hover\:bg-gray-50:hover {
                background-color: #1e293b !important;
            }
            .dark .hover\:bg-gray-50\/50:hover {
                background-color: rgba(30, 41, 59, 0.9) !important;
            }
            .dark .hover\:bg-blue-50\/30:hover {
                background-color: rgba(51, 65, 85, 0.9) !important;
            }
            .dark .bg-blue-50\/50 {
                background-color: rgba(51, 65, 85, 0.88) !important;
            }
            .dark .hover\:bg-gray-100:hover {
                background-color: #334155 !important;
            }
            .dark .hover\:bg-gray-200:hover {
                background-color: #475569 !important;
            }
            .dark .hover\:bg-white:hover {
                background-color: #334155 !important;
            }
            
            /* 文本颜色映射 */
            .dark .text-gray-900,
            .dark .text-gray-800 {
                color: #f8fafc !important;
            }
            .dark .text-gray-700 {
                color: #f1f5f9 !important;
            }
            .dark .text-gray-600 {
                color: #cbd5e1 !important;
            }
            .dark .text-gray-500 {
                color: #94a3b8 !important;
            }
            
            /* 边框和分割线映射 */
            .dark .border-gray-100,
            .dark .border-gray-200,
            .dark .border-gray-300 {
                border-color: #334155 !important;
            }
            .dark .border-gray-200\/80 {
                border-color: rgba(51, 65, 85, 0.8) !important;
            }
            /* 兼容 Tailwind 不同版本的 divide-y 生成方式，修正列表首项下方白线 */
            .dark .divide-y > :not(:last-child) {
                border-bottom-color: #334155 !important;
            }
            .dark .divide-gray-100 > :not([hidden]) ~ :not([hidden]),
            .dark .divide-gray-200 > :not([hidden]) ~ :not([hidden]) {
                border-color: #334155 !important;
            }
            
            /* 渐变色映射 */
            .dark .from-gray-50 {
                --tw-gradient-from: #0f172a var(--tw-gradient-from-position) !important;
            }
            .dark .to-gray-100 {
                --tw-gradient-to: #1e293b var(--tw-gradient-to-position) !important;
            }
            .dark .from-white {
                --tw-gradient-from: #1e293b var(--tw-gradient-from-position) !important;
            }
            
            /* 特殊高亮块映射 (如蓝色的标签/数值显示) */
            .dark .bg-blue-50 {
                background-color: rgba(59, 130, 246, 0.15) !important;
            }
            .dark .bg-blue-100 {
                background-color: rgba(59, 130, 246, 0.2) !important;
            }
            .dark .border-blue-100 {
                border-color: rgba(59, 130, 246, 0.24) !important;
            }
            .dark .border-blue-200\/50 {
                border-color: rgba(59, 130, 246, 0.22) !important;
            }
            .dark .text-blue-600 {
                color: #60a5fa !important;
            }
            .dark .text-blue-800 {
                color: #93c5fd !important;
            }
            .dark .hover\:bg-blue-100:hover {
                background-color: rgba(59, 130, 246, 0.24) !important;
            }
            .dark .bg-emerald-50 {
                background-color: rgba(16, 185, 129, 0.14) !important;
            }
            .dark .bg-emerald-100 {
                background-color: rgba(16, 185, 129, 0.2) !important;
            }
            .dark .text-emerald-600 {
                color: #34d399 !important;
            }
            .dark .text-emerald-800 {
                color: #a7f3d0 !important;
            }
            .dark .hover\:bg-emerald-100:hover {
                background-color: rgba(16, 185, 129, 0.24) !important;
            }
            .dark .bg-green-50 {
                background-color: rgba(34, 197, 94, 0.14) !important;
            }
            .dark .bg-green-100 {
                background-color: rgba(34, 197, 94, 0.2) !important;
            }
            .dark .border-green-100 {
                border-color: rgba(34, 197, 94, 0.24) !important;
            }
            .dark .text-green-600 {
                color: #4ade80 !important;
            }
            .dark .text-green-800 {
                color: #bbf7d0 !important;
            }
            .dark .hover\:bg-green-100:hover {
                background-color: rgba(34, 197, 94, 0.24) !important;
            }
            .dark .bg-yellow-50 {
                background-color: rgba(234, 179, 8, 0.14) !important;
            }
            .dark .bg-yellow-100 {
                background-color: rgba(234, 179, 8, 0.2) !important;
            }
            .dark .text-yellow-600 {
                color: #facc15 !important;
            }
            .dark .text-yellow-800 {
                color: #fde68a !important;
            }
            .dark .hover\:bg-yellow-100:hover {
                background-color: rgba(234, 179, 8, 0.24) !important;
            }
            .dark .bg-red-50 {
                background-color: rgba(239, 68, 68, 0.14) !important;
            }
            .dark .bg-red-100 {
                background-color: rgba(239, 68, 68, 0.2) !important;
            }
            .dark .text-red-500 {
                color: #f87171 !important;
            }
            .dark .text-red-800 {
                color: #fecaca !important;
            }
            .dark .hover\:bg-red-100:hover {
                background-color: rgba(239, 68, 68, 0.24) !important;
            }
            .dark .bg-orange-50 {
                background-color: rgba(249, 115, 22, 0.14) !important;
            }
            .dark .bg-orange-100 {
                background-color: rgba(249, 115, 22, 0.2) !important;
            }
            .dark .text-orange-600 {
                color: #fb923c !important;
            }
            .dark .text-orange-700 {
                color: #fdba74 !important;
            }
            .dark .hover\:bg-orange-100:hover {
                background-color: rgba(249, 115, 22, 0.24) !important;
            }
            .dark .bg-indigo-50 {
                background-color: rgba(99, 102, 241, 0.14) !important;
            }
            .dark .bg-indigo-100 {
                background-color: rgba(99, 102, 241, 0.2) !important;
            }
            .dark .border-indigo-100 {
                border-color: rgba(99, 102, 241, 0.24) !important;
            }
            .dark .text-indigo-600 {
                color: #818cf8 !important;
            }
            .dark .text-indigo-700 {
                color: #a5b4fc !important;
            }
            .dark .hover\:bg-indigo-100:hover {
                background-color: rgba(99, 102, 241, 0.24) !important;
            }
            .dark .bg-purple-50 {
                background-color: rgba(168, 85, 247, 0.14) !important;
            }
            .dark .bg-purple-100 {
                background-color: rgba(168, 85, 247, 0.2) !important;
            }
            .dark .text-purple-600 {
                color: #c084fc !important;
            }
            .dark .text-purple-800 {
                color: #e9d5ff !important;
            }
            .dark .bg-amber-50 {
                background-color: rgba(245, 158, 11, 0.14) !important;
            }
            .dark .bg-amber-100 {
                background-color: rgba(245, 158, 11, 0.2) !important;
            }
            .dark .text-amber-600 {
                color: #fbbf24 !important;
            }
            .dark .text-amber-700 {
                color: #fcd34d !important;
            }
            .dark .border-amber-100 {
                border-color: rgba(245, 158, 11, 0.28) !important;
            }
            .dark .bg-rose-50 {
                background-color: rgba(244, 63, 94, 0.14) !important;
            }
            .dark .text-rose-600 {
                color: #fb7185 !important;
            }
            .dark .bg-teal-50 {
                background-color: rgba(20, 184, 166, 0.14) !important;
            }
            .dark .text-teal-600 {
                color: #2dd4bf !important;
            }

            /* 设置页开关：夜间模式增强开/关对比度 */
            .dark #settings-page label.flex.items-center.justify-between.bg-gray-50 {
                background-color: rgba(15, 23, 42, 0.72) !important;
            }
            .dark #settings-page label.flex.items-center.justify-between.bg-gray-50:hover {
                background-color: rgba(30, 41, 59, 0.92) !important;
            }
            .dark #settings-page input.peer[type="checkbox"] + div.w-11.h-6 {
                background-color: #334155 !important;
                border: 1px solid rgba(148, 163, 184, 0.28) !important;
                box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.55) !important;
                transition: background-color 180ms ease, border-color 180ms ease, box-shadow 180ms ease !important;
            }
            .dark #settings-page input.peer[type="checkbox"] + div.w-11.h-6::after {
                background-color: #e2e8f0 !important;
                border-color: rgba(148, 163, 184, 0.42) !important;
                box-shadow: 0 1px 3px rgba(2, 6, 23, 0.45) !important;
            }
            .dark #settings-page input.peer[type="checkbox"]:checked + div.w-11.h-6 {
                background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%) !important;
                border-color: rgba(96, 165, 250, 0.68) !important;
                box-shadow: 0 0 0 1px rgba(59, 130, 246, 0.14), 0 8px 18px -10px rgba(59, 130, 246, 0.7) !important;
            }
            .dark #settings-page input.peer[type="checkbox"]:checked + div.w-11.h-6::after {
                background-color: #ffffff !important;
                border-color: rgba(255, 255, 255, 0.78) !important;
                box-shadow: 0 2px 6px rgba(37, 99, 235, 0.28) !important;
            }
            .dark #settings-page input.peer[type="checkbox"]:focus + div.w-11.h-6 {
                box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.18), inset 0 1px 2px rgba(15, 23, 42, 0.45) !important;
            }
            .dark #settings-page input.peer[type="checkbox"]:disabled + div.w-11.h-6 {
                opacity: 0.55 !important;
                filter: saturate(0.75) !important;
            }
            .dark #settings-page .rounded-2xl.border.border-gray-200.bg-white.overflow-hidden,
            .dark #settings-page .rounded-xl.border.border-gray-200.bg-white,
            .dark #confirm-modal > div.bg-white,
            .dark #icon-picker-modal > div.bg-white,
            .dark #panorama-rewrite-rules-modal > div.bg-white {
                background-color: #162338 !important;
                border-color: #334155 !important;
            }
            .dark #settings-page .bg-gray-50\/70,
            .dark #settings-page .bg-gray-50\/60,
            .dark #settings-page .bg-white\/70,
            .dark #settings-page .bg-white\/60 {
                background-color: rgba(30, 41, 59, 0.86) !important;
            }
            .dark #settings-page .border-gray-200\/70 {
                border-color: rgba(71, 85, 105, 0.72) !important;
            }
            .dark #settings-page .border-amber-200 {
                border-color: rgba(245, 158, 11, 0.34) !important;
            }
            .dark #settings-page .bg-amber-50\/70 {
                background-color: rgba(120, 53, 15, 0.34) !important;
            }
            .dark #settings-page .text-amber-800 {
                color: #fde68a !important;
            }
            .dark #settings-page .group.block.w-full.cursor-pointer.rounded-xl.border.border-gray-200.bg-white:hover,
            .dark #settings-page .inline-flex.items-center.gap-2.px-3.py-1\.5.rounded-lg.border.border-gray-200.bg-white.text-sm.font-medium.text-gray-700.hover\:bg-gray-50:hover {
                background-color: rgba(30, 41, 59, 0.96) !important;
            }
            .dark #settings-page [data-permalink-item] {
                box-shadow: inset 0 0 0 1px rgba(71, 85, 105, 0.42) !important;
            }
            .dark #confirm-modal .bg-gray-100,
            .dark #icon-picker-modal .bg-gray-100,
            .dark #panorama-rewrite-rules-modal .bg-gray-100 {
                background-color: rgba(30, 41, 59, 0.94) !important;
            }
            .dark #panorama-rewrite-rules-modal pre.bg-gray-50,
            .dark #panorama-rewrite-rules-modal pre.bg-gray-50\/70 {
                background-color: #0f172a !important;
                border-color: #334155 !important;
            }
            .dark #panorama-dialog-panel > .bg-gray-50\/50,
            .dark #tw-media-panel-panorama-project > .bg-gray-50\/50,
            .dark #tw-article-action-panel > .bg-gray-50\/50,
            .dark [id^="tw-media-panel-"] > .bg-gray-50\/50,
            .dark #panorama-project-action-panel > .bg-gray-50\/50 {
                background: linear-gradient(180deg, rgba(30, 41, 59, 0.92) 0%, rgba(24, 35, 56, 0.88) 100%) !important;
                border-bottom-color: rgba(71, 85, 105, 0.72) !important;
            }
            .dark #panorama-dialog-panel > .bg-gray-50\/50 h3,
            .dark #tw-media-panel-panorama-project > .bg-gray-50\/50 h3,
            .dark #tw-article-action-panel > .bg-gray-50\/50 h3,
            .dark [id^="tw-media-panel-"] > .bg-gray-50\/50 h3,
            .dark #panorama-project-action-panel > .bg-gray-50\/50 h3 {
                color: #f8fafc !important;
                letter-spacing: 0.01em;
            }
            .dark #panorama-dialog-panel > .bg-gray-50\/50 button,
            .dark #tw-media-panel-panorama-project > .bg-gray-50\/50 button,
            .dark #tw-article-action-panel > .bg-gray-50\/50 button,
            .dark [id^="tw-media-panel-"] > .bg-gray-50\/50 button,
            .dark #panorama-project-action-panel > .bg-gray-50\/50 button {
                color: #94a3b8 !important;
            }
            .dark #panorama-dialog-panel > .bg-gray-50\/50 button:hover,
            .dark #tw-media-panel-panorama-project > .bg-gray-50\/50 button:hover,
            .dark #tw-article-action-panel > .bg-gray-50\/50 button:hover,
            .dark [id^="tw-media-panel-"] > .bg-gray-50\/50 button:hover,
            .dark #panorama-project-action-panel > .bg-gray-50\/50 button:hover {
                background-color: rgba(51, 65, 85, 0.92) !important;
                color: #e2e8f0 !important;
            }
            
            /* 特殊组件覆盖 */
            .dark .shadow-sm {
                box-shadow: none !important;
            }
            .dark .shadow-md,
            .dark .shadow-lg,
            .dark .shadow-xl {
                box-shadow: 0 10px 24px -12px rgba(2, 6, 23, 0.42), 0 6px 12px -8px rgba(2, 6, 23, 0.3) !important;
            }
            /* 表格适配 */
            .dark table th {
                background-color: #1e293b !important;
                color: #cbd5e1 !important;
                border-bottom-color: #334155 !important;
            }
            .dark table td {
                border-bottom-color: #334155 !important;
                color: #e2e8f0 !important;
            }
            .dark table tbody > tr + tr > td {
                border-top-color: #334155 !important;
            }
            .dark table tr:hover td {
                background-color: #334155 !important;
            }
            .dark input[type="checkbox"][name="selected_ids[]"],
            .dark input[type="checkbox"][name="selected_folder_ids[]"] {
                background-color: #0f172a !important;
                border-color: #475569 !important;
                color: #60a5fa !important;
                box-shadow: inset 0 1px 2px rgba(2, 6, 23, 0.45) !important;
            }
            .dark input[type="checkbox"][name="selected_ids[]"]:checked,
            .dark input[type="checkbox"][name="selected_folder_ids[]"]:checked {
                background-color: #3b82f6 !important;
                border-color: #60a5fa !important;
                color: #ffffff !important;
                box-shadow: 0 0 0 1px rgba(59, 130, 246, 0.22), 0 4px 12px -6px rgba(59, 130, 246, 0.65) !important;
            }
            .dark input[type="checkbox"][name="selected_ids[]"]:focus,
            .dark input[type="checkbox"][name="selected_folder_ids[]"]:focus {
                outline: none !important;
                box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.16) !important;
            }
            
            /* 表单输入框适配 */
            .dark input[type="text"],
            .dark input[type="email"],
            .dark input[type="password"],
            .dark input[type="number"],
            .dark select,
            .dark textarea {
                background-color: #0f172a !important;
                border-color: #334155 !important;
                color: #f1f5f9 !important;
            }
            .dark input:focus,
            .dark select:focus,
            .dark textarea:focus {
                border-color: #3b82f6 !important;
                box-shadow: 0 0 0 1px #3b82f6 !important;
            }
            
            /* Footer 特殊适配 */
            .dark footer,
            .dark .bg-gray-200.mt-auto {
                background-color: #1e293b !important;
                color: #94a3b8 !important;
            }
            /* 左侧边栏和下拉菜单适配 */
            .dark .border-gray-100 {
                border-color: #1e293b !important;
            }
            .dark [data-dropdown-root] > div,
            .dark aside,
            .dark .w-64.bg-white {
                background-color: #1e293b !important;
                border-color: #334155 !important;
            }
             [data-top-nav-links] {
                 position: relative;
                 isolation: isolate;
             }
             [data-top-nav-links] [data-top-nav-highlight] {
                 position: absolute;
                 left: 0;
                 top: 0;
                 --top-nav-highlight-x: 0px;
                 --top-nav-highlight-y: 0px;
                 width: 0;
                 height: 0;
                 border-radius: 0.75rem;
                 background-color: rgba(59, 130, 246, 0.1);
                 box-shadow: 0 10px 24px -18px rgba(59, 130, 246, 0.35);
                 opacity: 0;
                 pointer-events: none;
                 z-index: 0;
                 transform: translate(var(--top-nav-highlight-x), var(--top-nav-highlight-y)) scale(1);
                 transform-origin: center center;
                 transition: none;
             }
             [data-top-nav-links][data-top-nav-ready="1"] [data-top-nav-highlight] {
                 transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), width 0.28s cubic-bezier(0.22, 1, 0.36, 1), height 0.28s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.2s ease;
             }
             [data-top-nav-links] [data-top-nav-item] {
                 position: relative;
                 z-index: 1;
                 background-color: transparent !important;
             }
             [data-top-nav-links] [data-top-nav-item].top-nav-item-pop {
                 animation: top-nav-item-pop 0.34s cubic-bezier(0.22, 1, 0.36, 1);
                 transform-origin: center center;
             }
             [data-top-nav-links] [data-top-nav-highlight].top-nav-highlight-pop {
                 animation: top-nav-highlight-pop 0.34s cubic-bezier(0.22, 1, 0.36, 1);
                 transform-origin: center center;
             }
             @keyframes top-nav-item-pop {
                 0% { transform: scale(1); }
                 45% { transform: scale(1.08); }
                 100% { transform: scale(1); }
             }
             @keyframes top-nav-highlight-pop {
                 0% { transform: translate(var(--top-nav-highlight-x), var(--top-nav-highlight-y)) scale(1); }
                 45% { transform: translate(var(--top-nav-highlight-x), var(--top-nav-highlight-y)) scale(1.08); }
                 100% { transform: translate(var(--top-nav-highlight-x), var(--top-nav-highlight-y)) scale(1); }
             }
             .dark [data-top-nav-links] [data-top-nav-highlight] {
                 background-color: rgba(59, 130, 246, 0.14);
                 box-shadow: 0 12px 26px -20px rgba(59, 130, 246, 0.3);
             }
             .dark [data-top-nav-links] > a.text-primary,
             .dark [data-top-nav-links] > [data-dropdown-root] > button.text-primary,
             .dark [data-top-nav-links] > a:hover,
             .dark [data-top-nav-links] > [data-dropdown-root] > button:hover {
                 background-color: transparent !important;
             }
            <?php include __DIR__ . '/../views/partials/theme_mode_banner_styles.php'; ?>
             .dark #top-nav-mobile-panel a.bg-primary\/10,
            .dark aside a.bg-primary\/10,
            .dark aside button.bg-primary\/10,
             .dark #top-nav-mobile-panel a.hover\:bg-gray-50:hover,
             .dark #top-nav-mobile-panel button.hover\:bg-gray-50:hover,
             .dark [data-dropdown-root] > button.hover\:bg-gray-50:hover,
             .dark [data-dropdown-root] [data-dropdown-panel] a.hover\:bg-gray-50:hover,
             .dark [data-dropdown-root] [data-dropdown-panel] button.hover\:bg-gray-50:hover,
            .dark aside a.hover\:bg-gray-50:hover,
            .dark aside button.hover\:bg-gray-50:hover,
            .dark aside div.hover\:bg-gray-100:hover,
            .dark [data-dropdown-root] > div a.hover\:bg-gray-50:hover,
            .dark [data-dropdown-root] > div button.hover\:bg-gray-50:hover {
                background-color: #475569 !important;
            }
            /* 按钮和操作栏特殊适配 (如全选/复制/新建文件夹等次要按钮) */
            .dark button.bg-white.border-gray-300,
            .dark button.min-\[1455px\]\:bg-white.min-\[1455px\]\:border-gray-300 {
                background-color: #1e293b !important;
                border-color: #334155 !important;
                color: #e2e8f0 !important;
            }
            .dark button.bg-white.border-gray-300:hover:not(:disabled),
            .dark button.min-\[1455px\]\:bg-white.min-\[1455px\]\:border-gray-300:hover:not(:disabled) {
                background-color: #334155 !important;
            }
            .dark button:disabled,
            .dark button.disabled\:opacity-40:disabled {
                opacity: 0.3 !important;
            }
            /* 全局操作条和容器背景 */
            .dark .bg-white.shadow-sm,
            .dark .bg-white.rounded-xl,
            .dark .bg-white.rounded-lg,
            .dark .bg-white.rounded-2xl {
                background-color: #1e293b !important;
                border-color: #334155 !important;
            }
             /* 仅社区页/搜索页项目卡片在暗黑模式下单独拉开层级，不影响首页探索作品 */
             .dark #home-projects-container .grid > a.group {
                 background-color: #22324a !important;
                 border-color: transparent !important;
                 box-shadow: 0 12px 28px -18px rgba(15, 23, 42, 0.85) !important;
             }
             .dark #home-projects-container .grid > a.group:hover {
                 background-color: #273a55 !important;
                 border-color: transparent !important;
                 box-shadow: 0 18px 36px -18px rgba(2, 6, 23, 0.95) !important;
             }
             .dark #home-projects-container .grid > a.group > .p-2\.5,
             .dark #home-projects-container .grid > a.group > .p-2\.5.sm\:p-3,
             .dark #home-projects-container .grid > a.group > .sm\:p-3 {
                 background-color: transparent !important;
             }
             .dark #home-projects-container > .text-center.bg-gray-50\/50 {
                 background-color: rgba(34, 50, 74, 0.72) !important;
                 border-color: rgba(71, 85, 105, 0.55) !important;
             }
             .dark #home-projects-container > .text-center.bg-gray-50\/50 .w-20.h-20.bg-white {
                 background-color: #1e293b !important;
                 border-color: #334155 !important;
             }
            .dark .text-gray-400 {
                color: #64748b !important;
            }
            
            /* 模态框和内部卡片适配 */
            .dark .bg-gray-50.rounded-xl,
            .dark .bg-gray-50.rounded-lg,
            .dark .bg-gray-100.rounded-xl,
            .dark .bg-gray-100.rounded-lg,
            .dark .bg-gray-50\/70,
            .dark .bg-gray-50\/80,
            .dark .panorama-view-range-card {
                background-color: #334155 !important;
                border-color: #475569 !important;
                color: #f1f5f9 !important;
            }
             .dark #article-root .bg-gray-50\/50.border-gray-100,
             .dark [id^="media-root-"] .bg-gray-50\/50.border-gray-100,
             .dark #panorama-project-root .bg-gray-50\/50.border-gray-100,
             .dark #panorama-media-root .bg-gray-50\/50.border-gray-100 {
                 background-color: rgba(30, 41, 59, 0.78) !important;
                 border-color: #334155 !important;
             }
            .dark .panorama-view-range-card .panorama-view-value-chip {
                background-color: transparent !important;
                border-color: #334155 !important;
            }
            .dark .panorama-view-range-card .panorama-view-value-chip__value {
                color: #f1f5f9 !important;
            }
            .dark .panorama-view-range-card .panorama-view-value-chip__label {
                color: #94a3b8 !important;
            }
            .dark .panorama-view-range-track {
                background-color: #475569 !important;
            }
            .dark .border-slate-200 {
                border-color: #334155 !important;
            }
            .dark .text-slate-800 {
                color: #f8fafc !important;
            }
            .dark .text-gray-500 {
                color: #94a3b8 !important;
            }
            .dark .text-gray-800 {
                color: #f8fafc !important;
            }
            .dark .text-gray-900 {
                color: #f8fafc !important;
            }
            /* 红色操作按钮 (如批量删除) */
            .dark .text-red-600 {
                color: #ef4444 !important;
            }
            .dark .hover\:bg-red-50:hover:not(:disabled) {
                background-color: rgba(239, 68, 68, 0.15) !important;
            }
            .dark .hover\:border-red-200:hover:not(:disabled) {
                border-color: rgba(239, 68, 68, 0.3) !important;
            }
            /* 进度条和边框颜色微调 */
            .dark .bg-gray-200.rounded-full {
                background-color: #334155 !important;
            }
            .dark .border-gray-200 {
                border-color: #334155 !important;
            }
            /* 工作台右上角操作栏按钮和容器适配，解决阴影粘连和连片问题 */
            .dark .tw-wide-dropdown {
                box-shadow: none !important;
                border: none !important;
                background: transparent !important;
            }
            .dark #article-root .tw-wide-dropdown button,
            .dark [id^="media-root-"] .tw-wide-dropdown button,
            .dark #panorama-project-root .tw-wide-dropdown button,
            .dark #panorama-media-root .tw-wide-dropdown button {
                box-shadow: none !important;
                background-color: #1e293b !important;
                border: 1px solid #334155 !important;
            }
            .dark #article-root .tw-wide-dropdown button:hover:not(:disabled),
            .dark [id^="media-root-"] .tw-wide-dropdown button:hover:not(:disabled),
            .dark #panorama-project-root .tw-wide-dropdown button:hover:not(:disabled),
            .dark #panorama-media-root .tw-wide-dropdown button:hover:not(:disabled) {
                background-color: #334155 !important;
                border-color: #475569 !important;
            }
            /* 全景编辑器右侧选项卡无边框适配 */
            .dark [data-editor-tab] {
                border-color: transparent !important;
            }
        }
        @layer utilities {
            .btn-primary {
                @apply bg-primary hover:bg-primary/90 text-white font-medium py-2 px-4 rounded-lg transition-colors;
            }
            .input-field {
                @apply w-full px-10 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all;
            }
        }
    </style>
    <?php if (!$isWorkbenchPage && !$isArticleViewPage): ?>
    <nav class="bg-white shadow-lg backdrop-blur-md bg-opacity-90 sticky top-0 z-50" style="flex-shrink: 0;">
        <div class="container mx-auto px-4">
            <div class="relative flex justify-between items-center py-3 sm:py-4">
                <a href="<?php echo htmlspecialchars($routeUrl('/'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center space-x-3 group">
                    <?php if (($siteSettings['site_logo_type'] ?? 'fa') === 'logo' && !empty($siteSettings['site_logo'])): ?>
                        <img src="<?php echo htmlspecialchars($siteSettings['site_logo'], ENT_QUOTES, 'UTF-8'); ?>" alt="logo" class="h-10 w-auto object-contain" />
                    <?php else: ?>
                        <div class="bg-gradient-to-r from-primary to-secondary w-10 h-10 rounded-lg flex items-center justify-center transition-transform duration-300 group-hover:rotate-12">
                            <i class="fa <?php echo htmlspecialchars($siteSettings['site_icon_fa'] ?? 'fa-lightbulb', ENT_QUOTES, 'UTF-8'); ?> text-white text-xl"></i>
                        </div>
                        <span class="block text-base sm:text-xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-primary to-secondary"><?php echo htmlspecialchars($siteSettings['site_name'] ?? '用户系统', ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                </a>
                <div class="flex items-center gap-2 min-[1050px]:hidden">
                    <?php $themeToggleVariant = 'mobile'; include __DIR__ . '/../views/partials/theme_mode_toggle.php'; ?>
                    <button type="button" class="cursor-pointer relative overflow-hidden inline-flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-full border border-gray-200/80 bg-gray-50/80 text-gray-500 backdrop-blur-sm transition-all duration-500 hover:border-primary/30 hover:bg-white hover:text-primary hover:shadow-[0_4px_15px_-3px_rgba(59,130,246,0.15)] group" id="top-nav-mobile-toggle" aria-expanded="false" aria-controls="top-nav-mobile-panel">
                        <div class="absolute inset-0 bg-gradient-to-tr from-primary/0 to-primary/0 group-hover:from-primary/5 group-hover:to-transparent transition-colors duration-500"></div>
                        <i class="fa-solid fa-bars text-[15px] relative z-10"></i>
                    </button>
                </div>
                <div class="hidden min-[1050px]:flex items-center space-x-2 lg:space-x-3" data-top-nav-links>
                    <span class="hidden md:block" data-top-nav-highlight aria-hidden="true"></span>
                    <a href="<?php echo htmlspecialchars($routeUrl('/'), ENT_QUOTES, 'UTF-8'); ?>" data-top-nav-item data-top-nav-key="home" data-current="<?php echo $path === '/' ? 'true' : 'false'; ?>" class="<?php echo $path === '/' ? 'text-primary font-bold' : 'text-gray-700 hover:text-primary'; ?> transition-colors font-medium inline-flex items-center gap-1.5 leading-none px-3 py-2 rounded-lg">
                        <i class="fa-solid fa-home text-primary text-base w-4 text-center inline-block"></i>
                        <span>首页</span>
                    </a>
                    <a href="<?php echo htmlspecialchars($routeUrl('/community'), ENT_QUOTES, 'UTF-8'); ?>" data-top-nav-item data-top-nav-key="community" data-current="<?php echo $path === '/community' ? 'true' : 'false'; ?>" class="<?php echo $path === '/community' ? 'text-primary font-bold' : 'text-gray-700 hover:text-primary'; ?> transition-colors font-medium inline-flex items-center gap-1.5 leading-none px-3 py-2 rounded-lg">
                        <i class="fa-solid fa-compass text-primary text-base w-4 text-center inline-block"></i>
                        <span>全景社区</span>
                    </a>
                    <a href="<?php echo htmlspecialchars($routeUrl('/search'), ENT_QUOTES, 'UTF-8'); ?>" data-top-nav-item data-top-nav-key="search" data-current="<?php echo $path === '/search' ? 'true' : 'false'; ?>" class="<?php echo $path === '/search' ? 'text-primary font-bold' : 'text-gray-700 hover:text-primary'; ?> transition-colors font-medium inline-flex items-center gap-1.5 leading-none px-3 py-2 rounded-lg">
                        <i class="fa-solid fa-magnifying-glass text-primary text-base w-4 text-center inline-block"></i>
                        <span>搜索</span>
                    </a>
                    <?php
                    // 判断用户是否有创作权限(create 权限)
                    $hasCreatePermission = $currentUser && (($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['create'] ?? false));
                    ?>
                    <?php if ($hasCreatePermission): ?>
                        <a href="<?php echo htmlspecialchars($routeUrl('/workbench', ['wb' => 'panorama']), ENT_QUOTES, 'UTF-8'); ?>" data-top-nav-item data-top-nav-key="create" data-current="<?php echo ($path === '/create' || $path === '/workbench') ? 'true' : 'false'; ?>" class="<?php echo ($path === '/create' || $path === '/workbench') ? 'text-primary font-bold' : 'text-gray-700 hover:text-primary'; ?> transition-colors font-medium inline-flex items-center gap-1.5 leading-none px-3 py-2 rounded-lg">
                            <i class="fa-solid fa-pencil text-primary text-base w-4 text-center inline-block"></i>
                            <span>开始创作</span>
                        </a>
                    <?php endif; ?>
                    <?php if ($currentUser): ?>
                        <?php
                        // 判断用户是否有工作台权限 (create 权限)
                        $hasWorkbenchPermission = ($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['create'] ?? false);
                        ?>
                        <?php if ($hasWorkbenchPermission): ?>
                        <!-- 有工作台权限的用户显示工作台菜单 -->
                        <div class="relative flex items-center pb-2 -mb-2" data-dropdown-root>
                            <button type="button" data-top-nav-item data-top-nav-key="workbench" data-current="<?php echo ($path === '/workbench' || $path === '/profile') ? 'true' : 'false'; ?>" class="cursor-pointer <?php echo ($path === '/workbench' || $path === '/profile') ? 'text-primary font-bold' : 'text-gray-700 hover:text-primary'; ?> transition-all duration-300 font-medium inline-flex items-center gap-1 leading-none px-3 py-2 rounded-lg m-0 bg-transparent border-0 align-middle" data-dropdown-trigger aria-expanded="false">
                                <i class="fa-solid fa-circle-user text-primary text-base w-4 text-center inline-block"></i>
                                <span>工作台</span>
                                <i class="fa-solid fa-caret-down text-xs w-3 text-center inline-block transition-transform duration-300"></i>
                            </button>
                            <div class="absolute right-0 top-full mt-3 w-max whitespace-nowrap bg-white rounded-xl shadow-2xl pt-0 pb-2 z-50 opacity-0 invisible pointer-events-none transition-all duration-200 origin-top-right" data-dropdown-panel>
                                <div class="absolute -top-1.5 right-6 h-3 w-3 bg-white rotate-45"></div>
                                <div class="px-4 py-3 text-sm font-semibold text-gray-500 border-b border-gray-100 bg-gray-50 relative z-10 flex w-full rounded-t-xl items-center gap-2">
                                    <div class="relative w-10 h-10 rounded-full bg-white border border-gray-200 overflow-hidden flex-shrink-0">
                                        <?php if (!empty($currentUser['avatar'])): ?>
                                            <img src="<?php echo htmlspecialchars((string) $currentUser['avatar'], ENT_QUOTES, 'UTF-8'); ?>" alt="头像" class="w-full h-full object-fill">
                                        <?php else: ?>
                                            <div class="absolute inset-0 bg-gradient-to-r from-primary to-secondary flex items-center justify-center">
                                                <i class="fa-solid fa-user text-[20px] text-white"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-gray-800"><?php echo htmlspecialchars((string) ($currentUser['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php if (!empty($currentUser['group_color'])): ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium w-fit mt-0.5" style="background-color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>20; color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>;"><?php if ($currentGroupIconClass !== ''): ?><i class="<?php echo htmlspecialchars($currentGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php endif; ?><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600 w-fit mt-0.5"><?php if ($currentGroupIconClass !== ''): ?><i class="<?php echo htmlspecialchars($currentGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php endif; ?><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <a href="<?php echo htmlspecialchars($routeUrl('/profile'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 hover:text-primary transition-all duration-200 rounded-lg relative z-10">
                                    <i class="fa-solid fa-user-gear text-primary text-base w-4 text-center inline-block"></i>
                                    <span>个人中心</span>
                                </a>
                                <a href="<?php echo htmlspecialchars($routeUrl('/workbench'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 hover:text-primary transition-all duration-200 rounded-lg relative z-10">
                                    <i class="fa-solid fa-desktop text-primary text-base w-4 text-center inline-block"></i>
                                    <span>进入工作台</span>
                                </a>
                                <?php if (($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['manage_users'] ?? false) || ($currentUser['permissions']['manage_users_approve'] ?? false) || ($currentUser['permissions']['manage_users_reject_blacklist'] ?? false) || ($currentUser['permissions']['manage_users_unban'] ?? false) || ($currentUser['permissions']['manage_users_edit'] ?? false) || ($currentUser['permissions']['manage_users_delete'] ?? false)): ?>
                                <a href="<?php echo htmlspecialchars($routeUrl('/users'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 hover:text-primary transition-all duration-200 rounded-lg relative z-10">
                                    <i class="fa-solid fa-users text-primary text-base w-4 text-center inline-block"></i>
                                    <span>用户管理</span>
                                </a>
                                <?php endif; ?>
                                <?php if (($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['manage_settings'] ?? false) || ($currentUser['permissions']['manage_categories'] ?? false)): ?>
                                <a href="<?php echo htmlspecialchars($routeUrl('/settings'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 hover:text-primary transition-all duration-200 rounded-lg relative z-10">
                                    <i class="fa-solid fa-gear text-primary text-base w-4 text-center inline-block"></i>
                                    <span>系统设置</span>
                                </a>
                                <?php endif; ?>
                                <form action="<?php echo htmlspecialchars($routeUrl('/logout'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="m-0">
                                    <button type="submit" class="w-full flex items-center gap-2 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 hover:text-red-500 transition-all duration-200 rounded-lg relative z-10 text-left cursor-pointer bg-transparent border-0">
                                        <i class="fa-solid fa-right-from-bracket text-red-500 text-base w-4 text-center inline-block"></i>
                                        <span>退出登录</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php else: ?>
                        <!-- 没有工作台权限的用户显示个人中心菜单 -->
                        <div class="relative flex items-center pb-2 -mb-2" data-dropdown-root>
                            <button type="button" data-top-nav-item data-top-nav-key="workbench" data-current="<?php echo $path === '/profile' ? 'true' : 'false'; ?>" class="cursor-pointer <?php echo $path === '/profile' ? 'text-primary font-bold' : 'text-gray-700 hover:text-primary'; ?> transition-all duration-300 font-medium inline-flex items-center gap-1 leading-none px-3 py-2 rounded-lg m-0 bg-transparent border-0 align-middle" data-dropdown-trigger aria-expanded="false">
                                <i class="fa-solid fa-circle-user text-primary text-base w-4 text-center inline-block"></i>
                                <span>工作台</span>
                                <i class="fa-solid fa-caret-down text-xs w-3 text-center inline-block transition-transform duration-300"></i>
                            </button>
                            <div class="absolute right-0 top-full mt-3 w-max whitespace-nowrap bg-white rounded-xl shadow-2xl pt-0 pb-2 z-50 opacity-0 invisible pointer-events-none transition-all duration-200 origin-top-right" data-dropdown-panel>
                                <div class="absolute -top-1.5 right-6 h-3 w-3 bg-white rotate-45"></div>
                                <div class="px-4 py-3 text-sm font-semibold text-gray-500 border-b border-gray-100 bg-gray-50 relative z-10 flex w-full rounded-t-xl items-center gap-2">
                                    <div class="relative w-10 h-10 rounded-full bg-white border border-gray-200 overflow-hidden flex-shrink-0">
                                        <?php if (!empty($currentUser['avatar'])): ?>
                                            <img src="<?php echo htmlspecialchars((string) $currentUser['avatar'], ENT_QUOTES, 'UTF-8'); ?>" alt="头像" class="w-full h-full object-fill">
                                        <?php else: ?>
                                            <div class="absolute inset-0 bg-gradient-to-r from-primary to-secondary flex items-center justify-center">
                                                <i class="fa-solid fa-user text-[20px] text-white"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-gray-800"><?php echo htmlspecialchars((string) ($currentUser['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php if (!empty($currentUser['group_color'])): ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium w-fit mt-0.5" style="background-color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>20; color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>;"><?php if ($currentGroupIconClass !== ''): ?><i class="<?php echo htmlspecialchars($currentGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php endif; ?><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600 w-fit mt-0.5"><?php if ($currentGroupIconClass !== ''): ?><i class="<?php echo htmlspecialchars($currentGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php endif; ?><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <a href="<?php echo htmlspecialchars($routeUrl('/profile'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 hover:text-primary transition-all duration-200 rounded-lg relative z-10">
                                    <i class="fa-solid fa-user-gear text-primary text-base w-4 text-center inline-block"></i>
                                    <span>个人中心</span>
                                </a>
                                <?php if (($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['manage_users'] ?? false) || ($currentUser['permissions']['manage_users_approve'] ?? false) || ($currentUser['permissions']['manage_users_reject_blacklist'] ?? false) || ($currentUser['permissions']['manage_users_unban'] ?? false) || ($currentUser['permissions']['manage_users_edit'] ?? false) || ($currentUser['permissions']['manage_users_delete'] ?? false)): ?>
                                <a href="<?php echo htmlspecialchars($routeUrl('/users'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 hover:text-primary transition-all duration-200 rounded-lg relative z-10">
                                    <i class="fa-solid fa-users text-primary text-base w-4 text-center inline-block"></i>
                                    <span>用户管理</span>
                                </a>
                                <?php endif; ?>
                                <?php if (($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['manage_settings'] ?? false) || ($currentUser['permissions']['manage_categories'] ?? false)): ?>
                                <a href="<?php echo htmlspecialchars($routeUrl('/settings'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 hover:text-primary transition-all duration-200 rounded-lg relative z-10">
                                    <i class="fa-solid fa-gear text-primary text-base w-4 text-center inline-block"></i>
                                    <span>系统设置</span>
                                </a>
                                <?php endif; ?>
                                <form action="<?php echo htmlspecialchars($routeUrl('/logout'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="m-0">
                                    <button type="submit" class="w-full flex items-center gap-2 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 hover:text-red-500 transition-all duration-200 rounded-lg relative z-10 text-left cursor-pointer bg-transparent border-0">
                                        <i class="fa-solid fa-right-from-bracket text-red-500 text-base w-4 text-center inline-block"></i>
                                        <span>退出登录</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="<?php echo htmlspecialchars($routeUrl('/login'), ENT_QUOTES, 'UTF-8'); ?>" class="bg-gradient-to-r from-primary to-secondary text-white px-5 py-2.5 rounded-lg hover:shadow-lg transition-all duration-300 font-medium inline-flex items-center gap-1.5 leading-none">
                            <i class="fa-solid fa-right-to-bracket text-white text-base w-4 text-center inline-block"></i>
                            <span>登录 / 注册</span>
                        </a>
                    <?php endif; ?>
                    <?php $themeToggleVariant = 'desktop'; include __DIR__ . '/../views/partials/theme_mode_toggle.php'; ?>
                </div>
            </div>
            <div id="top-nav-mobile-panel" class="min-[1050px]:hidden hidden absolute right-0 top-full mt-2 w-max max-w-[90vw] whitespace-nowrap rounded-xl border border-gray-100 bg-white shadow-lg p-3 space-y-2 z-[300]">
                <a href="<?php echo htmlspecialchars($routeUrl('/'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo $path === '/' ? 'bg-primary/10 text-primary font-bold' : 'text-gray-700 hover:bg-gray-50'; ?>">
                    <i class="fa-solid fa-home text-primary text-base w-4 text-center inline-block"></i>
                    <span>首页</span>
                </a>
                <a href="<?php echo htmlspecialchars($routeUrl('/community'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo $path === '/community' ? 'bg-primary/10 text-primary font-bold' : 'text-gray-700 hover:bg-gray-50'; ?>">
                    <i class="fa-solid fa-compass text-primary text-base w-4 text-center inline-block"></i>
                    <span>全景社区</span>
                </a>
                <a href="<?php echo htmlspecialchars($routeUrl('/search'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo $path === '/search' ? 'bg-primary/10 text-primary font-bold' : 'text-gray-700 hover:bg-gray-50'; ?>">
                    <i class="fa-solid fa-magnifying-glass text-primary text-base w-4 text-center inline-block"></i>
                    <span>搜索</span>
                </a>
                <?php if ($hasCreatePermission): ?>
                    <a href="<?php echo htmlspecialchars($routeUrl('/workbench', ['wb' => 'panorama']), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo ($path === '/create' || $path === '/workbench') ? 'bg-primary/10 text-primary font-bold' : 'text-gray-700 hover:bg-gray-50'; ?>">
                        <i class="fa-solid fa-pencil text-primary text-base w-4 text-center inline-block"></i>
                        <span>开始创作</span>
                    </a>
                <?php endif; ?>
                <?php if ($currentUser): ?>
                    <?php if ($hasWorkbenchPermission): ?>
                    <!-- 移动端：有工作台权限的用户显示工作台菜单 -->
                    <div class="border border-gray-100 rounded-lg p-2" data-dropdown-root>
                        <button type="button" class="cursor-pointer w-full flex items-center justify-between gap-2 px-2 py-2 rounded-lg text-gray-700 hover:bg-gray-50" data-dropdown-trigger aria-expanded="true">
                            <span class="inline-flex items-center gap-2">
                                <i class="fa-solid fa-circle-user text-primary text-base w-4 text-center inline-block"></i>
                                <span>个人中心</span>
                            </span>
                            <i class="fa-solid fa-caret-down text-xs"></i>
                        </button>
                        <div class="pt-2 space-y-1" data-dropdown-panel data-mobile-inline="1">
                            <div class="px-3 py-2.5 rounded-lg bg-gray-50 border border-gray-100 inline-flex items-center gap-2">
                                <div class="relative w-10 h-10 rounded-full bg-white border border-gray-200 overflow-hidden flex-shrink-0">
                                    <?php if (!empty($currentUser['avatar'])): ?>
                                        <img src="<?php echo htmlspecialchars((string) $currentUser['avatar'], ENT_QUOTES, 'UTF-8'); ?>" alt="头像" class="w-full h-full object-fill">
                                    <?php else: ?>
                                        <div class="absolute inset-0 bg-gradient-to-r from-primary to-secondary flex items-center justify-center">
                                            <i class="fa-solid fa-user text-[20px] text-white"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-sm font-semibold text-gray-600"><?php echo htmlspecialchars((string) ($currentUser['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php if (!empty($currentUser['group_color'])): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium w-fit mt-0.5" style="background-color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>20; color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>;"><?php if ($currentGroupIconClass !== ''): ?><i class="<?php echo htmlspecialchars($currentGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php endif; ?><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600 w-fit mt-0.5"><?php if ($currentGroupIconClass !== ''): ?><i class="<?php echo htmlspecialchars($currentGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php endif; ?><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <a href="<?php echo htmlspecialchars($routeUrl('/workbench'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
                                <i class="fa-solid fa-desktop text-primary text-base w-4 text-center inline-block"></i>
                                <span>进入工作台</span>
                            </a>
                            <a href="<?php echo htmlspecialchars($routeUrl('/profile'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
                                <i class="fa-solid fa-user-gear text-primary text-base w-4 text-center inline-block"></i>
                                <span>个人中心</span>
                            </a>
                            <?php if (($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['manage_users'] ?? false) || ($currentUser['permissions']['manage_users_approve'] ?? false) || ($currentUser['permissions']['manage_users_reject_blacklist'] ?? false) || ($currentUser['permissions']['manage_users_unban'] ?? false) || ($currentUser['permissions']['manage_users_edit'] ?? false) || ($currentUser['permissions']['manage_users_delete'] ?? false)): ?>
                            <a href="<?php echo htmlspecialchars($routeUrl('/users'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
                                <i class="fa-solid fa-users text-primary text-base w-4 text-center inline-block"></i>
                                <span>用户管理</span>
                            </a>
                            <?php endif; ?>
                            <?php if (($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['manage_settings'] ?? false) || ($currentUser['permissions']['manage_categories'] ?? false)): ?>
                            <a href="<?php echo htmlspecialchars($routeUrl('/settings'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
                                <i class="fa-solid fa-gear text-primary text-base w-4 text-center inline-block"></i>
                                <span>系统设置</span>
                            </a>
                            <?php endif; ?>
                            <form action="<?php echo htmlspecialchars($routeUrl('/logout'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="m-0">
                                <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-red-500 hover:bg-red-50 text-left cursor-pointer bg-transparent border-0">
                                    <i class="fa-solid fa-right-from-bracket text-red-500 text-base w-4 text-center inline-block"></i>
                                    <span>退出登录</span>
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php else: ?>
                    <!-- 移动端：没有工作台权限的用户显示个人中心菜单 -->
                    <div class="border border-gray-100 rounded-lg p-2" data-dropdown-root>
                        <button type="button" class="cursor-pointer w-full flex items-center justify-between gap-2 px-2 py-2 rounded-lg text-gray-700 hover:bg-gray-50" data-dropdown-trigger aria-expanded="true">
                            <span class="inline-flex items-center gap-2">
                                <i class="fa-solid fa-circle-user text-primary text-base w-4 text-center inline-block"></i>
                                <span>个人中心</span>
                            </span>
                            <i class="fa-solid fa-caret-down text-xs"></i>
                        </button>
                        <div class="pt-2 space-y-1" data-dropdown-panel data-mobile-inline="1">
                            <div class="px-3 py-2.5 rounded-lg bg-gray-50 border border-gray-100 inline-flex items-center gap-2">
                                <div class="relative w-10 h-10 rounded-full bg-white border border-gray-200 overflow-hidden flex-shrink-0">
                                    <?php if (!empty($currentUser['avatar'])): ?>
                                        <img src="<?php echo htmlspecialchars((string) $currentUser['avatar'], ENT_QUOTES, 'UTF-8'); ?>" alt="头像" class="w-full h-full object-fill">
                                    <?php else: ?>
                                        <div class="absolute inset-0 bg-gradient-to-r from-primary to-secondary flex items-center justify-center">
                                            <i class="fa-solid fa-user text-[20px] text-white"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-sm font-semibold text-gray-600"><?php echo htmlspecialchars((string) ($currentUser['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php if (!empty($currentUser['group_color'])): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium w-fit mt-0.5" style="background-color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>20; color: <?php echo htmlspecialchars((string) $currentUser['group_color'], ENT_QUOTES, 'UTF-8'); ?>;"><?php if ($currentGroupIconClass !== ''): ?><i class="<?php echo htmlspecialchars($currentGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php endif; ?><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600 w-fit mt-0.5"><?php if ($currentGroupIconClass !== ''): ?><i class="<?php echo htmlspecialchars($currentGroupIconClass, ENT_QUOTES, 'UTF-8'); ?> mr-1"></i><?php endif; ?><?php echo htmlspecialchars((string) ($currentUser['group_name'] ?? '未知'), ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <a href="<?php echo htmlspecialchars($routeUrl('/profile'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
                                <i class="fa-solid fa-user-gear text-primary text-base w-4 text-center inline-block"></i>
                                <span>个人中心</span>
                            </a>
                            <?php if (($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['manage_users'] ?? false) || ($currentUser['permissions']['manage_users_approve'] ?? false) || ($currentUser['permissions']['manage_users_reject_blacklist'] ?? false) || ($currentUser['permissions']['manage_users_unban'] ?? false) || ($currentUser['permissions']['manage_users_edit'] ?? false) || ($currentUser['permissions']['manage_users_delete'] ?? false)): ?>
                            <a href="<?php echo htmlspecialchars($routeUrl('/users'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
                                <i class="fa-solid fa-users text-primary text-base w-4 text-center inline-block"></i>
                                <span>用户管理</span>
                            </a>
                            <?php endif; ?>
                            <?php if (($currentUser['permissions']['all'] ?? false) || ($currentUser['permissions']['manage_settings'] ?? false) || ($currentUser['permissions']['manage_categories'] ?? false)): ?>
                            <a href="<?php echo htmlspecialchars($routeUrl('/settings'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
                                <i class="fa-solid fa-gear text-primary text-base w-4 text-center inline-block"></i>
                                <span>系统设置</span>
                            </a>
                            <?php endif; ?>
                            <form action="<?php echo htmlspecialchars($routeUrl('/logout'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="m-0">
                                <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-red-500 hover:bg-red-50 text-left cursor-pointer bg-transparent border-0">
                                    <i class="fa-solid fa-right-from-bracket text-red-500 text-base w-4 text-center inline-block"></i>
                                    <span>退出登录</span>
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="<?php echo htmlspecialchars($routeUrl('/login'), ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center justify-center gap-2 px-3 py-2.5 rounded-lg bg-gradient-to-r from-primary to-secondary text-white">
                        <i class="fa-solid fa-right-to-bracket text-white text-base w-4 text-center inline-block"></i>
                        <span>登录 / 注册</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <?php endif; ?>
    <div id="tw-toast-container" class="fixed bottom-4 right-4 z-[9999] flex flex-col gap-3 pointer-events-none"></div>
    <script>
    <?php include __DIR__ . '/../views/partials/theme_mode_toggle_script.php'; ?>
    </script>
    <script>
    (function(){
        var csrfToken = <?php echo json_encode($csrfToken, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        var logoutUrl = <?php echo json_encode($routeUrl('/logout'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        window.__csrfToken = csrfToken;
        var ensureFormToken = function(form) {
            if (!form || !form.getAttribute) return;
            var method = String(form.getAttribute('method') || 'GET').toUpperCase();
            if (method !== 'POST') return;
            var tokenInput = form.querySelector('input[name="csrf_token"]');
            if (!tokenInput) {
                tokenInput = document.createElement('input');
                tokenInput.type = 'hidden';
                tokenInput.name = 'csrf_token';
                form.appendChild(tokenInput);
            }
            tokenInput.value = csrfToken;
        };
        var syncAllForms = function() {
            var forms = document.querySelectorAll('form');
            forms.forEach(function(form){ ensureFormToken(form); });
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', syncAllForms);
        } else {
            syncAllForms();
        }
        var nativeFetch = window.fetch ? window.fetch.bind(window) : null;
        if (nativeFetch) {
            window.fetch = function(input, init) {
                var requestInit = init ? Object.assign({}, init) : {};
                var method = String((requestInit.method || (input && input.method) || 'GET')).toUpperCase();
                if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
                    var headers = new Headers(requestInit.headers || (input && input.headers) || {});
                    if (!headers.has('X-CSRF-TOKEN')) {
                        headers.set('X-CSRF-TOKEN', csrfToken);
                    }
                    requestInit.headers = headers;
                    if (requestInit.body instanceof FormData && !requestInit.body.has('csrf_token')) {
                        requestInit.body.append('csrf_token', csrfToken);
                    }
                }
                return nativeFetch(input, requestInit);
            };
        }
        window.submitSecureLogout = function() {
            var form = document.getElementById('secure-logout-form');
            if (!form) {
                form = document.createElement('form');
                form.id = 'secure-logout-form';
                form.method = 'POST';
                form.action = logoutUrl;
                form.className = 'hidden';
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'csrf_token';
                input.value = csrfToken;
                form.appendChild(input);
                document.body.appendChild(form);
            } else {
                var hidden = form.querySelector('input[name="csrf_token"]');
                if (hidden) hidden.value = csrfToken;
            }
            form.submit();
        };
        document.addEventListener('click', function(event){
            var link = event.target && event.target.closest ? event.target.closest('a[href]') : null;
            if (!link) return;
            var href = link.getAttribute('href') || '';
            if (href === '') return;
            var url = null;
            try {
                url = new URL(href, window.location.origin);
            } catch (error) {
                return;
            }
            if (url.pathname === '/logout' || url.pathname === '/auth/logout') {
                event.preventDefault();
                window.submitSecureLogout();
            }
        });
    })();
    </script>
    <script>
    (function(){
        window.showTwToast = function(payload) {
            var container = document.getElementById('tw-toast-container');
            if (!container) return;
            
            var type = payload && payload.type ? payload.type : 'info';
            var title = payload && payload.title ? payload.title : '提示';
            var message = payload && payload.message ? payload.message : '';
            var duration = payload && payload.duration ? payload.duration : 5000;
            var onClose = payload && typeof payload.onClose === 'function' ? payload.onClose : null;
            
            var toast = document.createElement('div');
            toast.className = 'w-80 bg-white rounded-xl shadow-lg border border-gray-100 p-4 transform translate-y-8 opacity-0 transition-all duration-300 pointer-events-auto flex gap-3 relative overflow-hidden';
            
            var icon = document.createElement('div');
            icon.className = 'flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center font-semibold text-sm';
            if (type === 'success') {
                icon.classList.add('bg-emerald-100', 'text-emerald-600');
                icon.textContent = '✓';
            } else if (type === 'error') {
                icon.classList.add('bg-red-100', 'text-red-600');
                icon.textContent = '!';
            } else if (type === 'warning') {
                icon.classList.add('bg-yellow-100', 'text-yellow-600');
                icon.textContent = '!';
            } else {
                icon.classList.add('bg-gray-100', 'text-gray-600');
                icon.textContent = 'i';
            }

            var content = document.createElement('div');
            content.className = 'flex-1 min-w-0 pt-1';
            var heading = document.createElement('h4');
            heading.className = 'text-sm font-semibold text-gray-800 truncate';
            heading.textContent = String(title);
            content.appendChild(heading);
            if (message) {
                var paragraph = document.createElement('p');
                paragraph.className = 'text-sm text-gray-600 mt-1 break-words';
                paragraph.textContent = String(message);
                content.appendChild(paragraph);
            }

            var closeButton = document.createElement('button');
            closeButton.type = 'button';
            closeButton.className = 'flex-shrink-0 w-6 h-6 flex items-center justify-center text-gray-400 hover:text-gray-600 transition-colors focus:outline-none rounded-md hover:bg-gray-100 -mt-1 -mr-1 cursor-pointer';
            var closeIcon = document.createElement('i');
            closeIcon.className = 'fa-solid fa-xmark text-sm';
            closeButton.appendChild(closeIcon);

            toast.appendChild(icon);
            toast.appendChild(content);
            toast.appendChild(closeButton);
                
            var progressBar = document.createElement('div');
            progressBar.className = 'absolute bottom-0 left-0 h-1 bg-primary transition-all ease-linear';
            progressBar.style.width = '100%';
            if (type === 'success') progressBar.className = 'absolute bottom-0 left-0 h-1 bg-emerald-500 transition-all ease-linear';
            if (type === 'error') progressBar.className = 'absolute bottom-0 left-0 h-1 bg-red-500 transition-all ease-linear';
            if (type === 'warning') progressBar.className = 'absolute bottom-0 left-0 h-1 bg-yellow-500 transition-all ease-linear';
            
            toast.appendChild(progressBar);
            container.appendChild(toast);
            
            // Trigger animation
            setTimeout(function() {
                toast.classList.remove('translate-y-8', 'opacity-0');
            }, 10);
            
            // Progress bar animation
            progressBar.style.transitionDuration = duration + 'ms';
            setTimeout(function() {
                progressBar.style.width = '0%';
            }, 50);
            
            var closeTimer;
            var closeToast = function() {
                if (closeTimer) clearTimeout(closeTimer);
                toast.classList.add('opacity-0', 'translate-x-full');
                setTimeout(function() {
                    if (toast.parentNode === container) {
                        // animate height to 0 before removing to smoothly collapse stack
                        toast.style.minHeight = toast.offsetHeight + 'px';
                        toast.style.height = toast.offsetHeight + 'px';
                        toast.style.margin = '0';
                        toast.style.padding = '0';
                        toast.style.border = 'none';
                        toast.style.overflow = 'hidden';
                        
                        // force reflow
                        void toast.offsetHeight;
                        
                        toast.style.transition = 'all 0.3s ease';
                        toast.style.height = '0px';
                        toast.style.minHeight = '0px';
                        
                        setTimeout(function() {
                            if (toast.parentNode === container) {
                                container.removeChild(toast);
                            }
                            if (onClose) onClose();
                        }, 300);
                    }
                }, 300);
            };
            
            closeTimer = setTimeout(closeToast, duration);
            
            closeButton.addEventListener('click', closeToast);
            
            // Pause timer on hover
            var isHovered = false;
            toast.addEventListener('mouseenter', function() {
                isHovered = true;
                if (closeTimer) clearTimeout(closeTimer);
                progressBar.style.transitionDuration = '0ms';
                progressBar.style.width = '100%';
            });
            
            toast.addEventListener('mouseleave', function() {
                isHovered = false;
                progressBar.style.transitionDuration = duration + 'ms';
                setTimeout(function() {
                    progressBar.style.width = '0%';
                }, 50);
                closeTimer = setTimeout(closeToast, duration);
            });
        };

        // Check for pending toast from previous page load
        var pendingToast = sessionStorage.getItem('tw_pending_toast');
        if (pendingToast) {
            try {
                var payload = JSON.parse(pendingToast);
                sessionStorage.removeItem('tw_pending_toast');
                setTimeout(function() {
                    window.showTwToast(payload);
                }, 100);
            } catch (e) {}
        }
    })();
    </script>
    <div id="tw-modal" style="display:none;" aria-hidden="true" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[200] opacity-0 pointer-events-none transition-opacity duration-200">
        <div id="tw-modal-panel" class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 transform scale-95 opacity-0 transition-all duration-200">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-3">
                <div id="tw-modal-icon" class="bg-gray-100 text-gray-600 w-8 h-8 rounded-full flex items-center justify-center text-sm font-semibold">i</div>
                <h3 id="tw-modal-title" class="text-base font-semibold text-gray-800">提示</h3>
            </div>
            <div id="tw-modal-message" class="px-5 py-4 text-sm text-gray-700"></div>
            <div class="px-5 py-4 border-t border-gray-100 flex justify-end gap-3" id="tw-modal-buttons">
                <button id="tw-modal-cancel" type="button" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors hidden cursor-pointer">取消</button>
                <button id="tw-modal-close" type="button" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors cursor-pointer">知道了</button>
            </div>
        </div>
    </div>
    <script>
    (function(){
        var modal = document.getElementById('tw-modal');
        var panel = document.getElementById('tw-modal-panel');
        var titleEl = document.getElementById('tw-modal-title');
        var messageEl = document.getElementById('tw-modal-message');
        var iconEl = document.getElementById('tw-modal-icon');
        var closeBtn = document.getElementById('tw-modal-close');
        var cancelBtn = document.getElementById('tw-modal-cancel');
        var modalOnClose = null;
        var modalOnConfirm = null;
        var modalOnCancel = null;
        var showModal = function(payload){
            var showCancel = payload && payload.showCancel === true;
            var forceModal = payload && payload.forceModal === true;
            if (!showCancel && !forceModal && typeof window.showTwToast === 'function') {
                window.showTwToast(payload);
                return;
            }
            if (!modal || !panel) return;
            modal.style.display = 'flex';
            modal.setAttribute('aria-hidden', 'false');
            var type = payload && payload.type ? payload.type : 'info';
            var title = payload && payload.title ? payload.title : '提示';
            var message = payload && payload.message ? payload.message : '';
            var closeText = payload && payload.closeText ? payload.closeText : (payload && payload.confirmText ? payload.confirmText : '知道了');
            var showCancel = payload && payload.showCancel === true;
            var cancelText = payload && payload.cancelText ? payload.cancelText : '取消';
            
            titleEl.textContent = title;
            messageEl.textContent = message;
            closeBtn.textContent = closeText;
            
            if (showCancel && cancelBtn) {
                cancelBtn.textContent = cancelText;
                cancelBtn.classList.remove('hidden');
            } else if (cancelBtn) {
                cancelBtn.classList.add('hidden');
            }
            
            modalOnClose = payload && typeof payload.onClose === 'function' ? payload.onClose : null;
            modalOnConfirm = payload && typeof payload.onConfirm === 'function' ? payload.onConfirm : null;
            modalOnCancel = payload && typeof payload.onCancel === 'function' ? payload.onCancel : null;
            
            if (type === 'success') {
                iconEl.className = 'bg-emerald-100 text-emerald-600 w-8 h-8 rounded-full flex items-center justify-center text-sm font-semibold';
                iconEl.textContent = '✓';
            } else if (type === 'error') {
                iconEl.className = 'bg-red-100 text-red-600 w-8 h-8 rounded-full flex items-center justify-center text-sm font-semibold';
                iconEl.textContent = '!';
            } else if (type === 'warning') {
                iconEl.className = 'bg-yellow-100 text-yellow-600 w-8 h-8 rounded-full flex items-center justify-center text-sm font-semibold';
                iconEl.textContent = '!';
            } else {
                iconEl.className = 'bg-gray-100 text-gray-600 w-8 h-8 rounded-full flex items-center justify-center text-sm font-semibold';
                iconEl.textContent = 'i';
            }
            modal.classList.remove('opacity-0', 'pointer-events-none');
            panel.classList.remove('scale-95', 'opacity-0');
            panel.classList.add('scale-100', 'opacity-100');
        };
        var hideModal = function(){
            if (!modal || !panel) return;
            var onClose = modalOnClose;
            var onCancel = modalOnCancel;
            modalOnClose = null;
            modalOnConfirm = null;
            modalOnCancel = null;
            panel.classList.remove('scale-100', 'opacity-100');
            panel.classList.add('scale-95', 'opacity-0');
            modal.classList.add('opacity-0', 'pointer-events-none');
            modal.setAttribute('aria-hidden', 'true');
            setTimeout(function() {
                if (modal.classList.contains('opacity-0')) {
                    modal.style.display = 'none';
                }
            }, 200);
            if (typeof onCancel === 'function') onCancel();
            if (typeof onClose === 'function') onClose();
        };
        var confirmModal = function(){
            if (!modal || !panel) return;
            var onClose = modalOnClose;
            var onConfirm = modalOnConfirm;
            modalOnClose = null;
            modalOnConfirm = null;
            modalOnCancel = null;
            panel.classList.remove('scale-100', 'opacity-100');
            panel.classList.add('scale-95', 'opacity-0');
            modal.classList.add('opacity-0', 'pointer-events-none');
            modal.setAttribute('aria-hidden', 'true');
            setTimeout(function() {
                if (modal.classList.contains('opacity-0')) {
                    modal.style.display = 'none';
                }
            }, 200);
            if (typeof onConfirm === 'function') onConfirm();
            if (typeof onClose === 'function') onClose();
        };
        if (closeBtn) closeBtn.addEventListener('click', confirmModal);
        if (cancelBtn) cancelBtn.addEventListener('click', hideModal);
        if (modal) modal.addEventListener('click', function(e){ if (e.target === modal) hideModal(); });
        window.showTwModal = showModal;
        window.hideTwModal = hideModal;
        <?php if ($modalMessage): ?>
        showModal({ type: '<?php echo $modalType; ?>', title: '<?php echo $modalTitle; ?>', message: '<?php echo htmlspecialchars($modalMessage, ENT_QUOTES, 'UTF-8'); ?>' });
        <?php endif; ?>
    })();
    </script>
    <script>
    (function(){
        var isDesktop = function(){
            return window.matchMedia('(min-width: 768px)').matches;
        };
        var isTopNavDesktop = function(){
            return window.matchMedia('(min-width: 1050px)').matches;
        };
        var isXlDesktop = function(){
            return window.matchMedia('(min-width: 1280px)').matches;
        };
        var initDropdowns = function(){
            var closeDropdown = function(root){
                var trigger = root.querySelector('[data-dropdown-trigger]');
                var panel = root.querySelector('[data-dropdown-panel]');
                if (!trigger || !panel) return;
                trigger.setAttribute('aria-expanded', 'false');
                var isInlineMobile = panel.getAttribute('data-mobile-inline') === '1';
                if (isInlineMobile && (!isDesktop() && !isXlDesktop())) {
                    panel.classList.add('hidden');
                    return;
                }
                
                // 为了兼容同时包含 hidden 和 opacity 属性的情况
                panel.classList.add('hidden');
                
                panel.classList.add('opacity-0', 'invisible', 'pointer-events-none');
                panel.classList.remove('opacity-100', 'visible', 'pointer-events-auto');
            };
            var openDropdown = function(root){
                var trigger = root.querySelector('[data-dropdown-trigger]');
                var panel = root.querySelector('[data-dropdown-panel]');
                if (!trigger || !panel) return;
                trigger.setAttribute('aria-expanded', 'true');
                var isInlineMobile = panel.getAttribute('data-mobile-inline') === '1';
                if (isInlineMobile && (!isDesktop() && !isXlDesktop())) {
                    panel.classList.remove('hidden');
                    return;
                }
                
                panel.classList.remove('hidden');
                
                // 确保浏览器渲染了 hidden 的移除，再添加过渡类
                setTimeout(function() {
                    panel.classList.remove('opacity-0', 'invisible', 'pointer-events-none');
                    panel.classList.add('opacity-100', 'visible', 'pointer-events-auto');
                }, 10);
            };
            var toggleDropdown = function(root){
                var trigger = root.querySelector('[data-dropdown-trigger]');
                var expanded = trigger && trigger.getAttribute('aria-expanded') === 'true';
                if (expanded) {
                    closeDropdown(root);
                } else {
                    // 开启前先关闭其他可能冲突的菜单
                    
                    // 1. 关闭工作台特有的右键/下拉菜单
                    document.querySelectorAll('.tw-article-dropdown, .tw-media-dropdown').forEach(function(el) {
                        if (!el.classList.contains('tw-wide-dropdown') || window.innerWidth < 1455) {
                            el.classList.add('hidden');
                        }
                    });
                    if (typeof hideArticleContextMenu === 'function') hideArticleContextMenu();
                    if (typeof hideMediaContextMenu === 'function') hideMediaContextMenu();

                    // 2. 互斥：开启本菜单前，关闭顶部导航栏移动端菜单
                    // 但如果当前要展开的就是顶部导航菜单内部的移动端内联下拉，
                    // 则不能把父菜单一起关掉，否则会出现“一点展开就关闭”的问题。
                    var topNavPanel = document.getElementById('top-nav-mobile-panel');
                    var topNavToggle = document.getElementById('top-nav-mobile-toggle');
                    var isInsideTopNavPanel = !!(topNavPanel && topNavPanel.contains(root));
                    if (topNavPanel && !topNavPanel.classList.contains('hidden') && !isInsideTopNavPanel) {
                        topNavPanel.classList.add('hidden');
                        if (topNavToggle) topNavToggle.setAttribute('aria-expanded', 'false');
                    }
                    
                    openDropdown(root);
                }
            };

            var initTopNavMobile = function(){
                var mobileToggle = document.getElementById('top-nav-mobile-toggle');
                var mobilePanel = document.getElementById('top-nav-mobile-panel');
                if (!mobileToggle || !mobilePanel) return;
                
                var syncMobilePanelWidth = function(){
                    // ... 保持原有代码 ...
                };

                mobileToggle.addEventListener('click', function(){
                    var hidden = mobilePanel.classList.contains('hidden');
                    
                    // 互斥：开启顶部导航菜单前，关闭页面内所有 [data-dropdown-root] 菜单（如设置页分类菜单）
                    if (hidden) {
                        document.querySelectorAll('[data-dropdown-root]').forEach(function(root){
                            var panel = root.querySelector('[data-dropdown-panel]');
                            if (panel && !panel.classList.contains('hidden')) {
                                var trigger = root.querySelector('[data-dropdown-trigger]');
                                if (trigger) trigger.setAttribute('aria-expanded', 'false');
                                if (panel.getAttribute('data-mobile-inline') === '1' && !isDesktop() && !isXlDesktop()) {
                                    panel.classList.add('hidden');
                                } else {
                                    panel.classList.add('opacity-0', 'invisible', 'pointer-events-none');
                                    panel.classList.remove('opacity-100', 'visible', 'pointer-events-auto');
                                }
                            }
                        });
                    }

                    mobilePanel.classList.toggle('hidden', !hidden);
                    mobileToggle.setAttribute('aria-expanded', hidden ? 'true' : 'false');
                    // ... 保持后续逻辑 ...
                });
            };

            if (document.documentElement.dataset.dropdownDelegated !== '1') {
                document.documentElement.dataset.dropdownDelegated = '1';
                document.addEventListener('click', function(e){
                    var trigger = e.target && e.target.closest ? e.target.closest('[data-dropdown-trigger]') : null;
                    if (!trigger) return;
                    var root = trigger.closest('[data-dropdown-root]');
                    if (!root) return;
                    var panel = root.querySelector('[data-dropdown-panel]');
                    if (!panel) return;
                    e.preventDefault();
                    e.stopPropagation();
                    toggleDropdown(root);
                });
            }

            var roots = document.querySelectorAll('[data-dropdown-root]');
            roots.forEach(function(root){
                var trigger = root.querySelector('[data-dropdown-trigger]');
                var panel = root.querySelector('[data-dropdown-panel]');
                if (!trigger || !panel) return;
                if (root.dataset.dropdownBound === '1') return;
                root.dataset.dropdownBound = '1';
                var closeTimer = null;
                var clearCloseTimer = function(){
                    if (closeTimer) {
                        clearTimeout(closeTimer);
                        closeTimer = null;
                    }
                };
                var delayedClose = function(){
                    clearCloseTimer();
                    closeTimer = setTimeout(function(){
                        closeDropdown(root);
                    }, 120);
                };

                trigger.addEventListener('mouseenter', function(){
                    if (!isDesktop() && !isXlDesktop()) return;
                    clearCloseTimer();
                    openDropdown(root);
                });
                trigger.addEventListener('mouseleave', function(){
                    if (!isDesktop() && !isXlDesktop()) return;
                    delayedClose();
                });
                panel.addEventListener('mouseenter', function(){
                    if (!isDesktop() && !isXlDesktop()) return;
                    clearCloseTimer();
                    openDropdown(root);
                });
                panel.addEventListener('mouseleave', function(){
                    if (!isDesktop() && !isXlDesktop()) return;
                    delayedClose();
                });
            });

            document.addEventListener('click', function(e){
                var mobileToggle = document.getElementById('top-nav-mobile-toggle');
                var mobilePanel = document.getElementById('top-nav-mobile-panel');
                var dropdownTrigger = e.target && e.target.closest ? e.target.closest('[data-dropdown-trigger]') : null;
                if (dropdownTrigger) {
                    return;
                }
                
                if (mobileToggle && mobileToggle.contains(e.target)) {
                    return;
                }

                // 点击外部时，直接关闭整个弹出菜单
                if (mobilePanel && !mobilePanel.classList.contains('hidden')) {
                    if (!mobilePanel.contains(e.target)) {
                        mobilePanel.classList.add('hidden');
                        if (mobileToggle) {
                            mobileToggle.setAttribute('aria-expanded', 'false');
                        }
                    }
                }

                var roots = document.querySelectorAll('[data-dropdown-root]');
                roots.forEach(function(root){
                    if (!root.contains(e.target)) {
                        var trigger = root.querySelector('[data-dropdown-trigger]');
                        var panel = root.querySelector('[data-dropdown-panel]');
                        if (trigger && panel) {
                            trigger.setAttribute('aria-expanded', 'false');
                            if (panel.getAttribute('data-mobile-inline') === '1' && (!isDesktop() && !isXlDesktop())) {
                                panel.classList.add('hidden');
                            } else {
                                panel.classList.add('hidden');
                                panel.classList.add('opacity-0', 'invisible', 'pointer-events-none');
                                panel.classList.remove('opacity-100', 'visible', 'pointer-events-auto');
                            }
                        }
                    }
                });
            });
        };

        var initTopNavMobile = function(){
            var mobileToggle = document.getElementById('top-nav-mobile-toggle');
            var mobilePanel = document.getElementById('top-nav-mobile-panel');
            if (!mobileToggle || !mobilePanel) return;
            var closeTopNavMobileMenu = function(){
                if (mobilePanel.classList.contains('hidden')) return;
                mobilePanel.classList.add('hidden');
                mobileToggle.setAttribute('aria-expanded', 'false');
            };
            var isWithinTopNavMobileMenu = function(node){
                return !!(node && (mobilePanel.contains(node) || mobileToggle.contains(node)));
            };
            var syncMobilePanelWidth = function(){
                var inlinePanels = mobilePanel.querySelectorAll('[data-dropdown-panel][data-mobile-inline="1"]');
                var hiddenStates = [];
                inlinePanels.forEach(function(panel){
                    hiddenStates.push(panel.classList.contains('hidden'));
                    panel.classList.remove('hidden');
                });
                mobilePanel.style.width = 'max-content';
                var maxItemWidth = 0;
                var widthTargets = mobilePanel.querySelectorAll('a, button, [data-dropdown-panel][data-mobile-inline="1"] > div');
                widthTargets.forEach(function(node){
                    maxItemWidth = Math.max(maxItemWidth, node.scrollWidth);
                });
                var style = window.getComputedStyle(mobilePanel);
                var horizontalPadding = (parseFloat(style.paddingLeft) || 0) + (parseFloat(style.paddingRight) || 0);
                var horizontalBorder = (parseFloat(style.borderLeftWidth) || 0) + (parseFloat(style.borderRightWidth) || 0);
                var finalWidth = Math.min(Math.ceil(maxItemWidth + horizontalPadding + horizontalBorder), Math.floor(window.innerWidth * 0.9));
                mobilePanel.style.width = finalWidth > 0 ? (finalWidth + 'px') : '';
                inlinePanels.forEach(function(panel, index){
                    if (hiddenStates[index]) {
                        panel.classList.add('hidden');
                    }
                });
            };
            mobileToggle.addEventListener('click', function(){
                var hidden = mobilePanel.classList.contains('hidden');
                
                // 互斥：开启顶部导航菜单前，关闭页面内所有 [data-dropdown-root] 菜单（如设置页分类菜单）
                if (hidden) {
                    document.querySelectorAll('[data-dropdown-root]').forEach(function(root){
                        var panel = root.querySelector('[data-dropdown-panel]');
                        if (panel && !panel.classList.contains('hidden')) {
                            var trigger = root.querySelector('[data-dropdown-trigger]');
                            if (trigger) trigger.setAttribute('aria-expanded', 'false');
                            if (panel.getAttribute('data-mobile-inline') === '1' && (!isDesktop() && !isXlDesktop())) {
                                panel.classList.add('hidden');
                            } else {
                                panel.classList.add('hidden');
                                panel.classList.add('opacity-0', 'invisible', 'pointer-events-none');
                                panel.classList.remove('opacity-100', 'visible', 'pointer-events-auto');
                            }
                        }
                    });
                }

                mobilePanel.classList.toggle('hidden', !hidden);
                mobileToggle.setAttribute('aria-expanded', hidden ? 'true' : 'false');
                if (hidden) {
                    var inlinePanels = mobilePanel.querySelectorAll('[data-dropdown-panel][data-mobile-inline="1"]');
                    inlinePanels.forEach(function(panel){
                        panel.classList.remove('hidden');
                        var root = panel.closest('[data-dropdown-root]');
                        var trigger = root ? root.querySelector('[data-dropdown-trigger]') : null;
                        if (trigger) {
                            trigger.setAttribute('aria-expanded', 'true');
                        }
                    });
                    syncMobilePanelWidth();
                }
            });
            document.addEventListener('pointerdown', function(e){
                if (mobilePanel.classList.contains('hidden')) return;
                if (isWithinTopNavMobileMenu(e.target)) return;
                closeTopNavMobileMenu();
            });
            document.addEventListener('touchmove', function(e){
                if (mobilePanel.classList.contains('hidden')) return;
                var touch = e.touches && e.touches[0];
                if (!touch) return;
                var currentNode = document.elementFromPoint(touch.clientX, touch.clientY);
                if (isWithinTopNavMobileMenu(currentNode)) return;
                closeTopNavMobileMenu();
            }, { passive: true });
            window.addEventListener('resize', function(){
                if (isTopNavDesktop()) {
                    closeTopNavMobileMenu();
                } else if (!mobilePanel.classList.contains('hidden')) {
                    syncMobilePanelWidth();
                }
            });
        };

        var initTopNavHighlight = function(){
            var nav = document.querySelector('[data-top-nav-links]');
            if (!nav) return;
            var highlight = nav.querySelector('[data-top-nav-highlight]');
            var items = nav.querySelectorAll('[data-top-nav-item]');
            if (!highlight || !items.length) return;

            nav.setAttribute('data-top-nav-ready', '0');
            var clickStorageKey = 'tw_top_nav_last_clicked';
            var activeItem = nav.querySelector('[data-top-nav-item][data-current="true"]') || items[0];
            var currentItem = activeItem;

            var moveHighlight = function(target, immediate) {
                if (!target) {
                    highlight.style.opacity = '0';
                    return;
                }
                var navRect = nav.getBoundingClientRect();
                var targetRect = target.getBoundingClientRect();
                if (immediate) {
                    nav.setAttribute('data-top-nav-ready', '0');
                }
                highlight.style.width = targetRect.width + 'px';
                highlight.style.height = targetRect.height + 'px';
                highlight.style.setProperty('--top-nav-highlight-x', (targetRect.left - navRect.left) + 'px');
                highlight.style.setProperty('--top-nav-highlight-y', (targetRect.top - navRect.top) + 'px');
                highlight.style.opacity = '1';
                currentItem = target;
                if (immediate) {
                    requestAnimationFrame(function(){
                        nav.setAttribute('data-top-nav-ready', '1');
                    });
                }
            };

            if (nav.dataset.topNavHighlightBound !== '1') {
                nav.dataset.topNavHighlightBound = '1';
                items.forEach(function(item){
                    item.addEventListener('click', function(){
                        var itemKey = item.getAttribute('data-top-nav-key') || '';
                        if (!itemKey) return;
                        try {
                            sessionStorage.setItem(clickStorageKey, itemKey);
                        } catch (error) {
                        }
                    });
                    item.addEventListener('mouseenter', function(){
                        moveHighlight(item);
                    });
                    item.addEventListener('focus', function(){
                        moveHighlight(item);
                    });
                });
                nav.addEventListener('mouseleave', function(){
                    moveHighlight(activeItem);
                });
                window.addEventListener('resize', function(){
                    moveHighlight(currentItem || activeItem, true);
                });
            }

            moveHighlight(activeItem, true);
            try {
                var lastClickedKey = sessionStorage.getItem(clickStorageKey) || '';
                if (lastClickedKey && activeItem && activeItem.getAttribute('data-top-nav-key') === lastClickedKey) {
                    activeItem.classList.remove('top-nav-item-pop');
                    highlight.classList.remove('top-nav-highlight-pop');
                    void activeItem.offsetWidth;
                    activeItem.classList.add('top-nav-item-pop');
                    highlight.classList.add('top-nav-highlight-pop');
                    setTimeout(function(){
                        activeItem.classList.remove('top-nav-item-pop');
                        highlight.classList.remove('top-nav-highlight-pop');
                    }, 360);
                    sessionStorage.removeItem(clickStorageKey);
                }
            } catch (error) {
            }
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function(){
                initDropdowns();
                initTopNavMobile();
                initTopNavHighlight();
            });
        } else {
            initDropdowns();
            initTopNavMobile();
            initTopNavHighlight();
        }
        
        // 暴露给全局，以便在使用 AJAX 刷新局部或动态载入内容后重新绑定
        window.reinitDropdowns = function() {
            // 在重新绑定前，清除旧的事件监听器，避免重复绑定导致点击事件抵消
            var mobileToggle = document.getElementById('top-nav-mobile-toggle');
            if (mobileToggle) {
                var newToggle = mobileToggle.cloneNode(true);
                mobileToggle.parentNode.replaceChild(newToggle, mobileToggle);
            }
            initDropdowns();
            initTopNavMobile();
            initTopNavHighlight();
        };
    })();
    </script>
    <?php
        $mainClass = 'container mx-auto px-4 flex-grow flex flex-col min-h-0';
        $mainStyle = 'flex-grow: 1; display: flex; flex-direction: column; min-height: 0;';
        if ($isWorkbenchPage) {
            $mainClass = 'w-full flex-grow flex flex-col min-h-0';
        } elseif ($isArticleViewPage) {
            $mainClass = 'w-full flex-grow flex flex-col min-h-0 bg-white';
        } elseif ($path === '/settings' || $path === '/users' || $path === '/profile') {
            $mainClass .= ' py-4';
            $mainStyle = 'flex-grow: 1; display: flex; flex-direction: column; min-height: 0; overflow: hidden;';
        } elseif ($path === '/') {
            $mainClass = 'w-full flex-grow flex flex-col min-h-0';
        } elseif ($path === '/search' || $path === '/community') {
            $mainClass = 'w-full flex-grow flex flex-col min-h-0 bg-white';
        } elseif ($viewFile) {
            $mainClass .= ' py-4 items-center justify-center';
        } else {
            $mainClass = 'container mx-auto px-4 py-8 flex-grow flex flex-col min-h-0';
        }
    ?>
    <main class="<?php echo $mainClass; ?>" style="<?php echo $mainStyle; ?>">
        <?php if ($viewFile && is_file($viewFile)): ?>
            <?php include $viewFile; ?>
        <?php endif; ?>
    </main>
    <?php if ($path === '/' || $path === '/search' || $path === '/community' || $path === '/settings' || $path === '/users' || $path === '/profile'): ?>
        <?php include __DIR__ . '/../views/partials/footer.php'; ?>
    <?php endif; ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var forceLogoutStorageKey = 'tw_force_logout_state';
            var forceLogoutRedirectUrl = '<?php echo $routeUrl('/logout'); ?>';
            var forceLogoutLoginUrl = '<?php echo $routeUrl('/login'); ?>';
            var forceLogoutTimer = null;
            var forceLogoutActive = false;

            var showForceLogoutMessage = function(message, remainingMs) {
                if (typeof window.showTwToast === 'function') {
                    window.showTwToast({ type: 'error', message: message, duration: Math.max(remainingMs + 1500, 4000) });
                } else {
                    alert(message);
                }
            };

            var clearForceLogoutState = function() {
                try {
                    localStorage.removeItem(forceLogoutStorageKey);
                } catch (error) {
                }
            };

            var triggerForceLogout = function(message, delayMs) {
                var remainingMs = Math.max(0, Number(delayMs) || 3000);
                var expireAt = Date.now() + remainingMs;
                forceLogoutActive = true;
                try {
                    localStorage.setItem(forceLogoutStorageKey, JSON.stringify({ message: message, expire_at: expireAt }));
                } catch (error) {
                }
                showForceLogoutMessage(message, remainingMs);
                fetch(forceLogoutRedirectUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': window.__csrfToken || '' }
                }).catch(function(){});
                if (forceLogoutTimer) {
                    clearTimeout(forceLogoutTimer);
                }
                forceLogoutTimer = setTimeout(function() {
                    clearForceLogoutState();
                    window.location.href = forceLogoutLoginUrl;
                }, remainingMs);
            };

            var resumeForceLogoutIfNeeded = function() {
                var raw = '';
                try {
                    raw = localStorage.getItem(forceLogoutStorageKey) || '';
                } catch (error) {
                    raw = '';
                }
                if (!raw) {
                    return;
                }
                var payload = null;
                try {
                    payload = JSON.parse(raw);
                } catch (error) {
                    clearForceLogoutState();
                    return;
                }
                var message = String((payload && payload.message) || '登录状态已失效，请重新登录');
                var expireAt = Number((payload && payload.expire_at) || 0);
                var remainingMs = Math.max(0, expireAt - Date.now());
                if (remainingMs <= 0) {
                    clearForceLogoutState();
                    window.location.href = forceLogoutLoginUrl;
                    return;
                }
                triggerForceLogout(message, remainingMs);
            };

            resumeForceLogoutIfNeeded();
            <?php if ($currentUser): ?>
            setInterval(function() {
                if (forceLogoutActive) {
                    return;
                }
                fetch('<?php echo $routeUrl('/api/check-user-status'); ?>', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status !== 'ok' && data.status !== 'not_logged_in') {
                        triggerForceLogout(data.message || '登录状态已失效，请重新登录', 3000);
                    } else if (data.status === 'not_logged_in') {
                        if (!forceLogoutActive) {
                            window.location.href = forceLogoutLoginUrl;
                        }
                    }
                })
                .catch(error => console.error('状态检查失败', error));
            }, 5000);
            <?php endif; ?>

            <?php
                $pageForceLogoutReason = (string) ($_SESSION['force_logout_reason'] ?? '');
                if ($pageForceLogoutReason === '') {
                    if (!empty($_SESSION['group_disabled_force_logout'])) {
                        $pageForceLogoutReason = 'group_disabled';
                    } elseif (!empty($_SESSION['account_status_force_logout'])) {
                        $pageForceLogoutReason = 'account_status';
                    } elseif (!empty($_SESSION['session_limit_force_logout'])) {
                        $pageForceLogoutReason = 'session_limit';
                    } elseif (!empty($_SESSION['session_version_force_logout'])) {
                        $pageForceLogoutReason = 'session_version';
                    }
                }
                $pageForceLogoutMessageMap = [
                    'group_disabled' => '您所属的用户组已被禁用，已被强制下线',
                    'account_status' => '账号状态异常，已被强制下线',
                    'session_limit' => '登录设备数量已超出限制，您已被自动下线',
                    'session_version' => '管理员修改了您的信息，请重新登录',
                ];
                $pageForceLogoutMessage = $pageForceLogoutMessageMap[$pageForceLogoutReason] ?? '';
            ?>
            <?php if ($pageForceLogoutMessage !== ''): ?>
            setTimeout(function() {
                triggerForceLogout('<?php echo htmlspecialchars($pageForceLogoutMessage, ENT_QUOTES, 'UTF-8'); ?>', 3000);
            }, 500);
            <?php endif; ?>
            <?php
                unset(
                    $_SESSION['group_disabled_force_logout'],
                    $_SESSION['account_status_force_logout'],
                    $_SESSION['session_limit_force_logout'],
                    $_SESSION['session_version_force_logout'],
                    $_SESSION['force_logout_reason']
                );
            ?>
        });
    </script>
</body>
</html>
