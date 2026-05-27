    function hideTooltip() {
        if (!tooltipEl) return;
        tooltipEl.classList.add('hidden');
    }

    function showTooltipFor(target) {
        if (!tooltipEl || !target) return;
        var text = target.getAttribute('data-editor-tooltip');
        if (!text) return;
        tooltipEl.textContent = text;
        tooltipEl.classList.remove('hidden');
        var rect = target.getBoundingClientRect();
        var tipRect = tooltipEl.getBoundingClientRect();
        var left = rect.left + (rect.width / 2) - (tipRect.width / 2);
        var top = rect.top - tipRect.height - 6;
        var maxLeft = window.innerWidth - tipRect.width - 6;
        if (left < 6) left = 6;
        if (left > maxLeft) left = maxLeft;
        if (top < 6) top = rect.bottom + 6;
        tooltipEl.style.left = Math.round(left) + 'px';
        tooltipEl.style.top = Math.round(top) + 'px';
    }

    function showDragTip(text, clientX, clientY) {
        if (!dragTipEl || !text) return;
        dragTipEl.textContent = String(text);
        dragTipEl.classList.remove('hidden');
        var tipRect = dragTipEl.getBoundingClientRect();
        var left = (clientX || 0) + 14;
        var top = (clientY || 0) + 14;
        if (left + tipRect.width > window.innerWidth - 6) left = window.innerWidth - tipRect.width - 6;
        if (top + tipRect.height > window.innerHeight - 6) top = window.innerHeight - tipRect.height - 6;
        if (left < 6) left = 6;
        if (top < 6) top = 6;
        dragTipEl.style.left = Math.round(left) + 'px';
        dragTipEl.style.top = Math.round(top) + 'px';
    }

    function hideDragTip() {
        if (!dragTipEl) return;
        dragTipEl.classList.add('hidden');
    }

    function getEdgeScrollStep(targetId) {
        if (targetId === 'panorama-editor-scene-list') return 260;
        return 180;
    }

    function getScrollState(targetEl) {
        if (!targetEl) return null;
        if (!targetEl.__panoramaEditorScrollState) {
            targetEl.__panoramaEditorScrollState = {
                desiredScrollLeft: targetEl.scrollLeft,
                animating: false
            };
        }
        return targetEl.__panoramaEditorScrollState;
    }

    function clampDesiredScrollLeft(targetEl, value) {
        var maxScroll = Math.max(0, targetEl.scrollWidth - targetEl.clientWidth);
        var next = Number(value) || 0;
        if (next < 0) next = 0;
        if (next > maxScroll) next = maxScroll;
        return Math.round(next);
    }

    function syncDesiredScrollLeft(targetEl) {
        var state = getScrollState(targetEl);
        if (!state) return;
        state.desiredScrollLeft = clampDesiredScrollLeft(targetEl, targetEl.scrollLeft);
    }

    function animateToDesiredScrollLeft(targetEl) {
        var state = getScrollState(targetEl);
        if (!state || state.animating) return;
        state.animating = true;

        function step() {
            var current = targetEl.scrollLeft;
            var diff = state.desiredScrollLeft - current;
            if (Math.abs(diff) < 0.5) {
                targetEl.scrollLeft = state.desiredScrollLeft;
                state.animating = false;
                return;
            }
            targetEl.scrollLeft = current + (diff * 0.22);
            window.requestAnimationFrame(step);
        }

        window.requestAnimationFrame(step);
    }

    function smoothScrollBy(targetEl, delta) {
        var state = getScrollState(targetEl);
        if (!state) return;
        state.desiredScrollLeft = clampDesiredScrollLeft(targetEl, state.desiredScrollLeft + delta);
        animateToDesiredScrollLeft(targetEl);
    }

    function updateMiniScrollbar(targetEl, thumbEl) {
        if (!targetEl || !thumbEl || !thumbEl.parentElement) return;
        var trackEl = thumbEl.parentElement;
        var targetId = String(targetEl.id || '');
        var maxScroll = Math.max(0, targetEl.scrollWidth - targetEl.clientWidth);
        if (maxScroll <= 1 || targetEl.clientWidth <= 0) {
            thumbEl.style.width = '0px';
            thumbEl.style.transform = 'translateX(0px)';
            trackEl.classList.add('opacity-0');
            return;
        }
        var trackWidth = trackEl.clientWidth;
        if (trackWidth <= 0) return;
        var minThumbWidth = 12;
        var thumbWidth = Math.max(minThumbWidth, Math.round(trackWidth * (targetEl.clientWidth / targetEl.scrollWidth)));
        var maxLeft = Math.max(0, trackWidth - thumbWidth);
        var left = Math.round(maxLeft * (targetEl.scrollLeft / maxScroll));
        thumbEl.style.width = thumbWidth + 'px';
        thumbEl.style.transform = 'translateX(' + left + 'px)';
        var shouldOnlyShowOnHover = targetId === 'panorama-editor-root-tabs' || targetId === 'panorama-editor-child-tabs';
        if (!shouldOnlyShowOnHover) {
            trackEl.classList.remove('opacity-0');
            return;
        }
        var hoverHostEl = targetId === 'panorama-editor-root-tabs' ? rootRowInnerEl : childRowEl;
        var isHovering = !!(
            (hoverHostEl && hoverHostEl.matches(':hover'))
            || targetEl.matches(':hover')
            || trackEl.matches(':hover')
            || targetEl.__miniScrollbarDragging
        );
        trackEl.classList.toggle('opacity-0', !isHovering);
    }

    function initMiniScrollbarDrag(targetEl, thumbEl) {
        if (!targetEl || !thumbEl || !thumbEl.parentElement) return;
        var trackEl = thumbEl.parentElement;
        var dragging = false;
        var startX = 0;
        var startScrollLeft = 0;

        function maxScroll() {
            return Math.max(0, targetEl.scrollWidth - targetEl.clientWidth);
        }

        function onMouseMove(e) {
            if (!dragging) return;
            var trackWidth = trackEl.clientWidth;
            var thumbWidth = thumbEl.offsetWidth;
            var maxLeft = Math.max(1, trackWidth - thumbWidth);
            var deltaX = e.clientX - startX;
            var ratio = deltaX / maxLeft;
            targetEl.scrollLeft = startScrollLeft + (ratio * maxScroll());
            syncDesiredScrollLeft(targetEl);
        }

        function onMouseUp() {
            if (!dragging) return;
            dragging = false;
            targetEl.__miniScrollbarDragging = false;
            document.removeEventListener('mousemove', onMouseMove);
            document.removeEventListener('mouseup', onMouseUp);
            refreshEdgeScrollerStateByTarget(targetEl.id);
        }

        thumbEl.addEventListener('mousedown', function(e) {
            if (e.button !== 0) return;
            e.preventDefault();
            e.stopPropagation();
            dragging = true;
            targetEl.__miniScrollbarDragging = true;
            startX = e.clientX;
            startScrollLeft = targetEl.scrollLeft;
            document.addEventListener('mousemove', onMouseMove);
            document.addEventListener('mouseup', onMouseUp);
            refreshEdgeScrollerStateByTarget(targetEl.id);
        });

        trackEl.addEventListener('mousedown', function(e) {
            if (e.button !== 0 || e.target === thumbEl) return;
            e.preventDefault();
            var rect = trackEl.getBoundingClientRect();
            var clickX = e.clientX - rect.left;
            var trackWidth = trackEl.clientWidth;
            var thumbWidth = thumbEl.offsetWidth;
            var maxLeft = Math.max(1, trackWidth - thumbWidth);
            var nextLeft = Math.max(0, Math.min(maxLeft, clickX - (thumbWidth / 2)));
            targetEl.scrollLeft = (nextLeft / maxLeft) * maxScroll();
            syncDesiredScrollLeft(targetEl);
        });
    }

    function initMiddleButtonScroll(targetEl) {
        if (!targetEl) return;
        var panning = false;
        var startX = 0;
        var startScrollLeft = 0;
        var desiredScrollLeft = 0;
        var animating = false;

        function animateScroll() {
            if (!animating) return;
            var current = targetEl.scrollLeft;
            var diff = desiredScrollLeft - current;
            if (Math.abs(diff) < 0.5) {
                targetEl.scrollLeft = desiredScrollLeft;
                animating = false;
                return;
            }
            targetEl.scrollLeft = current + (diff * 0.22);
            window.requestAnimationFrame(animateScroll);
        }

        function onMouseMove(e) {
            if (!panning) return;
            var deltaX = e.clientX - startX;
            desiredScrollLeft = clampDesiredScrollLeft(targetEl, startScrollLeft + deltaX);
            if (!animating) {
                animating = true;
                window.requestAnimationFrame(animateScroll);
            }
        }

        function stopPanning() {
            if (!panning) return;
            panning = false;
            document.removeEventListener('mousemove', onMouseMove);
            document.removeEventListener('mouseup', stopPanning);
            desiredScrollLeft = clampDesiredScrollLeft(targetEl, desiredScrollLeft);
            if (!animating) {
                animating = true;
                window.requestAnimationFrame(animateScroll);
            }
        }

        targetEl.addEventListener('mousedown', function(e) {
            if (e.button !== 1) return;
            if (targetEl.scrollWidth <= targetEl.clientWidth) return;
            e.preventDefault();
            syncDesiredScrollLeft(targetEl);
            panning = true;
            startX = e.clientX;
            startScrollLeft = clampDesiredScrollLeft(targetEl, targetEl.scrollLeft);
            desiredScrollLeft = startScrollLeft;
            document.addEventListener('mousemove', onMouseMove);
            document.addEventListener('mouseup', stopPanning);
        });

        targetEl.addEventListener('auxclick', function(e) {
            if (e.button === 1) e.preventDefault();
        });
    }

    function initWheelHorizontalScroll(targetEl) {
        if (!targetEl) return;
        targetEl.addEventListener('wheel', function(e) {
            var maxScroll = Math.max(0, targetEl.scrollWidth - targetEl.clientWidth);
            if (maxScroll <= 0) return;
            var delta = Math.abs(e.deltaY) >= Math.abs(e.deltaX) ? e.deltaY : e.deltaX;
            if (!delta) return;
            smoothScrollBy(targetEl, delta);
            e.preventDefault();
        }, { passive: false });
    }

    function setEdgeBtnDisabled(btn, disabled) {
        if (!btn) return;
        btn.disabled = !!disabled;
        btn.classList.toggle('opacity-40', !!disabled);
        btn.classList.toggle('pointer-events-none', !!disabled);
    }

    var edgeButtonDragLockCount = 0;
    function setEdgeButtonsDragPassthrough(active) {
        edgeButtonDragLockCount += active ? 1 : -1;
        if (edgeButtonDragLockCount < 0) edgeButtonDragLockCount = 0;
        var passthrough = edgeButtonDragLockCount > 0;
        document.querySelectorAll('[data-scroll-target][data-scroll-dir]').forEach(function(btn) {
            btn.style.pointerEvents = passthrough ? 'none' : '';
        });
    }

    function refreshEdgeScrollerStateByTarget(targetId) {
        var target = document.getElementById(String(targetId || ''));
        if (!target) return;
        var maxScroll = Math.max(0, target.scrollWidth - target.clientWidth);
        var leftButtons = document.querySelectorAll('[data-scroll-target="' + targetId + '"][data-scroll-dir="-1"]');
        var rightButtons = document.querySelectorAll('[data-scroll-target="' + targetId + '"][data-scroll-dir="1"]');
        var noScroll = maxScroll <= 2;
        leftButtons.forEach(function(btn) { btn.style.display = noScroll ? 'none' : ''; });
        rightButtons.forEach(function(btn) { btn.style.display = noScroll ? 'none' : ''; });

        if (targetId === 'panorama-editor-root-tabs' && rootRowInnerEl) {
            rootRowInnerEl.style.paddingLeft = noScroll ? '0.5rem' : '';
            rootRowInnerEl.style.paddingRight = noScroll ? '0.5rem' : '';
        }
        if (targetId === 'panorama-editor-child-tabs' || targetId === 'panorama-editor-scene-list') {
            target.style.left = noScroll ? '0' : '';
            target.style.right = noScroll ? '0' : '';
        }

        if (noScroll && target.scrollLeft !== 0) {
            target.scrollLeft = 0;
            syncDesiredScrollLeft(target);
        }
        var nearStart = target.scrollLeft <= 1;
        var nearEnd = target.scrollLeft >= (maxScroll - 1);
        if (!noScroll) {
            leftButtons.forEach(function(btn) { setEdgeBtnDisabled(btn, nearStart); });
            rightButtons.forEach(function(btn) { setEdgeBtnDisabled(btn, nearEnd); });
        }
        if (targetId === 'panorama-editor-root-tabs') {
            updateMiniScrollbar(target, rootScrollThumbEl);
        } else if (targetId === 'panorama-editor-child-tabs') {
            updateMiniScrollbar(target, childScrollThumbEl);
        } else if (targetId === 'panorama-editor-scene-list') {
            updateMiniScrollbar(target, sceneScrollThumbEl);
        }
    }

    function refreshAllEdgeScrollerStates() {
        refreshEdgeScrollerStateByTarget('panorama-editor-root-tabs');
        refreshEdgeScrollerStateByTarget('panorama-editor-child-tabs');
        refreshEdgeScrollerStateByTarget('panorama-editor-scene-list');
    }

    function refreshFolderEdgeScrollerStatesDeferred() {
        // Child row may just be toggled from hidden -> visible; wait for layout to settle.
        window.requestAnimationFrame(function() {
            refreshEdgeScrollerStateByTarget('panorama-editor-root-tabs');
            refreshEdgeScrollerStateByTarget('panorama-editor-child-tabs');
            window.requestAnimationFrame(function() {
                refreshEdgeScrollerStateByTarget('panorama-editor-root-tabs');
                refreshEdgeScrollerStateByTarget('panorama-editor-child-tabs');
            });
        });
    }

    function initEdgeScrollers() {
        document.querySelectorAll('[data-scroll-target][data-scroll-dir]').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                var targetId = this.getAttribute('data-scroll-target');
                var dir = parseInt(this.getAttribute('data-scroll-dir') || '0', 10);
                var target = document.getElementById(String(targetId || ''));
                if (!target || !dir) return;
                smoothScrollBy(target, dir * getEdgeScrollStep(targetId));
            });
        });
        ['panorama-editor-root-tabs', 'panorama-editor-child-tabs', 'panorama-editor-scene-list'].forEach(function(targetId) {
            var target = document.getElementById(targetId);
            if (!target) return;
            target.addEventListener('scroll', function() {
                refreshEdgeScrollerStateByTarget(targetId);
            }, { passive: true });
        });
        [rootRowInnerEl, childRowEl].forEach(function(hostEl) {
            if (!hostEl) return;
            hostEl.addEventListener('mouseenter', refreshFolderEdgeScrollerStatesDeferred);
            hostEl.addEventListener('mouseleave', refreshFolderEdgeScrollerStatesDeferred);
        });
        initMiniScrollbarDrag(rootTabsEl, rootScrollThumbEl);
        initMiniScrollbarDrag(childTabsEl, childScrollThumbEl);
        initMiniScrollbarDrag(listEl, sceneScrollThumbEl);
        initMiddleButtonScroll(rootTabsEl);
        initMiddleButtonScroll(childTabsEl);
        initMiddleButtonScroll(listEl);
        initWheelHorizontalScroll(rootTabsEl);
        initWheelHorizontalScroll(childTabsEl);
        initWheelHorizontalScroll(listEl);
        window.addEventListener('resize', refreshAllEdgeScrollerStates);
        refreshAllEdgeScrollerStates();
    }

    function closeDialog() {
        if (!dialogOverlay || !dialogPanel) return;
        dialogOverlay.classList.add('opacity-0');
        dialogPanel.classList.add('opacity-0', 'scale-95');
        setTimeout(function() {
            dialogOverlay.classList.add('hidden');
            dialogOverlay.classList.remove('flex');
            dialogBody.innerHTML = '';
            dialogActions.innerHTML = '';
            dialogOverlay.removeAttribute('data-close-on-backdrop');
        }, 280);
    }

    function openDialog(config) {
        if (!dialogOverlay || !dialogPanel || !dialogTitle || !dialogBody || !dialogActions) return;
        dialogTitle.textContent = config.title || '提示';
        dialogBody.innerHTML = config.bodyHtml || '';
        dialogActions.innerHTML = '';
        (config.actions || []).forEach(function(action) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = action.className || 'h-8 px-3 rounded-md text-sm border border-gray-300 text-gray-700 hover:bg-gray-50';
            btn.textContent = action.label || '确定';
            btn.addEventListener('click', function() {
                if (action.onClick) action.onClick();
            });
            dialogActions.appendChild(btn);
        });
        dialogOverlay.setAttribute('data-close-on-backdrop', config.closeOnBackdrop === false ? '0' : '1');
        dialogOverlay.classList.remove('hidden');
        dialogOverlay.classList.add('flex');
        void dialogOverlay.offsetWidth;
        dialogOverlay.classList.remove('opacity-0');
        dialogPanel.classList.remove('opacity-0', 'scale-95');
    }

    function openInputDialog(options) {
        var inputId = 'editor-dialog-input-' + Date.now();
        openDialog({
            title: options.title,
            bodyHtml: '<div class="space-y-2"><label for="' + inputId + '" class="block text-xs text-gray-500">' + escHtml(options.label || '名称') + '</label><input id="' + inputId + '" type="text" maxlength="64" class="w-full h-9 px-3 rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary" value="' + escHtml(options.defaultValue || '') + '" placeholder="' + escHtml(options.placeholder || '') + '"></div>',
            actions: [
                { label: '取消', className: 'h-8 px-3 rounded-md text-sm border border-gray-300 text-gray-700 hover:bg-gray-50', onClick: closeDialog },
                {
                    label: options.confirmText || '确定',
                    className: 'h-8 px-3 rounded-md text-sm bg-primary text-white hover:bg-primary/90',
                    onClick: function() {
                        var input = document.getElementById(inputId);
                        var value = String((input && input.value) || '').trim();
                        if (!value) {
                            showProjectSavedToast(options.emptyMessage || '请输入名称', 'error');
                            if (input) input.focus();
                            return;
                        }
                        closeDialog();
                        options.onSubmit(value);
                    }
                }
            ]
        });
        setTimeout(function() {
            var input = document.getElementById(inputId);
            if (input) {
                input.focus();
                input.select();
            }
        }, 0);
    }

    function openConfirmDialog(options) {
        var bodyContent;
        if (options.messageHtml) {
            bodyContent = options.messageHtml;
        } else {
            bodyContent = '<div class="text-sm text-gray-600">' + escHtml(options.message || '确定继续吗？') + '</div>';
        }
        openDialog({
            title: options.title || '确认操作',
            bodyHtml: bodyContent,
            actions: [
                { label: '取消', className: 'h-8 px-3 rounded-md text-sm border border-gray-300 text-gray-700 hover:bg-gray-50', onClick: closeDialog },
                {
                    label: options.confirmText || '确定',
                    className: 'h-8 px-3 rounded-md text-sm ' + (options.danger ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-primary text-white hover:bg-primary/90'),
                    onClick: function() {
                        closeDialog();
                        if (options.onConfirm) options.onConfirm();
                    }
                }
            ]
        });
    }

    function getDefaultFolderState() {
        return {
            folders: [{ id: rootDefaultId, name: '默认分组', parentId: null }],
            activeRootId: rootDefaultId,
            activeFolderId: '',
            activeSceneId: '',
            scenes: [],
            musicTracks: [],
            musicAutoplay: true,
            viewGlobal: normalizeViewGlobalConfig(null),
            subtitles: [],
            subtitleDisplayMode: 'scroll',
            subtitleScrollSpeed: 100,
            subtitleDuration: 5,
            logo: normalizeLogoConfig(null),
            uiLanguage: 'zh-CN'
        };
    }

    function makeId(prefix) {
        return prefix + '_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
    }

    function getCleanedFolderStateForStorage() {
        var cleanState = JSON.parse(JSON.stringify(folderState));
        if (Array.isArray(cleanState.musicTracks)) {
            cleanState.musicTracks.forEach(function(track) {
                if (String(track.thumb || '').indexOf('blob:') === 0) {
                    track.thumb = '';
                }
            });
        }
        return cleanState;
    }

    function saveFolderState() {
        try {
            window.localStorage.setItem(storageKey, JSON.stringify(getCleanedFolderStateForStorage()));
        } catch (e) {}
    }

    function loadFolderState() {
        try {
            var fromServer = parseAndNormalizeFolderState(initialFolderState);
            if (fromServer) {
                folderState = fromServer;
                return;
            }
            var raw = window.localStorage.getItem(storageKey);
            if (!raw) return;
            var parsed = JSON.parse(raw);
            var fromLocal = parseAndNormalizeFolderState(parsed);
            if (fromLocal) {
                folderState = fromLocal;
            }
        } catch (e) {
            folderState = getDefaultFolderState();
        }
    }

    function findFolder(id) {
        return folderState.folders.find(function(item) { return item.id === id; }) || null;
    }

    function getRootFolders() {
        return folderState.folders.filter(function(item) { return item.parentId == null; });
    }

    function getChildren(rootId) {
        return folderState.folders.filter(function(item) { return item.parentId === rootId; });
    }

    function orderByIds(items, orderedIds) {
        var desired = Array.isArray(orderedIds) ? orderedIds.map(function(id) { return String(id); }) : [];
        var map = {};
        (items || []).forEach(function(item) { map[String(item.id)] = item; });
        var used = {};
        var result = [];
        desired.forEach(function(id) {
            if (map[id] && !used[id]) {
                result.push(map[id]);
                used[id] = true;
            }
        });
        (items || []).forEach(function(item) {
            var id = String(item.id);
            if (!used[id]) result.push(item);
        });
        return result;
    }

    function reorderFolders(rootOrderIds, childOrderMap) {
        var roots = getRootFolders();
        var orderedRoots = orderByIds(roots, rootOrderIds || []);
        var rebuilt = [];
        orderedRoots.forEach(function(root) {
            rebuilt.push(root);
            var childIds = childOrderMap && childOrderMap[root.id] ? childOrderMap[root.id] : [];
            var children = getChildren(root.id);
            orderByIds(children, childIds).forEach(function(child) {
                rebuilt.push(child);
            });
        });
        var included = {};
        rebuilt.forEach(function(item) { included[item.id] = true; });
        (folderState.folders || []).forEach(function(item) {
            if (!included[item.id]) rebuilt.push(item);
        });
        folderState.folders = rebuilt;
    }

    function moveChildFolderToRoot(childId, targetRootId) {
        var child = findFolder(String(childId || ''));
        var targetRoot = findFolder(String(targetRootId || ''));
        if (!child || child.parentId == null || !targetRoot || targetRoot.parentId != null) return false;
        if (String(child.parentId) === String(targetRootId)) return false;
        var list = Array.isArray(folderState.folders) ? folderState.folders : [];
        var fromIndex = list.findIndex(function(item) { return String(item.id) === String(child.id); });
        if (fromIndex < 0) return false;
        var moved = list.splice(fromIndex, 1)[0];
        moved.parentId = String(targetRootId);
        var insertIndex = -1;
        list.forEach(function(item, idx) {
            if (String(item.id) === String(targetRootId) || String(item.parentId || '') === String(targetRootId)) {
                insertIndex = idx;
            }
        });
        list.splice(insertIndex + 1, 0, moved);
        folderState.folders = list;
        folderState.activeRootId = String(targetRootId);
        folderState.activeFolderId = String(child.id);
        return true;
    }

    function ensureActiveFolder() {
        if (!Array.isArray(folderState.folders)) {
            folderState = getDefaultFolderState();
        }
        var roots = getRootFolders();
        if (!roots.length) {
            folderState = getDefaultFolderState();
            roots = getRootFolders();
        }
        if (!findFolder(folderState.activeRootId) || findFolder(folderState.activeRootId).parentId != null) {
            folderState.activeRootId = roots[0].id;
        }
        var children = getChildren(folderState.activeRootId);
        // Keep root as active target when activeFolderId is empty.
        // Only reset when a non-empty child id becomes invalid.
        if (folderState.activeFolderId && !children.some(function(item) { return item.id === folderState.activeFolderId; })) {
            folderState.activeFolderId = '';
        }

        var validIds = {};
        folderState.folders.forEach(function(item) { validIds[item.id] = true; });
        folderState.scenes = (folderState.scenes || []).map(function(scene) {
            if (!scene) return scene;
            if (!validIds[String(scene.folderId || '')]) {
                scene.folderId = folderState.activeFolderId;
            }
            return scene;
        });
        if (!folderState.activeSceneId) return;
        var hasActiveScene = (folderState.scenes || []).some(function(scene) {
            return String(scene && scene.id || '') === String(folderState.activeSceneId || '');
        });
        if (!hasActiveScene) {
            folderState.activeSceneId = '';
        }
    }

    function buildFolderChip(item, active, level) {
        var isRootLevel = String(level) === '1';
        var shellClass = '';
        var selectClass = '';
        var moreClass = '';
        if (isRootLevel) {
            if (active) {
                shellClass = 'relative inline-flex items-center h-8 rounded-t-md border border-gray-200 border-b-0 bg-white text-indigo-700 text-xs z-10 select-none font-semibold shrink-0';
                selectClass = 'h-full px-3 rounded-tl-md bg-white whitespace-nowrap';
                moreClass = 'h-full w-5 rounded-tr-md border-l border-gray-200 bg-white text-indigo-600 inline-flex items-center justify-center shrink-0';
            } else {
                shellClass = 'relative inline-flex items-center h-7 rounded-t-md border border-gray-200 bg-gray-50 text-gray-600 text-xs select-none overflow-hidden font-medium shrink-0';
                selectClass = 'h-full px-3 rounded-tl-md hover:bg-gray-100 transition-colors whitespace-nowrap';
                moreClass = 'h-full w-5 rounded-tr-md border-l border-gray-200 hover:bg-gray-100 transition-colors inline-flex items-center justify-center shrink-0';
            }
        } else {
            if (active) {
                shellClass = 'relative inline-flex items-center h-7 rounded-t-md border border-gray-200 border-b-0 bg-white text-indigo-700 text-xs z-10 select-none font-semibold shrink-0';
                selectClass = 'h-full px-2.5 rounded-tl-md bg-white whitespace-nowrap';
                moreClass = 'h-full w-4 rounded-tr-md border-l border-gray-200 bg-white text-indigo-600 inline-flex items-center justify-center shrink-0';
            } else {
                shellClass = 'relative inline-flex items-center h-6 rounded-t-md border border-gray-200 bg-gray-50 text-gray-600 text-xs select-none overflow-hidden shrink-0';
                selectClass = 'h-full px-2.5 rounded-tl-md hover:bg-gray-100 transition-colors whitespace-nowrap';
                moreClass = 'h-full w-4 rounded-tr-md border-l border-gray-200 hover:bg-gray-100 transition-colors inline-flex items-center justify-center shrink-0';
            }
        }
        selectClass += ' cursor-pointer';
        moreClass += ' cursor-pointer text-[10px]';
        return ''
            + '<div class="' + shellClass + '" draggable="true" data-folder-chip="' + escHtml(item.id) + '" data-folder-chip-level="' + level + '">'
            + '<button type="button" class="' + selectClass + '" data-folder-select="' + escHtml(item.id) + '" data-folder-level="' + level + '">' + escHtml(item.name) + '</button>'
            + '<button type="button" data-editor-tooltip="更多操作" class="' + moreClass + '" data-folder-more="' + escHtml(item.id) + '" data-folder-level="' + level + '"><i class="fa-solid fa-ellipsis-vertical"></i></button>'
            + '</div>';
    }

    function getChipOrderIds(wrapEl) {
        if (!wrapEl) return [];
        return Array.prototype.map.call(wrapEl.querySelectorAll('[data-folder-chip]'), function(el) {
            return String(el.getAttribute('data-folder-chip') || '');
        }).filter(Boolean);
    }

    function persistFolderOrderFromDom(level) {
        if (String(level) === '1') {
            reorderFolders(getChipOrderIds(rootTabsEl), null);
        } else {
            var childMap = {};
            childMap[String(folderState.activeRootId || '')] = getChipOrderIds(childTabsEl);
            reorderFolders(null, childMap);
        }
        saveFolderState();
    }

    function reorderScenesInFolder(folderId, orderedSceneIds) {
        var targetId = String(folderId || '');
        if (!targetId) return false;
        var sourceList = Array.isArray(folderState.scenes) ? folderState.scenes : [];
        var currentScenes = sourceList.filter(function(scene) {
            return String(scene && scene.folderId || '') === targetId;
        });
        if (!currentScenes.length) return false;
        var order = Array.isArray(orderedSceneIds) ? orderedSceneIds.map(function(id) { return String(id); }) : [];
        var map = {};
        currentScenes.forEach(function(scene) {
            map[String(scene.id || '')] = scene;
        });
        var used = {};
        var reordered = [];
        order.forEach(function(id) {
            if (map[id] && !used[id]) {
                reordered.push(map[id]);
                used[id] = true;
            }
        });
        currentScenes.forEach(function(scene) {
            var id = String(scene.id || '');
            if (!used[id]) reordered.push(scene);
        });

        var rebuilt = [];
        var inserted = false;
        sourceList.forEach(function(scene) {
            if (String(scene && scene.folderId || '') === targetId) {
                if (!inserted) {
                    rebuilt = rebuilt.concat(reordered);
                    inserted = true;
                }
            } else {
                rebuilt.push(scene);
            }
        });
        if (!inserted) {
            rebuilt = rebuilt.concat(reordered);
        }
        folderState.scenes = rebuilt;
        return true;
    }

    function clearSceneDropTargetStyles() {
        [rootTabsEl, childTabsEl].forEach(function(wrapEl) {
            if (!wrapEl) return;
            wrapEl.querySelectorAll('[data-folder-chip]').forEach(function(chipEl) {
                chipEl.classList.remove('ring-1', 'ring-indigo-300');
            });
        });
    }

    function resetSceneDragSession() {
        sceneDragSession.active = false;
        sceneDragSession.sceneId = '';
        sceneDragSession.sceneIds = [];
        sceneDragSession.sourceFolderId = '';
        sceneDragSession.movedByFolderDrop = false;
        setEdgeButtonsDragPassthrough(false);
        clearSceneDropTargetStyles();
        hideDragTip();
    }

    function getFolderLabelText(chipEl) {
        if (!chipEl) return '';
        var btn = chipEl.querySelector('[data-folder-select]');
        return String(btn ? btn.textContent : chipEl.textContent || '').trim();
    }

    function getSceneDisplayName(sceneId, folderId) {
        var targetSceneId = String(sceneId || '');
        var targetFolderId = String(folderId || '');
        var scene = (folderState.scenes || []).find(function(item) {
            return String(item && item.id || '') === targetSceneId && String(item && item.folderId || '') === targetFolderId;
        });
        var fallback = targetSceneId ? ('全景图 #' + targetSceneId) : '全景图';
        return String(scene && scene.name || fallback).replace(/\.[^./\\]+$/, '');
    }

    function resolveSceneDropFolderId(folderChipId, folderLevel) {
        var chipId = String(folderChipId || '');
        var level = String(folderLevel || '');
        if (!chipId || !level) return '';
        if (level === '2') {
            return chipId;
        }
        var children = getChildren(chipId);
        return children.length ? String(children[0].id || '') : chipId;
    }

    function bindSceneDropToFolderTabs() {
        [rootTabsEl, childTabsEl].forEach(function(wrapEl) {
            if (!wrapEl) return;
            wrapEl.querySelectorAll('[data-folder-chip]').forEach(function(chipEl) {
                chipEl.addEventListener('dragover', function(e) {
                    if (!sceneDragSession.active) return;
                    var folderChipId = String(this.getAttribute('data-folder-chip') || '');
                    var folderLevel = String(this.getAttribute('data-folder-chip-level') || '');
                    var targetFolderId = resolveSceneDropFolderId(folderChipId, folderLevel);
                    if (!targetFolderId || targetFolderId === String(sceneDragSession.sourceFolderId || '')) {
                        clearSceneDropTargetStyles();
                        hideDragTip();
                        return;
                    }
                    e.preventDefault();
                    if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
                    clearSceneDropTargetStyles();
                    this.classList.add('ring-1', 'ring-indigo-300');
                    var sceneIds = Array.isArray(sceneDragSession.sceneIds) && sceneDragSession.sceneIds.length
                        ? sceneDragSession.sceneIds
                        : [sceneDragSession.sceneId];
                    var sceneName = sceneIds.length > 1
                        ? (sceneIds.length + '个全景图')
                        : getSceneDisplayName(sceneDragSession.sceneId, sceneDragSession.sourceFolderId);
                    var folderName = getFolderLabelText(this);
                    showDragTip('将“' + sceneName + '”移动到“' + folderName + '”', e.clientX, e.clientY);
                });
                chipEl.addEventListener('dragleave', function(e) {
                    if (!sceneDragSession.active) return;
                    if (this.contains(e.relatedTarget)) return;
                    this.classList.remove('ring-1', 'ring-indigo-300');
                    hideDragTip();
                });
                chipEl.addEventListener('drop', function(e) {
                    if (!sceneDragSession.active) return;
                    var folderChipId = String(this.getAttribute('data-folder-chip') || '');
                    var folderLevel = String(this.getAttribute('data-folder-chip-level') || '');
                    var targetFolderId = resolveSceneDropFolderId(folderChipId, folderLevel);
                    if (!targetFolderId || targetFolderId === String(sceneDragSession.sourceFolderId || '')) return;
                    e.preventDefault();
                    e.stopPropagation();
                    var moved = 0;
                    var targetSceneId = String(sceneDragSession.sceneId || '');
                    var targetSceneIds = Array.isArray(sceneDragSession.sceneIds) && sceneDragSession.sceneIds.length
                        ? sceneDragSession.sceneIds.map(function(id) { return String(id || ''); })
                        : [targetSceneId];
                    var targetMap = {};
                    targetSceneIds.forEach(function(id) { if (id) targetMap[id] = true; });
                    folderState.scenes = (folderState.scenes || []).map(function(scene) {
                        if (!scene) return scene;
                        var sceneId = String(scene.id || '');
                        var folderId = String(scene.folderId || '');
                        if (targetMap[sceneId] && folderId === String(sceneDragSession.sourceFolderId || '')) {
                            scene.folderId = targetFolderId;
                            moved += 1;
                        }
                        return scene;
                    });
                    if (!moved) return;
                    setActiveFolderById(targetFolderId);
                    folderState.activeSceneId = targetSceneId;
                    setSelectedSceneIds(targetSceneIds);
                    sceneDragSession.movedByFolderDrop = true;
                    suppressSceneClickUntil = Date.now() + 180;
                    saveFolderState();
                    renderFolderTabs();
                    renderSceneList();
                    showProjectHintToast(moved > 1 ? ('已移动' + moved + '个全景图到目标分组') : '全景图已移动到目标分组', 'success');
                });
            });
        });
    }

    function initSceneDragSort() {
        var trackEl = document.getElementById('panorama-editor-scene-track');
        if (!trackEl) return;
        var draggedCard = null;
        var startIndex = -1;
        var marker = null;
        var markerAnchor = undefined;
        var didMove = false;

        function ensureMarker() {
            if (!marker) {
                marker = document.createElement('div');
                marker.className = 'w-0 h-[84px] border-l-2 border-indigo-400 rounded-full self-center pointer-events-none';
                marker.setAttribute('data-scene-drop-marker', '1');
            }
            return marker;
        }

        function clearMarker() {
            if (marker && marker.parentNode) marker.parentNode.removeChild(marker);
            markerAnchor = undefined;
        }

        function cardElements() {
            return Array.prototype.slice.call(trackEl.querySelectorAll('[data-scene-card]')).filter(function(el) {
                return el !== draggedCard;
            });
        }

        function getCardIndex(el) {
            return cardElements().indexOf(el);
        }

        function normalizeAnchor(anchor) {
            var cur = anchor || null;
            while (cur && (cur === marker || cur === draggedCard)) {
                cur = cur.nextElementSibling;
            }
            return cur;
        }

        function placeMarkerBefore(anchor) {
            if (!draggedCard) return;
            var nextAnchor = normalizeAnchor(anchor);
            if (markerAnchor === nextAnchor) return;
            var line = ensureMarker();
            markerAnchor = nextAnchor;
            if (nextAnchor) {
                trackEl.insertBefore(line, nextAnchor);
            } else {
                trackEl.appendChild(line);
            }
        }

        function findAnchorByPointerX(clientX) {
            var cards = cardElements();
            for (var i = 0; i < cards.length; i += 1) {
                var card = cards[i];
                var rect = card.getBoundingClientRect();
                var midX = rect.left + (rect.width / 2);
                if (clientX < midX) return card;
            }
            return null;
        }

        function getSceneOrderIdsFromDom() {
            return Array.prototype.map.call(trackEl.querySelectorAll('[data-scene-card]'), function(card) {
                return String(card.getAttribute('data-scene-card') || '');
            }).filter(Boolean);
        }

        trackEl.querySelectorAll('[data-scene-card]').forEach(function(card) {
            card.addEventListener('dragstart', function(e) {
                draggedCard = this;
                didMove = false;
                startIndex = getCardIndex(this);
                this.classList.add('opacity-60');
                setEdgeButtonsDragPassthrough(true);
                sceneDragSession.active = true;
                sceneDragSession.sceneId = String(this.getAttribute('data-scene-card') || '');
                var selectedInFolder = getSelectedSceneIdsInActiveFolder();
                if (selectedInFolder.indexOf(sceneDragSession.sceneId) >= 0 && selectedInFolder.length > 1) {
                    sceneDragSession.sceneIds = selectedInFolder;
                } else {
                    sceneDragSession.sceneIds = [sceneDragSession.sceneId];
                    setSelectedSceneIds(sceneDragSession.sceneIds);
                }
                sceneDragSession.sourceFolderId = String(this.getAttribute('data-scene-folder-id') || '');
                sceneDragSession.movedByFolderDrop = false;
                if (e.dataTransfer) {
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', String(this.getAttribute('data-scene-card') || ''));
                }
                hideDragTip();
            });
            card.addEventListener('dragend', function() {
                this.classList.remove('opacity-60');
                if (!sceneDragSession.movedByFolderDrop && didMove && sceneDragSession.sceneIds.length <= 1) {
                    var changed = reorderScenesInFolder(sceneDragSession.sourceFolderId, getSceneOrderIdsFromDom());
                    if (changed) {
                        suppressSceneClickUntil = Date.now() + 180;
                        saveFolderState();
                        renderSceneList();
                    }
                }
                clearMarker();
                draggedCard = null;
                startIndex = -1;
                didMove = false;
                resetSceneDragSession();
            });
        });

        trackEl.addEventListener('dragover', function(e) {
            if (!draggedCard) return;
            if ((sceneDragSession.sceneIds || []).length > 1) return;
            e.preventDefault();
            if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
            placeMarkerBefore(findAnchorByPointerX(e.clientX));
            clearSceneDropTargetStyles();
            hideDragTip();
        });

        trackEl.addEventListener('drop', function(e) {
            if (!draggedCard) return;
            if ((sceneDragSession.sceneIds || []).length > 1) return;
            e.preventDefault();
            var line = ensureMarker();
            if (line.parentNode !== trackEl) return;
            var anchor = normalizeAnchor(line.nextElementSibling);
            trackEl.insertBefore(draggedCard, anchor || null);
            clearMarker();
            didMove = getCardIndex(draggedCard) !== startIndex;
        });
    }

    function initSceneBoxSelection() {
        var trackEl = document.getElementById('panorama-editor-scene-track');
        if (!trackEl || !listEl) return;
        var selecting = false;
        var moved = false;
        var additive = false;
        var startX = 0;
        var startY = 0;
        var boxEl = null;
        var startSelected = [];

        function cleanup() {
            if (boxEl && boxEl.parentNode) {
                boxEl.parentNode.removeChild(boxEl);
            }
            boxEl = null;
            selecting = false;
            moved = false;
        }

        function intersectCardIds(left, top, right, bottom) {
            return Array.prototype.slice.call(trackEl.querySelectorAll('[data-scene-card]')).map(function(cardEl) {
                var rect = cardEl.getBoundingClientRect();
                var hit = !(rect.right < left || rect.left > right || rect.bottom < top || rect.top > bottom);
                return hit ? String(cardEl.getAttribute('data-scene-card') || '') : '';
            }).filter(Boolean);
        }

        function onMouseMove(e) {
            if (!selecting || !boxEl) return;
            var listRect = listEl.getBoundingClientRect();
            var clampedX = Math.min(Math.max(e.clientX, listRect.left), listRect.right);
            var clampedY = Math.min(Math.max(e.clientY, listRect.top), listRect.bottom);
            var dx = clampedX - startX;
            var dy = clampedY - startY;
            if (!moved && (Math.abs(dx) > 3 || Math.abs(dy) > 3)) {
                moved = true;
            }
            var left = Math.min(startX, clampedX);
            var top = Math.min(startY, clampedY);
            var width = Math.abs(dx);
            var height = Math.abs(dy);
            boxEl.style.left = Math.round(left) + 'px';
            boxEl.style.top = Math.round(top) + 'px';
            boxEl.style.width = Math.round(width) + 'px';
            boxEl.style.height = Math.round(height) + 'px';
            if (!moved) return;
            var hitIds = intersectCardIds(left, top, left + width, top + height);
            if (additive) {
                setSelectedSceneIds(startSelected.concat(hitIds));
            } else {
                setSelectedSceneIds(hitIds);
            }
        }

        function onMouseUp() {
            window.removeEventListener('mousemove', onMouseMove, true);
            window.removeEventListener('mouseup', onMouseUp, true);
            cleanup();
        }

        trackEl.addEventListener('mousedown', function(e) {
            if (e.button !== 0) return;
            if (e.target.closest('[data-scene-card]')) return;
            if (e.target.closest('[data-scene-menu], [data-scene-menu-trigger], [data-scene-action]')) return;
            if (!(e.ctrlKey || e.metaKey || e.shiftKey)) {
                setSelectedSceneIds([]);
                lastSceneSelectionAnchorId = '';
            }
            var listRect = listEl.getBoundingClientRect();
            selecting = true;
            moved = false;
            additive = !!(e.ctrlKey || e.metaKey);
            startX = Math.min(Math.max(e.clientX, listRect.left), listRect.right);
            startY = Math.min(Math.max(e.clientY, listRect.top), listRect.bottom);
            startSelected = additive ? getSelectedSceneIdsInActiveFolder() : [];
            boxEl = document.createElement('div');
            boxEl.className = 'fixed z-[120] pointer-events-none border border-sky-400 bg-sky-400/10 rounded-sm';
            boxEl.style.left = Math.round(startX) + 'px';
            boxEl.style.top = Math.round(startY) + 'px';
            boxEl.style.width = '0px';
            boxEl.style.height = '0px';
            document.body.appendChild(boxEl);
            window.addEventListener('mousemove', onMouseMove, true);
            window.addEventListener('mouseup', onMouseUp, true);
            e.preventDefault();
        });
    }

    function initFolderDragSort(wrapEl, level) {
        if (!wrapEl) return;
        var draggedChip = null;
        var didMove = false;
        var startIndex = -1;
        var marker = null;
        var markerAnchor = undefined;
        var dragOverRafId = 0;
        var pendingClientX = 0;
        var chipAnchorSnapshot = [];

        function ensureMarker() {
            if (!marker) {
                marker = document.createElement('div');
                marker.className = 'w-0 h-5 border-l-2 border-indigo-400 rounded-full self-center pointer-events-none';
                marker.setAttribute('data-folder-drop-marker', '1');
            }
            return marker;
        }

        function clearMarker() {
            if (marker && marker.parentNode) marker.parentNode.removeChild(marker);
            markerAnchor = undefined;
        }

        function chipElements() {
            return Array.prototype.slice.call(wrapEl.querySelectorAll('[data-folder-chip]')).filter(function(el) {
                return el !== draggedChip;
            });
        }

        function rebuildChipAnchorSnapshot() {
            chipAnchorSnapshot = chipElements().map(function(chip) {
                var rect = chip.getBoundingClientRect();
                return {
                    el: chip,
                    midX: rect.left + (rect.width / 2)
                };
            });
        }

        function getChipIndex(el) {
            return chipElements().indexOf(el);
        }

        function normalizeAnchor(anchor) {
            var cur = anchor || null;
            while (cur && (cur === marker || cur === draggedChip)) {
                cur = cur.nextElementSibling;
            }
            return cur;
        }

        function placeMarkerBefore(anchor) {
            if (!draggedChip) return;
            var nextAnchor = normalizeAnchor(anchor);
            if (markerAnchor === nextAnchor) return;
            var line = ensureMarker();
            markerAnchor = nextAnchor;
            if (nextAnchor) {
                wrapEl.insertBefore(line, nextAnchor);
            } else {
                wrapEl.appendChild(line);
            }
        }

        function findAnchorByPointerX(clientX) {
            for (var i = 0; i < chipAnchorSnapshot.length; i += 1) {
                var snap = chipAnchorSnapshot[i];
                if (clientX < snap.midX) return snap.el;
            }
            return null;
        }

        function scheduleMarkerUpdateByPointerX(clientX) {
            pendingClientX = clientX;
            if (dragOverRafId) return;
            dragOverRafId = window.requestAnimationFrame(function() {
                dragOverRafId = 0;
                placeMarkerBefore(findAnchorByPointerX(pendingClientX));
            });
        }

        function resetDragSession() {
            dragSession.active = false;
            dragSession.sourceLevel = '';
            dragSession.sourceId = '';
            dragSession.sourceRootId = '';
            dragSession.targetRootId = '';
            setEdgeButtonsDragPassthrough(false);
            hideDragTip();
            rootTabsEl.querySelectorAll('[data-folder-chip-level="1"]').forEach(function(chipEl) {
                chipEl.classList.remove('ring-1', 'ring-indigo-300');
            });
        }

        function markRootDropTarget(rootId) {
            rootTabsEl.querySelectorAll('[data-folder-chip-level="1"]').forEach(function(chipEl) {
                var on = String(chipEl.getAttribute('data-folder-chip') || '') === String(rootId || '');
                chipEl.style.filter = on ? 'brightness(1.08)' : '';
            });
        }

        wrapEl.querySelectorAll('[data-folder-chip]').forEach(function(chip) {
            chip.addEventListener('dragstart', function(e) {
                draggedChip = this;
                didMove = false;
                startIndex = getChipIndex(this);
                this.classList.add('opacity-60');
                setEdgeButtonsDragPassthrough(true);
                rebuildChipAnchorSnapshot();
                dragSession.active = true;
                dragSession.sourceLevel = String(level);
                dragSession.sourceId = String(this.getAttribute('data-folder-chip') || '');
                dragSession.sourceRootId = String(level === 2 ? (folderState.activeRootId || '') : dragSession.sourceId);
                if (e.dataTransfer) {
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', String(this.getAttribute('data-folder-chip') || ''));
                }
                hideDragTip();
            });
            chip.addEventListener('dragend', function() {
                this.classList.remove('opacity-60');
                if (dragOverRafId) {
                    window.cancelAnimationFrame(dragOverRafId);
                    dragOverRafId = 0;
                }
                chipAnchorSnapshot = [];
                if (didMove) {
                    persistFolderOrderFromDom(level);
                    suppressFolderClickUntil = Date.now() + 180;
                }
                clearMarker();
                draggedChip = null;
                startIndex = -1;
                resetDragSession();
            });
        });

        wrapEl.addEventListener('dragover', function(e) {
            if (!draggedChip) {
                if (String(level) === '1' && dragSession.active && dragSession.sourceLevel === '2') {
                    e.preventDefault();
                    if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
                    var hoveredRootChip = e.target && e.target.closest ? e.target.closest('[data-folder-chip-level="1"]') : null;
                    var targetRootId = hoveredRootChip ? String(hoveredRootChip.getAttribute('data-folder-chip') || '') : '';
                    if (targetRootId && targetRootId !== dragSession.sourceRootId) {
                        dragSession.targetRootId = targetRootId;
                        markRootDropTarget(targetRootId);
                        var childFolder = findFolder(dragSession.sourceId);
                        var childName = childFolder ? String(childFolder.name || '') : '';
                        var rootName = String(hoveredRootChip.textContent || '').trim();
                        showDragTip('将' + childName + '移动到' + rootName + '分组内', e.clientX, e.clientY);
                    } else {
                        dragSession.targetRootId = '';
                        markRootDropTarget('');
                        hideDragTip();
                    }
                }
                return;
            }
            e.preventDefault();
            if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
            scheduleMarkerUpdateByPointerX(e.clientX);
            hideDragTip();
        });
        wrapEl.addEventListener('drop', function(e) {
            if (!draggedChip) return;
            e.preventDefault();
            var line = ensureMarker();
            if (line.parentNode !== wrapEl) return;
            var anchor = normalizeAnchor(line.nextElementSibling);
            wrapEl.insertBefore(draggedChip, anchor || null);
            clearMarker();
            didMove = getChipIndex(draggedChip) !== startIndex;
        });

        if (String(level) === '1') {
            wrapEl.querySelectorAll('[data-folder-chip-level="1"]').forEach(function(rootChip) {
                rootChip.addEventListener('dragover', function(e) {
                    if (!dragSession.active || dragSession.sourceLevel !== '2') return;
                    e.preventDefault();
                    if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
                    var targetRootId = String(this.getAttribute('data-folder-chip') || '');
                    if (!targetRootId || targetRootId === dragSession.sourceRootId) {
                        markRootDropTarget('');
                        hideDragTip();
                        return;
                    }
                    dragSession.targetRootId = targetRootId;
                    markRootDropTarget(targetRootId);
                    var childFolder = findFolder(dragSession.sourceId);
                    var childName = childFolder ? String(childFolder.name || '') : '';
                    var rootName = String(this.textContent || '').trim();
                    showDragTip('将' + childName + '移动到' + rootName + '分组内', e.clientX, e.clientY);
                });
                rootChip.addEventListener('drop', function(e) {
                    if (!dragSession.active || dragSession.sourceLevel !== '2') return;
                    var targetRootId = String(this.getAttribute('data-folder-chip') || '');
                    if (!targetRootId || targetRootId === dragSession.sourceRootId) return;
                    e.preventDefault();
                    e.stopPropagation();
                    var moved = moveChildFolderToRoot(dragSession.sourceId, targetRootId);
                    if (moved) {
                        saveFolderState();
                        suppressFolderClickUntil = Date.now() + 180;
                        renderFolderTabs();
                        renderSceneList();
                        showProjectHintToast('子分组已移动到目标主分组', 'success');
                    }
                    didMove = false;
                    clearMarker();
                    draggedChip = null;
                    startIndex = -1;
                    resetDragSession();
                });
            });
        }
    }

    function closeFolderMenu() {
        menuEl.classList.add('hidden');
        delete menuEl.dataset.folderId;
        delete menuEl.dataset.folderLevel;
    }

    function closeAllSceneMenus() {
        if (!listEl) return;
        listEl.querySelectorAll('[data-scene-card]').forEach(function(cardEl) {
            cardEl.style.zIndex = '';
        });
        listEl.querySelectorAll('[data-scene-menu]').forEach(function(menu) {
            menu.classList.add('hidden');
        });
    }

    function closeAllEditorMenus() {
        closeFolderMenu();
        closeAllSceneMenus();
        closeHotspotContextMenu();
        if (hotspotFilterMenuEl) hotspotFilterMenuEl.classList.add('hidden');
        
        // 当点击页面其他区域（比如在 pano 内部点击）时，清除拖动滑块导致的焦点，
        // 防止拖动状态残留导致 clamp 函数误判。
        if (document.activeElement && document.activeElement.tagName === 'INPUT' && document.activeElement.type === 'range') {
            document.activeElement.blur();
        }
    }

    function isTargetInsideAnyEditorMenu(target) {
        if (!target || !target.closest) return false;
        return !!target.closest(
            '#panorama-editor-folder-menu, ' +
            '[data-scene-menu], ' +
            '#panorama-editor-hotspot-context-menu, ' +
            '#panorama-editor-hotspot-filter-menu'
        );
    }

    function placeMenuAtViewportPosition(menu, x, y) {
        if (!menu) return;
        var wasHidden = menu.classList.contains('hidden');
        if (wasHidden) {
            menu.classList.remove('hidden');
            menu.style.visibility = 'hidden';
        }
        var rect = menu.getBoundingClientRect();
        var menuWidth = Math.max(1, rect.width);
        var menuHeight = Math.max(1, rect.height);
        var pad = 8;
        var left = Math.round(Number(x) || 0);
        var top = Math.round(Number(y) || 0);
        var maxLeft = Math.max(pad, window.innerWidth - menuWidth - pad);
        var maxTop = Math.max(pad, window.innerHeight - menuHeight - pad);
        if (left > maxLeft) left = maxLeft;
        if (top > maxTop) top = maxTop;
        if (left < pad) left = pad;
        if (top < pad) top = pad;
        menu.style.left = left + 'px';
        menu.style.top = top + 'px';
        if (wasHidden) {
            menu.style.visibility = '';
        }
    }

    function openFolderMenu(btn, folderId, folderLevel, options) {
        var opts = options || {};
        closeAllEditorMenus();
        var nextFolderId = String(folderId || '');
        var nextLevel = String(folderLevel || '');
        var sameTargetOpen = !menuEl.classList.contains('hidden')
            && String(menuEl.dataset.folderId || '') === nextFolderId
            && String(menuEl.dataset.folderLevel || '') === nextLevel;
        if (opts.toggle && sameTargetOpen) {
            closeFolderMenu();
            return;
        }
        var x = opts.clientX;
        var y = opts.clientY;
        if (x == null || y == null) {
            var rect = btn.getBoundingClientRect();
            x = rect.left;
            y = rect.bottom + 6;
        }
        menuEl.dataset.folderId = folderId;
        menuEl.dataset.folderLevel = String(folderLevel);
        placeMenuAtViewportPosition(menuEl, x, y);
        menuEl.classList.remove('hidden');
    }

    function openSceneMenuByTrigger(triggerEl, shouldToggle, options) {
        if (!triggerEl) return;
        var key = String(triggerEl.getAttribute('data-scene-menu-trigger') || '');
        if (!key) return;
        var menu = listEl.querySelector('[data-scene-menu="' + key + '"]');
        if (!menu) return;
        var selectedCount = getSelectedSceneIdsInActiveFolder().length;
        var renameBtn = menu.querySelector('[data-scene-role="rename"]');
        var deleteBtn = menu.querySelector('[data-scene-role="delete"]');
        if (renameBtn) {
            renameBtn.classList.toggle('hidden', selectedCount > 1);
        }
        if (deleteBtn) {
            var deleteTextEl = deleteBtn.querySelector('span');
            if (selectedCount > 1) {
                deleteBtn.setAttribute('data-scene-action', 'delete-selected');
                if (deleteTextEl) deleteTextEl.textContent = '删除选中';
            } else {
                deleteBtn.setAttribute('data-scene-action', 'delete');
                if (deleteTextEl) deleteTextEl.textContent = '删除';
            }
        }
        closeAllEditorMenus();
        // Always reset card stacking first to avoid previous card overlaying new menu.
        listEl.querySelectorAll('[data-scene-card]').forEach(function(cardEl) {
            cardEl.style.zIndex = '';
        });
        var opts = options || {};
        var isHidden = menu.classList.contains('hidden');
        listEl.querySelectorAll('[data-scene-menu]').forEach(function(m) {
            if (m !== menu) m.classList.add('hidden');
        });
        if (opts.clientX != null && opts.clientY != null) {
            menu.style.position = 'fixed';
            menu.style.right = 'auto';
            menu.style.marginTop = '0';
            placeMenuAtViewportPosition(menu, opts.clientX, opts.clientY);
        } else {
            menu.style.position = '';
            menu.style.left = '';
            menu.style.top = '';
            menu.style.right = '';
            menu.style.marginTop = '';
        }
        if (shouldToggle) {
            menu.classList.toggle('hidden');
        } else {
            if (isHidden) menu.classList.remove('hidden');
        }
        if (menu.classList.contains('hidden')) {
            return;
        }
        var ownerCard = triggerEl.closest('[data-scene-card]');
        if (ownerCard) {
            ownerCard.style.zIndex = '70';
        }
    }

    function renderFolderTabs() {
        ensureActiveFolder();

        var rootHtml = '';
        getRootFolders().forEach(function(item) {
            rootHtml += buildFolderChip(item, item.id === folderState.activeRootId, 1);
        });
        rootTabsEl.innerHTML = rootHtml;

        var childHtml = '';
        var children = getChildren(folderState.activeRootId);
        children.forEach(function(item) {
            childHtml += buildFolderChip(item, item.id === folderState.activeFolderId, 2);
        });
        childTabsEl.innerHTML = childHtml;
        if (childRowEl) {
            childRowEl.classList.toggle('hidden', children.length === 0);
        }

        [rootTabsEl, childTabsEl].forEach(function(wrapEl) {
            wrapEl.querySelectorAll('[data-folder-chip]').forEach(function(chipEl) {
                chipEl.addEventListener('contextmenu', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (Date.now() < suppressFolderClickUntil) return;
                    var moreBtn = this.querySelector('[data-folder-more]');
                    if (!moreBtn) return;
                    openFolderMenu(
                        moreBtn,
                        moreBtn.getAttribute('data-folder-more'),
                        moreBtn.getAttribute('data-folder-level'),
                        { clientX: e.clientX, clientY: e.clientY, toggle: false }
                    );
                });
            });
            wrapEl.querySelectorAll('[data-folder-select]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    if (Date.now() < suppressFolderClickUntil) return;
                    cancelHotspotEditing();
                    var id = this.getAttribute('data-folder-select');
                    var level = this.getAttribute('data-folder-level');
                    if (level === '1') {
                        folderState.activeRootId = id;
                        var nextChildren = getChildren(id);
                        folderState.activeFolderId = nextChildren.length ? String(nextChildren[0].id || '') : '';
                    } else {
                        folderState.activeFolderId = id;
                    }
                    setFirstSceneForActiveFolder();
                    saveFolderState();
                    renderFolderTabs();
                    renderSceneList();
                });
            });
            wrapEl.querySelectorAll('[data-folder-more]').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    if (Date.now() < suppressFolderClickUntil) return;
                    openFolderMenu(
                        this,
                        this.getAttribute('data-folder-more'),
                        this.getAttribute('data-folder-level'),
                        { toggle: true }
                    );
                });
            });
        });
        initFolderDragSort(rootTabsEl, 1);
        initFolderDragSort(childTabsEl, 2);
        bindSceneDropToFolderTabs();
        refreshEdgeScrollerStateByTarget('panorama-editor-root-tabs');
        refreshEdgeScrollerStateByTarget('panorama-editor-child-tabs');
        refreshFolderEdgeScrollerStatesDeferred();
    }

    function renderSceneList() {
        ensureActiveFolder();
        ensureMusicTracksState();
        var scenes = syncActiveSceneForCurrentFolder();
        var activeSceneId = String(folderState.activeSceneId || '');
        syncSceneSelection();
        countEl.textContent = String((folderState.scenes || []).length);
        renderSceneViewer();
        renderHotspotList();
        renderHotspotTargetScenePreview();
        if (currentEditorTab === 'view') {
            renderViewPanel();
        }
        if (currentEditorTab === 'music') {
            renderMusicList();
        }
        ensureProjectCoverDefault();
        renderProjectCoverPreview();
        if (!scenes.length) {
            setSelectedSceneIds([]);
            listEl.innerHTML = '<div class="h-full flex items-center justify-center text-center text-gray-400 px-2">当前分组暂无全景图。</div>';
            refreshEdgeScrollerStateByTarget('panorama-editor-scene-list');
            return;
        }
        var html = '<div id="panorama-editor-scene-track" class="flex items-start gap-2 min-w-max">';
        scenes.forEach(function(scene) {
            var sceneId = String(scene.id || '');
            var sceneFolderId = String(scene.folderId || '');
            var sceneName = scene.name || ('全景图 #' + sceneId);
            var sceneNameDisplay = String(sceneName).replace(/\.[^./\\]+$/, '');
            var thumb = String(scene.thumb || '').trim();
            var thumbVersion = getPanoramaThumbVersion(sceneId);
            var thumbSrc = thumb;
            if (thumbSrc && thumbVersion) {
                thumbSrc += (thumbSrc.indexOf('?') >= 0 ? '&' : '?') + '_pv=' + encodeURIComponent(thumbVersion);
            }
            var hotspotCount = Array.isArray(scene.hotspots) ? scene.hotspots.length : 0;
            var appliedMusicNames = currentEditorTab === 'music' ? getSceneAppliedMusicNames(sceneId, sceneFolderId) : [];
            var appliedMusicLabel = appliedMusicNames.join('、');
            var menuId = 'scene-menu-' + sceneId;
            var isActive = sceneId === activeSceneId;
            html += '<div class="relative w-[100px] h-[100px]" draggable="true" data-scene-card="' + escHtml(sceneId) + '" data-scene-folder-id="' + escHtml(sceneFolderId) + '">';
            html += '  <button type="button" class="absolute inset-0 rounded-md overflow-hidden text-left transition-all ' + (isActive ? 'ring-2 ring-indigo-400 ring-offset-1 ring-offset-white' : '') + '" data-scene-select="' + escHtml(sceneId) + '">';
            html += '    <div class="absolute inset-0 rounded-md border ' + (isActive ? 'border-indigo-300 bg-indigo-50' : 'border-gray-100 bg-gray-50') + ' overflow-hidden">';
            if (thumbSrc) {
                html += '      <img src="' + escHtml(thumbSrc) + '" alt="" class="w-full h-full object-cover">';
            } else {
                html += '      <div class="w-full h-full flex items-center justify-center"><i class="fa-solid fa-image text-gray-300 text-xl"></i></div>';
            }
            html += '      <div class="absolute left-0 right-0 bottom-0 px-1.5 py-1 ' + (isActive ? 'bg-indigo-600/80' : 'bg-black/50') + ' text-white text-[10px] leading-3 break-all overflow-hidden" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;" title="' + escHtml(sceneNameDisplay) + '">' + escHtml(sceneNameDisplay) + '</div>';
            html += '    </div>';
            html += '  </button>';
            if (currentEditorTab === 'hotspot' && hotspotCount > 0) {
                html += '  <span class="absolute left-1 top-1 px-1.5 h-5 inline-flex items-center rounded ' + (isActive ? 'bg-indigo-600/85' : 'bg-black/55') + ' text-white text-[10px] z-20">热点: ' + escHtml(String(hotspotCount)) + '</span>';
            } else if (currentEditorTab === 'music' && appliedMusicNames.length > 0) {
                html += '  <span class="absolute left-1 top-1 max-w-[72px] px-1.5 h-5 inline-flex items-center rounded ' + (isActive ? 'bg-indigo-600/85' : 'bg-black/55') + ' text-white text-[10px] z-20 truncate" title="' + escHtml(appliedMusicLabel) + '">' + escHtml(appliedMusicLabel) + '</span>';
            }
            html += '  <div class="absolute right-1 top-1 z-20">';
            html += '    <button type="button" class="w-5 h-5 rounded bg-black/55 text-white hover:bg-black/70" data-scene-menu-trigger="' + escHtml(menuId) + '"><i class="fa-solid fa-ellipsis text-[10px]"></i></button>';
            html += '    <div class="hidden absolute right-0 top-full mt-1 z-40 w-max rounded-md border border-gray-200 bg-white shadow-lg py-1" data-scene-menu="' + escHtml(menuId) + '">';
            html += '      <button type="button" class="flex items-center gap-1.5 h-7 px-3 text-left text-xs text-gray-700 hover:bg-gray-50 whitespace-nowrap" data-scene-role="rename" data-scene-action="rename" data-scene-id="' + escHtml(sceneId) + '"><i class="fa-solid fa-pen-to-square w-3.5 text-center"></i><span>重命名</span></button>';
            html += '      <button type="button" class="flex items-center gap-1.5 h-7 px-3 text-left text-xs text-red-600 hover:bg-red-50 whitespace-nowrap" data-scene-role="delete" data-scene-action="delete" data-scene-id="' + escHtml(sceneId) + '"><i class="fa-solid fa-trash w-3.5 text-center"></i><span>删除</span></button>';
            html += '    </div>';
            html += '  </div>';
            html += '</div>';
        });
        html += '</div>';
        listEl.innerHTML = html;
        listEl.querySelectorAll('[data-scene-select]').forEach(function(btn) {
            btn.addEventListener('mousedown', function(e) {
                if (e.button !== 0) return;
                if (e.shiftKey || e.ctrlKey || e.metaKey) return;
                var sceneId = String(this.getAttribute('data-scene-select') || '');
                if (!sceneId) return;
                if (String(folderState.activeSceneId || '') === sceneId) return;
                setSelectedSceneIds([sceneId]);
                lastSceneSelectionAnchorId = sceneId;
                lastScenePointerSwitchId = sceneId;
                lastScenePointerSwitchAt = Date.now();
                setActiveScene(sceneId);
            });
            btn.addEventListener('click', function(e) {
                var sceneId = String(this.getAttribute('data-scene-select') || '');
                if (!sceneId) return;
                if (
                    !e.shiftKey
                    && !e.ctrlKey
                    && !e.metaKey
                    && sceneId === lastScenePointerSwitchId
                    && (Date.now() - lastScenePointerSwitchAt) < 400
                ) {
                    lastScenePointerSwitchId = '';
                    lastScenePointerSwitchAt = 0;
                    return;
                }
                var sceneIds = scenes.map(function(item) { return String(item && item.id || ''); });
                if (e.shiftKey && lastSceneSelectionAnchorId) {
                    var from = sceneIds.indexOf(String(lastSceneSelectionAnchorId || ''));
                    var to = sceneIds.indexOf(sceneId);
                    if (from >= 0 && to >= 0) {
                        var start = Math.min(from, to);
                        var end = Math.max(from, to);
                        setSelectedSceneIds(sceneIds.slice(start, end + 1));
                    } else {
                        setSelectedSceneIds([sceneId]);
                    }
                    setActiveScene(sceneId);
                    return;
                }
                if (e.ctrlKey || e.metaKey) {
                    var selected = getSelectedSceneIdsInActiveFolder();
                    if (selected.indexOf(sceneId) >= 0) {
                        selected = selected.filter(function(id) { return id !== sceneId; });
                    } else {
                        selected.push(sceneId);
                    }
                    setSelectedSceneIds(selected);
                    lastSceneSelectionAnchorId = sceneId;
                    return;
                }
                setSelectedSceneIds([sceneId]);
                lastSceneSelectionAnchorId = sceneId;
                lastScenePointerSwitchId = '';
                lastScenePointerSwitchAt = 0;
                setActiveScene(sceneId);
            });
        });
        initSceneDragSort();
        initSceneBoxSelection();
        listEl.querySelectorAll('[data-scene-menu-trigger]').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                openSceneMenuByTrigger(this, true);
            });
        });
        listEl.querySelectorAll('[data-scene-card]').forEach(function(cardEl) {
            cardEl.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var sceneId = String(this.getAttribute('data-scene-card') || '');
                if (sceneId && !isSceneSelected(sceneId)) {
                    setSelectedSceneIds([sceneId]);
                    lastSceneSelectionAnchorId = sceneId;
                }
                var trigger = this.querySelector('[data-scene-menu-trigger]');
                if (!trigger) return;
                openSceneMenuByTrigger(trigger, false, { clientX: e.clientX, clientY: e.clientY });
            });
        });
        listEl.querySelectorAll('[data-scene-menu]').forEach(function(menu) {
            menu.addEventListener('click', function(e) { e.stopPropagation(); });
        });
        listEl.querySelectorAll('[data-scene-action]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var action = this.getAttribute('data-scene-action');
                var sceneId = String(this.getAttribute('data-scene-id') || '');
                if (action === 'rename') {
                    if (!sceneId) return;
                    renameSceneInCurrentFolder(sceneId);
                } else if (action === 'delete') {
                    if (!sceneId) return;
                    deleteSceneInCurrentFolder(sceneId);
                } else if (action === 'delete-selected') {
                    window.panoramaEditorDeleteSelectedScenes();
                }
            });
        });
        applySceneSelectionToDom();
        refreshEdgeScrollerStateByTarget('panorama-editor-scene-list');
    }

    function renameSceneInCurrentFolder(sceneId) {
        var activeId = String(folderState.activeFolderId || folderState.activeRootId || '');
        var scene = (folderState.scenes || []).find(function(item) {
            return String(item.folderId || '') === activeId && String(item.id || '') === String(sceneId || '');
        });
        if (!scene) return;
        var sceneNameDisplay = String(scene.name || ('全景图 #' + sceneId)).replace(/\.[^./\\]+$/, '');
        openInputDialog({
            title: '编辑全景图名称',
            label: '全景图名称',
            placeholder: '请输入全景图名称',
            defaultValue: sceneNameDisplay,
            emptyMessage: '请输入全景图名称',
            onSubmit: function(value) {
                scene.name = value;
                saveFolderState();
                renderSceneList();
                showProjectHintToast('全景图已重命名', 'success');
            }
        });
    }

    function deleteSceneInCurrentFolder(sceneId) {
        var activeId = String(folderState.activeFolderId || folderState.activeRootId || '');
        var scene = (folderState.scenes || []).find(function(item) {
            return String(item.folderId || '') === activeId && String(item.id || '') === String(sceneId || '');
        });
        if (!scene) return;
        var sceneNameDisplay = String(scene.name || ('全景图 #' + sceneId)).replace(/\.[^./\\]+$/, '');
        openConfirmDialog({
            title: '删除全景图',
            message: '确定删除“' + sceneNameDisplay + '”吗？',
            confirmText: '删除',
            danger: true,
            onConfirm: function() {
                folderState.scenes = (folderState.scenes || []).filter(function(item) {
                    return !(String(item.folderId || '') === activeId && String(item.id || '') === String(sceneId || ''));
                });
                setSelectedSceneIds(getSelectedSceneIdsInActiveFolder().filter(function(id) { return id !== String(sceneId || ''); }));
                if (String(lastSceneSelectionAnchorId || '') === String(sceneId || '')) {
                    lastSceneSelectionAnchorId = '';
                }
                saveFolderState();
                renderSceneList();
                showProjectHintToast('全景图已删除', 'success');
            }
        });
    }

    window.panoramaEditorDeleteSelectedScenes = function() {
        var activeId = getActiveFolderId();
        var selected = getSelectedSceneIdsInActiveFolder();
        if (!activeId || !selected.length) {
            showProjectSavedToast('请先选择全景图', 'error');
            return;
        }
        var selectedMap = {};
        selected.forEach(function(id) { selectedMap[String(id || '')] = true; });
        var toDeleteNames = (folderState.scenes || []).filter(function(item) {
            return String(item && item.folderId || '') === activeId && selectedMap[String(item && item.id || '')];
        }).map(function(item) {
            return String(item.name || ('全景图 #' + item.id)).replace(/\.[^.\/\\]+$/, '');
        });
        var nameListHtml = toDeleteNames.map(function(name) { return '<div class="text-sm text-gray-700">' + escHtml(name) + '</div>'; }).join('');
        openConfirmDialog({
            title: '批量删除全景图',
            messageHtml: '<div class="text-sm text-gray-600 mb-2">确定删除选中的 ' + selected.length + ' 张全景图吗？</div><div class="max-h-40 overflow-y-auto border border-gray-200 rounded-md p-2 bg-gray-50">' + nameListHtml + '</div>',
            confirmText: '删除',
            danger: true,
            onConfirm: function() {
                folderState.scenes = (folderState.scenes || []).filter(function(item) {
                    var folderId = String(item && item.folderId || '');
                    var sceneId = String(item && item.id || '');
                    return !(folderId === activeId && selectedMap[sceneId]);
                });
                setSelectedSceneIds([]);
                lastSceneSelectionAnchorId = '';
                saveFolderState();
                renderSceneList();
                showProjectHintToast(selected.length > 1 ? ('已删除' + selected.length + '个全景图') : '全景图已删除', 'success');
            }
        });
    };

    function addSceneToCurrentFolder(asset, options) {
        var opts = options || {};
        var silent = !!opts.silent;
        ensureActiveFolder();
        var targetFolderId = String(folderState.activeFolderId || folderState.activeRootId || '');
        if (!targetFolderId) return false;
        var fileId = String(asset && asset.id != null ? asset.id : '').trim();
        var fileName = String(asset && asset.name != null ? asset.name : '').trim();
        var thumb = String(asset && asset.thumb != null ? asset.thumb : '').trim();
        if (!fileId || !fileName) {
            if (!silent) {
                showProjectSavedToast('无效的全景图', 'error');
            }
            return false;
        }
        var existed = (folderState.scenes || []).some(function(scene) {
            return String(scene.folderId || '') === targetFolderId && String(scene.id || '') === fileId;
        });
        if (existed) {
            if (!silent) {
                showProjectHintToast('该全景图已在当前分组中', 'info', false);
            }
            return false;
        }
        folderState.scenes.push({
            id: fileId,
            name: fileName,
            thumb: thumb,
            folderId: targetFolderId,
            hotspots: []
        });
        folderState.activeSceneId = fileId;
        saveFolderState();
        renderSceneList();
        if (!silent) {
            showProjectHintToast('已添加到当前分组', 'success');
        }
        return true;
    }

    function folderNameExists(name, parentId, ignoreId) {
        var n = String(name || '').trim();
        return folderState.folders.some(function(item) {
            if (ignoreId && item.id === ignoreId) return false;
            var p = item.parentId == null || item.parentId === '' ? null : String(item.parentId);
            return p === parentId && String(item.name || '').trim() === n;
        });
    }

    function renameFolder(folderId) {
        var folder = findFolder(folderId);
        if (!folder) return;
        openInputDialog({
            title: '编辑分组',
            label: '分组名称',
            placeholder: '请输入分组名称',
            defaultValue: folder.name || '',
            emptyMessage: '请输入分组名称',
            onSubmit: function(value) {
                var parentId = folder.parentId == null ? null : String(folder.parentId);
                if (folderNameExists(value, parentId, folder.id)) {
                    showProjectSavedToast('同级分组名称不能重复', 'error');
                    return;
                }
                folder.name = value;
                saveFolderState();
                renderFolderTabs();
                showProjectHintToast('分组名称已更新', 'success');
            }
        });
    }

    function findDefaultRootFallback(excludeId) {
        var skipId = String(excludeId || '');
        var roots = getRootFolders().filter(function(item) {
            return String(item.id || '') !== skipId;
        });
        if (!roots.length) return null;
        var exactDefault = roots.find(function(item) {
            return String(item.id || '') === String(rootDefaultId || '');
        });
        return exactDefault || roots[0];
    }

    function applyFolderDeletionAndRefresh(options) {
        var opts = options || {};
        if (typeof opts.mutate === 'function') {
            opts.mutate();
        }
        ensureActiveFolder();
        setFirstSceneForActiveFolder();
        saveFolderState();
        renderFolderTabs();
        renderSceneList();
        showProjectHintToast(opts.successText || '分组已删除', 'success');
    }

    function getFirstChildTransferTargetForDeletedChild(parentId, deletingChildId) {
        var pid = String(parentId || '');
        var did = String(deletingChildId || '');
        if (!pid || !did) return '';
        var siblings = getChildren(pid).filter(function(item) {
            return String(item && item.id || '') !== did;
        });
        return siblings.length ? String(siblings[0].id || '') : '';
    }

    function deleteFolder(folderId, level) {
        var folder = findFolder(folderId);
        if (!folder) return;
        var isRoot = String(level) === '1';
        if (isRoot && getRootFolders().length <= 1) {
            showProjectSavedToast('至少保留一个分组', 'error');
            return;
        }
        var relatedFolderIds = {};
        relatedFolderIds[String(folderId)] = true;
        if (isRoot) {
            getChildren(folderId).forEach(function(item) {
                relatedFolderIds[String(item.id || '')] = true;
            });
        }
        var hasInnerScenes = (folderState.scenes || []).some(function(scene) {
            return !!relatedFolderIds[String(scene && scene.folderId || '')];
        });
        var bodyHtml = hasInnerScenes
            ? (isRoot
                ? '<div class="space-y-2 text-sm text-gray-600">'
                    + '<div>删除主分组“' + escHtml(folder.name || '') + '”后，你希望如何处理其子分组和内部全景图？</div>'
                    + '<div class="text-xs text-gray-500">可选择直接删除，或迁移到默认分组（默认分组有子组时迁移到其第一个子组）。</div>'
                  + '</div>'
                : '<div class="space-y-2 text-sm text-gray-600">'
                    + '<div>删除子分组“' + escHtml(folder.name || '') + '”后，你希望如何处理其内部全景图？</div>'
                    + '<div class="text-xs text-gray-500">可选择直接删除，或迁移到当前主分组下第一个子分组（无子分组时迁移到上级主组）。</div>'
                  + '</div>')
            : (isRoot
                ? '<div class="text-sm text-gray-600">确定删除主分组“' + escHtml(folder.name || '') + '”及其子分组吗？</div>'
                : '<div class="text-sm text-gray-600">确定删除子分组“' + escHtml(folder.name || '') + '”吗？</div>');
        var actions = [
            { label: '取消', className: 'h-8 px-3 rounded-md text-sm border border-gray-300 text-gray-700 hover:bg-gray-50', onClick: closeDialog },
            {
                label: hasInnerScenes ? '删除' : '删除',
                className: 'h-8 px-3 rounded-md text-sm bg-red-600 text-white hover:bg-red-700',
                onClick: function() {
                    closeDialog();
                    applyFolderDeletionAndRefresh({
                        mutate: function() {
                            if (isRoot) {
                                var deleteIds = {};
                                deleteIds[folderId] = true;
                                getChildren(folderId).forEach(function(item) {
                                    deleteIds[item.id] = true;
                                });
                                folderState.folders = folderState.folders.filter(function(item) {
                                    return !deleteIds[String(item.id || '')];
                                });
                                folderState.scenes = (folderState.scenes || []).filter(function(scene) {
                                    return !deleteIds[String(scene && scene.folderId || '')];
                                });
                                var fallbackRoot = findDefaultRootFallback(folderId);
                                if (fallbackRoot) {
                                    folderState.activeRootId = String(fallbackRoot.id || '');
                                    folderState.activeFolderId = '';
                                }
                            } else {
                                var parentId = String(folder.parentId || '');
                                folderState.folders = folderState.folders.filter(function(item) {
                                    return String(item.id || '') !== String(folderId);
                                });
                                folderState.scenes = (folderState.scenes || []).filter(function(scene) {
                                    return String(scene && scene.folderId || '') !== String(folderId);
                                });
                                folderState.activeRootId = parentId;
                                if (String(folderState.activeFolderId || '') === String(folderId)) {
                                    folderState.activeFolderId = '';
                                }
                            }
                        }
                    });
                }
            }
        ];
        if (hasInnerScenes) {
            actions.push({
                label: isRoot ? '迁移到默认分组' : '迁移',
                className: 'h-8 px-3 rounded-md text-sm bg-primary text-white hover:bg-primary/90',
                onClick: function() {
                    closeDialog();
                    applyFolderDeletionAndRefresh({
                        mutate: function() {
                            if (isRoot) {
                                var moveTargetRoot = findDefaultRootFallback(folderId);
                                if (!moveTargetRoot) {
                                    showProjectSavedToast('至少保留一个分组', 'error');
                                    return;
                                }
                                var moveIds = {};
                                moveIds[folderId] = true;
                                getChildren(folderId).forEach(function(item) {
                                    moveIds[item.id] = true;
                                });
                                var targetRootId = String(moveTargetRoot.id || '');
                                var targetChildren = getChildren(targetRootId);
                                var targetSceneFolderId = targetChildren.length ? String(targetChildren[0].id || '') : targetRootId;
                                folderState.scenes = (folderState.scenes || []).map(function(scene) {
                                    if (moveIds[String(scene && scene.folderId || '')]) {
                                        scene.folderId = targetSceneFolderId;
                                    }
                                    return scene;
                                });
                                folderState.folders = folderState.folders.filter(function(item) {
                                    return !moveIds[String(item.id || '')];
                                });
                                setActiveFolderById(targetSceneFolderId);
                            } else {
                                var parentRootId = String(folder.parentId || '');
                                var firstChildTargetId = getFirstChildTransferTargetForDeletedChild(parentRootId, folderId);
                                var childMoveTargetId = firstChildTargetId || parentRootId;
                                folderState.scenes = (folderState.scenes || []).map(function(scene) {
                                    if (String(scene && scene.folderId || '') === String(folderId)) {
                                        scene.folderId = childMoveTargetId;
                                    }
                                    return scene;
                                });
                                folderState.folders = folderState.folders.filter(function(item) {
                                    return String(item.id || '') !== String(folderId);
                                });
                                setActiveFolderById(childMoveTargetId);
                            }
                        }
                    });
                }
            });
        }
        openDialog({
            title: '删除分组',
            bodyHtml: bodyHtml,
            actions: actions
        });
    }

    window.panoramaEditorCreateRootFolder = function() {
        openInputDialog({
            title: '新建分组',
            label: '分组名称',
            placeholder: '请输入分组名称',
            defaultValue: '',
            emptyMessage: '请输入分组名称',
            onSubmit: function(value) {
                if (folderNameExists(value, null, '')) {
                    showProjectSavedToast('同级分组名称不能重复', 'error');
                    return;
                }
                var rootId = makeId('root');
                folderState.folders.push({ id: rootId, name: value, parentId: null });
                folderState.activeRootId = rootId;
                folderState.activeFolderId = '';
                saveFolderState();
                renderFolderTabs();
                renderSceneList();
                showProjectHintToast('分组已创建', 'success');
            }
        });
    };

    window.panoramaEditorCreateChildFolder = function() {
        ensureActiveFolder();
        var parentId = folderState.activeRootId;
        openInputDialog({
            title: '新建子分组',
            label: '子分组名称',
            placeholder: '请输入子分组名称',
            defaultValue: '',
            emptyMessage: '请输入子分组名称',
            onSubmit: function(value) {
                if (folderNameExists(value, parentId, '')) {
                    showProjectSavedToast('同级分组名称不能重复', 'error');
                    return;
                }
                var hadChildren = getChildren(parentId).length > 0;
                var childId = makeId('child');
                folderState.folders.push({ id: childId, name: value, parentId: parentId });
                var moved = 0;
                if (!hadChildren) {
                    folderState.scenes = (folderState.scenes || []).map(function(scene) {
                        if (String(scene && scene.folderId || '') === String(parentId)) {
                            scene.folderId = childId;
                            moved += 1;
                        }
                        return scene;
                    });
                    folderState.activeFolderId = childId;
                } else {
                    folderState.activeFolderId = childId;
                }
                saveFolderState();
                renderFolderTabs();
                renderSceneList();
                if (moved > 0) {
                    showProjectHintToast('子分组已创建，已自动迁移' + moved + '个全景图', 'success');
                } else {
                    showProjectHintToast('子分组已创建', 'success');
                }
            }
        });
    };

    menuEl.querySelectorAll('[data-folder-action]').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            var action = this.getAttribute('data-folder-action');
            var folderId = String(menuEl.dataset.folderId || '');
            var level = String(menuEl.dataset.folderLevel || '');
            closeFolderMenu();
            if (!folderId || !level) return;
            if (action === 'rename') renameFolder(folderId);
            if (action === 'delete') deleteFolder(folderId, level);
        });
    });

    var closeEditorMenusOnPointerOutside = function(e) {
        if (isTargetInsideAnyEditorMenu(e.target)) return;
        closeAllEditorMenus();
    };
    document.addEventListener('pointerdown', closeEditorMenusOnPointerOutside, true);
    document.addEventListener('contextmenu', closeEditorMenusOnPointerOutside, true);
    document.addEventListener('mousedown', function(e) {
        if (e.button !== 0) return;
        if (e.ctrlKey || e.metaKey || e.shiftKey) return;
        if (!e.target.closest('#panorama-editor-scene-section')) return;
        if (e.target.closest('[data-scene-card], [data-scene-menu], [data-scene-menu-trigger], [data-scene-action], #panorama-editor-scene-batch-delete')) return;
        if (!getSelectedSceneIdsInActiveFolder().length) return;
        setSelectedSceneIds([]);
        lastSceneSelectionAnchorId = '';
    });

    document.addEventListener('mouseover', function(e) {
        var trigger = e.target.closest('[data-editor-tooltip]');
        if (trigger) {
            showTooltipFor(trigger);
        } else {
            hideTooltip();
        }
    });
    document.addEventListener('mouseout', function(e) {
        var from = e.target.closest('[data-editor-tooltip]');
        if (!from) return;
        var to = e.relatedTarget && e.relatedTarget.closest ? e.relatedTarget.closest('[data-editor-tooltip]') : null;
        if (to === from) return;
        if (!to) hideTooltip();
    });
    document.addEventListener('scroll', hideTooltip, true);

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeFolderMenu();
            closeDialog();
            hideTooltip();
            window.closePanoramaScenePicker();
        }
    });

    if (dialogCloseBtn) {
        dialogCloseBtn.addEventListener('click', closeDialog);
    }
    if (dialogOverlay) {
        dialogOverlay.addEventListener('click', function(e) {
            if (e.target === dialogOverlay && dialogOverlay.getAttribute('data-close-on-backdrop') === '1') {
                closeDialog();
            }
        });
    }
    if (pickerOverlay) {
        pickerOverlay.addEventListener('click', function(e) {
            if (e.target === pickerOverlay) {
                window.closePanoramaScenePicker();
            }
        });
    }

    window.panoramaEditorActionHint = function(name) {
        showProjectSavedToast(name + '功能开发中', 'info');
    };

