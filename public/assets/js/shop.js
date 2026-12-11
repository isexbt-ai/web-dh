/**
 * 商品详情页图集：点缩略图切换主图。
 * 独立文件，不依赖构建产物（resources/js/main.js 里也有同名逻辑，构建后两者行为一致）。
 */
(function () {
    'use strict';

    function init() {
        var thumbs = document.getElementById('productThumbs');
        var main = document.getElementById('productMainImage');
        if (!thumbs || !main) {
            return;
        }
        thumbs.addEventListener('click', function (event) {
            var btn = event.target.closest ? event.target.closest('.product-thumb') : null;
            if (!btn) {
                return;
            }
            var src = btn.getAttribute('data-src');
            if (!src) {
                return;
            }
            main.src = src;
            var items = thumbs.querySelectorAll('.product-thumb');
            for (var i = 0; i < items.length; i++) {
                items[i].classList.toggle('is-active', items[i] === btn);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
