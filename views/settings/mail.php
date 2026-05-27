<form action="<?php echo htmlspecialchars($settingsUrl('mail'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="space-y-6" id="smtp-form" autocomplete="off">
    <div class="space-y-3">
        <h3 class="text-sm font-semibold text-gray-900">SMTP 设置</h3>
        <?php $smtpEnabled = ($siteSettings['smtp_enabled'] ?? '0') === '1'; ?>
        <label class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer">
            <span class="text-sm font-medium text-gray-700">启用 SMTP 邮件通知</span>
            <div class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" id="smtp-enabled" name="smtp_enabled" class="peer sr-only" <?php echo $smtpEnabled ? 'checked' : ''; ?>>
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
            </div>
        </label>
        <p class="text-xs text-gray-500">开启后可发送测试邮件；也可用于站内事件通知（如新用户注册提醒）。</p>
        <div id="smtp-config" class="<?php echo $smtpEnabled ? '' : 'hidden'; ?> space-y-4">
            <label class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer">
                <span class="text-sm font-medium text-gray-700">审核结果通知注册邮箱</span>
                <div class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="smtp_review_result_enabled" class="peer sr-only" <?php echo (($siteSettings['smtp_review_result_enabled'] ?? '0') === '1') ? 'checked' : ''; ?>>
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                </div>
            </label>
            <p class="text-xs text-gray-500">开启后，会向注册者的邮箱发送审核结果的邮件通知。</p>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">SMTP Host</label>
                <input type="text" name="smtp_host" value="<?php echo htmlspecialchars($siteSettings['smtp_host'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="例如：smtp.qq.com">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">SMTP 端口</label>
                    <input type="number" min="1" max="65535" step="1" name="smtp_port" id="smtp-port" value="<?php echo htmlspecialchars($siteSettings['smtp_port'] ?? '587', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="587">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">加密方式</label>
                    <?php $enc = (string) ($siteSettings['smtp_encryption'] ?? 'tls'); ?>
                    <select name="smtp_encryption" id="smtp-encryption" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm bg-white">
                        <option value="none" <?php echo $enc === 'none' ? 'selected' : ''; ?>>无</option>
                        <option value="tls" <?php echo $enc === 'tls' ? 'selected' : ''; ?>>TLS（STARTTLS）</option>
                        <option value="ssl" <?php echo $enc === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">SMTP 用户名</label>
                    <input type="text" name="smtp_username" value="<?php echo htmlspecialchars($siteSettings['smtp_username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="一般为邮箱账号" autocomplete="username">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">SMTP 密码 / 授权码</label>
                    <input type="password" id="smtp-password-display" name="smtp_password_display" value="" autocomplete="new-password" autocapitalize="none" spellcheck="false" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="留空表示不修改">
                    <input type="hidden" id="smtp-password" name="smtp_password" value="">
                    <p class="mt-1 text-xs text-gray-500">为安全起见，此处不会回显已保存的密码。</p>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">发件人邮箱（可选）</label>
                    <input type="email" name="smtp_from_email" value="<?php echo htmlspecialchars($siteSettings['smtp_from_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="留空默认使用 SMTP 用户名">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">发件人名称（可选）</label>
                    <input type="text" name="smtp_from_name" value="<?php echo htmlspecialchars($siteSettings['smtp_from_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="例如：系统通知">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">通知收件人邮箱（可选）</label>
                <input type="email" name="smtp_notify_email" value="<?php echo htmlspecialchars($siteSettings['smtp_notify_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="用于接收通知邮件">
            </div>
        </div>
    </div>
    <div class="flex items-center justify-end">
        <button type="submit" class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors cursor-pointer">保存设置</button>
    </div>
    <div class="space-y-3 <?php echo $smtpEnabled ? '' : 'hidden'; ?>" id="smtp-test-section">
        <h3 class="text-sm font-semibold text-gray-900">测试发信</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">收件人邮箱</label>
                <input type="email" name="smtp_test_to" value="" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="请输入收件人邮箱">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">主题</label>
                <input type="text" name="smtp_test_subject" value="SMTP 测试邮件" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm">
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">内容</label>
            <textarea name="smtp_test_body" rows="4" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="请输入邮件内容">这是一封 SMTP 测试邮件。</textarea>
        </div>
        <div class="flex items-center justify-end gap-3">
            <button type="button" id="smtp-test-btn" class="px-6 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors cursor-pointer">发送测试邮件</button>
        </div>
    </div>
</form>
<script>
(function(){
    var enabled = document.getElementById('smtp-enabled');
    var config = document.getElementById('smtp-config');
    var testSection = document.getElementById('smtp-test-section');
    var encSelect = document.getElementById('smtp-encryption');
    var portInput = document.getElementById('smtp-port');
    var form = document.getElementById('smtp-form');
    var pwdDisplay = document.getElementById('smtp-password-display');
    var pwdHidden = document.getElementById('smtp-password');
    if (enabled && config) {
        enabled.addEventListener('change', function(){
            config.classList.toggle('hidden', !enabled.checked);
            if (testSection) {
                testSection.classList.toggle('hidden', !enabled.checked);
            }
        });
    }
    if (encSelect && portInput) {
        var autoPorts = { none: 25, tls: 587, ssl: 465 };
        var applyPort = function(){
            var v = (encSelect.value || 'tls').toLowerCase();
            if (!Object.prototype.hasOwnProperty.call(autoPorts, v)) {
                return;
            }
            portInput.value = String(autoPorts[v]);
        };
        encSelect.addEventListener('change', applyPort);
    }

    var btn = document.getElementById('smtp-test-btn');
    if (form && pwdHidden && pwdDisplay) {
        form.addEventListener('submit', function(){
            pwdHidden.value = pwdDisplay.value || '';
        });
    }
    if (!btn || !form) return;
    btn.addEventListener('click', function(){
        var fd = new FormData(form);
        fd.append('smtp_test_email', '1');
        btn.disabled = true;
        fetch(form.action, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        }).then(function(r){ return r.json(); }).then(function(data){
            btn.disabled = false;
            if (window.showTwModal) {
                window.showTwModal({ type: data && data.type ? data.type : (data && data.success ? 'success' : 'error'), title: '测试发信', message: data && data.message ? data.message : '' });
            }
        }).catch(function(){
            btn.disabled = false;
            if (window.showTwModal) {
                window.showTwModal({ type: 'error', title: '测试发信', message: '请求失败' });
            }
        });
    });
})();
</script>
