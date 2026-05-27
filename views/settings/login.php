<form action="<?php echo htmlspecialchars($settingsUrl('login'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="space-y-6">
    <div class="space-y-3">
        <h3 class="text-sm font-semibold text-gray-900">多设备登录设置</h3>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">多设备登录允许数量（1-10）</label>
            <input type="number" min="1" max="10" step="1" name="max_login_devices" value="<?php echo htmlspecialchars($siteSettings['max_login_devices'] ?? '3', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="默认为3">
            <p class="mt-1 text-xs text-gray-500">设置同一账号允许同时在线的最大设备数量。当超过限制时，最旧的登录会话将被剔除。</p>
        </div>
    </div>
    <div class="space-y-3">
        <h3 class="text-sm font-semibold text-gray-900">验证码设置（阿里云验证码 2.0）</h3>
        <?php $aliyunCaptchaEnabled = ($siteSettings['aliyun_captcha_enabled'] ?? '0') === '1'; ?>
        <label class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer">
            <span class="text-sm font-medium text-gray-700">启用注册验证码（阿里云验证码 2.0）</span>
            <div class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" id="aliyun-captcha-enabled" name="aliyun_captcha_enabled" class="peer sr-only" <?php echo $aliyunCaptchaEnabled ? 'checked' : ''; ?>>
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
            </div>
        </label>
        <?php $aliyunCaptchaLoginEnabled = ($siteSettings['aliyun_captcha_login_enabled'] ?? '0') === '1'; ?>
        <div id="aliyun-captcha-config" class="<?php echo $aliyunCaptchaEnabled ? '' : 'hidden'; ?> space-y-3">
            <label class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer">
                <span class="text-sm font-medium text-gray-700">启用登录验证码（阿里云验证码 2.0）</span>
                <div class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" id="aliyun-captcha-login-enabled" name="aliyun_captcha_login_enabled" class="peer sr-only" <?php echo $aliyunCaptchaLoginEnabled ? 'checked' : ''; ?>>
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                </div>
            </label>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Prefix（身份标）</label>
                <input type="text" name="aliyun_captcha_prefix" value="<?php echo htmlspecialchars($siteSettings['aliyun_captcha_prefix'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="请输入阿里云验证码 2.0 的 Prefix">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Scene ID（场景 ID）</label>
                <input type="text" name="aliyun_captcha_scene_id" value="<?php echo htmlspecialchars($siteSettings['aliyun_captcha_scene_id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="请输入阿里云验证码 2.0 的 Scene ID">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">AccessKey ID</label>
                <input type="text" name="aliyun_captcha_access_key_id" value="<?php echo htmlspecialchars($siteSettings['aliyun_captcha_access_key_id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="请输入用于验证码验签的 AccessKey ID">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">AccessKey Secret</label>
                <input type="password" name="aliyun_captcha_access_key_secret" value="<?php echo htmlspecialchars($siteSettings['aliyun_captcha_access_key_secret'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="请输入用于验证码验签的 AccessKey Secret">
            </div>
            <div class="bg-blue-50/50 border border-blue-100 rounded-md p-3 mt-2">
                <p class="text-xs text-gray-600 leading-relaxed">
                    <span class="font-medium text-blue-700">配置说明：</span><br>
                    1. 当前接入的是阿里云验证码 2.0（Web/H5）。网站根目录是 public 时，无需填写额外回调地址。<br>
                    2. 前端使用 Prefix + Scene ID，后端使用 AccessKey ID/Secret 调用阿里云验签接口。<br>
                    <span class="text-red-600 font-medium">3. 权限提醒：请务必在阿里云 RAM 访问控制中，为该 AccessKey 对应的 RAM 子账号添加 <code class="bg-red-50 px-1 py-0.5 rounded text-red-700">AliyunYundunAFSFullAccess</code>（阿里云验证码系统权限），否则后端验签将直接报错失败。</span>
                </p>
            </div>
        </div>
    </div>
    <div class="space-y-3">
        <h3 class="text-sm font-semibold text-gray-900">验证码设置（Cloudflare Turnstile）</h3>
        <?php $turnstileEnabled = ($siteSettings['turnstile_enabled'] ?? '0') === '1'; ?>
        <label class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer">
            <span class="text-sm font-medium text-gray-700">启用注册验证码（Cloudflare Turnstile）</span>
            <div class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" id="turnstile-enabled" name="turnstile_enabled" class="peer sr-only" <?php echo $turnstileEnabled ? 'checked' : ''; ?>>
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
            </div>
        </label>
        <?php $turnstileLoginEnabled = ($siteSettings['turnstile_login_enabled'] ?? '0') === '1'; ?>
        <div id="turnstile-config" class="<?php echo $turnstileEnabled ? '' : 'hidden'; ?> space-y-3">
            <label class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer">
                <span class="text-sm font-medium text-gray-700">启用登录验证码（Cloudflare Turnstile）</span>
                <div class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" id="turnstile-login-enabled" name="turnstile_login_enabled" class="peer sr-only" <?php echo $turnstileLoginEnabled ? 'checked' : ''; ?>>
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                </div>
            </label>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Site Key</label>
                <input type="text" name="turnstile_site_key" value="<?php echo htmlspecialchars($siteSettings['turnstile_site_key'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="请输入 Cloudflare Turnstile 的 Site Key">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Secret Key</label>
                <input type="password" name="turnstile_secret_key" value="<?php echo htmlspecialchars($siteSettings['turnstile_secret_key'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="请输入 Cloudflare Turnstile 的 Secret Key">
            </div>
            <p class="text-xs text-gray-500">说明：请在 Cloudflare 后台创建 Turnstile 站点，并填入对应的 Site Key 和 Secret Key。</p>
        </div>
    </div>
    <div class="space-y-3">
        <h3 class="text-sm font-semibold text-gray-900">验证码设置（极验 v4）</h3>
        <?php $geetestEnabled = ($siteSettings['geetest_v4_enabled'] ?? '0') === '1'; ?>
        <label class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer">
            <span class="text-sm font-medium text-gray-700">启用注册验证码（GeeTest v4）</span>
            <div class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" id="geetest-v4-enabled" name="geetest_v4_enabled" class="peer sr-only" <?php echo $geetestEnabled ? 'checked' : ''; ?>>
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
            </div>
        </label>
        <?php $geetestLoginEnabled = ($siteSettings['geetest_login_enabled'] ?? '0') === '1'; ?>
        <div id="geetest-v4-config" class="<?php echo $geetestEnabled ? '' : 'hidden'; ?> space-y-3">
            <label class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer">
                <span class="text-sm font-medium text-gray-700">启用登录验证码（GeeTest v4）</span>
                <div class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" id="geetest-login-enabled" name="geetest_login_enabled" class="peer sr-only" <?php echo $geetestLoginEnabled ? 'checked' : ''; ?>>
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                </div>
            </label>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Captcha ID</label>
                <input type="text" name="geetest_id" value="<?php echo htmlspecialchars($siteSettings['geetest_id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="请输入极验 v4 的 Captcha ID">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Captcha Key</label>
                <input type="password" name="geetest_key" value="<?php echo htmlspecialchars($siteSettings['geetest_key'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="请输入极验 v4 的 Captcha Key">
            </div>
            <p class="text-xs text-gray-500">说明：请在极验后台创建 v4 站点，并填入对应的 ID 和 Key。</p>
        </div>
    </div>
    <div class="flex items-center justify-end">
        <button type="submit" class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors cursor-pointer">保存设置</button>
    </div>
