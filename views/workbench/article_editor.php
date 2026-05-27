<?php
?>
<div id="tw-article-overlay" class="hidden fixed inset-0 flex items-center justify-center bg-slate-950/60 backdrop-blur-sm opacity-0 transition-opacity duration-200" style="z-index: 90;">
    <div id="tw-article-panel" class="mx-3 flex h-[92vh] w-full max-w-6xl scale-95 flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl opacity-0 transition-all duration-200 select-text">
        <div class="flex items-center justify-between border-b border-slate-200 bg-white/95 px-4 sm:px-6 py-3 sm:py-4 backdrop-blur select-none" ondblclick="ArticleEditor.onHeaderDblClick(event)">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <div class="hidden sm:flex h-10 w-10 items-center justify-center rounded-xl bg-primary/10 text-primary"><i class="fa fa-pen-to-square"></i></div>
                <div class="min-w-0">
                    <h3 id="tw-article-title" class="text-sm sm:text-base font-semibold text-slate-800 truncate">新建文章</h3>
                </div>
            </div>
            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <span id="tw-article-save-status" class="rounded-md bg-emerald-50 px-2 sm:px-2.5 py-1 text-[10px] sm:text-xs font-medium text-emerald-600 whitespace-nowrap">已保存</span>
                <span id="tw-article-counts" class="hidden sm:inline-block rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 whitespace-nowrap">0 字 / 0 词</span>
                <button type="button" id="tw-article-md-mode-btn" class="inline-flex h-8 w-8 sm:h-9 sm:w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 font-bold text-xs transition hover:border-primary/40 hover:text-primary bg-slate-50" onclick="ArticleEditor.toggleMarkdownMode()" title="切换 Markdown 模式">MD</button>
                <button type="button" id="tw-article-fullscreen-btn" class="hidden sm:inline-flex h-8 w-8 sm:h-9 sm:w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-primary/40 hover:text-primary" onclick="ArticleEditor.toggleFullscreen()"><i class="fa fa-expand"></i></button>
                <button type="button" class="inline-flex h-8 w-8 sm:h-9 sm:w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-red-200 hover:text-red-500" onclick="closeArticleEditorModal()"><i class="fa fa-xmark"></i></button>
            </div>
        </div>
        <form id="tw-article-form" class="flex min-h-0 flex-1 flex-col bg-slate-50">
            <div class="border-b border-slate-200 bg-white px-3 sm:px-4 py-2 sm:py-4 shrink-0">
                <input type="text" name="article_title" class="h-10 sm:h-12 w-full rounded-lg sm:rounded-xl border border-slate-200 bg-slate-50 px-3 sm:px-4 text-base sm:text-lg font-semibold text-slate-700 outline-none transition focus:border-primary/50 focus:bg-white focus:ring-2 sm:focus:ring-4 focus:ring-primary/10" placeholder="输入文章标题...">
            </div>
            <div id="tw-article-toolbar-container" class="border-b border-slate-200 bg-white px-2 sm:px-4 py-2 sm:py-3 shrink-0 overflow-x-auto min-[1455px]:overflow-visible tw-editor-toolbar-scroll">
                <div id="tw-article-toolbar" class="flex items-center gap-1.5 sm:gap-2 w-max min-w-full pb-1 sm:pb-0 min-[1455px]:flex-wrap min-[1455px]:w-full min-[1455px]:pb-0">
                    <div class="inline-flex overflow-hidden rounded-lg border border-slate-200">
                        <button type="button" class="tw-editor-btn" data-action="undo" onclick="ArticleEditor.cmd('undo')" title="撤销"><i class="fa fa-undo"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="redo" onclick="ArticleEditor.cmd('redo')" title="重做"><i class="fa fa-repeat"></i></button>
                    </div>
                    <select id="tw-article-heading" class="tw-editor-select" onchange="ArticleEditor.cmd('heading', this.value)">
                        <option value="p">正文</option>
                        <option value="1">标题 1</option>
                        <option value="2">标题 2</option>
                        <option value="3">标题 3</option>
                        <option value="4">标题 4</option>
                        <option value="5">标题 5</option>
                        <option value="6">标题 6</option>
                    </select>
                    <select id="tw-article-font-name" class="tw-editor-select" onchange="ArticleEditor.cmd('fontName', this.value)">
                        <option value="">默认字体</option>
                        <option value="Arial">Arial</option>
                        <option value="'Times New Roman'">Times New Roman</option>
                        <option value="'Courier New'">Courier New</option>
                        <option value="Georgia">Georgia</option>
                        <option value="Verdana">Verdana</option>
                        <option value="Tahoma">Tahoma</option>
                        <option value="'Microsoft YaHei'">微软雅黑</option>
                        <option value="SimSun">宋体</option>
                        <option value="SimHei">黑体</option>
                    </select>
                    <select id="tw-article-font-size" class="tw-editor-select" onchange="ArticleEditor.cmd('fontSize', this.value)">
                        <option value="">字号</option>
                        <option value="12px">12</option>
                        <option value="14px">14</option>
                        <option value="16px">16</option>
                        <option value="18px">18</option>
                        <option value="24px">24</option>
                        <option value="32px">32</option>
                        <option value="48px">48</option>
                    </select>
                    <div class="inline-flex overflow-hidden rounded-lg border border-slate-200">
                        <button type="button" class="tw-editor-btn" data-action="bold" onclick="ArticleEditor.cmd('bold')" title="加粗"><i class="fa fa-bold"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="italic" onclick="ArticleEditor.cmd('italic')" title="斜体"><i class="fa fa-italic"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="underline" onclick="ArticleEditor.cmd('underline')" title="下划线"><i class="fa fa-underline"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="strike" onclick="ArticleEditor.cmd('strike')" title="删除线"><i class="fa fa-strikethrough"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="code" onclick="ArticleEditor.cmd('code')" title="行内代码"><i class="fa fa-code"></i></button>
                    </div>
                    <div class="flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2 py-1.5">
                        <div class="relative">
                            <button type="button" id="tw-article-forecolor-btn" class="tw-color-btn" onclick="ArticleEditor.toggleColorPanel('fore')" title="字体颜色">
                                <i class="fa fa-font text-xs text-slate-700"></i>
                                <span id="tw-article-forecolor-dot" class="tw-color-dot" style="background:#000000"></span>
                            </button>
                            <div id="tw-article-forecolor-panel" class="tw-color-panel hidden">
                                <div class="flex items-center justify-between px-2.5 py-2">
                                    <span class="text-xs font-semibold text-slate-700">字体颜色</span>
                                    <button type="button" class="tw-color-link" onclick="ArticleEditor.resetColor('fore')">默认</button>
                                </div>
                                <div class="tw-color-grid px-2.5 pb-2.5">
                                    <button type="button" class="tw-color-swatch" style="background:#000000" onclick="ArticleEditor.applyColor('fore','#000000')"></button>
                                    <button type="button" class="tw-color-swatch" style="background:#475569" onclick="ArticleEditor.applyColor('fore','#475569')"></button>
                                    <button type="button" class="tw-color-swatch" style="background:#2563eb" onclick="ArticleEditor.applyColor('fore','#2563eb')"></button>
                                    <button type="button" class="tw-color-swatch" style="background:#16a34a" onclick="ArticleEditor.applyColor('fore','#16a34a')"></button>
                                    <button type="button" class="tw-color-swatch" style="background:#f59e0b" onclick="ArticleEditor.applyColor('fore','#f59e0b')"></button>
                                    <button type="button" class="tw-color-swatch" style="background:#ef4444" onclick="ArticleEditor.applyColor('fore','#ef4444')"></button>
                                    <button type="button" class="tw-color-swatch" style="background:#a855f7" onclick="ArticleEditor.applyColor('fore','#a855f7')"></button>
                                    <button type="button" class="tw-color-swatch" style="background:#ec4899" onclick="ArticleEditor.applyColor('fore','#ec4899')"></button>
                                </div>
                                <div class="flex items-center justify-between border-t border-slate-200 px-2.5 py-2">
                                    <span class="text-xs text-slate-500">自定义</span>
                                    <label class="tw-color-custom" title="自定义颜色">
                                        <span id="tw-article-forecolor-custom" class="tw-color-custom-swatch" style="background:#000000"></span>
                                        <input id="tw-article-forecolor-input" type="color" value="#000000" oninput="ArticleEditor.previewColor('fore', this.value)" onchange="ArticleEditor.applyColor('fore', this.value)">
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="relative">
                            <button type="button" id="tw-article-hilitecolor-btn" class="tw-color-btn" onclick="ArticleEditor.toggleColorPanel('hilite')" title="背景颜色">
                                <i class="fa fa-paint-brush text-xs text-slate-700"></i>
                                <span id="tw-article-hilitecolor-dot" class="tw-color-dot" style="background:#ffffff"></span>
                            </button>
                            <div id="tw-article-hilitecolor-panel" class="tw-color-panel hidden">
                                <div class="flex items-center justify-between px-2.5 py-2">
                                    <span class="text-xs font-semibold text-slate-700">背景颜色</span>
                                    <button type="button" class="tw-color-link" onclick="ArticleEditor.resetColor('hilite')">默认</button>
                                </div>
                                <div class="tw-color-grid px-2.5 pb-2.5">
                                    <button type="button" class="tw-color-swatch" style="background:#ffffff" onclick="ArticleEditor.applyColor('hilite','#ffffff')"></button>
                                    <button type="button" class="tw-color-swatch" style="background:#fef3c7" onclick="ArticleEditor.applyColor('hilite','#fef3c7')"></button>
                                    <button type="button" class="tw-color-swatch" style="background:#dcfce7" onclick="ArticleEditor.applyColor('hilite','#dcfce7')"></button>
                                    <button type="button" class="tw-color-swatch" style="background:#dbeafe" onclick="ArticleEditor.applyColor('hilite','#dbeafe')"></button>
                                    <button type="button" class="tw-color-swatch" style="background:#fee2e2" onclick="ArticleEditor.applyColor('hilite','#fee2e2')"></button>
                                    <button type="button" class="tw-color-swatch" style="background:#fce7f3" onclick="ArticleEditor.applyColor('hilite','#fce7f3')"></button>
                                    <button type="button" class="tw-color-swatch" style="background:#e9d5ff" onclick="ArticleEditor.applyColor('hilite','#e9d5ff')"></button>
                                    <button type="button" class="tw-color-swatch" style="background:#e2e8f0" onclick="ArticleEditor.applyColor('hilite','#e2e8f0')"></button>
                                </div>
                                <div class="flex items-center justify-between border-t border-slate-200 px-2.5 py-2">
                                    <span class="text-xs text-slate-500">自定义</span>
                                    <label class="tw-color-custom" title="自定义颜色">
                                        <span id="tw-article-hilitecolor-custom" class="tw-color-custom-swatch" style="background:#ffffff"></span>
                                        <input id="tw-article-hilitecolor-input" type="color" value="#ffffff" oninput="ArticleEditor.previewColor('hilite', this.value)" onchange="ArticleEditor.applyColor('hilite', this.value)">
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="inline-flex overflow-hidden rounded-lg border border-slate-200">
                        <button type="button" class="tw-editor-btn" data-action="bulletList" onclick="ArticleEditor.cmd('bulletList')" title="无序列表"><i class="fa fa-list-ul"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="orderedList" onclick="ArticleEditor.cmd('orderedList')" title="有序列表"><i class="fa fa-list-ol"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="taskList" onclick="ArticleEditor.cmd('taskList')" title="任务列表"><i class="fa fa-square-check"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="blockquote" onclick="ArticleEditor.cmd('blockquote')" title="引用"><i class="fa fa-quote-left"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="codeBlock" onclick="ArticleEditor.cmd('codeBlock')" title="代码块"><i class="fa fa-file-code"></i></button>
                    </div>
                    <div class="inline-flex overflow-hidden rounded-lg border border-slate-200">
                        <button type="button" class="tw-editor-btn" data-action="justifyLeft" onclick="ArticleEditor.cmd('justifyLeft')" title="左对齐"><i class="fa fa-align-left"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="justifyCenter" onclick="ArticleEditor.cmd('justifyCenter')" title="居中"><i class="fa fa-align-center"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="justifyRight" onclick="ArticleEditor.cmd('justifyRight')" title="右对齐"><i class="fa fa-align-right"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="justifyFull" onclick="ArticleEditor.cmd('justifyFull')" title="两端对齐"><i class="fa fa-align-justify"></i></button>
                    </div>
                    <div class="relative">
                        <button type="button" id="tw-article-table-menu-btn" class="tw-editor-btn rounded-lg border border-slate-200 bg-white px-3" onclick="ArticleEditor.toggleTableMenu()"><i class="fa fa-table mr-1"></i>表格<i class="fa fa-caret-down ml-1 text-xs"></i></button>
                        <div id="tw-article-table-menu" class="absolute left-0 top-11 z-20 hidden w-44 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl">
                            <button type="button" class="tw-editor-menu-item" onclick="ArticleEditor.cmd('insertTable')">插入表格</button>
                            <button type="button" class="tw-editor-menu-item" onclick="ArticleEditor.cmd('deleteTable')">删除表格</button>
                            <button type="button" class="tw-editor-menu-item" onclick="ArticleEditor.cmd('addRowAfter')">下方插行</button>
                            <button type="button" class="tw-editor-menu-item" onclick="ArticleEditor.cmd('deleteRow')">删除行</button>
                            <button type="button" class="tw-editor-menu-item" onclick="ArticleEditor.cmd('addColumnAfter')">右侧插列</button>
                            <button type="button" class="tw-editor-menu-item" onclick="ArticleEditor.cmd('deleteColumn')">删除列</button>
                            <button type="button" class="tw-editor-menu-item" onclick="ArticleEditor.cmd('mergeCells')">合并单元格</button>
                            <button type="button" class="tw-editor-menu-item" onclick="ArticleEditor.cmd('splitCell')">拆分单元格</button>
                        </div>
                    </div>
                    <div class="inline-flex overflow-hidden rounded-lg border border-slate-200">
                        <button type="button" class="tw-editor-btn" onclick="insertArticleLink()" title="插入链接"><i class="fa fa-link"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="unlink" onclick="ArticleEditor.cmd('unlink')" title="取消链接"><i class="fa fa-chain-broken"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="insertHorizontalRule" onclick="ArticleEditor.cmd('insertHorizontalRule')" title="分割线"><i class="fa fa-minus"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="superscript" onclick="ArticleEditor.cmd('superscript')" title="上标"><i class="fa fa-superscript"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" data-action="subscript" onclick="ArticleEditor.cmd('subscript')" title="下标"><i class="fa fa-subscript"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" onclick="ArticleEditor.cmd('clearFormat')" title="清除格式"><i class="fa fa-eraser"></i></button>
                    </div>
                    <div class="inline-flex overflow-hidden rounded-lg border border-slate-200">
                        <button type="button" class="tw-editor-btn" onclick="openArticleAssetPicker('image')" title="插入图片"><i class="fa fa-image"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" onclick="insertArticleImageUrl()" title="外部图片"><i class="fa fa-arrow-up-right-from-square"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" onclick="openArticleAssetPicker('video')" title="插入视频"><i class="fa fa-video"></i></button>
                        <button type="button" class="tw-editor-btn border-l border-slate-200" onclick="insertArticleVideoUrl()" title="外部视频"><i class="fa fa-link"></i></button>
                    </div>
                </div>
            </div>
            <div id="tw-article-editor-wrapper" class="relative flex min-h-0 flex-1 bg-white p-0">
                <div class="relative flex min-h-0 flex-1 flex-col overflow-hidden rounded-none border-0 bg-white">
                    <div id="tw-floating-menu" class="hidden absolute left-5 top-5 z-30 rounded-xl border border-slate-200 bg-white p-1 shadow-lg">
                        <button type="button" class="tw-editor-mini-btn" onclick="ArticleEditor.cmd('heading', '2')">H2</button>
                        <button type="button" class="tw-editor-mini-btn" onclick="ArticleEditor.cmd('bulletList')">列表</button>
                        <button type="button" class="tw-editor-mini-btn" onclick="ArticleEditor.cmd('orderedList')">有序</button>
                        <button type="button" class="tw-editor-mini-btn" onclick="ArticleEditor.cmd('blockquote')">引用</button>
                    </div>
                    <div id="tw-bubble-menu" class="hidden absolute left-5 top-5 z-30 rounded-xl border border-slate-200 bg-white p-1 shadow-lg">
                        <button type="button" class="tw-editor-mini-btn" onclick="ArticleEditor.cmd('bold')"><i class="fa fa-bold"></i></button>
                        <button type="button" class="tw-editor-mini-btn" onclick="ArticleEditor.cmd('italic')"><i class="fa fa-italic"></i></button>
                        <button type="button" class="tw-editor-mini-btn" onclick="ArticleEditor.cmd('underline')"><i class="fa fa-underline"></i></button>
                        <button type="button" class="tw-editor-mini-btn" onclick="insertArticleLink()"><i class="fa fa-link"></i></button>
                    </div>
                    <div id="tw-tiptap-container" class="tw-editor-prose flex-1 overflow-y-auto px-8 py-6 select-text"></div>
                    <textarea id="tw-markdown-editor" class="hidden absolute inset-0 w-full h-full p-8 font-mono text-sm text-slate-700 bg-slate-50 outline-none resize-none z-10" placeholder="在此输入 Markdown 源码..."></textarea>
                    <div id="tw-article-editor" style="display:none;"></div>
                </div>
            </div>
            <div class="flex items-center justify-end border-t border-slate-200 bg-white px-6 py-4">
                <div class="flex items-center gap-3">
                    <button type="button" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50" onclick="closeArticleEditorModal()">取消</button>
                    <button type="submit" class="rounded-xl bg-primary px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-primary/90"><i class="fa fa-save mr-1.5"></i>保存文章</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div id="tw-article-picker-overlay" class="hidden fixed inset-0 flex items-center justify-center bg-slate-950/60 backdrop-blur-sm opacity-0 transition-opacity duration-200" style="z-index: 95;">
    <div id="tw-article-picker-panel" class="mx-3 flex h-[78vh] w-full max-w-4xl scale-95 flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white opacity-0 shadow-2xl transition-all duration-200 select-text">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <h3 class="text-base font-semibold text-slate-800" id="tw-article-picker-title">选择素材</h3>
            <div class="flex items-center gap-2">
                <button id="tw-article-picker-max-btn" type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-primary/40 hover:text-primary" title="最大化" aria-label="最大化选择器" onclick="toggleArticleAssetPickerMaximize()"><i class="fa fa-expand"></i></button>
                <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-red-200 hover:text-red-500" onclick="closeArticleAssetPicker()"><i class="fa fa-xmark"></i></button>
            </div>
        </div>
        <iframe id="tw-article-picker-iframe" class="flex-1 w-full h-full border-none" src="about:blank"></iframe>
    </div>
