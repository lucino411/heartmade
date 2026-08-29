<?php
if (class_exists('WooCommerce')) {
	$wishlist_ids = isset($_COOKIE['heartmade_wishlist_ids']) ? explode(',', $_COOKIE['heartmade_wishlist_ids']) : array();
	$wishlist_ids = array_filter(array_map('intval', $wishlist_ids));
	$wishlist_count = count($wishlist_ids);
} else {
	$wishlist_count = 0;
}
?>

<input class="hidden peer" id="mobile-drawer-toggle" type="checkbox" />
<div class="fixed inset-0 w-full h-full bg-white dark:bg-slate-900 z-[120] closed flex flex-col"
	id="mobile-menu-drawer">
	<div class="flex items-center justify-between p-6">
		<div class="flex items-center gap-2">
			<span class="material-symbols-outlined text-primary">deployed_code</span>
			<span
				class="text-xl font-black tracking-[-0.015em] dark:text-white uppercase"><?php bloginfo('name'); ?></span>
		</div>
		<label class="cursor-pointer text-slate-900 dark:text-white transition-colors" for="mobile-drawer-toggle">
			<span class="material-symbols-outlined text-3xl">close</span>
		</label>
	</div>
	<div class="flex-1 overflow-y-auto flex flex-col">
		<div class="py-4">
			<div class="px-6 mb-6">
			<form role="search" method="get" class="w-full" action="<?php echo esc_url(home_url('/')); ?>">
				<div class="relative w-full group">
					<div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-secondary group-focus-within:text-primary transition-colors duration-200">
						<span class="material-symbols-outlined text-xl">search</span>
					</div>
					<input class="w-full bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white placeholder-slate-400 rounded-full py-2.5 pl-11 pr-4 border border-slate-200 dark:border-slate-700 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none text-sm transition-all" placeholder="<?php echo esc_attr_x('Buscar productos...', 'placeholder', '_wt'); ?>" type="search" value="<?php echo get_search_query(); ?>" name="s"/>
					<?php if (class_exists('WooCommerce')): ?>
						<input type="hidden" name="post_type" value="product" />
					<?php endif; ?>
				</div>
			</form>
		</div>
		<nav class="flex flex-col px-6">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'menu-1',
					'container' => false,
					'items_wrap' => '%3$s',
					'walker' => new Mobile_Menu_Walker(),
					'fallback_cb' => false,
				)
			);
			?>
		</nav>
		</div>
		<?php if (class_exists('WooCommerce')): ?>
			<div class="mt-auto p-6 md:p-8 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/50">
			<div class="flex flex-col gap-6">
				<a class="flex items-center gap-4 text-slate-900 dark:text-white hover:text-primary transition-colors"
					href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">
					<span class="material-symbols-outlined text-2xl">person</span>
					<span class="text-lg font-semibold"><?php esc_html_e('My Account', '_wt'); ?></span>
				</a>
				<a class="flex items-center gap-4 text-slate-600 dark:text-slate-300 hover:text-primary transition-colors"
					href="<?php echo esc_url(wc_get_endpoint_url('orders', '', wc_get_page_permalink('myaccount'))); ?>">
					<span class="material-symbols-outlined text-2xl">package</span>
					<span class="text-base font-medium"><?php esc_html_e('Orders', '_wt'); ?></span>
				</a>
				<a class="flex items-center gap-4 text-slate-600 dark:text-slate-300 hover:text-primary transition-colors relative"
					href="<?php echo esc_url(add_query_arg('view', 'wishlist', get_permalink(wc_get_page_id('shop')))); ?>">
					<span class="material-symbols-outlined text-2xl">favorite</span>
					<span class="text-base font-medium"><?php esc_html_e('Favorites', '_wt'); ?></span>
					<?php if ($wishlist_count > 0): ?>
						<span
							class="bg-rose-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full ml-auto">
							<?php echo $wishlist_count; ?>
						</span>
					<?php endif; ?>
				</a>
				<?php if (is_user_logged_in()): ?>
					<a class="flex items-center gap-4 text-slate-600 dark:text-slate-300 hover:text-red-500 transition-colors"
						href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">
						<span class="material-symbols-outlined text-2xl">logout</span>
						<span class="text-base font-medium"><?php esc_html_e('Logout', '_wt'); ?></span>
					</a>
				<?php endif; ?>
			</div>
			<div class="flex items-center gap-8 mt-10">
				<!-- Social links could go here if defined in theme options/ACF -->
			</div>
		</div>
	<?php endif; ?>
	</div>
</div>

