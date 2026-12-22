<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Mi_Imprenta_WooCommerce {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Permitir tipos MIME de imprenta en WordPress (AI, PSD, CDR, EPS, TIFF, etc.)
        add_filter( 'upload_mimes', array( $this, 'allow_print_mimes' ) );

        // Desactivar AJAX add to cart en plugins como Modern Cart para permitir la subida nativa y completa de archivos binarios
        add_filter( 'moderncart_disable_ajax_add_to_cart', array( $this, 'disable_ajax_add_to_cart_for_files' ) );

        // Pestaña y campos de configuración en el editor de producto de WooCommerce (Simple y Variable)
        add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_product_data_tab' ) );
        add_action( 'woocommerce_product_data_panels', array( $this, 'add_product_data_panel' ) );
        add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_meta' ) );

        // Soporte de subida de archivos (enctype multipart/form-data)
        add_action( 'woocommerce_before_add_to_cart_form', array( $this, 'ensure_form_enctype' ) );

        // Renderizar el campo de subida de archivos en productos simples y variables (sin pedir medidas al cliente)
        add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render_file_upload_field' ), 15 );

        // Validación al añadir al carrito
        add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_file_upload' ), 10, 3 );

        // Cantidad mínima de pedido por producto (ej. lapiceros, stickers)
        add_filter( 'woocommerce_quantity_input_args', array( $this, 'filter_min_quantity_args' ), 10, 2 );
        add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_min_quantity_add_to_cart' ), 15, 3 );
        add_filter( 'woocommerce_update_cart_validation', array( $this, 'validate_min_quantity_cart_update' ), 10, 4 );
        add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render_min_quantity_notice' ), 5 );

        // Procesar y guardar el archivo 100% original en el item del carrito
        add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_file_data' ), 10, 3 );

        // Mostrar datos del archivo en el carrito y finalizar compra
        add_filter( 'woocommerce_get_item_data', array( $this, 'display_cart_item_file_data' ), 10, 2 );

        // Guardar metadatos y ruta del archivo original en la orden de WooCommerce
        add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_order_line_item_file_data' ), 10, 4 );

        // Meta Box dedicada en la página del Pedido (Admin)
        add_action( 'add_meta_boxes', array( $this, 'register_order_meta_box' ) );
        add_action( 'admin_head', array( $this, 'hide_native_order_items_box' ) );

        // Mostrar botón de descarga en cada línea del pedido (Admin)
        add_action( 'woocommerce_after_order_itemmeta', array( $this, 'admin_order_item_file_display' ), 10, 3 );

        // Columna en la lista de pedidos para descarga rápida con 1 clic
        add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_order_list_column' ) );
        add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_order_list_column' ), 10, 2 );
        add_filter( 'woocommerce_shop_order_list_table_columns', array( $this, 'add_order_list_column' ) );
        add_action( 'woocommerce_shop_order_list_table_custom_column', array( $this, 'render_hpos_order_list_column' ), 10, 2 );

        // Descarga optimizada para el taller (0 MB de espacio extra al reutilizar diseños)
        add_action( 'wp_ajax_mi_imprenta_download_artwork', array( $this, 'ajax_download_artwork' ) );

        // Modo Cotización: Ocultar precios numéricos, mostrar etiquetas profesionales y procesar pedidos $0 sin tarjeta
        add_filter( 'woocommerce_is_purchasable', array( $this, 'filter_is_purchasable' ), 10, 2 );
        add_filter( 'woocommerce_product_get_price', array( $this, 'filter_product_price_for_quote' ), 10, 2 );
        add_filter( 'woocommerce_product_variation_get_price', array( $this, 'filter_product_price_for_quote' ), 10, 2 );
        add_filter( 'woocommerce_get_price_html', array( $this, 'filter_price_html' ), 10, 2 );
        add_filter( 'woocommerce_product_single_add_to_cart_text', array( $this, 'filter_add_to_cart_text' ), 10, 2 );
        add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'filter_add_to_cart_text' ), 10, 2 );
        add_filter( 'woocommerce_cart_item_price', array( $this, 'filter_cart_item_price' ), 10, 3 );
        add_filter( 'woocommerce_cart_item_subtotal', array( $this, 'filter_cart_item_subtotal' ), 10, 3 );
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'set_quote_item_price_to_zero' ), 10, 1 );
        add_filter( 'woocommerce_available_payment_gateways', array( $this, 'filter_checkout_gateways' ), 20 );
        add_filter( 'woocommerce_get_formatted_order_total', array( $this, 'filter_formatted_order_total' ), 10, 2 );
        add_action( 'woocommerce_thankyou', array( $this, 'render_quote_thankyou_banner' ), 2 );

        // Renombrar automáticamente los archivos en el servidor a "Nombre - NumeroOrden" (ej: Jose - 123456.pdf)
        add_action( 'woocommerce_checkout_order_processed', array( $this, 'rename_order_artwork_files_on_order' ), 20, 1 );
        add_action( 'woocommerce_thankyou', array( $this, 'rename_order_artwork_files_on_order' ), 5, 1 );
    }

    /**
     * Habilita extensiones profesionales de imprenta en el uploader
     */
    public function allow_print_mimes( $mimes ) {
        $mimes['ai']   = 'application/postscript';
        $mimes['eps']  = 'application/postscript';
        $mimes['psd']  = 'image/vnd.adobe.photoshop';
        $mimes['cdr']  = 'application/coreldraw';
        $mimes['tiff'] = 'image/tiff';
        $mimes['tif']  = 'image/tiff';
        $mimes['zip']  = 'application/zip';
        $mimes['rar']  = 'application/x-rar-compressed';
        $mimes['7z']   = 'application/x-7z-compressed';
        $mimes['pdf']  = 'application/pdf';
        return $mimes;
    }

    /**
     * Asegura que el formulario del producto soporte subida de archivos
     */
    public function ensure_form_enctype() {
        echo '<script>jQuery(function($){ $("form.cart").attr("enctype", "multipart/form-data"); });</script>';
    }

    /**
     * Desactiva el interceptor AJAX add to cart en plugins como Modern Cart cuando el producto
     * tiene habilitada la subida de archivos de imprenta.
     * De este modo, el navegador realiza la solicitud nativa HTTP multipart/form-data completa,
     * garantizando que el archivo binario 100% original viaje al servidor sin pérdidas.
     * Al recargar la página, Modern Cart abrirá el slide-out automáticamente.
     */
    public function disable_ajax_add_to_cart_for_files( $disable ) {
        if ( is_product() ) {
            global $post;
            if ( $post ) {
                $enabled = get_post_meta( $post->ID, '_mi_imprenta_upload_enabled', true );
                if ( 'no' !== $enabled ) {
                    return true;
                }
            }
        }
        return $disable;
    }

    /**
     * Añade pestaña "Mi Imprenta" en el editor de producto de WooCommerce
     */
    public function add_product_data_tab( $tabs ) {
        $tabs['mi_imprenta'] = array(
            'label'    => __( '🖨️ Mi Imprenta - Archivos', 'mi-imprenta' ),
            'target'   => 'mi_imprenta_product_data',
            'class'    => array( 'show_if_simple', 'show_if_variable' ),
            'priority' => 50,
        );
        return $tabs;
    }

    /**
     * Panel de configuración de calidad y subida de archivos en el producto
     */
    public function add_product_data_panel() {
        global $post;
        $post_id = $post->ID;

        $enabled        = get_post_meta( $post_id, '_mi_imprenta_upload_enabled', true );
        $required       = get_post_meta( $post_id, '_mi_imprenta_upload_required', true );
        $min_dpi        = get_post_meta( $post_id, '_mi_imprenta_min_dpi', true );
        $color_mode     = get_post_meta( $post_id, '_mi_imprenta_color_mode', true );
        $allowed_exts   = get_post_meta( $post_id, '_mi_imprenta_allowed_exts', true );
        $max_mb         = get_post_meta( $post_id, '_mi_imprenta_max_mb', true );
        $instructions   = get_post_meta( $post_id, '_mi_imprenta_instructions', true );
        $allow_notes    = get_post_meta( $post_id, '_mi_imprenta_allow_notes', true );
        $area_unit      = get_post_meta( $post_id, '_mi_imprenta_area_unit', true );
        $unit_rate      = get_post_meta( $post_id, '_mi_imprenta_unit_rate', true );
        $quote_mode     = get_post_meta( $post_id, '_mi_imprenta_quote_mode', true );
        $price_unit     = get_post_meta( $post_id, '_mi_imprenta_price_unit', true );
        $min_qty        = absint( get_post_meta( $post_id, '_mi_imprenta_min_qty', true ) );
        $quote_badge    = get_post_meta( $post_id, '_mi_imprenta_quote_badge_text', true );
        $quote_btn      = get_post_meta( $post_id, '_mi_imprenta_quote_button_text', true );

        if ( empty( $quote_badge ) ) $quote_badge = __( 'Precio a cotizar según diseño', 'mi-imprenta' );
        if ( empty( $quote_btn ) )   $quote_btn   = __( '📋 Solicitar Cotización de Imprenta', 'mi-imprenta' );
        if ( empty( $area_unit ) ) $area_unit = 'pie2';
        if ( empty( $min_dpi ) ) $min_dpi = '300';
        if ( empty( $color_mode ) ) $color_mode = 'cmyk';
        if ( empty( $allowed_exts ) ) $allowed_exts = 'pdf,ai,psd,cdr,tiff,tif,jpg,jpeg,png,zip,rar';
        if ( empty( $max_mb ) ) $max_mb = '150';
        $site_name = get_bloginfo( 'name' ) ?: 'Miweb';
        ?>
        <div id="mi_imprenta_product_data" class="panel woocommerce_options_panel hidden">
            <div class="options_group">
                <p class="form-field" style="padding: 10px 20px; background: #f0f9ff; border-left: 4px solid #0284c7; margin: 15px 0;">
                    <strong><?php printf( esc_html__( 'Flujo de Imprenta: El cliente sube su diseño original intacto y %s revisa medidas y cotiza.', 'mi-imprenta' ), esc_html( $site_name ) ); ?></strong>
                </p>

                <?php
                woocommerce_wp_checkbox( array(
                    'id'          => '_mi_imprenta_upload_enabled',
                    'label'       => __( '¿Habilitar subida de archivo?', 'mi-imprenta' ),
                    'description' => __( 'Muestra la caja para que el cliente adjunte su diseño en este producto.', 'mi-imprenta' ),
                    'desc_tip'    => true,
                    'value'       => ( 'no' === $enabled ) ? 'no' : 'yes',
                ) );

                woocommerce_wp_select( array(
                    'id'          => '_mi_imprenta_area_unit',
                    'label'       => __( 'Unidad de Cotización / Medida', 'mi-imprenta' ),
                    'description' => __( 'Selecciona si este producto se cotiza por Pie Cuadrado (pie²), Metro Cuadrado (m²) o Unidad.', 'mi-imprenta' ),
                    'desc_tip'    => true,
                    'value'       => $area_unit,
                    'options'     => array(
                        'pie2'  => __( 'Pie Cuadrado (pie² / sq ft) - Recomendado para lonas, vinilos, acrílicos', 'mi-imprenta' ),
                        'm2'    => __( 'Metro Cuadrado (m²) - Estándar métrico', 'mi-imprenta' ),
                        'pulg2' => __( 'Pulgadas Cuadradas (in²)', 'mi-imprenta' ),
                        'unit'  => __( 'Por Pieza / Unidad fija (Sin cálculo de superficie)', 'mi-imprenta' ),
                    ),
                ) );

                woocommerce_wp_text_input( array(
                    'id'          => '_mi_imprenta_unit_rate',
                    'label'       => sprintf( __( 'Tarifa Base (%s) ($)', 'mi-imprenta' ), $site_name ),
                    'placeholder' => 'Ej: 1.50 por pie² ó 15.00 por m²',
                    'description' => sprintf( __( 'Precio de referencia de %s según la unidad elegida (por pie² o por m²). Te ayudará a calcular el precio rápidamente en el pedido.', 'mi-imprenta' ), $site_name ),
                    'desc_tip'    => true,
                    'type'        => 'number',
                    'value'       => $unit_rate,
                    'custom_attributes' => array( 'step' => '0.01', 'min' => '0' ),
                ) );

                woocommerce_wp_checkbox( array(
                    'id'          => '_mi_imprenta_upload_required',
                    'label'       => __( '¿Archivo Obligatorio?', 'mi-imprenta' ),
                    'description' => __( 'Si se activa, el cliente debe subir su archivo antes de añadir al carrito.', 'mi-imprenta' ),
                    'desc_tip'    => true,
                    'value'       => $required,
                ) );

                woocommerce_wp_checkbox( array(
                    'id'          => '_mi_imprenta_allow_notes',
                    'label'       => __( '¿Permitir comentarios del cliente?', 'mi-imprenta' ),
                    'description' => __( 'Muestra un campo para que el cliente deje notas o instrucciones adicionales sobre su pedido.', 'mi-imprenta' ),
                    'desc_tip'    => true,
                    'value'       => ( 'no' === $allow_notes ) ? 'no' : 'yes',
                ) );

                woocommerce_wp_select( array(
                    'id'          => '_mi_imprenta_min_dpi',
                    'label'       => __( 'Calidad Mínima Requerida (DPI)', 'mi-imprenta' ),
                    'description' => __( 'Resolución solicitada para este producto.', 'mi-imprenta' ),
                    'desc_tip'    => true,
                    'value'       => $min_dpi,
                    'options'     => array(
                        '300'  => __( '300 DPI - Calidad Óptima (Papelería, Tarjetas, Folletos, Vinilos de detalle)', 'mi-imprenta' ),
                        '150'  => __( '150 DPI - Calidad Gran Formato (Lonas, Gigantografías, Banners)', 'mi-imprenta' ),
                        '100'  => __( '100 DPI - Cartelería a Gran Distancia', 'mi-imprenta' ),
                        'none' => __( 'Sin restricción de DPI (Acepta cualquier resolución)', 'mi-imprenta' ),
                    ),
                ) );

                woocommerce_wp_select( array(
                    'id'          => '_mi_imprenta_color_mode',
                    'label'       => __( 'Modo de Color Sugerido', 'mi-imprenta' ),
                    'description' => __( 'Espacio de color indicado para el archivo.', 'mi-imprenta' ),
                    'desc_tip'    => true,
                    'value'       => $color_mode,
                    'options'     => array(
                        'cmyk' => __( 'CMYK (Recomendado para impresión con tintas)', 'mi-imprenta' ),
                        'rgb'  => __( 'RGB (Impresión digital / plotters fotográficos)', 'mi-imprenta' ),
                        'any'  => __( 'Cualquiera (CMYK o RGB)', 'mi-imprenta' ),
                    ),
                ) );

                woocommerce_wp_text_input( array(
                    'id'          => '_mi_imprenta_allowed_exts',
                    'label'       => __( 'Formatos admitidos', 'mi-imprenta' ),
                    'description' => __( 'Formatos permitidos separados por coma.', 'mi-imprenta' ),
                    'desc_tip'    => true,
                    'value'       => $allowed_exts,
                ) );

                woocommerce_wp_text_input( array(
                    'id'          => '_mi_imprenta_max_mb',
                    'label'       => __( 'Tamaño máximo (MB)', 'mi-imprenta' ),
                    'description' => __( 'Límite de subida en Megabytes por archivo.', 'mi-imprenta' ),
                    'desc_tip'    => true,
                    'type'        => 'number',
                    'value'       => $max_mb,
                    'custom_attributes' => array( 'min' => '1', 'step' => '1' ),
                ) );

                woocommerce_wp_textarea_input( array(
                    'id'          => '_mi_imprenta_instructions',
                    'label'       => __( 'Instrucciones para el Cliente', 'mi-imprenta' ),
                    'placeholder' => __( 'Ejemplo: Envíe su diseño en tamaño real, textos en curvas y modo CMYK. Nosotros revisaremos las dimensiones exactas para cotizar.', 'mi-imprenta' ),
                    'description' => __( 'Pautas visibles para el cliente junto al cargador de archivos.', 'mi-imprenta' ),
                    'desc_tip'    => true,
                    'value'       => $instructions,
                ) );
                ?>

                <div style="border-top: 1px solid #cbd5e1; margin: 20px 0 15px;"></div>
                <p class="form-field" style="padding: 10px 20px; background: #ecfdf5; border-left: 4px solid #10b981; margin: 15px 0;">
                    <strong><?php esc_html_e( 'Modo Cotización (Sin precio inicial / Presupuesto posterior tras medir diseño):', 'mi-imprenta' ); ?></strong>
                </p>

                <?php
                woocommerce_wp_checkbox( array(
                    'id'          => '_mi_imprenta_quote_mode',
                    'label'       => __( '¿Activar Modo Cotización?', 'mi-imprenta' ),
                    'description' => sprintf( __( 'Oculta el precio numérico y permite pedir presupuesto sin cobrar de inmediato en el checkout. El precio se define en %s tras medir el diseño.', 'mi-imprenta' ), $site_name ),
                    'desc_tip'    => true,
                    'value'       => $quote_mode,
                ) );

                woocommerce_wp_text_input( array(
                    'id'          => '_mi_imprenta_price_unit',
                    'label'       => __( 'Unidad después del precio', 'mi-imprenta' ),
                    'placeholder' => __( 'Ej: la yarda, el pie², el pliego, la unidad', 'mi-imprenta' ),
                    'description' => __( 'Se muestra justo después del precio (ej: RD$350 / la yarda) para que el cliente sepa que la tarifa es por unidad de medida y no por el diseño completo.', 'mi-imprenta' ),
                    'desc_tip'    => true,
                    'value'       => $price_unit,
                ) );

                woocommerce_wp_text_input( array(
                    'id'                => '_mi_imprenta_min_qty',
                    'label'             => __( 'Cantidad mínima de pedido', 'mi-imprenta' ),
                    'type'              => 'number',
                    'custom_attributes' => array( 'min' => '1', 'step' => '1' ),
                    'placeholder'       => '1',
                    'description'       => __( 'Cantidad mínima obligatoria para poder pedir este producto (ej. 25, 50 o 100 para lapiceros).', 'mi-imprenta' ),
                    'desc_tip'          => true,
                    'value'             => $min_qty > 1 ? $min_qty : '',
                ) );

                woocommerce_wp_text_input( array(
                    'id'          => '_mi_imprenta_quote_badge_text',
                    'label'       => __( 'Etiqueta en lugar del precio', 'mi-imprenta' ),
                    'placeholder' => __( 'Precio a cotizar según diseño', 'mi-imprenta' ),
                    'description' => __( 'Texto mostrado en catálogo y ficha de producto.', 'mi-imprenta' ),
                    'desc_tip'    => true,
                    'value'       => $quote_badge,
                ) );

                woocommerce_wp_text_input( array(
                    'id'          => '_mi_imprenta_quote_button_text',
                    'label'       => __( 'Texto del Botón de Acción', 'mi-imprenta' ),
                    'placeholder' => __( '📋 Solicitar Cotización de Imprenta', 'mi-imprenta' ),
                    'description' => __( 'Texto que sustituye a "Añadir al carrito".', 'mi-imprenta' ),
                    'desc_tip'    => true,
                    'value'       => $quote_btn,
                ) );
                ?>
            </div>
        </div>
        <?php
    }

    /**
     * Guarda la configuración del producto
     */
    public function save_product_meta( $post_id ) {
        $enabled = isset( $_POST['_mi_imprenta_upload_enabled'] ) ? 'yes' : 'no';
        update_post_meta( $post_id, '_mi_imprenta_upload_enabled', $enabled );

        $required = isset( $_POST['_mi_imprenta_upload_required'] ) ? 'yes' : 'no';
        update_post_meta( $post_id, '_mi_imprenta_upload_required', $required );

        $allow_notes = isset( $_POST['_mi_imprenta_allow_notes'] ) ? 'yes' : 'no';
        update_post_meta( $post_id, '_mi_imprenta_allow_notes', $allow_notes );

        $quote_mode = isset( $_POST['_mi_imprenta_quote_mode'] ) ? 'yes' : 'no';
        update_post_meta( $post_id, '_mi_imprenta_quote_mode', $quote_mode );

        if ( isset( $_POST['_mi_imprenta_price_unit'] ) ) {
            update_post_meta( $post_id, '_mi_imprenta_price_unit', sanitize_text_field( wp_unslash( $_POST['_mi_imprenta_price_unit'] ) ) );
        }

        if ( isset( $_POST['_mi_imprenta_min_qty'] ) ) {
            $min_qty = absint( $_POST['_mi_imprenta_min_qty'] );
            update_post_meta( $post_id, '_mi_imprenta_min_qty', $min_qty > 1 ? $min_qty : '' );
        }

        if ( isset( $_POST['_mi_imprenta_quote_badge_text'] ) ) {
            update_post_meta( $post_id, '_mi_imprenta_quote_badge_text', sanitize_text_field( $_POST['_mi_imprenta_quote_badge_text'] ) );
        }

        if ( isset( $_POST['_mi_imprenta_quote_button_text'] ) ) {
            update_post_meta( $post_id, '_mi_imprenta_quote_button_text', sanitize_text_field( $_POST['_mi_imprenta_quote_button_text'] ) );
        }

        if ( isset( $_POST['_mi_imprenta_area_unit'] ) ) {
            update_post_meta( $post_id, '_mi_imprenta_area_unit', sanitize_text_field( $_POST['_mi_imprenta_area_unit'] ) );
        }

        if ( isset( $_POST['_mi_imprenta_unit_rate'] ) ) {
            update_post_meta( $post_id, '_mi_imprenta_unit_rate', sanitize_text_field( $_POST['_mi_imprenta_unit_rate'] ) );
        }

        if ( isset( $_POST['_mi_imprenta_min_dpi'] ) ) {
            update_post_meta( $post_id, '_mi_imprenta_min_dpi', sanitize_text_field( $_POST['_mi_imprenta_min_dpi'] ) );
        }

        if ( isset( $_POST['_mi_imprenta_color_mode'] ) ) {
            update_post_meta( $post_id, '_mi_imprenta_color_mode', sanitize_text_field( $_POST['_mi_imprenta_color_mode'] ) );
        }

        if ( isset( $_POST['_mi_imprenta_allowed_exts'] ) ) {
            update_post_meta( $post_id, '_mi_imprenta_allowed_exts', sanitize_text_field( $_POST['_mi_imprenta_allowed_exts'] ) );
        }

        if ( isset( $_POST['_mi_imprenta_max_mb'] ) ) {
            update_post_meta( $post_id, '_mi_imprenta_max_mb', absint( $_POST['_mi_imprenta_max_mb'] ) );
        }

        if ( isset( $_POST['_mi_imprenta_instructions'] ) ) {
            update_post_meta( $post_id, '_mi_imprenta_instructions', sanitize_textarea_field( $_POST['_mi_imprenta_instructions'] ) );
        }
    }

    /**
     * Muestra la caja de subida de archivo para productos simples y variables (sin pedir medidas al cliente)
     */
    public function render_file_upload_field() {
        global $product;
        if ( ! $product ) return;

        $post_id = $product->get_id();
        $enabled = get_post_meta( $post_id, '_mi_imprenta_upload_enabled', true );

        $preselected_design_id = ! empty( $_GET['use_saved_design'] ) ? absint( $_GET['use_saved_design'] ) : 0;

        // Habilitado por defecto en productos de imprenta salvo que se desactive expresamente
        if ( 'no' === $enabled && ! $preselected_design_id ) return;

        $required     = get_post_meta( $post_id, '_mi_imprenta_upload_required', true );
        $min_dpi      = get_post_meta( $post_id, '_mi_imprenta_min_dpi', true );
        $color_mode   = get_post_meta( $post_id, '_mi_imprenta_color_mode', true );
        $allowed_exts = get_post_meta( $post_id, '_mi_imprenta_allowed_exts', true );
        $max_mb       = get_post_meta( $post_id, '_mi_imprenta_max_mb', true );
        $instructions = get_post_meta( $post_id, '_mi_imprenta_instructions', true );
        $allow_notes  = get_post_meta( $post_id, '_mi_imprenta_allow_notes', true );

        if ( empty( $min_dpi ) ) $min_dpi = '300';
        if ( empty( $color_mode ) ) $color_mode = 'cmyk';
        if ( empty( $allowed_exts ) ) $allowed_exts = 'pdf,ai,psd,cdr,tiff,tif,jpg,jpeg,png,zip,rar';
        if ( empty( $max_mb ) ) $max_mb = '150';

        $ext_array = array_map( 'trim', explode( ',', $allowed_exts ) );
        $accept_attr = '.' . implode( ',.', $ext_array );
        $is_required = ( 'yes' === $required );

        // Diseños guardados del cliente
        $saved_designs = array();
        $active_design = null;
        if ( is_user_logged_in() && class_exists( 'Mi_Imprenta_Customer_Designs' ) ) {
            $saved_designs = Mi_Imprenta_Customer_Designs::get_customer_saved_designs();
            if ( $preselected_design_id ) {
                $active_design = Mi_Imprenta_Customer_Designs::get_design_by_item_id( $preselected_design_id );
            }
        }
        ?>
        <div class="mi-imprenta-uploader-wrapper" data-min-dpi="<?php echo esc_attr( $min_dpi ); ?>" data-max-mb="<?php echo esc_attr( $max_mb ); ?>">
            <div class="uploader-header">
                <span class="uploader-icon">🖨️</span>
                <div class="uploader-title-box">
                    <strong><?php esc_html_e( 'Adjunta tu Archivo de Diseño Original', 'mi-imprenta' ); ?></strong>
                    <span class="uploader-subtitle"><?php printf( esc_html__( 'Nosotros verificamos las dimensiones y resolución exacta en %s.', 'mi-imprenta' ), esc_html( get_bloginfo( 'name' ) ?: 'Miweb' ) ); ?></span>
                    <?php if ( $is_required ) : ?>
                        <span class="badge-required">* <?php esc_html_e( 'Archivo Requerido', 'mi-imprenta' ); ?></span>
                    <?php else : ?>
                        <span class="badge-optional"><?php esc_html_e( 'Opcional', 'mi-imprenta' ); ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Especificaciones de Calidad del Archivo -->
            <div class="uploader-specs-pills">
                <?php if ( 'none' !== $min_dpi ) : ?>
                    <span class="spec-pill spec-dpi" title="Resolución recomendada para impresión nítida">
                        🎯 Calidad: <strong><?php echo esc_html( $min_dpi ); ?> DPI</strong>
                    </span>
                <?php endif; ?>

                <?php if ( 'any' !== $color_mode ) : ?>
                    <span class="spec-pill spec-color" title="Modo de color">
                        🎨 Color: <strong><?php echo strtoupper( esc_html( $color_mode ) ); ?></strong>
                    </span>
                <?php endif; ?>

                <span class="spec-pill spec-size" title="Límite por archivo">
                    📦 Hasta <strong><?php echo esc_html( $max_mb ); ?> MB</strong>
                </span>

                <span class="spec-pill spec-formats" title="Formatos aceptados">
                    📄 <strong>PDF, AI, PSD, CDR, TIFF, JPG, PNG, ZIP</strong>
                </span>
            </div>

            <?php if ( ! empty( $instructions ) ) : ?>
                <div class="uploader-instructions">
                    💡 <?php echo esc_html( $instructions ); ?>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $saved_designs ) ) : ?>
                <!-- Botón / Barra para elegir un diseño anterior -->
                <div class="mi-saved-designs-toggle-bar" style="margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between; background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px; padding: 10px 14px; flex-wrap: wrap; gap: 8px;">
                    <span style="font-size: 13px; font-weight: 600; color: #166534;">
                        ✨ ¿Deseas usar un logo o diseño anterior de tu cuenta?
                    </span>
                    <button type="button" id="btn-toggle-saved-library" onclick="miImprentaToggleSavedDrawer(event)" style="background: #16a34a; color: #fff; border: none; border-radius: 6px; padding: 6px 14px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 4px rgba(22,163,74,0.25);">
                        📂 Ver Mis Diseños Guardados (<?php echo count( $saved_designs ); ?>)
                    </button>
                </div>

                <!-- Selector desplegable de diseños del cliente -->
                <div id="mi-saved-designs-drawer" style="display: none; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 14px; margin-bottom: 14px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                        <span style="font-size: 13px; font-weight: 700; color: #1e293b;">Tus archivos de pedidos anteriores:</span>
                        <span style="font-size: 12px; color: #64748b;">Haz clic en uno para aplicarlo a este producto</span>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px; max-height: 250px; overflow-y: auto; padding-right: 4px;">
                        <?php foreach ( $saved_designs as $sd ) : ?>
                            <div class="mi-saved-chip" onclick="miImprentaSelectSavedDesign(this, event)" data-item-id="<?php echo esc_attr( $sd['item_id'] ); ?>" data-name="<?php echo esc_attr( $sd['file_name'] ); ?>" data-format="<?php echo esc_attr( $sd['format'] ); ?>" data-size="<?php echo esc_attr( $sd['file_size'] ); ?>" data-order="<?php echo esc_attr( $sd['order_number'] ); ?>" style="border: 1.5px solid #e2e8f0; border-radius: 6px; padding: 8px 10px; background: #f8fafc; cursor: pointer; transition: all 0.2s;">
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                    <span style="background: #e0e7ff; color: #3730a3; font-weight: 700; font-size: 11px; padding: 2px 5px; border-radius: 4px;"><?php echo esc_html( $sd['format'] ); ?></span>
                                    <strong style="font-size: 12px; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 130px;" title="<?php echo esc_attr( $sd['file_name'] ); ?>"><?php echo esc_html( $sd['file_name'] ); ?></strong>
                                </div>
                                <div style="font-size: 11px; color: #64748b; display: flex; justify-content: space-between;">
                                    <span>Pedido #<?php echo esc_html( $sd['order_number'] ); ?></span>
                                    <span><?php echo esc_html( $sd['file_size'] ); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Alerta cuando hay un diseño guardado preseleccionado o activo -->
            <div id="mi-imprenta-active-saved-banner" style="<?php echo $active_design ? 'display: flex;' : 'display: none;'; ?> align-items: center; justify-content: space-between; background: #eff6ff; border: 2px solid #3b82f6; border-radius: 8px; padding: 12px 16px; margin-bottom: 12px; flex-wrap: wrap; gap: 10px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 26px;">🎨</span>
                    <div>
                        <span style="display: block; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #2563eb; font-weight: 800;">Diseño guardado seleccionado:</span>
                        <strong id="active-saved-name" style="font-size: 14px; color: #1e293b;"><?php echo $active_design ? esc_html( $active_design['file_name'] ) : ''; ?></strong>
                        <div id="active-saved-details" style="font-size: 12px; color: #64748b; margin-top: 2px;">
                            <?php if ( $active_design ) : ?>
                                Formato: <strong><?php echo esc_html( $active_design['format'] ); ?></strong> · Peso: <?php echo esc_html( $active_design['file_size'] ); ?> · Pedido anterior: #<?php echo esc_html( $active_design['order_number'] ); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                    <button type="button" id="btn-change-to-another" onclick="miImprentaOpenDrawer(event)" style="background: #ffffff; border: 1.5px solid #3b82f6; color: #2563eb; border-radius: 6px; padding: 6px 12px; font-size: 12px; font-weight: 700; cursor: pointer; transition: all 0.2s;" title="Elegir otro de tus diseños guardados">
                        🔄 Cambiar diseño
                    </button>
                    <button type="button" id="btn-cancel-saved-design" onclick="miImprentaCancelSavedDesign(event)" style="background: #ffffff; border: 1.5px solid #f87171; color: #dc2626; border-radius: 6px; padding: 6px 12px; font-size: 12px; font-weight: 700; cursor: pointer; transition: all 0.2s;" title="Quitar este diseño y subir un archivo nuevo desde tu computadora">
                        ✕ Subir archivo nuevo
                    </button>
                </div>
            </div>

            <script>
            window.miImprentaToggleSavedDrawer = function(e) {
                if (e) { e.preventDefault(); e.stopPropagation(); }
                var d = document.getElementById('mi-saved-designs-drawer');
                if (!d) return;
                d.style.display = (d.style.display === 'none' || d.style.display === '') ? 'block' : 'none';
            };

            window.miImprentaOpenDrawer = function(e) {
                if (e) { e.preventDefault(); e.stopPropagation(); }
                var d = document.getElementById('mi-saved-designs-drawer');
                if (!d) return;
                d.style.display = 'block';
                if (d.scrollIntoView) {
                    d.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            };

            window.miImprentaSelectSavedDesign = function(el, e) {
                if (e) { e.preventDefault(); e.stopPropagation(); }
                var id     = el.getAttribute('data-item-id') || '';
                var name   = el.getAttribute('data-name') || '';
                var format = el.getAttribute('data-format') || '';
                var size   = el.getAttribute('data-size') || '';
                var order  = el.getAttribute('data-order') || '';

                var hidden = document.getElementById('mi_imprenta_saved_design_id');
                if (hidden) hidden.value = id;

                var nameSpan = document.getElementById('active-saved-name');
                if (nameSpan) nameSpan.textContent = name;

                var det = document.getElementById('active-saved-details');
                if (det) det.innerHTML = 'Formato: <strong>' + format + '</strong> · Peso: ' + size + ' · Pedido anterior: #' + order;

                var banner = document.getElementById('mi-imprenta-active-saved-banner');
                if (banner) banner.style.display = 'flex';

                var dropzone = document.getElementById('mi-imprenta-dropzone');
                if (dropzone) dropzone.style.display = 'none';

                var drawer = document.getElementById('mi-saved-designs-drawer');
                if (drawer) drawer.style.display = 'none';

                var fileInput = document.getElementById('mi_imprenta_artwork_file');
                if (fileInput) fileInput.value = '';

                var errMsg = document.getElementById('dropzone-error-msg');
                if (errMsg && errMsg.parentNode) errMsg.parentNode.removeChild(errMsg);
            };

            window.miImprentaCancelSavedDesign = function(e) {
                if (e) { e.preventDefault(); e.stopPropagation(); }
                var hidden = document.getElementById('mi_imprenta_saved_design_id');
                if (hidden) hidden.value = '';

                var banner = document.getElementById('mi-imprenta-active-saved-banner');
                if (banner) banner.style.display = 'none';

                var dropzone = document.getElementById('mi-imprenta-dropzone');
                if (dropzone) dropzone.style.display = 'block';

                if (window.history && window.history.replaceState) {
                    var cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
                    window.history.replaceState({ path: cleanUrl }, '', cleanUrl);
                }
            };
            </script>

            <input type="hidden" name="mi_imprenta_saved_design_id" id="mi_imprenta_saved_design_id" value="<?php echo $active_design ? esc_attr( $active_design['item_id'] ) : ''; ?>">

            <!-- Área de carga Drag & Drop -->
            <div class="uploader-dropzone" id="mi-imprenta-dropzone" style="<?php echo $active_design ? 'display: none;' : ''; ?>">
                <input type="file" 
                       name="mi_imprenta_artwork_file" 
                       id="mi_imprenta_artwork_file" 
                       class="uploader-input-file" 
                       accept="<?php echo esc_attr( $accept_attr ); ?>" 
                       <?php echo $is_required ? 'data-required="1"' : ''; ?> />
                
                <div class="dropzone-prompt">
                    <span class="dropzone-cloud-icon">📁</span>
                    <p class="dropzone-text">
                        <strong>Haz clic para elegir tu archivo</strong> o arrástralo aquí
                    </p>
                    <p class="dropzone-subtext">Se mantendrá 100% original en su formato nativo sin compresión.</p>
                </div>

                <!-- Vista previa y análisis de calidad del archivo -->
                <div class="dropzone-file-info" style="display:none;">
                    <div class="file-info-header">
                        <span class="file-ext-badge" id="dropzone-ext-badge">PDF</span>
                        <div class="file-name-size">
                            <span class="file-name" id="dropzone-filename">archivo.pdf</span>
                            <span class="file-size" id="dropzone-filesize">0 MB</span>
                        </div>
                        <button type="button" class="btn-remove-file" id="btn-remove-artwork" title="Eliminar archivo">✕</button>
                    </div>

                    <!-- Semáforo de Calidad en tiempo real -->
                    <div class="quality-assessment" id="quality-assessment-box" style="display:none;">
                        <div class="quality-status" id="quality-status-badge">🟢 Excelente Calidad</div>
                        <div class="quality-details" id="quality-details-text">Listo para producción profesional</div>
                    </div>
                </div>
            </div>

            <?php if ( 'no' !== $allow_notes ) : ?>
                <div class="client-size-note-box" style="margin-top: 14px;">
                    <label for="mi_imprenta_client_notes" style="font-size: 13px; font-weight: 600; color: #334155; display: block; margin-bottom: 5px;">
                        📝 Comentarios o notas para el pedido (opcional):
                    </label>
                    <textarea name="mi_imprenta_client_notes" 
                              id="mi_imprenta_client_notes" 
                              class="form-control" 
                              rows="2" 
                              placeholder="<?php echo esc_attr( sprintf( __( 'Indicaciones especiales, instrucciones para %s, detalles del trabajo...', 'mi-imprenta' ), get_bloginfo( 'name' ) ?: 'Miweb' ) ); ?>" 
                              style="width: 100%; padding: 8px 12px; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 13px; box-sizing: border-box; resize: vertical;"></textarea>
                </div>
            <?php endif; ?>

            <?php if ( $product && $product->is_type( 'simple' ) ) : ?>
                <input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $post_id ); ?>" />
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Valida que el archivo cumpla con los requisitos antes de añadir al carrito
     */
    public function validate_file_upload( $passed, $product_id, $quantity ) {
        // Si viene de un re-order desde Mis Diseños, el archivo ya existe y es válido
        if ( isset( $_GET['mi_reorder_design'] ) ) {
            return $passed;
        }

        // Si se diseñó directamente con Mi Vector en la página del producto
        if ( ! empty( $_POST['mi_vector_design_token'] ) && class_exists( 'Mi_Vector_API' ) ) {
            $mv_token = sanitize_text_field( wp_unslash( $_POST['mi_vector_design_token'] ) );
            if ( Mi_Vector_API::resolve_design_by_token( $mv_token ) ) {
                return $passed;
            }
        }

        // Si se seleccionó un diseño guardado de la cuenta del cliente
        if ( ! empty( $_POST['mi_imprenta_saved_design_id'] ) ) {
            $saved_id = absint( $_POST['mi_imprenta_saved_design_id'] );
            if ( class_exists( 'Mi_Imprenta_Customer_Designs' ) ) {
                $design = Mi_Imprenta_Customer_Designs::get_design_by_item_id( $saved_id );
                if ( $design ) {
                    return $passed; // Archivo original guardado verificado en el sistema
                }
            }
        }

        $enabled  = get_post_meta( $product_id, '_mi_imprenta_upload_enabled', true );
        if ( 'no' === $enabled ) return $passed;

        $required = get_post_meta( $product_id, '_mi_imprenta_upload_required', true );
        $max_mb   = get_post_meta( $product_id, '_mi_imprenta_max_mb', true );
        $allowed  = get_post_meta( $product_id, '_mi_imprenta_allowed_exts', true );

        if ( empty( $max_mb ) ) $max_mb = 150;
        if ( empty( $allowed ) ) $allowed = 'pdf,ai,psd,cdr,tiff,tif,jpg,jpeg,png,zip,rar';

        $has_file = ! empty( $_FILES['mi_imprenta_artwork_file']['name'] );

        // Si es obligatorio y no se subió archivo ni se eligió diseño guardado
        if ( 'yes' === $required && ! $has_file ) {
            wc_add_notice( __( '⚠️ Por favor adjunta tu archivo de diseño o elige uno de tus diseños guardados para procesar tu pedido.', 'mi-imprenta' ), 'error' );
            return false;
        }

        // Si se subió archivo, validar tamaño y extensión
        if ( $has_file ) {
            $file = $_FILES['mi_imprenta_artwork_file'];

            // Comprobar error de subida de PHP
            if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== $file['error'] ) {
                if ( UPLOAD_ERR_INI_SIZE === $file['error'] || UPLOAD_ERR_FORM_SIZE === $file['error'] ) {
                    wc_add_notice( sprintf( __( '⚠️ El archivo supera el tamaño máximo permitido por el servidor (%d MB).', 'mi-imprenta' ), $max_mb ), 'error' );
                } else {
                    wc_add_notice( __( '⚠️ Ocurrió un error al subir el archivo. Inténtalo nuevamente.', 'mi-imprenta' ), 'error' );
                }
                return false;
            }

            $file_size_mb = $file['size'] / ( 1024 * 1024 );

            if ( $file_size_mb > floatval( $max_mb ) ) {
                wc_add_notice( sprintf( __( '⚠️ El archivo supera el tamaño máximo permitido de %d MB.', 'mi-imprenta' ), $max_mb ), 'error' );
                return false;
            }

            $allowed_array = array_map( function( $e ) {
                return ltrim( trim( strtolower( $e ) ), '.' );
            }, explode( ',', $allowed ) );

            $path_info = pathinfo( $file['name'] );
            $ext = strtolower( isset( $path_info['extension'] ) ? $path_info['extension'] : '' );

            if ( ! in_array( $ext, $allowed_array, true ) ) {
                wc_add_notice( sprintf( __( '⚠️ El formato ".%s" no está admitido. Formatos válidos: %s', 'mi-imprenta' ), $ext, strtoupper( $allowed ) ), 'error' );
                return false;
            }
        }

        return $passed;
    }

    /**
     * Guarda el archivo 100% original en /wp-content/uploads/mi-imprenta-archivos/ sin tocar ni comprimir
     */
    public function add_cart_item_file_data( $cart_item_data, $product_id, $variation_id ) {
        // Caso 1: Se seleccionó un diseño guardado de la cuenta del cliente
        if ( empty( $_FILES['mi_imprenta_artwork_file']['name'] ) && ! empty( $_POST['mi_imprenta_saved_design_id'] ) ) {
            $saved_id = absint( $_POST['mi_imprenta_saved_design_id'] );
            if ( class_exists( 'Mi_Imprenta_Customer_Designs' ) ) {
                $design = Mi_Imprenta_Customer_Designs::get_design_by_item_id( $saved_id );
                if ( $design ) {
                    $cart_item_data['mi_imprenta_file'] = array(
                        'original_name'    => $design['file_name'],
                        'saved_filename'   => basename( $design['file_url'] ),
                        'file_path'        => ! empty( $design['file_path'] ) ? $design['file_path'] : '',
                        'file_url'         => esc_url_raw( $design['file_url'] ),
                        'file_ext'         => strtoupper( $design['format'] ),
                        'file_size'        => $design['file_size'],
                        'quality_note'     => ! empty( $design['dimensions'] ) ? $design['dimensions'] : 'Archivo nativo guardado del cliente',
                        'dimensions_info'  => ! empty( $design['dimensions'] ) ? $design['dimensions'] : 'Archivo nativo original',
                        'is_reused_design' => true,
                        'source_order'     => $design['order_number'],
                    );
                }
            }

            if ( ! empty( $_POST['mi_imprenta_client_notes'] ) ) {
                $cart_item_data['mi_imprenta_notes'] = sanitize_textarea_field( wp_unslash( $_POST['mi_imprenta_client_notes'] ) );
            }
            $quote_mode = get_post_meta( $product_id, '_mi_imprenta_quote_mode', true );
            if ( 'yes' === $quote_mode ) {
                $cart_item_data['mi_imprenta_is_quote'] = true;
            }
            return $cart_item_data;
        }

        if ( empty( $_FILES['mi_imprenta_artwork_file']['name'] ) ) {
            // Guardar notas del cliente si no subió archivo
            if ( ! empty( $_POST['mi_imprenta_client_notes'] ) ) {
                $cart_item_data['mi_imprenta_notes'] = sanitize_textarea_field( wp_unslash( $_POST['mi_imprenta_client_notes'] ) );
            }
            $quote_mode = get_post_meta( $product_id, '_mi_imprenta_quote_mode', true );
            if ( 'yes' === $quote_mode ) {
                $cart_item_data['mi_imprenta_is_quote'] = true;
            }
            return $cart_item_data;
        }

        $upload_dir = wp_upload_dir();
        $target_dir = $upload_dir['basedir'] . '/mi-imprenta-archivos';
        $target_url = $upload_dir['baseurl'] . '/mi-imprenta-archivos';

        if ( ! file_exists( $target_dir ) ) {
            wp_mkdir_p( $target_dir );
            // Proteger índice de directorio
            file_put_contents( $target_dir . '/index.php', '<?php // Silence is golden' );
        }

        $original_name = sanitize_file_name( $_FILES['mi_imprenta_artwork_file']['name'] );
        $path_info     = pathinfo( $_FILES['mi_imprenta_artwork_file']['name'] );
        $ext           = strtolower( isset( $path_info['extension'] ) ? $path_info['extension'] : '' );
        
        // Generar nombre único pero conservando exactamente el nombre y la extensión original
        $unique_prefix = date( 'Ymd_His' ) . '_' . substr( md5( uniqid() ), 0, 6 );
        $clean_base    = sanitize_title( isset( $path_info['filename'] ) ? $path_info['filename'] : 'archivo' );
        $saved_filename = "{$unique_prefix}_{$clean_base}.{$ext}";
        $target_file   = $target_dir . '/' . $saved_filename;

        // Mover el archivo binario DIRECTAMENTE sin que WordPress lo comprima ni altere
        if ( move_uploaded_file( $_FILES['mi_imprenta_artwork_file']['tmp_name'], $target_file ) || @copy( $_FILES['mi_imprenta_artwork_file']['tmp_name'], $target_file ) ) {
            $file_url = $target_url . '/' . $saved_filename;
            $size_mb  = round( filesize( $target_file ) / ( 1024 * 1024 ), 2 );

            // Análisis de resolución y medidas nativas si es imagen
            $quality_note = 'Archivo nativo para imprenta';
            $dimensions_info = 'Formato vectorial / Documento';
            $image_size = @getimagesize( $target_file );
            if ( $image_size ) {
                $w_px = $image_size[0];
                $h_px = $image_size[1];
                $quality_note = "{$w_px} x {$h_px} px";
                $ratio = round( $w_px / max( 1, $h_px ), 2 );
                $dimensions_info = "{$w_px} x {$h_px} píxeles (Proporción: {$ratio}:1)";
            }

            $cart_item_data['mi_imprenta_file'] = array(
                'original_name'    => sanitize_text_field( $_FILES['mi_imprenta_artwork_file']['name'] ),
                'saved_filename'   => $saved_filename,
                'file_path'        => $target_file,
                'file_url'         => esc_url_raw( $file_url ),
                'file_ext'         => strtoupper( $ext ),
                'file_size'        => "{$size_mb} MB",
                'quality_note'     => $quality_note,
                'dimensions_info'  => $dimensions_info,
            );
        }

        if ( ! empty( $_POST['mi_imprenta_client_notes'] ) ) {
            $cart_item_data['mi_imprenta_notes'] = sanitize_textarea_field( wp_unslash( $_POST['mi_imprenta_client_notes'] ) );
        }

        $quote_mode = get_post_meta( $product_id, '_mi_imprenta_quote_mode', true );
        if ( 'yes' === $quote_mode ) {
            $cart_item_data['mi_imprenta_is_quote'] = true;
        }

        return $cart_item_data;
    }

    /**
     * Muestra la información del archivo en el carrito y en finalizar compra
     */
    public function display_cart_item_file_data( $item_data, $cart_item ) {
        if ( ! empty( $cart_item['mi_imprenta_file'] ) ) {
            $f = $cart_item['mi_imprenta_file'];
            $reused_badge = ! empty( $f['is_reused_design'] ) && ! empty( $f['source_order'] )
                ? '<div style="margin-top: 4px; font-size: 11px; color: #0284c7; font-weight: 600;">✨ Aplicado desde Mi Nube de Diseños (Pedido anterior #' . esc_html( $f['source_order'] ) . ')</div>'
                : '';

            $item_data[] = array(
                'name'  => __( '🖨️ Archivo de Diseño', 'mi-imprenta' ),
                'value' => '<div class="cart-file-badge">' .
                           '<strong>' . esc_html( $f['original_name'] ) . '</strong> ' .
                           '<span style="background: #0284c7; color: #fff; padding: 2px 6px; border-radius: 4px; font-size: 11px;">' . esc_html( $f['file_ext'] ) . '</span> ' .
                           '(' . esc_html( $f['file_size'] ) . ')<br>' .
                           '<a href="' . esc_url( $f['file_url'] ) . '" target="_blank" download class="download-link">📥 Comprobar archivo</a>' .
                           $reused_badge .
                           '</div>',
            );
        }

        if ( ! empty( $cart_item['mi_imprenta_notes'] ) ) {
            $item_data[] = array(
                'name'  => __( '📝 Comentarios', 'mi-imprenta' ),
                'value' => esc_html( $cart_item['mi_imprenta_notes'] ),
            );
        }

        return $item_data;
    }

    /**
     * Guarda la información y el enlace de descarga en la orden de WooCommerce
     */
    public function save_order_line_item_file_data( $item, $cart_item_key, $values, $order ) {
        $product_id = $item->get_product_id();
        $area_unit  = get_post_meta( $product_id, '_mi_imprenta_area_unit', true );
        $unit_rate  = get_post_meta( $product_id, '_mi_imprenta_unit_rate', true );

        if ( empty( $area_unit ) ) $area_unit = 'pie2';
        $item->add_meta_data( '_mi_imprenta_area_unit', $area_unit );
        if ( ! empty( $unit_rate ) ) {
            $item->add_meta_data( '_mi_imprenta_unit_rate', $unit_rate );
        }

        if ( ! empty( $values['mi_imprenta_file'] ) ) {
            $f = $values['mi_imprenta_file'];
            $item->add_meta_data( __( 'Archivo de Diseño', 'mi-imprenta' ), $f['file_url'] );
            $item->add_meta_data( __( 'Nombre Original', 'mi-imprenta' ), $f['original_name'] );
            $item->add_meta_data( __( 'Formato Nativo', 'mi-imprenta' ), $f['file_ext'] );
            $item->add_meta_data( __( 'Peso', 'mi-imprenta' ), $f['file_size'] );
            $item->add_meta_data( __( 'Dimensiones Detectadas', 'mi-imprenta' ), $f['dimensions_info'] );
            $item->add_meta_data( '_mi_imprenta_file_path', $f['file_path'] );
            if ( ! empty( $f['is_reused_design'] ) && ! empty( $f['source_order'] ) ) {
                $item->add_meta_data( __( 'Origen del Archivo', 'mi-imprenta' ), sprintf( __( 'Reutilizado del Pedido #%s', 'mi-imprenta' ), $f['source_order'] ) );
                $item->add_meta_data( '_mi_imprenta_is_reused', 'yes' );
            }
        }

        if ( ! empty( $values['mi_imprenta_notes'] ) ) {
            $item->add_meta_data( __( 'Comentarios del Cliente', 'mi-imprenta' ), $values['mi_imprenta_notes'] );
        }

        if ( ! empty( $values['mi_imprenta_is_quote'] ) ) {
            $item->add_meta_data( '_mi_imprenta_is_quote_item', 'yes' );
            $order->update_meta_data( '_mi_imprenta_is_quote_order', 'yes' );
        }
    }

    /**
     * Registra una Meta Box destacada en la pantalla de edición del Pedido (Admin)
     */
    public function register_order_meta_box() {
        $screens = array( 'shop_order', 'woocommerce_page_wc-orders' );
        foreach ( $screens as $screen ) {
            add_meta_box(
                'mi_imprenta_order_artwork_box',
                __( '🖨️ Archivos de Diseño Originales y Cotización (Mi Imprenta)', 'mi-imprenta' ),
                array( $this, 'render_order_meta_box_content' ),
                $screen,
                'normal',
                'high'
            );
        }
    }

    /**
     * Oculta la sección nativa "Artículos" a petición del usuario
     */
    public function hide_native_order_items_box() {
        $screen = get_current_screen();
        if ( $screen && in_array( $screen->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true ) ) {
            echo '<style>
                #woocommerce-order-items {
                    display: none !important;
                }
            </style>';
        }
    }

    /**
     * Genera el nombre automático para el archivo: "Nombre - NumeroOrden.ext" (ej: Jose - 123456.pdf)
     */
    public function get_custom_artwork_filename( $order, $item, $index = 1, $total = 1 ) {
        // Garantizar que $order sea una instancia de WC_Order
        if ( ! ( $order instanceof WC_Order ) ) {
            if ( $item instanceof WC_Order_Item && method_exists( $item, 'get_order' ) ) {
                $order = $item->get_order();
            }
        }
        if ( ! ( $order instanceof WC_Order ) ) {
            global $theorder, $post;
            if ( $theorder instanceof WC_Order ) {
                $order = $theorder;
            } elseif ( ! empty( $post->ID ) ) {
                $order = wc_get_order( $post->ID );
            }
        }

        $customer_name = ( $order instanceof WC_Order ) ? trim( $order->get_billing_first_name() ) : '';
        if ( empty( $customer_name ) && ( $order instanceof WC_Order ) ) {
            $customer_name = trim( $order->get_billing_company() );
        }
        if ( empty( $customer_name ) && ( $order instanceof WC_Order ) ) {
            $customer_name = trim( $order->get_formatted_billing_full_name() );
        }
        if ( empty( $customer_name ) ) {
            $customer_name = 'Cliente';
        }

        // Limpiar caracteres no válidos para nombres de archivo en Windows / Mac / Linux
        $clean_name = preg_replace( '/[\\\\\\/:*?"<>|]/', '', $customer_name );
        $clean_name = trim( $clean_name );
        if ( empty( $clean_name ) ) {
            $clean_name = 'Cliente';
        }

        $order_number = ( $order instanceof WC_Order ) ? $order->get_order_number() : 'Pedido';

        // Determinar extensión del archivo original
        $ext = '';
        $file_path = $item ? $item->get_meta( '_mi_imprenta_file_path' ) : '';
        $file_url  = $item ? $item->get_meta( __( 'Archivo de Diseño', 'mi-imprenta' ) ) : '';
        $orig_name = $item ? $item->get_meta( __( 'Nombre Original', 'mi-imprenta' ) ) : '';
        $format    = $item ? $item->get_meta( __( 'Formato Nativo', 'mi-imprenta' ) ) : '';

        if ( ! empty( $orig_name ) && strpos( $orig_name, '.' ) !== false ) {
            $ext = pathinfo( $orig_name, PATHINFO_EXTENSION );
        } elseif ( ! empty( $file_path ) && strpos( $file_path, '.' ) !== false ) {
            $ext = pathinfo( $file_path, PATHINFO_EXTENSION );
        } elseif ( ! empty( $file_url ) ) {
            $ext = pathinfo( parse_url( $file_url, PHP_URL_PATH ), PATHINFO_EXTENSION );
        } elseif ( ! empty( $format ) ) {
            $ext = strtolower( trim( $format ) );
        }

        $ext = ltrim( strtolower( $ext ), '.' );
        if ( empty( $ext ) ) {
            $ext = 'pdf';
        }

        // Si el pedido tiene más de 1 diseño, añadir sufijo para distinguirlos (- 1, - 2)
        if ( $total > 1 ) {
            return sprintf( '%s - %s - %d.%s', $clean_name, $order_number, $index, $ext );
        }

        return sprintf( '%s - %s.%s', $clean_name, $order_number, $ext );
    }

    /**
     * Renombra automáticamente los archivos en el servidor de forma física a "Nombre - NumeroOrden.ext"
     */
    public function rename_order_artwork_files_on_order( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        $items = $order->get_items();
        if ( empty( $items ) ) return;

        $artwork_items = array();
        foreach ( $items as $item_id => $item ) {
            $file_url = $item->get_meta( __( 'Archivo de Diseño', 'mi-imprenta' ) );
            if ( ! empty( $file_url ) ) {
                $artwork_items[ $item_id ] = $item;
            }
        }

        $total_artworks = count( $artwork_items );
        if ( $total_artworks === 0 ) return;

        $upload_dir = wp_upload_dir();
        $target_dir = wp_normalize_path( $upload_dir['basedir'] . '/mi-imprenta-archivos' );
        $target_url = $upload_dir['baseurl'] . '/mi-imprenta-archivos';

        $index = 1;

        foreach ( $artwork_items as $item_id => $item ) {
            // Si es un archivo reutilizado de otro pedido anterior, NO lo duplicamos en el servidor.
            // Cero espacio adicional consumido (0 MB extra). La descarga para taller se genera al vuelo con el nuevo número de orden.
            if ( 'yes' === $item->get_meta( '_mi_imprenta_is_reused' ) || $item->get_meta( __( 'Origen del Archivo', 'mi-imprenta' ) ) ) {
                $index++;
                continue;
            }

            $current_path = $item->get_meta( '_mi_imprenta_file_path' );
            $current_url  = $item->get_meta( __( 'Archivo de Diseño', 'mi-imprenta' ) );

            if ( ! $current_path && $current_url ) {
                $filename     = basename( parse_url( $current_url, PHP_URL_PATH ) );
                $current_path = $target_dir . '/' . $filename;
            }

            $current_path = wp_normalize_path( $current_path );

            if ( ! empty( $current_path ) && file_exists( $current_path ) ) {
                $target_filename = $this->get_custom_artwork_filename( $order, $item, $index, $total_artworks );
                $target_path     = wp_normalize_path( $target_dir . '/' . $target_filename );
                $target_url_file = $target_url . '/' . rawurlencode( $target_filename );

                // Si el archivo en disco aún no tiene el nombre exacto "Nombre - NumeroOrden.ext", renombrarlo físicamente
                if ( $current_path !== $target_path ) {
                    if ( file_exists( $target_path ) && $target_path !== $current_path ) {
                        // Si ya existe otro con ese nombre, asegurar nombre único
                        $target_filename = sprintf( '%s - %s_%s.%s', 
                            $order->get_billing_first_name() ?: 'Cliente', 
                            $order->get_order_number(), 
                            substr( md5( uniqid() ), 0, 4 ), 
                            pathinfo( $current_path, PATHINFO_EXTENSION ) 
                        );
                        $target_path     = wp_normalize_path( $target_dir . '/' . $target_filename );
                        $target_url_file = $target_url . '/' . rawurlencode( $target_filename );
                    }

                    $is_temp_upload = ( preg_match( '/^\d{8}_\d{6}_/', basename( $current_path ) ) );
                    $success = false;

                    if ( @rename( $current_path, $target_path ) ) {
                        $success = true;
                    } elseif ( @copy( $current_path, $target_path ) ) {
                        if ( $is_temp_upload ) {
                            @unlink( $current_path );
                        }
                        $success = true;
                    }

                    if ( $success ) {
                        $item->update_meta_data( '_mi_imprenta_file_path', $target_path );
                        $item->update_meta_data( __( 'Archivo de Diseño', 'mi-imprenta' ), $target_url_file );
                        $item->update_meta_data( '_mi_imprenta_named_file', $target_filename );
                        $item->save();
                    }
                }
            }
            $index++;
        }
    }

    /**
     * Descarga el archivo de diseño garantizando el nombre del nuevo pedido "Nombre - NumeroOrden.ext"
     * SIN duplicar el archivo en el disco del servidor (ahorro total de espacio).
     */
    public function ajax_download_artwork() {
        $item_id  = isset( $_GET['item_id'] ) ? absint( $_GET['item_id'] ) : 0;
        $order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
        check_admin_referer( 'mi_download_artwork_' . $item_id );

        if ( ! current_user_can( 'edit_shop_orders' ) && ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( __( 'Permisos insuficientes para descargar.', 'mi-imprenta' ) );
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_die( __( 'Pedido no encontrado.', 'mi-imprenta' ) );
        }

        $item = $order->get_item( $item_id );
        if ( ! $item ) {
            wp_die( __( 'Artículo no encontrado.', 'mi-imprenta' ) );
        }

        $file_path = $item->get_meta( '_mi_imprenta_file_path' );
        if ( ! $file_path || ! file_exists( $file_path ) ) {
            $file_url = $item->get_meta( __( 'Archivo de Diseño', 'mi-imprenta' ) );
            if ( $file_url ) {
                $upload_dir = wp_upload_dir();
                $target_dir = wp_normalize_path( $upload_dir['basedir'] . '/mi-imprenta-archivos' );
                $filename   = basename( parse_url( $file_url, PHP_URL_PATH ) );
                $file_path  = wp_normalize_path( $target_dir . '/' . $filename );
            }
        }

        if ( ! $file_path || ! file_exists( $file_path ) ) {
            wp_die( __( 'Archivo físico no encontrado en el servidor.', 'mi-imprenta' ) );
        }

        // Obtener índice de este artículo entre los que tienen diseño
        $index = 1;
        $total = 0;
        foreach ( $order->get_items() as $it_id => $it ) {
            if ( $it->get_meta( __( 'Archivo de Diseño', 'mi-imprenta' ) ) ) {
                $total++;
                if ( (int) $it_id === (int) $item_id ) {
                    $index = $total;
                }
            }
        }

        $download_filename = $this->get_custom_artwork_filename( $order, $item, $index, $total );

        // Enviar cabeceras HTTP limpias para forzar descarga con el nombre del nuevo pedido
        if ( ob_get_level() ) {
            ob_end_clean();
        }

        header( 'Content-Description: File Transfer' );
        header( 'Content-Type: application/octet-stream' );
        header( 'Content-Disposition: attachment; filename="' . $download_filename . '"' );
        header( 'Expires: 0' );
        header( 'Cache-Control: must-revalidate' );
        header( 'Pragma: public' );
        header( 'Content-Length: ' . filesize( $file_path ) );

        readfile( $file_path );
        exit;
    }

    /**
     * Contenido de la Meta Box en el Pedido (Artículos, Archivos de Diseño y Cotización Individual)
     */
    public function render_order_meta_box_content( $post_or_order ) {
        $order = ( $post_or_order instanceof WC_Order ) ? $post_or_order : wc_get_order( $post_or_order->ID );
        if ( ! $order ) return;

        // Renombrar automáticamente archivos en disco a "Nombre - NumeroOrden" si aún no lo están
        $this->rename_order_artwork_files_on_order( $order->get_id() );

        $store_currency = get_woocommerce_currency();
        if ( $order->get_currency() !== $store_currency ) {
            $order->set_currency( $store_currency );
            $order->save();
        }
        $currency_sym   = html_entity_decode( get_woocommerce_currency_symbol( $store_currency ) );
        $payment_url    = $order->get_checkout_payment_url();

        $items = $order->get_items();
        $artwork_count = 0;
        foreach ( $items as $it ) {
            if ( $it->get_meta( __( 'Archivo de Diseño', 'mi-imprenta' ) ) ) {
                $artwork_count++;
            }
        }

        $item_idx = 1;
        $order_total = floatval( $order->get_total() );
        ?>
        <div class="mi-imprenta-admin-order-files" style="padding: 10px 0;">

            <?php if ( $order->has_status( 'imprenta-nuevo-archivo' ) ) : ?>
                <div style="background: #fef2f2; border: 1.5px solid #ef4444; border-radius: 8px; padding: 14px 18px; margin-bottom: 20px; color: #991b1b; font-size: 13px;">
                    <strong style="font-size: 14px;">⚠️ Estado actual: Requiere Nuevo Archivo.</strong> Esperando que el cliente suba el archivo corregido a su cuenta.
                    <?php if ( $order->get_meta( '_mi_imprenta_file_request_reason' ) ) : ?>
                        <div style="margin-top: 4px; font-style: italic;">Motivo indicado: "<?php echo esc_html( $order->get_meta( '_mi_imprenta_file_request_reason' ) ); ?>"</div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <p style="font-size: 13px; color: #334155; margin: 0 0 16px;">
                Revisa los archivos originales, define las <strong>medidas reales</strong> y el <strong>precio individual de cada artículo</strong>. La suma total se calculará automáticamente.
            </p>

            <?php foreach ( $items as $item_id => $item ) : ?>
                <?php
                $file_url        = $item->get_meta( __( 'Archivo de Diseño', 'mi-imprenta' ) );
                $orig_name       = $item->get_meta( __( 'Nombre Original', 'mi-imprenta' ) );
                $format          = $item->get_meta( __( 'Formato Nativo', 'mi-imprenta' ) );
                $file_size       = $item->get_meta( __( 'Peso', 'mi-imprenta' ) );
                $dimensions_info = $item->get_meta( __( 'Dimensiones Detectadas', 'mi-imprenta' ) );
                $client_notes    = $item->get_meta( __( 'Comentarios del Cliente', 'mi-imprenta' ) );
                if ( empty( $client_notes ) ) {
                    $client_notes = $item->get_meta( __( 'Nota de Medidas del Cliente', 'mi-imprenta' ) );
                }
                $quoted_measure  = $item->get_meta( __( 'Medida Cotizada', 'mi-imprenta' ) );
                $item_spec       = $item->get_meta( __( 'Especificaciones', 'mi-imprenta' ) );
                $item_total      = floatval( $item->get_total() );
                $quantity        = $item->get_quantity();

                $download_filename = '';
                if ( ! empty( $file_url ) ) {
                    $download_filename = $this->get_custom_artwork_filename( $order, $item, $item_idx, $artwork_count );
                }
                ?>
                <div class="mi-imprenta-item-card" data-item-id="<?php echo esc_attr( $item_id ); ?>" style="background: #ffffff; border: 2px solid #0284c7; border-radius: 8px; padding: 18px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                    
                    <!-- Encabezado del Artículo -->
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1.5px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 14px; flex-wrap: wrap; gap: 8px;">
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <strong style="font-size: 16px; color: #0f172a;">📦 Artículo #<?php echo $item_idx; ?>: <?php echo esc_html( $item->get_name() ); ?></strong>
                            <span style="background: #f1f5f9; color: #475569; font-weight: 700; font-size: 12px; padding: 3px 8px; border-radius: 4px;">
                                Cantidad: <?php echo esc_html( $quantity ); ?>
                            </span>
                            <?php if ( ! empty( $file_url ) ) : ?>
                                <span style="background: #0284c7; color: #fff; font-weight: 700; font-size: 12px; padding: 3px 8px; border-radius: 4px;">
                                    FORMATO <?php echo esc_html( $format ); ?> ORIGINAL
                                </span>
                                <span style="font-size: 12px; color: #64748b;">(<?php echo esc_html( $file_size ); ?>)</span>
                            <?php else : ?>
                                <span style="background: #f8fafc; border: 1px solid #cbd5e1; color: #64748b; font-weight: 600; font-size: 12px; padding: 3px 8px; border-radius: 4px;">
                                    Sin archivo adjunto
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ( ! empty( $file_url ) ) : 
                            $download_url = admin_url( 'admin-ajax.php?action=mi_imprenta_download_artwork&order_id=' . $order->get_id() . '&item_id=' . $item_id . '&_wpnonce=' . wp_create_nonce( 'mi_download_artwork_' . $item_id ) );
                        ?>
                            <div>
                                <a href="<?php echo esc_url( $download_url ); ?>" 
                                   download="<?php echo esc_attr( $download_filename ); ?>" 
                                   class="button button-primary" 
                                   style="background: #0284c7; border-color: #0284c7; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; text-decoration: none;">
                                    📥 Descargar: <?php echo esc_html( $download_filename ); ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Información del Archivo / Medidas Subidas si tiene arte -->
                    <?php if ( ! empty( $file_url ) ) : ?>
                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 14px; margin-bottom: 14px; font-size: 13px;">
                            <p style="margin: 0 0 4px;">
                                🏷️ <strong>Nombre al Guardar:</strong> <strong style="color: #0369a1;"><?php echo esc_html( $download_filename ); ?></strong>
                                <span style="color: #64748b; font-size: 11px; margin-left: 6px;">(Subido como: <code><?php echo esc_html( $orig_name ); ?></code>)</span>
                            </p>
                            <p style="margin: 0 0 4px; color: #334155;">
                                📐 <strong>Dimensiones Nativas Detectadas:</strong> <?php echo esc_html( $dimensions_info ); ?>
                            </p>
                            <?php if ( ! empty( $client_notes ) ) : ?>
                                <p style="margin: 4px 0 0; padding: 6px 10px; background: #fffbeb; border-left: 3px solid #f59e0b; border-radius: 4px; color: #92400e;">
                                    📝 <strong>Comentarios del cliente:</strong> <?php echo esc_html( $client_notes ); ?>
                                </p>
                            <?php endif; ?>
                            <?php if ( $order->get_meta( '_mi_imprenta_replacement_file' ) ) : ?>
                                <p style="margin: 6px 0 0; padding: 6px 12px; background: #f0fdf4; border-left: 3px solid #16a34a; border-radius: 4px; font-size: 12px; color: #166534; font-weight: 600;">
                                    🆕 <em><?php printf( esc_html__( 'Este archivo fue reenviado por el cliente tras la solicitud de %s.', 'mi-imprenta' ), esc_html( get_bloginfo( 'name' ) ?: 'Miweb' ) ); ?></em>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- PANEL DE COTIZACIÓN INDIVIDUAL DE ESTE ARTÍCULO -->
                    <div style="background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px; padding: 14px;">
                        <div style="font-size: 13px; font-weight: 700; color: #166534; margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
                            <span>💰</span> Cotización Individual de este Artículo:
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                            <!-- Medida individual -->
                            <div>
                                <label style="font-size: 11px; font-weight: 700; color: #1e293b; display: block; margin-bottom: 4px;">
                                    📐 Medida de este artículo (ej: 2x4 pies):
                                </label>
                                <div style="display: flex; gap: 5px; align-items: center; margin-bottom: 6px;">
                                    <input type="number" step="0.01" class="item-calc-w" data-target="item-measure-<?php echo esc_attr( $item_id ); ?>" placeholder="Ancho (2)" style="width: 80px; padding: 5px; font-size: 12px;" />
                                    <span style="font-weight: 700; color: #64748b;">x</span>
                                    <input type="number" step="0.01" class="item-calc-h" data-target="item-measure-<?php echo esc_attr( $item_id ); ?>" placeholder="Alto (4)" style="width: 80px; padding: 5px; font-size: 12px;" />
                                    <select class="item-calc-u" data-target="item-measure-<?php echo esc_attr( $item_id ); ?>" style="font-size: 11px; padding: 4px;">
                                        <option value="pies">pies</option>
                                        <option value="pulgadas">pulgadas</option>
                                        <option value="metros">metros</option>
                                        <option value="cm">cm</option>
                                    </select>
                                </div>
                                <input type="text" 
                                       id="item-measure-<?php echo esc_attr( $item_id ); ?>" 
                                       class="item-measure-input" 
                                       value="<?php echo esc_attr( $quoted_measure ); ?>" 
                                       placeholder="Ej: 2x4 pies, 11 oz, Talla L..." 
                                       style="width: 100%; font-size: 12px; font-weight: 700; color: #0284c7; padding: 5px 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
                            </div>

                            <!-- Precio individual -->
                            <div>
                                <label style="font-size: 11px; font-weight: 700; color: #1e293b; display: block; margin-bottom: 4px;">
                                    💵 <?php echo ( $quantity > 1 ) ? esc_html__( 'Precio Unitario (por cada unidad)', 'mi-imprenta' ) : esc_html__( 'Precio Cotizado por este artículo', 'mi-imprenta' ); ?> (<?php echo esc_html( $currency_sym ); ?>):
                                </label>
                                <div style="display: flex; gap: 6px; align-items: center;">
                                    <span style="font-size: 18px; font-weight: 800; color: #15803d;"><?php echo esc_html( $currency_sym ); ?></span>
                                    <?php
                                    $unit_price_val = '';
                                    if ( $item_total > 0 && $quantity > 0 ) {
                                        $unit_price_val = round( $item_total / $quantity, 2 );
                                    }
                                    ?>
                                    <input type="number" 
                                           step="0.01" 
                                           id="item-price-<?php echo esc_attr( $item_id ); ?>" 
                                           class="item-quote-price" 
                                           data-item-id="<?php echo esc_attr( $item_id ); ?>" 
                                           data-qty="<?php echo esc_attr( $quantity ); ?>" 
                                           value="<?php echo esc_attr( $unit_price_val ); ?>" 
                                           placeholder="Ej: 100.00" 
                                           style="width: 140px; font-size: 17px; font-weight: 800; color: #15803d; padding: 6px 10px; border: 2px solid #16a34a; border-radius: 6px;" />
                                    <span style="font-size: 12px; color: #64748b; font-weight: 600;">
                                        <?php echo esc_html( $store_currency ); ?> <?php echo ( $quantity > 1 ) ? 'c/u' : ''; ?>
                                    </span>
                                </div>
                                <?php if ( $quantity > 1 ) : ?>
                                    <div style="font-size: 12px; color: #15803d; font-weight: 700; margin-top: 5px; background: #dcfce7; padding: 4px 8px; border-radius: 4px; display: inline-block;">
                                        x <?php echo esc_html( $quantity ); ?> unidades = Subtotal: <?php echo esc_html( $currency_sym ); ?> <span id="item-subtotal-val-<?php echo esc_attr( $item_id ); ?>"><?php echo number_format( $item_total, 2 ); ?></span>
                                    </div>
                                <?php else : ?>
                                    <div style="font-size: 11px; color: #64748b; margin-top: 4px;">
                                        Precio acordado para esta línea del pedido.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Especificación individual -->
                        <div style="margin-top: 8px;">
                            <label style="font-size: 11px; font-weight: 700; color: #1e293b; display: block; margin-bottom: 3px;">
                                📝 Especificación para este artículo:
                            </label>
                            <input type="text" 
                                   id="item-notes-<?php echo esc_attr( $item_id ); ?>" 
                                   class="item-notes-input" 
                                   value="<?php echo esc_attr( $item_spec ); ?>" 
                                   placeholder="Ej: Lona frontlit 13oz con bastilla y ojales metálicos." 
                                   style="width: 100%; font-size: 12px; padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 4px;" />
                        </div>
                    </div>
                </div>
                <?php $item_idx++; ?>
            <?php endforeach; ?>

            <!-- Panel de Resumen Total del Pedido -->
            <div class="mi-imprenta-order-total-summary-panel" style="background: #1e293b; color: #ffffff; border-radius: 10px; padding: 22px; margin-top: 25px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #334155; padding-bottom: 14px; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <h3 style="margin: 0 0 4px; font-size: 18px; color: #f8fafc; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                            <span>🧾</span> Resumen Total de la Cotización (<?php echo count( $items ); ?> artículos)
                        </h3>
                        <span style="font-size: 12px; color: #94a3b8;">La suma total se calcula en tiempo real con los precios individuales ingresados arriba.</span>
                    </div>
                    <div style="text-align: right;">
                        <span style="font-size: 12px; color: #cbd5e1; display: block; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">TOTAL GENERAL A PAGAR:</span>
                        <strong style="font-size: 28px; color: #4ade80;">
                            <?php echo esc_html( $currency_sym ); ?> <span id="grand-total-display"><?php echo number_format( $order_total, 2 ); ?></span>
                        </strong>
                    </div>
                </div>

                <!-- Notas Generales del Pedido -->
                <div style="margin-bottom: 18px;">
                    <label style="font-size: 12px; font-weight: 700; color: #cbd5e1; display: block; margin-bottom: 5px;">
                        📝 Nota o Condiciones Generales para el Cliente (opcional):
                    </label>
                    <input type="text" 
                           id="quote-general-notes" 
                           value="<?php echo esc_attr( $order->get_meta( '_mi_imprenta_quote_notes' ) ); ?>" 
                           placeholder="Ej: Tiempo de entrega estimado: 24 horas después de confirmado el pago." 
                           style="width: 100%; font-size: 13px; padding: 8px 12px; border-radius: 6px; border: 1px solid #475569; background: #0f172a; color: #ffffff;" />
                </div>

                <!-- Botones de Acción -->
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        <button type="button" 
                                id="btn-send-quote-email" 
                                class="button button-primary button-large" 
                                data-order-id="<?php echo esc_attr( $order->get_id() ); ?>"
                                style="background: #16a34a; border-color: #16a34a; font-weight: 800; padding: 8px 22px; font-size: 14px; border-radius: 6px;">
                            🚀 Aprobar Cotización y Enviar Enlace de Pago por Correo
                        </button>

                        <button type="button" 
                                id="btn-copy-payment-url" 
                                class="button button-large" 
                                data-url="<?php echo esc_url( $payment_url ); ?>"
                                style="background: #334155; border-color: #475569; color: #ffffff; font-size: 13px; padding: 8px 16px; border-radius: 6px;">
                            🔗 Copiar Enlace de Pago Directo
                        </button>
                    </div>

                    <div>
                        <button type="button" 
                                id="btn-request-new-file" 
                                data-order-id="<?php echo esc_attr( $order->get_id() ); ?>"
                                style="background: transparent; border: 1px solid #ef4444; color: #f87171; border-radius: 6px; padding: 8px 14px; font-size: 12px; font-weight: 700; cursor: pointer;">
                            ⚠️ Solicitar Nuevo Archivo al Cliente
                        </button>
                    </div>
                </div>

                <div id="quote-action-result" style="margin-top: 14px; font-size: 14px; font-weight: 700; display: none;"></div>
            </div>

            <script>
            jQuery(function($){
                function recalculateGrandTotal() {
                    var grandTotal = 0;
                    $('.item-quote-price').each(function(){
                        var unitPrice = parseFloat($(this).val()) || 0;
                        var qty = parseFloat($(this).data('qty')) || 1;
                        var lineTotal = unitPrice * qty;
                        var itemId = $(this).data('item-id');

                        if (qty > 1) {
                            $('#item-subtotal-val-' + itemId).text(lineTotal.toFixed(2));
                        }
                        grandTotal += lineTotal;
                    });
                    $('#grand-total-display').text(grandTotal.toFixed(2));
                }

                $('.item-quote-price').on('input change', recalculateGrandTotal);
                recalculateGrandTotal();

                $('.item-calc-w, .item-calc-h, .item-calc-u').on('input change', function(){
                    var targetId = $(this).data('target');
                    var $box = $(this).closest('div');
                    var w = $box.find('.item-calc-w').val();
                    var h = $box.find('.item-calc-h').val();
                    var u = $box.find('.item-calc-u').val();
                    if (w && h) {
                        $('#' + targetId).val(w + 'x' + h + ' ' + u);
                    }
                });

                $('#btn-copy-payment-url').on('click', function(e){
                    e.preventDefault();
                    var url = $(this).data('url');
                    navigator.clipboard.writeText(url).then(function(){
                        alert('¡Enlace de pago copiado al portapapeles!\n' + url);
                    });
                });

                $('#btn-request-new-file').on('click', function(e){
                    e.preventDefault();
                    var orderId = $(this).data('order-id');
                    var reason = prompt('Indica el motivo para solicitar un nuevo archivo al cliente (se incluirá en el correo y en su panel web):', 'Resolución muy baja / textos no convertidos a curvas / medidas incorrectas');
                    if (reason === null) return;

                    var $btn = $(this);
                    $btn.prop('disabled', true).text('Solicitando...');

                    $.post(ajaxurl, {
                        action: 'mi_imprenta_change_order_status',
                        order_id: orderId,
                        status: 'imprenta-nuevo-archivo',
                        reason: reason,
                        nonce: '<?php echo wp_create_nonce( "mi_imprenta_status_nonce" ); ?>'
                    }, function(res){
                        if (res.success) {
                            alert('✓ Se notificó al cliente que debe subir un nuevo archivo.');
                            location.reload();
                        } else {
                            alert('Error al solicitar nuevo archivo.');
                            $btn.prop('disabled', false).text('⚠️ Solicitar Nuevo Archivo al Cliente');
                        }
                    });
                });

                $('#btn-send-quote-email').on('click', function(e){
                    e.preventDefault();
                    var $btn = $(this);
                    var orderId = $btn.data('order-id');
                    var itemsData = [];
                    var grandTotal = 0;
                    var hasEmpty = false;

                    $('.mi-imprenta-item-card').each(function(){
                        var itemId = $(this).data('item-id');
                        var $priceInput = $('#item-price-' + itemId);
                        var unitPrice = parseFloat($priceInput.val()) || 0;
                        var qty = parseFloat($priceInput.data('qty')) || 1;
                        var lineTotal = unitPrice * qty;
                        var measure = $('#item-measure-' + itemId).val() || '';
                        var notes = $('#item-notes-' + itemId).val() || '';

                        if (unitPrice <= 0) {
                            hasEmpty = true;
                        }

                        itemsData.push({
                            item_id: itemId,
                            unit_price: unitPrice,
                            qty: qty,
                            price: lineTotal,
                            measure: measure,
                            notes: notes
                        });
                        grandTotal += lineTotal;
                    });

                    if (grandTotal <= 0) {
                        alert('Por favor ingresa el precio para cotizar al menos un artículo.');
                        return;
                    }

                    if (hasEmpty) {
                        if (!confirm('Uno o más artículos tienen precio 0. ¿Deseas continuar con esta cotización?')) {
                            return;
                        }
                    }

                    var generalNotes = $('#quote-general-notes').val() || '';
                    var $res = $('#quote-action-result');

                    $btn.prop('disabled', true).text('Guardando cotización y enviando...');

                    $.post(ajaxurl, {
                        action: 'mi_imprenta_send_quote_payment_link',
                        order_id: orderId,
                        items_data: JSON.stringify(itemsData),
                        price: grandTotal,
                        general_notes: generalNotes,
                        nonce: '<?php echo wp_create_nonce( "mi_imprenta_quote_nonce" ); ?>'
                    }, function(response){
                        if (response.success) {
                            $res.html('✅ ' + response.data.message).css('color', '#4ade80').show();
                            setTimeout(function(){ location.reload(); }, 1200);
                        } else {
                            $res.html('❌ Error: ' + response.data.message).css('color', '#f87171').show();
                            $btn.prop('disabled', false).text('Reintentar fijar cotización');
                        }
                    });
                });
            });
            </script>
        </div>
        <?php
    }

    /**
     * Muestra botón directo de descarga en cada línea de artículo del pedido
     */
    public function admin_order_item_file_display( $item_id, $item, $product ) {
        $file_url  = $item->get_meta( __( 'Archivo de Diseño', 'mi-imprenta' ) );
        $orig_name = $item->get_meta( __( 'Nombre Original', 'mi-imprenta' ) );
        $format    = $item->get_meta( __( 'Formato Nativo', 'mi-imprenta' ) );

        if ( ! empty( $file_url ) ) {
            $order = ( $item instanceof WC_Order_Item && method_exists( $item, 'get_order' ) ) ? $item->get_order() : null;
            $download_filename = $this->get_custom_artwork_filename( $order, $item, 1, 1 );
            $download_url = $order ? admin_url( 'admin-ajax.php?action=mi_imprenta_download_artwork&order_id=' . $order->get_id() . '&item_id=' . $item_id . '&_wpnonce=' . wp_create_nonce( 'mi_download_artwork_' . $item_id ) ) : $file_url;
            $site_name = get_bloginfo( 'name' ) ?: 'Miweb';
            echo '<div style="margin-top: 10px; padding: 10px 14px; background: #f0f9ff; border: 1.5px solid #0284c7; border-radius: 6px;">';
            echo '<strong style="color: #0369a1;">🖨️ ' . sprintf( esc_html__( 'Archivo de Producción (%s):', 'mi-imprenta' ), esc_html( $site_name ) ) . '</strong><br>';
            echo '<span style="font-size: 13px; color: #1e293b;">Guardar como: <strong style="color:#0284c7;">' . esc_html( $download_filename ) . '</strong></span><br>';
            echo '<span style="font-size: 11px; color: #64748b;">(Subido originalmente como: ' . esc_html( $orig_name ) . ')</span><br>';
            echo '<a href="' . esc_url( $download_url ) . '" download="' . esc_attr( $download_filename ) . '" class="button button-small" style="margin-top: 6px; background: #0284c7; color: #fff; border: none; font-weight: 600;">📥 Descargar: ' . esc_html( $download_filename ) . '</a>';
            echo '</div>';
        }
    }

    /**
     * Añade columna "Diseño" a la lista de pedidos de WooCommerce
     */
    public function add_order_list_column( $columns ) {
        $new_columns = array();
        foreach ( $columns as $key => $column ) {
            $new_columns[$key] = $column;
            if ( 'order_status' === $key ) {
                $new_columns['mi_imprenta_artwork'] = __( '🖨️ Diseño', 'mi-imprenta' );
            }
        }
        if ( ! isset( $new_columns['mi_imprenta_artwork'] ) ) {
            $new_columns['mi_imprenta_artwork'] = __( '🖨️ Diseño', 'mi-imprenta' );
        }
        return $new_columns;
    }

    /**
     * Renderiza el botón de descarga en la columna de pedidos (modo clásico)
     */
    public function render_order_list_column( $column, $post_id ) {
        if ( 'mi_imprenta_artwork' === $column ) {
            $order = wc_get_order( $post_id );
            $this->output_order_column_content( $order );
        }
    }

    /**
     * Renderiza el botón de descarga en la columna de pedidos (modo HPOS)
     */
    public function render_hpos_order_list_column( $column, $order ) {
        if ( 'mi_imprenta_artwork' === $column ) {
            $this->output_order_column_content( $order );
        }
    }

    private function output_order_column_content( $order ) {
        if ( ! $order ) return;

        $files = array();
        $items = $order->get_items();
        $total = count( $items );
        $idx   = 1;
        foreach ( $items as $it_id => $item ) {
            $url    = $item->get_meta( __( 'Archivo de Diseño', 'mi-imprenta' ) );
            $format = $item->get_meta( __( 'Formato Nativo', 'mi-imprenta' ) );
            $name   = $item->get_meta( __( 'Nombre Original', 'mi-imprenta' ) );
            if ( ! empty( $url ) ) {
                $download_name = $this->get_custom_artwork_filename( $order, $item, $idx, $total );
                $download_url  = admin_url( 'admin-ajax.php?action=mi_imprenta_download_artwork&order_id=' . $order->get_id() . '&item_id=' . $it_id . '&_wpnonce=' . wp_create_nonce( 'mi_download_artwork_' . $it_id ) );
                $files[] = array( 'url' => $download_url, 'format' => $format, 'name' => $name, 'download_name' => $download_name );
                $idx++;
            }
        }

        if ( ! empty( $files ) ) {
            foreach ( $files as $f ) {
                echo '<a href="' . esc_url( $f['url'] ) . '" download="' . esc_attr( $f['download_name'] ) . '" title="Guardar como: ' . esc_attr( $f['download_name'] ) . '" class="button button-small" style="background: #0284c7; color: #fff; border: none; margin: 2px; font-size: 11px; padding: 2px 7px;">📥 ' . esc_html( $f['download_name'] ) . '</a> ';
            }
        } else {
            echo '<span style="color: #94a3b8; font-size: 12px;">—</span>';
        }
    }

    /**
     * Hace que el producto sea comprable (añadible al carrito) aun sin tener precio fijado,
     * cuando está en Modo Cotización.
     */
    public function filter_is_purchasable( $purchasable, $product ) {
        if ( ! $product ) return $purchasable;
        $quote_mode = get_post_meta( $product->get_id(), '_mi_imprenta_quote_mode', true );
        if ( 'yes' === $quote_mode ) {
            return true;
        }
        return $purchasable;
    }

    /**
     * Retorna 0 en carrito/checkout para que los productos en Modo Cotización tengan costo $0.00 inicial
     * al solicitar presupuesto, conservando su precio referencial (y ofertas) visible en la tienda y ficha.
     */
    public function filter_product_price_for_quote( $price, $product ) {
        if ( ! $product ) return $price;
        $quote_mode = get_post_meta( $product->get_id(), '_mi_imprenta_quote_mode', true );
        if ( 'yes' === $quote_mode ) {
            $in_cart_or_checkout = ( function_exists( 'is_cart' ) && is_cart() )
                || ( function_exists( 'is_checkout' ) && is_checkout() )
                || defined( 'WOOCOMMERCE_CART' )
                || defined( 'WOOCOMMERCE_CHECKOUT' );

            if ( $in_cart_or_checkout || '' === $price || false === $price ) {
                return 0;
            }
        }
        return $price;
    }

    /**
     * Asegura que en el cálculo del carrito los productos para cotizar tengan precio $0.00
     */
    public function set_quote_item_price_to_zero( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;

        foreach ( $cart->get_cart() as $cart_item ) {
            $pid = $cart_item['product_id'];
            $quote_mode = get_post_meta( $pid, '_mi_imprenta_quote_mode', true );
            if ( 'yes' === $quote_mode || ! empty( $cart_item['mi_imprenta_is_quote'] ) ) {
                $cart_item['data']->set_price( 0 );
            }
        }
    }

    /**
     * Muestra "Pendiente de Cotización" en el total del pedido si el total es $0
     */
    public function filter_formatted_order_total( $formatted_total, $order ) {
        if ( ! $order ) return $formatted_total;
        if ( 'yes' === $order->get_meta( '_mi_imprenta_is_quote_order' ) && floatval( $order->get_total() ) <= 0 ) {
            return '<span class="mi-imprenta-quote-badge-small" style="font-size: 11px;">📋 Pendiente de Cotización</span>';
        }
        return $formatted_total;
    }

    /**
     * Muestra el precio referencial/oferta de WooCommerce con su unidad (ej. / la yarda)
     * y la etiqueta de cotización si está en Modo Cotización.
     */
    public function filter_price_html( $price_html, $product ) {
        if ( ! $product ) return $price_html;

        $price_unit = get_post_meta( $product->get_id(), '_mi_imprenta_price_unit', true );
        $unit_html  = '';
        if ( ! empty( $price_unit ) ) {
            $unit_html = ' <span class="mi-imprenta-price-unit" style="font-size: 0.8em; font-weight: 700; color: #475569;">/ ' . esc_html( $price_unit ) . '</span>';
        }

        $quote_mode = get_post_meta( $product->get_id(), '_mi_imprenta_quote_mode', true );
        if ( 'yes' === $quote_mode ) {
            $badge_text = get_post_meta( $product->get_id(), '_mi_imprenta_quote_badge_text', true );
            if ( empty( $badge_text ) ) {
                $badge_text = __( 'A cotizar según diseño', 'mi-imprenta' );
            }
            $badge = '<span class="mi-imprenta-quote-badge" style="display:inline-block; margin-top:4px;">📋 ' . esc_html( $badge_text ) . '</span>';

            $raw_price = $product->get_regular_price();
            if ( '' !== $raw_price && floatval( $raw_price ) > 0 && ! empty( $price_html ) ) {
                return $price_html . $unit_html . '<br>' . $badge;
            }

            return $badge;
        }

        if ( ! empty( $unit_html ) && ! empty( $price_html ) ) {
            return $price_html . $unit_html;
        }

        return $price_html;
    }

    /**
     * Cambia el texto del botón de compra por "Solicitar Cotización de Imprenta"
     */
    public function filter_add_to_cart_text( $text, $product ) {
        if ( ! $product ) return $text;
        $quote_mode = get_post_meta( $product->get_id(), '_mi_imprenta_quote_mode', true );
        if ( 'yes' === $quote_mode ) {
            $btn_text = get_post_meta( $product->get_id(), '_mi_imprenta_quote_button_text', true );
            if ( empty( $btn_text ) ) {
                $btn_text = __( '📋 Solicitar Cotización de Imprenta', 'mi-imprenta' );
            }
            return esc_html( $btn_text );
        }
        return $text;
    }

    /**
     * Muestra "Por Cotizar" en el precio unitario del carrito
     */
    public function filter_cart_item_price( $price_html, $cart_item, $cart_item_key ) {
        $product_id = $cart_item['product_id'];
        $quote_mode = get_post_meta( $product_id, '_mi_imprenta_quote_mode', true );
        if ( 'yes' === $quote_mode || ! empty( $cart_item['mi_imprenta_is_quote'] ) ) {
            return '<span class="mi-imprenta-quote-badge-small">' . esc_html__( 'Por Cotizar', 'mi-imprenta' ) . '</span>';
        }
        return $price_html;
    }

    /**
     * Muestra "Pendiente de Medidas" en el subtotal del carrito
     */
    public function filter_cart_item_subtotal( $subtotal_html, $cart_item, $cart_item_key ) {
        $product_id = $cart_item['product_id'];
        $quote_mode = get_post_meta( $product_id, '_mi_imprenta_quote_mode', true );
        if ( 'yes' === $quote_mode || ! empty( $cart_item['mi_imprenta_is_quote'] ) ) {
            return '<span class="mi-imprenta-quote-badge-small">' . esc_html__( 'Pendiente de medidas', 'mi-imprenta' ) . '</span>';
        }
        return $subtotal_html;
    }

    /**
     * Filtra pasarelas de pago disponibles: si hay productos para cotizar, habilita la pasarela de presupuesto
     * y oculta cobros directos con tarjeta hasta que el taller apruebe el precio.
     */
    public function filter_checkout_gateways( $gateways ) {
        if ( is_admin() ) {
            return $gateways;
        }

        // Si el cliente está pagando un pedido ya cotizado por el taller, mantener pasarelas normales
        if ( isset( $_GET['pay_for_order'] ) ) {
            unset( $gateways['mi_imprenta_quote'] );
            return $gateways;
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
                if ( isset( $gateways['mi_imprenta_quote'] ) ) {
                    return array( 'mi_imprenta_quote' => $gateways['mi_imprenta_quote'] );
                }
            } else {
                unset( $gateways['mi_imprenta_quote'] );
            }
        }

        return $gateways;
    }

    /**
     * Mensaje de confirmación personalizado en la página de Gracias / Pedido Recibido
     */
    public function render_quote_thankyou_banner( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        if ( 'yes' === $order->get_meta( '_mi_imprenta_is_quote_order' ) ) {
            ?>
            <div class="mi-imprenta-quote-thankyou-banner" style="background: #f0fdf4; border: 2px solid #22c55e; border-radius: 10px; padding: 22px; margin: 25px 0;">
                <h3 style="margin: 0 0 8px; color: #15803d; font-size: 20px; display: flex; align-items: center; gap: 8px;">
                    <span>📋</span> <?php esc_html_e( '¡Solicitud de Cotización Recibida con Éxito!', 'mi-imprenta' ); ?>
                </h3>
                <p style="margin: 0 0 10px; color: #166534; font-size: 14px;">
                    <?php 
                    $site_name = get_bloginfo( 'name' ) ?: 'Miweb';
                    printf( esc_html__( 'Hemos recibido tu archivo de diseño original de forma íntegra. El equipo técnico de %s revisará tus medidas y resolución.', 'mi-imprenta' ), esc_html( $site_name ) ); 
                    ?>
                </p>
                <p style="margin: 0; color: #334155; font-size: 13px;">
                    📧 <?php printf( esc_html__( 'Te enviaremos una notificación a %s con tu presupuesto exacto y el enlace para realizar tu pago en línea.', 'mi-imprenta' ), '<strong>' . esc_html( $order->get_billing_email() ) . '</strong>' ); ?>
                </p>
            </div>
            <?php
        }
    }

    /**
     * Ajusta el mínimo y valor inicial del selector de cantidad en el producto y carrito
     */
    public function filter_min_quantity_args( $args, $product ) {
        if ( ! $product ) return $args;
        $min_qty = absint( get_post_meta( $product->get_id(), '_mi_imprenta_min_qty', true ) );
        if ( $min_qty > 1 ) {
            $args['min_value'] = $min_qty;
            if ( is_product() ) {
                $args['input_value'] = $min_qty;
            }
        }
        return $args;
    }

    /**
     * Valida la cantidad mínima al agregar el producto al carrito
     */
    public function validate_min_quantity_add_to_cart( $passed, $product_id, $quantity ) {
        $min_qty = absint( get_post_meta( $product_id, '_mi_imprenta_min_qty', true ) );
        if ( $min_qty > 1 && $quantity < $min_qty ) {
            wc_add_notice(
                sprintf( __( '⚠️ La cantidad mínima para este producto es de %d unidades.', 'mi-imprenta' ), $min_qty ),
                'error'
            );
            return false;
        }
        return $passed;
    }

    /**
     * Valida la cantidad mínima al actualizar cantidades dentro del carrito
     */
    public function validate_min_quantity_cart_update( $passed, $cart_item_key, $values, $quantity ) {
        $product_id = isset( $values['product_id'] ) ? absint( $values['product_id'] ) : 0;
        $min_qty    = $product_id ? absint( get_post_meta( $product_id, '_mi_imprenta_min_qty', true ) ) : 0;
        if ( $min_qty > 1 && $quantity < $min_qty ) {
            wc_add_notice(
                sprintf( __( '⚠️ La cantidad mínima para este producto es de %d unidades.', 'mi-imprenta' ), $min_qty ),
                'error'
            );
            return false;
        }
        return $passed;
    }

    /**
     * Muestra un aviso claro del pedido mínimo en la ficha del producto
     */
    public function render_min_quantity_notice() {
        global $product;
        if ( ! $product ) return;
        $min_qty = absint( get_post_meta( $product->get_id(), '_mi_imprenta_min_qty', true ) );
        if ( $min_qty > 1 ) {
            echo '<div style="margin: 0 0 12px; padding: 8px 12px; background: #eff6ff; border-left: 4px solid #2563eb; border-radius: 6px; font-size: 13px; color: #1e3a8a; font-weight: 700;">';
            echo sprintf( esc_html__( '📦 Pedido mínimo: %d unidades', 'mi-imprenta' ), $min_qty );
            echo '</div>';
        }
    }
}
