/**
 * Visual Site Studio (es-options-v2) Interactive Engine.
 * Handles 14-page switching, bidirectional Layers/Canvas/Inspector sync,
 * live design token & content preview, Ctrl+K command palette, and all AJAX actions.
 */
(function($) {
    'use strict';

    $(document).ready(function() {
        var $wrap = $('#es-visual-studio-wrap');
        var $form = $('#es-visual-studio-form');
        if (!$wrap.length || !$form.length) {
            return;
        }

        var studioData = window.esVisualStudioData || { pages: {}, presets: {} };
        var dirtyKeys = {};
        var isDirty = false;
        var toastTimer = null;

        function showToast(msg, isError) {
            var $toast = $('#es-vs-toast');
            $toast.text(msg).css('border-color', isError ? '#ef4444' : 'rgba(16,185,129,0.45)').addClass('is-show');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function() {
                $toast.removeClass('is-show');
            }, 2600);
        }

        function updateDirtyUi() {
            var count = Object.keys(dirtyKeys).length;
            var $pill = $('#es-vs-dirty-status');
            if (count > 0) {
                isDirty = true;
                $pill.addClass('is-dirty').text(count + ' تغییر ذخیره‌نشده');
            } else {
                isDirty = false;
                $pill.removeClass('is-dirty').text('همگام با دیتابیس');
            }
        }

        function markDirty(key) {
            dirtyKeys[key || '_modified'] = true;
            updateDirtyUi();
        }

        $(window).on('beforeunload', function() {
            if (isDirty) {
                return 'شما تغییرات ذخیره‌نشده دارید. آیا مطمئنید می‌خواهید خارج شوید؟';
            }
        });

        /* ------------------------------------------------------------------
         * 1. Page Switcher & Active Block Selection
         * ------------------------------------------------------------------ */
        function updateLayersCounter(pageKey) {
            var $pageLayers = $('.es-vs-page-layers[data-vs-page="' + pageKey + '"]');
            var $rows = $pageLayers.find('.es-vs-layer-row');
            var total = $rows.length;
            var active = $rows.not('.is-layer-disabled').length;
            $('#es-vs-layers-count').text(active + ' / ' + total);
        }

        function selectBlock(targetId) {
            if (!targetId) return;
            var $layer = $('.es-vs-layer-row[data-vs-select="' + targetId + '"]').first();
            var $canvasBlock = $('.es-vs-canvas-block[data-vs-canvas-block="' + targetId + '"]').first();
            var inspTarget = $layer.data('vs-insp-target') || $canvasBlock.data('vs-insp-target') || targetId;

            $('.es-vs-layer-row').removeClass('is-selected');
            $('.es-vs-canvas-block').removeClass('is-selected');
            $layer.addClass('is-selected');
            $canvasBlock.addClass('is-selected');

            $('.es-vs-insp-group').removeClass('is-active');
            $('.es-vs-insp-group[data-vs-insp="' + inspTarget + '"]').addClass('is-active');

            var labelText = $layer.find('.es-vs-layer-row__name').text().trim()
                || $canvasBlock.find('.es-vs-block__chip').text().trim()
                || 'تنظیمات بخش';
            $('#es-vs-inspector-title').text(labelText);
        }

        function switchPage(pageKey) {
            if (!studioData.pages || !studioData.pages[pageKey]) {
                pageKey = 'home';
            }
            var pageMeta = studioData.pages[pageKey];
            $('#es-vs-page-switcher').val(pageKey);
            $('#es-vs-active-page-input').val(pageKey);

            $('.es-vs-page-layers').removeClass('is-active');
            $('.es-vs-page-layers[data-vs-page="' + pageKey + '"]').addClass('is-active');

            $('.es-vs-page-canvas').removeClass('is-active');
            $('.es-vs-page-canvas[data-vs-page="' + pageKey + '"]').addClass('is-active');

            if (pageMeta.preview_url) {
                $('#es-vs-live-link').attr('href', pageMeta.preview_url);
            }

            var $orderBtn = $('#es-vs-open-order-btn');
            if (pageMeta.order_insp) {
                $orderBtn.show().data('order-insp', pageMeta.order_insp);
            } else {
                $orderBtn.hide();
            }

            updateLayersCounter(pageKey);

            var $firstLayer = $('.es-vs-page-layers[data-vs-page="' + pageKey + '"] .es-vs-layer-row').first();
            if ($firstLayer.length) {
                selectBlock($firstLayer.data('vs-select'));
            }

            if (window.localStorage) {
                localStorage.setItem('es_vs_active_page', pageKey);
            }
        }

        $('#es-vs-page-switcher').on('change', function() {
            switchPage($(this).val());
        });

        $('#es-vs-open-order-btn').on('click', function() {
            var inspId = $(this).data('order-insp');
            if (inspId) {
                $('.es-vs-insp-group').removeClass('is-active');
                $('.es-vs-insp-group[data-vs-insp="' + inspId + '"]').addClass('is-active');
                $('#es-vs-inspector-title').text('چیدمان فهرستی سکشن‌ها');
            }
        });

        $(document).on('click', '.es-vs-layer-row', function() {
            selectBlock($(this).data('vs-select'));
        });

        // ADM-43: the same rows answer Enter and Space when focused.
        $(document).on('keydown', '.es-vs-layer-row', function(e) {
            if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
                e.preventDefault();
                selectBlock($(this).data('vs-select'));
            }
        });

        $(document).on('keydown', '.es-vs-canvas-block', function(e) {
            if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
                e.preventDefault();
                selectBlock($(this).data('vs-canvas-block'));
            }
        });

        $(document).on('click', '.es-vs-canvas-block', function(e) {
            if ($(e.target).closest('.es-vs-enable-block-btn').length) {
                return;
            }
            selectBlock($(this).data('vs-canvas-block'));
        });

        /* Device Viewport Switcher */
        $('.es-vs-dev-btn').on('click', function() {
            var dev = $(this).data('device');
            $('.es-vs-dev-btn').removeClass('is-active');
            $(this).addClass('is-active');
            $('#es-vs-canvas').removeClass('is-desktop is-tablet is-mobile').addClass('is-' + dev);
        });

        /* Inspector Accordion Toggle */
        $(document).on('click', '.es-vs-acc__head', function() {
            var $acc = $(this).closest('.es-vs-acc');
            var closed = $acc.toggleClass('is-closed').hasClass('is-closed');
            $(this).attr('aria-expanded', closed ? 'false' : 'true');
        });

        /* ------------------------------------------------------------------
         * 2. Bidirectional Layers <-> Canvas <-> Canonical Sortable & Toggles
         * ------------------------------------------------------------------ */
        function syncOrderFromLayers($pageLayers) {
            var pageKey = $pageLayers.data('vs-page');
            var orderField = $pageLayers.data('vs-order-field');
            var slugs = [];
            $pageLayers.find('.es-vs-layer-row').each(function() {
                slugs.push($(this).data('vs-block-slug'));
            });

            var $pageCanvas = $('.es-vs-page-canvas[data-vs-page="' + pageKey + '"]');
            slugs.forEach(function(slug) {
                var $blk = $pageCanvas.find('.es-vs-canvas-block[data-vs-block-slug="' + slug + '"]');
                if ($blk.length) {
                    $pageCanvas.append($blk);
                }
            });

            if (orderField) {
                var $sortableWrap = $('.es-sortable[data-key="' + orderField + '"]');
                $sortableWrap.find('.es-sortable__input').val(slugs.join(','));
                var $ul = $sortableWrap.find('.es-sortable__list');
                slugs.forEach(function(slug) {
                    var $li = $ul.find('.es-sortable__item[data-slug="' + slug + '"]');
                    if ($li.length) {
                        $ul.append($li);
                    }
                });
                markDirty(orderField);
            }
        }

        if ($.fn.sortable) {
            $('.es-vs-sortable-layers').sortable({
                handle: '.es-vs-layer-drag',
                axis: 'y',
                update: function() {
                    syncOrderFromLayers($(this).closest('.es-vs-page-layers'));
                }
            });
        }

        $(document).on('click', '.es-vs-layer-up, .es-vs-layer-down', function(e) {
            e.stopPropagation();
            var $row = $(this).closest('.es-vs-layer-row');
            var $pageLayers = $row.closest('.es-vs-page-layers');
            if ($(this).hasClass('es-vs-layer-up')) {
                var $prev = $row.prev('.es-vs-layer-row');
                if ($prev.length) $row.insertBefore($prev);
            } else {
                var $next = $row.next('.es-vs-layer-row');
                if ($next.length) $row.insertAfter($next);
            }
            syncOrderFromLayers($pageLayers);
        });

        function applySectionVisibility(toggleKey, isEnabled) {
            if (!toggleKey) return;
            var $canonical = $('input[type="checkbox"][name="es_options[' + toggleKey + ']"]');
            $canonical.prop('checked', isEnabled);
            $canonical.closest('.es-sortable__item').toggleClass('is-disabled', !isEnabled);

            $('.es-vs-layer-row[data-vs-toggle-key="' + toggleKey + '"]').toggleClass('is-layer-disabled', !isEnabled);
            $('.es-vs-canvas-block[data-vs-toggle-key="' + toggleKey + '"]').toggleClass('is-block-disabled', !isEnabled);

            var $banner = $('.es-vs-dep-banner[data-vs-dep-banner="' + toggleKey + '"]');
            if ($banner.length) {
                $banner.toggleClass('is-off', !isEnabled);
                $banner.find('span').text(isEnabled ? 'این بخش در خروجی زنده فعال است.' : 'این بخش در حال حاضر مخفی است.');
                $banner.find('.es-vs-dep-toggle-btn').text(isEnabled ? 'مخفی کردن' : 'فعال‌سازی');
            }

            updateLayersCounter($('#es-vs-page-switcher').val());
            markDirty(toggleKey);
        }

        $(document).on('click', '.es-vs-layer-eye, .es-vs-enable-block-btn, .es-vs-dep-toggle-btn', function(e) {
            e.stopPropagation();
            var toggleKey = $(this).data('toggle-key');
            if (!toggleKey) return;
            var $canonical = $('input[type="checkbox"][name="es_options[' + toggleKey + ']"]');
            var nextState = $(this).hasClass('es-vs-enable-block-btn') ? true : !$canonical.is(':checked');
            applySectionVisibility(toggleKey, nextState);
        });

        $(document).on('change', '.es-sortable__toggle', function() {
            applySectionVisibility($(this).data('toggle-key'), $(this).is(':checked'));
        });

        /* ------------------------------------------------------------------
         * 3. Live Canvas Bindings & Design Token Accent Sync
         * ------------------------------------------------------------------ */
        function syncAccentFromInputs() {
            var preset = $('#es-options-color_preset').val() || 'erfan-emerald';
            var hex = (studioData.presets && studioData.presets[preset]) ? studioData.presets[preset] : '';
            if (preset === 'custom' || !hex) {
                hex = $('#es-options-color_primary').val() || '#047857';
            }
            if (/^#[0-9a-f]{6}$/i.test(hex)) {
                $wrap[0].style.setProperty('--vs-accent', hex);
            }
            $('.es-vs-preset-card').removeClass('is-active');
            $('.es-vs-preset-card[data-preset="' + preset + '"]').addClass('is-active');
        }

        $('.es-vs-preset-card').on('click', function() {
            var preset = $(this).data('preset');
            $('#es-options-color_preset').val(preset).trigger('change');
            syncAccentFromInputs();
        });

        $form.on('input change', 'input, textarea, select', function() {
            if ($(this).is('#es-vs-cmdk-input') || $(this).is('#es-import-file-input')) {
                return;
            }
            var name = $(this).attr('name') || '';
            // ADM-40: repeater sub-fields are named es_options[parent][0][sub];
            // the root key is what the change counter should track.
            var m = name.match(/^es_options\[([^\[\]]+)\]/);
            if (!m) {
                markDirty('_nested');
                return;
            }
            var key = m[1];
            markDirty(key);

            if ($(this).is(':checkbox')) {
                var checked = $(this).is(':checked');
                $('[data-vs-show-if="' + key + '"]').toggle(checked);
            } else {
                var val = $(this).val();
                $('[data-bind-text="' + key + '"]').each(function() {
                    var $el = $(this);
                    // ADM-38: PHP shortened descriptions with wp_trim_words;
                    // reuse the original word budget so blocks keep their size.
                    var budget = parseInt($el.attr('data-bind-words') || '0', 10);
                    if (!budget) {
                        budget = String($el.text()).trim().split(/\s+/).filter(Boolean).length;
                        $el.attr('data-bind-words', String(budget));
                    }
                    var words = String(val).trim().split(/\s+/).filter(Boolean);
                    $el.text(words.length > budget ? words.slice(0, budget).join(' ') + '…' : val);
                });
            }

            if (key === 'color_preset' || key === 'color_primary') {
                syncAccentFromInputs();
            }
        });

        /* ------------------------------------------------------------------
         * 4. Design Tokens Sheet & Tools Modal
         * ------------------------------------------------------------------ */
        /* Focus management & focus trap for overlays (ADM-30, ADM-46) */
        var lastFocused = null;
        var OVERLAY_SELECTOR = '#es-vs-cmdk-modal, #es-vs-tools-modal, #es-vs-tokens-sheet';
        var FOCUSABLE_SELECTOR = 'input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), button:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])';

        function getActiveOverlay() {
            var $open = $(OVERLAY_SELECTOR).filter('.is-open');
            return $open.length ? $open.last() : $();
        }

        function getFocusableIn($container) {
            return $container.find(FOCUSABLE_SELECTOR).filter(function() {
                var el = this;
                if (el.disabled || el.getAttribute('aria-hidden') === 'true') {
                    return false;
                }
                if ($(el).closest('[aria-hidden="true"], .is-hidden, .es-repeater__template').length) {
                    return false;
                }
                return $(el).is(':visible');
            });
        }

        function rememberFocus() {
            if (getActiveOverlay().length) {
                return;
            }
            if (document.activeElement && document.activeElement !== document.body) {
                lastFocused = document.activeElement;
            }
        }

        function focusFirstIn($container) {
            var $focusable = getFocusableIn($container).first();
            if ($focusable.length) {
                $focusable.trigger('focus');
            }
        }

        function restoreFocus() {
            if (lastFocused && document.contains(lastFocused) && typeof lastFocused.focus === 'function') {
                lastFocused.focus();
            }
            lastFocused = null;
        }

        function closeOverlays(shouldRestoreFocus) {
            var restore = shouldRestoreFocus !== false;
            $(OVERLAY_SELECTOR)
                .removeClass('is-open')
                .attr('aria-hidden', 'true');
            if (restore) {
                restoreFocus();
            }
        }

        function openSheet(tabKey) {
            rememberFocus();
            var wasOpen = $('#es-vs-tokens-sheet').hasClass('is-open');
            $('#es-vs-cmdk-modal, #es-vs-tools-modal').removeClass('is-open').attr('aria-hidden', 'true');
            $('#es-vs-tokens-sheet').addClass('is-open').attr('aria-hidden', 'false');
            if (tabKey) {
                $('[data-vs-sheet-tab]').removeClass('is-active');
                $('[data-vs-sheet-tab="' + tabKey + '"]').addClass('is-active');
                $('[data-vs-sheet-pane]').removeClass('is-active');
                $('[data-vs-sheet-pane="' + tabKey + '"]').addClass('is-active');
            }
            if (!wasOpen) {
                focusFirstIn($('#es-vs-tokens-sheet'));
            }
        }

        function openToolsModal(tabKey) {
            rememberFocus();
            var wasOpen = $('#es-vs-tools-modal').hasClass('is-open');
            $('#es-vs-cmdk-modal, #es-vs-tokens-sheet').removeClass('is-open').attr('aria-hidden', 'true');
            $('#es-vs-tools-modal').addClass('is-open').attr('aria-hidden', 'false');
            if (tabKey) {
                $('[data-vs-tool-tab]').removeClass('is-active');
                $('[data-vs-tool-tab="' + tabKey + '"]').addClass('is-active');
                $('[data-vs-tool-pane]').removeClass('is-active');
                $('[data-vs-tool-pane="' + tabKey + '"]').addClass('is-active');
            }
            if (!wasOpen) {
                focusFirstIn($('#es-vs-tools-modal'));
            }
        }

        $('#es-vs-tokens-btn').on('click', function() { openSheet('brand'); });
        $('.es-vs-close-sheet').on('click', function() {
            $('#es-vs-tokens-sheet').removeClass('is-open').attr('aria-hidden', 'true');
            restoreFocus();
        });
        $('[data-open-sheet]').on('click', function() { openSheet($(this).data('open-sheet')); });
        $('[data-vs-sheet-tab]').on('click', function() { openSheet($(this).data('vs-sheet-tab')); });

        $('#es-vs-tools-btn').on('click', function() { openToolsModal('urls'); });
        $('.es-vs-close-modal').on('click', function() {
            $('#es-vs-tools-modal').removeClass('is-open').attr('aria-hidden', 'true');
            restoreFocus();
        });
        $('[data-open-tools]').on('click', function() { openToolsModal($(this).data('open-tools')); });
        $('[data-vs-tool-tab]').on('click', function() { openToolsModal($(this).data('vs-tool-tab')); });

        /* ------------------------------------------------------------------
         * 5. Command Palette (Ctrl+K)
         * ------------------------------------------------------------------ */
        var cmdIndex = [];
        function buildCmdIndex() {
            cmdIndex = [];
            $('.es-field[data-field]').each(function() {
                var $f = $(this);
                if ($f.closest('.es-repeater__template').length) return;
                var fieldKey = $f.data('field');
                var label = $f.find('> .es-field__label label, > .es-field__label .es-field__title').first().text().trim() || fieldKey;
                var search = String($f.data('search') || label).toLowerCase();
                var ctx = 'inspector';
                var target = '';
                var meta = 'تنظیمات';

                if ($f.closest('#es-vs-tokens-sheet').length) {
                    ctx = 'sheet';
                    target = $f.closest('.es-vs-sheet-pane').data('vs-sheet-pane') || 'brand';
                    meta = 'توکن‌های طراحی';
                } else if ($f.closest('#es-vs-tools-modal').length) {
                    ctx = 'modal';
                    target = $f.closest('.es-vs-tool-pane').data('vs-tool-pane') || 'urls';
                    meta = 'ابزارها و سئو';
                } else {
                    target = $f.closest('.es-vs-insp-group').data('vs-insp') || '';
                    meta = $f.closest('.es-vs-acc').find('> .es-vs-acc__head span').first().text().trim() || 'بازرس';
                }

                cmdIndex.push({ key: fieldKey, label: label, search: search, ctx: ctx, target: target, meta: meta, el: $f });
            });
        }

        function renderCmdResults(q) {
            var query = String(q || '').trim().toLowerCase();
            var $res = $('#es-vs-cmdk-results').empty();
            var shown = 0;
            for (var i = 0; i < cmdIndex.length; i++) {
                var item = cmdIndex[i];
                if (query && item.search.indexOf(query) === -1 && String(item.key).toLowerCase().indexOf(query) === -1) {
                    continue;
                }
                var $btn = $('<button type="button" class="es-vs-cmdk-item"></button>');
                $btn.append($('<span></span>').text(item.label));
                $btn.append($('<span class="es-vs-cmdk-item__meta"></span>').text(item.meta));
                (function(it) {
                    $btn.on('click', function() {
                        $('#es-vs-cmdk-modal').removeClass('is-open').attr('aria-hidden', 'true');
                        if (it.ctx === 'sheet') {
                            openSheet(it.target);
                        } else if (it.ctx === 'modal') {
                            openToolsModal(it.target);
                        } else if (it.target) {
                            lastFocused = null;
                            var parts = String(it.target).split(':');
                            if (parts[0] === 'page' && parts[1]) {
                                switchPage(parts[1]);
                            }
                            var $layer = $('.es-vs-layer-row[data-vs-insp-target="' + it.target + '"]').first();
                            if ($layer.length) selectBlock($layer.data('vs-select'));
                        }
                        var $acc = it.el.closest('.es-vs-acc');
                        $acc.removeClass('is-closed').find('.es-vs-acc__head').attr('aria-expanded', 'true');
                        it.el.removeClass('is-cmdk-highlight');
                        setTimeout(function() {
                            if (it.el[0] && it.el[0].scrollIntoView) {
                                it.el[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                            it.el.addClass('is-cmdk-highlight');
                        }, 80);
                    });
                })(item);
                $res.append($btn);
                shown++;
                if (shown >= 35) break;
            }
            if (shown === 0) {
                $res.append($('<div style="padding:20px;text-align:center;color:#6b7280;font-size:12px;"></div>').text('تنظیمی با این عبارت یافت نشد.'));
            }
        }

        function openCmdk() {
            rememberFocus();
            $('#es-vs-cmdk-modal').addClass('is-open').attr('aria-hidden', 'false');
            $('#es-vs-cmdk-input').val('').trigger('focus');
            renderCmdResults('');
        }

        $('#es-vs-cmdk-trigger').on('click', openCmdk);
        $('#es-vs-cmdk-input').on('keydown', function(e) {
            if (e.key === 'Enter' || e.keyCode === 13) {
                e.preventDefault();
                $('#es-vs-cmdk-results .es-vs-cmdk-item').first().trigger('click');
            }
        }).on('input', function() {
            renderCmdResults($(this).val());
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'Tab') {
                var $activeOverlay = getActiveOverlay();
                if ($activeOverlay.length) {
                    var $focusables = getFocusableIn($activeOverlay);
                    if ($focusables.length) {
                        var firstEl = $focusables.get(0);
                        var lastEl = $focusables.get($focusables.length - 1);
                        var activeEl = document.activeElement;
                        if (e.shiftKey) {
                            if (activeEl === firstEl || !$activeOverlay[0].contains(activeEl)) {
                                e.preventDefault();
                                lastEl.focus();
                            }
                        } else if (activeEl === lastEl || !$activeOverlay[0].contains(activeEl)) {
                            e.preventDefault();
                            firstEl.focus();
                        }
                    } else {
                        e.preventDefault();
                    }
                }
            }
            if (e.key === 'Escape') {
                // ADM-30: Escape must reset aria-hidden too, not only the class.
                if (getActiveOverlay().length) {
                    closeOverlays(true);
                }
            }
            if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.keyCode === 75)) {
                e.preventDefault();
                openCmdk();
            }
            if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.keyCode === 83)) {
                e.preventDefault();
                $form.trigger('submit');
            }
        });

        /* ------------------------------------------------------------------
         * 6. Controls Parity: Color, Range, Media, Sortable, Repeater
         * ------------------------------------------------------------------ */
        $(document).on('input change', '.es-color__picker', function() {
            $(this).siblings('.es-color__text').val($(this).val()).trigger('change');
        });
        $(document).on('input change', '.es-color__text', function() {
            var val = $(this).val();
            if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
                $(this).siblings('.es-color__picker').val(val);
            }
        });
        $(document).on('click', '.es-color__reset', function() {
            var def = $(this).data('default');
            if (def) {
                $(this).siblings('.es-color__picker').val(def);
                $(this).siblings('.es-color__text').val(def).trigger('change');
            }
        });

        $(document).on('input', '.es-range__slider', function() {
            var val = $(this).val();
            var $valEl = $(this).siblings('.es-range__val');
            var unit = $valEl.find('small').text();
            $valEl.empty().append(document.createTextNode(String(val))).append($('<small></small>').text(unit));
        });

        function setImagePreview($preview, url, fieldKey) {
            $preview.empty();
            if (url) {
                $preview.addClass('has-image').append($('<img>').attr({ src: url, alt: '', 'class': 'es-image__img' }));
            } else {
                $preview.removeClass('has-image').append(
                    $('<div class="es-image__empty"></div>')
                        .append($('<span class="dashicons dashicons-cloud-upload"></span>'))
                        .append($('<span class="es-image__placeholder">انتخاب تصویر</span>'))
                );
            }
            if (fieldKey && url) {
                $('[data-bind-img="' + fieldKey + '"]').attr('src', url);
            }
        }

        var sharedImageFrame = null;
        $(document).on('click', '.es-image__pick, .es-image__preview', function(e) {
            e.preventDefault();
            if (typeof wp === 'undefined' || !wp.media) return;
            var $container = $(this).closest('.es-image');
            var $input = $container.find('.es-image__input');
            var $preview = $container.find('.es-image__preview');
            var fieldKey = $container.closest('.es-field').data('field');

            if (sharedImageFrame) {
                sharedImageFrame.off('select');
            } else {
                sharedImageFrame = wp.media({ title: 'انتخاب تصویر', library: { type: 'image' }, button: { text: 'استفاده از این تصویر' }, multiple: false });
            }
            sharedImageFrame.on('select', function() {
                var att = sharedImageFrame.state().get('selection').first().toJSON();
                if (att && att.url) {
                    $input.val(att.url).trigger('change');
                    setImagePreview($preview, att.url, fieldKey);
                }
            });
            sharedImageFrame.open();
        });

        $(document).on('click', '.es-image__remove', function(e) {
            e.preventDefault();
            var $container = $(this).closest('.es-image');
            $container.find('.es-image__input').val('').trigger('change');
            setImagePreview($container.find('.es-image__preview'), '');
        });

        $(document).on('input change blur', '.es-image__input', function() {
            var $container = $(this).closest('.es-image');
            setImagePreview($container.find('.es-image__preview'), $(this).val().trim(), $container.closest('.es-field').data('field'));
        });

        var sharedVideoFrame = null;
        $(document).on('click', '.es-video__pick, .es-video__empty', function(e) {
            e.preventDefault();
            if (typeof wp === 'undefined' || !wp.media) return;
            var $container = $(this).closest('.es-video');
            var $input = $container.find('.es-video__input');
            var $preview = $container.find('.es-video__preview');

            if (sharedVideoFrame) {
                sharedVideoFrame.off('select');
            } else {
                sharedVideoFrame = wp.media({ title: 'انتخاب ویدیو (MP4 / WebM)', library: { type: 'video' }, button: { text: 'انتخاب این ویدیو' }, multiple: false });
            }
            sharedVideoFrame.on('select', function() {
                var att = sharedVideoFrame.state().get('selection').first().toJSON();
                if (att && att.url) {
                    $input.val(att.url).trigger('change');
                    $preview.addClass('has-video').empty().append($('<video muted playsinline preload="metadata" class="es-video__player"></video>').attr('src', att.url));
                }
            });
            sharedVideoFrame.open();
        });

        $(document).on('click', '.es-video__remove', function(e) {
            e.preventDefault();
            var $container = $(this).closest('.es-video');
            $container.find('.es-video__input').val('').trigger('change');
            $container.find('.es-video__preview').removeClass('has-video').empty().append('<div class="es-video__empty"><span class="dashicons dashicons-video-alt3"></span><span class="es-video__placeholder">انتخاب ویدیو</span></div>');
        });

        /* Repeaters */
        function reindexRepeaterRows($repeater) {
            var key = $repeater.data('key');
            var pat = new RegExp('^(es_options\\[' + String(key).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\]\\[)(?:\\d+|__INDEX__)(\\].*)$');
            $repeater.find('.es-repeater__row').each(function(i) {
                var $row = $(this);
                $row.attr('data-index', String(i));
                $row.find('.es-repeater__row-title').text('ردیف #' + (i + 1));
                $row.find('[name]').each(function() {
                    var n = $(this).attr('name');
                    if (n) $(this).attr('name', n.replace(pat, '$1' + i + '$2'));
                });
            });
        }

        $(document).on('click', '.es-repeater__add', function(e) {
            e.preventDefault();
            var key = $(this).data('key');
            var $rep = $('#es-repeater-' + key);
            var $rows = $rep.find('.es-repeater__rows');
            var tpl = $rep.find('.es-repeater__template')[0];
            var html = tpl ? (tpl.innerHTML || $(tpl).html() || '') : '';
            var nextIdx = parseInt($rep.attr('data-next-index') || String($rows.children().length), 10);
            $rep.attr('data-next-index', String(nextIdx + 1));
            $rows.append(html.replace(/__INDEX__/g, String(nextIdx)));
            reindexRepeaterRows($rep);
            markDirty(key);
        });

        $(document).on('click', '.es-repeater__delete', function(e) {
            e.preventDefault();
            if (window.confirm('آیا از حذف این ردیف اطمینان دارید؟')) {
                var $rep = $(this).closest('.es-repeater');
                $(this).closest('.es-repeater__row').remove();
                reindexRepeaterRows($rep);
                markDirty($rep.data('key'));
            }
        });

        if ($.fn.sortable) {
            $('.es-repeater__rows').sortable({
                handle: '.es-repeater__handle',
                axis: 'y',
                update: function() {
                    var $rep = $(this).closest('.es-repeater');
                    reindexRepeaterRows($rep);
                    markDirty($rep.data('key'));
                }
            });
            $('.es-sortable__list').sortable({
                handle: '.es-sortable__handle',
                axis: 'y',
                update: function() {
                    var $w = $(this).closest('.es-sortable');
                    var order = [];
                    $(this).find('.es-sortable__item').each(function() { order.push($(this).data('slug')); });
                    $w.find('.es-sortable__input').val(order.join(','));
                    markDirty($w.data('key'));
                }
            });
        }

        function serializeOptionsToJson($targetForm) {
            var params = $targetForm.serializeArray();
            var root = {};
            for (var i = 0; i < params.length; i++) {
                var name = params[i].name;
                if (name.indexOf('es_options[') !== 0) continue;
                var path = [];
                var re = /\[([^\]]*)\]/g;
                var m;
                while ((m = re.exec(name)) !== null) {
                    path.push(m[1]);
                }
                if (!path.length) continue;
                var cur = root;
                for (var j = 0; j < path.length - 1; j++) {
                    var seg = path[j];
                    if (!cur[seg] || typeof cur[seg] !== 'object' || Array.isArray(cur[seg])) {
                        cur[seg] = {};
                    }
                    cur = cur[seg];
                }
                cur[path[path.length - 1]] = params[i].value;
            }
            return JSON.stringify(root);
        }

        /* ------------------------------------------------------------------
         * 7. AJAX Save, Reset, Export/Import, Page URLs, Menus & Font Studio
         * ------------------------------------------------------------------ */
        $form.on('submit', function(e) {
            e.preventDefault();
            var $btn = $('.es-vs-save-btn').prop('disabled', true);
            $.post(ajaxurl, {
                action: 'es_save_theme_options',
                es_nonce: $('input[name="es_nonce"]').val() || '',
                es_options_json: serializeOptionsToJson($form)
            })
                .done(function(res) {
                    if (res && res.success) {
                        dirtyKeys = {};
                        updateDirtyUi();
                        showToast((res.data && res.data.message) || 'تنظیمات با موفقیت ذخیره شد.');
                    } else {
                        showToast((res && res.data && res.data.message) || 'خطا در ذخیره‌سازی.', true);
                    }
                })
                .fail(function(xhr) {
                    var errMsg = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message)
                        ? xhr.responseJSON.data.message
                        : 'خطای ارتباط با سرور.';
                    showToast(errMsg, true);
                })
                .always(function() { $btn.prop('disabled', false); });
        });

        $('.es-btn-reset-trigger').on('click', function(e) {
            e.preventDefault();
            if (!window.confirm('آیا مطمئنید می‌خواهید تمام تنظیمات به پیش‌فرض کارخانه بازگردد؟')) return;
            $.post(ajaxurl, { action: 'es_reset_options', es_nonce: $('input[name="es_nonce"]').val() })
                .done(function(res) {
                    if (res && res.success) { isDirty = false; window.location.reload(); }
                    else showToast((res && res.data && res.data.message) || 'خطا در بازنشانی.', true);
                });
        });

        $('#es-btn-export-options').on('click', function(e) {
            e.preventDefault();
            $.post(ajaxurl, { action: 'es_export_options', es_nonce: $('input[name="es_nonce"]').val() })
                .done(function(res) {
                    if (res && res.success && res.data && res.data.payload) {
                        var blob = new Blob([JSON.stringify(res.data.payload, null, 2)], { type: 'application/json' });
                        var url = URL.createObjectURL(blob);
                        var a = document.createElement('a');
                        a.href = url; a.download = res.data.filename || 'ese-theme-options.json';
                        document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url);
                        showToast('فایل پشتیبان JSON دانلود شد.');
                    }
                });
        });

        $('#es-btn-import-options').on('click', function(e) {
            e.preventDefault();
            $('#es-import-file-input').val('').trigger('click');
        });

        $('#es-import-file-input').on('change', function() {
            var file = this.files && this.files[0];
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function(evt) {
                $.post(ajaxurl, { action: 'es_import_options', es_nonce: $('input[name="es_nonce"]').val(), import_json: String(evt.target.result || '') })
                    .done(function(res) {
                        if (res && res.success) { isDirty = false; window.location.reload(); }
                        else showToast((res && res.data && res.data.message) || 'خطا در درون‌ریزی.', true);
                    });
            };
            reader.readAsText(file);
        });

        /* Smart Page URL Validator */
        var urlTimers = {};
        $form.on('input change blur', '.es-page-url-input', function() {
            var $inp = $(this);
            var key = $inp.data('key');
            var $wrap = $inp.closest('.es-page-url-field');
            clearTimeout(urlTimers[key]);
            urlTimers[key] = setTimeout(function() {
                $.post(ajaxurl, {
                    action: 'es_check_page_status',
                    es_nonce: $('input[name="es_nonce"]').val(),
                    url: $inp.val(),
                    target_template: $inp.data('target-template') || '',
                    target_type: $inp.data('target-type') || 'template',
                    target_title: $inp.data('target-title') || '',
                    field_key: key
                }).done(function(res) {
                    if (res && res.success && res.data && res.data.html) {
                        $wrap.find('.es-page-url-status-wrap').html(res.data.html);
                    }
                });
            }, 450);
        });

        $form.on('click', '.es-btn-create-page', function(e) {
            e.preventDefault();
            var $btn = $(this).prop('disabled', true);
            var $wrap = $btn.closest('.es-page-url-field');
            $.post(ajaxurl, {
                action: 'es_create_page_for_slug',
                es_nonce: $('input[name="es_nonce"]').val(),
                slug: $btn.data('slug') || '',
                target_template: $btn.data('template') || '',
                target_title: $btn.data('title') || ''
            }).done(function(res) {
                if (res && res.success && res.data) {
                    if (res.data.html) $wrap.find('.es-page-url-status-wrap').html(res.data.html);
                    showToast(res.data.message || 'برگه ایجاد شد.');
                } else {
                    $btn.prop('disabled', false);
                    showToast((res && res.data && res.data.message) || 'ایجاد برگه ناموفق بود.', 'error');
                }
            }).fail(function() {
                $btn.prop('disabled', false);
                showToast('خطای ارتباط با سرور در ایجاد برگه.', 'error');
            });
        });

        $form.on('click', '.es-btn-assign-template', function(e) {
            e.preventDefault();
            var $btn = $(this).prop('disabled', true);
            var $wrap = $btn.closest('.es-page-url-field');
            $.post(ajaxurl, {
                action: 'es_assign_page_template',
                es_nonce: $('input[name="es_nonce"]').val(),
                page_id: $btn.data('page-id') || 0,
                target_template: $btn.data('template') || ''
            }).done(function(res) {
                if (res && res.success && res.data) {
                    if (res.data.html) $wrap.find('.es-page-url-status-wrap').html(res.data.html);
                    showToast(res.data.message || 'قالب متصل شد.');
                } else {
                    $btn.prop('disabled', false);
                    showToast((res && res.data && res.data.message) || 'اتصال قالب ناموفق بود.', 'error');
                }
            }).fail(function() {
                $btn.prop('disabled', false);
                showToast('خطای ارتباط با سرور در اتصال قالب.', 'error');
            });
        });

        /* Mega Menu Seeder */
        function runMenuSeed(mode) {
            $.post(ajaxurl, { action: 'es_seed_default_menus', es_nonce: $('input[name="es_nonce"]').val(), mode: mode })
                .done(function(res) {
                    if (res && res.success) {
                        isDirty = false;
                        showToast((res.data && res.data.message) || 'مگامنو همگام‌سازی شد.');
                        setTimeout(function() { window.location.reload(); }, 700);
                    } else {
                        showToast((res && res.data && res.data.message) || 'همگام‌سازی مگامنو ناموفق بود.', true);
                    }
                })
                .fail(function() {
                    showToast('خطای ارتباط با سرور در همگام‌سازی مگامنو.', true);
                });
        }
        $(document).on('click', '#es-btn-seed-menus', function(e) { e.preventDefault(); runMenuSeed('create_or_sync'); });
        $(document).on('click', '#es-btn-rebuild-menus', function(e) {
            e.preventDefault();
            if (window.confirm('آیا ساختار مگامنو به حالت پیش‌فرض کارخانه بازسازی شود؟')) runMenuSeed('rebuild');
        });

        /* Custom Font Studio */
        var fontSelectKeys = [
            'font_family', 'heading_font_family', 'nav_font_family', 'button_font_family',
            'shop_font_family', 'price_font_family', 'prose_font_family', 'footer_font_family',
            'mono_font_family', 'admin_font_family'
        ];

        function registerFontFamily(family, label) {
            if (!family) return;
            var text = (label || family) + ' (فونت آپلودی)';
            fontSelectKeys.forEach(function(key) {
                var $sel = $('#es-options-' + key);
                if ($sel.length && $sel.find('option[value="' + family + '"]').length === 0) {
                    $sel.append($('<option></option>').val(family).text(text));
                }
            });
            $('#es-repeater-custom_font_rules select[name$="[font_family]"]').each(function() {
                var $s = $(this);
                if ($s.find('option[value="' + family + '"]').length === 0) {
                    $s.append($('<option></option>').val(family).text(text));
                }
            });
        }

        function removeFontFromSelects(family) {
            if (!family) return;
            fontSelectKeys.forEach(function(key) {
                var $sel = $('#es-options-' + key);
                if (!$sel.length) return;
                if ($sel.val() === family) {
                    $sel.val(key === 'font_family' || key === 'admin_font_family' ? 'Vazirmatn' : 'inherit');
                }
                $sel.find('option[value="' + family + '"]').remove();
            });
            $('#es-repeater-custom_font_rules select[name$="[font_family]"]').each(function() {
                var $s = $(this);
                if ($s.val() === family) $s.val('Vazirmatn');
                $s.find('option[value="' + family + '"]').remove();
            });
        }

        $(document).on('change', 'input[name="es_font_upload_mode"]', function() {
            var isStatic = $(this).val() === 'static';
            $('.es-font-mode-panel--variable').toggle(!isStatic);
            $('.es-font-mode-panel--static').toggle(isStatic);
        });

        $(document).on('click', '#es-btn-upload-custom-font', function(e) {
            e.preventDefault();
            var $btn = $(this).prop('disabled', true);
            var fd = new FormData();
            fd.append('action', 'es_upload_custom_font');
            fd.append('es_nonce', $('input[name="es_nonce"]').val());
            fd.append('font_label', $('#es-font-upload-label').val().trim());
            fd.append('font_family', $('#es-font-upload-family').val().trim());
            var mode = $('input[name="es_font_upload_mode"]:checked').val() || 'variable';
            fd.append('font_mode', mode);
            var $panel = mode === 'static' ? $('.es-font-mode-panel--static') : $('.es-font-mode-panel--variable');
            $panel.find('input[type="file"]').each(function() {
                if (this.files && this.files[0]) fd.append($(this).attr('name'), this.files[0]);
            });
            $.ajax({ url: ajaxurl, type: 'POST', data: fd, processData: false, contentType: false })
                .done(function(res) {
                    if (res && res.success && res.data) {
                        if (res.data.card_html) {
                            var $existing = $('.es-font-card[data-font-slug="' + res.data.font.slug + '"]');
                            if ($existing.length) {
                                $existing.replaceWith(res.data.card_html);
                            } else {
                                $('.es-font-library-grid').append(res.data.card_html);
                            }
                        }
                        // ADM-32: inject @font-face and expose the new family in all selects.
                        if (res.data.font_face_css) {
                            $('#ese-admin-typography-dynamic').remove();
                            $('head').append($('<style id="ese-admin-typography-dynamic"></style>').text(res.data.font_face_css));
                        }
                        registerFontFamily(res.data.font.family, res.data.font.label);
                        $('#es-font-upload-label').val('');
                        $('#es-font-upload-family').val('');
                        $panel.find('input[type="file"]').val('');
                        showToast(res.data.message || 'فونت آپلود شد.');
                    } else {
                        showToast((res && res.data && res.data.message) || 'خطا در آپلود فونت.', true);
                    }
                })
                .always(function() { $btn.prop('disabled', false); });
        });

        $(document).on('click', '.es-btn-delete-custom-font', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var slug = $btn.data('slug');
            if (!slug || !window.confirm('حذف دائمی این فونت سفارشی؟')) return;
            $.post(ajaxurl, { action: 'es_delete_custom_font', es_nonce: $('input[name="es_nonce"]').val(), slug: slug })
                .done(function(res) {
                    if (res && res.success) {
                        $btn.closest('.es-font-card').remove();
                        // ADM-33: drop the removed family from every font select.
                        removeFontFromSelects($btn.data('family') || slug);
                        showToast(res.data.message || 'فونت حذف شد.');
                    } else {
                        showToast((res && res.data && res.data.message) || 'حذف فونت ناموفق بود.', true);
                    }
                })
                .fail(function() {
                    showToast('خطای ارتباط با سرور در حذف فونت.', true);
                });
        });

        /* Initialize */
        var initialPage = 'home';
        var hasExplicitPage = false;
        if (window.location && window.location.search) {
            try {
                var p = new URLSearchParams(window.location.search).get('vs_page');
                if (p && studioData.pages && studioData.pages[p]) {
                    initialPage = p;
                    hasExplicitPage = true;
                }
            } catch (err) {}
        }
        // ADM-29: the admin URL always carries ?page=es-options-v2, so the
        // localStorage fallback must not depend on an empty query string.
        if (!hasExplicitPage && window.localStorage) {
            var savedP = localStorage.getItem('es_vs_active_page');
            if (savedP && studioData.pages && studioData.pages[savedP]) {
                initialPage = savedP;
            }
        }
        switchPage(initialPage);
        syncAccentFromInputs();
        buildCmdIndex();
    });
})(jQuery);
