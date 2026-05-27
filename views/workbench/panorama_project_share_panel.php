<?php
declare(strict_types=1);

if (!function_exists('renderPanoramaProjectSharePanel')) {
    function renderPanoramaProjectSharePanel(string $projectName = '__PROJECT_NAME__', string $shareLink = '__SHARE_LINK__'): string
    {
        $safeName = htmlspecialchars($projectName, ENT_QUOTES, 'UTF-8');
        $safeLink = htmlspecialchars($shareLink, ENT_QUOTES, 'UTF-8');
        $embedCode = '<iframe src="' . $safeLink . '" width="960" height="540" frameborder="0" allowfullscreen></iframe>';
        $safeEmbed = htmlspecialchars($embedCode, ENT_QUOTES, 'UTF-8');

        return ''
            . '<div id="tw-panorama-share-panel" class="space-y-4">'
            . '  <div class="text-sm text-gray-700"><span class="font-medium">当前分享：</span><span id="tw-share-project-name" class="text-primary">' . $safeName . '</span></div>'
            . '  <div class="grid grid-cols-1 lg:grid-cols-[1fr_180px] gap-4">'
            . '    <div class="space-y-3">'
            . '      <div>'
            . '        <div class="text-[15px] font-medium text-gray-800 dark:text-slate-100 mb-1">访问权限</div>'
            . '        <div class="flex flex-wrap items-center gap-4 min-h-[58px] rounded-xl border border-gray-200/80 bg-[#F9FAFB] px-3 py-2.5 dark:border-slate-700/80 dark:bg-slate-800/85 dark:shadow-[inset_0_1px_0_rgba(255,255,255,0.03)]">'
            . '          <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-slate-200"><input type="radio" name="tw-share-access-mode" value="allow" class="text-primary focus:ring-primary/20 dark:border-slate-500 dark:bg-slate-900 dark:checked:border-primary dark:checked:bg-primary">允许访问</label>'
            . '          <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-slate-200"><input type="radio" name="tw-share-access-mode" value="deny" class="text-primary focus:ring-primary/20 dark:border-slate-500 dark:bg-slate-900 dark:checked:border-primary dark:checked:bg-primary">不允许访问</label>'
            . '          <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-slate-200"><input type="radio" name="tw-share-access-mode" value="password" class="text-primary focus:ring-primary/20 dark:border-slate-500 dark:bg-slate-900 dark:checked:border-primary dark:checked:bg-primary">密码访问</label>'
            . '          <div id="tw-share-password-wrap" class="hidden inline-flex items-center gap-2">'
            . '            <input id="tw-share-password-input" type="text" class="h-9 w-[180px] rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-700 outline-none transition-colors focus:border-primary focus:ring-2 focus:ring-primary/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-400 dark:focus:border-primary/80 dark:focus:ring-primary/25" placeholder="输入访问密码">'
            . '            <button type="button" id="tw-share-password-generate" class="h-9 rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-700 transition-colors hover:bg-gray-50 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">生成</button>'
            . '          </div>'
            . '        </div>'
            . '      </div>'
            . '      <div>'
            . '        <div class="text-[15px] font-medium text-gray-800 mb-1">分享链接</div>'
            . '        <div class="flex items-center gap-2">'
            . '          <input id="tw-share-link-input" type="text" readonly class="flex-1 h-10 px-3 rounded text-sm bg-[#F9FAFB] border-0" value="' . $safeLink . '">'
            . '          <button type="button" id="tw-share-copy-link" class="h-10 px-3 text-sm rounded bg-primary text-white hover:bg-primary/90">复制</button>'
            . '        </div>'
            . '      </div>'
            . '      <div>'
            . '        <div class="text-[15px] font-medium text-gray-800 mb-1">嵌入到网站</div>'
            . '        <div class="flex items-start gap-2">'
            . '          <textarea id="tw-share-embed-input" readonly rows="3" class="flex-1 px-3 py-2 rounded text-sm bg-[#F9FAFB] border-0 resize-none">' . $safeEmbed . '</textarea>'
            . '          <button type="button" id="tw-share-copy-embed" class="h-10 px-3 text-sm rounded bg-primary text-white hover:bg-primary/90">复制</button>'
            . '        </div>'
            . '      </div>'
            . '      <div class="text-xs text-gray-500">将以上代码嵌入网站，即可在页面显示全景项目。</div>'
            . '    </div>'
            . '    <div class="flex flex-col items-center">'
            . '      <div class="text-[15px] text-gray-800 mb-1">二维码</div>'
            . '      <div class="bg-[#F9FAFB] p-2 rounded">'
            . '        <img id="tw-share-qr-image" src="" alt="二维码" class="w-[132px] h-[132px] block">'
            . '      </div>'
            . '      <div class="text-xs text-gray-600 mt-1 text-center">扫描二维码查看全景方案</div>'
            . '    </div>'
            . '  </div>'
            . '  <div class="flex justify-end gap-2 pt-2">'
            . '    <button type="button" class="h-9 px-4 text-sm rounded bg-white border border-gray-300 text-gray-700 hover:bg-gray-50" onclick="closePanoramaProjectModal()">关闭</button>'
            . '  </div>'
            . '</div>';
    }
}

