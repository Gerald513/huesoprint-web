<?php
/**
 * Endpoints AJAX Seguros para el Portal Frontend - A Prueba de Idiotas
 *
 * @package A_Prueba_De_Idiotas
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class APDI_AJAX {

    public function __construct() {
        add_action( 'wp_ajax_apdi_update_order_status', array( $this, 'ajax_update_order_status' ) );
        add_action( 'wp_ajax_apdi_set_quote_price', array( $this, 'ajax_set_quote_price' ) );
        add_action( 'wp_ajax_apdi_approve_payment', array( $this, 'ajax_approve_payment' ) );
        add_action( 'wp_ajax_apdi_save_product', array( $this, 'ajax_save_product' ) );
        add_action( 'wp_ajax_apdi_create_staff', array( $this, 'ajax_create_staff' ) );
        add_action( 'wp_ajax_apdi_toggle_staff', array( $this, 'ajax_toggle_staff' ) );
    }

    /**
     * Cambia el estado de producción/entrega de un pedido
     */
    public function ajax_update_order_status() {
        check_ajax_referer( 'apdi_portal_nonce', 'nonce' );

        if ( ! APDI_Roles::can_access_portal() ) {
            wp_send_json_error( array( 'message' => 'No tienes permiso para acceder al portal.' ) );
        }

        $order_id   = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
        $new_status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
        $role       = APDI_Roles::get_user_staff_role();

        $allowed_statuses = array(
            'imprenta-recibido',
            'imprenta-aprobado',
            'imprenta-imprimiendo',
            'imprenta-imprimie',
            'imprenta-listo',
            'processing',
            'completed',
        );

        if ( ! $order_id || ! in_array( $new_status, $allowed_statuses, true ) ) {
            wp_send_json_error( array( 'message' => 'Pedido o estado inválido.' ) );
        }

        // Control estricto por cargo
        if ( 'caja' === $role && ! in_array( $new_status, array( 'imprenta-listo', 'completed' ), true ) ) {
            wp_send_json_error( array( 'message' => 'El cargo Caja solo puede marcar pedidos como Listo o Entregado.' ) );
        }

        if ( 'produccion' === $role && ! in_array( $new_status, array( 'imprenta-imprimiendo', 'imprenta-imprimie', 'imprenta-listo', 'completed' ), true ) ) {
            wp_send_json_error( array( 'message' => 'El cargo Producción solo puede actualizar estados de impresión o entrega.' ) );
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( array( 'message' => 'Pedido no encontrado.' ) );
        }

        $current_user = wp_get_current_user();
        $order->update_status(
            $new_status,
            sprintf( 'Estado actualizado desde Portal Frontend por %s (%s).', $current_user->display_name, APDI_Roles::get_role_label( $role ) )
        );

        wp_send_json_success( array( 'message' => 'Estado actualizado correctamente.' ) );
    }

    /**
     * Fija el precio de una cotización y la aprueba para pago (Solo Encargada / Admin)
     */
    public function ajax_set_quote_price() {
        check_ajax_referer( 'apdi_portal_nonce', 'nonce' );

        if ( ! APDI_Roles::can_quote_orders() ) {
            wp_send_json_error( array( 'message' => 'Solo la Encargada o el Administrador pueden cotizar precios.' ) );
        }

        $order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
        $price    = isset( $_POST['price'] ) ? floatval( $_POST['price'] ) : 0;
        $notes    = isset( $_POST['notes'] ) ? sanitize_text_field( wp_unslash( $_POST['notes'] ) ) : '';

        if ( ! $order_id || $price <= 0 ) {
            wp_send_json_error( array( 'message' => 'Ingresa un monto válido mayor a 0.' ) );
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( array( 'message' => 'Pedido no encontrado.' ) );
        }

        $items = $order->get_items();
        if ( ! empty( $items ) ) {
            $first_item = reset( $items );
            $first_item->set_subtotal( $price );
            $first_item->set_total( $price );
            $first_item->save();
        }

        if ( $notes ) {
            $order->update_meta_data( '_mi_imprenta_quote_notes', $notes );
        }

        $order->calculate_totals();
        $order->update_status( 'imprenta-aprobado', 'Cotización aprobada desde Portal Frontend. Enlace de pago habilitado para el cliente.' );
        $order->save();

        wp_send_json_success( array(
            'message' => sprintf( 'Cotización fijada en RD$%s. El cliente ya puede pagarla en Mi Cuenta.', number_format( $price, 2 ) ),
        ) );
    }

    /**
     * Aprueba el comprobante de transferencia (Mi Pago) desde el Frontend (Caja / Encargada / Admin)
     */
    public function ajax_approve_payment() {
        check_ajax_referer( 'apdi_portal_nonce', 'nonce' );

        if ( ! APDI_Roles::can_approve_payments() ) {
            wp_send_json_error( array( 'message' => 'No tienes permiso para aprobar pagos.' ) );
        }

        $order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
        $order    = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( array( 'message' => 'Pedido no encontrado.' ) );
        }

        $current_user = wp_get_current_user();
        $order->add_order_note( sprintf( '✅ Transferencia aprobada desde Portal Frontend por %s.', $current_user->display_name ) );
        $order->payment_complete();

        // Enrutamiento inteligente según si es orden de imprenta/cotización o regular
        $is_quote = ( 'yes' === $order->get_meta( '_mi_imprenta_is_quote_order' ) );
        $target_status = $is_quote ? 'imprenta-imprimiendo' : 'imprenta-listo';
        $order->update_status( $target_status, 'Pago verificado y aprobado en Portal Taller.' );

        wp_send_json_success( array( 'message' => 'Pago aprobado y pedido enviado a taller.' ) );
    }

    /**
     * Crea o edita un producto desde el Frontend (Solo Encargada / Admin)
     */
    public function ajax_save_product() {
        check_ajax_referer( 'apdi_portal_nonce', 'nonce' );

        if ( ! APDI_Roles::can_manage_products() ) {
            wp_send_json_error( array( 'message' => 'Solo la Encargada o el Administrador pueden administrar productos.' ) );
        }

        $product_id    = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $quick_price   = ! empty( $_POST['quick_price_only'] );
        $name          = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
        $regular_price = isset( $_POST['regular_price'] ) ? sanitize_text_field( wp_unslash( $_POST['regular_price'] ) ) : '';
        $sale_price    = isset( $_POST['sale_price'] ) ? sanitize_text_field( wp_unslash( $_POST['sale_price'] ) ) : '';
        $price_unit    = isset( $_POST['price_unit'] ) ? sanitize_text_field( wp_unslash( $_POST['price_unit'] ) ) : '';
        $min_qty       = isset( $_POST['min_qty'] ) ? absint( $_POST['min_qty'] ) : 0;
        $short_desc    = isset( $_POST['short_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['short_desc'] ) ) : '';
        $quote_mode    = ! empty( $_POST['quote_mode'] ) ? 'yes' : 'no';
        $require_art   = ! empty( $_POST['require_art'] ) ? 'yes' : 'no';
        $enable_vector = ! empty( $_POST['enable_vector'] ) ? 'yes' : 'no';
        $status        = ( isset( $_POST['status'] ) && 'draft' === $_POST['status'] ) ? 'draft' : 'publish';

        if ( ! $quick_price && empty( $name ) ) {
            wp_send_json_error( array( 'message' => 'El nombre del producto es obligatorio.' ) );
        }

        if ( $product_id ) {
            $product = wc_get_product( $product_id );
            if ( ! $product ) {
                wp_send_json_error( array( 'message' => 'Producto no encontrado.' ) );
            }
        } else {
            $product = new WC_Product_Simple();
        }

        if ( ! $quick_price ) {
            $product->set_name( $name );
            $product->set_status( $status );
            $product->set_catalog_visibility( 'visible' );
            $product->set_short_description( $short_desc );
        }

        $apply_prices = function( $target ) use ( $regular_price, $sale_price ) {
            if ( '' !== $regular_price ) {
                $target->set_regular_price( $regular_price );
                $target->set_price( $regular_price );
            } else {
                $target->set_regular_price( '0' );
                $target->set_price( '0' );
            }

            if ( '' !== $sale_price && floatval( $sale_price ) > 0 ) {
                $target->set_sale_price( $sale_price );
                $target->set_price( $sale_price );
                $target->set_date_on_sale_from( current_time( 'Y-m-01 00:00:00' ) );
                $target->set_date_on_sale_to( current_time( 'Y-m-t 23:59:59' ) );
            } else {
                $target->set_sale_price( '' );
                $target->set_date_on_sale_from( '' );
                $target->set_date_on_sale_to( '' );
            }
        };

        if ( $product->is_type( 'variable' ) ) {
            foreach ( $product->get_children() as $child_id ) {
                $var = wc_get_product( $child_id );
                if ( $var ) {
                    $apply_prices( $var );
                    $var->save();
                }
            }
        } else {
            $apply_prices( $product );
        }

        $saved_id = $product->save();

        update_post_meta( $saved_id, '_mi_imprenta_price_unit', $price_unit );
        update_post_meta( $saved_id, '_mi_imprenta_min_qty', $min_qty > 1 ? $min_qty : '' );
        update_post_meta( $saved_id, '_mi_imprenta_quote_mode', $quote_mode );
        update_post_meta( $saved_id, '_mi_imprenta_upload_enabled', 'yes' );
        update_post_meta( $saved_id, '_mi_imprenta_upload_required', $require_art );
        if ( ! $quick_price ) {
            update_post_meta( $saved_id, '_mi_vector_enabled', $enable_vector );
        }

        wc_delete_product_transients( $saved_id );

        wp_send_json_success( array(
            'message'    => $product_id ? 'Producto actualizado correctamente.' : 'Producto creado y publicado en la tienda.',
            'product_id' => $saved_id,
        ) );
    }

    /**
     * Crea una cuenta de empleado desde el Frontend (Encargada: solo Producción/Caja; Admin: cualquiera de los 3)
     */
    public function ajax_create_staff() {
        check_ajax_referer( 'apdi_portal_nonce', 'nonce' );

        if ( ! APDI_Roles::can_manage_staff() ) {
            wp_send_json_error( array( 'message' => 'No tienes permiso para gestionar empleados.' ) );
        }

        $username = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ), true ) : '';
        $email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
        $password = isset( $_POST['password'] ) ? (string) $_POST['password'] : '';
        $name     = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
        $role     = isset( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : '';

        $current_role = APDI_Roles::get_user_staff_role();
        $allowed_roles = ( 'admin' === $current_role )
            ? array( APDI_Roles::ROLE_ENCARGADA, APDI_Roles::ROLE_PRODUCCION, APDI_Roles::ROLE_CAJA )
            : array( APDI_Roles::ROLE_PRODUCCION, APDI_Roles::ROLE_CAJA );

        if ( ! in_array( $role, $allowed_roles, true ) ) {
            wp_send_json_error( array( 'message' => 'Cargo no permitido para tu nivel de acceso.' ) );
        }

        if ( empty( $username ) || empty( $email ) || strlen( $password ) < 6 ) {
            wp_send_json_error( array( 'message' => 'Completa usuario, correo válido y contraseña de al menos 6 caracteres.' ) );
        }

        if ( username_exists( $username ) || email_exists( $email ) ) {
            wp_send_json_error( array( 'message' => 'Ese usuario o correo ya está registrado.' ) );
        }

        $user_id = wp_create_user( $username, $password, $email );
        if ( is_wp_error( $user_id ) ) {
            wp_send_json_error( array( 'message' => $user_id->get_error_message() ) );
        }

        $user = new WP_User( $user_id );
        $user->set_role( $role );

        if ( $name ) {
            wp_update_user( array(
                'ID'           => $user_id,
                'display_name' => $name,
                'first_name'   => $name,
            ) );
        }

        wp_send_json_success( array( 'message' => 'Cuenta de empleado creada correctamente.' ) );
    }

    /**
     * Activa o desactiva acceso de un empleado (nunca permite tocar Administradores)
     */
    public function ajax_toggle_staff() {
        check_ajax_referer( 'apdi_portal_nonce', 'nonce' );

        if ( ! APDI_Roles::can_manage_staff() ) {
            wp_send_json_error( array( 'message' => 'No tienes permiso para modificar empleados.' ) );
        }

        $user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
        $action  = isset( $_POST['state'] ) ? sanitize_key( wp_unslash( $_POST['state'] ) ) : '';

        if ( ! $user_id || $user_id === get_current_user_id() ) {
            wp_send_json_error( array( 'message' => 'Operación no permitida sobre tu propia cuenta.' ) );
        }

        $target = get_userdata( $user_id );
        if ( ! $target || user_can( $target, 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'No puedes modificar esta cuenta.' ) );
        }

        if ( 'disable' === $action ) {
            update_user_meta( $user_id, '_apdi_disabled', 'yes' );
            $target->set_role( 'subscriber' );
            wp_send_json_success( array( 'message' => 'Acceso desactivado.' ) );
        } else {
            delete_user_meta( $user_id, '_apdi_disabled' );
            $restore_role = isset( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : APDI_Roles::ROLE_PRODUCCION;
            if ( in_array( $restore_role, array( APDI_Roles::ROLE_PRODUCCION, APDI_Roles::ROLE_CAJA ), true ) ) {
                $target->set_role( $restore_role );
            }
            wp_send_json_success( array( 'message' => 'Acceso reactivado.' ) );
        }
    }
}
