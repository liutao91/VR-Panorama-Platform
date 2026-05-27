    function openMusicTrackSceneModal() {
        if (!editingMusicTrackId) return;
        hotspotSceneModalMode = 'music';
        openHotspotTargetSceneModal();
    }

    function closeHotspotTargetSceneModal() {
        if (!hotspotSceneModalEl || !hotspotSceneModalPanelEl) return;
        if (hotspotSceneModalMode === 'music') {
            commitMusicFormToTrack({ render: true, sync: true });
        }
        hotspotSceneModalVisible = false;
        hotspotSceneModalEl.classList.remove('opacity-100');
        hotspotSceneModalPanelEl.classList.remove('opacity-100', 'scale-100');
        hotspotSceneModalPanelEl.classList.add('opacity-0', 'scale-95');
        setTimeout(function() {
            if (hotspotSceneModalVisible) return;
            hotspotSceneModalEl.classList.add('hidden');
            hotspotSceneModalEl.classList.remove('flex');
            hotspotSceneModalEl.setAttribute('aria-hidden', 'true');
        }, 220);
    }

    function makeSceneKey(sceneId, folderId) {
        return String(sceneId || '').trim() + '|' + String(folderId || '').trim();
    }

    function parseMusicTargetScenesInput(raw) {
        var result = [];
        if (!raw) return result;
        try {
            var parsed = JSON.parse(String(raw || '[]'));
            if (!Array.isArray(parsed)) return result;
            parsed.forEach(function(item) {
                var normalized = normalizeMusicTrackSceneRef(item);
                if (normalized) result.push(normalized);
            });
        } catch (e) {}
        return result;
    }

    function writeMusicTargetScenesInput(list) {
        if (!musicTargetScenesEl) return;
        var normalized = Array.isArray(list) ? list.map(function(item) {
            return normalizeMusicTrackSceneRef(item);
        }).filter(Boolean) : [];
        musicTargetScenesEl.value = JSON.stringify(normalized);
    }

    function getMusicTrackById(trackId) {
        var id = String(trackId || '').trim();
        if (!id || !Array.isArray(folderState.musicTracks)) return null;
        return folderState.musicTracks.find(function(track) {
            return String(track && track.id || '') === id;
        }) || null;
    }

    function getMusicTrackSceneUsageMap(excludeTrackId) {
        var map = {};
        var skipId = String(excludeTrackId || '').trim();
        (folderState.musicTracks || []).forEach(function(track) {
            var trackId = String(track && track.id || '').trim();
            if (!trackId || (skipId && trackId === skipId)) return;
            (track.targetScenes || []).forEach(function(sceneRef) {
                var key = makeSceneKey(sceneRef.id, sceneRef.folderId);
                if (!key || map[key]) return;
                map[key] = trackId;
            });
        });
        return map;
    }

    function getSceneAppliedMusicNames(sceneId, folderId) {
        var sid = String(sceneId || '').trim();
        var fid = String(folderId || '').trim();
        if (!sid || !fid) return [];
        var names = [];
        (folderState.musicTracks || []).forEach(function(track) {
            var matched = false;
            (track && track.targetScenes || []).forEach(function(sceneRef) {
                if (matched) return;
                if (String(sceneRef && sceneRef.id || '').trim() !== sid) return;
                if (String(sceneRef && sceneRef.folderId || '').trim() !== fid) return;
                matched = true;
            });
            if (!matched) return;
            var name = getMusicTrackDisplayName(track);
            if (name && names.indexOf(name) < 0) {
                names.push(name);
            }
        });
        return names;
    }

    function ensureMusicTracksState() {
        if (typeof folderState.musicAutoplay !== 'boolean') {
            folderState.musicAutoplay = true;
        }
        var tracks = normalizeMusicTracks(folderState.musicTracks);
        var validScenes = {};
        (folderState.scenes || []).forEach(function(scene) {
            var key = makeSceneKey(scene && scene.id, scene && scene.folderId);
            if (key) validScenes[key] = true;
        });
        var usedSceneOwner = {};
        tracks.forEach(function(track, idx) {
            if (!String(track.name || '').trim()) {
                track.name = '音乐' + (idx + 1);
            }
            var nextScenes = [];
            var localUsed = {};
            (track.targetScenes || []).forEach(function(sceneRef) {
                var normalized = normalizeMusicTrackSceneRef(sceneRef);
                if (!normalized) return;
                var key = makeSceneKey(normalized.id, normalized.folderId);
                if (!validScenes[key]) return;
                if (localUsed[key]) return;
                if (usedSceneOwner[key] && usedSceneOwner[key] !== track.id) return;
                localUsed[key] = true;
                usedSceneOwner[key] = track.id;
                nextScenes.push(normalized);
            });
            track.targetScenes = nextScenes;
        });
        folderState.musicTracks = tracks;
    }

    function isGlobalMusicAutoplayEnabled() {
        return folderState.musicAutoplay !== false;
    }

    function setGlobalMusicAutoplay(enabled) {
        folderState.musicAutoplay = !!enabled;
    }

    function getMusicTrackDisplayName(track) {
        var name = String(track && track.name || '').trim();
        if (name) return name;
        var sourceName = String(track && track.audioName || '').trim();
        if (sourceName) return sourceName;
        return '未命名音乐';
    }

    function getMusicTrackThumb(track) {
        var thumb = String(track && track.thumb || '').trim();
        if (thumb) return thumb;
        return '';
    }

    function getMusicTrackCoverSource(track) {
        var coverSource = String(track && (track.coverSource || track.thumbSource) || '').trim();
        if (coverSource) return coverSource;
        return String(track && track.audioUrl || '').trim();
    }

    function extractPanoramaMusicCover(src) {
        if (typeof window.extractAudioCover === 'function') {
            return window.extractAudioCover(src);
        }
        return Promise.resolve('');
    }

    var musicThumbEnsurePromiseMap = {};
    var musicPreviewAudioEl = null;
    var musicPreviewTrackId = '';
    function ensureMusicPreviewAudioElement() {
        if (musicPreviewAudioEl) return musicPreviewAudioEl;
        var audio = new Audio();
        audio.preload = 'none';
        audio.addEventListener('ended', function() {
            musicPreviewTrackId = '';
            renderMusicList();
        });
        audio.addEventListener('pause', function() {
            if (musicPreviewTrackId && audio.currentTime > 0 && !audio.ended) return;
            if (!audio.ended) {
                musicPreviewTrackId = '';
                renderMusicList();
            }
        });
        musicPreviewAudioEl = audio;
        return audio;
    }

    function stopMusicPreviewPlayback(options) {
        var audio = ensureMusicPreviewAudioElement();
        var opts = options || {};
        if (!audio) return;
        try {
            audio.pause();
            audio.currentTime = 0;
        } catch (e) {}
        musicPreviewTrackId = '';
        if (opts.render !== false) {
            renderMusicList();
        }
    }

    function toggleMusicTrackPreview(trackId) {
        var track = getMusicTrackById(trackId);
        if (!track) return;
        var audioUrl = String(track.audioUrl || '').trim();
        if (!audioUrl) return;
        var audio = ensureMusicPreviewAudioElement();
        if (!audio) return;
        var currentSrc = String(audio.getAttribute('src') || '').trim();
        var sameTrack = String(musicPreviewTrackId || '') === String(trackId || '');
        if (sameTrack && !audio.paused) {
            try { audio.pause(); } catch (e) {}
            musicPreviewTrackId = '';
            renderMusicList();
            return;
        }
        if (currentSrc !== audioUrl) {
            audio.setAttribute('src', audioUrl);
            try { audio.load(); } catch (e) {}
        }
        musicPreviewTrackId = String(trackId || '');
        renderMusicList();
        var playTask = audio.play();
        if (playTask && typeof playTask.catch === 'function') {
            playTask.catch(function() {
                musicPreviewTrackId = '';
                renderMusicList();
            });
        }
    }

    function ensureMusicTrackThumb(track, options) {
        var source = track || {};
        var thumb = getMusicTrackThumb(source);
        if (thumb) return Promise.resolve(thumb);
        var audioUrl = String(source.audioUrl || '').trim();
        if (!audioUrl) return Promise.resolve('');
        var coverSource = getMusicTrackCoverSource(source);
        if (!coverSource) return Promise.resolve('');
        if (!String(source.coverSource || '').trim()) {
            source.coverSource = coverSource;
        }
        var key = String(source.id || '') + '|' + coverSource;
        if (musicThumbEnsurePromiseMap[key]) {
            return musicThumbEnsurePromiseMap[key];
        }
        var opts = options || {};
        var task = extractPanoramaMusicCover(coverSource).then(function(url) {
            if (!url) return '';
            source.thumb = url;
            if (musicDraftTrack && String(musicDraftTrack.id || '') === String(source.id || '') && String(musicDraftTrack.audioUrl || '') === audioUrl) {
                musicDraftTrack.thumb = url;
                if (!String(musicDraftTrack.coverSource || '').trim()) {
                    musicDraftTrack.coverSource = coverSource;
                }
            }
            var savedTrack = getMusicTrackById(source.id);
            if (savedTrack && String(savedTrack.audioUrl || '') === audioUrl) {
                savedTrack.thumb = url;
                if (!String(savedTrack.coverSource || '').trim()) {
                    savedTrack.coverSource = coverSource;
                }
            }
            if (opts.renderPreview !== false && editingMusicTrackId && String(editingMusicTrackId) === String(source.id || '')) {
                renderMusicAudioPreview(savedTrack || source);
            }
            if (opts.renderList !== false) {
                renderMusicList();
            }
            return url;
        }).finally(function() {
            delete musicThumbEnsurePromiseMap[key];
        });
        musicThumbEnsurePromiseMap[key] = task;
        return task;
    }

    function renderMusicSceneSummary(track) {
        var source = track || musicDraftTrack;
        var refs = source ? (source.targetScenes || []) : [];
        
        if (musicSceneSummaryEl) {
            if (refs.length) {
                musicSceneSummaryEl.classList.remove('hidden');
                var html = '';
                refs.forEach(function(ref) {
                    var scene = (folderState.scenes || []).find(function(item) {
                        return String(item && item.id || '') === String(ref.id || '')
                            && String(item && item.folderId || '') === String(ref.folderId || '');
                    }) || null;
                    
                    var thumb = getHotspotTargetScenePreviewThumb(scene);
                    var name = scene ? (getSceneDisplayNameById(scene.id) || ('场景 #' + scene.id)) : '未知场景';
                    
                    html += '<div class="flex items-center gap-2 p-1.5 rounded-md border border-gray-100 bg-white">';
                    html += '  <div class="w-10 h-10 rounded overflow-hidden bg-gray-50 shrink-0 border border-gray-100">';
                    if (thumb) {
                        html += '    <img src="' + escHtml(thumb) + '" class="w-full h-full object-cover" draggable="false">';
                    } else {
                        html += '    <div class="w-full h-full flex items-center justify-center text-gray-300"><i class="fa-solid fa-image text-xs"></i></div>';
                    }
                    html += '  </div>';
                    html += '  <div class="flex-1 min-w-0">';
                    html += '    <div class="text-[11px] font-medium text-gray-700 truncate">' + escHtml(name) + '</div>';
                    html += '  </div>';
                    html += '  <button type="button" class="w-6 h-6 rounded text-gray-400 hover:text-red-500 hover:bg-red-50 transition-colors" data-music-remove-scene-id="' + escHtml(ref.id) + '" data-music-remove-scene-folder="' + escHtml(ref.folderId) + '"><i class="fa-solid fa-xmark"></i></button>';
                    html += '</div>';
                });
                musicSceneSummaryEl.innerHTML = html;
                
                musicSceneSummaryEl.querySelectorAll('[data-music-remove-scene-id]').forEach(function(btn) {
                    btn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        var sid = this.getAttribute('data-music-remove-scene-id');
                        var fid = this.getAttribute('data-music-remove-scene-folder');
                        if (musicDraftTrack && Array.isArray(musicDraftTrack.targetScenes)) {
                            musicDraftTrack.targetScenes = musicDraftTrack.targetScenes.filter(function(r) {
                                return !(String(r.id) === sid && String(r.folderId) === fid);
                            });
                            writeMusicTargetScenesInput(musicDraftTrack.targetScenes);
                            renderMusicSceneSummary();
                        }
                    });
                });
            } else {
                musicSceneSummaryEl.classList.add('hidden');
                musicSceneSummaryEl.innerHTML = '';
            }
        }
        
        if (musicScenePickerEmptyEl) {
            musicScenePickerEmptyEl.classList.toggle('hidden', refs.length > 0);
        }
        if (musicSceneSummaryWrapEl) {
            musicSceneSummaryWrapEl.classList.toggle('hidden', refs.length <= 0);
        }
    }

    function syncMusicAudioThumbPreview(thumb) {
        if (!musicAudioThumbEl) return;
        if (thumb) {
            musicAudioThumbEl.src = thumb;
            musicAudioThumbEl.classList.remove('hidden');
            return;
        }
        musicAudioThumbEl.src = '';
        musicAudioThumbEl.classList.add('hidden');
    }

    function syncMusicAudioTextLayout(hasThumb) {
        if (musicAudioPickerTextEl) {
            musicAudioPickerTextEl.classList.toggle('text-left', !!hasThumb);
            musicAudioPickerTextEl.classList.toggle('text-center', !hasThumb);
        }
        if (musicAudioPreviewWrapEl) {
            musicAudioPreviewWrapEl.classList.toggle('flex-1', !!hasThumb);
            musicAudioPreviewWrapEl.classList.toggle('ml-3', !!hasThumb);
            musicAudioPreviewWrapEl.classList.toggle('w-full', !hasThumb);
            musicAudioPreviewWrapEl.classList.toggle('justify-center', !hasThumb);
        }
    }

    function renderMusicAudioPreview(track) {
        var source = track || musicDraftTrack || {};
        var thumb = getMusicTrackThumb(source);
        var hasAudio = !!String(source.audioUrl || '').trim();
        var coverSource = getMusicTrackCoverSource(source);
        if (!String(source.coverSource || '').trim() && coverSource) {
            source.coverSource = coverSource;
        }
        if (!thumb && hasAudio) {
            ensureMusicTrackThumb(source);
        }
        
        if (musicAudioUrlEl) musicAudioUrlEl.value = String(source.audioUrl || '');
        if (musicAudioNameEl) musicAudioNameEl.value = String(source.audioName || '');
        syncMusicAudioThumbPreview(thumb);
        
        if (musicAudioPickerTextEl) {
            var audioText = String(source.audioName || '').trim();
            var displayName = audioText;
            musicAudioPickerTextEl.textContent = displayName || '请选择音乐';
        }
        syncMusicAudioTextLayout(!!thumb);
        
        if (musicAudioHoverActionsEl) {
            musicAudioHoverActionsEl.classList.toggle('hidden', !hasAudio);
            musicAudioHoverActionsEl.classList.toggle('flex', hasAudio);
        }
    }

    function setMusicPropsVisible(visible) {
        if (!musicSubpanelsEl) return;
        musicSubpanelsEl.classList.toggle('hidden', !visible);
        if (!visible) {
            musicDraftTrack = null;
            editingMusicTrackId = '';
            renderMusicList();
            syncMusicDraftToViewerFrame(true);
        }
    }

    function buildTrackSceneBadge(track) {
        var count = Array.isArray(track && track.targetScenes) ? track.targetScenes.length : 0;
        if (count <= 0) return '未分配场景';
        return '覆盖 ' + count + ' 个场景';
    }

    function renderMusicList() {
        if (currentEditorTab !== 'music') return;
        ensureMusicTracksState();
        if (!musicListEl) return;
        var tracks = Array.isArray(folderState.musicTracks) ? folderState.musicTracks : [];
        tracks.forEach(function(track) {
            var coverSource = getMusicTrackCoverSource(track);
            if (coverSource && !String(track.coverSource || '').trim()) {
                track.coverSource = coverSource;
            }
            if (!getMusicTrackThumb(track) && String(track && track.audioUrl || '').trim()) {
                ensureMusicTrackThumb(track);
            }
        });
        var keyword = String(musicSearchEl ? musicSearchEl.value : '').trim().toLowerCase();
        
        var filtered = tracks.filter(function(track) {
            if (!keyword) return true;
            var title = getMusicTrackDisplayName(track).toLowerCase();
            var audioName = String(track.audioName || '').toLowerCase();
            return title.indexOf(keyword) >= 0 || audioName.indexOf(keyword) >= 0;
        });

        if (!filtered.length) {
            musicListEl.innerHTML = '';
            if (musicEmptyEl) {
                musicEmptyEl.textContent = keyword ? '没有匹配的音乐' : '尚未添加背景音乐';
                musicEmptyEl.classList.remove('hidden');
            }
            return;
        }
        
        if (musicEmptyEl) musicEmptyEl.classList.add('hidden');
        var canDragSort = !keyword && filtered.length > 1;
        
        var html = '';
        filtered.forEach(function(track) {
            var trackId = String(track && track.id || '');
            var thumb = getMusicTrackThumb(track);
            var baseTitle = getMusicTrackDisplayName(track);
            var audioName = String(track && track.audioName || '').trim();
            var titleText = baseTitle;
            if (audioName && audioName !== baseTitle) {
                titleText += ' - ' + audioName;
            }
            var title = escHtml(titleText);
            var badge = escHtml(buildTrackSceneBadge(track));
            var previewReady = !!String(track && track.audioUrl || '').trim();
            var previewPlaying = previewReady && String(musicPreviewTrackId || '') === trackId;
            html += '<div role="button" tabindex="0" class="' + buildEditorListCardClass(canDragSort) + '" data-music-track-card="' + escHtml(trackId) + '"' + (canDragSort ? ' draggable="true"' : '') + '>';
            html += '  <div class="flex items-center gap-1.5">';
            html += '    <div class="group relative w-8 h-8 rounded shrink-0 text-gray-400 overflow-hidden flex items-center justify-center bg-gray-100/70" data-music-track-cover="' + escHtml(trackId) + '">';
            if (thumb) {
                html += '      <img src="' + escHtml(thumb) + '" class="w-full h-full object-cover" draggable="false">';
            } else {
                html += '      <i class="fa-solid fa-music text-xs text-gray-400"></i>';
            }
            if (previewReady) {
                html += '      <button type="button" class="absolute inset-0 flex items-center justify-center bg-black/35 text-white opacity-0 group-hover:opacity-100 transition-opacity" data-music-track-action="preview" data-music-track-id="' + escHtml(trackId) + '" title="' + (previewPlaying ? '暂停预览' : '播放预览') + '">';
                html += '        <i class="fa-solid ' + (previewPlaying ? 'fa-pause' : 'fa-play') + ' text-[10px]"></i>';
                html += '      </button>';
            }
            html += '    </div>';
            html += '    <div class="flex-1 min-w-0 pointer-events-none">';
            html += '      <div class="text-sm font-semibold text-gray-800 truncate">' + title + '</div>';
            html += '      <div class="text-xs text-gray-500 truncate mt-0">' + badge + '</div>';
            html += '    </div>';
            html += '    <div class="ml-auto -mr-0.5 flex items-center gap-0.5">';
            html += '      <button type="button" class="w-6 h-6 rounded text-blue-500 hover:bg-blue-50 text-[11px]" data-music-track-action="edit" data-music-track-id="' + escHtml(trackId) + '"><i class="fa-solid fa-pen-to-square"></i></button>';
            html += '      <button type="button" class="w-6 h-6 rounded text-red-500 hover:bg-red-50 text-[11px]" data-music-track-action="delete" data-music-track-id="' + escHtml(trackId) + '"><i class="fa-solid fa-trash"></i></button>';
            html += '    </div>';
            html += '  </div>';
            html += '</div>';
        });
        
        musicListEl.innerHTML = html;
        if (canDragSort) {
            initMusicTrackDragSort();
        }
        musicListEl.querySelectorAll('[data-music-track-card]').forEach(function(card) {
            card.addEventListener('click', function() {
                if (Date.now() < suppressHotspotClickUntil) return;
                openMusicTrackEditor(this.getAttribute('data-music-track-card'));
            });
            card.addEventListener('keydown', function(event) {
                if (event.key !== 'Enter' && event.key !== ' ') return;
                event.preventDefault();
                openMusicTrackEditor(this.getAttribute('data-music-track-card'));
            });
        });
        musicListEl.querySelectorAll('[data-music-track-action="edit"]').forEach(function(btn) {
            btn.addEventListener('click', function(event) {
                event.stopPropagation();
                openMusicTrackEditor(this.getAttribute('data-music-track-id'));
            });
        });
        musicListEl.querySelectorAll('[data-music-track-action="preview"]').forEach(function(btn) {
            btn.addEventListener('click', function(event) {
                event.stopPropagation();
                toggleMusicTrackPreview(this.getAttribute('data-music-track-id'));
            });
        });
        musicListEl.querySelectorAll('[data-music-track-action="delete"]').forEach(function(btn) {
            btn.addEventListener('click', function(event) {
                event.stopPropagation();
                removeMusicTrack(this.getAttribute('data-music-track-id'));
            });
        });
    }

    function scheduleRenderMusicList() {
        if (musicSearchDebounceTimer) {
            clearTimeout(musicSearchDebounceTimer);
        }
        musicSearchDebounceTimer = setTimeout(function() {
            renderMusicList();
        }, 150);
    }

    function syncMusicVolumeText() {
        if (!musicVolumeTextEl || !musicVolumeEl) return;
        var num = Math.max(0, Math.min(100, Number(musicVolumeEl.value || 0)));
        musicVolumeTextEl.textContent = Math.round(num) + '%';
    }

    function applyMusicTrackToForm(track) {
        if (!track) return;
        editingMusicTrackId = String(track.id || '');
        musicDraftTrack = JSON.parse(JSON.stringify(track));
        
        if (musicNameEl) musicNameEl.value = String(track.name || '');
        if (musicLoopEl) musicLoopEl.checked = track.loop !== false;
        if (musicVolumeEl) musicVolumeEl.value = String(Number(track.volume || 80));
        syncMusicVolumeText();
        writeMusicTargetScenesInput(track.targetScenes || []);
        renderMusicAudioPreview(track);
        renderMusicSceneSummary(track);
        setMusicPropsVisible(true);
    }

    function commitMusicFormToTrack(options) {
        if (!musicDraftTrack) return false;
        var opts = options || {};
        
        musicDraftTrack.name = String(musicNameEl ? musicNameEl.value : musicDraftTrack.name).trim();
        musicDraftTrack.audioUrl = String(musicAudioUrlEl ? musicAudioUrlEl.value : musicDraftTrack.audioUrl).trim();
        musicDraftTrack.audioName = String(musicAudioNameEl ? musicAudioNameEl.value : musicDraftTrack.audioName).trim();
        musicDraftTrack.loop = !!(musicLoopEl ? musicLoopEl.checked : musicDraftTrack.loop);
        
        var volume = Number(musicVolumeEl ? musicVolumeEl.value : musicDraftTrack.volume);
        if (!Number.isFinite(volume)) volume = 80;
        musicDraftTrack.volume = Math.max(0, Math.min(100, Math.round(volume)));
        
        var selectedRefs = parseMusicTargetScenesInput(musicTargetScenesEl ? musicTargetScenesEl.value : '[]');
        var selectedMap = {};
        var usage = getMusicTrackSceneUsageMap(musicDraftTrack.id);
        var assigned = [];
        selectedRefs.forEach(function(ref) {
            var key = makeSceneKey(ref.id, ref.folderId);
            if (!key || selectedMap[key]) return;
            if (usage[key]) return;
            selectedMap[key] = true;
            assigned.push(ref);
        });
        musicDraftTrack.targetScenes = assigned;
        
        if (opts.render !== false) {
            renderMusicSceneSummary(musicDraftTrack);
            renderMusicAudioPreview(musicDraftTrack);
        }
        return true;
    }

    function addMusicTrack() {
        ensureMusicTracksState();
        var nextIdx = (folderState.musicTracks || []).length + 1;
        var track = normalizeMusicTrack({
            id: makeId('music'),
            name: '音乐' + nextIdx,
            audioUrl: '',
            audioName: '',
            thumb: '',
            coverSource: '',
            loop: true,
            volume: 80,
            targetScenes: []
        }, nextIdx);
        applyMusicTrackToForm(track);
    }

    function saveMusicDraft() {
        if (!musicDraftTrack) return;
        commitMusicFormToTrack({ render: false });
        var audioUrl = String(musicDraftTrack.audioUrl || '').trim();
        var targetScenes = Array.isArray(musicDraftTrack.targetScenes) ? musicDraftTrack.targetScenes : [];
        if (!audioUrl) {
            showProjectHintToast('请选择音频素材后再确定', 'error');
            if (musicAudioPickerEl && typeof musicAudioPickerEl.focus === 'function') {
                try { musicAudioPickerEl.focus(); } catch (e) {}
            }
            return;
        }
        if (!targetScenes.length) {
            showProjectHintToast('请选择应用场景后再确定', 'error');
            if (musicScenePickerEl && typeof musicScenePickerEl.focus === 'function') {
                try { musicScenePickerEl.focus(); } catch (e) {}
            }
            return;
        }
        
        var tracks = folderState.musicTracks || [];
        var index = tracks.findIndex(function(t) { return String(t.id) === String(musicDraftTrack.id); });
        
        if (index >= 0) {
            tracks[index] = JSON.parse(JSON.stringify(musicDraftTrack));
        } else {
            tracks.push(JSON.parse(JSON.stringify(musicDraftTrack)));
        }
        
        folderState.musicTracks = tracks;
        saveFolderState();
        syncMusicDraftToViewerFrame(true);
        setMusicPropsVisible(false);
        showProjectHintToast('背景音乐已保存，保存项目后生效', 'success');
    }

    function removeMusicTrack(trackId) {
        var id = String(trackId || '').trim();
        if (!id) return;
        var track = getMusicTrackById(id);
        if (!track) return;
        openConfirmDialog({
            title: '删除音乐',
            message: '确认删除“' + getMusicTrackDisplayName(track) + '”？',
            danger: true,
            onConfirm: function() {
                if (String(musicPreviewTrackId || '') === id) {
                    stopMusicPreviewPlayback({ render: false });
                }
                folderState.musicTracks = (folderState.musicTracks || []).filter(function(item) {
                    return String(item && item.id || '') !== id;
                });
                if (editingMusicTrackId === id) {
                    setMusicPropsVisible(false);
                } else {
                    renderMusicList();
                }
                saveFolderState();
                syncMusicDraftToViewerFrame(true);
            }
        });
    }

    function openMusicTrackEditor(trackId) {
        var track = getMusicTrackById(trackId);
        if (!track) return;
        applyMusicTrackToForm(track);
    }

    function getMusicScenesInFolder(folderId) {
        return getScenesByFolderId(folderId);
    }

    function getMusicModalRootFolders() {
        return getSceneModalRootFoldersByGetter(getMusicScenesInFolder);
    }

    function getMusicModalChildren(rootId) {
        return getSceneModalChildrenByGetter(rootId, getMusicScenesInFolder);
    }

    function syncMusicSceneModalState() {
        syncSceneModalStateByResolvers(getMusicModalRootFolders, getMusicModalChildren);
    }

    function initMusicSceneModalState() {
        var selectedRefs = parseMusicTargetScenesInput(musicTargetScenesEl ? musicTargetScenesEl.value : '[]');
        var selected = selectedRefs[0] || null;
        var selectedFolder = selected ? findFolder(String(selected.folderId || '')) : null;
        initSceneModalStateFromFolder(selectedFolder, getMusicModalRootFolders, getMusicModalChildren);
    }

    function renderMusicTargetSceneModal() {
        if (!hotspotSceneRootTabsEl || !hotspotSceneChildTabsEl || !hotspotSceneModalListEl) return;
        syncMusicSceneModalState();
        if (hotspotSceneModalTitleEl) hotspotSceneModalTitleEl.textContent = '选择应用场景';
        if (hotspotSceneModalFooterEl) hotspotSceneModalFooterEl.classList.remove('hidden');
        var roots = getMusicModalRootFolders();
        renderSceneModalTabRows({
            roots: roots,
            getChildren: getMusicModalChildren,
            onChange: renderMusicTargetSceneModal
        });

        var folderId = String(hotspotSceneModalState.childId || hotspotSceneModalState.rootId || '');
        var scenes = getMusicScenesInFolder(folderId);
        var selectedRefs = parseMusicTargetScenesInput(musicTargetScenesEl ? musicTargetScenesEl.value : '');
        var selectedMap = {};
        selectedRefs.forEach(function(ref) {
            selectedMap[makeSceneKey(ref.id, ref.folderId)] = true;
        });
        var usage = getMusicTrackSceneUsageMap(editingMusicTrackId);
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
            var occupiedByTrackId = usage[key];
            var occupiedTrack = occupiedByTrackId ? getMusicTrackById(occupiedByTrackId) : null;
            var isDisabled = !!occupiedTrack;
            var thumbSrc = getHotspotTargetScenePreviewThumb(scene);
            var activeClass = isDisabled
                ? 'border-gray-200 bg-gray-50 opacity-70 cursor-not-allowed'
                : (isSelected
                    ? 'border-blue-400 ring-2 ring-blue-200 bg-blue-50 cursor-pointer'
                    : 'border-gray-200 hover:border-blue-400 hover:bg-blue-50/70 hover:ring-2 hover:ring-blue-200/70 hover:shadow-md hover:-translate-y-0.5 cursor-pointer');
            html += '<button type="button" class="group overflow-hidden rounded-xl border bg-white text-left transition-all duration-150 select-none ' + activeClass + '" data-music-scene-select="' + escHtml(sceneId) + '" data-music-scene-folder="' + escHtml(sceneFolderId) + '" ' + (isDisabled ? 'disabled' : '') + '>';
            html += '  <span class="relative block aspect-square bg-gray-100 overflow-hidden select-none">';
            if (thumbSrc) {
                html += '    <img src="' + escHtml(thumbSrc) + '" alt="" draggable="false" class="w-full h-full object-cover select-none">';
            } else {
                html += '    <span class="flex h-full w-full items-center justify-center text-gray-300 select-none"><i class="fa-solid fa-image text-2xl"></i></span>';
            }
            if (isSelected) {
                html += '    <span class="pointer-events-none absolute top-2 left-2 inline-flex items-center gap-1 rounded-full bg-blue-600 px-2 py-1 text-[11px] font-semibold text-white shadow-sm"><i class="fa-solid fa-check"></i><span>已选择</span></span>';
            } else if (isDisabled) {
                html += '    <span class="pointer-events-none absolute top-2 left-2 inline-flex items-center gap-1 rounded-full bg-amber-600 px-2 py-1 text-[11px] font-semibold text-white shadow-sm"><i class="fa-solid fa-lock"></i><span>已占用</span></span>';
            }
            html += '    <span class="pointer-events-none absolute inset-x-0 bottom-0 px-2 py-1.5 bg-gradient-to-t from-black/70 via-black/40 to-transparent">';
            html += '      <span class="block text-xs font-medium text-white leading-4 break-all line-clamp-2 select-none">' + escHtml(sceneName) + '</span>';
            if (isDisabled && occupiedTrack) {
                html += '      <span class="block text-[10px] text-white/80 leading-4 truncate">已分配给：' + escHtml(getMusicTrackDisplayName(occupiedTrack)) + '</span>';
            }
            html += '    </span>';
            html += '  </span>';
            html += '</button>';
        });
        html += '</div>';
        hotspotSceneModalListEl.innerHTML = html;
        hotspotSceneModalListEl.querySelectorAll('[data-music-scene-select]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                if (this.disabled) return;
                var sid = String(this.getAttribute('data-music-scene-select') || '');
                var fid = String(this.getAttribute('data-music-scene-folder') || '');
                if (!sid || !fid) return;
                var refs = parseMusicTargetScenesInput(musicTargetScenesEl ? musicTargetScenesEl.value : '');
                var key = makeSceneKey(sid, fid);
                var exists = refs.some(function(ref) { return makeSceneKey(ref.id, ref.folderId) === key; });
                var next = exists
                    ? refs.filter(function(ref) { return makeSceneKey(ref.id, ref.folderId) !== key; })
                    : refs.concat([{ id: sid, folderId: fid }]);
                writeMusicTargetScenesInput(next);
                renderMusicSceneSummary(null);
                renderMusicTargetSceneModal();
            });
        });
    }

    function syncMusicDraftToViewerFrame(force) {
        if (typeof panoramaEditorPostToViewer !== 'function') return;
        ensureMusicTracksState();
        var activeScene = getActiveSceneObject();
        var activeSceneId = String(activeScene && activeScene.id || '');
        var activeFolderId = String(activeScene && activeScene.folderId || '');
        
        var tracks = JSON.parse(JSON.stringify(folderState.musicTracks || []));
        if (musicDraftTrack) {
            var draftId = String(musicDraftTrack.id);
            var index = tracks.findIndex(function(t) { return String(t.id) === draftId; });
            if (index >= 0) {
                tracks[index] = musicDraftTrack;
            } else {
                tracks.push(musicDraftTrack);
            }
        }

        var payloadTracks = tracks.map(function(track) {
            return {
                id: String(track.id || ''),
                name: String(track.name || ''),
                audioUrl: String(track.audioUrl || ''),
                audioName: String(track.audioName || ''),
                loop: track.loop !== false,
                volume: Number(track.volume || 80),
                targetScenes: (track.targetScenes || []).map(function(ref) {
                    return { id: String(ref.id || ''), folderId: String(ref.folderId || '') };
                })
            };
        });
        var payloadMusicAutoplay = isGlobalMusicAutoplayEnabled();
        var signature = activeSceneId + '|' + activeFolderId + '|' + String(payloadMusicAutoplay) + '|' + JSON.stringify(payloadTracks);
        if (!force && signature === lastMusicSyncSignature) return;
        lastMusicSyncSignature = signature;
        panoramaEditorPostToViewer({
            type: 'panorama_music_tracks_update',
            musicTracks: payloadTracks,
            musicAutoplay: payloadMusicAutoplay,
            sceneId: activeSceneId,
            folderId: activeFolderId
        });
    }

    function syncMusicPlaybackToViewerFrame() {
        if (!viewerFrameEl || viewerFrameEl.classList.contains('hidden')) return;
        var win = null;
        try {
            win = viewerFrameEl.contentWindow;
        } catch (e) {
            win = null;
        }
        if (!win) return;
        var visible = currentEditorTab === 'music';
        try {
            if (
                win !== window
                && win.panoramaViewerIsReady === true
                && typeof win.panoramaViewerSetEditorMusicPlaybackEnabled === 'function'
            ) {
                win.panoramaViewerSetEditorMusicPlaybackEnabled(visible);
                return;
            }
        } catch (e) {}
        if (typeof win.postMessage !== 'function') return;
        try {
            panoramaEditorPostToViewer({
                type: 'panorama_music_playback_visibility_update',
                visible: visible
            }, { popup: false });
        } catch (e) {}
    }

    function setHotspotPropsVisible(visible) {
        var subpanelsEl = document.getElementById('panorama-editor-hotspot-subpanels');
        if (subpanelsEl) subpanelsEl.classList.toggle('hidden', !visible);
        if (!hotspotPropsEl) return;
    }

    function cancelHotspotEditing() {
        setHotspotPropsVisible(false);
        editingHotspotId = '';
        editingHotspotPose = { yaw: 0, pitch: 0 };
        clearHotspotHighlightInViewer();
        syncHotspotsDraftToViewerFrame(null, true);
    }

    function applyHotspotToForm(hotspot) {
        var item = normalizeSceneHotspot(hotspot || {}, 0);
        editingHotspotId = String(item.id || '');
        editingHotspotPose = {
            yaw: toFiniteNumber(item.yaw, 0),
            pitch: toFiniteNumber(item.pitch, 0)
        };
        if (hotspotNameEl) hotspotNameEl.value = item.name;
        if (hotspotShowNameEl) hotspotShowNameEl.checked = !!item.showName;
        if (hotspotTypeEl) hotspotTypeEl.value = item.type;
        if (hotspotIconEl) hotspotIconEl.value = normalizeHotspotIconClass(item.iconClass);
        if (hotspotIconStyleEl) hotspotIconStyleEl.value = normalizeHotspotIconStyle(item.iconStyle) || '';
        if (hotspotLinkUrlEl) hotspotLinkUrlEl.value = item.linkUrl;
        if (hotspotLinkTargetEl) hotspotLinkTargetEl.value = item.linkTarget;
        if (hotspotInfoTitleEl) hotspotInfoTitleEl.value = item.infoTitle;
        if (hotspotInfoContentEl) hotspotInfoContentEl.value = item.infoContent;
        if (hotspotArticleIdEl) hotspotArticleIdEl.value = item.articleId;
        if (hotspotArticleTitleEl) hotspotArticleTitleEl.value = item.articleTitle;
        if (hotspotArticleTargetEl) hotspotArticleTargetEl.value = item.articleTarget;
        if (hotspotImageSourceEl) hotspotImageSourceEl.value = normalizeHotspotImageSource(item.imageSource);
        if (hotspotImageUrlEl) hotspotImageUrlEl.value = item.imageUrl;
        if (hotspotImageLibraryNameEl) hotspotImageLibraryNameEl.value = String(item.imageLibraryName || '');
        if (hotspotImageLibraryUrlEl) hotspotImageLibraryUrlEl.value = String(item.imageLibraryUrl || '');
        if (hotspotVideoSourceEl) hotspotVideoSourceEl.value = normalizeHotspotVideoSource(item.videoSource);
        if (hotspotVideoUrlEl) hotspotVideoUrlEl.value = item.videoUrl;
        if (hotspotVideoLibraryNameEl) hotspotVideoLibraryNameEl.value = String(item.videoLibraryName || '');
        if (hotspotVideoLibraryUrlEl) hotspotVideoLibraryUrlEl.value = String(item.videoLibraryUrl || '');
        fillHotspotTargetSceneOptions(item.targetSceneId, item.targetSceneFolderId);
        renderHotspotArticlePreview();
        renderHotspotImageLibraryPreview();
        syncHotspotVideoSourceFields();
        syncHotspotImageSourceFields();
        syncHotspotTypeFields();
        renderHotspotIconPreview();
        setHotspotPropsVisible(true);
    }

    function openHotspotEditor(hotspotId) {
        var hotspots = getActiveSceneHotspots();
        var item = hotspots.find(function(h) { return String(h && h.id || '') === String(hotspotId || ''); }) || null;
        if (!item) return;
        applyHotspotToForm(item);
        syncHotspotsDraftToViewerFrame(null, true);
    }

    function focusHotspotInViewer(hotspotId, animatePop) {
        var id = String(hotspotId || '').trim();
        if (!id || !viewerFrameEl || viewerFrameEl.classList.contains('hidden')) return;
        var scene = getActiveSceneObject();
        if (!scene) return;
        try {
            viewerFrameEl.contentWindow.postMessage({
                type: 'panorama_focus_hotspot',
                hotspotId: id,
                sceneId: String(scene.id || ''),
                folderId: String(scene.folderId || ''),
                animatePop: !!animatePop
            }, '*');
        } catch (e) {}
    }

    function clearHotspotHighlightInViewer() {
        if (!viewerFrameEl || viewerFrameEl.classList.contains('hidden')) return;
        try {
            viewerFrameEl.contentWindow.postMessage({
                type: 'panorama_clear_hotspot_focus'
            }, '*');
        } catch (e) {}
    }

    function previewHotspotShowNameInViewer() {
        if (!viewerFrameEl || viewerFrameEl.classList.contains('hidden')) return;
        var hotspotId = String(editingHotspotId || '').trim();
        if (!hotspotId) return;
        var scene = getActiveSceneObject();
        if (!scene) return;
        try {
            viewerFrameEl.contentWindow.postMessage({
                type: 'panorama_hotspot_show_name_preview',
                hotspotId: hotspotId,
                sceneId: String(scene.id || ''),
                folderId: String(scene.folderId || ''),
                showName: !!(hotspotShowNameEl && hotspotShowNameEl.checked)
            }, '*');
        } catch (e) {}
    }

    function requestViewerPose(callback) {
        if (typeof callback !== 'function') return;
        if (!viewerFrameEl || viewerFrameEl.classList.contains('hidden')) {
            callback(null);
            return;
        }
        var nonce = makeId('pose');
        var resolved = false;
        var timer = setTimeout(function() {
            if (resolved) return;
            resolved = true;
            window.removeEventListener('message', onMessage);
            callback(null);
        }, 400);
        function onMessage(event) {
            var payload = event && event.data ? event.data : null;
            if (!payload || payload.type !== 'panorama_view_pose_reply' || String(payload.nonce || '') !== nonce) return;
            if (resolved) return;
            resolved = true;
            clearTimeout(timer);
            window.removeEventListener('message', onMessage);
            callback({
                yaw: toFiniteNumber(payload.yaw, 0),
                pitch: toFiniteNumber(payload.pitch, 0),
                vfov: toFiniteNumber(payload.vfov, 0),
                viewportWidth: Math.max(0, Math.round(toFiniteNumber(payload.viewportWidth, 0))),
                viewportHeight: Math.max(0, Math.round(toFiniteNumber(payload.viewportHeight, 0)))
            });
        }
        window.addEventListener('message', onMessage);
        try {
            viewerFrameEl.contentWindow.postMessage({ type: 'panorama_request_pose', nonce: nonce }, '*');
        } catch (e) {
            clearTimeout(timer);
            window.removeEventListener('message', onMessage);
            callback(null);
        }
    }

    function handleViewerHotspotDrag(payload) {
        if (!payload || typeof payload !== 'object') return;
        var hotspotId = String(payload.hotspotId || '').trim();
        if (!hotspotId) return;
        var scene = getActiveSceneObject();
        if (!scene) return;
        var sceneId = String(payload.sceneId || '').trim();
        var folderId = String(payload.folderId || '').trim();
        if (sceneId !== String(scene.id || '').trim() || folderId !== String(scene.folderId || '').trim()) return;
        var nextYaw = toFiniteNumber(payload.yaw, editingHotspotPose.yaw);
        var nextPitch = toFiniteNumber(payload.pitch, editingHotspotPose.pitch);
        if (hotspotId === String(editingHotspotId || '')) {
            editingHotspotPose = { yaw: nextYaw, pitch: nextPitch };
        }
        var hotspots = ensureSceneHotspots(scene);
        var hotspotIdx = hotspots.findIndex(function(item) {
            return String(item && item.id || '') === hotspotId;
        });
        var persisted = false;
        if (hotspotIdx >= 0) {
            hotspots[hotspotIdx] = normalizeSceneHotspot(Object.assign({}, hotspots[hotspotIdx], {
                yaw: nextYaw,
                pitch: nextPitch
            }), hotspotIdx);
            persisted = true;
        }
        if (payload.type === 'panorama_hotspot_drag_end' && persisted) {
            saveFolderState();
            renderHotspotList();
            renderSceneList();
        }
        if (hotspotId === String(editingHotspotId || '') && payload.type === 'panorama_hotspot_drag_end') {
            syncHotspotsDraftToViewerFrame(scene, true);
        }
    }

    function handleViewerHotspotFocus(payload) {
        if (!payload || typeof payload !== 'object') return;
        var hotspotId = String(payload.hotspotId || '').trim();
        if (!hotspotId) return;
        var sceneId = String(payload.sceneId || '').trim();
        var folderId = String(payload.folderId || '').trim();
        if (!sceneId || !folderId) return;
        var scene = getActiveSceneObject();
        if (!scene || String(scene.id || '') !== sceneId || String(scene.folderId || '') !== folderId) {
            setActiveScene(sceneId);
            scene = getActiveSceneObject();
            if (!scene || String(scene.id || '') !== sceneId) return;
        }
        activateEditorTab('hotspot');
        openHotspotEditor(hotspotId);
    }

    function handleViewerHotspotContextMenu(payload) {
        if (!payload || typeof payload !== 'object') return;
        var hotspotId = String(payload.hotspotId || '').trim();
        if (!hotspotId) return;
        var sceneId = String(payload.sceneId || '').trim();
        var folderId = String(payload.folderId || '').trim();
        if (!sceneId || !folderId) return;
        var scene = getActiveSceneObject();
        if (!scene || String(scene.id || '') !== sceneId || String(scene.folderId || '') !== folderId) {
            setActiveScene(sceneId);
            scene = getActiveSceneObject();
            if (!scene || String(scene.id || '') !== sceneId) return;
        }
        var x = toFiniteNumber(payload.clientX, 0);
        var y = toFiniteNumber(payload.clientY, 0);
        var frameRect = viewerFrameEl ? viewerFrameEl.getBoundingClientRect() : null;
        var point = {
            clientX: frameRect ? (frameRect.left + x) : x,
            clientY: frameRect ? (frameRect.top + y) : y
        };
        openHotspotContextMenu(hotspotId, point);
    }

    function createHotspotDraft() {
        return {
            id: makeId('hotspot'),
            name: '热点' + (getActiveSceneHotspots().length + 1),
            showName: true,
            type: 'scene',
            iconStyle: '',
            yaw: 0,
            pitch: 0,
            linkUrl: '',
            linkTarget: '_blank',
            infoTitle: '',
            infoContent: '',
            articleId: '',
            articleTitle: '',
            articleTarget: '_blank',
            targetSceneId: '',
            targetSceneFolderId: '',
            iconClass: '',
            imageSource: 'url',
            imageUrl: '',
            imageLibraryName: '',
            imageLibraryUrl: '',
            videoSource: 'url',
            videoUrl: '',
            videoLibraryName: '',
            videoLibraryUrl: ''
        };
    }

    function openNewHotspotEditor() {
        var scene = getActiveSceneObject();
        if (!scene) {
            showProjectSavedToast('请先选择一个场景', 'error');
            return;
        }
        var draft = createHotspotDraft();
        requestViewerPose(function(pose) {
            if (pose) {
                draft.yaw = toFiniteNumber(pose.yaw, 0);
                draft.pitch = toFiniteNumber(pose.pitch, 0);
            }
            applyHotspotToForm(draft);
            syncHotspotsDraftToViewerFrame(null, true);
            focusHotspotInViewer(draft.id, true);
        });
    }

    function collectHotspotFormData(skipValidation) {
        var type = hotspotTypeEl ? String(hotspotTypeEl.value || 'scene') : 'scene';
        var imageSource = normalizeHotspotImageSource(hotspotImageSourceEl ? hotspotImageSourceEl.value : '');
        var directImageUrl = String(hotspotImageUrlEl ? hotspotImageUrlEl.value : '').trim();
        var libraryImageUrl = String(hotspotImageLibraryUrlEl ? hotspotImageLibraryUrlEl.value : '').trim();
        var libraryImageName = String(hotspotImageLibraryNameEl ? hotspotImageLibraryNameEl.value : '').trim();
        var videoSource = normalizeHotspotVideoSource(hotspotVideoSourceEl ? hotspotVideoSourceEl.value : '');
        var directVideoUrl = String(hotspotVideoUrlEl ? hotspotVideoUrlEl.value : '').trim();
        var libraryVideoUrl = String(hotspotVideoLibraryUrlEl ? hotspotVideoLibraryUrlEl.value : '').trim();
        var libraryVideoName = String(hotspotVideoLibraryNameEl ? hotspotVideoLibraryNameEl.value : '').trim();
        var normalizedType = normalizeHotspotType(type);
        var keepImageData = normalizedType === 'image';
        var keepVideoData = normalizedType === 'video';
        var keepArticleData = normalizedType === 'article';
        var normalizedImageUrl = keepImageData ? directImageUrl : '';
        var normalizedImageLibraryUrl = keepImageData && imageSource === 'library' ? libraryImageUrl : '';
        var normalizedImageLibraryName = keepImageData && imageSource === 'library' ? libraryImageName : '';
        var normalizedVideoUrl = keepVideoData ? directVideoUrl : '';
        var normalizedVideoLibraryUrl = keepVideoData && videoSource === 'library' ? libraryVideoUrl : '';
        var normalizedVideoLibraryName = keepVideoData && videoSource === 'library' ? libraryVideoName : '';
        var payload = {
            id: String(editingHotspotId || makeId('hotspot')),
            name: String(hotspotNameEl ? hotspotNameEl.value : '').trim() || '未命名热点',
            showName: !!(hotspotShowNameEl && hotspotShowNameEl.checked),
            type: normalizedType,
            iconStyle: normalizeHotspotIconStyle(hotspotIconStyleEl ? hotspotIconStyleEl.value : ''),
            iconClass: normalizeHotspotIconClass(hotspotIconEl ? hotspotIconEl.value : ''),
            yaw: toFiniteNumber(editingHotspotPose.yaw, 0),
            pitch: toFiniteNumber(editingHotspotPose.pitch, 0),
            linkUrl: String(hotspotLinkUrlEl ? hotspotLinkUrlEl.value : '').trim(),
            linkTarget: normalizeHotspotTarget(hotspotLinkTargetEl ? hotspotLinkTargetEl.value : ''),
            infoTitle: String(hotspotInfoTitleEl ? hotspotInfoTitleEl.value : '').trim(),
            infoContent: String(hotspotInfoContentEl ? hotspotInfoContentEl.value : '').trim(),
            articleId: keepArticleData ? String(hotspotArticleIdEl ? hotspotArticleIdEl.value : '').trim() : '',
            articleTitle: keepArticleData ? String(hotspotArticleTitleEl ? hotspotArticleTitleEl.value : '').trim() : '',
            articleTarget: keepArticleData ? normalizeHotspotTarget(hotspotArticleTargetEl ? hotspotArticleTargetEl.value : '') : '_blank',
            targetSceneId: String(hotspotTargetSceneEl ? hotspotTargetSceneEl.value : '').trim(),
            targetSceneFolderId: String(hotspotTargetSceneFolderEl ? hotspotTargetSceneFolderEl.value : '').trim(),
            imageSource: imageSource,
            imageUrl: normalizedImageUrl,
            imageLibraryName: normalizedImageLibraryName,
            imageLibraryUrl: normalizedImageLibraryUrl,
            videoSource: videoSource,
            videoUrl: normalizedVideoUrl,
            videoLibraryName: normalizedVideoLibraryName,
            videoLibraryUrl: normalizedVideoLibraryUrl
        };
        if (skipValidation) return payload;
        if (payload.type === 'link' && !payload.linkUrl) {
            showProjectSavedToast('请输入网页链接', 'error');
            return null;
        }
        if (payload.type === 'article' && !payload.articleId) {
            showProjectSavedToast('请选择文章', 'error');
            return null;
        }
        if (payload.type === 'scene' && !payload.targetSceneId) {
            showProjectSavedToast('请选择目标场景', 'error');
            return null;
        }
        if (payload.type === 'image') {
            if (payload.imageSource === 'library' && !payload.imageLibraryUrl) {
                showProjectSavedToast('请选择我的图片', 'error');
                return null;
            }
            if (payload.imageSource !== 'library' && !payload.imageUrl) {
                showProjectSavedToast('请输入图片地址', 'error');
                return null;
            }
        }
        if (payload.type === 'video') {
            if (payload.videoSource === 'library' && !payload.videoLibraryUrl) {
                showProjectSavedToast('请选择我的视频', 'error');
                return null;
            }
            if (payload.videoSource !== 'library' && !payload.videoUrl) {
                showProjectSavedToast('请输入视频地址', 'error');
                return null;
            }
        }
        return payload;
    }

    function saveHotspotFromForm() {
        var scene = getActiveSceneObject();
        if (!scene) {
            showProjectSavedToast('请先选择一个场景', 'error');
            return;
        }
        var payload = collectHotspotFormData();
        if (!payload) return;
        var hotspots = ensureSceneHotspots(scene);
        var idx = hotspots.findIndex(function(item) { return String(item && item.id || '') === payload.id; });
        if (idx >= 0) {
            hotspots[idx] = payload;
        } else {
            hotspots.push(payload);
        }
        saveFolderState();
        renderSceneList();
        renderHotspotList();
        editingHotspotId = '';
        syncHotspotsDraftToViewerFrame(scene, true);
        setHotspotPropsVisible(false);
        showProjectHintToast('热点已保存', 'success', false);
    }

    function deleteHotspot(hotspotId) {
        var scene = getActiveSceneObject();
        if (!scene) return;
        var hotspots = ensureSceneHotspots(scene);
        var targetId = String(hotspotId || '');
        var target = hotspots.find(function(item) { return String(item && item.id || '') === targetId; });
        if (!target) return;
        openConfirmDialog({
            title: '删除热点',
            message: '确定删除“' + String(target.name || '热点') + '”吗？',
            confirmText: '删除',
            danger: true,
            onConfirm: function() {
                scene.hotspots = hotspots.filter(function(item) {
                    return String(item && item.id || '') !== targetId;
                });
                if (String(editingHotspotId || '') === targetId) {
                    setHotspotPropsVisible(false);
                    editingHotspotId = '';
                }
                saveFolderState();
                renderSceneList();
                renderHotspotList();
                syncHotspotsDraftToViewerFrame(scene);
                showProjectHintToast('热点已删除', 'success', false);
            }
        });
    }

    var hotspotContextMenuHotspotId = '';
    function closeHotspotContextMenu() {
        if (!hotspotContextMenuEl) return;
        hotspotContextMenuHotspotId = '';
        hotspotContextMenuEl.classList.add('hidden');
        hotspotContextMenuEl.style.left = '';
        hotspotContextMenuEl.style.top = '';
    }

    function openHotspotContextMenu(hotspotId, point) {
        if (!hotspotContextMenuEl) return;
        var id = String(hotspotId || '').trim();
        if (!id) return;
        closeAllEditorMenus();
        hotspotContextMenuHotspotId = id;
        hotspotContextMenuEl.classList.remove('hidden');
        hotspotContextMenuEl.style.left = '0px';
        hotspotContextMenuEl.style.top = '0px';
        var x = point && typeof point.clientX === 'number' ? point.clientX : 0;
        var y = point && typeof point.clientY === 'number' ? point.clientY : 0;
        var rect = hotspotContextMenuEl.getBoundingClientRect();
        var vw = window.innerWidth || document.documentElement.clientWidth || 0;
        var vh = window.innerHeight || document.documentElement.clientHeight || 0;
        var margin = 8;
        var nextLeft = Math.max(margin, Math.min(vw - rect.width - margin, x));
        var nextTop = Math.max(margin, Math.min(vh - rect.height - margin, y));
        hotspotContextMenuEl.style.left = Math.round(nextLeft) + 'px';
        hotspotContextMenuEl.style.top = Math.round(nextTop) + 'px';
    }

    function clonePlainObject(source) {
        if (!source || typeof source !== 'object') return {};
        try {
            if (typeof structuredClone === 'function') return structuredClone(source);
        } catch (e) {}
        try { return JSON.parse(JSON.stringify(source)); } catch (e) {}
        return Object.assign({}, source);
    }

    function normalizeYawRad(rad) {
        var n = Number(rad);
        if (!Number.isFinite(n)) return 0;
        var twoPi = Math.PI * 2;
        while (n > Math.PI) n -= twoPi;
        while (n < -Math.PI) n += twoPi;
        return n;
    }

    function stripHotspotCopySuffix(name) {
        var text = String(name || '').trim();
        if (!text) return '热点';
        var m = text.match(/^(.*)_副本(\d+)$/);
        return m ? String(m[1] || '').trim() : text;
    }

    function getNextHotspotCopyIndex(hotspots, baseName) {
        var list = Array.isArray(hotspots) ? hotspots : [];
        var base = String(baseName || '').trim();
        if (!base) base = '热点';
        var max = 0;
        var re = new RegExp('^' + base.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '_副本(\\d+)$');
        list.forEach(function(item) {
            var n = String(item && item.name || '').trim();
            var m = n.match(re);
            if (m && m[1]) {
                var idx = parseInt(m[1], 10);
                if (Number.isFinite(idx) && idx > max) max = idx;
            }
        });
        return max + 1;
    }

    function getHotspotCopyPixelOffset(copyIndex) {
        var n = Number(copyIndex);
        if (!Number.isFinite(n) || n <= 0) n = 1;
        return {
            x: 20 * n,
            y: 20 * n
        };
    }

    function getCopyPlacementViewportMetrics(pose) {
        var fallbackWidth = viewerFrameEl ? Math.round(toFiniteNumber(viewerFrameEl.clientWidth, 0)) : 0;
        var fallbackHeight = viewerFrameEl ? Math.round(toFiniteNumber(viewerFrameEl.clientHeight, 0)) : 0;
        var width = Math.max(1, Math.round(toFiniteNumber(pose && pose.viewportWidth, fallbackWidth || 1280)));
        var height = Math.max(1, Math.round(toFiniteNumber(pose && pose.viewportHeight, fallbackHeight || 720)));
        var vfov = toFiniteNumber(pose && pose.vfov, 0);
        if (!(vfov > 0)) vfov = (75 * Math.PI / 180);
        var aspect = width / Math.max(1, height);
        var hfov = 2 * Math.atan(Math.tan(vfov / 2) * aspect);
        return {
            width: width,
            height: height,
            vfov: vfov,
            hfov: hfov
        };
    }

    function duplicateHotspot(hotspotId) {
        var scene = getActiveSceneObject();
        if (!scene) return;
        var hotspots = ensureSceneHotspots(scene);
        var targetId = String(hotspotId || '').trim();
        if (!targetId) return;
        var target = hotspots.find(function(item) { return String(item && item.id || '') === targetId; });
        if (!target) return;

        var baseName = stripHotspotCopySuffix(target.name);
        var nextIndex = getNextHotspotCopyIndex(hotspots, baseName);
        requestViewerPose(function(pose) {
            var metrics = getCopyPlacementViewportMetrics(pose);
            var pixelOffset = getHotspotCopyPixelOffset(nextIndex);
            var deltaYaw = (toFiniteNumber(pixelOffset.x, 0) / metrics.width) * metrics.hfov;
            var deltaPitch = (toFiniteNumber(pixelOffset.y, 0) / metrics.height) * metrics.vfov;
            var cloned = clonePlainObject(target);
            cloned.id = makeId('hotspot');
            cloned.name = baseName + '_副本' + String(nextIndex);
            cloned.yaw = normalizeYawRad(toFiniteNumber(cloned.yaw, 0) + deltaYaw);
            cloned.pitch = toFiniteNumber(cloned.pitch, 0) - deltaPitch;
            var normalized = normalizeSceneHotspot(cloned, hotspots.length);
            hotspots.push(normalized);
            scene.hotspots = hotspots;
            suppressHotspotClickUntil = Date.now() + 180;
            saveFolderState();
            renderSceneList();
            renderHotspotList();
            syncHotspotsDraftToViewerFrame(scene, true);
            focusHotspotInViewer(cloned.id);
            showProjectHintToast('热点已复制', 'success', false);
        });
    }

    function reorderHotspotsInScene(scene, orderedIds) {
        if (!scene) return false;
        var source = ensureSceneHotspots(scene);
        var desired = Array.isArray(orderedIds) ? orderedIds.map(function(id) { return String(id || ''); }).filter(Boolean) : [];
        if (!desired.length || source.length <= 1) return false;
        var map = {};
        source.forEach(function(item) {
            map[String(item && item.id || '')] = item;
        });
        var used = {};
        var reordered = [];
        desired.forEach(function(id) {
            if (map[id] && !used[id]) {
                reordered.push(map[id]);
                used[id] = true;
            }
        });
        source.forEach(function(item) {
            var id = String(item && item.id || '');
            if (!used[id]) reordered.push(item);
        });
        if (reordered.length !== source.length) return false;
        var changed = false;
        for (var i = 0; i < source.length; i += 1) {
            var oldId = String(source[i] && source[i].id || '');
            var nextId = String(reordered[i] && reordered[i].id || '');
            if (oldId !== nextId) {
                changed = true;
                break;
            }
        }
        if (!changed) return false;
        scene.hotspots = reordered;
        return true;
    }

    function reorderMusicTracks(orderedIds) {
        var source = Array.isArray(folderState.musicTracks) ? folderState.musicTracks : [];
        var desired = Array.isArray(orderedIds) ? orderedIds.map(function(id) { return String(id || ''); }).filter(Boolean) : [];
        if (!desired.length || source.length <= 1) return false;
        var map = {};
        source.forEach(function(item) {
            map[String(item && item.id || '')] = item;
        });
        var used = {};
        var reordered = [];
        desired.forEach(function(id) {
            if (map[id] && !used[id]) {
                reordered.push(map[id]);
                used[id] = true;
            }
        });
        source.forEach(function(item) {
            var id = String(item && item.id || '');
            if (!used[id]) reordered.push(item);
        });
        if (reordered.length !== source.length) return false;
        var changed = false;
        for (var i = 0; i < source.length; i += 1) {
            var oldId = String(source[i] && source[i].id || '');
            var nextId = String(reordered[i] && reordered[i].id || '');
            if (oldId !== nextId) {
                changed = true;
                break;
            }
        }
        if (!changed) return false;
        folderState.musicTracks = reordered;
        return true;
    }

    function buildEditorListCardClass(canDragSort) {
        return 'w-full rounded-md border border-gray-200 bg-white px-2.5 py-1.5 text-left hover:border-blue-300 hover:bg-blue-50/30 transition-colors focus:outline-none focus:border-blue-300 focus:bg-blue-50/30 cursor-pointer' + (canDragSort ? ' select-none' : '');
    }

    function initSortableCardList(options) {
        var opts = options || {};
        var listWrapEl = opts.listEl;
        var cardSelector = String(opts.cardSelector || '').trim();
        var idAttr = String(opts.idAttr || '').trim();
        var markerAttr = String(opts.markerAttr || 'data-drop-marker').trim();
        var onCommit = typeof opts.onCommit === 'function' ? opts.onCommit : null;
        if (!listWrapEl || !cardSelector || !idAttr || !onCommit) return;
        var draggedCard = null;
        var startIndex = -1;
        var marker = null;
        var markerAnchor = undefined;
        var didMove = false;

        function ensureMarker() {
            if (!marker) {
                marker = document.createElement('div');
                marker.className = 'h-0 border-t-2 border-indigo-400 rounded-full my-0.5 pointer-events-none';
                marker.setAttribute(markerAttr, '1');
            }
            return marker;
        }

        function clearMarker() {
            if (marker && marker.parentNode) marker.parentNode.removeChild(marker);
            markerAnchor = undefined;
        }

        function cardElements() {
            return Array.prototype.slice.call(listWrapEl.querySelectorAll(cardSelector)).filter(function(el) {
                return el !== draggedCard;
            });
        }

        function getCardIndex(el) {
            return Array.prototype.slice.call(listWrapEl.querySelectorAll(cardSelector)).indexOf(el);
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
                listWrapEl.insertBefore(line, nextAnchor);
            } else {
                listWrapEl.appendChild(line);
            }
        }

        function findAnchorByPointerY(clientY) {
            var cards = cardElements();
            for (var i = 0; i < cards.length; i += 1) {
                var card = cards[i];
                var rect = card.getBoundingClientRect();
                var midY = rect.top + (rect.height / 2);
                if (clientY < midY) return card;
            }
            return null;
        }

        function getOrderIdsFromDom() {
            return Array.prototype.map.call(listWrapEl.querySelectorAll(cardSelector), function(card) {
                return String(card.getAttribute(idAttr) || '');
            }).filter(Boolean);
        }

        listWrapEl.querySelectorAll(cardSelector).forEach(function(card) {
            card.addEventListener('dragstart', function(e) {
                draggedCard = this;
                didMove = false;
                startIndex = getCardIndex(this);
                this.classList.add('opacity-60');
                if (e.dataTransfer) {
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', String(this.getAttribute(idAttr) || ''));
                }
            });
            card.addEventListener('dragend', function() {
                this.classList.remove('opacity-60');
                if (didMove) {
                    var changed = onCommit(getOrderIdsFromDom());
                    if (changed) {
                        if (typeof opts.afterCommit === 'function') {
                            opts.afterCommit();
                        }
                    }
                }
                clearMarker();
                draggedCard = null;
                startIndex = -1;
                didMove = false;
            });
        });

        listWrapEl.addEventListener('dragover', function(e) {
            if (!draggedCard) return;
            e.preventDefault();
            if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
            placeMarkerBefore(findAnchorByPointerY(e.clientY));
        });

        listWrapEl.addEventListener('drop', function(e) {
            if (!draggedCard) return;
            e.preventDefault();
            var line = ensureMarker();
            if (line.parentNode !== listWrapEl) return;
            var anchor = normalizeAnchor(line.nextElementSibling);
            listWrapEl.insertBefore(draggedCard, anchor || null);
            clearMarker();
            didMove = getCardIndex(draggedCard) !== startIndex;
        });
    }

    function initHotspotDragSort(scene) {
        if (!hotspotListEl || !scene) return;
        initSortableCardList({
            listEl: hotspotListEl,
            cardSelector: '[data-hotspot-card]',
            idAttr: 'data-hotspot-card',
            markerAttr: 'data-hotspot-drop-marker',
            onCommit: function(orderedIds) {
                return reorderHotspotsInScene(scene, orderedIds);
            },
            afterCommit: function() {
                suppressHotspotClickUntil = Date.now() + 180;
                saveFolderState();
                renderSceneList();
                syncHotspotsDraftToViewerFrame(scene, true);
            }
        });
    }

    function initMusicTrackDragSort() {
        if (!musicListEl) return;
        initSortableCardList({
            listEl: musicListEl,
            cardSelector: '[data-music-track-card]',
            idAttr: 'data-music-track-card',
            markerAttr: 'data-music-track-drop-marker',
            onCommit: function(orderedIds) {
                return reorderMusicTracks(orderedIds);
            },
            afterCommit: function() {
                saveFolderState();
                renderMusicList();
                syncMusicDraftToViewerFrame(true);
            }
        });
    }

    function getSceneHotspotFilterOptions(scene) {
        var options = [{ value: 'all', label: '所有类型' }];
        if (!scene) return options;
        var hotspots = ensureSceneHotspots(scene);
        var exists = { link: false, info: false, scene: false, video: false, article: false, image: false };
        hotspots.forEach(function(item) {
            var type = normalizeHotspotType(item && item.type);
            if (Object.prototype.hasOwnProperty.call(exists, type)) {
                exists[type] = true;
            }
        });
        ['link', 'info', 'scene', 'video', 'article', 'image'].forEach(function(type) {
            if (!exists[type]) return;
            options.push({ value: type, label: getHotspotTypeLabel(type) });
        });
        return options;
    }

    function renderHotspotFilterMenu(scene) {
        if (!hotspotFilterMenuEl) return;
        var options = getSceneHotspotFilterOptions(scene);
        var hasSelected = options.some(function(item) { return item.value === hotspotFilterValue; });
        if (!hasSelected) hotspotFilterValue = 'all';
        var html = '';
        options.forEach(function(item) {
            var selected = hotspotFilterValue === item.value;
            html += '<button type="button" class="w-full h-7 px-3 text-left text-xs flex items-center justify-between ' + (selected ? 'text-blue-600 bg-blue-50' : 'text-gray-700 hover:bg-gray-50') + '" data-hotspot-filter-value="' + escHtml(item.value) + '">';
            html += '  <span>' + escHtml(item.label) + '</span>';
            html += '  <i class="fa-solid fa-check text-[11px] ' + (selected ? '' : 'opacity-0') + '"></i>';
            html += '</button>';
        });
        hotspotFilterMenuEl.innerHTML = html;
    }

    function renderHotspotList() {
        if (!hotspotListEl || !hotspotEmptyEl) return;
        var scene = getActiveSceneObject();
        renderHotspotFilterMenu(scene);
        var keyword = String(hotspotSearchEl ? hotspotSearchEl.value : '').trim().toLowerCase();
        if (!scene) {
            hotspotListEl.innerHTML = '';
            hotspotEmptyEl.textContent = '请先在左侧选择一个场景';
            hotspotEmptyEl.classList.remove('hidden');
            setHotspotPropsVisible(false);
            return;
        }
        var hotspots = ensureSceneHotspots(scene);
        var filtered = hotspots.filter(function(item) {
            if (hotspotFilterValue !== 'all' && normalizeHotspotType(item.type) !== hotspotFilterValue) return false;
            if (!keyword) return true;
            var text = (String(item.name || '') + ' ' + getHotspotTypeLabel(item.type) + ' ' + String(getHotspotActionSummary(item) || '')).toLowerCase();
            return text.indexOf(keyword) >= 0;
        });
        if (!filtered.length) {
            hotspotListEl.innerHTML = '';
            hotspotEmptyEl.textContent = keyword ? '没有匹配的热点' : '当前场景暂无热点';
            hotspotEmptyEl.classList.remove('hidden');
            return;
        }
        hotspotEmptyEl.classList.add('hidden');
        var canDragSort = !keyword && filtered.length > 1;
        var html = '';
        filtered.forEach(function(item) {
            var hotspotId = String(item.id || '');
            html += '<div role="button" tabindex="0" class="' + buildEditorListCardClass(canDragSort) + '" data-hotspot-card="' + escHtml(hotspotId) + '"' + (canDragSort ? ' draggable="true"' : '') + '>';
            html += '  <div class="flex items-center gap-1.5">';
            html += '    <div class="flex-1 min-w-0 pointer-events-none">';
            html += '      <div class="text-sm font-semibold text-gray-800 truncate">' + escHtml(item.name || '未命名热点') + '</div>';
            html += '      <div class="text-xs text-gray-500 truncate mt-0">' + escHtml(getHotspotTypeLabel(item.type)) + (getHotspotActionSummary(item) ? (' · ' + escHtml(getHotspotActionSummary(item))) : '') + '</div>';
            html += '    </div>';
            html += '    <div class="ml-auto -mr-0.5 flex items-center gap-0.5">';
            html += '      <button type="button" draggable="false" class="w-6 h-6 rounded text-blue-500 hover:bg-blue-50 text-[11px]" data-hotspot-action="edit" data-hotspot-id="' + escHtml(hotspotId) + '"><i class="fa-solid fa-pen-to-square"></i></button>';
            html += '      <button type="button" draggable="false" class="w-6 h-6 rounded text-red-500 hover:bg-red-50 text-[11px]" data-hotspot-action="delete" data-hotspot-id="' + escHtml(hotspotId) + '"><i class="fa-solid fa-trash"></i></button>';
            html += '    </div>';
            html += '  </div>';
            html += '</div>';
        });
        hotspotListEl.innerHTML = html;
        if (canDragSort) {
            initHotspotDragSort(scene);
        }
        hotspotListEl.querySelectorAll('[data-hotspot-card]').forEach(function(card) {
            card.addEventListener('click', function() {
                if (Date.now() < suppressHotspotClickUntil) return;
                var hotspotId = this.getAttribute('data-hotspot-card');
                focusHotspotInViewer(hotspotId);
            });
            card.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var hotspotId = String(this.getAttribute('data-hotspot-card') || '');
                if (!hotspotId) return;
                openHotspotContextMenu(hotspotId, { clientX: e.clientX, clientY: e.clientY });
            });
            card.addEventListener('keydown', function(event) {
                if (event.key !== 'Enter' && event.key !== ' ') return;
                event.preventDefault();
                var hotspotId = this.getAttribute('data-hotspot-card');
                focusHotspotInViewer(hotspotId);
            });
            card.addEventListener('blur', function() {
                clearHotspotHighlightInViewer();
            });
        });
        hotspotListEl.querySelectorAll('[data-hotspot-action="edit"]').forEach(function(btn) {
            btn.addEventListener('click', function(event) {
                event.stopPropagation();
                openHotspotEditor(this.getAttribute('data-hotspot-id'));
                focusHotspotInViewer(this.getAttribute('data-hotspot-id'));
            });
        });
        hotspotListEl.querySelectorAll('[data-hotspot-action="delete"]').forEach(function(btn) {
            btn.addEventListener('click', function(event) {
                event.stopPropagation();
                deleteHotspot(this.getAttribute('data-hotspot-id'));
            });
        });
    }

    function syncLogoLinkSettings() {
        if (!logoClickActionEl || !logoLinkSettingsEl) return;
        var action = String(logoClickActionEl.value || '').trim();
        logoLinkSettingsEl.classList.toggle('hidden', action !== 'link');
    }

    function syncLogoTypeSettings() {
        if (!logoTypeEl || !logoCustomSettingsEl) return;
        var type = String(logoTypeEl.value || 'custom').trim() === 'none' ? 'none' : 'custom';
        logoCustomSettingsEl.classList.toggle('hidden', type !== 'custom');
    }

    function renderLogoPreview() {
        if (!logoPreviewEl || !logoPickerTextEl) return;
        var logo = normalizeLogoConfig(logoDraftConfig || folderState.logo);
        if (logo.src) {
            logoPreviewEl.setAttribute('src', logo.src);
            logoPreviewEl.classList.remove('hidden');
            logoPickerTextEl.classList.add('hidden');
            if (logoHoverActionsEl) {
                logoHoverActionsEl.classList.remove('hidden');
                logoHoverActionsEl.classList.add('flex');
            }
            return;
        }
        logoPreviewEl.setAttribute('src', '');
        logoPreviewEl.classList.add('hidden');
        logoPickerTextEl.classList.remove('hidden');
        if (logoHoverActionsEl) {
            logoHoverActionsEl.classList.add('hidden');
            logoHoverActionsEl.classList.remove('flex');
        }
    }

    function updateLogoSummaryText() {
        if (!logoSummaryEl) return;
        var logo = normalizeLogoConfig(folderState.logo);
        logoSummaryEl.textContent = logo.type === 'none' ? '不显示LOGO' : '自定义LOGO';
    }

    function applyLogoStateToControls(sourceLogo) {
        var logo = normalizeLogoConfig(sourceLogo == null ? folderState.logo : sourceLogo);
        logoDraftConfig = normalizeLogoConfig(logo);
        if (logoTypeEl) logoTypeEl.value = logo.type;
        if (logoClickActionEl) logoClickActionEl.value = logo.clickAction;
        if (logoLinkUrlEl) logoLinkUrlEl.value = logo.linkUrl;
        if (logoLinkTargetEl) logoLinkTargetEl.value = logo.linkTarget;
        syncLogoTypeSettings();
        syncLogoLinkSettings();
        renderLogoPreview();
        updateLogoSummaryText();
    }

    function updateLogoStateFromControls() {
        logoDraftConfig = normalizeLogoConfig({
            type: logoTypeEl ? logoTypeEl.value : 'custom',
            src: logoDraftConfig && logoDraftConfig.src ? logoDraftConfig.src : '',
            clickAction: logoClickActionEl ? logoClickActionEl.value : 'none',
            linkUrl: logoLinkUrlEl ? logoLinkUrlEl.value : '',
            linkTarget: logoLinkTargetEl ? logoLinkTargetEl.value : '_blank'
        });
        syncLogoTypeSettings();
        syncLogoLinkSettings();
        renderLogoPreview();
        syncLogoDraftToViewerFrame();
    }

    function setProjectLogoFromImageSrc(src) {
        var nextLogo = normalizeLogoConfig(logoDraftConfig || folderState.logo);
        nextLogo.type = 'custom';
        nextLogo.src = String(src || '').trim();
        if (typeof window.normalizePanoramaSiteAssetUrl === 'function') {
            nextLogo.src = window.normalizePanoramaSiteAssetUrl(nextLogo.src);
        }
        if (!nextLogo.src) {
            showProjectSavedToast('所选图片无效', 'error');
            return false;
        }
        logoDraftConfig = nextLogo;
        if (logoTypeEl) logoTypeEl.value = nextLogo.type;
        updateLogoStateFromControls();
        return true;
    }

    function clearProjectLogo() {
        logoDraftConfig = normalizeLogoConfig({
            type: 'none',
            src: '',
            clickAction: logoDraftConfig && logoDraftConfig.clickAction ? logoDraftConfig.clickAction : 'none',
            linkUrl: logoDraftConfig && logoDraftConfig.linkUrl ? logoDraftConfig.linkUrl : '',
            linkTarget: logoDraftConfig && logoDraftConfig.linkTarget ? logoDraftConfig.linkTarget : '_blank'
        });
        if (logoTypeEl) logoTypeEl.value = 'none';
        updateLogoStateFromControls();
    }

    function commitLogoDraftChanges() {
        var prevLogo = normalizeLogoConfig(folderState.logo);
        updateLogoStateFromControls();
        var nextLogo = normalizeLogoConfig(logoDraftConfig || prevLogo);
        if (nextLogo.type === 'custom' && nextLogo.clickAction === 'link' && !String(nextLogo.linkUrl || '').trim()) {
            showProjectHintToast('请先填写超链接网址', 'error', false);
            if (logoLinkUrlEl) {
                logoLinkUrlEl.focus();
            }
            return false;
        }
        folderState.logo = nextLogo;
        saveFolderState();
        syncLogoDraftToViewerFrame();
        updateLogoSummaryText();
        var changed = JSON.stringify(prevLogo) !== JSON.stringify(nextLogo);
        if (!changed) return true;
        if (nextLogo.type === 'custom' && nextLogo.src) {
            showProjectHintToast('已设为LOGO，保存项目后生效', 'success');
        } else {
            showProjectHintToast('已清除LOGO，保存项目后生效', 'success');
        }
        return true;
    }

    function applyLanguageStateToControls(sourceLanguage) {
        uiLanguageDraft = normalizeUiLanguage(sourceLanguage == null ? folderState.uiLanguage : sourceLanguage);
        if (uiLanguageEl) uiLanguageEl.value = uiLanguageDraft;
        updateLanguageSummaryText(uiLanguageDraft);
    }

    function updateLanguageSummaryText(sourceLanguage) {
        if (!languageSummaryEl) return;
        var lang = normalizeUiLanguage(sourceLanguage == null ? folderState.uiLanguage : sourceLanguage);
        languageSummaryEl.textContent = lang === 'en-US' ? 'English' : '中文';
    }

    function updateLanguageDraftFromControls() {
        uiLanguageDraft = normalizeUiLanguage(uiLanguageEl ? uiLanguageEl.value : uiLanguageDraft);
        updateLanguageSummaryText(uiLanguageDraft);
    }

    function commitLanguageDraftChanges() {
        updateLanguageDraftFromControls();
        var nextLanguage = normalizeUiLanguage(uiLanguageDraft);
        var prevLanguage = normalizeUiLanguage(folderState.uiLanguage);
        if (nextLanguage === prevLanguage) {
            updateLanguageSummaryText(folderState.uiLanguage);
            return true;
        }
        folderState.uiLanguage = nextLanguage;
        updateLanguageSummaryText(folderState.uiLanguage);
        saveFolderState();
        syncUiLanguageDraftToViewerFrame();
        return true;
    }

