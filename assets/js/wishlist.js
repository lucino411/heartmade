(function () {
    const WISHLIST_KEY = 'heartmade_wishlist';
    const PATH_FILLED = 'm480-120-58-52q-101-91-167-157T150-447.5Q111-500 95.5-544T80-634q0-94 63-157t157-63q52 0 99 22t81 62q34-40 81-62t99-22q94 0 157 63t63 157q0 46-15.5 90T810-447.5Q771-395 705-329T538-172l-58 52Z';
    const PATH_OUTLINE = 'm480-120-58-52q-101-91-167-157T150-447.5Q111-500 95.5-544T80-634q0-94 63-157t157-63q52 0 99 22t81 62q34-40 81-62t99-22q94 0 157 63t63 157q0 46-15.5 90T810-447.5Q771-395 705-329T538-172l-58 52Zm0-108q96-86 158-147.5t98-107q36-45.5 50-81t14-70.5q0-60-40-100t-100-40q-47 0-87 26.5T518-680h-76q-15-41-55-67.5T300-774q-60 0-100 40t-40 100q0 35 14 70.5t50 81q36 45.5 98 107T480-228Zm0-273Z';

    function getWishlist() {
        const stored = localStorage.getItem(WISHLIST_KEY);
        return stored ? JSON.parse(stored) : [];
    }

    function saveWishlist(wishlist) {
        localStorage.setItem(WISHLIST_KEY, JSON.stringify(wishlist));
        setCookie('heartmade_wishlist_ids', wishlist.join(','), 30);
    }

    function setCookie(name, value, days) {
        let expires = "";
        if (days) {
            const date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            expires = "; expires=" + date.toUTCString();
        }
        document.cookie = name + "=" + (value || "") + expires + "; path=/";
    }

    function toggleWishlist(productId, btn) {
        let wishlist = getWishlist();
        const index = wishlist.indexOf(productId);
        let message = '';

        if (index > -1) {
            wishlist.splice(index, 1);
            message = typeof wt_wishlist_params !== 'undefined' ? wt_wishlist_params.i18n_removed : 'Removed from favorites';
        } else {
            wishlist.push(productId);
            message = typeof wt_wishlist_params !== 'undefined' ? wt_wishlist_params.i18n_added : 'Added to favorites';
        }

        saveWishlist(wishlist);
        updateButtons();

        // Animate card removal if currently viewing the wishlist page
        if (index > -1 && btn && window.location.search.includes('view=wishlist')) {
            const card = btn.closest('.product, .group.flex-col, .flex-col.gap-3') || btn.closest('#products-grid > *');
            if (card) {
                card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                card.style.opacity = '0';
                card.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    card.remove();
                    const remaining = document.querySelectorAll('#products-grid .product, #products-grid > .group, #products-grid > div');
                    if (remaining.length === 0) {
                        window.location.reload();
                    }
                }, 300);
            }
        }

        // Toastr notification
        if (typeof toastr !== 'undefined') {
            toastr.options = {
                "positionClass": "toast-top-right",
                "progressBar": true,
                "timeOut": "3000",
                "preventDuplicates": true
            };
            if (index > -1) {
                // Was removed
                toastr.info(message);
            } else {
                // Was added
                toastr.success(message);
            }
        }
    }

    function updateButtons() {
        let wishlist = getWishlist();

        // Auto-purge ghost/deleted IDs if viewing wishlist page with 0 results
        if (window.location.search.includes('view=wishlist')) {
            const hasProducts = document.querySelector('#products-grid .product, #products-grid > .group, #products-grid > div');
            if (!hasProducts && wishlist.length > 0) {
                saveWishlist([]);
                wishlist = [];
            }
        }

        // Update product grid buttons
        document.querySelectorAll('.wishlist-btn').forEach(btn => {
            const productId = btn.getAttribute('data-product-id');
            const path = btn.querySelector('svg path');
            if (wishlist.includes(productId)) {
                btn.classList.add('is-active');
                if (path) path.setAttribute('d', PATH_FILLED);
            } else {
                btn.classList.remove('is-active');
                if (path) path.setAttribute('d', PATH_OUTLINE);
            }
        });

        // Update header counter
        const counter = document.getElementById('wishlist-count');
        if (counter) {
            const count = wishlist.length;
            counter.textContent = count;
            if (count > 0) {
                counter.classList.remove('hidden');
            } else {
                counter.classList.add('hidden');
            }
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Sync localStorage with cookie
        saveWishlist(getWishlist());
        
        updateButtons();

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.wishlist-btn');
            if (btn) {
                e.preventDefault();
                const productId = btn.getAttribute('data-product-id');
                toggleWishlist(productId, btn);
            }
        });

        // Listen for WooCommerce AJAX updates
        jQuery(document.body).on('updated_wc_div', function () {
            updateButtons();
        });
    });

    // Fallback if DOMContentLoaded already fired
    if (document.readyState === 'interactive' || document.readyState === 'complete') {
        updateButtons();
    }
})();
