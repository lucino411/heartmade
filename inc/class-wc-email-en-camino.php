<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('WC_Email_En_Camino', false)) :

    class WC_Email_En_Camino extends WC_Email {

        public function __construct() {
            $this->id             = 'customer_en_camino_order';
            $this->customer_email = true;
            $this->title          = 'Pedido en camino';
            $this->description    = 'Este correo se envía cuando el pedido cambia a estado "Pedido en camino".';
            
            // Textos por defecto
            $this->heading        = '¡Tu pedido va en camino!';
            $this->subject        = 'Tu pedido en {site_title} ya está en camino';
            
            // Plantilla asociada
            $this->template_html  = 'emails/customer-en-camino-order.php';
            $this->template_plain = 'emails/plain/customer-en-camino-order.php';
            
            $this->template_base  = get_stylesheet_directory() . '/woocommerce/';

            // Trigger action (when order status changes to en-camino)
            add_action('woocommerce_order_status_en-camino_notification', array($this, 'trigger'), 10, 2);

            parent::__construct();
        }

        public function trigger($order_id, $order = false) {
            $this->setup_locale();

            if ($order_id && !is_a($order, 'WC_Order')) {
                $order = wc_get_order($order_id);
            }

            if (is_a($order, 'WC_Order')) {
                $this->object    = $order;
                $this->recipient = $this->object->get_billing_email();
                $this->placeholders['{order_date}']   = wc_format_datetime($this->object->get_date_created());
                $this->placeholders['{order_number}'] = $this->object->get_order_number();
            }

            if ($this->is_enabled() && $this->get_recipient()) {
                $this->send($this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments());
            }

            $this->restore_locale();
        }

        public function get_content_html() {
            return wc_get_template_html($this->template_html, array(
                'order'         => $this->object,
                'email_heading' => $this->get_heading(),
                'additional_content' => $this->get_additional_content(),
                'sent_to_admin' => false,
                'plain_text'    => false,
                'email'         => $this
            ), '', $this->template_base);
        }

        public function get_content_plain() {
            return wc_get_template_html($this->template_plain, array(
                'order'         => $this->object,
                'email_heading' => $this->get_heading(),
                'additional_content' => $this->get_additional_content(),
                'sent_to_admin' => false,
                'plain_text'    => true,
                'email'         => $this
            ), '', $this->template_base);
        }
        
        public function get_default_additional_content() {
            return '¡Buenas noticias! Tu pedido ya salió de nuestra cocina y va en camino a tu dirección. Nuestro domiciliario te contactará pronto.';
        }
    }

endif;
