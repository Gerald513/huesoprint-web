<?php
/**
 * Registro y gestión del estado de pedido "Comprobando Pago"
 *
 * @package Mi_Pago
 * @author Gerald Alberto
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Mi_Pago_Order_Status {

    const STATUS_SLUG = 'comprobando-pago';

    public function __construct() {
        // Registrar el nuevo estado en WordPress y WooCommerce
        add_action( 'init', array( $this, 'register_order_status' ) );
        add_filter( 'wc_order_statuses', array( $this, 'add_to_order_statuses' ) );
        
        // Integrar en listados de pedidos del admin y badges
        add_action( 'admin_head', array( $this, 'add_status_badge_styles' ) );
        
        // Acciones masivas de pedidos
        add_filter( 'bulk_actions-edit-shop_order', array( $this, 'add_bulk_actions' ) );
        add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( $this, 'add_bulk_actions' ) );

        // Botón de acción rápida en la lista de pedidos (Aprobar transferencia)
        add_filter( 'woocommerce_admin_order_actions', array( $this, 'add_order_quick_actions' ), 20, 2 );
        add_action( 'admin_action_mi_pago_approve_order', array( $this, 'process_quick_approve' ) );
    }

    /**
     * Registra el post_status en WordPress
     */
    public function register_order_status() {
        register_post_status( 'wc-' . self::STATUS_SLUG, array(
            'label'                     => _x( 'Comprobando Pago', 'Order status', 'mi-pago' ),
            'public'                    => true,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            /* translators: %s: number of orders */
            'label_count'               => _n_noop( 'Comprobando Pago <span class="count">(%s)</span>', 'Comprobando Pago <span class="count">(%s)</span>', 'mi-pago' ),
        ) );
    }

    /**
     * Añade el estado a la lista oficial de WooCommerce
     */
    public function add_to_order_statuses( $order_statuses ) {
        $new_statuses = array();

        foreach ( $order_statuses as $key => $status ) {
            $new_statuses[ $key ] = $status;
            // Colocarlo inmediatamente después de "En espera" (on-hold)
            if ( 'wc-on-hold' === $key ) {
                $new_statuses[ 'wc-' . self::STATUS_SLUG ] = _x( 'Comprobando Pago', 'Order status', 'mi-pago' );
            }
        }

        if ( ! isset( $new_statuses[ 'wc-' . self::STATUS_SLUG ] ) ) {
            $new_statuses[ 'wc-' . self::STATUS_SLUG ] = _x( 'Comprobando Pago', 'Order status', 'mi-pago' );
        }

        return $new_statuses;
    }

    /**
     * Estilos visuales para el badge de "Comprobando Pago" en el admin
     */
    public function add_status_badge_styles() {
        ?>
        <style>
            /* Badges del estado Comprobando Pago en listado de pedidos */
            .order-status.status-comprobando-pago,
            mark.order-status.status-comprobando-pago {
                background: #fef3c7 !important;
                color: #b45309 !important;
                border: 1px solid #fde68a !important;
                font-weight: 700 !important;
                border-radius: 4px !important;
                padding: 4px 9px !important;
                display: inline-flex !important;
                align-items: center !important;
                gap: 5px !important;
            }
            .order-status.status-comprobando-pago::before,
            mark.order-status.status-comprobando-pago::before {
                content: "🔍" !important;
                font-size: 11px !important;
            }
            /* Acciones rápidas */
            .wc-action-button-mi-pago-approve::after {
                font-family: dashicons !important;
                content: "\f147" !important;
                color: #16a34a !important;
            }
        </style>
        <?php
    }

    /**
     * Añade la acción masiva en el listado de pedidos
     */
    public function add_bulk_actions( $bulk_actions ) {
        $bulk_actions['mark_comprobando-pago'] = __( 'Cambiar el estado a comprobando pago', 'mi-pago' );
        return $bulk_actions;
    }

    /**
     * Botón de acción rápida en la fila de cada pedido
     */
    public function add_order_quick_actions( $actions, $order ) {
        if ( $order->has_status( self::STATUS_SLUG ) ) {
            $approve_url = wp_nonce_url(
                admin_url( 'admin.php?action=mi_pago_approve_order&order_id=' . $order->get_id() ),
                'mi_pago_approve_' . $order->get_id()
            );

            $actions['mi_pago_approve'] = array(
                'url'    => $approve_url,
                'name'   => __( 'Aprobar Transferencia', 'mi-pago' ),
                'action' => 'mi-pago-approve',
            );
        }

        return $actions;
    }

    /**
     * Procesa la aprobación rápida desde el listado
     */
    public function process_quick_approve() {
        $order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
        if ( ! $order_id || ! check_admin_referer( 'mi_pago_approve_' . $order_id ) ) {
            wp_die( esc_html__( 'Acción no permitida.', 'mi-pago' ) );
        }

        $order = wc_get_order( $order_id );
        if ( $order ) {
            // Si el plugin Mi Imprenta está activo, pasamos a producción o a procesamiento estándar
            if ( class_exists( 'Mi_Imprenta_Production_Status' ) ) {
                $order->update_status( 'imprenta-imprimiendo', __( 'Transferencia bancaria verificada y aprobada por el administrador.', 'mi-pago' ) );
            } else {
                $order->update_status( 'processing', __( 'Transferencia bancaria verificada y aprobada por el administrador.', 'mi-pago' ) );
            }
            $order->add_order_note( sprintf( __( '✅ Pago verificado por %s.', 'mi-pago' ), wp_get_current_user()->display_name ) );
        }

        wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=shop_order' ) );
        exit;
    }
}
