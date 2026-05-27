    function escHtml(v) {
        return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function getPanoramaThumbVersion(fileId) {
        try {
            var raw = window.localStorage.getItem(panoramaThumbVersionKey);
            if (!raw) return '';
            var map = JSON.parse(raw) || {};
            var key = String(fileId || '');
            return map && map[key] ? String(map[key]) : '';
        } catch (e) {
            return '';
        }
    }

    function setPanoramaThumbVersion(fileId, version) {
        try {
            var raw = window.localStorage.getItem(panoramaThumbVersionKey);
            var map = raw ? (JSON.parse(raw) || {}) : {};
            var key = String(fileId || '');
            if (!key) return;
            map[key] = String(version || Date.now());
            window.localStorage.setItem(panoramaThumbVersionKey, JSON.stringify(map));
        } catch (e) {}
    }

    function showNotice(type, message) {
        var classes = type === 'error'
            ? 'border-red-200 bg-red-50 text-red-700'
            : type === 'success'
                ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                : 'border-slate-200 bg-white text-slate-700';
        var icon = type === 'error' ? 'fa-circle-exclamation' : (type === 'success' ? 'fa-circle-check' : 'fa-circle-info');
        if (!noticeStackEl) return;
        var card = document.createElement('div');
        card.className = 'pointer-events-auto min-w-[220px] max-w-[340px] border rounded-lg shadow-sm px-3 py-2 text-sm ' + classes;
        card.innerHTML = '<div class="flex items-start gap-2"><i class="fa-solid ' + icon + ' mt-0.5"></i><div class="flex-1">' + escHtml(message) + '</div></div>';
        noticeStackEl.appendChild(card);
        setTimeout(function() {
            if (card.parentNode) {
                card.parentNode.removeChild(card);
            }
        }, 2200);
    }

    function showProjectSavedToast(message, type) {
        var msg = String(message || '').trim();
        var toastType = type || 'success';
        if (typeof window.showTwToast === 'function') {
            window.showTwToast({
                type: toastType,
                title: toastType === 'success' ? '保存成功' : '提示',
                message: msg || (toastType === 'success' ? '项目已保存' : ''),
                duration: 2800
            });
            return;
        }
        showNotice(toastType, msg || (toastType === 'success' ? '项目已保存' : ''));
    }

    function showProjectHintToast(message, type, appendSaveHint) {
        var msg = String(message || '').trim();
        var needSaveHint = appendSaveHint !== false;
        if (needSaveHint && msg && msg.indexOf('保存项目后生效') < 0) {
            msg += '，保存项目后生效';
        }
        var toastType = type || 'info';
        if (typeof window.showTwToast === 'function') {
            window.showTwToast({
                type: toastType,
                title: '提示',
                message: msg,
                duration: 2800
            });
            return;
        }
        showNotice(toastType, msg);
    }

    window.panoramaProjectEscapeHtml = function(value) {
        return escHtml(value);
    };
    window.panoramaProjectShowHint = function(message) {
        showProjectSavedToast(String(message || '操作失败'), 'error');
    };
    window.panoramaProjectAjaxAction = function(formData) {
        var fd = formData instanceof FormData ? formData : new FormData();
        if (!fd.has('is_ajax')) {
            fd.append('is_ajax', '1');
        }
        if (window.__csrfToken && !fd.has('csrf_token')) {
            fd.append('csrf_token', window.__csrfToken);
        }
        return fetch(buildWorkbenchUrl({ wb: 'panorama' }), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': window.__csrfToken || ''
            },
            body: fd
        }).then(function(resp) {
            return resp.text().then(function(text) {
                var data = null;
                try {
                    data = text ? JSON.parse(text) : {};
                } catch (e) {
                    throw new Error('服务器返回了非 JSON 响应');
                }
                if (!resp.ok) {
                    throw new Error((data && data.message) || '操作失败');
                }
                return data;
            });
        });
    };
    window.openPanoramaProjectModal = function(title, html, options) {
        var overlay = document.getElementById('tw-media-overlay-panorama-project');
        var panel = document.getElementById('tw-media-panel-panorama-project');
        var titleEl = document.getElementById('tw-media-title-panorama-project');
        var body = document.getElementById('tw-media-body-panorama-project');
        if (!overlay || !panel || !titleEl || !body) return;
        var closeOnBackdrop = !!(options && options.closeOnBackdrop);
        var maxWidth = options && options.maxWidth ? String(options.maxWidth) : '';
        overlay.setAttribute('data-close-on-backdrop', closeOnBackdrop ? '1' : '0');
        if (!overlay.hasAttribute('data-backdrop-bound')) {
            overlay.setAttribute('data-backdrop-bound', '1');
            overlay.addEventListener('click', function(e) {
                if (e.target !== overlay) return;
                if ((overlay.getAttribute('data-close-on-backdrop') || '0') !== '1') return;
                window.closePanoramaProjectModal();
            });
        }
        titleEl.textContent = title;
        body.innerHTML = html;
        panel.style.maxWidth = maxWidth || '';
        overlay.classList.remove('hidden');
        void overlay.offsetWidth;
        overlay.classList.remove('opacity-0');
        panel.classList.remove('scale-95', 'opacity-0');
        panel.classList.add('scale-100', 'opacity-100');
    };
    window.closePanoramaProjectModal = function() {
        var overlay = document.getElementById('tw-media-overlay-panorama-project');
        var panel = document.getElementById('tw-media-panel-panorama-project');
        if (!overlay || !panel) return;
        overlay.classList.add('opacity-0');
        panel.style.maxWidth = '';
        panel.classList.remove('scale-100', 'opacity-100');
        panel.classList.add('scale-95', 'opacity-0');
        setTimeout(function() {
            overlay.classList.add('hidden');
        }, 200);
    };
