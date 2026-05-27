<div class="w-full max-w-md space-y-3">
    <?php
        $captchaGeetestEnabled = (($siteSettings['geetest_v4_enabled'] ?? '0') === '1');
        $captchaGeetestId = trim((string) ($siteSettings['geetest_id'] ?? ''));
        $captchaTurnstileEnabled = (($siteSettings['turnstile_enabled'] ?? '0') === '1');
        $captchaTurnstileSiteKey = trim((string) ($siteSettings['turnstile_site_key'] ?? ''));
        $captchaAliyunEnabled = (($siteSettings['aliyun_captcha_enabled'] ?? '0') === '1');
        $captchaAliyunPrefix = trim((string) ($siteSettings['aliyun_captcha_prefix'] ?? ''));
        $captchaAliyunSceneId = trim((string) ($siteSettings['aliyun_captcha_scene_id'] ?? ''));
        $loginGeetestCaptchaEnabled = $captchaGeetestEnabled && (($siteSettings['geetest_login_enabled'] ?? '0') === '1');
        $loginTurnstileCaptchaEnabled = $captchaTurnstileEnabled && (($siteSettings['turnstile_login_enabled'] ?? '0') === '1');
        $loginAliyunCaptchaEnabled = $captchaAliyunEnabled && (($siteSettings['aliyun_captcha_login_enabled'] ?? '0') === '1');

        $activeLoginCaptchaType = 'none';
        if ($loginAliyunCaptchaEnabled && $captchaAliyunPrefix !== '' && $captchaAliyunSceneId !== '') {
            $activeLoginCaptchaType = 'aliyun';
        } elseif ($loginGeetestCaptchaEnabled && $captchaGeetestId !== '') {
            $activeLoginCaptchaType = 'geetest';
        } elseif ($loginTurnstileCaptchaEnabled && $captchaTurnstileSiteKey !== '') {
            $activeLoginCaptchaType = 'turnstile';
        }

        $activeResetCaptchaType = 'none';
        if ($captchaAliyunEnabled && $captchaAliyunPrefix !== '' && $captchaAliyunSceneId !== '') {
            $activeResetCaptchaType = 'aliyun';
        } elseif ($captchaGeetestEnabled && $captchaGeetestId !== '') {
            $activeResetCaptchaType = 'geetest';
        } elseif ($captchaTurnstileEnabled && $captchaTurnstileSiteKey !== '') {
            $activeResetCaptchaType = 'turnstile';
        }
    ?>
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
                <h1 class="text-2xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-primary to-secondary">登录</h1>
                <p class="text-gray-600 text-xs mt-0.5">登录您的账户以继续访问</p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl shadow-lg p-5 space-y-3">
        <form id="login-form" action="<?php echo htmlspecialchars($routeUrl('/login'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="space-y-3">
            <input type="hidden" name="is_ajax" value="1">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            <div>
                <label for="identity" class="block text-sm font-medium text-gray-700 mb-1">用户名或邮箱</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa fa-user text-gray-400"></i>
                    </div>
                    <input type="text" id="identity" name="identity" value="<?php echo htmlspecialchars($formData['identity'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="input-field pl-10 py-2.5" required placeholder="输入用户名或邮箱">
                </div>
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">密码</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa fa-lock text-gray-400"></i>
                    </div>
                    <input type="password" id="password" name="password" class="input-field pl-10 py-2.5" required placeholder="输入密码">
                </div>
            </div>
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center">
                    <input type="checkbox" id="remember_me" name="remember_me" value="1" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                    <label for="remember_me" class="ml-2 text-sm text-gray-600">记住我（30天内自动登录）</label>
                </div>
                <button type="button" id="forgot-password-toggle" class="text-sm text-primary hover:text-primary/80 transition-colors">忘记密码？</button>
            </div>
            <?php if ($activeLoginCaptchaType === 'geetest'): ?>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">验证码</label>
                    <div id="login-geetest-captcha" class="mt-1 w-full"></div>
                    <input type="hidden" name="captcha_id" value="">
                    <input type="hidden" name="lot_number" value="">
                    <input type="hidden" name="captcha_output" value="">
                    <input type="hidden" name="pass_token" value="">
                    <input type="hidden" name="gen_time" value="">
                </div>
            <?php elseif ($activeLoginCaptchaType === 'turnstile'): ?>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">验证码</label>
                    <div id="login-turnstile-captcha" class="cf-turnstile mt-1" data-sitekey="<?php echo htmlspecialchars($captchaTurnstileSiteKey, ENT_QUOTES, 'UTF-8'); ?>" data-theme="light" data-size="flexible" data-response-field-name="login_turnstile_response"></div>
                </div>
            <?php elseif ($activeLoginCaptchaType === 'aliyun'): ?>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">验证码</label>
                    <div id="login-aliyun-captcha" class="mt-1 min-h-[40px] w-full"></div>
                    <input type="hidden" name="login_aliyun_captcha_verify_param" value="">
                </div>
            <?php endif; ?>
            <button type="submit" class="w-full btn-primary py-2.5">登录账户</button>
        </form>
        <?php if (($siteSettings['registration_enabled'] ?? '1') === '1'): ?>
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
                还没有账户？
                <a href="<?php echo htmlspecialchars($routeUrl('/register'), ENT_QUOTES, 'UTF-8'); ?>" class="font-medium text-primary hover:text-primary/80 transition-colors">立即注册</a>
            </p>
        </div>
        <?php endif; ?>
    </div>