<header class="bg-surface shadow-[0_8px_30px_rgba(74,74,74,0.08)] relative lg:sticky lg:top-0 z-50 transition-all duration-300">
	<div class="flex flex-col w-full max-w-container-max mx-auto px-4 lg:px-margin-desktop py-2 lg:py-4">
		<!-- Top Zone: Logo, Search, Actions -->
		<div class="flex items-center justify-between w-full lg:pb-4">
			
			<!-- Left Zone: Hamburger (Mobile Only) -->
			<div class="flex flex-1 items-center justify-start lg:hidden">
				<label class="flex items-center justify-center p-2 -ml-2 text-on-surface cursor-pointer" for="mobile-drawer-toggle">
					<svg class="w-6 h-6" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" fill="currentColor"><path d="M120-240v-80h720v80H120Zm0-200v-80h720v80H120Zm0-200v-80h720v80H120Z"/></svg>
				</label>
			</div>
			
			<!-- Brand Logo -->
			<div class="flex flex-[2] lg:flex-none justify-center lg:justify-start items-center">
				<?php if (has_custom_logo()): ?>
					<div class="custom-logo-wrapper max-w-[210px] sm:max-w-[240px] lg:max-w-[300px] w-full flex justify-center lg:justify-start">
						<?php the_custom_logo(); ?>
					</div>
				<?php else: ?>
					<a class="flex items-center gap-2 group" href="<?php echo esc_url(home_url('/')); ?>" rel="home">
						<svg class="w-8 h-8 text-primary group-hover:scale-110 transition-transform duration-300" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" fill="currentColor"><path d="m480-120-58-52q-101-91-167-157T150-447.5Q111-500 95.5-544T80-634q0-94 63-157t157-63q52 0 99 22t81 62q34-40 81-62t99-22q94 0 157 63t63 157q0 46-15.5 90T810-447.5Q771-395 705-329T538-172l-58 52Zm0-108q96-86 158-147.5t98-107q36-45.5 50-81t14-70.5q0-60-40-100t-100-40q-47 0-87 26.5T518-680h-76q-15-41-55-67.5T300-774q-60 0-100 40t-40 100q0 35 14 70.5t50 81q36 45.5 98 107T480-228Zm0-273Z"/></svg>
						<div class="flex flex-col text-left">
							<span class="font-headline-lg text-headline-lg font-bold text-on-surface tracking-tight"><?php echo esc_html(get_bloginfo('name')); ?></span>
							<span class="font-body-md text-sm text-secondary tracking-widest uppercase mt-[-4px] ml-1"><?php echo esc_html(get_bloginfo('description') ? get_bloginfo('description') : 'Eliana'); ?></span>
						</div>
					</a>
				<?php endif; ?>
			</div>

			<!-- Center Zone: Search Bar -->
			<div class="hidden lg:flex lg:flex-1 justify-center px-4 w-full">
				<form role="search" method="get" class="w-full max-w-xl mx-auto" action="<?php echo esc_url(home_url('/')); ?>">
					<div class="relative w-full group">
						<div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-secondary group-focus-within:text-primary transition-colors duration-200">
							<svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" fill="currentColor"><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"/></svg>
						</div>
						<input class="w-full bg-surface-container-lowest text-on-surface placeholder-secondary-fixed-dim rounded-full py-2.5 pl-11 pr-4 border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none font-body-md text-body-md transition-all shadow-sm hover:shadow-md" placeholder="<?php echo esc_attr_x('Encuentra tu torta favorita...', 'placeholder', '_wt'); ?>" type="search" value="<?php echo get_search_query(); ?>" name="s"/>
						<?php if (class_exists('WooCommerce')): ?>
							<input type="hidden" name="post_type" value="product" />
						<?php endif; ?>
					</div>
				</form>
			</div>

			<!-- Right Zone: Trailing Icon Actions -->
			<div class="flex flex-1 lg:flex-none items-center justify-end gap-4 md:gap-6">
				<?php if (class_exists('WooCommerce')): ?>
					<a href="<?php echo esc_url(add_query_arg('view', 'wishlist', get_permalink(wc_get_page_id('shop')))); ?>" aria-label="Wishlist" class="icon-hover-fill text-secondary hover:text-primary dark:hover:text-primary-fixed transition-all duration-200 group hidden lg:flex items-center gap-2 relative">
						<svg class="w-[26px] h-[26px] group-hover:scale-110 transition-transform" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" fill="currentColor"><path d="m480-120-58-52q-101-91-167-157T150-447.5Q111-500 95.5-544T80-634q0-94 63-157t157-63q52 0 99 22t81 62q34-40 81-62t99-22q94 0 157 63t63 157q0 46-15.5 90T810-447.5Q771-395 705-329T538-172l-58 52Zm0-108q96-86 158-147.5t98-107q36-45.5 50-81t14-70.5q0-60-40-100t-100-40q-47 0-87 26.5T518-680h-76q-15-41-55-67.5T300-774q-60 0-100 40t-40 100q0 35 14 70.5t50 81q36 45.5 98 107T480-228Zm0-273Z"/></svg>
						<span id="wishlist-count" class="absolute -top-1 -right-2 bg-primary text-on-primary text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center shadow-sm <?php echo ($wishlist_count > 0) ? '' : 'hidden'; ?>"><?php echo $wishlist_count; ?></span>
					</a>
					<a href="<?php echo esc_url( is_user_logged_in() ? wc_get_cart_url() : home_url('/login/') ); ?>" aria-label="Shopping Cart" class="icon-hover-fill text-secondary hover:text-primary dark:hover:text-primary-fixed transition-all duration-200 group relative flex items-center gap-2">
						<svg class="w-[26px] h-[26px] group-hover:scale-110 transition-transform" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" fill="currentColor"><path d="M280-80q-33 0-56.5-23.5T200-160q0-33 23.5-56.5T280-240q33 0 56.5 23.5T360-160q0 33-23.5 56.5T280-80Zm400 0q-33 0-56.5-23.5T600-160q0-33 23.5-56.5T680-240q33 0 56.5 23.5T760-160q0 33-23.5 56.5T680-80ZM246-720l96 200h280l110-200H246Zm-38-80h590q23 0 35 20.5t1 41.5L692-482q-11 20-29.5 31T622-440H324l-44 80h480v80H280q-45 0-68-39.5t-2-78.5l54-98-144-304H40v-80h130l38 80Zm134 280h280-280Z"/></svg>
						<div id="header-cart-count">
							<?php if (WC()->cart->get_cart_contents_count() > 0): ?>
								<span class="absolute -top-1 -right-2 bg-primary text-on-primary text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center shadow-sm"><?php echo WC()->cart->get_cart_contents_count(); ?></span>
							<?php endif; ?>
						</div>
					</a>
					<?php
					$current_user = wp_get_current_user();
					if ($current_user->ID != 0):
						$avatar_url = get_avatar_url($current_user->ID);
					?>
						<a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>" class="hidden lg:block ml-2 rounded-full size-10 border border-outline-variant overflow-hidden group">
							<img src="<?php echo esc_url($avatar_url); ?>" class="header-user-avatar w-full h-full object-cover group-hover:scale-110 transition-transform" alt="Avatar">
						</a>
					<?php else: ?>
						<a href="<?php echo esc_url(home_url('/login/')); ?>" aria-label="Login" class="hidden lg:flex items-center gap-2 text-secondary hover:text-primary transition-all duration-200 group lg:border-l border-outline-variant lg:pl-6 lg:ml-2">
							<svg class="w-[26px] h-[26px] group-hover:scale-110 transition-transform" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" fill="currentColor"><path d="M480-120v-80h280v-560H480v-80h280q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H480Zm-80-160-56-56 104-104H120v-80h328L344-624l56-56 200 200-200 200Z"/></svg>
							<span class="hidden lg:block font-nav-link text-nav-link font-medium">Iniciar sesión</span>
						</a>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>

		<!-- Bottom Zone: Navigation Links -->
		<nav class="hidden lg:flex items-center justify-center pt-4 border-t border-surface-container-high w-full" id="main-navigation">
			<div class="flex justify-center gap-10 relative w-full" id="primary-menu-container">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'menu-1',
						'menu_id' => 'primary-menu',
						'container' => false,
						'items_wrap' => '%3$s',
						'walker' => new Minimal_Menu_Walker(),
						'fallback_cb' => false,
					)
				);
				?>
			</div>
		</nav>
	</div>
