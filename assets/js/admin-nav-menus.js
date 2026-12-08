(function ($) {
    'use strict';

    function syncDepthVisibility($box, depth) {
        var $d0 = $box.find('.es-menu-depth-0');
        var $d1 = $box.find('.es-menu-depth-1');
        var $shared = $box.find('.es-menu-shared-fields');
        var touched = $box.attr('data-es-touched') === '1';

        $d0.toggle(depth === 0).find(':input').prop('disabled', !touched || depth !== 0);
        $d1.toggle(depth === 1).find(':input').prop('disabled', !touched || depth !== 1);
        $shared.find(':input').prop('disabled', !touched);
    }

    function detectItemDepth($li) {
        var cls = $li.attr('class') || '';
        var match = cls.match(/menu-item-depth-(\d+)/);
        return match ? parseInt(match[1], 10) : 0;
    }

    function setBoxInputsDisabled($box, disabled) {
        $box.find('.es-menu-meta-body :input').prop('disabled', disabled);
    }

    function markBoxTouched($box) {
        if ($box.attr('data-es-touched') === '1') {
            return;
        }
        $box.attr('data-es-touched', '1');
        refreshBox($box.closest('.menu-item'), true);
    }

    function refreshBox($li, force) {
        var $box = $li.find('.es-menu-meta-box');
        if (!$box.length) {
            return;
        }

        var depth = detectItemDepth($li);
        var depthStr = String(depth);
        if (force || $box.attr('data-es-depth') !== depthStr) {
            $box.attr('data-es-depth', depthStr);
            syncDepthVisibility($box, depth);
        }

        if ($box.attr('data-es-touched') !== '1') {
            setBoxInputsDisabled($box, true);
        }
    }

    function refreshAllBoxes(force) {
        $('#menu-to-edit .menu-item').each(function () {
            refreshBox($(this), force);
        });
    }

    $(document).ready(function () {
        refreshAllBoxes(true);

        $(document).on('click', '.es-menu-meta-toggle', function (e) {
            e.preventDefault();
            var $box = $(this).closest('.es-menu-meta-box');
            markBoxTouched($box);
            var isOpen = $box.hasClass('is-open');
            $box.toggleClass('is-open', !isOpen);
            $(this).attr('aria-expanded', String(!isOpen));
            $box.find('.es-menu-meta-body').stop(true, true).slideToggle(180);
        });

        $(document).on('change input', '.es-menu-meta-box :input', function () {
            markBoxTouched($(this).closest('.es-menu-meta-box'));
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
                var rafId = null;
                var observer = new MutationObserver(function () {
                    if (rafId !== null) {
                        return;
                    }
                    var schedule = window.requestAnimationFrame || function (cb) {
                        return window.setTimeout(cb, 16);
                    };
                    rafId = schedule(function () {
                        rafId = null;
                        refreshAllBoxes(false);
                    });
                });
                observer.observe(menuList, { attributes: true, subtree: true, attributeFilter: ['class'], childList: true });
            }
        }
    });
})(jQuery);
