<div data-editor-panel="global" class="h-full min-h-0 relative">
    <div id="panorama-editor-global-home" class="space-y-3">
        <div class="rounded-lg border border-gray-200 overflow-hidden">
            <button type="button" data-accordion-toggle="basic" class="w-full h-11 px-3 flex items-center justify-between text-sm font-semibold text-gray-800">
                <span>基础信息</span>
                <i data-accordion-icon="basic" class="fa-solid fa-chevron-down text-[10px] text-gray-400 transition-transform"></i>
            </button>
            <div data-accordion-divider="basic" class="mx-3 border-b border-gray-200"></div>
            <div data-accordion-body="basic" class="px-3 pt-2 pb-3">
                <button type="button" data-global-open-panel="work-info" class="w-full h-10 px-3 rounded-lg bg-gray-50 hover:bg-gray-100 border border-gray-100 flex items-center justify-between text-sm text-gray-800">
                    <span>作品信息</span>
                    <i class="fa-solid fa-angle-right text-[10px] text-gray-400"></i>
                </button>
            </div>
        </div>
        <div class="rounded-lg border border-gray-200 overflow-hidden">
            <button type="button" data-accordion-toggle="ui" class="w-full h-11 px-3 flex items-center justify-between text-sm font-semibold text-gray-800">
                <span>界面设置</span>
                <i data-accordion-icon="ui" class="fa-solid fa-chevron-down text-[10px] text-gray-400 transition-transform"></i>
            </button>
            <div data-accordion-divider="ui" class="mx-3 border-b border-gray-200"></div>
            <div data-accordion-body="ui" class="px-3 pt-2 pb-3 space-y-2">
                <button type="button" data-global-open-panel="logo" class="w-full h-10 px-3 rounded-lg bg-gray-50 hover:bg-gray-100 border border-gray-100 flex items-center justify-between text-sm text-gray-800">
                    <span>自定义LOGO</span>
                    <span class="flex items-center gap-2 text-gray-500"><span id="panorama-editor-logo-summary">不显示LOGO</span><i class="fa-solid fa-angle-right text-[10px] text-gray-400"></i></span>
                </button>
                <button type="button" data-global-open-panel="language" class="w-full h-10 px-3 rounded-lg bg-gray-50 hover:bg-gray-100 border border-gray-100 flex items-center justify-between text-sm text-gray-800">
                    <span>界面语言</span>
                    <span class="flex items-center gap-2 text-gray-500"><span id="panorama-editor-language-summary">中文</span><i class="fa-solid fa-angle-right text-[10px] text-gray-400"></i></span>
                </button>
            </div>
        </div>
    </div>
    <div id="panorama-editor-global-subpanels" class="hidden absolute -inset-3 bg-white">
        <div data-global-panel="work-info" class="hidden h-full flex flex-col">
            <div class="h-[40px] px-2 border-b border-gray-200 bg-gray-100 flex items-center justify-between">
                <div class="text-sm font-medium text-gray-800">作品信息</div>
                <button type="button" data-global-close class="text-xs text-gray-600 hover:text-gray-800 transition-colors inline-flex items-center gap-0.5"><span>关闭</span><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="flex-1 overflow-auto p-3 space-y-3">
                <div class="space-y-1.5">
                    <label class="text-xs text-gray-700">作品封面</label>
                    <div class="rounded-md border border-gray-200 bg-gray-50 p-2 space-y-2">
                        <div class="h-28 rounded-md border border-gray-200 bg-white overflow-hidden flex items-center justify-center">
                            <img id="panorama-editor-work-cover-preview" src="" alt="作品封面" class="hidden w-24 h-24 rounded-md object-cover">
                        </div>
                        <div class="flex items-center w-full gap-1.5">
                            <button id="panorama-editor-work-cover-set-current" type="button" class="flex-[1.35] h-8 px-2.5 text-xs font-medium rounded-md bg-blue-500 text-white hover:bg-blue-600">设当前场景为封面</button>
                            <button id="panorama-editor-work-cover-pick-image" type="button" class="flex-1 h-8 px-2.5 text-xs font-medium rounded-md border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">选择图片</button>
                        </div>
                    </div>
                </div>
                <div class="space-y-1.5">
                    <label class="text-xs text-gray-700">项目名称</label>
                    <input id="panorama-editor-work-name" type="text" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary" value="<?php echo htmlspecialchars($editorProjectName, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="space-y-1.5">
                    <label class="text-xs text-gray-700">项目描述</label>
                    <textarea id="panorama-editor-work-desc" rows="4" class="w-full px-3 py-2 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary"><?php echo htmlspecialchars($editorProjectDesc, ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>
                <div class="space-y-1.5">
                    <label class="text-xs text-gray-700">所属分类</label>
                    <select id="panorama-editor-work-category" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary">
                        <?php if ($editorCategoryId !== '' || $editorCategoryName !== ''): ?>
                        <option value="<?php echo htmlspecialchars($editorCategoryId, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $editorCategoryId !== '' || $editorCategoryName !== '' ? 'selected' : ''; ?>><?php echo htmlspecialchars($editorCategoryName !== '' ? $editorCategoryName : ('分类 #' . $editorCategoryId), ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            <div class="px-3 py-3 border-t border-gray-200 flex items-center gap-2">
                <button type="button" data-global-save="work-info" class="flex-[1.4] h-8 text-sm font-medium rounded-md bg-blue-500 text-white hover:bg-blue-600"><i class="fa-regular fa-floppy-disk mr-1"></i>确定</button>
                <button type="button" data-global-cancel class="w-[92px] shrink-0 h-8 text-sm font-medium rounded-md bg-slate-700 text-white hover:bg-slate-800"><i class="fa-solid fa-xmark mr-1"></i>取消</button>
            </div>
        </div>
        <div data-global-panel="logo" class="hidden h-full flex flex-col">
            <div class="h-[40px] px-2 border-b border-gray-200 bg-gray-100 flex items-center justify-between">
                <div class="text-sm font-medium text-gray-800">自定义LOGO设置</div>
                <button type="button" data-global-close class="text-xs text-gray-600 hover:text-gray-800 transition-colors inline-flex items-center gap-0.5"><span>关闭</span><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="flex-1 overflow-auto p-3 space-y-3">
                <div class="space-y-1.5">
                    <label class="text-xs text-gray-700">LOGO类型</label>
                    <select id="panorama-editor-logo-type" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300">
                        <option value="custom">自定义LOGO</option>
                        <option value="none">不显示LOGO</option>
                    </select>
                </div>
                <div id="panorama-editor-logo-custom-settings" class="space-y-3">
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">LOGO图片</label>
                        <button id="panorama-editor-logo-image-picker" type="button" class="group relative h-36 w-full rounded-md border-2 border-dashed border-gray-300 bg-gray-50 hover:bg-gray-100 transition-colors flex items-center justify-center text-gray-500 overflow-hidden">
                            <img id="panorama-editor-logo-preview" src="" alt="LOGO预览" class="hidden w-full h-full object-contain bg-white">
                            <span id="panorama-editor-logo-picker-text">点击添加图片</span>
                            <span id="panorama-editor-logo-hover-actions" class="hidden absolute inset-0 items-center justify-center gap-2 bg-black/35 text-white opacity-0 group-hover:opacity-100 transition-opacity">
                                <span id="panorama-editor-logo-edit-btn" role="button" class="inline-flex items-center gap-1 px-2.5 h-8 rounded bg-white/90 text-gray-700 hover:bg-white text-xs">
                                    <i class="fa-solid fa-pen-to-square"></i><span>修改LOGO</span>
                                </span>
                                <span id="panorama-editor-logo-remove-btn" role="button" class="inline-flex items-center justify-center w-8 h-8 rounded bg-white/90 text-red-600 hover:bg-white">
                                    <i class="fa-solid fa-trash-can text-base"></i>
                                </span>
                            </span>
                        </button>
                    </div>
                    <div class="text-xs text-gray-500">LOGO显示高度为 90px，按比例缩放</div>
                    <div class="space-y-1.5">
                        <label class="text-xs text-gray-700">LOGO点击操作</label>
                        <select id="panorama-editor-logo-click-action" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300">
                            <option value="none">无操作</option>
                            <option value="link">打开超链接网址</option>
                        </select>
                    </div>
                    <div id="panorama-editor-logo-link-settings" class="hidden space-y-1.5">
                        <label class="text-xs text-gray-700">网址</label>
                        <input id="panorama-editor-logo-link-url" type="text" placeholder="例如：https://example.com" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary">
                        <label class="text-xs text-gray-700">打开方式</label>
                        <select id="panorama-editor-logo-link-target" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300">
                            <option value="_blank">新窗口打开</option>
                            <option value="_self">本窗口打开</option>
                            <option value="modal">弹出层打开</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="px-3 py-3 border-t border-gray-200 flex items-center gap-2">
                <button type="button" data-global-save="logo" class="flex-[1.4] h-8 text-sm font-medium rounded-md bg-blue-500 text-white hover:bg-blue-600"><i class="fa-regular fa-floppy-disk mr-1"></i>确定</button>
                <button type="button" data-global-cancel class="w-[92px] shrink-0 h-8 text-sm font-medium rounded-md bg-slate-700 text-white hover:bg-slate-800"><i class="fa-solid fa-xmark mr-1"></i>取消</button>
            </div>
        </div>
        <div data-global-panel="language" class="hidden h-full flex flex-col">
            <div class="h-[40px] px-2 border-b border-gray-200 bg-gray-100 flex items-center justify-between">
                <div class="text-sm font-medium text-gray-800">界面语言设置</div>
                <button type="button" data-global-close class="text-xs text-gray-600 hover:text-gray-800 transition-colors inline-flex items-center gap-0.5"><span>关闭</span><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="flex-1 overflow-auto p-3 space-y-3">
                <div class="space-y-1.5">
                    <label class="text-xs text-gray-700">界面语言</label>
                    <select id="panorama-editor-ui-language" class="w-full h-8 px-3 text-sm rounded-md border border-gray-300">
                        <option value="zh-CN" selected>中文</option>
                        <option value="en-US">English</option>
                    </select>
                </div>
            </div>
            <div class="px-3 py-3 border-t border-gray-200 flex items-center gap-2">
                <button type="button" data-global-save="language" class="flex-[1.4] h-8 text-sm font-medium rounded-md bg-blue-500 text-white hover:bg-blue-600"><i class="fa-regular fa-floppy-disk mr-1"></i>确定</button>
                <button type="button" data-global-cancel class="w-[92px] shrink-0 h-8 text-sm font-medium rounded-md bg-slate-700 text-white hover:bg-slate-800"><i class="fa-solid fa-xmark mr-1"></i>取消</button>
            </div>
        </div>
    </div>
</div>
