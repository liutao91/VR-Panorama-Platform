<div class="w-full space-y-4">
    <div class="flex justify-between items-center pb-3 border-b border-gray-100">
        <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
            <i class="fa-solid fa-tags text-primary"></i> 分类管理
        </h3>
        <button type="button" onclick="openCategoryModal()" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors text-sm font-medium shadow-sm flex items-center gap-2 cursor-pointer">
            <i class="fa-solid fa-plus"></i> 添加分类
        </button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 font-medium border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3 w-16">ID</th>
                    <th class="px-4 py-3">分类名称</th>
                    <th class="px-4 py-3">分类链接</th>
                    <th class="px-4 py-3 w-24">拖动</th>
                    <th class="px-4 py-3 w-44 text-right whitespace-nowrap">操作</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-gray-700" id="category-list">
                <!-- 分类列表将通过 AJAX 加载 -->
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-circle-notch fa-spin mr-2"></i> 加载中...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- 添加/编辑分类弹窗 -->
<div id="category-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[150] hidden opacity-0 transition-opacity duration-200">
    <div id="category-modal-panel" class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 transform scale-95 opacity-0 transition-all duration-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800" id="category-modal-title">添加分类</h3>
            <button type="button" onclick="closeCategoryModal()" class="text-gray-400 hover:text-gray-600 transition-colors cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form id="category-form" onsubmit="submitCategoryForm(event)" class="p-6 space-y-4">
            <input type="hidden" name="action" id="category-action" value="create_category">
            <input type="hidden" name="category_id" id="category-id" value="">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">上级分类</label>
                <select name="parent_id" id="category-parent" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-colors bg-white cursor-pointer">
                    <option value="">作为顶级分类</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">分类名称 <span class="text-red-500">*</span></label>
                <input type="text" name="name" id="category-name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-colors">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">分类链接</label>
                <input type="text" name="link" id="category-link" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-colors" placeholder="留空则默认使用分类ID">
                <p class="mt-1 text-xs text-gray-500">需以 / 开头，例如 /panorama/category</p>
            </div>
            
            <div class="pt-4 flex justify-end gap-3 border-t border-gray-100">
                <button type="button" onclick="closeCategoryModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 font-medium transition-colors cursor-pointer">取消</button>
                <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 font-medium shadow-sm transition-colors cursor-pointer">保存</button>
            </div>
        </form>
    </div>
</div>

<!-- 删除分类迁移弹窗 -->
<div id="category-delete-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[151] hidden opacity-0 transition-opacity duration-200">
    <div id="category-delete-modal-panel" class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 transform scale-95 opacity-0 transition-all duration-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800">删除分类</h3>
            <button type="button" onclick="closeCategoryDeleteModal()" class="text-gray-400 hover:text-gray-600 transition-colors cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <div class="p-6 space-y-4">
            <input type="hidden" id="category-delete-id" value="">
            <div id="category-delete-message" class="text-sm text-gray-600 leading-6"></div>
            <div id="category-delete-target-wrap" class="space-y-2 hidden">
                <label for="category-delete-target" class="block text-sm font-medium text-gray-700">迁移到指定分类</label>
                <select id="category-delete-target" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-colors bg-white cursor-pointer"></select>
            </div>
            <div class="pt-4 flex justify-end gap-3 border-t border-gray-100">
                <button type="button" onclick="closeCategoryDeleteModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 font-medium transition-colors cursor-pointer">取消</button>
                <button type="button" id="category-delete-confirm" onclick="submitDeleteCategoryModal()" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 font-medium shadow-sm transition-colors cursor-pointer">确定删除</button>
            </div>
        </div>
    </div>
</div>

<script>
window.allCategories = [];
window.dragCategoryId = null;
window.dragCategoryParentId = '';
window.dragContext = null;

function flattenCategoryTree(categories, parentId = null, level = 0) {
    let result = [];
    const children = categories.filter(c => {
        if (parentId === null) {
            return !c.parent_id;
        } else {
            return c.parent_id == parentId;
        }
    });
    
    children.forEach(child => {
        child.level = level;
        result.push(child);
        result = result.concat(flattenCategoryTree(categories, child.id, level + 1));
    });
    return result;
}

function getCategoryDescendants(categories, parentId) {
    let ids = [];
    const children = categories.filter(c => c.parent_id == parentId);
    children.forEach(c => {
        ids.push(c.id);
        ids = ids.concat(getCategoryDescendants(categories, c.id));
    });
    return ids;
}

