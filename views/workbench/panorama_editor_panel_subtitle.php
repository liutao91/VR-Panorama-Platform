<div data-editor-panel="subtitle" class="h-full min-h-0 relative hidden flex flex-col gap-3">
    <div class="flex items-center gap-2">
        <div class="relative flex-1 min-w-0">
            <input id="panorama-editor-subtitle-search" type="text" placeholder="搜索字幕..." class="w-full h-8 pl-8 pr-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
        </div>
        <button id="panorama-editor-subtitle-add" type="button" class="shrink-0 h-8 px-3 rounded-md bg-blue-500 text-white text-xs font-medium hover:bg-blue-600 flex items-center transition-colors"><i class="fa-solid fa-plus mr-1"></i>添加字幕</button>
    </div>
    <div class="rounded-md border border-gray-200 bg-gray-50 px-2.5 py-2 flex items-center justify-between gap-2">
        <span class="text-xs text-gray-700">字幕最多可添加 5 条</span>
        <span id="panorama-editor-subtitle-count" class="text-[11px] font-medium text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded">0 / 5</span>
    </div>
    <div id="panorama-editor-subtitle-empty" class="rounded-md border border-dashed border-gray-300 text-gray-500 text-xs px-3 py-5 text-center">尚未添加字幕</div>
    <div id="panorama-editor-subtitle-list" class="space-y-1.5 select-none overflow-auto flex-1 min-h-0"></div>
    <div class="rounded-md border border-gray-200 bg-white px-3 py-3 space-y-3 mt-auto">
        <div class="space-y-1.5">
            <label class="text-xs text-gray-700">播放交互</label>
            <select id="panorama-editor-subtitle-display-mode" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                <option value="scroll">向左滚动</option>
                <option value="static">静止显示</option>
            </select>
            <div class="text-[11px] text-gray-500">该设置对所有字幕统一生效</div>
        </div>
        <div id="panorama-editor-subtitle-scroll-speed-wrap" class="space-y-2">
            <div class="flex items-center justify-between">
                <label class="text-xs text-gray-700">滚动速度</label>
                <span id="panorama-editor-subtitle-scroll-speed-text" class="text-[11px] font-medium text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded">100%</span>
            </div>
            <input id="panorama-editor-subtitle-scroll-speed" type="range" min="50" max="200" step="1" class="w-full h-1.5 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-blue-500">
        </div>
        <div id="panorama-editor-subtitle-duration-wrap" class="space-y-2 hidden">
            <div class="flex items-center justify-between">
                <label class="text-xs text-gray-700">字幕切换时长</label>
                <span id="panorama-editor-subtitle-duration-text" class="text-[11px] font-medium text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded">5s</span>
            </div>
            <input id="panorama-editor-subtitle-duration" type="range" min="3" max="30" step="1" class="w-full h-1.5 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-blue-500">
        </div>
    </div>

    <div id="panorama-editor-subtitle-subpanels" class="hidden absolute -inset-3 bg-white z-20">
        <div id="panorama-editor-subtitle-props" class="h-full flex flex-col">
            <div class="h-[40px] px-2 border-b border-gray-200 bg-gray-100 flex items-center justify-between">
                <div class="text-sm font-medium text-gray-800">字幕属性</div>
                <button id="panorama-editor-subtitle-close-props" type="button" class="text-xs text-gray-600 hover:text-gray-800 transition-colors inline-flex items-center gap-0.5"><span>关闭</span><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="flex-1 min-h-0 overflow-auto p-3 flex flex-col gap-3">
                <div class="space-y-1.5 shrink-0">
                    <label class="text-xs text-gray-700">字幕内容</label>
                    <textarea id="panorama-editor-subtitle-content" rows="4" class="w-full px-3 py-2 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400 resize-none" placeholder="请输入字幕内容"></textarea>
                </div>
                <div class="space-y-1.5 shrink-0">
                    <label class="text-xs text-gray-700">字体</label>
                    <select id="panorama-editor-subtitle-font-family" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                        <option value="">默认全局字体</option>
                        <option value="Arial">Arial</option>
                        <option value="Helvetica">Helvetica</option>
                        <option value="'Times New Roman'">Times New Roman</option>
                        <option value="Verdana">Verdana</option>
                        <option value="Tahoma">Tahoma</option>
                        <option value="'PingFang SC'">苹方</option>
                        <option value="'Microsoft YaHei'">微软雅黑</option>
                        <option value="SimSun">宋体</option>
                        <option value="SimHei">黑体</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3 shrink-0">
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">字号大小</label>
                        <input id="panorama-editor-subtitle-font-size" type="number" min="12" max="96" step="1" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400" value="14">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">字体间距</label>
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] text-gray-500">0 - 50px</span>
                                <span id="panorama-editor-subtitle-letter-spacing-text" class="text-[11px] font-medium text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded">0px</span>
                            </div>
                            <input id="panorama-editor-subtitle-letter-spacing" type="range" min="0" max="50" step="1" class="w-full h-1.5 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-blue-500">
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3 shrink-0">
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">字体颜色</label>
                        <div class="flex items-center gap-2 rounded-md border border-gray-300 px-2.5 h-8">
                            <input id="panorama-editor-subtitle-text-color" type="color" class="w-6 h-6 p-0 border-0 bg-transparent cursor-pointer" value="#ffffff">
                            <span id="panorama-editor-subtitle-text-color-text" class="text-xs text-gray-600 uppercase">#FFFFFF</span>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">背景颜色</label>
                        <div class="flex items-center gap-2 rounded-md border border-gray-300 px-2.5 h-8">
                            <input id="panorama-editor-subtitle-bg-color" type="color" class="w-6 h-6 p-0 border-0 bg-transparent cursor-pointer" value="#000000">
                            <span id="panorama-editor-subtitle-bg-color-text" class="text-xs text-gray-600 uppercase">#000000</span>
                        </div>
                    </div>
                </div>
                <div class="space-y-1.5 shrink-0">
                    <label class="text-xs text-gray-700">字幕点击操作</label>
                    <select id="panorama-editor-subtitle-click-action" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                        <option value="none">无操作</option>
                        <option value="link">打开超链接</option>
                    </select>
                </div>
                <div id="panorama-editor-subtitle-link-fields" class="space-y-3 shrink-0 hidden">
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">链接地址</label>
                        <input id="panorama-editor-subtitle-link-url" type="url" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400" placeholder="https://example.com">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">链接打开方式</label>
                        <select id="panorama-editor-subtitle-link-target" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                            <option value="_blank">新窗口打开</option>
                            <option value="_self">本窗口打开</option>
                            <option value="modal">弹出窗口打开</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="p-3 border-t border-gray-100 flex items-center gap-2">
                <button id="panorama-editor-subtitle-save" type="button" class="flex-[1.4] h-8 text-sm font-medium rounded-md bg-blue-500 text-white hover:bg-blue-600"><i class="fa-regular fa-floppy-disk mr-1"></i>确定</button>
                <button id="panorama-editor-subtitle-cancel" type="button" class="w-[92px] shrink-0 h-8 text-sm font-medium rounded-md bg-slate-700 text-white hover:bg-slate-800"><i class="fa-solid fa-xmark mr-1"></i>取消</button>
            </div>
        </div>
    </div>
</div>
