<div id="panorama-editor-scene-section" class="border-t border-gray-200 bg-white flex flex-col relative">
    <div>
        <div class="relative h-9">
            <div class="absolute bottom-0 left-0 right-0 h-[1px] bg-gray-200 z-0"></div>
            <button type="button" data-scroll-target="panorama-editor-root-tabs" data-scroll-dir="-1" class="absolute left-0 top-0 bottom-0 w-4 inline-flex items-center justify-center text-[10px] text-gray-500 hover:text-gray-700 bg-white/95 border-r border-gray-200 z-10"><i class="fa-solid fa-angle-left"></i></button>
            <div id="panorama-editor-root-row-inner" class="relative z-10 h-full px-6 flex items-center gap-1.5 min-w-0">
                <div class="text-sm font-semibold text-gray-800 shrink-0">全景列表 <span id="panorama-editor-scene-count" class="text-xs text-gray-400 ml-1">0</span></div>
                <div id="panorama-editor-root-tabs" class="flex-1 min-w-0 h-full flex items-end gap-1.5 overflow-x-auto whitespace-nowrap px-2"></div>
                <button type="button" data-editor-tooltip="添加场景" class="h-6 w-6 rounded-md text-xs bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors shrink-0" onclick="openPanoramaScenePicker()"><i class="fa-solid fa-image"></i></button>
                <button id="panorama-editor-scene-batch-delete" type="button" disabled data-editor-tooltip="删除选中全景图" class="h-6 w-6 rounded-md text-xs bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors shrink-0 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-gray-100"><i class="fa-solid fa-trash"></i></button>
                <button type="button" data-editor-tooltip="新建子分组" class="h-6 w-6 rounded-md text-xs bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors shrink-0" onclick="panoramaEditorCreateChildFolder()"><i class="fa-solid fa-folder-plus"></i></button>
                <button type="button" data-editor-tooltip="新建分组" class="h-6 w-6 rounded-md text-xs bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors shrink-0" onclick="panoramaEditorCreateRootFolder()"><i class="fa-solid fa-plus"></i></button>
            </div>
            <div id="panorama-editor-root-scrollbar-track" class="absolute left-4 right-4 bottom-0 h-[2px] bg-gray-200/55 rounded-full opacity-0 transition-opacity cursor-pointer z-20">
                <div id="panorama-editor-root-scrollbar-thumb" class="h-[2px] bg-gray-300/75 rounded-full cursor-pointer"></div>
            </div>
            <button type="button" data-scroll-target="panorama-editor-root-tabs" data-scroll-dir="1" class="absolute right-0 top-0 bottom-0 w-4 inline-flex items-center justify-center text-[10px] text-gray-500 hover:text-gray-700 bg-white/95 border-l border-gray-200 z-10"><i class="fa-solid fa-angle-right"></i></button>
        </div>
        <div id="panorama-editor-child-row" class="relative h-8">
            <div class="absolute bottom-0 left-0 right-0 h-[1px] bg-gray-200 z-0"></div>
            <button type="button" data-scroll-target="panorama-editor-child-tabs" data-scroll-dir="-1" class="absolute left-0 top-0 bottom-0 w-4 inline-flex items-center justify-center text-[10px] text-gray-500 hover:text-gray-700 bg-white/95 border-r border-gray-200 z-10"><i class="fa-solid fa-angle-left"></i></button>
            <div id="panorama-editor-child-tabs" class="absolute z-10 inset-y-0 left-4 right-4 min-w-0 flex items-end gap-1.5 overflow-x-auto whitespace-nowrap px-2"></div>
            <div id="panorama-editor-child-scrollbar-track" class="absolute left-4 right-4 bottom-0 h-[2px] bg-gray-200/55 rounded-full opacity-0 transition-opacity cursor-pointer z-20">
                <div id="panorama-editor-child-scrollbar-thumb" class="h-[2px] bg-gray-300/75 rounded-full cursor-pointer"></div>
            </div>
            <button type="button" data-scroll-target="panorama-editor-child-tabs" data-scroll-dir="1" class="absolute right-0 top-0 bottom-0 w-4 inline-flex items-center justify-center text-[10px] text-gray-500 hover:text-gray-700 bg-white/95 border-l border-gray-200 z-10"><i class="fa-solid fa-angle-right"></i></button>
        </div>
    </div>
    <div class="relative h-[112px]">
        <button type="button" data-scroll-target="panorama-editor-scene-list" data-scroll-dir="-1" class="absolute left-0 top-0 bottom-0 w-4 inline-flex items-center justify-center text-[10px] text-gray-500 hover:text-gray-700 bg-white/95 border-r border-gray-200 z-10"><i class="fa-solid fa-angle-left"></i></button>
        <div id="panorama-editor-scene-list" class="absolute inset-y-0 left-4 right-4 overflow-x-auto overflow-y-hidden px-2 py-[4px] text-sm text-gray-600">
            <div class="text-gray-400 px-2 py-3">正在加载项目分组...</div>
        </div>
        <div id="panorama-editor-scene-scrollbar-track" class="absolute left-4 right-4 bottom-[2px] h-[2px] bg-gray-200/55 rounded-full opacity-0 transition-opacity cursor-pointer">
            <div id="panorama-editor-scene-scrollbar-thumb" class="h-[2px] bg-gray-300/75 rounded-full cursor-pointer"></div>
        </div>
        <button type="button" data-scroll-target="panorama-editor-scene-list" data-scroll-dir="1" class="absolute right-0 top-0 bottom-0 w-4 inline-flex items-center justify-center text-[10px] text-gray-500 hover:text-gray-700 bg-white/95 border-l border-gray-200 z-10"><i class="fa-solid fa-angle-right"></i></button>
    </div>
    <div id="panorama-editor-folder-menu" class="hidden fixed z-[90] w-max rounded-md border border-gray-200 bg-white shadow-lg py-1">
        <button type="button" data-folder-action="rename" class="flex items-center gap-1.5 px-3 h-8 text-xs text-gray-700 hover:bg-gray-100 cursor-pointer whitespace-nowrap"><i class="fa-solid fa-pen-to-square w-3.5 text-center"></i><span>编辑分组</span></button>
        <button type="button" data-folder-action="delete" class="flex items-center gap-1.5 px-3 h-8 text-xs text-red-600 hover:bg-red-50 cursor-pointer whitespace-nowrap"><i class="fa-solid fa-trash w-3.5 text-center"></i><span>删除分组</span></button>
    </div>
</div>