if (!function_exists('renderPanoramaProjectShareScriptJs')) {
    function renderPanoramaProjectShareScriptJs(
        string $shareTemplateHtml,
        string $shareViewBaseUrl,
        string $permalinkMode = 'query',
        string $permalinkBaseScript = '/index.php',
        string $permalinkBaseDir = '',
        string $permalinkRewritePrefix = '/vr',
        array $qrProviderConfigs = []
    ): string
    {
        $templateJson = json_encode($shareTemplateHtml, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $viewBaseJson = json_encode($shareViewBaseUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $permalinkModeJson = json_encode($permalinkMode, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $permalinkBaseScriptJson = json_encode($permalinkBaseScript, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $permalinkBaseDirJson = json_encode($permalinkBaseDir, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $permalinkRewritePrefixJson = json_encode($permalinkRewritePrefix, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($templateJson === false) {
            $templateJson = '""';
        }
        if ($viewBaseJson === false) {
            $viewBaseJson = '""';
        }
        if ($permalinkModeJson === false) {
            $permalinkModeJson = '"query"';
        }
        if ($permalinkBaseScriptJson === false) {
            $permalinkBaseScriptJson = '"/index.php"';
        }
        if ($permalinkBaseDirJson === false) {
            $permalinkBaseDirJson = '""';
        }
        if ($permalinkRewritePrefixJson === false) {
            $permalinkRewritePrefixJson = '"/vr"';
        }
        if (empty($qrProviderConfigs)) {
            $qrProviderConfigs = [
                ['mode' => 'official', 'provider' => 'quickchart', 'template' => ''],
                ['mode' => 'official', 'provider' => 'qrserver', 'template' => ''],
            ];
        }
        $qrProviderConfigsJson = json_encode($qrProviderConfigs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($qrProviderConfigsJson === false) {
            $qrProviderConfigsJson = '[{"mode":"official","provider":"quickchart","template":""},{"mode":"official","provider":"qrserver","template":""}]';
        }
        return <<<JS
window.openPanoramaProjectShareModal = function(projectId, projectName) {
    var id = parseInt(projectId, 10) || 0;
    if (!id) return;
    var name = String(projectName || '').trim() || '未命名项目';
    var shareViewBaseUrl = {$viewBaseJson};
    var permalinkMode = {$permalinkModeJson};
    var permalinkBaseScript = {$permalinkBaseScriptJson};
    var permalinkBaseDir = {$permalinkBaseDirJson};
    var permalinkRewritePrefix = {$permalinkRewritePrefixJson};
    var qrProviderConfigs = {$qrProviderConfigsJson};
    var buildRewriteBasePath = function() {
        var baseDir = permalinkBaseDir ? String(permalinkBaseDir).replace(/\/$/, '') : '';
        var rewritePrefix = String(permalinkRewritePrefix || '/vr').replace(/\/$/, '');
        if (baseDir && baseDir === rewritePrefix) {
            return baseDir || rewritePrefix;
        }
        return (baseDir || '') + rewritePrefix;
    };
    var buildShareLink = function(publicToken, projectId) {
        var token = String(publicToken || '').trim();
        if (!token) {
            var fallbackUrl = new URL(shareViewBaseUrl, window.location.origin);
            fallbackUrl.searchParams.set('project_id', String(projectId));
            return fallbackUrl.toString();
        }
        if (permalinkMode === 'rewrite') {
            var prefix = buildRewriteBasePath();
            return new URL(prefix + '/' + encodeURIComponent(token), window.location.origin).toString();
        }
        return new URL(permalinkBaseScript + '?id=' + encodeURIComponent(token), window.location.origin).toString();
    };
    var shareLink = buildShareLink('', id);
    var currentPublicToken = '';

    var template = {$templateJson};
    var html = template
        .replace(/__PROJECT_NAME__/g, window.panoramaProjectEscapeHtml(name))
        .replace(/__SHARE_LINK__/g, window.panoramaProjectEscapeHtml(shareLink));
    openPanoramaProjectModal('分享项目', html, { closeOnBackdrop: true, maxWidth: '920px' });

    var body = document.getElementById('tw-media-body-panorama-project');
    var panel = document.getElementById('tw-media-panel-panorama-project');
    if (!body) return;
    if (panel) {
        panel.style.maxWidth = '920px';
    }
    body.setAttribute('data-share-project-id', String(id));
    body.setAttribute('data-share-project-name', name);

    var radios = body.querySelectorAll('input[name="tw-share-access-mode"]');
    var pwdWrap = body.querySelector('#tw-share-password-wrap');
    var pwdInput = body.querySelector('#tw-share-password-input');
    var genBtn = body.querySelector('#tw-share-password-generate');
    var linkInput = body.querySelector('#tw-share-link-input');
    var embedInput = body.querySelector('#tw-share-embed-input');
    var copyLinkBtn = body.querySelector('#tw-share-copy-link');
    var copyEmbedBtn = body.querySelector('#tw-share-copy-embed');
    var qrImage = body.querySelector('#tw-share-qr-image');
    var sharePwdCacheKey = 'tw_panorama_share_password_session_' + String(id);
    var readCachedSharePassword = function() {
        try {
            return String(window.sessionStorage.getItem(sharePwdCacheKey) || '');
        } catch (e) {
            return '';
        }
    };
    var writeCachedSharePassword = function(value) {
        try {
            var text = String(value || '');
            if (text) {
                window.sessionStorage.setItem(sharePwdCacheKey, text);
            } else {
                window.sessionStorage.removeItem(sharePwdCacheKey);
            }
        } catch (e) {}
    };
    var autoSaveTimer = 0;
    var lastSavedMode = '';
    var lastSavedPassword = '';
    var notifyCopySuccess = function() {
        if (window.showTwToast) {
            window.showTwToast({ type: 'success', title: '成功', message: '复制成功' });
            return;
        }
        if (window.panoramaProjectShowHint) {
            window.panoramaProjectShowHint('复制成功');
        }
    };
    var notifyShareSavedSuccess = function(message) {
        var text = String(message || '分享设置已保存');
        if (window.showTwToast) {
            window.showTwToast({ type: 'success', title: '成功', message: text });
            return;
        }
        if (window.panoramaProjectShowHint) {
            window.panoramaProjectShowHint(text);
        }
    };
    var getShareModeSavedMessage = function(mode, projectName) {
        var nameText = String(projectName || '').trim();
        var prefix = nameText ? ('项目 "' + nameText + '" ') : '该项目';
        if (mode === 'password') return prefix + '已设置为密码访问';
        if (mode === 'deny') return prefix + '已设置为不允许访问';
        return prefix + '已设置为允许访问';
    };

    var syncByMode = function() {
        var mode = 'allow';
        radios.forEach(function(radio) {
            if (radio.checked) mode = radio.value;
        });
        if (pwdInput) {
            pwdInput.removeAttribute('disabled');
            pwdInput.style.backgroundColor = '#fff';
            pwdInput.style.opacity = '1';
        }
        if (pwdWrap) {
            if (mode === 'password') {
                pwdWrap.classList.remove('hidden');
                pwdWrap.style.display = 'inline-flex';
                if (pwdInput && !String(pwdInput.value || '').trim()) {
                    var cachedPwd = readCachedSharePassword();
                    if (cachedPwd) {
                        pwdInput.value = cachedPwd;
                    }
                }
            } else {
                pwdWrap.classList.add('hidden');
                pwdWrap.style.display = 'none';
            }
        }
    };
    var getSelectedMode = function() {
        var mode = 'allow';
        radios.forEach(function(radio) {
            if (radio.checked) mode = radio.value;
        });
        return mode;
    };
    var doAutoSaveShareSettings = function() {
        var mode = getSelectedMode();
        var password = pwdInput ? String(pwdInput.value || '').trim() : '';
        if (mode === 'password' && !password) {
            return;
        }
        if (mode === lastSavedMode && password === lastSavedPassword) {
            return;
        }
        var fd = new FormData();
        fd.append('action', 'save_project_share');
        fd.append('project_id', String(id));
        fd.append('share_access_mode', mode);
        fd.append('share_password', password);
        panoramaProjectAjaxAction(fd).then(function(data) {
            if (!data || !data.success) {
                window.panoramaProjectShowHint((data && data.message) || '保存失败');
                return;
            }
            refreshShareLinkOutputs(String((data && data.data && data.data.public_token) || ''));
            var savedMode = String((data && data.data && data.data.share_access_mode) || mode || 'allow');
            lastSavedMode = savedMode;
            lastSavedPassword = password;
            if (savedMode === 'password' && password) {
                writeCachedSharePassword(password);
            }
            notifyShareSavedSuccess(getShareModeSavedMessage(savedMode, name));
        }).catch(function(err) {
            window.panoramaProjectShowHint((err && err.message) || '保存失败');
        });
    };
    var scheduleAutoSaveShareSettings = function(immediate) {
        if (autoSaveTimer) {
            clearTimeout(autoSaveTimer);
            autoSaveTimer = 0;
        }
        if (immediate) {
            doAutoSaveShareSettings();
            return;
        }
        autoSaveTimer = setTimeout(doAutoSaveShareSettings, 450);
    };
    var defaultAllow = body.querySelector('input[name="tw-share-access-mode"][value="allow"]');
    if (defaultAllow && !body.querySelector('input[name="tw-share-access-mode"]:checked')) {
        defaultAllow.checked = true;
    }
    syncByMode();
    radios.forEach(function(radio) {
        radio.addEventListener('change', function() {
            syncByMode();
            if (getSelectedMode() !== 'password') {
                scheduleAutoSaveShareSettings(true);
            } else if (pwdInput && String(pwdInput.value || '').trim() !== '') {
                scheduleAutoSaveShareSettings(true);
            }
        });
    });
    if (genBtn) {
        genBtn.addEventListener('click', function() {
            if (!pwdInput) return;
            var token = Math.random().toString(36).slice(2, 10);
            pwdInput.value = token;
            writeCachedSharePassword(token);
            var pwdRadio = body.querySelector('input[name="tw-share-access-mode"][value="password"]');
            if (pwdRadio) {
                pwdRadio.checked = true;
            }
            syncByMode();
            scheduleAutoSaveShareSettings(true);
        });
    }
    if (pwdInput) {
        pwdInput.addEventListener('input', function() {
            writeCachedSharePassword(String(pwdInput.value || '').trim());
            if (getSelectedMode() === 'password') {
                scheduleAutoSaveShareSettings(false);
            }
        });
        pwdInput.addEventListener('blur', function() {
            if (getSelectedMode() === 'password') {
                scheduleAutoSaveShareSettings(true);
            }
        });
        pwdInput.addEventListener('keydown', function(e) {
            if ((e.key || '') === 'Enter' && getSelectedMode() === 'password') {
                e.preventDefault();
                scheduleAutoSaveShareSettings(true);
            }
        });
    }
    if (copyLinkBtn) {
        copyLinkBtn.addEventListener('click', function() {
            if (!linkInput) return;
            if (window.copyTextToClipboard) {
                window.copyTextToClipboard(linkInput.value);
                notifyCopySuccess();
                return;
            }
            linkInput.select();
            if (document.execCommand('copy')) {
                notifyCopySuccess();
            }
        });
    }
    if (copyEmbedBtn) {
        copyEmbedBtn.addEventListener('click', function() {
            if (!embedInput) return;
            if (window.copyTextToClipboard) {
                window.copyTextToClipboard(embedInput.value);
                notifyCopySuccess();
                return;
            }
            embedInput.select();
            if (document.execCommand('copy')) {
                notifyCopySuccess();
            }
        });
    }
    var renderQrImage = function() {
        if (!qrImage) return;
        var buildQrUrl = function(config, text) {
            var payload = encodeURIComponent(String(text || ''));
            var mode = config && typeof config.mode === 'string' ? config.mode : 'official';
            var provider = config && typeof config.provider === 'string' ? config.provider : 'quickchart';
            var template = config && typeof config.template === 'string' ? config.template : '';
            if (mode === 'none') {
                return '';
            }
            if (mode === 'official') {
                if (provider === 'quickchart') {
                    return 'https://quickchart.io/qr?size=180&margin=0&text=' + payload;
                }
                return 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&margin=0&ecc=L&data=' + payload;
            }
            if (template) {
                return template.replace(/\{text\}/g, payload);
            }
            if (provider === 'quickchart') {
                return 'https://quickchart.io/qr?size=180&margin=0&text=' + payload;
            }
            return 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&margin=0&ecc=L&data=' + payload;
        };
        var providerOrder = Array.isArray(qrProviderConfigs) && qrProviderConfigs.length
            ? qrProviderConfigs.slice(0, 2).filter(function(providerConfig) {
                return String((providerConfig && providerConfig.mode) || 'official') !== 'none';
            })
            : [
                { mode: 'official', provider: 'quickchart', template: '' },
                { mode: 'official', provider: 'qrserver', template: '' }
            ];
        if (!providerOrder.length) {
            qrImage.removeAttribute('src');
            return;
        }
        qrImage.src = buildQrUrl(providerOrder[0], shareLink);
        var settled = false;
        var fallbackCount = 0;
        providerOrder.forEach(function(providerConfig) {
            var url = buildQrUrl(providerConfig, shareLink);
            var probe = new Image();
            probe.onload = function() {
                if (settled) return;
                settled = true;
                qrImage.src = url;
            };
            probe.onerror = function() {
                fallbackCount += 1;
                if (!settled && fallbackCount >= providerOrder.length) {
                    qrImage.src = buildQrUrl(providerOrder[providerOrder.length - 1], shareLink);
                }
            };
            probe.src = url;
        });
    };
    var refreshShareLinkOutputs = function(publicToken) {
        var tokenText = String(publicToken || '').trim();
        if (tokenText) {
            currentPublicToken = tokenText;
        }
        shareLink = buildShareLink(currentPublicToken, id);
        if (linkInput) {
            linkInput.value = shareLink;
        }
        if (embedInput) {
            embedInput.value = '<iframe src="' + shareLink + '" width="100%" height="600" frameborder="0" allowfullscreen></iframe>';
        }
        renderQrImage();
    };
    refreshShareLinkOutputs('');

    var fdQuery = new FormData();
    fdQuery.append('action', 'get_project_share');
    fdQuery.append('project_id', String(id));
    panoramaProjectAjaxAction(fdQuery).then(function(resp) {
        var data = (resp && resp.data) || {};
        currentPublicToken = String(data.public_token || '').trim();
        refreshShareLinkOutputs(currentPublicToken);
        var mode = String(data.share_access_mode || 'allow');
        var target = body.querySelector('input[name="tw-share-access-mode"][value="' + mode + '"]');
        if (target) {
            target.checked = true;
        } else {
            var allow = body.querySelector('input[name="tw-share-access-mode"][value="allow"]');
            if (allow) allow.checked = true;
        }
        if (pwdInput) {
            pwdInput.value = mode === 'password' ? readCachedSharePassword() : '';
        }
        syncByMode();
        lastSavedMode = getSelectedMode();
        lastSavedPassword = lastSavedMode === 'password'
            ? String((pwdInput && pwdInput.value) || '')
            : '';
    }).catch(function(err) {
        window.panoramaProjectShowHint((err && err.message) || '分享设置获取失败');
        syncByMode();
    });
};
JS;
    }
}
