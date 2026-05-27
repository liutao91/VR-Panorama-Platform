<?php
if (!function_exists('renderPanoramaLogoSharedScript')) {
    function renderPanoramaLogoSharedScript(): string
    {
        return <<<'HTML'
<script>
window.PanoramaLogoShared = window.PanoramaLogoShared || (function() {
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

    function normalizeConfig(raw) {
        var item = raw && typeof raw === 'object' ? raw : {};
        var type = String(item.type || '').trim() === 'custom' ? 'custom' : 'none';
        var clickAction = String(item.clickAction || '').trim() === 'link' ? 'link' : 'none';
        var linkTarget = String(item.linkTarget || '').trim();
        if (['_blank', '_self', 'modal'].indexOf(linkTarget) < 0) {
            linkTarget = '_blank';
        }
        return {
            type: type,
            src: normalizeSiteAssetUrl(item.src),
            clickAction: clickAction,
            linkUrl: String(item.linkUrl || '').trim(),
            linkTarget: linkTarget
        };
    }

    function appendLogoQuery(baseUrl, logoRaw) {
        var logo = normalizeConfig(logoRaw);
        var url = String(baseUrl || '');
        url += '&logo_type=' + encodeURIComponent(logo.type);
        url += '&logo_src=' + encodeURIComponent(String(logo.src || ''));
        url += '&logo_click_action=' + encodeURIComponent(logo.clickAction);
        url += '&logo_link_url=' + encodeURIComponent(String(logo.linkUrl || ''));
        url += '&logo_link_target=' + encodeURIComponent(logo.linkTarget);
        return url;
    }

    return {
        normalizeConfig: normalizeConfig,
        appendLogoQuery: appendLogoQuery,
        normalizeSiteAssetUrl: normalizeSiteAssetUrl
    };
})();
</script>
HTML;
    }
}
