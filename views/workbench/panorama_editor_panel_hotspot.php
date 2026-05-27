<div id="panorama-editor-hotspot-home" data-editor-panel="hotspot" class="space-y-3 h-full min-h-0 relative hidden">
    <div class="flex items-center gap-2">
        <input id="panorama-editor-hotspot-search" type="text" placeholder="搜索热点..." class="flex-1 min-w-0 h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
        <div class="relative shrink-0">
            <button id="panorama-editor-hotspot-filter-btn" type="button" class="w-8 h-8 rounded-md border border-gray-300 text-gray-600 hover:bg-gray-50 flex items-center justify-center"><i class="fa-solid fa-filter text-xs"></i></button>
            <div id="panorama-editor-hotspot-filter-menu" class="hidden absolute right-0 top-full mt-1 w-max rounded-md border border-blue-200 bg-white shadow-lg py-1 z-40 text-xs text-gray-700"></div>
        </div>
        <button id="panorama-editor-hotspot-add" type="button" class="shrink-0 h-8 px-3 rounded-md bg-blue-500 text-white text-xs font-medium hover:bg-blue-600 flex items-center"><i class="fa-solid fa-plus mr-1"></i>添加热点</button>
    </div>
    <div id="panorama-editor-hotspot-empty" class="rounded-md border border-dashed border-gray-300 text-gray-500 text-xs px-3 py-5 text-center">当前场景暂无热点</div>
    <div id="panorama-editor-hotspot-list" class="space-y-1.5 select-none"></div>
    <div id="panorama-editor-hotspot-context-menu" class="hidden fixed w-max rounded-md border border-gray-200 bg-white shadow-xl py-1 z-[120] text-xs text-gray-700">
        <button type="button" class="flex items-center gap-1.5 h-7 px-3 w-full text-left hover:bg-gray-50 whitespace-nowrap" data-hotspot-menu-action="copy">
            <i class="fa-solid fa-copy w-3.5 text-center text-gray-400"></i><span>复制</span>
        </button>
        <button type="button" class="flex items-center gap-1.5 h-7 px-3 w-full text-left hover:bg-gray-50 whitespace-nowrap" data-hotspot-menu-action="edit">
            <i class="fa-solid fa-pen-to-square w-3.5 text-center text-gray-400"></i><span>编辑</span>
        </button>
        <div class="h-px bg-gray-100 my-1"></div>
        <button type="button" class="flex items-center gap-1.5 h-7 px-3 w-full text-left hover:bg-red-50 text-red-600 whitespace-nowrap" data-hotspot-menu-action="delete">
            <i class="fa-solid fa-trash w-3.5 text-center text-red-400"></i><span>删除</span>
        </button>
    </div>
    <div id="panorama-editor-hotspot-subpanels" class="hidden absolute -inset-3 bg-white">
        <div id="panorama-editor-hotspot-props" class="h-full flex flex-col">
            <div class="h-[40px] px-2 border-b border-gray-200 bg-gray-100 flex items-center justify-between">
                <div class="text-sm font-medium text-gray-800">热点属性</div>
                <button id="panorama-editor-hotspot-close-props" type="button" class="text-xs text-gray-600 hover:text-gray-800 transition-colors inline-flex items-center gap-0.5"><span>关闭</span><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="flex-1 overflow-auto p-3 space-y-3">
                <div class="space-y-1.5">
                    <label class="text-xs text-gray-700">热点图标</label>
                    <input id="panorama-editor-hotspot-icon" type="hidden" value="">
                    <input id="panorama-editor-hotspot-icon-style" type="hidden" value="">
                    <button id="panorama-editor-hotspot-icon-picker" type="button" class="group relative h-28 w-full rounded-md border-2 border-dashed border-gray-300 bg-gray-50 hover:bg-gray-100 transition-colors flex items-center justify-center text-gray-500 overflow-hidden">
                        <span id="panorama-editor-hotspot-icon-preview-wrap" class="inline-flex flex-col items-center justify-center gap-2">
                            <span id="panorama-editor-hotspot-icon-preview" class="inline-flex w-12 h-12 rounded-full bg-white border border-gray-200 text-gray-700 items-center justify-center text-lg"><i class="fa-solid fa-circle-info"></i></span>
                            <span id="panorama-editor-hotspot-icon-default-tag" class="text-[11px] text-gray-500">默认图标</span>
                            <span id="panorama-editor-hotspot-icon-picker-text" class="hidden absolute inset-0 items-center justify-center bg-black/35 opacity-0 group-hover:opacity-100 transition-opacity">
                                <span class="inline-flex items-center gap-1.5 text-xs px-2.5 h-7 rounded bg-white/90 border border-gray-200 text-gray-700">
                                    <i class="fa-solid fa-icons text-[11px]"></i>
                                    <span>选择图标</span>
                                </span>
                            </span>
                        </span>
                        <span id="panorama-editor-hotspot-icon-hover-actions" class="hidden absolute inset-0 items-center justify-center gap-2 bg-black/35 text-white opacity-0 group-hover:opacity-100 transition-opacity">
                            <span id="panorama-editor-hotspot-icon-edit-btn" role="button" class="inline-flex items-center gap-1 px-2.5 h-8 rounded bg-white/90 text-gray-700 hover:bg-white text-xs">
                                <i class="fa-solid fa-pen-to-square"></i><span>替换图标</span>
                            </span>
                            <span id="panorama-editor-hotspot-icon-reset-btn" role="button" class="inline-flex items-center gap-1 px-2.5 h-8 rounded bg-white/90 text-red-600 hover:bg-white text-xs">
                                <i class="fa-solid fa-rotate-left"></i><span>恢复默认</span>
                            </span>
                        </span>
                    </button>
                </div>
                <div class="space-y-1.5">
                    <label class="text-xs text-gray-700">热点名称</label>
                    <input id="panorama-editor-hotspot-name" type="text" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                </div>
                <label for="panorama-editor-hotspot-show-name" class="flex items-center justify-between cursor-pointer select-none">
                    <span class="text-xs text-gray-700">显示热点名称</span>
                    <input id="panorama-editor-hotspot-show-name" type="checkbox" class="sr-only peer">
                    <span class="relative inline-block h-5 w-9 rounded-full bg-gray-300 transition-colors peer-checked:bg-blue-500 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:h-4 after:w-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                </label>
                <div class="space-y-1.5">
                    <label class="text-xs text-gray-700">热点类型</label>
                    <select id="panorama-editor-hotspot-type" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                        <option value="scene">场景切换</option>
                        <option value="link">网页链接</option>
                        <option value="info">信息提示</option>
                        <option value="video">视频播放</option>
                        <option value="article">文章</option>
                        <option value="image">图片</option>
                    </select>
                </div>
                <div id="panorama-editor-hotspot-fields-link" class="hotspot-type-fields space-y-3">
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">网页 URL</label>
                        <input id="panorama-editor-hotspot-link-url" type="text" placeholder="https://example.com" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">链接打开方式</label>
                        <select id="panorama-editor-hotspot-link-target" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                            <option value="_blank">新窗口打开</option>
                            <option value="_self">本窗口打开</option>
                            <option value="modal">弹出窗口打开</option>
                        </select>
                    </div>
                </div>
                <div id="panorama-editor-hotspot-fields-info" class="hotspot-type-fields hidden space-y-3">
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">信息标题</label>
                        <input id="panorama-editor-hotspot-info-title" type="text" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">信息内容</label>
                        <textarea id="panorama-editor-hotspot-info-content" rows="3" class="w-full px-3 py-2 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400"></textarea>
                    </div>
                </div>
                <div id="panorama-editor-hotspot-fields-article" class="hotspot-type-fields hidden space-y-3">
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">选择文章</label>
                        <input id="panorama-editor-hotspot-article-id" type="hidden" value="">
                        <input id="panorama-editor-hotspot-article-title" type="hidden" value="">
                        <button id="panorama-editor-hotspot-article-picker" type="button" class="group relative h-36 w-full rounded-md border-2 border-dashed border-gray-300 bg-gray-50 hover:bg-gray-100 transition-colors flex items-center justify-center text-gray-500 overflow-hidden">
                            <span id="panorama-editor-hotspot-article-picker-text" class="inline-flex items-center gap-1.5 text-xs">
                                <i class="fa-solid fa-newspaper"></i>
                                <span>选择文章</span>
                            </span>
                            <span id="panorama-editor-hotspot-article-preview" class="hidden absolute inset-0 items-center justify-center px-4">
                                <span class="flex flex-col items-center gap-3 text-center max-w-full">
                                    <span class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-white border border-gray-200 text-gray-700 text-lg">
                                        <i class="fa-solid fa-newspaper"></i>
                                    </span>
                                    <span id="panorama-editor-hotspot-article-preview-title" class="text-sm font-medium text-gray-700 leading-5 break-all line-clamp-2"></span>
                                </span>
                            </span>
                            <span id="panorama-editor-hotspot-article-hover-actions" class="hidden absolute inset-0 items-center justify-center gap-2 bg-black/35 text-white opacity-0 group-hover:opacity-100 transition-opacity">
                                <span id="panorama-editor-hotspot-article-edit-btn" role="button" class="inline-flex items-center gap-1 px-2.5 h-8 rounded bg-white/90 text-gray-700 hover:bg-white text-xs">
                                    <i class="fa-solid fa-pen-to-square"></i><span>选择文章</span>
                                </span>
                                <span id="panorama-editor-hotspot-article-remove-btn" role="button" class="inline-flex items-center justify-center w-8 h-8 rounded bg-white/90 text-red-600 hover:bg-white">
                                    <i class="fa-solid fa-trash-can text-base"></i>
                                </span>
                            </span>
                        </button>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">文章打开方式</label>
                        <select id="panorama-editor-hotspot-article-target" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                            <option value="_blank">新窗口打开</option>
                            <option value="_self">本窗口打开</option>
                            <option value="modal">弹出窗口打开</option>
                        </select>
                    </div>
                </div>
                <div id="panorama-editor-hotspot-fields-scene" class="hotspot-type-fields hidden space-y-3">
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">目标场景</label>
                        <input id="panorama-editor-hotspot-target-scene" type="hidden" value="">
                        <input id="panorama-editor-hotspot-target-scene-folder" type="hidden" value="">
                        <button id="panorama-editor-hotspot-scene-picker" type="button" class="group relative h-28 w-full rounded-md border-2 border-dashed border-gray-300 bg-gray-50 hover:bg-gray-100 transition-colors overflow-hidden cursor-pointer">
                            <span id="panorama-editor-hotspot-scene-picker-empty" class="absolute inset-0 inline-flex items-center justify-center gap-1.5 text-xs text-gray-500">
                                <i class="fa-solid fa-image"></i>
                                <span>请选择目标场景</span>
                            </span>
                            <span id="panorama-editor-hotspot-scene-preview" class="hidden absolute inset-0">
                                <span class="flex h-full w-full items-center gap-3 px-3 py-3">
                                    <span class="relative flex h-full w-24 shrink-0 items-center justify-center overflow-hidden rounded-md border border-gray-200 bg-white">
                                        <img id="panorama-editor-hotspot-scene-preview-thumb" class="hidden h-full w-full object-cover" alt="">
                                        <span id="panorama-editor-hotspot-scene-preview-placeholder" class="inline-flex h-full w-full items-center justify-center text-gray-300">
                                            <i class="fa-solid fa-image text-xl"></i>
                                        </span>
                                    </span>
                                    <span class="min-w-0 flex-1 text-left">
                                        <span id="panorama-editor-hotspot-scene-preview-root" class="block text-[11px] text-gray-500 truncate"></span>
                                        <span id="panorama-editor-hotspot-scene-preview-child" class="mt-0.5 block text-[11px] text-gray-500 truncate"></span>
                                        <span id="panorama-editor-hotspot-scene-preview-name" class="mt-1 block text-sm font-semibold text-gray-800 leading-5 break-all line-clamp-2"></span>
                                    </span>
                                </span>
                            </span>
                            <span id="panorama-editor-hotspot-scene-hover-actions" class="hidden absolute inset-0 items-center justify-center gap-2 bg-black/35 text-white opacity-0 group-hover:opacity-100 transition-opacity">
                                <span class="inline-flex items-center gap-1 px-2.5 h-8 rounded bg-white/90 text-gray-700 hover:bg-white text-xs">
                                    <i class="fa-solid fa-folder-open"></i><span>选择场景</span>
                                </span>
                            </span>
                        </button>
                    </div>
                </div>
                <div id="panorama-editor-hotspot-fields-image" class="hotspot-type-fields hidden space-y-3">
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">图片来源</label>
                        <select id="panorama-editor-hotspot-image-source" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                            <option value="url">图片地址</option>
                            <option value="library">我的图片</option>
                        </select>
                    </div>
                    <div id="panorama-editor-hotspot-image-url-wrap" class="space-y-1.5">
                        <label class="text-xs text-gray-700">图片地址</label>
                        <input id="panorama-editor-hotspot-image-url" type="text" placeholder="https://example.com/image.jpg" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                    </div>
                    <div id="panorama-editor-hotspot-image-library-wrap" class="hidden space-y-1.5">
                        <label class="text-xs text-gray-700">我的图片</label>
                        <input id="panorama-editor-hotspot-image-library-url" type="hidden" value="">
                        <input id="panorama-editor-hotspot-image-library-name" type="hidden" value="">
                        <button id="panorama-editor-hotspot-image-library-picker" type="button" class="group relative h-36 w-full rounded-md border-2 border-dashed border-gray-300 bg-gray-50 hover:bg-gray-100 transition-colors flex items-center justify-center text-gray-500 overflow-hidden">
                            <img id="panorama-editor-hotspot-image-library-preview" class="hidden max-w-full max-h-full w-auto h-auto object-contain bg-white pointer-events-none" alt="">
                            <span id="panorama-editor-hotspot-image-library-picker-text" class="inline-flex items-center gap-1.5 text-xs">
                                <span>请选择图片</span>
                            </span>
                            <span id="panorama-editor-hotspot-image-library-status" class="hidden absolute left-2 right-2 bottom-2 px-2 py-1 rounded bg-white/90 text-gray-700 text-xs truncate"></span>
                            <span id="panorama-editor-hotspot-image-library-hover-actions" class="hidden absolute inset-0 items-center justify-center gap-2 bg-black/35 text-white opacity-0 group-hover:opacity-100 transition-opacity">
                                <span id="panorama-editor-hotspot-image-library-edit-btn" role="button" class="inline-flex items-center gap-1 px-2.5 h-8 rounded bg-white/90 text-gray-700 hover:bg-white text-xs">
                                    <i class="fa-solid fa-pen-to-square"></i><span>修改图片</span>
                                </span>
                                <span id="panorama-editor-hotspot-image-library-remove-btn" role="button" class="inline-flex items-center justify-center w-8 h-8 rounded bg-white/90 text-red-600 hover:bg-white">
                                    <i class="fa-solid fa-trash-can text-base"></i>
                                </span>
                            </span>
                        </button>
                    </div>
                </div>
                <div id="panorama-editor-hotspot-fields-video" class="hotspot-type-fields hidden space-y-3">
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">视频来源</label>
                        <select id="panorama-editor-hotspot-video-source" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                            <option value="url">视频地址</option>
                            <option value="library">我的视频</option>
                        </select>
                    </div>
                    <div id="panorama-editor-hotspot-video-url-wrap" class="space-y-1.5">
                        <label class="text-xs text-gray-700">视频地址</label>
                        <input id="panorama-editor-hotspot-video-url" type="text" placeholder="https://example.com/video.mp4" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-400/40 focus:border-blue-400">
                    </div>
                    <div id="panorama-editor-hotspot-video-library-wrap" class="hidden space-y-1.5">
                        <label class="text-xs text-gray-700">我的视频</label>
                        <input id="panorama-editor-hotspot-video-library-url" type="hidden" value="">
                        <input id="panorama-editor-hotspot-video-library-name" type="hidden" value="">
                        <button id="panorama-editor-hotspot-video-library-picker" type="button" class="group relative h-36 w-full rounded-md border-2 border-dashed border-gray-300 bg-gray-50 hover:bg-gray-100 transition-colors flex items-center justify-center text-gray-500 overflow-hidden">
                            <video id="panorama-editor-hotspot-video-library-preview" class="hidden max-w-full max-h-full w-auto h-auto object-contain bg-white pointer-events-none" preload="metadata" muted playsinline></video>
                            <span id="panorama-editor-hotspot-video-library-picker-text" class="inline-flex items-center gap-1.5 text-xs">
                                <span>请选择视频</span>
                            </span>
                            <span id="panorama-editor-hotspot-video-library-status" class="hidden absolute left-2 right-2 bottom-2 px-2 py-1 rounded bg-white/90 text-gray-700 text-xs truncate"></span>
                            <span id="panorama-editor-hotspot-video-library-hover-actions" class="hidden absolute inset-0 items-center justify-center gap-2 bg-black/35 text-white opacity-0 group-hover:opacity-100 transition-opacity">
                                <span id="panorama-editor-hotspot-video-library-edit-btn" role="button" class="inline-flex items-center gap-1 px-2.5 h-8 rounded bg-white/90 text-gray-700 hover:bg-white text-xs">
                                    <i class="fa-solid fa-pen-to-square"></i><span>修改视频</span>
                                </span>
                                <span id="panorama-editor-hotspot-video-library-remove-btn" role="button" class="inline-flex items-center justify-center w-8 h-8 rounded bg-white/90 text-red-600 hover:bg-white">
                                    <i class="fa-solid fa-trash-can text-base"></i>
                                </span>
                            </span>
                        </button>
                    </div>
                </div>
            </div>
            <div class="px-3 py-3 border-t border-gray-200 flex items-center gap-2">
                <button id="panorama-editor-hotspot-save" type="button" class="flex-[1.4] h-8 text-sm font-medium rounded-md bg-blue-500 text-white hover:bg-blue-600"><i class="fa-regular fa-floppy-disk mr-1"></i>确定</button>
                <button id="panorama-editor-hotspot-cancel" type="button" class="w-[92px] shrink-0 h-8 text-sm font-medium rounded-md bg-slate-700 text-white hover:bg-slate-800"><i class="fa-solid fa-xmark mr-1"></i>取消</button>
            </div>
        </div>
    </div>
</div>
