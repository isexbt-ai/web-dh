/**
 * 前台交互脚本（IIFE，事件委托，无 inline 事件）。
 */
(function () {
    'use strict';

    var $ = function (selector, scope) { return (scope || document).querySelector(selector); };
    var $$ = function (selector, scope) {
        return Array.prototype.slice.call((scope || document).querySelectorAll(selector));
    };
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var THEME_KEY = 'dh-theme';
    var NOTICE_KEY = 'dh-notice-closed';
    var SEARCH_ENGINE = 'https://www.bing.com/search?q=';

    /** HTML 转义（用于拼接结果列表）。 */
    function escapeHTML(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[character];
        });
    }

    /** 转义后高亮关键词。 */
    function highlight(text, keyword) {
        var safe = escapeHTML(text);
        if (!keyword) return safe;
        var pattern = keyword.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        try {
            return safe.replace(new RegExp(pattern, 'gi'), function (match) {
                return '<mark>' + match + '</mark>';
            });
        } catch (error) {
            return safe;
        }
    }

    /** 图片地址规范化：相对路径补前导斜杠。 */
    function normalizeImage(path) {
        var value = String(path || '');
        if (value === '') return '';
        return /^(https?:|data:|blob:|\/)/i.test(value) ? value : '/' + value.replace(/^\/+/, '');
    }

    /** 卡片链接安全过滤。 */
    function safeLink(link) {
        var value = String(link || '');
        if (/^\s*javascript:/i.test(value)) return '';
        return value;
    }

    /** 可聚焦元素（过滤 disabled / 隐藏）。 */
    function focusables(container) {
        return $$('a[href], button:not([disabled]), input:not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])', container)
            .filter(function (el) { return !el.disabled && el.getClientRects().length > 0; });
    }

    /** 关闭浮层后恢复焦点；没有可恢复元素时清除隐藏按钮上的焦点。 */
    function restoreFocus(el) {
        if (el && el !== document.body && typeof el.focus === 'function' && document.contains(el)) {
            el.focus();
        } else if (document.activeElement && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
    }

    /** 对话框内 Tab 焦点循环。 */
    function trapFocus(container, event) {
        if (event.key !== 'Tab') return;
        var items = focusables(container);
        if (items.length === 0) return;
        var first = items[0];
        var last = items[items.length - 1];
        if (event.shiftKey && (document.activeElement === first || !container.contains(document.activeElement))) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || !container.contains(document.activeElement))) {
            event.preventDefault();
            first.focus();
        }
    }

    // ==================== Toast ====================

    var toastTimer = null;

    function showToast(message, duration) {
        var toast = $('#toast');
        var text = $('#toastText');
        if (!toast || !text) return;
        text.textContent = message;
        toast.classList.add('is-showing');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toast.classList.remove('is-showing');
        }, duration || 2400);
    }

    // ==================== 主题 ====================

    function initTheme() {
        var toggle = $('#themeToggle');
        var meta = $('#metaThemeColor');
        if (!toggle) return;

        function syncMeta() {
            if (!meta) return;
            meta.setAttribute('content', document.documentElement.dataset.theme === 'dark' ? '#0c0e0c' : '#f1eee8');
        }

        toggle.addEventListener('click', function () {
            var dark = document.documentElement.dataset.theme === 'dark';
            document.documentElement.dataset.theme = dark ? 'light' : 'dark';
            try {
                localStorage.setItem(THEME_KEY, dark ? 'light' : 'dark');
            } catch (error) { /* 存储不可用时仅当前页生效 */ }
            syncMeta();
        });

        syncMeta();
    }

    // ==================== 时间与滚动状态 ====================

    function initClock() {
        var clock = $('#clock');
        if (!clock) return;

        function pad(value) { return String(value).padStart(2, '0'); }

        function tick() {
            var now = new Date();
            var text = pad(now.getHours()) + ':' + pad(now.getMinutes());
            clock.textContent = text;
        }

        tick();
        setInterval(tick, 15000);
    }

    function initTopbarState() {
        var topbar = $('#topbar');
        if (!topbar) return;
        var ticking = false;
        function update() {
            topbar.classList.toggle('is-scrolled', window.scrollY > 8);
            ticking = false;
        }
        window.addEventListener('scroll', function () {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(update);
        });
        update();
    }

    function initReveal() {
        // 主脚本已正常运行，取消布局里的兜底显示定时器
        if (window.__revealFallback) {
            clearTimeout(window.__revealFallback);
            document.documentElement.classList.remove('reveal-fallback');
        }
        var items = $$('.reveal, .reveal-item');
        if (items.length === 0) return;

        if (reduceMotion || !('IntersectionObserver' in window)) {
            items.forEach(function (item) { item.classList.add('is-visible'); });
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.06 });

        items.forEach(function (item, index) {
            if (item.classList.contains('reveal-item') && !item.style.getPropertyValue('--item-index')) {
                item.style.setProperty('--item-index', String(index % 9));
            }
            observer.observe(item);
        });
    }

    // ==================== 返回顶部 ====================

    function initBackToTop() {
        var button = $('#backToTop');
        if (!button) return;
        button.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        });
        var ticking = false;
        function update() {
            button.classList.toggle('is-visible', window.scrollY > 420);
            ticking = false;
        }
        window.addEventListener('scroll', function () {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(update);
        });
        update();
    }

    // ==================== 首页分类筛选 ====================

    function initHomeCats() {
        var nav = $('#homeCats');
        var grid = $('#linkGrid');
        if (!nav || !grid) return;

        var buttons = $$('button[data-cat]', nav);
        var cards = $$('.link-card', grid);
        var countEl = $('#linkCount');
        var emptyEl = $('#filterEmpty');

        function select(catId) {
            var visible = 0;
            buttons.forEach(function (button) {
                var active = button.getAttribute('data-cat') === catId;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            cards.forEach(function (card) {
                var match = catId === 'all' || card.getAttribute('data-cat') === catId;
                card.hidden = !match;
                if (match) {
                    visible += 1;
                    card.classList.add('is-visible');
                }
            });
            if (countEl) countEl.textContent = String(visible).padStart(2, '0');
            if (emptyEl) emptyEl.hidden = visible !== 0;
        }

        nav.addEventListener('click', function (event) {
            var button = event.target.closest ? event.target.closest('button[data-cat]') : null;
            if (button) select(button.getAttribute('data-cat'));
        });

        if (emptyEl) emptyEl.hidden = true;
    }

    // ==================== 推荐位轮播 ====================

    function initSpotlight() {
        var rail = $('#spotlightRail');
        if (!rail) return;

        var slides = $$('.spotlight-frame', rail);
        var dots = $$('.spotlight-dot', rail);
        var index = 0;
        var timer = null;

        if (slides.length <= 1) return;

        function show(next) {
            index = (next + slides.length) % slides.length;
            slides.forEach(function (slide, i) { slide.classList.toggle('is-active', i === index); });
            dots.forEach(function (dot, i) { dot.classList.toggle('is-active', i === index); });
        }

        function start() {
            stop();
            if (reduceMotion) return;
            timer = setInterval(function () { show(index + 1); }, 6000);
        }

        function stop() {
            if (timer) clearInterval(timer);
            timer = null;
        }

        dots.forEach(function (dot) {
            dot.addEventListener('click', function () {
                show(parseInt(dot.getAttribute('data-index'), 10) || 0);
                start();
            });
        });

        rail.addEventListener('mouseenter', stop);
        rail.addEventListener('mouseleave', start);
        start();
    }

    // ==================== 商品图集 ====================

    function initProductGallery() {
        var thumbs = $('#productThumbs');
        var main = $('#productMainImage');
        if (!thumbs || !main) return;

        thumbs.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('.product-thumb') : null;
            if (!btn) return;
            var src = btn.getAttribute('data-src');
            if (!src) return;
            main.src = src;
            $$('.product-thumb', thumbs).forEach(function (el) {
                el.classList.toggle('is-active', el === btn);
            });
        });
    }

    // ==================== 商城筛选（只换列表，不整页刷新） ====================

    function initShopFilters() {
        var results = document.getElementById('shopResults');
        if (!results || !window.fetch || !window.DOMParser) return;

        var loading = false;

        function markVisible(root) {
            $$('.reveal, .reveal-item', root).forEach(function (el, i) {
                window.setTimeout(function () {
                    el.classList.add('is-visible');
                }, reduceMotion ? 0 : Math.min(i * 40, 320));
            });
        }

        function swap(html, push, url) {
            var doc = new DOMParser().parseFromString(html, 'text/html');
            var fresh = doc.getElementById('shopResults');
            if (!fresh) { window.location.href = url; return; }
            results.innerHTML = fresh.innerHTML;
            if (push) history.pushState({ shop: url }, '', url);
            markVisible(results);
            var top = results.getBoundingClientRect().top;
            if (top < 0) {
                window.scrollTo({ top: window.scrollY + top - 18, behavior: reduceMotion ? 'auto' : 'smooth' });
            }
        }

        function load(url, push) {
            if (loading) return;
            loading = true;
            results.classList.add('is-loading');
            results.setAttribute('aria-busy', 'true');
            fetch(url, { credentials: 'same-origin' })
                .then(function (res) {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.text();
                })
                .then(function (html) { swap(html, push, url); })
                .catch(function () { window.location.href = url; })
                .then(function () {
                    loading = false;
                    results.classList.remove('is-loading');
                    results.removeAttribute('aria-busy');
                });
        }

        document.addEventListener('click', function (event) {
            var link = event.target.closest ? event.target.closest('.shop-cat, .shop-sort') : null;
            if (!link || !results.contains(link)) return;
            var url = link.getAttribute('href');
            if (!url) return;
            event.preventDefault();
            if (url === location.pathname + location.search) return;
            load(url, true);
        });

        window.addEventListener('popstate', function () {
            load(location.pathname + location.search, false);
        });
    }

    // ==================== 卡片点击计数 ====================

    function postClick(cardId) {
        if (!cardId) return;
        fetch('/api/click', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ card_id: cardId })
        }).catch(function () { /* 计数失败不影响跳转 */ });
    }

    function initCardDelegate() {
        document.addEventListener('click', function (event) {
            var card = event.target.closest ? event.target.closest('.link-card') : null;
            if (!card) return;
            postClick(card.getAttribute('data-card-id'));
        });
    }

    // ==================== 卡片动态效果 ====================

    /** 鼠标悬浮时卡片轻微倾斜，图片视差与光斑跟随指针。 */
    function initCardMotion() {
        if (reduceMotion) return;
        if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

        var MAX_TILT = 2.4;
        var MAX_SHIFT = 7;
        var frame = 0;
        var pending = null;

        function apply(card, clientX, clientY) {
            var rect = card.getBoundingClientRect();
            if (rect.width === 0 || rect.height === 0) return;
            var x = Math.min(1, Math.max(0, (clientX - rect.left) / rect.width));
            var y = Math.min(1, Math.max(0, (clientY - rect.top) / rect.height));
            card.style.setProperty('--mx', (x * 100).toFixed(2) + '%');
            card.style.setProperty('--my', (y * 100).toFixed(2) + '%');
            card.style.setProperty('--rx', ((.5 - y) * MAX_TILT * 2).toFixed(2) + 'deg');
            card.style.setProperty('--ry', ((x - .5) * MAX_TILT * 2).toFixed(2) + 'deg');
            card.style.setProperty('--px', ((x - .5) * MAX_SHIFT * -2).toFixed(2) + 'px');
            card.style.setProperty('--py', ((y - .5) * MAX_SHIFT * -2).toFixed(2) + 'px');
        }

        function reset(card) {
            card.style.setProperty('--mx', '50%');
            card.style.setProperty('--my', '50%');
            card.style.setProperty('--rx', '0deg');
            card.style.setProperty('--ry', '0deg');
            card.style.setProperty('--px', '0px');
            card.style.setProperty('--py', '0px');
        }

        document.addEventListener('pointermove', function (event) {
            var card = event.target.closest ? event.target.closest('.link-card') : null;
            if (!card) return;
            pending = { card: card, x: event.clientX, y: event.clientY };
            if (frame) return;
            frame = requestAnimationFrame(function () {
                frame = 0;
                if (pending) apply(pending.card, pending.x, pending.y);
            });
        }, { passive: true });

        document.addEventListener('pointerout', function (event) {
            var card = event.target.closest ? event.target.closest('.link-card') : null;
            if (!card || (event.relatedTarget && card.contains(event.relatedTarget))) return;
            reset(card);
        }, { passive: true });
    }

    // ==================== 全站搜索 ====================

    function initSearch() {
        var input = $('#searchInput');
        var panel = $('#searchPanel');
        var results = $('#searchResults');
        var clearBtn = $('#searchClear');
        var webBtn = $('#webSearch');
        var form = $('#searchForm');
        var kbd = $('#searchKbd');
        if (!input || !panel || !results) return;

        var current = [];
        var activeIdx = -1;
        var seq = 0;
        var timer = null;
        var keyword = '';

        if (kbd && /Mac|iPhone|iPad|iPod/.test(navigator.platform || '')) {
            kbd.textContent = '⌘ K';
        }

        // 手机上隐藏键盘快捷键提示，占位文案也不提 Enter，避免截断
        if (window.matchMedia('(max-width: 700px)').matches) {
            input.placeholder = '搜索收藏与文章…';
        }

        function setPanel(open) {
            panel.hidden = !open;
            input.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        function hintPanel() {
            current = [];
            activeIdx = -1;
            results.innerHTML = '<div class="search-empty">'
                + '<span class="search-empty-icon"><svg class="icon" aria-hidden="true"><use href="#i-search"></use></svg></span>'
                + '<div><strong>搜索全站收藏</strong><span>输入关键词查找入口与文章，直接回车在 Bing 搜索</span></div>'
                + '</div>';
        }

        function open() {
            setPanel(true);
            if (input.value.trim() === '') hintPanel();
            input.focus();
        }

        function close() {
            setPanel(false);
            activeIdx = -1;
        }

        function render(data, kw) {
            var cards = data.cards || [];
            var articles = data.articles || [];
            current = [];
            var html = '';

            if (cards.length) {
                html += '<p class="search-group-label">入口 · ' + cards.length + '</p>';
                html += cards.map(function (card) {
                    current.push({
                        type: 'card',
                        id: card.id,
                        link: safeLink(card.link),
                        cardType: card.card_type
                    });
                    var image = normalizeImage(card.thumb || card.image);
                    var icon = image
                        ? '<span class="result-icon is-cover"><img src="' + escapeHTML(image) + '" alt="" loading="lazy" width="38" height="38"></span>'
                        : '<span class="result-icon"><span class="result-icon-fallback">' + escapeHTML(String(card.title || '?').slice(0, 1)) + '</span></span>';
                    return '<a href="#" class="search-result" data-idx="' + (current.length - 1) + '" role="option">'
                        + icon
                        + '<span class="result-copy">'
                        + '<span class="result-title">' + highlight(card.title, kw) + '</span>'
                        + '<span class="result-sub">' + highlight(card.category || '未分类', kw) + '</span>'
                        + '</span>'
                        + '<span class="result-kind">入口</span>'
                        + '</a>';
                }).join('');
            }

            if (articles.length) {
                html += '<p class="search-group-label">文章 · ' + articles.length + '</p>';
                html += articles.map(function (article) {
                    current.push({ type: 'article', url: article.url });
                    var image = normalizeImage(article.thumb || article.image);
                    var date = String(article.created_at || '').slice(0, 10);
                    var icon = image
                        ? '<span class="result-icon is-cover"><img src="' + escapeHTML(image) + '" alt="" loading="lazy" width="38" height="38"></span>'
                        : '<span class="result-icon"><span class="result-icon-fallback">文</span></span>';
                    return '<a href="' + escapeHTML(article.url) + '" class="search-result" data-idx="' + (current.length - 1) + '" role="option">'
                        + icon
                        + '<span class="result-copy">'
                        + '<span class="result-title">' + highlight(article.title, kw) + '</span>'
                        + '<span class="result-sub">' + escapeHTML(date) + (article.summary ? ' · ' + highlight(article.summary, kw) : '') + '</span>'
                        + '</span>'
                        + '<span class="result-kind">文章</span>'
                        + '</a>';
                }).join('');
            }

            if (!current.length) {
                results.innerHTML = '<div class="search-empty">'
                    + '<span class="search-empty-icon"><svg class="icon" aria-hidden="true"><use href="#i-search"></use></svg></span>'
                    + '<div><strong>没有匹配「' + escapeHTML(kw) + '」的内容</strong><span>换个关键词，或回车在 Bing 搜索</span></div>'
                    + '</div>';
                return;
            }

            results.innerHTML = html;
            activeIdx = -1;
        }

        function doSearch(value) {
            var kw = value.trim();
            keyword = kw;
            clearTimeout(timer);
            activeIdx = -1;
            if (kw === '') {
                hintPanel();
                return;
            }
            var mySeq = ++seq;
            results.innerHTML = '<p class="search-group-label">搜索中…</p>';
            fetch('/api/search?q=' + encodeURIComponent(kw), { headers: { Accept: 'application/json' } })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    if (mySeq !== seq) return;
                    if (!data || !data.ok) throw new Error('search failed');
                    render(data, kw);
                })
                .catch(function () {
                    if (mySeq !== seq) return;
                    current = [];
                    results.innerHTML = '<div class="search-empty"><div><strong>搜索失败</strong><span>请稍后再试</span></div></div>';
                });
        }

        function setActive(next) {
            var items = $$('.search-result', results);
            if (items.length === 0) return;
            activeIdx = (next + items.length) % items.length;
            items.forEach(function (item, i) {
                var active = i === activeIdx;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            var activeEl = items[activeIdx];
            if (activeEl && activeEl.scrollIntoView) activeEl.scrollIntoView({ block: 'nearest' });
        }

        function openResult(item) {
            if (!item) {
                if (keyword !== '') window.open(SEARCH_ENGINE + encodeURIComponent(keyword), '_blank', 'noopener');
                return;
            }
            if (item.type === 'article') {
                window.location.href = item.url;
                return;
            }
            postClick(item.id);
            if (item.cardType === 'detail') {
                window.location.href = '/card/' + item.id + '.html';
                return;
            }
            var link = item.link;
            if (link) {
                try { link = decodeURIComponent(link); } catch (error) { /* 保留原值 */ }
                window.open(link, '_blank', 'noopener');
            }
            close();
        }

        input.addEventListener('input', function () {
            var value = input.value;
            if (clearBtn) clearBtn.hidden = value === '';
            setPanel(true);
            clearTimeout(timer);
            timer = setTimeout(function () { doSearch(value); }, 250);
        });

        input.addEventListener('focus', function () {
            setPanel(true);
            if (input.value.trim() === '') hintPanel();
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                input.value = '';
                clearBtn.hidden = true;
                keyword = '';
                seq += 1;
                hintPanel();
                input.focus();
            });
        }

        if (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (activeIdx >= 0) openResult(current[activeIdx]);
                else if (current.length > 0) openResult(current[0]);
                else openResult(null);
            });
        }

        if (webBtn) {
            webBtn.addEventListener('click', function () {
                var value = input.value.trim();
                if (value !== '') window.open(SEARCH_ENGINE + encodeURIComponent(value), '_blank', 'noopener');
            });
        }

        results.addEventListener('click', function (event) {
            var item = event.target.closest ? event.target.closest('.search-result') : null;
            if (!item) return;
            event.preventDefault();
            openResult(current[parseInt(item.getAttribute('data-idx'), 10)]);
        });

        results.addEventListener('mousemove', function (event) {
            var item = event.target.closest ? event.target.closest('.search-result') : null;
            if (!item) return;
            var idx = parseInt(item.getAttribute('data-idx'), 10);
            if (!isNaN(idx) && idx !== activeIdx) setActive(idx);
        });

        document.addEventListener('keydown', function (event) {
            var openPanel = !panel.hidden;

            if (!openPanel) {
                if (event.key === '/' && !/^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName)) {
                    event.preventDefault();
                    open();
                } else if (event.key.toLowerCase() === 'k' && (event.metaKey || event.ctrlKey)) {
                    event.preventDefault();
                    open();
                }
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                close();
                input.blur();
            } else if (event.key === 'ArrowDown') {
                event.preventDefault();
                setActive(activeIdx + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                setActive(activeIdx - 1);
            }
        });

        document.addEventListener('click', function (event) {
            var shell = $('#searchShell');
            if (!shell || shell.contains(event.target)) return;
            close();
        });

        hintPanel();
        setPanel(false);
    }

    // ==================== 留言板 ====================

    function initGuestbook() {
        var form = $('#guestbookForm');
        if (!form) return;

        var content = $('#guestMessage');
        var nickname = $('#guestName');
        var counter = $('#messageCounter');
        var errorEl = $('#guestError');
        var button = $('#guestSubmit');

        function syncCounter() {
            if (!content || !counter) return;
            counter.textContent = content.value.length + ' / 500';
        }

        if (content) {
            content.addEventListener('input', function () {
                syncCounter();
                if (errorEl) errorEl.hidden = true;
                content.classList.remove('is-invalid');
            });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var text = content ? content.value.trim() : '';
            if (text === '') {
                if (errorEl) errorEl.hidden = false;
                if (content) {
                    content.classList.add('is-invalid');
                    content.focus();
                }
                return;
            }

            if (button) button.disabled = true;
            fetch('/api/messages', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    nickname: nickname ? nickname.value.trim() : '',
                    content: text
                })
            })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    if (data && data.ok) {
                        showToast('留言已提交，审核通过后展示');
                        form.reset();
                        syncCounter();
                        if (content) content.classList.remove('is-invalid');
                        setTimeout(function () { window.location.reload(); }, 1000);
                    } else {
                        showToast((data && data.message) || '提交失败，请稍后再试');
                    }
                })
                .catch(function () { showToast('网络错误，请稍后再试'); })
                .finally(function () { if (button) button.disabled = false; });
        });

        syncCounter();
    }

    // ==================== 公告弹窗 ====================

    function initNoticeModal() {
        var modal = $('#noticeModal');
        if (!modal) return;

        var today = new Date().toDateString();
        try {
            if (localStorage.getItem(NOTICE_KEY) === today) return;
        } catch (error) { /* 忽略存储异常 */ }

        var previousFocus = null;

        function show() {
            previousFocus = document.activeElement;
            modal.classList.add('show');
            var confirm = $('#noticeConfirm');
            if (confirm) setTimeout(function () { confirm.focus(); }, 80);
        }

        setTimeout(show, 900);

        function close() {
            modal.classList.remove('show');
            var dont = $('#noticeDontShow');
            if (dont && dont.checked) {
                try { localStorage.setItem(NOTICE_KEY, today); } catch (error) { /* 忽略 */ }
            }
            restoreFocus(previousFocus);
        }

        var closeBtn = $('#noticeClose');
        var confirmBtn = $('#noticeConfirm');
        var overlay = $('.notice-modal-overlay', modal);
        if (closeBtn) closeBtn.addEventListener('click', close);
        if (confirmBtn) confirmBtn.addEventListener('click', close);
        if (overlay) overlay.addEventListener('click', close);
        document.addEventListener('keydown', function (event) {
            if (!modal.classList.contains('show')) return;
            if (event.key === 'Escape') {
                event.preventDefault();
                close();
            } else {
                trapFocus(modal, event);
            }
        });
    }

    // ==================== 效果展示灯箱（缩放/拖拽/全屏/键盘/手势） ====================

    function initShowcaseLightbox() {
        var grid = $('#showcaseGrid');
        var lbx = $('#showcaseLightbox');
        if (!grid || !lbx) return;

        var viewport = $('#lbxViewport');
        var mediaBox = $('#lbxMedia');
        var titleEl = $('#lbxTitle');
        var counterEl = $('#lbxCounter');
        var zoomLabel = $('#lbxZoomLabel');
        var btnClose = $('#lbxClose');
        var btnPrev = $('#lbxPrev');
        var btnNext = $('#lbxNext');
        var btnIn = $('#lbxZoomIn');
        var btnOut = $('#lbxZoomOut');
        var btnActual = $('#lbxActual');
        var btnFit = $('#lbxFit');
        var btnFs = $('#lbxFullscreen');
        if (!viewport || !mediaBox) return;

        var items = $$('.showcase-item', grid).map(function (el) {
            return {
                el: el,
                type: el.getAttribute('data-media-type') || 'image',
                src: el.getAttribute('data-src') || '',
                poster: el.getAttribute('data-poster') || '',
                title: el.getAttribute('data-title') || ''
            };
        }).filter(function (item) { return item.src !== ''; });
        if (items.length === 0) return;

        var idx = 0;
        var previousFocus = null;
        var scale = 1;
        var tx = 0, ty = 0;
        var MIN_SCALE = 0.5, MAX_SCALE = 5;

        function clamp(value, min, max) { return Math.max(min, Math.min(max, value)); }

        function applyTransform() {
            mediaBox.style.transform = 'translate(' + tx + 'px,' + ty + 'px) scale(' + scale + ')';
            if (zoomLabel) zoomLabel.textContent = Math.round(scale * 100) + '%';
        }

        function resetView() {
            scale = 1; tx = 0; ty = 0;
            applyTransform();
        }

        function setScale(next, originX, originY) {
            var old = scale;
            var target = clamp(next, MIN_SCALE, MAX_SCALE);
            if (target === old) return;
            var cx = originX || 0, cy = originY || 0;
            tx = cx - (cx - tx) * (target / old);
            ty = cy - (cy - ty) * (target / old);
            scale = target;
            applyTransform();
        }

        function fitScale() {
            var image = mediaBox.querySelector('img');
            if (!image) return 1;
            var vpW = viewport.clientWidth, vpH = viewport.clientHeight;
            var natW = image.naturalWidth || image.width;
            var natH = image.naturalHeight || image.height;
            if (!natW || !natH || !vpW || !vpH) return 1;
            return clamp(Math.min(vpW / natW, vpH / natH), MIN_SCALE, 1);
        }

        function render() {
            var item = items[idx];
            if (!item) return;
            mediaBox.innerHTML = '';

            if (item.type === 'video') {
                var video = document.createElement('video');
                video.src = item.src;
                if (item.poster) video.poster = item.poster;
                video.controls = true;
                video.autoplay = true;
                video.playsInline = true;
                video.preload = 'metadata';
                mediaBox.appendChild(video);
                lbx.classList.add('is-video');
            } else {
                var image = document.createElement('img');
                image.src = item.src;
                image.alt = item.title;
                image.draggable = false;
                mediaBox.appendChild(image);
                lbx.classList.remove('is-video');
            }

            if (titleEl) titleEl.textContent = item.title;
            if (counterEl) counterEl.textContent = (idx + 1) + ' / ' + items.length;
            if (btnPrev) btnPrev.disabled = idx === 0;
            if (btnNext) btnNext.disabled = idx === items.length - 1;

            resetView();
            if (item.type !== 'video') {
                var img = mediaBox.querySelector('img');
                if (img && !img.complete) {
                    img.addEventListener('load', function () {
                        if (!lbx.hidden && idx === items.indexOf(item)) {
                            scale = fitScale();
                            tx = 0; ty = 0;
                            applyTransform();
                        }
                    });
                }
            }
        }

        function open(i) {
            idx = clamp(i, 0, items.length - 1);
            previousFocus = document.activeElement;
            lbx.hidden = false;
            document.body.style.overflow = 'hidden';
            render();
            if (btnClose) setTimeout(function () { btnClose.focus(); }, 40);
        }

        function close() {
            var video = mediaBox.querySelector('video');
            if (video) { video.pause(); video.removeAttribute('src'); video.load(); }
            lbx.hidden = true;
            document.body.style.overflow = '';
            mediaBox.innerHTML = '';
            resetView();
            restoreFocus(previousFocus);
        }

        function step(delta) {
            var next = clamp(idx + delta, 0, items.length - 1);
            if (next === idx) return;
            var video = mediaBox.querySelector('video');
            if (video) { video.pause(); video.removeAttribute('src'); video.load(); }
            idx = next;
            render();
        }

        grid.addEventListener('click', function (event) {
            var item = event.target.closest ? event.target.closest('.showcase-item') : null;
            if (!item) return;
            var i = items.findIndex(function (entry) { return entry.el === item; });
            if (i >= 0) open(i);
        });

        grid.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' && event.key !== ' ') return;
            var item = event.target.closest ? event.target.closest('.showcase-item') : null;
            if (!item) return;
            event.preventDefault();
            var i = items.findIndex(function (entry) { return entry.el === item; });
            if (i >= 0) open(i);
        });

        if (btnClose) btnClose.addEventListener('click', close);
        if (btnPrev) btnPrev.addEventListener('click', function () { step(-1); });
        if (btnNext) btnNext.addEventListener('click', function () { step(1); });
        if (btnIn) btnIn.addEventListener('click', function () { setScale(scale * 1.25); });
        if (btnOut) btnOut.addEventListener('click', function () { setScale(scale / 1.25); });
        if (btnActual) btnActual.addEventListener('click', function () { scale = 1; tx = 0; ty = 0; applyTransform(); });
        if (btnFit) btnFit.addEventListener('click', function () { scale = fitScale(); tx = 0; ty = 0; applyTransform(); });

        if (btnFs) {
            btnFs.addEventListener('click', function () {
                if (document.fullscreenElement) document.exitFullscreen();
                else if (lbx.requestFullscreen) lbx.requestFullscreen();
            });
        }

        lbx.addEventListener('click', function (event) {
            if (event.target === lbx) close();
        });

        viewport.addEventListener('wheel', function (event) {
            if (lbx.classList.contains('is-video')) return;
            event.preventDefault();
            var rect = viewport.getBoundingClientRect();
            var ox = event.clientX - rect.left - rect.width / 2;
            var oy = event.clientY - rect.top - rect.height / 2;
            setScale(scale * (event.deltaY < 0 ? 1.15 : 1 / 1.15), ox, oy);
        }, { passive: false });

        var dragging = false, startX = 0, startY = 0, originTx = 0, originTy = 0;
        viewport.addEventListener('mousedown', function (event) {
            if (lbx.classList.contains('is-video') || scale <= 1) return;
            dragging = true;
            startX = event.clientX; startY = event.clientY;
            originTx = tx; originTy = ty;
            viewport.classList.add('dragging');
        });
        window.addEventListener('mousemove', function (event) {
            if (!dragging) return;
            tx = originTx + (event.clientX - startX);
            ty = originTy + (event.clientY - startY);
            applyTransform();
        });
        window.addEventListener('mouseup', function () {
            dragging = false;
            viewport.classList.remove('dragging');
        });

        viewport.addEventListener('dblclick', function (event) {
            if (lbx.classList.contains('is-video')) return;
            event.preventDefault();
            if (scale > 1.01) { scale = 1; tx = 0; ty = 0; }
            else { scale = fitScale(); tx = 0; ty = 0; }
            applyTransform();
        });

        var pinchStartScale = 1, pinchStartDist = 0;
        viewport.addEventListener('touchstart', function (event) {
            if (lbx.classList.contains('is-video')) return;
            if (event.touches.length === 1) {
                dragging = true;
                startX = event.touches[0].clientX; startY = event.touches[0].clientY;
                originTx = tx; originTy = ty;
            } else if (event.touches.length === 2) {
                dragging = false;
                pinchStartDist = Math.hypot(
                    event.touches[0].clientX - event.touches[1].clientX,
                    event.touches[0].clientY - event.touches[1].clientY
                );
                pinchStartScale = scale;
            }
        }, { passive: true });

        viewport.addEventListener('touchmove', function (event) {
            if (lbx.classList.contains('is-video')) return;
            if (event.touches.length === 1 && dragging) {
                tx = originTx + (event.touches[0].clientX - startX);
                ty = originTy + (event.touches[0].clientY - startY);
                applyTransform();
            } else if (event.touches.length === 2 && pinchStartDist > 0) {
                event.preventDefault();
                var dist = Math.hypot(
                    event.touches[0].clientX - event.touches[1].clientX,
                    event.touches[0].clientY - event.touches[1].clientY
                );
                setScale(pinchStartScale * (dist / pinchStartDist));
            }
        }, { passive: false });

        viewport.addEventListener('touchend', function (event) {
            dragging = false;
            if (event.touches.length < 2) pinchStartDist = 0;
        }, { passive: true });

        document.addEventListener('keydown', function (event) {
            if (lbx.hidden) return;
            switch (event.key) {
                case 'Escape': event.preventDefault(); close(); break;
                case 'ArrowLeft': event.preventDefault(); step(-1); break;
                case 'ArrowRight': event.preventDefault(); step(1); break;
                case '+': case '=': event.preventDefault(); setScale(scale * 1.25); break;
                case '-': case '_': event.preventDefault(); setScale(scale / 1.25); break;
                case '0': event.preventDefault(); scale = 1; tx = 0; ty = 0; applyTransform(); break;
                case 'Tab': trapFocus(lbx, event); break;
                default: break;
            }
        });
    }

    // ==================== 初始化 ====================

    document.addEventListener('DOMContentLoaded', function () {
        initTheme();
        initClock();
        initTopbarState();
        initReveal();
        initBackToTop();
        initHomeCats();
        initSpotlight();
        initProductGallery();
        initShopFilters();
        initCardDelegate();
        initCardMotion();
        initSearch();
        initGuestbook();
        initNoticeModal();
        initShowcaseLightbox();
    });
})();