</div>

<div id="tw-article-unsaved-overlay" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 opacity-0 transition-opacity duration-200" style="z-index: 110;">
    <div id="tw-article-unsaved-panel" class="w-full max-w-md mx-4 scale-95 rounded-xl bg-white shadow-2xl opacity-0 transition-all duration-200">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-3">
            <div class="bg-amber-100 text-amber-700 w-8 h-8 rounded-full flex items-center justify-center text-sm font-semibold">!</div>
            <h3 class="text-base font-semibold text-gray-800">未保存的更改</h3>
        </div>
        <div class="px-5 py-4 text-sm text-gray-700">当前内容尚未保存，是否保存后再关闭？</div>
        <div class="px-5 py-4 border-t border-gray-100 flex justify-end gap-2">
            <button type="button" class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-gray-700 hover:bg-gray-50" onclick="closeArticleUnsavedModal()">继续编辑</button>
            <button type="button" class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-gray-700 hover:bg-gray-50" onclick="discardAndCloseArticleEditor()">不保存</button>
            <button type="button" class="px-4 py-2 rounded-lg bg-primary text-white hover:bg-primary/90" onclick="saveAndCloseArticleEditor()">保存</button>
        </div>
    </div>
</div>

<style>
.tw-editor-btn{height:36px;padding:0 12px;background:#fff;color:#334155;font-size:13px;display:inline-flex;align-items:center;justify-content:center;transition:all .15s}
.tw-editor-btn:hover{background:#f8fafc;color:#2563eb}
.tw-editor-btn.is-active{background:#eff6ff;color:#2563eb}
.tw-editor-select{height:36px;border:1px solid #e2e8f0;border-radius:.75rem;background:#fff;padding:0 .75rem;font-size:13px;color:#334155;outline:none}
.tw-editor-select:focus{border-color:#93c5fd;box-shadow:0 0 0 3px rgba(59,130,246,.15)}
.tw-editor-menu-item{display:block;width:100%;border-radius:.6rem;padding:.45rem .6rem;text-align:left;font-size:13px;color:#334155}
.tw-editor-menu-item:hover{background:#f1f5f9}
.tw-editor-mini-btn{height:30px;min-width:30px;border-radius:.55rem;padding:0 .55rem;font-size:12px;color:#334155;transition:all .15s}
.tw-editor-mini-btn:hover{background:#f1f5f9;color:#2563eb}
.tw-color-btn{position:relative;display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:8px;transition:background .15s}
.tw-color-btn:hover{background:#f1f5f9}
.tw-color-dot{position:absolute;left:4px;right:4px;bottom:3px;height:3px;border-radius:999px;box-shadow:inset 0 0 0 1px rgba(15,23,42,.12)}
.tw-color-panel{position:absolute;top:30px;left:0;z-index:40;width:220px;border:1px solid #e2e8f0;border-radius:14px;background:#fff;box-shadow:0 20px 50px rgba(15,23,42,.12)}
.tw-color-grid{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));gap:8px}
.tw-color-swatch{width:20px;height:20px;border-radius:8px;border:1px solid rgba(15,23,42,.12);transition:transform .12s}
.tw-color-swatch:hover{transform:translateY(-1px)}
.tw-color-link{display:inline-flex;align-items:center;justify-content:center;height:26px;padding:0 10px;border-radius:10px;border:1px solid #e2e8f0;background:#f8fafc;font-size:12px;font-weight:600;color:#334155;transition:all .12s}
.tw-color-link:hover{background:#f1f5f9;border-color:#cbd5e1;color:#0f172a}
.tw-color-custom{position:relative;display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:8px;border:1px solid #e2e8f0;overflow:hidden;background:#fff}
.tw-color-custom-swatch{position:absolute;inset:2px;border-radius:6px;box-shadow:inset 0 0 0 1px rgba(15,23,42,.12)}
.tw-color-custom input[type="color"]{position:absolute;inset:0;width:100%;height:100%;opacity:0;border:0;padding:0;background:transparent;cursor:pointer}
.tw-selection-hidden ::selection{background:transparent}
.tw-selection-hidden ::-moz-selection{background:transparent}
.tw-selection-hidden .ProseMirror-selectednode{outline-color:transparent !important}
.tw-editor-toolbar-scroll::-webkit-scrollbar { height: 4px; }
.tw-editor-toolbar-scroll::-webkit-scrollbar-track { background: transparent; }
.tw-editor-toolbar-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
.tw-editor-toolbar-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
</style>

<?php include __DIR__ . '/../partials/article_prose_styles.php'; ?>

<script>
window.loadArticleTiptap = window.loadArticleTiptap || function() {
    if (window.TiptapClasses) {
        return Promise.resolve(window.TiptapClasses)
    }
    if (window.__articleTiptapPromise) {
        return window.__articleTiptapPromise
    }
    var tiptapModuleBases = <?php echo json_encode(array_values(array_unique(array_filter([
        rtrim((string) ($tiptapModuleBaseUrl ?? 'https://esm.sh'), '/'),
        rtrim((string) ($tiptapModuleBackupBaseUrl ?? ''), '/')
    ], static fn ($value) => trim((string) $value) !== ''))), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var tiptapImportUrl = function(baseUrl, path) {
        path = String(path || '').replace(/^\/+/, '');
        return String(baseUrl || '').replace(/\/$/, '') + '/' + path;
    };
    var tiptapModulePaths = [
        '@tiptap/core@2.12.0',
        '@tiptap/pm@2.12.0/state',
        '@tiptap/pm@2.12.0/model',
        '@tiptap/starter-kit@2.12.0',
        '@tiptap/extension-underline@2.12.0',
        '@tiptap/extension-text-style@2.12.0',
        '@tiptap/extension-color@2.12.0',
        '@tiptap/extension-highlight@2.12.0',
        '@tiptap/extension-subscript@2.12.0',
        '@tiptap/extension-superscript@2.12.0',
        '@tiptap/extension-text-align@2.12.0',
        '@tiptap/extension-link@2.12.0',
        '@tiptap/extension-image@2.12.0',
        '@tiptap/extension-font-family@2.12.0',
        '@tiptap/extension-table@2.12.0',
        '@tiptap/extension-table-row@2.12.0',
        '@tiptap/extension-table-header@2.12.0',
        '@tiptap/extension-table-cell@2.12.0',
        '@tiptap/extension-task-list@2.12.0',
        '@tiptap/extension-task-item@2.12.0',
        '@tiptap/extension-placeholder@2.12.0',
        '@tiptap/extension-bubble-menu@2.12.0',
        '@tiptap/extension-floating-menu@2.12.0',
        '@tiptap/extension-character-count@2.12.0',
        '@tiptap/extension-typography@2.12.0',
        '@tiptap/extension-horizontal-rule@2.12.0',
        'tiptap-markdown@0.8.10'
    ];
    var importModulesFromBase = function(baseUrl) {
        return Promise.all(tiptapModulePaths.map(function(modulePath) {
            return import(tiptapImportUrl(baseUrl, modulePath));
        }));
    };
    window.__articleTiptapPromise = importModulesFromBase(tiptapModuleBases[0] || 'https://esm.sh').catch(function(primaryError) {
        if (tiptapModuleBases.length < 2 || !tiptapModuleBases[1] || tiptapModuleBases[1] === tiptapModuleBases[0]) {
            throw primaryError;
        }
        return importModulesFromBase(tiptapModuleBases[1]);
    }).then(function(modules) {
        var core = modules[0]
        var pmState = modules[1]
        var pmModel = modules[2]
        var StarterKit = modules[3].default
        var Underline = modules[4].default
        var TextStyle = modules[5].default
        var Color = modules[6].default
        var Highlight = modules[7].default
        var Subscript = modules[8].default
        var Superscript = modules[9].default
        var TextAlign = modules[10].default
        var Link = modules[11].default
        var Image = modules[12].default
        var FontFamily = modules[13].default
        var Table = modules[14].default
        var TableRow = modules[15].default
        var TableHeader = modules[16].default
        var TableCell = modules[17].default
        var TaskList = modules[18].default
        var TaskItem = modules[19].default
        var Placeholder = modules[20].default
        var BubbleMenu = modules[21].default
        var FloatingMenu = modules[22].default
        var CharacterCount = modules[23].default
        var Typography = modules[24].default
        var HorizontalRule = modules[25].default
        var Markdown = modules[26].Markdown
        var Editor = core.Editor
        var Extension = core.Extension
        var Node = core.Node
        var mergeAttributes = core.mergeAttributes
        var Plugin = pmState.Plugin
        var DOMSerializer = pmModel.DOMSerializer

        var CustomImage = Image.extend({
            draggable: true,
            addAttributes() {
                return {
                    ...this.parent?.(),
                    style: {
                        default: null,
                        parseHTML: function(element) { return element.getAttribute('style') },
                        renderHTML: function(attributes) {
                            if (!attributes.style) return {}
                            return { style: attributes.style }
                        },
                    },
                }
            },
        })

        var DraggableHorizontalRule = HorizontalRule.extend({
            draggable: true,
            selectable: true,
        })

        var DraggableTable = Table.extend({
            draggable: true,
        })

        var CutWholeTable = Extension.create({
            name: 'cutWholeTable',
            addProseMirrorPlugins() {
                var findTablePos = function($pos) {
                    for (var d = $pos.depth; d > 0; d--) {
                        var node = $pos.node(d)
                        if (node?.type?.name === 'table') return $pos.before(d)
                    }
                    return null
                }
                return [
                    new Plugin({
                        props: {
                            handleDOMEvents: {
                                cut: function(view, event) {
                                    var state = view.state
                                    var selection = state.selection
                                    if (!selection?.$from || !selection?.$to) return false
                                    var fromTablePos = findTablePos(selection.$from)
                                    if (fromTablePos === null) return false
                                    var toTablePos = findTablePos(selection.$to)
                                    if (toTablePos === null || toTablePos !== fromTablePos) return false
                                    var tableNode = state.doc.nodeAt(fromTablePos)
                                    if (!tableNode) return false
                                    var to = fromTablePos + tableNode.nodeSize
                                    var slice = state.doc.slice(fromTablePos, to)

                                    var e = event
                                    if (!e?.clipboardData) return false
                                    e.preventDefault()

                                    var serializer = DOMSerializer.fromSchema(state.schema)
                                    var wrap = document.createElement('div')
                                    wrap.appendChild(serializer.serializeFragment(slice.content))
                                    var html = wrap.innerHTML
                                    var text = slice.content.textBetween(0, slice.content.size, '\n\n')
                                    e.clipboardData.setData('text/html', html)
                                    e.clipboardData.setData('text/plain', text)

                                    view.dispatch(state.tr.deleteRange(fromTablePos, to).scrollIntoView())
                                    return true
                                },
                            },
                        },
                    }),
                ]
            },
        })

        var CleanupEmptyParagraphs = Extension.create({
            name: 'cleanupEmptyParagraphs',
            addProseMirrorPlugins() {
                return [
                    new Plugin({
                        appendTransaction: function(transactions, oldState, newState) {
                            var docChanged = transactions.some(function(tr) { return tr.docChanged })
                            if (!docChanged) return null
                            if (newState.doc.childCount <= 1) return null

                            var isDrop = transactions.some(function(tr) {
                                return tr.getMeta('uiEvent') === 'drop' || tr.getMeta('uiEvent') === 'dragdrop'
                            })
                            var deletionsByFrom = new Map()
                            var pos = 0
                            var lastWasEmptyPara = false

                            for (var i = 0; i < newState.doc.childCount; i++) {
                                var node = newState.doc.child(i)
                                var isEmptyPara = node.type.name === 'paragraph' && node.content.size === 0
                                var prev = i > 0 ? newState.doc.child(i - 1) : null
                                var next = i < newState.doc.childCount - 1 ? newState.doc.child(i + 1) : null
                                if (isEmptyPara) {
                                    var shouldTrimEdge = i === 0 || i === newState.doc.childCount - 1
                                    var shouldRemoveDuplicate = lastWasEmptyPara
                                    var shouldRemoveDropGap = isDrop && prev && next
                                        && !(prev.type.name === 'paragraph' && prev.content.size === 0)
                                        && !(next.type.name === 'paragraph' && next.content.size === 0)
                                    if (shouldTrimEdge || shouldRemoveDuplicate || shouldRemoveDropGap) {
                                        deletionsByFrom.set(pos, { from: pos, to: pos + node.nodeSize })
                                    }
                                }
                                lastWasEmptyPara = isEmptyPara
                                pos += node.nodeSize
                            }

                            var deletions = Array.from(deletionsByFrom.values())
                            if (deletions.length === 0) return null
                            if (deletions.length >= newState.doc.childCount) deletions.pop()

                            var tr = newState.tr
                            deletions
                                .sort(function(a, b) { return b.from - a.from })
                                .forEach(function(range) { tr.delete(range.from, range.to) })

                            return tr.docChanged ? tr : null
                        },
                    }),
                ]
            },
        })

        var FontSize = Extension.create({
            name: 'fontSize',
            addOptions() {
                return { types: ['textStyle'] }
            },
            addGlobalAttributes() {
                return [{
                    types: this.options.types,
                    attributes: {
                        fontSize: {
                            default: null,
                            parseHTML: function(element) { return element.style.fontSize || null },
                            renderHTML: function(attributes) {
                                if (!attributes.fontSize) return {}
                                return { style: 'font-size:' + attributes.fontSize }
                            },
                        },
                    },
                }]
            },
            addCommands() {
                return {
                    setFontSize: function(fontSize) { return function(ctx) { return ctx.chain().setMark('textStyle', { fontSize: fontSize }).run() } },
                    unsetFontSize: function() { return function(ctx) { return ctx.chain().setMark('textStyle', { fontSize: null }).removeEmptyTextStyle().run() } },
                }
            },
        })

        var Video = Node.create({
            name: 'video',
            group: 'block',
            draggable: true,
            selectable: true,
            addAttributes() {
                return {
                    src: { default: null },
                    controls: { default: true },
                    style: { default: 'max-width:100%;height:auto;' },
                }
            },
            parseHTML() {
                return [{ tag: 'video' }]
            },
            renderHTML: function(ctx) {
                return ['video', mergeAttributes(ctx.HTMLAttributes)]
            },
            addCommands() {
                return {
                    setVideo: function(attrs) {
                        return function(ctx) { return ctx.commands.insertContent({ type: 'video', attrs: attrs }) }
                    },
                }
            },
        })

        window.TiptapClasses = {
            Editor: Editor,
            StarterKit: StarterKit,
            Underline: Underline,
            TextStyle: TextStyle,
            Color: Color,
            Highlight: Highlight,
            Subscript: Subscript,
            Superscript: Superscript,
            TextAlign: TextAlign,
            Link: Link,
            Image: CustomImage,
            FontFamily: FontFamily,
            FontSize: FontSize,
            Video: Video,
            Table: DraggableTable,
            TableRow: TableRow,
            TableHeader: TableHeader,
            TableCell: TableCell,
            TaskList: TaskList,
            TaskItem: TaskItem,
            Placeholder: Placeholder,
            BubbleMenu: BubbleMenu,
            FloatingMenu: FloatingMenu,
            CharacterCount: CharacterCount,
            Typography: Typography,
            HorizontalRule: DraggableHorizontalRule,
            CleanupEmptyParagraphs: CleanupEmptyParagraphs,
            CutWholeTable: CutWholeTable,
            Markdown: Markdown,
        }
        window.dispatchEvent(new Event('tiptap-loaded'))
        return window.TiptapClasses
    }).catch(function(error) {
        window.__articleTiptapPromise = null
        throw error
    })
    return window.__articleTiptapPromise
}
</script>

<script>
window.ArticleEditor = (() => {
    let editorInstance = null
    let isTiptapReady = false
    let pendingLoad = null
    let hasPendingLoad = false
    let isSaved = true
    let uiGuardsBound = false
    let activeMedia = null
    let resizerOverlay = null
    let isMarkdownMode = false
    const ro = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(() => updateResizerPosition()) : null

    const bindUiSelectionGuards = () => {
        if (uiGuardsBound) return
        uiGuardsBound = true
        const roots = [
            document.getElementById('tw-article-panel'),
            document.getElementById('tw-article-action-overlay'),
            document.getElementById('tw-article-picker-overlay'),
            document.getElementById('tw-article-unsaved-overlay'),
        ].filter(Boolean)
        const handler = (e) => {
            const target = e.target
            if (!target || typeof target.closest !== 'function') return
            const btn = target.closest('button')
            const isColorInput = typeof target.matches === 'function' && target.matches('input[type="color"]')
            const label = target.closest('label')
            const isColorLabel = !!(label && label.querySelector && label.querySelector('input[type="color"]'))
            if (!btn && !isColorInput && !isColorLabel) return
            e.preventDefault()
        }
        roots.forEach((root) => {
            root.addEventListener('pointerdown', handler, true)
            root.addEventListener('mousedown', handler, true)
        })
    }

    const sanitizeUrl = (url) => {
        const value = String(url || '').trim()
        if (!value) return ''
        if (/^(javascript|vbscript|data):/i.test(value)) return ''
        return value
    }

    const updateHiddenInput = () => {
        if (!editorInstance) return
        const hidden = document.getElementById('tw-article-editor')
        if (hidden) {
            if (isMarkdownMode) {
                const mdEditor = document.getElementById('tw-markdown-editor')
                if (mdEditor) hidden.innerHTML = mdEditor.value
            } else {
                hidden.innerHTML = editorInstance.getHTML()
            }
        }
    }

    const updateCounts = () => {
        const target = document.getElementById('tw-article-counts')
        if (!target) return
        
        if (isMarkdownMode) {
            const mdEditor = document.getElementById('tw-markdown-editor')
            if (mdEditor) {
                const text = mdEditor.value || ''
                const chars = text.length
                const words = text.trim().split(/\s+/).filter(w => w.length > 0).length
                target.textContent = `${chars} 字 / ${words} 词`
            }
        } else {
            if (!editorInstance) return
            const chars = editorInstance.storage.characterCount.characters()
            const words = editorInstance.storage.characterCount.words()
            target.textContent = `${chars} 字 / ${words} 词`
        }
    }

    const setSaveStatus = (saved) => {
        isSaved = !!saved
        const statusEl = document.getElementById('tw-article-save-status')
        if (!statusEl) return
        if (isSaved) {
            statusEl.textContent = '已保存'
            statusEl.className = 'rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-600'
            return
        }
        statusEl.textContent = '未保存'
        statusEl.className = 'rounded-md bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-600'
    }

    const toggleButtonState = (action, active) => {
        const btn = document.querySelector(`[data-action="${action}"]`)
        if (!btn) return
        if (active) btn.classList.add('is-active')
        else btn.classList.remove('is-active')
    }

    const normalizeFontValue = (v) => String(v || '').replaceAll('"', '').replaceAll("'", '').trim().toLowerCase()

    const setSelectionHidden = (hidden) => {
        const container = document.getElementById('tw-tiptap-container')
        if (!container) return
        if (hidden) container.classList.add('tw-selection-hidden')
        else container.classList.remove('tw-selection-hidden')
    }

    const stripStoredMarks = (kind) => {
        if (!editorInstance) return
        const { state, view } = editorInstance
        const stored = state.storedMarks
        if (!stored || stored.length === 0) return
        const next = []
        stored.forEach((m) => {
            const name = m.type?.name
            if (kind === 'hilite') {
                if (name !== 'highlight') next.push(m)
                return
            }
            if (name !== 'textStyle') {
                next.push(m)
                return
            }
            const attrs = { ...(m.attrs || {}) }
            attrs.color = null
            const cleaned = {}
            Object.keys(attrs).forEach((k) => {
                const v = attrs[k]
                if (v !== null && v !== undefined && String(v) !== '') cleaned[k] = v
            })
            if (Object.keys(cleaned).length > 0) next.push(m.type.create(cleaned))
        })
        const tr = state.tr
        tr.setMeta('addToHistory', false)
        tr.setStoredMarks(next.length ? next : null)
        view.dispatch(tr)
    }

    const closeColorPanels = () => {
        const fore = document.getElementById('tw-article-forecolor-panel')
        const hilite = document.getElementById('tw-article-hilitecolor-panel')
        if (fore) fore.classList.add('hidden')
        if (hilite) hilite.classList.add('hidden')
        setSelectionHidden(false)
    }

    const updateToolbar = () => {
        if (!editorInstance) return
        toggleButtonState('bold', editorInstance.isActive('bold'))
        toggleButtonState('italic', editorInstance.isActive('italic'))
        toggleButtonState('underline', editorInstance.isActive('underline'))
        toggleButtonState('strike', editorInstance.isActive('strike'))
        toggleButtonState('code', editorInstance.isActive('code'))
        toggleButtonState('codeBlock', editorInstance.isActive('codeBlock'))
        toggleButtonState('blockquote', editorInstance.isActive('blockquote'))
        toggleButtonState('bulletList', editorInstance.isActive('bulletList'))
        toggleButtonState('orderedList', editorInstance.isActive('orderedList'))
        toggleButtonState('taskList', editorInstance.isActive('taskList'))
        toggleButtonState('superscript', editorInstance.isActive('superscript'))
        toggleButtonState('subscript', editorInstance.isActive('subscript'))
        toggleButtonState('justifyLeft', editorInstance.isActive({ textAlign: 'left' }))
        toggleButtonState('justifyCenter', editorInstance.isActive({ textAlign: 'center' }))
        toggleButtonState('justifyRight', editorInstance.isActive({ textAlign: 'right' }))
        toggleButtonState('justifyFull', editorInstance.isActive({ textAlign: 'justify' }))

        const headingEl = document.getElementById('tw-article-heading')
        if (headingEl) {
            let value = 'p'
            for (let i = 1; i <= 6; i++) {
                if (editorInstance.isActive('heading', { level: i })) {
                    value = String(i)
                    break
                }
            }
            headingEl.value = value
        }

        const fontSelect = document.getElementById('tw-article-font-name')
        if (fontSelect) {
            const current = normalizeFontValue(editorInstance.getAttributes('textStyle').fontFamily)
            let selected = ''
            Array.from(fontSelect.options).forEach((opt) => {
                if (normalizeFontValue(opt.value) === current) selected = opt.value
            })
            fontSelect.value = selected
        }

        const sizeSelect = document.getElementById('tw-article-font-size')
        if (sizeSelect) sizeSelect.value = editorInstance.getAttributes('textStyle').fontSize || ''
        const fore = editorInstance.getAttributes('textStyle').color || '#000000'
        const foreDot = document.getElementById('tw-article-forecolor-dot')
        if (foreDot) foreDot.style.background = fore
        const foreInput = document.getElementById('tw-article-forecolor-input')
        if (foreInput) foreInput.value = fore
        const foreCustom = document.getElementById('tw-article-forecolor-custom')
        if (foreCustom) foreCustom.style.background = fore

        const hilite = editorInstance.getAttributes('highlight').color || '#ffffff'
        const hiliteDot = document.getElementById('tw-article-hilitecolor-dot')
        if (hiliteDot) hiliteDot.style.background = hilite
        const hiliteInput = document.getElementById('tw-article-hilitecolor-input')
        if (hiliteInput) hiliteInput.value = hilite
        const hiliteCustom = document.getElementById('tw-article-hilitecolor-custom')
        if (hiliteCustom) hiliteCustom.style.background = hilite
    }

    const updateResizerPosition = () => {
        if (!activeMedia || !resizerOverlay) return
        const wrapper = document.getElementById('tw-article-editor-wrapper')
        if (!wrapper || !document.body.contains(activeMedia)) {
            clearResizer()
            return
        }
        const mediaRect = activeMedia.getBoundingClientRect()
        const wrapRect = wrapper.getBoundingClientRect()
        if (mediaRect.bottom < wrapRect.top || mediaRect.top > wrapRect.bottom) {
            resizerOverlay.style.display = 'none'
            return
        }
        resizerOverlay.style.display = 'block'
        resizerOverlay.style.left = `${mediaRect.left - wrapRect.left}px`
        resizerOverlay.style.top = `${mediaRect.top - wrapRect.top}px`
        resizerOverlay.style.width = `${mediaRect.width}px`
        resizerOverlay.style.height = `${mediaRect.height}px`
    }

    const clearResizer = () => {
        if (activeMedia && ro) ro.unobserve(activeMedia)
        activeMedia = null
        if (resizerOverlay) resizerOverlay.remove()
        resizerOverlay = null
    }

    const showResizer = (media) => {
        if (activeMedia === media) {
            updateResizerPosition()
            return
        }
        clearResizer()
        activeMedia = media
        if (ro) ro.observe(media)
        const wrapper = document.getElementById('tw-article-editor-wrapper')
        if (!wrapper) return
        resizerOverlay = document.createElement('div')
        resizerOverlay.className = 'absolute z-50 pointer-events-none'
        wrapper.appendChild(resizerOverlay)
        ;['nw', 'ne', 'sw', 'se'].forEach((pos) => {
            const handle = document.createElement('div')
            handle.className = `absolute h-3 w-3 rounded-sm border border-white bg-blue-500 shadow pointer-events-auto cursor-${pos}-resize`
            if (pos.includes('n')) handle.style.top = '-6px'
            else handle.style.bottom = '-6px'
            if (pos.includes('w')) handle.style.left = '-6px'
            else handle.style.right = '-6px'
            handle.onmousedown = (e) => {
                e.preventDefault()
                e.stopPropagation()
                const startX = e.clientX
                const startWidth = activeMedia.offsetWidth
                const startHeight = activeMedia.offsetHeight
                const ratio = startWidth / Math.max(startHeight, 1)
                const move = (ev) => {
                    const dx = ev.clientX - startX
                    const nextWidth = startWidth + (pos.includes('e') ? dx : -dx)
                    if (nextWidth < 30) return
                    activeMedia.style.width = `${nextWidth}px`
                    if (activeMedia.tagName === 'IMG') activeMedia.style.height = 'auto'
                    else activeMedia.style.height = `${Math.max(30, Math.round(nextWidth / ratio))}px`
                    updateResizerPosition()
                }
                const up = () => {
                    document.removeEventListener('mousemove', move)
                    document.removeEventListener('mouseup', up)
                    if (!editorInstance) return
                    const { state, view } = editorInstance
                    const { selection } = state
                    if (selection?.node && (selection.node.type.name === 'image' || selection.node.type.name === 'video')) {
                        view.dispatch(state.tr.setNodeMarkup(selection.from, null, {
                            ...selection.node.attrs,
                            style: `width:${activeMedia.style.width};${activeMedia.tagName === 'IMG' ? 'height:auto;' : `height:${activeMedia.style.height};`}`,
                        }))
                    }
                }
                document.addEventListener('mousemove', move)
                document.addEventListener('mouseup', up)
            }
            resizerOverlay.appendChild(handle)
        })
        updateResizerPosition()
    }

    const checkSelectionForMedia = () => {
        if (!editorInstance) return
        const selected = editorInstance.view.dom.querySelector('.ProseMirror-selectednode')
        if (selected && (selected.tagName === 'IMG' || selected.tagName === 'VIDEO')) showResizer(selected)
        else clearResizer()
    }

    const setTextAlign = (align) => {
        if (!editorInstance) return
        editorInstance.chain().focus().setTextAlign(align).run()
    }

    window.addEventListener('click', (e) => {
        const menu = document.getElementById('tw-article-table-menu')
        const trigger = document.getElementById('tw-article-table-menu-btn')
        if (!menu || !trigger) return
        if (menu.contains(e.target) || trigger.contains(e.target)) return
        menu.classList.add('hidden')
    })

    window.addEventListener('click', (e) => {
        const target = e.target
        const forePanel = document.getElementById('tw-article-forecolor-panel')
        const foreBtn = document.getElementById('tw-article-forecolor-btn')
        if (forePanel && foreBtn && !forePanel.contains(target) && !foreBtn.contains(target)) forePanel.classList.add('hidden')
        const hilitePanel = document.getElementById('tw-article-hilitecolor-panel')
        const hiliteBtn = document.getElementById('tw-article-hilitecolor-btn')
        if (hilitePanel && hiliteBtn && !hilitePanel.contains(target) && !hiliteBtn.contains(target)) hilitePanel.classList.add('hidden')
        if (forePanel?.classList.contains('hidden') && hilitePanel?.classList.contains('hidden')) setSelectionHidden(false)
    })

    window.addEventListener('tiptap-loaded', () => {
        isTiptapReady = true
        if (hasPendingLoad) {
            ArticleEditor.init()
            ArticleEditor.load(pendingLoad)
            hasPendingLoad = false
            pendingLoad = null
        }
    })

    return {
        init() {
            if (editorInstance || !window.TiptapClasses) return
            bindUiSelectionGuards()
            const c = window.TiptapClasses
            editorInstance = new c.Editor({
                element: document.getElementById('tw-tiptap-container'),
                content: '',
                extensions: [
                    c.StarterKit.configure({ horizontalRule: false }),
                    c.CleanupEmptyParagraphs,
                    c.CutWholeTable,
                    c.Underline,
                    c.TextStyle,
                    c.Color,
                    c.Highlight.configure({ multicolor: true }),
                    c.Subscript,
                    c.Superscript,
                    c.TextAlign.configure({ types: ['heading', 'paragraph'], alignments: ['left', 'center', 'right', 'justify'] }),
                    c.Link.configure({ openOnClick: false, autolink: true, linkOnPaste: true, HTMLAttributes: { rel: 'noopener noreferrer' } }),
                    c.Image.configure({ inline: true, allowBase64: true }),
                    c.FontFamily,
                    c.FontSize,
                    c.Video,
                    c.HorizontalRule,
                    c.Table.configure({ resizable: true }),
                    c.TableRow,
                    c.TableHeader,
                    c.TableCell,
                    c.TaskList,
                    c.TaskItem.configure({ nested: true }),
                    c.Placeholder.configure({ placeholder: '开始写作，输入 / 或使用上方工具栏排版内容...' }),
                    c.BubbleMenu.configure({ element: document.getElementById('tw-bubble-menu') }),
                    c.FloatingMenu.configure({ element: document.getElementById('tw-floating-menu') }),
                    c.CharacterCount,
                    c.Typography,
                    c.Markdown.configure({
                        html: true,
                        tightLists: true,
                        tightListClass: 'tight',
                        bulletListMarker: '-',
                        linkify: true,
                        breaks: true,
                    }),
                ],
                onCreate: () => {
                    updateHiddenInput()
                    updateToolbar()
                    updateCounts()
                    setSaveStatus(true)
                },
                onUpdate: () => {
                    updateHiddenInput()
                    updateToolbar()
                    updateCounts()
                    checkSelectionForMedia()
                    setSaveStatus(false)
                },
                onSelectionUpdate: () => {
                    updateToolbar()
                    checkSelectionForMedia()
                },
                onTransaction: () => {
                    updateToolbar()
                    checkSelectionForMedia()
                },
            })
            const container = document.getElementById('tw-tiptap-container')
            if (container) {
                container.addEventListener('scroll', () => updateResizerPosition())
                container.addEventListener('dragstart', () => clearResizer())
                container.addEventListener('drop', () => clearResizer())
            }
        },
        load(article) {
            if (!isTiptapReady) {
                pendingLoad = article || null
                hasPendingLoad = true
                return
            }
            if (!editorInstance) this.init()
            const titleEl = document.getElementById('tw-article-title')
            const form = document.getElementById('tw-article-form')
            const titleInput = form ? form.querySelector('input[name="article_title"]') : null
            const rawId = article && (article.id ?? article.article_id ?? article.articleId)
            window.articleEditingId = rawId ? parseInt(rawId, 10) : 0
            if (article) {
                if (titleEl) titleEl.textContent = '编辑文章'
                if (titleInput) titleInput.value = article.article_title || ''
                // tiptap-markdown extension handles setContent correctly for both HTML and Markdown
                editorInstance.commands.setContent(article.article_content || '')
            } else {
                if (titleEl) titleEl.textContent = '新建文章'
                if (titleInput) titleInput.value = ''
                editorInstance.commands.clearContent()
                // 新建文章时将光标放到标题输入框，便于立即输入标题
                requestAnimationFrame(() => {
                    if (!titleInput) return
                    try {
                        titleInput.focus({ preventScroll: true })
                    } catch (e) {
                        titleInput.focus()
                    }
                })
            }
            updateHiddenInput()
            updateToolbar()
            updateCounts()
            clearResizer()
            setSaveStatus(true)
        },
        cmd(action, val) {
            if (!editorInstance) return
            editorInstance.commands.focus()
            switch (action) {
                case 'undo': editorInstance.commands.undo(); break
                case 'redo': editorInstance.commands.redo(); break
                case 'bold': editorInstance.commands.toggleBold(); break
                case 'italic': editorInstance.commands.toggleItalic(); break
                case 'underline': editorInstance.commands.toggleUnderline(); break
                case 'strike': editorInstance.commands.toggleStrike(); break
                case 'code': editorInstance.commands.toggleCode(); break
                case 'blockquote': editorInstance.commands.toggleBlockquote(); break
                case 'codeBlock': editorInstance.commands.toggleCodeBlock(); break
                case 'bulletList': editorInstance.commands.toggleBulletList(); break
                case 'orderedList': editorInstance.commands.toggleOrderedList(); break
                case 'taskList': editorInstance.commands.toggleTaskList(); break
                case 'heading':
                    if (val === 'p') editorInstance.commands.setParagraph()
                    else editorInstance.commands.toggleHeading({ level: parseInt(val, 10) })
                    break
                case 'insertTable': editorInstance.commands.insertTable({ rows: 3, cols: 3, withHeaderRow: true }); break
                case 'deleteTable': editorInstance.commands.deleteTable(); break
                case 'addRowAfter': editorInstance.commands.addRowAfter(); break
                case 'deleteRow': editorInstance.commands.deleteRow(); break
                case 'addColumnAfter': editorInstance.commands.addColumnAfter(); break
                case 'deleteColumn': editorInstance.commands.deleteColumn(); break
                case 'mergeCells': editorInstance.commands.mergeCells(); break
                case 'splitCell': editorInstance.commands.splitCell(); break
                case 'superscript':
                    if (editorInstance.isActive('subscript')) editorInstance.commands.unsetSubscript()
                    editorInstance.commands.toggleSuperscript()
                    break
                case 'subscript':
                    if (editorInstance.isActive('superscript')) editorInstance.commands.unsetSuperscript()
                    editorInstance.commands.toggleSubscript()
                    break
                case 'fontName':
                    if (val) editorInstance.commands.setFontFamily(val)
                    else editorInstance.commands.unsetFontFamily()
                    break
                case 'fontSize':
                    if (val) editorInstance.commands.setFontSize(val)
                    else editorInstance.commands.unsetFontSize()
                    break
                case 'foreColor':
                    if (val) editorInstance.commands.setColor(val)
                    else editorInstance.commands.unsetColor()
                    break
                case 'hiliteColor':
                    if (val) editorInstance.commands.setHighlight({ color: val })
                    else editorInstance.commands.unsetHighlight()
                    break
                case 'justifyLeft': setTextAlign('left'); break
                case 'justifyCenter': setTextAlign('center'); break
                case 'justifyRight': setTextAlign('right'); break
                case 'justifyFull': setTextAlign('justify'); break
                case 'insertHorizontalRule': editorInstance.commands.setHorizontalRule(); break
                case 'unlink': editorInstance.commands.unsetLink(); break
                case 'clearFormat':
                    editorInstance.chain().focus().clearNodes().unsetAllMarks().run()
                    break
            }
            updateToolbar()
        },
        insertLink(url, blank) {
            if (!editorInstance) return
            const safeUrl = sanitizeUrl(url)
            if (!safeUrl) return
            editorInstance.chain().focus().extendMarkRange('link').setLink({ href: safeUrl, target: blank ? '_blank' : null }).run()
        },
        insertImage(url) {
            if (!editorInstance) return
            const safeUrl = sanitizeUrl(url)
            if (!safeUrl) return
            editorInstance.commands.setImage({ src: safeUrl, style: 'max-width:100%;height:auto;' })
        },
        insertVideo(url) {
            if (!editorInstance) return
            const safeUrl = sanitizeUrl(url)
            if (!safeUrl) return
            editorInstance.commands.setVideo({ src: safeUrl, controls: true, style: 'max-width:100%;height:auto;' })
        },
        getLinkDraft() {
            if (!editorInstance) return { url: '', blank: false }
            const attrs = editorInstance.getAttributes('link')
            return { url: attrs.href || '', blank: attrs.target === '_blank' }
        },
        toggleColorPanel(kind) {
            const fore = document.getElementById('tw-article-forecolor-panel')
            const hilite = document.getElementById('tw-article-hilitecolor-panel')
            if (!fore || !hilite) return
            if (kind === 'hilite') {
                fore.classList.add('hidden')
                hilite.classList.toggle('hidden')
                setSelectionHidden(!hilite.classList.contains('hidden'))
                return
            }
            hilite.classList.add('hidden')
            fore.classList.toggle('hidden')
            setSelectionHidden(!fore.classList.contains('hidden'))
        },
        previewColor(kind, value) {
            const color = String(value || '').trim()
            if (!color) return
            if (!editorInstance) return
            setSelectionHidden(true)
            if (kind === 'hilite') {
                const dot = document.getElementById('tw-article-hilitecolor-dot')
                if (dot) dot.style.background = color
                const custom = document.getElementById('tw-article-hilitecolor-custom')
                if (custom) custom.style.background = color
                if (color === '#ffffff') {
                    editorInstance.chain().focus().command(({ tr }) => {
                        tr.setMeta('addToHistory', false)
                        return true
                    }).unsetHighlight().run()
                    stripStoredMarks('hilite')
                    return
                }
                editorInstance.chain().focus().command(({ tr }) => {
                    tr.setMeta('addToHistory', false)
                    return true
                }).setHighlight({ color }).run()
                return
            }
            const dot = document.getElementById('tw-article-forecolor-dot')
            if (dot) dot.style.background = color
            const custom = document.getElementById('tw-article-forecolor-custom')
            if (custom) custom.style.background = color
            if (color === '#000000') {
                editorInstance.chain().focus().command(({ tr }) => {
                    tr.setMeta('addToHistory', false)
                    return true
                }).unsetColor().run()
                stripStoredMarks('fore')
                return
            }
            editorInstance.chain().focus().command(({ tr }) => {
                tr.setMeta('addToHistory', false)
                return true
            }).setColor(color).run()
        },
        applyColor(kind, value) {
            if (!editorInstance) return
            const color = String(value || '').trim()
            if (!color) return
            if (kind === 'hilite') {
                editorInstance.commands.focus()
                if (color === '#ffffff') {
                    editorInstance.commands.unsetHighlight()
                    stripStoredMarks('hilite')
                } else {
                    editorInstance.commands.setHighlight({ color })
                }
                closeColorPanels()
                updateToolbar()
                return
            }
            editorInstance.commands.focus()
            if (color === '#000000') {
                editorInstance.commands.unsetColor()
                stripStoredMarks('fore')
            } else {
                editorInstance.commands.setColor(color)
            }
            closeColorPanels()
            updateToolbar()
        },
        resetColor(kind) {
            if (!editorInstance) return
            if (kind === 'hilite') {
                editorInstance.commands.focus()
                editorInstance.commands.unsetHighlight()
                stripStoredMarks('hilite')
                const input = document.getElementById('tw-article-hilitecolor-input')
                if (input) input.value = '#ffffff'
                const dot = document.getElementById('tw-article-hilitecolor-dot')
                if (dot) dot.style.background = '#ffffff'
                const custom = document.getElementById('tw-article-hilitecolor-custom')
                if (custom) custom.style.background = '#ffffff'
            } else {
                editorInstance.commands.focus()
                editorInstance.commands.unsetColor()
                stripStoredMarks('fore')
                const input = document.getElementById('tw-article-forecolor-input')
                if (input) input.value = '#000000'
                const dot = document.getElementById('tw-article-forecolor-dot')
                if (dot) dot.style.background = '#000000'
                const custom = document.getElementById('tw-article-forecolor-custom')
                if (custom) custom.style.background = '#000000'
            }
            closeColorPanels()
            updateToolbar()
        },
        toggleTableMenu() {
            const menu = document.getElementById('tw-article-table-menu')
            if (menu) menu.classList.toggle('hidden')
        },
        setSaveStatus,
        isSaved() {
            return isSaved
        },
        onHeaderDblClick(e) {
            const target = e && e.target ? e.target : null
            if (target && typeof target.closest === 'function') {
                if (target.closest('button, input, select, textarea, a, label')) return
            }
            this.toggleFullscreen()
        },
        toggleFullscreen() {
            const panel = document.getElementById('tw-article-panel')
            const button = document.getElementById('tw-article-fullscreen-btn')
            if (!panel || !button) return
            if (panel.classList.contains('max-w-none')) {
                panel.classList.remove('max-w-none', 'h-screen', 'w-screen', 'rounded-none', 'mx-0')
                panel.classList.add('max-w-6xl', 'h-[92vh]', 'rounded-3xl', 'mx-3')
                button.innerHTML = '<i class="fa fa-expand"></i>'
                document.body.style.overflow = ''
                return
            }
            panel.classList.remove('max-w-6xl', 'h-[92vh]', 'rounded-3xl', 'mx-3')
            panel.classList.add('max-w-none', 'h-screen', 'w-screen', 'rounded-none', 'mx-0')
            button.innerHTML = '<i class="fa fa-compress"></i>'
            document.body.style.overflow = 'hidden'
        },
        toggleMarkdownMode() {
            if (!editorInstance) return
            const mdBtn = document.getElementById('tw-article-md-mode-btn')
            const tiptapContainer = document.getElementById('tw-tiptap-container')
            const mdEditor = document.getElementById('tw-markdown-editor')
            const toolbarContainer = document.getElementById('tw-article-toolbar-container')
            
            isMarkdownMode = !isMarkdownMode
            
            if (isMarkdownMode) {
                // 记录富文本滚动位置
                const scrollPos = tiptapContainer.scrollTop
                
                // 切换到 Markdown 模式
                const content = editorInstance.storage.markdown.getMarkdown()
                mdEditor.value = content
                mdEditor.classList.remove('hidden')
                tiptapContainer.classList.add('hidden')
                mdBtn.classList.add('bg-primary', 'text-white')
                mdBtn.classList.remove('bg-slate-50', 'text-slate-500', 'hover:border-primary/40', 'hover:text-primary')
                
                // 隐藏工具栏
                if (toolbarContainer) toolbarContainer.classList.add('hidden')
                
                mdEditor.oninput = () => {
                    setSaveStatus(false)
                    updateCounts()
                    updateHiddenInput()
                }
                
                // 恢复 Markdown 编辑器滚动位置
                requestAnimationFrame(() => {
                    mdEditor.scrollTop = scrollPos
                    mdEditor.focus({ preventScroll: true })
                })
            } else {
                // 记录 Markdown 滚动位置
                const scrollPos = mdEditor.scrollTop
                
                // 切换回富文本模式
                const content = mdEditor.value
                editorInstance.commands.setContent(content)
                mdEditor.classList.add('hidden')
                tiptapContainer.classList.remove('hidden')
                mdBtn.classList.remove('bg-primary', 'text-white')
                mdBtn.classList.add('bg-slate-50', 'text-slate-500', 'hover:border-primary/40', 'hover:text-primary')
                
                // 恢复工具栏
                if (toolbarContainer) toolbarContainer.classList.remove('hidden')
                
                // 恢复富文本滚动位置
                requestAnimationFrame(() => {
                    tiptapContainer.scrollTop = scrollPos
                    editorInstance.commands.focus(null, { scrollIntoView: false })
                })
            }
            updateCounts()
            updateHiddenInput()
        },
    }
})()

window.openArticleEditorModal = function(article) {
    const overlay = document.getElementById('tw-article-overlay')
    const panel = document.getElementById('tw-article-panel')
    const titleEl = document.getElementById('tw-article-title')
    overlay.classList.remove('hidden')
    void overlay.offsetWidth
    overlay.classList.remove('opacity-0')
    panel.classList.remove('scale-95', 'opacity-0')
    panel.classList.add('scale-100', 'opacity-100')
    window.articleEditingId = article && article.id ? parseInt(article.id, 10) : 0
    if (titleEl) titleEl.textContent = '编辑器加载中...'
    if (typeof window.loadArticleTiptap === 'function') {
        window.loadArticleTiptap().catch(function() {
            if (window.showTwModal) {
                window.showTwModal({ type: 'error', title: '错误', message: '文章编辑器资源加载失败，请检查网络后重试' })
            }
            closeArticleEditorModal()
        })
    }
    
    if (article && article.id && typeof article.article_content === 'undefined') {
        if (titleEl) titleEl.textContent = '加载中...'
        var fd = new FormData();
        fd.append('action', 'get_article');
        fd.append('article_id', article.id);
        if (typeof window.articleAjax === 'function') {
            window.articleAjax(fd).then(function(res) {
                if (res.success && res.article) {
                    ArticleEditor.load(res.article)
                } else {
                    if (window.showTwModal) window.showTwModal({ type: 'error', title: '错误', message: res.message || '加载文章失败' })
                    closeArticleEditorModal()
                }
            }).catch(function() {
                if (window.showTwModal) window.showTwModal({ type: 'error', title: '错误', message: '网络错误' })
                closeArticleEditorModal()
            });
        }
    } else {
        ArticleEditor.load(article || null)
    }
}

window.closeArticleEditorModal = function() {
    if (window.ArticleEditor && typeof window.ArticleEditor.isSaved === 'function' && !window.ArticleEditor.isSaved()) {
        openArticleUnsavedModal()
        return
    }
    const overlay = document.getElementById('tw-article-overlay')
    const panel = document.getElementById('tw-article-panel')
    overlay.classList.add('opacity-0')
    panel.classList.remove('scale-100', 'opacity-100')
    panel.classList.add('scale-95', 'opacity-0')
    setTimeout(() => {
        overlay.classList.add('hidden')
        document.body.style.overflow = ''
        window.articleEditingId = 0
    }, 200)
}

window.openArticleUnsavedModal = function() {
    const overlay = document.getElementById('tw-article-unsaved-overlay')
    const panel = document.getElementById('tw-article-unsaved-panel')
    if (!overlay || !panel) return
    overlay.classList.remove('hidden')
    void overlay.offsetWidth
    overlay.classList.remove('opacity-0')
    panel.classList.remove('scale-95', 'opacity-0')
    panel.classList.add('scale-100', 'opacity-100')
}

window.closeArticleUnsavedModal = function() {
    const overlay = document.getElementById('tw-article-unsaved-overlay')
    const panel = document.getElementById('tw-article-unsaved-panel')
    if (!overlay || !panel) return
    overlay.classList.add('opacity-0')
    panel.classList.remove('scale-100', 'opacity-100')
    panel.classList.add('scale-95', 'opacity-0')
    setTimeout(() => overlay.classList.add('hidden'), 200)
}

window.saveAndCloseArticleEditor = function() {
    closeArticleUnsavedModal()
    const form = document.getElementById('tw-article-form')
    if (!form) return
    if (typeof form.requestSubmit === 'function') {
        form.requestSubmit()
        return
    }
    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }))
}

window.discardAndCloseArticleEditor = function() {
    closeArticleUnsavedModal()
    const overlay = document.getElementById('tw-article-overlay')
    const panel = document.getElementById('tw-article-panel')
    if (!overlay || !panel) return
    overlay.classList.add('opacity-0')
    panel.classList.remove('scale-100', 'opacity-100')
    panel.classList.add('scale-95', 'opacity-0')
    setTimeout(() => {
        overlay.classList.add('hidden')
        document.body.style.overflow = ''
        window.articleEditingId = 0
    }, 200)
}

window.insertArticleLink = function() {
    const draft = ArticleEditor.getLinkDraft()
    const html = '<div class="space-y-5"><input id="tw-article-link-url" type="text" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="例如: https://..."><label class="flex items-center gap-2 text-sm text-slate-700"><input id="tw-article-link-blank" type="checkbox" class="rounded border-slate-300 text-primary focus:ring-primary/20"><span>新窗口打开</span></label><div class="flex justify-end gap-3"><button type="button" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm text-slate-700 hover:bg-slate-50" onclick="closeArticleActionModal()">取消</button><button type="button" class="rounded-lg bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90" onclick="submitArticleLink()">确认</button></div></div>'
    if (!window.openArticleActionModal) return
    window.openArticleActionModal('插入/编辑超链接', html)
    setTimeout(() => {
        const url = document.getElementById('tw-article-link-url')
        const blank = document.getElementById('tw-article-link-blank')
        if (url) {
            url.value = draft.url || ''
            url.focus()
        }
        if (blank) blank.checked = !!draft.blank
    }, 50)
}

window.submitArticleLink = function() {
    const url = document.getElementById('tw-article-link-url')?.value || ''
    const blank = !!document.getElementById('tw-article-link-blank')?.checked
    ArticleEditor.insertLink(url, blank)
    if (window.closeArticleActionModal) window.closeArticleActionModal()
}

window.insertArticleImageUrl = function() {
    const html = '<div class="space-y-5"><input id="tw-article-img-url" type="text" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="请输入图片 URL"><div class="flex justify-end gap-3"><button type="button" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm text-slate-700 hover:bg-slate-50" onclick="closeArticleActionModal()">取消</button><button type="button" class="rounded-lg bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90" onclick="submitArticleImageUrl()">确认</button></div></div>'
    if (!window.openArticleActionModal) return
    window.openArticleActionModal('插入外部图片', html)
    setTimeout(() => document.getElementById('tw-article-img-url')?.focus(), 50)
}

window.submitArticleImageUrl = function() {
    const url = document.getElementById('tw-article-img-url')?.value || ''
    ArticleEditor.insertImage(url)
    if (window.closeArticleActionModal) window.closeArticleActionModal()
}

window.insertArticleVideoUrl = function() {
    const html = '<div class="space-y-5"><input id="tw-article-vid-url" type="text" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="请输入视频 URL"><div class="flex justify-end gap-3"><button type="button" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm text-slate-700 hover:bg-slate-50" onclick="closeArticleActionModal()">取消</button><button type="button" class="rounded-lg bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90" onclick="submitArticleVideoUrl()">确认</button></div></div>'
    if (!window.openArticleActionModal) return
    window.openArticleActionModal('插入外部视频', html)
    setTimeout(() => document.getElementById('tw-article-vid-url')?.focus(), 50)
}

window.submitArticleVideoUrl = function() {
    const url = document.getElementById('tw-article-vid-url')?.value || ''
    ArticleEditor.insertVideo(url)
    if (window.closeArticleActionModal) window.closeArticleActionModal()
}

window.articleAssetPickerType = 'image'
const articleAssetPickerWindowStateKey = 'article_asset_picker_window_state'
let articleAssetPickerMaximized = false
function readArticleAssetPickerWindowState() {
    try {
        return window.localStorage.getItem(articleAssetPickerWindowStateKey) === 'max'
    } catch (e) {
        return false
    }
}
function saveArticleAssetPickerWindowState(maximized) {
    try {
        window.localStorage.setItem(articleAssetPickerWindowStateKey, maximized ? 'max' : 'default')
    } catch (e) {}
}
function applyArticleAssetPickerWindowState(maximized, persistState) {
    articleAssetPickerMaximized = !!maximized
    if (persistState !== false) saveArticleAssetPickerWindowState(articleAssetPickerMaximized)
    const panel = document.getElementById('tw-article-picker-panel')
    const maxBtn = document.getElementById('tw-article-picker-max-btn')
    if (!panel) return
    panel.classList.toggle('mx-3', !articleAssetPickerMaximized)
    panel.classList.toggle('max-w-4xl', !articleAssetPickerMaximized)
    panel.classList.toggle('h-[78vh]', !articleAssetPickerMaximized)
    panel.classList.toggle('rounded-3xl', !articleAssetPickerMaximized)
    panel.classList.toggle('w-screen', articleAssetPickerMaximized)
    panel.classList.toggle('h-screen', articleAssetPickerMaximized)
    panel.classList.toggle('max-w-none', articleAssetPickerMaximized)
    panel.classList.toggle('max-h-none', articleAssetPickerMaximized)
    panel.classList.toggle('mx-0', articleAssetPickerMaximized)
    panel.classList.toggle('rounded-none', articleAssetPickerMaximized)
    if (!maxBtn) return
    const icon = maxBtn.querySelector('i')
    maxBtn.title = articleAssetPickerMaximized ? '还原' : '最大化'
    maxBtn.setAttribute('aria-label', articleAssetPickerMaximized ? '还原选择器' : '最大化选择器')
    if (icon) {
        icon.classList.toggle('fa-expand', !articleAssetPickerMaximized)
        icon.classList.toggle('fa-compress', articleAssetPickerMaximized)
    }
}
window.toggleArticleAssetPickerMaximize = function(forceState) {
    const next = typeof forceState === 'boolean' ? forceState : !articleAssetPickerMaximized
    applyArticleAssetPickerWindowState(next, true)
}
window.openArticleAssetPicker = function(type) {
    window.articleAssetPickerType = type === 'video' ? 'video' : 'image'
    const overlay = document.getElementById('tw-article-picker-overlay')
    const panel = document.getElementById('tw-article-picker-panel')
    const title = document.getElementById('tw-article-picker-title')
    const iframe = document.getElementById('tw-article-picker-iframe')
    title.textContent = window.articleAssetPickerType === 'video' ? '选择视频' : '选择图片'
    
    // Set iframe src to workbench route with picker=1
    const currentUrl = new URL(window.location.href);
    currentUrl.searchParams.set('route', 'workbench');
    currentUrl.searchParams.set('wb', window.articleAssetPickerType);
    currentUrl.searchParams.set('picker', '1');
    currentUrl.searchParams.set('picker_mode', window.articleAssetPickerType === 'video' ? 'article-video' : 'article-image');
    
    // Read view preference from cookies if available
    const viewCookieMatch = document.cookie.match(new RegExp('(^| )wb_view_' + window.articleAssetPickerType + '=([^;]+)'));
    if (viewCookieMatch) {
        currentUrl.searchParams.set('view', decodeURIComponent(viewCookieMatch[2]));
    }
    
    iframe.src = currentUrl.toString();

    overlay.classList.remove('hidden')
    void overlay.offsetWidth
    overlay.classList.remove('opacity-0')
    applyArticleAssetPickerWindowState(readArticleAssetPickerWindowState(), false)
    panel.classList.remove('scale-95', 'opacity-0')
    panel.classList.add('scale-100', 'opacity-100')
}

window.closeArticleAssetPicker = function() {
    const overlay = document.getElementById('tw-article-picker-overlay')
    const panel = document.getElementById('tw-article-picker-panel')
    overlay.classList.add('opacity-0')
    panel.classList.remove('scale-100', 'opacity-100')
    panel.classList.add('scale-95', 'opacity-0')
    setTimeout(() => overlay.classList.add('hidden'), 200)
}
</script>
