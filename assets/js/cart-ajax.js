(function ($) {
    'use strict';

    $(document).ready(function () {
        const $body = $(document.body);
        let lastAddedWasReserva = false;

        // Hide/show minus button based on quantity
        function toggleMinusButton($input) {
            const $container = $input.closest('.quantity');
            const qty = parseInt($input.val()) || 1;
            const $minusBtn = $container.find('.minus');
            
            if (qty <= 1) {
                $minusBtn.css('visibility', 'hidden');
            } else {
                $minusBtn.css('visibility', 'visible');
            }
        }

        // Initial check for all quantity inputs
        $('.woocommerce-cart-form .qty').each(function() {
            toggleMinusButton($(this));
        });

        // Sincronizar badges de cantidad de artículos en la página del carrito
        function updateCartBagBadge(customCount) {
            const $normalBadge = $('#cart-normal-count-badge');
            if ($normalBadge.length) {
                let normalCount = 0;
                $('.cart-section-normal .qty').each(function() {
                    normalCount += parseInt($(this).val()) || 0;
                });
                $normalBadge.text(normalCount === 1 ? '1 artículo en tu carrito' : normalCount + ' artículos en tu carrito');
            }

            const $reservaBadge = $('#cart-reserva-count-badge');
            if ($reservaBadge.length) {
                let reservaCount = 0;
                $('.cart-section-reserva .qty').each(function() {
                    reservaCount += parseInt($(this).val()) || 0;
                });
                $reservaBadge.text(reservaCount === 1 ? '1 artículo en reserva' : reservaCount + ' artículos en reserva');
            }

            const $badge = $('#cart-bag-count-badge');
            if (!$badge.length) return;

            let count = 0;
            if (typeof customCount === 'number') {
                count = customCount;
            } else {
                $('.woocommerce-cart-form .qty').each(function() {
                    count += parseInt($(this).val()) || 0;
                });
            }

            const label = count === 1 ? '1 artículo en tu carrito' : count + ' artículos en tu carrito';
            $badge.text(label);
        }

        // When quantity changes, toggle minus button and sync bag badge
        $(document).on('input change', '.woocommerce-cart-form .qty', function() {
            toggleMinusButton($(this));
            updateCartBagBadge();
        });

        // AJAX quantity update for main cart page (without clicking Update cart button)
        $(document).on('change', '.woocommerce-cart-form .qty', function() {
            const $form = $('.woocommerce-cart-form');
            const nonce = $form.find('input[name="woocommerce-cart-nonce"]').val();
            
            // Show loading state
            $('body').addClass('wc-cart-processing');
            
            $.ajax({
                type: 'POST',
                url: wt_cart_params.ajax_url,
                data: {
                    action: 'wt_update_cart_page',
                    cart: $form.serialize(),
                    nonce: nonce
                },
                success: function(response) {
                    if (response.success && response.data.fragments) {
                        $.each(response.data.fragments, function(key, html) {
                            $(key).replaceWith(html);
                        });
                        
                        // Re-check minus buttons after fragments are replaced
                        setTimeout(function() {
                            $('.woocommerce-cart-form .qty').each(function() {
                                toggleMinusButton($(this));
                            });
                        }, 100);
                    }
                    
                    $body.trigger('updated_cart_totals');
                    $body.trigger('updated_wc_div');
                },
                complete: function() {
                    $body.removeClass('wc-cart-processing');
                }
            });
        });

        // Update minus button visibility and sync bag badge on plus/minus click
        $(document).on('click', '.woocommerce-cart-form .quantity .minus, .woocommerce-cart-form .quantity .plus', function() {
            const $input = $(this).siblings('.qty');
            setTimeout(function() {
                toggleMinusButton($input);
                updateCartBagBadge();
            }, 10);
        });

        // Sincronizar altura real del header para posicionar el carrito lateral bajo él
        const syncHeaderHeight = () => {
            const header = document.querySelector('header');
            if (header) {
                document.documentElement.style.setProperty('--site-header-height', header.offsetHeight + 'px');
            }
        };
        syncHeaderHeight();
        $(window).on('resize', syncHeaderHeight);

        const updateLayout = () => {
            syncHeaderHeight();
            const $status = $('#side-cart-status');
            const $cart = $('#persistent-cart');
            const $main = $('main');

            if ($status.length && $main.length) {
                const count = parseInt($status.attr('data-items-count') || '0');
                const isEmpty = count === 0;

                // Detect which page we're on based on main element's classes or ID
                const isSingleProduct = $main.attr('id') === 'single-product-main' || $main.hasClass('single-product-main');

                if (isSingleProduct) {
                    if (isEmpty) {
                        $cart.addClass('hidden');
                        $main.removeClass('has-persistent-cart');
                    } else {
                        $cart.removeClass('hidden');
                        $main.addClass('has-persistent-cart');
                    }
                }
            }
        };

        // Sincronizar visibilidad del banner de doble grupo (AliExpress) y selectores
        function syncCartGroupsBanner() {
            const $normalItems = $('.cart-section-normal .cart_item');
            const $reservaItems = $('.cart-section-reserva .cart_item');
            const hasNormal = $normalItems.length > 0;
            const hasReserva = $reservaItems.length > 0;
            const hasBoth = hasNormal && hasReserva;

            const $bannerWrapper = $('#cart-both-groups-banner-wrapper');
            const $banner = $('#cart-both-groups-banner');

            if (!hasBoth) {
                if ($banner.length) {
                    $banner.stop(true, true).slideUp(150, function() {
                        $(this).remove();
                    });
                }
                $bannerWrapper.empty();

                // Remover selectores circulares si ya no coexisten ambos grupos
                $('.radio-cart-group').closest('label').remove();

                // Restaurar opacidad si el grupo restante estaba inactivo
                $('.cart-group-box').removeClass('opacity-70 opacity-60 is-inactive-group');

                // Ocultar badge de compra inmediata y ajustar resumen al grupo restante
                $('#summary-normal-badge-bottom').addClass('hidden');
                if (hasReserva && !hasNormal) {
                    $('#summary-title').text('Resumen de la reserva');
                    $('#btn-cart-proceed span').text('Finalizar Reserva');
                    $('#summary-reserva-badge-bottom').removeClass('hidden');
                } else if (hasNormal && !hasReserva) {
                    $('#summary-title').text('Resumen del pedido');
                    $('#btn-cart-proceed span').text('Finalizar Compra');
                    $('#summary-reserva-badge-bottom').addClass('hidden');
                }
            }
        }

        // Standard WooCommerce fragment refresh events
        $body.on('removed_from_cart updated_cart_totals added_to_cart updated_wc_div item_removed_from_classic_cart wc_fragments_refreshed', function () {
            updateLayout();
            updateCartBagBadge();
            syncCartGroupsBanner();
        });

        // Al remover ítem mediante llamada AJAX de WooCommerce, forzar actualización del contador del header
        $body.on('item_removed_from_classic_cart removed_from_cart updated_wc_div', function () {
            $(document.body).trigger('wc_fragment_refresh');
        });

        // Show success notification on add to cart
        $body.on('added_to_cart', function () {
            if (typeof toastr !== 'undefined' && typeof wt_cart_params !== 'undefined') {
                const msg = (lastAddedWasReserva && wt_cart_params.i18n_added_reserva)
                    ? wt_cart_params.i18n_added_reserva
                    : wt_cart_params.i18n_added_to_cart;
                if (msg) {
                    toastr.options = {
                        "positionClass": "toast-top-right",
                        "progressBar": true,
                        "timeOut": "3000",
                        "preventDuplicates": true
                    };
                    toastr.success(msg);
                }
            }
            lastAddedWasReserva = false;
        });

        // Event for standard AJAX Add to Cart button from WooCommerce
        $body.on('wc_fragments_refreshed wc_fragments_loaded', function () {
            updateLayout();
        });

        $body.on('click', '.cart-qty-btn', function (e) {
            e.preventDefault();
            const $btn = $(this);
            const $container = $btn.closest('[data-cart-key]');
            const cartKey = $container.data('cart-key');
            const $value = $container.find('.cart-qty-value');
            let qty = parseInt($value.text());
            const isAdding = $btn.hasClass('plus');

            if (isAdding) {
                qty++;
            } else {
                qty--;
            }

            // Show loading state
            $container.css('opacity', '0.5').css('pointer-events', 'none');

            $.ajax({
                type: 'POST',
                url: wt_cart_params.ajax_url,
                data: {
                    action: 'wt_update_cart_qty',
                    cart_key: cartKey,
                    new_qty: qty,
                    nonce: wt_cart_params.nonce
                },
                success: function (response) {
                    if (response.success && response.data.fragments) {
                        // Standard WooCommerce fragment replacement logic
                        $.each(response.data.fragments, function (key, value) {
                            $(key).replaceWith(value);
                        });

                        // Show appropriate toast message
                        if (typeof toastr !== 'undefined' && typeof wt_cart_params !== 'undefined') {
                            toastr.options = {
                                "positionClass": "toast-top-right",
                                "progressBar": true,
                                "timeOut": "3000",
                                "preventDuplicates": true
                            };
                            if (isAdding) {
                                toastr.success(wt_cart_params.i18n_added_to_cart);
                            } else {
                                toastr.info(wt_cart_params.i18n_qty_updated || 'Cantidad actualizada');
                            }
                        }

                        // Trigger standard events to notify other components
                        $body.trigger('added_to_cart', [response.data.fragments, response.data.cart_hash]);
                        $body.trigger('updated_wc_div');
                    } else {
                        console.error('Cart update failed');
                        location.reload();
                    }
                },
                error: function () {
                    console.error('AJAX error');
                    location.reload();
                }
            });
        });

        // Listen for standard Single Product add to cart form submission
        $body.on('submit', 'form.cart', function (e) {
            const $form = $(this);
            const isBuyNow = $form.find('.input-buy-now').val() === '1';

            // ÚNICAMENTE "Comprar ahora" salta el carrito con envío HTTP estándar directo a Checkout
            if (isBuyNow) {
                return true;
            }

            e.preventDefault();

            const isReservaSubmit = $form.find('.input-is-reserva').val() === '1';
            const $btn = $form.find('button[type="submit"]');
            const $reservaBtn = $form.find('.btn-abrir-reserva');

            // Show loading state
            $btn.css('opacity', '0.7').css('pointer-events', 'none');

            // Gather all form data
            let productId = '';
            const formData = $form.serializeArray().filter(item => {
                if (item.name === 'add-to-cart') {
                    productId = item.value;
                    return false;
                }
                return true;
            });

            // Append standard AJAX action, nonce and product_id if we moved it
            if (productId) {
                formData.push({ name: 'product_id', value: productId });
            }
            formData.push({ name: 'action', value: 'wt_ajax_add_to_cart' });
            formData.push({ name: 'nonce', value: wt_cart_params.nonce });

            $.ajax({
                type: 'POST',
                url: wt_cart_params.ajax_url,
                data: $.param(formData),
                success: function (response) {
                    if (response.error) {
                        if (response.fragments) {
                            $.each(response.fragments, function (key, value) {
                                $(key).replaceWith(value);
                            });
                            // Trigger fragment refresh so Toastr catches the error
                            $body.trigger('wc_fragment_refreshed');
                        } else if (response.product_url) {
                            return window.location = response.product_url;
                        }
                        return;
                    }

                    if (response.fragments) {
                        lastAddedWasReserva = isReservaSubmit;

                        // Standard WooCommerce fragment replacement logic
                        $.each(response.fragments, function (key, value) {
                            $(key).replaceWith(value);
                        });

                        // Trigger standard events to notify other components
                        $body.trigger('added_to_cart', [response.fragments, response.cart_hash]);
                        $body.trigger('updated_wc_div');
                    }
                },
                error: function (xhr, status, error) {
                    console.error('AJAX add to cart failed:', status, error);
                },
                complete: function () {
                    $btn.css('opacity', '').css('pointer-events', '');

                    // Restaurar botón "Reservar" y reiniciar banderas para futuros clics en "Añadir al carrito"
                    $reservaBtn.each(function () {
                        this.disabled = false;
                        if (this.dataset && this.dataset.originalHtml) {
                            this.innerHTML = this.dataset.originalHtml;
                        }
                    });
                    $form.find('.input-is-reserva').val('0');
                    $form.find('.input-reserva-now').val('0');
                }
            });
        });

        // Initial check
        updateLayout();

        // Convert WooCommerce notices to Toastr
        if (typeof toastr !== 'undefined') {
            toastr.options = {
                "positionClass": "toast-top-right",
                "progressBar": true,
                "timeOut": "4000",
                "preventDuplicates": true
            };

            function convertNoticesToToastr() {
                var $notices = $('.woocommerce-message, .woocommerce-success, .woocommerce-info, .woocommerce-error');
                
                $notices.each(function() {
                    var $this = $(this);
                    
                    // If it's a list (like checkout errors), show a toast for each item
                    if ($this.is('ul')) {
                        $this.find('li').each(function() {
                            var message = $(this).text().trim();
                            if (message) {
                                var lowerMsg = message.toLowerCase();
                                if (lowerMsg.indexOf('correo') !== -1 || lowerMsg.indexOf('email') !== -1 || lowerMsg.indexOf('confirm') !== -1) {
                                    // Ignorar avisos de confirmación de email (propios de WooCommerce)
                                    return;
                                }
                                if ($this.hasClass('woocommerce-success') || $this.hasClass('woocommerce-message')) {
                                    toastr.success(message);
                                } else if ($this.hasClass('woocommerce-info')) {
                                    toastr.info(message);
                                } else if ($this.hasClass('woocommerce-error')) {
                                    toastr.error(message);
                                }
                            }
                        });
                        $this.hide();
                    } else {
                        var message = $this.text().trim();
                        if (message) {
                            var lowerMsg = message.toLowerCase();
                            if (lowerMsg.indexOf('correo') !== -1 || lowerMsg.indexOf('email') !== -1 || lowerMsg.indexOf('confirm') !== -1) {
                                // Ignorar avisos de confirmación de email (propios de WooCommerce)
                                $this.hide();
                                return;
                            }
                            if ($this.hasClass('woocommerce-success') || $this.hasClass('woocommerce-message')) {
                                toastr.success(message);
                            } else if ($this.hasClass('woocommerce-info')) {
                                toastr.info(message);
                            } else if ($this.hasClass('woocommerce-error')) {
                                toastr.error(message);
                            }
                        }
                        $this.hide();
                    }
                });
                
                // Also hide the wrapper groups so they don't leave empty spaces or raw text if unformatted
                $('.woocommerce-NoticeGroup').hide();
            }

            // Check on page load
            convertNoticesToToastr();

            // Check for success messages on events (added checkout_error)
            $(document.body).on('wc_fragment_refreshed updated_checkout checkout_error', function(e) {
                // Add a small delay to ensure WooCommerce has finished injecting the DOM elements
                setTimeout(function() {
                    convertNoticesToToastr();
                }, 50);
            });

            // Handle My Account address save - check on page load with delay
            if ($('.woocommerce-MyAccount-content').length) {
                // Wait for page to fully load and check for address success message
                setTimeout(function() {
                    convertNoticesToToastr();
                    
                    // Check if this looks like an address form page
                    if ($('button[name="save_address"]').length) {
                        // Check for address changed message
                        var addressMessage = $('.woocommerce-MyAccount-content').text();
                        if (addressMessage.indexOf('Address') !== -1 && addressMessage.indexOf('changed') !== -1) {
                            convertNoticesToToastr();
                        }
                    }
                }, 500);
            }

            // Use MutationObserver to detect new notices on My Account pages
            if ($('.woocommerce-MyAccount-content').length && typeof MutationObserver !== 'undefined') {
                var observer = new MutationObserver(function(mutations) {
                    convertNoticesToToastr();
                });
                
                observer.observe(document.body, {
                    childList: true,
                    subtree: true,
                    characterData: true
                });
            }
        }

        // ==========================================
        // Manejador AliExpress: Alternar Grupo de Carrito (Normal vs Reserva)
        // ==========================================
        $(document).on('change', '.radio-cart-group', function() {
            var selectedGroup = $(this).val();
            var $allBoxes = $('.cart-group-box');
            var $targetBox = $('.cart-group-box[data-group="' + selectedGroup + '"]');

            // Sincronizar todos los radios de fila del mismo grupo
            $('.radio-cart-group[value="' + selectedGroup + '"]').prop('checked', true);
            $('.radio-cart-group[value!="' + selectedGroup + '"]').prop('checked', false);

            // 1. Efecto visual inmediato
            $allBoxes.removeClass('border-slate-900 dark:border-slate-100 border-primary bg-white dark:bg-slate-900 bg-primary/[0.03] dark:bg-primary/[0.08] shadow-md ring-2 ring-slate-900/10 ring-primary/20 is-active-group')
                     .addClass('border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 opacity-70 hover:opacity-100 is-inactive-group');

            var hasBothGroups = $('.cart-group-box').length > 1;

            if (selectedGroup === 'reserva') {
                $targetBox.removeClass('border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 opacity-70 hover:opacity-100 is-inactive-group')
                          .addClass('border-primary bg-primary/[0.03] dark:bg-primary/[0.08] shadow-md ring-2 ring-primary/20 is-active-group');
                $('#summary-title').text('Resumen de la reserva');
                $('#btn-cart-proceed span').text('Finalizar Reserva');
                $('#summary-normal-badge-bottom').addClass('hidden');
                $('#summary-reserva-badge-bottom').removeClass('hidden');
            } else {
                $targetBox.removeClass('border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 opacity-70 hover:opacity-100 is-inactive-group')
                          .addClass('border-slate-900 dark:border-slate-100 bg-white dark:bg-slate-900 shadow-md ring-2 ring-slate-900/10 is-active-group');
                $('#summary-title').text('Resumen del pedido');
                $('#btn-cart-proceed span').text('Finalizar Compra');
                $('#summary-reserva-badge-bottom').addClass('hidden');
                if (hasBothGroups) {
                    $('#summary-normal-badge-bottom').removeClass('hidden');
                } else {
                    $('#summary-normal-badge-bottom').addClass('hidden');
                }
            }

            // 2. Notificar al servidor vía AJAX para actualizar sesión y fragmentos de WooCommerce
            var ajaxUrl = (typeof wt_cart_params !== 'undefined' && wt_cart_params.ajax_url) ? wt_cart_params.ajax_url : '/wp-admin/admin-ajax.php';

            $.ajax({
                type: 'POST',
                url: ajaxUrl,
                data: {
                    action: 'wt_switch_cart_group',
                    group: selectedGroup
                },
                success: function(response) {
                    if (response.success && response.data) {
                        if (response.data.summary_title) {
                            $('#summary-title').text(response.data.summary_title);
                        }
                        $('#summary-subtotal-val').html(response.data.subtotal_html);
                        $('#summary-total-val').html(response.data.subtotal_html);
                        if (response.data.button_text) {
                            $('#btn-cart-proceed span').text(response.data.button_text);
                        }

                        var $bottomNormalBadge = $('#summary-normal-badge-bottom');
                        var $bottomReservaBadge = $('#summary-reserva-badge-bottom');
                        var $dateEl = $('#summary-reserva-date-val');
                        var hasBoth = $('.cart-group-box').length > 1;

                        if (response.data.is_reserva) {
                            if (response.data.reserva_date) {
                                $dateEl.text(response.data.reserva_date).removeClass('hidden');
                            } else {
                                $dateEl.text('').addClass('hidden');
                            }
                            $bottomReservaBadge.removeClass('hidden');
                            $bottomNormalBadge.addClass('hidden');
                        } else {
                            $bottomReservaBadge.addClass('hidden');
                            if (hasBoth) {
                                $bottomNormalBadge.removeClass('hidden');
                            } else {
                                $bottomNormalBadge.addClass('hidden');
                            }
                        }
                    }
                }
            });
        });

        // Permitir seleccionar grupo haciendo clic en el contenedor inactivo
        $(document).on('click', '.cart-group-box.is-inactive-group', function(e) {
            if ($(e.target).closest('a, button, input[type="number"], .quantity').length) {
                return;
            }
            var $radio = $(this).find('.radio-cart-group');
            if ($radio.length && !$radio.prop('checked')) {
                $radio.prop('checked', true).trigger('change');
            }
        });

        // Tooltips accesibles en carrito (táctil/clic + teclado)
        function closeAllCartTooltips() {
            $('.wt-cart-tooltip-panel.is-open')
                .removeClass('is-open opacity-100 visible pointer-events-auto')
                .addClass('opacity-0 invisible pointer-events-none');
            $('.wt-cart-tooltip-btn').attr('aria-expanded', 'false').trigger('blur');
        }

        $(document).on('click', '.wt-cart-tooltip-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();

            var $btn = $(this);
            var $panel = $btn.siblings('.wt-cart-tooltip-panel');
            var wasOpen = $panel.hasClass('is-open');

            closeAllCartTooltips();

            if (!wasOpen) {
                $panel
                    .removeClass('opacity-0 invisible pointer-events-none')
                    .addClass('is-open opacity-100 visible pointer-events-auto');
                $btn.attr('aria-expanded', 'true');
            } else {
                $btn.blur();
            }
        });

        $(document).on('click', function(e) {
            if (!$(e.target).closest('.wt-cart-tooltip').length) {
                closeAllCartTooltips();
            }
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAllCartTooltips();
            }
        });
    });

})(jQuery);
