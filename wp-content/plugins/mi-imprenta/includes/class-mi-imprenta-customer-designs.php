<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Mi_Imprenta_Customer_Designs {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Registrar endpoint en Mi Cuenta
        add_action( 'init', array( $this, 'add_my_account_endpoint' ) );
        add_filter( 'woocommerce_account_menu_items', array( $this, 'add_my_account_menu_item' ), 40 );
        add_action( 'woocommerce_account_mis-disenos_endpoint', array( $this, 'render_customer_designs_page' ) );

        // Manejar la acción de "Reimprimir en 1 Clic"
        add_action( 'template_redirect', array( $this, 'handle_reorder_design' ) );
    }

    /**
     * Registra el endpoint personalizado en las URLs de WordPress
     */
    public function add_my_account_endpoint() {
        add_rewrite_endpoint( 'mis-disenos', EP_ROOT | EP_PAGES );
    }

    /**
     * Agrega el enlace en el menú de navegación de Mi Cuenta
     */
    public function add_my_account_menu_item( $items ) {
        $new_items = array();
        foreach ( $items as $key => $title ) {
            $new_items[ $key ] = $title;
            if ( 'orders' === $key ) {
                $new_items['mis-disenos'] = __( '🖨️ Mis Diseños / Reimprimir', 'mi-imprenta' );
            }
        }
        if ( ! isset( $new_items['mis-disenos'] ) ) {
            $new_items['mis-disenos'] = __( '🖨️ Mis Diseños / Reimprimir', 'mi-imprenta' );
        }
        return $new_items;
    }

    /**
     * Obtiene todos los diseños guardados del cliente
     */
    public static function get_customer_saved_designs( $user_id = 0 ) {
        if ( ! $user_id ) {
            $user_id = get_current_user_id();
        }
        if ( ! $user_id ) {
            return array();
        }

        $orders = wc_get_orders( array(
            'customer_id' => $user_id,
            'limit'       => -1,
            'status'      => array( 'completed', 'processing', 'on-hold', 'pending', 'imprenta-recibido', 'imprenta-nuevo-archivo', 'imprenta-aprobado', 'imprenta-imprimiendo', 'imprenta-terminacion', 'imprenta-listo' ),
        ) );

        $designs = array();
        foreach ( $orders as $order ) {
            foreach ( $order->get_items() as $item_id => $item ) {
                $file_url = $item->get_meta( __( 'Archivo de Diseño', 'mi-imprenta' ) );
                if ( ! empty( $file_url ) ) {
                    $designs[] = array(
                        'order_id'       => $order->get_id(),
                        'order_number'   => $order->get_order_number(),
                        'date'           => $order->get_date_created() ? $order->get_date_created()->date_i18n( get_option( 'date_format' ) ) : '',
                        'product_id'     => $item->get_product_id(),
                        'product_name'   => $item->get_name(),
                        'file_url'       => $file_url,
                        'file_path'      => $item->get_meta( '_mi_imprenta_file_path' ),
                        'file_name'      => $item->get_meta( __( 'Nombre Original', 'mi-imprenta' ) ) ?: basename( $file_url ),
                        'format'         => $item->get_meta( __( 'Formato Nativo', 'mi-imprenta' ) ) ?: strtoupper( pathinfo( $file_url, PATHINFO_EXTENSION ) ),
                        'file_size'      => $item->get_meta( __( 'Peso', 'mi-imprenta' ) ) ?: 'Nativo',
                        'dimensions'     => $item->get_meta( __( 'Dimensiones Detectadas', 'mi-imprenta' ) ),
                        'item_id'        => $item_id,
                    );
                }
            }
        }
        return $designs;
    }

    /**
     * Busca un diseño específico por su item_id garantizando que pertenezca al usuario
     */
    public static function get_design_by_item_id( $item_id, $user_id = 0 ) {
        if ( ! $user_id ) {
            $user_id = get_current_user_id();
        }
        $designs = self::get_customer_saved_designs( $user_id );
        foreach ( $designs as $d ) {
            if ( (int) $d['item_id'] === (int) $item_id ) {
                return $d;
            }
        }
        return null;
    }

    /**
     * Renderiza el repositorio privado de diseños del cliente
     */
    public function render_customer_designs_page() {
        if ( ! is_user_logged_in() ) {
            echo '<p>' . esc_html__( 'Por favor inicia sesión para ver tus diseños.', 'mi-imprenta' ) . '</p>';
            return;
        }

        $user_id = get_current_user_id();
        $designs = self::get_customer_saved_designs( $user_id );
        $catalog_products = wc_get_products( array(
            'status' => 'publish',
            'limit'  => -1,
        ) );
        ?>
        <div class="mi-imprenta-my-designs-wrapper">
            <div class="my-designs-header">
                <h2>🖨️ Mi Nube de Diseños de Imprenta</h2>
                <p>Todos tus archivos originales están guardados en tu cuenta. Puedes descargarlos, reimprimirlos o <strong>usarlos en cualquier otro producto del catálogo</strong> con 1 solo clic sin tener que volver a subirlos.</p>
            </div>

            <?php if ( empty( $designs ) ) : ?>
                <div class="woocommerce-info" style="margin-top: 20px;">
                    Aún no tienes diseños subidos en tus pedidos anteriores. ¡Cuando realices tu primer pedido de imprenta aparecerán aquí para siempre!
                </div>
            <?php else : ?>
                <div class="my-designs-grid">
                    <?php foreach ( $designs as $d ) : 
                        $reorder_url = wp_nonce_url( add_query_arg( array(
                            'mi_reorder_design' => '1',
                            'product_id'        => $d['product_id'],
                            'item_id'           => $d['item_id'],
                            'order_id'          => $d['order_id'],
                        ), wc_get_cart_url() ), 'mi_reorder_nonce' );
                    ?>
                        <div class="my-design-card">
                            <div class="design-card-top">
                                <span class="format-badge format-<?php echo esc_attr( strtolower( $d['format'] ) ); ?>">
                                    <?php echo esc_html( $d['format'] ); ?>
                                </span>
                                <span class="design-date"><?php echo esc_html( $d['date'] ); ?></span>
                            </div>

                            <div class="design-card-body">
                                <strong class="design-filename" title="<?php echo esc_attr( $d['file_name'] ); ?>">
                                    📁 <?php echo esc_html( $d['file_name'] ); ?>
                                </strong>
                                <span class="design-product-label">Pedido original: <em><?php echo esc_html( $d['product_name'] ); ?> (#<?php echo esc_html( $d['order_number'] ); ?>)</em></span>
                                <span class="design-meta-details">Peso: <?php echo esc_html( $d['file_size'] ); ?></span>
                                <?php if ( ! empty( $d['dimensions'] ) ) : ?>
                                    <span class="design-meta-dimensions"><?php echo esc_html( $d['dimensions'] ); ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="design-card-actions">
                                <a href="<?php echo esc_url( $d['file_url'] ); ?>" download="<?php echo esc_attr( $d['file_name'] ); ?>" class="btn-design-download" title="Descargar archivo original">
                                    📥 Descargar
                                </a>
                                <a href="<?php echo esc_url( $reorder_url ); ?>" class="btn-design-reorder" title="Reimprimir el mismo producto">
                                    🔁 Mismo Producto
                                </a>
                                <button type="button" class="btn-design-use-other" data-item-id="<?php echo esc_attr( $d['item_id'] ); ?>" data-name="<?php echo esc_attr( $d['file_name'] ); ?>" title="Aplicar este logo o diseño a otro producto del catálogo">
                                    ✨ Usar en otro producto
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Modal para seleccionar otro producto del catálogo -->
                <div id="mi-modal-use-other" class="mi-designs-modal" style="display:none;">
                    <div class="mi-designs-modal-backdrop"></div>
                    <div class="mi-designs-modal-dialog">
                        <div class="mi-designs-modal-header">
                            <div>
                                <h3 style="margin: 0 0 4px; font-size: 18px; color: #0f172a; font-weight: 700;">✨ Usar diseño en otro producto</h3>
                                <span style="font-size: 13px; color: #0284c7; font-weight: 600;">Archivo: <span id="modal-design-title"></span></span>
                            </div>
                            <button type="button" class="mi-modal-close-btn">&times;</button>
                        </div>
                        <div class="mi-designs-modal-body">
                            <p style="margin: 0 0 16px; color: #475569; font-size: 13px;">
                                Elige el producto donde deseas aplicar tu diseño. El archivo quedará adjunto automáticamente sin tener que volver a buscarlo ni subirlo:
                            </p>
                            <div class="mi-modal-products-grid">
                                <?php foreach ( $catalog_products as $cp ) : ?>
                                    <div class="mi-modal-product-card">
                                        <div class="mi-modal-prod-img">
                                            <?php echo $cp->get_image( 'woocommerce_thumbnail' ); ?>
                                        </div>
                                        <div class="mi-modal-prod-info">
                                            <strong><?php echo esc_html( $cp->get_name() ); ?></strong>
                                            <span class="mi-modal-prod-price"><?php echo $cp->get_price_html(); ?></span>
                                        </div>
                                        <a href="<?php echo esc_url( $cp->get_permalink() ); ?>" class="btn-apply-to-prod" data-base-url="<?php echo esc_url( $cp->get_permalink() ); ?>">
                                            Elegir →
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <style>
        .mi-imprenta-my-designs-wrapper {
            margin-top: 15px;
        }
        .my-designs-header h2 {
            margin: 0 0 6px;
            font-size: 20px;
            color: #0f172a;
        }
        .my-designs-header p {
            color: #64748b;
            font-size: 14px;
            margin: 0 0 25px;
        }
        .my-designs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }
        .my-design-card {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 2px 5px rgba(0,0,0,0.03);
            transition: all 0.2s ease;
        }
        .my-design-card:hover {
            border-color: #0284c7;
            box-shadow: 0 6px 12px rgba(2, 132, 199, 0.08);
            transform: translateY(-2px);
        }
        .design-card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .format-badge {
            background: #0284c7;
            color: #fff;
            font-size: 11px;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .design-date {
            font-size: 11px;
            color: #94a3b8;
        }
        .design-card-body {
            margin-bottom: 16px;
        }
        .design-filename {
            display: block;
            font-size: 14px;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 4px;
        }
        .design-product-label {
            font-size: 12px;
            color: #475569;
            display: block;
            margin-bottom: 4px;
        }
        .design-meta-details, .design-meta-dimensions {
            font-size: 11px;
            color: #64748b;
            display: block;
        }
        .design-card-actions {
            display: flex;
            gap: 8px;
            border-top: 1px solid #f1f5f9;
            padding-top: 12px;
        }
        .btn-design-download {
            flex: 1;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            color: #334155;
            text-align: center;
            padding: 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
        }
        .btn-design-download:hover {
            background: #e2e8f0;
        }
        .btn-design-reorder {
            flex: 1;
            background: #0284c7;
            border: 1px solid #0284c7;
            color: #ffffff;
            text-align: center;
            padding: 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }
        .btn-design-reorder:hover {
            background: #0369a1;
            color: #ffffff;
        }
        .btn-design-use-other {
            flex: 1.2;
            background: #10b981;
            border: 1px solid #10b981;
            color: #ffffff;
            text-align: center;
            padding: 8px 6px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-design-use-other:hover {
            background: #059669;
        }

        /* Modal selector de producto */
        .mi-designs-modal {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            z-index: 999999;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .mi-designs-modal-backdrop {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(4px);
        }
        .mi-designs-modal-dialog {
            position: relative;
            background: #ffffff;
            border-radius: 12px;
            width: 92%;
            max-width: 680px;
            max-height: 85vh;
            overflow-y: auto;
            padding: 24px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.25);
            z-index: 2;
        }
        .mi-designs-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 1.5px solid #e2e8f0;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .mi-modal-close-btn {
            background: none;
            border: none;
            font-size: 26px;
            cursor: pointer;
            color: #64748b;
            line-height: 1;
            padding: 0 6px;
        }
        .mi-modal-close-btn:hover {
            color: #0f172a;
        }
        .mi-modal-products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 12px;
        }
        .mi-modal-product-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            border: 1.5px solid #e2e8f0;
            border-radius: 8px;
            background: #f8fafc;
            transition: all 0.2s;
        }
        .mi-modal-product-card:hover {
            border-color: #10b981;
            background: #ffffff;
            box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.1);
        }
        .mi-modal-prod-img img {
            width: 52px;
            height: 52px;
            object-fit: cover;
            border-radius: 6px;
        }
        .mi-modal-prod-info {
            flex: 1;
        }
        .mi-modal-prod-info strong {
            display: block;
            font-size: 13px;
            color: #1e293b;
            line-height: 1.3;
        }
        .mi-modal-prod-price {
            font-size: 12px;
            color: #15803d;
            font-weight: 700;
        }
        .btn-apply-to-prod {
            font-size: 12px !important;
            padding: 6px 12px !important;
            background: #10b981 !important;
            border: none !important;
            color: #ffffff !important;
            border-radius: 6px !important;
            white-space: nowrap;
            text-decoration: none !important;
            font-weight: 700 !important;
        }
        .btn-apply-to-prod:hover {
            background: #059669 !important;
            color: #ffffff !important;
        }
        </style>

        <script>
        jQuery(function($){
            $('.btn-design-use-other').on('click', function(e){
                e.preventDefault();
                var itemId   = $(this).data('item-id');
                var fileName = $(this).data('name');

                $('#modal-design-title').text(fileName);
                
                $('.btn-apply-to-prod').each(function(){
                    var base = $(this).data('base-url');
                    var sep = (base.indexOf('?') !== -1) ? '&' : '?';
                    $(this).attr('href', base + sep + 'use_saved_design=' + itemId);
                });

                $('#mi-modal-use-other').fadeIn(200);
            });

            $('.mi-modal-close-btn, .mi-designs-modal-backdrop').on('click', function(){
                $('#mi-modal-use-other').fadeOut(150);
            });
        });
        </script>
        <?php
    }

    /**
     * Agrega el producto al carrito reutilizando el archivo ya guardado en el servidor
     */
    public function handle_reorder_design() {
        if ( isset( $_GET['mi_reorder_design'] ) && wp_verify_nonce( $_GET['_wpnonce'], 'mi_reorder_nonce' ) ) {
            $product_id = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0;
            $order_id   = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
            $item_id    = isset( $_GET['item_id'] ) ? absint( $_GET['item_id'] ) : 0;

            if ( ! $product_id || ! $order_id ) return;

            $order = wc_get_order( $order_id );
            if ( ! $order ) return;

            $item = $order->get_item( $item_id );
            if ( ! $item ) return;

            $file_url   = $item->get_meta( __( 'Archivo de Diseño', 'mi-imprenta' ) );
            $file_name  = $item->get_meta( __( 'Nombre Original', 'mi-imprenta' ) );
            $format     = $item->get_meta( __( 'Formato Nativo', 'mi-imprenta' ) );
            $file_size  = $item->get_meta( __( 'Peso', 'mi-imprenta' ) );
            $dimensions = $item->get_meta( __( 'Dimensiones Detectadas', 'mi-imprenta' ) );

            $cart_item_data = array(
                'mi_imprenta_file' => array(
                    'original_name'   => $file_name,
                    'file_url'        => $file_url,
                    'file_ext'        => $format,
                    'file_size'       => $file_size,
                    'quality_note'    => 'Reimpresión desde Mi Nube de Diseños',
                    'dimensions_info' => $dimensions,
                ),
                'mi_imprenta_notes' => sprintf( __( 'Reimpresión solicitada del Pedido anterior #%s', 'mi-imprenta' ), $order->get_order_number() ),
            );

            WC()->cart->add_to_cart( $product_id, 1, 0, array(), $cart_item_data );
            wc_add_notice( sprintf( __( '✅ Se ha añadido "%s" al carrito reutilizando tu diseño guardado "%s".', 'mi-imprenta' ), $item->get_name(), $file_name ), 'success' );

            wp_safe_redirect( wc_get_cart_url() );
            exit;
        }
    }
}