</div>
<div id="forgot-password-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[160] opacity-0 pointer-events-none transition-opacity duration-200">
    <div id="forgot-password-panel" class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 max-h-[90vh] transform scale-95 opacity-0 transition-all duration-200 overflow-hidden flex flex-col">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-base font-semibold text-gray-800">找回密码</h3>
            <button type="button" id="forgot-password-close" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="forgot-password-form" action="<?php echo htmlspecialchars($routeUrl('/login'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="p-6 space-y-3">
            <input type="hidden" name="is_ajax" value="1">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="reset_password">
            <div>
                <label for="reset-email" class="block text-xs text-gray-600 mb-1">注册邮箱</label>
                <input type="email" id="reset-email" name="email" autocomplete="email" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary" placeholder="请输入注册邮箱" required>
            </div>
            <div>
                <?php if ($activeResetCaptchaType === 'geetest'): ?>
                    <div>
                        <label class="block text-xs text-gray-600 mb-1">验证码</label>
                        <div id="reset-geetest-captcha" class="mt-1 w-full"></div>
                        <input type="hidden" name="captcha_id" value="">
                        <input type="hidden" name="lot_number" value="">
                        <input type="hidden" name="captcha_output" value="">
                        <input type="hidden" name="pass_token" value="">
                        <input type="hidden" name="gen_time" value="">
                    </div>
                <?php elseif ($activeResetCaptchaType === 'turnstile'): ?>
                    <div>
                        <label class="block text-xs text-gray-600 mb-1">验证码</label>
                        <div id="reset-turnstile-captcha" class="cf-turnstile mt-1" data-sitekey="<?php echo htmlspecialchars($captchaTurnstileSiteKey, ENT_QUOTES, 'UTF-8'); ?>" data-theme="light" data-size="flexible"></div>
                    </div>
                <?php elseif ($activeResetCaptchaType === 'aliyun'): ?>
                    <div>
                        <label class="block text-xs text-gray-600 mb-1">验证码</label>
                        <div id="reset-aliyun-captcha" class="mt-1 min-h-[40px] w-full"></div>
                        <input type="hidden" name="aliyun_captcha_verify_param" value="">
                    </div>
                <?php endif; ?>
                <label for="reset-code" class="block text-xs text-gray-600 mb-1">邮箱验证码</label>
                <div class="flex items-center gap-2">
                    <input type="text" id="reset-code" name="reset_code" maxlength="6" autocomplete="off" inputmode="numeric" class="flex-1 px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary" placeholder="6位验证码" required>
                    <button type="button" id="send-reset-code-btn" class="px-3 py-2 text-xs bg-primary/10 text-primary rounded-lg hover:bg-primary/20 transition-colors whitespace-nowrap">发送验证码</button>
                </div>
            </div>
            <div>
                <label for="new-password" class="block text-xs text-gray-600 mb-1">新密码</label>
                <input type="password" id="new-password" name="new_password" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary" placeholder="至少6位" required>
            </div>
            <div>
                <label for="confirm-password" class="block text-xs text-gray-600 mb-1">确认新密码</label>
                <input type="password" id="confirm-password" name="confirm_password" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary" placeholder="再次输入新密码" required>
            </div>
            <button type="submit" class="w-full px-3 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 text-sm font-medium transition-colors">确认重置密码</button>
        </form>
    </div>