</form>
<script>
(function(){
    var geetestToggle = document.getElementById('geetest-v4-enabled');
    var geetestConfig = document.getElementById('geetest-v4-config');
    var geetestLoginToggle = document.getElementById('geetest-login-enabled');
    var turnstileToggle = document.getElementById('turnstile-enabled');
    var turnstileConfig = document.getElementById('turnstile-config');
    var turnstileLoginToggle = document.getElementById('turnstile-login-enabled');
    var aliyunCaptchaToggle = document.getElementById('aliyun-captcha-enabled');
    var aliyunCaptchaConfig = document.getElementById('aliyun-captcha-config');
    var aliyunCaptchaLoginToggle = document.getElementById('aliyun-captcha-login-enabled');

    function disableTurnstileGroup() {
        if (turnstileToggle) {
            turnstileToggle.checked = false;
        }
        if (turnstileConfig) {
            turnstileConfig.classList.add('hidden');
        }
        if (turnstileLoginToggle) {
            turnstileLoginToggle.checked = false;
        }
    }

    function disableGeetestGroup() {
        if (geetestToggle) {
            geetestToggle.checked = false;
        }
        if (geetestConfig) {
            geetestConfig.classList.add('hidden');
        }
        if (geetestLoginToggle) {
            geetestLoginToggle.checked = false;
        }
    }

    function disableAliyunCaptchaGroup() {
        if (aliyunCaptchaToggle) {
            aliyunCaptchaToggle.checked = false;
        }
        if (aliyunCaptchaConfig) {
            aliyunCaptchaConfig.classList.add('hidden');
        }
        if (aliyunCaptchaLoginToggle) {
            aliyunCaptchaLoginToggle.checked = false;
        }
    }

    if (geetestToggle && geetestConfig) {
        geetestToggle.addEventListener('change', function(){
            geetestConfig.classList.toggle('hidden', !geetestToggle.checked);
            if (geetestToggle.checked) {
                disableTurnstileGroup();
                disableAliyunCaptchaGroup();
            }
            if (!geetestToggle.checked && geetestLoginToggle) {
                geetestLoginToggle.checked = false;
            }
        });
    }

    if (turnstileToggle && turnstileConfig) {
        turnstileToggle.addEventListener('change', function(){
            turnstileConfig.classList.toggle('hidden', !turnstileToggle.checked);
            if (turnstileToggle.checked) {
                disableGeetestGroup();
                disableAliyunCaptchaGroup();
            }
            if (!turnstileToggle.checked && turnstileLoginToggle) {
                turnstileLoginToggle.checked = false;
            }
        });
    }

    if (aliyunCaptchaToggle && aliyunCaptchaConfig) {
        aliyunCaptchaToggle.addEventListener('change', function(){
            aliyunCaptchaConfig.classList.toggle('hidden', !aliyunCaptchaToggle.checked);
            if (aliyunCaptchaToggle.checked) {
                disableGeetestGroup();
                disableTurnstileGroup();
            }
            if (!aliyunCaptchaToggle.checked && aliyunCaptchaLoginToggle) {
                aliyunCaptchaLoginToggle.checked = false;
            }
        });
    }
})();
</script>
