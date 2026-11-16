/**
 * Sanirma admin dashboard behaviour.
 */

/* shared translation helper (used by every block in this file) */
function snrT(key, fallback) {
        var map = (window.sanirmaAdmin && window.sanirmaAdmin.i18n) || {};
        return map[key] || fallback;
}

(function ($) {
        'use strict';

        var cfg = window.sanirmaAdmin || {};
        var t = snrT;
        var icons = cfg.icons || {};
        var i18n = cfg.i18n || {};
        var dirty = false;

        /* ------------------------------------------------------------ helpers */
        function markDirty() {
                if (dirty) {
                        return;
                }
                dirty = true;
                $('.snr-dirty').prop('hidden', false);
        }

        $(document).on('change input', '#snr-form :input', function () {
                markDirty();
        });
        $(document).on('submit', '#snr-form', function () {
                dirty = false;
        });
        window.addEventListener('beforeunload', function (e) {
                if (dirty) {
                        e.preventDefault();
                        e.returnValue = i18n.unsaved || '';
                }
        });

        /* ------------------------------------------------------------ conditions */
        function fieldValue(key) {
                var $el = $('#sanirma-' + key);
                if (!$el.length) {
                        return null;
                }
                if ($el.attr('type') === 'checkbox') {
                        return $el.is(':checked') ? 1 : 0;
                }
                return $el.val();
        }

        function applyConditions() {
                $('[data-condition]').each(function () {
                        var $field = $(this);
                        var cond;
                        try {
                                cond = JSON.parse($field.attr('data-condition'));
                        } catch (err) {
                                return;
                        }
                        var visible = true;
                        $.each(cond, function (key, expected) {
                                var value = fieldValue(key);
                                if (value === null) {
                                        return;
                                }
                                if (expected === '!empty') {
                                        if (!value) { visible = false; }
                                        return;
                                }
                                if (Array.isArray(expected)) {
                                        if (expected.map(String).indexOf(String(value)) === -1) { visible = false; }
                                        return;
                                }
                                if (String(value) !== String(expected)) { visible = false; }
                        });
                        $field.toggleClass('is-hidden', !visible);
                });
        }

        $(document).on('change', '#snr-form :input', applyConditions);

        /* ------------------------------------------------------------ panels */
        $(document).on('click', '.snr-panel__head:not(.snr-panel__head--static)', function () {
                $(this).closest('.snr-panel').toggleClass('is-collapsed');
        });

        /* ------------------------------------------------------------ search */
        $(document).on('input', '.snr-search', function () {
                var term = $(this).val().trim().toLowerCase();
                if (!term) {
                        $('.snr-field, .snr-panel').removeClass('is-filtered-out');
                        return;
                }
                $('.snr-field').each(function () {
                        var hay = ($(this).attr('data-search') || '') + ' ' + $(this).text().toLowerCase();
                        $(this).toggleClass('is-filtered-out', hay.indexOf(term) === -1);
                });
                $('.snr-panel').each(function () {
                        var $panel = $(this);
                        var hasVisible = $panel.find('.snr-field:not(.is-filtered-out)').length > 0;
                        var titleMatch = $panel.find('.snr-panel__head').text().toLowerCase().indexOf(term) !== -1;
                        $panel.toggleClass('is-filtered-out', !hasVisible && !titleMatch)
                                .removeClass('is-collapsed');
                });
        });

        /* ------------------------------------------------------------ range output */
        function syncRange($input) {
                var unit = $input.siblings('.snr-range__out').find('i').text();
                $input.siblings('.snr-range__out').html($input.val() + '<i>' + unit + '</i>');
        }
        $(document).on('input change', '.snr-range input[type="range"]', function () {
                syncRange($(this));
        });

        /* ------------------------------------------------------------ colors */
        $(document).on('input', '.snr-color__picker', function () {
                $('#' + $(this).data('target')).val($(this).val()).trigger('change');
        });
        $(document).on('input', '.snr-color__text', function () {
                var val = $(this).val();
                if (/^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(val)) {
                        $(this).siblings('.snr-color__picker').val(val);
                }
        });
        $(document).on('click', '.snr-color__reset', function () {
                var def = $(this).data('default');
                $(this).siblings('.snr-color__text').val(def).trigger('change');
                $(this).siblings('.snr-color__picker').val(def);
        });

        /* palette preview: fill colour fields immediately */
        $(document).on('change', '.snr-palette input', function () {
                var name = $(this).val();
                var scope = $(this).data('scope') || 'all';
                var map = scope === 'light' ? (cfg.lpalettes || {}) : (cfg.palettes || {});
                var values = map[name];
                var $group = $(this).closest('.snr-palettes');
                $group.find('.snr-palette').removeClass('is-active');
                $(this).closest('.snr-palette').addClass('is-active');
                if (scope === 'all') {
                        /* keep the light mode picker visually in sync */
                        var $light = $('.snr-palettes[data-scope="light"]');
                        $light.find('.snr-palette').removeClass('is-active');
                        $light.find('input[value="' + name + '"]').prop('checked', true)
                                .closest('.snr-palette').addClass('is-active');
                }
                if (!values) {
                        return;
                }
                $.each(values, function (key, color) {
                        var $input = $('#sanirma-' + key);
                        if ($input.length) {
                                $input.val(color);
                                $input.siblings('.snr-color__picker').val(color);
                        }
                });
                markDirty();
        });

        /* ------------------------------------------------------------ icon picker */
        $(document).on('click', '.snr-iconpicker__current', function (e) {
                e.preventDefault();
                var $picker = $(this).closest('.snr-iconpicker');
                $('.snr-iconpicker').not($picker).removeClass('is-open');
                $picker.toggleClass('is-open');
        });
        $(document).on('click', '.snr-iconpicker__item', function (e) {
                e.preventDefault();
                var $picker = $(this).closest('.snr-iconpicker');
                var icon = $(this).data('icon');
                $picker.find('input').val(icon).trigger('change');
                $picker.find('.snr-iconpicker__current').html((icons[icon] || '') + '<span>' + icon + '</span>');
                $picker.find('.snr-iconpicker__item').removeClass('is-active');
                $(this).addClass('is-active');
                $picker.removeClass('is-open');
        });
        $(document).on('click', function (e) {
                if (!$(e.target).closest('.snr-iconpicker').length) {
                        $('.snr-iconpicker').removeClass('is-open');
                }
        });

        /* ------------------------------------------------------------ media */
        $(document).on('click', '.snr-image__pick', function (e) {
                e.preventDefault();
                var $wrap = $(this).closest('.snr-image');
                var $input = $wrap.find('input[type="text"]');
                var frame = wp.media({ title: t('pickImage', 'انتخاب تصویر'), multiple: false, library: { type: 'image' } });

                frame.on('select', function () {
                        var attachment = frame.state().get('selection').first().toJSON();
                        var url = attachment.sizes && attachment.sizes.large ? attachment.sizes.large.url : attachment.url;
                        $input.val(url).trigger('change');
                        $wrap.find('.snr-image__preview').html('<img src="' + url + '" alt="" />');
                        markDirty();
                });
                frame.open();
        });
        $(document).on('click', '.snr-image__clear', function (e) {
                e.preventDefault();
                var $wrap = $(this).closest('.snr-image');
                $wrap.find('input[type="text"]').val('').trigger('change');
                $wrap.find('.snr-image__preview').html('<span>—</span>');
                markDirty();
        });

        /* ------------------------------------------------------------ repeaters */
        function refreshCount($repeater) {
                var n = $repeater.find('.snr-row').length;
                $repeater.find('.snr-repeater__count').text(n + ' ' + (i18n.rows || 'ردیف'));
                var max = parseInt($repeater.attr('data-max'), 10) || 0;
                $repeater.find('.snr-repeater__add').prop('disabled', !!max && n >= max);
        }

        $(document).on('click', '.snr-repeater__add', function (e) {
                e.preventDefault();
                var $repeater = $(this).closest('.snr-repeater');
                var max = parseInt($repeater.attr('data-max'), 10) || 0;
                if (max && $repeater.find('.snr-row').length >= max) {
                        window.alert((i18n.maxRows || 'حداکثر {max} ردیف مجاز است؛ برای افزودن بیشتر ابتدا یک ردیف را حذف کنید.').replace('{max}', max));
                        return;
                }
                var template = $repeater.find('.snr-repeater__tpl').html();
                var index = 'n' + Date.now().toString(36) + Math.floor(Math.random() * 1000);
                var $row = $(template.replace(/__i__/g, index));
                $row.removeClass('is-collapsed');
                $repeater.find('.snr-repeater__rows').append($row);
                refreshCount($repeater);
                markDirty();
        });

        $(document).on('click', '.snr-row__remove', function (e) {
                e.preventDefault();
                var $repeater = $(this).closest('.snr-repeater');
                var min = parseInt($repeater.attr('data-min'), 10) || 0;
                if (min && $repeater.find('.snr-row').length <= min) {
                        window.alert((i18n.minRows || 'حداقل {min} ردیف باید بماند؛ برای حذف بیشتر ابتدا یک ردیف دیگر اضافه کنید.').replace('{min}', min));
                        return;
                }
                if (window.confirm(i18n.confirm || 'Delete?')) {
                        $(this).closest('.snr-row').remove();
                        refreshCount($repeater);
                        markDirty();
                }
        });

        $(document).on('click', '.snr-row__clone', function (e) {
                e.preventDefault();
                var $row = $(this).closest('.snr-row');
                var $repeater = $(this).closest('.snr-repeater');
                var max = parseInt($repeater.attr('data-max'), 10) || 0;
                if (max && $repeater.find('.snr-row').length >= max) {
                        window.alert((i18n.maxRows || 'حداکثر {max} ردیف مجاز است؛ برای افزودن بیشتر ابتدا یک ردیف را حذف کنید.').replace('{max}', max));
                        return;
                }
                var index = 'n' + Date.now().toString(36) + Math.floor(Math.random() * 1000);
                var html = $row.prop('outerHTML').replace(
                        new RegExp('\\[' + $row.attr('data-index') + '\\]', 'g'),
                        '[' + index + ']'
                );
                var $clone = $(html).attr('data-index', index);
                $row.after($clone);
                refreshCount($repeater);
                markDirty();
        });

        $(document).on('click', '.snr-row__toggle', function (e) {
                e.preventDefault();
                $(this).closest('.snr-row').toggleClass('is-collapsed');
        });

        $(document).on('input', '.snr-row [data-sub]', function () {
                var $row = $(this).closest('.snr-row');
                var key = $(this).closest('.snr-repeater').data('title');
                if (key && $(this).data('sub') === key) {
                        $row.find('.snr-row__title').text($(this).val() || i18n.row || 'ردیف');
                }
        });

        /* ------------------------------------------------------------ sortable sections */
        function syncSortable($wrap) {
                var slugs = $wrap.find('.snr-sortable__item').map(function () {
                        return $(this).data('slug');
                }).get();
                $wrap.find('input[type="hidden"]').val(slugs.join(','));
        }

        $(document).on('change', '.snr-sortable__toggle', function () {
                var key = $(this).data('toggle-key');
                var on = $(this).is(':checked') ? 1 : 0;
                $('#sanirma-' + key).val(on);
                $(this).closest('.snr-sortable__item').toggleClass('is-off', !on);
                markDirty();
        });

        /* ------------------------------------------------------------ init */
        $(function () {
                applyConditions();
                $('.snr-range input[type="range"]').each(function () { syncRange($(this)); });

                $('.snr-repeater__rows').sortable({
                        handle: '.snr-row__handle',
                        placeholder: 'snr-sortable-placeholder',
                        forcePlaceholderSize: true,
                        update: markDirty
                });

                $('.snr-sortable__list').sortable({
                        handle: '.snr-sortable__handle',
                        placeholder: 'snr-sortable-placeholder',
                        forcePlaceholderSize: true,
                        update: function () {
                                syncSortable($(this).closest('.snr-sortable'));
                                markDirty();
                        }
                });

                $('.snr-repeater').each(function () { refreshCount($(this)); });

                // Keyboard shortcut: Ctrl/Cmd + S saves.
                $(document).on('keydown', function (e) {
                        if ((e.ctrlKey || e.metaKey) && e.key === 's' && $('#snr-form').length) {
                                e.preventDefault();
                                $('#snr-form').trigger('submit');
                        }
                });
        });
})(jQuery);

