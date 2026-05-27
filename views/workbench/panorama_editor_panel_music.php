<div data-editor-panel="music" class="h-full min-h-0 relative hidden flex flex-col gap-3">
    <div class="flex items-center gap-2">
        <div class="relative flex-1 min-w-0">
            <input id="panorama-editor-music-search" type="text" placeholder="搜索音乐..." class="w-full h-8 pl-8 pr-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
        </div>
        <button id="panorama-editor-music-add" type="button" class="shrink-0 h-8 px-3 rounded-md bg-blue-500 text-white text-xs font-medium hover:bg-blue-600 flex items-center transition-colors"><i class="fa-solid fa-plus mr-1"></i>添加音乐</button>
    </div>
    <div id="panorama-editor-music-empty" class="rounded-md border border-dashed border-gray-300 text-gray-500 text-xs px-3 py-5 text-center">尚未添加背景音乐</div>
    <div id="panorama-editor-music-list" class="space-y-1.5 select-none overflow-auto flex-1 min-h-0"></div>
    <div class="rounded-md border border-gray-200 bg-gray-50 px-2.5 py-2 mt-auto">
        <label for="panorama-editor-music-global-autoplay" class="flex items-center justify-between cursor-pointer select-none">
            <span class="text-xs text-gray-700">全局自动播放</span>
            <input id="panorama-editor-music-global-autoplay" type="checkbox" class="sr-only peer">
            <span class="relative inline-block h-5 w-9 rounded-full bg-gray-300 transition-colors peer-checked:bg-blue-500 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:h-4 after:w-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
        </label>
    </div>

    <div id="panorama-editor-music-subpanels" class="hidden absolute -inset-3 bg-white z-20">
        <div id="panorama-editor-music-props" class="h-full flex flex-col">
            <div class="h-[40px] px-2 border-b border-gray-200 bg-gray-100 flex items-center justify-between">
                <div class="text-sm font-medium text-gray-800">音乐属性</div>
                <button id="panorama-editor-music-close-props" type="button" class="text-xs text-gray-600 hover:text-gray-800 transition-colors inline-flex items-center gap-0.5"><span>关闭</span><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden p-3 space-y-3">
                <div class="space-y-1.5 shrink-0">
                    <label class="text-xs text-gray-700">音乐名称</label>
                    <input id="panorama-editor-music-name" type="text" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400" placeholder="请输入音乐名称">
                </div>
                <div class="space-y-1.5 shrink-0">
                    <label class="text-xs text-gray-700">音频素材</label>
                    <input id="panorama-editor-music-audio-url" type="hidden" value="">
                    <input id="panorama-editor-music-audio-name" type="hidden" value="">
                    <button id="panorama-editor-music-audio-picker" type="button" class="group relative h-20 w-full rounded-md border-2 border-dashed border-gray-300 bg-gray-50 hover:bg-gray-100 transition-colors flex items-center text-gray-500 overflow-hidden cursor-pointer p-3">
                        <img id="panorama-editor-music-audio-thumb" src="" alt="" class="hidden w-14 h-14 rounded-md object-cover shrink-0 border border-gray-200 pointer-events-none" draggable="false">
                        <span id="panorama-editor-music-audio-preview-wrap" class="flex items-center min-w-0 w-full justify-center">
                            <span id="panorama-editor-music-audio-picker-text" class="text-sm text-gray-600 truncate text-center">请选择音乐</span>
                        </span>
                        <span id="panorama-editor-music-audio-hover-actions" class="hidden absolute inset-0 items-center justify-center gap-2 bg-black/35 text-white opacity-0 group-hover:opacity-100 transition-opacity">
                            <span id="panorama-editor-music-audio-edit-btn" role="button" class="inline-flex items-center gap-1 px-2.5 h-8 rounded bg-white/90 text-gray-700 hover:bg-white text-xs cursor-pointer">
                                <i class="fa-solid fa-pen-to-square"></i><span>修改音频</span>
                            </span>
                        </span>
                    </button>
                </div>
                <div class="space-y-1.5 shrink-0">
                    <div class="flex items-center justify-between">
                        <label class="text-xs text-gray-700">应用场景</label>
                        <button id="panorama-editor-music-scene-picker" type="button" class="text-[11px] text-blue-600 hover:text-blue-700 transition-colors inline-flex items-center gap-0.5 cursor-pointer">
                            <i class="fa-solid fa-plus"></i><span>选择场景</span>
                        </button>
                    </div>
                    <input id="panorama-editor-music-target-scenes" type="hidden" value="">
                    <div id="panorama-editor-music-scene-picker-empty" class="rounded-md border border-dashed border-gray-300 text-gray-400 text-[11px] px-3 py-4 text-center shrink-0">尚未选择应用场景</div>
                    <div id="panorama-editor-music-scene-summary-wrap" class="hidden border border-gray-200 rounded-md bg-gray-50 p-1.5 max-h-44 overflow-auto">
                        <div id="panorama-editor-music-scene-summary" class="space-y-1.5"></div>
                    </div>
                </div>
            </div>
            <div class="shrink-0 px-3 pt-2 pb-3 border-t border-gray-100 space-y-3">
                <label for="panorama-editor-music-loop" class="flex items-center justify-between cursor-pointer select-none">
                    <span class="text-xs text-gray-700">循环播放</span>
                    <input id="panorama-editor-music-loop" type="checkbox" class="sr-only peer">
                    <span class="relative inline-block h-5 w-9 rounded-full bg-gray-300 transition-colors peer-checked:bg-blue-500 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:h-4 after:w-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                </label>
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="text-xs text-gray-700">播放音量</label>
                        <span id="panorama-editor-music-volume-text" class="text-[11px] font-medium text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded">80%</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-volume-low text-gray-400 text-[11px]"></i>
                        <input id="panorama-editor-music-volume" type="range" min="0" max="100" step="1" class="flex-1 h-1.5 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-blue-500">
                        <i class="fa-solid fa-volume-high text-gray-400 text-[11px]"></i>
                    </div>
                </div>
            </div>
            <div class="p-3 border-t border-gray-100 flex items-center gap-2">
                <button id="panorama-editor-music-save" type="button" class="flex-[1.4] h-8 text-sm font-medium rounded-md bg-blue-500 text-white hover:bg-blue-600"><i class="fa-regular fa-floppy-disk mr-1"></i>确定</button>
                <button id="panorama-editor-music-cancel" type="button" class="w-[92px] shrink-0 h-8 text-sm font-medium rounded-md bg-slate-700 text-white hover:bg-slate-800"><i class="fa-solid fa-xmark mr-1"></i>取消</button>
            </div>
        </div>
    </div>
</div>
