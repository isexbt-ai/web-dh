/**
 * 商品管理页的图片上传（独立于后台通用包，避免依赖构建产物）。
 * - 封面：选图 → 上传到 /uploads/products/ → 写回 cover 字段并预览
 * - 更多图片：多选 → 逐张上传 → 追加到 images 文本域（一行一个地址）
 */
(function () {
    'use strict';

    var TOAST_ID = 'shopAdminToast';
    var toastTimer = null;

    function toast(message, isError) {
        var el = document.getElementById(TOAST_ID);
        if (!el) {
            el = document.createElement('div');
            el.id = TOAST_ID;
            el.style.cssText = 'position:fixed;top:20px;right:20px;padding:10px 18px;border-radius:10px;' +
                'font-size:13px;color:#fff;z-index:9999;opacity:0;transition:opacity .25s, transform .25s;' +
                'transform:translateY(-6px);';
            document.body.appendChild(el);
        }
        el.style.background = isError
            ? 'linear-gradient(135deg,#e94560,#ff6b6b)'
            : 'linear-gradient(135deg,#4ecca3,#6bcb77)';
        el.textContent = message;
        el.style.opacity = '1';
        el.style.transform = 'translateY(0)';
        if (toastTimer) {
            clearTimeout(toastTimer);
        }
        toastTimer = setTimeout(function () {
            el.style.opacity = '0';
            el.style.transform = 'translateY(-6px)';
        }, 2200);
    }

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function uploadOne(file) {
        var fd = new FormData();
        fd.append('image', file);
        fd.append('csrf_token', csrfToken());
        return fetch('/admin/api/upload?type=products', { method: 'POST', body: fd })
            .then(function (res) {
                if (res.redirected || res.status === 401 || res.status === 403) {
                    return { success: false, message: '登录已失效，请重新登录后上传' };
                }
                return res.json().catch(function () {
                    return { success: false, message: '上传失败（HTTP ' + res.status + '）' };
                });
            })
            .catch(function () {
                return { success: false, message: '网络错误，上传失败' };
            });
    }

    function resultUrl(result) {
        return String((result && (result.url || result.path)) || '');
    }

    function previewCover(url) {
        var box = document.getElementById('editProductCoverPreview');
        if (!box) {
            return;
        }
        box.innerHTML = '';
        if (!url) {
            return;
        }
        var img = document.createElement('img');
        img.src = url;
        img.alt = '';
        img.loading = 'lazy';
        box.appendChild(img);
    }

    function formField(name) {
        return document.querySelector('#editForm [name="' + name + '"]');
    }

    // 封面：上传后写回字段
    var coverFile = document.getElementById('editProductCoverFile');
    if (coverFile) {
        coverFile.addEventListener('change', function () {
            var file = coverFile.files && coverFile.files[0];
            if (!file) {
                return;
            }
            toast('正在上传封面…');
            uploadOne(file).then(function (result) {
                var url = resultUrl(result);
                if (!result.success || url === '') {
                    toast(result.message || '上传失败', true);
                    return;
                }
                var field = formField('cover');
                if (field) {
                    field.value = url;
                }
                previewCover(url);
                toast('封面已上传');
            });
        });
    }

    // 更多图片：逐张上传后追加地址
    var imagesFile = document.getElementById('editProductImagesFiles');
    if (imagesFile) {
        imagesFile.addEventListener('change', function () {
            var files = Array.prototype.slice.call(imagesFile.files || []);
            if (files.length === 0) {
                return;
            }
            var field = formField('images');
            var done = 0;
            toast('正在上传 ' + files.length + ' 张…');
            files.reduce(function (chain, file) {
                return chain.then(function () {
                    return uploadOne(file).then(function (result) {
                        var url = resultUrl(result);
                        if (result.success && url !== '' && field) {
                            field.value = (field.value ? field.value.replace(/\s+$/, '') + '\n' : '') + url;
                            done += 1;
                        }
                    });
                });
            }, Promise.resolve()).then(function () {
                toast(done > 0 ? '已添加 ' + done + ' 张图片' : '上传失败', done === 0);
                imagesFile.value = '';
            });
        });
    }

    // 打开编辑弹窗时同步已有封面；新增时清空预览
    document.addEventListener('click', function (event) {
        var target = event.target;
        if (!target || !target.closest) {
            return;
        }
        if (target.closest('#btnAdd')) {
            previewCover('');
            return;
        }
        if (target.closest('.btn-edit')) {
            setTimeout(function () {
                var field = formField('cover');
                previewCover(field ? field.value : '');
            }, 60);
        }
    });
})();