/* ------------------------------------------------------------------ leads quick view */
jQuery(function ($) {
        var t = snrT;
        var $modal = $('#snr-lead-modal');
        if (!$modal.length) { return; }
        var nonce = $modal.data('nonce');

        function open(id) {
                $modal.removeAttr('hidden').addClass('is-loading');
                $modal.find('.snr-modal__content').html('<div class="snr-modal__loading">در حال بارگذاری…</div>');
                $.post(ajaxurl, { action: 'sanirma_lead_quick', id: id, nonce: nonce })
                        .done(function (res) {
                                if (res && res.success) {
                                        $modal.find('.snr-modal__content').html(res.data.html);
                                        $modal.find('.snr-modal__close').trigger('focus');
                                } else {
                                        $modal.find('.snr-modal__content').html('<div class="snr-modal__loading">' + ((res && res.data && res.data.message) || 'خطا') + '</div>');
                                }
                        })
                        .fail(function () {
                                $modal.find('.snr-modal__content').html('<div class="snr-modal__loading">خطا در ارتباط با سرور</div>');
                        })
                        .always(function () { $modal.removeClass('is-loading'); });
        }

        function close() { $modal.attr('hidden', 'hidden'); }

        $(document).on('click', '.snr-lead-quick', function (e) {
                e.preventDefault();
                open($(this).data('lead'));
        });

        /* clicking the request title opens the quick view too */
        $(document).on('click', '.wp-list-table.posts .row-title', function (e) {
                var $row = $(this).closest('tr');
                var $link = $row.find('.snr-lead-quick');
                if (!$link.length) { return; }
                e.preventDefault();
                open($link.data('lead'));
        });

        $(document).on('click', '.snr-modal__close, .snr-modal__backdrop', close);
        $(document).on('keyup', function (e) { if (e.key === 'Escape') { close(); } });

        $(document).on('change', '.snr-lead-quick-status', function () {
                var $sel = $(this);
                var id = $sel.data('lead');
                var $msg = $sel.siblings('.snr-lead-quick-saved');
                $msg.text(t('saving', 'در حال ذخیره…'));
                $.post(ajaxurl, { action: 'sanirma_lead_status', id: id, status: $sel.val(), nonce: nonce })
                        .done(function (res) {
                                if (res && res.success) {
                                        $msg.text(t('saved', 'ذخیره شد ✓'));
                                        var $cell = $('#post-' + id).find('.column-sanirma_lead_status span');
                                        if ($cell.length) {
                                                $cell.text(res.data.label).css({ color: res.data.color, background: res.data.color + '1f' });
                                        }
                                        window.setTimeout(function () { $msg.text(''); }, 2000);
                                } else {
                                        $msg.text(t('saveFailed', 'ذخیره نشد'));
                                }
                        })
                        .fail(function () { $msg.text(t('saveFailed', 'ذخیره نشد')); });
        });
});

