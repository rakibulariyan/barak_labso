(function () {
    'use strict';

    /* ============================================================
       1. SERVICE WORKER REGISTRATION & SAFE UPDATE LIFECYCLE
       ============================================================ */
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js', { scope: '/' })
                .then(function (registration) {
                    registration.addEventListener('updatefound', function () {
                        var newWorker = registration.installing;
                        if (!newWorker) return;
                        newWorker.addEventListener('statechange', function () {
                            if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                                newWorker.postMessage({ type: 'SKIP_WAITING' });
                            }
                        });
                    });
                })
                .catch(function (err) {
                    if (window.console && console.warn) {
                        console.warn('Service worker registration failed:', err);
                    }
                });
        });
    }

    /* ============================================================
       2. SMART PWA INSTALL BUTTON & iOS GUIDE MODAL
       ============================================================ */
    var deferredPrompt = null;
    var installState = 'unsupported'; // unsupported | available | pending | installed | dismissed

    function isStandaloneMode() {
        return (
            (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) ||
            window.navigator.standalone === true
        );
    }

    function isIosSafari() {
        var ua = window.navigator.userAgent || '';
        var isIos = /iPad|iPhone|iPod/.test(ua) ||
            (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        var isSafari = /Safari/.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS/.test(ua);
        return isIos && isSafari;
    }

    function getInstallButtons() {
        return Array.prototype.slice.call(document.querySelectorAll('[data-pwa-install-btn]'));
    }

    function renderInstallButtons() {
        var buttons = getInstallButtons();
        if (!buttons.length) return;

        buttons.forEach(function (btn) {
            var labelEl = btn.querySelector('[data-pwa-install-label]');
            var iconEl = btn.querySelector('[data-pwa-install-icon]');

            if (installState === 'installed' || installState === 'unsupported') {
                btn.hidden = true;
                btn.classList.add('d-none');
                btn.disabled = true;
                btn.setAttribute('aria-busy', 'false');
                return;
            }

            btn.hidden = false;
            btn.classList.remove('d-none');

            if (installState === 'pending') {
                btn.disabled = true;
                btn.setAttribute('aria-busy', 'true');
                if (iconEl) iconEl.className = 'fas fa-spinner fa-spin mr-1';
                if (labelEl) labelEl.textContent = 'Installing...';
            } else {
                btn.disabled = false;
                btn.setAttribute('aria-busy', 'false');
                if (iconEl) iconEl.className = 'fas fa-download mr-1';
                if (labelEl) labelEl.textContent = 'Install App';
            }
        });
    }

    function openIosInstallModal(triggerEl) {
        var modal = document.getElementById('pwaIosInstallModal');
        if (!modal) return;

        modal._triggerElement = triggerEl || document.activeElement;
        modal.hidden = false;
        modal.classList.add('is-open');
        document.body.classList.add('pwa-modal-open');

        var closeBtn = modal.querySelector('[data-pwa-modal-close]');
        if (closeBtn) {
            setTimeout(function () { closeBtn.focus(); }, 20);
        }
    }

    function closeIosInstallModal() {
        var modal = document.getElementById('pwaIosInstallModal');
        if (!modal || modal.hidden) return;

        modal.classList.remove('is-open');
        modal.hidden = true;
        document.body.classList.remove('pwa-modal-open');

        if (modal._triggerElement && typeof modal._triggerElement.focus === 'function' && document.contains(modal._triggerElement)) {
            modal._triggerElement.focus();
        }
        modal._triggerElement = null;
    }

    function handleInstallClick(event) {
        var btn = event.currentTarget;

        if (isStandaloneMode()) {
            installState = 'installed';
            renderInstallButtons();
            return;
        }

        if (deferredPrompt) {
            installState = 'pending';
            renderInstallButtons();

            deferredPrompt.prompt();
            deferredPrompt.userChoice
                .then(function (choiceResult) {
                    deferredPrompt = null;
                    if (choiceResult && choiceResult.outcome === 'accepted') {
                        installState = 'installed';
                    } else {
                        installState = 'dismissed';
                        try {
                            localStorage.setItem('pwa_install_dismissed_at', String(Date.now()));
                        } catch (e) {}
                    }
                    renderInstallButtons();
                })
                .catch(function () {
                    deferredPrompt = null;
                    installState = 'available';
                    renderInstallButtons();
                });
            return;
        }

        if (isIosSafari()) {
            openIosInstallModal(btn);
        }
    }

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        if (!isStandaloneMode()) {
            installState = 'available';
            renderInstallButtons();
        }
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        installState = 'installed';
        renderInstallButtons();
        if (typeof window.alert === 'function') {
            window.alert('Barak Pathology Lab has been installed successfully.');
        }
    });

    function initPwaInstall() {
        if (isStandaloneMode()) {
            installState = 'installed';
        } else if (deferredPrompt || isIosSafari()) {
            installState = 'available';
        } else {
            installState = 'unsupported';
        }

        getInstallButtons().forEach(function (btn) {
            btn.addEventListener('click', handleInstallClick);
        });

        var iosModal = document.getElementById('pwaIosInstallModal');
        if (iosModal) {
            iosModal.querySelectorAll('[data-pwa-modal-close]').forEach(function (el) {
                el.addEventListener('click', closeIosInstallModal);
            });
            iosModal.addEventListener('click', function (e) {
                if (e.target === iosModal) {
                    closeIosInstallModal();
                }
            });
        }

        renderInstallButtons();
    }

    /* ============================================================
       3. FOCUS MANAGEMENT, MODALS, DROPDOWNS, SIDEBAR & TABS
       ============================================================ */
    var FOCUSABLE_SELECTOR = [
        'a[href]:not([tabindex="-1"]):not([disabled])',
        'button:not([disabled]):not([tabindex="-1"])',
        'input:not([type="hidden"]):not([disabled]):not([tabindex="-1"])',
        'select:not([disabled]):not([tabindex="-1"])',
        'textarea:not([disabled]):not([tabindex="-1"])',
        '[tabindex]:not([tabindex="-1"]):not([disabled])'
    ].join(', ');

    function isVisible(el) {
        if (!el) return false;
        return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
    }

    function getFocusableElements(container) {
        if (!container) return [];
        return Array.prototype.slice.call(container.querySelectorAll(FOCUSABLE_SELECTOR))
            .filter(function (el) {
                return isVisible(el) && getComputedStyle(el).visibility !== 'hidden';
            });
    }

    function trapFocusInContainer(e, container) {
        if (e.key !== 'Tab' || !container) return;
        var focusables = getFocusableElements(container);
        if (!focusables.length) {
            e.preventDefault();
            return;
        }
        var first = focusables[0];
        var last = focusables[focusables.length - 1];

        if (e.shiftKey) {
            if (document.activeElement === first || !container.contains(document.activeElement)) {
                e.preventDefault();
                last.focus();
            }
        } else {
            if (document.activeElement === last || !container.contains(document.activeElement)) {
                e.preventDefault();
                first.focus();
            }
        }
    }

    function initModalAccessibility() {
        // Bootstrap 4 modal focus trap & restoration
        if (window.jQuery) {
            var $ = window.jQuery;
            var modalTriggerMap = new WeakMap();

            $(document).on('show.bs.modal', '.modal', function () {
                modalTriggerMap.set(this, document.activeElement);
            });

            $(document).on('shown.bs.modal', '.modal', function () {
                var modalEl = this;
                var focusables = getFocusableElements(modalEl);
                if (focusables.length && !modalEl.contains(document.activeElement)) {
                    focusables[0].focus();
                }
            });

            $(document).on('hidden.bs.modal', '.modal', function () {
                var trigger = modalTriggerMap.get(this);
                modalTriggerMap.delete(this);
                if (trigger && typeof trigger.focus === 'function' && document.contains(trigger)) {
                    trigger.focus();
                }
            });

            // Dropdown ARIA state sync
            $(document).on('shown.bs.dropdown', '.dropdown', function () {
                var toggle = this.querySelector('[data-toggle="dropdown"]');
                if (toggle) toggle.setAttribute('aria-expanded', 'true');
            });

            $(document).on('hidden.bs.dropdown', '.dropdown', function () {
                var toggle = this.querySelector('[data-toggle="dropdown"]');
                if (toggle) toggle.setAttribute('aria-expanded', 'false');
            });
        }

        // Global Tab trap for open modals (Bootstrap or iOS PWA modal)
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Tab') return;

            var iosModal = document.getElementById('pwaIosInstallModal');
            if (iosModal && !iosModal.hidden) {
                trapFocusInContainer(e, iosModal.querySelector('.pwa-modal-dialog') || iosModal);
                return;
            }

            var openBsModal = document.querySelector('.modal.show');
            if (openBsModal) {
                trapFocusInContainer(e, openBsModal);
            }
        });
    }

    function initDropdownKeyboard() {
        document.addEventListener('keydown', function (e) {
            var openMenu = document.querySelector('.dropdown-menu.show');
            if (!openMenu) return;

            if (e.key === 'Escape') {
                var dropdown = openMenu.closest('.dropdown');
                var toggle = dropdown ? dropdown.querySelector('[data-toggle="dropdown"]') : null;
                if (window.jQuery && toggle) {
                    window.jQuery(toggle).dropdown('hide');
                    toggle.focus();
                    e.preventDefault();
                }
                return;
            }

            if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Home' || e.key === 'End') {
                var items = Array.prototype.slice.call(
                    openMenu.querySelectorAll('.dropdown-item:not(.disabled):not([disabled]), a.btn:not(.disabled), button:not([disabled])')
                ).filter(isVisible);
                if (!items.length) return;

                e.preventDefault();
                var idx = items.indexOf(document.activeElement);
                if (e.key === 'Home') {
                    items[0].focus();
                } else if (e.key === 'End') {
                    items[items.length - 1].focus();
                } else if (e.key === 'ArrowDown') {
                    items[(idx + 1) % items.length].focus();
                } else if (e.key === 'ArrowUp') {
                    items[(idx - 1 + items.length) % items.length].focus();
                }
            }
        });
    }

    function initSidebarKeyboard() {
        var sidebarNav = document.querySelector('.nav-sidebar');
        if (!sidebarNav) return;

        // Sync initial aria-expanded on treeview toggles
        sidebarNav.querySelectorAll('.nav-item').forEach(function (item) {
            var submenu = item.querySelector(':scope > .nav-treeview');
            var toggle = item.querySelector(':scope > .nav-link');
            if (submenu && toggle) {
                toggle.setAttribute('aria-expanded', item.classList.contains('menu-open') ? 'true' : 'false');
            }
        });

        sidebarNav.addEventListener('click', function (e) {
            var link = e.target.closest('.nav-link');
            if (!link) return;
            var parentItem = link.parentElement;
            if (parentItem && parentItem.querySelector(':scope > .nav-treeview')) {
                setTimeout(function () {
                    link.setAttribute('aria-expanded', parentItem.classList.contains('menu-open') ? 'true' : 'false');
                }, 50);
            }
        });

        sidebarNav.addEventListener('keydown', function (e) {
            var link = e.target.closest('.nav-link');
            if (!link) return;

            var visibleLinks = Array.prototype.slice.call(sidebarNav.querySelectorAll('.nav-link')).filter(isVisible);
            var idx = visibleLinks.indexOf(link);
            var parentItem = link.parentElement;
            var hasSubmenu = parentItem && parentItem.querySelector(':scope > .nav-treeview');

            if (e.key === ' ' && (link.getAttribute('href') === '#' || link.getAttribute('href') === 'javascript:void(0)')) {
                e.preventDefault();
                link.click();
                return;
            }

            if (e.key === 'ArrowDown' && idx !== -1) {
                e.preventDefault();
                visibleLinks[(idx + 1) % visibleLinks.length].focus();
            } else if (e.key === 'ArrowUp' && idx !== -1) {
                e.preventDefault();
                visibleLinks[(idx - 1 + visibleLinks.length) % visibleLinks.length].focus();
            } else if (e.key === 'ArrowRight' && hasSubmenu) {
                e.preventDefault();
                if (!parentItem.classList.contains('menu-open')) {
                    link.click();
                } else {
                    var firstChild = parentItem.querySelector('.nav-treeview .nav-link');
                    if (firstChild && isVisible(firstChild)) firstChild.focus();
                }
            } else if (e.key === 'ArrowLeft') {
                if (hasSubmenu && parentItem.classList.contains('menu-open')) {
                    e.preventDefault();
                    link.click();
                } else {
                    var parentTree = link.closest('.nav-treeview');
                    if (parentTree) {
                        e.preventDefault();
                        var ownerLink = parentTree.parentElement.querySelector(':scope > .nav-link');
                        if (ownerLink) ownerLink.focus();
                    }
                }
            }
        });
    }

    function initTabKeyboard() {
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight' && e.key !== 'Home' && e.key !== 'End') return;
            var tab = e.target.closest('[role="tab"], .nav-tabs .nav-link, .nav-pills:not(.nav-sidebar) .nav-link');
            if (!tab) return;

            var tabList = tab.closest('[role="tablist"], .nav-tabs, .nav-pills');
            if (!tabList) return;

            var tabs = Array.prototype.slice.call(
                tabList.querySelectorAll('[role="tab"], .nav-link')
            ).filter(isVisible);
            if (tabs.length < 2) return;

            var idx = tabs.indexOf(tab);
            if (idx === -1) return;

            e.preventDefault();
            var nextIdx = idx;
            if (e.key === 'ArrowRight') nextIdx = (idx + 1) % tabs.length;
            else if (e.key === 'ArrowLeft') nextIdx = (idx - 1 + tabs.length) % tabs.length;
            else if (e.key === 'Home') nextIdx = 0;
            else if (e.key === 'End') nextIdx = tabs.length - 1;

            tabs[nextIdx].focus();
            if (tabs[nextIdx].getAttribute('data-toggle') === 'tab' || tabs[nextIdx].getAttribute('data-toggle') === 'pill') {
                tabs[nextIdx].click();
            }
        });
    }

    function initRoleButtonActivation() {
        document.addEventListener('keydown', function (e) {
            var target = e.target;
            if (!target) return;

            if (target.tagName === 'A' && target.getAttribute('role') === 'button' && e.key === ' ') {
                e.preventDefault();
                target.click();
                return;
            }

            if (target.getAttribute('role') === 'button' && target.tagName !== 'BUTTON' && target.tagName !== 'A') {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    target.click();
                }
            }
        });
    }

    /* ============================================================
       4. GLOBAL KEYBOARD SHORTCUTS (Escape, / and Ctrl+K)
       ============================================================ */
    function isEditableElement(el) {
        if (!el) return false;
        var tag = el.tagName;
        return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable;
    }

    function findPageSearchInput() {
        var selectors = [
            '.dataTables_filter input[type="search"]',
            'input[type="search"]:not([disabled])',
            'input[name="search"]:not([disabled])',
            '#searchInput:not([disabled])',
            '[data-search-input]:not([disabled])'
        ];
        for (var i = 0; i < selectors.length; i++) {
            var el = document.querySelector(selectors[i]);
            if (el && isVisible(el)) return el;
        }
        return null;
    }

    function initGlobalShortcuts() {
        document.addEventListener('keydown', function (e) {
            // Escape closes iOS modal or mobile sidebar overlay
            if (e.key === 'Escape') {
                var iosModal = document.getElementById('pwaIosInstallModal');
                if (iosModal && !iosModal.hidden) {
                    e.preventDefault();
                    closeIosInstallModal();
                    return;
                }

                if (document.body.classList.contains('sidebar-open') && !document.querySelector('.modal.show')) {
                    var pushBtn = document.querySelector('[data-widget="pushmenu"]');
                    if (pushBtn) {
                        pushBtn.click();
                        pushBtn.focus();
                    }
                    return;
                }
            }

            // Do not hijack when a modal is open
            if (document.querySelector('.modal.show') || (document.getElementById('pwaIosInstallModal') && !document.getElementById('pwaIosInstallModal').hidden)) {
                return;
            }

            // '/' or 'Ctrl+K' focuses existing page search input if one exists
            var isCtrlK = (e.ctrlKey || e.metaKey) && !e.altKey && e.key.toLowerCase() === 'k';
            var isSlash = !e.ctrlKey && !e.metaKey && !e.altKey && e.key === '/' && !isEditableElement(document.activeElement);

            if (isCtrlK || isSlash) {
                var searchInput = findPageSearchInput();
                if (searchInput) {
                    e.preventDefault();
                    searchInput.focus();
                    if (typeof searchInput.select === 'function') {
                        searchInput.select();
                    }
                }
            }
        });
    }

    /* ============================================================
       INITIALIZE ON DOM READY
       ============================================================ */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initPwaInstall();
            initModalAccessibility();
            initDropdownKeyboard();
            initSidebarKeyboard();
            initTabKeyboard();
            initRoleButtonActivation();
            initGlobalShortcuts();
        });
    } else {
        initPwaInstall();
        initModalAccessibility();
        initDropdownKeyboard();
        initSidebarKeyboard();
        initTabKeyboard();
        initRoleButtonActivation();
        initGlobalShortcuts();
    }
})();
