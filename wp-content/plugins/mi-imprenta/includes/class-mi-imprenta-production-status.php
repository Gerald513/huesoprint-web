<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Mi_Imprenta_Production_Status {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Registrar estados personalizados de pedido
        add_action( 'init', array( $this, 'register_custom_order_statuses' ) );
        add_filter( 'wc_order_statuses', array( $this, 'add_custom_statuses_to_wc' ) );
        add_filter( 'woocommerce_order_is_paid_statuses', array( $this, 'add_paid_statuses' ) );

        // Renderizar barra de seguimiento de producción para el cliente
        add_action( 'woocommerce_view_order', array( $this, 'render_production_stepper' ), 5 );
        add_action( 'woocommerce_thankyou', array( $this, 'render_production_stepper' ), 5 );

        // Procesar re-envío de archivo por parte del cliente si el taller lo solicita
        add_action( 'template_redirect', array( $this, 'handle_customer_file_reupload' ) );

        // Botones de cambio rápido de estado de producción en la página del pedido (Admin)
        add_action( 'woocommerce_admin_order_data_after_order_details', array( $this, 'render_admin_quick_status_buttons' ) );
        add_action( 'wp_ajax_mi_imprenta_change_order_status', array( $this, 'ajax_change_order_status' ) );
    }

    /**
     * Define todos los estados registrados en el sistema del taller
     */
    public static function get_all_statuses() {
        $site_name = get_bloginfo( 'name' ) ?: 'Miweb';
        return array(
            'wc-imprenta-recibido' => array(
                'label'       => __( '📥 Archivo Recibido', 'mi-imprenta' ),
                'step'        => 1,
                'title'       => __( 'Archivo Recibido', 'mi-imprenta' ),
                'description' => sprintf( __( 'Tu diseño ha entrado a la cola de revisión técnica en %s.', 'mi-imprenta' ), $site_name ),
                'color'       => '#0284c7',
                'icon'        => '📥',
            ),
            'wc-imprenta-nuevo-archivo' => array(
                'label'       => __( '⚠️ Requiere Nuevo Archivo', 'mi-imprenta' ),
                'step'        => 1,
                'title'       => __( 'Requiere Nuevo Archivo', 'mi-imprenta' ),
                'description' => sprintf( __( '%s solicita que subas un nuevo archivo de diseño con mejor resolución o formato.', 'mi-imprenta' ), $site_name ),
                'color'       => '#dc2626',
                'icon'        => '⚠️',
            ),
            'wc-imprenta-aprobado' => array(
                'label'       => __( '🔍 Archivo Aprobado / Cotizado', 'mi-imprenta' ),
                'step'        => 2,
                'title'       => __( 'Archivo Aprobado / Cotizado', 'mi-imprenta' ),
                'description' => __( 'Dimensiones y resolución verificadas con éxito. Presupuesto listo y pendiente de pago.', 'mi-imprenta' ),
                'color'       => '#8b5cf6',
                'icon'        => '🔍',
            ),
            'wc-imprenta-imprimiendo' => array(
                'label'       => __( '🖨️ En Producción / Imprimiendo', 'mi-imprenta' ),
                'step'        => 3,
                'title'       => __( 'En Impresión', 'mi-imprenta' ),
                'description' => sprintf( __( 'Tu trabajo está actualmente montado en las máquinas de impresión de %s.', 'mi-imprenta' ), $site_name ),
                'color'       => '#f59e0b',
                'icon'        => '🖨️',
            ),
            'wc-imprenta-terminacion' => array(
                'label'       => __( '✂️ En Acabados y Corte', 'mi-imprenta' ),
                'step'        => 4,
                'title'       => __( 'Acabados y Corte', 'mi-imprenta' ),
                'description' => __( 'En proceso de laminado, troquelado, corte final u ojales.', 'mi-imprenta' ),
                'color'       => '#f97316',
                'icon'        => '✂️',
            ),
            'wc-imprenta-listo' => array(
                'label'       => __( '📦 Listo para Entrega / Retiro', 'mi-imprenta' ),
                'step'        => 5,
                'title'       => __( '¡Listo para Entrega!', 'mi-imprenta' ),
                'description' => __( 'Tu pedido está 100% terminado, empaquetado y listo para retirar o en camino.', 'mi-imprenta' ),
                'color'       => '#10b981',
                'icon'        => '📦',
            ),
            'wc-imp-entregado' => array(
                'label'       => __( '✅ Entregado', 'mi-imprenta' ),
                'step'        => 6,
                'title'       => __( 'Pedido Entregado', 'mi-imprenta' ),
                'description' => __( 'Tu pedido ha sido entregado con éxito. ¡Gracias por confiar en nosotros!', 'mi-imprenta' ),
                'color'       => '#059669',
                'icon'        => '✅',
            ),
        );
    }

    /**
     * Define los 5 hitos lineales de progreso en la barra visual de seguimiento
     */
    public static function get_production_steps() {
        $steps = self::get_all_statuses();
        unset( $steps['wc-imprenta-nuevo-archivo'] );
        return $steps;
    }

    /**
     * Registra los post_status en WordPress
     */
    public function register_custom_order_statuses() {
        $statuses = self::get_all_statuses();
        foreach ( $statuses as $status_key => $data ) {
            register_post_status( $status_key, array(
                'label'                     => $data['label'],
                'public'                    => true,
                'exclude_from_search'       => false,
                'show_in_admin_all_list'    => true,
                'show_in_admin_status_list' => true,
                'label_count'               => _n_noop( $data['label'] . ' <span class="count">(%s)</span>', $data['label'] . ' <span class="count">(%s)</span>' ),
            ) );
        }
    }

    /**
     * Agrega los estados a la lista oficial de WooCommerce
     */
    public function add_custom_statuses_to_wc( $order_statuses ) {
        $statuses = self::get_all_statuses();
        foreach ( $statuses as $status_key => $data ) {
            $order_statuses[ $status_key ] = $data['label'];
        }
        return $order_statuses;
    }

    /**
     * Define qué estados de producción se consideran con pago verificado/saldado
     */
    public function add_paid_statuses( $statuses ) {
        $production_paid = array(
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
            'imp-entregado',
            'wc-imp-entregado',
        );
        return array_unique( array_merge( $statuses, $production_paid ) );
    }

    /**
     * Renderiza la barra visual de seguimiento en la cuenta del cliente
     */
    public function render_production_stepper( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        $current_status = 'wc-' . $order->get_status();
        $steps = self::get_production_steps();
        $all_statuses = self::get_all_statuses();

        // Mapear estados estándar de WooCommerce al paso correspondiente si aplica
        $current_step_num = 1;
        if ( 'wc-imprenta-aprobado' === $current_status || 'wc-pending' === $current_status || 'wc-on-hold' === $current_status ) {
            $current_step_num = 2;
        } elseif ( 'wc-imprenta-imprimiendo' === $current_status || 'wc-processing' === $current_status ) {
            $current_step_num = 3;
        } elseif ( 'wc-imprenta-terminacion' === $current_status ) {
            $current_step_num = 4;
        } elseif ( 'wc-imprenta-listo' === $current_status ) {
            $current_step_num = 5;
        } elseif ( 'wc-imp-entregado' === $current_status || 'wc-completed' === $current_status ) {
            $current_step_num = 6;
        }

        $active_info = isset( $all_statuses[ $current_status ] ) ? $all_statuses[ $current_status ] : null;
        $is_file_request = ( 'wc-imprenta-nuevo-archivo' === $current_status );
        $file_request_reason = $order->get_meta( '_mi_imprenta_file_request_reason' );
        ?>

        <?php if ( $is_file_request ) : ?>
            <div class="mi-imprenta-alert-nuevo-archivo" style="background: #fef2f2; border: 2px solid #ef4444; border-radius: 10px; padding: 22px; margin-bottom: 25px; box-shadow: 0 4px 6px -1px rgba(220, 38, 38, 0.1);">
                <div style="display: flex; gap: 14px; align-items: flex-start;">
                    <span style="font-size: 32px; line-height: 1;">⚠️</span>
                    <?php $site_name = get_bloginfo( 'name' ) ?: 'Miweb'; ?>
                    <div style="flex: 1;">
                        <h3 style="margin: 0 0 8px; color: #991b1b; font-size: 18px; font-weight: 700;">
                            <?php esc_html_e( 'Acción Requerida: Se necesita un nuevo archivo de diseño', 'mi-imprenta' ); ?>
                        </h3>
                        <p style="margin: 0 0 12px; color: #7f1d1d; font-size: 14px; line-height: 1.5;">
                            <?php echo esc_html( sprintf( __( 'El equipo técnico de %s ha revisado tu archivo y detectó que se requiere una nueva versión para garantizar la calidad óptima de impresión.', 'mi-imprenta' ), $site_name ) ); ?>
                        </p>
                        
                        <?php if ( ! empty( $file_request_reason ) ) : ?>
                            <div style="background: #ffffff; border-left: 4px solid #dc2626; padding: 12px 16px; margin-bottom: 16px; border-radius: 4px; font-size: 14px; color: #1e293b; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                                <strong style="color: #b91c1c;"><?php echo esc_html( sprintf( __( 'Motivo indicado por %s:', 'mi-imprenta' ), $site_name ) ); ?></strong>
                                <div style="margin-top: 4px;"><?php echo esc_html( $file_request_reason ); ?></div>
                            </div>
                        <?php endif; ?>

                        <!-- Formulario de re-envío 100% dentro de la plataforma -->
                        <form method="post" enctype="multipart/form-data" style="background: #ffffff; padding: 16px 20px; border-radius: 8px; border: 1.5px dashed #dc2626;">
                            <?php wp_nonce_field( 'mi_imprenta_reupload_action', 'mi_imprenta_reupload_nonce' ); ?>
                            <input type="hidden" name="mi_imprenta_order_id" value="<?php echo esc_attr( $order->get_id() ); ?>" />
                            <label style="display: block; font-weight: 700; font-size: 13px; margin-bottom: 8px; color: #1e293b;">
                                📂 <?php esc_html_e( 'Selecciona tu nuevo archivo corregido (PDF, AI, PSD, CDR, TIFF, PNG, JPG, ZIP):', 'mi-imprenta' ); ?>
                            </label>
                            <input type="file" name="mi_imprenta_reupload_file" required style="display: block; margin-bottom: 14px; font-size: 13px;" />
                            <button type="submit" name="mi_imprenta_submit_reupload" class="button button-primary" style="background: #dc2626; border-color: #dc2626; font-weight: 700; padding: 10px 22px; font-size: 14px; border-radius: 6px; color: #ffffff;">
                                📤 <?php echo esc_html( sprintf( __( 'Subir y Enviar Nuevo Archivo a %s', 'mi-imprenta' ), $site_name ) ); ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php $tracking_site_name = get_bloginfo( 'name' ) ?: 'Miweb'; ?>
        <div class="mi-imprenta-tracking-card">
            <div class="tracking-header">
                <h3>🖨️ Estado de Producción (<?php echo esc_html( $tracking_site_name ); ?>)</h3>
                <span class="tracking-order-num">Pedido #<?php echo esc_html( $order->get_order_number() ); ?></span>
            </div>

            <div class="tracking-stepper-container">
                <div class="tracking-stepper-line">
                    <div class="tracking-stepper-line-progress" style="width: <?php echo esc_attr( ( ($current_step_num - 1) / 4 ) * 100 ); ?>%;"></div>
                </div>

                <div class="tracking-steps-row">
                    <?php foreach ( $steps as $key => $s ) : 
                        $is_completed = ( $s['step'] < $current_step_num );
                        $is_current   = ( $s['step'] === $current_step_num );
                        $step_class   = $is_completed ? 'completed' : ( $is_current ? 'current' : 'pending' );
                    ?>
                        <div class="tracking-step-item <?php echo esc_attr( $step_class ); ?>">
                            <div class="step-circle">
                                <?php if ( $is_completed ) : ?>
                                    ✓
                                <?php else : ?>
                                    <?php echo esc_html( $s['icon'] ); ?>
                                <?php endif; ?>
                            </div>
                            <span class="step-label"><?php echo esc_html( $s['title'] ); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ( $active_info ) : ?>
                <div class="tracking-current-message" style="border-left-color: <?php echo esc_attr( $active_info['color'] ); ?>;">
                    <strong><?php echo esc_html( $active_info['title'] ); ?>:</strong>
                    <span><?php echo esc_html( $active_info['description'] ); ?></span>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Muestra botones de cambio de estado de 1 clic en el panel de Pedido de WooCommerce (Admin)
     */
    public function render_admin_quick_status_buttons( $order ) {
        if ( ! $order ) return;
        $current_status = 'wc-' . $order->get_status();
        $statuses = self::get_all_statuses();
        ?>
        <div class="mi-imprenta-admin-quick-status" style="margin-top: 15px; padding: 12px; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 8px;">
            <p style="margin: 0 0 8px; font-weight: 700; font-size: 13px; color: #1e293b;">
                ⚡ Actualizar Estado de Producción (<?php echo esc_html( get_bloginfo( 'name' ) ?: 'Miweb' ); ?>):
            </p>
            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                <?php foreach ( $statuses as $status_key => $data ) : 
                    $clean_slug = str_replace( 'wc-', '', $status_key );
                    $is_active  = ( $current_status === $status_key );
                    $bg_color   = $is_active ? $data['color'] : '#ffffff';
                    $text_color = $is_active ? '#ffffff' : '#334155';
                    $border     = $is_active ? $data['color'] : '#cbd5e1';
                ?>
                    <button type="button" 
                            class="button btn-quick-status" 
                            data-order-id="<?php echo esc_attr( $order->get_id() ); ?>" 
                            data-status="<?php echo esc_attr( $clean_slug ); ?>"
                            style="background: <?php echo esc_attr( $bg_color ); ?>; color: <?php echo esc_attr( $text_color ); ?>; border-color: <?php echo esc_attr( $border ); ?>; font-weight: <?php echo $is_active ? '700' : '500'; ?>; padding: 4px 10px; font-size: 12px; border-radius: 6px; cursor: pointer;">
                        <?php echo esc_html( $data['label'] ); ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <div id="quick-status-feedback" style="margin-top: 6px; font-size: 12px; font-weight: 600; display: none;"></div>
        </div>

        <script>
        jQuery(function($){
            $('.btn-quick-status').on('click', function(e){
                e.preventDefault();
                var $btn = $(this);
                var orderId = $btn.data('order-id');
                var newStatus = $btn.data('status');
                var $feedback = $('#quick-status-feedback');
                var reason = '';

                if (newStatus === 'imprenta-nuevo-archivo') {
                    reason = prompt('Indica el motivo para solicitar un nuevo archivo al cliente (se incluirá en el correo y en su panel web):', 'Resolución muy baja / textos no convertidos a curvas / medidas incorrectas');
                    if (reason === null) {
                        return; // Cancelado por el usuario
                    }
                }

                $btn.prop('disabled', true).text('Guardando...');

                $.post(ajaxurl, {
                    action: 'mi_imprenta_change_order_status',
                    order_id: orderId,
                    status: newStatus,
                    reason: reason,
                    nonce: '<?php echo wp_create_nonce( "mi_imprenta_status_nonce" ); ?>'
                }, function(res){
                    if (res.success) {
                        $feedback.text('✓ Estado actualizado a: ' + res.data.label).css('color', '#16a34a').show();
                        setTimeout(function(){ location.reload(); }, 600);
                    } else {
                        $feedback.text('Error al cambiar estado').css('color', '#dc2626').show();
                        $btn.prop('disabled', false);
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Endpoint AJAX para cambiar el estado con 1 clic
     */
    public function ajax_change_order_status() {
        check_ajax_referer( 'mi_imprenta_status_nonce', 'nonce' );

        $order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
        $status   = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : '';
        $reason   = isset( $_POST['reason'] ) ? sanitize_text_field( $_POST['reason'] ) : '';

        if ( ! $order_id || ! $status ) {
            wp_send_json_error( array( 'message' => 'Parámetros no válidos.' ) );
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( array( 'message' => 'Pedido no encontrado.' ) );
        }

        if ( 'imprenta-nuevo-archivo' === $status ) {
            $site_name = get_bloginfo( 'name' ) ?: 'Miweb';
            if ( ! empty( $reason ) ) {
                $order->update_meta_data( '_mi_imprenta_file_request_reason', $reason );
                $note = sprintf( __( '⚠️ %s solicitó nuevo archivo al cliente. Motivo: %s', 'mi-imprenta' ), $site_name, $reason );
            } else {
                $note = sprintf( __( '⚠️ %s solicitó nuevo archivo al cliente.', 'mi-imprenta' ), $site_name );
            }
            $order->set_status( $status, $note );
            $order->save();

            // Enviar notificación por correo al cliente con enlace a su panel
            $this->send_request_new_file_email( $order, $reason );
        } else {
            $order->set_status( $status, __( 'Estado de producción actualizado desde el panel de Mi Imprenta.', 'mi-imprenta' ) );
            $order->save();
        }

        $statuses = self::get_all_statuses();
        $label = isset( $statuses[ 'wc-' . $status ] ) ? $statuses[ 'wc-' . $status ]['label'] : $status;

        wp_send_json_success( array( 'label' => $label ) );
    }

    /**
     * Envía correo al cliente solicitando un nuevo archivo
     */
    public function send_request_new_file_email( $order, $reason = '' ) {
        $customer_email = $order->get_billing_email();
        if ( empty( $customer_email ) ) return;

        $site_name = get_bloginfo( 'name' ) ?: 'Miweb';
        $subject = sprintf( __( '⚠️ Acción Requerida: Se necesita un nuevo archivo para el Pedido #%s - %s', 'mi-imprenta' ), $order->get_order_number(), $site_name );
        $headers = array( 'Content-Type: text/html; charset=UTF-8' );
        $order_url = $order->get_view_order_url();

        $content = '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 25px; border: 1px solid #e2e8f0; border-radius: 10px;">';
        $content .= '<h2 style="color: #dc2626; margin-top: 0;">⚠️ Se Requiere un Nuevo Archivo de Diseño</h2>';
        $content .= '<p>Hola <strong>' . esc_html( $order->get_billing_first_name() ) . '</strong>,</p>';
        $content .= '<p>El equipo técnico de <strong>' . esc_html( $site_name ) . '</strong> ha revisado el archivo de tu pedido <strong>#' . esc_html( $order->get_order_number() ) . '</strong> y ha detectado que necesitamos una nueva versión para asegurar una impresión óptima.</p>';

        if ( ! empty( $reason ) ) {
            $content .= '<div style="background: #fef2f2; border-left: 4px solid #dc2626; padding: 14px 18px; margin: 18px 0; border-radius: 4px; font-size: 14px; color: #991b1b;">';
            $content .= '<strong>Motivo indicado por ' . esc_html( $site_name ) . ':</strong><br>' . esc_html( $reason );
            $content .= '</div>';
        }

        $content .= '<div style="text-align: center; margin: 25px 0;">';
        $content .= '<a href="' . esc_url( $order_url ) . '" style="background: #dc2626; color: #ffffff; padding: 14px 28px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 15px; display: inline-block;">📤 Subir Nuevo Archivo en Tu Cuenta</a>';
        $content .= '</div>';

        $content .= '<p style="font-size: 12px; color: #64748b; text-align: center;">Puedes subir el archivo directamente desde tu panel de cliente en nuestra web sin necesidad de intermediarios.</p>';
        $content .= '</div>';

        wp_mail( $customer_email, $subject, $content, $headers );
    }

    /**
     * Procesa la subida del nuevo archivo enviado por el cliente desde la vista de pedido
     */
    public function handle_customer_file_reupload() {
        if ( ! isset( $_POST['mi_imprenta_submit_reupload'] ) ) {
            return;
        }

        $order_id = isset( $_POST['mi_imprenta_order_id'] ) ? absint( $_POST['mi_imprenta_order_id'] ) : 0;
        if ( ! $order_id || ! isset( $_POST['mi_imprenta_reupload_nonce'] ) || ! wp_verify_nonce( $_POST['mi_imprenta_reupload_nonce'], 'mi_imprenta_reupload_action' ) ) {
            wc_add_notice( __( 'Error de seguridad al procesar la subida del archivo.', 'mi-imprenta' ), 'error' );
            return;
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            wc_add_notice( __( 'Pedido no encontrado.', 'mi-imprenta' ), 'error' );
            return;
        }

        if ( ! current_user_can( 'view_order', $order_id ) && get_current_user_id() !== (int) $order->get_customer_id() && ! current_user_can( 'edit_shop_orders' ) ) {
            wc_add_notice( __( 'No tienes permiso para modificar este pedido.', 'mi-imprenta' ), 'error' );
            return;
        }

        if ( empty( $_FILES['mi_imprenta_reupload_file']['name'] ) ) {
            wc_add_notice( __( 'Por favor selecciona un archivo para subir.', 'mi-imprenta' ), 'error' );
            return;
        }

        $file = $_FILES['mi_imprenta_reupload_file'];
        if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== $file['error'] ) {
            wc_add_notice( __( 'Ocurrió un error al cargar el archivo en el servidor.', 'mi-imprenta' ), 'error' );
            return;
        }

        $upload_dir = wp_upload_dir();
        $target_dir = $upload_dir['basedir'] . '/mi-imprenta-archivos';
        $target_url = $upload_dir['baseurl'] . '/mi-imprenta-archivos';

        if ( ! file_exists( $target_dir ) ) {
            wp_mkdir_p( $target_dir );
            file_put_contents( $target_dir . '/index.php', '<?php // Silence is golden' );
        }

        $path_info = pathinfo( $file['name'] );
        $ext = strtolower( isset( $path_info['extension'] ) ? $path_info['extension'] : '' );
        $allowed = array( 'pdf', 'ai', 'psd', 'cdr', 'tiff', 'tif', 'jpg', 'jpeg', 'png', 'zip', 'rar' );

        if ( ! in_array( $ext, $allowed, true ) ) {
            wc_add_notice( sprintf( __( 'El formato ".%s" no está admitido. Formatos válidos: %s', 'mi-imprenta' ), $ext, strtoupper( implode( ', ', $allowed ) ) ), 'error' );
            return;
        }

        $client_name = trim( $order->get_billing_first_name() );
        if ( empty( $client_name ) ) $client_name = 'Cliente';
        $clean_name  = preg_replace( '/[\\\\\\/:*?"<>|]/', '', $client_name );
        $saved_filename = sprintf( '%s - %s_corregido.%s', $clean_name, $order->get_order_number(), $ext );
        $target_file    = $target_dir . '/' . $saved_filename;

        if ( move_uploaded_file( $file['tmp_name'], $target_file ) || @copy( $file['tmp_name'], $target_file ) ) {
            $file_url = $target_url . '/' . rawurlencode( $saved_filename );
            $size_mb  = round( filesize( $target_file ) / ( 1024 * 1024 ), 2 );

            // Actualizar el archivo en el artículo del pedido
            $items = $order->get_items();
            if ( ! empty( $items ) ) {
                $first_item = reset( $items );
                $first_item->update_meta_data( __( 'Archivo de Diseño', 'mi-imprenta' ), esc_url_raw( $file_url ) );
                $first_item->update_meta_data( '_mi_imprenta_file_path', $target_file );
                $first_item->update_meta_data( '_mi_imprenta_named_file', $saved_filename );
                $first_item->update_meta_data( __( 'Nombre Original', 'mi-imprenta' ), sanitize_text_field( $file['name'] ) );
                $first_item->update_meta_data( __( 'Peso', 'mi-imprenta' ), "{$size_mb} MB" );
                $first_item->save();
            }

            $order->update_meta_data( '_mi_imprenta_replacement_file', esc_url_raw( $file_url ) );
            $order->delete_meta_data( '_mi_imprenta_file_request_reason' );

            $order->add_order_note( sprintf( __( '📥 El cliente subió un nuevo archivo corregido: %s (%s MB). Regresado a revisión.', 'mi-imprenta' ), sanitize_text_field( $file['name'] ), $size_mb ) );

            // Regresar el pedido a "Archivo Recibido" para que el taller lo evalúe
            $order->set_status( 'wc-imprenta-recibido', __( 'Nuevo archivo recibido del cliente. Entra a cola de revisión técnica.', 'mi-imprenta' ) );
            $order->save();

            $site_name = get_bloginfo( 'name' ) ?: 'Miweb';
            wc_add_notice( sprintf( __( '✅ ¡Tu nuevo archivo ha sido subido y recibido con éxito por %s! Procederemos con la revisión técnica.', 'mi-imprenta' ), $site_name ), 'success' );

            wp_safe_redirect( $order->get_view_order_url() );
            exit;
        } else {
            wc_add_notice( __( 'Error al guardar el archivo en el servidor.', 'mi-imprenta' ), 'error' );
        }
    }
}
