/**
 * Erfan Sanat Theme Options Admin Script.
 * Handles tab navigation, real-time field search, sortables, repeaters, media pickers, and AJAX saving.
 */

(function($) {
    'use strict';

    $(document).ready(function() {

        var $form = $('#es-theme-options-form');
        var $status = $('.es-save-bar__status');
        var isDirty = false;

        function markDirty() {
            if (!isDirty) {
                isDirty = true;
                $status.addClass('is-unsaved').html('<span class="dashicons dashicons-warning"></span> تغییرات ذخیره‌نشده دارید.');
            }
        }

        // Detect any field change
        $form.on('input change', 'input, textarea, select', function() {
            markDirty();
        });

        // 1. Tab Switching
        $('.es-options-tab-link').on('click', function(e) {
            e.preventDefault();
            var targetTab = $(this).data('tab');

            $('.es-options-tab-link').removeClass('is-active');
            $(this).addClass('is-active');

            $('.es-tab-pane').removeClass('is-active');
            $('#es-tab-' + targetTab).addClass('is-active');

            // Store active tab in localStorage
            if (window.localStorage) {
                localStorage.setItem('es_active_admin_tab', targetTab);
            }
        });

        // Restore active tab
        if (window.localStorage) {
            var savedTab = localStorage.getItem('es_active_admin_tab');
            if (savedTab && $('#es-tab-' + savedTab).length) {
                $('.es-options-tab-link[data-tab="' + savedTab + '"]').trigger('click');
            }
        }

        // 2. Real-time Search Filter
        $('#es-options-search-input').on('input', function() {
            var query = $(this).val().trim().toLowerCase();

            if (!query) {
                $('.es-field').show();
                $('.es-panel').show();
                // Restore active tab
                var activeTab = $('.es-options-tab-link.is-active').data('tab');
                $('.es-tab-pane').removeClass('is-active');
                $('#es-tab-' + activeTab).addClass('is-active');
                return;
            }

            // In search mode, show all panes and filter fields
            $('.es-tab-pane').addClass('is-active');

            $('.es-field').each(function() {
                var searchData = $(this).data('search') || '';
                if (searchData.indexOf(query) !== -1) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });

            // Hide panels with no visible fields
            $('.es-panel').each(function() {
                var visibleFields = $(this).find('.es-field:visible').length;
                if (visibleFields > 0) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // 3. Sortable Sections List
        if ($.fn.sortable) {
            $('.es-sortable__list').sortable({
                handle: '.es-sortable__handle',
                axis: 'y',
                placeholder: 'es-sortable__placeholder',
                update: function(event, ui) {
                    var $wrapper = $(this).closest('.es-sortable');
                    var order = [];
                    $(this).find('.es-sortable__item').each(function() {
                        order.push($(this).data('slug'));
                    });
                    $wrapper.find('.es-sortable__input').val(order.join(','));
                    markDirty();
                }
            });
        }

        // Sortable item on/off toggle
        $(document).on('change', '.es-sortable__toggle', function() {
            var $item = $(this).closest('.es-sortable__item');
            if ($(this).is(':checked')) {
                $item.removeClass('is-disabled');
            } else {
                $item.addClass('is-disabled');
            }
            markDirty();
        });

        // 4. Color Picker Synchronization
        $(document).on('input change', '.es-color__picker', function() {
            var val = $(this).val();
            $(this).siblings('.es-color__text').val(val);
            markDirty();
        });

        $(document).on('input change', '.es-color__text', function() {
            var val = $(this).val();
            if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
                $(this).siblings('.es-color__picker').val(val);
            }
            markDirty();
        });

        $(document).on('click', '.es-color__reset', function() {
            var def = $(this).data('default');
            if (def) {
                $(this).siblings('.es-color__picker').val(def);
                $(this).siblings('.es-color__text').val(def);
                markDirty();
            }
        });

        // 5. Range Slider Synchronization
        $(document).on('input', '.es-range__slider', function() {
            var val = $(this).val();
            var $valEl = $(this).siblings('.es-range__val');
            var unit = $valEl.find('small').text();
            $valEl.html(val + '<small>' + unit + '</small>');
            markDirty();
        });

        // 6. WordPress Media Library Image Picker
        $(document).on('click', '.es-image__pick', function(e) {
            e.preventDefault();
            var $container = $(this).closest('.es-image');
            var $input = $container.find('.es-image__input');
            var $preview = $container.find('.es-image__preview');

            var mediaFrame = wp.media({
                title: 'انتخاب تصویر',
                button: { text: 'استفاده از این تصویر' },
                multiple: false
            });

            mediaFrame.on('select', function() {
                var attachment = mediaFrame.state().get('selection').first().toJSON();
                $input.val(attachment.url);
                $preview.html('<img src="' + attachment.url + '" class="es-image__img" alt="" />');
                markDirty();
            });

            mediaFrame.open();
        });

        $(document).on('click', '.es-image__remove', function(e) {
            e.preventDefault();
            var $container = $(this).closest('.es-image');
            $container.find('.es-image__input').val('');
            $container.find('.es-image__preview').html('<span class="es-image__placeholder">بدون تصویر</span>');
            markDirty();
        });

        // 7. Repeaters (Add / Remove / Sort)
        $(document).on('click', '.es-repeater__add', function(e) {
            e.preventDefault();
            var key = $(this).data('key');
            var $repeater = $('#es-repeater-' + key);
            var $rows = $repeater.find('.es-repeater__rows');
            var $template = $repeater.find('.es-repeater__template').html();

            var newIndex = new Date().getTime();
            var html = $template.replace(/__INDEX__/g, newIndex);

            $rows.append(html);
            markDirty();
        });

        $(document).on('click', '.es-repeater__delete', function(e) {
            e.preventDefault();
            if (confirm('آیا از حذف این ردیف اطمینان دارید؟')) {
                $(this).closest('.es-repeater__row').remove();
                markDirty();
            }
        });

        if ($.fn.sortable) {
            $('.es-repeater__rows').sortable({
                handle: '.es-repeater__handle',
                axis: 'y',
                placeholder: 'es-repeater__placeholder',
                update: function() {
                    markDirty();
                }
            });
        }

        // 8. AJAX Form Save
        $form.on('submit', function(e) {
            e.preventDefault();

            var $btn = $('.es-save-btn');
            var origText = $btn.text();

            $btn.prop('disabled', true).text('در حال ذخیره‌سازی...');
            $status.html('<span class="spinner is-active" style="float:none;margin:0 4px;"></span> در حال ارتباط با سرور...');

            var formData = $form.serialize();

            $.post(ajaxurl, formData)
                .done(function(res) {
                    if (res && res.success) {
                        isDirty = false;
                        $status.removeClass('is-unsaved').html('<span class="dashicons dashicons-yes" style="color:#047857;"></span> تمام تغییرات ذخیره شد ✓');
                        setTimeout(function() {
                            $status.fadeOut(300, function() {
                                $(this).text('').show();
                            });
                        }, 4000);
                    } else {
                        var msg = (res && res.data && res.data.message) ? res.data.message : 'خطا در ذخیره‌سازی اطلاعات';
                        $status.addClass('is-unsaved').html('<span class="dashicons dashicons-warning" style="color:#dc2626;"></span> ' + msg);
                    }
                })
                .fail(function() {
                    $status.addClass('is-unsaved').html('<span class="dashicons dashicons-warning" style="color:#dc2626;"></span> خطای ارتباط با سرور.');
                })
                .always(function() {
                    $btn.prop('disabled', false).text(origText);
                });
        });

    });
})(jQuery);
