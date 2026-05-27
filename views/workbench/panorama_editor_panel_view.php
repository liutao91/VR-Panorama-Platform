<style>
    .panorama-view-range-card { border-radius: 8px; border: 1px solid #e5e7eb; background: #fff; padding: 10px; }
    .panorama-view-range-title { font-size: 12px; color: #374151; font-weight: 500; }
    .panorama-view-range-caption { font-size: 11px; color: #6b7280; }
    .panorama-view-range-shell { position: relative; height: 20px; margin-top: 8px; overflow: visible; }
    .panorama-view-range-track { position: absolute; left: 0; right: 0; top: 9px; height: 4px; background: #e5e7eb; border-radius: 999px; }
    .panorama-view-range-fill { position: absolute; top: 9px; height: 4px; background: #3b82f6; border-radius: 999px; }
    .panorama-view-range-handle { position: absolute; top: 4px; width: 14px; height: 14px; background: #fff; border-radius: 999px; transform: translateX(-50%); box-shadow: 0 1px 3px rgba(0,0,0,.1), 0 1px 2px rgba(0,0,0,.06), 0 0 0 1px rgba(0,0,0,.05); pointer-events: none; z-index: 1; }
    .panorama-view-range-handle.center { width: 14px; height: 14px; border-radius: 999px; background: #fff; }
    .panorama-view-range-inputs { position: absolute; left: -6px; right: -6px; top: 0; bottom: 0; pointer-events: none; overflow: visible; }
    .panorama-view-range-inputs input[type="range"] { position: absolute; left: 0; top: 0; width: 100%; height: 20px; margin: 0; background: transparent; appearance: none; -webkit-appearance: none; pointer-events: none; box-sizing: border-box; padding: 0; border: none; outline: none; }
    .panorama-view-range-inputs input[type="range"]::-webkit-slider-runnable-track { height: 20px; background: transparent; }
    .panorama-view-range-inputs input[type="range"]::-moz-range-track { height: 20px; background: transparent; }
    .panorama-view-range-inputs input[type="range"]::-webkit-slider-thumb { -webkit-appearance: none; width: 16px; height: 16px; border-radius: 999px; background: transparent; border: 0; cursor: pointer; margin-top: 2px; pointer-events: auto; }
    .panorama-view-range-inputs input[type="range"]::-moz-range-thumb { width: 16px; height: 16px; border-radius: 999px; background: transparent; border: 0; cursor: pointer; pointer-events: auto; }
    .panorama-view-range-values { display: grid; gap: 8px; margin-top: 8px; }
    .panorama-view-range-values.dual { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .panorama-view-range-values.triple { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .panorama-view-value-chip { display: flex; flex-direction: column; align-items: center; gap: 4px; }
    .panorama-view-value-chip__value { min-width: 38px; padding: 2px 6px; border-radius: 4px; background: #f3f4f6; border: 1px solid #e5e7eb; font-size: 12px; font-weight: 500; line-height: 1.2; text-align: center; color: #374151; }
    input.panorama-view-value-chip__value { width: 100%; min-width: 0; outline: none; }
    input.panorama-view-value-chip__value:focus { border-color: #60a5fa; box-shadow: 0 0 0 3px rgba(59,130,246,.12); background: #fff; }
    .panorama-view-inline-number { width: 100%; height: 28px; padding: 0 8px; border-radius: 6px; border: 1px solid #e5e7eb; background: #fff; color: #1f2937; font-size: 12px; font-weight: 500; outline: none; }
    .panorama-view-inline-number:focus { border-color: #60a5fa; box-shadow: 0 0 0 3px rgba(59,130,246,.12); }
    .panorama-view-value-chip__label { font-size: 11px; color: #6b7280; line-height: 1.2; }
</style>
<div data-editor-panel="view" class="h-full min-h-0 relative hidden flex flex-col gap-2">
    <div id="panorama-editor-view-empty" class="hidden rounded-md border border-dashed border-gray-300 text-gray-500 text-xs px-3 py-4 text-center">当前分组下暂无可配置场景</div>

    <div id="panorama-editor-view-content" class="flex flex-col gap-2 flex-1 min-h-0">
        <div class="flex-1 min-h-0 overflow-auto space-y-2">
            <div class="rounded-lg border border-gray-200 overflow-hidden bg-white">
                <button type="button" data-accordion-toggle="initial-view" class="w-full h-10 px-3 flex items-center justify-between text-sm font-semibold text-gray-800">
                    <span>初始视角</span>
                    <i data-accordion-icon="initial-view" class="fa-solid fa-chevron-down text-[10px] text-gray-400 transition-transform"></i>
                </button>
                <div data-accordion-divider="initial-view" class="mx-3 border-b border-gray-200"></div>
                <div data-accordion-body="initial-view" class="px-3 pt-2 pb-2 space-y-2">
                    <div class="rounded-md border border-gray-200 bg-gray-50 p-2 flex items-center justify-center">
                        <div id="panorama-editor-view-scene-thumb-wrap" class="w-full aspect-video rounded-md overflow-hidden bg-gray-200 shrink-0 flex items-center justify-center">
                            <img id="panorama-editor-view-scene-thumb" src="" alt="" class="w-full h-full object-cover hidden">
                            <div id="panorama-editor-view-scene-thumb-empty" class="text-[11px] text-gray-400">当前场景</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button id="panorama-editor-view-apply-current" type="button" class="flex-1 min-w-0 px-3 py-1.5 rounded-md bg-blue-500 text-white text-xs font-medium hover:bg-blue-600 transition-colors leading-4" title="把当前视角应用到当前场景">把视角应用到当前场景</button>
                        <button id="panorama-editor-view-apply-current-multi" type="button" class="shrink-0 h-8 px-3 rounded-md border border-gray-300 bg-white text-gray-700 text-xs font-medium hover:bg-gray-50 transition-colors whitespace-nowrap" title="应用到指定场景">应用到...</button>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 overflow-hidden bg-white">
                <button type="button" data-accordion-toggle="view-limits" class="w-full h-10 px-3 flex items-center justify-between text-sm font-semibold text-gray-800">
                    <span>视角限制</span>
                    <i data-accordion-icon="view-limits" class="fa-solid fa-chevron-down text-[10px] text-gray-400 transition-transform"></i>
                </button>
                <div data-accordion-divider="view-limits" class="mx-3 border-b border-gray-200"></div>
                <div data-accordion-body="view-limits" class="px-3 pt-2 pb-2 space-y-2">
                    <div class="panorama-view-range-card space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="panorama-view-range-title">水平视角限制</label>
                            <i class="fa-solid fa-angle-down text-xs text-white/60"></i>
                        </div>
                        <div class="panorama-view-range-shell" data-view-range-shell="yaw">
                            <div class="panorama-view-range-track"></div>
                            <div id="panorama-editor-view-yaw-fill" class="panorama-view-range-fill"></div>
                            <span id="panorama-editor-view-yaw-min-handle" class="panorama-view-range-handle"></span>
                            <span id="panorama-editor-view-yaw-max-handle" class="panorama-view-range-handle"></span>
                            <div class="panorama-view-range-inputs">
                                <input id="panorama-editor-view-yaw-min" type="range" min="-360" max="360" step="1">
                                <input id="panorama-editor-view-yaw-max" type="range" min="-360" max="360" step="1">
                            </div>
                        </div>
                        <div class="panorama-view-range-values dual">
                            <div class="panorama-view-value-chip">
                                <input id="panorama-editor-view-yaw-min-text" type="number" min="-360" max="360" step="1" class="panorama-view-value-chip__value" value="-180">
                                <span class="panorama-view-value-chip__label">最左</span>
                            </div>
                            <div class="panorama-view-value-chip">
                                <input id="panorama-editor-view-yaw-max-text" type="number" min="-360" max="360" step="1" class="panorama-view-value-chip__value" value="180">
                                <span class="panorama-view-value-chip__label">最右</span>
                            </div>
                        </div>
                    </div>

                    <div class="panorama-view-range-card space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="panorama-view-range-title">垂直视角限制</label>
                            <i class="fa-solid fa-angle-down text-xs text-white/60"></i>
                        </div>
                        <div class="panorama-view-range-shell" data-view-range-shell="pitch">
                            <div class="panorama-view-range-track"></div>
                            <div id="panorama-editor-view-pitch-fill" class="panorama-view-range-fill"></div>
                            <span id="panorama-editor-view-pitch-min-handle" class="panorama-view-range-handle"></span>
                            <span id="panorama-editor-view-pitch-max-handle" class="panorama-view-range-handle"></span>
                            <div class="panorama-view-range-inputs">
                                <input id="panorama-editor-view-pitch-min" type="range" min="-180" max="180" step="1">
                                <input id="panorama-editor-view-pitch-max" type="range" min="-180" max="180" step="1">
                            </div>
                        </div>
                        <div class="panorama-view-range-values dual">
                            <div class="panorama-view-value-chip">
                                <input id="panorama-editor-view-pitch-min-text" type="number" min="-180" max="180" step="1" class="panorama-view-value-chip__value" value="-180">
                                <span class="panorama-view-value-chip__label">最低</span>
                            </div>
                            <div class="panorama-view-value-chip">
                                <input id="panorama-editor-view-pitch-max-text" type="number" min="-180" max="180" step="1" class="panorama-view-value-chip__value" value="180">
                                <span class="panorama-view-value-chip__label">最高</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button id="panorama-editor-view-apply-limits" type="button" class="flex-1 min-w-0 px-3 py-1.5 rounded-md bg-blue-500 text-white text-xs font-medium hover:bg-blue-600 transition-colors leading-4" title="把视角限制应用到当前场景">应用到当前场景</button>
                        <button id="panorama-editor-view-apply-limits-multi" type="button" class="shrink-0 h-8 px-3 rounded-md border border-gray-300 bg-white text-gray-700 text-xs font-medium hover:bg-gray-50 transition-colors whitespace-nowrap" title="应用到指定场景">应用到...</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-lg border border-gray-200 overflow-hidden bg-white shrink-0">
            <button type="button" data-accordion-toggle="global-fov" class="w-full h-10 px-3 flex items-center justify-between text-sm font-semibold text-gray-800">
                <span>全局视角(FOV)设置</span>
                <i data-accordion-icon="global-fov" class="fa-solid fa-chevron-up text-[10px] text-gray-400 transition-transform"></i>
            </button>
            <div data-accordion-divider="global-fov" class="mx-3 border-b border-gray-200"></div>
            <div data-accordion-body="global-fov" class="px-3 pt-2 pb-2 space-y-2">
                <div class="panorama-view-range-card space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label class="panorama-view-range-title">视角（FOV）范围</label>
                        <i class="fa-solid fa-angle-up text-xs text-gray-400"></i>
                    </div>
                    <div class="panorama-view-range-shell" data-view-range-shell="fov">
                        <div class="panorama-view-range-track"></div>
                        <div id="panorama-editor-view-global-fov-fill" class="panorama-view-range-fill"></div>
                        <span id="panorama-editor-view-global-min-fov-handle" class="panorama-view-range-handle"></span>
                        <span id="panorama-editor-view-global-default-fov-handle" class="panorama-view-range-handle center"></span>
                        <span id="panorama-editor-view-global-max-fov-handle" class="panorama-view-range-handle"></span>
                        <div class="panorama-view-range-inputs">
                            <input id="panorama-editor-view-global-min-fov" type="range" min="30" max="120" step="1">
                            <input id="panorama-editor-view-global-default-fov" type="range" min="30" max="120" step="1">
                            <input id="panorama-editor-view-global-max-fov" type="range" min="30" max="120" step="1">
                        </div>
                    </div>
                    <div class="panorama-view-range-values triple">
                        <div class="panorama-view-value-chip">
                            <input id="panorama-editor-view-global-min-fov-text" type="number" min="30" max="120" step="1" class="panorama-view-value-chip__value" value="40">
                            <span class="panorama-view-value-chip__label">最近</span>
                        </div>
                        <div class="panorama-view-value-chip">
                            <input id="panorama-editor-view-global-default-fov-text" type="number" min="30" max="120" step="1" class="panorama-view-value-chip__value" value="75">
                            <span class="panorama-view-value-chip__label">初始</span>
                        </div>
                        <div class="panorama-view-value-chip">
                            <input id="panorama-editor-view-global-max-fov-text" type="number" min="30" max="120" step="1" class="panorama-view-value-chip__value" value="95">
                            <span class="panorama-view-value-chip__label">最远</span>
                        </div>
                    </div>
                </div>

                <button id="panorama-editor-view-apply-global-fov" type="button" class="w-full h-8 px-3 rounded-md bg-blue-500 text-white text-xs font-medium hover:bg-blue-600 transition-colors">把视角 FOV 范围应用到项目</button>
            </div>
        </div>
    </div>
</div>
