<?php
/**
 * My Account dashboard.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 4.4.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

$current_user = wp_get_current_user();
$first_name = $current_user->first_name ?: $current_user->display_name;
$avatar_url = get_avatar_url($current_user->ID, array('size' => 160));
?>

<div class="flex flex-col md:flex-row md:items-center gap-4 md:gap-6 mb-8 md:mb-10 not-prose">
    <div class="relative group">
        <div id="avatar-container"
            class="h-24 w-24 rounded-full bg-gradient-to-tr from-primary to-orange-300 flex items-center justify-center text-white text-3xl font-bold border-4 border-white dark:border-slate-800 shadow-xl overflow-hidden relative cursor-pointer"
            onclick="document.getElementById('avatar-input').click()">
            <img id="user-avatar-img" alt="<?php echo esc_attr($current_user->display_name); ?>"
                src="<?php echo esc_url($avatar_url); ?>"
                class="w-full h-full object-cover transition-opacity group-hover:opacity-40" />

            <div
                class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none">
                <span class="material-symbols-outlined text-white text-2xl">photo_camera</span>
            </div>

            <!-- Loader -->
            <div id="avatar-upload-loader" class="absolute inset-0 bg-black/50 flex items-center justify-center hidden">
                <span class="material-symbols-outlined animate-spin text-white">progress_activity</span>
            </div>
        </div>
        <input type="file" id="avatar-input" class="hidden" accept="image/*">
    </div>
    <div>
        <h2 class="text-3xl font-bold text-slate-900 dark:text-white">
            <?php printf(__('Hola, <span class="text-primary">%s</span>', '_wt'), esc_html($first_name)); ?>
        </h2>
        <p class="text-slate-500 dark:text-slate-400 mt-1">
            <?php esc_html_e('Bienvenido a tu panel de control personal.', '_wt'); ?>
        </p>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const avatarInput = document.getElementById('avatar-input');
        const avatarImg = document.getElementById('user-avatar-img');
        const loader = document.getElementById('avatar-upload-loader');

        if (!avatarInput) return;

        avatarInput.addEventListener('change', function () {
            if (!this.files || !this.files[0]) return;

            const formData = new FormData();
            formData.append('action', 'wt_update_avatar');
            formData.append('avatar', this.files[0]);
            formData.append('nonce', '<?php echo wp_create_nonce('wt-avatar-nonce'); ?>');

            loader.classList.remove('hidden');

            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Actualizar la imagen en todos los lugares donde use el mismo ID si es necesario
                        // Por ahora solo aquí
                        avatarImg.src = data.data.url;

                        // Opcional: refrescar otros avatarias en la página (ej: header)
                        const headerAvatars = document.querySelectorAll('.header-user-avatar');
                        headerAvatars.forEach(img => img.src = data.data.url);

                        if (typeof toastr !== 'undefined') {
                            toastr.success(data.data.message || 'Avatar actualizado correctamente');
                        }
                    } else {
                        if (typeof toastr !== 'undefined') {
                            toastr.error(data.data.message || 'Error al subir la imagen');
                        } else {
                            alert(data.data.message || 'Error al subir la imagen');
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    if (typeof toastr !== 'undefined') {
                        toastr.error('Error al conectar con el servidor');
                    } else {
                        alert('Error al conectar con el servidor');
                    }
                })
                .finally(() => {
                    loader.classList.add('hidden');
                    avatarInput.value = ''; // Reset input
                });
        });
    });
</script>

<div class="grid grid-cols-1 md:grid-cols-2 gap-8 not-prose">
    <!-- Pedidos Recientes -->
    <div class="p-6 rounded-2xl border border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/50">
        <span class="material-symbols-outlined text-primary mb-4 text-3xl">shopping_cart_checkout</span>
        <h3 class="text-lg font-bold mb-2">
            <?php esc_html_e('Pedidos Recientes', '_wt'); ?>
        </h3>
        <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
            <?php esc_html_e('Desde aquí puedes ver tus compras más recientes, seguir el estado de tus envíos y gestionar devoluciones.', '_wt'); ?>
        </p>
        <a class="inline-flex items-center mt-4 text-primary font-bold text-sm hover:underline"
            href="<?php echo esc_url(wc_get_endpoint_url('orders')); ?>">
            <?php esc_html_e('Ver todos los pedidos', '_wt'); ?>
            <span class="material-symbols-outlined text-sm ml-1">arrow_forward</span>
        </a>
    </div>

    <!-- Gestionar Direcciones -->
    <div class="p-6 rounded-2xl border border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/50">
        <span class="material-symbols-outlined text-primary mb-4 text-3xl">map</span>
        <h3 class="text-lg font-bold mb-2">
            <?php esc_html_e('Gestionar Direcciones', '_wt'); ?>
        </h3>
        <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
            <?php esc_html_e('Añade o edita tus direcciones de envío y facturación para agilizar tus futuras compras en Heartmade.', '_wt'); ?>
        </p>
        <a class="inline-flex items-center mt-4 text-primary font-bold text-sm hover:underline"
            href="<?php echo esc_url(wc_get_endpoint_url('edit-address')); ?>">
            <?php esc_html_e('Editar direcciones', '_wt'); ?>
            <span class="material-symbols-outlined text-sm ml-1">arrow_forward</span>
        </a>
    </div>

    <!-- Detalles de la cuenta -->
    <div class="p-6 rounded-2xl border border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/50">
        <span class="material-symbols-outlined text-primary mb-4 text-3xl">lock_reset</span>
        <h3 class="text-lg font-bold mb-2">
            <?php esc_html_e('Detalles de la cuenta', '_wt'); ?>
        </h3>
        <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
            <?php esc_html_e('Actualiza tu información personal, cambia tu contraseña y gestiona la seguridad de tu cuenta.', '_wt'); ?>
        </p>
        <a class="inline-flex items-center mt-4 text-primary font-bold text-sm hover:underline"
            href="<?php echo esc_url(wc_get_endpoint_url('edit-account')); ?>">
            <?php esc_html_e('Configurar perfil', '_wt'); ?>
            <span class="material-symbols-outlined text-sm ml-1">arrow_forward</span>
        </a>
    </div>

    <!-- Ayuda -->
    <div
        class="p-6 rounded-2xl border border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/50 flex flex-col justify-center items-center text-center border-dashed">
        <p class="text-slate-400 dark:text-slate-500 italic text-sm">
            <?php esc_html_e('¿Necesitas ayuda con algo más?', '_wt'); ?>
        </p>
        <?php
        $whatsapp_number = get_theme_mod('whatsapp_number');
        $whatsapp_link = '#';
        if (!empty($whatsapp_number)) {
            $clean_number = preg_replace('/[^0-9]/', '', $whatsapp_number);
            $whatsapp_link = 'https://wa.me/' . esc_attr($clean_number);
        } else {
            $whatsapp_link = esc_url(home_url('/contacto'));
        }
        ?>
        <a href="<?php echo $whatsapp_link; ?>" target="_blank" rel="noopener noreferrer"
            class="mt-4 px-6 py-2 rounded-full bg-slate-900 dark:bg-white text-white dark:text-slate-900 font-bold text-sm transition-transform hover:scale-105 inline-block">
            <?php esc_html_e('Contactar Soporte', '_wt'); ?>
        </a>
    </div>
</div>

<?php
/**
 * My Account dashboard.
 *
 * @since 2.6.0
 */
do_action('woocommerce_account_dashboard');

/**
 * Deprecated woocommerce_before_my_account action.
 *
 * @deprecated 2.6.0
 */
do_action('woocommerce_before_my_account');

/**
 * Deprecated woocommerce_after_my_account action.
 *
 * @deprecated 2.6.0
 */
do_action('woocommerce_after_my_account');
?>