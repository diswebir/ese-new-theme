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
                $status.addClass('is-unsaved').html('<span class="es-save-bar__dot"></span><span class="dashicons dashicons-warning"></span><span class="es-save-bar__status-text">تغییرات ذخیره‌نشده دارید.</span>');
            }
        }

        // Detect any field change (excluding search filter input)
        $form.on('input change', 'input, textarea, select', function() {
            if ($(this).is('#es-options-search-input')) {
                return;
            }
            markDirty();
        });

        // Warn before leaving page if there are unsaved changes
        $(window).on('beforeunload', function() {
            if (isDirty) {
                return 'شما تغییرات ذخیره‌نشده دارید. آیا مطمئنید که می‌خواهید صفحه را ترک کنید؟';
            }
        });

        // 1. Tab Switching
        $('.es-options-tab-link').on('click', function(e) {
            e.preventDefault();
            var targetTab = $(this).data('tab');

            $('.es-options-tab-link').removeClass('is-active');
            $(this).addClass('is-active');

            $('.es-tab-pane').removeClass('is-active');
            $('#es-tab-' + targetTab).addClass('is-active');

            // Reset search filter so new tab displays all fields
            $('#es-options-search-input').val('');
            $('.es-field').show();
            $('.es-panel').show();
            $('.es-no-search-results').remove();
            $('.es-segmented-bar').show();

            // Restore subpanel state for this tab
            var $targetPane = $('#es-tab-' + targetTab);
            var activeSubId = $targetPane.find('.es-pill-btn.is-active').data('subpanel');
            if (activeSubId) {
                $targetPane.find('.es-subpanel').removeClass('is-active').addClass('is-hidden');
                $targetPane.find('.es-subpanel[data-subpanel-id="' + activeSubId + '"]').removeClass('is-hidden').addClass('is-active');
            }

            // Store active tab in localStorage
            if (window.localStorage) {
                localStorage.setItem('es_active_admin_tab', targetTab);
            }
        });

        // 1.1 Sticky Segmented Pill Sub-Tabs Switching (Option 1)
        $(document).on('click', '.es-pill-btn', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var targetSubId = $btn.data('subpanel');
            var $bar = $btn.closest('.es-segmented-bar');
            var $tabPane = $btn.closest('.es-tab-pane');

            $bar.find('.es-pill-btn').removeClass('is-active').attr('aria-selected', 'false');
            $btn.addClass('is-active').attr('aria-selected', 'true');

            $tabPane.find('.es-subpanel').removeClass('is-active').addClass('is-hidden');
            $tabPane.find('.es-subpanel[data-subpanel-id="' + targetSubId + '"]').removeClass('is-hidden').addClass('is-active');

            // Save active subpanel in localStorage
            var currentTab = $tabPane.attr('id').replace('es-tab-', '');
            if (window.localStorage) {
                localStorage.setItem('es_active_subpanel_' + currentTab, targetSubId);
            }
        });

        // Restore active subpanels per tab on load
        $('.es-tab-pane').each(function() {
            var $pane = $(this);
            var tabName = $pane.attr('id').replace('es-tab-', '');
            if (window.localStorage) {
                var savedSub = localStorage.getItem('es_active_subpanel_' + tabName);
                if (savedSub && $pane.find('.es-pill-btn[data-subpanel="' + savedSub + '"]').length) {
                    $pane.find('.es-pill-btn[data-subpanel="' + savedSub + '"]').trigger('click');
                }
            }
        });

        // Restore active tab: URL query param ?tab= takes precedence over localStorage
        var activeTabSet = false;
        if (window.location && window.location.search) {
            try {
                var urlParams = new URLSearchParams(window.location.search);
                var urlTab = urlParams.get('tab');
                if (urlTab && $('#es-tab-' + urlTab).length) {
                    $('.es-options-tab-link[data-tab="' + urlTab + '"]').trigger('click');
                    activeTabSet = true;
                }
            } catch (err) {
                // Fallback for older browsers
            }
        }
        if (!activeTabSet && window.localStorage) {
            var savedTab = localStorage.getItem('es_active_admin_tab');
            if (savedTab && $('#es-tab-' + savedTab).length) {
                $('.es-options-tab-link[data-tab="' + savedTab + '"]').trigger('click');
            }
        }

        // 2. Real-time Search Filter & Prevent Form Submission on Enter
        $('#es-options-search-input').on('keydown', function(e) {
            if (e.key === 'Enter' || e.keyCode === 13) {
                e.preventDefault();
                return false;
            }
        });

        $('#es-options-search-input').on('input search', function() {
            var query = $(this).val().trim().toLowerCase();
            $('.es-no-search-results').remove();

            if (!query) {
                $('.es-field').show();
                $('.es-panel').show();
                $('.es-segmented-bar').show();
                // Restore active tab
                var activeTab = $('.es-options-tab-link.is-active').data('tab');
                $('.es-tab-pane').removeClass('is-active');
                var $activePane = $('#es-tab-' + activeTab).addClass('is-active');

                // Restore active subpanel
                var activeSubId = $activePane.find('.es-pill-btn.is-active').data('subpanel');
                if (activeSubId) {
                    $activePane.find('.es-subpanel').removeClass('is-active').addClass('is-hidden');
                    $activePane.find('.es-subpanel[data-subpanel-id="' + activeSubId + '"]').removeClass('is-hidden').addClass('is-active');
                }
                return;
            }

            // In search mode, show all panes and filter fields
            $('.es-tab-pane').addClass('is-active');
            $('.es-segmented-bar').hide();
            $('.es-subpanel').removeClass('is-hidden is-active');

            var totalMatched = 0;
            $('.es-field').each(function() {
                var searchData = $(this).data('search') || '';
                if (searchData.indexOf(query) !== -1) {
                    $(this).show();
                    totalMatched++;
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

            if (totalMatched === 0) {
                $('.es-options-main').append('<div class="es-no-search-results" style="padding:40px 20px;text-align:center;color:#64748b;font-weight:700;"><span class="dashicons dashicons-search" style="font-size:32px;width:32px;height:32px;margin-bottom:8px;color:#94a3b8;display:block;margin:0 auto 8px;"></span>هیچ گزینه‌ای مطابق با عبارت جستجو یافت نشد.</div>');
            }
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

        // 6. WordPress Media Library Image Picker (Singleton pattern - Fix BUG-PERF-15)
        var sharedMediaFrame = null;
        $(document).on('click', '.es-image__pick, .es-image__preview', function(e) {
            e.preventDefault();
            var $container = $(this).closest('.es-image');
            var $input = $container.find('.es-image__input');
            var $preview = $container.find('.es-image__preview');

            if (sharedMediaFrame) {
                sharedMediaFrame.off('select');
            } else {
                sharedMediaFrame = wp.media({
                    title: 'انتخاب تصویر',
                    button: { text: 'استفاده از این تصویر' },
                    multiple: false
                });
            }

            sharedMediaFrame.on('select', function() {
                var attachment = sharedMediaFrame.state().get('selection').first().toJSON();
                if (attachment && attachment.url) {
                    $input.val(attachment.url);
                    $preview.addClass('has-image').html('<img src="' + attachment.url + '" class="es-image__img" alt="" />');
                    markDirty();
                }
            });

            sharedMediaFrame.open();
        });

        $(document).on('click', '.es-image__remove', function(e) {
            e.preventDefault();
            var $container = $(this).closest('.es-image');
            $container.find('.es-image__input').val('');
            $container.find('.es-image__preview').removeClass('has-image').html('<div class="es-image__empty"><span class="dashicons dashicons-cloud-upload"></span><span class="es-image__placeholder">انتخاب تصویر</span></div>');
            markDirty();
        });

        // Live preview sync when pasting or manually typing image URL
        $(document).on('input change blur', '.es-image__input', function() {
            var url = $(this).val().trim();
            var $container = $(this).closest('.es-image');
            var $preview = $container.find('.es-image__preview');
            if (url) {
                $preview.addClass('has-image').html('<img src="' + url + '" class="es-image__img" alt="" />');
            } else {
                $preview.removeClass('has-image').html('<div class="es-image__empty"><span class="dashicons dashicons-cloud-upload"></span><span class="es-image__placeholder">انتخاب تصویر</span></div>');
            }
        });

        // 7. Repeaters (Add / Remove / Sort)
        function reindexRepeaterRows($repeater) {
            $repeater.find('.es-repeater__row').each(function(i) {
                $(this).find('.es-repeater__row-title').text('ردیف #' + (i + 1));
            });
        }

        $(document).on('click', '.es-repeater__add', function(e) {
            e.preventDefault();
            var key = $(this).data('key');
            var $repeater = $('#es-repeater-' + key);
            var $rows = $repeater.find('.es-repeater__rows');
            var templateEl = $repeater.find('.es-repeater__template')[0];
            var templateHtml = templateEl ? (templateEl.innerHTML || $(templateEl).html() || '') : '';

            var newIndex = new Date().getTime();
            var html = templateHtml.replace(/__INDEX__/g, newIndex);

            $rows.append(html);
            reindexRepeaterRows($repeater);
            if ($.fn.sortable && $rows.data('ui-sortable')) {
                $rows.sortable('refresh');
            }
            markDirty();
        });

        $(document).on('click', '.es-repeater__delete', function(e) {
            e.preventDefault();
            if (confirm('آیا از حذف این ردیف اطمینان دارید؟')) {
                var $repeater = $(this).closest('.es-repeater');
                $(this).closest('.es-repeater__row').remove();
                reindexRepeaterRows($repeater);
                markDirty();
            }
        });

        if ($.fn.sortable) {
            $('.es-repeater__rows').sortable({
                handle: '.es-repeater__handle',
                axis: 'y',
                placeholder: 'es-repeater__placeholder',
                update: function() {
                    var $repeater = $(this).closest('.es-repeater');
                    reindexRepeaterRows($repeater);
                    markDirty();
                }
            });
        }

        // 8. Keyboard Shortcut Ctrl+S / Cmd+S to Save Options (Fix BUG-OPT-54)
        $(document).on('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.keyCode === 83)) {
                e.preventDefault();
                $form.trigger('submit');
            }
        });

        // 9. AJAX Form Save
        $form.on('submit', function(e) {
            e.preventDefault();

            var $btn = $('.es-save-btn');
            var origHtml = $btn.html();

            $btn.prop('disabled', true).html('<span class="spinner is-active" style="float:none;margin:0 4px;visibility:visible;"></span> در حال ذخیره‌سازی...');
            $status.html('<span class="spinner is-active" style="float:none;margin:0 4px;visibility:visible;"></span> در حال ارتباط با سرور...');

            var formData = $form.serialize();

            $.post(ajaxurl, formData)
                .done(function(res) {
                    if (res && res.success) {
                        isDirty = false;
                        $status.removeClass('is-unsaved').html('<span class="es-save-bar__dot"></span><span class="dashicons dashicons-yes" style="color:#047857;"></span><span class="es-save-bar__status-text">تمام تغییرات ذخیره شد ✓</span>');
                        setTimeout(function() {
                            $status.fadeOut(300, function() {
                                $(this).html('<span class="es-save-bar__dot"></span><span class="dashicons dashicons-yes" style="color:#047857;"></span><span class="es-save-bar__status-text">تمامی تغییرات با دیتابیس همگام است.</span>').fadeIn(200);
                            });
                        }, 4000);
                    } else {
                        var msg = (res && res.data && res.data.message) ? res.data.message : 'خطا در ذخیره‌سازی اطلاعات';
                        $status.addClass('is-unsaved').html('<span class="es-save-bar__dot"></span><span class="dashicons dashicons-warning" style="color:#dc2626;"></span><span class="es-save-bar__status-text">' + msg + '</span>');
                    }
                })
                .fail(function() {
                    $status.addClass('is-unsaved').html('<span class="dashicons dashicons-warning" style="color:#dc2626;"></span> خطای ارتباط با سرور.');
                })
                .always(function() {
                    $btn.prop('disabled', false).html(origHtml);
                });
        });

        // 10. Admin Test SMS Dispatch
        $('#ese-btn-test-sms').on('click', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $result = $('#ese-test-sms-result');
            var testMobile = $('input[name="es_options[sms_test_mobile]"]').val();
            var patternCode = $('input[name="es_options[sms_pattern_code]"]').val();
            var nonce = $('input[name="es_nonce"]').val();

            var origHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner is-active" style="float:none;margin:0 4px;visibility:visible;"></span> در حال ارسال...');
            $result.hide().empty();

            $.post(ajaxurl, {
                action: 'ese_sms_test',
                nonce: nonce,
                mobile: testMobile,
                pattern_code: patternCode
            })
            .done(function(res) {
                if (res && res.success) {
                    $result.css({
                        'background': '#ecfdf5',
                        'color': '#065f46',
                        'border': '1px solid #a7f3d0'
                    }).html('<span class="dashicons dashicons-yes" style="vertical-align:middle;margin-left:4px;"></span> ' + res.data.message).fadeIn(200);
                    // Also refresh credit badge if present
                    $('#ese-btn-check-credit').trigger('click');
                } else {
                    var err = (res && res.data && res.data.message) ? res.data.message : 'خطا در ارسال پیامک آزمایشی.';
                    $result.css({
                        'background': '#fef2f2',
                        'color': '#991b1b',
                        'border': '1px solid #fecaca'
                    }).html('<span class="dashicons dashicons-warning" style="vertical-align:middle;margin-left:4px;"></span> ' + err).fadeIn(200);
                }
            })
            .fail(function() {
                $result.css({
                    'background': '#fef2f2',
                    'color': '#991b1b',
                    'border': '1px solid #fecaca'
                }).html('<span class="dashicons dashicons-warning" style="vertical-align:middle;margin-left:4px;"></span> خطای ارتباط با سرور وردپرس.').fadeIn(200);
            })
            .always(function() {
                $btn.prop('disabled', false).html(origHtml);
            });
        });

        // 11. Live Credit Balance Check
        $('#ese-btn-check-credit').on('click', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $badge = $('#ese-live-credit-val');
            var nonce = $('input[name="es_nonce"]').val();

            var origHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner is-active" style="float:none;margin:0 4px;visibility:visible;"></span> در حال استعلام...');
            $badge.text('در حال دریافت...');

            $.post(ajaxurl, {
                action: 'ese_sms_get_credit',
                nonce: nonce
            })
            .done(function(res) {
                if (res && res.success && res.data) {
                    $badge.text(res.data.formatted);
                    $('#ese-sms-gateway-status').html('● وب‌سرویس متصل').css({
                        'background': '#dcfce7',
                        'color': '#166534'
                    });
                } else {
                    var err = (res && res.data && res.data.message) ? res.data.message : 'ناموفق';
                    $badge.text(err);
                    $('#ese-sms-gateway-status').html('▲ خطای اتصال').css({
                        'background': '#fee2e2',
                        'color': '#991b1b'
                    });
                }
            })
            .fail(function() {
                $badge.text('خطای سرور');
            })
            .always(function() {
                $btn.prop('disabled', false).html(origHtml);
            });
        });

        // 12. Clear SMS Audit Logs
        $('#ese-btn-clear-sms-logs').on('click', function(e) {
            e.preventDefault();
            if (!confirm('آیا مطمئن هستید که می‌خواهید تمام لاگ‌های ثبت‌شده پیامک را پاک کنید؟')) {
                return;
            }

            var $btn = $(this);
            var nonce = $('input[name="es_nonce"]').val();
            $btn.prop('disabled', true).text('در حال پاکسازی...');

            $.post(ajaxurl, {
                action: 'ese_sms_clear_logs',
                nonce: nonce
            })
            .done(function(res) {
                if (res && res.success) {
                    $('#ese-sms-logs-table').fadeOut(200, function() {
                        $(this).after('<p id="ese-no-sms-logs" style="font-size:12px;color:#64748b;">تاریخچه لاگ‌ها با موفقیت پاکسازی شد.</p>').remove();
                    });
                } else {
                    alert('خطا در پاکسازی لاگ‌ها.');
                }
            })
            .always(function() {
                $btn.prop('disabled', false).html('<span class="dashicons dashicons-trash" style="vertical-align:middle;"></span> پاکسازی تاریخچه لاگ‌ها');
            });
        });

        // 13. Dynamic Conditional Visibility for SMS Layout Styles
        function updateSmsStyleConditionalFields(animate) {
            var $styleSelect = $('select[name="es_options[sms_login_style]"]');
            if (!$styleSelect.length) {
                return;
            }
            var selectedStyle = $styleSelect.val() || 'style-modern-card';

            var style1Fields = [
                'sms_style1_badge',
                'sms_style1_footer_note',
                'sms_style1_show_guarantee'
            ];

            var style2Fields = [
                'sms_split_image',
                'sms_split_quote',
                'sms_split_author',
                'sms_split_stat1',
                'sms_split_stat2'
            ];

            var style3Fields = [
                'sms_style3_header_tagline',
                'sms_style3_trust1',
                'sms_style3_trust2',
                'sms_style3_trust3'
            ];

            function toggleGroup(fields, show) {
                fields.forEach(function(fieldName) {
                    var $field = $('.es-field[data-field="' + fieldName + '"]');
                    if (!$field.length) return;
                    if (show) {
                        if (animate) {
                            $field.stop(true, true).slideDown(200);
                        } else {
                            $field.show();
                        }
                    } else {
                        if (animate) {
                            $field.stop(true, true).slideUp(200);
                        } else {
                            $field.hide();
                        }
                    }
                });
            }

            toggleGroup(style1Fields, selectedStyle === 'style-modern-card');
            toggleGroup(style2Fields, selectedStyle === 'style-split-editorial');
            toggleGroup(style3Fields, selectedStyle === 'style-brand-banner' || selectedStyle === 'style-cyber-dark');
        }

        // Bind change event
        $form.on('change', 'select[name="es_options[sms_login_style]"]', function() {
            updateSmsStyleConditionalFields(true);
        });

        // Initial setup on document ready
        updateSmsStyleConditionalFields(false);

        // 14. Emergency Bypass Link Generator & One-Click Copy
        $form.on('input change', 'input[name="es_options[sms_emergency_key]"]', function() {
            var keyVal = $(this).val().trim();
            var $linkInput = $('#ese-emergency-link-input');
            if ($linkInput.length) {
                var currentUrl = $linkInput.val();
                var baseUrl = currentUrl.split('?')[0];
                $linkInput.val(baseUrl + '?emergency_key=' + encodeURIComponent(keyVal));
            }
        });

        $(document).on('click', '#ese-btn-copy-emergency', function(e) {
            e.preventDefault();
            var $input = $('#ese-emergency-link-input');
            var url = $input.val();
            var $btn = $(this);
            var $text = $btn.find('.ese-copy-text');

            function showCopied() {
                $text.text('کپی شد! ✓');
                $btn.addClass('button-primary');
                setTimeout(function() {
                    $text.text('کپی لینک');
                    $btn.removeClass('button-primary');
                }, 2000);
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(showCopied).catch(function() {
                    $input.select();
                    document.execCommand('copy');
                    showCopied();
                });
            } else {
                $input.select();
                document.execCommand('copy');
                showCopied();
            }
        });

    });
})(jQuery);
