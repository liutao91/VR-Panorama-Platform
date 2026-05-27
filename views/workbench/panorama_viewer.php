<?php
declare(strict_types=1);
require_once __DIR__ . '/panorama_logo_shared.php';

$viewerBackUrl = isset($routeUrl) ? $routeUrl('/workbench', ['wb' => 'panorama']) : 'index.php?route=workbench&wb=panorama';
$viewerArticleViewBaseUrl = isset($routeUrl) ? $routeUrl('/article/view') : 'index.php?route=article/view';
$viewerMarzipanoLocalPath = __DIR__ . DIRECTORY_SEPARATOR . 'marzipano.js';
$viewerMarzipanoInline = is_file($viewerMarzipanoLocalPath) ? @file_get_contents($viewerMarzipanoLocalPath) : false;
$viewerUiLangOverride = '';

function isViewerEnglish(): bool {
  global $viewerUiLangOverride;
  $lang = strtolower(trim((string) ($viewerUiLangOverride !== '' ? $viewerUiLangOverride : ($_GET['ui_lang'] ?? ''))));
  return in_array($lang, ['en', 'en-us', 'english'], true);
}

function uiText(string $zh, string $en): string {
  return isViewerEnglish() ? $en : $zh;
}

function fail(int $status, string $message): void {
  global $viewerBackUrl;
  http_response_code($status);
  header('Content-Type: text/html; charset=utf-8');
  echo '<!doctype html><meta charset="utf-8"><title>' . h(uiText('错误', 'Error')) . '</title>';
  echo '<div style="font-family:system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, PingFang SC, Microsoft YaHei, sans-serif; padding:16px">';
  echo '<div style="margin-bottom:12px; font-weight:600">' . h(uiText('打开失败', 'Open Failed')) . '</div>';
  echo '<div style="white-space:pre-wrap; color:#b00020">' . htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div>';
  echo '<div style="margin-top:12px"><a href="' . htmlspecialchars((string) $viewerBackUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">' . h(uiText('返回', 'Back')) . '</a></div>';
  echo '</div>';
  exit;
}

function h(string $value): string {
  return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function appendQueryParam(string $url, string $key, string $value): string {
  if ($value === '') {
    return $url;
  }
  $sep = strpos($url, '?') === false ? '?' : '&';
  return $url . $sep . rawurlencode($key) . '=' . rawurlencode($value);
}

function normalizeExternalUrl(string $url): string {
  $url = trim($url);
  if ($url === '') {
    return '';
  }
  if (!preg_match('/^https?:\/\//i', $url)) {
    $url = 'http://' . $url;
  }
  return $url;
}

function extractHtmlTitle(string $html): string {
  if ($html === '') return '';
  if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $matches) && !empty($matches[1])) {
    return trim((string) $matches[1]);
  }
  if (preg_match('/<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $matches) && !empty($matches[1])) {
    return trim((string) $matches[1]);
  }
  if (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:title["\']/i', $html, $matches) && !empty($matches[1])) {
    return trim((string) $matches[1]);
  }
  return '';
}

function fetchExternalPageTitle(string $url): string {
  $url = normalizeExternalUrl($url);
  if ($url === '') {
    return uiText('未提供网址', 'No URL provided');
  }
  if (!function_exists('curl_init')) {
    return uiText('未启用 cURL', 'cURL is not available');
  }
  $targets = [$url];
  if (stripos($url, 'http://') === 0) {
    $targets[] = 'https://' . substr($url, 7);
  } elseif (stripos($url, 'https://') === 0) {
    $targets[] = 'http://' . substr($url, 8);
  }
  $lastError = '';

  foreach ($targets as $targetUrl) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $targetUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
    $html = curl_exec($ch);

    if (curl_errno($ch)) {
      $lastError = uiText('获取失败：', 'Fetch failed: ') . curl_error($ch);
      curl_close($ch);
      continue;
    }
    curl_close($ch);

    if (!is_string($html) || $html === '') {
      continue;
    }

    $rawTitle = extractHtmlTitle($html);
    if ($rawTitle === '') {
      continue;
    }

    $title = trim((string) $rawTitle);
    if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
      $encoding = mb_detect_encoding($title, ['UTF-8', 'GBK', 'GB2312', 'BIG5'], true);
      if ($encoding && strtoupper($encoding) !== 'UTF-8') {
        $title = mb_convert_encoding($title, 'UTF-8', $encoding);
      }
    }
    $title = trim(html_entity_decode($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    if ($title !== '') {
      return $title;
    }
  }

  return $lastError !== '' ? $lastError : uiText('未找到网页标题', 'No page title found');
}

if (isset($_GET['fetch_logo_title']) && (string) $_GET['fetch_logo_title'] === '1') {
  $targetUrl = (string) ($_GET['url'] ?? '');
  $title = fetchExternalPageTitle($targetUrl);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode([
    'success' => true,
    'title' => $title,
    'url' => normalizeExternalUrl($targetUrl),
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

$id = (string)($_GET['id'] ?? '');
$projectId = isset($_GET['project_id']) ? (int) $_GET['project_id'] : 0;
$isPermalinkView = isset($_GET['panorama_permalink']) && (string) $_GET['panorama_permalink'] === '1';
$requestedSceneId = (int)($_GET['scene_id'] ?? 0);
if ($requestedSceneId <= 0) {
    $requestedSceneId = $isPermalinkView ? 0 : (int) $id;
}
$permalinkToken = $isPermalinkView ? trim($id) : '';
$projectRecord = null;
$decodedPermalinkProjectId = 0;
$selectedSceneId = 0;
if ($isPermalinkView && $projectId <= 0 && $permalinkToken !== '') {
  if (isset($contentService) && $contentService instanceof \App\WorkbenchContentService) {
    $projectRecord = $contentService->getPanoramaProjectForPublicToken($permalinkToken);
    if (is_array($projectRecord)) {
      $projectId = (int) ($projectRecord['id'] ?? 0);
    }
  }
  if ($projectId <= 0) {
    if (isset($decodePanoramaProjectToken) && is_callable($decodePanoramaProjectToken)) {
      $decodedPermalinkProjectId = (int) $decodePanoramaProjectToken($permalinkToken);
    }
    if ($decodedPermalinkProjectId <= 0 && ctype_digit($permalinkToken)) {
      $decodedPermalinkProjectId = (int) $permalinkToken;
    }
    if ($decodedPermalinkProjectId > 0) {
      $projectId = $decodedPermalinkProjectId;
    }
  }
}
$debugMode = isset($_GET['debug']) && (string)$_GET['debug'] === '1';
$isEditorPreview = isset($_GET['editor_preview']) && (string) $_GET['editor_preview'] === '1';
$isPreviewSnapshotView = isset($_GET['preview_snapshot']) && (string) $_GET['preview_snapshot'] === '1';
$previewVersion = (string)($_GET['_pv'] ?? '');
$sceneSelectorMode = trim((string) ($_GET['scene_selector'] ?? ''));
$viewerSceneSelectorState = null;
$viewerLogoConfig = [
    'type' => 'none',
    'src' => '',
    'clickAction' => 'none',
    'linkUrl' => '',
    'linkTarget' => '_blank',
];

if ($projectId <= 0 && isset($database) && isset($currentUser) && is_numeric($id)) {
    $stmt = $database->pdo()->prepare('SELECT id, file_name, storage_path FROM media_files WHERE id = ? AND user_id = ? AND media_type = ? LIMIT 1');
    $stmt->execute([(int)$id, (int)$currentUser['id'], 'pano-image']);
    $record = $stmt->fetch();
    if ($record) {
        $storagePath = (string)($record['storage_path'] ?? '');
        if ($storagePath !== '') {
            $metaPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $storagePath), DIRECTORY_SEPARATOR);
            $workDir = dirname($metaPath);
            $fileNameTitle = (string)($record['file_name'] ?? $id);
        }
    }
}

if ((!isset($metaPath) || !is_file($metaPath)) && $projectId > 0 && isset($database) && isset($contentService) && $contentService instanceof \App\WorkbenchContentService) {
    if (!is_array($projectRecord)) {
        $projectRecord = $contentService->getPanoramaProjectForView($projectId);
    }
    if ($projectRecord) {
        $fileNameTitle = (string) ($projectRecord['file_name'] ?? $projectId);
        $accessMode = strtolower(trim((string) ($projectRecord['share_access_mode'] ?? 'allow')));
        if (!in_array($accessMode, ['allow', 'deny', 'password'], true)) {
            $accessMode = 'allow';
        }
        $isOwner = isset($currentUser['id']) && (int)$currentUser['id'] > 0 && (int)$currentUser['id'] === (int)($projectRecord['user_id'] ?? 0);
        $projectAccessible = $isOwner || $accessMode !== 'deny';
        if ($projectAccessible && !$isOwner && $accessMode === 'password') {
            $unlockMap = isset($_SESSION['panorama_share_unlock']) && is_array($_SESSION['panorama_share_unlock'])
                ? $_SESSION['panorama_share_unlock']
                : [];
            $projectAccessible = !empty($unlockMap['p' . $projectId]);
        }
        if ($projectAccessible) {
            if (!$isOwner) {
                $contentService->incrementPanoramaProjectViewCount($projectId);
            }
            $stateRaw = (string) ($projectRecord['editor_state'] ?? '');
            $state = $stateRaw !== '' ? json_decode($stateRaw, true) : null;
            if (is_array($state)) {
                $viewerSceneSelectorState = $state;
            }
            if (is_array($state) && is_array($state['logo'] ?? null)) {
                $logo = $state['logo'];
                $viewerLogoConfig = [
                    'type' => (isset($logo['type']) && (string) $logo['type'] === 'custom') ? 'custom' : 'none',
                    'src' => trim((string) ($logo['src'] ?? '')),
                    'clickAction' => (isset($logo['clickAction']) && (string) $logo['clickAction'] === 'link') ? 'link' : 'none',
                    'linkUrl' => trim((string) ($logo['linkUrl'] ?? '')),
                    'linkTarget' => in_array((string) ($logo['linkTarget'] ?? ''), ['_blank', '_self', 'modal'], true) ? (string) $logo['linkTarget'] : '_blank',
                ];
            }
            $sceneIds = [];
            if (is_array($state) && is_array($state['scenes'] ?? null)) {
                foreach ($state['scenes'] as $scene) {
                    if (!is_array($scene)) {
                        continue;
                    }
                    $sceneId = (int) ($scene['id'] ?? 0);
                    if ($sceneId > 0) {
                        $sceneIds[$sceneId] = true;
                    }
                }
            }
            $projectOwnerId = (int) ($projectRecord['user_id'] ?? 0);
            if ($requestedSceneId > 0 && isset($sceneIds[$requestedSceneId])) {
                $selectedSceneId = $requestedSceneId;
            } elseif ($requestedSceneId > 0 && $isPreviewSnapshotView) {
                $selectedSceneId = $requestedSceneId;
            } else {
                $activeSceneId = (int) ($projectRecord['active_scene_id'] ?? 0);
                if ($activeSceneId > 0 && isset($sceneIds[$activeSceneId])) {
                    $selectedSceneId = $activeSceneId;
                } elseif ($sceneIds) {
                    $selectedSceneId = (int) array_key_first($sceneIds);
                }
            }
            if ($selectedSceneId > 0 && $projectOwnerId > 0) {
                $stmt = $database->pdo()->prepare('SELECT id, file_name, storage_path FROM media_files WHERE id = ? AND user_id = ? AND media_type = ? LIMIT 1');
                $stmt->execute([$selectedSceneId, $projectOwnerId, 'pano-image']);
                $record = $stmt->fetch();
                if ($record) {
                    $storagePath = (string)($record['storage_path'] ?? '');
                    if ($storagePath !== '') {
                        $metaPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $storagePath), DIRECTORY_SEPARATOR);
                        $workDir = dirname($metaPath);
                    }
                }
            }
        }
    }
}

if ($viewerUiLangOverride === '') {
    $queryUiLang = trim((string) ($_GET['ui_lang'] ?? ''));
    if ($queryUiLang !== '') {
        $viewerUiLangOverride = $queryUiLang;
    } elseif (is_array($viewerSceneSelectorState)) {
        $stateUiLang = trim((string) ($viewerSceneSelectorState['uiLanguage'] ?? $viewerSceneSelectorState['language'] ?? ''));
        if ($stateUiLang !== '') {
            $viewerUiLangOverride = $stateUiLang;
        }
    }
}
$viewerUiLang = isViewerEnglish() ? 'en-US' : 'zh-CN';
$viewerHtmlLang = $viewerUiLang === 'en-US' ? 'en' : 'zh-CN';

if (!in_array($sceneSelectorMode, ['hidden', 'icon', 'interactive'], true)) {
    if ($isEditorPreview) {
        $sceneSelectorMode = 'icon';
    } elseif ($projectId > 0 && is_array($viewerSceneSelectorState)) {
        $sceneSelectorMode = 'interactive';
    } else {
        $sceneSelectorMode = 'hidden';
    }
}

$queryLogoType = trim((string) ($_GET['logo_type'] ?? ''));
$queryLogoSrc = trim((string) ($_GET['logo_src'] ?? ''));
$queryLogoClickAction = trim((string) ($_GET['logo_click_action'] ?? ''));
$queryLogoLinkUrl = trim((string) ($_GET['logo_link_url'] ?? ''));
$queryLogoLinkTarget = trim((string) ($_GET['logo_link_target'] ?? ''));
if ($queryLogoType !== '' || $queryLogoSrc !== '' || $queryLogoClickAction !== '' || $queryLogoLinkUrl !== '' || $queryLogoLinkTarget !== '') {
    $viewerLogoConfig['type'] = $queryLogoType === 'custom' ? 'custom' : 'none';
    $viewerLogoConfig['src'] = $queryLogoSrc;
    $viewerLogoConfig['clickAction'] = $queryLogoClickAction === 'link' ? 'link' : 'none';
    $viewerLogoConfig['linkUrl'] = $queryLogoLinkUrl;
    $viewerLogoConfig['linkTarget'] = in_array($queryLogoLinkTarget, ['_blank', '_self', 'modal'], true) ? $queryLogoLinkTarget : '_blank';
}

if (!isset($metaPath) || !is_file($metaPath)) {
    if (!preg_match('/^[a-f0-9]{12,64}$/', $id)) {
        fail(404, uiText('全景文件不存在或无权访问。', 'Panorama file does not exist or access is denied.'));
    }
    $workDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'marzipano-no6' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . $id;
    $metaPath = $workDir . DIRECTORY_SEPARATOR . 'meta.json';
    $fileNameTitle = $id;
}

if (!is_file($metaPath)) {
  fail(404, uiText('未找到切片数据。请先在首页上传并处理。', 'Tile data not found. Please upload and process on the homepage first.'));
}

if (!is_string($viewerMarzipanoInline) || $viewerMarzipanoInline === '') {
  fail(500, uiText('本地 marzipano.js 不存在或不可读。', 'Local marzipano.js is missing or unreadable.'));
}

$metaRaw = @file_get_contents($metaPath);
$meta = is_string($metaRaw) ? json_decode($metaRaw, true) : null;
if (!is_array($meta) || ($meta['mode'] ?? '') !== 'cube') {
  fail(404, uiText('当前数据不是可浏览的立方体瓦片。', 'Current data is not browsable cube tiles.'));
}

$tileSize = (int)($meta['tileSize'] ?? 0);
$cubeSize = (int)($meta['cubeSize'] ?? ($meta['faceSize'] ?? 0));
$fullWidth = (int)($meta['fullWidth'] ?? 0);
$fullHeight = (int)($meta['fullHeight'] ?? 0);
$tilesPattern = (string)($meta['tilesPattern'] ?? '');

if (isset($storagePath) && $storagePath !== '') {
  $publicBasePath = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
  if ($publicBasePath === '' || $publicBasePath === '.') {
    $publicBasePath = '';
  }
  $storageDir = trim(str_replace('\\', '/', dirname($storagePath)), '/');
  if ($storageDir !== '') {
    $tilesPattern = $publicBasePath . '/' . $storageDir . '/cube_{f}/{z}/{y}/{x}.jpg';
    $meta['thumb'] = $publicBasePath . '/' . $storageDir . '/thumb.jpg';
  }
}

if ($tileSize <= 0 || $cubeSize <= 0 || $tilesPattern === '') {
  fail(500, uiText('meta.json 缺少必要字段。', 'meta.json is missing required fields.'));
}

if ($previewVersion !== '') {
  $tilesPattern = appendQueryParam($tilesPattern, '_pv', $previewVersion);
  if (isset($meta['thumb']) && is_string($meta['thumb']) && $meta['thumb'] !== '') {
    $meta['thumb'] = appendQueryParam($meta['thumb'], '_pv', $previewVersion);
  }
}

// 统一确保 $meta['thumb'] 为基于站点的绝对路径，避免伪静态层级导致 404
if (isset($meta['thumb']) && is_string($meta['thumb']) && $meta['thumb'] !== '') {
  if (!preg_match('/^(https?:)?\/\//', $meta['thumb']) && strpos($meta['thumb'], 'data:') !== 0) {
      $baseDir = isset($panoramaBaseDir) && $panoramaBaseDir !== '' ? rtrim($panoramaBaseDir, '/') : '';
      if ($meta['thumb'][0] !== '/') {
          $meta['thumb'] = '/' . $meta['thumb'];
      }
      $meta['thumb'] = $baseDir . $meta['thumb'];
  }
}

foreach (['f', 'r', 'b', 'l', 'u', 'd'] as $face) {
  $tilePath = $workDir . DIRECTORY_SEPARATOR . 'cube_' . $face . DIRECTORY_SEPARATOR . '0' . DIRECTORY_SEPARATOR . '0' . DIRECTORY_SEPARATOR . '0.jpg';
  if (!is_file($tilePath)) {
    fail(404, uiText('未找到完整的立方体瓦片数据。', 'Complete cube tile data was not found.'));
  }
}

$cubeLevels = [];
$metaLevels = $meta['levels'] ?? null;
if (is_array($metaLevels)) {
  foreach ($metaLevels as $lv) {
    if (!is_array($lv)) {
      continue;
    }
    $size = (int)($lv['size'] ?? 0);
    $levelTileSize = (int)($lv['tileSize'] ?? 0);
    if ($size > 0 && $levelTileSize > 0) {
      $entry = [
        'tileSize' => $levelTileSize,
        'size' => $size,
      ];
      if (isset($lv['fallbackOnly'])) {
        $entry['fallbackOnly'] = (bool)$lv['fallbackOnly'];
      }
      $cubeLevels[] = $entry;
    }
  }
}
if (count($cubeLevels) === 0) {
  for ($size = $tileSize; $size < $cubeSize; $size *= 2) {
    $cubeLevels[] = [
      'tileSize' => $tileSize,
      'size' => $size,
      'fallbackOnly' => $size === $tileSize && $size < $cubeSize,
    ];
  }
  $cubeLevels[] = [
    'tileSize' => $tileSize,
    'size' => $cubeSize,
    'fallbackOnly' => false,
  ];
}
if (count($cubeLevels) === 1 && !empty($cubeLevels[0]['fallbackOnly'])) {
  $cubeLevels[0]['fallbackOnly'] = false;
}

$mode = 'cube';
$width = $cubeSize;
$height = $cubeSize;
$cubeResolution = max(1, $cubeSize);
if ($fullWidth <= 0 || $fullHeight <= 0) {
  $fullWidth = $cubeSize * 4;
  $fullHeight = $cubeSize * 2;
}

if (isset($_GET['fetch_scene_payload']) && (string) $_GET['fetch_scene_payload'] === '1') {
  $payloadSceneFolderId = '';
  $targetSceneId = $isPermalinkView ? (string)$selectedSceneId : (string)$id;
  $payloadSceneName = (string) ($fileNameTitle ?? $targetSceneId);
  $payloadSceneThumb = '';
  $payloadSceneHotspots = [];
  if (is_array($viewerSceneSelectorState) && is_array($viewerSceneSelectorState['scenes'] ?? null)) {
    $requestedFolderId = trim((string) ($_GET['scene_folder_id'] ?? ''));
    $matchedScene = null;
    foreach ($viewerSceneSelectorState['scenes'] as $sceneItem) {
      if (!is_array($sceneItem)) {
        continue;
      }
      $candidateId = trim((string) ($sceneItem['id'] ?? ''));
      if ($candidateId !== $targetSceneId) {
        continue;
      }
      $candidateFolderId = trim((string) ($sceneItem['folderId'] ?? ''));
      if ($requestedFolderId !== '' && $candidateFolderId === $requestedFolderId) {
        $matchedScene = $sceneItem;
        break;
      }
      if ($matchedScene === null) {
        $matchedScene = $sceneItem;
      }
    }
    if (is_array($matchedScene)) {
      $payloadSceneFolderId = trim((string) ($matchedScene['folderId'] ?? ''));
      $payloadSceneName = trim((string) ($matchedScene['name'] ?? $payloadSceneName));
      $payloadSceneThumb = trim((string) ($matchedScene['thumb'] ?? ''));
      if ($payloadSceneThumb !== '' && !preg_match('/^(https?:)?\/\//', $payloadSceneThumb) && strpos($payloadSceneThumb, 'data:') !== 0) {
        $baseDir = isset($panoramaBaseDir) && $panoramaBaseDir !== '' ? rtrim($panoramaBaseDir, '/') : '';
        if ($payloadSceneThumb[0] !== '/') {
            $payloadSceneThumb = '/' . $payloadSceneThumb;
        }
        $payloadSceneThumb = $baseDir . $payloadSceneThumb;
      }
      $payloadSceneHotspots = is_array($matchedScene['hotspots'] ?? null) ? $matchedScene['hotspots'] : [];
    }
  }
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode([
    'success' => true,
    'sceneId' => $targetSceneId,
    'fileNameTitle' => (string) ($fileNameTitle ?? $targetSceneId),
    'folderId' => $payloadSceneFolderId,
    'sceneName' => $payloadSceneName,
    'thumb' => $payloadSceneThumb,
    'hotspots' => $payloadSceneHotspots,
    'mode' => $mode,
    'cubeLevels' => $cubeLevels,
    'tilesPattern' => $tilesPattern,
    'cubeResolution' => $cubeResolution,
    'fullWidth' => $fullWidth,
    'fullHeight' => $fullHeight,
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

?>
<!doctype html>
<html lang="<?= h($viewerHtmlLang) ?>">
  <head>
    <?php
    $viewerBaseHref = '/';
    if (isset($panoramaBaseDir) && $panoramaBaseDir !== '') {
        $viewerBaseHref = $panoramaBaseDir . '/';
    }
    ?>
    <base href="<?= h($viewerBaseHref) ?>">
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <title><?= h($fileNameTitle) ?></title>
    <script>
      (function() {
        var primaryBase = <?= json_encode($fontAwesomeBaseUrl ?? 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@7.2.0', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        var backupBase = <?= json_encode($fontAwesomeBackupBaseUrl ?? '', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        var fallbackApplied = false;
        function applyFontAwesomeBase(baseUrl, withFallback) {
          if (!baseUrl) return;
          var allCss = document.createElement('link');
          allCss.rel = 'stylesheet';
          allCss.href = String(baseUrl).replace(/\/$/, '') + '/css/all.min.css';
          if (withFallback) {
            allCss.onerror = applyFontAwesomeFallback;
          }
          document.head.appendChild(allCss);
          var shimsCss = document.createElement('link');
          shimsCss.rel = 'stylesheet';
          shimsCss.href = String(baseUrl).replace(/\/$/, '') + '/css/v4-shims.min.css';
          if (withFallback) {
            shimsCss.onerror = applyFontAwesomeFallback;
          }
          document.head.appendChild(shimsCss);
        }
        function applyFontAwesomeFallback() {
          if (!backupBase || backupBase === primaryBase || fallbackApplied) return;
          fallbackApplied = true;
          applyFontAwesomeBase(backupBase, false);
        }
        applyFontAwesomeBase(primaryBase, true);
        window.__twPanoramaViewerApplyFontAwesomeFallback = applyFontAwesomeFallback;
      })();
    </script>
    <style>
      html, body { height: 100%; margin: 0; overflow: hidden; overscroll-behavior: none; -webkit-overflow-scrolling: auto; touch-action: none; }
      body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, "PingFang SC", "Microsoft YaHei", sans-serif; background: #111; color: #fff; overscroll-behavior: none; touch-action: none; }
      #pano { position: fixed; left: 0; top: 0; width: 100vw; height: 100vh; height: 100dvh; z-index: 1; touch-action: none; }
      .topbar { position: fixed; left: 0; right: 0; top: 0; height: 48px; display: flex; align-items: center; gap: 12px; padding: 0 12px; background: rgba(0,0,0,0.3); backdrop-filter: blur(8px); z-index: 20; white-space: nowrap; overflow-x: auto; -webkit-overflow-scrolling: touch; color: #fff; text-shadow: 0 1px 2px rgba(0,0,0,0.6); -ms-overflow-style: none; scrollbar-width: none; touch-action: none; }
      body.debug-off .topbar { display: none; }
      body.debug-off .right-controls { top: 44px; }
      .viewer-subtitle-bar { position: fixed; left: 0; right: 0; top: 48px; z-index: 34; display: flex; align-items: center; justify-content: center; padding: 0; pointer-events: none; opacity: 1; visibility: visible; transition: opacity .32s ease, visibility 0s linear 0s; }
      body.debug-off .viewer-subtitle-bar { top: 0; }
      .viewer-subtitle-bar.hidden { opacity: 0; visibility: hidden; transition: opacity .32s ease, visibility 0s linear .32s; }
      .viewer-subtitle-bar.is-clickable { pointer-events: auto; cursor: pointer; }
      .viewer-subtitle-surface { position: relative; width: 100%; height: 28px; overflow: hidden; box-sizing: border-box; transition: background-color .32s ease, color .32s ease; }
      .viewer-subtitle-static { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; line-height: 28px; text-align: center; }
      .viewer-subtitle-marquee { position: absolute; inset: 0; overflow: hidden; white-space: nowrap; line-height: 28px; }
      .viewer-subtitle-marquee.hidden { display: none; }
      .viewer-subtitle-marquee-track { position: absolute; left: 0; top: 0; display: inline-block; white-space: nowrap; will-change: transform; }
      .viewer-subtitle-marquee-text { display: inline-block; white-space: nowrap; }
      .topbar::-webkit-scrollbar { display: none; }
      .topbar a { color: #fff; text-decoration: none; flex-shrink: 0; }
      .topbar a:hover { text-decoration: underline; }
      .meta { color: rgba(255,255,255,0.9); font-size: 13px; display: flex; gap: 12px; }
      .meta span { display: inline-block; }
      #status-line { margin-left: auto; padding-left: 12px; flex-shrink: 0; align-items: center; gap: 10px; }
      #stats { white-space: nowrap; }
      #fov-meta { white-space: nowrap; border-left: 1px solid rgba(255,255,255,0.2); padding-left: 10px; }
      #orient-meta { line-height: 1.35; }
      #orient-meta .orient-line { display: flex; align-items: baseline; gap: 10px; }
      #orient-meta .orient-label { width: 4.2em; flex-shrink: 0; color: rgba(255,255,255,0.85); }
      #orient-meta .orient-values { display: flex; gap: 10px; flex-wrap: wrap; }
      #orient-meta .orient-values span { white-space: nowrap; }

      :root { --viewer-edge-gap: 12px; }
      .right-controls { position: fixed; right: var(--viewer-edge-gap); top: 88px; display: flex; flex-direction: column; gap: 8px; z-index: 30; pointer-events: auto; }
      .control-btn { width: 40px; height: 40px; background: rgba(0,0,0,0.6); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; cursor: pointer; transition: background 0.2s; backdrop-filter: blur(4px); border: 1px solid rgba(255,255,255,0.1); touch-action: none; user-select: none; -webkit-user-select: none; }
      .control-btn:hover { background: rgba(0,0,0,0.8); }
      .control-btn svg { width: 20px; height: 20px; fill: currentColor; }
      .control-btn__icon { width: 20px; height: 20px; display: inline-flex; align-items: center; justify-content: center; transform-origin: 50% 50%; will-change: transform; }
      .control-btn__icon.fa-solid,
      .control-btn__icon.fa-regular,
      .control-btn__icon.fa-brands,
      .control-btn__icon.fa { font-size: 18px; line-height: 1; }
      .control-btn__icon svg { width: 20px; height: 20px; display: block; }
      .control-btn.is-active { background: #0b57d0; }
      .zoom-controls { position: fixed; right: var(--viewer-edge-gap); bottom: var(--viewer-edge-gap); display: flex; flex-direction: column; gap: 8px; z-index: 30; pointer-events: auto; }
      .mobile-only { display: none; }
      .viewer-logo-wrap { position: fixed; top: 44px; left: var(--viewer-edge-gap); z-index: 32; display: none; }
      body.debug-on .viewer-logo-wrap { top: 88px; }
      body:not(.has-subtitle) .viewer-subtitle-bar { opacity: 0; visibility: hidden; pointer-events: none; transition: opacity .2s ease, visibility 0s linear .2s; }
      body:not(.has-subtitle) .right-controls { top: 60px; }
      body:not(.has-subtitle).debug-off .right-controls { top: 12px; }
      body:not(.has-subtitle) .viewer-logo-wrap { top: var(--viewer-edge-gap); }
      body:not(.has-subtitle).debug-on .viewer-logo-wrap { top: 60px; }
      .viewer-view-guide { position: fixed; inset: 0; z-index: 33; pointer-events: none; opacity: 0; visibility: hidden; transition: opacity .2s ease, visibility 0s linear .2s; }
      .viewer-view-guide.visible { opacity: 1; visibility: visible; transition: opacity .2s ease, visibility 0s linear 0s; }
      .viewer-view-guide__frame {
        box-sizing: border-box;
        position: absolute;
        left: 50%;
        top: 50%;
        width: 700px;
        height: 400px;
        max-width: calc(100vw - 40px);
        max-height: calc(100vh - 40px);
        transform: translate(-50%, -50%);
        border: 1px dashed rgba(255, 255, 255, 0.5);
        background:
          linear-gradient(to right, #fff, #fff) 0 0 / 24px 4px no-repeat,
          linear-gradient(to bottom, #fff, #fff) 0 0 / 4px 24px no-repeat,
          linear-gradient(to left, #fff, #fff) 100% 0 / 24px 4px no-repeat,
          linear-gradient(to bottom, #fff, #fff) 100% 0 / 4px 24px no-repeat,
          linear-gradient(to right, #fff, #fff) 0 100% / 24px 4px no-repeat,
          linear-gradient(to top, #fff, #fff) 0 100% / 4px 24px no-repeat,
          linear-gradient(to left, #fff, #fff) 100% 100% / 24px 4px no-repeat,
          linear-gradient(to top, #fff, #fff) 100% 100% / 4px 24px no-repeat;
        background-origin: border-box;
        box-shadow: 0 0 0 1px rgba(0,0,0,.08) inset;
        transition: width .18s ease, height .18s ease, opacity .18s ease;
      }
      .viewer-view-guide__frame.hidden { opacity: 0; }
      .viewer-view-guide__inner-panel {
        position: absolute;
        left: 50%;
        bottom: 20px;
        transform: translateX(-50%);
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 12px;
        pointer-events: auto;
      }
      .viewer-view-guide__inner-check {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        user-select: none;
        color: #fff;
        font-size: 13px;
        font-weight: 500;
        background: rgba(30, 41, 59, 0.85);
        padding: 4px 10px;
        border-radius: 4px;
      }
      .viewer-view-guide__inner-check input { accent-color: #3b82f6; cursor: pointer; }
      .viewer-view-guide__inner-btn {
        height: 36px;
        padding: 0 16px;
        border: 1px solid rgba(255,255,255,.12);
        border-radius: 6px;
        background: #3b82f6;
        color: #fff;
        font-size: 13px;
        font-weight: 500;
        cursor: pointer;
        transition: background-color .15s ease, border-color .15s ease, transform .15s ease;
      }
      .viewer-view-guide__inner-btn:hover { background: #2563eb; }
      .viewer-view-guide__inner-btn:active { transform: translateY(1px); }
      .viewer-view-guide__badges {
        position: absolute;
        left: 50%;
        top: calc(50% + clamp(96px, 13vh, 170px));
        transform: translateX(-50%);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        flex-wrap: wrap;
        max-width: min(92vw, 960px);
      }
      .viewer-view-guide__badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-height: 28px;
        padding: 0 10px;
        border-radius: 999px;
        background: rgba(15,23,42,.72);
        border: 1px solid rgba(255,255,255,.12);
        color: rgba(255,255,255,.94);
        font-size: 12px;
        backdrop-filter: blur(10px);
      }
      .viewer-view-guide__badge.hidden { display: none; }
      .viewer-view-guide__badge strong { font-weight: 700; }
      .viewer-logo-link { display: inline-block; }
      .viewer-logo-img { height: auto; width: auto; max-height: min(90px, 20vh); max-width: min(45vw, 420px); display: block; border-radius: 6px; user-select: none; -webkit-user-select: none; }
      .viewer-logo-placeholder { width: 180px; height: min(90px, 20vh); min-height: 56px; border-radius: 6px; border: 2px dashed rgba(59,130,246,0.75); background: rgba(59,130,246,0.18); color: rgba(29,78,216,0.95); font-size: 14px; font-weight: 600; letter-spacing: .02em; display: none; align-items: center; justify-content: center; text-align: center; user-select: none; -webkit-user-select: none; }
      .viewer-logo-wrap.placeholder .viewer-logo-placeholder { display: inline-flex; }
      .viewer-logo-wrap.placeholder .viewer-logo-img { display: none; }
      .logo-link-modal { position: fixed; inset: 0; z-index: 99999; display: flex; align-items: center; justify-content: center; padding: 14px; opacity: 0; pointer-events: none; background: rgba(2,6,23,0.6); backdrop-filter: blur(3px); transition: opacity .22s cubic-bezier(0.22, 1, 0.36, 1); will-change: opacity; }
      .logo-link-modal.active { pointer-events: auto; }
      .logo-link-modal.visible { opacity: 1; }
      .logo-link-modal__mask { position: absolute; inset: 0; background: transparent; backdrop-filter: none; opacity: 1; }
      .logo-link-modal__panel { position: relative; display: flex; flex-direction: column; width: 100%; max-width: 1024px; height: 78vh; margin: 0 12px; background: #fff; border-radius: 24px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 25px 50px -12px rgba(15,23,42,.38); transform: translateY(8px) scale(.96); opacity: 0; transition: transform .22s cubic-bezier(0.22, 1, 0.36, 1), opacity .22s cubic-bezier(0.22, 1, 0.36, 1), width .22s ease, height .22s ease, border-radius .22s ease, margin .22s ease; will-change: transform, opacity; }
      .logo-link-modal.visible .logo-link-modal__panel { transform: translateY(0) scale(1); opacity: 1; }
      .logo-link-modal.maximized { padding: 0; }
      .logo-link-modal.maximized .logo-link-modal__panel { width: 100vw; max-width: none; height: 100vh; height: 100dvh; margin: 0; border-radius: 0; }
      .logo-link-modal__header { display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding: 16px 20px; background: #fff; }
      .logo-link-modal__title { margin: 0; font-size: 16px; font-weight: 600; color: #1e293b; }
      .logo-link-modal__actions { display: flex; align-items: center; gap: 8px; }
      .logo-link-modal__btn { display: inline-flex; width: 36px; height: 36px; align-items: center; justify-content: center; border-radius: 10px; border: 1px solid #e2e8f0; background: #fff; color: #64748b; cursor: pointer; transition: all .2s ease; touch-action: none; }
      .logo-link-modal__btn:hover { border-color: #cbd5e1; color: #334155; }
      .logo-link-modal__btn.close:hover { border-color: #fecaca; color: #ef4444; }
      .logo-link-modal__frame { width: 100%; height: 100%; border: 0; background: #fff; }
      .viewer-scene-selector-toggle-wrap { position: fixed; left: var(--viewer-edge-gap); bottom: var(--viewer-edge-gap); z-index: 40; }
      .viewer-scene-selector-toggle { width: 40px; height: 40px; padding: 0; border-radius: 50%; background: rgba(0,0,0,0.6); border: 1px solid rgba(255,255,255,0.1); color: #fff; display: inline-flex; align-items: center; justify-content: center; transition: background .2s ease, opacity .2s ease; backdrop-filter: blur(4px); cursor: pointer; touch-action: none; }
      .viewer-scene-selector-toggle:hover { background: rgba(0,0,0,0.8); }
      .viewer-scene-selector-toggle[disabled] { cursor: default; opacity: .72; }
      .viewer-scene-selector-toggle svg { width: 20px; height: 20px; fill: currentColor; }
      .viewer-scene-selector-panel { position: fixed; left: 12px; bottom: 56px; z-index: 41; width: auto; max-width: calc(100vw - 24px); border-radius: 12px; border: 1px solid rgba(255,255,255,0.16); background: rgba(0,0,0,0.62); box-shadow: 0 10px 28px rgba(0,0,0,0.35); overflow: hidden; backdrop-filter: blur(4px); }
      .viewer-scene-selector-panel.hidden { display: none; }
      .viewer-scene-selector-group-wrap { }
      .viewer-scene-selector-group-wrap.hidden,
      .viewer-scene-selector-row.hidden { display: none; }
      .viewer-scene-selector-row { position: relative; touch-action: none; }
      .viewer-scene-selector-row.root { height: 36px; }
      .viewer-scene-selector-row.child { height: 32px; }
      .viewer-scene-selector-row.scenes { height: 112px; display: flex; align-items: center; justify-content: center; }
      .viewer-scene-selector-row-sep { position: absolute; left: 0; right: 0; bottom: 0; height: 1px; background: rgba(255,255,255,0.14); z-index: 0; }
      .viewer-scene-selector-scroll-btn { position: absolute; top: 0; bottom: 0; width: 16px; display: inline-flex; align-items: center; justify-content: center; color: rgba(255,255,255,0.75); background: rgba(0,0,0,0.24); border: 0; cursor: pointer; z-index: 10; touch-action: none; }
      .viewer-scene-selector-scroll-btn.left { left: 0; border-right: 1px solid rgba(255,255,255,0.14); }
      .viewer-scene-selector-scroll-btn.right { right: 0; border-left: 1px solid rgba(255,255,255,0.14); }
      .viewer-scene-selector-scroll-btn:hover { color: #fff; }
      .viewer-scene-selector-scroll-btn.opacity-40 { opacity: .4; }
      .viewer-scene-selector-scroll-btn.pointer-events-none { pointer-events: none; }
      .viewer-scene-selector-track { position: absolute; z-index: 10; inset-y: 0; left: 16px; right: 16px; overflow-x: auto; overflow-y: hidden; scrollbar-width: none; -ms-overflow-style: none; touch-action: none; }
      .viewer-scene-selector-track::-webkit-scrollbar { height: 0; }
      .viewer-scene-selector-tabs { padding: 0 8px; height: 100%; display: flex; align-items: flex-end; gap: 6px; white-space: nowrap; }
      .viewer-scene-selector-scenes { padding: 0 0 4px; display: flex; align-items: center; color: rgba(255,255,255,0.82); background: transparent; }
      .viewer-scene-selector-scrollbar { position: absolute; left: 16px; right: 16px; bottom: 0; height: 2px; background: rgba(255,255,255,0.22); border-radius: 999px; opacity: 0; transition: opacity .15s ease; cursor: pointer; z-index: 20; touch-action: none; }
      .viewer-scene-selector-row.scenes .viewer-scene-selector-scrollbar { bottom: 2px; }
      .viewer-scene-selector-scrollbar.hidden { display: none; }
      .viewer-scene-selector-scrollbar-thumb { height: 2px; background: rgba(255,255,255,0.65); border-radius: 999px; cursor: pointer; }
      .viewer-scene-selector-tab { display: inline-flex; align-items: center; justify-content: center; align-self: flex-end; margin: 0; border: 1px solid rgba(255,255,255,0.18); background: transparent; color: rgba(255,255,255,0.66); white-space: nowrap; transition: all .2s ease; flex-shrink: 0; line-height: 1; touch-action: none; }
      .viewer-scene-selector-tab:hover { border-color: rgba(255,255,255,0.3); background: transparent; color: #fff; }
      .viewer-scene-selector-tab.root { height: 28px; padding: 0 12px; border-radius: 8px 8px 0 0; font-size: 12px; font-weight: 600; }
      .viewer-scene-selector-tab.child { height: 24px; padding: 0 10px; border-radius: 8px 8px 0 0; font-size: 12px; }
      .viewer-scene-selector-tab.root.active { height: 32px; }
      .viewer-scene-selector-tab.child.active { height: 28px; }
      .viewer-scene-selector-tab.active { border-color: rgba(255,255,255,0.32); border-bottom-color: transparent; background: rgba(0,0,0,0.55); color: #fff; margin-bottom: -1px; }
      .viewer-scene-selector-empty { color: rgba(255,255,255,0.55); padding: 12px 8px; font-size: 13px; }
      .viewer-scene-selector-scene-strip { display: inline-flex; align-items: center; gap: 8px; padding: 0 8px; }
      .viewer-scene-selector-scene-card { width: 96px; height: 98px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.2); padding: 6px; text-align: left; flex-shrink: 0; background: rgba(0,0,0,0.35); transition: border-color .2s ease, box-shadow .2s ease, background .2s ease; color: rgba(255,255,255,0.82); box-sizing: border-box; touch-action: none; }
      .viewer-scene-selector-scene-card:hover { border-color: rgba(255,255,255,0.35); }
      .viewer-scene-selector-scene-card.active { border-color: #0b57d0; box-shadow: 0 0 0 2px rgba(11,87,208,0.45); background: rgba(0,0,0,0.55); color: #fff; }
      .viewer-scene-selector-scene-thumb { height: 62px; border-radius: 8px; background: rgba(0,0,0,0.45); overflow: hidden; border: 1px solid rgba(255,255,255,0.1); }
      .viewer-scene-selector-scene-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
      .viewer-scene-selector-scene-thumb-empty { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: rgba(255,255,255,0.45); font-size: 11px; }
      .viewer-scene-selector-scene-title { margin-top: 4px; font-size: 11px; line-height: 16px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
      .viewer-hotspot-shell { position: absolute; opacity: 0; transition: opacity .22s cubic-bezier(0.22, 1, 0.36, 1); will-change: transform, opacity; transform: translateZ(0); pointer-events: none; }
      .viewer-hotspot-shell.is-visible { opacity: 1; }
      .viewer-hotspot-shell.is-exiting { opacity: 0; pointer-events: none; }
      .viewer-hotspot { position: relative; display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border: 0; background: transparent; color: #fff; cursor: pointer; padding: 0; touch-action: none; pointer-events: auto; overflow: visible; will-change: transform; transform: translateZ(0); }
      .viewer-hotspot-dot { position: relative; width: 24px; height: 24px; border-radius: 50%; background: rgba(0,0,0,0.45); border: 1px solid rgba(255,255,255,0.5); box-shadow: 0 2px 10px rgba(0,0,0,0.3); display: inline-flex; align-items: center; justify-content: center; font-size: 12px; flex-shrink: 0; backdrop-filter: blur(2px); will-change: transform; }
      .viewer-hotspot-dot > i { position: absolute; left: 50%; top: 50%; display: inline-flex; align-items: center; justify-content: center; line-height: 1; transform: translate(-50%, -50%); transform-origin: center center; }
      .viewer-hotspot:not(.dragging):not(.release-pop):hover .viewer-hotspot-dot { background: rgba(0,0,0,0.6); transform: scale(1.1); transition: transform 0.2s; }
      .viewer-hotspot-label { position: absolute; left: 50%; bottom: calc(100% + 4px); max-width: 160px; height: 24px; padding: 0 10px; border-radius: 999px; background: rgba(0,0,0,0.45); border: 1px solid rgba(255,255,255,0.25); display: inline-flex; align-items: center; justify-content: center; font-size: 13px; line-height: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; backdrop-filter: blur(2px); transform-origin: center center; transform: translateX(-50%); transition: transform 0.12s ease, opacity 0.12s ease; pointer-events: none; }
      .viewer-hotspot-label.is-hover-only { opacity: 0; visibility: hidden; transform: translateX(-50%) scale(0.96); }
      .viewer-hotspot-label.is-toggle-show { animation: viewerHotspotLabelToggleShow 0.22s cubic-bezier(.2,.8,.2,1); }
      .viewer-hotspot-label.is-toggle-hide { opacity: 1; visibility: visible; animation: viewerHotspotLabelToggleHide 0.22s cubic-bezier(.2,.8,.2,1) forwards; }
      .viewer-hotspot:hover .viewer-hotspot-label.is-hover-only,
      .viewer-hotspot:focus-visible .viewer-hotspot-label.is-hover-only { opacity: 1; visibility: visible; transform: translateX(-50%) scale(1); }
      .viewer-hotspot:not(.dragging):not(.release-pop):hover .viewer-hotspot-label,
      .viewer-hotspot:not(.dragging):not(.release-pop):focus-visible .viewer-hotspot-label { animation: viewerHotspotLabelHoverPop 0.22s cubic-bezier(.2,.8,.2,1); }
      .viewer-hotspot-dot { transform-origin: center center; transition: transform 0.12s ease; }
      body.is-panning .viewer-hotspot-dot,
      body.is-panning .viewer-hotspot-label { transition: none !important; animation: none !important; backdrop-filter: none !important; }
      body.is-panning .viewer-hotspot:not(.dragging):not(.release-pop):hover .viewer-hotspot-dot { transform: none !important; }
      body.is-panning .viewer-hotspot:not(.dragging):not(.release-pop):hover .viewer-hotspot-label,
      body.is-panning .viewer-hotspot:not(.dragging):not(.release-pop):focus-visible .viewer-hotspot-label { animation: none !important; }
      body.is-panning .topbar,
      body.is-panning .control-btn,
      body.is-panning .viewer-scene-selector-toggle,
      body.is-panning .viewer-scene-selector-panel { backdrop-filter: none !important; }
      .viewer-hotspot.dragging .viewer-hotspot-label { transform: translateX(-50%) scale(0.93); }
      .viewer-hotspot.dragging .viewer-hotspot-dot { transform: scale(0.94); }
      .viewer-hotspot.release-pop .viewer-hotspot-label { animation: viewerHotspotLabelPop 0.22s cubic-bezier(.2,.8,.2,1); }
      .viewer-hotspot.release-pop .viewer-hotspot-dot { animation: viewerHotspotDotPop 0.22s cubic-bezier(.2,.8,.2,1); }
      .viewer-hotspot.is-active .viewer-hotspot-dot { background: rgba(37,99,235,0.78); border-color: rgba(191,219,254,0.95); box-shadow: 0 0 0 2px rgba(37,99,235,0.3), 0 4px 14px rgba(0,0,0,0.28); }
      .viewer-hotspot.is-active .viewer-hotspot-label { background: rgba(37,99,235,0.72); border-color: rgba(191,219,254,0.92); color: #eff6ff; }
      .viewer-hotspot.dragging { cursor: grabbing; }
      @keyframes viewerHotspotLabelPop {
        0% { transform: translateX(-50%) scale(0.93); }
        55% { transform: translateX(-50%) scale(1.08); }
        100% { transform: translateX(-50%) scale(1); }
      }
      @keyframes viewerHotspotLabelHoverPop {
        0% { transform: translateX(-50%) scale(1); }
        55% { transform: translateX(-50%) scale(1.08); }
        100% { transform: translateX(-50%) scale(1); }
      }
      @keyframes viewerHotspotLabelToggleShow {
        0% { opacity: 0; visibility: visible; transform: translateX(-50%) scale(0.96); }
        55% { opacity: 1; visibility: visible; transform: translateX(-50%) scale(1.08); }
        100% { opacity: 1; visibility: visible; transform: translateX(-50%) scale(1); }
      }
      @keyframes viewerHotspotLabelToggleHide {
        0% { opacity: 1; visibility: visible; transform: translateX(-50%) scale(1); }
        55% { opacity: 1; visibility: visible; transform: translateX(-50%) scale(1.08); }
        100% { opacity: 0; visibility: hidden; transform: translateX(-50%) scale(0.96); }
      }
      @keyframes viewerHotspotDotPop {
        0% { transform: scale(0.94); }
        55% { transform: scale(1.12); }
        100% { transform: scale(1); }
      }
      .viewer-hotspot-modal { position: fixed; inset: 0; z-index: 85; display: flex; align-items: center; justify-content: center; background: rgba(2,6,23,0.6); backdrop-filter: blur(3px); overscroll-behavior: none; opacity: 0; pointer-events: none; transition: opacity .22s cubic-bezier(0.22, 1, 0.36, 1); }
      .viewer-hotspot-modal.active { pointer-events: auto; }
      .viewer-hotspot-modal.visible { opacity: 1; }
      .viewer-hotspot-modal__panel { width: min(92vw, 560px); max-height: 82vh; background: #fff; color: #111827; border-radius: 14px; overflow: hidden; box-shadow: 0 24px 50px rgba(0,0,0,0.35); touch-action: none; transform: scale(.95); opacity: 0; transition: transform .22s cubic-bezier(0.22, 1, 0.36, 1), opacity .22s cubic-bezier(0.22, 1, 0.36, 1); }
      .viewer-hotspot-modal.visible .viewer-hotspot-modal__panel { transform: scale(1); opacity: 1; }
      .viewer-hotspot-modal__head { display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #e5e7eb; padding: 12px 14px; gap: 10px; }
      .viewer-hotspot-modal__title { margin: 0; font-size: 16px; font-weight: 600; color: #111827; }
      .viewer-hotspot-modal__close { border: 0; background: transparent; color: #6b7280; cursor: pointer; width: 28px; height: 28px; border-radius: 8px; touch-action: none; }
      .viewer-hotspot-modal__close:hover { background: #f3f4f6; color: #111827; }
      .viewer-hotspot-modal__actions { display: inline-flex; align-items: center; gap: 8px; }
      .viewer-hotspot-modal__btn { display: inline-flex; width: 32px; height: 32px; align-items: center; justify-content: center; border-radius: 8px; border: 1px solid #e5e7eb; background: #fff; color: #6b7280; cursor: pointer; transition: all .2s ease; touch-action: none; }
      .viewer-hotspot-modal__btn:hover { border-color: #d1d5db; color: #111827; background: #f9fafb; }
      .viewer-hotspot-modal__btn.close:hover { border-color: #fecaca; color: #ef4444; background: #fff1f2; }
      .viewer-hotspot-modal__body { padding: 14px; overflow: auto; max-height: calc(82vh - 56px); font-size: 14px; line-height: 1.6; color: #374151; white-space: pre-wrap; word-break: break-word; touch-action: pan-y; }
      #viewer-hotspot-info-modal .viewer-hotspot-modal__panel { width: fit-content; max-width: min(92vw, 680px); min-width: 320px; }
      #viewer-link-confirm-modal .viewer-hotspot-modal__panel { width: fit-content; max-width: min(92vw, 680px); min-width: 320px; }
      .viewer-link-confirm-modal__body { white-space: normal; overflow: visible; max-height: none; }
      .viewer-link-confirm__message { margin: 0; font-size: 14px; line-height: 1.6; color: #374151; word-break: break-word; white-space: normal; }
      .viewer-link-confirm__actions { margin-top: 14px; display: flex; justify-content: flex-end; gap: 10px; }
      .viewer-link-confirm__btn { height: 34px; min-width: 82px; padding: 0 14px; border-radius: 9px; border: 1px solid #d1d5db; background: #fff; color: #374151; cursor: pointer; font-size: 13px; font-weight: 600; }
      .viewer-link-confirm__btn:hover { background: #f9fafb; border-color: #9ca3af; }
      .viewer-link-confirm__btn.primary { border-color: #2563eb; background: #2563eb; color: #fff; }
      .viewer-link-confirm__btn.primary:hover { border-color: #1d4ed8; background: #1d4ed8; }
      .viewer-hotspot-video-modal .viewer-hotspot-modal__panel { width: min(96vw, 1200px); max-height: 92vh; display: flex; flex-direction: column; }
      .viewer-hotspot-video-modal .viewer-hotspot-video-modal__body { padding: 0; overflow: hidden; max-height: none; line-height: 1; background: #000; flex: 1 1 auto; display: flex; align-items: center; justify-content: center; }
      .viewer-hotspot-video-modal.maximized { padding: 0; }
      .viewer-hotspot-video-modal.maximized .viewer-hotspot-modal__panel { width: 100vw; max-width: none; height: 100vh; height: 100dvh; max-height: none; border-radius: 0; }
      .viewer-hotspot-video { width: 100%; height: 100%; max-height: none; background: #000; border-radius: 0; object-fit: contain; display: block; }
      .viewer-hotspot-image-modal .viewer-hotspot-modal__panel { width: min(96vw, 1200px); max-height: 92vh; display: flex; flex-direction: column; }
      .viewer-hotspot-image-modal .viewer-hotspot-image-modal__body { padding: 0; overflow: hidden; max-height: none; line-height: 1; background: #000; flex: 1 1 auto; display: flex; align-items: center; justify-content: center; }
      .viewer-hotspot-image-modal.maximized { padding: 0; }
      .viewer-hotspot-image-modal.maximized .viewer-hotspot-modal__panel { width: 100vw; max-width: none; height: 100vh; height: 100dvh; max-height: none; border-radius: 0; }
      .viewer-hotspot-image { width: 100%; height: 100%; max-height: none; background: #000; border-radius: 0; object-fit: contain; display: block; }

      @media (max-width: 600px) {
        .topbar { height: auto; padding: 10px 12px; flex-direction: column; align-items: flex-start; gap: 4px; overflow: visible; white-space: normal; background: linear-gradient(to bottom, rgba(0,0,0,0.6) 0%, rgba(0,0,0,0) 100%); backdrop-filter: none; text-shadow: 0 1px 3px rgba(0,0,0,0.9); padding-right: 60px; }
        .meta { font-size: 12px; flex-wrap: wrap; gap: 4px 10px; line-height: 1.4; color: #fff; font-weight: 500; margin: 0; width: auto; }
        #info-row-1, #info-row-2, #status-line, #orient-row { display: flex; width: 100%; flex-wrap: wrap; }
        #status-line { margin-left: 0; padding-left: 0; opacity: 0.85; font-size: 11px; gap: 8px; flex-wrap: wrap; }
        #stats { padding: 0; margin: 0; }
        #fov-meta { border-left: none; padding-left: 0; }
        #orient-meta { display: block; overflow: visible; text-overflow: clip; white-space: normal; flex: none; width: 100%; min-width: 0; margin-top: 2px; word-break: normal; }
        #orient-meta .orient-line { gap: 8px; }
        #orient-meta .orient-label { width: 4.2em; }
        #orient-meta .orient-values { gap: 8px; }
        #btn-fullscreen { display: none !important; }
        .right-controls { top: 44px; bottom: auto; right: var(--viewer-edge-gap); }
        body:not(.has-subtitle) .right-controls { top: var(--viewer-edge-gap); }
        .zoom-controls { right: var(--viewer-edge-gap); bottom: var(--viewer-edge-gap); }
      }
      @media (orientation: landscape) and (max-width: 1024px) {
        .topbar { height: auto; padding: 8px 12px; flex-direction: row; flex-wrap: wrap; align-items: center; gap: 4px 12px; overflow: visible; white-space: normal; background: linear-gradient(to bottom, rgba(0,0,0,0.6) 0%, rgba(0,0,0,0) 100%); backdrop-filter: none; text-shadow: 0 1px 3px rgba(0,0,0,0.9); padding-right: 60px; }
        .meta { font-size: 12px; flex-wrap: wrap; gap: 4px 10px; line-height: 1.4; color: #fff; font-weight: 500; margin: 0; width: 100%; }
        #info-row-1, #info-row-2, #status-line, #orient-row { display: flex; flex-wrap: wrap; width: auto; }
        #status-line { margin-left: 0; padding-left: 0; opacity: 0.85; font-size: 11px; gap: 8px; flex-wrap: wrap; flex: 0 1 auto; }
        #stats { padding: 0; margin: 0; white-space: normal; }
        #fov-meta { border-left: none; padding-left: 0; white-space: normal; }
        #orient-row { flex: 1 1 320px; min-width: 0; }
        #orient-meta { display: block; overflow: visible; text-overflow: clip; white-space: normal; flex: none; width: auto; min-width: 0; margin-top: 2px; word-break: normal; }
        #btn-fullscreen { display: none !important; }
        .right-controls { top: 44px; bottom: auto; right: var(--viewer-edge-gap); }
        body:not(.has-subtitle) .right-controls { top: var(--viewer-edge-gap); }
        .zoom-controls { right: var(--viewer-edge-gap); bottom: var(--viewer-edge-gap); }
      }
      @media (pointer: coarse) and (max-height: 500px) {
        #btn-fullscreen { display: none !important; }
      }
      @media (pointer: coarse) {
        .mobile-only { display: flex; }
      }
    </style>
  </head>
  <body class="<?= $debugMode ? 'debug-on' : 'debug-off' ?>">
    <div class="topbar">
      <a href="<?= h((string) $viewerBackUrl) ?>"><?= h(uiText('返回', 'Back')) ?></a>
      <div id="viewer-project-title" style="font-weight: 600;"><?= h($fileNameTitle) ?></div>
      <div class="meta" id="info-row-1">
        <span><?= h(uiText('模式：', 'Mode: ')) ?><?= h($mode === 'cube' ? uiText('立方体', 'Cube') : ($mode === 'equirect' ? uiText('等距柱状', 'Equirect') : uiText('平面', 'Flat'))) ?></span>
        <span><?= h(uiText('瓦片：', 'Tile: ')) ?><?= h((string)$tileSize) ?></span>
      </div>
      <div class="meta" id="info-row-2">
        <span><?= h($mode === 'cube' ? uiText('单面', 'Face') : uiText('尺寸', 'Size')) ?>：<?= h((string)$width) ?>×<?= h((string)$height) ?></span>
        <span><?= h(uiText('全图：', 'Full: ')) ?><?= h((string)$fullWidth) ?>×<?= h((string)$fullHeight) ?></span>
      </div>
      <div class="meta" id="status-line">
        <span id="stats"></span>
        <span id="fov-meta">FOV：<span id="fov-display">-</span>°</span>
      </div>
      <div class="meta" id="orient-row">
        <span id="orient-meta" style="display:inline-block; font-family: monospace; font-size: 11px;">
          <span class="orient-line"><span class="orient-label"><?= h(uiText('相对值', 'Relative')) ?></span><span class="orient-values"><span id="orient-yaw"><?= h(uiText('偏航:--', 'Yaw:--')) ?></span><span id="orient-pitch"><?= h(uiText('俯仰:--', 'Pitch:--')) ?></span><span id="orient-roll"><?= h(uiText('翻滚:--', 'Roll:--')) ?></span></span></span>
          <span class="orient-line"><span class="orient-label"><?= h(uiText('绝对值', 'Absolute')) ?></span><span class="orient-values"><span id="abs-alpha"><?= h(uiText('偏航:--', 'Yaw:--')) ?></span><span id="abs-beta"><?= h(uiText('俯仰:--', 'Pitch:--')) ?></span><span id="abs-gamma"><?= h(uiText('翻滚:--', 'Roll:--')) ?></span></span></span>
          <span class="orient-line"><span class="orient-label"><?= h(uiText('屏幕', 'Screen')) ?></span><span class="orient-values"><span id="screen-orient"><?= h(uiText('方向:--', 'Orientation:--')) ?></span></span></span>
        </span>
      </div>
    </div>
    <div id="viewer-subtitle-bar" class="viewer-subtitle-bar hidden" role="button" tabindex="0" aria-hidden="true">
      <div id="viewer-subtitle-surface" class="viewer-subtitle-surface">
        <div id="viewer-subtitle-static" class="viewer-subtitle-static"></div>
        <div id="viewer-subtitle-marquee" class="viewer-subtitle-marquee hidden">
          <div id="viewer-subtitle-marquee-track" class="viewer-subtitle-marquee-track">
            <span id="viewer-subtitle-marquee-text" class="viewer-subtitle-marquee-text"></span>
          </div>
        </div>
      </div>
    </div>
    <div id="pano"></div>
    <div id="viewer-view-guide" class="viewer-view-guide" aria-hidden="true">
      <div id="viewer-view-guide-frame" class="viewer-view-guide__frame">
        <div class="viewer-view-guide__inner-panel">
          <label class="viewer-view-guide__inner-check">
            <input id="viewer-view-guide-set-cover-toggle" type="checkbox" checked>
            <span><?= h(uiText('同时替换场景封面', 'Replace scene cover')) ?></span>
          </label>
          <button id="viewer-view-guide-apply-current" type="button" class="viewer-view-guide__inner-btn primary"><?= h(uiText('把当前视角设为初始视角', 'Set current view as initial view')) ?></button>
        </div>
      </div>
      <div id="viewer-view-guide-badges" class="viewer-view-guide__badges">
        <span id="viewer-view-guide-current-badge" class="viewer-view-guide__badge"></span>
        <span id="viewer-view-guide-yaw-badge" class="viewer-view-guide__badge"></span>
        <span id="viewer-view-guide-pitch-badge" class="viewer-view-guide__badge"></span>
        <span id="viewer-view-guide-fov-badge" class="viewer-view-guide__badge"></span>
      </div>
    </div>
    <div id="viewer-logo-wrap" class="viewer-logo-wrap">
      <a id="viewer-logo-link" class="viewer-logo-link" href="javascript:void(0)">
        <img id="viewer-logo-img" class="viewer-logo-img" src="" alt="LOGO" draggable="false">
        <span id="viewer-logo-placeholder" class="viewer-logo-placeholder"><?= h(uiText('LOGO显示区域', 'LOGO Display Area')) ?></span>
      </a>
    </div>
    <div id="logo-link-modal" class="logo-link-modal" aria-hidden="true">
      <div id="logo-link-modal-mask" class="logo-link-modal__mask"></div>
      <div id="logo-link-modal-panel" class="logo-link-modal__panel">
        <div class="logo-link-modal__header">
          <h3 id="logo-link-modal-title" class="logo-link-modal__title"><?= h(uiText('打开链接', 'Open Link')) ?></h3>
          <div class="logo-link-modal__actions">
            <button id="logo-link-modal-maximize" type="button" class="logo-link-modal__btn" aria-label="<?= h(uiText('最大化', 'Maximize')) ?>" title="<?= h(uiText('最大化窗口', 'Maximize Window')) ?>">
              <i id="logo-link-modal-maximize-icon" class="fa-solid fa-expand"></i>
            </button>
            <button id="logo-link-modal-close" type="button" class="logo-link-modal__btn close" aria-label="<?= h(uiText('关闭', 'Close')) ?>">
              <i class="fa fa-xmark"></i>
            </button>
          </div>
        </div>
        <iframe id="logo-link-modal-frame" class="logo-link-modal__frame" referrerpolicy="no-referrer"></iframe>
      </div>
    </div>
    <div id="viewer-hotspot-info-modal" class="viewer-hotspot-modal" aria-hidden="true">
      <div class="viewer-hotspot-modal__panel">
        <div class="viewer-hotspot-modal__head">
          <h3 id="viewer-hotspot-info-title" class="viewer-hotspot-modal__title"><?= h(uiText('信息提示', 'Info')) ?></h3>
          <button id="viewer-hotspot-info-close" type="button" class="viewer-hotspot-modal__close" aria-label="<?= h(uiText('关闭', 'Close')) ?>"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div id="viewer-hotspot-info-body" class="viewer-hotspot-modal__body"></div>
      </div>
    </div>
    <div id="viewer-hotspot-video-modal" class="viewer-hotspot-modal viewer-hotspot-video-modal" aria-hidden="true">
      <div id="viewer-hotspot-video-panel" class="viewer-hotspot-modal__panel">
        <div class="viewer-hotspot-modal__head">
          <h3 id="viewer-hotspot-video-title" class="viewer-hotspot-modal__title"><?= h(uiText('视频播放', 'Video')) ?></h3>
          <div class="viewer-hotspot-modal__actions">
            <button id="viewer-hotspot-video-maximize" type="button" class="viewer-hotspot-modal__btn" aria-label="<?= h(uiText('最大化', 'Maximize')) ?>" title="<?= h(uiText('最大化窗口', 'Maximize Window')) ?>">
              <i id="viewer-hotspot-video-maximize-icon" class="fa-solid fa-expand"></i>
            </button>
            <button id="viewer-hotspot-video-close" type="button" class="viewer-hotspot-modal__btn close" aria-label="<?= h(uiText('关闭', 'Close')) ?>" title="<?= h(uiText('关闭', 'Close')) ?>">
              <i class="fa-solid fa-xmark"></i>
            </button>
          </div>
        </div>
        <div class="viewer-hotspot-modal__body viewer-hotspot-video-modal__body">
          <video id="viewer-hotspot-video-player" class="viewer-hotspot-video" controls preload="metadata"></video>
        </div>
      </div>
    </div>
    <div id="viewer-hotspot-image-modal" class="viewer-hotspot-modal viewer-hotspot-image-modal" aria-hidden="true">
      <div id="viewer-hotspot-image-panel" class="viewer-hotspot-modal__panel">
        <div class="viewer-hotspot-modal__head">
          <h3 id="viewer-hotspot-image-title" class="viewer-hotspot-modal__title"><?= h(uiText('图片', 'Image')) ?></h3>
          <div class="viewer-hotspot-modal__actions">
            <button id="viewer-hotspot-image-maximize" type="button" class="viewer-hotspot-modal__btn" aria-label="<?= h(uiText('最大化', 'Maximize')) ?>" title="<?= h(uiText('最大化窗口', 'Maximize Window')) ?>">
              <i id="viewer-hotspot-image-maximize-icon" class="fa-solid fa-expand"></i>
            </button>
            <button id="viewer-hotspot-image-close" type="button" class="viewer-hotspot-modal__btn close" aria-label="<?= h(uiText('关闭', 'Close')) ?>" title="<?= h(uiText('关闭', 'Close')) ?>">
              <i class="fa-solid fa-xmark"></i>
            </button>
          </div>
        </div>
        <div class="viewer-hotspot-modal__body viewer-hotspot-image-modal__body">
          <img id="viewer-hotspot-image-viewer" class="viewer-hotspot-image" alt="">
        </div>
      </div>
    </div>
    <div id="viewer-link-confirm-modal" class="viewer-hotspot-modal" aria-hidden="true">
      <div class="viewer-hotspot-modal__panel">
        <div class="viewer-hotspot-modal__head">
          <h3 id="viewer-link-confirm-title" class="viewer-hotspot-modal__title"><?= h(uiText('打开链接', 'Open Link')) ?></h3>
          <button id="viewer-link-confirm-close" type="button" class="viewer-hotspot-modal__close" aria-label="<?= h(uiText('关闭', 'Close')) ?>"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="viewer-hotspot-modal__body viewer-link-confirm-modal__body">
          <p id="viewer-link-confirm-message" class="viewer-link-confirm__message"></p>
          <div class="viewer-link-confirm__actions">
            <button id="viewer-link-confirm-cancel" type="button" class="viewer-link-confirm__btn"><?= h(uiText('取消', 'Cancel')) ?></button>
            <button id="viewer-link-confirm-continue" type="button" class="viewer-link-confirm__btn primary"><?= h(uiText('继续', 'Continue')) ?></button>
          </div>
        </div>
      </div>
    </div>
    <?php if ($sceneSelectorMode !== 'hidden'): ?>
    <div id="viewer-scene-selector-toggle-wrap" class="viewer-scene-selector-toggle-wrap">
      <button id="viewer-scene-selector-toggle" type="button" class="viewer-scene-selector-toggle" title="<?= h(uiText('场景选择', 'Scene Selector')) ?>"<?php echo $sceneSelectorMode !== 'interactive' ? ' disabled aria-disabled="true"' : ''; ?>>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h2v2H4V6zm4 0h12v2H8V6zM4 11h2v2H4v-2zm4 0h12v2H8v-2zM4 16h2v2H4v-2zm4 0h12v2H8v-2z"/></svg>
      </button>
    </div>
    <?php endif; ?>
    <?php if ($sceneSelectorMode === 'interactive'): ?>
    <div id="viewer-scene-selector-panel" class="viewer-scene-selector-panel hidden">
      <div id="viewer-scene-selector-group-wrap" class="viewer-scene-selector-group-wrap">
        <div id="viewer-scene-selector-root-row" class="viewer-scene-selector-row root">
          <div class="viewer-scene-selector-row-sep"></div>
          <button type="button" data-scroll-target="viewer-scene-selector-root-tabs" data-scroll-dir="-1" class="viewer-scene-selector-scroll-btn left"><i class="fa-solid fa-angle-left"></i></button>
          <div id="viewer-scene-selector-root-tabs" class="viewer-scene-selector-track viewer-scene-selector-tabs"></div>
          <div id="viewer-scene-selector-root-scrollbar" class="viewer-scene-selector-scrollbar"><div id="viewer-scene-selector-root-thumb" class="viewer-scene-selector-scrollbar-thumb"></div></div>
          <button type="button" data-scroll-target="viewer-scene-selector-root-tabs" data-scroll-dir="1" class="viewer-scene-selector-scroll-btn right"><i class="fa-solid fa-angle-right"></i></button>
        </div>
        <div id="viewer-scene-selector-child-row" class="viewer-scene-selector-row child">
          <div class="viewer-scene-selector-row-sep"></div>
          <button type="button" data-scroll-target="viewer-scene-selector-child-tabs" data-scroll-dir="-1" class="viewer-scene-selector-scroll-btn left"><i class="fa-solid fa-angle-left"></i></button>
          <div id="viewer-scene-selector-child-tabs" class="viewer-scene-selector-track viewer-scene-selector-tabs"></div>
          <div id="viewer-scene-selector-child-scrollbar" class="viewer-scene-selector-scrollbar"><div id="viewer-scene-selector-child-thumb" class="viewer-scene-selector-scrollbar-thumb"></div></div>
          <button type="button" data-scroll-target="viewer-scene-selector-child-tabs" data-scroll-dir="1" class="viewer-scene-selector-scroll-btn right"><i class="fa-solid fa-angle-right"></i></button>
        </div>
      </div>
      <div id="viewer-scene-selector-scene-row" class="viewer-scene-selector-row scenes">
        <button type="button" data-scroll-target="viewer-scene-selector-scene-list" data-scroll-dir="-1" class="viewer-scene-selector-scroll-btn left"><i class="fa-solid fa-angle-left"></i></button>
        <div id="viewer-scene-selector-scene-list" class="viewer-scene-selector-track viewer-scene-selector-scenes"></div>
        <div id="viewer-scene-selector-scene-scrollbar" class="viewer-scene-selector-scrollbar"><div id="viewer-scene-selector-scene-thumb" class="viewer-scene-selector-scrollbar-thumb"></div></div>
        <button type="button" data-scroll-target="viewer-scene-selector-scene-list" data-scroll-dir="1" class="viewer-scene-selector-scroll-btn right"><i class="fa-solid fa-angle-right"></i></button>
      </div>
    </div>
    <?php endif; ?>
    
    <div class="right-controls">
      <div class="control-btn" id="btn-fullscreen" title="<?= h(uiText('全屏', 'Fullscreen')) ?>">
        <svg viewBox="0 0 24 24"><path id="btn-fullscreen-icon-path" d="M9 3H3v6h2V6.41l3.29 3.3 1.42-1.42L6.41 5H9V3zm6 0v2h2.59l-3.3 3.29 1.42 1.42L19 6.41V9h2V3h-6zM3 15v6h6v-2H6.41l3.3-3.29-1.42-1.42L5 17.59V15H3zm18 0h-2v2.59l-3.29-3.3-1.42 1.42L17.59 19H15v2h6v-6z"/></svg>
      </div>
      <div class="control-btn" id="btn-music" title="<?= h(uiText('背景音乐', 'Background Music')) ?>" aria-pressed="false">
        <i class="control-btn__icon fa-brands fa-itunes-note" aria-hidden="true"></i>
      </div>
      <div class="control-btn mobile-only" id="btn-gyro" title="<?= h(uiText('重力感应', 'Gyroscope')) ?>">
        <svg viewBox="0 0 24 24"><path d="M7 1h10c1.1 0 2 .9 2 2v18c0 1.1-.9 2-2 2H7c-1.1 0-2-.9-2-2V3c0-1.1.9-2 2-2zm5 20c.83 0 1.5-.67 1.5-1.5S12.83 18 12 18s-1.5.67-1.5 1.5S11.17 21 12 21zm5-17H7v12h10V4z"/></svg>
      </div>
      <div class="control-btn" id="btn-autorotate" title="<?= h(uiText('自动旋转', 'Autorotate')) ?>">
        <span class="control-btn__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 4V1L8 5l4 4V6c3.31 0 6 2.69 6 6 0 1.01-.25 1.97-.7 2.8l1.46 1.46A7.93 7.93 0 0 0 20 12c0-4.42-3.58-8-8-8zm-6.76 1.74L3.78 7.2A7.93 7.93 0 0 0 4 12c0 4.42 3.58 8 8 8v3l4-4-4-4v3c-3.31 0-6-2.69-6-6 0-1.01.25-1.97.7-2.8z"/></svg></span>
      </div>
    </div>

    <div class="zoom-controls">
      <div class="control-btn" id="btn-zoom-in" title="<?= h(uiText('放大', 'Zoom In')) ?>">
        <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
      </div>
      <div class="control-btn" id="btn-zoom-out" title="<?= h(uiText('缩小', 'Zoom Out')) ?>">
        <svg viewBox="0 0 24 24"><path d="M19 13H5v-2h14v2z"/></svg>
      </div>
    </div>

    <script><?= $viewerMarzipanoInline ?></script>
    <?php echo renderPanoramaLogoSharedScript(); ?>
    <script>
      (function () {
        var i18nSets = {
          'zh-CN': {
            marzipano_script_failed: 'Marzipano 脚本加载失败（无法访问 unpkg 或版本不可用）。请改成引用本地 marzipano.js。',
            open_in_same_window: '在本窗口打开',
            open_in_modal: '在弹出层打开',
            open_in_new_window: '在新窗口打开',
            maximize: '最大化',
            exit_maximize: '退出最大化',
            maximize_window: '最大化窗口',
            fetching_title: '正在获取标题...',
            open_link: '打开链接',
            logo_display_area: 'LOGO显示区域',
            hotspot: '热点',
            info_title: '信息提示',
            no_content: '暂无内容',
            video_title: '视频播放',
            image_title: '图片',
            scene_selector: '场景选择',
            fullscreen: '全屏',
            background_music: '背景音乐',
            background_music_on: '关闭背景音乐',
            background_music_off: '开启背景音乐',
            gyroscope: '重力感应',
            autorotate: '自动旋转',
            zoom_in: '放大',
            zoom_out: '缩小',
            close: '关闭',
            cancel: '取消',
            continue_action: '继续',
            link_confirm_title: '打开链接',
            confirm_open_same_window_prefix: '即将在本窗口打开：',
            confirm_open_new_window_prefix: '即将在新窗口打开：',
            article_confirm_title: '打开文章',
            article_confirm_open_same_window_prefix: '即将在本窗口打开文章：',
            article_confirm_open_new_window_prefix: '即将在新窗口打开文章：',
            confirm_continue_question: '是否继续？',
            scene_empty: '当前分组暂无场景',
            no_thumbnail: '无缩略图',
            yaw: '偏航',
            pitch: '俯仰',
            roll: '翻滚',
            orientation: '方向',
            gyro_not_supported: '设备不支持重力感应',
            stats_level: '层级',
            stats_loaded: '已加载',
            stats_pending: '请求中'
          },
          'en-US': {
            marzipano_script_failed: 'Failed to load Marzipano script (unpkg unavailable or version invalid). Please use a local marzipano.js.',
            open_in_same_window: 'Open in current window',
            open_in_modal: 'Open in modal',
            open_in_new_window: 'Open in new window',
            maximize: 'Maximize',
            exit_maximize: 'Exit Maximize',
            maximize_window: 'Maximize Window',
            fetching_title: 'Fetching title...',
            open_link: 'Open Link',
            logo_display_area: 'LOGO Display Area',
            hotspot: 'Hotspot',
            info_title: 'Info',
            no_content: 'No content',
            video_title: 'Video',
            image_title: 'Image',
            scene_selector: 'Scene Selector',
            fullscreen: 'Fullscreen',
            background_music: 'Background Music',
            background_music_on: 'Mute Background Music',
            background_music_off: 'Play Background Music',
            gyroscope: 'Gyroscope',
            autorotate: 'Autorotate',
            zoom_in: 'Zoom In',
            zoom_out: 'Zoom Out',
            close: 'Close',
            cancel: 'Cancel',
            continue_action: 'Continue',
            link_confirm_title: 'Open Link',
            confirm_open_same_window_prefix: 'Will open in this window:',
            confirm_open_new_window_prefix: 'Will open in a new window:',
            article_confirm_title: 'Open Article',
            article_confirm_open_same_window_prefix: 'Will open article in this window:',
            article_confirm_open_new_window_prefix: 'Will open article in a new window:',
            confirm_continue_question: 'Continue?',
            scene_empty: 'No scenes in current group',
            no_thumbnail: 'No thumbnail',
            yaw: 'Yaw',
            pitch: 'Pitch',
            roll: 'Roll',
            orientation: 'Orientation',
            gyro_not_supported: 'Device gyroscope is not supported',
            stats_level: 'Level',
            stats_loaded: 'Loaded',
            stats_pending: 'Pending'
          }
        };
        var currentUiLang = <?= json_encode($viewerUiLang, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        function normalizeUiLang(raw) {
          var lang = String(raw || '').trim().toLowerCase();
          if (lang === 'en' || lang === 'en-us' || lang === 'english') return 'en-US';
          return 'zh-CN';
        }
        var i18n = i18nSets[normalizeUiLang(currentUiLang)] || i18nSets['zh-CN'];
        function t(key) {
          return Object.prototype.hasOwnProperty.call(i18n, key) ? String(i18n[key]) : key;
        }
        if (!window.Marzipano) {
          var el = document.createElement('div');
          el.style.cssText = 'position:fixed;left:10px;bottom:10px;background:#b00020;padding:10px 12px;border-radius:10px;color:#fff;z-index:9999';
          el.textContent = t('marzipano_script_failed');
          document.body.appendChild(el);
          return;
        }

        var mode = <?= json_encode($mode, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        var cubeLevels = <?= json_encode($cubeLevels, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        var tilesPattern = <?= json_encode($tilesPattern, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        var mediaAspectRatio = <?= json_encode($width / $height) ?>;
        var imageWidth = <?= json_encode($width) ?>;
        var cubeResolution = <?= json_encode($cubeResolution) ?>;
        var fullWidth = <?= json_encode($fullWidth) ?>;
        var fullHeight = <?= json_encode($fullHeight) ?>;
        var debugMode = <?= $debugMode ? 'true' : 'false' ?>;
        var isEditorPreview = <?= $isEditorPreview ? 'true' : 'false' ?>;
        var logoConfig = <?= json_encode($viewerLogoConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        var hotspotArticleViewBaseUrl = <?= json_encode($viewerArticleViewBaseUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        var viewerTitlePrefix = '';
        var viewerProjectTitleEl = document.getElementById('viewer-project-title');

        var panoEl = document.getElementById('pano');
        var viewerSubtitleBarEl = document.getElementById('viewer-subtitle-bar');
        var viewerSubtitleSurfaceEl = document.getElementById('viewer-subtitle-surface');
        var viewerSubtitleStaticEl = document.getElementById('viewer-subtitle-static');
        var viewerSubtitleMarqueeEl = document.getElementById('viewer-subtitle-marquee');
        var viewerSubtitleMarqueeTrackEl = document.getElementById('viewer-subtitle-marquee-track');
        var viewerSubtitleMarqueeTextEl = document.getElementById('viewer-subtitle-marquee-text');
        var viewGuideEl = document.getElementById('viewer-view-guide');
        var viewGuideFrameEl = document.getElementById('viewer-view-guide-frame');
        var viewGuideSetCoverToggleEl = document.getElementById('viewer-view-guide-set-cover-toggle');
        var viewGuideApplyCurrentBtnEl = document.getElementById('viewer-view-guide-apply-current');
        var viewGuideCurrentBadgeEl = document.getElementById('viewer-view-guide-current-badge');
        var viewGuideYawBadgeEl = document.getElementById('viewer-view-guide-yaw-badge');
        var viewGuidePitchBadgeEl = document.getElementById('viewer-view-guide-pitch-badge');
        var viewGuideFovBadgeEl = document.getElementById('viewer-view-guide-fov-badge');
        if (isEditorPreview && document.body) {
          document.body.classList.add('editor-preview-mode');
        }
        var logoWrapEl = document.getElementById('viewer-logo-wrap');
        var logoLinkEl = document.getElementById('viewer-logo-link');
        var logoImgEl = document.getElementById('viewer-logo-img');
        var logoPlaceholderEl = document.getElementById('viewer-logo-placeholder');
        var logoModalEl = document.getElementById('logo-link-modal');
        var logoModalMaskEl = document.getElementById('logo-link-modal-mask');
        var logoModalPanelEl = document.getElementById('logo-link-modal-panel');
        var logoModalTitleEl = document.getElementById('logo-link-modal-title');
        var logoModalMaximizeEl = document.getElementById('logo-link-modal-maximize');
        var logoModalMaximizeIconEl = document.getElementById('logo-link-modal-maximize-icon');
        var logoModalCloseEl = document.getElementById('logo-link-modal-close');
        var logoModalFrameEl = document.getElementById('logo-link-modal-frame');
        var hotspotInfoModalEl = document.getElementById('viewer-hotspot-info-modal');
        var hotspotInfoTitleEl = document.getElementById('viewer-hotspot-info-title');
        var hotspotInfoBodyEl = document.getElementById('viewer-hotspot-info-body');
        var hotspotInfoCloseEl = document.getElementById('viewer-hotspot-info-close');
        var hotspotVideoModalEl = document.getElementById('viewer-hotspot-video-modal');
        var hotspotVideoPanelEl = document.getElementById('viewer-hotspot-video-panel');
        var hotspotVideoTitleEl = document.getElementById('viewer-hotspot-video-title');
        var hotspotVideoMaximizeEl = document.getElementById('viewer-hotspot-video-maximize');
        var hotspotVideoMaximizeIconEl = document.getElementById('viewer-hotspot-video-maximize-icon');
        var hotspotVideoCloseEl = document.getElementById('viewer-hotspot-video-close');
        var hotspotVideoPlayerEl = document.getElementById('viewer-hotspot-video-player');
        var hotspotImageModalEl = document.getElementById('viewer-hotspot-image-modal');
        var hotspotImagePanelEl = document.getElementById('viewer-hotspot-image-panel');
        var hotspotImageTitleEl = document.getElementById('viewer-hotspot-image-title');
        var hotspotImageMaximizeEl = document.getElementById('viewer-hotspot-image-maximize');
        var hotspotImageMaximizeIconEl = document.getElementById('viewer-hotspot-image-maximize-icon');
        var hotspotImageCloseEl = document.getElementById('viewer-hotspot-image-close');
        var hotspotImageViewerEl = document.getElementById('viewer-hotspot-image-viewer');
        var linkConfirmModalEl = document.getElementById('viewer-link-confirm-modal');
        var linkConfirmTitleEl = document.getElementById('viewer-link-confirm-title');
        var linkConfirmMessageEl = document.getElementById('viewer-link-confirm-message');
        var linkConfirmCloseEl = document.getElementById('viewer-link-confirm-close');
        var linkConfirmCancelEl = document.getElementById('viewer-link-confirm-cancel');
        var linkConfirmContinueEl = document.getElementById('viewer-link-confirm-continue');
        var sceneSelectorMode = <?= json_encode($sceneSelectorMode, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        var sceneSelectorRawState = <?= json_encode($viewerSceneSelectorState, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        var sceneSelectorToggleEl = document.getElementById('viewer-scene-selector-toggle');
        var sceneSelectorPanelEl = document.getElementById('viewer-scene-selector-panel');
        var sceneSelectorGroupWrapEl = document.getElementById('viewer-scene-selector-group-wrap');
        var sceneSelectorRootRowEl = document.getElementById('viewer-scene-selector-root-row');
        var sceneSelectorChildRowEl = document.getElementById('viewer-scene-selector-child-row');
        var sceneSelectorSceneRowEl = document.getElementById('viewer-scene-selector-scene-row');
        var sceneSelectorRootTabsEl = document.getElementById('viewer-scene-selector-root-tabs');
        var sceneSelectorChildTabsEl = document.getElementById('viewer-scene-selector-child-tabs');
        var sceneSelectorSceneListEl = document.getElementById('viewer-scene-selector-scene-list');
        var sceneSelectorRootThumbEl = document.getElementById('viewer-scene-selector-root-thumb');
        var sceneSelectorChildThumbEl = document.getElementById('viewer-scene-selector-child-thumb');
        var sceneSelectorSceneThumbEl = document.getElementById('viewer-scene-selector-scene-thumb');
        var logoModalMaximizedStorageKey = 'panorama_logo_modal_maximized';
        var gyroEnabledStorageKey = 'panorama_viewer_gyro_enabled';
        var bgMusicResumeStorageKey = 'panorama_viewer_music_resume';
        var controlIconSpinState = {};
        var modalTransitionMs = 220;
        var logoModalCloseTimer = null;
        var logoModalLoadTimer = null;
        var hotspotInfoModalCloseTimer = null;
        var hotspotVideoModalCloseTimer = null;
        var hotspotImageModalCloseTimer = null;
        var linkConfirmModalCloseTimer = null;
        var hotspotFocusAnimationFrame = null;
        var logoModalMaximized = false;
        var hotspotVideoModalMaximized = false;
        var hotspotImageModalMaximized = false;
        var sceneHotspotHandles = [];
        var sceneHotspotElements = {};
        var sceneHotspotLabelElements = {};
        var activeEditorHotspotId = '';
        var pendingHotspotLabelToggleStates = {};
        var editorHotspotVisibilityReady = !isEditorPreview;
        var editorMusicPlaybackReady = !isEditorPreview;
        var editorSubtitleVisibilityEnabled = !isEditorPreview;
        var editorViewGuideVisible = false;
        var editorViewGuideDraftGlobal = null;
        var editorViewGuideDraftSceneView = null;
        var hotspotRollUpdateRaf = null;
        var lastAppliedHotspotRollDeg = null;
        var currentUrlParams = null;
        try {
          currentUrlParams = new URL(window.location.href).searchParams;
        } catch (e) {
          currentUrlParams = null;
        }
        var pendingLinkConfirmAction = null;
        var bgMusicAudioEl = null;
        var bgMusicCurrentTrackId = '';
        var bgMusicCurrentSrc = '';
        var bgMusicResumeState = null;
        var bgMusicLastPersistAt = 0;
        var bgMusicNeedsGestureResume = false;
        var bgMusicForceRestartOnNextPlay = false;
        var bgMusicFadeRaf = null;
        var bgMusicFadeToken = 0;
        var bgMusicFadeOutMs = 220;
        var bgMusicFadeInMs = 280;
        var subtitleCycleTimer = null;
        var subtitleCurrentIndex = 0;
        var subtitleRenderToken = 0;
        var marqueeRafId = null;
        var hotspotFadeDurationMs = 220;
        var viewer = new Marzipano.Viewer(panoEl, {
          controls: { mouseViewMode: 'drag' },
          stage: {
            progressive: true,
            antialias: false,
            preserveDrawingBuffer: <?= ($isEditorPreview || $isPreviewSnapshotView) ? 'true' : 'false' ?>,
            webglContextAttributes: {
              powerPreference: "high-performance"
            }
          }
        });
        var resizeRaf = null;
        function forceViewerResize() {
          if (resizeRaf !== null) {
            cancelAnimationFrame(resizeRaf);
          }
          resizeRaf = requestAnimationFrame(function() {
            resizeRaf = null;
            viewer.updateSize();
            applyLockedDiagonalFov();
            updateHotspotVideoModalPanelSize();
            updateHotspotImageModalPanelSize();
            scheduleViewGuideUpdate();
          });
        }
        window.addEventListener('resize', forceViewerResize, { passive: true });
        window.addEventListener('orientationchange', function() {
          forceViewerResize();
          setTimeout(forceViewerResize, 150);
          setTimeout(forceViewerResize, 350);
        }, { passive: true });
        if (window.visualViewport) {
          window.visualViewport.addEventListener('resize', forceViewerResize, { passive: true });
        }

        var geometry;
        var source;
        var view;
        var minFov = 40*Math.PI/180;
        var defaultFov = 75*Math.PI/180;
        var maxFov = 95*Math.PI/180;
        if (mode === 'cube') {
          geometry = new Marzipano.CubeGeometry(cubeLevels);
          source = Marzipano.ImageUrlSource.fromString(tilesPattern);
          var cubeLimiter = Marzipano.util.compose(
            Marzipano.RectilinearView.limit.resolution(cubeResolution * 2),
            Marzipano.RectilinearView.limit.vfov(minFov, maxFov)
          );
          view = new Marzipano.RectilinearView({ yaw: 0, pitch: 0, fov: defaultFov }, cubeLimiter);
        }

        function parseUrlBoolParam(name) {
          if (!currentUrlParams) return null;
          var raw = String(currentUrlParams.get(name) || '').trim().toLowerCase();
          if (raw === '1' || raw === 'true' || raw === 'yes' || raw === 'on') return true;
          if (raw === '0' || raw === 'false' || raw === 'no' || raw === 'off') return false;
          return null;
        }
        function readGyroEnabledFromStorage() {
          try {
            var raw = String(window.sessionStorage.getItem(gyroEnabledStorageKey) || '').trim().toLowerCase();
            if (raw === '1' || raw === 'true') return true;
            if (raw === '0' || raw === 'false') return false;
          } catch (e) {}
          return null;
        }
        function writeGyroEnabledToStorage(enabled) {
          try {
            window.sessionStorage.setItem(gyroEnabledStorageKey, enabled ? '1' : '0');
          } catch (e) {}
        }
        function normalizeMusicPreference(raw) {
          var mode = String(raw || '').trim().toLowerCase();
          if (mode === 'on' || mode === 'off') return mode;
          return 'auto';
        }
        function normalizeSiteAssetUrl(raw) {
          var src = String(raw || '').trim();
          if (!src) return '';
          var lower = src.toLowerCase();
          if (lower.indexOf('http://') === 0 || lower.indexOf('https://') === 0 || lower.indexOf('data:') === 0 || lower.indexOf('blob:') === 0) {
            return src;
          }
          if (src.charAt(0) === '/') return src;
          var idx = src.lastIndexOf('uploads/');
          if (idx >= 0 && (idx === 0 || src.charAt(idx - 1) === '/')) {
            return '/' + src.slice(idx);
          }
          return src;
        }
        function normalizeBackgroundMusicSourceUrl(raw) {
          return normalizeSiteAssetUrl(raw);
        }
        function readBackgroundMusicResumeState() {
          try {
            var raw = window.sessionStorage.getItem(bgMusicResumeStorageKey);
            if (!raw) return null;
            var parsed = JSON.parse(raw);
            if (!parsed || typeof parsed !== 'object') return null;
            var src = normalizeBackgroundMusicSourceUrl(parsed.src || '');
            if (!src) return null;
            var time = Number(parsed.currentTime);
            var savedAt = Number(parsed.savedAt || parsed.ts || 0);
            if (!Number.isFinite(time) || time < 0) time = 0;
            if (!Number.isFinite(savedAt)) savedAt = 0;
            if (savedAt > 0 && (Date.now() - savedAt) > 30 * 60 * 1000) return null;
            return {
              src: src,
              trackId: String(parsed.trackId || '').trim(),
              currentTime: time,
              savedAt: savedAt,
              playing: parsed.playing !== false
            };
          } catch (e) {}
          return null;
        }
        function clearBackgroundMusicResumeState() {
          bgMusicResumeState = null;
          try {
            window.sessionStorage.removeItem(bgMusicResumeStorageKey);
          } catch (e) {}
        }
        function persistBackgroundMusicResumeState(force) {
          var audio = bgMusicAudioEl;
          if (!audio) {
            clearBackgroundMusicResumeState();
            return;
          }
          var src = normalizeBackgroundMusicSourceUrl(audio.currentSrc || audio.getAttribute('src') || '');
          if (!src) {
            clearBackgroundMusicResumeState();
            return;
          }
          var now = Date.now();
          if (!force && (now - bgMusicLastPersistAt) < 800) return;
          bgMusicLastPersistAt = now;
          try {
            window.sessionStorage.setItem(bgMusicResumeStorageKey, JSON.stringify({
              src: src,
              trackId: String(bgMusicCurrentTrackId || '').trim(),
              currentTime: Number(audio.currentTime || 0),
              playing: !audio.paused && !audio.ended,
              savedAt: now
            }));
          } catch (e) {}
        }
        var persistedAutorotate = parseUrlBoolParam('autorotate');
        var persistedGyro = parseUrlBoolParam('gyro');
        if (persistedGyro == null) {
          persistedGyro = readGyroEnabledFromStorage();
        }
        var bgMusicPreference = 'auto';
        // On fresh page load, always start background music from the beginning.
        clearBackgroundMusicResumeState();
        var persistedVfov = NaN;
        if (currentUrlParams && currentUrlParams.has('vfov')) {
          var v = Number(currentUrlParams.get('vfov'));
          if (Number.isFinite(v)) persistedVfov = v;
        }
        applyCurrentSceneViewSettings(getSceneSelectorState(), { resetView: true, preferPersistedFov: true });

        var scene = viewer.createScene({
          source: source,
          geometry: geometry,
          view: view,
          pinFirstLevel: true,
          transitionDuration: 500
        });
        var controls = viewer.controls();

        function getControlIconEl(buttonEl) {
          if (!buttonEl || typeof buttonEl.querySelector !== 'function') return null;
          return buttonEl.querySelector('.control-btn__icon');
        }

        function ensureControlIconSpinState(key, buttonEl, degreesPerSecond) {
          if (!controlIconSpinState[key]) {
            controlIconSpinState[key] = {
              buttonEl: buttonEl || null,
              iconEl: getControlIconEl(buttonEl),
              degreesPerSecond: Math.max(1, Number(degreesPerSecond) || 180),
              angle: 0,
              spinning: false,
              rafId: null,
              lastTs: 0
            };
          } else {
            if (buttonEl) controlIconSpinState[key].buttonEl = buttonEl;
            var iconEl = getControlIconEl(buttonEl);
            if (iconEl) controlIconSpinState[key].iconEl = iconEl;
            if (degreesPerSecond !== undefined) {
              controlIconSpinState[key].degreesPerSecond = Math.max(1, Number(degreesPerSecond) || controlIconSpinState[key].degreesPerSecond || 180);
            }
          }
          return controlIconSpinState[key];
        }

        function applyControlIconSpinTransform(state) {
          if (!state || !state.iconEl) return;
          state.iconEl.style.transform = 'rotate(' + state.angle + 'deg)';
        }

        function startControlIconSpin(key, buttonEl, degreesPerSecond) {
          var state = ensureControlIconSpinState(key, buttonEl, degreesPerSecond);
          if (!state.iconEl) return;
          state.spinning = true;
          state.lastTs = 0;
          if (state.buttonEl) {
            state.buttonEl.classList.add('is-spinning');
          }
          if (state.rafId !== null) return;
          function step(ts) {
            if (!state.spinning) {
              state.rafId = null;
              return;
            }
            if (!state.lastTs) {
              state.lastTs = ts;
            } else {
              var deltaSec = Math.max(0, (ts - state.lastTs) / 1000);
              state.angle = (state.angle + (state.degreesPerSecond * deltaSec)) % 360;
              state.lastTs = ts;
              applyControlIconSpinTransform(state);
            }
            state.rafId = requestAnimationFrame(step);
          }
          applyControlIconSpinTransform(state);
          state.rafId = requestAnimationFrame(step);
        }

        function stopControlIconSpin(key) {
          var state = controlIconSpinState[key];
          if (!state) return;
          state.spinning = false;
          state.lastTs = 0;
          if (state.rafId !== null) {
            cancelAnimationFrame(state.rafId);
            state.rafId = null;
          }
          if (state.buttonEl) {
            state.buttonEl.classList.remove('is-spinning');
          }
          applyControlIconSpinTransform(state);
        }

        function normalizeLogoConfig(raw) {
          if (window.PanoramaLogoShared && typeof window.PanoramaLogoShared.normalizeConfig === 'function') {
            return window.PanoramaLogoShared.normalizeConfig(raw);
          }
          return { type: 'none', src: '', clickAction: 'none', linkUrl: '', linkTarget: '_blank' };
        }

        function getLogoLinkHintText(cfg) {
          if (!cfg || cfg.clickAction !== 'link' || !cfg.linkUrl || isEditorPreview) return '';
          if (cfg.linkTarget === '_self') return t('open_in_same_window') + cfg.linkUrl;
          if (cfg.linkTarget === 'modal') return t('open_in_modal') + cfg.linkUrl;
          return t('open_in_new_window') + cfg.linkUrl;
        }

        function readLogoModalMaximizedState() {
          try {
            return window.localStorage.getItem(logoModalMaximizedStorageKey) === '1';
          } catch (e) {
            return false;
          }
        }

        function writeLogoModalMaximizedState(maximized) {
          try {
            window.localStorage.setItem(logoModalMaximizedStorageKey, maximized ? '1' : '0');
          } catch (e) {}
        }

        function applyLogoModalMaximized(maximized, persist) {
          logoModalMaximized = !!maximized;
          if (logoModalEl) {
            logoModalEl.classList.toggle('maximized', logoModalMaximized);
          }
          if (logoModalMaximizeEl && logoModalMaximizeIconEl) {
            logoModalMaximizeIconEl.classList.remove('fa-expand', 'fa-compress');
            logoModalMaximizeIconEl.classList.add(logoModalMaximized ? 'fa-compress' : 'fa-expand');
            logoModalMaximizeEl.setAttribute('aria-label', logoModalMaximized ? t('exit_maximize') : t('maximize'));
            logoModalMaximizeEl.setAttribute('title', logoModalMaximized ? t('exit_maximize') : t('maximize_window'));
          }
          if (persist) {
            writeLogoModalMaximizedState(logoModalMaximized);
          }
        }

        function toggleLogoModalMaximized() {
          applyLogoModalMaximized(!logoModalMaximized, true);
        }

        function buildLogoTitleFetchUrl(targetUrl) {
          var requestUrl = new URL(window.location.href);
          requestUrl.searchParams.set('fetch_logo_title', '1');
          requestUrl.searchParams.set('url', targetUrl);
          return requestUrl.toString();
        }

        function fetchLogoLinkTitle(targetUrl) {
          if (!logoModalTitleEl || !targetUrl) return;
          logoModalTitleEl.textContent = t('fetching_title');
          fetch(buildLogoTitleFetchUrl(targetUrl), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
          }).then(function(resp) {
            return resp.json();
          }).then(function(data) {
            if (!data || data.success !== true) throw new Error('empty');
            logoModalTitleEl.textContent = String(data.title || '').trim() || t('open_link');
          }).catch(function() {
            logoModalTitleEl.textContent = t('open_link');
          });
        }

        function renderViewerLogo() {
          if (!logoWrapEl || !logoImgEl || !logoLinkEl) return;
          var cfg = normalizeLogoConfig(logoConfig);
          var showPlaceholder = !!(isEditorPreview && cfg.type === 'custom' && !cfg.src);
          if (cfg.type !== 'custom' || (!cfg.src && !showPlaceholder)) {
            logoWrapEl.style.display = 'none';
            logoWrapEl.classList.remove('placeholder');
            logoImgEl.setAttribute('src', '');
            if (logoPlaceholderEl) logoPlaceholderEl.style.display = 'none';
            logoLinkEl.removeAttribute('href');
            logoLinkEl.removeAttribute('target');
            logoLinkEl.removeAttribute('data-logo-link-url');
            logoLinkEl.removeAttribute('data-logo-link-target');
            logoLinkEl.removeAttribute('title');
            logoLinkEl.style.cursor = 'default';
            logoWrapEl.style.pointerEvents = 'none';
            logoLinkEl.style.pointerEvents = 'none';
            return;
          }
          logoWrapEl.style.display = 'block';
          if (showPlaceholder) {
            logoWrapEl.classList.add('placeholder');
            logoImgEl.setAttribute('src', '');
            if (logoPlaceholderEl) logoPlaceholderEl.style.display = 'inline-flex';
          } else {
            logoWrapEl.classList.remove('placeholder');
            logoImgEl.setAttribute('src', cfg.src);
            if (logoPlaceholderEl) logoPlaceholderEl.style.display = 'none';
          }
          var isClickable = !isEditorPreview && cfg.clickAction === 'link' && cfg.linkUrl;
          if (isClickable) {
            logoLinkEl.setAttribute('href', 'javascript:void(0)');
            logoLinkEl.setAttribute('data-logo-link-url', cfg.linkUrl);
            logoLinkEl.setAttribute('data-logo-link-target', cfg.linkTarget);
            logoLinkEl.setAttribute('title', getLogoLinkHintText(cfg));
            logoLinkEl.style.cursor = 'pointer';
            logoWrapEl.style.pointerEvents = 'auto';
            logoLinkEl.style.pointerEvents = 'auto';
          } else {
            logoLinkEl.setAttribute('href', 'javascript:void(0)');
            logoLinkEl.removeAttribute('data-logo-link-url');
            logoLinkEl.removeAttribute('data-logo-link-target');
            logoLinkEl.removeAttribute('title');
            logoLinkEl.style.cursor = 'default';
            logoWrapEl.style.pointerEvents = 'none';
            logoLinkEl.style.pointerEvents = 'none';
          }
        }

        function getDefaultSceneSelectorState() {
          return {
            folders: [],
            scenes: [],
            musicTracks: [],
            musicAutoplay: true,
            viewGlobal: { minFov: 40, defaultFov: 75, maxFov: 95 },
            subtitles: [],
            subtitleDisplayMode: 'scroll',
            subtitleScrollSpeed: 100,
            subtitleDuration: 5,
            previewSubtitleId: '',
            activeRootId: '',
            activeFolderId: '',
            activeSceneId: ''
          };
        }

        function radToDeg(value) {
          return Number(value || 0) * 180 / Math.PI;
        }

        function degToRad(value) {
          return Number(value || 0) * Math.PI / 180;
        }

        function normalizeViewerAngle(raw, fallback, min, max) {
          var value = Number(raw);
          if (!Number.isFinite(value)) value = Number(fallback);
          if (!Number.isFinite(value)) value = 0;
          value = Math.round(value * 100) / 100;
          return Math.max(min, Math.min(max, value));
        }

        function normalizeViewerViewGlobal(raw) {
          var source = raw && typeof raw === 'object' ? raw : {};
          var minValue = normalizeViewerAngle(source.minFov, 40, 30, 110);
          var defaultValue = normalizeViewerAngle(source.defaultFov, 75, 30, 120);
          var maxValue = normalizeViewerAngle(source.maxFov, 95, 40, 120);
          if (minValue > defaultValue) defaultValue = minValue;
          if (defaultValue > maxValue) maxValue = defaultValue;
          if (minValue > maxValue) maxValue = minValue;
          return {
            minFov: minValue,
            defaultFov: defaultValue,
            maxFov: maxValue
          };
        }

        function normalizeViewerYawRange(rawMin, rawMax) {
          var yawMin = normalizeViewerAngle(rawMin, -180, -360, 360);
          var yawMax = normalizeViewerAngle(rawMax, 180, -360, 360);
          if (yawMin > yawMax) yawMax = yawMin;
          if (yawMax - yawMin > 360) {
            var center = (yawMin + yawMax) / 2;
            yawMin = center - 180;
            yawMax = center + 180;
            if (yawMin < -360) {
              yawMax += (-360 - yawMin);
              yawMin = -360;
            }
            if (yawMax > 360) {
              yawMin -= (yawMax - 360);
              yawMax = 360;
            }
            yawMin = Math.max(-360, Math.min(360, Math.round(yawMin * 100) / 100));
            yawMax = Math.max(-360, Math.min(360, Math.round(yawMax * 100) / 100));
          }
          return {
            yawMin: yawMin,
            yawMax: yawMax
          };
        }

        function normalizeViewerSceneView(raw, viewGlobal) {
          var source = raw && typeof raw === 'object' ? raw : {};
          var globalConfig = normalizeViewerViewGlobal(viewGlobal);
          var yawRange = normalizeViewerYawRange(source.yawMin, source.yawMax);
          var yawMin = yawRange.yawMin;
          var yawMax = yawRange.yawMax;
          var pitchMin = normalizeViewerAngle(source.pitchMin, -180, -180, 180);
          var pitchMax = normalizeViewerAngle(source.pitchMax, 180, -180, 180);
          if (pitchMin > pitchMax) pitchMax = pitchMin;
          var initialFov = normalizeViewerAngle(source.initialFov, globalConfig.defaultFov, globalConfig.minFov, globalConfig.maxFov);
          return {
            initialYaw: normalizeViewerAngle(source.initialYaw, 0, yawMin, yawMax),
            initialPitch: normalizeViewerAngle(source.initialPitch, 0, pitchMin, pitchMax),
            initialFov: initialFov,
            yawMin: yawMin,
            yawMax: yawMax,
            pitchMin: pitchMin,
            pitchMax: pitchMax
          };
        }

        function getEffectiveViewerViewConfig(state, options) {
          var sourceState = state && typeof state === 'object' ? state : getSceneSelectorState();
          var settings = options && typeof options === 'object' ? options : {};
          var globalView = normalizeViewerViewGlobal(settings.previewViewGlobal || sourceState.viewGlobal);
          var sceneData = getCurrentSceneDataForView(sourceState);
          var sceneViewSource = settings.previewSceneView || (sceneData && sceneData.view);
          var sceneView = normalizeViewerSceneView(sceneViewSource, globalView);
          return {
            globalView: globalView,
            sceneView: sceneView
          };
        }

        function ensureBackgroundMusicAudioElement() {
          if (bgMusicAudioEl) return bgMusicAudioEl;
          var audio = document.createElement('audio');
          audio.id = 'viewer-background-music';
          audio.preload = 'auto';
          audio.style.display = 'none';
          audio.setAttribute('playsinline', '');
          audio.setAttribute('webkit-playsinline', '');
          audio.addEventListener('timeupdate', function() {
            persistBackgroundMusicResumeState(false);
          });
          audio.addEventListener('play', function() {
            persistBackgroundMusicResumeState(true);
            updateBackgroundMusicButtonState();
          });
          audio.addEventListener('pause', function() {
            persistBackgroundMusicResumeState(true);
            updateBackgroundMusicButtonState();
          });
          audio.addEventListener('ended', function() {
            persistBackgroundMusicResumeState(true);
            updateBackgroundMusicButtonState();
          });
          document.body.appendChild(audio);
          bgMusicAudioEl = audio;
          return bgMusicAudioEl;
        }

        function normalizeViewerHotspotType(raw) {
          var type = String(raw || '').trim();
          if (type === 'link' || type === 'info' || type === 'article' || type === 'scene' || type === 'image' || type === 'video') return type;
          return 'info';
        }

        function normalizeViewerHotspotTarget(raw) {
          var val = String(raw || '').trim();
          if (val === '_self' || val === '_blank' || val === 'modal') return val;
          return '_blank';
        }

        function normalizeViewerHotspotImageSource(raw) {
          var val = String(raw || '').trim();
          if (val === 'library') return 'library';
          return 'url';
        }

        function normalizeViewerHotspotVideoSource(raw) {
          var val = String(raw || '').trim();
          if (val === 'library') return 'library';
          return 'url';
        }

        function normalizeViewerHotspotIconStyle(raw) {
          var val = String(raw || '').trim().toLowerCase();
          if (val === 'fa-solid') return 'solid';
          if (val === 'fa-regular') return 'regular';
          if (val === 'fa-brands') return 'brands';
          if (val === 'solid' || val === 'regular' || val === 'brands') return val;
          return '';
        }

        function getViewerHotspotIconStyleClass(style) {
          var normalized = normalizeViewerHotspotIconStyle(style);
          if (normalized === 'regular') return 'fa-regular';
          if (normalized === 'brands') return 'fa-brands';
          return 'fa-solid';
        }

        function getViewerDefaultHotspotIconDescriptor(type) {
          var key = normalizeViewerHotspotType(type);
          if (key === 'link') return { iconClass: 'fa-share', iconStyle: 'solid' };
          if (key === 'article') return { iconClass: 'fa-newspaper', iconStyle: 'solid' };
          if (key === 'scene') return { iconClass: 'fa-location-dot', iconStyle: 'solid' };
          if (key === 'image') return { iconClass: 'fa-image', iconStyle: 'solid' };
          if (key === 'video') return { iconClass: 'fa-play', iconStyle: 'solid' };
          return { iconClass: 'fa-message', iconStyle: 'solid' };
        }

        function normalizeViewerHotspotIconClass(raw) {
          var val = String(raw || '').trim().toLowerCase();
          if (!val) return '';
          if (val.indexOf('fa-solid') >= 0 || val.indexOf('fa ') === 0) {
            var match = val.match(/fa-([a-z0-9-]+)/);
            if (match && match[0]) {
              val = match[0];
            }
          }
          if (!/^fa-[a-z0-9-]+$/.test(val)) return '';
          return val;
        }

        function getViewerResolvedHotspotIconDescriptor(hotspot) {
          var customIcon = normalizeViewerHotspotIconClass(hotspot && hotspot.iconClass);
          var customStyle = normalizeViewerHotspotIconStyle(hotspot && hotspot.iconStyle);
          if (customIcon) {
            return {
              iconClass: customIcon,
              iconStyle: customStyle || 'solid'
            };
          }
          return getViewerDefaultHotspotIconDescriptor(hotspot && hotspot.type);
        }

        function normalizeViewerHotspot(item, idx) {
          var source = item && typeof item === 'object' ? item : {};
          var yaw = Number(source.yaw);
          var pitch = Number(source.pitch);
          return {
            id: String(source.id || ('hotspot_' + idx)),
            name: String(source.name || (t('hotspot') + (idx + 1))),
            showName: source.showName !== false,
            type: normalizeViewerHotspotType(source.type),
            yaw: Number.isFinite(yaw) ? yaw : 0,
            pitch: Number.isFinite(pitch) ? pitch : 0,
            linkUrl: String(source.linkUrl || '').trim(),
            linkTarget: normalizeViewerHotspotTarget(source.linkTarget),
            infoTitle: String(source.infoTitle || '').trim(),
            infoContent: String(source.infoContent || '').trim(),
            articleId: String(source.articleId || '').trim(),
            articleTitle: String(source.articleTitle || '').trim(),
            articleTarget: normalizeViewerHotspotTarget(source.articleTarget),
            targetSceneId: String(source.targetSceneId || '').trim(),
            targetSceneFolderId: String(source.targetSceneFolderId || '').trim(),
            iconStyle: normalizeViewerHotspotIconStyle(source.iconStyle || source.iconFamily || source.iconPrefix || ''),
            iconClass: normalizeViewerHotspotIconClass(source.iconClass || source.icon || ''),
            imageSource: normalizeViewerHotspotImageSource(source.imageSource),
            imageUrl: String(source.imageUrl || '').trim(),
            imageLibraryName: String(source.imageLibraryName || '').trim(),
            imageLibraryUrl: String(
              source.imageLibraryUrl ||
              (normalizeViewerHotspotImageSource(source.imageSource) === 'library' ? source.imageUrl : '')
            ).trim(),
            videoSource: normalizeViewerHotspotVideoSource(source.videoSource),
            videoUrl: String(source.videoUrl || '').trim(),
            videoLibraryUrl: String(
              source.videoLibraryUrl ||
              (normalizeViewerHotspotVideoSource(source.videoSource) === 'library' ? source.videoUrl : '')
            ).trim()
          };
        }

        function resolveHotspotImageUrl(hotspot) {
          var source = normalizeViewerHotspotImageSource(hotspot && hotspot.imageSource);
          if (source === 'library') {
            return normalizeSiteAssetUrl((hotspot && hotspot.imageLibraryUrl) || '');
          }
          return normalizeSiteAssetUrl((hotspot && hotspot.imageUrl) || '');
        }

        function resolveHotspotVideoUrl(hotspot) {
          var source = normalizeViewerHotspotVideoSource(hotspot && hotspot.videoSource);
          if (source === 'library') {
            return normalizeSiteAssetUrl((hotspot && hotspot.videoLibraryUrl) || '');
          }
          return normalizeSiteAssetUrl((hotspot && hotspot.videoUrl) || '');
        }

        function buildHotspotArticleUrl(hotspot) {
          var articleId = String((hotspot && hotspot.articleId) || '').trim();
          if (!articleId) return '';
          var baseUrl = String(hotspotArticleViewBaseUrl || '').trim();
          if (!baseUrl) return '';
          return baseUrl + (baseUrl.indexOf('?') >= 0 ? '&' : '?') + 'id=' + encodeURIComponent(articleId);
        }

        function normalizeViewerMusicTrackSceneRef(raw) {
          var source = raw && typeof raw === 'object' ? raw : {};
          var sceneId = String(source.id || source.sceneId || '').trim();
          var folderId = String(source.folderId || '').trim();
          if (!sceneId || !folderId) return null;
          return { id: sceneId, folderId: folderId };
        }

        function normalizeViewerMusicTrack(item, idx) {
          var source = item && typeof item === 'object' ? item : {};
          var scenes = [];
          var used = {};
          if (Array.isArray(source.targetScenes)) {
            source.targetScenes.forEach(function(ref) {
              var normalized = normalizeViewerMusicTrackSceneRef(ref);
              if (!normalized) return;
              var key = normalized.id + '|' + normalized.folderId;
              if (used[key]) return;
              used[key] = true;
              scenes.push(normalized);
            });
          }
          var volume = Number(source.volume);
          if (!Number.isFinite(volume)) volume = 80;
          volume = Math.max(0, Math.min(100, Math.round(volume)));
          return {
            id: String(source.id || ('music_' + idx)),
            name: String(source.name || ('音乐' + (idx + 1))),
            audioUrl: normalizeSiteAssetUrl(source.audioUrl),
            audioName: String(source.audioName || '').trim(),
            loop: source.loop !== false,
            volume: volume,
            targetScenes: scenes
          };
        }

        function normalizeViewerMusicAutoplay(raw) {
          if (raw === false) return false;
          return true;
        }

        function normalizeViewerMusicTracks(items) {
          var list = Array.isArray(items) ? items : [];
          var result = [];
          var usedIds = {};
          var usedScenes = {};
          list.forEach(function(item, idx) {
            var track = normalizeViewerMusicTrack(item, idx);
            var id = String(track.id || '').trim() || ('music_' + idx);
            if (usedIds[id]) {
              id = id + '_' + idx;
            }
            usedIds[id] = true;
            track.id = id;
            if (!track.audioUrl) {
              track.targetScenes = [];
              result.push(track);
              return;
            }
            track.targetScenes = (track.targetScenes || []).filter(function(ref) {
              var key = String(ref.id || '') + '|' + String(ref.folderId || '');
              if (!key || usedScenes[key]) return false;
              usedScenes[key] = true;
              return true;
            });
            result.push(track);
          });
          return result;
        }

        function normalizeViewerSubtitleDisplayMode(raw) {
          return String(raw || '').trim() === 'static' ? 'static' : 'scroll';
        }

        function normalizeViewerSubtitleGlobalDisplayMode(raw, subtitles) {
          var firstSubtitle = Array.isArray(subtitles) && subtitles.length ? (subtitles[0] || {}) : {};
          return normalizeViewerSubtitleDisplayMode(raw || firstSubtitle.displayMode || 'scroll');
        }

        function normalizeViewerSubtitleScrollSpeed(raw, subtitles) {
          var firstSubtitle = Array.isArray(subtitles) && subtitles.length ? (subtitles[0] || {}) : {};
          var value = Number(raw != null ? raw : firstSubtitle.scrollSpeed);
          if (!Number.isFinite(value)) value = 100;
          return Math.max(50, Math.min(200, Math.round(value)));
        }

        function normalizeViewerSubtitleDuration(raw, subtitles) {
          var firstSubtitle = Array.isArray(subtitles) && subtitles.length ? (subtitles[0] || {}) : {};
          var value = Number(raw != null ? raw : firstSubtitle.duration);
          if (!Number.isFinite(value)) value = 5;
          return Math.max(3, Math.min(30, Math.round(value)));
        }

        function normalizeViewerSubtitleClickAction(raw) {
          return String(raw || '').trim() === 'link' ? 'link' : 'none';
        }

        function normalizeViewerSubtitleColor(raw, fallback) {
          var value = String(raw || '').trim();
          if (/^#[0-9a-f]{6}$/i.test(value)) {
            return value.toUpperCase();
          }
          return String(fallback || '#FFFFFF').toUpperCase();
        }

        function normalizeViewerSubtitle(item, idx) {
          var source = item && typeof item === 'object' ? item : {};
          var contentSource = source.content;
          if (contentSource == null && source.text != null) {
            contentSource = source.text;
          }
          if (contentSource == null) {
            contentSource = '字幕' + (idx + 1);
          }
          var fontSize = Number(source.fontSize);
          var letterSpacing = Number(source.letterSpacing);
          var scrollSpeed = Number(source.scrollSpeed);
          var duration = Number(source.duration);
          if (!Number.isFinite(fontSize)) fontSize = 14;
          if (!Number.isFinite(letterSpacing)) letterSpacing = 0;
          if (!Number.isFinite(scrollSpeed)) scrollSpeed = 100;
          if (!Number.isFinite(duration)) duration = 5;
          return {
            id: String(source.id || ('subtitle_' + idx)),
            content: String(contentSource || '').trim(),
            fontFamily: String(source.fontFamily || '').trim(),
            fontSize: Math.max(12, Math.min(96, Math.round(fontSize))),
            textColor: normalizeViewerSubtitleColor(source.textColor, '#FFFFFF'),
            backgroundColor: normalizeViewerSubtitleColor(source.backgroundColor, '#000000'),
            letterSpacing: Math.max(0, Math.min(50, Math.round(letterSpacing))),
            displayMode: normalizeViewerSubtitleDisplayMode(source.displayMode),
            scrollSpeed: Math.max(50, Math.min(200, Math.round(scrollSpeed))),
            duration: Math.max(3, Math.min(30, Math.round(duration))),
            clickAction: normalizeViewerSubtitleClickAction(source.clickAction),
            linkUrl: String(source.linkUrl || '').trim(),
            linkTarget: normalizeViewerHotspotTarget(source.linkTarget)
          };
        }

        function normalizeViewerSubtitles(items) {
          var list = Array.isArray(items) ? items : [];
          var result = [];
          var usedIds = {};
          list.slice(0, 5).forEach(function(item, idx) {
            var subtitle = normalizeViewerSubtitle(item, idx);
            var id = String(subtitle.id || '').trim() || ('subtitle_' + idx);
            if (usedIds[id]) {
              id = id + '_' + idx;
            }
            usedIds[id] = true;
            subtitle.id = id;
            if (!subtitle.content) return;
            result.push(subtitle);
          });
          return result;
        }

        function clearViewerSubtitlePlayback() {
          subtitleRenderToken += 1;
          if (subtitleCycleTimer) {
            clearTimeout(subtitleCycleTimer);
            subtitleCycleTimer = null;
          }
          if (marqueeRafId) {
            cancelAnimationFrame(marqueeRafId);
            marqueeRafId = null;
          }
          if (viewerSubtitleMarqueeTrackEl) {
            viewerSubtitleMarqueeTrackEl.classList.remove('is-animating');
            viewerSubtitleMarqueeTrackEl.style.animationDuration = '';
            viewerSubtitleMarqueeTrackEl.style.transform = '';
            viewerSubtitleMarqueeTrackEl.style.visibility = 'hidden';
            viewerSubtitleMarqueeTrackEl.onanimationend = null;
          }
        }

        function setViewerSubtitleVisibility(visible) {
          if (!viewerSubtitleBarEl) return;
          viewerSubtitleBarEl.classList.toggle('hidden', !visible);
          viewerSubtitleBarEl.setAttribute('aria-hidden', visible ? 'false' : 'true');
          document.body.classList.toggle('has-subtitle', visible);
        }

        function applyViewerSubtitleSurfaceStyle(subtitle) {
          if (!viewerSubtitleSurfaceEl) return;
          var source = subtitle || {};
          
          // Helper to convert hex color to rgba for transparency
          function hexToRgba(hex, alpha) {
            var result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
            if (result) {
              return 'rgba(' + parseInt(result[1], 16) + ',' + parseInt(result[2], 16) + ',' + parseInt(result[3], 16) + ',' + alpha + ')';
            }
            return hex;
          }
          
          var bgColor = String(source.backgroundColor || '#000000');
          viewerSubtitleSurfaceEl.style.backgroundColor = hexToRgba(bgColor, 0.48);
          
          viewerSubtitleSurfaceEl.style.color = String(source.textColor || '#FFFFFF');
          viewerSubtitleSurfaceEl.style.fontSize = Math.min(16, Math.max(11, Number(source.fontSize || 14))) + 'px';
          viewerSubtitleSurfaceEl.style.letterSpacing = Math.max(0, Number(source.letterSpacing || 0)) + 'px';
          viewerSubtitleSurfaceEl.style.fontFamily = String(source.fontFamily || '').trim() || '';
        }

        function updateViewerSubtitleClickability(subtitle) {
          if (!viewerSubtitleBarEl) return;
          var clickable = !!(subtitle && subtitle.clickAction === 'link' && subtitle.linkUrl);
          viewerSubtitleBarEl.classList.toggle('is-clickable', clickable);
          viewerSubtitleBarEl.tabIndex = clickable ? 0 : -1;
          if (clickable) {
            viewerSubtitleBarEl.setAttribute('title', String(subtitle.content || '').trim() || '打开链接');
          } else {
            viewerSubtitleBarEl.removeAttribute('title');
          }
        }

        function getViewerVisibleSubtitles(state) {
          return normalizeViewerSubtitles(state && state.subtitles);
        }

        function getViewerSubtitlePlaybackSettings(state, subtitle) {
          var sourceState = state || getSceneSelectorState();
          var sourceSubtitle = subtitle || {};
          return {
            displayMode: normalizeViewerSubtitleGlobalDisplayMode(sourceState.subtitleDisplayMode, sourceState.subtitles || [sourceSubtitle]),
            scrollSpeed: normalizeViewerSubtitleScrollSpeed(sourceState.subtitleScrollSpeed, sourceState.subtitles),
            duration: normalizeViewerSubtitleDuration(sourceState.subtitleDuration, sourceState.subtitles)
          };
        }

        function getViewerPreviewLockedSubtitle(state, subtitles) {
          if (!isEditorPreview) return null;
          var sourceState = state || getSceneSelectorState();
          var list = Array.isArray(subtitles) ? subtitles : getViewerVisibleSubtitles(sourceState);
          var targetId = String(sourceState.previewSubtitleId || '').trim();
          if (!targetId) return null;
          for (var i = 0; i < list.length; i += 1) {
            if (String(list[i] && list[i].id || '').trim() === targetId) {
              return list[i];
            }
          }
          return null;
        }

        function openViewerSubtitleLink(subtitle) {
          if (!subtitle || subtitle.clickAction !== 'link') return;
          var href = String(subtitle.linkUrl || '').trim();
          if (!href) return;
          var target = String(subtitle.linkTarget || '_blank').trim();
          if (target === 'modal') {
            openLogoLinkModal(href, String(subtitle.content || '').trim());
            return;
          }
          requestOpenExternalLink(href, target, String(subtitle.content || '').trim(), false);
        }

        function renderViewerSubtitleScroll(subtitle, subtitles, token) {
          if (!viewerSubtitleMarqueeEl || !viewerSubtitleMarqueeTrackEl || !viewerSubtitleMarqueeTextEl || !viewerSubtitleSurfaceEl) return;
          var playback = getViewerSubtitlePlaybackSettings(getSceneSelectorState(), subtitle);
          viewerSubtitleMarqueeTextEl.textContent = String(subtitle.content || '');
          if (viewerSubtitleStaticEl) viewerSubtitleStaticEl.textContent = '';
          if (viewerSubtitleStaticEl) viewerSubtitleStaticEl.classList.add('hidden');
          viewerSubtitleMarqueeEl.classList.remove('hidden');
          if (marqueeRafId) { cancelAnimationFrame(marqueeRafId); marqueeRafId = null; }
          marqueeRafId = requestAnimationFrame(function() {
            if (token !== subtitleRenderToken) return;
            var containerWidth = Math.max(0, viewerSubtitleMarqueeEl.clientWidth || viewerSubtitleSurfaceEl.clientWidth || 0);
            var textWidth = Math.max(0, viewerSubtitleMarqueeTextEl.scrollWidth || 0);
            var pxPerSecond = 90 * (Math.max(50, Number(playback.scrollSpeed || 100)) / 100);
            var startX = containerWidth;
            var endX = -textWidth;
            var totalDistance = startX - endX;
            var durationMs = Math.max(1000, (totalDistance / Math.max(pxPerSecond, 1)) * 1000);
            var startTime = null;
            viewerSubtitleMarqueeTrackEl.style.transform = 'translateX(' + startX + 'px)';
            viewerSubtitleMarqueeTrackEl.style.visibility = 'visible';
            function step(ts) {
              if (token !== subtitleRenderToken) return;
              if (!startTime) startTime = ts;
              var elapsed = ts - startTime;
              var progress = Math.min(elapsed / durationMs, 1);
              var eased = progress;
              var currentX = startX + (endX - startX) * eased;
              viewerSubtitleMarqueeTrackEl.style.transform = 'translateX(' + currentX + 'px)';
              if (progress < 1) {
                marqueeRafId = requestAnimationFrame(step);
              } else {
                marqueeRafId = null;
                if (token === subtitleRenderToken) {
                  subtitleCurrentIndex = subtitles.length > 1 ? ((subtitleCurrentIndex + 1) % subtitles.length) : 0;
                  renderViewerSubtitles(getSceneSelectorState(), false);
                }
              }
            }
            marqueeRafId = requestAnimationFrame(step);
          });
        }

        function renderViewerSubtitles(state, resetIndex) {
          if (isEditorPreview && !editorSubtitleVisibilityEnabled) {
            clearViewerSubtitlePlayback();
            updateViewerSubtitleClickability(null);
            setViewerSubtitleVisibility(false);
            return;
          }
          if (resetIndex) subtitleCurrentIndex = 0;
          clearViewerSubtitlePlayback();
          var subtitles = getViewerVisibleSubtitles(state);
          if (!subtitles.length) {
            if (viewerSubtitleStaticEl) viewerSubtitleStaticEl.textContent = '';
            if (viewerSubtitleMarqueeTextEl) viewerSubtitleMarqueeTextEl.textContent = '';
            updateViewerSubtitleClickability(null);
            setViewerSubtitleVisibility(false);
            return;
          }
          var previewLocked = getViewerPreviewLockedSubtitle(state, subtitles);
          if (previewLocked) {
            applyViewerSubtitleSurfaceStyle(previewLocked);
            updateViewerSubtitleClickability(previewLocked);
            setViewerSubtitleVisibility(true);
            if (viewerSubtitleMarqueeEl) viewerSubtitleMarqueeEl.classList.add('hidden');
            if (viewerSubtitleStaticEl) {
              viewerSubtitleStaticEl.textContent = String(previewLocked.content || '');
              viewerSubtitleStaticEl.classList.remove('hidden');
            }
            return;
          }
          if (subtitleCurrentIndex >= subtitles.length || subtitleCurrentIndex < 0) {
            subtitleCurrentIndex = 0;
          }
          var current = subtitles[subtitleCurrentIndex] || subtitles[0];
          var token = subtitleRenderToken;
          var playback = getViewerSubtitlePlaybackSettings(state, current);
          applyViewerSubtitleSurfaceStyle(current);
          updateViewerSubtitleClickability(current);
          setViewerSubtitleVisibility(true);
          if (playback.displayMode === 'static') {
            if (viewerSubtitleMarqueeEl) viewerSubtitleMarqueeEl.classList.add('hidden');
            if (viewerSubtitleStaticEl) {
              viewerSubtitleStaticEl.textContent = String(current.content || '');
              viewerSubtitleStaticEl.classList.remove('hidden');
            }
            if (subtitles.length > 1) {
              subtitleCycleTimer = setTimeout(function() {
                if (token !== subtitleRenderToken) return;
                subtitleCurrentIndex = (subtitleCurrentIndex + 1) % subtitles.length;
                renderViewerSubtitles(getSceneSelectorState(), false);
              }, Math.max(3, Number(playback.duration || 5)) * 1000);
            }
            return;
          }
          renderViewerSubtitleScroll(current, subtitles, token);
        }

        function getCurrentSceneKeyForMusic(state) {
          var currentScene = getCurrentSceneDataForHotspots(state);
          if (!currentScene) return '';
          var sceneId = String(currentScene.id || '').trim();
          var folderId = String(currentScene.folderId || '').trim();
          if (!sceneId || !folderId) return '';
          return sceneId + '|' + folderId;
        }

        function getMatchedMusicTrackForScene(state) {
          var key = getCurrentSceneKeyForMusic(state);
          if (!key) return null;
          var tracks = Array.isArray(state && state.musicTracks) ? state.musicTracks : [];
          for (var i = 0; i < tracks.length; i += 1) {
            var track = tracks[i];
            var matched = (track && track.targetScenes || []).some(function(ref) {
              return (String(ref.id || '') + '|' + String(ref.folderId || '')) === key;
            });
            if (matched) return track;
          }
          return null;
        }

        function shouldAutoPlayViewerMusicTrack(state, track) {
          return !!(track && track.audioUrl) && !!(state && state.musicAutoplay !== false);
        }

        function isBackgroundMusicEnabledByPreference(state) {
          if (isEditorPreview && !editorMusicPlaybackReady) return false;
          if (bgMusicPreference === 'on') return true;
          if (bgMusicPreference === 'off') return false;
          return !!(state && state.musicAutoplay !== false);
        }

        function isBackgroundMusicEnabledForTrack(track, state) {
          if (!track || !track.audioUrl) return false;
          return isBackgroundMusicEnabledByPreference(state || getSceneSelectorState());
        }

        function updateBackgroundMusicButtonState(trackOverride) {
          var musicBtn = document.getElementById('btn-music');
          if (!musicBtn) return;
          var track = trackOverride === undefined ? getMatchedMusicTrackForScene(getSceneSelectorState()) : trackOverride;
          var state = getSceneSelectorState();
          var hasAnyTracks = (Array.isArray(state && state.musicTracks) ? state.musicTracks : []).some(function(item) {
            return !!(item && String(item.audioUrl || '').trim());
          });
          if (!hasAnyTracks) {
            musicBtn.style.display = 'none';
          } else {
            musicBtn.style.display = '';
          }
          var hasTrack = !!(track && String(track.audioUrl || '').trim());
          var active = hasTrack && isBackgroundMusicEnabledForTrack(track, state);
          musicBtn.classList.toggle('is-active', active);
          if (active) {
            startControlIconSpin('music', musicBtn, 180);
          } else {
            stopControlIconSpin('music');
          }
          musicBtn.setAttribute('aria-pressed', active ? 'true' : 'false');
          musicBtn.setAttribute('title', active ? t('background_music_on') : t('background_music_off'));
        }

        function setBackgroundMusicPreference(mode) {
          bgMusicPreference = normalizeMusicPreference(mode);
        }

        function toggleBackgroundMusicPlaybackPreference() {
          var state = getSceneSelectorState();
          var enabled = isBackgroundMusicEnabledByPreference(state);
          setBackgroundMusicPreference(enabled ? 'off' : 'on');
          applyBackgroundMusicForCurrentScene(state);
        }

        function cancelBackgroundMusicFade() {
          bgMusicFadeToken += 1;
          if (bgMusicFadeRaf !== null) {
            cancelAnimationFrame(bgMusicFadeRaf);
            bgMusicFadeRaf = null;
          }
        }

        function fadeBackgroundMusicVolume(audio, fromVolume, toVolume, durationMs, onDone) {
          if (!audio) {
            if (typeof onDone === 'function') onDone();
            return;
          }
          cancelBackgroundMusicFade();
          var token = bgMusicFadeToken;
          var startVolume = Math.max(0, Math.min(1, Number(fromVolume)));
          var endVolume = Math.max(0, Math.min(1, Number(toVolume)));
          if (!Number.isFinite(startVolume)) startVolume = 0;
          if (!Number.isFinite(endVolume)) endVolume = 0;
          var duration = Math.max(0, Number(durationMs) || 0);
          if (duration <= 0 || Math.abs(startVolume - endVolume) < 0.001) {
            try { audio.volume = endVolume; } catch (e) {}
            if (typeof onDone === 'function') onDone();
            return;
          }
          var startAt = performance.now ? performance.now() : Date.now();
          function step(nowRaw) {
            if (token !== bgMusicFadeToken) return;
            var now = Number(nowRaw || 0);
            if (!Number.isFinite(now) || now <= 0) now = performance.now ? performance.now() : Date.now();
            var progress = Math.max(0, Math.min(1, (now - startAt) / duration));
            var next = startVolume + ((endVolume - startVolume) * progress);
            try { audio.volume = Math.max(0, Math.min(1, next)); } catch (e) {}
            if (progress >= 1) {
              bgMusicFadeRaf = null;
              if (typeof onDone === 'function') onDone();
              return;
            }
            bgMusicFadeRaf = requestAnimationFrame(step);
          }
          try { audio.volume = startVolume; } catch (e) {}
          bgMusicFadeRaf = requestAnimationFrame(step);
        }

        function stopBackgroundMusicPlayback(clearSource) {
          var audio = ensureBackgroundMusicAudioElement();
          if (!audio) return;
          var currentVolume = Math.max(0, Math.min(1, Number(audio.volume || 0)));
          fadeBackgroundMusicVolume(audio, currentVolume, 0, bgMusicFadeOutMs, function() {
            try {
              audio.pause();
              if (clearSource) {
                audio.removeAttribute('src');
                audio.load();
              }
            } catch (e) {}
            if (clearSource) {
              bgMusicCurrentTrackId = '';
              bgMusicCurrentSrc = '';
              clearBackgroundMusicResumeState();
              bgMusicNeedsGestureResume = false;
              bgMusicForceRestartOnNextPlay = true;
            } else {
              persistBackgroundMusicResumeState(true);
            }
            updateBackgroundMusicButtonState();
          });
        }

        var bgMusicGestureResumeInProgress = false;

        function tryResumeBackgroundMusicAfterUserGesture() {
          if (bgMusicGestureResumeInProgress) return;
          var state = getSceneSelectorState();
          var track = getMatchedMusicTrackForScene(state);
          if (!track || !track.audioUrl) return;
          if (!isBackgroundMusicEnabledForTrack(track, state)) return;
          var audio = ensureBackgroundMusicAudioElement();
          if (!audio) return;
          var currentSrc = normalizeBackgroundMusicSourceUrl(audio.currentSrc || audio.getAttribute('src') || '');
          var trackSrc = normalizeBackgroundMusicSourceUrl(String(track.audioUrl || '').trim());
          var alreadyPlayingCurrentTrack = !audio.paused && currentSrc !== '' && currentSrc === trackSrc;
          if (!bgMusicNeedsGestureResume && alreadyPlayingCurrentTrack) return;
          bgMusicGestureResumeInProgress = true;
          applyBackgroundMusicForCurrentScene(state);
          setTimeout(function() {
            bgMusicGestureResumeInProgress = false;
          }, 1000);
        }

        function applyPendingBackgroundMusicResume(audio, src) {
          var pending = bgMusicResumeState;
          var normalizedSrc = normalizeBackgroundMusicSourceUrl(src);
          if (!audio || !pending || String(pending.src || '') !== normalizedSrc) return;
          var targetTime = Math.max(0, Number(pending.currentTime || 0));
          bgMusicResumeState = null;
          try {
            window.sessionStorage.removeItem(bgMusicResumeStorageKey);
          } catch (e) {}
          function restoreTime() {
            try {
              var duration = Number(audio.duration || 0);
              var nextTime = targetTime;
              if (Number.isFinite(duration) && duration > 0 && nextTime >= Math.max(0, duration - 0.35)) {
                nextTime = 0;
              }
              audio.currentTime = nextTime;
            } catch (e) {}
          }
          if (audio.readyState >= 1) {
            restoreTime();
            return;
          }
          audio.addEventListener('loadedmetadata', restoreTime, { once: true });
        }

        function applyBackgroundMusicForCurrentScene(state) {
          var audio = ensureBackgroundMusicAudioElement();
          if (!audio) return;
          var track = getMatchedMusicTrackForScene(state || getSceneSelectorState());
          if (!track || !track.audioUrl) {
            stopBackgroundMusicPlayback(true);
            return;
          }
          var nextTrackId = String(track.id || '').trim();
          var nextSrc = String(track.audioUrl || '').trim();
          var nextSrcNormalized = normalizeBackgroundMusicSourceUrl(nextSrc);
          var nextLoop = track.loop !== false;
          var nextVolume = Math.max(0, Math.min(1, Number(track.volume || 80) / 100));
          var currentSrc = normalizeBackgroundMusicSourceUrl(bgMusicCurrentSrc || audio.getAttribute('src') || audio.currentSrc || '');
          var srcChanged = currentSrc !== nextSrcNormalized || bgMusicForceRestartOnNextPlay;
          var shouldPlay = isBackgroundMusicEnabledForTrack(track, state || getSceneSelectorState());
          audio.loop = nextLoop;
          if (!Number.isFinite(nextVolume)) nextVolume = 0.8;
          if (!shouldPlay) {
            stopBackgroundMusicPlayback(false);
            updateBackgroundMusicButtonState(track);
            return;
          }
          if (srcChanged) {
            var oldVolume = Math.max(0, Math.min(1, Number(audio.volume || nextVolume)));
            var switchTrack = function() {
              audio.setAttribute('src', nextSrc);
              try { audio.load(); } catch (e) {}
              if (bgMusicForceRestartOnNextPlay) {
                bgMusicResumeState = null;
                try {
                  window.sessionStorage.removeItem(bgMusicResumeStorageKey);
                } catch (e) {}
                try {
                  audio.currentTime = 0;
                } catch (e) {}
                bgMusicForceRestartOnNextPlay = false;
              } else {
                applyPendingBackgroundMusicResume(audio, nextSrc);
              }
              startPlayback();
            };
            var hasAudiblePlayback = !audio.paused && currentSrc !== '';
            if (hasAudiblePlayback && oldVolume > 0.001) {
              fadeBackgroundMusicVolume(audio, oldVolume, 0, bgMusicFadeOutMs, function() {
                switchTrack();
              });
            } else {
              switchTrack();
            }
          } else {
            startPlayback();
          }

          function startPlayback() {
            try { audio.volume = srcChanged ? 0 : Math.max(0, Math.min(1, Number(audio.volume || 0))); } catch (e) {}
            bgMusicCurrentTrackId = nextTrackId;
            bgMusicCurrentSrc = nextSrcNormalized;
            audio.muted = false;
            var tryPlay = audio.play();
            if (tryPlay && typeof tryPlay.then === 'function') {
              tryPlay.then(function() {
                bgMusicNeedsGestureResume = false;
                var from = Math.max(0, Math.min(1, Number(audio.volume || 0)));
                fadeBackgroundMusicVolume(audio, from, nextVolume, bgMusicFadeInMs);
              }).catch(function(err) {
                var errName = err && err.name ? err.name : '';
                if (errName === 'NotAllowedError') {
                  bgMusicNeedsGestureResume = true;
                  updateBackgroundMusicButtonState(track);
                } else if (errName === 'AbortError') {
                  var retryHandler = function() {
                    audio.removeEventListener('canplay', retryHandler);
                    audio.removeEventListener('loadedmetadata', retryHandler);
                    if (bgMusicCurrentSrc === nextSrcNormalized) {
                      var rp = audio.play();
                      if (rp && typeof rp.then === 'function') {
                        rp.then(function() {
                          bgMusicNeedsGestureResume = false;
                          var from2 = Math.max(0, Math.min(1, Number(audio.volume || 0)));
                          fadeBackgroundMusicVolume(audio, from2, nextVolume, bgMusicFadeInMs);
                        }).catch(function(e2) {
                          if (e2 && e2.name === 'NotAllowedError') {
                            bgMusicNeedsGestureResume = true;
                            updateBackgroundMusicButtonState(track);
                          }
                        });
                      }
                    }
                  };
                  audio.addEventListener('canplay', retryHandler);
                  audio.addEventListener('loadedmetadata', retryHandler);
                } else {
                  bgMusicNeedsGestureResume = true;
                  updateBackgroundMusicButtonState(track);
                }
              });
            } else {
              bgMusicNeedsGestureResume = false;
              var fromFallback = Math.max(0, Math.min(1, Number(audio.volume || 0)));
              fadeBackgroundMusicVolume(audio, fromFallback, nextVolume, bgMusicFadeInMs);
            }
            updateBackgroundMusicButtonState(track);
          }
        }

        function setEditorMusicPlaybackEnabled(visible) {
          if (!isEditorPreview) return;
          editorMusicPlaybackReady = !!visible;
          applyBackgroundMusicForCurrentScene(getSceneSelectorState());
        }

        function setEditorSubtitleVisibilityEnabled(visible) {
          if (!isEditorPreview) return;
          editorSubtitleVisibilityEnabled = !!visible;
          if (document.body) {
            document.body.classList.add('editor-preview-mode');
            document.body.classList.toggle('editor-subtitle-visible', editorSubtitleVisibilityEnabled);
          }
          if (!editorSubtitleVisibilityEnabled) {
            clearViewerSubtitlePlayback();
            updateViewerSubtitleClickability(null);
            setViewerSubtitleVisibility(false);
            return;
          }
          renderViewerSubtitles(getSceneSelectorState(), true);
        }

        function normalizeSceneSelectorState(raw) {
          var state = getDefaultSceneSelectorState();
          var currentSceneId = String(<?= json_encode($isPermalinkView ? (string)$selectedSceneId : (string)$id, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?> || '').trim();
          var currentSceneFolderId = '';
          try {
            currentSceneFolderId = String((new URL(window.location.href)).searchParams.get('scene_folder_id') || '').trim();
          } catch (e) {
            currentSceneFolderId = '';
          }
          if (!raw || typeof raw !== 'object') {
            state.activeSceneId = currentSceneId;
            return state;
          }
          state.previewSnapshot = raw.previewSnapshot === true;
          var folderMap = {};
          state.viewGlobal = normalizeViewerViewGlobal(raw.viewGlobal);
          var sourceFolders = Array.isArray(raw.folders) ? raw.folders : [];
          sourceFolders.forEach(function(item) {
            if (!item || typeof item !== 'object') return;
            var id = String(item.id || '').trim();
            var name = String(item.name || '').trim();
            if (!id || !name || folderMap[id]) return;
            var parentId = item.parentId == null ? null : String(item.parentId || '').trim();
            if (parentId === '') parentId = null;
            folderMap[id] = true;
            state.folders.push({ id: id, name: name, parentId: parentId });
          });
          var sourceScenes = Array.isArray(raw.scenes) ? raw.scenes : [];
          sourceScenes.forEach(function(item) {
            if (!item || typeof item !== 'object') return;
            var sceneId = String(item.id || '').trim();
            if (!sceneId) return;
            var folderId = String(item.folderId || '').trim();
            if (!folderId || !folderMap[folderId]) {
              folderId = state.folders.length ? state.folders[0].id : '';
            }
            var hotspots = Array.isArray(item.hotspots) ? item.hotspots.map(function(hotspotItem, hotspotIdx) {
              return normalizeViewerHotspot(hotspotItem, hotspotIdx);
            }) : [];
            state.scenes.push({
              id: sceneId,
              name: String(item.name || sceneId),
              thumb: String(item.thumb || ''),
              folderId: folderId,
              hotspots: hotspots,
              view: normalizeViewerSceneView(item.view, state.viewGlobal)
            });
          });
          var sceneKeyMap = {};
          (state.scenes || []).forEach(function(sceneItem) {
            var key = String(sceneItem && sceneItem.id || '') + '|' + String(sceneItem && sceneItem.folderId || '');
            if (key) sceneKeyMap[key] = true;
          });
          state.musicTracks = normalizeViewerMusicTracks(raw.musicTracks).map(function(track) {
            track.targetScenes = (track.targetScenes || []).filter(function(ref) {
              var key = String(ref.id || '') + '|' + String(ref.folderId || '');
              return !!sceneKeyMap[key];
            });
            return track;
          });
          state.musicAutoplay = normalizeViewerMusicAutoplay(raw.musicAutoplay);
          state.subtitles = normalizeViewerSubtitles(raw.subtitles);
          state.subtitleDisplayMode = normalizeViewerSubtitleGlobalDisplayMode(raw.subtitleDisplayMode, state.subtitles);
          state.subtitleScrollSpeed = normalizeViewerSubtitleScrollSpeed(raw.subtitleScrollSpeed, state.subtitles);
          state.subtitleDuration = normalizeViewerSubtitleDuration(raw.subtitleDuration, state.subtitles);
          var initialSceneId = currentSceneId;
          var preferredScene = null;
          if (initialSceneId) {
            var sameIdScenes = (state.scenes || []).filter(function(scene) {
              return String(scene.id || '') === initialSceneId;
            });
            if (sameIdScenes.length) {
              preferredScene = sameIdScenes.find(function(scene) {
                return String(scene.folderId || '') === currentSceneFolderId;
              }) || null;
              if (!preferredScene) {
                var rawActiveFolderId = String(raw.activeFolderId || '').trim();
                preferredScene = sameIdScenes.find(function(scene) {
                  return String(scene.folderId || '') === rawActiveFolderId;
                }) || null;
              }
              if (!preferredScene) preferredScene = sameIdScenes[0];
            }
          }
          state.activeSceneId = preferredScene ? String(preferredScene.id || '') : initialSceneId;
          if (!(state.scenes || []).some(function(scene) { return String(scene.id || '') === state.activeSceneId; })) {
            state.activeSceneId = state.scenes.length ? String(state.scenes[0].id || '') : '';
          }
          var activeScene = preferredScene || (state.scenes || []).find(function(scene) {
            return String(scene.id || '') === state.activeSceneId;
          }) || null;
          var activeFolderId = activeScene ? String(activeScene.folderId || '') : String(raw.activeFolderId || '').trim();
          var activeFolder = (state.folders || []).find(function(folder) {
            return String(folder.id || '') === activeFolderId;
          }) || null;
          if (activeFolder) {
            if (activeFolder.parentId) {
              state.activeRootId = String(activeFolder.parentId || '');
              state.activeFolderId = String(activeFolder.id || '');
            } else {
              state.activeRootId = String(activeFolder.id || '');
              state.activeFolderId = '';
            }
          }
          if (!state.activeRootId) {
            var roots = getSceneSelectorRoots(state);
            state.activeRootId = roots.length ? roots[0].id : '';
          }
          if (!state.activeFolderId) {
            var children = getSceneSelectorChildren(state, state.activeRootId);
            var targetScene = (state.scenes || []).find(function(scene) {
              return String(scene.id || '') === state.activeSceneId;
            }) || null;
            if (targetScene) {
              var targetFolder = String(targetScene.folderId || '');
              if (children.some(function(item) { return item.id === targetFolder; })) {
                state.activeFolderId = targetFolder;
              }
            }
            if (!state.activeFolderId) {
              state.activeFolderId = children.length ? children[0].id : '';
            }
          }
          ensureSceneSelectorActiveScene(state);
          return state;
        }

        function sceneSelectorFolderHasScenes(state, folderId) {
          var id = String(folderId || '');
          if (!id) return false;
          return (state.scenes || []).some(function(scene) {
            return String(scene.folderId || '') === id;
          });
        }

        function sceneSelectorRootHasScenes(state, rootId) {
          var id = String(rootId || '');
          if (!id) return false;
          if (sceneSelectorFolderHasScenes(state, id)) return true;
          return (state.folders || []).some(function(folder) {
            return folder.parentId === id && sceneSelectorFolderHasScenes(state, folder.id);
          });
        }

        function getSceneSelectorRoots(state) {
          return (state.folders || []).filter(function(item) {
            return item.parentId == null && sceneSelectorRootHasScenes(state, item.id);
          });
        }

        function getSceneSelectorChildren(state, rootId) {
          return (state.folders || []).filter(function(item) {
            return item.parentId === rootId && sceneSelectorFolderHasScenes(state, item.id);
          });
        }

        function getSceneSelectorRootIdForFolder(state, folderId) {
          var targetId = String(folderId || '').trim();
          if (!targetId) return '';
          var folder = (state.folders || []).find(function(item) {
            return String(item.id || '') === targetId;
          }) || null;
          if (!folder) return '';
          return folder.parentId ? String(folder.parentId || '') : String(folder.id || '');
        }

        function getSceneSelectorActiveTargetFolderId(state) {
          return String(state.activeFolderId || state.activeRootId || '');
        }

        function getSceneSelectorScenesForActiveFolder(state) {
          var targetId = getSceneSelectorActiveTargetFolderId(state);
          if (!targetId) return (state.scenes || []).slice();
          return (state.scenes || []).filter(function(scene) {
            return String(scene.folderId || '') === targetId;
          });
        }

        function ensureSceneSelectorActiveScene(state) {
          var scenes = getSceneSelectorScenesForActiveFolder(state);
          var activeId = String(state.activeSceneId || '');
          if (scenes.some(function(scene) { return String(scene.id || '') === activeId; })) {
            return;
          }
          state.activeSceneId = scenes.length ? String(scenes[0].id || '') : '';
        }

        function selectFirstSceneForSceneSelector(state) {
          var scenes = getSceneSelectorScenesForActiveFolder(state);
          state.activeSceneId = scenes.length ? String(scenes[0].id || '') : '';
        }

        function escapeSceneSelectorHtml(str) {
          return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
        }

        function getSceneSelectorDisplayName(scene) {
          var raw = String((scene && scene.name) || (scene && scene.id) || '').trim();
          if (!raw) return '';
          var dotIndex = raw.lastIndexOf('.');
          return dotIndex > 0 ? raw.slice(0, dotIndex) : raw;
        }

        function getSceneSelectorState() {
          if (!getSceneSelectorState.value) {
            getSceneSelectorState.value = normalizeSceneSelectorState(sceneSelectorRawState);
          }
          return getSceneSelectorState.value;
        }

        function getCurrentSceneDataForView(state) {
          var sourceState = state && typeof state === 'object' ? state : getSceneSelectorState();
          var targetId = String(sourceState.activeSceneId || '').trim();
          var targetFolderId = String(sourceState.activeFolderId || sourceState.activeRootId || '').trim();
          if (!targetId) return null;
          var scenes = Array.isArray(sourceState.scenes) ? sourceState.scenes : [];
          return scenes.find(function(scene) {
            return String(scene && scene.id || '').trim() === targetId
              && (!targetFolderId || String(scene && scene.folderId || '').trim() === targetFolderId);
          }) || scenes.find(function(scene) {
            return String(scene && scene.id || '').trim() === targetId;
          }) || null;
        }

        function unwrapAngleToClosestCycle(value, reference) {
          var fullTurn = Math.PI * 2;
          var angle = Number(value) || 0;
          var ref = Number(reference) || 0;
          while (angle - ref > Math.PI) angle -= fullTurn;
          while (angle - ref < -Math.PI) angle += fullTurn;
          return angle;
        }

        function createContinuousAngleLimiter(min, max, key) {
          var fullTurn = Math.PI * 2;
          var center = (Number(min) + Number(max)) / 2;
          var lastValue = null;
          return function limitContinuousAngle(params) {
            var angle = Number(params && params[key]);
            if (!Number.isFinite(angle)) return params;
            var unwrappedValue = lastValue == null ? angle : unwrapAngleToClosestCycle(angle, lastValue);
            var cycleOffset = Math.round((unwrappedValue - center) / fullTurn) * fullTurn;
            var minBound = Number(min) + cycleOffset;
            var maxBound = Number(max) + cycleOffset;
            if (unwrappedValue < minBound) {
              unwrappedValue = minBound;
            } else if (unwrappedValue > maxBound) {
              unwrappedValue = maxBound;
            }
            params[key] = unwrappedValue;
            lastValue = unwrappedValue;
            return params;
          };
        }

        function buildCurrentViewLimiter(state, resolution) {
          var sourceState = state && typeof state === 'object' ? state : getSceneSelectorState();
          var effectiveConfig = getEffectiveViewerViewConfig(sourceState, arguments.length > 2 ? arguments[2] : null);
          var globalView = effectiveConfig.globalView;
          var sceneView = effectiveConfig.sceneView;
          var limiters = [];
          limiters.push(Marzipano.RectilinearView.limit.resolution(Math.max(1, Number(resolution) || cubeResolution) * 2));
          limiters.push(Marzipano.RectilinearView.limit.vfov(degToRad(globalView.minFov), degToRad(globalView.maxFov)));
          
          if (sceneView.yawMin > -360 || sceneView.yawMax < 360) {
             limiters.push(createContinuousAngleLimiter(degToRad(sceneView.yawMin), degToRad(sceneView.yawMax), 'yaw'));
          }
          if (sceneView.pitchMin > -180 || sceneView.pitchMax < 180) {
            limiters.push(createContinuousAngleLimiter(degToRad(sceneView.pitchMin), degToRad(sceneView.pitchMax), 'pitch'));
          }

          return Marzipano.util.compose.apply(null, limiters);
        }

        function applyCurrentSceneViewSettings(state, options) {
          if (!view) return;
          var sourceState = state && typeof state === 'object' ? state : getSceneSelectorState();
          var settings = options && typeof options === 'object' ? options : {};
          var effectiveConfig = getEffectiveViewerViewConfig(sourceState, settings);
          var globalView = effectiveConfig.globalView;
          var sceneView = effectiveConfig.sceneView;
          minFov = degToRad(globalView.minFov);
          defaultFov = degToRad(globalView.defaultFov);
          maxFov = degToRad(globalView.maxFov);
          if (typeof view.setLimiter === 'function') {
            view.setLimiter(buildCurrentViewLimiter(sourceState, cubeResolution, settings));
          }
          if (!settings.resetView) {
            if (typeof view.setParameters === 'function') {
              view.setParameters({ yaw: view.yaw(), pitch: view.pitch() });
            }
            if (typeof view.setFov === 'function') {
              view.setFov(Math.max(minFov, Math.min(maxFov, view.fov())));
            }
            return;
          }
          var targetFov = degToRad(sceneView.initialFov);
          if (settings.preferPersistedFov === true && Number.isFinite(persistedVfov)) {
            targetFov = Math.max(minFov, Math.min(maxFov, persistedVfov));
          }
          if (typeof view.setParameters === 'function') {
            view.setParameters({
              yaw: degToRad(sceneView.initialYaw),
              pitch: degToRad(sceneView.initialPitch)
            });
          }
          if (typeof view.setFov === 'function') {
            view.setFov(Math.max(minFov, Math.min(maxFov, targetFov)));
          }
          scheduleViewGuideUpdate();
        }

        function getCurrentEditorViewGuideOptions() {
          if (!isEditorPreview || !editorViewGuideVisible) return null;
          return {
            previewViewGlobal: editorViewGuideDraftGlobal,
            previewSceneView: editorViewGuideDraftSceneView
          };
        }

        function setEditorViewGuideVisible(visible) {
          if (!isEditorPreview) return;
          editorViewGuideVisible = !!visible;
          if (!editorViewGuideVisible) {
            editorViewGuideDraftGlobal = null;
            editorViewGuideDraftSceneView = null;
            viewGuideBaseWidthPx = null;
            viewGuideBaseHeightPx = null;
          }
          if (viewGuideEl) {
            viewGuideEl.classList.toggle('visible', editorViewGuideVisible);
            viewGuideEl.setAttribute('aria-hidden', editorViewGuideVisible ? 'false' : 'true');
          }
          scheduleViewGuideUpdate();
        }

        function postEditorViewGuideAction(actionType) {
          if (!isEditorPreview || !actionType || !window.parent || window.parent === window) return;
          try {
            window.parent.postMessage({ type: actionType }, '*');
          } catch (e) {}
        }

        function setViewGuideBadgeText(el, text, hidden) {
          if (!el) return;
          el.textContent = String(text || '');
          el.classList.toggle('hidden', !!hidden);
        }

        var viewGuideUpdateRaf = null;
        var viewGuideBaseWidthPx = null;
        var viewGuideBaseHeightPx = null;
        function scheduleViewGuideUpdate() {
          if (!isEditorPreview || !editorViewGuideVisible) return;
          if (viewGuideUpdateRaf !== null) return;
          viewGuideUpdateRaf = requestAnimationFrame(function() {
            viewGuideUpdateRaf = null;
            updateViewGuideOverlay();
          });
        }

        function updateViewGuideOverlay() {
          if (!viewGuideEl || !isEditorPreview || !editorViewGuideVisible) {
            if (viewGuideEl) {
              viewGuideEl.classList.remove('visible');
              viewGuideEl.setAttribute('aria-hidden', 'true');
            }
            return;
          }
          var state = getSceneSelectorState();
          var effectiveConfig = getEffectiveViewerViewConfig(state, getCurrentEditorViewGuideOptions());
          var globalView = effectiveConfig.globalView;
          var sceneView = effectiveConfig.sceneView;
          var currentYaw = radToDeg(view && typeof view.yaw === 'function' ? view.yaw() : degToRad(sceneView.initialYaw));
          var currentPitch = radToDeg(view && typeof view.pitch === 'function' ? view.pitch() : degToRad(sceneView.initialPitch));
          var currentFov = radToDeg(view && typeof view.fov === 'function' ? view.fov() : degToRad(sceneView.initialFov));
          if (viewGuideBaseWidthPx === null || viewGuideBaseHeightPx === null) {
            viewGuideBaseWidthPx = 700;
            viewGuideBaseHeightPx = 400;
          }
          if (viewGuideFrameEl) {
            var availableWidth = Math.max(0, window.innerWidth - 40);
            var availableHeight = Math.max(0, window.innerHeight - 40);
            viewGuideFrameEl.style.width = Math.min(availableWidth, viewGuideBaseWidthPx) + 'px';
            viewGuideFrameEl.style.height = Math.min(availableHeight, viewGuideBaseHeightPx) + 'px';
          }
          setViewGuideBadgeText(viewGuideCurrentBadgeEl, '当前 ' + Math.round(currentYaw) + '° / ' + Math.round(currentPitch) + '° / ' + Math.round(currentFov) + '°', true);
          setViewGuideBadgeText(viewGuideYawBadgeEl, '水平限制 ' + Math.round(sceneView.yawMin) + '° ~ ' + Math.round(sceneView.yawMax) + '°', true);
          setViewGuideBadgeText(viewGuidePitchBadgeEl, '垂直限制 ' + Math.round(sceneView.pitchMin) + '° ~ ' + Math.round(sceneView.pitchMax) + '°', true);
          setViewGuideBadgeText(viewGuideFovBadgeEl, 'FOV ' + Math.round(globalView.minFov) + '° / ' + Math.round(globalView.defaultFov) + '° / ' + Math.round(globalView.maxFov) + '°', true);
        }

        function applySceneHotspotsPatch(scenePatch) {
          if (!scenePatch || typeof scenePatch !== 'object') return;
          var sceneId = String(scenePatch.id || '').trim();
          var folderId = String(scenePatch.folderId || '').trim();
          if (!sceneId || !folderId) return;
          var state = getSceneSelectorState();
          if (!state || !Array.isArray(state.scenes)) return;
          var hotspots = Array.isArray(scenePatch.hotspots) ? scenePatch.hotspots.map(function(item, idx) {
            return normalizeViewerHotspot(item, idx);
          }) : [];
          
          var targetScene = null;
          for (var i = 0; i < state.scenes.length; i += 1) {
            var item = state.scenes[i];
            var id = String(item && item.id || '').trim();
            var fid = String(item && item.folderId || '').trim();
            if (id === sceneId && fid === folderId) {
              targetScene = item;
              break;
            }
          }
          if (!targetScene) {
            for (var j = 0; j < state.scenes.length; j += 1) {
              var sameIdItem = state.scenes[j];
              if (String(sameIdItem && sameIdItem.id || '').trim() === sceneId) {
                targetScene = sameIdItem;
                targetScene.folderId = folderId;
                break;
              }
            }
          }
          if (!targetScene) {
            targetScene = {
              id: sceneId,
              name: String(scenePatch.name || sceneId),
              thumb: String(scenePatch.thumb || ''),
              folderId: folderId,
              hotspots: []
            };
            state.scenes.push(targetScene);
          }
          
          targetScene.name = String(scenePatch.name || targetScene.name || sceneId);
          targetScene.thumb = String(scenePatch.thumb || targetScene.thumb || '');
          var previousShowNameMap = {};
          if (targetScene && Array.isArray(targetScene.hotspots)) {
            targetScene.hotspots.forEach(function(item) {
              if (!item || typeof item !== 'object') return;
              var hotspotId = String(item.id || '').trim();
              if (!hotspotId) return;
              previousShowNameMap[hotspotId] = item.showName !== false;
            });
          }
          pendingHotspotLabelToggleStates = {};
          hotspots.forEach(function(item) {
            if (!item || typeof item !== 'object') return;
            var hotspotId = String(item.id || '').trim();
            if (!hotspotId || !Object.prototype.hasOwnProperty.call(previousShowNameMap, hotspotId)) return;
            var previousVisible = previousShowNameMap[hotspotId] !== false;
            var nextVisible = item.showName !== false;
            if (previousVisible !== nextVisible) {
              pendingHotspotLabelToggleStates[hotspotId] = nextVisible ? 'show' : 'hide';
            }
          });
          
          // 更新热点数据并强制重绘
          targetScene.hotspots = hotspots.slice();
          
          // 如果当前正好在这个场景，立即重绘热点
          var currentScene = getCurrentSceneDataForHotspots(state);
          if (!sceneHotspotsDeferredUntilSwitch && currentScene && String(currentScene.id || '') === sceneId && String(currentScene.folderId || '') === folderId) {
            renderSceneHotspots();
          }
        }

        function closeHotspotInfoModal() {
          if (!hotspotInfoModalEl) return;
          hotspotInfoModalEl.classList.remove('visible');
          hotspotInfoModalEl.setAttribute('aria-hidden', 'true');
          if (hotspotInfoModalCloseTimer) clearTimeout(hotspotInfoModalCloseTimer);
          hotspotInfoModalCloseTimer = setTimeout(function() {
            hotspotInfoModalEl.classList.remove('active');
            hotspotInfoModalCloseTimer = null;
          }, modalTransitionMs);
        }

        function closeHotspotVideoModal() {
          if (!hotspotVideoModalEl) return;
          applyHotspotVideoModalMaximized(false);
          hotspotVideoModalEl.classList.remove('visible');
          hotspotVideoModalEl.setAttribute('aria-hidden', 'true');
          if (hotspotVideoModalCloseTimer) clearTimeout(hotspotVideoModalCloseTimer);
          hotspotVideoModalCloseTimer = setTimeout(function() {
            hotspotVideoModalEl.classList.remove('active');
            if (hotspotVideoPlayerEl) {
              try {
                hotspotVideoPlayerEl.pause();
                hotspotVideoPlayerEl.removeAttribute('src');
                hotspotVideoPlayerEl.load();
              } catch (e) {}
            }
            if (hotspotVideoPanelEl) {
              hotspotVideoPanelEl.style.width = '';
              hotspotVideoPanelEl.style.height = '';
            }
            hotspotVideoModalCloseTimer = null;
          }, modalTransitionMs);
        }

        function closeHotspotImageModal() {
          if (!hotspotImageModalEl) return;
          applyHotspotImageModalMaximized(false);
          hotspotImageModalEl.classList.remove('visible');
          hotspotImageModalEl.setAttribute('aria-hidden', 'true');
          if (hotspotImageModalCloseTimer) clearTimeout(hotspotImageModalCloseTimer);
          hotspotImageModalCloseTimer = setTimeout(function() {
            hotspotImageModalEl.classList.remove('active');
            if (hotspotImageViewerEl) {
              hotspotImageViewerEl.removeAttribute('src');
            }
            if (hotspotImagePanelEl) {
              hotspotImagePanelEl.style.width = '';
              hotspotImagePanelEl.style.height = '';
            }
            hotspotImageModalCloseTimer = null;
          }, modalTransitionMs);
        }

        function getHotspotVideoAspectRatio() {
          if (!hotspotVideoPlayerEl) return 16 / 9;
          var videoWidth = Number(hotspotVideoPlayerEl.videoWidth || 0);
          var videoHeight = Number(hotspotVideoPlayerEl.videoHeight || 0);
          if (videoWidth > 0 && videoHeight > 0) {
            return videoWidth / videoHeight;
          }
          return 16 / 9;
        }

        function getHotspotImageAspectRatio() {
          if (!hotspotImageViewerEl) return 16 / 9;
          var imageWidth = Number(hotspotImageViewerEl.naturalWidth || 0);
          var imageHeight = Number(hotspotImageViewerEl.naturalHeight || 0);
          if (imageWidth > 0 && imageHeight > 0) {
            return imageWidth / imageHeight;
          }
          return 16 / 9;
        }

        function updateHotspotVideoModalPanelSize() {
          if (!hotspotVideoModalEl || !hotspotVideoPanelEl) return;
          if (!hotspotVideoModalEl.classList.contains('active')) return;
          if (hotspotVideoModalMaximized) {
            hotspotVideoPanelEl.style.width = '';
            hotspotVideoPanelEl.style.height = '';
            return;
          }
          var viewportWidth = Math.max(Number(window.innerWidth || 0), 320);
          var viewportHeight = Math.max(Number(window.innerHeight || 0), 280);
          var maxPanelWidth = Math.max(320, Math.floor(viewportWidth * 0.96));
          var maxPanelHeight = Math.max(260, Math.floor(viewportHeight * 0.92));
          var headerHeight = 56;
          var maxVideoWidth = maxPanelWidth;
          var maxVideoHeight = Math.max(120, maxPanelHeight - headerHeight);
          var aspectRatio = getHotspotVideoAspectRatio();
          var videoWidth = Math.min(maxVideoWidth, Math.floor(maxVideoHeight * aspectRatio));
          var videoHeight = Math.floor(videoWidth / aspectRatio);
          hotspotVideoPanelEl.style.width = String(Math.max(320, videoWidth)) + 'px';
          hotspotVideoPanelEl.style.height = String(Math.min(maxPanelHeight, headerHeight + videoHeight)) + 'px';
        }

        function updateHotspotImageModalPanelSize() {
          if (!hotspotImageModalEl || !hotspotImagePanelEl) return;
          if (!hotspotImageModalEl.classList.contains('active')) return;
          if (hotspotImageModalMaximized) {
            hotspotImagePanelEl.style.width = '';
            hotspotImagePanelEl.style.height = '';
            return;
          }
          var viewportWidth = Math.max(Number(window.innerWidth || 0), 320);
          var viewportHeight = Math.max(Number(window.innerHeight || 0), 280);
          var maxPanelWidth = Math.max(320, Math.floor(viewportWidth * 0.96));
          var maxPanelHeight = Math.max(260, Math.floor(viewportHeight * 0.92));
          var headerHeight = 56;
          var maxImageWidth = maxPanelWidth;
          var maxImageHeight = Math.max(120, maxPanelHeight - headerHeight);
          var aspectRatio = getHotspotImageAspectRatio();
          var imageWidth = Math.min(maxImageWidth, Math.floor(maxImageHeight * aspectRatio));
          var imageHeight = Math.floor(imageWidth / aspectRatio);
          hotspotImagePanelEl.style.width = String(Math.max(320, imageWidth)) + 'px';
          hotspotImagePanelEl.style.height = String(Math.min(maxPanelHeight, headerHeight + imageHeight)) + 'px';
        }

        function applyHotspotVideoModalMaximized(maximized) {
          hotspotVideoModalMaximized = !!maximized;
          if (hotspotVideoModalEl) {
            hotspotVideoModalEl.classList.toggle('maximized', hotspotVideoModalMaximized);
          }
          if (hotspotVideoMaximizeEl && hotspotVideoMaximizeIconEl) {
            hotspotVideoMaximizeIconEl.classList.remove('fa-expand', 'fa-compress');
            hotspotVideoMaximizeIconEl.classList.add(hotspotVideoModalMaximized ? 'fa-compress' : 'fa-expand');
            hotspotVideoMaximizeEl.setAttribute('aria-label', hotspotVideoModalMaximized ? t('exit_maximize') : t('maximize'));
            hotspotVideoMaximizeEl.setAttribute('title', hotspotVideoModalMaximized ? t('exit_maximize') : t('maximize_window'));
          }
          updateHotspotVideoModalPanelSize();
        }

        function toggleHotspotVideoModalMaximized() {
          applyHotspotVideoModalMaximized(!hotspotVideoModalMaximized);
        }

        function applyHotspotImageModalMaximized(maximized) {
          hotspotImageModalMaximized = !!maximized;
          if (hotspotImageModalEl) {
            hotspotImageModalEl.classList.toggle('maximized', hotspotImageModalMaximized);
          }
          if (hotspotImageMaximizeEl && hotspotImageMaximizeIconEl) {
            hotspotImageMaximizeIconEl.classList.remove('fa-expand', 'fa-compress');
            hotspotImageMaximizeIconEl.classList.add(hotspotImageModalMaximized ? 'fa-compress' : 'fa-expand');
            hotspotImageMaximizeEl.setAttribute('aria-label', hotspotImageModalMaximized ? t('exit_maximize') : t('maximize'));
            hotspotImageMaximizeEl.setAttribute('title', hotspotImageModalMaximized ? t('exit_maximize') : t('maximize_window'));
          }
          updateHotspotImageModalPanelSize();
        }

        function toggleHotspotImageModalMaximized() {
          applyHotspotImageModalMaximized(!hotspotImageModalMaximized);
        }

        function isDefaultModalTitleText(text, key) {
          var current = String(text || '').trim();
          if (!current) return true;
          var zh = String((i18nSets['zh-CN'] && i18nSets['zh-CN'][key]) || '').trim();
          var en = String((i18nSets['en-US'] && i18nSets['en-US'][key]) || '').trim();
          return current === zh || current === en;
        }

        function applyUiLanguageToStaticTexts() {
          if (logoPlaceholderEl) logoPlaceholderEl.textContent = t('logo_display_area');
          if (sceneSelectorToggleEl) sceneSelectorToggleEl.setAttribute('title', t('scene_selector'));
          var fullscreenEl = document.getElementById('btn-fullscreen');
          if (fullscreenEl) fullscreenEl.setAttribute('title', t('fullscreen'));
          updateBackgroundMusicButtonState();
          var gyroEl = document.getElementById('btn-gyro');
          if (gyroEl && gyroEl.getAttribute('title') !== t('gyro_not_supported')) {
            gyroEl.setAttribute('title', t('gyroscope'));
          }
          var autorotateEl = document.getElementById('btn-autorotate');
          if (autorotateEl) autorotateEl.setAttribute('title', t('autorotate'));
          var zoomInEl = document.getElementById('btn-zoom-in');
          if (zoomInEl) zoomInEl.setAttribute('title', t('zoom_in'));
          var zoomOutEl = document.getElementById('btn-zoom-out');
          if (zoomOutEl) zoomOutEl.setAttribute('title', t('zoom_out'));
          if (logoModalCloseEl) logoModalCloseEl.setAttribute('aria-label', t('close'));
          if (hotspotInfoCloseEl) hotspotInfoCloseEl.setAttribute('aria-label', t('close'));
          if (hotspotVideoCloseEl) {
            hotspotVideoCloseEl.setAttribute('aria-label', t('close'));
            hotspotVideoCloseEl.setAttribute('title', t('close'));
          }
          if (hotspotImageCloseEl) {
            hotspotImageCloseEl.setAttribute('aria-label', t('close'));
            hotspotImageCloseEl.setAttribute('title', t('close'));
          }
          if (linkConfirmCloseEl) linkConfirmCloseEl.setAttribute('aria-label', t('close'));
          if (linkConfirmCancelEl) linkConfirmCancelEl.textContent = t('cancel');
          if (linkConfirmContinueEl) linkConfirmContinueEl.textContent = t('continue_action');
          if (logoModalTitleEl && isDefaultModalTitleText(logoModalTitleEl.textContent, 'open_link')) {
            logoModalTitleEl.textContent = t('open_link');
          }
          if (hotspotInfoTitleEl && isDefaultModalTitleText(hotspotInfoTitleEl.textContent, 'info_title')) {
            hotspotInfoTitleEl.textContent = t('info_title');
          }
          if (hotspotVideoTitleEl && isDefaultModalTitleText(hotspotVideoTitleEl.textContent, 'video_title')) {
            hotspotVideoTitleEl.textContent = t('video_title');
          }
          if (hotspotImageTitleEl && isDefaultModalTitleText(hotspotImageTitleEl.textContent, 'image_title')) {
            hotspotImageTitleEl.textContent = t('image_title');
          }
          if (linkConfirmTitleEl && isDefaultModalTitleText(linkConfirmTitleEl.textContent, 'link_confirm_title')) {
            linkConfirmTitleEl.textContent = t('link_confirm_title');
          }
          applyLogoModalMaximized(logoModalMaximized, false);
          applyHotspotVideoModalMaximized(hotspotVideoModalMaximized);
          applyHotspotImageModalMaximized(hotspotImageModalMaximized);
        }

        function applyUiLanguage(nextLang) {
          currentUiLang = normalizeUiLang(nextLang);
          i18n = i18nSets[currentUiLang] || i18nSets['zh-CN'];
          applyUiLanguageToStaticTexts();
          renderSceneSelectorAll();
          if (debugMode) {
            scheduleHudUpdate();
            updateStats();
          }
        }

        function destroySceneHotspotEntry(entry) {
          if (!entry || entry.destroyed) return;
          entry.destroyed = true;
          if (entry.destroyTimer) {
            clearTimeout(entry.destroyTimer);
            entry.destroyTimer = null;
          }
          var hotspotContainer = entry.container || null;
          var handle = entry.handle || entry;
          if (hotspotContainer && typeof hotspotContainer.destroyHotspot === 'function') {
            try { hotspotContainer.destroyHotspot(handle); } catch (e) {}
          } else if (handle && typeof handle.destroy === 'function') {
            try { handle.destroy(); } catch (e) {}
          }
        }

        function clearSceneHotspots() {
          sceneHotspotHandles.forEach(function(entry) {
            var wrapper = entry && entry.wrapper ? entry.wrapper : null;
            if (wrapper) {
              wrapper.classList.remove('is-visible');
              wrapper.classList.add('is-exiting');
            }
            entry.destroyTimer = setTimeout(function() {
              destroySceneHotspotEntry(entry);
            }, hotspotFadeDurationMs);
          });
          sceneHotspotHandles = [];
          sceneHotspotElements = {};
          sceneHotspotLabelElements = {};
          lastAppliedHotspotRollDeg = null;
          if (panoEl && panoEl.style) {
            panoEl.style.setProperty('--viewer-hotspot-roll', '0deg');
          }
        }

        function previewHotspotShowNameState(payload) {
          if (!payload || typeof payload !== 'object') return;
          var hotspotId = String(payload.hotspotId || '').trim();
          if (!hotspotId) return;
          var state = getSceneSelectorState();
          var currentScene = getCurrentSceneDataForHotspots(state);
          if (!currentScene) return;
          var sceneId = String(payload.sceneId || '').trim();
          var folderId = String(payload.folderId || '').trim();
          if (sceneId && sceneId !== String(currentScene.id || '').trim()) return;
          if (folderId && folderId !== String(currentScene.folderId || '').trim()) return;
          var showName = payload.showName !== false;
          var hotspot = (Array.isArray(currentScene.hotspots) ? currentScene.hotspots : []).find(function(item) {
            return String(item && item.id || '').trim() === hotspotId;
          }) || null;
          if (hotspot) hotspot.showName = showName;
          var label = sceneHotspotLabelElements[hotspotId];
          if (!label) return;
          label.classList.remove('is-hover-only', 'is-toggle-show', 'is-toggle-hide');
          void label.offsetWidth;
          if (showName) {
            label.classList.add('is-toggle-show');
            label.addEventListener('animationend', function onShowEnd() {
              label.classList.remove('is-toggle-show');
              label.removeEventListener('animationend', onShowEnd);
            });
          } else {
            label.classList.add('is-toggle-hide');
            label.addEventListener('animationend', function onHideEnd() {
              label.classList.remove('is-toggle-hide');
              label.classList.add('is-hover-only');
              label.removeEventListener('animationend', onHideEnd);
            });
          }
        }

        function getViewerRollDeg() {
          if (!view || typeof view.roll !== 'function') return 0;
          var rollRad = Number(view.roll());
          if (!Number.isFinite(rollRad)) return 0;
          return rollRad * 180 / Math.PI;
        }

        function applyHotspotWorldUpRotation(force) {
          if (!gyroEnabled && !force) return;
          if (!Object.keys(sceneHotspotElements).length) return;
          var rollDeg = getViewerRollDeg();
          if (!force && lastAppliedHotspotRollDeg != null && Math.abs(rollDeg - lastAppliedHotspotRollDeg) < 0.1) {
            return;
          }
          lastAppliedHotspotRollDeg = rollDeg;
          var rotate = Number((-rollDeg).toFixed(3));
          if (panoEl && panoEl.style) {
            panoEl.style.setProperty('--viewer-hotspot-roll', rotate + 'deg');
          }
        }

        function scheduleHotspotWorldUpRotation() {
          if (!gyroEnabled) return;
          if (hotspotRollUpdateRaf != null) return;
          hotspotRollUpdateRaf = requestAnimationFrame(function() {
            hotspotRollUpdateRaf = null;
            applyHotspotWorldUpRotation(false);
          });
        }

        function setActiveEditorHotspot(hotspotId) {
          activeEditorHotspotId = String(hotspotId || '').trim();
          Object.keys(sceneHotspotElements).forEach(function(id) {
            var el = sceneHotspotElements[id];
            if (!el) return;
            el.classList.toggle('is-active', !!activeEditorHotspotId && id === activeEditorHotspotId);
          });
        }

        function getCurrentSceneDataForHotspots(state) {
          if (!state || !Array.isArray(state.scenes)) return null;
          var sceneId = String(state.activeSceneId || '').trim();
          if (!sceneId) return null;
          var preferredFolderId = String(state.activeFolderId || state.activeRootId || '').trim();
          var sameIdScenes = state.scenes.filter(function(sceneItem) {
            return String(sceneItem && sceneItem.id || '') === sceneId;
          });
          if (!sameIdScenes.length) return null;
          if (preferredFolderId) {
            var exact = sameIdScenes.find(function(sceneItem) {
              return String(sceneItem && sceneItem.folderId || '') === preferredFolderId;
            }) || null;
            if (exact) return exact;
          }
          return sameIdScenes[0];
        }

        function openInfoHotspotModal(hotspot) {
          if (!hotspotInfoModalEl || !hotspotInfoBodyEl) return;
          if (hotspotInfoModalCloseTimer) {
            clearTimeout(hotspotInfoModalCloseTimer);
            hotspotInfoModalCloseTimer = null;
          }
          var title = String((hotspot && hotspot.infoTitle) || (hotspot && hotspot.name) || t('info_title')).trim() || t('info_title');
          if (hotspotInfoTitleEl) hotspotInfoTitleEl.textContent = title;
          hotspotInfoBodyEl.textContent = String((hotspot && hotspot.infoContent) || '').trim() || t('no_content');
          hotspotInfoModalEl.classList.add('active');
          hotspotInfoModalEl.setAttribute('aria-hidden', 'false');
          void hotspotInfoModalEl.offsetWidth;
          hotspotInfoModalEl.classList.add('visible');
        }

        function openVideoHotspotModal(hotspot) {
          var videoUrl = resolveHotspotVideoUrl(hotspot);
          if (!hotspotVideoModalEl || !hotspotVideoPlayerEl || !videoUrl) return;
          if (hotspotVideoModalCloseTimer) {
            clearTimeout(hotspotVideoModalCloseTimer);
            hotspotVideoModalCloseTimer = null;
          }
          if (hotspotVideoTitleEl) hotspotVideoTitleEl.textContent = String((hotspot && hotspot.name) || t('video_title')).trim() || t('video_title');
          applyHotspotVideoModalMaximized(false);
          hotspotVideoPanelEl.style.width = '';
          hotspotVideoPanelEl.style.height = '';
          hotspotVideoPlayerEl.setAttribute('src', videoUrl);
          hotspotVideoModalEl.classList.add('active');
          hotspotVideoModalEl.setAttribute('aria-hidden', 'false');
          void hotspotVideoModalEl.offsetWidth;
          hotspotVideoModalEl.classList.add('visible');
          updateHotspotVideoModalPanelSize();
          try {
            hotspotVideoPlayerEl.load();
            hotspotVideoPlayerEl.play().catch(function() {});
          } catch (e) {}
        }

        function openImageHotspotModal(hotspot) {
          var imageUrl = resolveHotspotImageUrl(hotspot);
          if (!hotspotImageModalEl || !hotspotImageViewerEl || !imageUrl) return;
          if (hotspotImageModalCloseTimer) {
            clearTimeout(hotspotImageModalCloseTimer);
            hotspotImageModalCloseTimer = null;
          }
          if (hotspotImageTitleEl) {
            hotspotImageTitleEl.textContent = String((hotspot && hotspot.name) || (hotspot && hotspot.imageLibraryName) || t('image_title')).trim() || t('image_title');
          }
          applyHotspotImageModalMaximized(false);
          hotspotImagePanelEl.style.width = '';
          hotspotImagePanelEl.style.height = '';
          hotspotImageViewerEl.setAttribute('src', imageUrl);
          hotspotImageModalEl.classList.add('active');
          hotspotImageModalEl.setAttribute('aria-hidden', 'false');
          void hotspotImageModalEl.offsetWidth;
          hotspotImageModalEl.classList.add('visible');
          updateHotspotImageModalPanelSize();
        }

        function buildOpenLinkConfirmMessage(url, target, displayText, isArticle) {
          var safeUrl = String(url || '').trim();
          if (!safeUrl) return '';
          var safeDisplayText = String(displayText || '').trim();
          var sameWindowKey = isArticle ? 'article_confirm_open_same_window_prefix' : 'confirm_open_same_window_prefix';
          var newWindowKey = isArticle ? 'article_confirm_open_new_window_prefix' : 'confirm_open_new_window_prefix';
          var prefix = target === '_self' ? t(sameWindowKey) : t(newWindowKey);
          if (safeDisplayText) {
            return prefix + ' ' + safeDisplayText + ' ' + t('confirm_continue_question');
          }
          return prefix + ' ' + safeUrl + ' ' + t('confirm_continue_question');
        }

        function closeLinkConfirmModal() {
          if (!linkConfirmModalEl) return;
          linkConfirmModalEl.classList.remove('visible');
          linkConfirmModalEl.setAttribute('aria-hidden', 'true');
          if (linkConfirmModalCloseTimer) clearTimeout(linkConfirmModalCloseTimer);
          linkConfirmModalCloseTimer = setTimeout(function() {
            linkConfirmModalEl.classList.remove('active');
            pendingLinkConfirmAction = null;
            linkConfirmModalCloseTimer = null;
          }, modalTransitionMs);
        }

        function openLinkConfirmModal(url, target, onContinue, displayText, isArticle) {
          if (!linkConfirmModalEl) return;
          if (linkConfirmModalCloseTimer) {
            clearTimeout(linkConfirmModalCloseTimer);
            linkConfirmModalCloseTimer = null;
          }
          pendingLinkConfirmAction = typeof onContinue === 'function' ? onContinue : null;
          if (linkConfirmTitleEl) linkConfirmTitleEl.textContent = isArticle ? t('article_confirm_title') : t('link_confirm_title');
          if (linkConfirmMessageEl) linkConfirmMessageEl.textContent = buildOpenLinkConfirmMessage(url, target, displayText, isArticle);
          linkConfirmModalEl.classList.add('active');
          linkConfirmModalEl.setAttribute('aria-hidden', 'false');
          void linkConfirmModalEl.offsetWidth;
          linkConfirmModalEl.classList.add('visible');
        }

        function requestOpenExternalLink(url, target, displayText, isArticle) {
          var href = String(url || '').trim();
          var linkTarget = String(target || '_blank').trim();
          if (!href || (linkTarget !== '_self' && linkTarget !== '_blank')) return;
          openLinkConfirmModal(href, linkTarget, function() {
            if (linkTarget === '_self') {
              window.location.href = href;
              return;
            }
            window.open(href, '_blank', 'noopener,noreferrer');
          }, displayText, isArticle === true);
        }

        function handleHotspotAction(hotspot, state) {
          if (!hotspot) return;
          if (hotspot.type === 'link') {
            var url = String(hotspot.linkUrl || '').trim();
            if (!url) return;
            var target = String(hotspot.linkTarget || '_blank').trim();
            if (target === 'modal') {
              openLogoLinkModal(url);
              return;
            }
            requestOpenExternalLink(url, target);
            return;
          }
          if (hotspot.type === 'article') {
            var articleUrl = buildHotspotArticleUrl(hotspot);
            if (!articleUrl) return;
            var articleTarget = String(hotspot.articleTarget || '_blank').trim();
            var articleTitle = String(hotspot.articleTitle || hotspot.name || '').trim();
            if (articleTarget === 'modal') {
              openLogoLinkModal(articleUrl, articleTitle);
              return;
            }
            requestOpenExternalLink(articleUrl, articleTarget, articleTitle, true);
            return;
          }
          if (hotspot.type === 'scene') {
            var targetSceneId = String(hotspot.targetSceneId || '').trim();
            var targetSceneFolderId = String(hotspot.targetSceneFolderId || '').trim();
            if (!targetSceneId) return;
            var targetScene = null;
            if (targetSceneFolderId) {
              targetScene = (state.scenes || []).find(function(sceneItem) {
                return String(sceneItem && sceneItem.id || '') === targetSceneId
                  && String(sceneItem && sceneItem.folderId || '') === targetSceneFolderId;
              }) || null;
            }
            if (!targetScene) {
              targetScene = (state.scenes || []).find(function(sceneItem) {
                return String(sceneItem && sceneItem.id || '') === targetSceneId;
              }) || null;
            }
            var targetFolderId = targetScene ? String(targetScene.folderId || '') : '';
            navigateToSceneSelectorScene(targetSceneId, targetFolderId);
            return;
          }
          if (hotspot.type === 'image') {
            openImageHotspotModal(hotspot);
            return;
          }
          if (hotspot.type === 'video') {
            openVideoHotspotModal(hotspot);
            return;
          }
          openInfoHotspotModal(hotspot);
        }

        function getHotspotCoordinatesFromClientPoint(clientX, clientY) {
          if (!view || typeof view.screenToCoordinates !== 'function' || !panoEl) return null;
          var rect = panoEl.getBoundingClientRect();
          var coords = {
            x: clientX - rect.left,
            y: clientY - rect.top
          };
          try {
            return view.screenToCoordinates(coords);
          } catch (e) {
            return null;
          }
        }

        function postEditorHotspotDrag(type, hotspot, position) {
          if (!isEditorPreview || !window.parent || window.parent === window || !hotspot || !position) return;
          var state = getSceneSelectorState();
          var currentScene = getCurrentSceneDataForHotspots(state);
          if (!currentScene) return;
          try {
            window.parent.postMessage({
              type: type,
              hotspotId: String(hotspot.id || ''),
              sceneId: String(currentScene.id || ''),
              folderId: String(currentScene.folderId || ''),
              yaw: Number(position.yaw),
              pitch: Number(position.pitch)
            }, '*');
          } catch (e) {}
        }

        function postEditorHotspotFocus(hotspot) {
          if (!isEditorPreview || !window.parent || window.parent === window || !hotspot) return;
          var state = getSceneSelectorState();
          var currentScene = getCurrentSceneDataForHotspots(state);
          if (!currentScene) return;
          try {
            window.parent.postMessage({
              type: 'panorama_hotspot_focus',
              hotspotId: String(hotspot.id || ''),
              sceneId: String(currentScene.id || ''),
              folderId: String(currentScene.folderId || '')
            }, '*');
          } catch (e) {}
        }

        function postEditorHotspotContextMenu(hotspot, evt) {
          if (!isEditorPreview || !window.parent || window.parent === window || !hotspot || !evt) return;
          var state = getSceneSelectorState();
          var currentScene = getCurrentSceneDataForHotspots(state);
          if (!currentScene) return;
          try {
            window.parent.postMessage({
              type: 'panorama_hotspot_contextmenu',
              hotspotId: String(hotspot.id || ''),
              sceneId: String(currentScene.id || ''),
              folderId: String(currentScene.folderId || ''),
              clientX: Number(evt.clientX || 0),
              clientY: Number(evt.clientY || 0)
            }, '*');
          } catch (e) {}
        }

        function postEditorCloseAllMenus() {
          if (!isEditorPreview || !window.parent || window.parent === window) return;
          try {
            window.parent.postMessage({
              type: 'panorama_close_editor_menus'
            }, '*');
          } catch (e) {}
        }

        function normalizeRad(value) {
          var twoPi = Math.PI * 2;
          var rad = Number(value) || 0;
          while (rad > Math.PI) rad -= twoPi;
          while (rad < -Math.PI) rad += twoPi;
          return rad;
        }

        function centerViewToHotspot(hotspot) {
          if (!hotspot || !view) return;
          var targetYaw = Number(hotspot.yaw);
          var targetPitch = Number(hotspot.pitch);
          if (!Number.isFinite(targetYaw) || !Number.isFinite(targetPitch)) return;
          var currentYaw = typeof view.yaw === 'function' ? Number(view.yaw()) : targetYaw;
          var currentPitch = typeof view.pitch === 'function' ? Number(view.pitch()) : targetPitch;
          var deltaYaw = normalizeRad(targetYaw - currentYaw);
          var deltaPitch = targetPitch - currentPitch;
          var distance = Math.abs(deltaYaw) + Math.abs(deltaPitch);
          if (distance < 0.0008) {
            if (typeof view.setParameters === 'function') {
              view.setParameters({ yaw: targetYaw, pitch: targetPitch });
            } else {
              if (typeof view.setYaw === 'function') view.setYaw(targetYaw);
              if (typeof view.setPitch === 'function') view.setPitch(targetPitch);
            }
            return;
          }
          if (hotspotFocusAnimationFrame) {
            cancelAnimationFrame(hotspotFocusAnimationFrame);
            hotspotFocusAnimationFrame = null;
          }
          if (typeof view.setParameters === 'function') {
            view.setParameters({ yaw: currentYaw, pitch: currentPitch });
          } else {
            if (typeof view.setYaw === 'function') view.setYaw(currentYaw);
            if (typeof view.setPitch === 'function') view.setPitch(currentPitch);
          }
          var startTs = null;
          var duration = 360;
          function easeInOutCubic(t) {
            return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
          }
          function step(now) {
            if (startTs == null) {
              startTs = now;
            }
            var t = Math.min(1, (now - startTs) / duration);
            var ease = easeInOutCubic(t);
            var nextYaw = currentYaw + deltaYaw * ease;
            var nextPitch = currentPitch + deltaPitch * ease;
            if (typeof view.setParameters === 'function') {
              view.setParameters({ yaw: nextYaw, pitch: nextPitch });
            } else {
              if (typeof view.setYaw === 'function') view.setYaw(nextYaw);
              if (typeof view.setPitch === 'function') view.setPitch(nextPitch);
            }
            if (t < 1) {
              hotspotFocusAnimationFrame = requestAnimationFrame(step);
            } else {
              hotspotFocusAnimationFrame = null;
            }
          }
          hotspotFocusAnimationFrame = requestAnimationFrame(step);
        }

        function handleEditorPreviewHotspotClick(hotspot) {
          if (!hotspot) return;
          setActiveEditorHotspot(hotspot.id);
          centerViewToHotspot(hotspot);
          postEditorHotspotFocus(hotspot);
        }

        function focusHotspotFromEditorMessage(payload) {
          if (!payload || typeof payload !== 'object') return;
          var hotspotId = String(payload.hotspotId || '').trim();
          if (!hotspotId) return;
          var shouldAnimatePop = !!payload.animatePop;
          var state = getSceneSelectorState();
          var currentScene = getCurrentSceneDataForHotspots(state);
          if (!currentScene) return;
          var sceneId = String(payload.sceneId || '').trim();
          var folderId = String(payload.folderId || '').trim();
          if (sceneId && sceneId !== String(currentScene.id || '')) return;
          if (folderId && folderId !== String(currentScene.folderId || '')) return;
          var hotspot = (Array.isArray(currentScene.hotspots) ? currentScene.hotspots : []).find(function(item) {
            return String(item && item.id || '') === hotspotId;
          }) || null;
          if (!hotspot) return;
          setActiveEditorHotspot(hotspotId);
          centerViewToHotspot(hotspot);
          if (shouldAnimatePop) {
            var el = sceneHotspotElements[hotspotId];
            if (el) {
              if (el.__focusPopTimer) {
                clearTimeout(el.__focusPopTimer);
                el.__focusPopTimer = null;
              }
              el.classList.remove('release-pop');
              // Force reflow to restart animation class reliably.
              void el.offsetWidth;
              el.classList.add('release-pop');
              el.__focusPopTimer = setTimeout(function() {
                el.classList.remove('release-pop');
                el.__focusPopTimer = null;
              }, 240);
            }
          }
        }

        function renderSceneHotspots() {
          clearSceneHotspots();
          if (isEditorPreview && !editorHotspotVisibilityReady) return;
          var state = getSceneSelectorState();
          var currentScene = getCurrentSceneDataForHotspots(state);
          var hotspots = currentScene && Array.isArray(currentScene.hotspots) ? currentScene.hotspots : [];
          if (!hotspots.length || !scene || typeof scene.hotspotContainer !== 'function') return;
          var hotspotContainer = scene.hotspotContainer();
          hotspots.forEach(function(hotspot) {
            if (!hotspot || typeof hotspot !== 'object') return;
            var wrapper = document.createElement('div');
            wrapper.className = 'viewer-hotspot-shell';
            wrapper.style.position = 'absolute';
            wrapper.style.pointerEvents = 'none';
            wrapper.style.zIndex = '10'; // 确保在最上层
            
            var el = document.createElement('button');
            el.type = 'button';
            el.className = 'viewer-hotspot';
            el.style.position = 'relative';
            el.style.transform = 'translate3d(-50%, -50%, 0) rotate(var(--viewer-hotspot-roll, 0deg))';
            el.style.pointerEvents = 'auto';
            
            var dot = document.createElement('span');
            dot.className = 'viewer-hotspot-dot';
            var hotspotIcon = getViewerResolvedHotspotIconDescriptor(hotspot);
            dot.innerHTML = '<i class="' + getViewerHotspotIconStyleClass(hotspotIcon.iconStyle) + ' ' + hotspotIcon.iconClass + '"></i>';
            el.appendChild(dot);
            
            var label = document.createElement('span');
            label.className = 'viewer-hotspot-label';
            var hotspotId = String(hotspot.id || '').trim();
            var labelToggleState = hotspotId ? String(pendingHotspotLabelToggleStates[hotspotId] || '') : '';
            if (labelToggleState === 'show') {
              label.classList.add('is-toggle-show');
            } else if (labelToggleState === 'hide') {
              label.classList.add('is-toggle-hide');
            } else if (hotspot.showName === false) {
              label.classList.add('is-hover-only');
            }
            label.textContent = String(hotspot.name || t('hotspot'));
            el.appendChild(label);
            
            var dragState = {
              active: false,
              moved: false,
              pointerId: null,
              anchorOffsetX: 0,
              anchorOffsetY: 0
            };
            var handleRef = null;
            var releasePopTimer = null;

            function clearReleasePopState() {
              if (releasePopTimer) {
                clearTimeout(releasePopTimer);
                releasePopTimer = null;
              }
              el.classList.remove('release-pop');
            }

            function playReleasePop() {
              clearReleasePopState();
              el.classList.add('release-pop');
              releasePopTimer = setTimeout(function() {
                el.classList.remove('release-pop');
                releasePopTimer = null;
              }, 240);
            }

            function stopDrag(e, notifyType) {
              if (!dragState.active) return;
              dragState.active = false;
              dragState.pointerId = null;
              el.classList.remove('dragging');
              try { el.releasePointerCapture(e.pointerId); } catch (err) {}
              if (notifyType && handleRef && typeof handleRef.position === 'function') {
                postEditorHotspotDrag(notifyType, hotspot, handleRef.position());
              }
            }

            el.addEventListener('pointerdown', function(e) {
              e.stopPropagation();
              if (e.button !== 0) return;
              if (!isEditorPreview || !handleRef) return;
              var elRect = el.getBoundingClientRect();
              var dotRect = dot.getBoundingClientRect();
              dragState.anchorOffsetX = (dotRect.left + dotRect.width / 2) - (elRect.left + elRect.width / 2);
              dragState.anchorOffsetY = (dotRect.top + dotRect.height / 2) - (elRect.top + elRect.height / 2);
              dragState.active = true;
              dragState.moved = false;
              dragState.pointerId = e.pointerId;
              el.classList.add('dragging');
              clearReleasePopState();
              try { el.setPointerCapture(e.pointerId); } catch (err) {}
              e.preventDefault();
            });

            el.addEventListener('pointermove', function(e) {
              if (!dragState.active || !handleRef || dragState.pointerId !== e.pointerId) return;
              var coords = getHotspotCoordinatesFromClientPoint(
                e.clientX - dragState.anchorOffsetX,
                e.clientY - dragState.anchorOffsetY
              );
              if (!coords || !Number.isFinite(coords.yaw) || !Number.isFinite(coords.pitch)) return;
              dragState.moved = true;
              hotspot.yaw = Number(coords.yaw);
              hotspot.pitch = Number(coords.pitch);
              handleRef.setPosition(coords);
              postEditorHotspotDrag('panorama_hotspot_dragging', hotspot, coords);
              e.preventDefault();
              e.stopPropagation();
            });

            el.addEventListener('pointerup', function(e) {
              if (dragState.pointerId !== e.pointerId) return;
              if (dragState.moved) {
                e.preventDefault();
                e.stopPropagation();
                playReleasePop();
              }
              stopDrag(e, dragState.moved ? 'panorama_hotspot_drag_end' : '');
            });

            el.addEventListener('pointercancel', function(e) {
              if (dragState.pointerId !== e.pointerId) return;
              stopDrag(e, dragState.moved ? 'panorama_hotspot_drag_end' : '');
            });

            el.addEventListener('click', function(e) {
              if (dragState.moved) {
                e.preventDefault();
                e.stopPropagation();
                dragState.moved = false;
                return;
              }
              e.preventDefault();
              e.stopPropagation();
              if (isEditorPreview) {
                handleEditorPreviewHotspotClick(hotspot);
                return;
              }
              handleHotspotAction(hotspot, state);
            });

            el.addEventListener('contextmenu', function(e) {
              if (!isEditorPreview) return;
              e.preventDefault();
              e.stopPropagation();
              postEditorHotspotContextMenu(hotspot, e);
            });
            
            wrapper.appendChild(el);
            
            var position = {
              yaw: Number.isFinite(Number(hotspot.yaw)) ? Number(hotspot.yaw) : 0,
              pitch: Number.isFinite(Number(hotspot.pitch)) ? Number(hotspot.pitch) : 0
            };
            
            try {
              handleRef = hotspotContainer.createHotspot(wrapper, position);
              var hotspotEntry = {
                handle: handleRef,
                wrapper: wrapper,
                container: hotspotContainer,
                destroyTimer: null,
                destroyed: false
              };
              sceneHotspotHandles.push(hotspotEntry);
              var id = hotspotId;
              if (id) {
                sceneHotspotElements[id] = el;
                sceneHotspotLabelElements[id] = label;
                if (id === activeEditorHotspotId) {
                  el.classList.add('is-active');
                }
              }
              requestAnimationFrame(function() {
                if (!hotspotEntry.destroyed) {
                  wrapper.classList.add('is-visible');
                }
              });
            } catch (e) {}
          });
          pendingHotspotLabelToggleStates = {};
          applyHotspotWorldUpRotation(true);
        }

        function centerSceneSelectorActiveSceneCard() {
          if (!sceneSelectorSceneListEl) return;
          var activeCard = sceneSelectorSceneListEl.querySelector('.viewer-scene-selector-scene-card.active');
          if (!activeCard) return;
          var containerRect = sceneSelectorSceneListEl.getBoundingClientRect();
          var cardRect = activeCard.getBoundingClientRect();
          var cardCenter = (cardRect.left - containerRect.left) + sceneSelectorSceneListEl.scrollLeft + (cardRect.width / 2);
          var targetScrollLeft = cardCenter - (sceneSelectorSceneListEl.clientWidth / 2);
          var scrollState = getSceneSelectorScrollState(sceneSelectorSceneListEl);
          if (!scrollState) return;
          scrollState.desiredScrollLeft = clampSceneSelectorDesiredScrollLeft(sceneSelectorSceneListEl, targetScrollLeft);
          sceneSelectorSceneListEl.scrollLeft = scrollState.desiredScrollLeft;
          syncSceneSelectorDesiredScrollLeft(sceneSelectorSceneListEl);
        }

        function setSceneSelectorPanelVisible(visible) {
          if (!sceneSelectorPanelEl || sceneSelectorMode !== 'interactive') return;
          sceneSelectorPanelEl.classList.toggle('hidden', !visible);
          if (visible) {
            window.requestAnimationFrame(function() {
              updateSceneSelectorPanelWidth();
              refreshAllSceneSelectorScrollers();
              window.requestAnimationFrame(function() {
                centerSceneSelectorActiveSceneCard();
                refreshAllSceneSelectorScrollers();
              });
            });
          }
        }

        function isSceneSelectorPanelVisible() {
          return !!(sceneSelectorPanelEl && !sceneSelectorPanelEl.classList.contains('hidden'));
        }

        function closeSceneSelectorOnOutsidePointerDown(eventTarget) {
          if (!isSceneSelectorPanelVisible()) return;
          if (!eventTarget) return;
          if (sceneSelectorPanelEl && sceneSelectorPanelEl.contains(eventTarget)) return;
          if (sceneSelectorToggleEl && sceneSelectorToggleEl.contains(eventTarget)) return;
          setSceneSelectorPanelVisible(false);
        }

        var sceneSwitchInProgress = false;
        var sceneHotspotsDeferredUntilSwitch = false;
        var pendingSceneSwitchRequest = null;
        var currentlyLoadedSceneId = null;
        var currentlyLoadedFolderId = null;

        function normalizeSceneSwitchRequest(sceneId, folderId) {
          var id = String(sceneId || '').trim();
          if (!id) return null;
          return {
            sceneId: id,
            folderId: String(folderId || '').trim()
          };
        }

        function flushPendingSceneSwitchRequest() {
          if (sceneSwitchInProgress || !pendingSceneSwitchRequest) return;
          var nextRequest = pendingSceneSwitchRequest;
          pendingSceneSwitchRequest = null;
          navigateToSceneSelectorScene(nextRequest.sceneId, nextRequest.folderId);
        }

        function finishSceneSwitch() {
          sceneSwitchInProgress = false;
          flushPendingSceneSwitchRequest();
        }

        function buildSceneViewerUrl(sceneId, folderId) {
          var id = String(sceneId || '').trim();
          if (!id) return null;
          var sceneFolderId = String(folderId || '').trim();
          var nextUrl = new URL(window.location.href);
          var isPermalink = <?= json_encode($isPermalinkView) ?>;
          if (isPermalink) {
            nextUrl.searchParams.set('scene_id', id);
          } else {
            nextUrl.searchParams.set('id', id);
          }
          nextUrl.searchParams.set('scene_selector', sceneSelectorMode === 'interactive' ? 'interactive' : 'icon');
          if (sceneFolderId) {
            nextUrl.searchParams.set('scene_folder_id', sceneFolderId);
          } else {
            nextUrl.searchParams.delete('scene_folder_id');
          }
          if (view && typeof view.fov === 'function') {
            var currentFov = Number(view.fov());
            if (Number.isFinite(currentFov)) {
              nextUrl.searchParams.set('vfov', currentFov.toFixed(6));
            } else {
              nextUrl.searchParams.delete('vfov');
            }
          }
          nextUrl.searchParams.set('autorotate', isAutorotating ? '1' : '0');
          nextUrl.searchParams.set('gyro', gyroEnabled ? '1' : '0');
          nextUrl.searchParams.delete('fetch_scene_payload');
          return nextUrl;
        }

        function buildScenePayloadUrl(sceneId, folderId) {
          var payloadUrl = buildSceneViewerUrl(sceneId, folderId);
          if (!payloadUrl) return null;
          payloadUrl.searchParams.set('fetch_scene_payload', '1');
          return payloadUrl;
        }

        function normalizeFetchedCubeLevels(raw) {
          if (!Array.isArray(raw)) return cubeLevels;
          var levels = raw.map(function(item) {
            if (!item || typeof item !== 'object') return null;
            var tileSize = Number(item.tileSize || 0);
            var size = Number(item.size || 0);
            if (!Number.isFinite(tileSize) || tileSize <= 0 || !Number.isFinite(size) || size <= 0) return null;
            var level = { tileSize: Math.round(tileSize), size: Math.round(size) };
            if (Object.prototype.hasOwnProperty.call(item, 'fallbackOnly')) {
              level.fallbackOnly = !!item.fallbackOnly;
            }
            return level;
          }).filter(Boolean);
          return levels.length ? levels : cubeLevels;
        }

        function createSceneFromPayload(payload) {
          var nextTilesPattern = String(payload && payload.tilesPattern || '').trim();
          if (!nextTilesPattern) {
            throw new Error('empty tiles pattern');
          }
          var nextCubeLevels = normalizeFetchedCubeLevels(payload.cubeLevels);
          var nextCubeResolution = Number(payload && payload.cubeResolution || 0);
          if (!Number.isFinite(nextCubeResolution) || nextCubeResolution <= 0) {
            nextCubeResolution = cubeResolution;
          }
          var nextGeometry = new Marzipano.CubeGeometry(nextCubeLevels);
          var nextSource = Marzipano.ImageUrlSource.fromString(nextTilesPattern);
          if (view && typeof view.setLimiter === 'function') {
            view.setLimiter(buildCurrentViewLimiter(getSceneSelectorState(), nextCubeResolution));
          }
          cubeLevels = nextCubeLevels;
          tilesPattern = nextTilesPattern;
          cubeResolution = nextCubeResolution;
          return viewer.createScene({
            source: nextSource,
            geometry: nextGeometry,
            view: view,
            pinFirstLevel: true,
            transitionDuration: 500
          });
        }

        async function navigateToSceneSelectorScene(sceneId, folderId) {
          var request = normalizeSceneSwitchRequest(sceneId, folderId);
          if (!request) return;
          if (sceneSwitchInProgress) {
            pendingSceneSwitchRequest = request;
            return;
          }
          var id = request.sceneId;
          var sceneFolderId = request.folderId;
          var state = getSceneSelectorState();
          var previewTargetScene = null;
          if (state && state.previewSnapshot && Array.isArray(state.scenes)) {
            previewTargetScene = state.scenes.find(function(sceneItem) {
              return String(sceneItem && sceneItem.id || '').trim() === id
                && String(sceneItem && sceneItem.folderId || '').trim() === sceneFolderId;
            }) || state.scenes.find(function(sceneItem) {
              return String(sceneItem && sceneItem.id || '').trim() === id;
            }) || null;
          }

          if (currentlyLoadedSceneId === null) {
            currentlyLoadedSceneId = String(state.activeSceneId || '').trim();
            currentlyLoadedFolderId = String(state.activeFolderId || state.activeRootId || '').trim();
          }

          if (id === currentlyLoadedSceneId && (!sceneFolderId || sceneFolderId === currentlyLoadedFolderId)) {
            renderSceneSelectorAll();
            applyBackgroundMusicForCurrentScene(state);
            return;
          }
          sceneSwitchInProgress = true;
          pendingSceneSwitchRequest = null;
          sceneHotspotsDeferredUntilSwitch = true;
          clearSceneHotspots();
          var previousActiveSceneId = String(state.activeSceneId || '');
          var previousActiveFolderId = String(state.activeFolderId || '');
          var previousActiveRootId = String(state.activeRootId || '');
          try {
            persistBackgroundMusicResumeState(true);
            if (sceneFolderId) {
              state.activeFolderId = sceneFolderId;
              state.activeRootId = getSceneSelectorRootIdForFolder(state, sceneFolderId);
            }
            state.activeSceneId = id;
            renderSceneSelectorAll(true);
            applyBackgroundMusicForCurrentScene(state);
            var payloadUrl = buildScenePayloadUrl(id, sceneFolderId || state.activeFolderId || state.activeRootId || '');
            if (!payloadUrl) throw new Error('invalid scene id');
            var response = await fetch(payloadUrl.toString(), { credentials: 'same-origin' });
            if (!response.ok) throw new Error('http ' + response.status);
            var payload = await response.json();
            if (!payload || payload.success !== true || String(payload.mode || '') !== 'cube') {
              throw new Error('invalid payload');
            }
            if (previewTargetScene) {
              payload.folderId = String(previewTargetScene.folderId || sceneFolderId || '');
              payload.sceneName = String(previewTargetScene.name || payload.sceneName || id);
              payload.thumb = String(previewTargetScene.thumb || payload.thumb || '');
              payload.hotspots = Array.isArray(previewTargetScene.hotspots) ? previewTargetScene.hotspots.slice() : [];
            }
            var resolvedFolderId = String(payload.folderId || sceneFolderId || state.activeFolderId || state.activeRootId || '');
            if (resolvedFolderId) {
              state.activeFolderId = resolvedFolderId;
              state.activeRootId = getSceneSelectorRootIdForFolder(state, resolvedFolderId) || state.activeRootId;
            }
            var prevScene = scene;
            scene = createSceneFromPayload(payload);
            applyCurrentSceneViewSettings(state, { resetView: true });
            applySceneHotspotsPatch({
              id: String(payload.sceneId || id),
              folderId: resolvedFolderId,
              name: String(payload.sceneName || payload.fileNameTitle || id),
              thumb: String(payload.thumb || ''),
              hotspots: Array.isArray(payload.hotspots) ? payload.hotspots : []
            });
            var nextUrl = buildSceneViewerUrl(id, sceneFolderId || state.activeFolderId || state.activeRootId || '');
            if (nextUrl) {
              window.history.replaceState(null, '', nextUrl.toString());
              currentUrlParams = nextUrl.searchParams;
            }
            document.title = viewerTitlePrefix + String(payload.fileNameTitle || id);
            scene.switchTo(null, function() {
              currentlyLoadedSceneId = id;
              currentlyLoadedFolderId = resolvedFolderId;
              sceneHotspotsDeferredUntilSwitch = false;
              renderSceneSelectorAll();
              renderSceneHotspots();
              applyBackgroundMusicForCurrentScene(getSceneSelectorState());
              if (prevScene && prevScene !== scene && typeof prevScene.destroy === 'function') {
                try { prevScene.destroy(); } catch (e) {}
              }
              finishSceneSwitch();
            });
          } catch (e) {
            sceneHotspotsDeferredUntilSwitch = false;
            state.activeSceneId = previousActiveSceneId;
            state.activeFolderId = previousActiveFolderId;
            state.activeRootId = previousActiveRootId;
            renderSceneSelectorAll();
            console.error('Scene switch failed:', e);
            finishSceneSwitch();
          }
        }

        window.panoramaViewerNavigateToScene = function(sceneId, folderId) {
          return navigateToSceneSelectorScene(sceneId, folderId);
        };
        window.panoramaViewerGetCurrentViewState = function() {
          return {
            yaw: radToDeg(view && typeof view.yaw === 'function' ? view.yaw() : 0),
            pitch: radToDeg(view && typeof view.pitch === 'function' ? view.pitch() : 0),
            fov: radToDeg(view && typeof view.fov === 'function' ? view.fov() : defaultFov)
          };
        };
        window.panoramaViewerSetEditorMusicPlaybackEnabled = function(visible) {
          setEditorMusicPlaybackEnabled(visible);
        };
        window.panoramaViewerIsReady = true;
        function getPanoCanvasEl() {
          if (!panoEl) return null;
          return panoEl.querySelector('canvas');
        }
        function capturePanoCenterSquareJpegDataUrl(maxSide) {
          var canvas = getPanoCanvasEl();
          if (!canvas) return '';
          var w = canvas.width || 0;
          var h = canvas.height || 0;
          if (w <= 0 || h <= 0) return '';
          var side = Math.min(w, h);
          var sx = Math.floor((w - side) / 2);
          var sy = Math.floor((h - side) / 2);
          var targetSide = Math.max(64, Math.min(Number(maxSide) || 900, side));
          var out = document.createElement('canvas');
          out.width = targetSide;
          out.height = targetSide;
          var ctx = out.getContext('2d');
          if (!ctx) return '';
          ctx.drawImage(canvas, sx, sy, side, side, 0, 0, targetSide, targetSide);
          try {
            return out.toDataURL('image/jpeg', 0.9);
          } catch (e) {
            return '';
          }
        }
        function capturePanoWhenStable(maxSide, callback) {
          var done = false;
          var stage = viewer && typeof viewer.stage === 'function' ? viewer.stage() : null;
          function finish() {
            if (done) return;
            done = true;
            requestAnimationFrame(function() {
              requestAnimationFrame(function() {
                callback(capturePanoCenterSquareJpegDataUrl(maxSide));
              });
            });
          }
          if (!stage || typeof stage.addEventListener !== 'function' || typeof stage.removeEventListener !== 'function') {
            finish();
            return;
          }
          var timeoutId = window.setTimeout(function() {
            try {
              stage.removeEventListener('renderComplete', onRenderComplete);
            } catch (e) {}
            finish();
          }, 500);
          function onRenderComplete(stableStage) {
            if (!stableStage) return;
            window.clearTimeout(timeoutId);
            try {
              stage.removeEventListener('renderComplete', onRenderComplete);
            } catch (e) {}
            finish();
          }
          stage.addEventListener('renderComplete', onRenderComplete);
          requestAnimationFrame(function() {});
        }
        function postEditorViewGuidePayload(payload) {
          try {
            if (window.parent && window.parent !== window && typeof window.parent.postMessage === 'function') {
              window.parent.postMessage(payload, '*');
            }
          } catch (e) {}
        }
        if (viewGuideApplyCurrentBtnEl) viewGuideApplyCurrentBtnEl.addEventListener('click', function() {
          var setCover = viewGuideSetCoverToggleEl && viewGuideSetCoverToggleEl.checked;
          postEditorViewGuideAction('panorama_view_apply_current_request');
          if (!setCover) return;
          capturePanoWhenStable(900, function(dataUrl) {
            if (!dataUrl) {
              postEditorViewGuideAction('panorama_view_set_scene_cover_failed');
              return;
            }
            postEditorViewGuidePayload({ type: 'panorama_view_set_scene_cover_request', imageDataUrl: dataUrl });
          });
        });

        function sceneSelectorTabHtml(folder, active, level) {
          var isRoot = Number(level) === 1;
          var cls = 'viewer-scene-selector-tab ' + (isRoot ? 'root' : 'child') + (active ? ' active' : '');
          return '<button type="button" role="tab" data-folder-id="' + folder.id + '" data-folder-level="' + level + '" class="' + cls + '">' + escapeSceneSelectorHtml(folder.name) + '</button>';
        }

        function renderSceneSelectorTabs(state) {
          if (!sceneSelectorRootTabsEl || !sceneSelectorChildTabsEl) return;
          var roots = getSceneSelectorRoots(state);
          var showRootRow = roots.length > 1;
          sceneSelectorRootTabsEl.innerHTML = roots.map(function(folder) {
            return sceneSelectorTabHtml(folder, folder.id === state.activeRootId, 1);
          }).join('');
          var children = getSceneSelectorChildren(state, state.activeRootId);
          var showChildRow = children.length > 1;
          sceneSelectorChildTabsEl.innerHTML = children.map(function(folder) {
            return sceneSelectorTabHtml(folder, folder.id === state.activeFolderId, 2);
          }).join('');
          if (sceneSelectorRootRowEl) sceneSelectorRootRowEl.classList.toggle('hidden', !showRootRow);
          if (sceneSelectorChildRowEl) sceneSelectorChildRowEl.classList.toggle('hidden', !showChildRow);
          if (sceneSelectorGroupWrapEl) sceneSelectorGroupWrapEl.classList.toggle('hidden', !(showRootRow || showChildRow));
        }

        var sceneSelectorPanelSceneCount = 0;

        function renderSceneSelectorScenes(state) {
          if (!sceneSelectorSceneListEl) return;
          var scenes = getSceneSelectorScenesForActiveFolder(state);
          sceneSelectorPanelSceneCount = scenes.length;
          var activeId = String(state.activeSceneId || '');
          if (!scenes.length) {
            sceneSelectorSceneListEl.innerHTML = '<div class="viewer-scene-selector-empty">' + escapeSceneSelectorHtml(t('scene_empty')) + '</div>';
            updateSceneSelectorPanelWidth();
            return;
          }
          var html = '<div class="viewer-scene-selector-scene-strip">';
          scenes.forEach(function(scene) {
            var id = String(scene.id || '');
            var isActive = id === activeId;
            var thumb = String(scene.thumb || '').trim();
            if (thumb && !thumb.match(/^(https?:)?\/\//) && thumb.indexOf('data:') !== 0) {
              var baseDir = <?= json_encode(isset($panoramaBaseDir) && $panoramaBaseDir !== '' ? rtrim($panoramaBaseDir, '/') : '') ?>;
              if (thumb.charAt(0) !== '/') {
                thumb = '/' + thumb;
              }
              thumb = baseDir + thumb;
            }
            html += '<button type="button" data-scene-id="' + id + '" data-folder-id="' + escapeSceneSelectorHtml(String(scene.folderId || '')) + '" class="viewer-scene-selector-scene-card' + (isActive ? ' active' : '') + '">';
            html += '<div class="viewer-scene-selector-scene-thumb">';
            if (thumb) {
              html += '<img src="' + escapeSceneSelectorHtml(thumb) + '" alt="" draggable="false">';
            } else {
              html += '<div class="viewer-scene-selector-scene-thumb-empty">' + escapeSceneSelectorHtml(t('no_thumbnail')) + '</div>';
            }
            html += '</div>';
            html += '<div class="viewer-scene-selector-scene-title">' + escapeSceneSelectorHtml(getSceneSelectorDisplayName(scene)) + '</div>';
            html += '</button>';
          });
          html += '</div>';
          sceneSelectorSceneListEl.innerHTML = html;
          updateSceneSelectorPanelWidth();
        }

        function renderSceneSelectorAll(skipHotspots) {
          var state = getSceneSelectorState();
          ensureSceneSelectorActiveScene(state);
          if (!skipHotspots) {
            renderSceneHotspots();
          }
          if (sceneSelectorMode !== 'interactive') return;
          renderSceneSelectorTabs(state);
          renderSceneSelectorScenes(state);
        }

        function getSceneSelectorEdgeScrollStep(targetId) {
          return targetId === 'viewer-scene-selector-scene-list' ? 220 : 180;
        }

        function getSceneSelectorScrollState(targetEl) {
          if (!targetEl) return null;
          if (!targetEl.__sceneSelectorScrollState) {
            targetEl.__sceneSelectorScrollState = { desiredScrollLeft: targetEl.scrollLeft, animating: false };
          }
          return targetEl.__sceneSelectorScrollState;
        }

        function clampSceneSelectorDesiredScrollLeft(targetEl, value) {
          var maxScroll = Math.max(0, targetEl.scrollWidth - targetEl.clientWidth);
          var next = Number(value) || 0;
          if (next < 0) next = 0;
          if (next > maxScroll) next = maxScroll;
          return next;
        }

        function syncSceneSelectorDesiredScrollLeft(targetEl) {
          var state = getSceneSelectorScrollState(targetEl);
          if (!state) return;
          state.desiredScrollLeft = clampSceneSelectorDesiredScrollLeft(targetEl, targetEl.scrollLeft);
        }

        function animateSceneSelectorToDesiredScrollLeft(targetEl) {
          var state = getSceneSelectorScrollState(targetEl);
          if (!state || state.animating) return;
          state.animating = true;
          function step() {
            var current = targetEl.scrollLeft;
            var diff = state.desiredScrollLeft - current;
            if (Math.abs(diff) < 0.5) {
              targetEl.scrollLeft = state.desiredScrollLeft;
              state.animating = false;
              return;
            }
            targetEl.scrollLeft = current + (diff * 0.22);
            window.requestAnimationFrame(step);
          }
          window.requestAnimationFrame(step);
        }

        function smoothSceneSelectorScrollBy(targetEl, delta) {
          var state = getSceneSelectorScrollState(targetEl);
          if (!state) return;
          state.desiredScrollLeft = clampSceneSelectorDesiredScrollLeft(targetEl, state.desiredScrollLeft + delta);
          animateSceneSelectorToDesiredScrollLeft(targetEl);
        }

        function updateSceneSelectorMiniScrollbar(targetEl, thumbEl, noScroll) {
          if (!targetEl || !thumbEl || !thumbEl.parentElement) return;
          var trackEl = thumbEl.parentElement;
          var targetId = String(targetEl.id || '');
          if (noScroll) {
            trackEl.classList.add('hidden');
            return;
          }
          trackEl.classList.remove('hidden');
          var maxScroll = Math.max(0, targetEl.scrollWidth - targetEl.clientWidth);
          if (maxScroll <= 1 || targetEl.clientWidth <= 0) {
            thumbEl.style.width = '0px';
            thumbEl.style.transform = 'translateX(0px)';
            trackEl.style.opacity = '0';
            return;
          }
          var trackWidth = trackEl.clientWidth;
          if (trackWidth <= 0) return;
          var minThumbWidth = 12;
          var thumbWidth = Math.max(minThumbWidth, Math.round(trackWidth * (targetEl.clientWidth / targetEl.scrollWidth)));
          var maxLeft = Math.max(0, trackWidth - thumbWidth);
          var left = Math.round(maxLeft * (targetEl.scrollLeft / maxScroll));
          thumbEl.style.width = thumbWidth + 'px';
          thumbEl.style.transform = 'translateX(' + left + 'px)';
          var shouldOnlyShowOnHover = targetId === 'viewer-scene-selector-root-tabs' || targetId === 'viewer-scene-selector-child-tabs';
          if (!shouldOnlyShowOnHover) {
            trackEl.style.opacity = '1';
            return;
          }
          var hoverHostEl = targetId === 'viewer-scene-selector-root-tabs' ? sceneSelectorRootRowEl : sceneSelectorChildRowEl;
          var isHovering = !!((hoverHostEl && hoverHostEl.matches(':hover')) || targetEl.matches(':hover') || trackEl.matches(':hover') || targetEl.__miniScrollbarDragging);
          trackEl.style.opacity = isHovering ? '1' : '0';
        }

        function initSceneSelectorMiniScrollbarDrag(targetEl, thumbEl) {
          if (!targetEl || !thumbEl || !thumbEl.parentElement) return;
          var trackEl = thumbEl.parentElement;
          var dragging = false;
          var startX = 0;
          var startScrollLeft = 0;
          function maxScroll() {
            return Math.max(0, targetEl.scrollWidth - targetEl.clientWidth);
          }
          function onMouseMove(e) {
            if (!dragging) return;
            var trackWidth = trackEl.clientWidth;
            var thumbWidth = thumbEl.offsetWidth;
            var maxLeft = Math.max(1, trackWidth - thumbWidth);
            var deltaX = e.clientX - startX;
            targetEl.scrollLeft = startScrollLeft + ((deltaX / maxLeft) * maxScroll());
            syncSceneSelectorDesiredScrollLeft(targetEl);
          }
          function onMouseUp() {
            if (!dragging) return;
            dragging = false;
            targetEl.__miniScrollbarDragging = false;
            document.removeEventListener('mousemove', onMouseMove);
            document.removeEventListener('mouseup', onMouseUp);
            refreshSceneSelectorEdgeScrollerStateByTarget(targetEl.id);
          }
          thumbEl.addEventListener('mousedown', function(e) {
            if (e.button !== 0) return;
            e.preventDefault();
            e.stopPropagation();
            dragging = true;
            targetEl.__miniScrollbarDragging = true;
            startX = e.clientX;
            startScrollLeft = targetEl.scrollLeft;
            document.addEventListener('mousemove', onMouseMove);
            document.addEventListener('mouseup', onMouseUp);
            refreshSceneSelectorEdgeScrollerStateByTarget(targetEl.id);
          });
        }

        function initSceneSelectorDragScroll(targetEl) {
          if (!targetEl) return;
          var dragging = false;
          var moved = false;
          var suppressClickUntil = 0;
          var startX = 0;
          var startScrollLeft = 0;
          var dragThreshold = 4;
          var lastMoveTime = 0;
          var lastMoveScrollLeft = 0;
          var dragVelocity = 0;
          function applyAdaptiveDragInertia() {
            var maxScroll = Math.max(0, targetEl.scrollWidth - targetEl.clientWidth);
            if (maxScroll <= 0) return;
            if (Math.abs(dragVelocity) < 0.05) return; // Ignore very small velocities
            var direction = dragVelocity > 0 ? 1 : -1;
            var remaining = direction > 0 ? (maxScroll - targetEl.scrollLeft) : targetEl.scrollLeft;
            if (remaining <= 0.5) return;
            var rawDistance = Math.abs(dragVelocity * 260);
            var minKick = Math.min(24, Math.max(6, remaining * 0.35));
            var inertiaDistance = Math.max(rawDistance, minKick);
            inertiaDistance = Math.min(inertiaDistance, remaining);
            if (inertiaDistance > 0.5) {
              smoothSceneSelectorScrollBy(targetEl, direction * inertiaDistance);
            }
          }
          function stopDragging() {
            if (!dragging) return;
            var shouldApplyInertia = moved;
            dragging = false;
            document.removeEventListener('mousemove', onMouseMove);
            document.removeEventListener('mouseup', stopDragging);
            document.removeEventListener('touchmove', onTouchMove);
            document.removeEventListener('touchend', stopDragging);
            targetEl.style.userSelect = '';
            targetEl.style.webkitUserSelect = '';
            targetEl.style.cursor = '';
            syncSceneSelectorDesiredScrollLeft(targetEl);
            if (shouldApplyInertia) {
              suppressClickUntil = Date.now() + 250;
              applyAdaptiveDragInertia();
            }
            moved = false;
          }
          function onMouseMove(e) {
            if (!dragging) return;
            var deltaX = e.clientX - startX;
            handleMove(e.clientX, deltaX, e);
          }
          function onTouchMove(e) {
            if (!dragging || !e.touches.length) return;
            var touch = e.touches[0];
            var deltaX = touch.clientX - startX;
            handleMove(touch.clientX, deltaX, e);
          }
          function handleMove(currentX, deltaX, e) {
            if (!moved && Math.abs(deltaX) >= dragThreshold) moved = true;
            if (!moved) return;
            targetEl.scrollLeft = startScrollLeft - deltaX;
            syncSceneSelectorDesiredScrollLeft(targetEl);
            var now = performance.now ? performance.now() : Date.now();
            var dt = now - lastMoveTime;
            if (dt > 0) {
              dragVelocity = (targetEl.scrollLeft - lastMoveScrollLeft) / dt;
            }
            lastMoveTime = now;
            lastMoveScrollLeft = targetEl.scrollLeft;
            if (e.cancelable) e.preventDefault();
          }
          targetEl.addEventListener('mousedown', function(e) {
            if (e.button !== 0 || targetEl.scrollWidth <= targetEl.clientWidth) return;
            startDragging(e.clientX, targetEl.scrollLeft);
            document.addEventListener('mousemove', onMouseMove);
            document.addEventListener('mouseup', stopDragging);
          });
          targetEl.addEventListener('touchstart', function(e) {
            if (!e.touches.length || targetEl.scrollWidth <= targetEl.clientWidth) return;
            var touch = e.touches[0];
            startDragging(touch.clientX, targetEl.scrollLeft);
            document.addEventListener('touchmove', onTouchMove, { passive: false });
            document.addEventListener('touchend', stopDragging);
          }, { passive: true });
          function startDragging(clientX, scrollLeft) {
            dragging = true;
            moved = false;
            startX = clientX;
            startScrollLeft = scrollLeft;
            lastMoveTime = performance.now ? performance.now() : Date.now();
            lastMoveScrollLeft = scrollLeft;
            dragVelocity = 0;
            targetEl.style.userSelect = 'none';
            targetEl.style.webkitUserSelect = 'none';
            targetEl.style.cursor = 'grabbing';
          }
          targetEl.addEventListener('click', function(e) {
            if (Date.now() >= suppressClickUntil) return;
            e.preventDefault();
            e.stopPropagation();
          }, true);
        }

        function initSceneSelectorWheelHorizontalScroll(targetEl) {
          if (!targetEl) return;
          targetEl.addEventListener('wheel', function(e) {
            var maxScroll = Math.max(0, targetEl.scrollWidth - targetEl.clientWidth);
            if (maxScroll <= 0) return;
            var delta = Math.abs(e.deltaY) >= Math.abs(e.deltaX) ? e.deltaY : e.deltaX;
            if (!delta) return;
            smoothSceneSelectorScrollBy(targetEl, delta);
            e.preventDefault();
          }, { passive: false });
        }

        function setSceneSelectorEdgeBtnDisabled(btn, disabled) {
          if (!btn) return;
          btn.disabled = !!disabled;
          btn.classList.toggle('opacity-40', !!disabled);
          btn.classList.toggle('pointer-events-none', !!disabled);
        }

        function updateSceneSelectorPanelWidth() {
          if (!sceneSelectorPanelEl) return;
          var viewportMax = Math.max(240, (window.innerWidth || 0) - 24);
          var cardWidth = 96;
          var cardGap = 8;
          var sceneInnerPadding = 16;
          var count = Math.max(1, sceneSelectorPanelSceneCount);
          var contentWidth = (count * cardWidth) + ((count - 1) * cardGap) + sceneInnerPadding;
          var minWidth = (sceneSelectorGroupWrapEl && !sceneSelectorGroupWrapEl.classList.contains('hidden')) ? 260 : 180;
          var desired = Math.max(minWidth, contentWidth);
          sceneSelectorPanelEl.style.width = Math.ceil(Math.min(viewportMax, desired)) + 'px';
        }

        function refreshSceneSelectorEdgeScrollerStateByTarget(targetId) {
          var target = document.getElementById(String(targetId || ''));
          if (!target) return;
          var clientWidth = target.clientWidth;
          var actualMaxScroll = Math.max(0, target.scrollWidth - clientWidth);
          var expandedWidth = target.parentElement ? target.parentElement.clientWidth : clientWidth;
          var maxScrollWhenExpanded = Math.max(0, target.scrollWidth - expandedWidth);
          var noScroll = maxScrollWhenExpanded <= 4;
          var leftButtons = document.querySelectorAll('[data-scroll-target="' + targetId + '"][data-scroll-dir="-1"]');
          var rightButtons = document.querySelectorAll('[data-scroll-target="' + targetId + '"][data-scroll-dir="1"]');
          leftButtons.forEach(function(btn) { btn.style.display = noScroll ? 'none' : ''; });
          rightButtons.forEach(function(btn) { btn.style.display = noScroll ? 'none' : ''; });
          target.style.left = noScroll ? '0' : '';
          target.style.right = noScroll ? '0' : '';
          if (noScroll && target.scrollLeft !== 0) {
            target.scrollLeft = 0;
            syncSceneSelectorDesiredScrollLeft(target);
          }
          if (!noScroll) {
            leftButtons.forEach(function(btn) { setSceneSelectorEdgeBtnDisabled(btn, target.scrollLeft <= 1); });
            rightButtons.forEach(function(btn) { setSceneSelectorEdgeBtnDisabled(btn, target.scrollLeft >= (actualMaxScroll - 1)); });
          }
          if (targetId === 'viewer-scene-selector-root-tabs') {
            updateSceneSelectorMiniScrollbar(target, sceneSelectorRootThumbEl, noScroll);
          } else if (targetId === 'viewer-scene-selector-child-tabs') {
            updateSceneSelectorMiniScrollbar(target, sceneSelectorChildThumbEl, noScroll);
          } else if (targetId === 'viewer-scene-selector-scene-list') {
            updateSceneSelectorMiniScrollbar(target, sceneSelectorSceneThumbEl, noScroll);
            target.style.paddingBottom = noScroll ? '0' : '4px';
          }
        }

        function refreshAllSceneSelectorScrollers() {
          refreshSceneSelectorEdgeScrollerStateByTarget('viewer-scene-selector-root-tabs');
          refreshSceneSelectorEdgeScrollerStateByTarget('viewer-scene-selector-child-tabs');
          refreshSceneSelectorEdgeScrollerStateByTarget('viewer-scene-selector-scene-list');
        }

        function initSceneSelectorEdgeScrollers() {
          document.querySelectorAll('[data-scroll-target][data-scroll-dir]').forEach(function(btn) {
            if (String(btn.getAttribute('data-scroll-target') || '').indexOf('viewer-scene-selector-') !== 0) return;
            btn.addEventListener('click', function(e) {
              e.preventDefault();
              var targetId = this.getAttribute('data-scroll-target');
              var dir = parseInt(this.getAttribute('data-scroll-dir') || '0', 10);
              var target = document.getElementById(String(targetId || ''));
              if (!target || !dir) return;
              smoothSceneSelectorScrollBy(target, dir * getSceneSelectorEdgeScrollStep(targetId));
            });
          });
          ['viewer-scene-selector-root-tabs', 'viewer-scene-selector-child-tabs', 'viewer-scene-selector-scene-list'].forEach(function(targetId) {
            var target = document.getElementById(targetId);
            if (!target) return;
            target.addEventListener('scroll', function() {
              refreshSceneSelectorEdgeScrollerStateByTarget(targetId);
            }, { passive: true });
          });
          [sceneSelectorRootRowEl, sceneSelectorChildRowEl].forEach(function(hostEl) {
            if (!hostEl) return;
            hostEl.addEventListener('mouseenter', refreshAllSceneSelectorScrollers);
            hostEl.addEventListener('mouseleave', refreshAllSceneSelectorScrollers);
          });
          initSceneSelectorMiniScrollbarDrag(sceneSelectorRootTabsEl, sceneSelectorRootThumbEl);
          initSceneSelectorMiniScrollbarDrag(sceneSelectorChildTabsEl, sceneSelectorChildThumbEl);
          initSceneSelectorMiniScrollbarDrag(sceneSelectorSceneListEl, sceneSelectorSceneThumbEl);
          initSceneSelectorWheelHorizontalScroll(sceneSelectorRootTabsEl);
          initSceneSelectorWheelHorizontalScroll(sceneSelectorChildTabsEl);
          initSceneSelectorWheelHorizontalScroll(sceneSelectorSceneListEl);
          initSceneSelectorDragScroll(sceneSelectorRootTabsEl);
          initSceneSelectorDragScroll(sceneSelectorChildTabsEl);
          initSceneSelectorDragScroll(sceneSelectorSceneListEl);
          window.addEventListener('resize', function() {
            updateSceneSelectorPanelWidth();
            refreshAllSceneSelectorScrollers();
          });
          updateSceneSelectorPanelWidth();
          refreshAllSceneSelectorScrollers();
        }

        function initSceneSelector() {
          if (sceneSelectorMode !== 'interactive' || !sceneSelectorToggleEl || !sceneSelectorPanelEl) return;
          var state = getSceneSelectorState();
          var sceneSelectorToggleSuppressClickUntil = 0;
          function toggleSceneSelectorPanelFromTrigger() {
            setSceneSelectorPanelVisible(sceneSelectorPanelEl.classList.contains('hidden'));
          }
          if (!Array.isArray(state.scenes) || !state.scenes.length) {
            if (sceneSelectorToggleEl.parentElement) sceneSelectorToggleEl.parentElement.style.display = 'none';
            return;
          }
          if (state.scenes.length === 1 && getSceneSelectorRoots(state).length <= 1) {
            if (sceneSelectorToggleEl.parentElement) sceneSelectorToggleEl.parentElement.style.display = 'none';
            setSceneSelectorPanelVisible(false);
            return;
          }
          renderSceneSelectorAll();
          initSceneSelectorEdgeScrollers();
          sceneSelectorRootTabsEl.addEventListener('click', function(event) {
            var state = getSceneSelectorState();
            var tab = event.target.closest('[data-folder-id][data-folder-level]');
            if (!tab) return;
            var folderId = String(tab.getAttribute('data-folder-id') || '');
            var level = parseInt(tab.getAttribute('data-folder-level') || '0', 10);
            if (!folderId || level !== 1 || state.activeRootId === folderId) return;
            state.activeRootId = folderId;
            var children = getSceneSelectorChildren(state, state.activeRootId);
            state.activeFolderId = children.length ? children[0].id : '';
            selectFirstSceneForSceneSelector(state);
            renderSceneSelectorAll();
            sceneSelectorChildTabsEl.scrollLeft = 0;
            sceneSelectorSceneListEl.scrollLeft = 0;
            syncSceneSelectorDesiredScrollLeft(sceneSelectorChildTabsEl);
            syncSceneSelectorDesiredScrollLeft(sceneSelectorSceneListEl);
            refreshAllSceneSelectorScrollers();
            if (String(state.activeSceneId || '').trim()) {
              navigateToSceneSelectorScene(String(state.activeSceneId || '').trim(), String(state.activeFolderId || state.activeRootId || '').trim());
            }
          });
          sceneSelectorChildTabsEl.addEventListener('click', function(event) {
            var state = getSceneSelectorState();
            var tab = event.target.closest('[data-folder-id][data-folder-level]');
            if (!tab) return;
            var folderId = String(tab.getAttribute('data-folder-id') || '');
            var level = parseInt(tab.getAttribute('data-folder-level') || '0', 10);
            if (!folderId || level !== 2 || state.activeFolderId === folderId) return;
            state.activeFolderId = folderId;
            selectFirstSceneForSceneSelector(state);
            renderSceneSelectorAll();
            sceneSelectorSceneListEl.scrollLeft = 0;
            syncSceneSelectorDesiredScrollLeft(sceneSelectorSceneListEl);
            refreshAllSceneSelectorScrollers();
            if (String(state.activeSceneId || '').trim()) {
              navigateToSceneSelectorScene(String(state.activeSceneId || '').trim(), String(state.activeFolderId || state.activeRootId || '').trim());
            }
          });
          sceneSelectorSceneListEl.addEventListener('click', function(event) {
            var state = getSceneSelectorState();
            var sceneBtn = event.target.closest('[data-scene-id]');
            if (!sceneBtn) return;
            var sceneId = String(sceneBtn.getAttribute('data-scene-id') || '');
            var sceneFolderId = String(sceneBtn.getAttribute('data-folder-id') || '').trim();
            var currentSceneId = String(state.activeSceneId || '').trim();
            var currentSceneFolderId = String(state.activeFolderId || '').trim();
            if (!sceneId) return;
            setSceneSelectorPanelVisible(false);
            if (currentSceneId === sceneId && currentSceneFolderId === sceneFolderId) return;
            navigateToSceneSelectorScene(sceneId, sceneFolderId || state.activeFolderId || state.activeRootId || '');
          });
          sceneSelectorToggleEl.addEventListener('pointerup', function(event) {
            if (event.pointerType !== 'touch' && event.pointerType !== 'pen') return;
            event.preventDefault();
            event.stopPropagation();
            sceneSelectorToggleSuppressClickUntil = Date.now() + 400;
            toggleSceneSelectorPanelFromTrigger();
          });
          sceneSelectorToggleEl.addEventListener('click', function(event) {
            if (Date.now() < sceneSelectorToggleSuppressClickUntil) {
              event.preventDefault();
              event.stopPropagation();
              return;
            }
            toggleSceneSelectorPanelFromTrigger();
          });
          document.addEventListener('pointerdown', function(event) {
            closeSceneSelectorOnOutsidePointerDown(event.target);
          }, true);
          document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') setSceneSelectorPanelVisible(false);
          });
        }

        function openLogoLinkModal(url, preferredTitle) {
          if (!logoModalEl || !logoModalFrameEl) return;
          if (logoModalCloseTimer) {
            clearTimeout(logoModalCloseTimer);
            logoModalCloseTimer = null;
          }
          if (logoModalLoadTimer) {
            clearTimeout(logoModalLoadTimer);
            logoModalLoadTimer = null;
          }
          var modalTitle = String(preferredTitle || '').trim();
          if (logoModalTitleEl) logoModalTitleEl.textContent = modalTitle || t('fetching_title');
          logoModalFrameEl.setAttribute('src', 'about:blank');
          logoModalEl.classList.add('active');
          logoModalEl.setAttribute('aria-hidden', 'false');
          void logoModalEl.offsetWidth;
          logoModalEl.classList.add('visible');
          logoModalLoadTimer = setTimeout(function() {
            try {
              logoModalFrameEl.setAttribute('src', url);
            } catch (e) {}
            if (modalTitle) {
              if (logoModalTitleEl) logoModalTitleEl.textContent = modalTitle;
            } else {
              fetchLogoLinkTitle(url);
            }
            logoModalLoadTimer = null;
          }, 100);
        }

        function closeLogoLinkModal() {
          if (!logoModalEl || !logoModalFrameEl) return;
          if (logoModalLoadTimer) {
            clearTimeout(logoModalLoadTimer);
            logoModalLoadTimer = null;
          }
          logoModalEl.classList.remove('visible');
          logoModalEl.setAttribute('aria-hidden', 'true');
          if (logoModalCloseTimer) clearTimeout(logoModalCloseTimer);
          logoModalCloseTimer = setTimeout(function() {
            logoModalEl.classList.remove('active');
            logoModalFrameEl.setAttribute('src', 'about:blank');
            logoModalCloseTimer = null;
          }, modalTransitionMs);
        }

        if (logoLinkEl) {
          logoLinkEl.addEventListener('click', function(e) {
            var url = String(logoLinkEl.getAttribute('data-logo-link-url') || '').trim();
            var target = String(logoLinkEl.getAttribute('data-logo-link-target') || '_blank').trim();
            if (!url) return;
            e.preventDefault();
            if (target === 'modal') {
              openLogoLinkModal(url);
              return;
            }
            requestOpenExternalLink(url, target);
          });
        }
        if (viewerSubtitleBarEl) {
          viewerSubtitleBarEl.addEventListener('click', function(event) {
            if (!viewerSubtitleBarEl.classList.contains('is-clickable')) return;
            event.preventDefault();
            event.stopPropagation();
            var subtitles = getViewerVisibleSubtitles(getSceneSelectorState());
            if (!subtitles.length) return;
            var active = subtitles[subtitleCurrentIndex] || subtitles[0];
            openViewerSubtitleLink(active);
          });
          viewerSubtitleBarEl.addEventListener('keydown', function(event) {
            if (!viewerSubtitleBarEl.classList.contains('is-clickable')) return;
            if (event.key !== 'Enter' && event.key !== ' ') return;
            event.preventDefault();
            var subtitles = getViewerVisibleSubtitles(getSceneSelectorState());
            if (!subtitles.length) return;
            var active = subtitles[subtitleCurrentIndex] || subtitles[0];
            openViewerSubtitleLink(active);
          });
        }
        if (logoModalMaskEl) {
          logoModalMaskEl.addEventListener('click', closeLogoLinkModal);
        }
        if (logoModalCloseEl) {
          logoModalCloseEl.addEventListener('click', closeLogoLinkModal);
        }
        if (logoModalMaximizeEl) {
          logoModalMaximizeEl.addEventListener('click', toggleLogoModalMaximized);
        }
        if (hotspotInfoCloseEl) {
          hotspotInfoCloseEl.addEventListener('click', closeHotspotInfoModal);
        }
        if (hotspotInfoModalEl) {
          hotspotInfoModalEl.addEventListener('click', function(e) {
            if (e.target === hotspotInfoModalEl) closeHotspotInfoModal();
          });
        }
        if (hotspotVideoCloseEl) {
          hotspotVideoCloseEl.addEventListener('click', closeHotspotVideoModal);
        }
        if (hotspotVideoMaximizeEl) {
          hotspotVideoMaximizeEl.addEventListener('click', toggleHotspotVideoModalMaximized);
        }
        if (hotspotVideoPlayerEl) {
          hotspotVideoPlayerEl.addEventListener('loadedmetadata', updateHotspotVideoModalPanelSize);
        }
        if (hotspotVideoModalEl) {
          hotspotVideoModalEl.addEventListener('click', function(e) {
            if (e.target === hotspotVideoModalEl) closeHotspotVideoModal();
          });
        }
        if (hotspotImageCloseEl) {
          hotspotImageCloseEl.addEventListener('click', closeHotspotImageModal);
        }
        if (hotspotImageMaximizeEl) {
          hotspotImageMaximizeEl.addEventListener('click', toggleHotspotImageModalMaximized);
        }
        if (hotspotImageViewerEl) {
          hotspotImageViewerEl.addEventListener('load', updateHotspotImageModalPanelSize);
        }
        if (hotspotImageModalEl) {
          hotspotImageModalEl.addEventListener('click', function(e) {
            if (e.target === hotspotImageModalEl) closeHotspotImageModal();
          });
        }
        if (linkConfirmCloseEl) {
          linkConfirmCloseEl.addEventListener('click', closeLinkConfirmModal);
        }
        if (linkConfirmCancelEl) {
          linkConfirmCancelEl.addEventListener('click', closeLinkConfirmModal);
        }
        if (linkConfirmContinueEl) {
          linkConfirmContinueEl.addEventListener('click', function() {
            var action = pendingLinkConfirmAction;
            closeLinkConfirmModal();
            if (typeof action === 'function') {
              action();
            }
          });
        }
        if (linkConfirmModalEl) {
          linkConfirmModalEl.addEventListener('click', function(e) {
            if (e.target === linkConfirmModalEl) closeLinkConfirmModal();
          });
        }
        window.addEventListener('keydown', function(e) {
          if (!(e && e.key === 'Escape')) return;
          closeLogoLinkModal();
          closeHotspotInfoModal();
          closeHotspotVideoModal();
          closeLinkConfirmModal();
        });
        applyLogoModalMaximized(readLogoModalMaximizedState(), false);
        applyUiLanguage(currentUiLang);
        renderViewerLogo();
        initSceneSelector();
        renderViewerSubtitles(getSceneSelectorState(), true);
        
        // 使用 switchTo 的回调确保场景完全初始化后再渲染热点
        scene.switchTo(null, function() {
          var state = getSceneSelectorState();
          currentlyLoadedSceneId = String(state.activeSceneId || '').trim();
          currentlyLoadedFolderId = String(state.activeFolderId || state.activeRootId || '').trim();
          renderSceneSelectorAll();
          renderSceneHotspots();
          applyBackgroundMusicForCurrentScene(getSceneSelectorState());
        });
        
        window.addEventListener('message', function(event) {
          var payload = event && event.data ? event.data : null;
          if (!payload) return;
          if (payload.type === 'panorama_ui_language_update') {
            applyUiLanguage(payload.lang || payload.uiLanguage || '');
            return;
          }
          if (payload.type === 'panorama_logo_update') {
            logoConfig = normalizeLogoConfig(payload.logo || {});
            renderViewerLogo();
            return;
          }
          if (payload.type === 'panorama_hotspots_update') {
            applySceneHotspotsPatch(payload.scene || null);
            renderSceneSelectorAll();
            return;
          }
          if (payload.type === 'panorama_preview_state_update') {
            var nextRawState = payload.state && typeof payload.state === 'object' ? payload.state : null;
            sceneSelectorRawState = nextRawState;
            getSceneSelectorState.value = normalizeSceneSelectorState(nextRawState);
            var state = getSceneSelectorState();
            var nextProjectTitle = String(nextRawState && nextRawState.projectName || '').trim();
            if (nextProjectTitle) {
              document.title = nextProjectTitle;
              if (viewerProjectTitleEl) viewerProjectTitleEl.textContent = nextProjectTitle;
            }
            if (nextRawState && typeof nextRawState === 'object') {
              if (Object.prototype.hasOwnProperty.call(nextRawState, 'uiLanguage')) {
                applyUiLanguage(nextRawState.uiLanguage || '');
              }
              if (Object.prototype.hasOwnProperty.call(nextRawState, 'logo')) {
                logoConfig = normalizeLogoConfig(nextRawState.logo || {});
                renderViewerLogo();
              }
            }
            renderSceneSelectorAll(true);
            if (sceneSelectorToggleEl && sceneSelectorToggleEl.parentElement) {
              var noScenes = !Array.isArray(state.scenes) || !state.scenes.length;
              var shouldHideToggle = noScenes || (state.scenes.length === 1 && getSceneSelectorRoots(state).length <= 1);
              sceneSelectorToggleEl.parentElement.style.display = shouldHideToggle ? 'none' : '';
              if (shouldHideToggle) setSceneSelectorPanelVisible(false);
            }
            applyCurrentSceneViewSettings(state, {
              resetView: payload.resetCurrentSceneView === true
            });
            renderSceneHotspots();
            applyBackgroundMusicForCurrentScene(state);
            renderViewerSubtitles(state, true);
            return;
          }
          if (payload.type === 'panorama_hotspot_visibility_update') {
            editorHotspotVisibilityReady = payload.visible !== false;
            renderSceneHotspots();
            return;
          }
          if (payload.type === 'panorama_music_tracks_update') {
            var state = getSceneSelectorState();
            state.musicTracks = normalizeViewerMusicTracks(payload.musicTracks);
            state.musicAutoplay = normalizeViewerMusicAutoplay(payload.musicAutoplay);
            applyBackgroundMusicForCurrentScene(state);
            return;
          }
          if (payload.type === 'panorama_music_playback_visibility_update') {
            setEditorMusicPlaybackEnabled(payload.visible === true);
            return;
          }
          if (payload.type === 'panorama_view_settings_update') {
            var state = getSceneSelectorState();
            state.viewGlobal = normalizeViewerViewGlobal(payload.viewGlobal);
            var sceneViewMap = {};
            (Array.isArray(payload.scenes) ? payload.scenes : []).forEach(function(item) {
              if (!item || typeof item !== 'object') return;
              var key = String(item.id || '').trim() + '|' + String(item.folderId || '').trim();
              if (!key || key === '|') return;
              sceneViewMap[key] = normalizeViewerSceneView(item.view, state.viewGlobal);
            });
            state.scenes = (state.scenes || []).map(function(sceneItem) {
              var key = String(sceneItem && sceneItem.id || '').trim() + '|' + String(sceneItem && sceneItem.folderId || '').trim();
              sceneItem.view = normalizeViewerSceneView(sceneViewMap[key] || (sceneItem && sceneItem.view), state.viewGlobal);
              return sceneItem;
            });
            if (payload.activeSceneId) state.activeSceneId = String(payload.activeSceneId || '').trim();
            if (payload.activeFolderId) state.activeFolderId = String(payload.activeFolderId || '').trim();
            var shouldPreviewViewDraft = payload.editorViewGuideVisible === true;
            var newDraftGlobal = shouldPreviewViewDraft ? normalizeViewerViewGlobal(payload.draftViewGlobal || state.viewGlobal) : null;
            var newDraftSceneView = shouldPreviewViewDraft ? normalizeViewerSceneView(payload.draftActiveSceneView, newDraftGlobal || state.viewGlobal) : null;
            
            var forceYaw = null;
            var forcePitch = null;
            var forceFov = null;

            if (shouldPreviewViewDraft && editorViewGuideDraftSceneView && newDraftSceneView) {
              if (editorViewGuideDraftSceneView.yawMin !== newDraftSceneView.yawMin) forceYaw = newDraftSceneView.yawMin;
              else if (editorViewGuideDraftSceneView.yawMax !== newDraftSceneView.yawMax) forceYaw = newDraftSceneView.yawMax;
              if (editorViewGuideDraftSceneView.pitchMin !== newDraftSceneView.pitchMin) forcePitch = newDraftSceneView.pitchMin;
              else if (editorViewGuideDraftSceneView.pitchMax !== newDraftSceneView.pitchMax) forcePitch = newDraftSceneView.pitchMax;
            }
            if (shouldPreviewViewDraft && editorViewGuideDraftGlobal && newDraftGlobal) {
              if (editorViewGuideDraftGlobal.minFov !== newDraftGlobal.minFov) forceFov = newDraftGlobal.minFov;
              else if (editorViewGuideDraftGlobal.defaultFov !== newDraftGlobal.defaultFov) forceFov = newDraftGlobal.defaultFov;
              else if (editorViewGuideDraftGlobal.maxFov !== newDraftGlobal.maxFov) forceFov = newDraftGlobal.maxFov;
            }

            editorViewGuideDraftGlobal = newDraftGlobal;
            editorViewGuideDraftSceneView = newDraftSceneView;
            setEditorViewGuideVisible(shouldPreviewViewDraft);
            
            applyCurrentSceneViewSettings(state, {
              resetView: false,
              previewViewGlobal: editorViewGuideDraftGlobal,
              previewSceneView: editorViewGuideDraftSceneView
            });

            if (shouldPreviewViewDraft && view) {
              var p = {};
              if (forceYaw !== null) p.yaw = degToRad(forceYaw);
              if (forcePitch !== null) p.pitch = degToRad(forcePitch);
              if (forceYaw !== null || forcePitch !== null) {
                view.setParameters(p);
              }
              if (forceFov !== null) {
                view.setFov(degToRad(forceFov));
              }
            }
            return;
          }
          if (payload.type === 'panorama_subtitle_visibility_update') {
            setEditorSubtitleVisibilityEnabled(payload.visible === true);
            return;
          }
          if (payload.type === 'panorama_subtitles_update') {
            var state = getSceneSelectorState();
            var newSubtitles = normalizeViewerSubtitles(payload.subtitles);
            var newDisplayMode = normalizeViewerSubtitleGlobalDisplayMode(payload.subtitleDisplayMode, newSubtitles);
            var newScrollSpeed = normalizeViewerSubtitleScrollSpeed(payload.subtitleScrollSpeed, newSubtitles);
            var newDuration = normalizeViewerSubtitleDuration(payload.subtitleDuration, newSubtitles);
            var newPreviewSubtitleId = String(payload.previewSubtitleId || '').trim();
            if (JSON.stringify(state.subtitles) === JSON.stringify(newSubtitles) &&
                state.subtitleDisplayMode === newDisplayMode &&
                state.subtitleScrollSpeed === newScrollSpeed &&
                state.subtitleDuration === newDuration &&
                String(state.previewSubtitleId || '').trim() === newPreviewSubtitleId) {
              return;
            }
            state.subtitles = newSubtitles;
            state.subtitleDisplayMode = newDisplayMode;
            state.subtitleScrollSpeed = newScrollSpeed;
            state.subtitleDuration = newDuration;
            state.previewSubtitleId = newPreviewSubtitleId;
            renderViewerSubtitles(state, true);
            return;
          }
          if (payload.type === 'panorama_hotspot_show_name_preview') {
            previewHotspotShowNameState(payload);
            return;
          }
          if (payload.type === 'panorama_focus_hotspot') {
            focusHotspotFromEditorMessage(payload);
            return;
          }
          if (payload.type === 'panorama_clear_hotspot_focus') {
            setActiveEditorHotspot('');
            return;
          }
          if (payload.type === 'panorama_request_pose') {
            var nonce = String(payload.nonce || '');
            if (!nonce) return;
            try {
              var viewportWidth = panoEl ? Number(panoEl.clientWidth || 0) : 0;
              var viewportHeight = panoEl ? Number(panoEl.clientHeight || 0) : 0;
              var pose = {
                type: 'panorama_view_pose_reply',
                nonce: nonce,
                yaw: view && typeof view.yaw === 'function' ? Number(view.yaw()) : 0,
                pitch: view && typeof view.pitch === 'function' ? Number(view.pitch()) : 0,
                vfov: view && typeof view.fov === 'function' ? Number(view.fov()) : 0,
                viewportWidth: viewportWidth > 0 ? viewportWidth : Number(window.innerWidth || 0),
                viewportHeight: viewportHeight > 0 ? viewportHeight : Number(window.innerHeight || 0)
              };
              if (event.source && typeof event.source.postMessage === 'function') {
                event.source.postMessage(pose, '*');
              }
            } catch (e) {}
          }
        });

        document.addEventListener('mousedown', function() {
          postEditorCloseAllMenus();
        }, true);
        document.addEventListener('contextmenu', function() {
          postEditorCloseAllMenus();
        }, true);

        var statsEl = document.getElementById('stats');
        var fovEl = document.getElementById('fov-display');
        var orientEl = document.getElementById('orient-meta');
        var orientYawEl = document.getElementById('orient-yaw');
        var orientPitchEl = document.getElementById('orient-pitch');
        var orientRollEl = document.getElementById('orient-roll');
        var absAlphaEl = document.getElementById('abs-alpha');
        var absBetaEl = document.getElementById('abs-beta');
        var absGammaEl = document.getElementById('abs-gamma');
        var screenOrientEl = document.getElementById('screen-orient');
        var lastDeviceOrientation = null;
        var loadedTiles = new Set();
        var pendingTiles = new Set();
        var lockedDiagonalFov = null;
        var lastFovForLock = null;
        var hudUpdateRaf = null;

        function getViewportAspectRatio() {
          var w = 0;
          var h = 0;
          if (panoEl && panoEl.getBoundingClientRect) {
            var r = panoEl.getBoundingClientRect();
            w = r.width;
            h = r.height;
          }
          if (!(w > 0 && h > 0) && window.visualViewport) {
            w = window.visualViewport.width;
            h = window.visualViewport.height;
          }
          if (!(w > 0 && h > 0)) {
            w = window.innerWidth;
            h = window.innerHeight;
          }
          if (!(w > 0 && h > 0)) {
            return 1;
          }
          return w / h;
        }

        function diagonalFovFromVfov(vfov, aspect) {
          return 2 * Math.atan(Math.tan(vfov / 2) * Math.sqrt(1 + aspect * aspect));
        }

        function vfovFromDiagonalFov(dfov, aspect) {
          return 2 * Math.atan(Math.tan(dfov / 2) / Math.sqrt(1 + aspect * aspect));
        }

        function syncLockedDiagonalFromCurrentFov() {
          if (!view || typeof view.fov !== 'function') {
            return;
          }
          var a = getViewportAspectRatio();
          var vfov = view.fov();
          if (!isFinite(vfov) || !isFinite(a) || a <= 0) {
            return;
          }
          lockedDiagonalFov = diagonalFovFromVfov(vfov, a);
          lastFovForLock = vfov;
        }

        function applyLockedDiagonalFov() {
          if (!view || typeof view.fov !== 'function' || typeof view.setFov !== 'function') {
            return;
          }
          var a = getViewportAspectRatio();
          if (!isFinite(a) || a <= 0) {
            return;
          }
          if (!lockedDiagonalFov || !isFinite(lockedDiagonalFov)) {
            syncLockedDiagonalFromCurrentFov();
            return;
          }
          var targetVfov = vfovFromDiagonalFov(lockedDiagonalFov, a);
          if (!isFinite(targetVfov)) {
            return;
          }
          var clamped = targetVfov;
          if (isFinite(minFov) && isFinite(maxFov)) {
            clamped = Math.max(minFov, Math.min(maxFov, targetVfov));
          }
          if (Math.abs(clamped - view.fov()) > 1e-7) {
            view.setFov(clamped);
          }
        }

        function normalizeDeg(v) {
          var n = v % 360;
          if (n > 180) n -= 360;
          if (n < -180) n += 360;
          return n;
        }

        function normalizeScreenOrientationDeg(v) {
          if (!isFinite(v)) {
            return 0;
          }
          var n = v % 360;
          if (n < 0) n += 360;
          if (n === 360) n = 0;
          if (n === 90 || n === 180 || n === 270 || n === 0) {
            return n;
          }
          return Math.round(n / 90) * 90 % 360;
        }

        function getScreenOrientationDeg() {
          var deg = null;
          if (window.screen && window.screen.orientation) {
            var o = window.screen.orientation;
            if (typeof o.angle === 'number' && isFinite(o.angle)) {
              deg = o.angle;
            } else if (typeof o.type === 'string') {
              if (o.type.indexOf('portrait-primary') >= 0) deg = 0;
              else if (o.type.indexOf('portrait-secondary') >= 0) deg = 180;
              else if (o.type.indexOf('landscape-primary') >= 0) deg = 90;
              else if (o.type.indexOf('landscape-secondary') >= 0) deg = 270;
            }
          }
          if (deg === null && typeof window.orientation === 'number' && isFinite(window.orientation)) {
            deg = window.orientation;
          }
          if (deg === null) {
            deg = window.innerWidth > window.innerHeight ? 90 : 0;
          }
          return normalizeScreenOrientationDeg(deg);
        }

        function normalizeRadSigned(v) {
          var twoPi = 2 * Math.PI;
          var n = (v + Math.PI) % twoPi;
          if (n < 0) n += twoPi;
          return n - Math.PI;
        }

        function unwrapRadNear(v, ref) {
          if (!isFinite(v) || !isFinite(ref)) {
            return v;
          }
          return ref + normalizeRadSigned(v - ref);
        }

        function correctEulerFlip(current, previous) {
          if (!previous || previous.yaw == null || previous.pitch == null || previous.roll == null) {
            return;
          }
          var dy = normalizeRadSigned(current.yaw - previous.yaw);
          var dr = normalizeRadSigned(current.roll - previous.roll);
          var dp = current.pitch - previous.pitch;
          if (Math.abs(current.pitch) > 1.1 && Math.abs(dr) > 1.5) {
            current.yaw += Math.PI;
            current.roll += Math.PI;
            return;
          }
          if ((dy * dy + dr * dr) > (2.0 * 2.0) && Math.abs(dp) < 0.75) {
            current.yaw += Math.PI;
            current.roll += Math.PI;
          }
        }

        function isTabletLikeDevice() {
          var hasTouch = typeof navigator.maxTouchPoints === 'number' ? navigator.maxTouchPoints > 0 : ('ontouchstart' in window);
          var shortSide = Math.min(window.screen && window.screen.width ? window.screen.width : window.innerWidth, window.screen && window.screen.height ? window.screen.height : window.innerHeight);
          var userAgent = navigator.userAgent || '';
          var isTabletUa = /iPad|Tablet|Nexus 7|Nexus 9|SM-T|Lenovo TB|Mi Pad/i.test(userAgent);
          return isTabletUa || (hasTouch && shortSide >= 768);
        }

        function getPhoneScreenRollOffsetRad(orientDeg) {
          if (orientDeg === 90) {
            return -Math.PI / 2;
          }
          if (orientDeg === 270) {
            return Math.PI / 2;
          }
          if (orientDeg === 180) {
            return Math.PI;
          }
          return 0;
        }

        function getScreenRollOffsetRad(orientDeg) {
          if (isTabletLikeDevice()) {
            if (orientDeg === 0) return -Math.PI / 2;
            if (orientDeg === 90) return 0;
            if (orientDeg === 180) return Math.PI / 2;
            if (orientDeg === 270) return Math.PI;
            return 0;
          }
          return getPhoneScreenRollOffsetRad(orientDeg);
        }

        function updateAbsoluteOrientation(data) {
          if (!data) {
            return;
          }
          lastDeviceOrientation = {
            alpha: normalizeDeg(data.alpha || 0),
            beta: normalizeDeg(data.beta || 0),
            gamma: normalizeDeg(data.gamma || 0)
          };
          if (debugMode) {
            scheduleHudUpdate();
          }
        }
        if (debugMode && 'DeviceOrientationEvent' in window) {
          window.addEventListener('deviceorientation', updateAbsoluteOrientation, true);
        }

        function renderHud() {
          hudUpdateRaf = null;
          if (!debugMode) {
            return;
          }
          var vfovRad = view.fov();
          var fov = vfovRad * 180 / Math.PI;
          if (fovEl) {
            fovEl.textContent = fov.toFixed(1);
          }
          if (lastFovForLock === null || Math.abs(vfovRad - lastFovForLock) > 1e-7) {
            lockedDiagonalFov = diagonalFovFromVfov(vfovRad, getViewportAspectRatio());
            lastFovForLock = vfovRad;
          }
          
          if (orientEl) {
            var yaw = normalizeDeg(view.yaw() * 180 / Math.PI);
            var pitch = view.pitch() * 180 / Math.PI;
            var roll = view.roll() * 180 / Math.PI;
            if (orientYawEl) orientYawEl.textContent = t('yaw') + ':' + yaw.toFixed(1) + '°';
            if (orientPitchEl) orientPitchEl.textContent = t('pitch') + ':' + pitch.toFixed(1) + '°';
            if (orientRollEl) orientRollEl.textContent = t('roll') + ':' + roll.toFixed(1) + '°';
            if (lastDeviceOrientation) {
              if (absAlphaEl) absAlphaEl.textContent = t('yaw') + ':' + lastDeviceOrientation.alpha.toFixed(1) + '°';
              if (absBetaEl) absBetaEl.textContent = t('pitch') + ':' + lastDeviceOrientation.beta.toFixed(1) + '°';
              if (absGammaEl) absGammaEl.textContent = t('roll') + ':' + lastDeviceOrientation.gamma.toFixed(1) + '°';
            } else {
              if (absAlphaEl) absAlphaEl.textContent = t('yaw') + ':--';
              if (absBetaEl) absBetaEl.textContent = t('pitch') + ':--';
              if (absGammaEl) absGammaEl.textContent = t('roll') + ':--';
            }
            if (screenOrientEl) {
              screenOrientEl.textContent = t('orientation') + ':' + getScreenOrientationDeg() + '°';
            }
          }
        }
        function scheduleHudUpdate() {
          if (!debugMode) {
            return;
          }
          if (hudUpdateRaf !== null) {
            return;
          }
          hudUpdateRaf = requestAnimationFrame(renderHud);
        }
        if (debugMode) {
          view.addEventListener('change', scheduleHudUpdate);
          scheduleHudUpdate();
        }
        view.addEventListener('change', scheduleHotspotWorldUpRotation);
        view.addEventListener('change', scheduleViewGuideUpdate);

        // Button Controls
        var fullscreenBtn = document.getElementById('btn-fullscreen');
        var fullscreenIconPath = document.getElementById('btn-fullscreen-icon-path');
        var fullscreenEnterIcon = 'M9 3H3v6h2V6.41l3.29 3.3 1.42-1.42L6.41 5H9V3zm6 0v2h2.59l-3.3 3.29 1.42 1.42L19 6.41V9h2V3h-6zM3 15v6h6v-2H6.41l3.3-3.29-1.42-1.42L5 17.59V15H3zm18 0h-2v2.59l-3.29-3.3-1.42 1.42L17.59 19H15v2h6v-6z';
        var fullscreenExitIcon = 'M9 9H3V7h2.59L3 4.41 4.41 3 7 5.59V3h2v6zm6 0V3h2v2.59L19.59 3 21 4.41 18.41 7H21v2h-6zm-6 6v6H7v-2.59L4.41 21 3 19.59 5.59 17H3v-2h6zm6 0h6v2h-2.59L21 19.59 19.59 21 17 18.41V21h-2v-6z';
        var buttonPanState = null;
        var buttonPanThreshold = 6;

        function getHorizontalFovFromVertical(vfov, aspect) {
          return 2 * Math.atan(Math.tan(vfov / 2) * aspect);
        }

        function startButtonPan(event) {
          if (!view || typeof view.yaw !== 'function' || typeof view.pitch !== 'function') {
            return;
          }
          if (event.button != null && event.button !== 0) {
            return;
          }
          buttonPanState = {
            button: event.currentTarget,
            pointerId: event.pointerId,
            startX: event.clientX,
            startY: event.clientY,
            startYaw: view.yaw(),
            startPitch: view.pitch(),
            startFov: view.fov(),
            moved: false
          };
          event.currentTarget.dataset.dragSuppressClick = '';
          if (event.currentTarget.setPointerCapture && event.pointerId != null) {
            try {
              event.currentTarget.setPointerCapture(event.pointerId);
            } catch (e) {}
          }
        }

        function moveButtonPan(event) {
          if (!buttonPanState) {
            return;
          }
          if (event.pointerId != null && buttonPanState.pointerId != null && event.pointerId !== buttonPanState.pointerId) {
            return;
          }
          var dx = event.clientX - buttonPanState.startX;
          var dy = event.clientY - buttonPanState.startY;
          if (!buttonPanState.moved) {
            if ((dx * dx + dy * dy) < buttonPanThreshold * buttonPanThreshold) {
              return;
            }
            buttonPanState.moved = true;
            buttonPanState.button.dataset.dragSuppressClick = '1';
            onUserInteractionStart();
            scheduleAutorotateResume();
          }
          var aspect = getViewportAspectRatio();
          var width = panoEl.clientWidth || window.innerWidth || 1;
          var height = panoEl.clientHeight || window.innerHeight || 1;
          var vfov = buttonPanState.startFov;
          var hfov = getHorizontalFovFromVertical(vfov, aspect);
          var nextYaw = buttonPanState.startYaw - (dx / width) * hfov;
          var nextPitch = buttonPanState.startPitch + (dy / height) * vfov;
          if (typeof view.setYaw === 'function') {
            view.setYaw(nextYaw);
          }
          if (typeof view.setPitch === 'function') {
            view.setPitch(nextPitch);
          }
          if (debugMode) {
            scheduleHudUpdate();
          }
          event.preventDefault();
        }

        function endButtonPan(event) {
          if (!buttonPanState) {
            return;
          }
          var activeState = buttonPanState;
          buttonPanState = null;
          if (activeState.button && activeState.button.releasePointerCapture && activeState.pointerId != null) {
            try {
              activeState.button.releasePointerCapture(activeState.pointerId);
            } catch (e) {}
          }
          if (activeState.moved) {
            onUserInteractionEnd();
            event.preventDefault();
            setTimeout(function() {
              if (activeState.button) {
                activeState.button.dataset.dragSuppressClick = '';
              }
            }, 0);
          } else if (activeState.button) {
            activeState.button.dataset.dragSuppressClick = '';
          }
        }

        document.querySelectorAll('.control-btn').forEach(function(btn) {
          btn.addEventListener('pointerdown', startButtonPan, { passive: true });
          btn.addEventListener('pointermove', moveButtonPan, { passive: false });
          btn.addEventListener('pointerup', endButtonPan, { passive: false });
          btn.addEventListener('pointercancel', endButtonPan, { passive: false });
          btn.addEventListener('click', function(event) {
            if (btn.dataset.dragSuppressClick === '1') {
              event.preventDefault();
              event.stopImmediatePropagation();
              btn.dataset.dragSuppressClick = '';
            }
          }, true);
        });

        function updateFullscreenButtonIcon() {
          var isFullscreen = !!(document.fullscreenElement || document.webkitFullscreenElement || document.msFullscreenElement);
          if (fullscreenIconPath) {
            fullscreenIconPath.setAttribute('d', isFullscreen ? fullscreenExitIcon : fullscreenEnterIcon);
          }
        }

        fullscreenBtn.addEventListener('click', function() {
          if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen();
          } else {
            if (document.exitFullscreen) {
              document.exitFullscreen();
            }
          }
        });
        document.addEventListener('fullscreenchange', updateFullscreenButtonIcon);
        document.addEventListener('webkitfullscreenchange', updateFullscreenButtonIcon);
        document.addEventListener('MSFullscreenChange', updateFullscreenButtonIcon);
        updateFullscreenButtonIcon();

        var autorotate = Marzipano.autorotate({
          yawSpeed: 0.03,
          targetPitch: 0,
          targetFov: defaultFov
        });
        var isAutorotating = false;
        var autorotateBtn = document.getElementById('btn-autorotate');
        var musicBtn = document.getElementById('btn-music');
        var gyroBtn = document.getElementById('btn-gyro');
        var resumeAutorotateTimer = null;
        var zoomAnimationFrame = null;
        var zoomDurationMs = 240;
        var idleDelayMs = 1800;
        var gyroEnabled = false;
        var gyroMethod = null;
        var autorotateStateBeforeGyro = null;
        var recenterPitchTimer = null;
        var pitchRecenterFrame = null;
        var pitchRecenterDurationMs = 520;
        var pitchRecenterDelayMs = 140;
        var userInteracting = false;
        var lastGyroPose = null;
        
        function toggleAutorotate() {
          if (isAutorotating) {
            viewer.stopMovement();
            viewer.setIdleMovement(Infinity);
            if (resumeAutorotateTimer !== null) {
              clearTimeout(resumeAutorotateTimer);
              resumeAutorotateTimer = null;
            }
            if (autorotateBtn) {
              autorotateBtn.classList.remove('is-active');
            }
            stopControlIconSpin('autorotate');
            isAutorotating = false;
          } else {
            viewer.startMovement(autorotate);
            viewer.setIdleMovement(idleDelayMs, autorotate);
            if (autorotateBtn) {
              autorotateBtn.classList.add('is-active');
            }
            startControlIconSpin('autorotate', autorotateBtn, 180);
            isAutorotating = true;
          }
        }
        autorotateBtn.addEventListener('click', toggleAutorotate);
        if (musicBtn) {
          musicBtn.addEventListener('click', function() {
            toggleBackgroundMusicPlaybackPreference();
          });
        }
        ['pointerdown', 'mousedown', 'touchstart', 'click'].forEach(function(evt) {
          if (panoEl) {
            panoEl.addEventListener(evt, tryResumeBackgroundMusicAfterUserGesture, { passive: true, capture: true });
          }
          window.addEventListener(evt, tryResumeBackgroundMusicAfterUserGesture, { passive: true, capture: true });
        });
        window.addEventListener('keydown', tryResumeBackgroundMusicAfterUserGesture, { capture: true });

        function scheduleAutorotateResume() {
          if (!isAutorotating) {
            return;
          }
          viewer.stopMovement();
          viewer.setIdleMovement(Infinity);
          if (resumeAutorotateTimer !== null) {
            clearTimeout(resumeAutorotateTimer);
          }
          resumeAutorotateTimer = setTimeout(function () {
            if (!isAutorotating) {
              return;
            }
            viewer.startMovement(autorotate);
            viewer.setIdleMovement(idleDelayMs, autorotate);
            resumeAutorotateTimer = null;
          }, idleDelayMs);
        }

        ['mousedown', 'touchstart', 'wheel', 'pointerdown'].forEach(function (evt) {
          panoEl.addEventListener(evt, scheduleAutorotateResume, { passive: true });
        });

        function cancelPitchRecenter() {
          if (recenterPitchTimer !== null) {
            clearTimeout(recenterPitchTimer);
            recenterPitchTimer = null;
          }
          if (pitchRecenterFrame !== null) {
            cancelAnimationFrame(pitchRecenterFrame);
            pitchRecenterFrame = null;
          }
        }

        function animatePitchToAbsolute() {
          if (!gyroEnabled || userInteracting || !view || typeof view.pitch !== 'function' || typeof view.setPitch !== 'function') {
            return;
          }
          if (!lastGyroPose || !isFinite(lastGyroPose.pitch)) {
            return;
          }
          var startPitch = view.pitch();
          var targetPitch = lastGyroPose.pitch;
          if (!isFinite(startPitch) || !isFinite(targetPitch) || Math.abs(targetPitch - startPitch) < 0.0005) {
            return;
          }
          var startTs = null;
          if (pitchRecenterFrame !== null) {
            cancelAnimationFrame(pitchRecenterFrame);
            pitchRecenterFrame = null;
          }
          function step(ts) {
            if (!gyroEnabled || userInteracting) {
              pitchRecenterFrame = null;
              return;
            }
            if (startTs === null) {
              startTs = ts;
            }
            var p = Math.min(1, (ts - startTs) / pitchRecenterDurationMs);
            var k = easeInOutCubic(p);
            view.setPitch(startPitch + (targetPitch - startPitch) * k);
            if (p < 1) {
              pitchRecenterFrame = requestAnimationFrame(step);
            } else {
              pitchRecenterFrame = null;
            }
          }
          pitchRecenterFrame = requestAnimationFrame(step);
        }

        function schedulePitchRecenter() {
          if (!gyroEnabled) {
            return;
          }
          if (recenterPitchTimer !== null) {
            clearTimeout(recenterPitchTimer);
          }
          recenterPitchTimer = setTimeout(function () {
            recenterPitchTimer = null;
            animatePitchToAbsolute();
          }, pitchRecenterDelayMs);
        }

        function onUserInteractionStart() {
          userInteracting = true;
          document.body.classList.add('is-panning');
          cancelPitchRecenter();
        }

        function onUserInteractionEnd() {
          userInteracting = false;
          document.body.classList.remove('is-panning');
          schedulePitchRecenter();
        }

        ['mousedown', 'touchstart', 'pointerdown'].forEach(function (evt) {
          panoEl.addEventListener(evt, onUserInteractionStart, { passive: true });
        });
        
        // 显式阻止全景容器上的移动端默认滚动行为，确保拖拽顺滑
         panoEl.addEventListener('touchmove', function(e) {
           e.preventDefault();
         }, { passive: false });
         
         // 阻止页面级触摸手势：拖动/双指缩放都不应作用于整页，只允许作用于全景内部交互
          window.addEventListener('touchmove', function(e) {
            // 热点弹窗正文保留单指竖向滚动；其余情况全部阻止页面默认行为
            if (e.target.closest('.viewer-hotspot-modal__body') && e.touches.length <= 1) {
              return;
            }
            if (e.cancelable) {
              e.preventDefault();
            }
          }, { passive: false });
          // iOS Safari 兜底：阻止 gesture 触发整页缩放
          ['gesturestart', 'gesturechange', 'gestureend'].forEach(function(evt) {
            window.addEventListener(evt, function(e) {
              if (e.cancelable) {
                e.preventDefault();
              }
            }, { passive: false });
          });
        ['mouseup', 'touchend', 'touchcancel', 'pointerup', 'pointercancel'].forEach(function (evt) {
          window.addEventListener(evt, onUserInteractionEnd, { passive: true });
        });
        panoEl.addEventListener('wheel', function () {
          cancelPitchRecenter();
          schedulePitchRecenter();
        }, { passive: true });

        function DeviceOrientationControlMethod() {
          this._dynamics = {
            yaw: new Marzipano.Dynamics({ friction: 12 }),
            pitch: new Marzipano.Dynamics({ friction: 12 }),
            roll: new Marzipano.Dynamics({ friction: 12 })
          };
          this._deviceOrientationHandler = this._handleData.bind(this);
          this._previous = {};
          this._current = {};
          this._tmp = {};
          this._getPitchCallbacks = [];
          this._calibration = { yaw: 0 };
          this._pitchLock = false;
          this._lastOrientDeg = undefined;
          this._syncUntilTs = 0;
          if (window.DeviceOrientationEvent) {
            window.addEventListener('deviceorientation', this._deviceOrientationHandler);
          }
        }

        Marzipano.dependencies.eventEmitter(DeviceOrientationControlMethod);

        DeviceOrientationControlMethod.prototype.destroy = function() {
          this._dynamics = null;
          if (window.DeviceOrientationEvent) {
            window.removeEventListener('deviceorientation', this._deviceOrientationHandler);
          }
          this._deviceOrientationHandler = null;
          this._previous = null;
          this._current = null;
          this._tmp = null;
          this._getPitchCallbacks = null;
        };

        DeviceOrientationControlMethod.prototype.getPitchAndRoll = function(cb) {
          this._getPitchCallbacks.push(cb);
        };

        DeviceOrientationControlMethod.prototype.calibrateHorizontal = function(yaw) {
          this._calibration.yaw = yaw != null ? yaw : (this._current.yaw || 0);
        };

        DeviceOrientationControlMethod.prototype._handleData = function(data) {
          var previous = this._previous;
          var current = this._current;
          var tmp = this._tmp;
          lastDeviceOrientation = {
            alpha: normalizeDeg(data.alpha || 0),
            beta: normalizeDeg(data.beta || 0),
            gamma: normalizeDeg(data.gamma || 0)
          };
          var orientDeg = getScreenOrientationDeg();
          if (this._lastOrientDeg !== undefined && this._lastOrientDeg !== orientDeg) {
            this._syncUntilTs = Date.now() + 500;
          }
          this._lastOrientDeg = orientDeg;

          var alpha = data.alpha || 0;
          var beta  = data.beta  || 0;
          var gamma = data.gamma || 0;
          var yaw = alpha;
          var pitch = -beta;
          var roll = -gamma;

          tmp.yaw   = Marzipano.util.degToRad(yaw);
          tmp.pitch = Marzipano.util.degToRad(pitch);
          tmp.roll  = Marzipano.util.degToRad(roll);

          rotateEuler(tmp, current);
          current.roll += getScreenRollOffsetRad(orientDeg);

          if (this._syncUntilTs && Date.now() < this._syncUntilTs) {
            this._previous = {};
            this._pitchLock = false;
            this._poleFixActive = false;
            this._poleFixProgress = 0;
            this.calibrateHorizontal(current.yaw);
            current.yaw = 0;

            if (typeof view !== 'undefined' && view && typeof view.setParameters === 'function') {
              view.setParameters({
                pitch: current.pitch,
                roll: -current.roll
              });
            }

            this._getPitchCallbacks.forEach(function(callback) {
              callback(null, { yaw: current.yaw, pitch: current.pitch, roll: current.roll });
            });
            this._getPitchCallbacks.length = 0;

            previous.yaw = current.yaw;
            previous.pitch = current.pitch;
            previous.roll = current.roll;

            lastGyroPose = { yaw: current.yaw, pitch: current.pitch, roll: current.roll };
            return;
          }

          current.yaw -= this._calibration.yaw;
            if (previous.yaw != null && previous.pitch != null && previous.roll != null) {
              var absPitch = Math.abs(current.pitch);
            
              if (this._pitchLock) {
                if (absPitch < 0.9) {
                  this._pitchLock = false;
                }
              } else {
                if (absPitch > 1.2) {
                  this._pitchLock = true;
                }
              }
            
              if (this._pitchLock) {
                current.yaw   = unwrapRadNear(current.yaw, previous.yaw);
                current.pitch = unwrapRadNear(current.pitch, previous.pitch);
                current.roll  = unwrapRadNear(current.roll, previous.roll);
                
                // ====== ⭐ 在这里加：检测穿越极点 ======
                var prevPitch = previous.pitch;
                var currPitch = current.pitch;
                
                // 防止重复触发
                if (!this._poleFixActive) {
                  if (Math.abs(prevPitch) > 1.4 && Math.abs(currPitch) > 1.4) {
                    if (prevPitch * currPitch < 0) {
                      this._poleFixActive = true;
                      this._poleFixProgress = 0;
                    }
                  }
                }
              } else {
                correctEulerFlip(current, previous);
              }
            }

          this._getPitchCallbacks.forEach(function(callback) {
            callback(null, { yaw: current.yaw, pitch: current.pitch, roll: current.roll });
          });
          this._getPitchCallbacks.length = 0;

          if (previous.yaw != null && previous.pitch != null && previous.roll != null) {
            current.yaw = unwrapRadNear(current.yaw, previous.yaw);
            current.roll = unwrapRadNear(current.roll, previous.roll);

            var filterShake = function(delta) {
              var absD = Math.abs(delta);
              if (absD < 0.0003) return 0; // 仅过滤极其微小的底层静止底噪
              return delta; // 只要动了就 1:1 跟手，消除拉扯感
            };

            var dy = filterShake(current.yaw - previous.yaw);
            var dp = filterShake(current.pitch - previous.pitch);
            var dr = filterShake(current.roll - previous.roll);

            current.yaw = previous.yaw + dy;
            current.pitch = previous.pitch + dp;
            current.roll = previous.roll + dr;

            this._dynamics.yaw.offset = -dy;
            this._dynamics.pitch.offset = dp;
            this._dynamics.roll.offset = dr;

            this.emit('parameterDynamics', 'yaw', this._dynamics.yaw);
            this.emit('parameterDynamics', 'pitch', this._dynamics.pitch);
            this.emit('parameterDynamics', 'roll', this._dynamics.roll);
          }

          if (!lastGyroPose) {
            lastGyroPose = { yaw: current.yaw, pitch: current.pitch, roll: current.roll };
          } else {
            lastGyroPose.yaw = current.yaw;
            lastGyroPose.pitch = current.pitch;
            lastGyroPose.roll = current.roll;
          }

          previous.yaw = current.yaw;
          previous.pitch = current.pitch;
          previous.roll = current.roll;
        };

        function rotateEuler(euler, result) {
          var heading;
          var bank;
          var attitude;
          var ch = Math.cos(euler.yaw);
          var sh = Math.sin(euler.yaw);
          var ca = Math.cos(euler.pitch);
          var sa = Math.sin(euler.pitch);
          var cb = Math.cos(euler.roll);
          var sb = Math.sin(euler.roll);
          var matrix = [
            sh * sb - ch * sa * cb, -ch * ca, ch * sa * sb + sh * cb,
            ca * cb, -sa, -ca * sb,
            sh * sa * cb + ch * sb, sh * ca, -sh * sa * sb + ch * cb
          ];
          if (matrix[3] > 0.9999) {
            heading = Math.atan2(matrix[2], matrix[8]);
            attitude = Math.PI / 2;
            bank = 0;
          } else if (matrix[3] < -0.9999) {
            heading = Math.atan2(matrix[2], matrix[8]);
            attitude = -Math.PI / 2;
            bank = 0;
          } else {
            heading = Math.atan2(-matrix[6], matrix[0]);
            bank = Math.atan2(-matrix[5], matrix[4]);
            attitude = Math.asin(matrix[3]);
          }
          result.yaw = heading;
          result.pitch = attitude;
          result.roll = bank;
        }

        function setGyroEnabled(enabled) {
          gyroEnabled = enabled;
          writeGyroEnabledToStorage(gyroEnabled);
          cancelPitchRecenter();
          userInteracting = false;
          if (enabled) {
            autorotateStateBeforeGyro = isAutorotating;
            if (isAutorotating) {
              toggleAutorotate();
            }
            if (autorotateBtn) {
              autorotateBtn.style.display = 'none';
            }
            if (!gyroMethod) {
              gyroMethod = new DeviceOrientationControlMethod();
              controls.registerMethod('deviceOrientation', gyroMethod);
            }
            gyroMethod.getPitchAndRoll(function(err, data) {
              if (!err) {
                gyroMethod.calibrateHorizontal(data.yaw);
                // Lock panorama center to real world horizon:
                // Set initial view pitch/roll to match device's absolute orientation
                view.setParameters({
                  pitch: data.pitch,
                  roll: - data.roll
                });
                
                // Extra sync for initial drift
                gyroMethod._syncUntilTs = Date.now() + 100;
              }
            });
            gyroMethod._previous = {};
            gyroMethod._calibration = { yaw: 0 };
            gyroMethod._pitchLock = false;
            gyroMethod._lastOrientDeg = undefined;
            gyroMethod._syncUntilTs = 0;
            controls.enableMethod('deviceOrientation');
            gyroBtn.style.background = '#0b57d0';
            scheduleHudUpdate();
          } else {
            controls.disableMethod('deviceOrientation');
            view.setRoll(0);
            gyroBtn.style.background = '';
            if (autorotateBtn) {
              autorotateBtn.style.display = '';
            }
            if (autorotateStateBeforeGyro) {
              if (!isAutorotating) {
                toggleAutorotate();
              }
            } else {
              viewer.stopMovement();
              viewer.setIdleMovement(Infinity);
              if (resumeAutorotateTimer !== null) {
                clearTimeout(resumeAutorotateTimer);
                resumeAutorotateTimer = null;
              }
              isAutorotating = false;
            }
            autorotateStateBeforeGyro = null;
          }
        }

        async function toggleGyro() {
          if (!gyroBtn) {
            return;
          }
          if (!('DeviceOrientationEvent' in window)) {
            gyroBtn.style.background = '#8b0000';
            gyroBtn.title = t('gyro_not_supported');
            return;
          }
          if (gyroEnabled) {
            setGyroEnabled(false);
            return;
          }
          if (typeof DeviceOrientationEvent.requestPermission === 'function') {
            try {
              var perm = await DeviceOrientationEvent.requestPermission();
              if (perm !== 'granted') {
                return;
              }
            } catch (e) {
              return;
            }
          }
          setGyroEnabled(true);
        }

        if (gyroBtn) {
          gyroBtn.addEventListener('click', function () {
            toggleGyro();
          });
        }
        if (persistedAutorotate === true && autorotateBtn && !isAutorotating) {
          toggleAutorotate();
        }
        if (persistedGyro === true && gyroBtn && ('DeviceOrientationEvent' in window) && !gyroEnabled) {
          if (typeof DeviceOrientationEvent.requestPermission !== 'function') {
            setGyroEnabled(true);
          } else {
            DeviceOrientationEvent.requestPermission().then(function(perm) {
              if (perm === 'granted' && !gyroEnabled) {
                setGyroEnabled(true);
              }
            }).catch(function() {
              var retryOnce = function() {
                document.removeEventListener('pointerup', retryOnce, true);
                DeviceOrientationEvent.requestPermission().then(function(perm) {
                  if (perm === 'granted' && !gyroEnabled) {
                    setGyroEnabled(true);
                  }
                }).catch(function() {});
              };
              document.addEventListener('pointerup', retryOnce, true);
            });
          }
        }
        window.addEventListener('beforeunload', function() {
          persistBackgroundMusicResumeState(true);
          if (gyroMethod) {
            gyroMethod.destroy();
            gyroMethod = null;
          }
        });

        // Zoom Controls
        var zoomStep = 0.15;
        function easeOutCubic(t) {
          return 1 - Math.pow(1 - t, 3);
        }
        function easeInOutCubic(t) {
          return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
        }
        function animateFovTo(targetFov) {
          var startFov = view.fov();
          var clamped = Math.max(minFov, Math.min(maxFov, targetFov));
          var startTs = null;
          if (zoomAnimationFrame !== null) {
            cancelAnimationFrame(zoomAnimationFrame);
            zoomAnimationFrame = null;
          }
          function step(ts) {
            if (startTs === null) {
              startTs = ts;
            }
            var p = Math.min(1, (ts - startTs) / zoomDurationMs);
            var k = easeOutCubic(p);
            view.setFov(startFov + (clamped - startFov) * k);
            if (p < 1) {
              zoomAnimationFrame = requestAnimationFrame(step);
            } else {
              zoomAnimationFrame = null;
            }
          }
          zoomAnimationFrame = requestAnimationFrame(step);
        }
        document.getElementById('btn-zoom-in').addEventListener('click', function() {
          var currentFov = view.fov();
          animateFovTo(currentFov - zoomStep);
        });

        document.getElementById('btn-zoom-out').addEventListener('click', function() {
          var currentFov = view.fov();
          animateFovTo(currentFov + zoomStep);
        });

        function tileKey(tile) {
          var z = (typeof tile.z !== 'undefined' && tile.z !== null) ? tile.z : 0;
          var x = (typeof tile.x !== 'undefined' && tile.x !== null) ? tile.x : 0;
          var y = (typeof tile.y !== 'undefined' && tile.y !== null) ? tile.y : 0;
          if (mode === 'cube') {
            var f = (typeof tile.face !== 'undefined' && tile.face !== null) ? tile.face : 'f';
            return f + '/' + z + '/' + x + '_' + y;
          }
          return z + '/' + x + '_' + y;
        }

        var layer = scene.layer ? scene.layer() : null;
        var store = layer && layer.textureStore ? layer.textureStore() : null;
        if (store && store.addEventListener) {
          store.addEventListener('textureStartLoad', function (tile) {
            var key = tileKey(tile);
            if (!loadedTiles.has(key)) {
              pendingTiles.add(key);
            }
          });
          store.addEventListener('textureLoad', function (tile) {
            var key = tileKey(tile);
            pendingTiles.delete(key);
            loadedTiles.add(key);
          });
          store.addEventListener('textureError', function (tile) {
            var key = tileKey(tile);
            pendingTiles.delete(key);
          });
          store.addEventListener('textureCancel', function (tile) {
            var key = tileKey(tile);
            pendingTiles.delete(key);
          });
          store.addEventListener('textureUnload', function (tile) {
            var key = tileKey(tile);
            pendingTiles.delete(key);
            loadedTiles.delete(key);
          });
        }

        function updateStats() {
          var levelText = '-';
          if (layer && layer.visibleTiles) {
            var visible = layer.visibleTiles([]);
            if (visible && visible.length > 0 && typeof visible[0].z !== 'undefined' && visible[0].z !== null) {
              levelText = String(visible[0].z);
            }
          }
          statsEl.textContent = t('stats_level') + '：' + levelText + ' / ' + t('stats_loaded') + '：' + loadedTiles.size + ' / ' + t('stats_pending') + '：' + pendingTiles.size;
        }
        if (debugMode) {
          setInterval(updateStats, 500);
          updateStats();
        }
      })();
    </script>
  </body>
</html>
