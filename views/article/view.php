<?php
$articleId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($articleId === 0) {
    $queryString = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
    if ($queryString) {
        parse_str($queryString, $queryParams);
        $articleId = isset($queryParams['id']) ? (int) $queryParams['id'] : 0;
    }
}
$article = null;

if ($articleId > 0 && isset($contentService) && $contentService instanceof \App\WorkbenchContentService) {
    $article = $contentService->getPublicArticleById($articleId);
}

if (!$article) {
    echo '<div class="flex items-center justify-center h-full min-h-screen text-gray-500 text-lg">文章不存在或已被删除</div>';
    return;
}
$articleContentRaw = (string) ($article['article_content'] ?? '');
$articleContentSafe = preg_replace('/<\s*(script|style|iframe|object|embed|link|meta|base|form|input|button|textarea|select)[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $articleContentRaw);
$articleContentSafe = preg_replace('/on[a-z]+\s*=\s*"[^"]*"/i', '', (string) $articleContentSafe);
$articleContentSafe = preg_replace("/on[a-z]+\s*=\s*'[^']*'/i", '', (string) $articleContentSafe);
$articleContentSafe = preg_replace('/on[a-z]+\s*=\s*[^\s>]+/i', '', (string) $articleContentSafe);
$articleContentSafe = preg_replace('/(href|src)\s*=\s*([\'"])\s*javascript:[^\'"]*\2/i', '$1="#"', (string) $articleContentSafe);
$articleContentSafe = strip_tags((string) $articleContentSafe, '<p><br><div><span><strong><b><em><i><u><ul><ol><li><blockquote><pre><code><h1><h2><h3><h4><h5><h6><a><img><table><thead><tbody><tr><th><td><hr>');
?>
<?php include __DIR__ . '/../partials/article_prose_styles.php'; ?>
<div class="max-w-4xl mx-auto w-full p-6 sm:p-10 bg-white min-h-screen">
    <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-6 text-center">
        <?php echo htmlspecialchars((string) $article['article_title'], ENT_QUOTES, 'UTF-8'); ?>
    </h1>
    <div class="tw-article-prose max-w-none text-gray-800">
        <?php echo $articleContentSafe; ?>
    </div>
</div>
