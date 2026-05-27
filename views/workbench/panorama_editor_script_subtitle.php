    function ensureSubtitleState() {
        folderState.subtitles = normalizeSubtitles(folderState.subtitles);
        var firstSubtitle = Array.isArray(folderState.subtitles) && folderState.subtitles.length ? (folderState.subtitles[0] || {}) : {};
        folderState.subtitleDisplayMode = normalizeSubtitleDisplayMode(folderState.subtitleDisplayMode || firstSubtitle.displayMode || 'scroll');
        folderState.subtitleScrollSpeed = Math.max(50, Math.min(200, Math.round(Number(folderState.subtitleScrollSpeed != null ? folderState.subtitleScrollSpeed : firstSubtitle.scrollSpeed || 100) || 100)));
        folderState.subtitleDuration = Math.max(3, Math.min(30, Math.round(Number(folderState.subtitleDuration != null ? folderState.subtitleDuration : firstSubtitle.duration || 5) || 5)));
    }

    function applySubtitlePlaybackStateToControls() {
        ensureSubtitleState();
        if (subtitleDisplayModeEl) subtitleDisplayModeEl.value = String(folderState.subtitleDisplayMode || 'scroll');
        if (subtitleScrollSpeedEl) subtitleScrollSpeedEl.value = String(folderState.subtitleScrollSpeed || 100);
        if (subtitleDurationEl) subtitleDurationEl.value = String(folderState.subtitleDuration || 5);
        syncSubtitleScrollSpeedText();
        syncSubtitleDurationText();
        syncSubtitleModeFields();
    }

    function saveSubtitlePlaybackStateFromControls() {
        ensureSubtitleState();
        folderState.subtitleDisplayMode = subtitleDisplayModeEl ? normalizeSubtitleDisplayMode(subtitleDisplayModeEl.value) : 'scroll';
        folderState.subtitleScrollSpeed = subtitleScrollSpeedEl ? Math.max(50, Math.min(200, Math.round(Number(subtitleScrollSpeedEl.value || 100)))) : 100;
        folderState.subtitleDuration = subtitleDurationEl ? Math.max(3, Math.min(30, Math.round(Number(subtitleDurationEl.value || 5)))) : 5;
    }

    function getSubtitleById(subtitleId) {
        var id = String(subtitleId || '').trim();
        if (!id || !Array.isArray(folderState.subtitles)) return null;
        return folderState.subtitles.find(function(item) {
            return String(item && item.id || '') === id;
        }) || null;
    }

    function getSubtitleSummaryText(item) {
        var source = item || {};
        if (source.clickAction === 'link') {
            var url = String(source.linkUrl || '').trim();
            return url ? ('网页链接 · ' + url) : '网页链接';
        }
        return '';
    }

    function getSubtitleDisplayText(item) {
        var content = String(item && item.content || '').trim();
        return content || '未填写字幕内容';
    }

    function updateSubtitleCountText() {
        if (!subtitleCountEl) return;
        var count = Array.isArray(folderState.subtitles) ? folderState.subtitles.length : 0;
        subtitleCountEl.textContent = count + ' / 5';
    }

    function syncSubtitleColorText() {
        if (subtitleTextColorTextEl && subtitleTextColorEl) {
            subtitleTextColorTextEl.textContent = String(subtitleTextColorEl.value || '#FFFFFF').toUpperCase();
        }
        if (subtitleBgColorTextEl && subtitleBgColorEl) {
            subtitleBgColorTextEl.textContent = String(subtitleBgColorEl.value || '#000000').toUpperCase();
        }
    }

    function syncSubtitleLetterSpacingText() {
        if (!subtitleLetterSpacingTextEl || !subtitleLetterSpacingEl) return;
        var value = Math.max(0, Math.min(50, Number(subtitleLetterSpacingEl.value || 0)));
        subtitleLetterSpacingTextEl.textContent = Math.round(value) + 'px';
    }

    function syncSubtitleScrollSpeedText() {
        if (!subtitleScrollSpeedTextEl || !subtitleScrollSpeedEl) return;
        var value = Math.max(50, Math.min(200, Number(subtitleScrollSpeedEl.value || 100)));
        subtitleScrollSpeedTextEl.textContent = Math.round(value) + '%';
    }

    function syncSubtitleDurationText() {
        if (!subtitleDurationTextEl || !subtitleDurationEl) return;
        var value = Math.max(3, Math.min(30, Number(subtitleDurationEl.value || 5)));
        subtitleDurationTextEl.textContent = Math.round(value) + 's';
    }

    function syncSubtitleModeFields() {
        var mode = subtitleDisplayModeEl ? String(subtitleDisplayModeEl.value || 'scroll') : 'scroll';
        if (subtitleScrollSpeedWrapEl) {
            subtitleScrollSpeedWrapEl.classList.toggle('hidden', mode === 'static');
        }
        if (subtitleDurationWrapEl) {
            subtitleDurationWrapEl.classList.toggle('hidden', mode !== 'static');
        }
    }

    function syncSubtitleActionFields() {
        var action = subtitleClickActionEl ? String(subtitleClickActionEl.value || 'none') : 'none';
        if (subtitleLinkFieldsEl) {
            subtitleLinkFieldsEl.classList.toggle('hidden', action !== 'link');
        }
    }

    function setSubtitlePropsVisible(visible) {
        if (!subtitleSubpanelsEl) return;
        subtitleSubpanelsEl.classList.toggle('hidden', !visible);
        if (!visible) {
            subtitleDraftItem = null;
            editingSubtitleId = '';
            renderSubtitleList();
            applySubtitlePlaybackStateToControls();
            syncSubtitlesDraftToViewerFrame(true);
        }
    }

    function applySubtitleToForm(item) {
        if (!item) return;
        editingSubtitleId = String(item.id || '');
        subtitleDraftItem = JSON.parse(JSON.stringify(item));
        if (subtitleContentEl) subtitleContentEl.value = String(item.content || '');
        if (subtitleFontFamilyEl) subtitleFontFamilyEl.value = String(item.fontFamily || '');
        if (subtitleFontSizeEl) subtitleFontSizeEl.value = String(item.fontSize || 14);
        if (subtitleTextColorEl) subtitleTextColorEl.value = String(item.textColor || '#FFFFFF');
        if (subtitleBgColorEl) subtitleBgColorEl.value = String(item.backgroundColor || '#000000');
        if (subtitleLetterSpacingEl) subtitleLetterSpacingEl.value = String(item.letterSpacing || 0);
        if (subtitleClickActionEl) subtitleClickActionEl.value = String(item.clickAction || 'none');
        if (subtitleLinkUrlEl) subtitleLinkUrlEl.value = String(item.linkUrl || '');
        if (subtitleLinkTargetEl) subtitleLinkTargetEl.value = String(item.linkTarget || '_blank');
        syncSubtitleColorText();
        syncSubtitleLetterSpacingText();
        applySubtitlePlaybackStateToControls();
        syncSubtitleActionFields();
        setSubtitlePropsVisible(true);
        syncSubtitlesDraftToViewerFrame(true);
    }

    function commitSubtitleFormToItem() {
        if (!subtitleDraftItem) return false;
        subtitleDraftItem = normalizeSubtitleItem({
            id: subtitleDraftItem.id,
            content: subtitleContentEl ? subtitleContentEl.value : subtitleDraftItem.content,
            fontFamily: subtitleFontFamilyEl ? subtitleFontFamilyEl.value : subtitleDraftItem.fontFamily,
            fontSize: subtitleFontSizeEl ? subtitleFontSizeEl.value : subtitleDraftItem.fontSize,
            textColor: subtitleTextColorEl ? subtitleTextColorEl.value : subtitleDraftItem.textColor,
            backgroundColor: subtitleBgColorEl ? subtitleBgColorEl.value : subtitleDraftItem.backgroundColor,
            letterSpacing: subtitleLetterSpacingEl ? subtitleLetterSpacingEl.value : subtitleDraftItem.letterSpacing,
            displayMode: subtitleDisplayModeEl ? subtitleDisplayModeEl.value : subtitleDraftItem.displayMode,
            scrollSpeed: subtitleScrollSpeedEl ? subtitleScrollSpeedEl.value : subtitleDraftItem.scrollSpeed,
            duration: subtitleDurationEl ? subtitleDurationEl.value : subtitleDraftItem.duration,
            clickAction: subtitleClickActionEl ? subtitleClickActionEl.value : subtitleDraftItem.clickAction,
            linkUrl: subtitleLinkUrlEl ? subtitleLinkUrlEl.value : subtitleDraftItem.linkUrl,
            linkTarget: subtitleLinkTargetEl ? subtitleLinkTargetEl.value : subtitleDraftItem.linkTarget
        }, 0);
        return true;
    }

    function addSubtitleItem() {
        ensureSubtitleState();
        var count = (folderState.subtitles || []).length;
        if (count >= 5) {
            showProjectHintToast('字幕最多只能添加 5 条', 'error', false);
            return;
        }
        applySubtitleToForm(normalizeSubtitleItem({
            id: makeId('subtitle'),
            content: '字幕' + (count + 1),
            fontFamily: '',
            fontSize: 14,
            textColor: '#FFFFFF',
            backgroundColor: '#000000',
            letterSpacing: 0,
            displayMode: 'scroll',
            scrollSpeed: 100,
            duration: 5,
            clickAction: 'none',
            linkUrl: '',
            linkTarget: '_blank'
        }, count));
    }

    function saveSubtitleDraft() {
        if (!subtitleDraftItem) return;
        commitSubtitleFormToItem();
        if (!String(subtitleDraftItem.content || '').trim()) {
            showProjectHintToast('请先填写字幕内容', 'error', false);
            if (subtitleContentEl) subtitleContentEl.focus();
            return;
        }
        if (subtitleDraftItem.clickAction === 'link' && !String(subtitleDraftItem.linkUrl || '').trim()) {
            showProjectHintToast('请先填写字幕链接地址', 'error', false);
            if (subtitleLinkUrlEl) subtitleLinkUrlEl.focus();
            return;
        }
        var list = normalizeSubtitles(folderState.subtitles);
        var index = list.findIndex(function(item) {
            return String(item && item.id || '') === String(subtitleDraftItem.id || '');
        });
        var snapshot = JSON.parse(JSON.stringify(subtitleDraftItem));
        if (index >= 0) {
            list[index] = snapshot;
        } else {
            if (list.length >= 5) {
                showProjectHintToast('字幕最多只能添加 5 条', 'error', false);
                return;
            }
            list.push(snapshot);
        }
        folderState.subtitles = normalizeSubtitles(list);
        saveFolderState();
        renderSubtitleList();
        syncSubtitlesDraftToViewerFrame(true);
        setSubtitlePropsVisible(false);
        showProjectHintToast('字幕已保存', 'success', false);
    }

    function removeSubtitleItem(subtitleId) {
        var id = String(subtitleId || '').trim();
        if (!id) return;
        var item = getSubtitleById(id);
        if (!item) return;
        openConfirmDialog({
            title: '删除字幕',
            message: '确认删除这条字幕吗？',
            danger: true,
            onConfirm: function() {
                folderState.subtitles = normalizeSubtitles((folderState.subtitles || []).filter(function(entry) {
                    return String(entry && entry.id || '') !== id;
                }));
                if (editingSubtitleId === id) {
                    setSubtitlePropsVisible(false);
                } else {
                    renderSubtitleList();
                    syncSubtitlesDraftToViewerFrame(true);
                }
                saveFolderState();
                updateSubtitleCountText();
                showProjectHintToast('字幕已删除', 'success', false);
            }
        });
    }

    function openSubtitleEditor(subtitleId) {
        var item = getSubtitleById(subtitleId);
        if (!item) return;
        applySubtitleToForm(item);
    }

    function renderSubtitleList() {
        ensureSubtitleState();
        updateSubtitleCountText();
        if (!subtitleListEl) return;
        var items = Array.isArray(folderState.subtitles) ? folderState.subtitles : [];
        var keyword = String(subtitleSearchEl ? subtitleSearchEl.value : '').trim().toLowerCase();
        var filtered = items.filter(function(item) {
            if (!keyword) return true;
            return getSubtitleDisplayText(item).toLowerCase().indexOf(keyword) >= 0;
        });
        if (!filtered.length) {
            subtitleListEl.innerHTML = '';
            if (subtitleEmptyEl) {
                subtitleEmptyEl.textContent = keyword ? '没有匹配的字幕' : '尚未添加字幕';
                subtitleEmptyEl.classList.remove('hidden');
            }
            return;
        }
        if (subtitleEmptyEl) subtitleEmptyEl.classList.add('hidden');
        var html = '';
        filtered.forEach(function(item) {
            var subtitleId = String(item && item.id || '');
            var summaryText = getSubtitleSummaryText(item);
            html += '<div role="button" tabindex="0" class="' + buildEditorListCardClass(false) + '" data-subtitle-card="' + escHtml(subtitleId) + '">';
            html += '  <div class="flex ' + (summaryText ? 'items-start' : 'items-center') + ' gap-2">';
            html += '    <div class="flex-1 min-w-0 pointer-events-none">';
            html += '      <div class="text-sm font-semibold text-gray-800 truncate">' + escHtml(getSubtitleDisplayText(item)) + '</div>';
            if (summaryText) {
                html += '      <div class="text-xs text-gray-500 truncate mt-0.5">' + escHtml(summaryText) + '</div>';
            }
            html += '    </div>';
            html += '    <div class="ml-auto -mr-0.5 flex items-center gap-0.5">';
            html += '      <button type="button" class="w-6 h-6 rounded text-blue-500 hover:bg-blue-50 text-[11px]" data-subtitle-action="edit" data-subtitle-id="' + escHtml(subtitleId) + '"><i class="fa-solid fa-pen-to-square"></i></button>';
            html += '      <button type="button" class="w-6 h-6 rounded text-red-500 hover:bg-red-50 text-[11px]" data-subtitle-action="delete" data-subtitle-id="' + escHtml(subtitleId) + '"><i class="fa-solid fa-trash"></i></button>';
            html += '    </div>';
            html += '  </div>';
            html += '</div>';
        });
        subtitleListEl.innerHTML = html;
        subtitleListEl.querySelectorAll('[data-subtitle-card]').forEach(function(card) {
            card.addEventListener('click', function() {
                openSubtitleEditor(this.getAttribute('data-subtitle-card'));
            });
            card.addEventListener('keydown', function(event) {
                if (event.key !== 'Enter' && event.key !== ' ') return;
                event.preventDefault();
                openSubtitleEditor(this.getAttribute('data-subtitle-card'));
            });
        });
        subtitleListEl.querySelectorAll('[data-subtitle-action="edit"]').forEach(function(btn) {
            btn.addEventListener('click', function(event) {
                event.stopPropagation();
                openSubtitleEditor(this.getAttribute('data-subtitle-id'));
            });
        });
        subtitleListEl.querySelectorAll('[data-subtitle-action="delete"]').forEach(function(btn) {
            btn.addEventListener('click', function(event) {
                event.stopPropagation();
                removeSubtitleItem(this.getAttribute('data-subtitle-id'));
            });
        });
    }

    function scheduleRenderSubtitleList() {
        if (subtitleSearchDebounceTimer) {
            clearTimeout(subtitleSearchDebounceTimer);
        }
        subtitleSearchDebounceTimer = setTimeout(function() {
            renderSubtitleList();
        }, 150);
    }

    function syncSubtitlesDraftToViewerFrame(force) {
        if (typeof panoramaEditorPostToViewer !== 'function') return;
        ensureSubtitleState();
        var list = JSON.parse(JSON.stringify(folderState.subtitles || []));
        if (subtitleDraftItem) {
            var draftId = String(subtitleDraftItem.id || '');
            var index = list.findIndex(function(item) {
                return String(item && item.id || '') === draftId;
            });
            if (index >= 0) {
                list[index] = JSON.parse(JSON.stringify(subtitleDraftItem));
            } else if (list.length < 5) {
                list.push(JSON.parse(JSON.stringify(subtitleDraftItem)));
            }
        }
        var payloadSubtitles = normalizeSubtitles(list).map(function(item) {
            return {
                id: String(item.id || ''),
                content: String(item.content || ''),
                fontFamily: String(item.fontFamily || ''),
                fontSize: Number(item.fontSize || 14),
                textColor: String(item.textColor || '#FFFFFF'),
                backgroundColor: String(item.backgroundColor || '#000000'),
                letterSpacing: Number(item.letterSpacing || 0),
                displayMode: String(item.displayMode || 'scroll'),
                scrollSpeed: Number(item.scrollSpeed || 100),
                duration: Number(item.duration || 5),
                clickAction: String(item.clickAction || 'none'),
                linkUrl: String(item.linkUrl || ''),
                linkTarget: String(item.linkTarget || '_blank')
            };
        });
        var payload = {
            subtitles: payloadSubtitles,
            subtitleDisplayMode: String(folderState.subtitleDisplayMode || 'scroll'),
            subtitleScrollSpeed: Number(folderState.subtitleScrollSpeed || 100),
            subtitleDuration: Number(folderState.subtitleDuration || 5),
            previewSubtitleId: String(editingSubtitleId || '')
        };
        var signature = JSON.stringify(payload);
        if (!force && signature === lastSubtitleSyncSignature) return;
        lastSubtitleSyncSignature = signature;
        panoramaEditorPostToViewer({
            type: 'panorama_subtitles_update',
            subtitles: payloadSubtitles,
            subtitleDisplayMode: payload.subtitleDisplayMode,
            subtitleScrollSpeed: payload.subtitleScrollSpeed,
            subtitleDuration: payload.subtitleDuration,
            previewSubtitleId: payload.previewSubtitleId
        });
    }

    function syncSubtitleVisibilityToViewerFrame() {
        if (!viewerFrameEl || viewerFrameEl.classList.contains('hidden')) return;
        var win = null;
        try {
            win = viewerFrameEl.contentWindow;
        } catch (e) {
            win = null;
        }
        if (!win) return;
        var visible = currentEditorTab === 'subtitle';
        try {
            if (
                win !== window
                && win.panoramaViewerIsReady === true
                && typeof win.panoramaViewerSetEditorSubtitleVisibilityEnabled === 'function'
            ) {
                win.panoramaViewerSetEditorSubtitleVisibilityEnabled(visible);
                return;
            }
        } catch (e) {}
        if (typeof win.postMessage !== 'function') return;
        try {
            panoramaEditorPostToViewer({
                type: 'panorama_subtitle_visibility_update',
                visible: visible
            }, { popup: false });
        } catch (e) {}
    }
