<?php
/**
 * Lost password reset form styled with Tailwind CSS
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_reset_password_form' );
?>

<div class="max-w-md mx-auto py-12 md:py-24 px-4">
    <div class="bg-white dark:bg-slate-900 p-8 rounded-xl shadow-xl border border-slate-100 dark:border-slate-800">
        <div class="text-center mb-8">
            <div class="mb-4 inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary/10 text-primary">
                <span class="material-symbols-outlined text-3xl">password</span>
            </div>
            <h1 class="text-3xl font-black text-slate-900 dark:text-white mb-2">
                <?php esc_html_e( 'Crear nueva contraseña', '_wt' ); ?>
            </h1>
            <p class="text-slate-500 dark:text-slate-400 text-sm mt-2">
                <?php echo apply_filters( 'woocommerce_reset_password_message', esc_html__( 'Ingresa tu nueva contraseña a continuación.', '_wt' ) ); ?>
            </p>
        </div>

        <form method="post" class="woocommerce-ResetPassword lost_reset_password space-y-6">

            <div class="space-y-2">
                <label class="text-sm font-semibold text-slate-700 dark:text-slate-300 ml-1" for="password_1">
                    <?php esc_html_e( 'Nueva contraseña', '_wt' ); ?>
                </label>
                <input type="password" class="w-full h-12 px-4 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all placeholder:text-slate-400 dark:placeholder:text-slate-500" name="password_1" id="password_1" autocomplete="new-password" placeholder="<?php esc_attr_e('Mínimo 8 caracteres', '_wt'); ?>" required />
            </div>
            
            <div class="space-y-2">
                <label class="text-sm font-semibold text-slate-700 dark:text-slate-300 ml-1" for="password_2">
                    <?php esc_html_e( 'Confirmar contraseña', '_wt' ); ?>
                </label>
                <input type="password" class="w-full h-12 px-4 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all placeholder:text-slate-400 dark:placeholder:text-slate-500" name="password_2" id="password_2" autocomplete="new-password" placeholder="<?php esc_attr_e('Vuelve a escribir tu contraseña', '_wt'); ?>" required />
            </div>

            <input type="hidden" name="reset_key" value="<?php echo esc_attr( $args['key'] ); ?>" />
            <input type="hidden" name="reset_login" value="<?php echo esc_attr( $args['login'] ); ?>" />

            <?php do_action( 'woocommerce_resetpassword_form' ); ?>

            <input type="hidden" name="wc_reset_password" value="true" />
            
            <button type="submit" class="w-full h-12 bg-primary hover:bg-primary/90 text-white font-bold rounded-lg shadow-lg shadow-primary/20 transition-all flex items-center justify-center gap-2" value="<?php esc_attr_e( 'Guardar contraseña', '_wt' ); ?>">
                <span class="material-symbols-outlined">save</span>
                <?php esc_html_e( 'Guardar contraseña', '_wt' ); ?>
            </button>

            <?php wp_nonce_field( 'reset_password', 'woocommerce-reset-password-nonce' ); ?>
        </form>

    </div>
</div>

<?php
do_action( 'woocommerce_after_reset_password_form' );
?>
