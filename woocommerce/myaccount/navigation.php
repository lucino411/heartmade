<?php
/**
 * My Account navigation
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/navigation.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

$items = wc_get_account_menu_items();
$icons = array(
    'dashboard' => 'dashboard',
    'orders' => 'package_2',
    'downloads' => 'download',
    'edit-address' => 'location_on',
    'edit-account' => 'manage_accounts',
    'customer-logout' => 'logout',
);

do_action('woocommerce_before_account_navigation');
?>

<aside class="lg:col-span-3">
    <nav class="space-y-1">
        <?php foreach ($items as $endpoint => $label):
            $icon = isset($icons[$endpoint]) ? $icons[$endpoint] : 'star';
            $is_active = is_wc_endpoint_url($endpoint);
            if ('dashboard' === $endpoint && is_account_page() && !is_wc_endpoint_url()) {
                $is_active = true;
            }

            // Logout is handled separately in the designer's HTML
            if ('customer-logout' === $endpoint)
                continue;

            $active_classes = $is_active ? 'bg-primary text-white font-semibold shadow-lg shadow-primary/20' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 font-medium';
            $icon_active_class = $is_active ? 'active-link' : '';
            ?>
            <a class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all <?php echo esc_attr($active_classes); ?>"
                href="<?php echo esc_url(wc_get_account_endpoint_url($endpoint)); ?>">
                <span class="material-symbols-outlined <?php echo esc_attr($icon_active_class); ?>">
                    <?php echo esc_html($icon); ?>
                </span>
                <span>
                    <?php echo esc_html($label); ?>
                </span>
            </a>
        <?php endforeach; ?>

        <?php if (isset($items['customer-logout'])): ?>
            <div class="pt-4 mt-4 border-t border-slate-200 dark:border-slate-800">
                <a class="flex items-center gap-3 px-4 py-3 rounded-xl text-red-500 hover:bg-red-50 dark:hover:bg-red-950/20 transition-all font-medium"
                    href="<?php echo esc_url(wc_get_account_endpoint_url('customer-logout')); ?>">
                    <span class="material-symbols-outlined">logout</span>
                    <span>
                        <?php echo esc_html($items['customer-logout']); ?>
                    </span>
                </a>
            </div>
        <?php endif; ?>
    </nav>
</aside>

<?php do_action('woocommerce_after_account_navigation'); ?>