function updateParentCategorySelect(currentId = '', currentParentId = '') {
    const select = document.getElementById('category-parent');
    if (!select) return;
    
    let html = '<option value="">作为顶级分类</option>';
    const flatTree = flattenCategoryTree(window.allCategories);
    const descendantIds = currentId ? getCategoryDescendants(window.allCategories, currentId) : [];
    
    flatTree.forEach(item => {
        const disabled = (currentId && (item.id == currentId || descendantIds.includes(item.id))) ? 'disabled' : '';
        const selected = (currentParentId && item.id == currentParentId) ? 'selected' : '';
        const safeName = item.name.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        const indent = item.level > 0 ? '&nbsp;&nbsp;&nbsp;&nbsp;'.repeat(item.level) + '├─ ' : '';
        html += `<option value="${item.id}" ${disabled} ${selected}>${indent}${safeName}</option>`;
    });
    select.innerHTML = html;
}

function loadCategories() {
    fetch(<?php echo json_encode($routeUrl('/settings', ['tab' => 'category', 'action' => 'list_categories'])); ?>, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(async response => {
        const text = await response.text();
        let data = null;
        try {
            data = JSON.parse(text);
        } catch (e) {
            throw new Error('INVALID_JSON:' + text.slice(0, 200));
        }
        if (!response.ok) {
            const message = (data && typeof data.message === 'string' && data.message.trim() !== '') ? data.message : ('请求失败 (' + response.status + ')');
            throw new Error(message);
        }
        return data;
    })
    .then(data => {
        const tbody = document.getElementById('category-list');
        if (data.success) {
            window.allCategories = data.data;
            const flatTree = flattenCategoryTree(data.data);
            
            if (flatTree.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">暂无分类数据</td></tr>';
                return;
            }
            let html = '';
            flatTree.forEach(item => {
                const safeName = item.name.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                const safeLink = (item.link || item.id).toString().replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                const displayLink = item.link ? safeLink : '<span class="text-gray-400 italic">默认 (ID: ' + item.id + ')</span>';
                const indent = item.level > 0 ? `<span class="inline-block" style="width: ${item.level * 20}px"></span><span class="text-gray-300 mr-2">├─</span>` : '';
                const parentIdArg = item.parent_id ? item.parent_id : '';
                const parentAttr = item.parent_id ? item.parent_id : '';
                const projectCount = Math.max(0, parseInt(item.project_count || 0, 10) || 0);
                
                html += '<tr class="hover:bg-gray-50/50 transition-colors group category-row" draggable="true" data-id="' + item.id + '" data-parent-id="' + parentAttr + '" data-level="' + item.level + '">';
                html += '<td class="px-4 py-3 text-gray-500">' + item.id + '</td>';
                html += '<td class="px-4 py-3 font-medium text-gray-800"><div class="flex items-center flex-wrap gap-2">' + indent + '<span class="category-name-text">' + safeName + '</span><span class="inline-flex items-center rounded-full bg-primary/10 px-2 py-0.5 text-[11px] font-medium text-primary whitespace-nowrap">项目 ' + projectCount + '</span></div></td>';
                html += '<td class="px-4 py-3 text-gray-600">' + displayLink + '</td>';
                html += '<td class="px-4 py-3 text-gray-400 cursor-move"><i class="fa-solid fa-grip-vertical"></i></td>';
                html += '<td class="px-4 py-3 text-right whitespace-nowrap">';
                html += '<button type="button" onclick="openCreateChildCategory(' + item.id + ', \'' + safeName.replace(/'/g, "\\'") + '\')" class="text-emerald-600 hover:text-emerald-700 px-2 py-1 transition-colors cursor-pointer" title="添加子项"><i class="fa-solid fa-plus"></i></button>';
                html += '<button type="button" onclick="editCategory(' + item.id + ', \'' + safeName.replace(/'/g, "\\'") + '\', \'' + (item.link ? safeLink.replace(/'/g, "\\'") : '') + '\', \'' + parentIdArg + '\')" class="text-primary hover:text-primary/80 px-2 py-1 transition-colors cursor-pointer" title="编辑"><i class="fa-solid fa-pencil"></i></button>';
                html += '<button type="button" onclick="deleteCategory(' + item.id + ', \'' + safeName.replace(/'/g, "\\'") + '\')" class="text-red-500 hover:text-red-600 px-2 py-1 transition-colors cursor-pointer" title="删除"><i class="fa-solid fa-trash"></i></button>';
                html += '</td>';
                html += '</tr>';
            });
            tbody.innerHTML = html;
            initCategoryDragSort();
        } else {
            tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-red-500">' + (data.message || '加载失败') + '</td></tr>';
        }
    })
    .catch(error => {
        const message = (error && error.message) ? String(error.message) : '网络错误，加载失败';
        document.getElementById('category-list').innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-red-500">' + message.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;') + '</td></tr>';
    });
}

function openCategoryModal(id = '', name = '', link = '', parentId = '') {
    document.getElementById('category-modal-title').textContent = id ? '编辑分类' : '添加分类';
    document.getElementById('category-action').value = id ? 'update_category' : 'create_category';
    document.getElementById('category-id').value = id;
    document.getElementById('category-name').value = name;
    document.getElementById('category-link').value = link;
    
    updateParentCategorySelect(id, parentId);
    window.__categoryEditSnapshot = {
        action: id ? 'update_category' : 'create_category',
        id: String(id || ''),
        name: String(name || '').trim(),
        link: String(link || '').trim(),
        parent_id: String(document.getElementById('category-parent')?.value || ''),
    };
    
    const modal = document.getElementById('category-modal');
    modal.classList.remove('hidden');
    void modal.offsetWidth; // 强制重排以确保过渡动画生效
    modal.classList.remove('opacity-0');
    
    const panel = document.getElementById('category-modal-panel');
    panel.classList.remove('scale-95', 'opacity-0');
    panel.classList.add('scale-100', 'opacity-100');
}

function closeCategoryModal() {
    const modal = document.getElementById('category-modal');
    modal.classList.add('opacity-0');
    
    const panel = document.getElementById('category-modal-panel');
    panel.classList.remove('scale-100', 'opacity-100');
    panel.classList.add('scale-95', 'opacity-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 200);
}

function editCategory(id, name, link, parentId = '') {
    openCategoryModal(id, name, link, parentId);
}

function openCreateChildCategory(parentId, parentName) {
    openCategoryModal('', '', '', parentId);
    const title = document.getElementById('category-modal-title');
    if (title) title.textContent = '添加子分类';
    const nameInput = document.getElementById('category-name');
    if (nameInput) nameInput.focus();
}

function getRowLevel(row) {
    return parseInt(row.getAttribute('data-level') || '0', 10);
}

function getSubtreeRows(rootRow) {
    const rows = [rootRow];
    const rootLevel = getRowLevel(rootRow);
    let next = rootRow.nextElementSibling;
    while (next && next.classList.contains('category-row') && getRowLevel(next) > rootLevel) {
        rows.push(next);
        next = next.nextElementSibling;
    }
    return rows;
}

function getSubtreeTailRow(rootRow) {
    const rows = getSubtreeRows(rootRow);
    return rows[rows.length - 1];
}

function captureCategoryState() {
    const state = [];
    document.querySelectorAll('#category-list .category-row').forEach((row) => {
        state.push({
            id: parseInt(row.getAttribute('data-id') || '0', 10),
            parent_id: row.getAttribute('data-parent-id') || '',
            level: parseInt(row.getAttribute('data-level') || '0', 10)
        });
    });
    return JSON.stringify(state);
}

function getDropMode(row, event) {
    const nameTextEl = row.querySelector('.category-name-text');
    if (nameTextEl) {
        const nameRect = nameTextEl.getBoundingClientRect();
        if (event.clientX >= nameRect.left && event.clientX <= nameRect.right && event.clientY >= nameRect.top && event.clientY <= nameRect.bottom) {
            return 'child';
        }
    }
    const rect = row.getBoundingClientRect();
    return event.clientY < rect.top + rect.height / 2 ? 'before' : 'after';
}

function clearDropIndicators() {
    const lineEl = document.getElementById('category-drop-line');
    if (lineEl) lineEl.classList.add('hidden');
}

function ensureDropHintEl() {
    let el = document.getElementById('category-drop-hint');
    if (!el) {
        el = document.createElement('div');
        el.id = 'category-drop-hint';
        el.className = 'fixed z-[180] hidden px-2 py-1 text-xs text-white bg-blue-600 rounded shadow pointer-events-none';
        document.body.appendChild(el);
    }
    return el;
}

function showChildDropHint(row, event) {
    const nameText = (row.querySelector('.category-name-text')?.textContent || '').trim();
    const hintEl = ensureDropHintEl();
    hintEl.textContent = nameText ? ('将成为“' + nameText + '”的子项') : '将成为目标的子项';
    hintEl.style.left = (event.clientX + 14) + 'px';
    hintEl.style.top = (event.clientY + 14) + 'px';
    hintEl.classList.remove('hidden');
}

function hideChildDropHint() {
    const hintEl = document.getElementById('category-drop-hint');
    if (hintEl) hintEl.classList.add('hidden');
}

function ensureDropLineEl() {
    let el = document.getElementById('category-drop-line');
    if (!el) {
        el = document.createElement('div');
        el.id = 'category-drop-line';
        el.className = 'fixed z-[179] hidden h-[2px] bg-blue-500 pointer-events-none';
        document.body.appendChild(el);
    }
    return el;
}

function showDropLine(row, mode) {
    const rect = row.getBoundingClientRect();
    const lineEl = ensureDropLineEl();
    lineEl.style.left = rect.left + 'px';
    lineEl.style.width = rect.width + 'px';
    lineEl.style.top = (mode === 'before' ? rect.top : rect.bottom) + 'px';
    lineEl.classList.remove('hidden');
}

function clearDragStyles() {
    if (!window.dragContext || !window.dragContext.rows) return;
    window.dragContext.rows.forEach((r) => r.classList.remove('opacity-50', 'bg-primary/5'));
}

function initCategoryDragSort() {
    const rows = document.querySelectorAll('#category-list .category-row');
    rows.forEach((row) => {
        row.addEventListener('dragstart', (e) => {
            window.dragCategoryId = row.getAttribute('data-id');
            window.dragCategoryParentId = row.getAttribute('data-parent-id') || '';
            const dragRows = getSubtreeRows(row);
            window.dragContext = {
                rootRow: row,
                rows: dragRows,
                level: getRowLevel(row),
                parentId: window.dragCategoryParentId
            };
            dragRows.forEach((r) => r.classList.add('opacity-50', 'bg-primary/5'));
            if (e.dataTransfer) e.dataTransfer.effectAllowed = 'move';
        });
        row.addEventListener('dragend', () => {
            clearDropIndicators();
            hideChildDropHint();
            clearDragStyles();
            window.dragContext = null;
            window.dragCategoryId = null;
            window.dragCategoryParentId = '';
        });
        row.addEventListener('dragover', (e) => {
            e.preventDefault();
            if (!window.dragContext) return;
            if (window.dragContext.rows.includes(row)) {
                clearDropIndicators();
                hideChildDropHint();
                return;
            }
            const mode = getDropMode(row, e);
            clearDropIndicators();
            if (mode === 'before') {
                showDropLine(row, 'before');
                hideChildDropHint();
            } else if (mode === 'after') {
                showDropLine(row, 'after');
                hideChildDropHint();
            } else {
                hideChildDropHint();
                showChildDropHint(row, e);
            }
        });
        row.addEventListener('drop', (e) => {
            e.preventDefault();
            if (!window.dragContext) return;
            clearDropIndicators();
            hideChildDropHint();
            const targetInDragged = window.dragContext.rows.includes(row);
            if (targetInDragged) {
                clearDragStyles();
                return;
            }

            const tbody = document.getElementById('category-list');
            const draggedRow = tbody.querySelector('.category-row[data-id="' + window.dragCategoryId + '"]');
            if (!draggedRow || draggedRow === row) return;
            const beforeState = captureCategoryState();

            const dropMode = getDropMode(row, e);
            const targetId = row.getAttribute('data-id') || '';
            const targetParentId = row.getAttribute('data-parent-id') || '';
            const targetLevel = getRowLevel(row);
            const newParentId = dropMode === 'child' ? targetId : targetParentId;
            const newLevel = dropMode === 'child' ? (targetLevel + 1) : targetLevel;
            const currentLevel = window.dragContext.level;
            const levelDelta = newLevel - currentLevel;

            // 变更分支根节点父级与层级，子级层级整体偏移
            draggedRow.setAttribute('data-parent-id', newParentId);
            draggedRow.setAttribute('data-level', String(newLevel));
            if (levelDelta !== 0) {
                window.dragContext.rows.forEach((subRow, idx) => {
                    if (idx === 0) return;
                    const oldLevel = getRowLevel(subRow);
                    subRow.setAttribute('data-level', String(Math.max(0, oldLevel + levelDelta)));
                });
            }

            const fragment = document.createDocumentFragment();
            window.dragContext.rows.forEach((subRow) => fragment.appendChild(subRow));
            if (dropMode === 'before') {
                tbody.insertBefore(fragment, row);
            } else if (dropMode === 'after') {
                const targetTail = getSubtreeTailRow(row);
                tbody.insertBefore(fragment, targetTail.nextSibling);
            } else {
                const targetTail = getSubtreeTailRow(row);
                tbody.insertBefore(fragment, targetTail.nextSibling);
            }

            clearDragStyles();
            const afterState = captureCategoryState();
            if (beforeState !== afterState) {
                saveCategorySort();
            }
        });
    });
}

function saveCategorySort() {
    const items = [];
    document.querySelectorAll('#category-list .category-row').forEach((row) => {
        const id = parseInt(row.getAttribute('data-id'), 10);
        const parentIdRaw = row.getAttribute('data-parent-id');
        items.push({
            id: id,
            parent_id: parentIdRaw === '' ? null : parseInt(parentIdRaw, 10)
        });
    });
    const formData = new FormData();
    formData.append('action', 'save_category_sort');
    formData.append('items', JSON.stringify(items));
    fetch(<?php echo json_encode($routeUrl('/settings', ['tab' => 'category'])); ?>, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (window.showTwToast) window.showTwToast({type: 'success', message: '排序已保存'});
            loadCategories();
        } else {
            if (window.showTwToast) window.showTwToast({type: 'error', message: data.message || '排序保存失败'});
            loadCategories();
        }
    })
    .catch(() => {
        if (window.showTwToast) window.showTwToast({type: 'error', message: '网络请求失败'});
        loadCategories();
    });
}

function deleteCategory(id, name) {
    const childCount = getCategoryDescendants(window.allCategories || [], id).length;
    const subtreeIds = [id].concat(getCategoryDescendants(window.allCategories || [], id));
    const projectCount = (window.allCategories || []).reduce((sum, item) => {
        return subtreeIds.includes(parseInt(item.id || 0, 10)) ? (sum + (parseInt(item.project_count || 0, 10) || 0)) : sum;
    }, 0);
    let message = '确定要删除分类“' + name + '”吗？此操作不可恢复。';
    if (childCount > 0) {
        message += '\n该分类下有 ' + childCount + ' 个子项，删除后会一并删除。';
    }
    if (projectCount > 0) {
        openCategoryDeleteModal(id, name, childCount, projectCount);
        return;
    }
    if (window.showTwModal) {
        window.showTwModal({
            type: 'warning',
            title: '删除确认',
            message: message,
            showCancel: true,
            confirmText: '确定删除',
            onConfirm: () => {
                performDeleteCategory(id);
            }
        });
    } else if (confirm(message)) {
        performDeleteCategory(id);
    }
}

function openCategoryDeleteModal(id, name, childCount, projectCount) {
    const modal = document.getElementById('category-delete-modal');
    const panel = document.getElementById('category-delete-modal-panel');
    const messageEl = document.getElementById('category-delete-message');
    const targetWrap = document.getElementById('category-delete-target-wrap');
    const targetSelect = document.getElementById('category-delete-target');
    const confirmBtn = document.getElementById('category-delete-confirm');
    const idInput = document.getElementById('category-delete-id');
    if (!modal || !panel || !messageEl || !targetWrap || !targetSelect || !confirmBtn || !idInput) return;

    const descendantIds = getCategoryDescendants(window.allCategories || [], id);
    const blockedIds = [id].concat(descendantIds).map(v => parseInt(v, 10));
    const flatTree = flattenCategoryTree(window.allCategories || []);
    const availableTargets = flatTree.filter(item => !blockedIds.includes(parseInt(item.id || 0, 10)));

    idInput.value = String(id);
    let message = '分类“' + name + '”';
    if (childCount > 0) {
        message += '及其 ' + childCount + ' 个子分类';
    }
    message += '下共有 ' + projectCount + ' 个全景项目。删除前需要先将这些项目迁移到指定分类。迁移后将删除所选分类及其子分类。';
    messageEl.textContent = message;

    if (availableTargets.length > 0) {
        let options = '';
        availableTargets.forEach(item => {
            const level = parseInt(item.level || 0, 10) || 0;
            const indent = level > 0 ? '\u00A0\u00A0\u00A0\u00A0'.repeat(level) + '├─ ' : '';
            options += '<option value="' + item.id + '">' + indent + item.name.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;') + '</option>';
        });
        targetSelect.innerHTML = options;
        targetWrap.classList.remove('hidden');
        confirmBtn.disabled = false;
        confirmBtn.classList.remove('opacity-50', 'cursor-not-allowed');
    } else {
        targetSelect.innerHTML = '';
        targetWrap.classList.add('hidden');
        messageEl.textContent += ' 当前没有可迁移的目标分类，请先新建其他分类。';
        confirmBtn.disabled = true;
        confirmBtn.classList.add('opacity-50', 'cursor-not-allowed');
    }

    modal.classList.remove('hidden');
    void modal.offsetWidth;
    modal.classList.remove('opacity-0');
    panel.classList.remove('scale-95', 'opacity-0');
    panel.classList.add('scale-100', 'opacity-100');
}

function closeCategoryDeleteModal() {
    const modal = document.getElementById('category-delete-modal');
    const panel = document.getElementById('category-delete-modal-panel');
    if (!modal || !panel) return;
    modal.classList.add('opacity-0');
    panel.classList.remove('scale-100', 'opacity-100');
    panel.classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 200);
}

function submitDeleteCategoryModal() {
    const id = parseInt(document.getElementById('category-delete-id')?.value || '0', 10);
    const targetCategoryId = document.getElementById('category-delete-target')?.value || '';
    if (!id || !targetCategoryId) {
        if (window.showTwToast) window.showTwToast({type: 'error', message: '请选择迁移目标分类'});
        return;
    }
    performDeleteCategory(id, targetCategoryId);
}

function performDeleteCategory(id, targetCategoryId = '') {
    const formData = new FormData();
    formData.append('action', 'delete_category');
    formData.append('category_id', id);
    if (targetCategoryId) {
        formData.append('target_category_id', targetCategoryId);
    }
    
    fetch(<?php echo json_encode($routeUrl('/settings', ['tab' => 'category'])); ?>, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeCategoryDeleteModal();
            if (window.showTwToast) window.showTwToast({type: 'success', message: data.message || '删除成功'});
            loadCategories();
        } else {
            if (window.showTwToast) window.showTwToast({type: 'error', message: data.message || '删除失败'});
        }
    })
    .catch(error => {
        if (window.showTwToast) window.showTwToast({type: 'error', message: '网络请求失败'});
    });
}

