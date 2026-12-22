<?php
/**
 * Manejador de comprobantes de transferencia bancaria
 *
 * @package Mi_Pago
 * @author Gerald Alberto
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Mi_Pago_Receipt_Handler {

    private static $upload_dir_name = 'mi-pago-comprobantes';

    public function __construct() {
        // Interceptar subida desde checkout
        add_action( 'woocommerce_checkout_order_processed', array( $this, 'handle_checkout_receipt_upload' ), 10, 3 );

        // Mostrar formulario de carga en la página de Gracias y en Mi Cuenta si aún no tiene comprobante
        add_action( 'woocommerce_thankyou_mi_pago_transfer', array( $this, 'render_receipt_box_thankyou' ), 10, 1 );
        add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_receipt_box_customer_account' ), 15, 1 );

        // AJAX para subir comprobante posterior a la compra
        add_action( 'wp_ajax_mi_pago_upload_receipt', array( $this, 'ajax_upload_receipt' ) );
        add_action( 'wp_ajax_nopriv_mi_pago_upload_receipt', array( $this, 'ajax_upload_receipt' ) );

        // AJAX para subir comprobante temporal en el checkout
        add_action( 'wp_ajax_mi_pago_upload_temp_receipt', array( $this, 'ajax_upload_temp_receipt' ) );
        add_action( 'wp_ajax_nopriv_mi_pago_upload_temp_receipt', array( $this, 'ajax_upload_temp_receipt' ) );

        // Metabox en el panel de administración del pedido
        add_action( 'add_meta_boxes', array( $this, 'add_admin_verification_metabox' ) );

        // Acciones AJAX en el admin para aprobar o rechazar comprobante
        add_action( 'wp_ajax_mi_pago_admin_approve_receipt', array( $this, 'ajax_admin_approve_receipt' ) );
        add_action( 'wp_ajax_mi_pago_admin_reject_receipt', array( $this, 'ajax_admin_reject_receipt' ) );

        // Asegurar que los estados de producción sean reconocidos como pagados por WooCommerce
        add_filter( 'woocommerce_order_is_paid_statuses', array( $this, 'filter_paid_statuses' ) );
    }

    /**
     * Define qué estados de la imprenta / producción cuentan como pagados
     */
    public function filter_paid_statuses( $statuses ) {
        $custom_paid = array(
            'imprenta-imprimiendo',
            'wc-imprenta-imprimiendo',
            'imprenta-imprimie',
            'wc-imprenta-imprimie',
            'imprenta-terminacion',
            'wc-imprenta-terminacion',
            'imprenta-terminac',
            'wc-imprenta-terminac',
            'imprenta-listo',
            'wc-imprenta-listo',
        );
        return array_unique( array_merge( $statuses, $custom_paid ) );
    }

    /**
     * Determina si una orden contiene al menos un producto que requiera cotización previa
     */
    public static function order_has_quote_item( $order ) {
        if ( ! $order ) {
            return false;
        }

        foreach ( $order->get_items() as $item ) {
            $pid = $item->get_product_id();
            if ( 'yes' === get_post_meta( $pid, '_mi_imprenta_quote_mode', true ) ) {
                return true;
            }
            if ( 'yes' === $item->get_meta( '_mi_imprenta_is_quote_item' ) || ! empty( $item->get_meta( '_mi_imprenta_file_url' ) ) ) {
                return true;
            }
            if ( 'yes' === $item->get_meta( '_mi_imprenta_calculated_price' ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Directorio de almacenamiento seguro para comprobantes
     */
    public static function get_upload_dir() {
        $wp_upload_dir = wp_upload_dir();
        $target_dir    = $wp_upload_dir['basedir'] . '/' . self::$upload_dir_name;
        $target_url    = $wp_upload_dir['baseurl'] . '/' . self::$upload_dir_name;

        if ( ! file_exists( $target_dir ) ) {
            wp_mkdir_p( $target_dir );

            // Proteger contra ejecución de scripts
            @file_put_contents( $target_dir . '/.htaccess', "Options -Indexes\n<FilesMatch \"\.(php|php5|phtml|phar)\$\">\nOrder Allow,Deny\nDeny from all\n</FilesMatch>" );
            @file_put_contents( $target_dir . '/index.php', '<?php // Silencio es oro.' );
        }

        return array(
            'path' => $target_dir,
            'url'  => $target_url,
        );
    }

    /**
     * Directorio de almacenamiento temporal para comprobantes antes de finalizar la orden
     */
    public static function get_temp_dir() {
        $base      = self::get_upload_dir();
        $temp_path = $base['path'] . '/temp';
        $temp_url  = $base['url'] . '/temp';

        if ( ! file_exists( $temp_path ) ) {
            wp_mkdir_p( $temp_path );
            @file_put_contents( $temp_path . '/.htaccess', "Options -Indexes\n<FilesMatch \"\.(php|php5|phtml|phar)\$\">\nOrder Allow,Deny\nDeny from all\n</FilesMatch>" );
            @file_put_contents( $temp_path . '/index.php', '<?php // Silencio es oro.' );
        }

        return array(
            'path' => $temp_path,
            'url'  => $temp_url,
        );
    }

    /**
     * Sube un comprobante a una carpeta temporal durante el checkout vía AJAX
     */
    public function ajax_upload_temp_receipt() {
        check_ajax_referer( 'mi_pago_nonce', 'nonce' );

        if ( empty( $_FILES['receipt_file'] ) || empty( $_FILES['receipt_file']['tmp_name'] ) ) {
            wp_send_json_error( array( 'message' => __( 'No se recibió ningún archivo.', 'mi-pago' ) ) );
        }

        $file         = $_FILES['receipt_file'];
        $allowed_exts = array( 'jpg', 'jpeg', 'png', 'webp', 'pdf' );
        $path_info    = pathinfo( $file['name'] );
        $ext          = strtolower( isset( $path_info['extension'] ) ? $path_info['extension'] : '' );

        if ( ! in_array( $ext, $allowed_exts, true ) ) {
            wp_send_json_error( array( 'message' => __( 'Formato no permitido. Solo se aceptan JPG, PNG, WEBP o PDF.', 'mi-pago' ) ) );
        }

        if ( $file['size'] > 15 * 1024 * 1024 ) {
            wp_send_json_error( array( 'message' => __( 'El archivo supera el tamaño máximo permitido de 15 MB.', 'mi-pago' ) ) );
        }

        $temp_dir = self::get_temp_dir();
        $token    = sprintf( 'temp_%s_%s.%s', time(), wp_generate_password( 8, false ), $ext );
        $dest     = $temp_dir['path'] . '/' . $token;

        if ( ! move_uploaded_file( $file['tmp_name'], $dest ) ) {
            wp_send_json_error( array( 'message' => __( 'Error al guardar el archivo temporal en el servidor.', 'mi-pago' ) ) );
        }

        wp_send_json_success( array(
            'token'    => $token,
            'name'     => sanitize_file_name( $file['name'] ),
            'url'      => $temp_dir['url'] . '/' . $token,
            'is_image' => in_array( $ext, array( 'jpg', 'jpeg', 'png', 'webp' ), true ),
        ) );
    }

    /**
     * Adjunta el archivo temporal a la orden definitiva
     */
    public static function attach_temp_receipt( $token, $original_name, $order_id ) {
        $token = sanitize_file_name( $token );
        if ( empty( $token ) ) {
            return new WP_Error( 'invalid_token', __( 'Identificador temporal no válido.', 'mi-pago' ) );
        }

        $temp_dir  = self::get_temp_dir();
        $temp_file = $temp_dir['path'] . '/' . $token;

        if ( ! file_exists( $temp_file ) ) {
            return new WP_Error( 'not_found', __( 'El archivo temporal ya no existe o caducó.', 'mi-pago' ) );
        }

        $ext       = strtolower( pathinfo( $token, PATHINFO_EXTENSION ) );
        $dir_info  = self::get_upload_dir();
        $safe_name = sprintf( 'comprobante-orden-%d-%s.%s', $order_id, time(), $ext );
        $dest_path = $dir_info['path'] . '/' . $safe_name;
        $dest_url  = $dir_info['url'] . '/' . $safe_name;

        if ( ! @rename( $temp_file, $dest_path ) ) {
            if ( ! @copy( $temp_file, $dest_path ) ) {
                return new WP_Error( 'move_failed', __( 'No se pudo vincular el comprobante al pedido.', 'mi-pago' ) );
            }
            @unlink( $temp_file );
        }

        return array(
            'path'          => $dest_path,
            'url'           => $dest_url,
            'original_name' => $original_name ? sanitize_file_name( $original_name ) : $safe_name,
            'ext'           => $ext,
        );
    }

    /**
     * Procesa la subida del comprobante al momento de completar el checkout
     */
    public function handle_checkout_receipt_upload( $order_id, $posted_data, $order ) {
        if ( 'mi_pago_transfer' !== $order->get_payment_method() ) {
            return;
        }

        // Guardar cuenta destino seleccionada
        if ( ! empty( $_POST['mi_pago_destination_bank'] ) ) {
            $dest_bank = sanitize_text_field( wp_unslash( $_POST['mi_pago_destination_bank'] ) );
            $order->update_meta_data( '_mi_pago_destination_bank', $dest_bank );
            $order->add_order_note( sprintf( __( 'El cliente indicó haber transferido a la cuenta: %s', 'mi-pago' ), $dest_bank ) );
        }

        // Guardar referencia y banco emisor si fueron ingresados
        if ( ! empty( $_POST['mi_pago_reference'] ) ) {
            $reference = sanitize_text_field( wp_unslash( $_POST['mi_pago_reference'] ) );
            $order->update_meta_data( '_mi_pago_reference', $reference );
        }

        if ( ! empty( $_POST['mi_pago_bank_origin'] ) ) {
            $bank = sanitize_text_field( wp_unslash( $_POST['mi_pago_bank_origin'] ) );
            $order->update_meta_data( '_mi_pago_bank_origin', $bank );
        }

        // Caso 1: Se subió previamente vía AJAX en el checkout (archivo temporal)
        if ( ! empty( $_POST['mi_pago_temp_receipt'] ) ) {
            $temp_token = sanitize_file_name( wp_unslash( $_POST['mi_pago_temp_receipt'] ) );
            $orig_name  = ! empty( $_POST['mi_pago_temp_receipt_name'] ) ? sanitize_text_field( wp_unslash( $_POST['mi_pago_temp_receipt_name'] ) ) : '';
            $result     = self::attach_temp_receipt( $temp_token, $orig_name, $order_id );

            if ( ! is_wp_error( $result ) ) {
                $order->update_meta_data( '_mi_pago_receipt_url', $result['url'] );
                $order->update_meta_data( '_mi_pago_receipt_path', $result['path'] );
                $order->update_meta_data( '_mi_pago_receipt_name', $result['original_name'] );
                $order->update_meta_data( '_mi_pago_upload_time', current_time( 'mysql' ) );

                // Cambiar estado a comprobando pago
                $order->update_status( 'comprobando-pago', __( 'Comprobante de transferencia adjuntado en checkout. Pendiente de verificación bancaria.', 'mi-pago' ) );
            }
        }
        // Caso 2: Se adjuntó directamente por multipart si la petición fue síncrona
        elseif ( ! empty( $_FILES['mi_pago_receipt_file']['name'] ) ) {
            $result = self::save_uploaded_receipt( $_FILES['mi_pago_receipt_file'], $order_id );
            if ( ! is_wp_error( $result ) ) {
                $order->update_meta_data( '_mi_pago_receipt_url', $result['url'] );
                $order->update_meta_data( '_mi_pago_receipt_path', $result['path'] );
                $order->update_meta_data( '_mi_pago_receipt_name', $result['original_name'] );
                $order->update_meta_data( '_mi_pago_upload_time', current_time( 'mysql' ) );

                // Cambiar estado a comprobando pago
                $order->update_status( 'comprobando-pago', __( 'Comprobante de transferencia adjuntado por el cliente. Pendiente de verificación bancaria.', 'mi-pago' ) );
            }
        }

        $order->save();
    }

    /**
     * Guarda el archivo físico de manera segura
     */
    public static function save_uploaded_receipt( $file, $order_id ) {
        if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
            return new WP_Error( 'no_file', __( 'No se recibió ningún archivo válido.', 'mi-pago' ) );
        }

        $allowed_exts = array( 'jpg', 'jpeg', 'png', 'webp', 'pdf' );
        $path_info    = pathinfo( $file['name'] );
        $ext          = strtolower( isset( $path_info['extension'] ) ? $path_info['extension'] : '' );

        if ( ! in_array( $ext, $allowed_exts, true ) ) {
            return new WP_Error( 'invalid_format', __( 'Formato no permitido. Solo se aceptan JPG, PNG, WEBP o PDF.', 'mi-pago' ) );
        }

        // Máximo 15 MB
        if ( $file['size'] > 15 * 1024 * 1024 ) {
            return new WP_Error( 'file_too_large', __( 'El archivo supera el tamaño máximo permitido de 15 MB.', 'mi-pago' ) );
        }

        $dir_info  = self::get_upload_dir();
        $safe_name = sprintf( 'comprobante-orden-%d-%s.%s', $order_id, time(), $ext );
        $dest_path = $dir_info['path'] . '/' . $safe_name;
        $dest_url  = $dir_info['url'] . '/' . $safe_name;

        if ( ! move_uploaded_file( $file['tmp_name'], $dest_path ) ) {
            return new WP_Error( 'move_failed', __( 'No se pudo guardar el archivo en el servidor.', 'mi-pago' ) );
        }

        return array(
            'path'          => $dest_path,
            'url'           => $dest_url,
            'original_name' => sanitize_file_name( $file['name'] ),
            'ext'           => $ext,
        );
    }

    /**
     * Renderiza la caja de comprobante en la página de Gracias (Thank You)
     */
    public function render_receipt_box_thankyou( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;
        $this->render_receipt_ui( $order );
    }

    /**
     * Renderiza la caja de comprobante en Mi Cuenta > Ver Pedido
     */
    public function render_receipt_box_customer_account( $order ) {
        if ( ! $order || 'mi_pago_transfer' !== $order->get_payment_method() ) return;
        $this->render_receipt_ui( $order );
    }

    /**
     * Interfaz para el cliente (Ya sea banner de comprobado o uploader si le falta)
     */
    private function render_receipt_ui( $order ) {
        $receipt_url      = $order->get_meta( '_mi_pago_receipt_url' );
        $destination_bank = $order->get_meta( '_mi_pago_destination_bank' );
        $reference        = $order->get_meta( '_mi_pago_reference' );
        $bank_origin      = $order->get_meta( '_mi_pago_bank_origin' );
        $upload_time      = $order->get_meta( '_mi_pago_upload_time' );
        $is_checking      = $order->has_status( 'comprobando-pago' );
        $is_completed     = $order->has_status( array( 'processing', 'completed', 'imprenta-imprimiendo', 'imprenta-terminacion', 'imprenta-listo' ) );
        ?>
        <div class="mi-pago-receipt-container" style="background: #ffffff; border: 2px solid <?php echo $receipt_url ? '#e2e8f0' : '#f59e0b'; ?>; border-radius: 12px; padding: 22px; margin: 25px 0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; flex-wrap: wrap; gap: 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 26px;">🏦</span>
                    <div>
                        <h3 style="margin: 0; font-size: 18px; color: #0f172a; font-weight: 700;">
                            <?php esc_html_e( 'Comprobante de Transferencia Bancaria', 'mi-pago' ); ?>
                        </h3>
                        <span style="font-size: 13px; color: #64748b;">
                            <?php printf( esc_html__( 'Pedido #%s', 'mi-pago' ), esc_html( $order->get_order_number() ) ); ?>
                        </span>
                    </div>
                </div>

                <?php if ( $is_checking ) : ?>
                    <span style="background: #fef3c7; color: #b45309; border: 1.5px solid #fde68a; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                        🔍 <?php esc_html_e( 'En Verificación Bancaria', 'mi-pago' ); ?>
                    </span>
                <?php elseif ( $is_completed ) : ?>
                    <span style="background: #ecfdf5; color: #065f46; border: 1.5px solid #6ee7b7; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                        ✅ <?php esc_html_e( 'Transferencia Verificada y Aprobada', 'mi-pago' ); ?>
                    </span>
                <?php else : ?>
                    <span style="background: #fee2e2; color: #b91c1c; border: 1.5px solid #fca5a5; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                        ⚠️ <?php esc_html_e( 'Pendiente por Comprobante', 'mi-pago' ); ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if ( $receipt_url ) : ?>
                <!-- Estado cuando ya tiene comprobante subido -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                    <div style="display: flex; align-items: center; gap: 14px;">
                        <?php 
                        $ext = strtolower( pathinfo( $receipt_url, PATHINFO_EXTENSION ) );
                        if ( in_array( $ext, array( 'jpg', 'jpeg', 'png', 'webp' ), true ) ) : ?>
                            <a href="<?php echo esc_url( $receipt_url ); ?>" target="_blank" title="Ver comprobante en tamaño completo">
                                <img src="<?php echo esc_url( $receipt_url ); ?>" alt="Comprobante" style="width: 65px; height: 65px; object-fit: cover; border-radius: 6px; border: 1.5px solid #cbd5e1; box-shadow: 0 2px 4px rgba(0,0,0,0.06);">
                            </a>
                        <?php else : ?>
                            <div style="width: 65px; height: 65px; background: #fee2e2; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 26px; border: 1.5px solid #fca5a5;">
                                📄
                            </div>
                        <?php endif; ?>
                        
                        <div>
                            <div style="font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 3px;">
                                <?php if ( $reference ) : ?>
                                    <span>Ref: <strong>#<?php echo esc_html( $reference ); ?></strong></span>
                                <?php else : ?>
                                    <span><?php esc_html_e( 'Comprobante adjuntado', 'mi-pago' ); ?></span>
                                <?php endif; ?>
                                <?php if ( $bank_origin ) : ?>
                                    <span style="font-weight: 400; color: #64748b;">(<?php echo esc_html( $bank_origin ); ?>)</span>
                                <?php endif; ?>
                            </div>
                            <?php if ( $destination_bank ) : ?>
                                <div style="font-size: 12.5px; color: #0284c7; font-weight: 700; margin-bottom: 2px;">
                                    🏦 <?php printf( esc_html__( 'Transferido a: %s', 'mi-pago' ), esc_html( $destination_bank ) ); ?>
                                </div>
                            <?php endif; ?>
                            <div style="font-size: 12px; color: #64748b;">
                                📅 <?php printf( esc_html__( 'Enviado el %s', 'mi-pago' ), esc_html( $upload_time ? $upload_time : 'recientemente' ) ); ?>
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 8px;">
                        <a href="<?php echo esc_url( $receipt_url ); ?>" target="_blank" style="background: #0284c7; color: #ffffff; text-decoration: none; padding: 8px 14px; border-radius: 6px; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 5px;">
                            👁️ <?php esc_html_e( 'Ver Comprobante', 'mi-pago' ); ?>
                        </a>
                        <?php if ( ! $is_completed ) : ?>
                            <button type="button" onclick="document.getElementById('mi-pago-reupload-box').style.display='block'; this.style.display='none';" style="background: #ffffff; border: 1.5px solid #cbd5e1; color: #475569; padding: 8px 14px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer;">
                                🔄 <?php esc_html_e( 'Cambiar o reenviar', 'mi-pago' ); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="mi-pago-reupload-box" style="display: none; margin-top: 15px; border-top: 1px dashed #cbd5e1; padding-top: 15px;">
                    <?php $this->render_upload_form( $order ); ?>
                </div>

            <?php else : ?>
                <!-- Formulario de carga cuando el pedido no tiene comprobante aún -->
                <p style="margin: 0 0 14px; font-size: 14px; color: #475569;">
                    <?php esc_html_e( 'Por favor realiza tu transferencia a nuestras cuentas bancarias y adjunta la captura o archivo de tu comprobante a continuación para validar tu pago.', 'mi-pago' ); ?>
                </p>
                <?php $this->render_upload_form( $order ); ?>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Formulario interactivo de subida
     */
    private function render_upload_form( $order ) {
        $accounts   = Mi_Pago_Gateway::get_active_accounts();
        $saved_bank = $order->get_meta( '_mi_pago_destination_bank' );
        ?>
        <form class="mi-pago-ajax-upload-form" data-order-id="<?php echo esc_attr( $order->get_id() ); ?>" style="display: flex; flex-direction: column; gap: 14px;">
            <div>
                <label style="display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 6px;">
                    🏦 <?php esc_html_e( '¿A cuál de nuestras cuentas realizaste la transferencia?', 'mi-pago' ); ?> <span style="color: #dc2626;">*</span>
                </label>
                <select name="mi_pago_destination_bank" required style="width: 100%; border: 1.5px solid #cbd5e1; border-radius: 6px; padding: 9px 12px; font-size: 13.5px; background: #ffffff; color: #0f172a; font-weight: 600;">
                    <?php foreach ( $accounts as $acc ) : 
                        $acc_val = $acc['bank_name'] . ( ! empty( $acc['account_number'] ) ? ' (' . $acc['account_number'] . ')' : '' );
                    ?>
                        <option value="<?php echo esc_attr( $acc_val ); ?>" <?php selected( $saved_bank, $acc_val ); ?>>
                            <?php echo esc_html( $acc['bank_name'] . ' - ' . $acc['account_number'] . ( ! empty( $acc['account_type'] ) ? ' [' . $acc['account_type'] . ']' : '' ) ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label style="display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 6px;">
                    📷 <?php esc_html_e( 'Selecciona o arrastra la foto/captura de tu comprobante (JPG, PNG o PDF):', 'mi-pago' ); ?>
                </label>
                <div style="border: 2px dashed #94a3b8; border-radius: 8px; padding: 20px; text-align: center; background: #f8fafc; cursor: pointer; position: relative; transition: all 0.2s;">
                    <input type="file" name="mi_pago_receipt_file" accept=".jpg,.jpeg,.png,.webp,.pdf" required style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer;">
                    <span style="font-size: 28px; display: block; margin-bottom: 6px;">📎</span>
                    <span class="file-chosen-text" style="font-size: 13.5px; color: #334155; font-weight: 600; display: block;">
                        <?php esc_html_e( 'Haz clic aquí para seleccionar la imagen de tu comprobante o arrástrala', 'mi-pago' ); ?>
                    </span>
                    <span style="font-size: 11px; color: #64748b;">JPG, PNG, WEBP o PDF hasta 15 MB</span>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; margin-top: 5px;">
                <button type="submit" class="button alt btn-submit-receipt" style="background: #16a34a; color: #ffffff; border: none; padding: 10px 22px; border-radius: 6px; font-size: 14px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <span>📤</span> <?php esc_html_e( 'Enviar Comprobante para Verificación', 'mi-pago' ); ?>
                </button>
            </div>
            <div class="mi-pago-upload-status" style="display: none; margin-top: 8px; font-size: 13px; font-weight: 600;"></div>
        </form>
        <?php
    }

    /**
     * Endpoint AJAX para subir comprobante posterior
     */
    public function ajax_upload_receipt() {
        check_ajax_referer( 'mi_pago_nonce', 'nonce' );

        $order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
        if ( ! $order_id ) {
            wp_send_json_error( array( 'message' => __( 'ID de pedido inválido.', 'mi-pago' ) ) );
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( array( 'message' => __( 'Pedido no encontrado.', 'mi-pago' ) ) );
        }

        if ( empty( $_FILES['receipt_file'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Debes seleccionar un archivo.', 'mi-pago' ) ) );
        }

        $reference        = isset( $_POST['reference'] ) ? sanitize_text_field( wp_unslash( $_POST['reference'] ) ) : '';
        $bank_origin      = isset( $_POST['bank_origin'] ) ? sanitize_text_field( wp_unslash( $_POST['bank_origin'] ) ) : '';
        $destination_bank = isset( $_POST['destination_bank'] ) ? sanitize_text_field( wp_unslash( $_POST['destination_bank'] ) ) : '';

        $result = self::save_uploaded_receipt( $_FILES['receipt_file'], $order_id );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        $order->update_meta_data( '_mi_pago_receipt_url', $result['url'] );
        $order->update_meta_data( '_mi_pago_receipt_path', $result['path'] );
        $order->update_meta_data( '_mi_pago_receipt_name', $result['original_name'] );
        $order->update_meta_data( '_mi_pago_reference', $reference );
        $order->update_meta_data( '_mi_pago_bank_origin', $bank_origin );
        if ( $destination_bank ) {
            $order->update_meta_data( '_mi_pago_destination_bank', $destination_bank );
            $order->add_order_note( sprintf( __( 'El cliente indicó haber transferido a la cuenta: %s', 'mi-pago' ), $destination_bank ) );
        }
        $order->update_meta_data( '_mi_pago_upload_time', current_time( 'mysql' ) );

        // Actualizar estado a comprobando pago
        $status_msg = $destination_bank 
            ? sprintf( __( 'Comprobante de transferencia subido por el cliente. Cuenta destino: %s.', 'mi-pago' ), $destination_bank )
            : __( 'Comprobante de transferencia subido por el cliente.', 'mi-pago' );
        $order->update_status( 'comprobando-pago', $status_msg );
        $order->save();

        wp_send_json_success( array(
            'message' => __( '¡Comprobante recibido con éxito! Tu pago está siendo verificado.', 'mi-pago' ),
            'url'     => $result['url'],
        ) );
    }

    /**
     * Metabox en panel de administración del pedido
     */
    public function add_admin_verification_metabox() {
        $screens = array( 'shop_order', 'woocommerce_page_wc-orders' );
        foreach ( $screens as $screen ) {
            add_meta_box(
                'mi_pago_admin_verification',
                __( '🏦 Verificación de Transferencia (Mi Pago)', 'mi-pago' ),
                array( $this, 'render_admin_verification_metabox' ),
                $screen,
                'side',
                'high'
            );
        }
    }

    /**
     * Renderiza el contenido del metabox administrativo
     */
    public function render_admin_verification_metabox( $post_or_order_object ) {
        $order = ( $post_or_order_object instanceof WC_Order ) ? $post_or_order_object : wc_get_order( $post_or_order_object->ID );
        if ( ! $order ) return;

        $payment_method   = $order->get_payment_method();
        $receipt_url      = $order->get_meta( '_mi_pago_receipt_url' );
        $destination_bank = $order->get_meta( '_mi_pago_destination_bank' );
        $reference        = $order->get_meta( '_mi_pago_reference' );
        $bank_origin      = $order->get_meta( '_mi_pago_bank_origin' );
        $upload_time      = $order->get_meta( '_mi_pago_upload_time' );
        $is_checking      = $order->has_status( 'comprobando-pago' );
        $is_completed     = $order->has_status( array( 'processing', 'completed', 'imprenta-imprimiendo', 'imprenta-terminacion', 'imprenta-listo' ) );

        if ( 'mi_pago_transfer' !== $payment_method && empty( $receipt_url ) ) {
            ?>
            <p style="color: #64748b; font-size: 13px; margin: 0; padding: 6px 0;">
                <?php esc_html_e( 'Este pedido no utilizó el método de transferencia Mi Pago.', 'mi-pago' ); ?>
            </p>
            <?php
            return;
        }
        ?>
        <div class="mi-pago-admin-box">

            <!-- Estado de la verificación -->
            <div style="margin-bottom: 12px; text-align: center;">
                <?php if ( $is_checking ) : ?>
                    <span style="background: #fef3c7; color: #b45309; border: 1.5px solid #fde68a; padding: 6px 12px; border-radius: 16px; font-weight: 700; font-size: 12px; display: inline-flex; align-items: center; gap: 6px;">
                        🔍 <?php esc_html_e( 'Por Comprobar en Banco', 'mi-pago' ); ?>
                    </span>
                <?php elseif ( $is_completed ) : ?>
                    <span style="background: #ecfdf5; color: #065f46; border: 1.5px solid #6ee7b7; padding: 6px 12px; border-radius: 16px; font-weight: 700; font-size: 12px; display: inline-flex; align-items: center; gap: 6px;">
                        ✅ <?php esc_html_e( 'Transferencia Verificada', 'mi-pago' ); ?>
                    </span>
                <?php else : ?>
                    <span style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; padding: 6px 12px; border-radius: 16px; font-weight: 700; font-size: 12px;">
                        ⏳ <?php esc_html_e( 'Pendiente de comprobante', 'mi-pago' ); ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- BANCO DESTINO DESTACADO PARA EL ADMINISTRADOR -->
            <?php if ( $destination_bank ) : ?>
                <div style="background: #eff6ff; border: 2px solid #2563eb; border-radius: 8px; padding: 12px; margin-bottom: 14px; box-shadow: 0 2px 4px rgba(37,99,235,0.08);">
                    <span style="display: block; font-size: 11px; font-weight: 800; text-transform: uppercase; color: #1d4ed8; letter-spacing: 0.5px; margin-bottom: 3px;">
                        🏦 <?php esc_html_e( 'Cuenta Destino a Verificar:', 'mi-pago' ); ?>
                    </span>
                    <strong style="font-size: 14.5px; color: #1e3a8a; display: block; line-height: 1.3;">
                        <?php echo esc_html( $destination_bank ); ?>
                    </strong>
                    <span style="display: block; font-size: 11px; color: #2563eb; margin-top: 5px;">
                        👉 <em><?php esc_html_e( 'Entra a este banco específico para confirmar si ingresó el pago.', 'mi-pago' ); ?></em>
                    </span>
                </div>
            <?php else : ?>
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 6px; padding: 8px 10px; margin-bottom: 12px; font-size: 11.5px; color: #64748b; text-align: center;">
                    ℹ️ <em><?php esc_html_e( 'El cliente no especificó cuenta de destino.', 'mi-pago' ); ?></em>
                </div>
            <?php endif; ?>

            <!-- Datos de la transferencia -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px; margin-bottom: 12px; font-size: 12px;">
                <div style="margin-bottom: 4px;">
                    <strong><?php esc_html_e( 'Nº Referencia:', 'mi-pago' ); ?></strong>
                    <span style="font-family: monospace; font-size: 13px; color: #0284c7; font-weight: 700;">
                        <?php echo $reference ? esc_html( $reference ) : '<em>No indicada</em>'; ?>
                    </span>
                </div>
                <?php if ( $bank_origin ) : ?>
                    <div style="margin-bottom: 4px;">
                        <strong><?php esc_html_e( 'Banco emisor:', 'mi-pago' ); ?></strong>
                        <span><?php echo esc_html( $bank_origin ); ?></span>
                    </div>
                <?php endif; ?>
                <?php if ( $upload_time ) : ?>
                    <div>
                        <strong><?php esc_html_e( 'Fecha subida:', 'mi-pago' ); ?></strong>
                        <span style="color: #64748b;"><?php echo esc_html( $upload_time ); ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Vista previa del comprobante -->
            <?php if ( $receipt_url ) : ?>
                <div style="text-align: center; margin-bottom: 14px;">
                    <?php 
                    $ext = strtolower( pathinfo( $receipt_url, PATHINFO_EXTENSION ) );
                    if ( in_array( $ext, array( 'jpg', 'jpeg', 'png', 'webp' ), true ) ) : ?>
                        <a href="<?php echo esc_url( $receipt_url ); ?>" target="_blank" title="Clic para ampliar comprobante">
                            <img src="<?php echo esc_url( $receipt_url ); ?>" alt="Comprobante" style="max-width: 100%; max-height: 180px; object-fit: contain; border: 1.5px solid #cbd5e1; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.06); cursor: zoom-in;">
                        </a>
                    <?php else : ?>
                        <div style="padding: 20px; background: #fee2e2; border-radius: 6px; border: 1.5px solid #fca5a5;">
                            <span style="font-size: 32px; display: block; margin-bottom: 4px;">📄</span>
                            <span style="font-size: 12px; font-weight: 700; color: #991b1b;">Documento PDF adjunto</span>
                        </div>
                    <?php endif; ?>

                    <div style="margin-top: 8px;">
                        <a href="<?php echo esc_url( $receipt_url ); ?>" target="_blank" class="button button-secondary" style="font-size: 11px; width: 100%; text-align: center;">
                            👁️ <?php esc_html_e( 'Abrir Comprobante Completo', 'mi-pago' ); ?>
                        </a>
                    </div>
                </div>

                <!-- Botones de Acción de Verificación -->
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <?php 
                    if ( ! $is_completed ) : 
                        if ( Mi_Pago_Gateway::is_imprenta_active() ) :
                            $has_quote      = self::order_has_quote_item( $order );
                            $default_target = $has_quote ? 'imprenta-imprimiendo' : 'imprenta-listo';
                            $target_label   = $has_quote ? __( 'En Producción / Imprimiendo', 'mi-pago' ) : __( 'Listo para Entrega / Retiro', 'mi-pago' );
                            $target_icon    = $has_quote ? '🖨️' : '📦';
                            $alt_target     = $has_quote ? 'imprenta-listo' : 'imprenta-imprimiendo';
                            $alt_label      = $has_quote ? __( 'Listo para Entrega / Retiro', 'mi-pago' ) : __( 'En Producción / Imprimiendo', 'mi-pago' );
                            $alt_icon       = $has_quote ? '📦' : '🖨️';
                        ?>
                            <div style="background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px; padding: 10px;">
                                <div style="font-size: 11.5px; font-weight: 700; color: #166534; margin-bottom: 7px; line-height: 1.4;">
                                    <?php if ( $has_quote ) : ?>
                                        <span>📄 <?php esc_html_e( 'Pedido con cotización de imprenta: pasará a impresión.', 'mi-pago' ); ?></span>
                                    <?php else : ?>
                                        <span>🛍️ <?php esc_html_e( 'Pedido de producto estándar: pasará directo a entrega/retiro.', 'mi-pago' ); ?></span>
                                    <?php endif; ?>
                                </div>

                                <button type="button" class="button button-primary btn-mi-pago-approve" data-order-id="<?php echo esc_attr( $order->get_id() ); ?>" data-target="<?php echo esc_attr( $default_target ); ?>" style="background: #16a34a; border-color: #15803d; width: 100%; text-align: center; font-weight: 700; font-size: 13px; height: auto; padding: 7px 10px; display: flex; align-items: center; justify-content: center; gap: 6px;">
                                    <span>✅</span> <?php printf( esc_html__( 'Aprobar Pago -> %s %s', 'mi-pago' ), $target_icon, $target_label ); ?>
                                </button>

                                <div style="text-align: center; margin-top: 6px;">
                                    <button type="button" class="btn-mi-pago-approve-alt" data-order-id="<?php echo esc_attr( $order->get_id() ); ?>" data-target="<?php echo esc_attr( $alt_target ); ?>" style="background: none; border: none; font-size: 11px; color: #0284c7; cursor: pointer; text-decoration: underline; padding: 0;">
                                        <?php printf( esc_html__( 'O avanzar a: %s %s', 'mi-pago' ), $alt_icon, $alt_label ); ?>
                                    </button>
                                </div>
                            </div>
                        <?php else : ?>
                            <button type="button" class="button button-primary btn-mi-pago-approve" data-order-id="<?php echo esc_attr( $order->get_id() ); ?>" data-target="processing" style="background: #16a34a; border-color: #15803d; width: 100%; text-align: center; font-weight: 700; font-size: 13px; height: 38px;">
                                ✅ <?php esc_html_e( 'Aprobar Transferencia (Marcar Pagado)', 'mi-pago' ); ?>
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>

                    <button type="button" class="button btn-mi-pago-reject" data-order-id="<?php echo esc_attr( $order->get_id() ); ?>" style="color: #dc2626; border-color: #fca5a5; width: 100%; text-align: center; font-weight: 600;">
                        ❌ <?php esc_html_e( 'Rechazar / Solicitar Reenvío', 'mi-pago' ); ?>
                    </button>
                </div>
            <?php else : ?>
                <div style="background: #fffbeb; border: 1px solid #fef3c7; border-radius: 6px; padding: 10px; text-align: center; font-size: 12px; color: #92400e;">
                    ⚠️ <?php esc_html_e( 'El cliente aún no ha adjuntado el comprobante de pago.', 'mi-pago' ); ?>
                </div>
            <?php endif; ?>
        </div>

        <script>
        jQuery(document).ready(function($) {
            function processApprove(orderId, targetStatus, $clickedBtn) {
                if (!confirm('¿Confirmas que verificaste el dinero en la cuenta bancaria para aprobar este pago? El pedido saldará su pago y avanzará de estado.')) return;

                $clickedBtn.prop('disabled', true).text('Aprobando...');

                $.post(ajaxurl, {
                    action: 'mi_pago_admin_approve_receipt',
                    order_id: orderId,
                    target_status: targetStatus,
                    nonce: '<?php echo wp_create_nonce( 'mi_pago_admin_nonce' ); ?>'
                }, function(res) {
                    if (res.success) {
                        location.reload();
                    } else {
                        alert(res.data.message || 'Error al aprobar.');
                        $clickedBtn.prop('disabled', false).text('✅ Aprobar Pago');
                    }
                });
            }

            $('.btn-mi-pago-approve').on('click', function(e) {
                e.preventDefault();
                processApprove($(this).data('order-id'), $(this).data('target'), $(this));
            });

            $('.btn-mi-pago-approve-alt').on('click', function(e) {
                e.preventDefault();
                processApprove($(this).data('order-id'), $(this).data('target'), $(this));
            });

            $('.btn-mi-pago-reject').on('click', function(e) {
                e.preventDefault();
                var reason = prompt('Motivo del rechazo (opcional, se notificará al cliente):', 'No logramos ubicar la transferencia con la referencia indicada.');
                if (reason === null) return;

                var $btn = $(this);
                $btn.prop('disabled', true).text('Procesando...');

                $.post(ajaxurl, {
                    action: 'mi_pago_admin_reject_receipt',
                    order_id: $btn.data('order-id'),
                    reason: reason,
                    nonce: '<?php echo wp_create_nonce( 'mi_pago_admin_nonce' ); ?>'
                }, function(res) {
                    if (res.success) {
                        location.reload();
                    } else {
                        alert(res.data.message || 'Error al procesar.');
                        $btn.prop('disabled', false).text('❌ Rechazar / Solicitar Reenvío');
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * AJAX Admin: Aprobar comprobante y cambiar estado
     */
    public function ajax_admin_approve_receipt() {
        check_ajax_referer( 'mi_pago_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Sin permisos.', 'mi-pago' ) ) );
        }

        $order_id      = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
        $target_status = isset( $_POST['target_status'] ) ? sanitize_key( $_POST['target_status'] ) : '';

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( array( 'message' => __( 'Pedido no encontrado.', 'mi-pago' ) ) );
        }

        if ( empty( $target_status ) ) {
            if ( Mi_Pago_Gateway::is_imprenta_active() ) {
                $has_quote     = self::order_has_quote_item( $order );
                $target_status = $has_quote ? 'imprenta-imprimiendo' : 'imprenta-listo';
            } else {
                $target_status = 'processing';
            }
        }

        $user = wp_get_current_user();

        // 1. Marcar pago completado (elimina "pendiente de pago", fija date_paid y registra saldado)
        $order->set_date_paid( current_time( 'timestamp', true ) );
        $order->payment_complete();

        // 2. Establecer el estado objetivo
        $status_names = array(
            'imprenta-imprimiendo' => __( 'En Producción / Imprimiendo', 'mi-pago' ),
            'imprenta-listo'       => __( 'Listo para Entrega / Retiro', 'mi-pago' ),
            'processing'           => __( 'Procesando', 'mi-pago' ),
            'completed'            => __( 'Completado', 'mi-pago' ),
        );
        $status_name = isset( $status_names[ $target_status ] ) ? $status_names[ $target_status ] : $target_status;

        $order->update_status( $target_status, sprintf( __( '✅ Transferencia bancaria aprobada por %s. Pago saldado y pedido avanzado a "%s".', 'mi-pago' ), $user->display_name, $status_name ) );
        $order->add_order_note( sprintf( __( '💰 Pago verificado en cuenta bancaria por %s. Pedido marcado como PAGADO.', 'mi-pago' ), $user->display_name ) );
        $order->save();

        wp_send_json_success();
    }

    /**
     * AJAX Admin: Rechazar comprobante y solicitar nuevo
     */
    public function ajax_admin_reject_receipt() {
        check_ajax_referer( 'mi_pago_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Sin permisos.', 'mi-pago' ) ) );
        }

        $order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
        $reason   = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : '';
        $order    = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( array( 'message' => __( 'Pedido no encontrado.', 'mi-pago' ) ) );
        }

        $order->update_status( 'on-hold', sprintf( __( '⚠️ Comprobante rechazado. Motivo: %s', 'mi-pago' ), $reason ) );
        $order->add_order_note( sprintf( __( '❌ Transferencia rechazada por el administrador. Motivo: %s. Se solicita nuevo comprobante al cliente.', 'mi-pago' ), $reason ), 1 ); // 1 = customer note

        wp_send_json_success();
    }
}
