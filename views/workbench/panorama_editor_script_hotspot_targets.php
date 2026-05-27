    function setActiveFolderById(folderId) {
        var folder = findFolder(String(folderId || ''));
        if (!folder) return false;
        if (folder.parentId == null) {
            folderState.activeRootId = folder.id;
            folderState.activeFolderId = '';
        } else {
            folderState.activeRootId = String(folder.parentId);
            folderState.activeFolderId = folder.id;
        }
        return true;
    }

    function getScenesByFolderId(folderId) {
        var targetId = String(folderId || '');
        return (folderState.scenes || []).filter(function(scene) {
            return String(scene && scene.folderId || '') === targetId;
        });
    }

    function getActiveSceneList() {
        var activeId = String(folderState.activeFolderId || folderState.activeRootId || '');
        return getScenesByFolderId(activeId);
    }

    function getActiveFolderId() {
        return String(folderState.activeFolderId || folderState.activeRootId || '');
    }

    function getSelectedSceneIdsInActiveFolder() {
        var activeId = getActiveFolderId();
        if (!activeId) return [];
        var selectedMap = {};
        selectedSceneIds.forEach(function(id) {
            selectedMap[String(id || '')] = true;
        });
        return getScenesByFolderId(activeId).filter(function(scene) {
            return !!selectedMap[String(scene && scene.id || '')];
        }).map(function(scene) {
            return String(scene.id || '');
        });
    }

    function syncSceneSelection() {
        var activeIds = getScenesByFolderId(getActiveFolderId()).map(function(scene) {
            return String(scene && scene.id || '');
        });
        var activeMap = {};
        activeIds.forEach(function(id) { activeMap[id] = true; });
        selectedSceneIds = selectedSceneIds.filter(function(id) { return !!activeMap[String(id || '')]; });
        updateSceneBatchDeleteState();
    }

    function setSelectedSceneIds(ids) {
        var uniq = {};
        selectedSceneIds = (Array.isArray(ids) ? ids : []).map(function(id) { return String(id || ''); }).filter(function(id) {
            if (!id || uniq[id]) return false;
            uniq[id] = true;
            return true;
        });
        syncSceneSelection();
        applySceneSelectionToDom();
    }

    function isSceneSelected(sceneId) {
        var id = String(sceneId || '');
        return selectedSceneIds.some(function(item) { return String(item || '') === id; });
    }

    function updateSceneBatchDeleteState() {
        if (!sceneBatchDeleteBtn) return;
        sceneBatchDeleteBtn.disabled = getSelectedSceneIdsInActiveFolder().length === 0;
    }

    function applySceneSelectionToDom() {
        var trackEl = document.getElementById('panorama-editor-scene-track');
        if (!trackEl) return;
        var selectedMap = {};
        getSelectedSceneIdsInActiveFolder().forEach(function(id) { selectedMap[String(id || '')] = true; });
        trackEl.querySelectorAll('[data-scene-card]').forEach(function(cardEl) {
            var id = String(cardEl.getAttribute('data-scene-card') || '');
            var on = !!selectedMap[id];
            cardEl.classList.toggle('ring-2', on);
            cardEl.classList.toggle('ring-sky-300', on);
            cardEl.classList.toggle('rounded-md', on);
        });
    }

    function syncActiveSceneForCurrentFolder() {
        var scenes = getActiveSceneList();
        var activeSceneId = String(folderState.activeSceneId || '');
        if (scenes.some(function(scene) { return String(scene.id || '') === activeSceneId; })) {
            return scenes;
        }
        var nextSceneId = scenes.length ? String(scenes[0].id || '') : '';
        if (folderState.activeSceneId !== nextSceneId) {
            folderState.activeSceneId = nextSceneId;
            saveFolderState();
        }
        return scenes;
    }

    function setFirstSceneForActiveFolder() {
        var scenes = getActiveSceneList();
        folderState.activeSceneId = scenes.length ? String(scenes[0].id || '') : '';
    }

    function ensureInitialViewerScene() {
        var roots = getRootFolders();
        if (!roots.length) {
            folderState.activeSceneId = '';
            return;
        }

        // On load always start from the first root/child group and its first scene.
        folderState.activeRootId = String(roots[0].id || '');
        var firstChildren = getChildren(folderState.activeRootId);
        folderState.activeFolderId = firstChildren.length ? String(firstChildren[0].id || '') : '';
        setFirstSceneForActiveFolder();
        if (folderState.activeSceneId) return;

        // Fallback: first available scene across folders by folder order.
        for (var i = 0; i < roots.length; i += 1) {
            var rootId = String(roots[i].id || '');
            var children = getChildren(rootId);
            if (children.length) {
                for (var j = 0; j < children.length; j += 1) {
                    var childId = String(children[j].id || '');
                    var childScenes = getScenesByFolderId(childId);
                    if (childScenes.length) {
                        folderState.activeRootId = rootId;
                        folderState.activeFolderId = childId;
                        folderState.activeSceneId = String(childScenes[0].id || '');
                        return;
                    }
                }
            } else {
                var rootScenes = getScenesByFolderId(rootId);
                if (rootScenes.length) {
                    folderState.activeRootId = rootId;
                    folderState.activeFolderId = '';
                    folderState.activeSceneId = String(rootScenes[0].id || '');
                    return;
                }
            }
        }
        folderState.activeSceneId = '';
    }

    function renderSceneViewer() {
        if (!viewerFrameEl || !viewerEmptyEl) return;
        var activeSceneId = String(folderState.activeSceneId || '');
        var activeFolderId = getActiveFolderId();
        if (!activeSceneId && !(folderState.scenes || []).length && initialPanoId) {
            activeSceneId = initialPanoId;
        }
        if (!activeSceneId) {
            navigateViewerFrame('about:blank');
            viewerFrameEl.classList.add('hidden');
            viewerEmptyEl.classList.remove('hidden');
            viewerEmptyEl.classList.add('flex');
            return;
        }
        var nextSrc = buildViewerUrl(activeSceneId, activeFolderId);
        navigateViewerFrame(nextSrc, {
            sceneId: activeSceneId,
            folderId: activeFolderId
        });
        viewerEmptyEl.classList.add('hidden');
        viewerEmptyEl.classList.remove('flex');
        viewerFrameEl.classList.remove('hidden');
    }

    function navigateViewerFrame(nextSrc, options) {
        var targetSrc = String(nextSrc || 'about:blank');
        var targetSceneId = String(options && options.sceneId || '').trim();
        var targetFolderId = String(options && options.folderId || '').trim();
        if (!viewerFrameEl) return;
        if (targetSrc === 'about:blank') {
            if (viewerCurrentSrc === targetSrc) return;
            viewerCurrentSrc = targetSrc;
            viewerFrameEl.setAttribute('src', targetSrc);
            return;
        }
        try {
            var win = viewerFrameEl.contentWindow;
            if (
                win
                && win !== window
                && win.panoramaViewerIsReady === true
                && typeof win.panoramaViewerNavigateToScene === 'function'
                && targetSceneId
            ) {
                win.panoramaViewerNavigateToScene(targetSceneId, targetFolderId);
                return;
            }
        } catch (e) {}
        if (viewerCurrentSrc === targetSrc) return;
        viewerCurrentSrc = targetSrc;
        viewerFrameEl.setAttribute('src', targetSrc);
    }

    function setActiveScene(sceneId) {
        var nextId = String(sceneId || '').trim();
        if (!nextId) return;
        var scenes = getActiveSceneList();
        if (!scenes.some(function(scene) { return String(scene.id || '') === nextId; })) return;
        if (folderState.activeSceneId !== nextId) {
            cancelHotspotEditing();
        }
        folderState.activeSceneId = nextId;
        saveFolderState();
        renderSceneList();
        syncViewSettingsToViewerFrame(true);
        syncHotspotsDraftToViewerFrame(null, true);
        syncMusicDraftToViewerFrame(true);
    }

    function getSceneById(sceneId) {
        var id = String(sceneId || '').trim();
        if (!id) return null;
        return (folderState.scenes || []).find(function(scene) {
            return String(scene && scene.id || '') === id;
        }) || null;
    }

    function ensureSceneHotspots(scene) {
        if (!scene || typeof scene !== 'object') return [];
        if (!Array.isArray(scene.hotspots)) scene.hotspots = [];
        scene.hotspots = scene.hotspots.map(function(item, idx) {
            return normalizeSceneHotspot(item, idx);
        });
        return scene.hotspots;
    }

    function getActiveSceneObject() {
        var activeSceneId = String(folderState.activeSceneId || '').trim();
        if (!activeSceneId) return null;
        return getSceneById(activeSceneId);
    }

    function getActiveSceneHotspots() {
        var scene = getActiveSceneObject();
        if (!scene) return [];
        return ensureSceneHotspots(scene);
    }

    function getHotspotTypeLabel(type) {
        var key = String(type || '');
        if (key === 'link') return '网页链接';
        if (key === 'article') return '文章';
        if (key === 'scene') return '场景切换';
        if (key === 'image') return '图片';
        if (key === 'video') return '视频播放';
        return '信息提示';
    }

    function getSceneDisplayNameById(sceneId) {
        var scene = getSceneById(sceneId);
        if (!scene) return '';
        var raw = String(scene.name || scene.id || '').trim();
        if (!raw) return '';
        return raw.replace(/\.[^./\\]+$/, '');
    }

    function getHotspotActionSummary(hotspot) {
        if (!hotspot || typeof hotspot !== 'object') return '';
        if (hotspot.type === 'link') return String(hotspot.linkUrl || '');
        if (hotspot.type === 'article') return String(hotspot.articleTitle || '').trim() || (hotspot.articleId ? ('文章 #' + hotspot.articleId) : '未选择文章');
        if (hotspot.type === 'scene') return getSceneDisplayNameById(hotspot.targetSceneId) || '未选择目标场景';
        if (hotspot.type === 'image') {
            var imageSource = normalizeHotspotImageSource(hotspot.imageSource);
            if (imageSource === 'library') {
                return String(hotspot.imageLibraryName || '').trim()
                    || getMediaFileNameFromUrl(hotspot.imageLibraryUrl || hotspot.imageUrl || '');
            }
            return String(hotspot.imageUrl || '');
        }
        if (hotspot.type === 'video') {
            var source = normalizeHotspotVideoSource(hotspot.videoSource);
            if (source === 'library') {
                return String(hotspot.videoLibraryName || '').trim()
                    || getMediaFileNameFromUrl(hotspot.videoLibraryUrl || hotspot.videoUrl || '');
            }
            return String(hotspot.videoUrl || '');
        }
        return String(hotspot.infoTitle || hotspot.infoContent || '');
    }

    function getMediaFileNameFromUrl(url) {
        var raw = String(url || '').trim();
        if (!raw) return '';
        var path = raw;
        try {
            var parsed = new URL(raw, window.location.href);
            path = String(parsed.pathname || '');
        } catch (e) {
            path = raw.split('?')[0].split('#')[0];
        }
        var normalized = path.replace(/\\/g, '/');
        var idx = normalized.lastIndexOf('/');
        var name = idx >= 0 ? normalized.slice(idx + 1) : normalized;
        name = name || '';
        try {
            return decodeURIComponent(name);
        } catch (e) {
            return name;
        }
    }

    function renderHotspotLibraryMediaPreview(options) {
        var opts = options || {};
        var src = String(opts.src || '').trim();
        var name = String(opts.name || '').trim();
        if (!name && src) name = getMediaFileNameFromUrl(src);
        if (opts.statusEl) {
            opts.statusEl.textContent = name || '';
            opts.statusEl.classList.toggle('hidden', !name);
        }
        if (!opts.previewEl || !opts.textEl) return;
        if (src) {
            opts.previewEl.setAttribute('src', src);
            opts.previewEl.classList.remove('hidden');
            opts.textEl.classList.add('hidden');
            opts.textEl.classList.remove('inline-flex');
            if (opts.hoverEl) {
                opts.hoverEl.classList.remove('hidden');
                opts.hoverEl.classList.add('flex');
            }
            return;
        }
        if (typeof opts.beforeClear === 'function') {
            opts.beforeClear(opts.previewEl);
        }
        opts.previewEl.setAttribute('src', '');
        opts.previewEl.classList.add('hidden');
        opts.textEl.classList.remove('hidden');
        opts.textEl.classList.add('inline-flex');
        if (opts.hoverEl) {
            opts.hoverEl.classList.add('hidden');
            opts.hoverEl.classList.remove('flex');
        }
    }

    function clearHotspotLibraryMediaSelection(urlEl, nameEl, render) {
        if (urlEl) urlEl.value = '';
        if (nameEl) nameEl.value = '';
        if (typeof render === 'function') render();
    }

    function setHotspotArticlePreviewState(hasArticle) {
        if (hotspotArticlePickerTextEl) {
            hotspotArticlePickerTextEl.classList.toggle('hidden', !!hasArticle);
            hotspotArticlePickerTextEl.classList.toggle('inline-flex', !hasArticle);
        }
        if (hotspotArticlePreviewEl) {
            hotspotArticlePreviewEl.classList.toggle('hidden', !hasArticle);
            hotspotArticlePreviewEl.classList.toggle('flex', !!hasArticle);
        }
        if (hotspotArticleHoverActionsEl) {
            hotspotArticleHoverActionsEl.classList.toggle('hidden', !hasArticle);
            hotspotArticleHoverActionsEl.classList.toggle('flex', !!hasArticle);
        }
    }

    function renderHotspotVideoLibraryPreview() {
        renderHotspotLibraryMediaPreview({
            src: hotspotVideoLibraryUrlEl ? hotspotVideoLibraryUrlEl.value : '',
            name: hotspotVideoLibraryNameEl ? hotspotVideoLibraryNameEl.value : '',
            statusEl: hotspotVideoLibraryStatusEl,
            previewEl: hotspotVideoLibraryPreviewEl,
            textEl: hotspotVideoLibraryPickerTextEl,
            hoverEl: hotspotVideoLibraryHoverActionsEl,
            beforeClear: function(previewEl) {
                try {
                    previewEl.pause();
                } catch (e) {}
            }
        });
    }

    function clearHotspotVideoLibrarySelection() {
        clearHotspotLibraryMediaSelection(hotspotVideoLibraryUrlEl, hotspotVideoLibraryNameEl, renderHotspotVideoLibraryPreview);
    }

    function renderHotspotImageLibraryPreview() {
        renderHotspotLibraryMediaPreview({
            src: hotspotImageLibraryUrlEl ? hotspotImageLibraryUrlEl.value : '',
            name: hotspotImageLibraryNameEl ? hotspotImageLibraryNameEl.value : '',
            statusEl: hotspotImageLibraryStatusEl,
            previewEl: hotspotImageLibraryPreviewEl,
            textEl: hotspotImageLibraryPickerTextEl,
            hoverEl: hotspotImageLibraryHoverActionsEl
        });
    }

    function clearHotspotImageLibrarySelection() {
        clearHotspotLibraryMediaSelection(hotspotImageLibraryUrlEl, hotspotImageLibraryNameEl, renderHotspotImageLibraryPreview);
    }

    function renderHotspotArticlePreview() {
        var articleId = String(hotspotArticleIdEl ? hotspotArticleIdEl.value : '').trim();
        var articleTitle = String(hotspotArticleTitleEl ? hotspotArticleTitleEl.value : '').trim();
        if (hotspotArticlePreviewTitleEl) {
            hotspotArticlePreviewTitleEl.textContent = articleTitle || '';
        }
        setHotspotArticlePreviewState(!!articleId);
    }

    function clearHotspotArticleSelection() {
        if (hotspotArticleIdEl) hotspotArticleIdEl.value = '';
        if (hotspotArticleTitleEl) hotspotArticleTitleEl.value = '';
        renderHotspotArticlePreview();
    }

    function syncHotspotVideoSourceFields() {
        var source = normalizeHotspotVideoSource(hotspotVideoSourceEl ? hotspotVideoSourceEl.value : '');
        if (hotspotVideoUrlWrapEl) hotspotVideoUrlWrapEl.classList.toggle('hidden', source !== 'url');
        if (hotspotVideoLibraryWrapEl) hotspotVideoLibraryWrapEl.classList.toggle('hidden', source !== 'library');
        if (source === 'library') {
            renderHotspotVideoLibraryPreview();
        }
    }

    function syncHotspotImageSourceFields() {
        var source = normalizeHotspotImageSource(hotspotImageSourceEl ? hotspotImageSourceEl.value : '');
        if (hotspotImageUrlWrapEl) hotspotImageUrlWrapEl.classList.toggle('hidden', source !== 'url');
        if (hotspotImageLibraryWrapEl) hotspotImageLibraryWrapEl.classList.toggle('hidden', source !== 'library');
        if (source === 'library') {
            renderHotspotImageLibraryPreview();
        }
    }

    function syncHotspotTypeFields() {
        if (!hotspotTypeEl) return;
        var type = String(hotspotTypeEl.value || 'scene');
        if (hotspotLinkFieldsEl) hotspotLinkFieldsEl.classList.toggle('hidden', type !== 'link');
        if (hotspotInfoFieldsEl) hotspotInfoFieldsEl.classList.toggle('hidden', type !== 'info');
        if (hotspotArticleFieldsEl) hotspotArticleFieldsEl.classList.toggle('hidden', type !== 'article');
        if (hotspotSceneFieldsEl) hotspotSceneFieldsEl.classList.toggle('hidden', type !== 'scene');
        if (hotspotImageFieldsEl) hotspotImageFieldsEl.classList.toggle('hidden', type !== 'image');
        if (hotspotVideoFieldsEl) hotspotVideoFieldsEl.classList.toggle('hidden', type !== 'video');
        if (type === 'article') {
            renderHotspotArticlePreview();
        }
        if (type === 'scene') {
            renderHotspotTargetScenePreview();
        }
        if (type === 'image') {
            syncHotspotImageSourceFields();
        }
        if (type === 'video') {
            syncHotspotVideoSourceFields();
        }
        renderHotspotIconPreview();
    }

    function getHotspotTargetSelectableScene(sceneId, sceneFolderId) {
        var id = String(sceneId || '').trim();
        if (!id) return null;
        var folderId = String(sceneFolderId || '').trim();
        var activeSceneId = String(folderState.activeSceneId || '').trim();
        var activeFolderId = String(folderState.activeFolderId || folderState.activeRootId || '').trim();
        var matched = (folderState.scenes || []).filter(function(scene) {
            return String(scene && scene.id || '').trim() === id;
        });
        if (!matched.length) return null;
        if (folderId) {
            var exactMatched = matched.find(function(scene) {
                return String(scene && scene.folderId || '').trim() === folderId;
            }) || null;
            if (exactMatched) {
                if (id === activeSceneId && folderId === activeFolderId) return null;
                return exactMatched;
            }
        }
        var nonActiveMatched = matched.find(function(scene) {
            var sceneFolderId = String(scene && scene.folderId || '').trim();
            return !(id === activeSceneId && sceneFolderId === activeFolderId);
        }) || null;
        if (nonActiveMatched) return nonActiveMatched;
        return null;
    }

    function getHotspotTargetScenePreviewThumb(scene) {
        if (!scene || typeof scene !== 'object') return '';
        var thumb = String(scene.thumb || '').trim();
        if (!thumb) return '';
        var sceneId = String(scene.id || '').trim();
        var thumbVersion = getPanoramaThumbVersion(sceneId);
        if (thumbVersion) {
            thumb += (thumb.indexOf('?') >= 0 ? '&' : '?') + '_pv=' + encodeURIComponent(thumbVersion);
        }
        return thumb;
    }

    function getHotspotTargetSceneHierarchy(scene) {
        if (!scene || typeof scene !== 'object') {
            return { rootName: '', childName: '' };
        }
        var folder = findFolder(String(scene.folderId || ''));
        if (!folder) {
            return { rootName: '', childName: '' };
        }
        var folderName = String(folder.name || '').trim() || '未命名分组';
        if (folder.parentId == null) {
            return { rootName: folderName, childName: '' };
        }
        var parent = findFolder(String(folder.parentId || ''));
        var parentName = String(parent && parent.name || '').trim() || '未命名分组';
        return { rootName: parentName, childName: folderName };
    }

    function renderHotspotTargetScenePreview() {
        var scene = getHotspotTargetSelectableScene(
            hotspotTargetSceneEl ? hotspotTargetSceneEl.value : '',
            hotspotTargetSceneFolderEl ? hotspotTargetSceneFolderEl.value : ''
        );
        var rootCount = getRootFolders().length;
        var hasScene = !!scene;
        var hierarchy = hasScene ? getHotspotTargetSceneHierarchy(scene) : { rootName: '', childName: '' };
        
        if (hotspotScenePreviewRootEl) {
            if (hasScene && rootCount > 1 && hierarchy.rootName) {
                hotspotScenePreviewRootEl.textContent = hierarchy.rootName;
                hotspotScenePreviewRootEl.style.display = 'block';
            } else {
                hotspotScenePreviewRootEl.style.display = 'none';
            }
        }
        
        if (hotspotScenePreviewChildEl) {
            if (hasScene && hierarchy.childName) {
                hotspotScenePreviewChildEl.textContent = hierarchy.childName;
                hotspotScenePreviewChildEl.style.display = 'block';
            } else {
                hotspotScenePreviewChildEl.style.display = 'none';
            }
        }
        if (hotspotScenePreviewNameEl) hotspotScenePreviewNameEl.textContent = hasScene ? (getSceneDisplayNameById(scene.id) || ('场景 #' + scene.id)) : '';
        if (hotspotScenePreviewThumbEl && hotspotScenePreviewPlaceholderEl) {
            var thumbSrc = hasScene ? getHotspotTargetScenePreviewThumb(scene) : '';
            if (thumbSrc) {
                hotspotScenePreviewThumbEl.src = thumbSrc;
                hotspotScenePreviewThumbEl.style.display = 'block';
                hotspotScenePreviewPlaceholderEl.style.display = 'none';
            } else {
                hotspotScenePreviewThumbEl.src = '';
                hotspotScenePreviewThumbEl.style.display = 'none';
                hotspotScenePreviewPlaceholderEl.style.display = 'inline-flex';
            }
        }
        if (hotspotScenePickerEmptyEl) {
            if (hasScene) {
                hotspotScenePickerEmptyEl.style.display = 'none';
            } else {
                hotspotScenePickerEmptyEl.style.display = 'inline-flex';
            }
        }
        if (hotspotScenePreviewEl) {
            if (hasScene) {
                hotspotScenePreviewEl.style.display = 'block';
            } else {
                hotspotScenePreviewEl.style.display = 'none';
            }
        }
        if (hotspotSceneHoverActionsEl) {
            if (hasScene) {
                hotspotSceneHoverActionsEl.style.display = 'flex';
            } else {
                hotspotSceneHoverActionsEl.style.display = 'none';
            }
        }
    }

    function fillHotspotTargetSceneOptions(selectedSceneId, selectedSceneFolderId) {
        if (!hotspotTargetSceneEl) return;
        hotspotTargetSceneEl.value = String(selectedSceneId || '').trim();
        if (hotspotTargetSceneFolderEl) {
            hotspotTargetSceneFolderEl.value = String(selectedSceneFolderId || '').trim();
        }
        renderHotspotTargetScenePreview();
    }

    function getHotspotTargetScenesInFolder(folderId) {
        var fid = String(folderId || '').trim();
        var activeSceneId = String(folderState.activeSceneId || '').trim();
        var activeFolderId = String(folderState.activeFolderId || folderState.activeRootId || '').trim();
        return (folderState.scenes || []).filter(function(scene) {
            var sceneFolderId = String(scene && scene.folderId || '').trim();
            var sceneId = String(scene && scene.id || '').trim();
            if (sceneFolderId !== fid) return false;
            if (sceneId !== activeSceneId) return true;
            return sceneFolderId !== activeFolderId;
        });
    }

    function getHotspotTargetModalRootFolders() {
        return getSceneModalRootFoldersByGetter(getHotspotTargetScenesInFolder);
    }

    function getHotspotTargetModalChildren(rootId) {
        return getSceneModalChildrenByGetter(rootId, getHotspotTargetScenesInFolder);
    }

    function syncHotspotTargetSceneModalState() {
        syncSceneModalStateByResolvers(getHotspotTargetModalRootFolders, getHotspotTargetModalChildren);
    }

    function initHotspotTargetSceneModalState() {
        var selectedScene = getHotspotTargetSelectableScene(
            hotspotTargetSceneEl ? hotspotTargetSceneEl.value : '',
            hotspotTargetSceneFolderEl ? hotspotTargetSceneFolderEl.value : ''
        );
        var selectedFolder = selectedScene ? findFolder(String(selectedScene.folderId || '')) : null;
        initSceneModalStateFromFolder(selectedFolder, getHotspotTargetModalRootFolders, getHotspotTargetModalChildren);
    }

    function buildHotspotTargetSceneTab(item, active, level) {
        var isRootLevel = String(level || '1') === '1';
        var shellClass = '';
        var buttonClass = '';
        if (isRootLevel) {
            if (active) {
                shellClass = 'inline-flex items-center h-8 rounded-t-md border border-gray-200 border-b-0 bg-white text-indigo-700 text-xs font-semibold shrink-0';
                buttonClass = 'h-full px-3 rounded-t-md bg-white whitespace-nowrap';
            } else {
                shellClass = 'inline-flex items-center h-7 rounded-t-md border border-gray-200 bg-white text-gray-600 text-xs font-medium shrink-0';
                buttonClass = 'h-full px-3 rounded-t-md hover:bg-gray-50 transition-colors whitespace-nowrap';
            }
        } else {
            if (active) {
                shellClass = 'inline-flex items-center h-7 rounded-t-md border border-gray-200 border-b-0 bg-white text-indigo-700 text-xs font-semibold shrink-0';
                buttonClass = 'h-full px-2.5 rounded-t-md bg-white whitespace-nowrap';
            } else {
                shellClass = 'inline-flex items-center h-6 rounded-t-md border border-gray-200 bg-white text-gray-600 text-xs shrink-0';
                buttonClass = 'h-full px-2.5 rounded-t-md hover:bg-gray-50 transition-colors whitespace-nowrap';
            }
        }
        return '<div class="' + shellClass + '"><button type="button" class="' + buttonClass + ' cursor-pointer" data-hotspot-scene-tab="' + escHtml(String(item && item.id || '')) + '">' + escHtml(String(item && item.name || '未命名分类')) + '</button></div>';
    }

    function getSceneModalRootFoldersByGetter(getScenesInFolder) {
        if (typeof getScenesInFolder !== 'function') return [];
        return getRootFolders().filter(function(root) {
            var rootId = String(root && root.id || '').trim();
            if (!rootId) return false;
            if (getScenesInFolder(rootId).length > 0) return true;
            return getChildren(rootId).some(function(child) {
                return getScenesInFolder(String(child && child.id || '')).length > 0;
            });
        });
    }

    function getSceneModalChildrenByGetter(rootId, getScenesInFolder) {
        if (!rootId || typeof getScenesInFolder !== 'function') return [];
        return getChildren(rootId).filter(function(child) {
            return getScenesInFolder(String(child && child.id || '')).length > 0;
        });
    }

    function syncSceneModalStateByResolvers(getRoots, getChildren) {
        var roots = typeof getRoots === 'function' ? getRoots() : [];
        if (!roots.length) {
            hotspotSceneModalState.rootId = '';
            hotspotSceneModalState.childId = '';
            return;
        }
        var nextRootId = String(hotspotSceneModalState.rootId || '').trim();
        var nextChildId = String(hotspotSceneModalState.childId || '').trim();
        if (!nextRootId || !roots.some(function(root) { return String(root.id || '') === nextRootId; })) {
            nextRootId = String(roots[0] && roots[0].id || '');
        }
        var children = typeof getChildren === 'function' ? getChildren(nextRootId) : [];
        if (!nextChildId || !children.some(function(child) { return String(child.id || '') === nextChildId; })) {
            nextChildId = children.length ? String(children[0] && children[0].id || '') : '';
        }
        hotspotSceneModalState.rootId = nextRootId;
        hotspotSceneModalState.childId = nextChildId;
    }

    function initSceneModalStateFromFolder(selectedFolder, getRoots, getChildren) {
        if (selectedFolder) {
            if (selectedFolder.parentId == null) {
                hotspotSceneModalState.rootId = String(selectedFolder.id || '');
                hotspotSceneModalState.childId = '';
            } else {
                hotspotSceneModalState.rootId = String(selectedFolder.parentId || '');
                hotspotSceneModalState.childId = String(selectedFolder.id || '');
            }
        } else {
            hotspotSceneModalState.rootId = '';
            hotspotSceneModalState.childId = '';
        }
        syncSceneModalStateByResolvers(getRoots, getChildren);
    }

    function renderSceneModalTabRows(options) {
        var opts = options || {};
        var roots = Array.isArray(opts.roots) ? opts.roots : [];
        var getChildren = typeof opts.getChildren === 'function' ? opts.getChildren : function() { return []; };
        var rerender = typeof opts.onChange === 'function' ? opts.onChange : function() {};

        if (hotspotSceneRootTabsEl) {
            hotspotSceneRootTabsEl.innerHTML = roots.map(function(root) {
                return buildHotspotTargetSceneTab(root, String(root && root.id || '') === String(hotspotSceneModalState.rootId || ''), '1');
            }).join('');
            hotspotSceneRootTabsEl.querySelectorAll('[data-hotspot-scene-tab]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    hotspotSceneModalState.rootId = String(this.getAttribute('data-hotspot-scene-tab') || '');
                    hotspotSceneModalState.childId = '';
                    rerender();
                });
            });
        }

        var children = hotspotSceneModalState.rootId ? getChildren(hotspotSceneModalState.rootId) : [];
        if (hotspotSceneChildTabsEl) {
            hotspotSceneChildTabsEl.innerHTML = children.map(function(child) {
                return buildHotspotTargetSceneTab(child, String(child && child.id || '') === String(hotspotSceneModalState.childId || ''), '2');
            }).join('');
            hotspotSceneChildTabsEl.querySelectorAll('[data-hotspot-scene-tab]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    hotspotSceneModalState.childId = String(this.getAttribute('data-hotspot-scene-tab') || '');
                    rerender();
                });
            });
        }
        if (hotspotSceneChildRowModalEl) {
            hotspotSceneChildRowModalEl.classList.toggle('hidden', children.length <= 0);
        }
        return children;
    }

    function renderHotspotTargetSceneModal() {
        if (hotspotSceneModalMode === 'music') {
            renderMusicTargetSceneModal();
            return;
        }
        if (hotspotSceneModalMode === 'view_initial' || hotspotSceneModalMode === 'view_limits') {
            if (typeof renderViewBatchApplySceneModal === 'function') {
                renderViewBatchApplySceneModal();
                return;
            }
        }
        if (!hotspotSceneRootTabsEl || !hotspotSceneChildTabsEl || !hotspotSceneModalListEl) return;
        if (hotspotSceneModalTitleEl) hotspotSceneModalTitleEl.textContent = '选择目标场景';
        if (hotspotSceneModalFooterEl) hotspotSceneModalFooterEl.classList.add('hidden');
        syncHotspotTargetSceneModalState();
        var roots = getHotspotTargetModalRootFolders();
        renderSceneModalTabRows({
            roots: roots,
            getChildren: getHotspotTargetModalChildren,
            onChange: renderHotspotTargetSceneModal
        });

        var selectedSceneId = String(hotspotTargetSceneEl ? hotspotTargetSceneEl.value : '').trim();
        var selectedSceneFolderId = String(hotspotTargetSceneFolderEl ? hotspotTargetSceneFolderEl.value : '').trim();
        var folderId = String(hotspotSceneModalState.childId || hotspotSceneModalState.rootId || '');
        var scenes = getHotspotTargetScenesInFolder(folderId);
        if (!scenes.length) {
            hotspotSceneModalListEl.innerHTML = '<div class="h-40 flex items-center justify-center text-center text-gray-400 px-4">当前分类暂无可选场景。</div>';
            return;
        }
        var html = '<div class="grid gap-3" style="grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));">';
        scenes.forEach(function(scene) {
            var sceneId = String(scene && scene.id || '');
            var sceneName = getSceneDisplayNameById(sceneId) || ('全景图 #' + sceneId);
            var thumbSrc = getHotspotTargetScenePreviewThumb(scene);
            var sceneFolderId = String(scene && scene.folderId || '').trim();
            var isCurrentSelected = sceneId === selectedSceneId && (!selectedSceneFolderId || selectedSceneFolderId === sceneFolderId);
            var activeClass = isCurrentSelected
                ? 'border-blue-400 ring-2 ring-blue-200 bg-blue-50'
                : 'border-gray-200 hover:border-blue-400 hover:bg-blue-50/70 hover:ring-2 hover:ring-blue-200/70 hover:shadow-md hover:-translate-y-0.5';
            html += '<button type="button" class="group overflow-hidden rounded-xl border bg-white text-left transition-all duration-150 cursor-pointer select-none ' + activeClass + '" data-hotspot-scene-select="' + escHtml(sceneId) + '" data-hotspot-scene-folder="' + escHtml(sceneFolderId) + '">';
            html += '  <span class="relative block aspect-square bg-gray-100 overflow-hidden select-none">';
            if (thumbSrc) {
                html += '    <img src="' + escHtml(thumbSrc) + '" alt="" draggable="false" class="w-full h-full object-cover select-none">';
            } else {
                html += '    <span class="flex h-full w-full items-center justify-center text-gray-300 select-none"><i class="fa-solid fa-image text-2xl"></i></span>';
            }
            if (isCurrentSelected) {
                html += '    <span class="pointer-events-none absolute top-2 left-2 inline-flex items-center gap-1 rounded-full bg-blue-600 px-2 py-1 text-[11px] font-semibold text-white shadow-sm">';
                html += '      <i class="fa-solid fa-check"></i><span>当前选中</span>';
                html += '    </span>';
            }
            html += '    <span class="pointer-events-none absolute inset-x-0 bottom-0 px-2 py-1.5 bg-gradient-to-t from-black/70 via-black/40 to-transparent">';
            html += '      <span class="block text-xs font-medium text-white leading-4 break-all line-clamp-2 select-none">' + escHtml(sceneName) + '</span>';
            html += '    </span>';
            html += '  </span>';
            html += '</button>';
        });
        html += '</div>';
        hotspotSceneModalListEl.innerHTML = html;
        hotspotSceneModalListEl.querySelectorAll('[data-hotspot-scene-select]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                if (hotspotTargetSceneEl) {
                    hotspotTargetSceneEl.value = String(this.getAttribute('data-hotspot-scene-select') || '');
                }
                if (hotspotTargetSceneFolderEl) {
                    hotspotTargetSceneFolderEl.value = String(this.getAttribute('data-hotspot-scene-folder') || '');
                }
                renderHotspotTargetScenePreview();
                closeHotspotTargetSceneModal();
                triggerLivePreview();
            });
        });
    }

    function applyHotspotTargetSceneModalWindowState() {
        if (!hotspotSceneModalPanelEl) return;
        var maximized = !!hotspotSceneModalMaximized;
        hotspotSceneModalPanelEl.classList.toggle('max-w-5xl', !maximized);
        hotspotSceneModalPanelEl.classList.toggle('h-[78vh]', !maximized);
        hotspotSceneModalPanelEl.classList.toggle('max-h-[78vh]', !maximized);
        hotspotSceneModalPanelEl.classList.toggle('mx-4', !maximized);
        hotspotSceneModalPanelEl.classList.toggle('rounded-xl', !maximized);
        hotspotSceneModalPanelEl.classList.toggle('w-screen', maximized);
        hotspotSceneModalPanelEl.classList.toggle('h-screen', maximized);
        hotspotSceneModalPanelEl.classList.toggle('max-w-none', maximized);
        hotspotSceneModalPanelEl.classList.toggle('max-h-none', maximized);
        hotspotSceneModalPanelEl.classList.toggle('mx-0', maximized);
        hotspotSceneModalPanelEl.classList.toggle('rounded-none', maximized);
        if (hotspotSceneModalMaxIconEl) {
            hotspotSceneModalMaxIconEl.classList.remove('fa-expand', 'fa-compress');
            hotspotSceneModalMaxIconEl.classList.add(maximized ? 'fa-compress' : 'fa-expand');
        }
        if (hotspotSceneModalMaxEl) {
            hotspotSceneModalMaxEl.title = maximized ? '还原窗口' : '最大化窗口';
        }
    }

    function toggleHotspotTargetSceneModalMaximize() {
        hotspotSceneModalMaximized = !hotspotSceneModalMaximized;
        applyHotspotTargetSceneModalWindowState();
    }

    function openHotspotTargetSceneModal() {
        if (!hotspotSceneModalEl || !hotspotSceneModalPanelEl) return;
        hotspotSceneModalVisible = true;
        if (hotspotSceneModalMode === 'music') {
            initMusicSceneModalState();
        } else if (hotspotSceneModalMode === 'view_initial' || hotspotSceneModalMode === 'view_limits') {
            if (typeof initViewBatchApplySceneModalState === 'function') {
                initViewBatchApplySceneModalState();
            } else {
                initHotspotTargetSceneModalState();
            }
        } else {
            initHotspotTargetSceneModalState();
        }
        renderHotspotTargetSceneModal();
        applyHotspotTargetSceneModalWindowState();
        hotspotSceneModalEl.classList.remove('hidden');
        hotspotSceneModalEl.classList.add('flex');
        hotspotSceneModalEl.setAttribute('aria-hidden', 'false');
        void hotspotSceneModalEl.offsetWidth;
        hotspotSceneModalEl.classList.add('opacity-100');
        hotspotSceneModalPanelEl.classList.remove('opacity-0', 'scale-95');
        hotspotSceneModalPanelEl.classList.add('opacity-100', 'scale-100');
    }

