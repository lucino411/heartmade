(function ($) {
    'use strict';

    $(document).ready(function () {
        const $gridBtn = $('#view-grid-btn');
        const $listBtn = $('#view-list-btn');
        const $container = $('#products-grid');

        // Classes for the container
        const gridClasses = 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-12';
        const listClasses = 'flex flex-col gap-4 list-view-active';

        // Classes for the buttons
        const activeBtnClasses = 'bg-primary text-white';
        const inactiveBtnClasses = 'bg-white dark:bg-slate-800 text-slate-400 hover:text-primary';

        function setCookie(name, value, days) {
            let expires = "";
            if (days) {
                const date = new Date();
                date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                expires = "; expires=" + date.toUTCString();
            }
            document.cookie = name + "=" + (value || "") + expires + "; path=/; SameSite=Lax";
        }

        function switchToGrid() {
            if ($container.hasClass('list-view-active')) {
                // Animate fade out
                $container.css('opacity', 0);

                setTimeout(() => {
                    $container.removeClass(listClasses).addClass(gridClasses);

                    // Update buttons
                    $gridBtn.removeClass(inactiveBtnClasses).addClass(activeBtnClasses);
                    $listBtn.removeClass(activeBtnClasses).addClass(inactiveBtnClasses);

                    // Save preference
                    setCookie('shop_view', 'grid', 30);

                    // Animate fade in
                    $container.css('opacity', 1);
                }, 150);
            }
        }

        function switchToList() {
            if (!$container.hasClass('list-view-active')) {
                // Animate fade out
                $container.css('opacity', 0);

                setTimeout(() => {
                    $container.removeClass(gridClasses).addClass(listClasses);

                    // Update buttons
                    $listBtn.removeClass(inactiveBtnClasses).addClass(activeBtnClasses);
                    $gridBtn.removeClass(activeBtnClasses).addClass(inactiveBtnClasses);

                    // Save preference
                    setCookie('shop_view', 'list', 30);

                    // Animate fade in
                    $container.css('opacity', 1);
                }, 150);
            }
        }

        $gridBtn.on('click', function (e) {
            e.preventDefault();
            switchToGrid();
        });

        $listBtn.on('click', function (e) {
            e.preventDefault();
            switchToList();
        });

        // Ensure opacity transition exists
        $container.css('transition', 'opacity 0.15s ease-in-out');
    });

})(jQuery);
