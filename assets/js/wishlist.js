(function () {
    const WISHLIST_KEY = 'heartmade_wishlist';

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

    function toggleWishlist(productId) {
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
        const wishlist = getWishlist();

        // Update product grid buttons
        document.querySelectorAll('.wishlist-btn').forEach(btn => {
            const productId = btn.getAttribute('data-product-id');
            if (wishlist.includes(productId)) {
                btn.classList.add('is-active');
            } else {
                btn.classList.remove('is-active');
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
                toggleWishlist(productId);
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
