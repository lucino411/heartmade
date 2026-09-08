/**
 * Megamenu Navigation Logic
 */
(function() {
    var initialized = false;

    function initNavigation() {
        if (initialized) return;
        initialized = true;

        const nav = document.getElementById('main-navigation');
        const overlay = document.getElementById('mega-menu-overlay');

        if (!nav) return;

        const triggers = nav.querySelectorAll('.mega-menu-trigger');
        const menus = nav.querySelectorAll('.mega-menu-content');
        let closeTimeout = null;

        function closeAll() {
            menus.forEach(menu => menu.classList.remove('show'));
            if (overlay) overlay.classList.add('hidden');
        }

        function cancelClose() {
            if (closeTimeout) {
                clearTimeout(closeTimeout);
                closeTimeout = null;
            }
        }

        function startClose() {
            cancelClose();
            closeTimeout = setTimeout(closeAll, 250);
        }

        function showMegaMenu(menuId) {
            cancelClose();
            const targetMenu = nav.querySelector('.mega-menu-content[data-menu-id="' + menuId + '"]');
            if (targetMenu) {
                menus.forEach(menu => {
                    if (menu !== targetMenu) menu.classList.remove('show');
                });
                targetMenu.classList.add('show');
                if (overlay) overlay.classList.remove('hidden');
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
