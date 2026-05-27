<form action="<?php echo htmlspecialchars($settingsUrl('permission'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="space-y-6" id="permission-form">
    <div class="space-y-3">
        <h3 class="text-sm font-semibold text-gray-900">权限控制</h3>
        <?php $regEnabled = ($siteSettings['registration_enabled'] ?? '1') === '1'; ?>
        <label class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer">
            <span class="text-sm font-medium text-gray-700">是否开启注册功能</span>
            <div class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" id="registration-enabled-toggle" name="registration_enabled" class="peer sr-only" <?php echo $regEnabled ? 'checked' : ''; ?>>
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
            </div>
        </label>
        <label id="registration-review-row" class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer <?php echo $regEnabled ? '' : 'hidden'; ?>">
            <span class="text-sm font-medium text-gray-700">注册审核</span>
            <div class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" id="registration-review-toggle" name="registration_review" class="peer sr-only" <?php echo (($siteSettings['registration_review'] ?? '0') === '1') ? 'checked' : ''; ?> <?php echo $regEnabled ? '' : 'disabled'; ?>>
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
            </div>
        </label>
        <label class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer">
            <span class="text-sm font-medium text-gray-700">未登录用户可浏览网站</span>
            <div class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" name="guest_can_browse" class="peer sr-only" <?php echo (($siteSettings['guest_can_browse'] ?? '1') === '1') ? 'checked' : ''; ?>>
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
            </div>
        </label>
        <label class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer">
            <span class="text-sm font-medium text-gray-700">个人中心允许修改用户名（仅个人中心）</span>
            <div class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" name="profile_username_editable" class="peer sr-only" <?php echo (($siteSettings['profile_username_editable'] ?? '1') === '1') ? 'checked' : ''; ?>>
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
            </div>
        </label>
        <label class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer">
            <span class="text-sm font-medium text-gray-700">个人中心允许修改邮箱（仅个人中心）</span>
            <div class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" name="profile_email_editable" class="peer sr-only" <?php echo (($siteSettings['profile_email_editable'] ?? '1') === '1') ? 'checked' : ''; ?>>
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
            </div>
        </label>
        <p class="text-xs text-gray-500 px-1">说明：这两个开关只控制个人中心资料编辑，不影响管理员在“用户管理”页面修改用户信息。</p>
        <div class="flex items-center justify-end">
            <button type="submit" class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors cursor-pointer">保存设置</button>
        </div>
    </div>
</form>
<script>
(function(){
    var enabled = document.getElementById('registration-enabled-toggle');
    var reviewRow = document.getElementById('registration-review-row');
    var reviewToggle = document.getElementById('registration-review-toggle');
    if (!enabled || !reviewRow || !reviewToggle) return;
    enabled.addEventListener('change', function(){
        var on = enabled.checked;
        reviewRow.classList.toggle('hidden', !on);
        reviewToggle.disabled = !on;
        if (!on) {
            reviewToggle.checked = false;
        }
    });
})();
</script>