/* ------------------------------------------------------------------ floating notices
   Admin notices of the theme are moved into a fixed toast stack. They never
   auto-hide: the notice stays until the user closes it. */
jQuery(function ($) {
        var t = snrT;
        var $wrap = $('.snr-wrap');
        var isThemeScreen = $wrap.length > 0 || $('body').is('.post-type-sanirma_lead, .post-type-sanirma_package, .post-type-sanirma_project, .post-type-sanirma_product, .post-type-sanirma_service, .post-type-sanirma_faq');
        if (!isThemeScreen) { return; }

        var $stack = $('#snr-toasts');
        if (!$stack.length) {
                $stack = $('<div id="snr-toasts" aria-live="polite"></div>').appendTo('body');
        }

        function float($notice) {
                if (!$notice.length || $notice.closest('#snr-toasts').length) { return; }
                if (!$notice.hasClass('is-dismissible')) {
                        $notice.addClass('is-dismissible');
                }
                $notice.appendTo($stack);
                /* WordPress adds the × button on load only, so add it when missing */
                if (!$notice.find('.notice-dismiss').length) {
                        $('<button type="button" class="notice-dismiss"><span class="screen-reader-text">بستن</span></button>')
                                .appendTo($notice);
                }
        }

        $('.notice, .snr-toast').each(function () { float($(this)); });

        /* notices printed later (ajax, settings errors) */
        if (window.MutationObserver) {
                new MutationObserver(function (mutations) {
                        mutations.forEach(function (m) {
                                Array.prototype.forEach.call(m.addedNodes, function (node) {
                                        if (node.nodeType !== 1) { return; }
                                        var $n = $(node);
                                        if ($n.is('.notice') && !$n.closest('#snr-toasts').length) { float($n); }
                                });
                        });
                }).observe(document.body, { childList: true, subtree: true });
        }

        $(document).on('click', '#snr-toasts .notice-dismiss', function () {
                var $n = $(this).closest('.notice');
                $n.addClass('is-hiding');
                window.setTimeout(function () { $n.remove(); }, 320);
        });
});
