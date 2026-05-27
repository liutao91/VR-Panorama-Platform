<div class="w-full max-w-md space-y-3">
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
                <h1 class="text-2xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-primary to-secondary">注册账户</h1>
                <p class="text-gray-600 text-xs mt-0.5">创建您的新账户</p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl shadow-lg p-5 space-y-3">
        <form id="register-form" action="<?php echo htmlspecialchars($routeUrl('/register'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-1">用户名</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa fa-user text-gray-400"></i>
                    </div>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($formData['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="input-field pl-10 py-2.5" required placeholder="输入用户名">
                </div>
            </div>
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">邮箱地址</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa fa-envelope text-gray-400"></i>
                    </div>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($formData['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="input-field pl-10 py-2.5" required placeholder="输入邮箱地址">
                </div>
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">密码</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa fa-lock text-gray-400"></i>
                    </div>
                    <input type="password" id="password" name="password" class="input-field pl-10 py-2.5" required placeholder="输入密码（至少6位）">
                </div>
            </div>
            <div>
                <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-1">确认密码</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa fa-circle-check text-gray-400"></i>
                    </div>
                    <input type="password" id="confirm_password" name="confirm_password" class="input-field pl-10 py-2.5" required placeholder="再次输入密码">
                </div>
            </div>
            <?php
                $geetestEnabled = false;
                $geetestId = '';
                $turnstileEnabled = false;
                $turnstileSiteKey = '';
                $aliyunCaptchaEnabled = false;
                $aliyunCaptchaPrefix = '';
                $aliyunCaptchaSceneId = '';
                if (isset($settingService) && $settingService instanceof \App\SettingService) {
                    $geetestEnabled = (($settingService->get('geetest_v4_enabled', '0') ?? '0') === '1');
                    $geetestId = (string) ($settingService->get('geetest_id', '') ?? '');
                    $turnstileEnabled = (($settingService->get('turnstile_enabled', '0') ?? '0') === '1');
                    $turnstileSiteKey = (string) ($settingService->get('turnstile_site_key', '') ?? '');
                    $aliyunCaptchaEnabled = (($settingService->get('aliyun_captcha_enabled', '0') ?? '0') === '1');
                    $aliyunCaptchaPrefix = (string) ($settingService->get('aliyun_captcha_prefix', '') ?? '');
                    $aliyunCaptchaSceneId = (string) ($settingService->get('aliyun_captcha_scene_id', '') ?? '');
                } else {
                    $geetestEnabled = (($siteSettings['geetest_v4_enabled'] ?? '0') === '1');
                    $geetestId = (string) ($siteSettings['geetest_id'] ?? '');
                    $turnstileEnabled = (($siteSettings['turnstile_enabled'] ?? '0') === '1');
                    $turnstileSiteKey = (string) ($siteSettings['turnstile_site_key'] ?? '');
                    $aliyunCaptchaEnabled = (($siteSettings['aliyun_captcha_enabled'] ?? '0') === '1');
                    $aliyunCaptchaPrefix = (string) ($siteSettings['aliyun_captcha_prefix'] ?? '');
                    $aliyunCaptchaSceneId = (string) ($siteSettings['aliyun_captcha_scene_id'] ?? '');
                }
            ?>
            <?php $geetestId = trim($geetestId); ?>
            <?php $turnstileSiteKey = trim($turnstileSiteKey); ?>
            <?php $aliyunCaptchaPrefix = trim($aliyunCaptchaPrefix); ?>
            <?php $aliyunCaptchaSceneId = trim($aliyunCaptchaSceneId); ?>
            <?php
                $activeRegisterCaptchaType = 'none';
                if ($aliyunCaptchaEnabled && $aliyunCaptchaPrefix !== '' && $aliyunCaptchaSceneId !== '') {
                    $activeRegisterCaptchaType = 'aliyun';
                } elseif ($geetestEnabled && $geetestId !== '') {
                    $activeRegisterCaptchaType = 'geetest';
                } elseif ($turnstileEnabled && $turnstileSiteKey !== '') {
                    $activeRegisterCaptchaType = 'turnstile';
                }
            ?>
            <div class="hidden" id="geetest-settings" data-enabled="<?php echo $geetestEnabled ? '1' : '0'; ?>" data-id="<?php echo htmlspecialchars($geetestId, ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div class="hidden" id="turnstile-settings" data-enabled="<?php echo $turnstileEnabled ? '1' : '0'; ?>" data-sitekey="<?php echo htmlspecialchars($turnstileSiteKey, ENT_QUOTES, 'UTF-8'); ?>"></div>
            <?php if ($activeRegisterCaptchaType === 'geetest'): ?>
                    <div>
                        <div id="geetest-captcha" class="mt-2 w-full"></div>
                        <input type="hidden" name="captcha_id" value="">
                        <input type="hidden" name="lot_number" value="">
                        <input type="hidden" name="captcha_output" value="">
                        <input type="hidden" name="pass_token" value="">
                        <input type="hidden" name="gen_time" value="">
                    </div>
            <?php elseif ($activeRegisterCaptchaType === 'turnstile'): ?>
                    <div style="width: 100%;">
                        <div id="turnstile-captcha" class="cf-turnstile mt-2" data-sitekey="<?php echo htmlspecialchars($turnstileSiteKey, ENT_QUOTES, 'UTF-8'); ?>" data-theme="light" data-size="flexible"></div>
                    </div>
            <?php elseif ($activeRegisterCaptchaType === 'aliyun'): ?>
                    <div>
                        <div id="aliyun-captcha" class="mt-2 min-h-[40px] w-full"></div>
                        <input type="hidden" name="aliyun_captcha_verify_param" value="">
                    </div>
            <?php endif; ?>
            <button type="submit" class="w-full btn-primary py-2.5">创建账户</button>
        </form>
        <div class="relative">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-gray-300"></div>
            </div>
            <div class="relative flex justify-center text-sm">
                <span class="px-2 bg-white text-gray-500">或</span>
            </div>
        </div>
        <div class="text-center">
            <p class="text-gray-600">
                已有账户？
                <a href="<?php echo htmlspecialchars($routeUrl('/login'), ENT_QUOTES, 'UTF-8'); ?>" class="font-medium text-primary hover:text-primary/80 transition-colors">立即登录</a>
            </p>
        </div>
    </div>
</div>
<?php if ($activeRegisterCaptchaType === 'geetest'): ?>
<script src="https://static.geetest.com/v4/gt4.js"></script>
<?php endif; ?>
<?php if ($activeRegisterCaptchaType === 'turnstile'): ?>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>
<?php if ($activeRegisterCaptchaType === 'aliyun' && $aliyunCaptchaPrefix !== ''): ?>
<script>
window.AliyunCaptchaConfig = {
    region: 'cn',
    prefix: <?php echo json_encode($aliyunCaptchaPrefix, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
};
</script>
<script src="https://o.alicdn.com/captcha-frontend/aliyunCaptcha/AliyunCaptcha.js"></script>
<?php endif; ?>
<script>
(function(){
    var form = document.getElementById('register-form');
    if (!form) return;
    var registerCaptchaObj = null;
    var registerAliyunCaptchaInstance = null;
    var registerAliyunEnabled = <?php echo $activeRegisterCaptchaType === 'aliyun' ? 'true' : 'false'; ?>;
    var aliyunCaptchaSceneId = <?php echo json_encode($aliyunCaptchaSceneId, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

    var clearGeetestFields = function() {
        var captchaIdInput = form.querySelector('input[name="captcha_id"]');
        var lotInput = form.querySelector('input[name="lot_number"]');
        var outputInput = form.querySelector('input[name="captcha_output"]');
        var passInput = form.querySelector('input[name="pass_token"]');
        var genInput = form.querySelector('input[name="gen_time"]');
        if (captchaIdInput) captchaIdInput.value = '';
        if (lotInput) lotInput.value = '';
        if (outputInput) outputInput.value = '';
        if (passInput) passInput.value = '';
        if (genInput) genInput.value = '';
    };

    var clearAliyunField = function() {
        var field = form.querySelector('input[name="aliyun_captcha_verify_param"]');
        if (field) {
            field.value = '';
        }
    };

    var resetAliyunCaptcha = function() {
        clearAliyunField();
        if (registerAliyunCaptchaInstance && typeof registerAliyunCaptchaInstance.reset === 'function') {
            try {
                registerAliyunCaptchaInstance.reset();
            } catch (error) {
            }
        }
    };

    var initAliyunCaptchaBox = function() {
        if (!registerAliyunEnabled || !aliyunCaptchaSceneId) {
            clearAliyunField();
            return;
        }
        
        var retryCount = 0;
        var maxRetries = 10;
        
        var doInit = function() {
            if (typeof window.initAliyunCaptcha !== 'function') {
                if (retryCount < maxRetries) {
                    retryCount++;
                    setTimeout(doInit, 300);
                }
                return;
            }
            try {
                var host = document.querySelector('#aliyun-captcha');
                var width = host ? Math.floor(host.getBoundingClientRect().width) : 0;
                if (!width || width <= 0) {
                    width = 320;
                }
                window.initAliyunCaptcha({
                    SceneId: aliyunCaptchaSceneId,
                    mode: 'embed',
                    element: '#aliyun-captcha',
                    language: 'cn',
                    slideStyle: {
                        width: width,
                        height: 40
                    },
                    success: function(captchaVerifyParam) {
                        var field = form.querySelector('input[name="aliyun_captcha_verify_param"]');
                        if (field) {
                            field.value = String(captchaVerifyParam || '').trim();
                        }
                    },
                    fail: function() {
                        clearAliyunField();
                    },
                    getInstance: function(instance) {
                        registerAliyunCaptchaInstance = instance || null;
                    }
                });
            } catch (error) {
                clearAliyunField();
            }
        };
        doInit();
    };

    var resetRegisterCaptcha = function() {
        <?php if ($activeRegisterCaptchaType === 'geetest'): ?>
        clearGeetestFields();
        if (registerCaptchaObj && typeof registerCaptchaObj.reset === 'function') {
            try {
                registerCaptchaObj.reset();
            } catch (error) {
            }
        }
        <?php endif; ?>
        <?php if ($activeRegisterCaptchaType === 'turnstile'): ?>
        var turnstileResponse = form.querySelector('input[name="cf-turnstile-response"]');
        if (turnstileResponse) {
            turnstileResponse.value = '';
        }
        if (typeof window.turnstile !== 'undefined' && window.turnstile && typeof window.turnstile.reset === 'function') {
            try {
                window.turnstile.reset('#turnstile-captcha');
            } catch (error) {
            }
        }
        <?php endif; ?>
        if (registerAliyunEnabled) {
            resetAliyunCaptcha();
        }
    };

    <?php if ($activeRegisterCaptchaType === 'geetest'): ?>
    document.addEventListener('DOMContentLoaded', function () {
        var container = document.getElementById('geetest-captcha');
        var captchaIdInput = form.querySelector('input[name="captcha_id"]');
        var lotInput = form.querySelector('input[name="lot_number"]');
        var outputInput = form.querySelector('input[name="captcha_output"]');
        var passInput = form.querySelector('input[name="pass_token"]');
        var genInput = form.querySelector('input[name="gen_time"]');

        if (!container && form) {
            container = document.createElement('div');
            container.id = 'geetest-captcha';
            container.className = 'mt-2';
            var submitBtn = form.querySelector('button[type="submit"]');
            form.insertBefore(container, submitBtn);
        }

        if (typeof initGeetest4 !== 'function') {
            return;
        }

        initGeetest4({
            captchaId: '<?php echo htmlspecialchars($geetestId, ENT_QUOTES, 'UTF-8'); ?>',
            product: 'float',
            language: 'zho',
            protocol: 'https://',
            nativeButton: { width: '100%', height: '44px' }
        }, function (captchaObj) {
            registerCaptchaObj = captchaObj;
            captchaObj.appendTo('#geetest-captcha');
            captchaObj.onError(function () {
                captchaIdInput.value = '';
                lotInput.value = '';
                outputInput.value = '';
                passInput.value = '';
                genInput.value = '';
            });
            captchaObj.onSuccess(function () {
                var result = captchaObj.getValidate();
                if (!result) return;
                captchaIdInput.value = result.captcha_id || '<?php echo htmlspecialchars($geetestId, ENT_QUOTES, 'UTF-8'); ?>';
                lotInput.value = result.lot_number || '';
                outputInput.value = result.captcha_output || '';
                passInput.value = result.pass_token || '';
                genInput.value = result.gen_time || '';
            });
        });
    });
    <?php endif; ?>

    if (registerAliyunEnabled) {
        initAliyunCaptchaBox();
    }

    form.addEventListener('submit', function(e){
        e.preventDefault();
        <?php if ($activeRegisterCaptchaType === 'geetest'): ?>
        var lot = form.querySelector('input[name="lot_number"]');
        var out = form.querySelector('input[name="captcha_output"]');
        var pass = form.querySelector('input[name="pass_token"]');
        var gen = form.querySelector('input[name="gen_time"]');
        if (!lot.value || !out.value || !pass.value || !gen.value) {
            if (typeof window.showTwModal === 'function') {
                window.showTwModal({ type: 'error', title: '错误', message: '请先完成验证码' });
            }
            return;
        }
        <?php endif; ?>
        <?php if ($activeRegisterCaptchaType === 'turnstile'): ?>
        var turnstileResponse = form.querySelector('input[name="cf-turnstile-response"]');
        if (!turnstileResponse || !turnstileResponse.value) {
            if (typeof window.showTwModal === 'function') {
                window.showTwModal({ type: 'error', title: '错误', message: '请先完成验证码' });
            }
            return;
        }
        <?php endif; ?>
        if (registerAliyunEnabled) {
            var aliyunField = form.querySelector('input[name="aliyun_captcha_verify_param"]');
            if (!aliyunField || !String(aliyunField.value || '').trim()) {
                if (typeof window.showTwModal === 'function') {
                    window.showTwModal({ type: 'error', title: '错误', message: '请先完成验证码' });
                }
                return;
            }
        }
        var formData = new FormData(form);
        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(function(res){ return res.json(); })
        .then(function(data){
            if (typeof window.showTwModal === 'function') {
                window.showTwModal({
                    type: data.type || (data.success ? 'success' : 'error'),
                    title: data.success ? '成功' : '错误',
                    message: data.message || ''
                });
            }
            if (!data.success) {
                resetRegisterCaptcha();
            }
            if (data.success && data.redirect) {
                var delay = data.redirect_delay || 2000;
                setTimeout(function(){ window.location.href = data.redirect; }, delay);
            }
        })
        .catch(function(){
            if (typeof window.showTwModal === 'function') {
                window.showTwModal({ type: 'error', title: '错误', message: '请求失败，请稍后重试' });
            }
            resetRegisterCaptcha();
        });
    });
})();
</script>
