<?php
/** @var array $siteSettings */
?>
<footer class="w-full h-20 py-6 mt-auto bg-white/80 backdrop-blur-md border-t border-gray-100 shadow-lg" style="flex-shrink: 0;">
        <div class="container mx-auto px-4 text-center">
        <p class="text-sm text-gray-500 font-medium">
            <?php echo htmlspecialchars($siteSettings['footer_copyright'] ?? '© 2026 示例公司 保留所有权利', ENT_QUOTES, 'UTF-8'); ?>
        </p>
    </div>
</footer>
