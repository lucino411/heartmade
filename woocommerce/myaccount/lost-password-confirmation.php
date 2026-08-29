<?php
/**
 * Lost password confirmation text styled with Tailwind CSS
 */

defined( 'ABSPATH' ) || exit;

// We can optionally remove the default notice since we're designing a nice block,
// but let's keep it if WooCommerce needs it, or just display our own UI.
// wc_print_notice( esc_html__( 'Password reset email has been sent.', 'woocommerce' ) ); 
?>

<div class="max-w-md mx-auto py-12 px-4 sm:px-6 lg:px-8">
    <div class="bg-surface-container-lowest rounded-3xl p-8 sm:p-10 shadow-sm border border-outline-variant text-center">
        
        <!-- Icon -->
        <div class="mx-auto flex items-center justify-center h-20 w-20 rounded-full bg-primary-container/20 mb-6">
            <span class="material-symbols-outlined text-4xl text-primary">mark_email_read</span>
        </div>
        
        <!-- Title -->
        <h2 class="text-2xl font-headline font-bold text-on-surface mb-4">
            <?php esc_html_e( 'Revisa tu correo', '_wt' ); ?>
        </h2>
        
        <?php do_action( 'woocommerce_before_lost_password_confirmation_message' ); ?>

        <!-- Message -->
        <div class="text-secondary font-body-md text-base leading-relaxed space-y-4">
            <p>
                <?php 
                echo apply_filters( 
                    'woocommerce_lost_password_confirmation_message', 
                    esc_html__( 'Se ha enviado un correo electrónico de restablecimiento de contraseña a la dirección de correo electrónico de tu cuenta, pero puede llevar varios minutos que aparezca en tu bandeja de entrada. Por favor, espera al menos 10 minutos antes de intentar otro restablecimiento.', '_wt' ) 
                ); 
                ?>
            </p>
        </div>

        <?php do_action( 'woocommerce_after_lost_password_confirmation_message' ); ?>
        
        <!-- Back to login button -->
        <div class="mt-10">
            <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="inline-flex justify-center w-full bg-primary hover:bg-primary-container text-on-primary hover:text-on-primary-container py-3 px-6 rounded-full font-label-md transition-all duration-200">
                <?php esc_html_e( 'Volver al inicio de sesión', '_wt' ); ?>
            </a>
        </div>

    </div>
</div>
