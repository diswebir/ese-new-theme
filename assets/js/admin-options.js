/**
 * Erfan Sanat Theme Options Admin Script.
 * Handles tab navigation, real-time field search, sortables, repeaters,
 * image & video media pickers, Reset/Export/Import, and AJAX saving.
 */

(function($) {
    'use strict';

    $(document).ready(function() {

        var $form = $('#es-theme-options-form');
        var $status = $('.es-save-bar__status');
        var isDirty = false;
        var statusTimer = null;

        function setStatus(type, text) {
            if (statusTimer) {
                clearTimeout(statusTimer);
                statusTimer = null;
            }
            $status.empty();
            $status.append($('<span class="es-save-bar__dot"></span>'));

            if (type === 'unsaved') {
                $status.addClass('is-unsaved')
                    .append($('<span class="dashicons dashicons-warning"></span>'))
                    .append($('<span class="es-save-bar__status-text"></span>').text(text));
            } else if (type === 'error') {
                $status.addClass('is-unsaved')
                    .append($('<span class="dashicons dashicons-warning" style="color:#dc2626;"></span>'))
                    .append($('<span class="es-save-bar__status-text"></span>').text(text));
            } else if (type === 'saving') {
                $status.removeClass('is-unsaved')
                    .append($('<span class="spinner is-active" style="float:none;margin:0 4px;visibility:visible;"></span>'))
                    .append($('<span class="es-save-bar__status-text"></span>').text(text));
            } else {
                $status.removeClass('is-unsaved')
                    .append($('<span class="dashicons dashicons-yes" style="color:#047857;"></span>'))
                    .append($('<span class="es-save-bar__status-text"></span>').text(text));
            }
        }

        function markDirty() {
            if (statusTimer) {
                clearTimeout(statusTimer);
                statusTimer = null;
            }
            if (!isDirty) {
                isDirty = true;
                setStatus('unsaved', 'تغییرات ذخیره‌نشده دارید.');
            }
        }

        $form.on('input change', 'input, textarea, select', function() {
            if ($(this).is('#es-import-file-input')) {
                return;
            }
            // ADM-20: the font-upload widgets are separate AJAX actions, not
            // unsaved option changes, so typing there must not dirty the form.
            if ($(this).closest('.es-font-studio, #es-font-upload-form, .es-font-upload-panel, #es-theme-updater').length) {
                return;
            }
            markDirty();
        });

        $(window).on('beforeunload', function() {
            if (isDirty) {
                return 'شما تغییرات ذخیره‌نشده دارید. آیا مطمئنید که می‌خواهید صفحه را ترک کنید؟';
            }
        });

        var $sidebar = $('#es-options-sidebar');
        var $mobileToggle = $('#es-mobile-nav-toggle');
        var $breadcrumb = $('#es-panel-breadcrumb');

        function setMobileSidebarOpen(open) {
            if (!$sidebar.length) return;
            $sidebar.toggleClass('is-mobile-open', !!open);
            $mobileToggle.attr('aria-expanded', open ? 'true' : 'false');
        }

        function findNavItemForTab(tabKey) {
            if (!tabKey) return $();
            var $matched = $('.es-options-nav-item').filter(function() {
                var tabsAttr = String($(this).attr('data-tabs') || '');
                if (!tabsAttr) return false;
                var list = tabsAttr.split(',');
                return list.indexOf(tabKey) !== -1;
            }).first();
            if ($matched.length) {
                return $matched;
            }
            return $('.es-options-nav-item[data-nav="' + tabKey + '"]').first();
        }

        function setNavItemExpanded($navItem, expanded) {
            if (!$navItem || !$navItem.length || !$navItem.hasClass('is-has-children')) return;
            var $link = $navItem.children('.es-options-tab-link');
            var $wrap = $navItem.children('.es-options-submenu-wrap');
            $navItem.toggleClass('is-open', !!expanded);
            $link.attr('aria-expanded', expanded ? 'true' : 'false');
            $wrap.toggleClass('is-open', !!expanded).attr('aria-hidden', expanded ? 'false' : 'true').prop('inert', !expanded);
        }

        function collapseOtherNavItems($keepNavItem) {
            $('.es-options-nav-item.is-has-children.is-open').each(function() {
                var $item = $(this);
                if ($keepNavItem && $keepNavItem.length && $item[0] === $keepNavItem[0]) {
                    return;
                }
                setNavItemExpanded($item, false);
            });
        }

        function updateNavCounts() {
            $('.es-options-nav-item.is-has-children').each(function() {
                var $navItem = $(this);
                var enabledCount = $navItem.find('.es-options-subtab-link').not('.is-section-disabled').length;
                $navItem.find('.es-options-tab-link__count').text(String(enabledCount));

                $navItem.find('.es-options-submenu__divider').each(function() {
                    var $div = $(this);
                    var hasVisibleAfter = $div.nextUntil('.es-options-submenu__divider').filter('.es-options-submenu__item').not('.is-section-disabled').length > 0;
                    $div.toggleClass('is-section-disabled', !hasVisibleAfter);
                });
            });
        }

        function scrollNavItemIntoView($navItem, $subBtn) {
            var $scrollContainer = $sidebar.find('.es-options-nav');
            if (!$scrollContainer.length) return;
            var containerEl = $scrollContainer[0];
            if (!containerEl || containerEl.scrollHeight <= containerEl.clientHeight) return;

            var $target = ($subBtn && $subBtn.length && $subBtn.is(':visible')) ? $subBtn : $navItem;
            if (!$target || !$target.length) return;

            var targetEl = $target[0];
            var containerRect = containerEl.getBoundingClientRect();
            var targetRect = targetEl.getBoundingClientRect();
            var pad = 16;

            if (targetRect.top < containerRect.top + pad) {
                containerEl.scrollTo({
                    top: Math.max(0, containerEl.scrollTop + (targetRect.top - containerRect.top) - pad),
                    behavior: 'smooth'
                });
            } else if (targetRect.bottom > containerRect.bottom - pad) {
                containerEl.scrollTo({
                    top: containerEl.scrollTop + (targetRect.bottom - containerRect.bottom) + pad,
                    behavior: 'smooth'
                });
            }
        }

        function updateBreadcrumb($navItem, $subBtn, $pane) {
            if (!$breadcrumb.length) return;
            var parentLabel = $navItem && $navItem.length
                ? $.trim($navItem.children('.es-options-tab-link').find('.es-options-tab-link__label').text())
                : '';
            var iconClass = 'dashicons-admin-generic';
            if ($navItem && $navItem.length) {
                var $iconEl = $navItem.children('.es-options-tab-link').find('.dashicons').not('.es-options-tab-link__chevron').first();
                var rawCls = String($iconEl.attr('class') || '');
                var mIcon = rawCls.match(/dashicons-[a-z0-9-]+/);
                if (mIcon) {
                    iconClass = mIcon[0];
                }
            }
            var currentTitle = '';
            if ($subBtn && $subBtn.length) {
                var stepText = $.trim($subBtn.find('.es-options-subtab-link__step').text());
                var subText = $.trim($subBtn.find('.es-options-subtab-link__text').text());
                currentTitle = stepText ? (stepText + '. ' + subText) : subText;
            } else if ($pane && $pane.length) {
                currentTitle = $.trim($pane.find('.es-subpanel.is-active .es-panel__title').first().text());
            }

            $('#es-breadcrumb-icon').attr('class', 'dashicons ' + iconClass + ' es-panel-breadcrumb__icon');
            $('#es-breadcrumb-parent').text(parentLabel);
            if (currentTitle) {
                $('#es-breadcrumb-sep').removeClass('is-hidden');
                $('#es-breadcrumb-current').text(currentTitle).removeClass('is-hidden');
            } else {
                $('#es-breadcrumb-sep').addClass('is-hidden');
                $('#es-breadcrumb-current').text('').addClass('is-hidden');
            }

            var enabledSiblings = ($navItem && $navItem.length)
                ? $navItem.find('.es-options-subtab-link').not('.is-section-disabled').length
                : 0;
            $('#es-breadcrumb-nav').toggleClass('is-hidden', enabledSiblings <= 1);
        }

        function ensureValidActiveSubpanel($pane) {
            if (!$pane || !$pane.length) return '';
            var tabSlug = String($pane.attr('id') || '').replace('es-tab-', '');
            var $emptyNotice = $pane.find('.es-empty-sections-notice');
            var $allSubBtns = $('.es-options-subtab-link[data-tab="' + tabSlug + '"]');
            var $enabledSubBtns = $allSubBtns.not('.is-section-disabled');
            var $allPanels = $pane.find('.es-subpanel');
            var $enabledPanels = $allPanels.not('.is-section-disabled');

            if ($allPanels.length > 0 && $enabledPanels.length === 0) {
                $allSubBtns.removeClass('is-active').attr('aria-current', 'false');
                $allPanels.removeClass('is-active').addClass('is-hidden');
                $emptyNotice.removeClass('is-hidden');
                return '';
            }

            $emptyNotice.addClass('is-hidden');

            var activeSubId = '';
            if ($enabledSubBtns.length > 0) {
                var $activeBtn = $enabledSubBtns.filter('.is-active').first();
                if (!$activeBtn.length) {
                    $activeBtn = $enabledSubBtns.first();
                }
                activeSubId = String($activeBtn.data('subpanel') || '');
                $allSubBtns.removeClass('is-active').attr('aria-current', 'false');
                $activeBtn.addClass('is-active');
                if ($pane.hasClass('is-active')) {
                    $activeBtn.attr('aria-current', 'page');
                }

                $allPanels.removeClass('is-active').addClass('is-hidden');
                $pane.find('.es-subpanel[data-subpanel-id="' + activeSubId + '"]').not('.is-section-disabled').removeClass('is-hidden').addClass('is-active');

                if (tabSlug) {
                    storageSet('es_active_subpanel_' + tabSlug, activeSubId);
                }
            } else if ($enabledPanels.length > 0) {
                var $firstPanel = $enabledPanels.first();
                activeSubId = String($firstPanel.attr('data-subpanel-id') || '');
                $allPanels.removeClass('is-active').addClass('is-hidden');
                $firstPanel.removeClass('is-hidden').addClass('is-active');
            }
            return activeSubId;
        }

        function storageGet(key) {
            try {
                return window.localStorage ? window.localStorage.getItem(key) : null;
            } catch (err) {
                return null;
            }
        }

        function storageSet(key, value) {
            try {
                if (window.localStorage) {
                    window.localStorage.setItem(key, value);
                }
            } catch (err) {}
        }

        function activateSection(tabKey, subpanelId, opts) {
            opts = opts || {};
            var $targetPane = $('#es-tab-' + tabKey);
            if (!$targetPane.length) return;

            var $navItem = findNavItemForTab(tabKey);
            var navId = $navItem.length ? String($navItem.attr('data-nav') || tabKey) : tabKey;

            // Accordion: close other open menus and expand the active parent.
            collapseOtherNavItems($navItem);
            if ($navItem.length && $navItem.hasClass('is-has-children') && opts.expand !== false) {
                setNavItemExpanded($navItem, true);
            }

            // Mark active parent link & nav item.
            $('.es-options-nav-item').removeClass('is-active');
            $('.es-options-tab-link').removeClass('is-active').attr('aria-current', 'false');
            if ($navItem.length) {
                $navItem.addClass('is-active');
                var $parentLink = $navItem.children('.es-options-tab-link').addClass('is-active');
                if (!$navItem.hasClass('is-has-children')) {
                    $parentLink.attr('aria-current', 'page');
                }
            }

            // Activate tab pane.
            $('.es-tab-pane').removeClass('is-active');
            $targetPane.addClass('is-active');

            // Resolve subpanel within tabKey.
            var $tabSubBtns = $('.es-options-subtab-link[data-tab="' + tabKey + '"]').not('.is-section-disabled');
            var $chosenBtn = $();
            if (subpanelId) {
                $chosenBtn = $tabSubBtns.filter('[data-subpanel="' + subpanelId + '"]').first();
            }
            if (!$chosenBtn.length && !opts.ignoreSavedSub) {
                var savedSub = storageGet('es_active_subpanel_' + tabKey);
                if (savedSub) {
                    $chosenBtn = $tabSubBtns.filter('[data-subpanel="' + savedSub + '"]').first();
                }
            }
            if (!$chosenBtn.length) {
                $chosenBtn = $tabSubBtns.first();
            }

            // Clear active subtab highlight across entire sidebar, then highlight chosen subtab.
            $('.es-options-subtab-link').removeClass('is-active').attr('aria-current', 'false');
            var resolvedSubId = '';
            var $activeSubpanel = $();
            if ($chosenBtn.length) {
                resolvedSubId = String($chosenBtn.data('subpanel') || '');
                $chosenBtn.addClass('is-active').attr('aria-current', 'page');
                $targetPane.find('.es-subpanel').removeClass('is-active').addClass('is-hidden');
                $activeSubpanel = $targetPane.find('.es-subpanel[data-subpanel-id="' + resolvedSubId + '"]').not('.is-section-disabled').removeClass('is-hidden').addClass('is-active');
                $targetPane.find('.es-empty-sections-notice').addClass('is-hidden');
            } else {
                resolvedSubId = ensureValidActiveSubpanel($targetPane);
                $activeSubpanel = $targetPane.find('.es-subpanel.is-active');
            }

            initSortablesIn($activeSubpanel.length ? $activeSubpanel : $targetPane);

            $('#es-active-tab-input').val(tabKey);
            $('#es-active-subpanel-input').val(resolvedSubId);

            updateBreadcrumb($navItem, $chosenBtn, $targetPane);
            if (opts.scrollIntoView !== false) {
                setTimeout(function() {
                    scrollNavItemIntoView($navItem, $chosenBtn);
                }, 140);
            }

            storageSet('es_active_admin_tab', tabKey);
            if (resolvedSubId) {
                storageSet('es_active_subpanel_' + tabKey, resolvedSubId);
                storageSet('es_active_nav_child_' + navId, tabKey + '::' + resolvedSubId);
            }

            if (opts.closeMobile !== false) {
                setMobileSidebarOpen(false);
            }
        }

        function syncFieldDependencies() {
            $form.find('[data-depends-field], [data-depends-values]').each(function() {
                var $field = $(this);
                var rawDeps = String($field.attr('data-depends-field') || '');
                var rawValDeps = String($field.attr('data-depends-values') || '');
                var allActive = true;

                if (rawDeps) {
                    var deps = rawDeps.split(',');
                    for (var i = 0; i < deps.length; i++) {
                        var depKey = $.trim(deps[i]);
                        if (!depKey) continue;
                        var $toggle = $form.find('input[type="checkbox"][name="es_options[' + depKey + ']"]');
                        if ($toggle.length && !$toggle.is(':checked')) {
                            allActive = false;
                            break;
                        }
                    }
                }

                if (allActive && rawValDeps) {
                    try {
                        var valMap = JSON.parse(rawValDeps);
                        if (valMap && typeof valMap === 'object') {
                            Object.keys(valMap).forEach(function(depKey) {
                                if (!allActive) return;
                                var expectedList = Array.isArray(valMap[depKey]) ? valMap[depKey] : [valMap[depKey]];
                                var $ctrl = $form.find('[name="es_options[' + depKey + ']"]');
                                if (!$ctrl.length) return;
                                var currentVal = '';
                                if ($ctrl.is(':radio')) {
                                    currentVal = String($ctrl.filter(':checked').val() || '');
                                } else if ($ctrl.is(':checkbox')) {
                                    currentVal = $ctrl.is(':checked') ? '1' : '0';
                                } else {
                                    currentVal = String($ctrl.val() || '');
                                }
                                if (expectedList.map(String).indexOf(currentVal) === -1) {
                                    allActive = false;
                                }
                            });
                        }
                    } catch (err) {
                        // Ignore invalid JSON metadata
                    }
                }

                if (allActive) {
                    $field.removeClass('es-field--hidden');
                } else {
                    $field.addClass('es-field--hidden');
                }
            });
        }

        syncFieldDependencies();

        $form.on('change', '.es-switch input[type="checkbox"], .es-field select, .es-field input[type="radio"]', function() {
            syncFieldDependencies();
        });

        function syncSectionDependencyVisibility(toggleKey, isEnabled) {
            if (!toggleKey) return;
            var $targets = $('[data-depends-toggle="' + toggleKey + '"]');
            if (!$targets.length) return;

            var affectedTabs = [];
            $targets.each(function() {
                var $el = $(this);
                if (isEnabled) {
                    $el.removeClass('is-section-disabled');
                } else {
                    $el.addClass('is-section-disabled').removeClass('is-active');
                    if ($el.hasClass('es-options-subtab-link')) {
                        $el.attr('aria-current', 'false');
                    }
                    if ($el.hasClass('es-subpanel')) {
                        $el.addClass('is-hidden');
                    }
                }

                var tabSlug = '';
                if ($el.attr('data-tab')) {
                    tabSlug = String($el.attr('data-tab'));
                } else {
                    var $paneEl = $el.closest('.es-tab-pane');
                    if ($paneEl.length) {
                        tabSlug = String($paneEl.attr('id') || '').replace('es-tab-', '');
                    }
                }
                if (tabSlug && affectedTabs.indexOf(tabSlug) === -1) {
                    affectedTabs.push(tabSlug);
                }
            });

            updateNavCounts();

            affectedTabs.forEach(function(tabSlug) {
                var $pane = $('#es-tab-' + tabSlug);
                if ($pane.length) {
                    var newSubId = ensureValidActiveSubpanel($pane);
                    if ($pane.hasClass('is-active')) {
                        var $navItem = findNavItemForTab(tabSlug);
                        var $subBtn = newSubId
                            ? $('.es-options-subtab-link[data-tab="' + tabSlug + '"][data-subpanel="' + newSubId + '"]').not('.is-section-disabled').first()
                            : $();
                        $('#es-active-subpanel-input').val(newSubId);
                        updateBreadcrumb($navItem, $subBtn, $pane);
                    }
                }
            });
        }

        // 1. Sidebar Accordion Parent Navigation
        $('.es-options-tab-link').on('click', function(e) {
            e.preventDefault();
            var $link = $(this);
            var $navItem = $link.closest('.es-options-nav-item');
            var navId = String($link.data('nav') || $link.data('tab') || '');
            var targetTab = String($link.data('tab') || '');

            if ($navItem.hasClass('is-has-children')) {
                if ($navItem.hasClass('is-active')) {
                    var nextExpanded = !$navItem.hasClass('is-open');
                    setNavItemExpanded($navItem, nextExpanded);
                    return;
                }

                var chosenTab = targetTab;
                var chosenSub = '';
                var savedPair = storageGet('es_active_nav_child_' + navId);
                if (savedPair && savedPair.indexOf('::') !== -1) {
                    var parts = savedPair.split('::');
                    if ($navItem.find('.es-options-subtab-link[data-tab="' + parts[0] + '"][data-subpanel="' + parts[1] + '"]').not('.is-section-disabled').length) {
                        chosenTab = parts[0];
                        chosenSub = parts[1];
                    }
                }
                if (!chosenSub) {
                    var $firstEnabledChild = $navItem.find('.es-options-subtab-link').not('.is-section-disabled').first();
                    if ($firstEnabledChild.length) {
                        chosenTab = String($firstEnabledChild.data('tab') || chosenTab);
                        chosenSub = String($firstEnabledChild.data('subpanel') || '');
                    }
                }

                activateSection(chosenTab, chosenSub, { closeMobile: false });
            } else {
                activateSection(targetTab, '', { closeMobile: true });
            }
        });

        // 1.1 Sidebar Accordion Submenu Navigation
        $(document).on('click', '.es-options-subtab-link', function(e) {
            e.preventDefault();
            var $btn = $(this);
            if ($btn.hasClass('is-section-disabled')) {
                return;
            }
            var targetTab = String($btn.data('tab') || '');
            var targetSubId = String($btn.data('subpanel') || '');
            if (!targetTab) return;

            activateSection(targetTab, targetSubId, { closeMobile: true });
        });

        // 1.2 Mobile Drawer Toggle
        $mobileToggle.on('click', function(e) {
            e.preventDefault();
            setMobileSidebarOpen(!$sidebar.hasClass('is-mobile-open'));
        });

        // 1.3 Breadcrumb Prev/Next Subpanel Step Buttons
        $(document).on('click', '.es-breadcrumb-step-btn', function(e) {
            e.preventDefault();
            var step = $(this).data('step') === 'prev' ? -1 : 1;
            var $activeNav = $('.es-options-nav-item.is-active').first();
            if (!$activeNav.length) return;
            var $enabledChildren = $activeNav.find('.es-options-subtab-link').not('.is-section-disabled');
            if ($enabledChildren.length <= 1) return;
            var currentIndex = $enabledChildren.index($enabledChildren.filter('.is-active').first());
            if (currentIndex < 0) currentIndex = 0;
            var nextIndex = (currentIndex + step + $enabledChildren.length) % $enabledChildren.length;
            $enabledChildren.eq(nextIndex).trigger('click');
        });

        // 1.4 Keyboard Navigation for Sidebar Accordion (RTL aware)
        function getVisibleSidebarItems() {
            var items = [];
            $('.es-options-nav-item').each(function() {
                var $navItem = $(this);
                var $link = $navItem.children('.es-options-tab-link');
                if ($link.length) {
                    items.push($link[0]);
                }
                if ($navItem.hasClass('is-open')) {
                    $navItem.find('.es-options-subtab-link').not('.is-section-disabled').each(function() {
                        items.push(this);
                    });
                }
            });
            return $(items);
        }

        $('.es-options-tabs').on('keydown', '.es-options-tab-link, .es-options-subtab-link', function(e) {
            var $current = $(this);
            var isRtl = $('html').attr('dir') === 'rtl';
            var expandKey = isRtl ? 'ArrowLeft' : 'ArrowRight';
            var collapseKey = isRtl ? 'ArrowRight' : 'ArrowLeft';

            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                var $visible = getVisibleSidebarItems();
                var idx = $visible.index($current);
                if (idx < 0) return;
                var delta = e.key === 'ArrowDown' ? 1 : -1;
                $visible.eq((idx + delta + $visible.length) % $visible.length).trigger('focus');
            } else if (e.key === 'Home' || e.key === 'End') {
                e.preventDefault();
                var $allVis = getVisibleSidebarItems();
                if ($allVis.length) {
                    $allVis.eq(e.key === 'Home' ? 0 : $allVis.length - 1).trigger('focus');
                }
            } else if (e.key === expandKey && $current.hasClass('es-options-tab-link')) {
                var $parentItem = $current.closest('.es-options-nav-item');
                if ($parentItem.hasClass('is-has-children')) {
                    e.preventDefault();
                    if (!$parentItem.hasClass('is-open')) {
                        collapseOtherNavItems($parentItem);
                        setNavItemExpanded($parentItem, true);
                    }
                    $parentItem.find('.es-options-subtab-link').not('.is-section-disabled').first().trigger('focus');
                }
            } else if (e.key === collapseKey) {
                var $ownerItem = $current.closest('.es-options-nav-item');
                if ($current.hasClass('es-options-subtab-link')) {
                    e.preventDefault();
                    $ownerItem.children('.es-options-tab-link').trigger('focus');
                } else if ($ownerItem.hasClass('is-open')) {
                    e.preventDefault();
                    setNavItemExpanded($ownerItem, false);
                }
            }
        });

        // 1.5 Jump Tab Handler
        $(document).on('click', '.es-jump-tab-btn', function(e) {
            e.preventDefault();
            var targetTab = String($(this).data('jump-tab') || '');
            var targetSub = String($(this).data('jump-subpanel') || '');
            if (targetTab) {
                activateSection(targetTab, targetSub, { ignoreSavedSub: targetSub !== '' });
            }
        });

        // 1.6 Initial State Resolution: URL (?tab= & ?subpanel=) > Hash > localStorage > Server Default
        updateNavCounts();

        var initialTab = String($('#es-active-tab-input').val() || '');
        var initialSub = String($('#es-active-subpanel-input').val() || '');
        var urlTabResolved = false;

        if (window.location && window.location.search) {
            try {
                var urlParams = new URLSearchParams(window.location.search);
                var urlTab = urlParams.get('tab');
                var urlSub = urlParams.get('subpanel') || '';
                if (urlTab && $('#es-tab-' + urlTab).length) {
                    activateSection(urlTab, urlSub, { ignoreSavedSub: urlSub !== '', closeMobile: false });
                    urlTabResolved = true;
                }
            } catch (err) {}
        }

        if (!urlTabResolved) {
            var savedTab = storageGet('es_active_admin_tab');
            if (savedTab && $('#es-tab-' + savedTab).length) {
                var savedSub = storageGet('es_active_subpanel_' + savedTab) || '';
                activateSection(savedTab, savedSub, { closeMobile: false });
            } else if (initialTab && $('#es-tab-' + initialTab).length) {
                activateSection(initialTab, initialSub, { closeMobile: false });
            }
        }

        if (window.location && window.location.hash && window.location.hash.length > 1) {
            try {
                var rawHash = window.location.hash.slice(1);
                var hashEl = document.getElementById(rawHash);
                if (hashEl) {
                    var $hashEl = $(hashEl);
                    var $hashPane = $hashEl.closest('.es-tab-pane');
                    if ($hashPane.length) {
                        var hashTabSlug = String($hashPane.attr('id') || '').replace('es-tab-', '');
                        var $hashSubpanel = $hashEl.hasClass('es-subpanel') ? $hashEl : $hashEl.closest('.es-subpanel');
                        var hashSubId = $hashSubpanel.length ? String($hashSubpanel.attr('data-subpanel-id') || '') : '';
                        if (hashTabSlug) {
                            activateSection(hashTabSlug, hashSubId, { ignoreSavedSub: hashSubId !== '', closeMobile: false });
                        }
                    }
                }
            } catch (err) {}
        }

        // 3. Sortable Sections
        function syncSortableOrder($list) {
            var $wrapper = $list.closest('.es-sortable');
            var order = [];
            $list.find('.es-sortable__item').each(function() {
                order.push($(this).data('slug'));
            });
            $wrapper.find('.es-sortable__input').val(order.join(','));
            markDirty();
        }

        // ADM-44: a keyboard path for reordering (drag was mouse-only).
        $(document).on('click', '.es-sortable__move', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $item = $btn.closest('.es-sortable__item');
            var $list = $item.parent();
            if ($btn.hasClass('es-sortable__move--up')) {
                $item.prev('.es-sortable__item').before($item);
            } else {
                $item.next('.es-sortable__item').after($item);
            }
            syncSortableOrder($list);
            $btn.trigger('focus');
        });

        function initSortablesIn($scope) {
            if (!$.fn.sortable || !$scope || !$scope.length) {
                return;
            }
            $scope.find('.es-sortable__list').each(function() {
                var $list = $(this);
                if ($list.data('esSortableInit')) {
                    return;
                }
                $list.data('esSortableInit', true).sortable({
                    handle: '.es-sortable__handle',
                    axis: 'y',
                    placeholder: 'es-sortable__placeholder',
                    update: function() {
                        syncSortableOrder($(this));
                    }
                });
            });
            $scope.find('.es-repeater__rows').each(function() {
                var $rows = $(this);
                if ($rows.data('esSortableInit')) {
                    return;
                }
                $rows.data('esSortableInit', true).sortable({
                    handle: '.es-repeater__handle',
                    axis: 'y',
                    placeholder: 'es-repeater__placeholder',
                    update: function() {
                        var $repeater = $(this).closest('.es-repeater');
                        reindexRepeaterRows($repeater);
                        markDirty();
                    }
                });
            });
        }

        // Initialize sortables lazily only for the currently visible subpanel
        initSortablesIn($('.es-tab-pane.is-active .es-subpanel.is-active'));

        $(document).on('change', '.es-sortable__toggle', function() {
            var $item = $(this).closest('.es-sortable__item');
            var isChecked = $(this).is(':checked');
            if (isChecked) {
                $item.removeClass('is-disabled');
            } else {
                $item.addClass('is-disabled');
            }
            syncSectionDependencyVisibility($(this).data('toggle-key'), isChecked);
            markDirty();
        });

        // 4. Color Picker
        $(document).on('input change', '.es-color__picker', function() {
            $(this).siblings('.es-color__text').val($(this).val());
            markDirty();
        });

        // ADM-13: accept 3-digit hex too, and show invalid input instead of
        // letting the server silently fall back to the default colour.
        function expandHex(val) {
            var short = /^#([0-9A-Fa-f])([0-9A-Fa-f])([0-9A-Fa-f])$/.exec(val);
            if (!short) {
                return '';
            }
            return ('#' + short[1] + short[1] + short[2] + short[2] + short[3] + short[3]).toLowerCase();
        }

        $(document).on('input change', '.es-color__text', function() {
            var $input = $(this);
            var val = String($input.val()).trim();

            if (/^#?[0-9A-Fa-f]{6}$/.test(val)) {
                if (val.charAt(0) !== '#') {
                    val = '#' + val;
                    $input.val(val);
                }
                $input.siblings('.es-color__picker').val(val.toLowerCase());
                $input.removeClass('is-invalid').removeAttr('aria-invalid');
            } else if (expandHex(val) !== '') {
                $input.siblings('.es-color__picker').val(expandHex(val));
                $input.removeClass('is-invalid').removeAttr('aria-invalid');
            } else if (val !== '') {
                $input.addClass('is-invalid').attr('aria-invalid', 'true');
            } else {
                $input.removeClass('is-invalid').removeAttr('aria-invalid');
            }

            markDirty();
        });

        $(document).on('click', '.es-color__reset', function() {
            var def = $(this).data('default');
            if (def) {
                $(this).siblings('.es-color__picker').val(def);
                $(this).siblings('.es-color__text').val(def).removeClass('is-invalid').removeAttr('aria-invalid');
                markDirty();
            }
        });

        // 5. Range Slider
        $(document).on('input change', '.es-range__slider', function() {
            var val = $(this).val();
            var $valEl = $(this).siblings('.es-range__val');
            var unit = $valEl.find('small').text();
            $valEl.empty().append(document.createTextNode(String(val))).append($('<small></small>').text(unit));
            markDirty();
        });

        // 6. Media Pickers (Image & Video - Safe DOM + Media Guards)
        function resolveMediaPreviewUrl(url) {
            if (!url) {
                return '';
            }
            if (/^(https?:\/\/|\/\/|\/|data:|blob:)/i.test(url)) {
                return url;
            }
            var base = (window.esAdminOptionsData && window.esAdminOptionsData.themeUri) ? String(window.esAdminOptionsData.themeUri) : '';
            if (!base) {
                return url;
            }
            var clean = String(url).replace(/^\/+/, '');
            if (/^(images|fonts)\//i.test(clean)) {
                clean = 'assets/' + clean;
            } else if (!/^assets\//i.test(clean) && clean.indexOf('/') === -1 && /\.(jpe?g|png|webp|gif|svg|ico|mp4|webm)$/i.test(clean)) {
                clean = 'assets/images/' + clean;
            }
            return base.replace(/\/+$/, '') + '/' + clean;
        }

        function setImagePreview($preview, url) {
            var resolved = resolveMediaPreviewUrl(url);
            $preview.empty();
            if (resolved) {
                $preview.addClass('has-image').append($('<img>').attr({ src: resolved, alt: '', 'class': 'es-image__img' }));
            } else {
                $preview.removeClass('has-image').append(
                    $('<div class="es-image__empty"></div>')
                        .append($('<span class="dashicons dashicons-cloud-upload"></span>'))
                        .append($('<span class="es-image__placeholder">انتخاب تصویر</span>'))
                );
            }
        }

        function setVideoPreview($preview, url) {
            var resolved = resolveMediaPreviewUrl(url);
            $preview.empty();
            if (resolved) {
                $preview.addClass('has-video').append(
                    $('<video muted playsinline preload="metadata" class="es-video__player"></video>').attr('src', resolved)
                );
            } else {
                $preview.removeClass('has-video').append(
                    $('<div class="es-video__empty"></div>')
                        .append($('<span class="dashicons dashicons-video-alt3"></span>'))
                        .append($('<span class="es-video__placeholder">انتخاب ویدیو</span>'))
                );
            }
        }

        var sharedImageFrame = null;
        $(document).on('click', '.es-image__pick, .es-image__preview', function(e) {
            e.preventDefault();
            if (typeof wp === 'undefined' || !wp.media) {
                return;
            }
            var $container = $(this).closest('.es-image');
            var $input = $container.find('.es-image__input');
            var $preview = $container.find('.es-image__preview');

            if (sharedImageFrame) {
                sharedImageFrame.off('select');
            } else {
                sharedImageFrame = wp.media({
                    title: 'انتخاب تصویر',
                    library: { type: 'image' },
                    button: { text: 'استفاده از این تصویر' },
                    multiple: false
                });
            }

            sharedImageFrame.on('select', function() {
                var attachment = sharedImageFrame.state().get('selection').first().toJSON();
                if (attachment && attachment.url) {
                    $input.val(attachment.url);
                    setImagePreview($preview, attachment.url);
                    markDirty();
                }
            });

            sharedImageFrame.open();
        });

        $(document).on('click', '.es-image__remove', function(e) {
            e.preventDefault();
            var $container = $(this).closest('.es-image');
            $container.find('.es-image__input').val('');
            setImagePreview($container.find('.es-image__preview'), '');
            markDirty();
        });

        $(document).on('focus', '.es-image__input, .es-video__input', function() {
            $(this).data('esLastPreviewVal', $(this).val().trim());
        });

        $(document).on('input change blur', '.es-image__input', function(e) {
            var url = $(this).val().trim();
            if (e.type === 'blur' && $(this).data('esLastPreviewVal') === url) {
                return;
            }
            $(this).data('esLastPreviewVal', url);
            setImagePreview($(this).closest('.es-image').find('.es-image__preview'), url);
        });

        var sharedVideoFrame = null;
        $(document).on('click', '.es-video__pick, .es-video__empty, .es-video__preview', function(e) {
            e.preventDefault();
            if (typeof wp === 'undefined' || !wp.media) {
                return;
            }
            var $container = $(this).closest('.es-video');
            var $input = $container.find('.es-video__input');
            var $preview = $container.find('.es-video__preview');

            if (sharedVideoFrame) {
                sharedVideoFrame.off('select');
            } else {
                sharedVideoFrame = wp.media({
                    title: 'انتخاب فایل ویدیو (MP4 / WebM)',
                    library: { type: 'video' },
                    button: { text: 'انتخاب این ویدیو' },
                    multiple: false
                });
            }

            sharedVideoFrame.on('select', function() {
                var attachment = sharedVideoFrame.state().get('selection').first().toJSON();
                if (attachment && attachment.url) {
                    $input.val(attachment.url);
                    setVideoPreview($preview, attachment.url);
                    markDirty();
                }
            });

            sharedVideoFrame.open();
        });

        $(document).on('click', '.es-video__remove', function(e) {
            e.preventDefault();
            var $container = $(this).closest('.es-video');
            $container.find('.es-video__input').val('');
            setVideoPreview($container.find('.es-video__preview'), '');
            markDirty();
        });

        $(document).on('input change blur', '.es-video__input', function(e) {
            var url = $(this).val().trim();
            if (e.type === 'blur' && $(this).data('esLastPreviewVal') === url) {
                return;
            }
            $(this).data('esLastPreviewVal', url);
            setVideoPreview($(this).closest('.es-video').find('.es-video__preview'), url);
        });

        // 7. Repeaters (Monotonic indices + sequential name reindexing on add/delete/sort)
        function reindexRepeaterRows($repeater) {
            var repeaterKey = $repeater.data('key');
            var namePrefixPattern = new RegExp('^(es_options\\[' + String(repeaterKey).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\]\\[)(?:\\d+|__INDEX__)(\\].*)$');

            $repeater.find('.es-repeater__row').each(function(i) {
                var $row = $(this);
                $row.attr('data-index', String(i));
                $row.find('.es-repeater__row-title').text('ردیف #' + (i + 1));

                $row.find('[name]').each(function() {
                    var origName = $(this).attr('name');
                    if (!origName) return;
                    var updated = origName.replace(namePrefixPattern, '$1' + i + '$2');
                    if (updated !== origName) {
                        $(this).attr('name', updated);
                    }
                });
            });
        }

        $(document).on('click', '.es-repeater__add', function(e) {
            e.preventDefault();
            var key = $(this).data('key');
            var $repeater = $('#es-repeater-' + key);
            var $rows = $repeater.find('.es-repeater__rows');
            var templateEl = $repeater.find('.es-repeater__template')[0];
            var templateHtml = templateEl ? (templateEl.innerHTML || $(templateEl).html() || '') : '';

            var nextIdx = parseInt($repeater.attr('data-next-index') || String($rows.children().length), 10);
            $repeater.attr('data-next-index', String(nextIdx + 1));
            var html = templateHtml.replace(/__INDEX__/g, String(nextIdx));

            $rows.append(html);
            reindexRepeaterRows($repeater);
            initSortablesIn($repeater);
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
                $repeater.trigger('es:repeater:changed');
                markDirty();
            }
        });

        // Repeater sortables are initialized lazily by initSortablesIn() on subpanel activation.

        // 8. Ctrl+S / Cmd+S Save Shortcut
        $(document).on('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.keyCode === 83)) {
                e.preventDefault();
                $form.trigger('submit');
            }
        });

        function serializeOptionsToJson($targetForm) {
            var params = $targetForm.serializeArray();
            var root = {};
            for (var i = 0; i < params.length; i++) {
                var name = params[i].name;
                if (name.indexOf('es_options[') !== 0) {
                    continue;
                }
                var path = [];
                var re = /\[([^\]]*)\]/g;
                var m;
                while ((m = re.exec(name)) !== null) {
                    path.push(m[1]);
                }
                if (!path.length) {
                    continue;
                }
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

        // 9. AJAX Form Save (ADM-18: one request at a time)
        var isSaving = false;
        $form.on('submit', function(e) {
            e.preventDefault();

            if (isSaving) {
                return;
            }
            isSaving = true;

            var $btn = $('.es-save-btn');
            $btn.prop('disabled', true);
            setStatus('saving', 'در حال ذخیره‌سازی و همگام‌سازی...');

            var nonce = $('input[name="es_nonce"]').val() || '';

            $.post(ajaxurl, {
                action: 'es_save_theme_options',
                es_nonce: nonce,
                es_options_json: serializeOptionsToJson($form)
            })
                .done(function(res) {
                    if (res && res.success) {
                        if (res.data && res.data.sales_expert_choices && typeof res.data.sales_expert_choices === 'object') {
                            var $defSel = $('#es-options-myaccount_default_sales_expert');
                            if ($defSel.length) {
                                $defSel.empty();
                                $.each(res.data.sales_expert_choices, function(valKey, valLabel) {
                                    $defSel.append($('<option></option>').val(valKey).text(valLabel));
                                });
                                $defSel.val(String(res.data.sales_expert_default || ''));
                            }
                        }
                        if (res.data && Array.isArray(res.data.myaccount_sales_experts)) {
                            var $expRows = $('#es-repeater-myaccount_sales_experts .es-repeater__rows .es-repeater__row');
                            res.data.myaccount_sales_experts.forEach(function(item, idx) {
                                if (item && item.expert_id && $expRows.eq(idx).length) {
                                    $expRows.eq(idx).find('input[name$="[expert_id]"]').val(item.expert_id);
                                }
                            });
                        }
                        isDirty = false;
                        setStatus('saved', 'تمام تغییرات ذخیره شد ✓');
                        statusTimer = setTimeout(function() {
                            if (!isDirty) {
                                setStatus('saved', 'تمامی تغییرات با دیتابیس همگام است.');
                            }
                        }, 4000);
                    } else {
                        var msg = (res && res.data && res.data.message) ? res.data.message : 'خطا در ذخیره‌سازی اطلاعات';
                        setStatus('error', msg);
                    }
                })
                .fail(function(xhr) {
                    var errMsg = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message)
                        ? xhr.responseJSON.data.message
                        : 'خطای ارتباط با سرور.';
                    setStatus('error', errMsg);
                })
                .always(function() {
                    isSaving = false;
                    $btn.prop('disabled', false);
                });
        });

        // 10. Reset / Export / Import
        $('#es-btn-reset-options, .es-btn-reset-trigger').on('click', function(e) {
            e.preventDefault();
            if (!confirm('آیا مطمئنید می‌خواهید تمام تنظیمات قالب به پیش‌فرض بازگردد؟')) {
                return;
            }
            var nonce = $('input[name="es_nonce"]').val();
            setStatus('saving', 'در حال بازنشانی تنظیمات...');
            $.post(ajaxurl, { action: 'es_reset_options', es_nonce: nonce })
                .done(function(res) {
                    if (res && res.success) {
                        isDirty = false;
                        window.location.reload();
                    } else {
                        setStatus('error', (res && res.data && res.data.message) || 'خطا در بازنشانی.');
                    }
                })
                .fail(function() {
                    setStatus('error', 'خطای ارتباط با سرور.');
                });
        });

        $('#es-btn-export-options').on('click', function(e) {
            e.preventDefault();
            var nonce = $('input[name="es_nonce"]').val();
            $.post(ajaxurl, { action: 'es_export_options', es_nonce: nonce })
                .done(function(res) {
                    if (res && res.success && res.data && res.data.payload) {
                        var blob = new Blob([JSON.stringify(res.data.payload, null, 2)], { type: 'application/json' });
                        var url = URL.createObjectURL(blob);
                        var a = document.createElement('a');
                        a.href = url;
                        a.download = res.data.filename || 'ese-theme-options.json';
                        document.body.appendChild(a);
                        a.click();
                        a.remove();
                        URL.revokeObjectURL(url);
                    } else {
                        setStatus('error', (res && res.data && res.data.message) || 'خطا در برون‌ریزی.');
                    }
                })
                .fail(function() {
                    setStatus('error', 'خطای ارتباط با سرور در برون‌ریزی تنظیمات.');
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
                var nonce = $('input[name="es_nonce"]').val();
                setStatus('saving', 'در حال درون‌ریزی تنظیمات...');
                $.post(ajaxurl, {
                    action: 'es_import_options',
                    es_nonce: nonce,
                    import_json: String(evt.target.result || '')
                })
                .done(function(res) {
                    if (res && res.success) {
                        isDirty = false;
                        window.location.reload();
                    } else {
                        setStatus('error', (res && res.data && res.data.message) || 'خطا در درون‌ریزی فایل JSON.');
                    }
                })
                .fail(function() {
                    setStatus('error', 'خطای ارتباط با سرور.');
                });
            };
            reader.readAsText(file);
        });

        // 11. Smart Page URL Status Validator & 1-Click Resolvers
        var pageUrlCheckTimers = {};
        var pageUrlCheckSeq = {};
        var pageUrlSlotCounter = 0;

        function checkPageUrlStatus($input) {
            var key = $input.data('key');
            var slotKey = $input.data('esPageUrlSlot');
            if (!slotKey) {
                slotKey = (key || 'page_url') + '#' + (++pageUrlSlotCounter);
                $input.data('esPageUrlSlot', slotKey);
            }
            var val = $input.val();
            var targetTemplate = $input.data('target-template') || '';
            var targetType = $input.data('target-type') || 'template';
            var targetTitle = $input.data('target-title') || '';
            var fallbackSlugs = $input.data('fallback-slugs') || [];
            var $wrap = $input.closest('.es-page-url-field');
            var $spinner = $wrap.find('.es-page-url-field__spinner');
            var $statusWrap = $wrap.find('.es-page-url-status-wrap');
            var nonce = $('input[name="es_nonce"]').val();

            if (pageUrlCheckTimers[slotKey]) {
                clearTimeout(pageUrlCheckTimers[slotKey]);
            }

            pageUrlCheckTimers[slotKey] = setTimeout(function() {
                // ADM-21: a stale response must not overwrite a newer one.
                var seq = (pageUrlCheckSeq[slotKey] || 0) + 1;
                pageUrlCheckSeq[slotKey] = seq;

                $spinner.show().css('visibility', 'visible');
                $.post(ajaxurl, {
                    action: 'es_check_page_status',
                    es_nonce: nonce,
                    url: val,
                    target_template: targetTemplate,
                    target_type: targetType,
                    target_title: targetTitle,
                    fallback_slugs: JSON.stringify(fallbackSlugs),
                    field_key: key
                })
                .done(function(res) {
                    if (pageUrlCheckSeq[slotKey] !== seq) {
                        return;
                    }
                    if (res && res.success && res.data && res.data.html) {
                        $statusWrap.html(res.data.html);
                    }
                })
                .fail(function() {
                    if (pageUrlCheckSeq[slotKey] === seq) {
                        $statusWrap.html('<div class="es-page-status es-page-status--red"><div class="es-page-status__header"><span class="es-page-status__message">خطای ارتباط با سرور در بررسی آدرس برگه.</span></div></div>');
                    }
                })
                .always(function() {
                    if (pageUrlCheckSeq[slotKey] === seq) {
                        $spinner.hide();
                    }
                });
            }, 450);
        }

        $form.on('input change blur', '.es-page-url-input', function() {
            checkPageUrlStatus($(this));
        });

        // 1-Click Page Auto-Creation
        $form.on('click', '.es-btn-create-page', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $wrap = $btn.closest('.es-page-url-field');
            var $input = $wrap.find('.es-page-url-input');
            var $statusWrap = $wrap.find('.es-page-url-status-wrap');
            var slug = $btn.data('slug') || '';
            var template = $btn.data('template') || '';
            var title = $btn.data('title') || '';
            var nonce = $('input[name="es_nonce"]').val();

            if (!slug) {
                var val = $input.val().replace(/^\/+|\/+$/g, '');
                var segments = val.split('/');
                slug = segments[segments.length - 1];
            }

            $btn.prop('disabled', true).text('در حال ساخت برگه...');

            $.post(ajaxurl, {
                action: 'es_create_page_for_slug',
                es_nonce: nonce,
                slug: slug,
                target_template: template,
                target_title: title
            })
            .done(function(res) {
                if (res && res.success && res.data) {
                    if (res.data.html) {
                        $statusWrap.html(res.data.html);
                    }
                    setStatus('saved', res.data.message || 'برگه با موفقیت ایجاد شد.');
                } else {
                    var msg = (res && res.data && res.data.message) ? res.data.message : 'خطا در ایجاد برگه.';
                    alert(msg);
                    $btn.prop('disabled', false).text('ایجاد خودکار این برگه با یک کلیک');
                }
            })
            .fail(function() {
                alert('خطای ارتباط با سرور.');
                $btn.prop('disabled', false).text('ایجاد خودکار این برگه با یک کلیک');
            });
        });

        // 1-Click Template Auto-Assignment
        $form.on('click', '.es-btn-assign-template', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $wrap = $btn.closest('.es-page-url-field');
            var $statusWrap = $wrap.find('.es-page-url-status-wrap');
            var pageId = $btn.data('page-id') || 0;
            var template = $btn.data('template') || '';
            var nonce = $('input[name="es_nonce"]').val();

            $btn.prop('disabled', true).text('در حال تنظیم قالب...');

            $.post(ajaxurl, {
                action: 'es_assign_page_template',
                es_nonce: nonce,
                page_id: pageId,
                target_template: template
            })
            .done(function(res) {
                if (res && res.success && res.data) {
                    if (res.data.html) {
                        $statusWrap.html(res.data.html);
                    }
                    setStatus('saved', res.data.message || 'قالب هدف به برگه متصل شد.');
                } else {
                    var msg = (res && res.data && res.data.message) ? res.data.message : 'خطا در اختصاص قالب.';
                    alert(msg);
                    $btn.prop('disabled', false).text('تنظیم خودکار قالب هدف (۱ کلیک)');
                }
            })
            .fail(function() {
                alert('خطای ارتباط با سرور.');
                $btn.prop('disabled', false).text('تنظیم خودکار قالب هدف (۱ کلیک)');
            });
        });

        // 12. Dynamic Mega Menu 1-Click Seeder & Rebuild
        function runMenuSeeder($btn, mode, defaultText) {
            var nonce = $('input[name="es_nonce"]').val();
            $btn.prop('disabled', true);
            setStatus('saving', 'در حال ساخت و همگام‌سازی فهرست‌های مگامنو...');

            $.post(ajaxurl, {
                action: 'es_seed_default_menus',
                es_nonce: nonce,
                mode: mode
            })
            .done(function(res) {
                if (res && res.success) {
                    isDirty = false;
                    setStatus('saved', (res.data && res.data.message) || 'فهرست مگامنو با موفقیت ساخته شد.');
                    setTimeout(function() {
                        window.location.reload();
                    }, 700);
                } else {
                    setStatus('error', (res && res.data && res.data.message) || 'خطا در ساخت فهرست مگامنو.');
                    $btn.prop('disabled', false);
                }
            })
            .fail(function() {
                setStatus('error', 'خطای ارتباط با سرور.');
                $btn.prop('disabled', false);
            });
        }

        $(document).on('click', '#es-btn-seed-menus', function(e) {
            e.preventDefault();
            runMenuSeeder($(this), 'create_or_sync');
        });

        $(document).on('click', '#es-btn-rebuild-menus', function(e) {
            e.preventDefault();
            if (!window.confirm('آیا مطمئن هستید که می‌خواهید آیتم‌های فهرست «مگامنوی اصلی عرفان صنعت» به ساختار پیش‌فرض بازسازی شوند؟')) {
                return;
            }
            runMenuSeeder($(this), 'rebuild');
        });

        // 13. Custom Font Studio (Upload, Live Preview, Delete, Dynamic Select Sync)
        var fontSelectKeys = [
            'font_family', 'heading_font_family', 'nav_font_family', 'button_font_family',
            'shop_font_family', 'price_font_family', 'prose_font_family', 'footer_font_family',
            'mono_font_family', 'admin_font_family'
        ];

        function syncUploadedFontToSelects(fontObj) {
            if (!fontObj || !fontObj.family) return;
            var family = String(fontObj.family);
            var label = String(fontObj.label || family) + ' (فونت آپلودی)';

            fontSelectKeys.forEach(function(key) {
                var $sel = $('#es-options-' + key);
                if ($sel.length && $sel.find('option[value="' + family + '"]').length === 0) {
                    $sel.append($('<option></option>').val(family).text(label));
                }
            });

            // Sync into custom_font_rules repeater rows & template
            $('#es-repeater-custom_font_rules select[name$="[font_family]"]').each(function() {
                var $s = $(this);
                if ($s.find('option[value="' + family + '"]').length === 0) {
                    $s.append($('<option></option>').val(family).text(label));
                }
            });
            var $tpl = $('#es-repeater-custom_font_rules .es-repeater__template');
            if ($tpl.length && $tpl[0].content) {
                var tplSelect = $tpl[0].content.querySelector('select[name$="[font_family]"]');
                if (tplSelect && !tplSelect.querySelector('option[value="' + family + '"]')) {
                    var opt = document.createElement('option');
                    opt.value = family;
                    opt.textContent = label;
                    tplSelect.appendChild(opt);
                }
            }
        }

        function removeFontFromSelects(family) {
            if (!family) return;
            fontSelectKeys.forEach(function(key) {
                var $sel = $('#es-options-' + key);
                if ($sel.length) {
                    if ($sel.val() === family) {
                        $sel.val(key === 'font_family' || key === 'admin_font_family' ? 'Vazirmatn' : 'inherit');
                    }
                    $sel.find('option').filter(function() { return this.value === family; }).remove();
                }
            });
            $('#es-repeater-custom_font_rules select[name$="[font_family]"]').each(function() {
                var $s = $(this);
                if ($s.val() === family) {
                    $s.val('Vazirmatn');
                }
                $s.find('option').filter(function() { return this.value === family; }).remove();
            });
            var $tpl = $('#es-repeater-custom_font_rules .es-repeater__template');
            if ($tpl.length && $tpl[0].content) {
                var tplSel = $tpl[0].content.querySelector('select[name$="[font_family]"]');
                if (tplSel) {
                    Array.prototype.slice.call(tplSel.options).forEach(function(opt) {
                        if (opt.value === family) {
                            tplSel.removeChild(opt);
                        }
                    });
                }
            }
        }

        $(document).on('change', 'input[name="es_font_upload_mode"]', function() {
            var mode = $(this).val();
            if (mode === 'static') {
                $('.es-font-mode-panel--variable').hide();
                $('.es-font-mode-panel--static').show();
            } else {
                $('.es-font-mode-panel--static').hide();
                $('.es-font-mode-panel--variable').show();
            }
        });

        $(document).on('click', '#es-btn-upload-custom-font', function(e) {
            e.preventDefault();
            var $uploadBtn = $(this);
            var $uploadLabel = $uploadBtn.find('.es-upload-btn-label');
            var $statusBox = $('#es-font-upload-status');
            var fontLabel = $('#es-font-upload-label').val().trim();
            var fontFamily = $('#es-font-upload-family').val().trim();
            var fontMode = $('input[name="es_font_upload_mode"]:checked').val() || 'variable';
            var nonce = $('input[name="es_nonce"]').val();

            $statusBox.removeClass('is-success is-error').text('');

            if (!fontLabel || !fontFamily) {
                $statusBox.addClass('is-error').text('لطفاً نام نمایشی و نام انگلیسی CSS فونت را وارد کنید.');
                return;
            }

            var formData = new FormData();
            formData.append('action', 'es_upload_custom_font');
            formData.append('es_nonce', nonce);
            formData.append('font_label', fontLabel);
            formData.append('font_family', fontFamily);
            formData.append('font_mode', fontMode);

            var hasFile = false;
            var $activePanel = fontMode === 'static' ? $('.es-font-mode-panel--static') : $('.es-font-mode-panel--variable');
            $activePanel.find('input[type="file"]').each(function() {
                if (this.files && this.files.length > 0) {
                    hasFile = true;
                    formData.append($(this).attr('name'), this.files[0]);
                }
            });

            if (!hasFile) {
                $statusBox.addClass('is-error').text('لطفاً حداقل یک فایل فونت (woff2، woff یا ttf) انتخاب نمایید.');
                return;
            }

            $uploadBtn.prop('disabled', true);
            $uploadLabel.text('در حال آپلود و بررسی امنیت فایل...');

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false
            })
            .done(function(res) {
                if (res && res.success && res.data) {
                    $statusBox.addClass('is-success').text(res.data.message || 'فونت با موفقیت آپلود شد.');
                    if (res.data.font_face_css) {
                        $('#ese-admin-typography-dynamic').remove();
                        $('head').append($('<style id="ese-admin-typography-dynamic"></style>').text(res.data.font_face_css));
                    }
                    if (res.data.card_html) {
                        var $existingCard = $('.es-font-card[data-font-slug="' + res.data.font.slug + '"]');
                        if ($existingCard.length) {
                            $existingCard.replaceWith(res.data.card_html);
                        } else {
                            $('.es-font-library-grid').append(res.data.card_html);
                        }
                    }
                    if (res.data.font) {
                        syncUploadedFontToSelects(res.data.font);
                    }
                    $('#es-font-upload-label').val('');
                    $('#es-font-upload-family').val('');
                    $('.es-font-upload-form input[type="file"]').val('');
                } else {
                    var errMsg = (res && res.data && res.data.message) ? res.data.message : 'خطا در آپلود فونت.';
                    $statusBox.addClass('is-error').text(errMsg);
                }
            })
            .fail(function() {
                $statusBox.addClass('is-error').text('خطای ارتباط با سرور هنگام آپلود فونت.');
            })
            .always(function() {
                $uploadBtn.prop('disabled', false);
                $uploadLabel.text('آپلود و ذخیره فونت در پوشه قالب');
            });
        });

        $(document).on('click', '.es-btn-delete-custom-font', function(e) {
            e.preventDefault();
            var $delBtn = $(this);
            var slug = $delBtn.data('slug');
            var family = $delBtn.data('family');
            var nonce = $('input[name="es_nonce"]').val();

            if (!slug || !window.confirm('آیا از حذف دائمی این فونت سفارشی از پوشه قالب اطمینان دارید؟')) {
                return;
            }

            $delBtn.prop('disabled', true);
            $.post(ajaxurl, {
                action: 'es_delete_custom_font',
                es_nonce: nonce,
                slug: slug
            })
            .done(function(res) {
                if (res && res.success) {
                    $delBtn.closest('.es-font-card').fadeOut(200, function() {
                        $(this).remove();
                    });
                    removeFontFromSelects(family);
                } else {
                    alert((res && res.data && res.data.message) || 'خطا در حذف فونت.');
                    $delBtn.prop('disabled', false);
                }
            })
            .fail(function() {
                alert('خطای ارتباط با سرور.');
                $delBtn.prop('disabled', false);
            });
        });

        /* ==================================================================
           Interactive Educational Help Tooltips ("!") — Smart Placement & Pin
           ================================================================== */
        function positionHelpTooltip($tip) {
            var $popover = $tip.find('.es-help-tip__popover');
            var $trigger = $tip.find('.es-help-tip__trigger');
            if (!$popover.length || !$trigger.length) {
                return;
            }

            $tip.removeClass('is-bottom');
            $popover.css({ right: '', left: '' });

            var triggerRect = $trigger[0].getBoundingClientRect();
            var popHeight = Math.min($popover[0].scrollHeight || 280, 360);
            var $scrollContainer = $tip.closest('.es-options-main');
            var topBound = $scrollContainer.length
                ? Math.max(12, $scrollContainer[0].getBoundingClientRect().top)
                : 32;
            var bottomBound = $scrollContainer.length
                ? Math.min(window.innerHeight - 12, $scrollContainer[0].getBoundingClientRect().bottom)
                : (window.innerHeight - 12);

            var spaceAbove = triggerRect.top - topBound;
            var spaceBelow = bottomBound - triggerRect.bottom;
            if (spaceAbove < popHeight + 16 && spaceBelow > spaceAbove) {
                $tip.addClass('is-bottom');
            }

            if (window.innerWidth > 782) {
                var popRect = $popover[0].getBoundingClientRect();
                if (popRect.left < 16) {
                    var shiftRight = 16 - popRect.left;
                    $popover.css('right', (-10 - shiftRight) + 'px');
                } else if (popRect.right > window.innerWidth - 16) {
                    var shiftLeft = popRect.right - (window.innerWidth - 16);
                    $popover.css('right', (-10 + shiftLeft) + 'px');
                }
            }
        }

        function closeAllHelpTooltips($except) {
            $('.es-help-tip.is-open').each(function() {
                if ($except && $except.length && this === $except[0]) {
                    return;
                }
                $(this).removeClass('is-open');
                $(this).find('.es-help-tip__trigger').attr('aria-expanded', 'false');
            });
        }

        $(document).on('mouseenter focusin', '.es-help-tip', function() {
            positionHelpTooltip($(this));
        });

        $(document).on('click', '.es-help-tip__trigger', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var $tip = $(this).closest('.es-help-tip');
            var willOpen = !$tip.hasClass('is-open');
            closeAllHelpTooltips($tip);
            if (willOpen) {
                positionHelpTooltip($tip);
                $tip.addClass('is-open');
                $(this).attr('aria-expanded', 'true');
            } else {
                $tip.removeClass('is-open');
                $(this).attr('aria-expanded', 'false');
            }
        });

        $(document).on('click', '.es-help-tip__popover', function(e) {
            e.stopPropagation();
        });

        $(document).on('click', function(e) {
            if (!$(e.target).closest('.es-help-tip').length) {
                closeAllHelpTooltips();
            }
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAllHelpTooltips();
            }
        });

        /* ==================================================================
           Elementor Diagnostics — One-by-One Automated Fix & Undo
           ================================================================== */
        function updateDiagSummaryCounters(summary) {
            if (!summary || typeof summary !== 'object') {
                return;
            }
            var metricMap = {
                stale_pages: summary.stale_pages_count,
                stale_products: summary.stale_products_count,
                stale_content_posts: summary.stale_content_posts_count,
                tb_templates: summary.tb_templates_count
            };
            Object.keys(metricMap).forEach(function(key) {
                if (typeof metricMap[key] !== 'undefined') {
                    $('#es-elementor-diagnostics [data-diag-metric="' + key + '"]').text(String(metricMap[key]));
                }
            });

            var hasConflicts = Boolean(summary.has_conflicts);
            var $icon = $('#es-diag-status-icon');
            var $badge = $('#es-diag-status-badge');
            if ($icon.length) {
                $icon.toggleClass('es-tool-card__icon--danger', hasConflicts)
                    .toggleClass('es-tool-card__icon--emerald', !hasConflicts);
                $icon.find('.dashicons')
                    .toggleClass('dashicons-warning', hasConflicts)
                    .toggleClass('dashicons-yes-alt', !hasConflicts);
            }
            if ($badge.length) {
                $badge.text(hasConflicts
                    ? 'تداخل بالقوه شناسایی شد (محافظت غیرتخریبی)'
                    : 'پاک و بدون تداخل'
                );
            }
        }

        $(document).on('click', '.es-diag-fix-btn', function(e) {
            e.preventDefault();
            var $fixBtn = $(this);
            var $row = $fixBtn.closest('tr');
            var $actions = $fixBtn.closest('.es-diag-actions');
            var $feedback = $actions.find('.es-diag-row-feedback');
            var origLabel = $fixBtn.data('orig-label') || $fixBtn.text();
            $fixBtn.data('orig-label', origLabel);

            var itemType = String($fixBtn.data('item-type') || '');
            var postId = Number($fixBtn.data('post-id') || 0);
            var location = String($fixBtn.data('location') || '');
            var source = String($fixBtn.data('source') || '');
            var nonce = $('input[name="es_nonce"]').val() || '';

            $fixBtn.prop('disabled', true).text('در حال اصلاح...');
            $feedback.empty();

            $.post(ajaxurl, {
                action: 'es_fix_elementor_diag_item',
                es_nonce: nonce,
                item_type: itemType,
                post_id: postId,
                location: location,
                source: source
            })
            .done(function(res) {
                if (res && res.success && res.data) {
                    $row.addClass('es-diag-row--fixed');
                    $fixBtn.hide().prop('disabled', false).text(origLabel);

                    var $okBadge = $('<span class="es-diag-badge es-diag-badge--fixed">اصلاح شد ✓</span>');
                    if (Array.isArray(res.data.changes) && res.data.changes.length) {
                        $okBadge.attr('title', res.data.changes.join(' | '));
                    }
                    var $undoBtn = $('<button type="button" class="button button-small es-diag-undo-btn">بازگردانی</button>')
                        .attr('data-item-type', itemType)
                        .attr('data-post-id', String(postId))
                        .attr('data-location', location);

                    $feedback.empty().append($okBadge).append($undoBtn);
                    updateDiagSummaryCounters(res.data.summary);
                } else {
                    var errMsg = (res && res.data && res.data.message) ? res.data.message : 'خطا در اصلاح آیتم.';
                    $fixBtn.prop('disabled', false).text(origLabel);
                    $feedback.empty().append($('<span class="es-diag-badge es-diag-badge--error"></span>').text(errMsg));
                }
            })
            .fail(function() {
                $fixBtn.prop('disabled', false).text(origLabel);
                $feedback.empty().append($('<span class="es-diag-badge es-diag-badge--error"></span>').text('خطای ارتباط با سرور.'));
            });
        });

        $(document).on('click', '.es-diag-undo-btn', function(e) {
            e.preventDefault();
            var $undo = $(this);
            var $row = $undo.closest('tr');
            var $actions = $undo.closest('.es-diag-actions');
            var $fixBtn = $actions.find('.es-diag-fix-btn');
            var $feedback = $actions.find('.es-diag-row-feedback');
            var nonce = $('input[name="es_nonce"]').val() || '';

            $undo.prop('disabled', true).text('در حال بازگردانی...');

            $.post(ajaxurl, {
                action: 'es_undo_elementor_diag_item',
                es_nonce: nonce,
                item_type: String($undo.attr('data-item-type') || ''),
                post_id: Number($undo.attr('data-post-id') || 0),
                location: String($undo.attr('data-location') || '')
            })
            .done(function(res) {
                if (res && res.success) {
                    $row.removeClass('es-diag-row--fixed');
                    $feedback.empty();
                    $fixBtn.show().prop('disabled', false);
                    if (res.data && res.data.summary) {
                        updateDiagSummaryCounters(res.data.summary);
                    }
                } else {
                    var errMsg = (res && res.data && res.data.message) ? res.data.message : 'خطا در بازگردانی.';
                    $undo.prop('disabled', false).text('بازگردانی');
                    $feedback.append($('<span class="es-diag-badge es-diag-badge--error"></span>').text(errMsg));
                }
            })
            .fail(function() {
                $undo.prop('disabled', false).text('بازگردانی');
                $feedback.append($('<span class="es-diag-badge es-diag-badge--error"></span>').text('خطای ارتباط با سرور.'));
            });
        });

        /* ==================================================================
           GitHub Releases Theme Auto-Updater — Check & Token Management
           ================================================================== */
        function decodeHtmlAmpersands(rawUrl) {
            return String(rawUrl || '').replace(/&amp;|&#038;|&#38;/gi, '&');
        }

        function renderThemeUpdaterState(summary, message, isError) {
            if (!summary || typeof summary !== 'object') {
                return;
            }
            var $card = $('#es-theme-updater');
            var $icon = $('#es-updater-icon');
            var $badge = $('#es-updater-badge');
            var $msg = $('#es-updater-message');
            var $upgradeLink = $('#es-btn-upgrade-theme');
            var $upgradeLabel = $('#es-btn-upgrade-theme-label');
            var $notesWrap = $('#es-updater-notes-wrap');
            var $notesBody = $('#es-updater-notes-body');
            var $tokStatus = $('#es-updater-token-status');
            var $tokInput = $('#es-github-token-input');
            var $delTokBtn = $('#es-btn-delete-github-token');

            var hasUpdate = Boolean(summary.update_available);
            var hasErr = Boolean(isError || summary.error);

            $card.toggleClass('es-updater-card--available', hasUpdate)
                .toggleClass('es-updater-card--error', !hasUpdate && hasErr)
                .toggleClass('es-updater-card--uptodate', !hasUpdate && !hasErr);

            $icon.removeClass('es-tool-card__icon--emerald es-tool-card__icon--danger es-tool-card__icon--blue')
                .addClass(hasUpdate ? 'es-tool-card__icon--emerald' : (hasErr ? 'es-tool-card__icon--danger' : 'es-tool-card__icon--blue'));
            $icon.find('.dashicons')
                .removeClass('dashicons-update dashicons-warning dashicons-yes-alt')
                .addClass(hasUpdate ? 'dashicons-update' : (hasErr ? 'dashicons-warning' : 'dashicons-yes-alt'));

            $badge.removeClass('es-tool-card__badge--danger es-tool-card__badge--blue');
            if (hasUpdate) {
                $badge.text('نسخه جدید ' + summary.latest_version + ' آماده نصب است');
            } else if (hasErr) {
                $badge.addClass('es-tool-card__badge--danger').text('نیازمند بررسی اتصال / توکن');
            } else {
                $badge.addClass('es-tool-card__badge--blue').text('قالب به‌روز است');
            }

            if (summary.current_version) {
                $('#es-updater-current-ver').text(String(summary.current_version));
            }
            $('#es-updater-latest-ver').text(summary.latest_version ? ('v' + String(summary.latest_version)) : '—');
            $('#es-updater-published-at').text(summary.published_fa ? String(summary.published_fa) : '—');
            if (summary.release_url) {
                $('#es-updater-release-link').attr('href', decodeHtmlAmpersands(summary.release_url));
            }

            if (hasUpdate && summary.upgrade_url && $upgradeLink.length) {
                $upgradeLink.attr('href', decodeHtmlAmpersands(summary.upgrade_url)).removeClass('is-hidden');
                $upgradeLabel.text('به‌روزرسانی خودکار به نسخه ' + String(summary.latest_version));
            } else if ($upgradeLink.length) {
                $upgradeLink.addClass('is-hidden');
            }

            if (summary.notes_html) {
                $notesBody.html(String(summary.notes_html));
                $notesWrap.removeClass('is-hidden');
            } else {
                $notesBody.empty();
                $notesWrap.addClass('is-hidden');
            }

            if ($tokStatus.length && !summary.token_via_constant) {
                if (summary.has_token) {
                    $tokStatus.removeClass('is-empty').addClass('is-set')
                        .text('ذخیره‌شده (' + String(summary.masked_token || '••••••••') + ')');
                    $tokInput.attr('placeholder', String(summary.masked_token || '••••••••'));
                    $delTokBtn.removeClass('is-hidden');
                } else {
                    $tokStatus.removeClass('is-set').addClass('is-empty').text('تنظیم نشده');
                    $tokInput.attr('placeholder', 'github_pat_...');
                    $delTokBtn.addClass('is-hidden');
                }
            }

            if (summary.checked_at_fa) {
                $('#es-updater-checked-at').text(String(summary.checked_at_fa));
            }
            var $ovPill = $('#es-maint-overview-update');
            if ($ovPill.length) {
                $ovPill.removeClass('es-maint-pill--ok es-maint-pill--available es-maint-pill--error')
                    .addClass(hasUpdate ? 'es-maint-pill--available' : (hasErr ? 'es-maint-pill--error' : 'es-maint-pill--ok'))
                    .text(hasUpdate ? ('نسخه ' + String(summary.latest_version) + ' آماده است') : (hasErr ? 'نیازمند بررسی اتصال' : 'به‌روز است'));
            }

            var displayMsg = message || summary.error || '';
            if (displayMsg) {
                $msg.removeClass('is-hidden is-error is-success')
                    .addClass(hasErr ? 'is-error' : 'is-success')
                    .text(String(displayMsg));
            } else {
                $msg.addClass('is-hidden').removeClass('is-error is-success').empty();
            }
        }

        $(document).on('click', '#es-btn-check-theme-update', function(e) {
            e.preventDefault();
            var $checkBtn = $(this);
            var $label = $checkBtn.find('span').last();
            var origLabel = $label.text();
            var nonce = $('input[name="es_nonce"]').val() || '';

            $checkBtn.prop('disabled', true);
            $label.text('در حال بررسی گیت‌هاب...');

            $.post(ajaxurl, {
                action: 'es_check_theme_update',
                es_nonce: nonce
            })
            .done(function(res) {
                if (res && res.success && res.data) {
                    renderThemeUpdaterState(res.data.summary, res.data.message, false);
                } else {
                    var errMsg = (res && res.data && res.data.message) ? res.data.message : 'خطا در بررسی نسخه جدید.';
                    $('#es-updater-message').removeClass('is-hidden is-success').addClass('is-error').text(errMsg);
                }
            })
            .fail(function() {
                $('#es-updater-message').removeClass('is-hidden is-success').addClass('is-error').text('خطای ارتباط با سرور هنگام بررسی آپدیت.');
            })
            .always(function() {
                $checkBtn.prop('disabled', false);
                $label.text(origLabel);
            });
        });

        // Maintenance panel: release notes disclosure.
        $(document).on('click', '.es-updater-notes__toggle', function(e) {
            e.preventDefault();
            var $wrap = $(this).closest('.es-updater-notes');
            var willOpen = $wrap.hasClass('is-collapsed');
            $wrap.toggleClass('is-collapsed', !willOpen);
            $(this).attr('aria-expanded', willOpen ? 'true' : 'false');
        });

        // Maintenance panel: copy the plain-text system report.
        $(document).on('click', '#es-btn-copy-sysreport', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $label = $btn.find('span').last();
            var orig = $btn.data('origLabel') || $label.text();
            $btn.data('origLabel', orig);
            var text = String($('#es-sysreport-text').val() || '');
            var done = function() {
                $label.text(String($btn.data('done') || 'کپی شد'));
                setTimeout(function() { $label.text(orig); }, 1800);
            };
            var legacyCopy = function() {
                var $tmp = $('<textarea readonly></textarea>').val(text).css({ position: 'fixed', top: '-1000px' }).appendTo('body');
                $tmp[0].select();
                try { document.execCommand('copy'); done(); } catch (err) {}
                $tmp.remove();
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done, legacyCopy);
                return;
            }
            legacyCopy();
        });

        // Maintenance panel: typed confirmation gates the factory reset button.
        $(document).on('input', '#es-reset-confirm-input', function() {
            var word = String($(this).data('word') || 'بازنشانی');
            var ok = $.trim(String($(this).val() || '')) === word;
            $(this).toggleClass('is-valid', ok);
            $('.es-maint .es-btn-reset-trigger').prop('disabled', !ok).attr('aria-disabled', ok ? 'false' : 'true');
        });

        $(document).on('keydown', '#es-github-token-input', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $('#es-btn-save-github-token').trigger('click');
            }
        });

        $(document).on('click', '#es-btn-save-github-token', function(e) {
            e.preventDefault();
            var $saveTokBtn = $(this);
            var origLabel = $saveTokBtn.text();
            var $tokInput = $('#es-github-token-input');
            var tokenVal = String($tokInput.val() || '').trim();
            var nonce = $('input[name="es_nonce"]').val() || '';

            if (!tokenVal) {
                $('#es-updater-message').removeClass('is-hidden is-success').addClass('is-error').text('لطفاً توکن دسترسی گیت‌هاب را وارد کنید.');
                $tokInput.trigger('focus');
                return;
            }

            $saveTokBtn.prop('disabled', true).text('در حال ذخیره و بررسی...');

            $.post(ajaxurl, {
                action: 'es_save_github_update_token',
                es_nonce: nonce,
                mode: 'save',
                token: tokenVal
            })
            .done(function(res) {
                if (res && res.success && res.data) {
                    $tokInput.val('');
                    renderThemeUpdaterState(res.data.summary, res.data.message, false);
                } else {
                    var errMsg = (res && res.data && res.data.message) ? res.data.message : 'خطا در ذخیره توکن.';
                    $('#es-updater-message').removeClass('is-hidden is-success').addClass('is-error').text(errMsg);
                }
            })
            .fail(function() {
                $('#es-updater-message').removeClass('is-hidden is-success').addClass('is-error').text('خطای ارتباط با سرور.');
            })
            .always(function() {
                $saveTokBtn.prop('disabled', false).text(origLabel);
            });
        });

        $(document).on('click', '#es-btn-delete-github-token', function(e) {
            e.preventDefault();
            var $delTokBtn = $(this);
            if (!window.confirm('آیا از حذف توکن گیت‌هاب ذخیره‌شده اطمینان دارید؟')) {
                return;
            }
            var nonce = $('input[name="es_nonce"]').val() || '';
            $delTokBtn.prop('disabled', true);

            $.post(ajaxurl, {
                action: 'es_save_github_update_token',
                es_nonce: nonce,
                mode: 'delete'
            })
            .done(function(res) {
                if (res && res.success && res.data) {
                    $('#es-github-token-input').val('');
                    renderThemeUpdaterState(res.data.summary, res.data.message, false);
                } else {
                    var errMsg = (res && res.data && res.data.message) ? res.data.message : 'خطا در حذف توکن.';
                    $('#es-updater-message').removeClass('is-hidden is-success').addClass('is-error').text(errMsg);
                }
            })
            .fail(function() {
                $('#es-updater-message').removeClass('is-hidden is-success').addClass('is-error').text('خطای ارتباط با سرور.');
            })
            .always(function() {
                $delTokBtn.prop('disabled', false);
            });
        });

        /* ==================================================================
           Managed Theme Pages Auto-Scanner & Provisioner (More Settings)
           ================================================================== */
        function updateThemePagesUi(data, isError) {
            var $fb = $('#es-theme-pages-feedback');
            if (data && data.summary) {
                $('#es-pages-stat-total').text(String(data.summary.total || 0));
                $('#es-pages-stat-ready').text(String(data.summary.ready || 0));
                $('#es-pages-stat-missing').text(String(data.summary.missing || 0));
                $('#es-pages-stat-pending').text(String((Number(data.summary.needs_fix || 0) + Number(data.summary.trashed || 0))));
            }
            if (data && typeof data.tbody_html === 'string') {
                $('#es-theme-pages-tbody').html(data.tbody_html);
            }
            if (data && data.message) {
                $fb.removeClass('is-hidden is-success is-error')
                   .addClass(isError ? 'is-error' : 'is-success')
                   .text(String(data.message));
            }
        }

        $(document).on('click', '#es-btn-rescan-theme-pages', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var nonce = $('input[name="es_nonce"]').val() || '';
            $btn.prop('disabled', true);

            $.post(ajaxurl, {
                action: 'es_scan_theme_pages',
                es_nonce: nonce
            })
            .done(function(res) {
                if (res && res.success && res.data) {
                    updateThemePagesUi(res.data, false);
                } else {
                    var msg = (res && res.data && res.data.message) ? res.data.message : 'خطا در بررسی وضعیت برگه‌ها.';
                    updateThemePagesUi({ message: msg }, true);
                }
            })
            .fail(function() {
                updateThemePagesUi({ message: 'خطای ارتباط با سرور هنگام اسکن برگه‌ها.' }, true);
            })
            .always(function() {
                $btn.prop('disabled', false);
            });
        });

        $(document).on('click', '#es-btn-provision-all-pages', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $label = $btn.find('span').last();
            var origText = $label.text();
            var nonce = $('input[name="es_nonce"]').val() || '';

            $btn.prop('disabled', true);
            $label.text('در حال بررسی، ساخت و درون‌ریزی...');

            $.post(ajaxurl, {
                action: 'es_provision_theme_pages',
                es_nonce: nonce
            })
            .done(function(res) {
                if (res && res.success && res.data) {
                    updateThemePagesUi(res.data, false);
                } else {
                    var msg = (res && res.data && res.data.message) ? res.data.message : 'خطا در ساخت خودکار برگه‌ها.';
                    updateThemePagesUi({ message: msg }, true);
                }
            })
            .fail(function() {
                updateThemePagesUi({ message: 'خطای ارتباط با سرور هنگام ساخت برگه‌ها.' }, true);
            })
            .always(function() {
                $btn.prop('disabled', false);
                $label.text(origText);
            });
        });

        $(document).on('click', '.es-theme-page-action-btn', function(e) {
            e.preventDefault();
            var $actionBtn = $(this);
            var optKey = String($actionBtn.data('option-key') || '');
            var origHtml = $actionBtn.html();
            var nonce = $('input[name="es_nonce"]').val() || '';

            $actionBtn.prop('disabled', true).text('در حال اجرا...');

            $.post(ajaxurl, {
                action: 'es_provision_theme_pages',
                es_nonce: nonce,
                option_key: optKey
            })
            .done(function(res) {
                if (res && res.success && res.data) {
                    updateThemePagesUi(res.data, false);
                } else {
                    var msg = (res && res.data && res.data.message) ? res.data.message : 'خطا در عملیات برگه.';
                    updateThemePagesUi({ message: msg }, true);
                    $actionBtn.prop('disabled', false).html(origHtml);
                }
            })
            .fail(function() {
                updateThemePagesUi({ message: 'خطای ارتباط با سرور.' }, true);
                $actionBtn.prop('disabled', false).html(origHtml);
            });
        });

        /* ==================================================================
           Smart Site & Database Bug Fixer (More Settings)
           ================================================================== */
        function updateBugFixerUi(data, isError) {
            var $fb = $('#es-bug-fixer-feedback');
            if (data && data.summary) {
                $('#es-bug-stat-total').text(String(data.summary.total || 0));
                $('#es-bug-stat-menus').text(String(data.summary.broken_menu_links || 0));
                $('#es-bug-stat-terms').text(String(data.summary.duplicate_terms || 0));
                $('#es-bug-stat-pages').text(String(Number(data.summary.legacy_templates || 0) + Number(data.summary.stale_options || 0)));
            }
            if (data && typeof data.tbody_html === 'string') {
                $('#es-bug-fixer-tbody').html(data.tbody_html);
            }
            if (data && data.message) {
                $fb.removeClass('is-hidden is-success is-error')
                   .addClass(isError ? 'is-error' : 'is-success')
                   .text(String(data.message));
            }
        }

        $(document).on('click', '#es-btn-scan-site-bugs', function(e) {
            e.preventDefault();
            var $scanBtn = $(this);
            var nonce = $('input[name="es_nonce"]').val() || '';
            $scanBtn.prop('disabled', true);

            $.post(ajaxurl, {
                action: 'es_scan_site_bugs',
                es_nonce: nonce
            })
            .done(function(res) {
                if (res && res.success && res.data) {
                    updateBugFixerUi(res.data, false);
                } else {
                    var msg = (res && res.data && res.data.message) ? res.data.message : 'خطا در اسکن سایت.';
                    updateBugFixerUi({ message: msg }, true);
                }
            })
            .fail(function() {
                updateBugFixerUi({ message: 'خطای ارتباط با سرور هنگام اسکن سایت.' }, true);
            })
            .always(function() {
                $scanBtn.prop('disabled', false);
            });
        });

        $(document).on('click', '#es-btn-run-bug-fixer', function(e) {
            e.preventDefault();
            var $fixAllBtn = $(this);
            var $label = $fixAllBtn.find('span').last();
            var origLabel = $label.text();
            var nonce = $('input[name="es_nonce"]').val() || '';

            $fixAllBtn.prop('disabled', true);
            $label.text('در حال اجرای باگ فیکسر...');

            $.post(ajaxurl, {
                action: 'es_run_bug_fixer',
                es_nonce: nonce
            })
            .done(function(res) {
                if (res && res.success && res.data) {
                    updateBugFixerUi(res.data, false);
                } else {
                    var msg = (res && res.data && res.data.message) ? res.data.message : 'خطا در اجرای باگ فیکسر.';
                    updateBugFixerUi({ message: msg }, true);
                }
            })
            .fail(function() {
                updateBugFixerUi({ message: 'خطای ارتباط با سرور هنگام رفع باگ‌ها.' }, true);
            })
            .always(function() {
                $fixAllBtn.prop('disabled', false);
                $label.text(origLabel);
            });
        });

        $(document).on('click', '.es-bugfix-cat-btn', function(e) {
            e.preventDefault();
            var $catBtn = $(this);
            var cat = String($catBtn.data('bug-category') || '');
            var origHtml = $catBtn.html();
            var nonce = $('input[name="es_nonce"]').val() || '';

            $catBtn.prop('disabled', true).text('در حال رفع...');

            $.post(ajaxurl, {
                action: 'es_run_bug_fixer',
                es_nonce: nonce,
                category: cat
            })
            .done(function(res) {
                if (res && res.success && res.data) {
                    updateBugFixerUi(res.data, false);
                } else {
                    var msg = (res && res.data && res.data.message) ? res.data.message : 'خطا در رفع این دسته.';
                    updateBugFixerUi({ message: msg }, true);
                    $catBtn.prop('disabled', false).html(origHtml);
                }
            })
            .fail(function() {
                updateBugFixerUi({ message: 'خطای ارتباط با سرور.' }, true);
                $catBtn.prop('disabled', false).html(origHtml);
            });
        });

        // Live auto-count updater for Urban Projects Grid (`urban_tabs` + `urban_projects_limit`)
        (function() {
            var $urbanRepeater = $('#es-repeater-urban_tabs');
            var $allInput = $('#es-options-urban_projects_limit');
            if (!$urbanRepeater.length && !$allInput.length) {
                return;
            }
            var countTimer = null;
            var countSeq = 0;

            function collectUrbanRows() {
                var rows = [];
                $urbanRepeater.find('.es-repeater__rows > .es-repeater__row').each(function() {
                    var $row = $(this);
                    rows.push({
                        term_id: String($row.find('select[name*="[term_id]"]').val() || '0'),
                        term_slugs: String($row.find('input[name*="[term_slugs]"]').val() || ''),
                        project_ids: String($row.find('input[name*="[project_ids]"]').val() || ''),
                        orderby: String($row.find('select[name*="[orderby]"]').val() || 'inherit')
                    });
                });
                return rows;
            }

            function refreshUrbanProjectCounts() {
                if (countTimer) {
                    clearTimeout(countTimer);
                }
                countTimer = setTimeout(function() {
                    var nonce = $('input[name="es_nonce"]').val();
                    var rows = collectUrbanRows();
                    var seq = ++countSeq;
                    $form.find('.es-auto-count-meta').addClass('is-loading');

                    $.post(ajaxurl, {
                        action: 'es_count_urban_projects',
                        es_nonce: nonce,
                        tabs_json: JSON.stringify(rows)
                    })
                    .done(function(res) {
                        if (seq !== countSeq) {
                            return;
                        }
                        if (!res || !res.success || !res.data) {
                            $('[data-auto-count-meta="urban_all"]').text('خطا در محاسبه خودکار تعداد پروژه‌ها.');
                            return;
                        }
                        var allTotal = Number(res.data.all_total || 0);
                        $allInput.val(String(allTotal));
                        $('[data-auto-count-meta="urban_all"]').text('مجموع یکتای تمام تب‌ها: ' + allTotal + ' پروژه');

                        var tabStats = Array.isArray(res.data.tabs) ? res.data.tabs : [];
                        $urbanRepeater.find('.es-repeater__rows > .es-repeater__row').each(function(i) {
                            var st = tabStats[i] || { total: 0, tax_count: 0, manual_count: 0 };
                            var $row = $(this);
                            $row.find('input[name*="[limit]"]').val(String(st.total || 0));
                            $row.find('[data-auto-count-meta="urban_tab"]').text(
                                'دسته/اسلاگ: ' + (st.tax_count || 0) + ' | دستی: ' + (st.manual_count || 0) + ' | یکتا: ' + (st.total || 0)
                            );
                        });
                    })
                    .fail(function() {
                        if (seq === countSeq) {
                            $('[data-auto-count-meta="urban_all"]').text('خطای ارتباط با سرور هنگام شمارش پروژه‌ها.');
                        }
                    })
                    .always(function() {
                        if (seq === countSeq) {
                            $form.find('.es-auto-count-meta').removeClass('is-loading');
                        }
                    });
                }, 320);
            }

            $form.on('change input', '#es-repeater-urban_tabs select[name*="[term_id]"], #es-repeater-urban_tabs input[name*="[term_slugs]"], #es-repeater-urban_tabs input[name*="[project_ids]"]', function() {
                refreshUrbanProjectCounts();
            });
            $form.on('click', '#es-repeater-urban_tabs .es-repeater__add', function() {
                setTimeout(refreshUrbanProjectCounts, 60);
            });
            $urbanRepeater.on('es:repeater:changed sortstop', function() {
                refreshUrbanProjectCounts();
            });
        })();

    });
})(jQuery);
