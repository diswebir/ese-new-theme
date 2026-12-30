/**
 * Erfan Sanat — Guest My Account Auth Interactions
 * Handles accessible login/register tab switching and password visibility toggles.
 *
 * @package ErfanSanat\Theme
 */
(function () {
    'use strict';
    // FE-18: UI strings are gettext msgids; translations come from window.erfanSanatI18n (only entries that differ).
    function esT(s) {
        var m = window.erfanSanatI18n;
        return m && typeof m[s] === 'string' && m[s] !== '' ? m[s] : s;
    }


    function switchAuthTab(tab, options) {
        var opts = options || {};
        var target = (tab === 'register') ? 'register' : 'login';

        var loginPanel = document.getElementById('ese-auth-login-panel');
        var regPanel   = document.getElementById('ese-auth-register-panel');
        var btnLogin   = document.getElementById('tab-btn-login');
        var btnReg     = document.getElementById('tab-btn-register');

        var isLogin = (target === 'login');

        function setPanelState(panel, isActive) {
            if (!panel) {
                return;
            }
            panel.classList.remove('hidden');
            panel.removeAttribute('hidden');
            panel.classList.toggle('is-active', isActive);
            panel.classList.toggle('is-inactive', !isActive);
            panel.setAttribute('aria-hidden', isActive ? 'false' : 'true');
            panel.inert = !isActive;
            if (isActive) {
                panel.removeAttribute('inert');
            } else {
                panel.setAttribute('inert', '');
            }
        }

        setPanelState(loginPanel, isLogin);
        setPanelState(regPanel, !isLogin);

        if (btnLogin) {
            btnLogin.classList.toggle('is-active', isLogin);
            btnLogin.setAttribute('aria-selected', isLogin ? 'true' : 'false');
            btnLogin.setAttribute('tabindex', isLogin ? '0' : '-1');
        }
        if (btnReg) {
            btnReg.classList.toggle('is-active', !isLogin);
            btnReg.setAttribute('aria-selected', !isLogin ? 'true' : 'false');
            btnReg.setAttribute('tabindex', !isLogin ? '0' : '-1');
        }

        if (opts.focusTab) {
            var activeBtn = isLogin ? btnLogin : btnReg;
            if (activeBtn && typeof activeBtn.focus === 'function') {
                activeBtn.focus();
            }
        }
    }

    window.esSwitchAuthTab = switchAuthTab;

    function initAuthInteractions() {
        var card = document.getElementById('customer_login');
        if (card) {
            // Tab buttons & footer quick-switch links
            var tabButtons = card.querySelectorAll('[data-es-auth-tab]');
            for (var i = 0; i < tabButtons.length; i++) {
                tabButtons[i].addEventListener('click', function () {
                    var tab = this.getAttribute('data-es-auth-tab');
                    switchAuthTab(tab);
                });
            }

            var switchLinks = card.querySelectorAll('[data-es-auth-switch]');
            for (var j = 0; j < switchLinks.length; j++) {
                switchLinks[j].addEventListener('click', function (e) {
                    e.preventDefault();
                    var tab = this.getAttribute('data-es-auth-switch');
                    switchAuthTab(tab, { focusTab: false });
                });
            }

            // Keyboard navigation on [role="tablist"]
            var tablist = card.querySelector('[role="tablist"]');
            if (tablist) {
                tablist.addEventListener('keydown', function (e) {
                    var key = e.key;
                    if (key !== 'ArrowLeft' && key !== 'ArrowRight' && key !== 'Home' && key !== 'End') {
                        return;
                    }
                    var tabs = tablist.querySelectorAll('[role="tab"]');
                    if (!tabs.length) {
                        return;
                    }
                    e.preventDefault();
                    var currentIndex = 0;
                    for (var idx = 0; idx < tabs.length; idx++) {
                        if (tabs[idx].getAttribute('aria-selected') === 'true') {
                            currentIndex = idx;
                            break;
                        }
                    }
                    var nextIndex = currentIndex;
                    if (key === 'Home') {
                        nextIndex = 0;
                    } else if (key === 'End') {
                        nextIndex = tabs.length - 1;
                    } else {
                        // In RTL, ArrowLeft moves forward (next), ArrowRight moves backward (prev)
                        nextIndex = key === 'ArrowLeft'
                            ? (currentIndex + 1) % tabs.length
                            : (currentIndex - 1 + tabs.length) % tabs.length;
                    }
                    var targetTab = tabs[nextIndex].getAttribute('data-es-auth-tab');
                    switchAuthTab(targetTab, { focusTab: true });
                });
            }
        }

        // Password visibility toggles (works on login/register, reset-password .ese-auth-card, and edit-account)
        var toggles = document.querySelectorAll('.ese-auth-card [data-es-toggle-password], #customer_login [data-es-toggle-password], .es-edit-account-page [data-es-toggle-password]');
        for (var k = 0; k < toggles.length; k++) {
            toggles[k].addEventListener('click', function () {
                var targetId = this.getAttribute('data-es-toggle-password');
                var input = targetId ? document.getElementById(targetId) : null;
                if (!input) {
                    return;
                }
                var nextVisible = (input.type === 'password');
                input.type = nextVisible ? 'text' : 'password';
                this.classList.toggle('is-visible', nextVisible);
                this.setAttribute('aria-pressed', nextVisible ? 'true' : 'false');
                this.setAttribute('aria-label', nextVisible ? esT('مخفی‌سازی کلمه عبور') : esT('نمایش کلمه عبور'));
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAuthInteractions);
    } else {
        initAuthInteractions();
    }
})();