<?php echo renderPanoramaProjectShareScriptJs(
    $editorShareTemplateHtml,
    $workbenchUrl('panorama-view'),
    $panoramaPermalinkMode ?? 'query',
    $baseScript ?? '/index.php',
    $panoramaBaseDir ?? '',
    '/vr',
    $shareQrProviderConfigs ?? []
); ?>

    function flattenEditorCategories(categories, parentId, level) {
        var result = [];
        (categories || []).forEach(function(item) {
            var pid = item.parent_id == null ? null : parseInt(item.parent_id, 10);
            if (pid === parentId) {
                item.__level = level;
                result.push(item);
                result = result.concat(flattenEditorCategories(categories, parseInt(item.id, 10), level + 1));
            }
        });
        return result;
    }

    function renderCategoryOptions(items) {
        if (!workCategorySelectEl) return;
        var selected = String(workCategorySelectEl.value || '');
        var flat = flattenEditorCategories(items || [], null, 0);
        var html = '';
        flat.forEach(function(item) {
            var id = parseInt(item.id, 10);
            var safeName = escHtml(String(item.name || ''));
            var prefix = item.__level > 0 ? ('&nbsp;&nbsp;&nbsp;&nbsp;'.repeat(item.__level) + '├─ ') : '';
            html += '<option value="' + String(id) + '">' + prefix + safeName + '</option>';
        });
        if (!flat.length) {
            html = '<option value="">暂无分类，请先在分类管理中添加</option>';
        }
        workCategorySelectEl.innerHTML = html;

        if (selected) {
            var hasSelected = Array.prototype.some.call(workCategorySelectEl.options, function(opt) {
                return String(opt.value) === selected;
            });
            if (hasSelected) {
                workCategorySelectEl.value = selected;
            }
        }
    }

    function loadAllCategories() {
        if (!workCategorySelectEl) return;
        fetch(buildWorkbenchUrl({ wb: 'panorama', action: 'list_categories' }), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data || !data.success || !Array.isArray(data.data)) return;
                renderCategoryOptions(data.data);
            })
            .catch(function() {});
    }

    function toFiniteNumber(value, fallback) {
        var n = Number(value);
        return Number.isFinite(n) ? n : fallback;
    }

    function normalizeHotspotTarget(raw) {
        var val = String(raw == null ? '' : raw).trim();
        if (val === '_self' || val === '_blank' || val === 'modal') return val;
        return '_blank';
    }

    function normalizeHotspotType(raw) {
        var val = String(raw == null ? '' : raw).trim();
        if (val === 'link' || val === 'info' || val === 'article' || val === 'scene' || val === 'image' || val === 'video') return val;
        return 'scene';
    }

    function normalizeHotspotImageSource(raw) {
        var val = String(raw == null ? '' : raw).trim();
        if (val === 'library') return 'library';
        return 'url';
    }

    function normalizeHotspotVideoSource(raw) {
        var val = String(raw == null ? '' : raw).trim();
        if (val === 'library') return 'library';
        return 'url';
    }

    function normalizeHotspotIconStyle(raw) {
        var val = String(raw == null ? '' : raw).trim().toLowerCase();
        if (val === 'fa-solid') return 'solid';
        if (val === 'fa-regular') return 'regular';
        if (val === 'fa-brands') return 'brands';
        if (val === 'solid' || val === 'regular' || val === 'brands') return val;
        return '';
    }

    function getHotspotIconStyleClass(style) {
        var normalized = normalizeHotspotIconStyle(style);
        return HOTSPOT_ICON_STYLE_CLASS_MAP[normalized] || 'fa-solid';
    }

    function getHotspotDefaultIconDescriptor(type) {
        var key = normalizeHotspotType(type);
        if (key === 'link') return { iconClass: 'fa-share', iconStyle: 'solid' };
        if (key === 'article') return { iconClass: 'fa-newspaper', iconStyle: 'solid' };
        if (key === 'scene') return { iconClass: 'fa-location-dot', iconStyle: 'solid' };
        if (key === 'image') return { iconClass: 'fa-image', iconStyle: 'solid' };
        if (key === 'video') return { iconClass: 'fa-play', iconStyle: 'solid' };
        return { iconClass: 'fa-message', iconStyle: 'solid' };
    }

    function normalizeHotspotIconClass(raw) {
        var val = String(raw == null ? '' : raw).trim().toLowerCase();
        if (!val) return '';
        if (val.indexOf('fa-solid') >= 0 || val.indexOf('fa ') === 0) {
            var match = val.match(/fa-([a-z0-9-]+)/);
            if (match && match[0]) {
                val = match[0];
            }
        }
        if (!/^fa-[a-z0-9-]+$/.test(val)) return '';
        return val;
    }

    function getResolvedHotspotIconDescriptor(type, customIconClass, customIconStyle) {
        var iconClass = normalizeHotspotIconClass(customIconClass);
        var iconStyle = normalizeHotspotIconStyle(customIconStyle);
        if (iconClass) {
            return {
                iconClass: iconClass,
                iconStyle: iconStyle || 'solid'
            };
        }
        return getHotspotDefaultIconDescriptor(type);
    }

    function getHotspotIconKeyword(iconClass) {
        return String(iconClass || '').replace(/^fa-/, '').replace(/-/g, ' ').trim();
    }

    function getFontAwesomeMetadataBaseUrl() {
        if (window.__twFontAwesomeMetadataBaseUrl) {
            return String(window.__twFontAwesomeMetadataBaseUrl);
        }
        var links = document.querySelectorAll('link[href*="@fortawesome/fontawesome-free"]');
        for (var i = 0; i < links.length; i += 1) {
            var href = String(links[i].getAttribute('href') || '').trim();
            var match = href.match(/^(https?:\/\/[^?#]+\/@fortawesome\/fontawesome-free@([^/]+))\/css\/[^?#]+$/i);
            if (match && match[1]) {
                return match[1] + '/metadata';
            }
        }
        return 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@7.2.0/metadata';
    }

    function getFontAwesomeMetadataUrl() {
        return getFontAwesomeMetadataBaseUrl() + '/icon-families.json';
    }

    function getFontAwesomeCategoriesUrl() {
        return getFontAwesomeMetadataBaseUrl() + '/categories.yml';
    }

    function buildHotspotFallbackIcons() {
        return HOTSPOT_ICON_FALLBACK_POOL.map(function(item) {
            return {
                iconClass: item.iconClass,
                iconStyle: item.iconStyle,
                label: item.label,
                categories: [],
                searchText: String([item.iconClass, item.label].concat(item.searchTerms || []).join(' ')).toLowerCase()
            };
        });
    }

    function parseFontAwesomeCategoriesYaml(text) {
        var categories = [];
        var current = null;
        var inIcons = false;
        String(text || '').split(/\r?\n/).forEach(function(line) {
            if (!line) return;
            var categoryMatch = line.match(/^([a-z0-9-]+):\s*$/i);
            if (categoryMatch) {
                if (current) categories.push(current);
                current = {
                    value: String(categoryMatch[1] || '').trim(),
                    label: String(categoryMatch[1] || '').trim(),
                    icons: []
                };
                inIcons = false;
                return;
            }
            if (!current) return;
            var labelMatch = line.match(/^  label:\s*(.+)\s*$/);
            if (labelMatch) {
                current.label = String(labelMatch[1] || '').trim();
                inIcons = false;
                return;
            }
            if (/^  icons:\s*$/.test(line)) {
                inIcons = true;
                return;
            }
            if (inIcons) {
                var iconMatch = line.match(/^    -\s+(.+)\s*$/);
                if (iconMatch) {
                    var iconName = String(iconMatch[1] || '').trim();
                    if ((iconName.charAt(0) === '\'' && iconName.charAt(iconName.length - 1) === '\'') || (iconName.charAt(0) === '"' && iconName.charAt(iconName.length - 1) === '"')) {
                        iconName = iconName.slice(1, -1);
                    }
                    if (iconName) current.icons.push(iconName);
                }
            }
        });
        if (current) categories.push(current);
        return categories;
    }

    function renderHotspotIconCategoryOptions() {
        if (!hotspotIconCategoryEl) return;
        var html = '<option value="all">全部分类</option>';
        hotspotOfficialCategories.forEach(function(item) {
            if (!item || !item.value) return;
            var zhLabel = HOTSPOT_OFFICIAL_CATEGORY_LABELS_ZH[item.value] || item.label || item.value;
            html += '<option value="' + escHtml(item.value) + '">' + escHtml(zhLabel) + '</option>';
        });
        hotspotIconCategoryEl.innerHTML = html;
        hotspotIconCategoryEl.value = hotspotIconCategoryValue;
    }

    function loadHotspotAvailableIcons(forceReload) {
        if (!forceReload && Array.isArray(hotspotAvailableIcons) && hotspotAvailableIcons.length) {
            return Promise.resolve(hotspotAvailableIcons.slice());
        }
        if (!forceReload && hotspotAvailableIconsPromise) {
            return hotspotAvailableIconsPromise;
        }
        var jsonRequest = fetch(getFontAwesomeMetadataUrl(), {
            credentials: 'omit',
            cache: 'force-cache'
        }).then(function(response) {
            if (!response || !response.ok) throw new Error('load_failed');
            return response.json();
        });
        var yamlRequest = fetch(getFontAwesomeCategoriesUrl(), {
            credentials: 'omit',
            cache: 'force-cache'
        }).then(function(response) {
            if (!response || !response.ok) throw new Error('load_failed');
            return response.text();
        });
        hotspotAvailableIconsPromise = Promise.all([jsonRequest, yamlRequest]).then(function(results) {
            var payload = results[0] || {};
            var categoriesYaml = results[1] || '';
            var categories = parseFontAwesomeCategoriesYaml(categoriesYaml);
            var iconToCategoriesMap = {};
            hotspotOfficialCategories = categories.map(function(item) {
                return { value: item.value, label: item.label };
            }).sort(function(a, b) {
                return String(a.label || '').localeCompare(String(b.label || ''));
            });
            categories.forEach(function(item) {
                (item.icons || []).forEach(function(iconName) {
                    var key = String(iconName || '').trim();
                    if (!key) return;
                    if (!Array.isArray(iconToCategoriesMap[key])) iconToCategoriesMap[key] = [];
                    iconToCategoriesMap[key].push(item.value);
                });
            });
            var map = {};
            Object.keys(payload || {}).forEach(function(iconKey) {
                var item = payload[iconKey];
                if (!item || typeof item !== 'object') return;
                var freeEntries = item.familyStylesByLicense && Array.isArray(item.familyStylesByLicense.free)
                    ? item.familyStylesByLicense.free
                    : [];
                freeEntries.forEach(function(entry) {
                    if (!entry || typeof entry !== 'object') return;
                    var family = String(entry.family || '').trim().toLowerCase();
                    var style = normalizeHotspotIconStyle(entry.style);
                    if (!style) return;
                    if (family !== 'classic' && style !== 'brands') return;
                    var iconClass = normalizeHotspotIconClass('fa-' + iconKey);
                    if (!iconClass) return;
                    var mapKey = style + '|' + iconClass;
                    if (map[mapKey]) return;
                    var searchTerms = item.search && Array.isArray(item.search.terms) ? item.search.terms : [];
                    map[mapKey] = {
                        iconClass: iconClass,
                        iconStyle: style,
                        label: String(item.label || getHotspotIconKeyword(iconClass)),
                        categories: Array.isArray(iconToCategoriesMap[iconKey]) ? iconToCategoriesMap[iconKey].slice() : [],
                        searchText: String([
                            iconClass,
                            item.label || '',
                            style,
                            searchTerms.join(' '),
                            Array.isArray(iconToCategoriesMap[iconKey]) ? iconToCategoriesMap[iconKey].join(' ') : ''
                        ].join(' ')).toLowerCase()
                    };
                });
            });
            var iconList = Object.keys(map).map(function(key) { return map[key]; }).sort(function(a, b) {
                if (a.iconStyle !== b.iconStyle) return a.iconStyle.localeCompare(b.iconStyle);
                return a.label.localeCompare(b.label);
            });
            hotspotAvailableIcons = iconList.length ? iconList : buildHotspotFallbackIcons();
            renderHotspotIconCategoryOptions();
            hotspotAvailableIconsPromise = null;
            return hotspotAvailableIcons.slice();
        }).catch(function() {
            hotspotAvailableIcons = buildHotspotFallbackIcons();
            hotspotOfficialCategories = [];
            renderHotspotIconCategoryOptions();
            hotspotAvailableIconsPromise = null;
            return hotspotAvailableIcons.slice();
        });
        return hotspotAvailableIconsPromise;
    }

    function renderHotspotIconGridLoading() {
        if (!hotspotIconGridEl) return;
        hotspotIconGridEl.innerHTML = '<div class="col-span-full text-xs text-gray-500 text-center py-10">正在加载图标库...</div>';
    }

    function matchesHotspotIconCategory(item, categoryValue) {
        if (!item) return false;
        var category = String(categoryValue || 'all').trim().toLowerCase();
        if (!category || category === 'all') return true;
        var categories = Array.isArray(item.categories) ? item.categories : [];
        return categories.indexOf(category) >= 0;
    }

    function renderHotspotIconPreview() {
        var customIcon = normalizeHotspotIconClass(hotspotIconEl ? hotspotIconEl.value : '');
        var customStyle = normalizeHotspotIconStyle(hotspotIconStyleEl ? hotspotIconStyleEl.value : '');
        var type = normalizeHotspotType(hotspotTypeEl ? hotspotTypeEl.value : '');
        var resolvedIcon = getResolvedHotspotIconDescriptor(type, customIcon, customStyle);
        var isCustom = !!customIcon;
        if (hotspotIconPreviewEl) {
            hotspotIconPreviewEl.innerHTML = '<i class="' + escHtml(getHotspotIconStyleClass(resolvedIcon.iconStyle) + ' ' + resolvedIcon.iconClass) + '"></i>';
        }
        if (hotspotIconDefaultTagEl) {
            hotspotIconDefaultTagEl.textContent = isCustom
                ? ('自定义图标 · ' + getHotspotIconKeyword(customIcon) + ' · ' + String(customStyle || 'solid'))
                : ('默认图标 · ' + getHotspotTypeLabel(type));
        }
        if (hotspotIconPickerTextEl) {
            hotspotIconPickerTextEl.classList.toggle('hidden', isCustom);
            hotspotIconPickerTextEl.classList.toggle('inline-flex', !isCustom);
        }
        if (hotspotIconHoverActionsEl) {
            hotspotIconHoverActionsEl.classList.toggle('hidden', !isCustom);
            hotspotIconHoverActionsEl.classList.toggle('flex', isCustom);
        }
    }

    function clearHotspotIconSelection() {
        if (hotspotIconEl) hotspotIconEl.value = '';
        if (hotspotIconStyleEl) hotspotIconStyleEl.value = '';
        renderHotspotIconPreview();
    }

    function renderHotspotIconGrid() {
        if (!hotspotIconGridEl) return;
        var keyword = String(hotspotIconSearchEl ? hotspotIconSearchEl.value : '').trim().toLowerCase();
        var currentType = normalizeHotspotType(hotspotTypeEl ? hotspotTypeEl.value : '');
        var selectedCustom = normalizeHotspotIconClass(hotspotIconEl ? hotspotIconEl.value : '');
        var selectedStyle = normalizeHotspotIconStyle(hotspotIconStyleEl ? hotspotIconStyleEl.value : '');
        var defaultDescriptor = getHotspotDefaultIconDescriptor(currentType);
        var html = '';
        var sourceIcons = Array.isArray(hotspotAvailableIcons) && hotspotAvailableIcons.length
            ? hotspotAvailableIcons
            : buildHotspotFallbackIcons();
        sourceIcons.forEach(function(item) {
            if (!item) return;
            var iconClass = normalizeHotspotIconClass(item.iconClass);
            var iconStyle = normalizeHotspotIconStyle(item.iconStyle) || 'solid';
            var label = String(item.label || getHotspotIconKeyword(iconClass));
            var searchText = String(item.searchText || '').toLowerCase();
            if (!matchesHotspotIconCategory(item, hotspotIconCategoryValue)) return;
            if (keyword && searchText.indexOf(keyword) < 0 && label.toLowerCase().indexOf(keyword) < 0 && iconClass.indexOf(keyword) < 0) return;
            var isSelected = selectedCustom
                ? (selectedCustom === iconClass && (selectedStyle || 'solid') === iconStyle)
                : (defaultDescriptor.iconClass === iconClass && defaultDescriptor.iconStyle === iconStyle);
            html += '<button type="button" class="h-16 rounded-lg border flex flex-col items-center justify-center gap-1 text-[11px] transition-colors '
                + (isSelected ? 'border-blue-400 bg-blue-50 text-blue-600' : 'border-gray-200 bg-white text-gray-600 hover:border-blue-300 hover:bg-blue-50/60')
                + '" data-hotspot-icon-value="' + escHtml(iconClass) + '" data-hotspot-icon-style="' + escHtml(iconStyle) + '" title="' + escHtml(label + ' (' + iconStyle + ')') + '">';
            html += '<i class="' + escHtml(getHotspotIconStyleClass(iconStyle) + ' ' + iconClass) + ' text-base"></i>';
            html += '<span class="truncate max-w-[88%]">' + escHtml(label) + '</span>';
            html += '</button>';
        });
        if (!html) {
            html = '<div class="col-span-full text-xs text-gray-500 text-center py-10">没有匹配的图标</div>';
        }
        hotspotIconGridEl.innerHTML = html;
        hotspotIconGridEl.querySelectorAll('[data-hotspot-icon-value]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var iconClass = normalizeHotspotIconClass(this.getAttribute('data-hotspot-icon-value'));
                var iconStyle = normalizeHotspotIconStyle(this.getAttribute('data-hotspot-icon-style'));
                if (!iconClass) return;
                if (hotspotIconEl) hotspotIconEl.value = iconClass;
                if (hotspotIconStyleEl) hotspotIconStyleEl.value = iconStyle || 'solid';
                renderHotspotIconPreview();
                closeHotspotIconModal();
                if (editingHotspotId) syncHotspotsDraftToViewerFrame(null, true);
            });
        });
    }

    function openHotspotIconModal() {
        if (!hotspotIconModalEl || !hotspotIconModalPanelEl) return;
        hotspotIconModalVisible = true;
        hotspotIconModalEl.classList.remove('hidden');
        hotspotIconModalEl.classList.add('flex');
        hotspotIconModalEl.setAttribute('aria-hidden', 'false');
        if (hotspotIconSearchEl) hotspotIconSearchEl.value = '';
        hotspotIconCategoryValue = 'all';
        if (hotspotIconCategoryEl) hotspotIconCategoryEl.value = 'all';
        hotspotAvailableIcons = null;
        renderHotspotIconGridLoading();
        loadHotspotAvailableIcons(true).then(function() {
            if (!hotspotIconModalVisible) return;
            renderHotspotIconGrid();
        });
        void hotspotIconModalEl.offsetWidth;
        hotspotIconModalEl.classList.add('opacity-100');
        hotspotIconModalPanelEl.classList.remove('opacity-0', 'scale-95');
        hotspotIconModalPanelEl.classList.add('opacity-100', 'scale-100');
        if (hotspotIconSearchEl) hotspotIconSearchEl.focus();
    }

    function closeHotspotIconModal() {
        if (!hotspotIconModalEl || !hotspotIconModalPanelEl) return;
        hotspotIconModalVisible = false;
        hotspotIconModalEl.classList.remove('opacity-100');
        hotspotIconModalPanelEl.classList.remove('opacity-100', 'scale-100');
        hotspotIconModalPanelEl.classList.add('opacity-0', 'scale-95');
        setTimeout(function() {
            if (hotspotIconModalVisible) return;
            hotspotIconModalEl.classList.add('hidden');
            hotspotIconModalEl.classList.remove('flex');
            hotspotIconModalEl.setAttribute('aria-hidden', 'true');
        }, 220);
    }

    function normalizeSceneHotspot(item, idx) {
        var source = item && typeof item === 'object' ? item : {};
        return {
            id: String(source.id || makeId('hotspot_' + idx)),
            name: String(source.name || ('热点' + (idx + 1))),
            showName: source.showName !== false,
            type: normalizeHotspotType(source.type),
            yaw: toFiniteNumber(source.yaw, 0),
            pitch: toFiniteNumber(source.pitch, 0),
            linkUrl: String(source.linkUrl || ''),
            linkTarget: normalizeHotspotTarget(source.linkTarget),
            infoTitle: String(source.infoTitle || ''),
            infoContent: String(source.infoContent || ''),
            articleId: String(source.articleId || ''),
            articleTitle: String(source.articleTitle || ''),
            articleTarget: normalizeHotspotTarget(source.articleTarget),
            targetSceneId: String(source.targetSceneId || ''),
            targetSceneFolderId: String(source.targetSceneFolderId || ''),
            iconStyle: normalizeHotspotIconStyle(source.iconStyle || source.iconFamily || source.iconPrefix || ''),
            imageSource: normalizeHotspotImageSource(source.imageSource),
            imageUrl: normalizeSiteAssetUrl(source.imageUrl),
            imageLibraryName: String(source.imageLibraryName || ''),
            imageLibraryUrl: normalizeSiteAssetUrl(
                source.imageLibraryUrl ||
                (normalizeHotspotImageSource(source.imageSource) === 'library' ? source.imageUrl : '')
            ),
            videoSource: normalizeHotspotVideoSource(source.videoSource),
            videoUrl: normalizeSiteAssetUrl(source.videoUrl),
            videoLibraryName: String(source.videoLibraryName || ''),
            iconClass: normalizeHotspotIconClass(source.iconClass || source.icon || ''),
            videoLibraryUrl: normalizeSiteAssetUrl(
                source.videoLibraryUrl ||
                (normalizeHotspotVideoSource(source.videoSource) === 'library' ? source.videoUrl : '')
            )
        };
    }

    function normalizeSceneItem(item, idx) {
        var source = item && typeof item === 'object' ? item : {};
        var hotspots = [];
        if (Array.isArray(source.hotspots)) {
            hotspots = source.hotspots.map(function(h, hotspotIdx) {
                return normalizeSceneHotspot(h, hotspotIdx);
            });
        }
        var viewGlobal = folderState && typeof folderState === 'object' ? folderState.viewGlobal : null;
        return {
            id: String(source.id || ''),
            name: String(source.name || ''),
            thumb: normalizeSiteAssetUrl(source.thumb),
            folderId: String(source.folderId || ''),
            hotspots: hotspots,
            view: normalizeSceneViewConfig(source.view, viewGlobal)
        };
    }

    function normalizeMusicTrackSceneRef(raw) {
        var source = raw && typeof raw === 'object' ? raw : {};
        var sceneId = String(source.id || source.sceneId || '').trim();
        var folderId = String(source.folderId || '').trim();
        if (!sceneId || !folderId) return null;
        return { id: sceneId, folderId: folderId };
    }

    function normalizeMusicTrack(item, idx) {
        var source = item && typeof item === 'object' ? item : {};
        var targetScenes = [];
        if (Array.isArray(source.targetScenes)) {
            source.targetScenes.forEach(function(sceneRef) {
                var normalized = normalizeMusicTrackSceneRef(sceneRef);
                if (normalized) targetScenes.push(normalized);
            });
        }
        var volume = Number(source.volume);
        if (!Number.isFinite(volume)) volume = 80;
        volume = Math.max(0, Math.min(100, Math.round(volume)));
        
        return {
            id: String(source.id || makeId('music_' + idx)),
            name: String(source.name || ('音乐' + (idx + 1))),
            audioUrl: normalizeSiteAssetUrl(source.audioUrl),
            audioName: String(source.audioName || '').trim(),
            thumb: normalizeSiteAssetUrl(source.thumb),
            coverSource: normalizeSiteAssetUrl(source.coverSource || source.thumbSource || ''),
            loop: source.loop !== false,
            volume: volume,
            targetScenes: targetScenes
        };
    }

    function normalizeMusicAutoplay(raw) {
        if (raw === false) return false;
        return true;
    }

    function normalizeMusicTracks(items) {
        var list = Array.isArray(items) ? items : [];
        var normalized = [];
        var usedIds = {};
        list.forEach(function(item, idx) {
            var track = normalizeMusicTrack(item, idx);
            var id = String(track.id || '').trim();
            if (!id) {
                track.id = makeId('music_' + idx);
                id = track.id;
            }
            if (usedIds[id]) {
                track.id = makeId('music_' + idx);
                id = track.id;
            }
            usedIds[id] = true;
            normalized.push(track);
        });
        return normalized;
    }

    function normalizeViewAngle(raw, fallback, min, max) {
        var value = Number(raw);
        if (!Number.isFinite(value)) value = Number(fallback);
        if (!Number.isFinite(value)) value = 0;
        return Math.max(min, Math.min(max, Math.round(value * 100) / 100));
    }

    function normalizeViewGlobalConfig(raw) {
        var source = raw && typeof raw === 'object' ? raw : {};
        var minFov = normalizeViewAngle(source.minFov, 40, 30, 110);
        var defaultFov = normalizeViewAngle(source.defaultFov, 75, 30, 120);
        var maxFov = normalizeViewAngle(source.maxFov, 95, 40, 120);
        if (minFov > defaultFov) defaultFov = minFov;
        if (defaultFov > maxFov) maxFov = defaultFov;
        if (minFov > maxFov) maxFov = minFov;
        return {
            minFov: minFov,
            defaultFov: defaultFov,
            maxFov: maxFov
        };
    }

    function normalizeSceneYawRange(rawMin, rawMax) {
        var yawMin = normalizeViewAngle(rawMin, -180, -360, 360);
        var yawMax = normalizeViewAngle(rawMax, 180, -360, 360);
        if (yawMin > yawMax) yawMax = yawMin;
        if (yawMax - yawMin > 360) {
            var center = (yawMin + yawMax) / 2;
            yawMin = center - 180;
            yawMax = center + 180;
            if (yawMin < -360) {
                yawMax += (-360 - yawMin);
                yawMin = -360;
            }
            if (yawMax > 360) {
                yawMin -= (yawMax - 360);
                yawMax = 360;
            }
            yawMin = Math.max(-360, Math.min(360, Math.round(yawMin * 100) / 100));
            yawMax = Math.max(-360, Math.min(360, Math.round(yawMax * 100) / 100));
        }
        return {
            yawMin: yawMin,
            yawMax: yawMax
        };
    }

    function normalizeSceneViewConfig(raw, viewGlobal) {
        var source = raw && typeof raw === 'object' ? raw : {};
        var globalConfig = normalizeViewGlobalConfig(viewGlobal);
        var yawRange = normalizeSceneYawRange(source.yawMin, source.yawMax);
        var yawMin = yawRange.yawMin;
        var yawMax = yawRange.yawMax;
        var pitchMin = normalizeViewAngle(source.pitchMin, -180, -180, 180);
        var pitchMax = normalizeViewAngle(source.pitchMax, 180, -180, 180);
        if (pitchMin > pitchMax) pitchMax = pitchMin;
        var initialFov = normalizeViewAngle(source.initialFov, globalConfig.defaultFov, globalConfig.minFov, globalConfig.maxFov);
        return {
            initialYaw: normalizeViewAngle(source.initialYaw, 0, yawMin, yawMax),
            initialPitch: normalizeViewAngle(source.initialPitch, 0, pitchMin, pitchMax),
            initialFov: initialFov,
            yawMin: yawMin,
            yawMax: yawMax,
            pitchMin: pitchMin,
            pitchMax: pitchMax
        };
    }

    function normalizeSubtitleDisplayMode(raw) {
        return String(raw || '').trim() === 'static' ? 'static' : 'scroll';
    }

    function normalizeSubtitleClickAction(raw) {
        return String(raw || '').trim() === 'link' ? 'link' : 'none';
    }

    function normalizeSubtitleColor(raw, fallback) {
        var value = String(raw || '').trim();
        if (/^#[0-9a-f]{6}$/i.test(value)) {
            return value.toUpperCase();
        }
        return String(fallback || '#FFFFFF').toUpperCase();
    }

    function normalizeSubtitleItem(item, idx) {
        var source = item && typeof item === 'object' ? item : {};
        var contentSource = source.content;
        if (contentSource == null && source.text != null) {
            contentSource = source.text;
        }
        if (contentSource == null) {
            contentSource = '字幕' + (idx + 1);
        }
        var fontSize = Number(source.fontSize);
        var letterSpacing = Number(source.letterSpacing);
        var scrollSpeed = Number(source.scrollSpeed);
        var duration = Number(source.duration);
        if (!Number.isFinite(fontSize)) fontSize = 14;
        if (!Number.isFinite(letterSpacing)) letterSpacing = 0;
        if (!Number.isFinite(scrollSpeed)) scrollSpeed = 100;
        if (!Number.isFinite(duration)) duration = 5;
        return {
            id: String(source.id || makeId('subtitle_' + idx)),
            content: String(contentSource || '').trim(),
            fontFamily: String(source.fontFamily || '').trim(),
            fontSize: Math.max(12, Math.min(96, Math.round(fontSize))),
            textColor: normalizeSubtitleColor(source.textColor, '#FFFFFF'),
            backgroundColor: normalizeSubtitleColor(source.backgroundColor, '#000000'),
            letterSpacing: Math.max(0, Math.min(50, Math.round(letterSpacing))),
            displayMode: normalizeSubtitleDisplayMode(source.displayMode),
            scrollSpeed: Math.max(50, Math.min(200, Math.round(scrollSpeed))),
            duration: Math.max(3, Math.min(30, Math.round(duration))),
            clickAction: normalizeSubtitleClickAction(source.clickAction),
            linkUrl: String(source.linkUrl || '').trim(),
            linkTarget: normalizeHotspotTarget(source.linkTarget)
        };
    }

    function normalizeSubtitleGlobalDisplayMode(raw, subtitles) {
        var firstSubtitle = Array.isArray(subtitles) && subtitles.length ? (subtitles[0] || {}) : {};
        return normalizeSubtitleDisplayMode(raw || firstSubtitle.displayMode || 'scroll');
    }

    function normalizeSubtitleGlobalScrollSpeed(raw, subtitles) {
        var firstSubtitle = Array.isArray(subtitles) && subtitles.length ? (subtitles[0] || {}) : {};
        var value = Number(raw != null ? raw : firstSubtitle.scrollSpeed);
        if (!Number.isFinite(value)) value = 100;
        return Math.max(50, Math.min(200, Math.round(value)));
    }

    function normalizeSubtitleGlobalDuration(raw, subtitles) {
        var firstSubtitle = Array.isArray(subtitles) && subtitles.length ? (subtitles[0] || {}) : {};
        var value = Number(raw != null ? raw : firstSubtitle.duration);
        if (!Number.isFinite(value)) value = 5;
        return Math.max(3, Math.min(30, Math.round(value)));
    }

    function normalizeSubtitles(items) {
        var list = Array.isArray(items) ? items : [];
        var normalized = [];
        var usedIds = {};
        list.slice(0, 5).forEach(function(item, idx) {
            var subtitle = normalizeSubtitleItem(item, idx);
            var id = String(subtitle.id || '').trim();
            if (!id || usedIds[id]) {
                subtitle.id = makeId('subtitle_' + idx);
                id = subtitle.id;
            }
            usedIds[id] = true;
            normalized.push(subtitle);
        });
        return normalized;
    }

    function parseAndNormalizeFolderState(parsed) {
        if (!parsed || !Array.isArray(parsed.folders)) return null;
        var normalized = [];
        var hasParentField = false;
        parsed.folders.forEach(function(item) {
            if (!item) return;
            var id = String(item.id || '').trim();
            var name = String(item.name || '').trim();
            if (!id || !name) return;
            if (Object.prototype.hasOwnProperty.call(item, 'parentId')) {
                hasParentField = true;
            }
            normalized.push({ id: id, name: name, parentId: item.parentId == null || item.parentId === '' ? null : String(item.parentId) });
        });
        if (!normalized.length) return null;
        if (!hasParentField) {
            var migrated = [];
            normalized.forEach(function(item, idx) {
                var rootId = 'legacy_root_' + item.id;
                migrated.push({ id: rootId, name: item.name || ('分组' + (idx + 1)), parentId: null });
            });
            var normalizedTracks = normalizeMusicTracks(parsed.musicTracks);
            var normalizedSubtitles = normalizeSubtitles(parsed.subtitles);
            return {
                folders: migrated,
                activeRootId: migrated[0].id,
                activeFolderId: '',
                activeSceneId: '',
                scenes: (Array.isArray(parsed.scenes) ? parsed.scenes : []).map(function(scene, sceneIdx) {
                    var normalizedScene = normalizeSceneItem(scene, sceneIdx);
                    normalizedScene.folderId = '';
                    return normalizedScene;
                }),
                musicTracks: normalizedTracks,
                musicAutoplay: normalizeMusicAutoplay(parsed.musicAutoplay),
                viewGlobal: normalizeViewGlobalConfig(parsed.viewGlobal),
                subtitles: normalizedSubtitles,
                subtitleDisplayMode: normalizeSubtitleGlobalDisplayMode(parsed.subtitleDisplayMode, normalizedSubtitles),
                subtitleScrollSpeed: normalizeSubtitleGlobalScrollSpeed(parsed.subtitleScrollSpeed, normalizedSubtitles),
                subtitleDuration: normalizeSubtitleGlobalDuration(parsed.subtitleDuration, normalizedSubtitles),
                logo: normalizeLogoConfig(parsed.logo),
                uiLanguage: normalizeUiLanguage(parsed.uiLanguage || parsed.language)
            };
        }
        var normalizedTracks = normalizeMusicTracks(parsed.musicTracks);
        var normalizedSubtitles = normalizeSubtitles(parsed.subtitles);
        var normalizedViewGlobal = normalizeViewGlobalConfig(parsed.viewGlobal);
        var previousViewGlobal = folderState && folderState.viewGlobal ? folderState.viewGlobal : null;
        if (folderState && typeof folderState === 'object') {
            folderState.viewGlobal = normalizedViewGlobal;
        }
        var normalizedScenes = Array.isArray(parsed.scenes) ? parsed.scenes.map(function(scene, sceneIdx) {
            return normalizeSceneItem(scene, sceneIdx);
        }) : [];
        if (folderState && typeof folderState === 'object') {
            folderState.viewGlobal = previousViewGlobal;
        }
        return {
            folders: normalized,
            activeRootId: String(parsed.activeRootId || ''),
            activeFolderId: String(parsed.activeFolderId || ''),
            activeSceneId: String(parsed.activeSceneId || ''),
            scenes: normalizedScenes,
            musicTracks: normalizedTracks,
            musicAutoplay: normalizeMusicAutoplay(parsed.musicAutoplay),
            viewGlobal: normalizedViewGlobal,
            subtitles: normalizedSubtitles,
            subtitleDisplayMode: normalizeSubtitleGlobalDisplayMode(parsed.subtitleDisplayMode, normalizedSubtitles),
            subtitleScrollSpeed: normalizeSubtitleGlobalScrollSpeed(parsed.subtitleScrollSpeed, normalizedSubtitles),
            subtitleDuration: normalizeSubtitleGlobalDuration(parsed.subtitleDuration, normalizedSubtitles),
            logo: normalizeLogoConfig(parsed.logo),
            uiLanguage: normalizeUiLanguage(parsed.uiLanguage || parsed.language)
        };
    }

    function normalizeUiLanguage(raw) {
        var value = String(raw || '').trim().toLowerCase();
        if (value === 'en' || value === 'en-us' || value === 'english') return 'en-US';
        return 'zh-CN';
    }

    window.normalizePanoramaSiteAssetUrl = window.normalizePanoramaSiteAssetUrl || function(raw) {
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
    };

    function normalizeSiteAssetUrl(raw) {
        return window.normalizePanoramaSiteAssetUrl ? window.normalizePanoramaSiteAssetUrl(raw) : String(raw || '').trim();
    }

    function normalizeLogoConfig(raw) {
        if (window.PanoramaLogoShared && typeof window.PanoramaLogoShared.normalizeConfig === 'function') {
            var normalized = window.PanoramaLogoShared.normalizeConfig(raw);
            if (normalized && typeof normalized === 'object') {
                normalized.src = normalizeSiteAssetUrl(normalized.src);
            }
            return normalized;
        }
        return { type: 'none', src: '', clickAction: 'none', linkUrl: '', linkTarget: '_blank' };
    }

    function extractSceneThumb(sceneId) {
        var targetId = String(sceneId || '').trim();
        if (!targetId) return '';
        var scene = (folderState.scenes || []).find(function(item) {
            return String(item && item.id || '') === targetId;
        });
        return String(scene && scene.thumb || '').trim();
    }

    function getFallbackProjectCoverThumb() {
        if (Array.isArray(folderState.scenes) && folderState.scenes.length) {
            return String(folderState.scenes[0] && folderState.scenes[0].thumb || '').trim();
        }
        return '';
    }

    function ensureProjectCoverDefault() {
        if (String(projectCoverThumb || '').trim()) return;
        var defaultThumb = getFallbackProjectCoverThumb();
        if (!defaultThumb) return;
        projectCoverThumb = defaultThumb;
        if (!workInfoDraft) {
            createWorkInfoDraftFromCommitted();
        } else {
            workInfoDraft.coverThumb = defaultThumb;
        }
    }

    function getResolvedProjectCoverThumb() {
        return String(projectCoverThumb || '').trim();
    }

    function getVersionedProjectCoverThumbSrc(coverThumb) {
        var base = String(coverThumb || '').trim();
        if (!base) return '';
        var sceneIdForCover = '';
        (folderState.scenes || []).some(function(scene) {
            if (!scene) return false;
            var thumb = String(scene.thumb || '').trim();
            if (thumb && thumb === base) {
                sceneIdForCover = String(scene.id || '').trim();
                return true;
            }
            return false;
        });
        if (!sceneIdForCover) return base;
        var thumbVersion = getPanoramaThumbVersion(sceneIdForCover);
        if (!thumbVersion) return base;
        return base + (base.indexOf('?') >= 0 ? '&' : '?') + '_pv=' + encodeURIComponent(thumbVersion);
    }

    function renderProjectCoverPreview(coverThumb, syncHeader) {
        var resolvedCoverThumb = typeof coverThumb === 'string' ? coverThumb : getResolvedProjectCoverThumb();
        var shouldSyncHeader = syncHeader !== false;
        var displaySrc = getVersionedProjectCoverThumbSrc(resolvedCoverThumb);
        if (workCoverPreviewEl) {
            if (displaySrc) {
                workCoverPreviewEl.setAttribute('src', displaySrc);
                workCoverPreviewEl.classList.remove('hidden');
            } else {
                workCoverPreviewEl.setAttribute('src', '');
                workCoverPreviewEl.classList.add('hidden');
            }
        }
        if (!shouldSyncHeader) {
            return;
        }
        if (headerCoverThumbEl) {
            if (displaySrc) {
                if (headerCoverBadgeEl) {
                    headerCoverBadgeEl.classList.remove('hidden');
                    headerCoverBadgeEl.classList.add('flex');
                }
                headerCoverThumbEl.setAttribute('src', displaySrc);
                headerCoverThumbEl.classList.remove('hidden');
            } else {
                if (headerCoverBadgeEl) {
                    headerCoverBadgeEl.classList.add('hidden');
                    headerCoverBadgeEl.classList.remove('flex');
                }
                headerCoverThumbEl.setAttribute('src', '');
                headerCoverThumbEl.classList.add('hidden');
            }
        }
    }

    function setProjectCoverFromCurrentScene() {
        var activeSceneId = String(folderState.activeSceneId || '').trim();
        var nextCoverThumb = extractSceneThumb(activeSceneId);
        if (!nextCoverThumb && Array.isArray(folderState.scenes) && folderState.scenes.length) {
            nextCoverThumb = String(folderState.scenes[0] && folderState.scenes[0].thumb || '').trim();
        }
        if (!nextCoverThumb) {
            showProjectSavedToast('当前没有可用的场景封面', 'error');
            return;
        }
        var draft = getEffectiveWorkInfoDraft();
        draft.coverThumb = nextCoverThumb;
        renderProjectCoverPreview(nextCoverThumb, false);
        showProjectHintToast('当前场景已设为封面，点确定后生效', 'success');
    }

    function setProjectCoverFromImageSrc(src) {
        var nextCoverThumb = normalizeSiteAssetUrl(src);
        if (!nextCoverThumb) {
            showProjectSavedToast('所选图片无效', 'error');
            return false;
        }
        var draft = getEffectiveWorkInfoDraft();
        draft.coverThumb = nextCoverThumb;
        renderProjectCoverPreview(nextCoverThumb, false);
        showProjectHintToast('作品封面已设置，点确定后生效', 'success');
        return true;
    }

    function commitWorkInfoDraftChanges() {
        var draft = getEffectiveWorkInfoDraft();
        var selectedCategoryMeta = getSelectedCategoryMetaFromControl();
        draft.projectName = String(workNameInputEl && workNameInputEl.value || '').trim();
        draft.projectDesc = String(workDescInputEl && workDescInputEl.value || '').trim();
        draft.categoryId = String(selectedCategoryMeta.id || '').trim();
        draft.categoryName = String(selectedCategoryMeta.name || '').trim();

        committedProjectName = draft.projectName;
        committedProjectDesc = draft.projectDesc;
        committedProjectCategoryId = draft.categoryId;
        committedProjectCategoryName = draft.categoryName;
        projectCoverThumb = String(draft.coverThumb || '').trim();

        applyWorkInfoStateToControls(draft);
        syncProjectTitleFromCommitted();
        renderProjectCoverPreview(projectCoverThumb, true);
        return true;
    }

    function readPickerWindowState() {
        try {
            var raw = window.localStorage.getItem(pickerWindowStateKey);
            return raw === 'maximized';
        } catch (e) {
            return false;
        }
    }

    function savePickerWindowState() {
        try {
            window.localStorage.setItem(pickerWindowStateKey, pickerMaximized ? 'maximized' : 'normal');
        } catch (e) {}
    }

    function applyPickerWindowState(maximized) {
        pickerMaximized = !!maximized;
        if (pickerPanel) {
            if (pickerMaximized) {
                pickerPanel.classList.remove('max-w-4xl', 'h-[78vh]', 'rounded-3xl', 'mx-3');
                pickerPanel.classList.add('max-w-none', 'h-screen', 'w-screen', 'rounded-none', 'mx-0');
            } else {
                pickerPanel.classList.remove('max-w-none', 'h-screen', 'w-screen', 'rounded-none', 'mx-0');
                pickerPanel.classList.add('max-w-4xl', 'h-[78vh]', 'rounded-3xl', 'mx-3');
            }
        }
        if (pickerMaxBtn) {
            pickerMaxBtn.setAttribute('title', pickerMaximized ? '还原窗口' : '最大化窗口');
        }
        if (pickerMaxIcon) {
            pickerMaxIcon.classList.remove('fa-expand', 'fa-compress');
            pickerMaxIcon.classList.add(pickerMaximized ? 'fa-compress' : 'fa-expand');
        }
    }

    function openPanoramaAssetPicker(options) {
        var opts = options || {};
        if (!pickerOverlay || !pickerPanel || !pickerIframe) return;
        var wbType = String(opts.wb || '').trim();
        if (!wbType) return;
        pickerMode = String(opts.mode || 'scene');
        if (pickerTitleEl) {
            pickerTitleEl.textContent = String(opts.title || '选择素材');
        }
        var currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('route', 'workbench');
        currentUrl.searchParams.set('wb', wbType);
        currentUrl.searchParams.set('picker', '1');
        currentUrl.searchParams.set('picker_mode', pickerMode);
        var viewCookieMatch = document.cookie.match(new RegExp('(^| )wb_view_' + wbType + '=([^;]+)'));
        if (viewCookieMatch) {
            currentUrl.searchParams.set('view', decodeURIComponent(viewCookieMatch[2]));
        }
        applyPickerWindowState(readPickerWindowState());
        pickerIframe.src = currentUrl.toString();
        pickerOverlay.classList.remove('hidden');
        void pickerOverlay.offsetWidth;
        pickerOverlay.classList.remove('opacity-0');
        pickerPanel.classList.remove('scale-95', 'opacity-0');
        pickerPanel.classList.add('scale-100', 'opacity-100');
    }

    function getSelectedCategoryMetaFromControl() {
        if (!workCategorySelectEl) {
            return { id: '', name: '' };
        }
        var id = String(workCategorySelectEl.value || '').trim();
        var name = '';
        if (workCategorySelectEl.selectedIndex >= 0) {
            var opt = workCategorySelectEl.options[workCategorySelectEl.selectedIndex];
            name = opt ? String(opt.text || '').replace(/\u00a0/g, ' ').replace(/\s*├─\s*/g, '').trim() : '';
        }
        return { id: id, name: name };
    }

    function ensureWorkInfoCategoryOption(id, name) {
        if (!workCategorySelectEl || !id) return;
        var exists = Array.prototype.some.call(workCategorySelectEl.options, function(opt) {
            return String(opt.value) === String(id);
        });
        if (exists) return;
        var option = document.createElement('option');
        option.value = String(id);
        option.text = String(name || ('分类 #' + id));
        workCategorySelectEl.appendChild(option);
    }

    function getCommittedWorkInfoState() {
        return {
            projectName: String(committedProjectName || '').trim(),
            projectDesc: String(committedProjectDesc || '').trim(),
            categoryId: String(committedProjectCategoryId || '').trim(),
            categoryName: String(committedProjectCategoryName || '').trim(),
            coverThumb: String(projectCoverThumb || '').trim()
        };
    }

    function createWorkInfoDraftFromCommitted() {
        var state = getCommittedWorkInfoState();
        workInfoDraft = {
            projectName: state.projectName,
            projectDesc: state.projectDesc,
            categoryId: state.categoryId,
            categoryName: state.categoryName,
            coverThumb: state.coverThumb
        };
        return workInfoDraft;
    }

    function getEffectiveWorkInfoDraft() {
        if (!workInfoDraft) {
            return createWorkInfoDraftFromCommitted();
        }
        return workInfoDraft;
    }

    function applyWorkInfoStateToControls(state) {
        var nextState = state || getCommittedWorkInfoState();
        if (workNameInputEl) {
            workNameInputEl.value = String(nextState.projectName || '');
        }
        if (workDescInputEl) {
            workDescInputEl.value = String(nextState.projectDesc || '');
        }
        if (workCategorySelectEl) {
            var categoryId = String(nextState.categoryId || '').trim();
            var categoryName = String(nextState.categoryName || '').trim();
            if (categoryId) {
                ensureWorkInfoCategoryOption(categoryId, categoryName);
            }
            workCategorySelectEl.value = categoryId;
        }
    }

    function updateEditorUrlProjectId(projectId) {
        var id = String(projectId || '').trim();
        if (!id) return;
        try {
            var nextUrl = new URL(window.location.href);
            nextUrl.searchParams.set('project_id', id);
            window.history.replaceState({}, '', nextUrl.toString());
        } catch (e) {}
    }

    function syncProjectTitleFromInput() {
        if (!projectTitleEl || !workNameInputEl) return;
        var nextTitle = String(workNameInputEl.value || '').trim();
        projectTitleEl.textContent = nextTitle || '未命名项目';
    }

    function syncProjectTitleFromCommitted() {
        if (!projectTitleEl) return;
        var nextTitle = String(committedProjectName || '').trim();
        projectTitleEl.textContent = nextTitle || '未命名项目';
    }

    function savePanoramaProjectToDatabase() {
        if (projectSaving) {
            return Promise.reject(new Error('保存进行中，请稍候'));
        }
        var projectName = String(committedProjectName || '').trim();
        var projectDesc = String(committedProjectDesc || '').trim();
        var categoryMeta = {
            id: String(committedProjectCategoryId || '').trim(),
            name: String(committedProjectCategoryName || '').trim()
        };
        if (!projectName) {
            showProjectSavedToast('请输入项目名称', 'error');
            return Promise.reject(new Error('项目名称不能为空'));
        }
        if (!categoryMeta.id) {
            showProjectSavedToast('请选择所属分类', 'error');
            return Promise.reject(new Error('所属分类不能为空'));
        }
        if (!Array.isArray(folderState.scenes) || folderState.scenes.length <= 0) {
            showProjectSavedToast('请至少添加一个全景图后再保存', 'error');
            return Promise.reject(new Error('至少需要一个全景图'));
        }
        var activeSceneId = String(folderState.activeSceneId || '').trim();
        var coverThumb = getResolvedProjectCoverThumb();
        var payloadState = JSON.stringify(getCleanedFolderStateForStorage());
        var fd = new FormData();
        fd.append('action', 'save_project');
        fd.append('project_id', currentProjectId || '');
        fd.append('project_name', projectName);
        fd.append('project_desc', projectDesc);
        fd.append('category_id', categoryMeta.id);
        fd.append('category_name', categoryMeta.name);
        fd.append('active_scene_id', activeSceneId);
        fd.append('folder_state', payloadState);
        fd.append('cover_thumb', coverThumb);
        fd.append('community_visible', String(projectCommunityVisible || '1') === '0' ? '0' : '1');

        projectSaving = true;
        return fetch(buildWorkbenchUrl({ wb: 'panorama' }), {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        }).then(function(resp) {
            return resp.json().catch(function() {
                throw new Error('保存响应无效');
            });
        }).then(function(data) {
            if (!data || !data.success) {
                throw new Error((data && data.message) || '保存失败');
            }
            var nextProjectId = data.data && data.data.project_id ? String(data.data.project_id) : '';
            if (!nextProjectId) {
                throw new Error('保存失败：未返回项目ID');
            }
            currentProjectId = nextProjectId;
            updateEditorUrlProjectId(nextProjectId);
            showProjectSavedToast(data.message || '项目已保存', 'success');
            return nextProjectId;
        }).finally(function() {
            projectSaving = false;
        });
    }

    window.savePanoramaEditorProject = function() {
        savePanoramaProjectToDatabase().catch(function(err) {
            showProjectSavedToast((err && err.message) || '保存失败', 'error');
        });
    };
    window.openPanoramaEditorShare = function() {
        var projectName = String(workNameInputEl && workNameInputEl.value || '').trim() || '未命名项目';
        var openShare = function() {
            if (!currentProjectId) return;
            window.openPanoramaProjectShareModal(currentProjectId, projectName);
        };
        if (currentProjectId) {
            openShare();
            return;
        }
        savePanoramaProjectToDatabase().then(function() {
            openShare();
        }).catch(function(err) {
            showProjectSavedToast((err && err.message) || '保存失败，无法分享', 'error');
        });
    };

    function buildViewerUrl(sceneId, folderId) {
        var id = String(sceneId || '').trim();
        if (!id) return 'about:blank';
        var query = buildWorkbenchUrl({ wb: 'pano-image', action: 'viewer', id: id });
        var projectId = String(currentProjectId || '').trim();
        var activeFolderId = String(folderId || folderState.activeFolderId || folderState.activeRootId || '').trim();
        if (projectId) {
            query += '&project_id=' + encodeURIComponent(projectId);
        }
        if (activeFolderId) {
            query += '&scene_folder_id=' + encodeURIComponent(activeFolderId);
        }
        query += '&ui_lang=' + encodeURIComponent(normalizeUiLanguage(folderState.uiLanguage));
        query += '&editor_preview=1';
        query += '&scene_selector=icon';
        // LOGO 在编辑器中通过 postMessage 实时同步，避免 URL 变化触发 iframe 刷新。
        return query;
    }

    function buildPreviewWindowUrl(sceneId, folderId) {
        var id = String(sceneId || '').trim();
        if (!id) return 'about:blank';
        var query = buildWorkbenchUrl({ wb: 'pano-image', action: 'viewer', id: id });
        var projectId = String(currentProjectId || '').trim();
        var activeFolderId = String(folderId || folderState.activeFolderId || folderState.activeRootId || '').trim();
        if (projectId) {
            query += '&project_id=' + encodeURIComponent(projectId);
        }
        if (activeFolderId) {
            query += '&scene_folder_id=' + encodeURIComponent(activeFolderId);
        }
        query += '&ui_lang=' + encodeURIComponent(normalizeUiLanguage(folderState.uiLanguage));
        query += '&preview_snapshot=1';
        return query;
    }

    function isViewerPopupAlive() {
        return !!(viewerPopupWin && viewerPopupWin.closed === false);
    }

    function getViewerIframeWindow() {
        if (!viewerFrameEl || viewerFrameEl.classList.contains('hidden')) return null;
        try {
            return viewerFrameEl.contentWindow || null;
        } catch (e) {
            return null;
        }
    }

    function panoramaEditorPostToViewer(payload, opts) {
        if (!payload) return;
        var options = opts && typeof opts === 'object' ? opts : {};
        var sendToPopup = options.popup === true;
        var sendToIframe = options.iframe !== false;
        var type = String(payload.type || '');
        if (sendToPopup && /_visibility_update$/.test(type)) {
            sendToPopup = false;
        }
        if (sendToPopup && (type === 'panorama_hotspot_visibility_update' || type === 'panorama_music_playback_visibility_update' || type === 'panorama_subtitle_visibility_update')) {
            sendToPopup = false;
        }
        if (sendToIframe) {
            var iframeWin = getViewerIframeWindow();
            if (iframeWin && typeof iframeWin.postMessage === 'function') {
                try { iframeWin.postMessage(payload, '*'); } catch (e) {}
            }
        }
        if (sendToPopup && isViewerPopupAlive() && typeof viewerPopupWin.postMessage === 'function') {
            try { viewerPopupWin.postMessage(payload, '*'); } catch (e) {}
        }
    }

    function buildPreviewProjectStatePayload() {
        var scenes = Array.isArray(folderState && folderState.scenes) ? folderState.scenes : [];
        var folders = Array.isArray(folderState && folderState.folders) ? folderState.folders : [];
        return {
            previewSnapshot: true,
            projectName: String(workNameInputEl && workNameInputEl.value || committedProjectName || '').trim() || '未命名项目',
            projectDesc: String(workDescInputEl && workDescInputEl.value || committedProjectDesc || '').trim(),
            categoryId: String((getSelectedCategoryMetaFromControl && getSelectedCategoryMetaFromControl().id) || committedProjectCategoryId || '').trim(),
            categoryName: String((getSelectedCategoryMetaFromControl && getSelectedCategoryMetaFromControl().name) || committedProjectCategoryName || '').trim(),
            projectCoverThumb: String((getEffectiveWorkInfoDraft && getEffectiveWorkInfoDraft().coverThumb) || projectCoverThumb || '').trim(),
            uiLanguage: normalizeUiLanguage(uiLanguageDraft || folderState.uiLanguage),
            logo: normalizeLogoConfig(logoDraftConfig || folderState.logo),
            activeSceneId: String(folderState && folderState.activeSceneId || ''),
            activeFolderId: String(folderState && folderState.activeFolderId || ''),
            activeRootId: String(folderState && folderState.activeRootId || ''),
            viewGlobal: JSON.parse(JSON.stringify(folderState && folderState.viewGlobal || {})),
            folders: folders.map(function(folder) {
                return {
                    id: String(folder && folder.id || ''),
                    name: String(folder && folder.name || ''),
                    parentId: folder && folder.parentId != null ? String(folder.parentId || '') : null
                };
            }),
            scenes: scenes.map(function(scene, idx) {
                var normalizedScene = normalizeSceneItem(scene, idx);
                return {
                    id: String(normalizedScene && normalizedScene.id || ''),
                    name: String(normalizedScene && normalizedScene.name || ''),
                    thumb: String(normalizedScene && normalizedScene.thumb || ''),
                    folderId: String(normalizedScene && normalizedScene.folderId || ''),
                    hotspots: ensureSceneHotspots(normalizedScene).map(function(item, hotspotIdx) {
                        return normalizeSceneHotspot(item, hotspotIdx);
                    }),
                    view: JSON.parse(JSON.stringify(getSceneViewConfig(normalizedScene)))
                };
            }),
            musicTracks: JSON.parse(JSON.stringify(folderState && folderState.musicTracks || [])),
            musicAutoplay: !!(folderState && folderState.musicAutoplay !== false),
            subtitles: JSON.parse(JSON.stringify(folderState && folderState.subtitles || [])),
            subtitleDisplayMode: String(folderState && folderState.subtitleDisplayMode || 'scroll'),
            subtitleScrollSpeed: Number(folderState && folderState.subtitleScrollSpeed || 100),
            subtitleDuration: Number(folderState && folderState.subtitleDuration || 5)
        };
    }

    function syncPreviewProjectStateToViewer(options) {
        var opts = options && typeof options === 'object' ? options : {};
        if (!isViewerPopupAlive() || typeof viewerPopupWin.postMessage !== 'function') return;
        try {
            viewerPopupWin.postMessage({
                type: 'panorama_preview_state_update',
                state: buildPreviewProjectStatePayload(),
                resetCurrentSceneView: opts.resetCurrentSceneView === true
            }, '*');
        } catch (e) {}
    }
    window.syncPreviewProjectStateToViewer = syncPreviewProjectStateToViewer;

    function syncAllScenesHotspotsToViewer(force) {
        if (typeof panoramaEditorPostToViewer !== 'function') return;
        var scenes = Array.isArray(folderState && folderState.scenes) ? folderState.scenes : [];
        if (!scenes.length) return;
        var active = getActiveSceneObject();
        var activeKey = active ? (String(active.id || '').trim() + '|' + String(active.folderId || '').trim()) : '';
        var draftHotspot = null;
        if (editingHotspotId && typeof collectHotspotFormData === 'function') {
            try {
                draftHotspot = collectHotspotFormData(true);
            } catch (e) {
                draftHotspot = null;
            }
        }
        scenes.forEach(function(scene, idx) {
            if (!scene || typeof scene !== 'object') return;
            var sceneId = String(scene.id || '').trim();
            var folderId = String(scene.folderId || '').trim();
            if (!sceneId || !folderId) return;
            var hotspots = ensureSceneHotspots(scene).map(function(item, hidx) {
                return normalizeSceneHotspot(item, hidx);
            });
            var key = sceneId + '|' + folderId;
            if (draftHotspot && key === activeKey) {
                var existingIdx = hotspots.findIndex(function(h) { return h.id === editingHotspotId; });
                if (existingIdx >= 0) {
                    hotspots[existingIdx] = draftHotspot;
                } else {
                    hotspots.push(draftHotspot);
                }
            }
            panoramaEditorPostToViewer({
                type: 'panorama_hotspots_update',
                scene: {
                    id: sceneId,
                    folderId: folderId,
                    name: String(scene.name || sceneId),
                    thumb: String(scene.thumb || ''),
                    hotspots: hotspots
                }
            });
        });
    }

    window.openPanoramaEditorPreviewWindow = function() {
        var scene = getActiveSceneObject();
        if (!scene) {
            showProjectHintToast('请先选择或添加一个场景', 'error', false);
            return;
        }
        var sceneId = String(scene.id || '').trim();
        var folderId = String(scene.folderId || '').trim();
        if (!sceneId) {
            showProjectHintToast('请先选择或添加一个场景', 'error', false);
            return;
        }
        var url = buildPreviewWindowUrl(sceneId, folderId);
        if (isViewerPopupAlive()) {
            try {
                viewerPopupWin.location.href = url;
                viewerPopupWin.focus();
            } catch (e) {
                viewerPopupWin = null;
            }
        }
        if (!isViewerPopupAlive()) {
            try {
                viewerPopupWin = window.open(url, '_blank');
            } catch (e) {
                viewerPopupWin = null;
            }
        }
        if (!isViewerPopupAlive()) {
            showProjectHintToast('打开预览窗口失败，请检查浏览器是否拦截了弹窗', 'error', false);
            return;
        }
        var syncAll = function() {
            try { syncPreviewProjectStateToViewer({ resetCurrentSceneView: true }); } catch (e) {}
            try { syncLogoDraftToViewerFrame(); } catch (e) {}
            try { syncUiLanguageDraftToViewerFrame(); } catch (e) {}
            try { syncAllScenesHotspotsToViewer(true); } catch (e) {}
            try { syncViewSettingsToViewerFrame(true); } catch (e) {}
            try { syncMusicDraftToViewerFrame(true); } catch (e) {}
            try { syncSubtitlesDraftToViewerFrame(true); } catch (e) {}
        };
        syncAll();
        var readyTimer = 0;
        var waitStartAt = Date.now();
        var waitForReady = function() {
            if (!isViewerPopupAlive()) {
                if (readyTimer) clearInterval(readyTimer);
                readyTimer = 0;
                return;
            }
            var ready = false;
            try {
                ready = viewerPopupWin.panoramaViewerIsReady === true;
            } catch (e) {
                ready = false;
            }
            if (ready) {
                if (readyTimer) clearInterval(readyTimer);
                readyTimer = 0;
                syncAll();
                return;
            }
            if (Date.now() - waitStartAt > 8000) {
                if (readyTimer) clearInterval(readyTimer);
                readyTimer = 0;
            }
        };
        readyTimer = setInterval(waitForReady, 200);
    };

    function syncLogoDraftToViewerFrame() {
        var logo = normalizeLogoConfig(logoDraftConfig || folderState.logo);
        panoramaEditorPostToViewer({ type: 'panorama_logo_update', logo: logo });
    }

    function syncUiLanguageDraftToViewerFrame() {
        var lang = normalizeUiLanguage(uiLanguageDraft || folderState.uiLanguage);
        panoramaEditorPostToViewer({ type: 'panorama_ui_language_update', lang: lang });
    }

    function syncHotspotVisibilityToViewerFrame(force) {
        var visible = currentEditorTab === 'hotspot';
        panoramaEditorPostToViewer({
            type: 'panorama_hotspot_visibility_update',
            visible: visible
        }, { popup: false });
    }

    function syncHotspotsDraftToViewerFrame(scene, force) {
        var sourceScene = scene && typeof scene === 'object' ? scene : getActiveSceneObject();
        if (!sourceScene) return;
        var sceneId = String(sourceScene.id || '').trim();
        var folderId = String(sourceScene.folderId || '').trim();
        if (!sceneId || !folderId) return;
        var hotspots = [];
        if (currentEditorTab === 'hotspot') {
            hotspots = ensureSceneHotspots(sourceScene).map(function(item, idx) {
                return normalizeSceneHotspot(item, idx);
            });
        }
        if (currentEditorTab === 'hotspot' && editingHotspotId) {
            var draftHotspot = collectHotspotFormData(true);
            if (draftHotspot) {
                var existingIdx = hotspots.findIndex(function(h) { return h.id === editingHotspotId; });
                if (existingIdx >= 0) {
                    hotspots[existingIdx] = draftHotspot;
                } else {
                    hotspots.push(draftHotspot);
                }
            }
        }
        var signature = sceneId + '|' + folderId + '|' + JSON.stringify(hotspots);
        if (!force && signature === lastHotspotSyncSignature) return;
        lastHotspotSyncSignature = signature;
        panoramaEditorPostToViewer({
            type: 'panorama_hotspots_update',
            scene: {
                id: sceneId,
                folderId: folderId,
                name: String(sourceScene.name || sceneId),
                thumb: String(sourceScene.thumb || ''),
                hotspots: hotspots
            }
        });
    }

