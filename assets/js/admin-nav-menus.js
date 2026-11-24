(function ($) {
    'use strict';

    function syncDepthVisibility($box, depth) {
        var $d0 = $box.find('.es-menu-depth-0');
        var $d1 = $box.find('.es-menu-depth-1');

        if (depth === 0) {
            $d0.show();
            $d1.hide();
        } else if (depth === 1) {
            $d0.hide();
            $d1.show();
        } else {
            $d0.hide();
            $d1.hide();
        }
    }

    function detectItemDepth($li) {
        var cls = $li.attr('class') || '';
        var match = cls.match(/menu-item-depth-(\d+)/);
        return match ? parseInt(match[1], 10) : 0;
    }

    function refreshAllBoxes() {
        $('#menu-to-edit .menu-item').each(function () {
            var $li = $(this);
            var depth = detectItemDepth($li);
            var $box = $li.find('.es-menu-meta-box');
            if ($box.length) {
                $box.attr('data-es-depth', depth);
                syncDepthVisibility($box, depth);
            }
        });
    }

    $(document).ready(function () {
        refreshAllBoxes();

        $(document).on('click', '.es-menu-meta-toggle', function (e) {
            e.preventDefault();
            var $box = $(this).closest('.es-menu-meta-box');
            var isOpen = $box.hasClass('is-open');
            $box.toggleClass('is-open', !isOpen);
            $(this).attr('aria-expanded', String(!isOpen));
            $box.find('.es-menu-meta-body').stop(true, true).slideToggle(180);
        });

        $(document).on('change', '.es-menu-layout-select', function () {
            var val = $(this).val();
            var $promo = $(this).closest('.es-menu-meta-box').find('.es-menu-promo-fields');
            if (val === 'featured_cards') {
                $promo.slideDown(150);
            } else {
                $promo.slideUp(150);
            }
        });

        if (typeof MutationObserver !== 'undefined') {
            var menuList = document.getElementById('menu-to-edit');
            if (menuList) {
                var observer = new MutationObserver(function () {
                    refreshAllBoxes();
                });
                observer.observe(menuList, { attributes: true, subtree: true, attributeFilter: ['class'], childList: true });
            }
        }
    });
})(jQuery);