</header>

<?php /* 
<div id="mega-menu-container"></div>
<div id="mega-menu-overlay" class="fixed inset-0 bg-black/50 z-[90] pointer-events-none hidden"></div>
*/ ?>

<?php /* Estilos movidos a assets/css/styles.css */ ?>

<?php /* Lógica del megamenú movida a assets/js/navigation.js */ ?>
<!--
<script>
	document.addEventListener('DOMContentLoaded', function () {
		const nav = document.getElementById('main-navigation');
		const overlay = document.getElementById('mega-menu-overlay');
		const triggers = nav ? nav.querySelectorAll('.mega-menu-trigger') : [];
		const menus = nav ? nav.querySelectorAll('.mega-menu-content') : [];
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
			closeTimeout = setTimeout(closeAll, 200);
		}

		function showMegaMenu(menuId) {
			cancelClose();
			const targetMenu = nav.querySelector('.mega-menu-content[data-menu-id="' + menuId + '"]');
			if (targetMenu) {
				// Hide others immediately
				menus.forEach(menu => {
					if (menu !== targetMenu) menu.classList.remove('show');
				});
				targetMenu.classList.add('show');
				if (overlay) overlay.classList.remove('hidden');
			}
		}

		triggers.forEach(function (trigger) {
			trigger.addEventListener('mouseenter', function () {
				const menuId = trigger.dataset.megaMenu;
				if (menuId) {
					showMegaMenu(menuId);
				} else {
					// E.g. "Shop" link - close any open menus immediately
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

		if (overlay) {
			overlay.addEventListener('click', function () {
				closeAll();
				cancelClose();
			});
		}
	});
</script>
-->