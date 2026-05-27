﻿<?php /* 日/夜/自动 模式切换脚本 */ ?>
(function(){
    var themeModes = [
        { key: 'light', label: '日间', icon: 'light' },
        { key: 'dark', label: '夜间', icon: 'dark' },
        { key: 'auto', label: '自动', icon: 'auto' }
    ];
    var themeModeMap = {};
    themeModes.forEach(function(mode) {
        themeModeMap[mode.key] = mode;
    });

    var systemThemeMedia = window.matchMedia('(prefers-color-scheme: dark)');
    var sharedThemeStyleId = 'tw-theme-mode-shared-styles';
    var shareAccessGroupClass = 'tw-share-access-mode-group';
    var shareAccessLabelClass = 'tw-share-access-mode-label';

    var ensureSharedThemeStyles = function() {
        if (document.getElementById(sharedThemeStyleId)) {
            return;
        }

        var style = document.createElement('style');
        style.id = sharedThemeStyleId;
        style.textContent = ''
            + '.dark .' + shareAccessGroupClass + '{background:linear-gradient(180deg,rgba(15,23,42,0.88) 0%,rgba(17,24,39,0.94) 100%) !important;border:1px solid rgba(71,85,105,0.58) !important;box-shadow:inset 0 1px 0 rgba(148,163,184,0.05),0 16px 30px -24px rgba(2,6,23,0.9) !important;}'
            + '.dark .' + shareAccessLabelClass + '{color:#e2e8f0 !important;}'
            + '.dark .' + shareAccessLabelClass + ':hover{color:#f8fafc !important;}'
            + '.dark input[name="tw-share-access-mode"]{accent-color:#3b82f6;}'
            + '.dark #tw-share-password-input{background:rgba(15,23,42,0.96) !important;border-color:rgba(71,85,105,0.88) !important;color:#f8fafc !important;box-shadow:inset 0 1px 2px rgba(2,6,23,0.42) !important;}'
            + '.dark #tw-share-password-input::placeholder{color:#94a3b8 !important;}'
            + '.dark #tw-share-password-input:focus{border-color:rgba(96,165,250,0.9) !important;box-shadow:0 0 0 3px rgba(59,130,246,0.18),inset 0 1px 2px rgba(2,6,23,0.42) !important;}'
            + '.dark #tw-share-password-generate{background:rgba(15,23,42,0.92) !important;border-color:rgba(71,85,105,0.82) !important;color:#e2e8f0 !important;box-shadow:none !important;}'
            + '.dark #tw-share-password-generate:hover{background:rgba(30,41,59,0.96) !important;border-color:rgba(96,165,250,0.55) !important;color:#ffffff !important;}'
            + '.dark .sticky.top-0.z-30.bg-gradient-to-r.from-primary.to-secondary{background:#1e293b !important;background-image:none !important;border-bottom:1px solid rgba(148,163,184,0.10) !important;}'
            + '.dark .sticky.top-0.z-30.bg-gradient-to-r.from-primary.to-secondary .px-4.py-2\\.5{background-color:inherit !important;background-image:none !important;}'
            + '.dark .sticky.top-0.z-30.bg-gradient-to-r.from-primary.to-secondary [data-dropdown-root]{background-color:inherit !important;background-image:none !important;}'
            + '.dark .sticky.top-0.z-30.bg-gradient-to-r.from-primary.to-secondary [data-dropdown-trigger]{background-color:inherit !important;background-image:none !important;}'
            + '.dark .sticky.top-0.z-30.bg-gradient-to-r.from-primary.to-secondary::before{display:none !important;}'
            + '.dark .sticky.top-0.z-30.bg-gradient-to-r.from-primary.to-secondary::after{display:none !important;}'
            + '.dark #settings-page .md\\:hidden.sticky { background: #1e293b !important; background-image: none !important; border-bottom: 1px solid rgba(148,163,184,0.10) !important; }'
            + '.dark #settings-page .md\\:hidden.sticky::before { display: none !important; }'
            + '.dark #settings-page .md\\:hidden.sticky::after { display: none !important; }'
            + '.dark #settings-mobile-menu-btn { border-color: rgba(255,255,255,0.2) !important; }'
            + '.dark #settings-page .md\\:hidden.sticky [data-dropdown-panel] { background: #1e293b !important; border-color: rgba(51,65,85,0.8) !important; }'
            + '.dark #settings-page .md\\:hidden.sticky [data-dropdown-panel] a:not(.text-primary) { color: #cbd5e1 !important; }'
            + '.dark #settings-page .md\\:hidden.sticky [data-dropdown-panel] a:hover { background: rgba(255,255,255,0.05) !important; color: #f8fafc !important; }';
        document.head.appendChild(style);
    };

    var enhanceShareAccessPanel = function(root) {
        var scope = root && root.querySelectorAll ? root : document;
        var radios = scope.querySelectorAll('input[name="tw-share-access-mode"]');

        radios.forEach(function(radio) {
            var label = radio.closest('label');
            var group = radio.closest('div');

            if (label) {
                label.classList.add(shareAccessLabelClass);
            }

            if (group) {
                group.classList.add(shareAccessGroupClass);
            }
        });
    };

    var observeDynamicThemeTargets = function() {
        if (!document.body || typeof MutationObserver === 'undefined') {
            return;
        }

        var observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                mutation.addedNodes.forEach(function(node) {
                    if (!node || node.nodeType !== 1) {
                        return;
                    }

                    enhanceShareAccessPanel(node);
                });
            });
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    };

    ensureSharedThemeStyles();
    enhanceShareAccessPanel(document);
    observeDynamicThemeTargets();

    var applyThemeMode = function(modeKey) {
        var isDark = modeKey === 'dark' || (modeKey === 'auto' && systemThemeMedia.matches);
        if (isDark) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
        try {
            localStorage.setItem('site_theme_mode', modeKey);
        } catch(e) {}
    };

    var renderThemeModeToggle = function(button, modeKey) {
        if (!button) return;
        var currentMode = themeModeMap[modeKey] ? modeKey : 'auto';
        button.setAttribute('data-theme-mode', currentMode);
        var modeInfo = themeModeMap[currentMode];
        button.setAttribute('aria-label', '切换显示模式，当前：' + modeInfo.label);
        button.setAttribute('title', '显示模式：' + modeInfo.label);
        var icons = button.querySelectorAll('[data-theme-mode-icon]');
        icons.forEach(function(iconNode) {
            var isActive = iconNode.getAttribute('data-theme-mode-icon') === modeInfo.icon;
            if (isActive) {
                iconNode.classList.remove('opacity-0', 'scale-50', '-rotate-90', 'pointer-events-none');
                iconNode.classList.add('opacity-100', 'scale-100', 'rotate-0');
            } else {
                iconNode.classList.remove('opacity-100', 'scale-100', 'rotate-0');
                iconNode.classList.add('opacity-0', 'scale-50', '-rotate-90', 'pointer-events-none');
            }
        });
    };

    systemThemeMedia.addEventListener('change', function() {
        try {
            var currentMode = localStorage.getItem('site_theme_mode') || 'auto';
            if (currentMode === 'auto') {
                applyThemeMode('auto');
            }
        } catch(e) {}
    });

    document.querySelectorAll('[data-theme-mode-toggle]').forEach(function(button) {
        var initialMode = 'auto';
        try {
            initialMode = localStorage.getItem('site_theme_mode') || 'auto';
        } catch(e) {}

        renderThemeModeToggle(button, initialMode);

        button.addEventListener('click', function() {
            var currentMode = button.getAttribute('data-theme-mode') || 'auto';
            var currentIndex = themeModes.findIndex(function(mode) {
                return mode.key === currentMode;
            });
            var nextMode = themeModes[(currentIndex + 1 + themeModes.length) % themeModes.length];

            applyThemeMode(nextMode.key);

            document.querySelectorAll('[data-theme-mode-toggle]').forEach(function(btn) {
                renderThemeModeToggle(btn, nextMode.key);
            });
        });
    });
})();
