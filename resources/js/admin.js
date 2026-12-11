/**
 * 后台管理交互脚本（IIFE，事件委托，统一 CRUD）
 */
(function () {
    'use strict';

    // ==================== CSRF ====================
    function getCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    // ==================== Toast ====================
    var toastEl = null;
    function showToast(message, type) {
        type = type || 'success';
        if (!toastEl) {
            toastEl = document.createElement('div');
            toastEl.id = 'toast';
            toastEl.style.cssText = 'position:fixed;top:20px;right:20px;padding:12px 24px;border-radius:10px;font-size:14px;font-weight:500;z-index:9999;opacity:0;transform:translateX(20px);transition:all .3s ease;';
            document.body.appendChild(toastEl);
        }
        var colors = {
            success: 'background:linear-gradient(135deg,#4ecca3,#6bcb77);color:#fff;',
            error: 'background:linear-gradient(135deg,#e94560,#ff6b6b);color:#fff;'
        };
        toastEl.style.cssText += (colors[type] || colors.success);
        toastEl.textContent = message;
        toastEl.style.opacity = '1';
        toastEl.style.transform = 'translateX(0)';
        setTimeout(function () { toastEl.style.opacity = '0'; toastEl.style.transform = 'translateX(20px)'; }, 3000);
    }

    // ==================== Modal ====================
    function openModal(id) {
        var modal = document.getElementById(id);
        if (modal) { modal.classList.add('show'); document.body.style.overflow = 'hidden'; }
    }
    function closeModal(id) {
        var modal = document.getElementById(id);
        if (modal) { modal.classList.remove('show'); document.body.style.overflow = ''; }
    }

    // ==================== 表单工具 ====================
    function collectForm(form) {
        var data = {};
        // 富文本编辑器的内容先同步回 textarea，再统一收集
        if (window.AdminEditor && window.AdminEditor.has(form)) {
            window.AdminEditor.sync(form);
        }
        if (form.dataset.op) data.op = form.dataset.op;
        form.querySelectorAll('[name]').forEach(function (field) {
            if (field.disabled) return;
            if (field.type === 'checkbox') {
                data[field.name] = field.checked ? 1 : 0;
            } else if (field.type === 'radio') {
                // 同名 radio 只取 checked 的那个，否则全部 value 会被覆盖、最后一个生效
                if (field.checked) data[field.name] = field.value;
            } else {
                data[field.name] = field.value;
            }
        });
        return data;
    }
    function fillForm(form, data) {
        Object.keys(data).forEach(function (key) {
            if (key === 'action' || key === 'modal') return;
            var field = form.querySelector('[name="' + key + '"]');
            if (!field) return;
            if (field.type === 'checkbox') {
                field.checked = data[key] === '1' || data[key] === 1;
            } else {
                field.value = data[key] || '';
            }
        });
    }
    function escapeAttr(value) {
        return String(value).replace(/&/g, '&amp;').replace(/"/g, '&quot;')
            .replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }
    function previewMedia(input, targetName) {
        var form = input.closest('form');
        if (!form) return;
        var field = form.querySelector('[name="' + targetName + '"]');
        var group = input.closest('.form-group');
        var preview = (group && group.querySelector('.image-preview')) || form.querySelector('.image-preview');
        if (!field || !preview) return;
        var src = field.value;
        if (!src) {
            preview.innerHTML = '';
            return;
        }
        var isVideo = targetName === 'video_url' || /\.(mp4|webm|ogv|mov)(?:[?#].*)?$/i.test(src);
        preview.innerHTML = isVideo
            ? '<video src="' + escapeAttr(src) + '" controls preload="metadata"></video>'
            : '<img src="' + escapeAttr(src) + '" alt="">';
    }

    // 效果展示：图片/视频字段随媒体类型切换
    function updateShowcaseMediaFields(form) {
        if (!form) return;
        var select = form.querySelector('[name="media_type"]');
        var isVideo = !!select && select.value === 'video';
        var imageGroup = document.getElementById('showcaseImageGroup');
        var videoGroup = document.getElementById('showcaseVideoGroup');
        var posterGroup = document.getElementById('showcasePosterGroup');
        if (imageGroup) {
            imageGroup.hidden = isVideo;
            imageGroup.querySelectorAll('input').forEach(function (el) { el.disabled = isVideo; });
        }
        if (videoGroup) {
            videoGroup.hidden = !isVideo;
            videoGroup.querySelectorAll('input').forEach(function (el) { el.disabled = !isVideo; });
        }
        if (posterGroup) {
            posterGroup.hidden = !isVideo;
            posterGroup.querySelectorAll('input').forEach(function (el) { el.disabled = !isVideo; });
        }
    }

    // ==================== 数据操作 ====================
    async function saveData(action, data, successCallback) {
        data.csrf_token = getCsrfToken();
        try {
            var res = await fetch('/admin/api/save?action=' + encodeURIComponent(action), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            var result = await res.json();
            if (result.success) {
                showToast(result.message || '保存成功');
                if (successCallback) successCallback(result);
            } else {
                showToast(result.message || '保存失败', 'error');
            }
            return result;
        } catch (err) {
            showToast('网络错误，请重试', 'error');
            return { success: false };
        }
    }

    async function deleteItem(action, id, successCallback) {
        if (!confirm('确定要删除吗？此操作不可恢复。')) return;
        try {
            var res = await fetch('/admin/api/delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: action, id: id, csrf_token: getCsrfToken() })
            });
            var result = await res.json();
            if (result.success) {
                showToast('删除成功');
                if (successCallback) successCallback(result);
            } else {
                showToast(result.message || '删除失败', 'error');
            }
            return result;
        } catch (err) {
            showToast('网络错误，请重试', 'error');
            return { success: false };
        }
    }

    async function uploadFile(file, type, kind) {
        kind = kind || 'image';
        var fd = new FormData();
        fd.append(kind === 'video' ? 'video' : 'image', file);
        fd.append('csrf_token', getCsrfToken());
        var query = 'type=' + encodeURIComponent(type);
        if (kind === 'video') query += '&kind=video';
        var res;
        try {
            res = await fetch('/admin/api/upload?' + query, { method: 'POST', body: fd });
        } catch (err) {
            return { success: false, message: '网络错误，上传失败' };
        }
        // 会话失效时端点返回 302 登录页（HTML），需先判断状态再解析 JSON
        if (res.redirected || res.status === 401 || res.status === 403) {
            return { success: false, message: '登录已失效，请重新登录后上传' };
        }
        try {
            return await res.json();
        } catch (err) {
            return { success: false, message: '上传失败（HTTP ' + res.status + '）' };
        }
    }

    // ==================== 数据表格增强 ====================
    var TABLE_META = {
        article: { name: '文章', on: '发布', off: '草稿' },
        category: { name: '分类', on: '启用', off: '停用' },
        card: { name: '卡片', on: '启用', off: '停用' },
        showcase: { name: '展示', on: '启用', off: '停用' },
        gallery: { name: '相册', on: '启用', off: '停用' },
        ad: { name: '轮播', on: '启用', off: '停用' },
        notice: { name: '公告', on: '启用', off: '停用' },
        product: { name: '商品', on: '上架', off: '下架' },
        product_category: { name: '商品分类', on: '启用', off: '停用' },
        message: { name: '留言', on: '通过审核', off: '取消审核' }
    };

    /** 批量接口请求；统一处理登录失效与网络错误。 */
    function postBulk(payload) {
        payload.csrf_token = getCsrfToken();
        return fetch('/admin/api/bulk', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        }).then(function (res) {
            if (res.redirected || res.status === 401 || res.status === 403) {
                return { success: false, message: '登录已失效，请重新登录' };
            }
            return res.json().catch(function () {
                return { success: false, message: '操作失败（HTTP ' + res.status + '）' };
            });
        }).catch(function () {
            return { success: false, message: '网络错误，请重试' };
        });
    }

    /** 行内可搜索文本（去掉操作按钮、状态文字与表单控件）。 */
    function rowSearchText(row) {
        var clone = row.cloneNode(true);
        clone.querySelectorAll('.table-actions, .bulk-col, .toggle-text, input').forEach(function (el) {
            el.parentNode.removeChild(el);
        });
        return clone.textContent.replace(/\s+/g, ' ').trim().toLowerCase();
    }

    /** 初始化单个列表：搜索、状态筛选、分页、批量操作、状态点击切换。 */
    function initDataTable(table) {
        if (table.classList.contains('is-enhanced')) {
            return;
        }
        var entity = table.getAttribute('data-entity');
        var meta = TABLE_META[entity];
        var tbody = table.querySelector('tbody');
        var theadRow = table.querySelector('thead tr');
        if (!meta || !tbody || !theadRow) {
            return;
        }

        var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr')).filter(function (row) {
            return !row.querySelector('.empty-state');
        });
        if (rows.length === 0) {
            return;
        }
        table.classList.add('is-enhanced');

        var categoryOptions = [];
        if (entity === 'card') {
            try {
                categoryOptions = JSON.parse(table.getAttribute('data-categories') || '[]');
            } catch (error) {
                categoryOptions = [];
            }
        }

        var bar = document.createElement('div');
        bar.className = 'table-toolbar';
        bar.innerHTML = '<input type="search" class="table-search" placeholder="搜索'
            + escapeAttr(meta.name) + '…" aria-label="搜索当前列表">'
            + '<select class="table-status" aria-label="状态筛选">'
            + '<option value="">全部状态</option>'
            + '<option value="1">' + escapeAttr(meta.on) + '</option>'
            + '<option value="0">' + escapeAttr(meta.off) + '</option></select>'
            + '<span class="table-count"></span>'
            + '<div class="table-pager" hidden>'
            + '<button type="button" class="btn btn-sm btn-secondary pager-prev">上一页</button>'
            + '<span class="pager-info"></span>'
            + '<button type="button" class="btn btn-sm btn-secondary pager-next">下一页</button></div>'
            + '<div class="table-bulk">'
            + '<select class="bulk-op" aria-label="批量操作"><option value="">批量操作</option>'
            + '<option value="set_active:1">批量' + escapeAttr(meta.on) + '</option>'
            + '<option value="set_active:0">批量' + escapeAttr(meta.off) + '</option>'
            + '<option value="delete">批量删除</option>'
            + (entity === 'card' ? '<option value="move_category">移动到分类</option>' : '')
            + '</select>'
            + (entity === 'card'
                ? '<select class="bulk-category" hidden aria-label="目标分类"><option value="">选择分类</option></select>'
                : '')
            + '<button type="button" class="btn btn-sm btn-primary bulk-apply" disabled>应用</button>'
            + '<span class="bulk-count">未选择</span></div>';

        table.parentNode.insertBefore(bar, table);

        var categorySelect = bar.querySelector('.bulk-category');
        if (categorySelect) {
            categoryOptions.forEach(function (category) {
                var option = document.createElement('option');
                option.value = String(category.id);
                option.textContent = String(category.name);
                categorySelect.appendChild(option);
            });
        }

        var bulkTh = document.createElement('th');
        bulkTh.className = 'bulk-col';
        bulkTh.innerHTML = '<input type="checkbox" class="bulk-all" aria-label="全选当前筛选结果">';
        theadRow.insertBefore(bulkTh, theadRow.firstChild);
        var bulkAll = bulkTh.querySelector('.bulk-all');

        var rowChecks = [];
        rows.forEach(function (row) {
            var editBtn = row.querySelector('.btn-edit');
            row.__id = editBtn ? String(editBtn.getAttribute('data-id') || '') : '';
            row.__searchText = rowSearchText(row);

            var cell = document.createElement('td');
            cell.className = 'bulk-col';
            if (row.__id !== '') {
                cell.innerHTML = '<input type="checkbox" class="row-check" value="'
                    + escapeAttr(row.__id) + '" aria-label="选择该行">';
                rowChecks.push(cell.querySelector('.row-check'));
            }
            row.insertBefore(cell, row.firstChild);

            var statusEl = row.querySelector('.toggle-text');
            if (statusEl && row.__id !== '') {
                statusEl.classList.add('status-toggle');
                statusEl.setAttribute('role', 'button');
                statusEl.setAttribute('tabindex', '0');
                statusEl.setAttribute('title', '点击切换状态');
                var toggleStatus = function () {
                    if (statusEl.classList.contains('is-busy')) {
                        return;
                    }
                    statusEl.classList.add('is-busy');
                    var active = row.querySelector('.toggle-text.on') ? 1 : 0;
                    postBulk({
                        entity: entity,
                        op: 'set_active',
                        ids: [parseInt(row.__id, 10)],
                        value: active === 1 ? 0 : 1
                    }).then(function (result) {
                        if (result.success) {
                            showToast(result.message || '已更新');
                            setTimeout(function () { window.location.reload(); }, 300);
                        } else {
                            statusEl.classList.remove('is-busy');
                            showToast(result.message || '更新失败', 'error');
                        }
                    });
                };
                statusEl.addEventListener('click', toggleStatus);
                statusEl.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        toggleStatus();
                    }
                });
            }
        });

        var state = {
            keyword: '',
            status: '',
            page: 1,
            pageSize: parseInt(table.getAttribute('data-page-size'), 10) || 10,
            matched: []
        };
        var searchInput = bar.querySelector('.table-search');
        var statusSelect = bar.querySelector('.table-status');
        var countEl = bar.querySelector('.table-count');
        var pager = bar.querySelector('.table-pager');
        var pagerInfo = bar.querySelector('.pager-info');
        var pagerPrev = bar.querySelector('.pager-prev');
        var pagerNext = bar.querySelector('.pager-next');
        var bulkOp = bar.querySelector('.bulk-op');
        var bulkApply = bar.querySelector('.bulk-apply');
        var bulkCount = bar.querySelector('.bulk-count');

        /** 同步全选框与批量按钮状态。 */
        function syncBulkState() {
            var selected = rowChecks.filter(function (checkbox) { return checkbox.checked; });
            bulkCount.textContent = selected.length > 0 ? '已选 ' + selected.length + ' 项' : '未选择';
            bulkApply.disabled = selected.length === 0 || bulkOp.value === '';

            var matchedIds = state.matched.map(function (row) { return row.__id; });
            var matchedChecks = rowChecks.filter(function (checkbox) {
                return matchedIds.indexOf(checkbox.value) !== -1;
            });
            var checkedMatched = matchedChecks.filter(function (checkbox) { return checkbox.checked; });
            bulkAll.checked = matchedChecks.length > 0 && checkedMatched.length === matchedChecks.length;
            bulkAll.indeterminate = checkedMatched.length > 0 && checkedMatched.length < matchedChecks.length;
        }

        /** 清空当前表格的选择。 */
        function clearSelection() {
            rowChecks.forEach(function (checkbox) { checkbox.checked = false; });
        }

        /** 按关键词、状态过滤并分页渲染。 */
        function render() {
            var keyword = state.keyword;
            var status = state.status;
            state.matched = rows.filter(function (row) {
                if (keyword !== '' && (row.__searchText || '').indexOf(keyword) === -1) {
                    return false;
                }
                if (status !== '' && String(row.querySelector('.toggle-text.on') ? '1' : '0') !== status) {
                    return false;
                }
                return true;
            });

            var totalPages = Math.max(1, Math.ceil(state.matched.length / state.pageSize));
            if (state.page > totalPages) {
                state.page = totalPages;
            }
            var start = (state.page - 1) * state.pageSize;
            var end = Math.min(start + state.pageSize, state.matched.length);

            rows.forEach(function (row) { row.hidden = true; });
            state.matched.slice(start, end).forEach(function (row) { row.hidden = false; });

            countEl.textContent = state.matched.length === 0
                ? '没有匹配的数据'
                : '显示 ' + (start + 1) + '-' + end + ' / 共 ' + state.matched.length + ' 条';
            pager.hidden = state.matched.length <= state.pageSize;
            pagerInfo.textContent = '第 ' + state.page + ' / ' + totalPages + ' 页';
            pagerPrev.disabled = state.page <= 1;
            pagerNext.disabled = state.page >= totalPages;
            syncBulkState();
        }

        searchInput.addEventListener('input', function () {
            state.keyword = searchInput.value.trim().toLowerCase();
            state.page = 1;
            clearSelection();
            render();
        });
        statusSelect.addEventListener('change', function () {
            state.status = statusSelect.value;
            state.page = 1;
            clearSelection();
            render();
        });
        pagerPrev.addEventListener('click', function () {
            if (state.page > 1) {
                state.page -= 1;
                render();
            }
        });
        pagerNext.addEventListener('click', function () {
            var totalPages = Math.max(1, Math.ceil(state.matched.length / state.pageSize));
            if (state.page < totalPages) {
                state.page += 1;
                render();
            }
        });
        bulkOp.addEventListener('change', function () {
            if (categorySelect) {
                categorySelect.hidden = bulkOp.value !== 'move_category';
            }
            syncBulkState();
        });
        bulkAll.addEventListener('change', function () {
            var matchedIds = state.matched.map(function (row) { return row.__id; });
            rowChecks.forEach(function (checkbox) {
                if (matchedIds.indexOf(checkbox.value) !== -1) {
                    checkbox.checked = bulkAll.checked;
                }
            });
            syncBulkState();
        });
        rowChecks.forEach(function (checkbox) {
            checkbox.addEventListener('change', syncBulkState);
        });
        bulkApply.addEventListener('click', function () {
            var op = bulkOp.value;
            if (op === '') {
                return;
            }
            var selected = rowChecks.filter(function (checkbox) { return checkbox.checked; })
                .map(function (checkbox) { return parseInt(checkbox.value, 10); });
            if (selected.length === 0) {
                showToast('请先选择数据', 'error');
                return;
            }

            var payload = { entity: entity, ids: selected };
            if (op === 'delete') {
                if (!confirm('确定删除选中的 ' + selected.length + ' 项？此操作不可恢复。')) {
                    return;
                }
                payload.op = 'delete';
            } else if (op === 'move_category') {
                if (!categorySelect || categorySelect.value === '') {
                    showToast('请选择目标分类', 'error');
                    return;
                }
                payload.op = 'move_category';
                payload.value = parseInt(categorySelect.value, 10);
            } else if (op.indexOf('set_active:') === 0) {
                payload.op = 'set_active';
                payload.value = parseInt(op.split(':')[1], 10);
            } else {
                return;
            }

            bulkApply.disabled = true;
            bulkApply.textContent = '处理中…';
            postBulk(payload).then(function (result) {
                if (result.success) {
                    showToast(result.message || '操作成功');
                    setTimeout(function () { window.location.reload(); }, 400);
                } else {
                    bulkApply.disabled = false;
                    bulkApply.textContent = '应用';
                    showToast(result.message || '操作失败', 'error');
                }
            });
        });

        render();
    }

    /** 初始化页面上所有带 data-entity 的列表。 */
    function initDataTables() {
        document.querySelectorAll('table.data-table[data-entity]').forEach(initDataTable);
    }

    // ==================== 站点配置 Tab ====================
    function initConfigTabs() {
        var tabs = document.querySelectorAll('[data-config-tab]');
        if (tabs.length === 0) {
            return;
        }
        var panes = document.querySelectorAll('[data-config-pane]');
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var key = tab.getAttribute('data-config-tab');
                tabs.forEach(function (item) {
                    item.classList.toggle('is-active', item === tab);
                });
                panes.forEach(function (pane) {
                    pane.hidden = pane.getAttribute('data-config-pane') !== key;
                });
            });
        });
    }

    // ==================== 首页板块排序 ====================
    /** ↑↓ 调整板块顺序，序号与隐藏域同步；开关只改视觉，值由表单收集。 */
    function initHomeSectionOrder() {
        var list = document.getElementById('homeSectionOrder');
        var field = document.getElementById('homeSectionsOrder');
        if (!list || !field) {
            return;
        }

        function sync() {
            var items = Array.prototype.slice.call(list.children);
            var order = [];
            items.forEach(function (item, i) {
                var no = item.querySelector('.section-order-no');
                if (no) no.textContent = ('0' + (i + 2)).slice(-2);
                var box = item.querySelector('input[type="checkbox"]');
                item.setAttribute('data-disabled', box && !box.checked ? '1' : '0');
                order.push(item.getAttribute('data-section'));
            });
            field.value = order.join(',');
            // 首尾行的箭头置灰（不可再移动）
            items.forEach(function (item, i) {
                var up = item.querySelector('[data-move="up"]');
                var down = item.querySelector('[data-move="down"]');
                if (up) up.disabled = i === 0;
                if (down) down.disabled = i === items.length - 1;
            });
        }

        list.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('[data-move]') : null;
            if (!btn) return;
            var item = btn.closest('.section-order-item');
            if (!item) return;
            if (btn.getAttribute('data-move') === 'up') {
                var prev = item.previousElementSibling;
                if (prev) list.insertBefore(item, prev);
            } else {
                var next = item.nextElementSibling;
                if (next) list.insertBefore(next, item);
            }
            sync();
        });

        list.addEventListener('change', function (e) {
            if (e.target && e.target.type === 'checkbox') sync();
        });

        sync();
    }

    // ==================== 初始化 ====================
    document.addEventListener('DOMContentLoaded', function () {
        initDataTables();
        initConfigTabs();
        initHomeSectionOrder();

        // 登录
        var loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', function (e) {
                e.preventDefault();
                var data = Object.fromEntries(new FormData(loginForm));
                data.csrf_token = getCsrfToken();
                fetch('/admin/login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                }).then(function (r) { return r.json(); }).then(function (res) {
                    if (res.success) {
                        showToast('登录成功');
                        setTimeout(function () { window.location.href = res.redirect || '/admin'; }, 500);
                    } else {
                        var err = document.getElementById('loginError');
                        if (err) { err.textContent = res.message || '登录失败'; err.hidden = false; }
                    }
                }).catch(function () {
                    var err = document.getElementById('loginError');
                    if (err) { err.textContent = '网络错误，请重试'; err.hidden = false; }
                });
            });
        }

        // 修改密码
        var passwordForm = document.getElementById('passwordForm');
        if (passwordForm) {
            passwordForm.addEventListener('submit', function (e) {
                e.preventDefault();
                var data = collectForm(passwordForm);
                data.csrf_token = getCsrfToken();
                fetch('/admin/password', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                }).then(function (r) { return r.json(); }).then(function (res) {
                    if (res.success) {
                        showToast('修改成功，请重新登录');
                        setTimeout(function () { window.location.href = '/admin/login'; }, 1200);
                    } else {
                        showToast(res.message || '修改失败', 'error');
                    }
                }).catch(function () { showToast('网络错误，请重试', 'error'); });
            });
        }

        // 新增按钮
        var btnAdd = document.getElementById('btnAdd');
        if (btnAdd) {
            btnAdd.addEventListener('click', function () {
                var form = document.getElementById('editForm');
                if (form) {
                    form.reset();
                    form.querySelector('[name="id"]').value = '';
                    var title = document.getElementById('modalTitle');
                    if (title) title.textContent = '新增';
                    form.querySelectorAll('.image-preview').forEach(function (preview) { preview.innerHTML = ''; });
                    if (window.AdminEditor) window.AdminEditor.clear(form);
                    updateShowcaseMediaFields(form);
                }
                openModal('editModal');
            });
        }
        // 效果展示：切换图片/视频时显示对应字段
        var showcaseMediaType = document.getElementById('showcaseMediaType');
        if (showcaseMediaType) {
            showcaseMediaType.addEventListener('change', function () {
                updateShowcaseMediaFields(showcaseMediaType.closest('form'));
            });
        }
        var btnAddGallery = document.getElementById('btnAddGallery');
        if (btnAddGallery) {
            btnAddGallery.addEventListener('click', function () {
                var form = document.getElementById('galleryForm');
                if (form) { form.reset(); form.querySelector('[name="id"]').value = ''; }
                openModal('galleryModal');
            });
        }

        // 事件委托：编辑/回复/审核/删除
        document.addEventListener('click', function (e) {
            var editBtn = e.target.closest ? e.target.closest('.btn-edit') : null;
            if (editBtn) {
                var modalId = editBtn.getAttribute('data-modal') || 'editModal';
                var form = document.querySelector('#' + modalId + ' form');
                if (form) {
                    form.reset();
                    fillForm(form, editBtn.dataset);
                    if (window.AdminEditor) window.AdminEditor.setFromField(form);
                    var title = form.closest('.modal-content').querySelector('h3');
                    if (title) title.textContent = '编辑';
                    updateShowcaseMediaFields(form);
                    form.querySelectorAll('input[name="image"], input[name="cover_image"], input[name="video_url"], input[name="poster_url"]')
                        .forEach(function (input) { previewMedia(input, input.name); });
                }
                openModal(modalId);
                return;
            }
            var replyBtn = e.target.closest ? e.target.closest('.btn-reply') : null;
            if (replyBtn) {
                document.getElementById('replyContent').textContent = replyBtn.getAttribute('data-content') || '';
                document.querySelector('#replyForm [name="id"]').value = replyBtn.getAttribute('data-id');
                document.querySelector('#replyForm [name="reply"]').value = replyBtn.getAttribute('data-reply') || '';
                openModal('replyModal');
                return;
            }
            var delBtn = e.target.closest ? e.target.closest('.btn-delete') : null;
            if (delBtn) {
                deleteItem(delBtn.getAttribute('data-action'), delBtn.getAttribute('data-id'), function () { window.location.reload(); });
            }
        });

        // 通用表单保存（editForm/galleryForm/replyForm/configForm）
        document.querySelectorAll('form[data-action]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (window.AdminEditor && window.AdminEditor.has(form)) {
                    window.AdminEditor.sync(form);
                }
                var requiredEditor = form.querySelector('textarea[data-rich-editor][data-required]');
                if (requiredEditor) {
                    var html = requiredEditor.value || '';
                    var plain = html.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim();
                    if (plain === '' && !/<img\b/i.test(html)) {
                        showToast('正文不能为空', 'error');
                        return;
                    }
                }
                var data = collectForm(form);
                var modal = form.closest('.modal-overlay');
                var submitBtn = form.querySelector('button[type="submit"]');
                var submitText = submitBtn ? submitBtn.textContent : '';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = '保存中…';
                }
                saveData(form.getAttribute('data-action'), data, function () {
                    if (modal) closeModal(modal.id);
                    setTimeout(function () { window.location.reload(); }, 300);
                }).then(function (result) {
                    // 保存失败时恢复按钮，允许修改后重试
                    if (submitBtn && !(result && result.success)) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = submitText;
                    }
                });
            });
        });

        // 媒体上传（图片/视频），成功后写回对应地址字段并预览
        function initUpload(inputId, targetName, type, kind) {
            var input = document.getElementById(inputId);
            if (!input) return;
            input.addEventListener('change', function () {
                var file = input.files[0];
                if (!file) return;
                uploadFile(file, type, kind).then(function (result) {
                    if (result.success) {
                        var form = input.closest('form');
                        var field = form.querySelector('[name="' + targetName + '"]');
                        if (field) {
                            field.value = result.url || result.path || '';
                            previewMedia(input, targetName);
                        }
                        showToast('上传成功');
                    } else {
                        showToast(result.message || '上传失败', 'error');
                    }
                });
            });
        }
        initUpload('editImageFile', 'image', 'cards');
        initUpload('editCoverFile', 'cover_image', 'articles');
        initUpload('editShowcaseImageFile', 'image', 'showcase');
        initUpload('editShowcaseVideoFile', 'video_url', 'showcase', 'video');
        initUpload('editShowcasePosterFile', 'poster_url', 'showcase');

        // 站点配置：页面背景图上传 / 预览 / 清除
        var bgField = document.getElementById('siteBgImage');
        var bgFile = document.getElementById('siteBgImageFile');
        var bgPreview = document.getElementById('siteBgImagePreview');
        var bgClear = document.getElementById('siteBgImageClear');
        if (bgField && bgFile) {
            var renderBgPreview = function () {
                if (!bgPreview) return;
                bgPreview.innerHTML = bgField.value
                    ? '<img src="' + bgField.value.replace(/"/g, '&quot;') + '" alt="">'
                    : '';
            };
            renderBgPreview();
            bgFile.addEventListener('change', function () {
                var file = bgFile.files[0];
                if (!file) return;
                uploadFile(file, 'background').then(function (result) {
                    if (result.success) {
                        bgField.value = result.url || result.path || '';
                        renderBgPreview();
                        showToast('上传成功，记得保存配置');
                    } else {
                        showToast(result.message || '上传失败', 'error');
                    }
                });
            });
            bgField.addEventListener('input', renderBgPreview);
            if (bgClear) {
                bgClear.addEventListener('click', function () {
                    bgField.value = '';
                    renderBgPreview();
                });
            }
        }

        // Modal 关闭
        document.querySelectorAll('.modal-overlay').forEach(function (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) modal.classList.remove('show');
            });
        });
        document.querySelectorAll('.modal-close').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var modal = btn.closest('.modal-overlay');
                if (modal) modal.classList.remove('show');
            });
        });
    });

    // 供富文本编辑器复用上传与提示
    window.AdminUpload = { uploadFile: uploadFile };
    window.AdminToast = showToast;
})();
