<div class="w-full max-w-md space-y-6">
    <div class="text-center">
        <div class="flex items-center justify-center gap-4 mb-2">
            <?php if (($siteSettings['site_logo_type'] ?? 'fa') === 'logo' && !empty($siteSettings['site_logo'])): ?>
                <img src="<?php echo htmlspecialchars($siteSettings['site_logo'], ENT_QUOTES, 'UTF-8'); ?>" alt="logo" class="h-12 w-auto object-contain rounded-lg" />
            <?php else: ?>
                <div class="bg-gradient-to-r from-primary to-secondary w-12 h-12 rounded-lg shadow-lg flex items-center justify-center shrink-0">
                    <i class="fa <?php echo htmlspecialchars($siteSettings['site_icon_fa'] ?? 'fa-lightbulb', ENT_QUOTES, 'UTF-8'); ?> text-white text-2xl"></i>
                </div>
            <?php endif; ?>
            <div class="h-10 w-px bg-gray-300 mx-1"></div>
            <div class="text-left">
                <h1 class="text-2xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-primary to-secondary">快捷审核</h1>
                <p class="text-gray-600 text-xs mt-0.5">注册申请处理结果</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg p-8 text-center space-y-6">
        <?php if ($emailActionResult['success']): ?>
            <div class="w-20 h-20 mx-auto bg-emerald-100 rounded-full flex items-center justify-center mb-4">
                <i class="fa fa-check text-4xl text-emerald-500"></i>
            </div>
            <h2 class="text-xl font-bold text-gray-800 mb-2">处理成功</h2>
            <p class="text-gray-600"><?php echo htmlspecialchars($emailActionResult['message'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php else: ?>
            <div class="w-20 h-20 mx-auto bg-red-100 rounded-full flex items-center justify-center mb-4">
                <i class="fa fa-xmark text-4xl text-red-500"></i>
            </div>
            <h2 class="text-xl font-bold text-gray-800 mb-2">处理失败</h2>
            <p class="text-gray-600"><?php echo htmlspecialchars($emailActionResult['message'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        
        <div class="pt-6 border-t border-gray-100">
            <a href="<?php echo htmlspecialchars($routeUrl('/'), ENT_QUOTES, 'UTF-8'); ?>" class="inline-block w-full btn-primary py-3">返回首页</a>
        </div>
    </div>
</div>
