<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Mi_Imprenta_Quotation {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // AJAX para aplicar cotización y notificar al cliente con enlace de pago
        add_action( 'wp_ajax_mi_imprenta_send_quote_payment_link', array( $this, 'ajax_send_quote_payment_link' ) );

        // Banner de pago directo en la vista de pedido del cliente (Mi Cuenta)
        add_action( 'woocommerce_view_order', array( $this, 'render_customer_payment_banner' ), 1 );

        // Habilitar estados personalizados de cotización como válidos para pagar en WooCommerce
        add_filter( 'woocommerce_valid_order_statuses_for_payment', array( $this, 'add_valid_order_statuses_for_payment' ), 10, 2 );
        add_filter( 'woocommerce_valid_order_statuses_for_payment_complete', array( $this, 'add_valid_order_statuses_for_payment' ), 10, 2 );
    }

    /**
     * Agrega 'imprenta-aprobado' a los estados permitidos para pagar en línea en WooCommerce
     */
    public function add_valid_order_statuses_for_payment( $statuses, $order = null ) {
        $statuses[] = 'imprenta-aprobado';
        $statuses[] = 'wc-imprenta-aprobado';
        return array_unique( $statuses );
    }

    /**
     * Renderiza el módulo de aprobación de cotización y envío de pago en el pedido (Admin)
     */
    public function render_admin_quotation_box( $order ) {
        if ( ! $order ) return;

        $store_currency = get_woocommerce_currency();
        $currency_sym   = html_entity_decode( get_woocommerce_currency_symbol( $store_currency ) );
        $payment_url    = $order->get_checkout_payment_url();
        $total_actual   = $order->get_total();
        $quote_note     = $order->get_meta( '_mi_imprenta_quote_notes' );
        ?>
        <div class="mi-imprenta-quote-admin-panel" style="margin-top: 20px; padding: 15px; background: #f0fdf4; border: 2px solid #22c55e; border-radius: 8px;">
            <h4 style="margin: 0 0 10px; color: #15803d; font-size: 14px; display: flex; align-items: center; gap: 6px;">
                <span>💰</span> <?php esc_html_e( 'Fijar Precio y Enviar Enlace de Pago al Cliente', 'mi-imprenta' ); ?>
            </h4>

            <p style="font-size: 12px; color: #166534; margin: 0 0 12px;">
                <?php printf( esc_html__( 'Una vez calculada la medida en %s, define el precio total y notifica al cliente con su enlace de pago automático.', 'mi-imprenta' ), esc_html( get_bloginfo( 'name' ) ?: 'Miweb' ) ); ?>
            </p>

            <div style="display: grid; grid-template-columns: 140px 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="font-size: 11px; font-weight: 700; color: #1e293b; display: block; margin-bottom: 4px;">Precio Total Cotizado (<?php echo esc_html( $currency_sym ); ?>):</label>
                    <input type="number" 
                           step="0.01" 
                           id="quote-custom-price" 
                           value="<?php echo esc_attr( $total_actual ); ?>" 
                           style="width: 100%; font-size: 14px; font-weight: 700; padding: 6px;" />
                </div>
                <div>
                    <label style="font-size: 11px; font-weight: 700; color: #1e293b; display: block; margin-bottom: 4px;">Detalle / Especificaciones para el cliente:</label>
                    <input type="text" 
                           id="quote-custom-notes" 
                           placeholder="Ej: Medidas revisadas 4x2.5 pies. Impresión en lona frontlit 13oz con bastilla y ojales." 
                           value="<?php echo esc_attr( $quote_note ); ?>" 
                           style="width: 100%; font-size: 12px; padding: 6px;" />
                </div>
            </div>

            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <button type="button" 
                        id="btn-send-quote-email" 
                        class="button button-primary" 
                        data-order-id="<?php echo esc_attr( $order->get_id() ); ?>"
                        style="background: #15803d; border-color: #15803d; font-weight: 700;">
                    🚀 Aprobar Cotización y Enviar Enlace de Pago por Correo
                </button>

                <button type="button" 
                        id="btn-copy-payment-url" 
                        class="button" 
                        data-url="<?php echo esc_url( $payment_url ); ?>">
                    🔗 Copiar Enlace de Pago Directo
                </button>
            </div>

            <div id="quote-action-result" style="margin-top: 10px; font-size: 13px; font-weight: 600; display: none;"></div>
        </div>

        <script>
        jQuery(function($){
            $('#btn-copy-payment-url').on('click', function(e){
                e.preventDefault();
                var url = $(this).data('url');
                navigator.clipboard.writeText(url).then(function(){
                    alert('¡Enlace de pago copiado al portapapeles!\n' + url);
                });
            });

            $('#btn-send-quote-email').on('click', function(e){
                e.preventDefault();
                var $btn = $(this);
                var orderId = $btn.data('order-id');
                var price = parseFloat($('#quote-custom-price').val()) || 0;
                var notes = $('#quote-custom-notes').val();
                var $res = $('#quote-action-result');

                if (price <= 0) {
                    alert('Por favor ingresa un precio mayor a 0.');
                    return;
                }

                $btn.prop('disabled', true).text('Procesando y enviando...');

                $.post(ajaxurl, {
                    action: 'mi_imprenta_send_quote_payment_link',
                    order_id: orderId,
                    price: price,
                    notes: notes,
                    nonce: '<?php echo wp_create_nonce( "mi_imprenta_quote_nonce" ); ?>'
                }, function(response){
                    if (response.success) {
                        $res.html('✅ ' + response.data.message).css('color', '#15803d').show();
                        setTimeout(function(){ location.reload(); }, 1200);
                    } else {
                        $res.html('❌ Error: ' + response.data.message).css('color', '#b91c1c').show();
                        $btn.prop('disabled', false).text('Reintentar envío');
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Endpoint AJAX para aplicar la cotización y enviar el correo con enlace de pago
     */
    public function ajax_send_quote_payment_link() {
        check_ajax_referer( 'mi_imprenta_quote_nonce', 'nonce' );

        $order_id      = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
        $items_raw     = isset( $_POST['items_data'] ) ? wp_unslash( $_POST['items_data'] ) : '';
        $items_data    = ! empty( $items_raw ) ? json_decode( $items_raw, true ) : array();
        $general_notes = isset( $_POST['general_notes'] ) ? sanitize_text_field( $_POST['general_notes'] ) : '';

        if ( ! $order_id ) {
            wp_send_json_error( array( 'message' => __( 'Pedido no encontrado.', 'mi-imprenta' ) ) );
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( array( 'message' => __( 'Pedido no encontrado.', 'mi-imprenta' ) ) );
        }

        $total_order     = 0;
        $items_breakdown = array();

        if ( ! empty( $items_data ) && is_array( $items_data ) ) {
            foreach ( $items_data as $row ) {
                $item_id    = absint( $row['item_id'] );
                $unit_price = isset( $row['unit_price'] ) ? floatval( $row['unit_price'] ) : 0;
                $line_price = isset( $row['price'] ) ? floatval( $row['price'] ) : 0;
                $measure    = sanitize_text_field( isset( $row['measure'] ) ? $row['measure'] : '' );
                $notes      = sanitize_text_field( isset( $row['notes'] ) ? $row['notes'] : '' );

                $item = $order->get_item( $item_id );
                if ( $item ) {
                    $qty = max( 1, $item->get_quantity() );
                    if ( $unit_price > 0 ) {
                        $item_total = $unit_price * $qty;
                    } else {
                        $item_total = $line_price;
                        $unit_price = round( $item_total / $qty, 2 );
                    }

                    $item->set_subtotal( $item_total );
                    $item->set_total( $item_total );
                    if ( ! empty( $measure ) ) {
                        $item->add_meta_data( __( 'Medida Cotizada', 'mi-imprenta' ), $measure, true );
                    }
                    if ( ! empty( $notes ) ) {
                        $item->add_meta_data( __( 'Especificaciones', 'mi-imprenta' ), $notes, true );
                    }
                    if ( $qty > 1 ) {
                        $item->add_meta_data( __( 'Precio Unitario Cotizado', 'mi-imprenta' ), $unit_price, true );
                    }
                    $item->save();
                    $total_order += $item_total;

                    $items_breakdown[] = array(
                        'name'       => $item->get_name(),
                        'qty'        => $qty,
                        'unit_price' => $unit_price,
                        'price'      => $item_total,
                        'measure'    => $measure,
                        'notes'      => $notes,
                    );
                }
            }
        } else {
            // Compatibilidad hacia atrás si se envía precio único global
            $price           = isset( $_POST['price'] ) ? floatval( $_POST['price'] ) : 0;
            $measure_summary = isset( $_POST['measure_summary'] ) ? sanitize_text_field( $_POST['measure_summary'] ) : '';
            $notes           = isset( $_POST['notes'] ) ? sanitize_text_field( $_POST['notes'] ) : '';

            $items = $order->get_items();
            if ( ! empty( $items ) ) {
                $first_item = reset( $items );
                $first_item->set_subtotal( $price );
                $first_item->set_total( $price );
                if ( ! empty( $measure_summary ) ) {
                    $first_item->add_meta_data( __( 'Medida Cotizada', 'mi-imprenta' ), $measure_summary, true );
                }
                $first_item->save();
                $items_breakdown[] = array(
                    'name'    => $first_item->get_name(),
                    'qty'     => $first_item->get_quantity(),
                    'price'   => $price,
                    'measure' => $measure_summary,
                    'notes'   => $notes,
                );
            }
            $total_order = $price;
        }

        if ( $total_order <= 0 ) {
            wp_send_json_error( array( 'message' => __( 'Por favor ingresa un precio mayor a 0 en la cotización.', 'mi-imprenta' ) ) );
        }

        $order->set_total( $total_order );
        if ( ! empty( $general_notes ) ) {
            $order->update_meta_data( '_mi_imprenta_quote_notes', $general_notes );
        }

        $store_currency  = get_woocommerce_currency();
        $order->set_currency( $store_currency );
        $currency_symbol = html_entity_decode( get_woocommerce_currency_symbol( $store_currency ) );

        $site_name = get_bloginfo( 'name' ) ?: 'Miweb';
        $log_note = sprintf( __( 'Cotización aprobada por %s con desglose individual: %s %s', 'mi-imprenta' ), $site_name, $currency_symbol, number_format( $total_order, 2 ) );
        foreach ( $items_breakdown as $ib ) {
            $log_note .= sprintf( ' | %s: %s %s (%s)', $ib['name'], $currency_symbol, number_format( $ib['price'], 2 ), $ib['measure'] ?: 'Estándar' );
        }
        $order->add_order_note( $log_note );

        // Pasar a estado Archivo Aprobado / Cotizado (válido como pendiente de pago para WooCommerce)
        $order->set_status( 'imprenta-aprobado', sprintf( __( 'Cotización aprobada por %s. Archivos verificados y cotizados por artículo. Esperando pago del cliente.', 'mi-imprenta' ), $site_name ) );
        $order->save();

        $payment_url    = $order->get_checkout_payment_url();
        $customer_email = $order->get_billing_email();

        // Enviar correo con desglose completo de artículos al cliente
        if ( ! empty( $customer_email ) ) {
            $subject = sprintf( __( '✅ Presupuesto Listo para el Pedido #%s - %s', 'mi-imprenta' ), $order->get_order_number(), $site_name );
            $headers = array( 'Content-Type: text/html; charset=UTF-8' );

            $email_content = '<div style="font-family: Arial, sans-serif; max-width: 650px; margin: 0 auto; padding: 25px; border: 1px solid #e2e8f0; border-radius: 10px;">';
            $email_content .= '<h2 style="color: #0284c7; margin-top: 0;">🖨️ Presupuesto de Impresión Listo</h2>';
            $email_content .= '<p>Hola <strong>' . esc_html( $order->get_billing_first_name() ) . '</strong>,</p>';
            $email_content .= '<p>Hemos revisado tus archivos de diseño original en <strong>' . esc_html( $site_name ) . '</strong> para tu pedido <strong>#' . esc_html( $order->get_order_number() ) . '</strong> y preparado la cotización individual por artículo:</p>';

            // Tabla de desglose por artículo
            $email_content .= '<table style="width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 13px;">';
            $email_content .= '<thead>';
            $email_content .= '<tr style="background: #f1f5f9; border-bottom: 2px solid #cbd5e1; text-align: left;">';
            $email_content .= '<th style="padding: 10px;">Artículo</th>';
            $email_content .= '<th style="padding: 10px;">Medidas / Detalle</th>';
            $email_content .= '<th style="padding: 10px; text-align: center;">Cant.</th>';
            $email_content .= '<th style="padding: 10px; text-align: right;">Precio</th>';
            $email_content .= '</tr>';
            $email_content .= '</thead>';
            $email_content .= '<tbody>';

            foreach ( $items_breakdown as $ib ) {
                $detail_text = array();
                if ( ! empty( $ib['measure'] ) ) {
                    $detail_text[] = '📐 ' . esc_html( $ib['measure'] );
                }
                if ( ! empty( $ib['notes'] ) ) {
                    $detail_text[] = '📝 ' . esc_html( $ib['notes'] );
                }
                $detail_html = ! empty( $detail_text ) ? implode( '<br>', $detail_text ) : 'Estándar';

                $price_display = esc_html( $currency_symbol ) . ' ' . number_format( $ib['price'], 2 );
                if ( $ib['qty'] > 1 && ! empty( $ib['unit_price'] ) ) {
                    $price_display = '<span style="font-size: 11px; color: #64748b;">(' . esc_html( $currency_symbol ) . ' ' . number_format( $ib['unit_price'], 2 ) . ' c/u)</span><br><strong style="color: #047857;">' . esc_html( $currency_symbol ) . ' ' . number_format( $ib['price'], 2 ) . '</strong>';
                }

                $email_content .= '<tr style="border-bottom: 1px solid #e2e8f0;">';
                $email_content .= '<td style="padding: 10px; font-weight: 600; color: #1e293b;">' . esc_html( $ib['name'] ) . '</td>';
                $email_content .= '<td style="padding: 10px; color: #475569;">' . $detail_html . '</td>';
                $email_content .= '<td style="padding: 10px; text-align: center; color: #1e293b;">' . esc_html( $ib['qty'] ) . '</td>';
                $email_content .= '<td style="padding: 10px; text-align: right; font-weight: 700; color: #047857;">' . $price_display . '</td>';
                $email_content .= '</tr>';
            }

            $email_content .= '</tbody>';
            $email_content .= '<tfoot>';
            $email_content .= '<tr style="border-top: 2px solid #0284c7; font-size: 15px;">';
            $email_content .= '<td colspan="3" style="padding: 12px; font-weight: bold; text-align: right;">Total General a Pagar:</td>';
            $email_content .= '<td style="padding: 12px; font-weight: bold; color: #047857; text-align: right; font-size: 18px;">' . esc_html( $currency_symbol ) . ' ' . number_format( $total_order, 2 ) . '</td>';
            $email_content .= '</tr>';
            $email_content .= '</tfoot>';
            $email_content .= '</table>';

            if ( ! empty( $general_notes ) ) {
                $email_content .= '<div style="background: #f8fafc; border-left: 4px solid #0284c7; padding: 12px 16px; margin: 15px 0; border-radius: 4px; font-size: 13px;">';
                $email_content .= '<strong>Nota de ' . esc_html( $site_name ) . ':</strong> ' . esc_html( $general_notes );
                $email_content .= '</div>';
            }

            $email_content .= '<div style="text-align: center; margin: 25px 0;">';
            $email_content .= '<a href="' . esc_url( $payment_url ) . '" style="background: #0284c7; color: #ffffff; padding: 14px 28px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px; display: inline-block;">💳 Pagar Pedido en Línea y Pasar a Impresión</a>';
            $email_content .= '</div>';

            $email_content .= '<p style="font-size: 12px; color: #64748b; text-align: center;">Al completar el pago en nuestra plataforma, tu trabajo entrará de inmediato a la cola de impresión.</p>';
            $email_content .= '</div>';

            wp_mail( $customer_email, $subject, $email_content, $headers );
        }

        wp_send_json_success( array(
            'message'     => sprintf( __( 'Estado cambiado a "Archivo Aprobado / Cotizado" (%s %s). Correo con desglose enviado a %s', 'mi-imprenta' ), $currency_symbol, number_format( $total_order, 2 ), esc_html( $customer_email ) ),
            'payment_url' => $payment_url,
        ) );
    }

    /**
     * Muestra banner de pago en la vista del pedido de Mi Cuenta si está pendiente de pago
     */
    public function render_customer_payment_banner( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        if ( $order->has_status( array( 'pending', 'on-hold', 'imprenta-aprobado', 'wc-imprenta-aprobado' ) ) && floatval( $order->get_total() ) > 0 ) {
            $payment_url    = $order->get_checkout_payment_url();
            $quote_note     = $order->get_meta( '_mi_imprenta_quote_notes' );
            $quote_dims     = $order->get_meta( '_mi_imprenta_quote_dimensions' );
            $store_currency = get_woocommerce_currency();
            $symbol         = html_entity_decode( get_woocommerce_currency_symbol( $store_currency ) );
            ?>
            <div class="mi-imprenta-payment-alert-box" style="background: #ecfdf5; border: 2px solid #10b981; border-radius: 10px; padding: 20px; margin-bottom: 25px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <h3 style="margin: 0 0 6px; color: #065f46; font-size: 18px;">✅ ¡Tu Cotización está Lista para Pagar!</h3>
                        <p style="margin: 0 0 4px; color: #047857; font-size: 16px;">
                            Total a Pagar: <strong><?php echo esc_html( $symbol ); ?> <?php echo number_format( $order->get_total(), 2 ); ?></strong>
                        </p>
                        <?php if ( ! empty( $quote_dims ) ) : ?>
                            <p style="margin: 4px 0 0; font-size: 13px; color: #1e293b;">
                                📐 <strong>Medida:</strong> <?php echo esc_html( $quote_dims ); ?>
                            </p>
                        <?php endif; ?>
                        <?php if ( ! empty( $quote_note ) ) : ?>
                            <p style="margin: 8px 0 0; font-size: 13px; color: #334155; background: #ffffff; padding: 8px 12px; border-radius: 6px; border: 1px solid #d1fae5;">
                                📝 <strong>Nota de <?php echo esc_html( get_bloginfo( 'name' ) ?: 'Miweb' ); ?>:</strong> <?php echo esc_html( $quote_note ); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <a href="<?php echo esc_url( $payment_url ); ?>" class="button button-primary" style="background: #10b981; border-color: #10b981; padding: 12px 24px; font-size: 15px; font-weight: 700; border-radius: 8px; text-decoration: none; color: #ffffff; display: inline-block;">
                            💳 Pagar Ahora y Pasar a Impresión
                        </a>
                    </div>
                </div>
            </div>
            <?php
        }
    }
}
