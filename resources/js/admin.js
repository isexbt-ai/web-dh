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

    // ==================== 初始化 ====================
    document.addEventListener('DOMContentLoaded', function () {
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
            var toggleBtn = e.target.closest ? e.target.closest('.btn-toggle') : null;
            if (toggleBtn) {
                saveData('message', {
                    id: toggleBtn.getAttribute('data-id'),
                    op: 'toggle',
                    is_active: toggleBtn.getAttribute('data-is_active') === '1' ? 0 : 1
                }, function () { window.location.reload(); });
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
