<?php
/**
 * Lost password form styled with Tailwind CSS
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_lost_password_form' );
?>

<div class="max-w-md mx-auto py-12 md:py-24 px-4">
    <div class="bg-white dark:bg-slate-900 p-8 rounded-xl shadow-xl border border-slate-100 dark:border-slate-800">
        <div class="text-center mb-8">
            <div class="mb-4 inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary/10 text-primary">
                <span class="material-symbols-outlined text-3xl">key</span>
            </div>
            <h1 class="text-3xl font-black text-slate-900 dark:text-white mb-2">
                <?php esc_html_e( 'Recuperar contraseña', '_wt' ); ?>
            </h1>
            <p class="text-slate-500 dark:text-slate-400 text-sm mt-2">
                <?php echo apply_filters( 'woocommerce_lost_password_message', esc_html__( '¿Perdiste tu contraseña? Por favor, ingresa tu correo electrónico. Recibirás un enlace para crear una contraseña nueva.', '_wt' ) ); ?>
            </p>
        </div>

        <form method="post" class="woocommerce-ResetPassword lost_reset_password space-y-6">

            <div class="space-y-2">
                <label class="text-sm font-semibold text-slate-700 dark:text-slate-300 ml-1" for="user_login">
                    <?php esc_html_e( 'Correo electrónico', '_wt' ); ?>
                </label>
                <input class="w-full h-12 px-4 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all placeholder:text-slate-400 dark:placeholder:text-slate-500" type="text" name="user_login" id="user_login" autocomplete="username" placeholder="<?php esc_attr_e('Ingresa tu correo', '_wt'); ?>" required />
            </div>

            <?php do_action( 'woocommerce_lostpassword_form' ); ?>

            <input type="hidden" name="wc_reset_password" value="true" />
            
            <button type="submit" class="w-full h-12 bg-primary hover:bg-primary/90 text-white font-bold rounded-lg shadow-lg shadow-primary/20 transition-all flex items-center justify-center gap-2" value="<?php esc_attr_e( 'Restablecer contraseña', '_wt' ); ?>">
                <span class="material-symbols-outlined">lock_reset</span>
                <?php esc_html_e( 'Restablecer contraseña', '_wt' ); ?>
            </button>

            <?php wp_nonce_field( 'lost_password', 'woocommerce-lost-password-nonce' ); ?>
        </form>

        <div class="mt-8 text-center">
            <a class="text-sm font-medium text-slate-500 hover:text-primary transition-colors inline-flex items-center justify-center gap-1" href="<?php echo esc_url( wp_login_url() ); ?>">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                <?php esc_html_e( 'Volver a iniciar sesión', '_wt' ); ?>
            </a>
        </div>
    </div>
</div>

<?php
do_action( 'woocommerce_after_lost_password_form' );
