    function setAccordionState(key, expanded) {
        var body = document.querySelector('[data-accordion-body="' + key + '"]');
        var icon = document.querySelector('[data-accordion-icon="' + key + '"]');
        var divider = document.querySelector('[data-accordion-divider="' + key + '"]');
        if (!body || !icon) return;
        body.classList.toggle('hidden', !expanded);
        if (divider) divider.classList.toggle('hidden', !expanded);
        icon.classList.toggle('rotate-180', expanded);
    }

    function openGlobalPanel(panelKey) {
        if (!globalHomeEl || !globalSubpanelsEl) return;
        globalHomeEl.classList.add('hidden');
        globalSubpanelsEl.classList.remove('hidden');
        globalSubpanelsEl.querySelectorAll('[data-global-panel]').forEach(function(panel) {
            panel.classList.toggle('hidden', panel.getAttribute('data-global-panel') !== panelKey);
        });
        if (panelKey === 'work-info') {
            createWorkInfoDraftFromCommitted();
            applyWorkInfoStateToControls(workInfoDraft);
            renderProjectCoverPreview(String(workInfoDraft && workInfoDraft.coverThumb || ''), false);
        } else if (panelKey === 'logo') {
            applyLogoStateToControls(folderState.logo);
        } else if (panelKey === 'language') {
            applyLanguageStateToControls(folderState.uiLanguage);
        }
    }

    function closeGlobalPanel() {
        if (!globalHomeEl || !globalSubpanelsEl) return;
        var activeWorkInfoPanel = globalSubpanelsEl.querySelector('[data-global-panel="work-info"]:not(.hidden)');
        var activeLogoPanel = globalSubpanelsEl.querySelector('[data-global-panel="logo"]:not(.hidden)');
        var activeLanguagePanel = globalSubpanelsEl.querySelector('[data-global-panel="language"]:not(.hidden)');
        globalSubpanelsEl.classList.add('hidden');
        globalHomeEl.classList.remove('hidden');
        globalSubpanelsEl.querySelectorAll('[data-global-panel]').forEach(function(panel) {
            panel.classList.add('hidden');
        });
        if (activeWorkInfoPanel) {
            workInfoDraft = null;
            applyWorkInfoStateToControls(getCommittedWorkInfoState());
            renderProjectCoverPreview();
        }
        if (activeLogoPanel) {
            applyLogoStateToControls(folderState.logo);
            syncLogoDraftToViewerFrame();
        }
        if (activeLanguagePanel) {
            applyLanguageStateToControls(folderState.uiLanguage);
        }
    }

    window.openPanoramaScenePicker = function() {
        ensureActiveFolder();
        openPanoramaAssetPicker({
            mode: 'scene',
            title: '选择全景图',
            wb: 'pano-image'
        });
    };

    window.openPanoramaCoverImagePicker = function() {
        editorImagePickerTarget = 'cover';
        openPanoramaAssetPicker({
            mode: 'cover-image',
            title: '选择图片',
            wb: 'image'
        });
    };

    window.openPanoramaLogoImagePicker = function() {
        editorImagePickerTarget = 'logo';
        openPanoramaAssetPicker({
            mode: 'logo-image',
            title: '选择图片',
            wb: 'image'
        });
    };

    window.openPanoramaHotspotImagePicker = function() {
        editorImagePickerTarget = 'hotspot-image';
        openPanoramaAssetPicker({
            mode: 'hotspot-image',
            title: '选择图片',
            wb: 'image'
        });
    };

    window.openPanoramaHotspotVideoPicker = function() {
        openPanoramaAssetPicker({
            mode: 'hotspot-video',
            title: '选择视频',
            wb: 'video'
        });
    };

    window.openPanoramaMusicAudioPicker = function() {
        openPanoramaAssetPicker({
            mode: 'panorama-music-audio',
            title: '选择音乐',
            wb: 'audio'
        });
    };

    window.openPanoramaHotspotArticlePicker = function() {
        openPanoramaAssetPicker({
            mode: 'hotspot-article',
            title: '选择文章',
            wb: 'article'
        });
    };

    window.togglePanoramaScenePickerMaximize = function(forceState) {
        var nextState = typeof forceState === 'boolean' ? forceState : !pickerMaximized;
        applyPickerWindowState(nextState);
        savePickerWindowState();
    };

    window.closePanoramaScenePicker = function() {
        if (!pickerOverlay || !pickerPanel || !pickerIframe) return;
        pickerOverlay.classList.add('opacity-0');
        pickerPanel.classList.remove('scale-100', 'opacity-100');
        pickerPanel.classList.add('scale-95', 'opacity-0');
        setTimeout(function() {
            pickerOverlay.classList.add('hidden');
            pickerIframe.src = 'about:blank';
        }, 200);
    };

    window.insertPanoramaSceneAsset = function(payload) {
        if (addSceneToCurrentFolder(payload)) {
            window.closePanoramaScenePicker();
        }
    };

    window.insertPanoramaSceneAssets = function(payloadList) {
        var list = Array.isArray(payloadList) ? payloadList : [];
        if (!list.length) return;
        var added = 0;
        var skipped = 0;
        list.forEach(function(payload) {
            if (addSceneToCurrentFolder(payload, { silent: true })) {
                added += 1;
            } else {
                skipped += 1;
            }
        });
        if (added > 0 && skipped > 0) {
            showProjectHintToast('已添加 ' + added + ' 项，' + skipped + ' 项已在当前分组中', 'info');
        } else if (added > 0) {
            showProjectHintToast('已添加 ' + added + ' 项到当前分组', 'success');
        } else {
            showProjectHintToast('所选全景图已在当前分组中', 'info', false);
        }
        if (added > 0) {
            window.closePanoramaScenePicker();
        }
    };

    window.ArticleEditor = window.ArticleEditor || {};
    function normalizeSiteAssetUrl(raw) {
        if (typeof window.normalizePanoramaSiteAssetUrl === 'function') {
            return window.normalizePanoramaSiteAssetUrl(raw);
        }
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
    }
    function normalizePickedAsset(src, displayName) {
        var cleanSrc = normalizeSiteAssetUrl(src);
        var cleanName = String(displayName || '').trim();
        return {
            src: cleanSrc,
            name: cleanName
        };
    }

    function ensurePickedAssetSrc(payload, errorMessage) {
        if (payload && payload.src) return true;
        showProjectSavedToast(errorMessage, 'error');
        return false;
    }

    function getPickedAssetDisplayName(payload) {
        if (!payload) return '';
        return payload.name || getMediaFileNameFromUrl(payload.src || '');
    }

    function applyHotspotLibraryAssetSelection(options) {
        var opts = options || {};
        var payload = normalizePickedAsset(opts.src, opts.displayName);
        if (!ensurePickedAssetSrc(payload, opts.errorMessage || '所选素材无效')) {
            return false;
        }
        if (opts.urlEl) opts.urlEl.value = payload.src;
        if (opts.nameEl) opts.nameEl.value = getPickedAssetDisplayName(payload);
        if (opts.sourceEl) opts.sourceEl.value = 'library';
        if (typeof opts.render === 'function') opts.render();
        if (typeof opts.syncFields === 'function') opts.syncFields();
        if (opts.triggerPreview !== false && typeof triggerLivePreview === 'function') {
            triggerLivePreview();
        }
        return true;
    }

    function applyMusicAudioSelection(src, displayName, thumb, coverSource) {
        var payload = normalizePickedAsset(src, displayName);
        if (!ensurePickedAssetSrc(payload, '所选音乐无效')) {
            return false;
        }
        if (!musicDraftTrack) {
            showProjectSavedToast('请先开启音乐编辑面板', 'error');
            return false;
        }
        musicDraftTrack.audioUrl = payload.src;
        musicDraftTrack.audioName = getPickedAssetDisplayName(payload);
        musicDraftTrack.thumb = String(thumb || '').trim();
        musicDraftTrack.coverSource = String(coverSource || '').trim() || payload.src;
        if (musicAudioUrlEl) musicAudioUrlEl.value = musicDraftTrack.audioUrl;
        if (musicAudioNameEl) musicAudioNameEl.value = musicDraftTrack.audioName;
        renderMusicAudioPreview(musicDraftTrack);
        return true;
    }

    function applyHotspotArticleSelection(articleId, articleTitle) {
        var cleanId = String(articleId || '').trim();
        if (!cleanId) {
            showProjectSavedToast('所选文章无效', 'error');
            return false;
        }
        var cleanTitle = String(articleTitle || '').trim();
        if (hotspotArticleIdEl) hotspotArticleIdEl.value = cleanId;
        if (hotspotArticleTitleEl) hotspotArticleTitleEl.value = cleanTitle || ('文章 #' + cleanId);
        renderHotspotArticlePreview();
        triggerLivePreview();
        return true;
    }

    window.ArticleEditor.insertImage = function(src, displayName) {
        var payload = normalizePickedAsset(src, displayName);
        if (editorImagePickerTarget === 'hotspot-image') {
            applyHotspotLibraryAssetSelection({
                src: payload.src,
                displayName: payload.name,
                errorMessage: '所选图片无效',
                urlEl: hotspotImageLibraryUrlEl,
                nameEl: hotspotImageLibraryNameEl,
                sourceEl: hotspotImageSourceEl,
                render: renderHotspotImageLibraryPreview,
                syncFields: syncHotspotImageSourceFields
            });
            editorImagePickerTarget = 'cover';
            return;
        }
        if (editorImagePickerTarget === 'logo') {
            setProjectLogoFromImageSrc(payload.src);
        } else {
            setProjectCoverFromImageSrc(payload.src);
        }
        editorImagePickerTarget = 'cover';
    };
    window.ArticleEditor.insertVideo = function(src, displayName) {
        applyHotspotLibraryAssetSelection({
            src: src,
            displayName: displayName,
            errorMessage: '所选视频无效',
            urlEl: hotspotVideoLibraryUrlEl,
            nameEl: hotspotVideoLibraryNameEl,
            sourceEl: hotspotVideoSourceEl,
            render: renderHotspotVideoLibraryPreview,
            syncFields: syncHotspotVideoSourceFields
        });
    };
    window.ArticleEditor.insertAudio = function(src, displayName, thumb, coverSource) {
        applyMusicAudioSelection(src, displayName, thumb, coverSource);
    };
    window.ArticleEditor.insertHotspotArticle = function(articleId, articleTitle) {
        applyHotspotArticleSelection(articleId, articleTitle);
    };
    if (typeof window.closeArticleAssetPicker !== 'function') {
        window.closeArticleAssetPicker = function() {
            window.closePanoramaScenePicker();
        };
    }

    document.querySelectorAll('[data-accordion-toggle]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var key = this.getAttribute('data-accordion-toggle');
            var body = document.querySelector('[data-accordion-body="' + key + '"]');
            if (!body) return;
            setAccordionState(key, body.classList.contains('hidden'));
        });
    });

    document.querySelectorAll('[data-global-open-panel]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            openGlobalPanel(this.getAttribute('data-global-open-panel'));
        });
    });
    document.querySelectorAll('[data-global-close], [data-global-cancel]').forEach(function(btn) {
        btn.addEventListener('click', closeGlobalPanel);
    });
    document.querySelectorAll('[data-global-save]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var key = String(this.getAttribute('data-global-save') || '');
            var canClosePanel = true;
            if (key === 'work-info') {
                canClosePanel = commitWorkInfoDraftChanges() !== false;
            } else if (key === 'logo') {
                canClosePanel = commitLogoDraftChanges() !== false;
            } else if (key === 'language') {
                canClosePanel = commitLanguageDraftChanges() !== false;
            }
            if (canClosePanel) {
                closeGlobalPanel();
            }
        });
    });
    if (logoTypeEl) {
        logoTypeEl.addEventListener('change', function() {
            syncLogoTypeSettings();
            updateLogoStateFromControls();
        });
    }
    if (logoClickActionEl) {
        logoClickActionEl.addEventListener('change', function() {
            syncLogoLinkSettings();
            updateLogoStateFromControls();
        });
    }
    if (logoLinkUrlEl) {
        logoLinkUrlEl.addEventListener('input', updateLogoStateFromControls);
    }
    if (logoLinkTargetEl) {
        logoLinkTargetEl.addEventListener('change', updateLogoStateFromControls);
    }
    if (uiLanguageEl) {
        uiLanguageEl.addEventListener('change', updateLanguageDraftFromControls);
    }
    if (logoImagePickerBtn) {
        logoImagePickerBtn.addEventListener('click', window.openPanoramaLogoImagePicker);
    }
    if (logoEditBtnEl) {
        logoEditBtnEl.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            window.openPanoramaLogoImagePicker();
        });
    }
    if (logoRemoveBtnEl) {
        logoRemoveBtnEl.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            clearProjectLogo();
        });
    }
    if (workCoverSetCurrentBtn) {
        workCoverSetCurrentBtn.addEventListener('click', setProjectCoverFromCurrentScene);
    }
    if (workCoverPickImageBtn) {
        workCoverPickImageBtn.addEventListener('click', window.openPanoramaCoverImagePicker);
    }
    if (sceneBatchDeleteBtn) {
        sceneBatchDeleteBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            window.panoramaEditorDeleteSelectedScenes();
        });
    }
    if (hotspotSearchEl) {
        hotspotSearchEl.addEventListener('input', renderHotspotList);
    }
    if (musicSearchEl) {
        musicSearchEl.addEventListener('input', scheduleRenderMusicList);
    }
    if (hotspotFilterBtnEl && hotspotFilterMenuEl) {
        hotspotFilterBtnEl.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var willOpen = hotspotFilterMenuEl.classList.contains('hidden');
            closeAllEditorMenus();
            renderHotspotFilterMenu(getActiveSceneObject());
            hotspotFilterMenuEl.classList.toggle('hidden', !willOpen);
        });
        hotspotFilterMenuEl.addEventListener('click', function(e) {
            e.stopPropagation();
            var optionBtn = e.target.closest('[data-hotspot-filter-value]');
            if (!optionBtn) return;
            var value = String(optionBtn.getAttribute('data-hotspot-filter-value') || 'all');
            hotspotFilterValue = value || 'all';
            renderHotspotList();
            hotspotFilterMenuEl.classList.add('hidden');
        });
    }
    if (hotspotContextMenuEl) {
        hotspotContextMenuEl.addEventListener('click', function(e) {
            e.stopPropagation();
            var btn = e.target.closest('[data-hotspot-menu-action]');
            if (!btn) return;
            var action = String(btn.getAttribute('data-hotspot-menu-action') || '');
            var targetId = String(hotspotContextMenuHotspotId || '').trim();
            closeHotspotContextMenu();
            if (!targetId) return;
            if (action === 'copy') {
                duplicateHotspot(targetId);
            } else if (action === 'edit') {
                openHotspotEditor(targetId);
                focusHotspotInViewer(targetId);
            } else if (action === 'delete') {
                deleteHotspot(targetId);
            }
        });
        var closeHotspotMenuOnPointerOutside = function(e) {
            if (!hotspotContextMenuEl || hotspotContextMenuEl.classList.contains('hidden')) return;
            if (isTargetInsideAnyEditorMenu(e.target)) return;
            closeHotspotContextMenu();
        };
        document.addEventListener('pointerdown', closeHotspotMenuOnPointerOutside, true);
        document.addEventListener('contextmenu', closeHotspotMenuOnPointerOutside, true);
        window.addEventListener('scroll', function() {
            closeHotspotContextMenu();
        }, true);
        window.addEventListener('resize', function() {
            closeHotspotContextMenu();
        });
        document.addEventListener('keydown', function(e) {
            if (e.key !== 'Escape') return;
            if (!hotspotContextMenuEl || hotspotContextMenuEl.classList.contains('hidden')) return;
            closeHotspotContextMenu();
        });
    }
    if (hotspotAddBtnEl) {
        hotspotAddBtnEl.addEventListener('click', openNewHotspotEditor);
    }
    if (hotspotClosePropsEl) {
        hotspotClosePropsEl.addEventListener('click', cancelHotspotEditing);
    }
    if (hotspotCancelBtnEl) {
        hotspotCancelBtnEl.addEventListener('click', cancelHotspotEditing);
    }
    if (hotspotTypeEl) {
        hotspotTypeEl.addEventListener('change', syncHotspotTypeFields);
    }
    if (hotspotIconPickerEl) {
        hotspotIconPickerEl.addEventListener('click', function() {
            openHotspotIconModal();
        });
    }
    if (hotspotIconEditBtnEl) {
        hotspotIconEditBtnEl.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            openHotspotIconModal();
        });
    }
    if (hotspotIconResetBtnEl) {
        hotspotIconResetBtnEl.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            clearHotspotIconSelection();
            triggerLivePreview();
        });
    }
    if (hotspotIconSearchEl) {
        hotspotIconSearchEl.addEventListener('input', renderHotspotIconGrid);
    }
    if (hotspotIconCategoryEl) {
        hotspotIconCategoryEl.addEventListener('change', function() {
            hotspotIconCategoryValue = String(this.value || 'all');
            renderHotspotIconGrid();
        });
    }
    if (hotspotIconModalCloseEl) {
        hotspotIconModalCloseEl.addEventListener('click', closeHotspotIconModal);
    }
    if (hotspotIconModalEl && hotspotIconModalPanelEl) {
        hotspotIconModalEl.addEventListener('click', function(e) {
            if (e.target === hotspotIconModalEl) closeHotspotIconModal();
        });
        hotspotIconModalPanelEl.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }
    if (hotspotScenePickerEl) {
        hotspotScenePickerEl.addEventListener('click', function() {
            hotspotSceneModalMode = 'hotspot';
            openHotspotTargetSceneModal();
        });
    }
    if (hotspotSceneModalCloseEl) {
        hotspotSceneModalCloseEl.addEventListener('click', closeHotspotTargetSceneModal);
    }
    if (hotspotSceneModalMaxEl) {
        hotspotSceneModalMaxEl.addEventListener('click', toggleHotspotTargetSceneModalMaximize);
    }
    if (hotspotSceneModalEl && hotspotSceneModalPanelEl) {
        hotspotSceneModalEl.addEventListener('click', function(e) {
            if (e.target === hotspotSceneModalEl) closeHotspotTargetSceneModal();
        });
        hotspotSceneModalPanelEl.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }
    if (hotspotSceneModalConfirmEl) {
        hotspotSceneModalConfirmEl.addEventListener('click', function() {
            if (hotspotSceneModalMode === 'music') {
                commitMusicFormToTrack({ render: true, sync: true });
            } else if (hotspotSceneModalMode === 'view_initial' || hotspotSceneModalMode === 'view_limits') {
                if (typeof commitViewBatchApplyFromModal === 'function') {
                    if (commitViewBatchApplyFromModal() === false) {
                        return;
                    }
                }
            }
            closeHotspotTargetSceneModal();
        });
    }
    if (musicAddBtnEl) {
        musicAddBtnEl.addEventListener('click', addMusicTrack);
    }
    if (musicSaveBtnEl) {
        musicSaveBtnEl.addEventListener('click', saveMusicDraft);
    }
    if (musicCancelBtnEl) {
        musicCancelBtnEl.addEventListener('click', function() {
            setMusicPropsVisible(false);
        });
    }
    if (musicClosePropsEl) {
        musicClosePropsEl.addEventListener('click', function() {
            setMusicPropsVisible(false);
        });
    }
    if (musicNameEl) {
        musicNameEl.addEventListener('input', function() {
            commitMusicFormToTrack({ render: false });
        });
    }
    if (musicGlobalAutoplayEl) {
        musicGlobalAutoplayEl.addEventListener('change', function() {
            setGlobalMusicAutoplay(!!musicGlobalAutoplayEl.checked);
            saveFolderState();
            syncMusicDraftToViewerFrame(true);
            showProjectHintToast('音乐全局自动播放已更新，保存项目后生效', 'success');
        });
    }
    if (musicLoopEl) {
        musicLoopEl.addEventListener('change', function() {
            commitMusicFormToTrack({ render: false });
            syncMusicDraftToViewerFrame(true);
        });
    }
    if (musicVolumeEl) {
        musicVolumeEl.addEventListener('input', function() {
            syncMusicVolumeText();
            commitMusicFormToTrack({ render: false });
            syncMusicDraftToViewerFrame(true);
        });
    }
    if (musicAudioPickerEl) {
        musicAudioPickerEl.addEventListener('click', function() {
            window.openPanoramaMusicAudioPicker();
        });
    }
    if (musicAudioEditBtnEl) {
        musicAudioEditBtnEl.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            window.openPanoramaMusicAudioPicker();
        });
    }
    if (musicAudioRemoveBtnEl) {
        musicAudioRemoveBtnEl.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if (!musicDraftTrack) return;
            musicDraftTrack.audioUrl = '';
            musicDraftTrack.audioName = '';
            musicDraftTrack.thumb = '';
            musicDraftTrack.coverSource = '';
            if (musicAudioUrlEl) musicAudioUrlEl.value = '';
            if (musicAudioNameEl) musicAudioNameEl.value = '';
            renderMusicAudioPreview(musicDraftTrack);
            syncMusicDraftToViewerFrame(true);
        });
    }
    if (musicScenePickerEl) {
        musicScenePickerEl.addEventListener('click', function() {
            if (!editingMusicTrackId) return;
            openMusicTrackSceneModal();
        });
    }
    if (subtitleSearchEl) {
        subtitleSearchEl.addEventListener('input', scheduleRenderSubtitleList);
    }
    if (subtitleAddBtnEl) {
        subtitleAddBtnEl.addEventListener('click', addSubtitleItem);
    }
    if (subtitleSaveBtnEl) {
        subtitleSaveBtnEl.addEventListener('click', saveSubtitleDraft);
    }
    if (subtitleCancelBtnEl) {
        subtitleCancelBtnEl.addEventListener('click', function() {
            setSubtitlePropsVisible(false);
        });
    }
    if (subtitleClosePropsEl) {
        subtitleClosePropsEl.addEventListener('click', function() {
            setSubtitlePropsVisible(false);
        });
    }
    if (subtitleDisplayModeEl) {
        subtitleDisplayModeEl.addEventListener('change', function() {
            syncSubtitleModeFields();
            saveSubtitlePlaybackStateFromControls();
            saveFolderState();
            renderSubtitleList();
            syncSubtitlesDraftToViewerFrame(true);
        });
    }
    if (subtitleClickActionEl) {
        subtitleClickActionEl.addEventListener('change', function() {
            syncSubtitleActionFields();
            commitSubtitleFormToItem();
            syncSubtitlesDraftToViewerFrame(true);
        });
    }
    
    var triggerLivePreview = function() {
        if (editingHotspotId) {
            syncHotspotsDraftToViewerFrame(null, true);
        }
        if (editingSubtitleId) {
            commitSubtitleFormToItem();
            syncSubtitlesDraftToViewerFrame(true);
        }
    };
    if (subtitleContentEl) subtitleContentEl.addEventListener('input', triggerLivePreview);
    if (subtitleFontFamilyEl) subtitleFontFamilyEl.addEventListener('change', triggerLivePreview);
    if (subtitleFontSizeEl) subtitleFontSizeEl.addEventListener('input', triggerLivePreview);
    if (subtitleTextColorEl) subtitleTextColorEl.addEventListener('input', function() {
        syncSubtitleColorText();
        triggerLivePreview();
    });
    if (subtitleBgColorEl) subtitleBgColorEl.addEventListener('input', function() {
        syncSubtitleColorText();
        triggerLivePreview();
    });
    if (subtitleLetterSpacingEl) subtitleLetterSpacingEl.addEventListener('input', function() {
        syncSubtitleLetterSpacingText();
        triggerLivePreview();
    });
    if (subtitleScrollSpeedEl) subtitleScrollSpeedEl.addEventListener('input', function() {
        syncSubtitleScrollSpeedText();
        saveSubtitlePlaybackStateFromControls();
        saveFolderState();
        renderSubtitleList();
        syncSubtitlesDraftToViewerFrame(true);
    });
    if (subtitleDurationEl) subtitleDurationEl.addEventListener('input', function() {
        syncSubtitleDurationText();
        saveSubtitlePlaybackStateFromControls();
        saveFolderState();
        renderSubtitleList();
        syncSubtitlesDraftToViewerFrame(true);
    });
    if (subtitleLinkUrlEl) subtitleLinkUrlEl.addEventListener('input', triggerLivePreview);
    if (subtitleLinkTargetEl) subtitleLinkTargetEl.addEventListener('change', triggerLivePreview);
    if (hotspotIconEl) hotspotIconEl.addEventListener('change', triggerLivePreview);
    if (hotspotNameEl) hotspotNameEl.addEventListener('input', triggerLivePreview);
    if (hotspotShowNameEl) hotspotShowNameEl.addEventListener('change', function() {
        previewHotspotShowNameInViewer();
    });
    if (hotspotTypeEl) hotspotTypeEl.addEventListener('change', triggerLivePreview);
    if (hotspotLinkUrlEl) hotspotLinkUrlEl.addEventListener('input', triggerLivePreview);
    if (hotspotLinkTargetEl) hotspotLinkTargetEl.addEventListener('change', triggerLivePreview);
    if (hotspotInfoTitleEl) hotspotInfoTitleEl.addEventListener('input', triggerLivePreview);
    if (hotspotInfoContentEl) hotspotInfoContentEl.addEventListener('input', triggerLivePreview);
    if (hotspotTargetSceneEl) hotspotTargetSceneEl.addEventListener('change', triggerLivePreview);
    if (hotspotImageSourceEl) hotspotImageSourceEl.addEventListener('change', function() {
        syncHotspotImageSourceFields();
        triggerLivePreview();
    });
    if (hotspotImageUrlEl) hotspotImageUrlEl.addEventListener('input', triggerLivePreview);
    if (hotspotVideoSourceEl) hotspotVideoSourceEl.addEventListener('change', function() {
        syncHotspotVideoSourceFields();
        triggerLivePreview();
    });
    if (hotspotVideoUrlEl) hotspotVideoUrlEl.addEventListener('input', triggerLivePreview);
    if (hotspotArticleTargetEl) hotspotArticleTargetEl.addEventListener('change', triggerLivePreview);
    if (hotspotArticlePickerEl) hotspotArticlePickerEl.addEventListener('click', function() {
        window.openPanoramaHotspotArticlePicker();
    });
    if (hotspotArticleEditBtnEl) hotspotArticleEditBtnEl.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        window.openPanoramaHotspotArticlePicker();
    });
    if (hotspotArticleRemoveBtnEl) hotspotArticleRemoveBtnEl.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        clearHotspotArticleSelection();
        triggerLivePreview();
    });
    if (hotspotImageLibraryPickerEl) hotspotImageLibraryPickerEl.addEventListener('click', function() {
        window.openPanoramaHotspotImagePicker();
    });
    if (hotspotImageLibraryEditBtnEl) hotspotImageLibraryEditBtnEl.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        window.openPanoramaHotspotImagePicker();
    });
    if (hotspotImageLibraryRemoveBtnEl) hotspotImageLibraryRemoveBtnEl.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        clearHotspotImageLibrarySelection();
        triggerLivePreview();
    });
    if (hotspotVideoLibraryPickerEl) hotspotVideoLibraryPickerEl.addEventListener('click', function() {
        window.openPanoramaHotspotVideoPicker();
    });
    if (hotspotVideoLibraryEditBtnEl) hotspotVideoLibraryEditBtnEl.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        window.openPanoramaHotspotVideoPicker();
    });
    if (hotspotVideoLibraryRemoveBtnEl) hotspotVideoLibraryRemoveBtnEl.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        clearHotspotVideoLibrarySelection();
        triggerLivePreview();
    });

    if (hotspotSaveBtnEl) {
        hotspotSaveBtnEl.addEventListener('click', saveHotspotFromForm);
    }
    if (viewerFrameEl) {
        viewerFrameEl.addEventListener('load', function() {
            syncLogoDraftToViewerFrame();
            syncUiLanguageDraftToViewerFrame();
            syncHotspotVisibilityToViewerFrame(true);
            syncHotspotsDraftToViewerFrame(null, true);
            syncMusicPlaybackToViewerFrame();
            syncSubtitleVisibilityToViewerFrame();
            syncViewSettingsToViewerFrame(true);
            syncMusicDraftToViewerFrame(true);
            syncSubtitlesDraftToViewerFrame(true);
        });
    }
    window.addEventListener('message', function(event) {
        var payload = event && event.data ? event.data : null;
        if (!payload) return;
        if (payload.type === 'panorama_hotspot_dragging' || payload.type === 'panorama_hotspot_drag_end') {
            handleViewerHotspotDrag(payload);
            return;
        }
        if (payload.type === 'panorama_hotspot_focus') {
            handleViewerHotspotFocus(payload);
            return;
        }
        if (payload.type === 'panorama_hotspot_contextmenu') {
            handleViewerHotspotContextMenu(payload);
            return;
        }
        if (payload.type === 'panorama_close_editor_menus') {
            closeAllEditorMenus();
            return;
        }
        if (payload.type === 'panorama_view_apply_current_request') {
            applyCurrentViewerViewToScene();
            return;
        }
        if (payload.type === 'panorama_view_set_cover_request') {
            setProjectCoverFromCurrentScene();
            return;
        }
        if (payload.type === 'panorama_view_apply_limits_request') {
            applyViewLimitsToScene();
            return;
        }
        if (payload.type === 'panorama_view_set_scene_cover_request') {
            if (typeof applySceneCoverFromViewerImage === 'function') {
                applySceneCoverFromViewerImage(payload.imageDataUrl || '');
            }
            return;
        }
        if (payload.type === 'panorama_view_set_scene_cover_failed') {
            showProjectSavedToast('生成场景封面失败，请稍后重试', 'error');
            return;
        }
        if (payload.type === 'panorama_view_apply_global_fov_request') {
            applyGlobalFovRange();
            return;
        }
    });
    setAccordionState('basic', true);
    setAccordionState('ui', true);
    setAccordionState('initial-view', true);
    setAccordionState('view-limits', true);
    setAccordionState('global-fov', true);
    syncLogoTypeSettings();
    syncLogoLinkSettings();
    renderLogoPreview();
    renderProjectCoverPreview();
    loadAllCategories();
    initEdgeScrollers();

    function activateEditorTab(key) {
        var panelTitleMap = {
            global: '全局信息',
            view: '视角信息',
            hotspot: '热点信息',
            music: '音乐信息',
            subtitle: '字幕信息'
        };
        var sideTitleEl = document.getElementById('panorama-editor-side-panel-title');
        if (sideTitleEl) {
            sideTitleEl.textContent = panelTitleMap[key] || '信息面板';
        }
        document.querySelectorAll('[data-editor-tab]').forEach(function(btn) {
            var active = btn.getAttribute('data-editor-tab') === key;
            btn.classList.toggle('bg-white', active);
            btn.classList.toggle('bg-gray-200', !active);
            btn.classList.toggle('border-transparent', active);
            btn.classList.toggle('border-gray-200/60', !active);
            btn.classList.toggle('text-gray-800', active);
            btn.classList.toggle('text-gray-800', !active);
            btn.classList.toggle('border-l-0', active);
            btn.classList.toggle('z-10', active);
        });
        document.querySelectorAll('[data-editor-panel]').forEach(function(panel) {
            panel.classList.toggle('hidden', panel.getAttribute('data-editor-panel') !== key);
        });
        if (key !== 'hotspot' && currentEditorTab === 'hotspot') {
            cancelHotspotEditing();
        }
        if (key !== 'music' && currentEditorTab === 'music') {
            setMusicPropsVisible(false);
        }
        if (key !== 'subtitle' && currentEditorTab === 'subtitle') {
            setSubtitlePropsVisible(false);
        }
        if (key !== 'global') {
            closeGlobalPanel();
        }
        currentEditorTab = key;
        syncHotspotVisibilityToViewerFrame(true);
        syncHotspotsDraftToViewerFrame(null, true);
        syncMusicPlaybackToViewerFrame();
        syncSubtitleVisibilityToViewerFrame();
        syncViewSettingsToViewerFrame(true);
        syncMusicDraftToViewerFrame(true);
        syncSubtitlesDraftToViewerFrame(true);
        renderSceneList();
        if (key === 'view') {
            ensureViewState();
            renderViewPanel();
        }
        if (key === 'hotspot') {
            renderHotspotList();
        }
        if (key === 'music') {
            ensureMusicTracksState();
            if (musicGlobalAutoplayEl) {
                musicGlobalAutoplayEl.checked = isGlobalMusicAutoplayEnabled();
            }
            renderMusicList();
            setMusicPropsVisible(false);
        }
        if (key === 'subtitle') {
            ensureSubtitleState();
            applySubtitlePlaybackStateToControls();
            renderSubtitleList();
            setSubtitlePropsVisible(false);
        }
    }

    document.querySelectorAll('[data-editor-tab]').forEach(function(tabBtn) {
        tabBtn.addEventListener('click', function() {
            activateEditorTab(this.getAttribute('data-editor-tab'));
        });
    });
    activateEditorTab('global');

    loadFolderState();
    ensureMusicTracksState();
    ensureSubtitleState();
    ensureViewState();
    applySubtitlePlaybackStateToControls();
    if (musicGlobalAutoplayEl) {
        musicGlobalAutoplayEl.checked = isGlobalMusicAutoplayEnabled();
    }
    applyLogoStateToControls();
    applyLanguageStateToControls();
    ensureActiveFolder();
    ensureInitialViewerScene();
    renderViewPanel();
    saveFolderState();
    renderFolderTabs();
    renderSceneList();
    renderMusicList();
    renderSubtitleList();
