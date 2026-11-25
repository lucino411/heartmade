/**
 * Megamenu Navigation Logic
 */
(function() {
    var initialized = false;

    function initNavigation() {
        if (initialized) return;
        initialized = true;

        const headerEl = document.querySelector('header');
        let lastSiteHeaderHeight = null;
        function syncSiteHeaderHeight() {
            if (!headerEl) return;
            const h = Math.round(headerEl.offsetHeight);
            if (h > 0 && h !== lastSiteHeaderHeight) {
                lastSiteHeaderHeight = h;
                document.documentElement.style.setProperty('--site-header-height', h + 'px');
            }
        }
        syncSiteHeaderHeight();
        window.addEventListener('load', syncSiteHeaderHeight);
        let headerResizeRaf = null;
        window.addEventListener('resize', function () {
            if (headerResizeRaf) cancelAnimationFrame(headerResizeRaf);
            headerResizeRaf = requestAnimationFrame(syncSiteHeaderHeight);
        });

        const nav = document.getElementById('main-navigation');
        const overlay = document.getElementById('mega-menu-overlay');

        if (!nav) return;

        const triggers = nav.querySelectorAll('.mega-menu-trigger');
        const menus = nav.querySelectorAll('.mega-menu-content');
        let closeTimeout = null;

        function closeAll() {
            menus.forEach(menu => menu.classList.remove('show'));
            if (overlay) {
                overlay.classList.remove('opacity-100', 'pointer-events-auto');
                overlay.classList.add('opacity-0', 'pointer-events-none');
            }
        }

        function cancelClose() {
            if (closeTimeout) {
                clearTimeout(closeTimeout);
                closeTimeout = null;
            }
        }

        function startClose() {
            cancelClose();
            closeTimeout = setTimeout(closeAll, 300);
        }

        function showMegaMenu(menuId) {
            cancelClose();
            const targetMenu = nav.querySelector('.mega-menu-content[data-menu-id="' + menuId + '"]');
            if (targetMenu) {
                menus.forEach(menu => {
                    if (menu !== targetMenu) menu.classList.remove('show');
                });
                targetMenu.classList.add('show');
                if (overlay) {
                    overlay.classList.remove('opacity-0', 'pointer-events-none');
                    overlay.classList.add('opacity-100', 'pointer-events-auto');
                }
            }
        }

        triggers.forEach(function (trigger) {
            trigger.addEventListener('mouseenter', function () {
                const menuId = this.dataset.megaMenu;
                if (menuId) {
                    showMegaMenu(menuId);
                } else {
                    closeAll();
                    cancelClose();
                }
            });

            trigger.addEventListener('mouseleave', function () {
                startClose();
            });
        });

        menus.forEach(function (menu) {
            menu.addEventListener('mouseenter', function () {
                cancelClose();
            });

            menu.addEventListener('mouseleave', function () {
                startClose();
            });
        });

        // Close when mouse leaves nav entirely
        nav.addEventListener('mouseleave', function () {
            startClose();
        });

        // Close on Escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeAll();
                cancelClose();
            }
        });

        // Close when clicking overlay
        if (overlay) {
            overlay.addEventListener('click', function () {
                closeAll();
                cancelClose();
            });
        }

        // Megamenu Category Tabs switching (hover and focus)
        const categoryTabs = nav.querySelectorAll('.megamenu-category-tab');
        categoryTabs.forEach(function (tab) {
            function activateTab() {
                const targetId = tab.dataset.catTarget;
                if (!targetId) return;

                const parentMenu = tab.closest('.mega-menu-content');
                if (!parentMenu) return;

                // Reset all tabs in this menu
                parentMenu.querySelectorAll('.megamenu-category-tab').forEach(function (t) {
                    t.classList.remove('active', 'border-primary', 'bg-primary/[0.07]', 'text-primary', 'font-bold', 'dark:bg-primary/20');
                    t.classList.add('text-on-surface/80', 'dark:text-slate-200', 'border-transparent');
                    const arrow = t.querySelector('.megamenu-tab-arrow');
                    if (arrow) {
                        arrow.classList.add('opacity-0', '-translate-x-1');
                    }
                });

                // Activate current tab
                tab.classList.add('active', 'border-primary', 'bg-primary/[0.07]', 'text-primary', 'font-bold', 'dark:bg-primary/20');
                tab.classList.remove('text-on-surface/80', 'dark:text-slate-200', 'border-transparent');
                const activeArrow = tab.querySelector('.megamenu-tab-arrow');
                if (activeArrow) {
                    activeArrow.classList.remove('opacity-0', '-translate-x-1');
                }

                // Switch Column 2: Product panels with micro-fade animation
                parentMenu.querySelectorAll('.megamenu-products-panel').forEach(function (panel) {
                    if (panel.dataset.catPanel === targetId) {
                        panel.classList.remove('hidden');
                        panel.classList.add('megamenu-panel-enter');
                    } else {
                        panel.classList.add('hidden');
                        panel.classList.remove('megamenu-panel-enter');
                    }
                });

                // Switch Column 3: Promo cards with micro-fade animation
                parentMenu.querySelectorAll('.megamenu-card-panel').forEach(function (card) {
                    if (card.dataset.catCard === targetId) {
                        card.classList.remove('hidden');
                        card.classList.add('megamenu-panel-enter');
                    } else {
                        card.classList.add('hidden');
                        card.classList.remove('megamenu-panel-enter');
                    }
                });
            }

            tab.addEventListener('mouseenter', activateTab);
            tab.addEventListener('focus', activateTab);
        });

        // Active Menu Highlighting (Client-side fallback)
        try {
            const currentPath = window.location.pathname.replace(/\/$/, "");
            if (currentPath) {
                const navLinks = nav.querySelectorAll('a.mega-menu-trigger');
                navLinks.forEach(link => {
                    const linkUrl = new URL(link.href);
                    const linkPath = linkUrl.pathname.replace(/\/$/, "");
                    if (linkPath === currentPath) {
                        link.classList.remove('border-b-transparent', 'text-[#4c739a]', 'dark:text-slate-400');
                        link.classList.add('border-b-primary', 'text-primary');
                    }
                });
            }
        } catch(e) {}
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initNavigation);
    } else {
        initNavigation();
    }
})();
