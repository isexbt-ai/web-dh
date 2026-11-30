/**
 * 后台富文本编辑器（Quill 2）：文章正文、卡片详情共用。
 * - 可视化 / 源码模式切换，复杂旧内容自动进源码模式避免格式丢失
 * - 图片支持工具栏上传、粘贴截图、拖拽上传
 * - 内容同步回原 textarea，后台表单逻辑无需重写
 */
(function () {
    'use strict';

    if (typeof window.Quill !== 'function') {
        return;
    }

    var registry = new WeakMap();
    var SOURCE_RISK_NOTE = '该内容含表格、内联样式或事件属性等复杂格式，已切换到源码模式，避免保存时丢失格式。';
    var ALLOWED_TAGS = {
        P: 1, BR: 1, H2: 1, H3: 1, STRONG: 1, B: 1, EM: 1, I: 1, U: 1, S: 1, DEL: 1,
        BLOCKQUOTE: 1, OL: 1, UL: 1, LI: 1, A: 1, IMG: 1
    };
    var ALLOWED_ATTRS = {
        href: 1, src: 1, alt: 1, title: 1, target: 1, rel: 1, loading: 1
    };
    var HTML_TAGS = 'p|br|h[1-6]|strong|b|em|i|u|s|del|blockquote|ol|ul|li|a|img|'
        + 'table|figure|figcaption|div|span|pre|code|hr';
    var HTML_VALUE_RE = new RegExp('</?(' + HTML_TAGS + ')\\b[^>]*>', 'i');

    /** 轻量提示：优先复用 admin.js 的 toast。 */
    function toast(message, type) {
        if (typeof window.AdminToast === 'function') {
            window.AdminToast(message, type || 'success');
        } else if (type === 'error') {
            console.error(message);
        }
    }

    /** 检测内容是否含 Quill 无法无损往返的标签/属性。 */
    function needsSourceMode(html) {
        if (!html) {
            return false;
        }
        if (typeof window.DOMParser !== 'function') {
            var riskyTags = /<(table|figure|div|span|pre|code|hr|video|audio|details|svg|iframe|style|script)\b/i;
            var riskyAttrs = /on[a-z]+\s*=|\s(?:style|class|width|height|srcset)\s*=/i;
            return riskyTags.test(html) || riskyAttrs.test(html);
        }
        var doc = new window.DOMParser().parseFromString(html, 'text/html');
        var nodes = doc.body.querySelectorAll('*');
        for (var i = 0; i < nodes.length; i++) {
            var node = nodes[i];
            if (!ALLOWED_TAGS[node.tagName]) {
                return true;
            }
            for (var j = 0; j < node.attributes.length; j++) {
                if (!ALLOWED_ATTRS[node.attributes[j].name.toLowerCase()]) {
                    return true;
                }
            }
        }
        return false;
    }

    /** HTML 转义（属性与文本共用）。 */
    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    /** 是否已经是 HTML 片段。 */
    function looksLikeHtml(value) {
        return HTML_VALUE_RE.test(value);
    }

    /** 旧图片标记的 src 是否安全。 */
    function safeImageUrl(url) {
        if (/^\s*(javascript|data|vbscript|about|chrome):/i.test(url)) {
            return false;
        }
        return /^(https?:\/\/|\/)/i.test(url) || url.indexOf(':') === -1;
    }

    /** 解码 HTML 实体（仅用于标记里的 alt/url 重新转义）。 */
    function decodeEntities(value) {
        var el = document.createElement('textarea');
        el.innerHTML = value;
        return el.value;
    }

    /** 旧纯文本/![图](url) 转成编辑器可识别的 HTML。 */
    function legacyToHtml(raw) {
        var text = escapeHtml(raw);
        text = text.replace(/!\[([^\]]*)\]\(([^)]+)\)/g, function (match, alt, url) {
            alt = decodeEntities(alt);
            url = decodeEntities(url);
            if (!safeImageUrl(url)) {
                return '';
            }
            return '<img src="' + escapeHtml(url) + '" alt="' + escapeHtml(alt) + '" loading="lazy">';
        });
        return text.replace(/\r\n|\r|\n/g, '<br>');
    }

    /** 统一入口：HTML 原样返回，旧内容先转换。 */
    function rawToHtml(raw) {
        if (!raw) {
            return '';
        }
        return looksLikeHtml(raw) ? raw : legacyToHtml(raw);
    }

    /** 提取 HTML 中带 alt 的图片，供 Quill 加载后回填（Quill 的 image blot 不保留 alt）。 */
    function extractImageAlts(html) {
        if (!html || typeof window.DOMParser !== 'function') {
            return [];
        }
        var doc = new window.DOMParser().parseFromString(html, 'text/html');
        return Array.prototype.map.call(doc.querySelectorAll('img'), function (img) {
            return { src: img.getAttribute('src') || '', alt: img.getAttribute('alt') || '' };
        }).filter(function (item) {
            return item.src !== '' && item.alt !== '';
        });
    }

    /** 把 alt 回填到 Quill 编辑器里的图片 DOM 上。 */
    function applyImageAlts(quill, entries) {
        if (!quill || entries.length === 0) {
            return;
        }
        var images = Array.prototype.slice.call(quill.root.querySelectorAll('img'));
        var used = [];
        entries.forEach(function (entry, index) {
            var target = null;
            for (var i = 0; i < images.length; i++) {
                if (used.indexOf(images[i]) === -1 && images[i].getAttribute('src') === entry.src) {
                    target = images[i];
                    break;
                }
            }
            if (target === null && images[index] && used.indexOf(images[index]) === -1) {
                target = images[index];
            }
            if (target !== null) {
                target.setAttribute('alt', entry.alt);
                used.push(target);
            }
        });
    }

    /** 预览前做一次客户端净化（服务端仍会再净化一次）。 */
    function sanitizePreviewHtml(html) {
        if (!html) {
            return '';
        }
        if (typeof window.DOMParser !== 'function') {
            return escapeHtml(html);
        }
        var doc = new window.DOMParser().parseFromString(html, 'text/html');
        doc.querySelectorAll('script,iframe,object,embed,style,link,meta').forEach(function (node) {
            node.remove();
        });
        // 预览在表单内，禁用控件防止被一起提交
        doc.querySelectorAll('input,button,select,textarea').forEach(function (el) {
            el.disabled = true;
        });
        doc.querySelectorAll('*').forEach(function (el) {
            Array.prototype.slice.call(el.attributes).forEach(function (attr) {
                var name = attr.name.toLowerCase();
                if (name.indexOf('on') === 0) {
                    el.removeAttribute(attr.name);
                }
                if ((name === 'href' || name === 'src') &&
                    /^\s*(javascript|data|vbscript|about|chrome):/i.test(attr.value)) {
                    el.removeAttribute(attr.name);
                }
            });
        });
        return doc.body.innerHTML;
    }

    /** 创建工具栏右侧自定义按钮。 */
    function createToolButton(className, text, title) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = className;
        button.textContent = text;
        button.title = title;
        return button;
    }

    /** 从剪贴板/拖拽数据中提取图片文件。 */
    function imageFilesFrom(dataTransfer) {
        var files = [];
        if (!dataTransfer) {
            return files;
        }
        if (dataTransfer.items) {
            for (var i = 0; i < dataTransfer.items.length; i++) {
                var item = dataTransfer.items[i];
                if (item.kind === 'file' && /^image\//.test(item.type)) {
                    var file = item.getAsFile();
                    if (file) {
                        files.push(file);
                    }
                }
            }
        }
        if (files.length === 0 && dataTransfer.files) {
            for (var k = 0; k < dataTransfer.files.length; k++) {
                if (/^image\//.test(dataTransfer.files[k].type)) {
                    files.push(dataTransfer.files[k]);
                }
            }
        }
        return files;
    }

    /** 计算拖拽落点对应的 Quill 索引（取不到时回退到当前光标/末尾）。 */
    function dropIndex(quill, event) {
        try {
            var range = null;
            if (document.caretRangeFromPoint) {
                range = document.caretRangeFromPoint(event.clientX, event.clientY);
            } else if (document.caretPositionFromPoint) {
                var pos = document.caretPositionFromPoint(event.clientX, event.clientY);
                if (pos) {
                    range = document.createRange();
                    range.setStart(pos.offsetNode, pos.offset);
                }
            }
            if (range && quill.root.contains(range.startContainer)) {
                var blot = window.Quill.find(range.startContainer);
                if (blot) {
                    var index = quill.getIndex(blot);
                    if (range.startContainer.nodeType === 3) {
                        index += range.startOffset;
                    }
                    return index;
                }
            }
        } catch (err) {
            // 取不到落点时用当前选区
        }
        var selection = quill.getSelection();
        return selection ? selection.index : quill.getLength();
    }

    /** 初始化单个 textarea。 */
    function initOne(textarea) {
        if (registry.has(textarea)) {
            return;
        }

        var form = textarea.closest('form');
        var host = document.createElement('div');
        host.className = 'rich-editor';
        var editorHeight = parseInt(textarea.getAttribute('data-editor-height'), 10) || 360;
        host.style.setProperty('--editor-height', editorHeight + 'px');

        textarea.parentNode.insertBefore(host, textarea);
        host.appendChild(textarea);
        textarea.hidden = true;

        var note = document.createElement('p');
        note.className = 'rich-note';
        note.hidden = true;
        note.textContent = SOURCE_RISK_NOTE;
        host.insertBefore(note, textarea);

        // 编辑器容器放在 textarea 之前：Quill 会把工具栏插到容器前，
        // 源码模式下顺序为「提示 / 工具栏 / 源码框」
        var editorEl = document.createElement('div');
        host.insertBefore(editorEl, textarea);

        var previewEl = document.createElement('div');
        previewEl.className = 'rich-preview';
        previewEl.hidden = true;
        host.insertBefore(previewEl, textarea);

        var sourceMode = false;
        var previewMode = false;
        var sourceBtn = null;
        var previewBtn = null;
        var statusEl = null;
        var syncTimer = null;
        var quill = null;
        var uploadType = textarea.getAttribute('data-upload-type') || 'articles';

        function applySourceUi(on) {
            if (on) {
                exitPreview();
            }
            sourceMode = on;
            host.classList.toggle('is-source', on);
            editorEl.hidden = on;
            textarea.hidden = !on;
            if (sourceBtn) {
                sourceBtn.textContent = on ? '可视化' : '源码';
                sourceBtn.classList.toggle('is-active', on);
            }
            if (note && on === false) {
                note.hidden = true;
            }
        }

        /** 退出预览，恢复可视化编辑区。 */
        function exitPreview() {
            if (!previewMode) {
                return;
            }
            previewMode = false;
            host.classList.remove('is-preview');
            previewEl.hidden = true;
            if (previewBtn) {
                previewBtn.textContent = '预览';
                previewBtn.classList.remove('is-active');
            }
        }

        /** 渲染当前内容预览；源码模式下先提示切回可视化。 */
        function enterPreview() {
            if (sourceMode) {
                toast('源码模式下请先切回可视化再预览', 'error');
                return;
            }
            if (previewMode) {
                exitPreview();
                return;
            }
            syncNow();
            var html = textarea.value || '';
            previewEl.innerHTML = sanitizePreviewHtml(html);
            if (previewEl.textContent.trim() === '' && !previewEl.querySelector('img')) {
                previewEl.innerHTML = '<p class="rich-preview-empty">还没有内容可预览。</p>';
            }
            previewMode = true;
            host.classList.add('is-preview');
            previewEl.hidden = false;
            if (previewBtn) {
                previewBtn.textContent = '返回编辑';
                previewBtn.classList.add('is-active');
            }
            previewEl.scrollTop = 0;
        }

        /** 给光标所在图片设置/清除 alt 图注。 */
        function setImageAlt() {
            if (sourceMode) {
                toast('请先切回可视化再设置图注', 'error');
                return;
            }
            if (previewMode) {
                exitPreview();
            }
            var range = quill.getSelection(true);
            if (!range) {
                toast('请先点击选中图片', 'error');
                return;
            }
            var blotNameOf = function (blot) {
                if (!blot) {
                    return '';
                }
                if (blot.statics && blot.statics.blotName) {
                    return blot.statics.blotName;
                }
                return (blot.constructor && blot.constructor.blotName) || '';
            };
            var leaf = quill.getLeaf(range.index);
            var blot = leaf ? leaf[0] : null;
            if (blotNameOf(blot) !== 'image') {
                var previous = quill.getLeaf(Math.max(0, range.index - 1));
                blot = previous ? previous[0] : null;
            }
            if (blotNameOf(blot) !== 'image') {
                toast('请先点击选中图片', 'error');
                return;
            }
            var current = blot.domNode.getAttribute('alt') || '';
            var input = window.prompt('图片说明（alt，可留空）', current);
            if (input === null) {
                return;
            }
            var alt = String(input).trim();
            if (alt !== '') {
                blot.domNode.setAttribute('alt', alt);
            } else {
                blot.domNode.removeAttribute('alt');
            }
            syncNow();
            toast(alt !== '' ? '图注已更新' : '图注已清除');
        }

        function syncNow() {
            if (syncTimer) {
                clearTimeout(syncTimer);
                syncTimer = null;
            }
            if (!sourceMode && quill) {
                textarea.value = quill.getSemanticHTML();
            }
        }

        function scheduleSync() {
            if (syncTimer) {
                clearTimeout(syncTimer);
            }
            syncTimer = setTimeout(syncNow, 150);
        }

        function setQuillHtml(html) {
            if (!quill) {
                return;
            }
            var imageAlts = extractImageAlts(html);
            quill.setText('');
            if (html) {
                quill.clipboard.dangerouslyPasteHTML(html);
            }
            applyImageAlts(quill, imageAlts);
            syncNow();
        }

        /** 应用一段内容：旧格式先转 HTML，复杂格式自动进源码模式。 */
        function applyValue(html, autoDetect) {
            exitPreview();
            html = rawToHtml(html);
            if (needsSourceMode(html)) {
                applySourceUi(true);
                textarea.value = html || '';
                if (note && autoDetect) {
                    note.hidden = false;
                }
                return;
            }
            applySourceUi(false);
            if (note) {
                note.hidden = true;
            }
            setQuillHtml(html || '');
        }

        function setUploading(on) {
            host.classList.toggle('is-uploading', on);
            if (statusEl) {
                statusEl.hidden = !on;
            }
        }

        function insertImages(files, index) {
            var uploader = window.AdminUpload && window.AdminUpload.uploadFile;
            if (typeof uploader !== 'function') {
                toast('上传组件未加载，请刷新页面后重试', 'error');
                return;
            }
            var images = Array.prototype.slice.call(files || []).filter(function (file) {
                return /^image\//.test(file.type);
            });
            if (images.length === 0) {
                toast('请选择图片文件', 'error');
                return;
            }

            var at = typeof index === 'number' ? index : null;
            if (at === null) {
                var selection = quill.getSelection();
                at = selection ? selection.index : quill.getLength();
            }
            at = Math.max(0, Math.min(at, Math.max(0, quill.getLength() - 1)));

            setUploading(true);
            var chain = Promise.resolve();
            images.forEach(function (file) {
                chain = chain.then(function () {
                    return uploader(file, uploadType, 'image').then(function (result) {
                        if (!result || !result.success) {
                            toast((result && result.message) || '图片上传失败', 'error');
                            return;
                        }
                        var url = result.url || result.path || '';
                        if (url) {
                            quill.insertEmbed(at, 'image', url, 'user');
                            at += 1;
                            quill.setSelection(at, 0, 'user');
                        }
                    });
                });
            });
            chain.catch(function () {
                toast('图片上传失败，请重试', 'error');
            }).finally(function () {
                setUploading(false);
                syncNow();
            });
        }

        function openImagePicker() {
            var input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/*';
            input.multiple = true;
            input.addEventListener('change', function () {
                insertImages(input.files);
            });
            input.click();
        }

        try {
            quill = new window.Quill(editorEl, {
                theme: 'snow',
                placeholder: textarea.getAttribute('data-placeholder') || '开始写内容…',
                formats: ['header', 'bold', 'italic', 'underline', 'strike', 'blockquote', 'list', 'link', 'image'],
                modules: {
                    toolbar: {
                        container: [
                            [{ header: [2, 3, false] }],
                            ['bold', 'italic', 'underline', 'strike'],
                            ['blockquote'],
                            [{ list: 'ordered' }, { list: 'bullet' }],
                            ['link', 'image'],
                            ['clean']
                        ],
                        handlers: {
                            image: openImagePicker
                        }
                    }
                }
            });
        } catch (err) {
            console.error('[editor] Quill 初始化失败', err);
            host.parentNode.insertBefore(textarea, host);
            host.remove();
            textarea.hidden = false;
            return;
        }

        var toolbarEl = quill.getModule('toolbar').container;
        var toolActions = document.createElement('span');
        toolActions.className = 'rich-tool-actions';

        var altBtn = createToolButton('rich-alt-btn', '图注', '设置选中图片的说明文字');
        sourceBtn = createToolButton('rich-source-btn', '源码', '在可视化与 HTML 源码之间切换');
        previewBtn = createToolButton('rich-preview-btn', '预览', '预览正文效果');

        statusEl = document.createElement('span');
        statusEl.className = 'rich-status';
        statusEl.textContent = '图片上传中…';
        statusEl.hidden = true;

        toolActions.appendChild(altBtn);
        toolActions.appendChild(previewBtn);
        toolActions.appendChild(sourceBtn);
        toolActions.appendChild(statusEl);
        toolbarEl.appendChild(toolActions);

        altBtn.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            setImageAlt();
        });

        previewBtn.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            enterPreview();
        });

        sourceBtn.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            if (previewMode) {
                exitPreview();
            }
            if (sourceMode) {
                if (needsSourceMode(textarea.value) &&
                    !window.confirm('可视化模式可能丢失表格、内联属性等格式，确定切换吗？')) {
                    return;
                }
                applySourceUi(false);
                setQuillHtml(textarea.value || '');
            } else {
                syncNow();
                applySourceUi(true);
                if (note) {
                    note.hidden = true;
                }
            }
        });

        // 工具栏按钮中文提示
        var titles = {
            'ql-bold': '加粗',
            'ql-italic': '斜体',
            'ql-underline': '下划线',
            'ql-strike': '删除线',
            'ql-blockquote': '引用',
            'ql-link': '链接',
            'ql-image': '插入图片',
            'ql-clean': '清除格式'
        };
        toolbarEl.querySelectorAll('button').forEach(function (btn) {
            Object.keys(titles).forEach(function (cls) {
                if (btn.classList.contains(cls)) {
                    btn.title = titles[cls];
                }
            });
        });

        // 正文标签作为编辑区无障碍名称
        var group = textarea.closest('.form-group');
        var labelEl = group ? group.querySelector('label') : null;
        var labelText = labelEl ? labelEl.textContent.replace(/（[^）]*）/g, '').trim() : '正文';
        quill.root.setAttribute('aria-label', labelText || '正文');

        quill.on('text-change', function () {
            if (!sourceMode) {
                scheduleSync();
            }
        });

        // 粘贴截图：捕获阶段拦截图片文件，普通文字/HTML 仍走 Quill 默认粘贴
        quill.root.addEventListener('paste', function (event) {
            var files = imageFilesFrom(event.clipboardData);
            if (files.length > 0) {
                event.preventDefault();
                event.stopPropagation();
                insertImages(files);
            }
        }, true);

        // 拖拽图片文件：阻止浏览器直接打开与 Quill 默认处理，按落点插入
        quill.root.addEventListener('dragover', function (event) {
            var types = event.dataTransfer && event.dataTransfer.types;
            if (types && Array.prototype.indexOf.call(types, 'Files') !== -1) {
                event.preventDefault();
            }
        }, true);
        quill.root.addEventListener('drop', function (event) {
            var files = imageFilesFrom(event.dataTransfer);
            if (files.length > 0) {
                event.preventDefault();
                event.stopPropagation();
                insertImages(files, dropIndex(quill, event));
            }
        }, true);

        if (form) {
            form.addEventListener('submit', function () {
                syncNow();
            });
        }

        applyValue(textarea.value || '', true);

        registry.set(textarea, {
            textarea: textarea,
            sync: syncNow,
            loadFromField: function () {
                applyValue(textarea.value || '', true);
            },
            clear: function () {
                syncNow();
                exitPreview();
                applySourceUi(false);
                if (note) {
                    note.hidden = true;
                }
                textarea.value = '';
                setQuillHtml('');
            }
        });
    }

    /** 遍历表单内的编辑器实例。 */
    function eachInstance(form, callback) {
        if (!form) {
            return;
        }
        form.querySelectorAll('textarea[data-rich-editor]').forEach(function (textarea) {
            var instance = registry.get(textarea);
            if (instance) {
                callback(instance);
            }
        });
    }

    function initAll() {
        document.querySelectorAll('textarea[data-rich-editor]').forEach(initOne);
    }

    // 供 admin.js 在回填/重置/提交时调用
    window.AdminEditor = {
        has: function (form) {
            return !!(form && form.querySelector('textarea[data-rich-editor]'));
        },
        sync: function (form) {
            eachInstance(form, function (instance) {
                instance.sync();
            });
        },
        setFromField: function (form) {
            eachInstance(form, function (instance) {
                instance.loadFromField();
            });
        },
        clear: function (form) {
            eachInstance(form, function (instance) {
                instance.clear();
            });
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();