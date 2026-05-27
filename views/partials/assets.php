<script>
(function() {
    var tailwindPrimaryUrl = <?php echo json_encode($tailwindBrowserUrl ?? 'https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var tailwindBackupUrl = <?php echo json_encode($tailwindBrowserBackupUrl ?? '', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var fontAwesomePrimaryBaseUrl = <?php echo json_encode($fontAwesomeBaseUrl ?? 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@7.2.0', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var fontAwesomeBackupBaseUrl = <?php echo json_encode($fontAwesomeBackupBaseUrl ?? '', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

    window.__twTailwindBackupInjected = false;
    window.__twFontAwesomeFallbackApplied = false;
    window.__twFontAwesomeMetadataBaseUrl = fontAwesomePrimaryBaseUrl.replace(/\/$/, '') + '/metadata';

    window.__twLoadTailwindFallback = function() {
        if (!tailwindBackupUrl || tailwindBackupUrl === tailwindPrimaryUrl || window.__twTailwindBackupInjected) {
            return;
        }
        window.__twTailwindBackupInjected = true;
        var fallback = document.createElement('script');
        fallback.src = tailwindBackupUrl;
        document.head.appendChild(fallback);
    };

    window.__twApplyFontAwesomeFallback = function(baseUrl) {
        var normalizedBaseUrl = String(baseUrl || '').replace(/\/$/, '');
        if (!normalizedBaseUrl || normalizedBaseUrl === fontAwesomePrimaryBaseUrl.replace(/\/$/, '') || window.__twFontAwesomeFallbackApplied) {
            return;
        }
        window.__twFontAwesomeFallbackApplied = true;
        window.__twFontAwesomeMetadataBaseUrl = normalizedBaseUrl + '/metadata';

        var allCss = document.createElement('link');
        allCss.rel = 'stylesheet';
        allCss.href = normalizedBaseUrl + '/css/all.min.css';
        document.head.appendChild(allCss);

        var shimsCss = document.createElement('link');
        shimsCss.rel = 'stylesheet';
        shimsCss.href = normalizedBaseUrl + '/css/v4-shims.min.css';
        document.head.appendChild(shimsCss);
    };

})();
</script>
<script src="<?php echo htmlspecialchars($tailwindBrowserUrl ?? 'https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4', ENT_QUOTES, 'UTF-8'); ?>" onerror="window.__twLoadTailwindFallback()"></script>
<link rel="stylesheet" href="<?php echo htmlspecialchars(rtrim((string) ($fontAwesomeBaseUrl ?? 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@7.2.0'), '/') . '/css/all.min.css', ENT_QUOTES, 'UTF-8'); ?>" onerror="window.__twApplyFontAwesomeFallback(<?php echo htmlspecialchars(json_encode($fontAwesomeBackupBaseUrl ?? '', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>)">
<link rel="stylesheet" href="<?php echo htmlspecialchars(rtrim((string) ($fontAwesomeBaseUrl ?? 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@7.2.0'), '/') . '/css/v4-shims.min.css', ENT_QUOTES, 'UTF-8'); ?>" onerror="window.__twApplyFontAwesomeFallback(<?php echo htmlspecialchars(json_encode($fontAwesomeBackupBaseUrl ?? '', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>)">
<style type="text/tailwindcss">
    @theme {
        --color-primary: #3b82f6;
        --color-secondary: #8b5cf6;
    }
</style>
