<?php
/**
 * The template for displaying the footer
 *
 * Contains the closing of the #content div and all content after.
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package _wt
 */

?>

</div><!-- #content -->

<footer class="bg-background-light dark:bg-background-dark border-t border-slate-200 dark:border-slate-800 py-12 pb-4 px-6 md:px-10">
	<div class="max-w-[1280px] mx-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-12">
		<div class="hidden lg:flex flex-col gap-4">
			<div class="flex items-center gap-2 text-slate-900 dark:text-white mb-2">
				<?php if (has_custom_logo()): ?>
					<div class="custom-logo-wrapper w-full max-w-[240px]">
						<?php the_custom_logo(); ?>
					</div>
				<?php else: ?>
					<div class="size-6 bg-primary rounded flex items-center justify-center text-white">
						<?php echo wt_get_icon('diamond', 'text-base'); ?>
					</div>
					<h2 class="text-lg font-bold tracking-tight"><?php esc_html_e('Heartmade', '_wt'); ?></h2>
				<?php endif; ?>
			</div>
			<!-- <p class="text-sm text-[#4c739a] dark:text-slate-400 leading-relaxed">
				<?php // bloginfo('description'); ?>
			</p> -->
		</div>

		<?php
		$locations = get_nav_menu_locations();
		$empresa_menu_id = isset($locations['menu-2']) ? $locations['menu-2'] : 0;
		$empresa_menu = $empresa_menu_id ? wp_get_nav_menu_object($empresa_menu_id) : false;
		$soporte_menu_id = isset($locations['menu-3']) ? $locations['menu-3'] : 0;
		$soporte_menu = $soporte_menu_id ? wp_get_nav_menu_object($soporte_menu_id) : false;
		?>

		<div class="lg:justify-self-center">
			<h4 class="text-slate-900 dark:text-white font-bold mb-6"><?php echo $empresa_menu ? esc_html($empresa_menu->name) : esc_html_e('Empresa', '_wt'); ?></h4>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'menu-2',
					'menu_id' => 'footer-menu-shop',
					'container' => '',
					'menu_class' => 'space-y-4 m-0 p-0 list-none footer-menu-links',
					'items_wrap' => '<ul class="space-y-4 m-0 p-0 list-none footer-menu-links">%3$s</ul>',
					'link_class' => 'hover:text-primary transition-colors text-[#4c739a] dark:text-slate-400',
					'depth' => 1,
					'fallback_cb' => '__return_false',
				)
			);
			?>
		</div>

		<div class="lg:justify-self-center">
			<h4 class="text-slate-900 dark:text-white font-bold mb-6"><?php echo $soporte_menu ? esc_html($soporte_menu->name) : esc_html_e('Soporte', '_wt'); ?></h4>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'menu-3',
					'menu_id' => 'footer-menu-company',
					'container' => '',
					'menu_class' => 'space-y-4 m-0 p-0 list-none footer-menu-links',
					'items_wrap' => '<ul class="space-y-4 m-0 p-0 list-none footer-menu-links">%3$s</ul>',
					'link_class' => 'hover:text-primary transition-colors text-[#4c739a] dark:text-slate-400',
					'depth' => 1,
					'fallback_cb' => '__return_false',
				)
			);
			?>
		</div>

		<div class="lg:justify-self-end">
			<h4 class="text-slate-900 dark:text-white font-bold mb-6"><?php esc_html_e('Síguenos', '_wt'); ?></h4>
			<p class="text-sm text-slate-500 dark:text-slate-400 mb-6">
				<?php esc_html_e('Descubre más dulzura.', '_wt'); ?>
			</p>
			<?php
			$contact_pages = get_pages(array(
				'meta_key' => '_wp_page_template',
				'meta_value' => 'page-contacto.php',
				'number' => 1
			));
			$contact_page_id = !empty($contact_pages) ? $contact_pages[0]->ID : 0;
			$facebook_url = $contact_page_id ? get_field('contact_facebook', $contact_page_id) : '';
			$instagram_url = $contact_page_id ? get_field('contact_instagram', $contact_page_id) : '';
			$tiktok_url = $contact_page_id ? get_field('contact_tiktok', $contact_page_id) : '';
			?>
			<div class="flex gap-4">
				<?php if ($facebook_url): ?>
				<a href="<?php echo esc_url($facebook_url); ?>" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center text-slate-500 hover:text-[#1877F2] transition-all">
					<svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.469h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.469h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
				</a>
				<?php endif; ?>
				<?php if ($instagram_url): ?>
				<a href="<?php echo esc_url($instagram_url); ?>" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center text-slate-500 hover:text-[#E4405F] transition-all">
					<svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
				</a>
				<?php endif; ?>
				<?php if ($tiktok_url): ?>
				<a href="<?php echo esc_url($tiktok_url); ?>" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center text-slate-500 hover:text-black dark:hover:text-white transition-all">
					<svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.16-3.44-3.35-3.46-5.71-.02-1.29.26-2.54.85-3.65.68-1.35 1.84-2.4 3.19-2.94 1.25-.53 2.65-.67 3.97-.47.16.03.32.06.49.09V14c-1.57-.46-3.32-.05-4.52 1.05-1.02.94-1.5 2.37-1.19 3.73.28 1.13 1.05 2.11 2.06 2.6 1.42.67 3.17.47 4.39-.53 1.18-.94 1.83-2.4 1.8-3.92-.05-3.87-.02-7.75-.03-11.62-.01-1.76-.01-3.52-.01-5.29z"/></svg>
				</a>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div
		class="max-w-[1280px] mx-auto mt-12 pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-col md:flex-row justify-between items-center gap-4 text-xs text-slate-400">
		<p>&copy; <?php echo date('Y'); ?> <?php bloginfo('name'); ?>.
			<?php esc_html_e('All rights reserved.', '_wt'); ?>
		</p>
		<?php
			wp_nav_menu(
				array(
					'theme_location' => 'menu-4',
					'container' => '',
					'menu_class' => 'flex gap-6 m-0 p-0 list-none footer-menu-links',
					'items_wrap' => '<ul class="flex gap-6 m-0 p-0 list-none footer-menu-links">%3$s</ul>',
					'link_class' => 'hover:text-primary transition-colors text-[#4c739a] dark:text-slate-400 no-underline',
					'depth' => 1,
					'fallback_cb' => '__return_false',
				)
			);
			?>
	</div>
</footer>

</div><!-- #page -->

<?php 
$whatsapp_number = get_theme_mod('whatsapp_number');
$whatsapp_message = get_theme_mod('whatsapp_message');
if ( ! empty( $whatsapp_number ) ): 
	$clean_number = preg_replace('/[^0-9]/', '', $whatsapp_number);
	$wa_url = 'https://wa.me/' . $clean_number;
	if ( ! empty( $whatsapp_message ) ) {
		$wa_url .= '?text=' . rawurlencode( $whatsapp_message );
	}
?>
	<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer" 
	   class="fixed bottom-6 right-6 z-[100] bg-[#25D366] text-white p-4 rounded-full shadow-lg shadow-[#25D366]/30 hover:-translate-y-1 hover:scale-110 transition-all duration-300 flex items-center justify-center group"
	   aria-label="Contáctanos por WhatsApp">
		<svg xmlns="http://www.w3.org/2000/svg" class="w-9 h-9 fill-current" viewBox="0 0 24 24">
			<path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.711.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.099.824zm-3.423-14.416c-6.627 0-12 5.373-12 12s5.373 12 12 12 12-5.373 12-12-5.373-12-12-12zm.029 18.88c-1.161 0-2.305-.292-3.318-.844l-3.677.964.984-3.595c-.607-1.052-.927-2.246-.926-3.468.001-3.825 3.113-6.937 6.937-6.937 1.856.001 3.598.723 4.907 2.034 1.31 1.311 2.031 3.054 2.03 4.908-.001 3.825-3.113 6.938-6.937 6.938z"/>
		</svg>
	</a>
<?php endif; ?>

<?php wp_footer(); ?>

<script>
document.addEventListener("DOMContentLoaded", function() {
    var currentUrl = window.location.href.split('#')[0].split('?')[0].replace(/\/$/, "");
    var links = document.querySelectorAll('#primary-menu-container a');
    links.forEach(function(link) {
        var linkUrl = link.href.split('#')[0].split('?')[0].replace(/\/$/, "");
        if (linkUrl === currentUrl && currentUrl !== "") {
            link.classList.remove('border-b-transparent', 'text-[#4c739a]', 'dark:text-slate-400');
            link.classList.add('border-b-primary', 'text-primary');
            link.style.color = '#ec5b12';
            link.style.borderBottomColor = '#ec5b12';
        }
    });
});
</script>
</body>
</html>
