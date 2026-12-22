<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Pasarela de pago para "Solicitud de Cotización" (Sin cobro inmediato)
 */
class WC_Gateway_Mi_Imprenta_Quote extends WC_Payment_Gateway {

    public function __construct() {
        $site_name = get_bloginfo( 'name' ) ?: 'Miweb';

        $this->id                 = 'mi_imprenta_quote';
        $this->icon               = '';
        $this->has_fields         = false;
        $this->method_title       = __( 'Cotización de Imprenta (Pago posterior)', 'mi-imprenta' );
        $this->method_description = sprintf( __( 'Permite a los clientes enviar pedidos sin precio inicial para recibir cotización tras medir su diseño original en %s.', 'mi-imprenta' ), $site_name );

        $this->init_form_fields();
        $this->init_settings();

        $default_desc = sprintf( __( 'Tu pedido entrará a revisión técnica en %s. Mediremos tu archivo original y te enviaremos el presupuesto exacto junto al enlace de pago seguro a tu correo electrónico.', 'mi-imprenta' ), $site_name );

        $this->title       = $this->get_option( 'title', __( '📋 Solicitud de Presupuesto (Sin cobro inmediato)', 'mi-imprenta' ) );
        $this->description = $this->get_option( 'description', $default_desc );

        add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
    }

    public function init_form_fields() {
        $site_name = get_bloginfo( 'name' ) ?: 'Miweb';
        $default_desc = sprintf( __( 'Tu pedido entrará a revisión técnica en %s. Mediremos tu archivo original y te enviaremos el presupuesto exacto junto al enlace de pago seguro a tu correo electrónico.', 'mi-imprenta' ), $site_name );

        $this->form_fields = array(
            'enabled' => array(
                'title'   => __( 'Habilitar/Deshabilitar', 'mi-imprenta' ),
                'type'    => 'checkbox',
                'label'   => __( 'Habilitar método de cotización en checkout', 'mi-imprenta' ),
                'default' => 'yes',
            ),
            'title' => array(
                'title'       => __( 'Título', 'mi-imprenta' ),
                'type'        => 'text',
                'description' => __( 'Título visible para el cliente en el checkout.', 'mi-imprenta' ),
                'default'     => __( '📋 Solicitud de Presupuesto (Sin cobro inmediato)', 'mi-imprenta' ),
                'desc_tip'    => true,
            ),
            'description' => array(
                'title'       => __( 'Descripción', 'mi-imprenta' ),
                'type'        => 'textarea',
                'description' => __( 'Instrucciones para el cliente.', 'mi-imprenta' ),
                'default'     => $default_desc,
            ),
        );
    }

    /**
     * Determina si este método de pago está disponible según el carrito
     */
    public function is_available() {
        if ( 'yes' !== $this->enabled ) {
            return false;
        }

        // Si estamos pagando una cotización ya fijada (pay for order), no mostrar este método
        if ( isset( $_GET['pay_for_order'] ) ) {
            return false;
        }

        if ( WC()->cart ) {
            $has_quote_item = false;
            foreach ( WC()->cart->get_cart() as $cart_item ) {
                $pid = $cart_item['product_id'];
                if ( 'yes' === get_post_meta( $pid, '_mi_imprenta_quote_mode', true ) || ! empty( $cart_item['mi_imprenta_is_quote'] ) ) {
                    $has_quote_item = true;
                    break;
                }
            }

            if ( $has_quote_item ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Procesa el pedido sin cobrar al cliente y lo asigna al estado "Archivo Recibido / Por Cotizar"
     */
    public function process_payment( $order_id ) {
        $order = wc_get_order( $order_id );

        // Asegurar que el pedido use la moneda oficial configurada en WooCommerce
        $order->set_currency( get_woocommerce_currency() );

        // Garantizar que los artículos en modo cotización y el total queden en 0 hasta que el taller fije el precio real
        foreach ( $order->get_items() as $item ) {
            $pid = $item->get_product_id();
            if ( 'yes' === get_post_meta( $pid, '_mi_imprenta_quote_mode', true ) || 'yes' === $item->get_meta( '_mi_imprenta_is_quote_item' ) ) {
                $item->set_subtotal( 0 );
                $item->set_total( 0 );
            }
        }
        $order->set_total( 0 );

        // Establecer estado "Archivo Recibido / Por Cotizar"
        $site_name = get_bloginfo( 'name' ) ?: 'Miweb';
        $order->update_status( 'wc-imprenta-recibido', sprintf( __( 'Solicitud de cotización recibida con diseño adjunto. Pendiente de cálculo de medidas en %s.', 'mi-imprenta' ), $site_name ) );
        $order->update_meta_data( '_mi_imprenta_is_quote_order', 'yes' );
        $order->save();

        // Vaciar carrito
        WC()->cart->empty_cart();

        return array(
            'result'   => 'success',
            'redirect' => $this->get_return_url( $order ),
        );
    }
}
