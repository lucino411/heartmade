<?php
/**
 * Edit account form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/form-edit-account.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.0.1
 */

defined('ABSPATH') || exit;

do_action('woocommerce_before_edit_account_form'); ?>

<div class="mb-8 not-prose">
    <h1 class="text-3xl font-bold mb-2">
        <?php esc_html_e('Account details', 'woocommerce'); ?>
    </h1>
    <p class="text-slate-500">
        <?php esc_html_e('Actualiza tu información personal y configuración de seguridad.', '_wt'); ?>
    </p>
</div>

<div
    class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-xl p-4 md:p-10 shadow-sm not-prose">
    <form class="woocommerce-EditAccountForm edit-account space-y-6 md:space-y-8" action="" method="post" <?php do_action('woocommerce_edit_account_form_tag'); ?>>

        <?php do_action('woocommerce_edit_account_form_start'); ?>

        <!-- Personal Info Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
            <div class="space-y-2">
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300" for="account_first_name">
                    <?php esc_html_e('First name', 'woocommerce'); ?>&nbsp;<span class="required">*</span>
                </label>
                <input type="text"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all"
                    name="account_first_name" id="account_first_name" autocomplete="given-name"
                    value="<?php echo esc_attr($user->first_name); ?>" />
            </div>
            <div class="space-y-2">
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300" for="account_last_name">
                    <?php esc_html_e('Last name', 'woocommerce'); ?>&nbsp;<span class="required">*</span>
                </label>
                <input type="text"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all"
                    name="account_last_name" id="account_last_name" autocomplete="family-name"
                    value="<?php echo esc_attr($user->last_name); ?>" />
            </div>
            <div class="md:col-span-2 space-y-2">
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300"
                    for="account_display_name">
                    <?php esc_html_e('Display name', 'woocommerce'); ?>&nbsp;<span class="required">*</span>
                </label>
                <input type="text"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all"
                    name="account_display_name" id="account_display_name"
                    value="<?php echo esc_attr($user->display_name); ?>" />
                <p class="text-[11px] text-slate-500 dark:text-slate-400 italic mt-1">
                    <?php esc_html_e('This will be how your name will be displayed in the account section and in reviews', 'woocommerce'); ?>
                </p>
            </div>
            <div class="md:col-span-2 space-y-2">
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300" for="account_email">
                    <?php esc_html_e('Email address', 'woocommerce'); ?>&nbsp;<span class="required">*</span>
                </label>
                <input type="email"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all"
                    name="account_email" id="account_email" autocomplete="email"
                    value="<?php echo esc_attr($user->user_email); ?>" />
            </div>
        </div>

        <?php do_action('woocommerce_edit_account_form'); ?>

        <!-- Password Change Section -->
        <div class="pt-6 md:pt-8 border-t border-slate-100 dark:border-slate-800">
            <h3 class="text-xl font-bold mb-4 md:mb-6 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">lock</span>
                <?php esc_html_e('Password change', 'woocommerce'); ?>
            </h3>
            <div class="space-y-4 md:space-y-6">
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300"
                        for="password_current">
                        <?php esc_html_e('Current password (leave blank to leave unchanged)', 'woocommerce'); ?>
                    </label>
                    <input type="password"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all"
                        name="password_current" id="password_current" autocomplete="current-password"
                        placeholder="••••••••" />
                </div>
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300" for="password_1">
                        <?php esc_html_e('New password (leave blank to leave unchanged)', 'woocommerce'); ?>
                    </label>
                    <input type="password"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all"
                        name="password_1" id="password_1" autocomplete="new-password" placeholder="••••••••" />
                </div>
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300" for="password_2">
                        <?php esc_html_e('Confirm new password', 'woocommerce'); ?>
                    </label>
                    <input type="password"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all"
                        name="password_2" id="password_2" autocomplete="new-password" placeholder="••••••••" />
                </div>
            </div>
        </div>

        <div class="clear"></div>

        <?php do_action('woocommerce_edit_account_form_end'); ?>

        <!-- Submit Button -->
        <div class="pt-4">
            <?php wp_nonce_field('save_account_details', 'save-account-details-nonce'); ?>
            <button type="submit"
                class="w-full sm:w-auto px-10 py-4 bg-primary hover:bg-primary/90 text-white font-bold rounded-xl shadow-lg shadow-primary/20 transition-all transform hover:-translate-y-0.5 active:translate-y-0"
                name="save_account_details" value="<?php esc_attr_e('Save changes', 'woocommerce'); ?>">
                <?php esc_html_e('Save changes', 'woocommerce'); ?>
            </button>
            <input type="hidden" name="action" value="save_account_details" />
        </div>

        <?php do_action('woocommerce_after_edit_account_form'); ?>
    </form>
</div>