</div>
<?php if ($activeLoginCaptchaType === 'geetest' || $activeResetCaptchaType === 'geetest'): ?>
<script src="https://static.geetest.com/v4/gt4.js"></script>
<?php endif; ?>
<?php if ($activeLoginCaptchaType === 'turnstile' || $activeResetCaptchaType === 'turnstile'): ?>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>
<?php if (($activeLoginCaptchaType === 'aliyun' || $activeResetCaptchaType === 'aliyun') && $captchaAliyunPrefix !== ''): ?>
<script>
window.AliyunCaptchaConfig = {
    region: 'cn',
    prefix: <?php echo json_encode($captchaAliyunPrefix, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
};
</script>
<script src="https://o.alicdn.com/captcha-frontend/aliyunCaptcha/AliyunCaptcha.js"></script>
<?php endif; ?>
<script>
(function(){
    var form = document.getElementById('login-form');
    if (!form) return;
    var loginPostUrl = '<?php echo htmlspecialchars($routeUrl('/login'), ENT_QUOTES, 'UTF-8'); ?>';
    var forgotToggle = document.getElementById('forgot-password-toggle');
    var forgotModal = document.getElementById('forgot-password-modal');
    var forgotPanel = document.getElementById('forgot-password-panel');
    var forgotClose = document.getElementById('forgot-password-close');
    var forgotForm = document.getElementById('forgot-password-form');
    var sendCodeBtn = document.getElementById('send-reset-code-btn');
    var resetEmailInput = document.getElementById('reset-email');
    var resetCodeInput = document.getElementById('reset-code');
    
    // 防止表单意外提交导致页面刷新
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
        });
    }
    if (forgotForm) {
        forgotForm.addEventListener('submit', function(e) {
            e.preventDefault();
        });
    }
    var loginGeetestEnabled = <?php echo $activeLoginCaptchaType === 'geetest' ? 'true' : 'false'; ?>;
    var resetGeetestEnabled = <?php echo $activeResetCaptchaType === 'geetest' ? 'true' : 'false'; ?>;
    var geetestCaptchaId = '<?php echo htmlspecialchars($captchaGeetestId, ENT_QUOTES, 'UTF-8'); ?>';
    var loginTurnstileEnabled = <?php echo $activeLoginCaptchaType === 'turnstile' ? 'true' : 'false'; ?>;
    var resetTurnstileEnabled = <?php echo $activeResetCaptchaType === 'turnstile' ? 'true' : 'false'; ?>;
    var loginAliyunEnabled = <?php echo $activeLoginCaptchaType === 'aliyun' ? 'true' : 'false'; ?>;
    var resetAliyunEnabled = <?php echo $activeResetCaptchaType === 'aliyun' ? 'true' : 'false'; ?>;
    var aliyunCaptchaSceneId = <?php echo json_encode($captchaAliyunSceneId, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var loginIdentityInput = document.getElementById('identity');
    var loginPasswordInput = document.getElementById('password');
    var resendCountdownTimer = null;
    var loginCaptchaObj = null;
    var resetCaptchaObj = null;
    var loginAliyunCaptchaInstance = null;
    var resetAliyunCaptchaInstance = null;

    var showMsg = function(type, title, message) {
        if (typeof window.showTwModal === 'function') {
            window.showTwModal({ type: type, title: title, message: message });
        }
    };

    var postFormJson = function(url, formData) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        }).then(function(res){
            return res.text().then(function(text){
                try {
                    return JSON.parse(text);
                } catch (e) {
                    var cleaned = String(text || '').replace(/\s+/g, ' ').trim();
                    if (cleaned.length > 120) {
                        cleaned = cleaned.slice(0, 120) + '...';
                    }
                    return {
                        success: false,
                        type: 'error',
                        message: cleaned ? ('服务器返回异常：' + cleaned) : '服务器返回异常，无法解析响应'
                    };
                }
            });
        });
    };

    var clearGeetestFields = function(targetForm) {
        if (!targetForm) return;
        var captchaIdField = targetForm.querySelector('input[name="captcha_id"]');
        var lotField = targetForm.querySelector('input[name="lot_number"]');
        var outputField = targetForm.querySelector('input[name="captcha_output"]');
        var passField = targetForm.querySelector('input[name="pass_token"]');
        var genField = targetForm.querySelector('input[name="gen_time"]');
        if (captchaIdField) captchaIdField.value = '';
        if (lotField) lotField.value = '';
        if (outputField) outputField.value = '';
        if (passField) passField.value = '';
        if (genField) genField.value = '';
    };

    var clearAliyunField = function(targetForm, fieldName) {
        if (!targetForm) return;
        var field = targetForm.querySelector('input[name="' + fieldName + '"]');
        if (field) {
            field.value = '';
        }
    };

    var initAliyunCaptchaBox = function(selector, targetForm, fieldName, assignInstance) {
        if (!targetForm || !selector) return;
        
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

            if (!aliyunCaptchaSceneId) {
                return;
            }

            try {
                var host = document.querySelector(selector);
                var width = host ? Math.floor(host.getBoundingClientRect().width) : 0;
                if (!width || width <= 0) {
                    width = 320;
                }
                window.initAliyunCaptcha({
                    SceneId: aliyunCaptchaSceneId,
                    mode: 'embed',
                    element: selector,
                    language: 'cn',
                    slideStyle: {
                        width: width,
                        height: 40
                    },
                    success: function(captchaVerifyParam) {
                        var field = targetForm.querySelector('input[name="' + fieldName + '"]');
                        if (field) {
                            field.value = String(captchaVerifyParam || '').trim();
                        }
                    },
                    fail: function(error) {
                        clearAliyunField(targetForm, fieldName);
                    },
                    error: function(error) {
                    },
                    getInstance: function(instance) {
                        if (typeof assignInstance === 'function') {
                            assignInstance(instance || null);
                        }
                    }
                });
            } catch (error) {
                clearAliyunField(targetForm, fieldName);
            }
        };

        doInit();
    };

    var destroyAliyunCaptcha = function(instance, selector) {
        if (instance && typeof instance.destroy === 'function') {
            try {
                instance.destroy();
            } catch (e) {}
        }
        var el = document.querySelector(selector);
        if (el) {
            el.innerHTML = ''; // 清空残留的 iframe 节点
        }
    };

    var resetAliyunCaptcha = function(instance, targetForm, fieldName) {
        clearAliyunField(targetForm, fieldName);
        if (instance && typeof instance.reset === 'function') {
            try {
                instance.reset();
            } catch (error) {
            }
        }
    };

    var resetTurnstileCaptcha = function(containerId, responseFieldName) {
        var responseInput = form.querySelector('input[name="' + responseFieldName + '"]') || (forgotForm ? forgotForm.querySelector('input[name="' + responseFieldName + '"]') : null);
        if (responseInput) {
            responseInput.value = '';
        }
        if (typeof window.turnstile !== 'undefined' && window.turnstile && typeof window.turnstile.reset === 'function') {
            try {
                window.turnstile.reset(containerId);
            } catch (error) {
            }
        }
    };

    var resetLoginCaptcha = function() {
        if (loginGeetestEnabled) {
            clearGeetestFields(form);
            if (loginCaptchaObj && typeof loginCaptchaObj.reset === 'function') {
                try {
                    loginCaptchaObj.reset();
                } catch (error) {
                }
            }
        }
        if (loginTurnstileEnabled) {
            resetTurnstileCaptcha('#login-turnstile-captcha', 'login_turnstile_response');
        }
        if (loginAliyunEnabled) {
            resetAliyunCaptcha(loginAliyunCaptchaInstance, form, 'login_aliyun_captcha_verify_param');
        }
    };

    var resetForgotCaptcha = function() {
        if (resetGeetestEnabled) {
            clearGeetestFields(forgotForm);
            if (resetCaptchaObj && typeof resetCaptchaObj.reset === 'function') {
                try {
                    resetCaptchaObj.reset();
                } catch (error) {
                }
            }
        }
        if (resetTurnstileEnabled) {
            resetTurnstileCaptcha('#reset-turnstile-captcha', 'cf-turnstile-response');
        }
        if (resetAliyunEnabled) {
            resetAliyunCaptcha(resetAliyunCaptchaInstance, forgotForm, 'aliyun_captcha_verify_param');
        }
    };

    var openForgotModal = function() {
        if (!forgotModal || !forgotPanel) return;
        resetForgotCaptcha();
        forgotModal.classList.remove('opacity-0', 'pointer-events-none');
        forgotPanel.classList.remove('scale-95', 'opacity-0');
        forgotPanel.classList.add('scale-100', 'opacity-100');
        
        // 销毁登录页验证码，避免同页实例冲突
        if (loginAliyunEnabled && loginAliyunCaptchaInstance) {
            destroyAliyunCaptcha(loginAliyunCaptchaInstance, '#login-aliyun-captcha');
            loginAliyunCaptchaInstance = null;
        }

        // 延迟初始化找回密码的阿里云验证码
        if (resetAliyunEnabled && !resetAliyunCaptchaInstance) {
            setTimeout(function() {
                initAliyunCaptchaBox('#reset-aliyun-captcha', forgotForm, 'aliyun_captcha_verify_param', function(instance){
                    resetAliyunCaptchaInstance = instance;
                });
            }, 300);
        }
    };

    var closeForgotModal = function() {
        if (!forgotModal || !forgotPanel) return;
        resetForgotCaptcha();
        forgotPanel.classList.remove('scale-100', 'opacity-100');
        forgotPanel.classList.add('scale-95', 'opacity-0');
        forgotModal.classList.add('opacity-0', 'pointer-events-none');
        
        // 销毁找回密码验证码，避免同页实例冲突
        if (resetAliyunEnabled && resetAliyunCaptchaInstance) {
            destroyAliyunCaptcha(resetAliyunCaptchaInstance, '#reset-aliyun-captcha');
            resetAliyunCaptchaInstance = null;
        }

        // 重新初始化登录页验证码
        if (loginAliyunEnabled && !loginAliyunCaptchaInstance) {
            setTimeout(function() {
                initAliyunCaptchaBox('#login-aliyun-captcha', form, 'login_aliyun_captcha_verify_param', function(instance){
                    loginAliyunCaptchaInstance = instance;
                });
            }, 300);
        }
    };

    var clearCodeIfLooksLikeEmail = function() {
        if (!resetCodeInput) return;
        var value = String(resetCodeInput.value || '').trim();
        if (value.indexOf('@') !== -1) {
            resetCodeInput.value = '';
        }
    };

    var startResendCountdown = function(seconds) {
        if (!sendCodeBtn) return;
        if (resendCountdownTimer) {
            clearInterval(resendCountdownTimer);
            resendCountdownTimer = null;
        }
        var left = seconds;
        sendCodeBtn.disabled = true;
        sendCodeBtn.textContent = left + '秒后重发';
        resendCountdownTimer = setInterval(function() {
            left -= 1;
            if (left <= 0) {
                clearInterval(resendCountdownTimer);
                resendCountdownTimer = null;
                sendCodeBtn.disabled = false;
                sendCodeBtn.textContent = '发送验证码';
                return;
            }
            sendCodeBtn.textContent = left + '秒后重发';
        }, 1000);
    };

    if (forgotToggle) {
        forgotToggle.addEventListener('click', function(){
            openForgotModal();
            clearCodeIfLooksLikeEmail();
        });
    }
    if (forgotClose) {
        forgotClose.addEventListener('click', closeForgotModal);
    }
    if (resetEmailInput) {
        resetEmailInput.addEventListener('input', clearCodeIfLooksLikeEmail);
        resetEmailInput.addEventListener('change', clearCodeIfLooksLikeEmail);
    }
    if (resetCodeInput) {
        resetCodeInput.addEventListener('focus', clearCodeIfLooksLikeEmail);
        resetCodeInput.addEventListener('input', function() {
            resetCodeInput.value = resetCodeInput.value.replace(/[^\d]/g, '').slice(0, 6);
        });
    }

    if (form && loginGeetestEnabled && typeof initGeetest4 === 'function') {
        var loginCaptchaIdInput = form.querySelector('input[name="captcha_id"]');
        var loginLotInput = form.querySelector('input[name="lot_number"]');
        var loginOutputInput = form.querySelector('input[name="captcha_output"]');
        var loginPassInput = form.querySelector('input[name="pass_token"]');
        var loginGenInput = form.querySelector('input[name="gen_time"]');
        initGeetest4({
            captchaId: geetestCaptchaId,
            product: 'float',
            language: 'zho',
            protocol: 'https://',
            nativeButton: { width: '100%', height: '40px' }
        }, function (captchaObj) {
            loginCaptchaObj = captchaObj;
            captchaObj.appendTo('#login-geetest-captcha');
            captchaObj.onError(function () {
                if (loginCaptchaIdInput) loginCaptchaIdInput.value = '';
                if (loginLotInput) loginLotInput.value = '';
                if (loginOutputInput) loginOutputInput.value = '';
                if (loginPassInput) loginPassInput.value = '';
                if (loginGenInput) loginGenInput.value = '';
            });
            captchaObj.onSuccess(function () {
                var result = captchaObj.getValidate();
                if (!result) return;
                if (loginCaptchaIdInput) loginCaptchaIdInput.value = result.captcha_id || geetestCaptchaId;
                if (loginLotInput) loginLotInput.value = result.lot_number || '';
                if (loginOutputInput) loginOutputInput.value = result.captcha_output || '';
                if (loginPassInput) loginPassInput.value = result.pass_token || '';
                if (loginGenInput) loginGenInput.value = result.gen_time || '';
            });
        });
    }

    if (forgotForm && resetGeetestEnabled && typeof initGeetest4 === 'function') {
        var captchaIdInput = forgotForm.querySelector('input[name="captcha_id"]');
        var lotInput = forgotForm.querySelector('input[name="lot_number"]');
        var outputInput = forgotForm.querySelector('input[name="captcha_output"]');
        var passInput = forgotForm.querySelector('input[name="pass_token"]');
        var genInput = forgotForm.querySelector('input[name="gen_time"]');
        initGeetest4({
            captchaId: geetestCaptchaId,
            product: 'float',
            language: 'zho',
            protocol: 'https://',
            nativeButton: { width: '100%', height: '40px' }
        }, function (captchaObj) {
            resetCaptchaObj = captchaObj;
            captchaObj.appendTo('#reset-geetest-captcha');
            captchaObj.onError(function () {
                if (captchaIdInput) captchaIdInput.value = '';
                if (lotInput) lotInput.value = '';
                if (outputInput) outputInput.value = '';
                if (passInput) passInput.value = '';
                if (genInput) genInput.value = '';
            });
            captchaObj.onSuccess(function () {
                var result = captchaObj.getValidate();
                if (!result) return;
                if (captchaIdInput) captchaIdInput.value = result.captcha_id || geetestCaptchaId;
                if (lotInput) lotInput.value = result.lot_number || '';
                if (outputInput) outputInput.value = result.captcha_output || '';
                if (passInput) passInput.value = result.pass_token || '';
                if (genInput) genInput.value = result.gen_time || '';
            });
        });
    }
    if (loginAliyunEnabled) {
        initAliyunCaptchaBox('#login-aliyun-captcha', form, 'login_aliyun_captcha_verify_param', function(instance){
            loginAliyunCaptchaInstance = instance;
        });
    }
    
    // 注意：找回密码的验证码已移至 openForgotModal 中延迟初始化
    form.addEventListener('submit', function(e){
        e.preventDefault();
        console.log('登录表单提交拦截');
        if (loginGeetestEnabled) {
            var loginLot = form.querySelector('input[name="lot_number"]');
            var loginOut = form.querySelector('input[name="captcha_output"]');
            var loginPass = form.querySelector('input[name="pass_token"]');
            var loginGen = form.querySelector('input[name="gen_time"]');
            if (!loginLot || !loginOut || !loginPass || !loginGen || !loginLot.value || !loginOut.value || !loginPass.value || !loginGen.value) {
                showMsg('error', '错误', '请先完成验证码');
                return;
            }
        }
        if (loginTurnstileEnabled) {
            var loginTurnstileResponse = form.querySelector('input[name="login_turnstile_response"]');
            if (!loginTurnstileResponse || !loginTurnstileResponse.value) {
                showMsg('error', '错误', '请先完成验证码');
                return;
            }
        }
        if (loginAliyunEnabled) {
            var loginAliyunField = form.querySelector('input[name="login_aliyun_captcha_verify_param"]');
            if (!loginAliyunField || !String(loginAliyunField.value || '').trim()) {
                showMsg('error', '错误', '请先完成验证码');
                return;
            }
        }
        var formData = new FormData(form);
        formData.set('action', 'login');
        formData.set('is_ajax', '1');
        postFormJson(form.action, formData)
        .then(function(data){
            if (!data.success) {
                showMsg(data.type || 'error', '错误', data.message || '');
                resetLoginCaptcha();
            }
            if (data.success && data.redirect) {
                setTimeout(function(){ window.location.href = data.redirect; }, 500);
            }
        })
        .catch(function(){
            showMsg('error', '错误', '请求失败，请稍后重试');
            resetLoginCaptcha();
        });
    });

    if (sendCodeBtn) {
        sendCodeBtn.addEventListener('click', function(){
            if (sendCodeBtn.disabled) return;
            var email = resetEmailInput ? resetEmailInput.value.trim() : '';
            if (!email) {
                showMsg('error', '错误', '请先填写注册邮箱');
                return;
            }
            if (resetGeetestEnabled) {
                var lot = forgotForm ? forgotForm.querySelector('input[name="lot_number"]') : null;
                var out = forgotForm ? forgotForm.querySelector('input[name="captcha_output"]') : null;
                var pass = forgotForm ? forgotForm.querySelector('input[name="pass_token"]') : null;
                var gen = forgotForm ? forgotForm.querySelector('input[name="gen_time"]') : null;
                if (!lot || !out || !pass || !gen || !lot.value || !out.value || !pass.value || !gen.value) {
                    showMsg('error', '错误', '请先完成验证码');
                    return;
                }
            }
            if (resetTurnstileEnabled) {
                var turnstileResponse = forgotForm ? forgotForm.querySelector('input[name="cf-turnstile-response"]') : null;
                if (!turnstileResponse || !turnstileResponse.value) {
                    showMsg('error', '错误', '请先完成验证码');
                    return;
                }
            }
            if (resetAliyunEnabled) {
                var resetAliyunField = forgotForm ? forgotForm.querySelector('input[name="aliyun_captcha_verify_param"]') : null;
                if (!resetAliyunField || !String(resetAliyunField.value || '').trim()) {
                    showMsg('error', '错误', '请先完成验证码');
                    return;
                }
            }
            var codeData = new FormData();
            codeData.set('action', 'send_reset_code');
            codeData.set('email', email);
            codeData.set('is_ajax', '1');
            var csrfInput = forgotForm ? forgotForm.querySelector('input[name="csrf_token"]') : null;
            if (csrfInput && csrfInput.value) {
                codeData.set('csrf_token', csrfInput.value);
            }
            if (forgotForm) {
                var captchaIdField = forgotForm.querySelector('input[name="captcha_id"]');
                var lotField = forgotForm.querySelector('input[name="lot_number"]');
                var outputField = forgotForm.querySelector('input[name="captcha_output"]');
                var passField = forgotForm.querySelector('input[name="pass_token"]');
                var genField = forgotForm.querySelector('input[name="gen_time"]');
                var turnstileField = forgotForm.querySelector('input[name="cf-turnstile-response"]');
                var aliyunField = forgotForm.querySelector('input[name="aliyun_captcha_verify_param"]');
                if (captchaIdField && captchaIdField.value) codeData.set('captcha_id', captchaIdField.value);
                if (lotField && lotField.value) codeData.set('lot_number', lotField.value);
                if (outputField && outputField.value) codeData.set('captcha_output', outputField.value);
                if (passField && passField.value) codeData.set('pass_token', passField.value);
                if (genField && genField.value) codeData.set('gen_time', genField.value);
                if (turnstileField && turnstileField.value) codeData.set('cf-turnstile-response', turnstileField.value);
                if (aliyunField && aliyunField.value) codeData.set('aliyun_captcha_verify_param', aliyunField.value);
            }
            sendCodeBtn.disabled = true;
            postFormJson(loginPostUrl, codeData)
            .then(function(data){
                if (data.success) {
                    showMsg(data.type || 'success', '提示', data.message || '验证码已发送');
                    startResendCountdown(60);
                    resetForgotCaptcha();
                } else {
                    showMsg(data.type || 'error', '错误', data.message || '发送失败');
                    resetForgotCaptcha();
                }
            })
            .catch(function(){
                showMsg('error', '错误', '请求失败，请稍后重试');
                resetForgotCaptcha();
            })
            .finally(function(){
                if (!resendCountdownTimer) {
                    sendCodeBtn.disabled = false;
                }
            });
        });
    }

    if (forgotForm) {
        forgotForm.addEventListener('submit', function(e){
            e.preventDefault();
            console.log('找回密码表单提交拦截');
            var resetData = new FormData(forgotForm);
            postFormJson(loginPostUrl, resetData)
            .then(function(data){
                if (data.success) {
                    showMsg(data.type || 'success', '成功', data.message || '密码重置成功');
                    forgotForm.reset();
                    closeForgotModal();
                } else {
                    var msg = data.message || '重置失败';
                    if (msg.indexOf('新密码不能与原密码相同') !== -1 && typeof window.showTwModal === 'function') {
                        window.showTwModal({
                            type: 'warning',
                            title: '提示',
                            message: '新密码与原密码相同。请选择返回修改密码，或返回登录页面使用原密码登录。',
                            showCancel: true,
                            confirmText: '返回修改密码',
                            cancelText: '返回登录页',
                            onConfirm: function() {
                                var newPwdInput = document.getElementById('new-password');
                                if (newPwdInput) {
                                    newPwdInput.focus();
                                    newPwdInput.select();
                                }
                            },
                            onCancel: function() {
                                if (loginIdentityInput && resetEmailInput && resetEmailInput.value.trim() !== '') {
                                    loginIdentityInput.value = resetEmailInput.value.trim();
                                }
                                closeForgotModal();
                                if (loginPasswordInput) {
                                    loginPasswordInput.focus();
                                }
                            }
                        });
                    } else {
                        showMsg(data.type || 'error', '错误', msg);
                    }
                }
            })
            .catch(function(){
                showMsg('error', '错误', '请求失败，请稍后重试');
            });
        });
    }
})();
</script>
