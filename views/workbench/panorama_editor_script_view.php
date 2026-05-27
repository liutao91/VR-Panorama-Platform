    function ensureViewState() {
        folderState.viewGlobal = normalizeViewGlobalConfig(folderState.viewGlobal);
        if (!Array.isArray(folderState.scenes)) folderState.scenes = [];
        folderState.scenes = folderState.scenes.map(function(scene, idx) {
            var normalized = normalizeSceneItem(scene, idx);
            normalized.view = normalizeSceneViewConfig(scene && scene.view, folderState.viewGlobal);
            return normalized;
        });
    }

    function getSceneViewConfig(scene) {
        ensureViewState();
        if (!scene || typeof scene !== 'object') {
            return normalizeSceneViewConfig(null, folderState.viewGlobal);
        }
        scene.view = normalizeSceneViewConfig(scene.view, folderState.viewGlobal);
        return scene.view;
    }

    function formatViewAngle(value) {
        var number = Number(value);
        if (!Number.isFinite(number)) number = 0;
        return Math.round(number);
    }

    function formatViewFov(value) {
        var number = Number(value);
        if (!Number.isFinite(number)) number = folderState.viewGlobal ? folderState.viewGlobal.defaultFov : 75;
        return Math.round(number);
    }

    function setNumericFieldValue(el, value) {
        if (!el) return;
        var number = Number(value);
        if (!Number.isFinite(number)) number = 0;
        el.value = String(Math.round(number));
    }

    function getNumericFieldValue(el, fallback) {
        var number = Number(el && typeof el.value !== 'undefined' ? el.value : fallback);
        if (!Number.isFinite(number)) number = Number(fallback);
        if (!Number.isFinite(number)) number = 0;
        return Math.round(number);
    }

    function syncViewLimitText() {
        if (viewYawMinTextEl && viewYawMinEl) setNumericFieldValue(viewYawMinTextEl, viewYawMinEl.value || -180);
        if (viewYawMaxTextEl && viewYawMaxEl) setNumericFieldValue(viewYawMaxTextEl, viewYawMaxEl.value || 180);
        if (viewPitchMinTextEl && viewPitchMinEl) setNumericFieldValue(viewPitchMinTextEl, viewPitchMinEl.value || -180);
        if (viewPitchMaxTextEl && viewPitchMaxEl) setNumericFieldValue(viewPitchMaxTextEl, viewPitchMaxEl.value || 180);
    }

    function syncViewGlobalFovText() {
        if (viewGlobalMinFovTextEl && viewGlobalMinFovEl) setNumericFieldValue(viewGlobalMinFovTextEl, viewGlobalMinFovEl.value || 40);
        if (viewGlobalDefaultFovTextEl && viewGlobalDefaultFovEl) setNumericFieldValue(viewGlobalDefaultFovTextEl, viewGlobalDefaultFovEl.value || 75);
        if (viewGlobalMaxFovTextEl && viewGlobalMaxFovEl) setNumericFieldValue(viewGlobalMaxFovTextEl, viewGlobalMaxFovEl.value || 95);
    }

    function syncViewLimitsFromNumberInputs() {
        if (viewYawMinEl && viewYawMinTextEl) viewYawMinEl.value = String(getNumericFieldValue(viewYawMinTextEl, -180));
        if (viewYawMaxEl && viewYawMaxTextEl) viewYawMaxEl.value = String(getNumericFieldValue(viewYawMaxTextEl, 180));
        if (viewPitchMinEl && viewPitchMinTextEl) viewPitchMinEl.value = String(getNumericFieldValue(viewPitchMinTextEl, -180));
        if (viewPitchMaxEl && viewPitchMaxTextEl) viewPitchMaxEl.value = String(getNumericFieldValue(viewPitchMaxTextEl, 180));
    }

    function syncViewGlobalFovFromNumberInputs() {
        if (viewGlobalMinFovEl && viewGlobalMinFovTextEl) viewGlobalMinFovEl.value = String(getNumericFieldValue(viewGlobalMinFovTextEl, 40));
        if (viewGlobalDefaultFovEl && viewGlobalDefaultFovTextEl) viewGlobalDefaultFovEl.value = String(getNumericFieldValue(viewGlobalDefaultFovTextEl, 75));
        if (viewGlobalMaxFovEl && viewGlobalMaxFovTextEl) viewGlobalMaxFovEl.value = String(getNumericFieldValue(viewGlobalMaxFovTextEl, 95));
    }

    function getDraftInitialViewConfig() {
        var scene = getActiveSceneObject();
        var sceneView = scene && scene.view ? scene.view : null;
        return {
            initialYaw: viewInitialYawTextEl ? getNumericFieldValue(viewInitialYawTextEl, sceneView ? sceneView.initialYaw : 0) : (sceneView ? sceneView.initialYaw : 0),
            initialPitch: viewInitialPitchTextEl ? getNumericFieldValue(viewInitialPitchTextEl, sceneView ? sceneView.initialPitch : 0) : (sceneView ? sceneView.initialPitch : 0),
            initialFov: viewInitialFovTextEl ? getNumericFieldValue(viewInitialFovTextEl, sceneView ? sceneView.initialFov : folderState.viewGlobal.defaultFov) : (sceneView ? sceneView.initialFov : folderState.viewGlobal.defaultFov)
        };
    }

    function getViewRangePercent(value, min, max) {
        var number = Number(value);
        var rangeMin = Number(min);
        var rangeMax = Number(max);
        if (!Number.isFinite(number) || !Number.isFinite(rangeMin) || !Number.isFinite(rangeMax) || rangeMax <= rangeMin) return 0;
        return ((number - rangeMin) / (rangeMax - rangeMin)) * 100;
    }

    function updateRangeFill(fillEl, handleMinEl, handleMaxEl, minPercent, maxPercent) {
        if (fillEl) {
            fillEl.style.left = minPercent + '%';
            fillEl.style.width = Math.max(0, maxPercent - minPercent) + '%';
        }
        if (handleMinEl) handleMinEl.style.left = minPercent + '%';
        if (handleMaxEl) handleMaxEl.style.left = maxPercent + '%';
    }

    function syncViewRangeVisuals() {
        var yawMin = Number(viewYawMinEl ? viewYawMinEl.value : -180);
        var yawMax = Number(viewYawMaxEl ? viewYawMaxEl.value : 180);
        var pitchMin = Number(viewPitchMinEl ? viewPitchMinEl.value : -180);
        var pitchMax = Number(viewPitchMaxEl ? viewPitchMaxEl.value : 180);
        var fovMin = Number(viewGlobalMinFovEl ? viewGlobalMinFovEl.value : 40);
        var fovDefault = Number(viewGlobalDefaultFovEl ? viewGlobalDefaultFovEl.value : 75);
        var fovMax = Number(viewGlobalMaxFovEl ? viewGlobalMaxFovEl.value : 95);

        updateRangeFill(
            viewYawFillEl,
            viewYawMinHandleEl,
            viewYawMaxHandleEl,
            getViewRangePercent(yawMin, -360, 360),
            getViewRangePercent(yawMax, -360, 360)
        );
        updateRangeFill(
            viewPitchFillEl,
            viewPitchMinHandleEl,
            viewPitchMaxHandleEl,
            getViewRangePercent(pitchMin, -180, 180),
            getViewRangePercent(pitchMax, -180, 180)
        );
        updateRangeFill(
            viewGlobalFovFillEl,
            viewGlobalMinFovHandleEl,
            viewGlobalMaxFovHandleEl,
            getViewRangePercent(fovMin, 30, 120),
            getViewRangePercent(fovMax, 30, 120)
        );
        if (viewGlobalDefaultFovHandleEl) {
            viewGlobalDefaultFovHandleEl.style.left = getViewRangePercent(fovDefault, 30, 120) + '%';
        }
    }

    function clampViewRangeControls(activeKey) {
        if (viewYawMinEl && viewYawMaxEl) {
            var yawMin = Math.round(Number(viewYawMinEl.value || -180));
            var yawMax = Math.round(Number(viewYawMaxEl.value || 180));
            if (yawMin > yawMax) {
                if (activeKey === 'yawMin' || document.activeElement === viewYawMinEl) {
                    viewYawMaxEl.value = String(yawMin);
                    yawMax = yawMin;
                } else {
                    viewYawMinEl.value = String(yawMax);
                    yawMin = yawMax;
                }
            }
            if (yawMax - yawMin > 360) {
                if (activeKey === 'yawMin' || document.activeElement === viewYawMinEl) {
                    yawMax = yawMin + 360;
                    viewYawMaxEl.value = String(yawMax);
                } else {
                    yawMin = yawMax - 360;
                    viewYawMinEl.value = String(yawMin);
                }
            }
        }
        if (viewPitchMinEl && viewPitchMaxEl) {
            var pitchMin = Math.round(Number(viewPitchMinEl.value || -180));
            var pitchMax = Math.round(Number(viewPitchMaxEl.value || 180));
            if (pitchMin > pitchMax) {
                if (activeKey === 'pitchMin' || document.activeElement === viewPitchMinEl) {
                    viewPitchMinEl.value = String(pitchMax);
                } else {
                    viewPitchMaxEl.value = String(pitchMin);
                }
            }
        }
        syncViewLimitText();
        syncViewRangeVisuals();
    }

    function clampGlobalFovControls(activeKey) {
        if (!viewGlobalMinFovEl || !viewGlobalDefaultFovEl || !viewGlobalMaxFovEl) return;
        var minValue = Math.round(Number(viewGlobalMinFovEl.value || 40));
        var defaultValue = Math.round(Number(viewGlobalDefaultFovEl.value || 75));
        var maxValue = Math.round(Number(viewGlobalMaxFovEl.value || 95));
        if (minValue > defaultValue) {
            if (activeKey === 'fovMin' || document.activeElement === viewGlobalMinFovEl) {
                viewGlobalMinFovEl.value = String(defaultValue);
                minValue = defaultValue;
            } else if (activeKey === 'fovDefault' || document.activeElement === viewGlobalDefaultFovEl) {
                viewGlobalDefaultFovEl.value = String(minValue);
                defaultValue = minValue;
            }
        }
        if (defaultValue > maxValue) {
            if (activeKey === 'fovDefault' || document.activeElement === viewGlobalDefaultFovEl) {
                viewGlobalDefaultFovEl.value = String(maxValue);
                defaultValue = maxValue;
            } else if (activeKey === 'fovMax' || document.activeElement === viewGlobalMaxFovEl) {
                viewGlobalMaxFovEl.value = String(defaultValue);
                maxValue = defaultValue;
            }
        }
        if (minValue > maxValue) {
            if (activeKey === 'fovMin' || document.activeElement === viewGlobalMinFovEl) {
                viewGlobalMinFovEl.value = String(maxValue);
                minValue = maxValue;
            } else {
                viewGlobalMaxFovEl.value = String(minValue);
                maxValue = minValue;
            }
        }
        syncViewGlobalFovText();
        syncViewRangeVisuals();
    }

    function renderViewSceneThumb(scene) {
        if (!viewSceneThumbEl || !viewSceneThumbEmptyEl) return;
        var src = String(scene && scene.thumb || '').trim();
        if (src) {
            var sceneId = String(scene && scene.id || '').trim();
            var thumbVersion = sceneId && typeof getPanoramaThumbVersion === 'function'
                ? getPanoramaThumbVersion(sceneId)
                : '';
            if (thumbVersion) {
                src += (src.indexOf('?') >= 0 ? '&' : '?') + '_pv=' + encodeURIComponent(thumbVersion);
            }
            viewSceneThumbEl.src = src;
            viewSceneThumbEl.classList.remove('hidden');
            viewSceneThumbEmptyEl.classList.add('hidden');
        } else {
            viewSceneThumbEl.src = '';
            viewSceneThumbEl.classList.add('hidden');
            viewSceneThumbEmptyEl.classList.remove('hidden');
        }
    }

    function renderViewPanel() {
        ensureViewState();
        var scene = getActiveSceneObject();
        var hasScene = !!scene;
        if (viewEmptyEl) viewEmptyEl.classList.toggle('hidden', hasScene);
        if (viewContentEl) viewContentEl.classList.toggle('hidden', !hasScene);
        if (!hasScene) return;

        var sceneView = getSceneViewConfig(scene);
        if (viewSceneNameEl) {
            var rawName = String(scene.name || scene.id || '').trim();
            viewSceneNameEl.textContent = rawName ? rawName.replace(/\.[^./\\]+$/, '') : '当前场景';
        }
        renderViewSceneThumb(scene);
        if (viewInitialYawTextEl) setNumericFieldValue(viewInitialYawTextEl, formatViewAngle(sceneView.initialYaw));
        if (viewInitialPitchTextEl) setNumericFieldValue(viewInitialPitchTextEl, formatViewAngle(sceneView.initialPitch));
        if (viewInitialFovTextEl) setNumericFieldValue(viewInitialFovTextEl, formatViewFov(sceneView.initialFov));

        if (viewYawMinEl) viewYawMinEl.value = String(sceneView.yawMin);
        if (viewYawMaxEl) viewYawMaxEl.value = String(sceneView.yawMax);
        if (viewPitchMinEl) viewPitchMinEl.value = String(sceneView.pitchMin);
        if (viewPitchMaxEl) viewPitchMaxEl.value = String(sceneView.pitchMax);
        syncViewLimitText();

        if (viewGlobalMinFovEl) viewGlobalMinFovEl.value = String(folderState.viewGlobal.minFov);
        if (viewGlobalDefaultFovEl) viewGlobalDefaultFovEl.value = String(folderState.viewGlobal.defaultFov);
        if (viewGlobalMaxFovEl) viewGlobalMaxFovEl.value = String(folderState.viewGlobal.maxFov);
        syncViewGlobalFovText();
        syncViewRangeVisuals();
    }

    function buildViewSettingsSyncPayload() {
        ensureViewState();
        var activeScene = getActiveSceneObject();
        var draftInitialView = getDraftInitialViewConfig();
        var draftSceneView = activeScene ? normalizeSceneViewConfig({
            initialYaw: draftInitialView.initialYaw,
            initialPitch: draftInitialView.initialPitch,
            initialFov: draftInitialView.initialFov,
            yawMin: viewYawMinEl ? viewYawMinEl.value : (activeScene.view ? activeScene.view.yawMin : -180),
            yawMax: viewYawMaxEl ? viewYawMaxEl.value : (activeScene.view ? activeScene.view.yawMax : 180),
            pitchMin: viewPitchMinEl ? viewPitchMinEl.value : (activeScene.view ? activeScene.view.pitchMin : -180),
            pitchMax: viewPitchMaxEl ? viewPitchMaxEl.value : (activeScene.view ? activeScene.view.pitchMax : 180)
        }, folderState.viewGlobal) : null;
        var draftViewGlobal = normalizeViewGlobalConfig({
            minFov: viewGlobalMinFovEl ? viewGlobalMinFovEl.value : folderState.viewGlobal.minFov,
            defaultFov: viewGlobalDefaultFovEl ? viewGlobalDefaultFovEl.value : folderState.viewGlobal.defaultFov,
            maxFov: viewGlobalMaxFovEl ? viewGlobalMaxFovEl.value : folderState.viewGlobal.maxFov
        });
        return {
            type: 'panorama_view_settings_update',
            activeSceneId: String(folderState.activeSceneId || ''),
            activeFolderId: String(folderState.activeFolderId || folderState.activeRootId || ''),
            viewGlobal: JSON.parse(JSON.stringify(folderState.viewGlobal || normalizeViewGlobalConfig(null))),
            draftViewGlobal: JSON.parse(JSON.stringify(draftViewGlobal)),
            draftActiveSceneView: draftSceneView ? JSON.parse(JSON.stringify(draftSceneView)) : null,
            editorViewGuideVisible: currentEditorTab === 'view',
            scenes: (folderState.scenes || []).map(function(scene) {
                return {
                    id: String(scene && scene.id || ''),
                    folderId: String(scene && scene.folderId || ''),
                    view: JSON.parse(JSON.stringify(getSceneViewConfig(scene)))
                };
            })
        };
    }

    function syncViewSettingsToViewerFrame(force) {
        if (typeof panoramaEditorPostToViewer !== 'function') return;
        var payload = buildViewSettingsSyncPayload();
        var signature = JSON.stringify(payload);
        if (!force && signature === syncViewSettingsToViewerFrame.lastSignature) return;
        syncViewSettingsToViewerFrame.lastSignature = signature;
        panoramaEditorPostToViewer(payload);
    }

    function getCurrentViewerViewSnapshot() {
        var popupWin = null;
        try {
            popupWin = viewerPopupWin && viewerPopupWin.closed === false ? viewerPopupWin : null;
        } catch (e) {
            popupWin = null;
        }
        if (popupWin) {
            try {
                if (
                    popupWin !== window
                    && popupWin.panoramaViewerIsReady === true
                    && typeof popupWin.panoramaViewerGetCurrentViewState === 'function'
                ) {
                    return popupWin.panoramaViewerGetCurrentViewState();
                }
            } catch (e) {}
        }
        if (!viewerFrameEl || viewerFrameEl.classList.contains('hidden')) return null;
        try {
            var win = viewerFrameEl.contentWindow;
            if (
                win
                && win !== window
                && win.panoramaViewerIsReady === true
                && typeof win.panoramaViewerGetCurrentViewState === 'function'
            ) {
                return win.panoramaViewerGetCurrentViewState();
            }
        } catch (e) {}
        return null;
    }

    function applyCurrentViewerViewToScene() {
        ensureViewState();
        var scene = getActiveSceneObject();
        if (!scene) {
            showProjectHintToast('请先选择一个场景', 'error', false);
            return;
        }
        var snapshot = getCurrentViewerViewSnapshot();
        if (!snapshot) {
            showProjectHintToast('当前预览尚未就绪，请稍后再试', 'error', false);
            return;
        }
        scene.view = normalizeSceneViewConfig({
            initialYaw: snapshot.yaw,
            initialPitch: snapshot.pitch,
            initialFov: snapshot.fov,
            yawMin: scene.view ? scene.view.yawMin : -180,
            yawMax: scene.view ? scene.view.yawMax : 180,
            pitchMin: scene.view ? scene.view.pitchMin : -180,
            pitchMax: scene.view ? scene.view.pitchMax : 180
        }, folderState.viewGlobal);
        saveFolderState();
        renderViewPanel();
        syncViewSettingsToViewerFrame(true);
        showProjectHintToast('当前初始视角已应用到当前场景', 'success', false);
    }

    function applySceneCoverFromViewerImage(imageDataUrl) {
        ensureViewState();
        var scene = getActiveSceneObject();
        if (!scene) {
            showProjectSavedToast('请先选择一个场景', 'error');
            return;
        }
        var dataUrl = String(imageDataUrl || '').trim();
        if (!dataUrl || dataUrl.indexOf('data:image/') !== 0) {
            showProjectSavedToast('场景封面截图无效', 'error');
            return;
        }
        var ensureProject = function() {
            var pid = String(currentProjectId || '').trim();
            if (pid) return Promise.resolve(pid);
            return savePanoramaProjectToDatabase();
        };
        ensureProject().then(function(projectId) {
            var fd = new FormData();
            fd.append('action', 'save_scene_cover');
            fd.append('project_id', String(projectId || ''));
            fd.append('scene_id', String(scene.id || ''));
            fd.append('scene_folder_id', String(scene.folderId || ''));
            fd.append('image_data_url', dataUrl);
            return window.panoramaProjectAjaxAction(fd);
        }).then(function(resp) {
            if (!resp || resp.success !== true) {
                throw new Error((resp && resp.message) || '保存场景封面失败');
            }
            var payload = resp.data || {};
            var thumbPath = String(payload.thumb_path || payload.thumbPath || '').trim();
            if (!thumbPath) {
                throw new Error('保存场景封面失败：未返回缩略图路径');
            }
            scene.thumb = thumbPath;
            if (typeof setPanoramaThumbVersion === 'function') {
                setPanoramaThumbVersion(String(scene.id || ''), payload.thumb_version || Date.now());
            }
            saveFolderState();
            renderSceneList();
            renderViewPanel();
            if (typeof syncAllScenesHotspotsToViewer === 'function') {
                syncAllScenesHotspotsToViewer(true);
            } else if (typeof syncHotspotsDraftToViewerFrame === 'function') {
                syncHotspotsDraftToViewerFrame(null, true);
            }
            showProjectHintToast('场景封面已更新', 'success', false);
        }).catch(function(err) {
            showProjectSavedToast((err && err.message) || '保存场景封面失败', 'error');
        });
    }

    var viewInitialApplyTargetRefs = [];
    var viewLimitsApplyTargetRefs = [];
    function makeViewBatchApplyTargetRefsFromActiveScene() {
        var scene = getActiveSceneObject();
        var sceneId = String(scene && scene.id || '').trim();
        var folderId = String(scene && scene.folderId || '').trim();
        if (!sceneId || !folderId) return [];
        return [{ id: sceneId, folderId: folderId }];
    }

    function normalizeViewBatchApplyRefs(list) {
        var refs = Array.isArray(list) ? list : [];
        var used = {};
        var normalized = [];
        refs.forEach(function(item) {
            var id = String(item && item.id || '').trim();
            var folderId = String(item && item.folderId || '').trim();
            if (!id || !folderId) return;
            var key = makeSceneKey(id, folderId);
            if (used[key]) return;
            used[key] = true;
            normalized.push({ id: id, folderId: folderId });
        });
        return normalized;
    }

    function getViewBatchApplyRefsByModalMode() {
        return hotspotSceneModalMode === 'view_limits' ? viewLimitsApplyTargetRefs : viewInitialApplyTargetRefs;
    }

    function setViewBatchApplyRefsByModalMode(nextRefs) {
        if (hotspotSceneModalMode === 'view_limits') {
            viewLimitsApplyTargetRefs = nextRefs;
        } else {
            viewInitialApplyTargetRefs = nextRefs;
        }
    }

    function getViewBatchScenesInFolder(folderId) {
        return getScenesByFolderId(folderId);
    }

    function getViewBatchModalRootFolders() {
        return getSceneModalRootFoldersByGetter(getViewBatchScenesInFolder);
    }

    function getViewBatchModalChildren(rootId) {
        return getSceneModalChildrenByGetter(rootId, getViewBatchScenesInFolder);
    }

    function syncViewBatchSceneModalState() {
        syncSceneModalStateByResolvers(getViewBatchModalRootFolders, getViewBatchModalChildren);
    }

    function initViewBatchApplySceneModalState() {
        var refs = normalizeViewBatchApplyRefs(getViewBatchApplyRefsByModalMode());
        setViewBatchApplyRefsByModalMode(refs);
        var selected = refs[0] || null;
        var selectedFolder = selected ? findFolder(String(selected.folderId || '')) : null;
        var activeScene = getActiveSceneObject();
        var activeFolder = activeScene ? findFolder(String(activeScene.folderId || '')) : null;
        initSceneModalStateFromFolder(selectedFolder || activeFolder, getViewBatchModalRootFolders, getViewBatchModalChildren);
    }

    function openViewBatchApplySceneModal(kind) {
        var mode = String(kind || '').trim();
        if (mode !== 'initial' && mode !== 'limits') return;
        hotspotSceneModalMode = mode === 'initial' ? 'view_initial' : 'view_limits';
        var refs = normalizeViewBatchApplyRefs(getViewBatchApplyRefsByModalMode());
        if (!refs.length) {
            refs = makeViewBatchApplyTargetRefsFromActiveScene();
        }
        setViewBatchApplyRefsByModalMode(refs);
        openHotspotTargetSceneModal();
    }

    function renderViewBatchApplySceneModal() {
        if (!hotspotSceneRootTabsEl || !hotspotSceneChildTabsEl || !hotspotSceneModalListEl) return;
        syncViewBatchSceneModalState();
        var isInitial = hotspotSceneModalMode === 'view_initial';
        if (hotspotSceneModalTitleEl) hotspotSceneModalTitleEl.textContent = isInitial ? '选择应用初始视角的场景' : '选择应用视角限制的场景';
        if (hotspotSceneModalFooterEl) hotspotSceneModalFooterEl.classList.remove('hidden');
        var roots = getViewBatchModalRootFolders();
        renderSceneModalTabRows({
            roots: roots,
            getChildren: getViewBatchModalChildren,
            onChange: renderViewBatchApplySceneModal
        });
        var folderId = String(hotspotSceneModalState.childId || hotspotSceneModalState.rootId || '');
        var scenes = getViewBatchScenesInFolder(folderId);
        var refs = normalizeViewBatchApplyRefs(getViewBatchApplyRefsByModalMode());
        setViewBatchApplyRefsByModalMode(refs);
        var selectedMap = {};
        refs.forEach(function(ref) {
            selectedMap[makeSceneKey(ref.id, ref.folderId)] = true;
        });
        if (!scenes.length) {
            hotspotSceneModalListEl.innerHTML = '<div class="h-40 flex items-center justify-center text-center text-gray-400 px-4">当前分类暂无可选场景。</div>';
            return;
        }
        var html = '<div class="grid gap-3" style="grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));">';
        scenes.forEach(function(scene) {
            var sceneId = String(scene && scene.id || '');
            var sceneFolderId = String(scene && scene.folderId || '');
            var sceneName = getSceneDisplayNameById(sceneId) || ('全景图 #' + sceneId);
            var key = makeSceneKey(sceneId, sceneFolderId);
            var isSelected = !!selectedMap[key];
            var thumbSrc = getHotspotTargetScenePreviewThumb(scene);
            var activeClass = isSelected
                ? 'border-blue-400 ring-2 ring-blue-200 bg-blue-50 cursor-pointer'
                : 'border-gray-200 hover:border-blue-400 hover:bg-blue-50/70 hover:ring-2 hover:ring-blue-200/70 hover:shadow-md hover:-translate-y-0.5 cursor-pointer';
            html += '<button type="button" class="group overflow-hidden rounded-xl border bg-white text-left transition-all duration-150 select-none ' + activeClass + '" data-view-scene-select="' + escHtml(sceneId) + '" data-view-scene-folder="' + escHtml(sceneFolderId) + '">';
            html += '  <span class="relative block aspect-square bg-gray-100 overflow-hidden select-none">';
            if (thumbSrc) {
                html += '    <img src="' + escHtml(thumbSrc) + '" alt="" draggable="false" class="w-full h-full object-cover select-none">';
            } else {
                html += '    <span class="flex h-full w-full items-center justify-center text-gray-300 select-none"><i class="fa-solid fa-image text-2xl"></i></span>';
            }
            if (isSelected) {
                html += '    <span class="pointer-events-none absolute top-2 left-2 inline-flex items-center gap-1 rounded-full bg-blue-600 px-2 py-1 text-[11px] font-semibold text-white shadow-sm"><i class="fa-solid fa-check"></i><span>已选择</span></span>';
            }
            html += '    <span class="pointer-events-none absolute inset-x-0 bottom-0 px-2 py-1.5 bg-gradient-to-t from-black/70 via-black/40 to-transparent">';
            html += '      <span class="block text-xs font-medium text-white leading-4 break-all line-clamp-2 select-none">' + escHtml(sceneName) + '</span>';
            html += '    </span>';
            html += '  </span>';
            html += '</button>';
        });
        html += '</div>';
        hotspotSceneModalListEl.innerHTML = html;
        hotspotSceneModalListEl.querySelectorAll('[data-view-scene-select]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var sid = String(this.getAttribute('data-view-scene-select') || '');
                var fid = String(this.getAttribute('data-view-scene-folder') || '');
                if (!sid || !fid) return;
                var refs = normalizeViewBatchApplyRefs(getViewBatchApplyRefsByModalMode());
                var key = makeSceneKey(sid, fid);
                var exists = refs.some(function(ref) { return makeSceneKey(ref.id, ref.folderId) === key; });
                refs = exists
                    ? refs.filter(function(ref) { return makeSceneKey(ref.id, ref.folderId) !== key; })
                    : refs.concat([{ id: sid, folderId: fid }]);
                setViewBatchApplyRefsByModalMode(refs);
                renderViewBatchApplySceneModal();
            });
        });
    }

    function getSceneByIdAndFolder(sceneId, folderId) {
        var sid = String(sceneId || '').trim();
        var fid = String(folderId || '').trim();
        if (!sid || !fid) return null;
        var list = Array.isArray(folderState.scenes) ? folderState.scenes : [];
        for (var i = 0; i < list.length; i += 1) {
            var item = list[i];
            if (!item) continue;
            if (String(item.id || '').trim() === sid && String(item.folderId || '').trim() === fid) {
                return item;
            }
        }
        return null;
    }

    function applyCurrentViewerViewToSelectedScenes() {
        ensureViewState();
        var snapshot = getCurrentViewerViewSnapshot();
        if (!snapshot) {
            showProjectHintToast('当前预览尚未就绪，请稍后再试', 'error', false);
            return false;
        }
        viewInitialApplyTargetRefs = normalizeViewBatchApplyRefs(viewInitialApplyTargetRefs);
        if (!viewInitialApplyTargetRefs.length) {
            showProjectHintToast('请先选择要应用的场景', 'error', false);
            return false;
        }
        var updated = 0;
        viewInitialApplyTargetRefs.forEach(function(ref) {
            var scene = getSceneByIdAndFolder(ref.id, ref.folderId);
            if (!scene) return;
            scene.view = normalizeSceneViewConfig({
                initialYaw: snapshot.yaw,
                initialPitch: snapshot.pitch,
                initialFov: snapshot.fov,
                yawMin: scene.view ? scene.view.yawMin : -180,
                yawMax: scene.view ? scene.view.yawMax : 180,
                pitchMin: scene.view ? scene.view.pitchMin : -180,
                pitchMax: scene.view ? scene.view.pitchMax : 180
            }, folderState.viewGlobal);
            updated += 1;
        });
        if (updated <= 0) {
            showProjectHintToast('未找到可更新的场景', 'error', false);
            return false;
        }
        saveFolderState();
        renderViewPanel();
        syncViewSettingsToViewerFrame(true);
        showProjectHintToast('初始视角已应用到 ' + updated + ' 个场景', 'success', false);
        return true;
    }

    function applyViewLimitsToSelectedScenes() {
        ensureViewState();
        viewLimitsApplyTargetRefs = normalizeViewBatchApplyRefs(viewLimitsApplyTargetRefs);
        if (!viewLimitsApplyTargetRefs.length) {
            showProjectHintToast('请先选择要应用的场景', 'error', false);
            return false;
        }
        var yawMin = viewYawMinEl ? viewYawMinEl.value : -180;
        var yawMax = viewYawMaxEl ? viewYawMaxEl.value : 180;
        var pitchMin = viewPitchMinEl ? viewPitchMinEl.value : -180;
        var pitchMax = viewPitchMaxEl ? viewPitchMaxEl.value : 180;
        var updated = 0;
        viewLimitsApplyTargetRefs.forEach(function(ref) {
            var scene = getSceneByIdAndFolder(ref.id, ref.folderId);
            if (!scene) return;
            scene.view = normalizeSceneViewConfig({
                initialYaw: scene.view ? scene.view.initialYaw : 0,
                initialPitch: scene.view ? scene.view.initialPitch : 0,
                initialFov: scene.view ? scene.view.initialFov : folderState.viewGlobal.defaultFov,
                yawMin: yawMin,
                yawMax: yawMax,
                pitchMin: pitchMin,
                pitchMax: pitchMax
            }, folderState.viewGlobal);
            updated += 1;
        });
        if (updated <= 0) {
            showProjectHintToast('未找到可更新的场景', 'error', false);
            return false;
        }
        saveFolderState();
        renderViewPanel();
        syncViewSettingsToViewerFrame(true);
        showProjectHintToast('视角限制已应用到 ' + updated + ' 个场景', 'success', false);
        return true;
    }

    function commitViewBatchApplyFromModal() {
        if (hotspotSceneModalMode === 'view_initial') {
            return applyCurrentViewerViewToSelectedScenes();
        }
        if (hotspotSceneModalMode === 'view_limits') {
            return applyViewLimitsToSelectedScenes();
        }
        return false;
    }

    function previewViewSettingsInViewer() {
        syncViewSettingsToViewerFrame(true);
    }

    function applyViewLimitsToScene() {
        ensureViewState();
        var scene = getActiveSceneObject();
        if (!scene) {
            showProjectHintToast('请先选择一个场景', 'error', false);
            return;
        }
        scene.view = normalizeSceneViewConfig({
            initialYaw: scene.view ? scene.view.initialYaw : 0,
            initialPitch: scene.view ? scene.view.initialPitch : 0,
            initialFov: scene.view ? scene.view.initialFov : folderState.viewGlobal.defaultFov,
            yawMin: viewYawMinEl ? viewYawMinEl.value : -180,
            yawMax: viewYawMaxEl ? viewYawMaxEl.value : 180,
            pitchMin: viewPitchMinEl ? viewPitchMinEl.value : -180,
            pitchMax: viewPitchMaxEl ? viewPitchMaxEl.value : 180
        }, folderState.viewGlobal);
        saveFolderState();
        renderViewPanel();
        syncViewSettingsToViewerFrame(true);
        showProjectHintToast('视角限制已应用到当前场景', 'success', false);
    }

    function applyGlobalFovRange() {
        ensureViewState();
        folderState.viewGlobal = normalizeViewGlobalConfig({
            minFov: viewGlobalMinFovEl ? viewGlobalMinFovEl.value : 40,
            defaultFov: viewGlobalDefaultFovEl ? viewGlobalDefaultFovEl.value : 75,
            maxFov: viewGlobalMaxFovEl ? viewGlobalMaxFovEl.value : 95
        });
        (folderState.scenes || []).forEach(function(scene) {
            scene.view = normalizeSceneViewConfig(scene.view, folderState.viewGlobal);
            scene.view.initialFov = folderState.viewGlobal.defaultFov;
        });
        saveFolderState();
        renderViewPanel();
        syncViewSettingsToViewerFrame(true);
        showProjectHintToast('全局视角 FOV 范围已应用到项目', 'success', false);
    }

    function applyManualInitialViewInputs() {
        ensureViewState();
        var scene = getActiveSceneObject();
        if (!scene) return;
        var draftInitialView = getDraftInitialViewConfig();
        scene.view = normalizeSceneViewConfig({
            initialYaw: draftInitialView.initialYaw,
            initialPitch: draftInitialView.initialPitch,
            initialFov: draftInitialView.initialFov,
            yawMin: scene.view ? scene.view.yawMin : -180,
            yawMax: scene.view ? scene.view.yawMax : 180,
            pitchMin: scene.view ? scene.view.pitchMin : -180,
            pitchMax: scene.view ? scene.view.pitchMax : 180
        }, folderState.viewGlobal);
        saveFolderState();
        renderViewPanel();
        syncViewSettingsToViewerFrame(true);
    }

    if (viewApplyCurrentBtnEl) {
        viewApplyCurrentBtnEl.addEventListener('click', applyCurrentViewerViewToScene);
    }
    if (viewApplyCurrentMultiBtnEl) {
        viewApplyCurrentMultiBtnEl.addEventListener('click', function() {
            openViewBatchApplySceneModal('initial');
        });
    }
    if (viewApplyLimitsBtnEl) {
        viewApplyLimitsBtnEl.addEventListener('click', applyViewLimitsToScene);
    }
    if (viewApplyLimitsMultiBtnEl) {
        viewApplyLimitsMultiBtnEl.addEventListener('click', function() {
            openViewBatchApplySceneModal('limits');
        });
    }
    if (viewApplyGlobalFovBtnEl) {
        viewApplyGlobalFovBtnEl.addEventListener('click', applyGlobalFovRange);
    }
    if (viewYawMinEl) viewYawMinEl.addEventListener('input', function() { clampViewRangeControls('yawMin'); previewViewSettingsInViewer(); });
    if (viewYawMaxEl) viewYawMaxEl.addEventListener('input', function() { clampViewRangeControls('yawMax'); previewViewSettingsInViewer(); });
    if (viewPitchMinEl) viewPitchMinEl.addEventListener('input', function() { clampViewRangeControls('pitchMin'); previewViewSettingsInViewer(); });
    if (viewPitchMaxEl) viewPitchMaxEl.addEventListener('input', function() { clampViewRangeControls('pitchMax'); previewViewSettingsInViewer(); });
    if (viewGlobalMinFovEl) viewGlobalMinFovEl.addEventListener('input', function() { clampGlobalFovControls('fovMin'); previewViewSettingsInViewer(); });
    if (viewGlobalDefaultFovEl) viewGlobalDefaultFovEl.addEventListener('input', function() { clampGlobalFovControls('fovDefault'); previewViewSettingsInViewer(); });
    if (viewGlobalMaxFovEl) viewGlobalMaxFovEl.addEventListener('input', function() { clampGlobalFovControls('fovMax'); previewViewSettingsInViewer(); });
    if (viewYawMinTextEl) viewYawMinTextEl.addEventListener('input', function() { syncViewLimitsFromNumberInputs(); clampViewRangeControls('yawMin'); previewViewSettingsInViewer(); });
    if (viewYawMaxTextEl) viewYawMaxTextEl.addEventListener('input', function() { syncViewLimitsFromNumberInputs(); clampViewRangeControls('yawMax'); previewViewSettingsInViewer(); });
    if (viewPitchMinTextEl) viewPitchMinTextEl.addEventListener('input', function() { syncViewLimitsFromNumberInputs(); clampViewRangeControls('pitchMin'); previewViewSettingsInViewer(); });
    if (viewPitchMaxTextEl) viewPitchMaxTextEl.addEventListener('input', function() { syncViewLimitsFromNumberInputs(); clampViewRangeControls('pitchMax'); previewViewSettingsInViewer(); });
    if (viewGlobalMinFovTextEl) viewGlobalMinFovTextEl.addEventListener('input', function() { syncViewGlobalFovFromNumberInputs(); clampGlobalFovControls('fovMin'); previewViewSettingsInViewer(); });
    if (viewGlobalDefaultFovTextEl) viewGlobalDefaultFovTextEl.addEventListener('input', function() { syncViewGlobalFovFromNumberInputs(); clampGlobalFovControls('fovDefault'); previewViewSettingsInViewer(); });
    if (viewGlobalMaxFovTextEl) viewGlobalMaxFovTextEl.addEventListener('input', function() { syncViewGlobalFovFromNumberInputs(); clampGlobalFovControls('fovMax'); previewViewSettingsInViewer(); });
    if (viewInitialYawTextEl) viewInitialYawTextEl.addEventListener('input', previewViewSettingsInViewer);
    if (viewInitialPitchTextEl) viewInitialPitchTextEl.addEventListener('input', previewViewSettingsInViewer);
    if (viewInitialFovTextEl) viewInitialFovTextEl.addEventListener('input', previewViewSettingsInViewer);
    if (viewInitialYawTextEl) viewInitialYawTextEl.addEventListener('change', applyManualInitialViewInputs);
    if (viewInitialPitchTextEl) viewInitialPitchTextEl.addEventListener('change', applyManualInitialViewInputs);
    if (viewInitialFovTextEl) viewInitialFovTextEl.addEventListener('change', applyManualInitialViewInputs);