function submitCategoryForm(event) {
    event.preventDefault();
    const form = event.target;
    const action = String(document.getElementById('category-action')?.value || '');
    if (action === 'update_category') {
        const snapshot = window.__categoryEditSnapshot || null;
        const currentId = String(document.getElementById('category-id')?.value || '');
        const currentName = String(document.getElementById('category-name')?.value || '').trim();
        const currentLink = String(document.getElementById('category-link')?.value || '').trim();
        const currentParentId = String(document.getElementById('category-parent')?.value || '');
        if (snapshot && snapshot.action === 'update_category' && snapshot.id === currentId && snapshot.name === currentName && snapshot.link === currentLink && snapshot.parent_id === currentParentId) {
            closeCategoryModal();
            if (window.showTwToast) {
                window.showTwToast({type: 'info', message: '未进行任何修改'});
            } else if (window.showTwModal) {
                window.showTwModal({type: 'info', title: '提示', message: '未进行任何修改'});
            }
            return;
        }
    }
    const formData = new FormData(form);
    
    fetch(<?php echo json_encode($routeUrl('/settings', ['tab' => 'category'])); ?>, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeCategoryModal();
            if (window.showTwToast) window.showTwToast({type: 'success', message: data.message || '保存成功'});
            loadCategories();
        } else {
            if (window.showTwToast) window.showTwToast({type: 'error', message: data.message || '保存失败'});
        }
    })
    .catch(error => {
        if (window.showTwToast) window.showTwToast({type: 'error', message: '网络请求失败'});
    });
}

// 页面加载完成后自动加载列表
document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelector('[data-settings-panel="category"]:not(.hidden)')) {
        loadCategories();
    }
    
    // 监听 Tab 切换事件，如果切换到分类管理则加载数据
    const tabs = document.querySelectorAll('[data-settings-tab]');
    tabs.forEach(tab => {
        tab.addEventListener('click', function(e) {
            if (this.getAttribute('data-settings-tab') === 'category') {
                loadCategories();
            }
        });
    });
});
</script>
