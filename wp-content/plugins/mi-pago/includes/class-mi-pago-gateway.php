<?php
/**
 * Pasarela de pago por Transferencia Bancaria con comprobante
 *
 * @package Mi_Pago
 * @author Gerald Alberto
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Mi_Pago_Gateway extends WC_Payment_Gateway {

    public function __construct() {
        $this->id                 = 'mi_pago_transfer';
        $this->icon               = ''; // SVG o ícono en frontend
        $this->has_fields         = true;
        $this->method_title       = __( 'Transferencia Bancaria (Mi Pago)', 'mi-pago' );
        $this->method_description = __( 'Permite a tus clientes pagar por transferencia bancaria o pago móvil y adjuntar su comprobante para verificación.', 'mi-pago' );

        // Cargar campos de configuración del admin
        $this->init_form_fields();
        $this->init_settings();

        // Variables de configuración
        $this->enabled      = $this->get_option( 'enabled', 'yes' );
        $this->title        = $this->get_option( 'title', __( 'Transferencia Bancaria', 'mi-pago' ) );
        $this->description  = $this->get_option( 'description', __( 'Realiza tu transferencia a nuestras cuentas bancarias y adjunta tu comprobante para verificar tu pago rápidamente.', 'mi-pago' ) );
        $this->instructions = $this->get_option( 'instructions', '' );
        $this->bank_details = $this->get_option( 'bank_details', '' );
        $this->accounts     = self::get_active_accounts();

        $this->require_receipt_checkout = 'yes' === $this->get_option( 'require_receipt_checkout', 'no' );
        $this->support_quote_mode       = self::is_imprenta_active() && ( 'yes' === $this->get_option( 'support_quote_mode', 'yes' ) );

        // Guardar opciones en admin
        add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );

        // Mostrar instrucciones en correos
        add_action( 'woocommerce_email_before_order_table', array( $this, 'email_instructions' ), 10, 3 );
    }

    /**
     * Comprueba si el plugin Mi Imprenta está instalado y activo
     */
    public static function is_imprenta_active() {
        return defined( 'MI_IMPRENTA_VERSION' ) || class_exists( 'Mi_Imprenta' );
    }

    /**
     * Obtiene la lista de cuentas bancarias activas
     */
    public static function get_active_accounts() {
        $settings = get_option( 'woocommerce_mi_pago_transfer_settings', array() );
        $accounts = isset( $settings['accounts_table'] ) ? $settings['accounts_table'] : ( isset( $settings['accounts'] ) ? $settings['accounts'] : array() );

        if ( empty( $accounts ) || ! is_array( $accounts ) ) {
            $accounts = array(
                array(
                    'bank_name'      => 'Banesco',
                    'account_number' => '0134-0000-00-0000000000',
                    'holder_name'    => get_bloginfo( 'name' ) ?: 'Miweb',
                    'holder_id'      => 'J-12345678-0',
                    'account_type'   => 'Cuenta Corriente',
                    'phone'          => '',
                ),
            );
        }

        return $accounts;
    }

    /**
     * Formulario de configuración en WooCommerce > Ajustes > Pagos
     */
    public function init_form_fields() {
        $this->form_fields = array(
            'enabled' => array(
                'title'   => __( 'Activar / Desactivar', 'mi-pago' ),
                'type'    => 'checkbox',
                'label'   => __( 'Activar Transferencia Bancaria (Mi Pago)', 'mi-pago' ),
                'default' => 'yes',
            ),
            'title' => array(
                'title'       => __( 'Título', 'mi-pago' ),
                'type'        => 'text',
                'description' => __( 'Título que verá el cliente durante el proceso de pago.', 'mi-pago' ),
                'default'     => __( 'Transferencia Bancaria', 'mi-pago' ),
                'desc_tip'    => true,
            ),
            'description' => array(
                'title'       => __( 'Descripción para el cliente', 'mi-pago' ),
                'type'        => 'textarea',
                'description' => __( 'Instrucciones visibles en la pantalla de finalizar compra.', 'mi-pago' ),
                'default'     => __( 'Realiza tu transferencia a nuestras cuentas bancarias y adjunta tu comprobante para que verifiquemos tu pago rápidamente.', 'mi-pago' ),
            ),
            'instructions' => array(
                'title'       => __( 'Instrucciones adicionales', 'mi-pago' ),
                'type'        => 'textarea',
                'description' => __( 'Instrucciones que se añadirán a la página de agradecimiento y a los correos electrónicos.', 'mi-pago' ),
                'default'     => __( 'Una vez hecha la transferencia, verificaremos los fondos en nuestras cuentas para poner tu pedido en marcha.', 'mi-pago' ),
            ),
            'accounts_table' => array(
                'title'       => __( 'Cuentas Bancarias / Pago Móvil', 'mi-pago' ),
                'type'        => 'accounts_table',
                'description' => __( 'Agrega tantas cuentas bancarias como desees. Aparecerán ordenadas en tarjetas con botón de copiar para el cliente.', 'mi-pago' ),
            ),
            'require_receipt_checkout' => array(
                'title'   => __( 'Comprobante obligatorio en checkout', 'mi-pago' ),
                'type'    => 'checkbox',
                'label'   => __( 'Exigir que el cliente adjunte el comprobante obligatoriamente antes de poder hacer clic en "Realizar el pedido"', 'mi-pago' ),
                'description' => __( 'Si está desactivado, el cliente puede finalizar el pedido y adjuntar su comprobante después desde la página de Gracias o Mi Cuenta.', 'mi-pago' ),
                'default' => 'no',
            ),
        );

        if ( self::is_imprenta_active() ) {
            $this->form_fields['support_quote_mode'] = array(
                'title'       => __( 'Soporte para Cotizaciones / Presupuestos', 'mi-pago' ),
                'type'        => 'checkbox',
                'label'       => __( 'Coordinar con pedidos de cotización de Mi Imprenta (ocultar Mi Pago en el checkout inicial y activarlo tras fijar el presupuesto).', 'mi-pago' ),
                'description' => __( '🟢 <strong>Plugin Mi Imprenta detectado y activo.</strong> Mi Pago esperará a que envíes el presupuesto antes de cobrar si el carrito tiene productos para cotizar.', 'mi-pago' ),
                'default'     => 'yes',
            );
        } else {
            $this->form_fields['support_quote_mode_info'] = array(
                'title'       => __( 'Soporte para Cotizaciones / Presupuestos', 'mi-pago' ),
                'type'        => 'title',
                'description' => __( '<div style="background: #f8fafc; border-left: 3px solid #94a3b8; padding: 10px 14px; font-size: 12.5px; color: #475569; border-radius: 4px;">⚪ <em>Esta opción se activa automáticamente cuando el plugin <strong>Mi Imprenta</strong> está instalado y activado en este sitio.</em></div>', 'mi-pago' ),
            );
        }
    }

    /**
     * Renderiza la tabla interactiva de cuentas bancarias en el panel de ajustes
     */
    public function generate_accounts_table_html( $key, $data ) {
        $accounts = ! empty( $this->accounts ) && is_array( $this->accounts ) ? $this->accounts : array();

        ob_start();
        ?>
        <tr valign="top">
            <th scope="row" class="titledesc">
                <label><?php echo esc_html( $data['title'] ); ?></label>
                <div style="font-size: 12px; color: #64748b; font-weight: normal; margin-top: 5px;">
                    <?php echo wp_kses_post( $data['description'] ); ?>
                </div>
            </th>
            <td class="forminp">
                <table class="widefat mi-pago-accounts-admin-table" style="max-width: 980px; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1.5px solid #cbd5e1; text-align: left;">
                            <th style="padding: 10px; font-weight: 700; width: 18%;"><?php esc_html_e( 'Banco / Entidad', 'mi-pago' ); ?></th>
                            <th style="padding: 10px; font-weight: 700; width: 26%;"><?php esc_html_e( 'Número de Cuenta', 'mi-pago' ); ?></th>
                            <th style="padding: 10px; font-weight: 700; width: 20%;"><?php esc_html_e( 'Titular / Beneficiario', 'mi-pago' ); ?></th>
                            <th style="padding: 10px; font-weight: 700; width: 15%;"><?php esc_html_e( 'Cédula / RIF / ID', 'mi-pago' ); ?></th>
                            <th style="padding: 10px; font-weight: 700; width: 15%;"><?php esc_html_e( 'Tipo / Pago Móvil', 'mi-pago' ); ?></th>
                            <th style="padding: 10px; text-align: center; width: 6%;"><?php esc_html_e( 'Acción', 'mi-pago' ); ?></th>
                        </tr>
                    </thead>
                    <tbody id="mi-pago-accounts-rows">
                        <?php if ( ! empty( $accounts ) ) : ?>
                            <?php foreach ( $accounts as $acc ) : ?>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 8px;">
                                        <input type="text" name="mi_pago_acc_bank[]" value="<?php echo esc_attr( $acc['bank_name'] ?? '' ); ?>" placeholder="Ej: Banesco" style="width: 100%;">
                                    </td>
                                    <td style="padding: 8px;">
                                        <input type="text" name="mi_pago_acc_number[]" value="<?php echo esc_attr( $acc['account_number'] ?? '' ); ?>" placeholder="Ej: 0134-0000-00-0000000000" style="width: 100%; font-family: monospace;">
                                    </td>
                                    <td style="padding: 8px;">
                                        <input type="text" name="mi_pago_acc_holder[]" value="<?php echo esc_attr( $acc['holder_name'] ?? '' ); ?>" placeholder="Ej: Miweb C.A." style="width: 100%;">
                                    </td>
                                    <td style="padding: 8px;">
                                        <input type="text" name="mi_pago_acc_id[]" value="<?php echo esc_attr( $acc['holder_id'] ?? '' ); ?>" placeholder="Ej: J-12345678-0" style="width: 100%;">
                                    </td>
                                    <td style="padding: 8px;">
                                        <input type="text" name="mi_pago_acc_type[]" value="<?php echo esc_attr( $acc['account_type'] ?? '' ); ?>" placeholder="Ej: Corriente / 0414-1234567" style="width: 100%;">
                                    </td>
                                    <td style="padding: 8px; text-align: center;">
                                        <button type="button" class="button btn-remove-mi-pago-account" style="color: #dc2626; border-color: #fca5a5;" title="Eliminar cuenta">✕</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div style="margin-top: 12px; display: flex; align-items: center; gap: 10px;">
                    <button type="button" class="button button-primary" id="btn-add-mi-pago-account" style="background: #16a34a; border-color: #15803d; font-weight: 700;">
                        ➕ <?php esc_html_e( 'Agregar Otra Cuenta Bancaria', 'mi-pago' ); ?>
                    </button>
                    <span style="font-size: 12px; color: #64748b;">
                        <?php esc_html_e( 'Puedes agregar 1, 2, 3 o cuantas cuentas bancarias necesites. Aparecerán ordenadas en tarjetas con botón de copiar.', 'mi-pago' ); ?>
                    </span>
                </div>

                <script>
                jQuery(document).ready(function($) {
                    $('#btn-add-mi-pago-account').on('click', function(e) {
                        e.preventDefault();
                        var row = '<tr style="border-bottom: 1px solid #f1f5f9;">' +
                            '<td style="padding: 8px;"><input type="text" name="mi_pago_acc_bank[]" placeholder="Ej: Mercantil" style="width: 100%;"></td>' +
                            '<td style="padding: 8px;"><input type="text" name="mi_pago_acc_number[]" placeholder="Ej: 0105-0000-00-0000000000" style="width: 100%; font-family: monospace;"></td>' +
                            '<td style="padding: 8px;"><input type="text" name="mi_pago_acc_holder[]" placeholder="Ej: Titular" style="width: 100%;"></td>' +
                            '<td style="padding: 8px;"><input type="text" name="mi_pago_acc_id[]" placeholder="Ej: V-12345678" style="width: 100%;"></td>' +
                            '<td style="padding: 8px;"><input type="text" name="mi_pago_acc_type[]" placeholder="Ej: Ahorros / 0414-XXXXXXX" style="width: 100%;"></td>' +
                            '<td style="padding: 8px; text-align: center;"><button type="button" class="button btn-remove-mi-pago-account" style="color: #dc2626; border-color: #fca5a5;" title="Eliminar cuenta">✕</button></td>' +
                        '</tr>';
                        $('#mi-pago-accounts-rows').append(row);
                    });

                    $(document).on('click', '.btn-remove-mi-pago-account', function(e) {
                        e.preventDefault();
                        if ($('#mi-pago-accounts-rows tr').length > 1) {
                            $(this).closest('tr').remove();
                        } else {
                            alert('Debes mantener al menos una cuenta bancaria configurada.');
                        }
                    });
                });
                </script>
            </td>
        </tr>
        <?php
        return ob_get_clean();
    }

    /**
     * Guarda y valida la lista de cuentas bancarias
     */
    public function validate_accounts_table_field( $key, $value ) {
        $banks   = isset( $_POST['mi_pago_acc_bank'] ) ? (array) $_POST['mi_pago_acc_bank'] : array();
        $numbers = isset( $_POST['mi_pago_acc_number'] ) ? (array) $_POST['mi_pago_acc_number'] : array();
        $holders = isset( $_POST['mi_pago_acc_holder'] ) ? (array) $_POST['mi_pago_acc_holder'] : array();
        $ids     = isset( $_POST['mi_pago_acc_id'] ) ? (array) $_POST['mi_pago_acc_id'] : array();
        $types   = isset( $_POST['mi_pago_acc_type'] ) ? (array) $_POST['mi_pago_acc_type'] : array();

        $accounts = array();

        foreach ( $banks as $i => $bank ) {
            $bank_clean   = sanitize_text_field( wp_unslash( $bank ) );
            $number_clean = sanitize_text_field( wp_unslash( $numbers[ $i ] ?? '' ) );

            if ( empty( $bank_clean ) && empty( $number_clean ) ) {
                continue;
            }

            $accounts[] = array(
                'bank_name'      => $bank_clean,
                'account_number' => $number_clean,
                'holder_name'    => sanitize_text_field( wp_unslash( $holders[ $i ] ?? '' ) ),
                'holder_id'      => sanitize_text_field( wp_unslash( $ids[ $i ] ?? '' ) ),
                'account_type'   => sanitize_text_field( wp_unslash( $types[ $i ] ?? '' ) ),
            );
        }

        // Si se guardaron cuentas nuevas, actualizamos la propiedad
        $this->accounts = $accounts;

        return $accounts;
    }

    /**
     * Determina si la pasarela está disponible para el carrito / pedido actual
     */
    public function is_available() {
        $is_available = parent::is_available();
        if ( ! $is_available ) {
            return false;
        }

        // Si está activada la opción de coordinar con cotizaciones:
        if ( $this->support_quote_mode ) {
            // Si el cliente está en el enlace de pago de una cotización ya aprobada, SÍ se permite pagar con Mi Pago
            if ( isset( $_GET['pay_for_order'] ) || ( function_exists( 'is_checkout_pay_page' ) && is_checkout_pay_page() ) ) {
                return true;
            }

            // Si está en el checkout inicial con artículos en cotización ($0), se oculta Mi Pago para que solo envíen la cotización
            if ( function_exists( 'WC' ) && WC()->cart ) {
                foreach ( WC()->cart->get_cart() as $cart_item ) {
                    if ( ! empty( $cart_item['mi_imprenta_is_quote'] ) ) {
                        return false;
                    }
                    if ( ! empty( $cart_item['product_id'] ) ) {
                        $is_quote = get_post_meta( $cart_item['product_id'], '_mi_imprenta_quote_mode', true );
                        if ( 'yes' === $is_quote ) {
                            return false;
                        }
                    }
                }
            }
        }

        return true;
    }

    /**
     * Campos de pago en el Checkout
     */
    public function payment_fields() {
        if ( ! empty( $this->description ) ) {
            echo '<div class="mi-pago-checkout-desc" style="margin-bottom: 15px; color: #475569; font-size: 13.5px; line-height: 1.5;">' . wp_kses_post( wpautop( wptexturize( $this->description ) ) ) . '</div>';
        }

        // Mostrar datos bancarios en tarjetas organizadas
        if ( ! empty( $this->accounts ) && is_array( $this->accounts ) ) {
            ?>
            <div class="mi-pago-bank-accounts-container" style="margin-bottom: 16px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                    <strong style="font-size: 13.5px; color: #1e293b; display: flex; align-items: center; gap: 6px;">
                        <span>🏦</span> <?php esc_html_e( 'Selecciona la cuenta a la que realizaste tu pago:', 'mi-pago' ); ?>
                    </strong>
                    <span style="font-size: 11px; color: #64748b;"><?php printf( esc_html__( '%d cuentas disponibles', 'mi-pago' ), count( $this->accounts ) ); ?></span>
                </div>

                <div class="mi-pago-accounts-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px;">
                    <?php 
                    $idx = 0;
                    foreach ( $this->accounts as $acc ) : 
                        $idx++;
                        $is_first = ( 1 === $idx );
                        $acc_identifier = $acc['bank_name'] . ( ! empty( $acc['account_number'] ) ? ' (' . $acc['account_number'] . ')' : '' );
                    ?>
                        <label class="mi-pago-account-card <?php echo $is_first ? 'is-selected' : ''; ?>" style="display: block; position: relative; background: <?php echo $is_first ? '#eff6ff' : '#f8fafc'; ?>; border: 2px solid <?php echo $is_first ? '#2563eb' : '#cbd5e1'; ?>; border-radius: 8px; padding: 12px; cursor: pointer; transition: all 0.2s ease;">
                            
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <input type="radio" name="mi_pago_destination_bank" value="<?php echo esc_attr( $acc_identifier ); ?>" <?php checked( $is_first, true ); ?> style="margin: 0; width: 17px; height: 17px; cursor: pointer;">
                                    <strong style="font-size: 14px; color: #0f172a;">
                                        <?php echo esc_html( $acc['bank_name'] ); ?>
                                    </strong>
                                </div>
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <?php if ( ! empty( $acc['account_type'] ) ) : ?>
                                        <span style="background: #e0e7ff; color: #3730a3; font-size: 10.5px; font-weight: 700; padding: 2px 6px; border-radius: 4px;">
                                            <?php echo esc_html( $acc['account_type'] ); ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="selected-badge" style="<?php echo $is_first ? '' : 'display: none;'; ?> background: #2563eb; color: #ffffff; font-size: 10.5px; font-weight: 700; padding: 2px 7px; border-radius: 4px;">
                                        ✓ Elegido
                                    </span>
                                </div>
                            </div>

                            <div style="margin-bottom: 6px;">
                                <span style="display: block; font-size: 10.5px; color: #64748b; font-weight: 700; text-transform: uppercase;">Número de cuenta:</span>
                                <div style="display: flex; align-items: center; justify-content: space-between; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 4px; padding: 4px 8px; margin-top: 2px;">
                                    <code style="font-size: 12px; font-weight: 700; color: #0f172a; font-family: monospace;">
                                        <?php echo esc_html( $acc['account_number'] ); ?>
                                    </code>
                                    <button type="button" class="btn-copy-data" data-copy="<?php echo esc_attr( str_replace( array(' ', '-'), '', $acc['account_number'] ) ); ?>" style="background: #0284c7; color: #ffffff; border: none; border-radius: 3px; padding: 2px 8px; font-size: 11px; font-weight: 700; cursor: pointer;">
                                        📋 Copiar
                                    </button>
                                </div>
                            </div>

                            <div style="font-size: 12px; color: #334155; line-height: 1.5;">
                                <?php if ( ! empty( $acc['holder_name'] ) ) : ?>
                                    <div>Titular: <strong><?php echo esc_html( $acc['holder_name'] ); ?></strong></div>
                                <?php endif; ?>
                                <?php if ( ! empty( $acc['holder_id'] ) ) : ?>
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span>ID / RIF: <strong><?php echo esc_html( $acc['holder_id'] ); ?></strong></span>
                                        <button type="button" class="btn-copy-data" data-copy="<?php echo esc_attr( $acc['holder_id'] ); ?>" style="background: transparent; border: none; color: #0284c7; font-size: 11px; font-weight: 700; cursor: pointer; text-decoration: underline; padding: 0;">
                                            Copiar
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php
        }
        ?>

        <!-- Campos de Comprobante en Checkout -->
        <div class="mi-pago-checkout-fields" style="background: #ffffff; border: 1.5px solid #94a3b8; border-radius: 8px; padding: 14px; margin-top: 10px;">
            <div>
                <label style="display: block; font-size: 12.5px; font-weight: 700; color: #1e293b; margin-bottom: 6px;">
                    📎 <?php esc_html_e( 'Adjuntar Comprobante de Transferencia (JPG, PNG o PDF):', 'mi-pago' ); ?>
                    <?php if ( $this->require_receipt_checkout ) : ?>
                        <span style="color: #dc2626;">*</span>
                    <?php else : ?>
                        <span style="font-weight: 400; color: #64748b;">(<?php esc_html_e( 'Puedes adjuntarlo ahora o después de ordenar', 'mi-pago' ); ?>)</span>
                    <?php endif; ?>
                </label>
                
                <!-- Inputs ocultos para token de archivo temporal cargado vía AJAX -->
                <input type="hidden" name="mi_pago_temp_receipt" id="mi_pago_temp_receipt" value="">
                <input type="hidden" name="mi_pago_temp_receipt_name" id="mi_pago_temp_receipt_name" value="">

                <div class="mi-pago-dropzone-checkout" style="border: 2px dashed #94a3b8; border-radius: 8px; padding: 16px; text-align: center; background: #f8fafc; cursor: pointer; position: relative; transition: all 0.2s;">
                    <input type="file" name="mi_pago_receipt_file" id="mi_pago_receipt_file" accept=".jpg,.jpeg,.png,.webp,.pdf" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer;">
                    <span style="font-size: 24px; display: block; margin-bottom: 4px;">📸</span>
                    <strong id="mi-pago-file-label" style="font-size: 12.5px; color: #334155; display: block;">
                        <?php esc_html_e( 'Haz clic aquí o arrastra la foto/captura de tu comprobante', 'mi-pago' ); ?>
                    </strong>
                    <span style="font-size: 11px; color: #64748b;">JPG, PNG, WEBP o PDF hasta 15 MB</span>
                    
                    <div id="mi-pago-upload-progress" style="display: none; margin-top: 8px;"></div>

                    <div id="mi-pago-checkout-preview" style="display: none; margin-top: 10px; align-items: center; justify-content: center; gap: 8px;">
                        <img id="mi-pago-preview-img" src="" style="width: 45px; height: 45px; object-fit: cover; border-radius: 4px; border: 1px solid #cbd5e1;">
                        <span id="mi-pago-preview-name" style="font-size: 12px; font-weight: 700; color: #0f172a;"></span>
                    </div>
                </div>
            </div>
        </div>

        <script>
        jQuery(document).ready(function($) {
            $('form.checkout').attr('enctype', 'multipart/form-data');

            $(document).on('change', '#mi_pago_receipt_file', function() {
                var fileInput = this;
                if (!fileInput.files || !fileInput.files[0]) {
                    return;
                }

                var file = fileInput.files[0];
                var $label = $('#mi-pago-file-label');
                var $progress = $('#mi-pago-upload-progress');
                var $preview = $('#mi-pago-checkout-preview');

                $label.html('⏳ <strong>Subiendo comprobante al servidor...</strong>');
                $progress.show().html('<span style="color: #0284c7; font-size: 12px; font-weight: 600;">Cargando archivo, espera un momento...</span>');

                var formData = new FormData();
                formData.append('action', 'mi_pago_upload_temp_receipt');
                formData.append('nonce', (typeof miPagoData !== 'undefined' ? miPagoData.nonce : ''));
                formData.append('receipt_file', file);

                var ajaxUrl = (typeof miPagoData !== 'undefined' ? miPagoData.ajax_url : '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>');

                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        if (res.success && res.data) {
                            $('#mi_pago_temp_receipt').val(res.data.token);
                            $('#mi_pago_temp_receipt_name').val(res.data.name);

                            $label.html('✅ <strong style="color: #16a34a;">' + res.data.name + '</strong>');
                            $progress.html('<span style="color: #16a34a; font-size: 12px; font-weight: 700;">✅ ¡Comprobante listo y cargado correctamente!</span>');

                            if (res.data.is_image) {
                                $('#mi-pago-preview-img').attr('src', res.data.url).show();
                            } else {
                                $('#mi-pago-preview-img').hide();
                            }
                            $('#mi-pago-preview-name').text(res.data.name);
                            $preview.css('display', 'flex');
                        } else {
                            var errMsg = (res.data && res.data.message) ? res.data.message : 'Error al procesar el archivo.';
                            $label.text('❌ Error al subir');
                            $progress.html('<span style="color: #dc2626; font-size: 12px; font-weight: 700;">⚠️ ' + errMsg + '</span>');
                            $('#mi_pago_temp_receipt').val('');
                        }
                    },
                    error: function() {
                        $label.text('❌ Error al subir');
                        $progress.html('<span style="color: #dc2626; font-size: 12px; font-weight: 700;">⚠️ Error de conexión al subir la imagen.</span>');
                        $('#mi_pago_temp_receipt').val('');
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Valida los campos en el checkout
     */
    public function validate_fields() {
        if ( $this->require_receipt_checkout ) {
            $has_temp = ! empty( $_POST['mi_pago_temp_receipt'] );
            $has_file = ! empty( $_FILES['mi_pago_receipt_file']['name'] );
            if ( ! $has_temp && ! $has_file ) {
                wc_add_notice( __( '⚠️ Por favor adjunta la foto o captura de tu comprobante de transferencia.', 'mi-pago' ), 'error' );
                return false;
            }
        }
        return true;
    }

    /**
     * Procesa el pago y cambia el estado del pedido
     */
    public function process_payment( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return array( 'result' => 'fail' );
        }

        // Si se subió comprobante (procesado por Receipt_Handler), pasa a "comprobando-pago"
        // Si no se subió todavía, pasa a "on-hold" (en espera del comprobante)
        $has_receipt = ! empty( $_POST['mi_pago_temp_receipt'] ) || ! empty( $_FILES['mi_pago_receipt_file']['name'] );

        if ( $has_receipt ) {
            $order->update_status( 'comprobando-pago', __( 'Pedido recibido con método Mi Pago. Comprobante adjuntado por el cliente, en espera de verificación bancaria.', 'mi-pago' ) );
        } else {
            $order->update_status( 'on-hold', __( 'Pedido recibido con método Mi Pago. Esperando que el cliente realice la transferencia y adjunte su comprobante.', 'mi-pago' ) );
        }

        // Reducir stock de los productos
        wc_reduce_stock_levels( $order_id );

        // Vaciar el carrito
        WC()->cart->empty_cart();

        // Redireccionar a la página de Gracias / Pedido Recibido
        return array(
            'result'   => 'success',
            'redirect' => $this->get_return_url( $order ),
        );
    }

    /**
     * Añade las instrucciones en los correos electrónicos
     */
    public function email_instructions( $order, $sent_to_admin, $plain_text = false ) {
        if ( $sent_to_admin || 'mi_pago_transfer' !== $order->get_payment_method() ) {
            return;
        }

        if ( ! empty( $this->accounts ) && is_array( $this->accounts ) ) {
            echo '<h2>' . esc_html__( 'Cuentas para Transferencia Bancaria', 'mi-pago' ) . '</h2>';
            echo '<table style="width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 13px;" border="1" cellpadding="8">';
            echo '<tr style="background: #f8fafc;"><th>' . esc_html__( 'Banco', 'mi-pago' ) . '</th><th>' . esc_html__( 'Número de Cuenta', 'mi-pago' ) . '</th><th>' . esc_html__( 'Titular', 'mi-pago' ) . '</th><th>' . esc_html__( 'Cédula / RIF', 'mi-pago' ) . '</th><th>' . esc_html__( 'Tipo / Detalle', 'mi-pago' ) . '</th></tr>';
            foreach ( $this->accounts as $acc ) {
                echo '<tr>';
                echo '<td><strong>' . esc_html( $acc['bank_name'] ) . '</strong></td>';
                echo '<td style="font-family: monospace;">' . esc_html( $acc['account_number'] ) . '</td>';
                echo '<td>' . esc_html( $acc['holder_name'] ?? '' ) . '</td>';
                echo '<td>' . esc_html( $acc['holder_id'] ?? '' ) . '</td>';
                echo '<td>' . esc_html( $acc['account_type'] ?? '' ) . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        } elseif ( ! empty( $this->bank_details ) ) {
            echo '<h2>' . esc_html__( 'Datos para Transferencia Bancaria', 'mi-pago' ) . '</h2>';
            echo '<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; margin-bottom: 20px; font-size: 13px; white-space: pre-line;">';
            echo esc_html( $this->bank_details );
            echo '</div>';
        }

        if ( ! empty( $this->instructions ) ) {
            echo wp_kses_post( wpautop( wptexturize( $this->instructions ) ) );
        }
    }
}
