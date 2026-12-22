<?php
/**
 * Portal Frontend por Cargos - A Prueba de Idiotas
 *
 * @package A_Prueba_De_Idiotas
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class APDI_Portal {

    public function __construct() {
        add_shortcode( 'apdi_portal_taller', array( $this, 'render_portal_shortcode' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'woocommerce_single_product_summary', array( $this, 'render_quick_price_editor_on_product' ), 12 );
    }

    /**
     * Panel inline para modificar precio, oferta y unidad directamente desde la página del producto
     * (Visible únicamente para Encargada y Administrador).
     */
    public function render_quick_price_editor_on_product() {
        if ( ! APDI_Roles::can_manage_products() ) {
            return;
        }

        global $product;
        if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
            return;
        }

        $pid           = $product->get_id();
        $regular_price = $product->get_regular_price();
        $sale_price    = $product->get_sale_price();

        if ( $product->is_type( 'variable' ) ) {
            $regular_price = $product->get_variation_regular_price( 'min' );
            $sale_price    = $product->get_variation_sale_price( 'min' );
            if ( $sale_price === $regular_price ) {
                $sale_price = '';
            }
        }

        $price_unit = get_post_meta( $pid, '_mi_imprenta_price_unit', true );
        $min_qty    = absint( get_post_meta( $pid, '_mi_imprenta_min_qty', true ) );
        $quote_mode = ( 'yes' === get_post_meta( $pid, '_mi_imprenta_quote_mode', true ) );
        $req_art    = ( 'yes' === get_post_meta( $pid, '_mi_imprenta_upload_required', true ) );
        $nonce      = wp_create_nonce( 'apdi_portal_nonce' );
        ?>
        <div id="apdi-quick-price-box" style="margin: 8px 0 16px;">
            <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
                <a href="<?php echo esc_url( admin_url( 'post.php?post=' . $pid . '&action=edit' ) ); ?>" style="display: inline-flex; align-items: center; gap: 6px; background: #111111; color: #ffffff; border-radius: 999px; padding: 6px 14px; font-size: 12px; font-weight: 700; text-decoration: none;">
                    <span>✏️</span>
                    <span>Editar Producto</span>
                </a>
                <button type="button" id="apdi-qp-toggle-btn" title="Modificar precio, oferta, unidad o mínimo" onclick="var b=document.getElementById('apdi-qp-body'); b.style.display=(b.style.display==='none'?'block':'none');" style="display: inline-flex; align-items: center; gap: 6px; background: #ffffff; border: 1.5px solid #cbd5e1; color: #111111; border-radius: 999px; padding: 5px 14px; font-size: 12px; font-weight: 700; cursor: pointer; box-shadow: 0 2px 6px rgba(0,0,0,0.06);">
                    <span>💲</span>
                    <span>Precio / Oferta</span>
                </button>
            </div>

            <div id="apdi-qp-body" style="display: none; margin-top: 10px; background: #ffffff; border: 1.5px solid #111111; border-radius: 10px; padding: 14px 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.08);">
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; margin-bottom: 10px;">
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #334155; margin-bottom: 3px;">Precio Normal (RD$)</label>
                        <input type="number" step="0.01" id="apdi-qp-regular" value="<?php echo esc_attr( $regular_price ); ?>" style="width: 100%; padding: 6px 8px; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 13px;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #334155; margin-bottom: 3px;">Oferta del Mes (RD$)</label>
                        <input type="number" step="0.01" id="apdi-qp-sale" value="<?php echo esc_attr( $sale_price ); ?>" placeholder="Vacío = sin oferta" style="width: 100%; padding: 6px 8px; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 13px;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #334155; margin-bottom: 3px;">Unidad</label>
                        <input type="text" id="apdi-qp-unit" value="<?php echo esc_attr( $price_unit ); ?>" placeholder="la yarda / el pie²" style="width: 100%; padding: 6px 8px; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 13px;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #334155; margin-bottom: 3px;">Cantidad Mínima</label>
                        <input type="number" min="1" step="1" id="apdi-qp-min-qty" value="<?php echo esc_attr( $min_qty > 1 ? $min_qty : '' ); ?>" placeholder="Ej: 50 (1 = sin mínimo)" style="width: 100%; padding: 6px 8px; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 13px;">
                    </div>
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 14px; font-size: 12px; color: #334155; margin-bottom: 10px;">
                    <label><input type="checkbox" id="apdi-qp-quote" <?php checked( $quote_mode ); ?>> Modo Cotización (RD$0 al pagar)</label>
                    <label><input type="checkbox" id="apdi-qp-req-art" <?php checked( $req_art ); ?>> Exigir subir imagen/diseño</label>
                </div>

                <button type="button" id="apdi-qp-save-btn" style="background: #e30613; color: #ffffff; border: none; border-radius: 6px; padding: 8px 14px; font-size: 12.5px; font-weight: 700; cursor: pointer;">
                    💾 Guardar cambios
                </button>
                <span id="apdi-qp-status" style="margin-left: 8px; font-size: 12px; font-weight: 700;"></span>
            </div>
        </div>

        <script>
        (function() {
            var btn = document.getElementById('apdi-qp-save-btn');
            if (!btn) return;
            btn.addEventListener('click', function() {
                var statusEl = document.getElementById('apdi-qp-status');
                btn.disabled = true;
                statusEl.textContent = 'Guardando...';

                var fd = new FormData();
                fd.append('action', 'apdi_save_product');
                fd.append('nonce', '<?php echo esc_js( $nonce ); ?>');
                fd.append('product_id', '<?php echo esc_js( $pid ); ?>');
                fd.append('quick_price_only', '1');
                fd.append('regular_price', document.getElementById('apdi-qp-regular').value);
                fd.append('sale_price', document.getElementById('apdi-qp-sale').value);
                fd.append('price_unit', document.getElementById('apdi-qp-unit').value);
                fd.append('min_qty', document.getElementById('apdi-qp-min-qty').value);
                fd.append('quote_mode', document.getElementById('apdi-qp-quote').checked ? '1' : '0');
                fd.append('require_art', document.getElementById('apdi-qp-req-art').checked ? '1' : '0');

                fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin'
                })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res.success) {
                        statusEl.style.color = '#16a34a';
                        statusEl.textContent = '✅ ¡Guardado! Recargando...';
                        location.reload();
                    } else {
                        statusEl.style.color = '#dc2626';
                        statusEl.textContent = (res.data && res.data.message) ? res.data.message : 'Error al guardar';
                        btn.disabled = false;
                    }
                })
                .catch(function() {
                    statusEl.style.color = '#dc2626';
                    statusEl.textContent = 'Error de conexión';
                    btn.disabled = false;
                });
            });
        })();
        </script>
        <?php
    }

    public static function get_portal_url() {
        $page = get_page_by_path( 'gestion-taller', OBJECT, 'page' );
        return $page ? get_permalink( $page->ID ) : home_url( '/gestion-taller/' );
    }

    public function enqueue_assets() {
        if ( ! is_page( 'gestion-taller' ) ) {
            return;
        }

        wp_enqueue_style( 'apdi-portal-css', APDI_URL . 'assets/css/apdi-portal.css', array(), APDI_VERSION );
        wp_enqueue_script( 'apdi-portal-js', APDI_URL . 'assets/js/apdi-portal.js', array( 'jquery' ), APDI_VERSION, true );
        wp_localize_script( 'apdi-portal-js', 'apdiPortalData', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'apdi_portal_nonce' ),
        ) );
    }

    public function render_portal_shortcode() {
        ob_start();

        if ( ! is_user_logged_in() ) {
            $this->render_login_box();
            return ob_get_clean();
        }

        $role = APDI_Roles::get_user_staff_role();
        if ( '' === $role ) {
            ?>
            <div class="apdi-card" style="max-width: 540px; margin: 40px auto; text-align: center;">
                <h2>🔒 Acceso Restringido</h2>
                <p>Esta área es exclusiva para el personal del taller (**Encargada, Producción y Caja**).</p>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="apdi-btn apdi-btn-dark">Volver a la Tienda</a>
            </div>
            <?php
            return ob_get_clean();
        }

        $user = wp_get_current_user();
        $can_products = APDI_Roles::can_manage_products();
        $can_staff    = APDI_Roles::can_manage_staff();
        $can_quote    = APDI_Roles::can_quote_orders();
        $can_pay      = APDI_Roles::can_approve_payments();
        $can_prod     = APDI_Roles::can_update_production();
        ?>
        <div class="apdi-portal-wrap">
            <!-- Cabecera del Portal -->
            <div class="apdi-portal-header">
                <div>
                    <span class="apdi-role-pill"><?php echo esc_html( APDI_Roles::get_role_label( $role ) ); ?></span>
                    <h2 style="margin: 6px 0 0;">Hola, <?php echo esc_html( $user->display_name ); ?></h2>
                </div>
                <div class="apdi-header-right">
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="apdi-btn apdi-btn-outline">🛍️ Ver Tienda</a>
                    <a href="<?php echo esc_url( wp_logout_url( self::get_portal_url() ) ); ?>" class="apdi-btn apdi-btn-danger">Salir</a>
                </div>
            </div>

            <!-- Pestañas de Navegación -->
            <div class="apdi-tabs">
                <button type="button" class="apdi-tab-btn active" data-tab="orders">📋 Pedidos y Cotizaciones</button>
                <?php if ( $can_products ) : ?>
                    <button type="button" class="apdi-tab-btn" data-tab="products">🛍️ Productos y Ofertas</button>
                <?php endif; ?>
                <?php if ( $can_staff ) : ?>
                    <button type="button" class="apdi-tab-btn" data-tab="staff">👥 Equipo / Empleados</button>
                <?php endif; ?>
            </div>

            <!-- TAB 1: PEDIDOS Y COTIZACIONES -->
            <div class="apdi-tab-panel active" id="apdi-tab-orders">
                <?php $this->render_orders_section( $role, $can_quote, $can_pay, $can_prod ); ?>
            </div>

            <!-- TAB 2: PRODUCTOS Y OFERTAS (SOLO ENCARGADA / ADMIN) -->
            <?php if ( $can_products ) : ?>
            <div class="apdi-tab-panel" id="apdi-tab-products">
                <?php $this->render_products_section(); ?>
            </div>
            <?php endif; ?>

            <!-- TAB 3: EMPLEADOS (SOLO ENCARGADA / ADMIN) -->
            <?php if ( $can_staff ) : ?>
            <div class="apdi-tab-panel" id="apdi-tab-staff">
                <?php $this->render_staff_section( $role ); ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    private function render_login_box() {
        ?>
        <div class="apdi-login-card">
            <div style="text-align: center; margin-bottom: 18px;">
                <span class="apdi-role-pill">🛡️ Portal Seguro del Taller</span>
                <h2 style="margin: 10px 0 4px;">Acceso de Personal</h2>
                <p style="font-size: 13.5px; color: #64748b; margin: 0;">Inicia sesión con tu cuenta de Encargada, Producción o Caja.</p>
            </div>
            <?php
            wp_login_form( array(
                'redirect'       => self::get_portal_url(),
                'label_username' => __( 'Usuario o Correo', 'a-prueba-de-idiotas' ),
                'label_password' => __( 'Contraseña', 'a-prueba-de-idiotas' ),
                'label_remember' => __( 'Mantener sesión activa', 'a-prueba-de-idiotas' ),
                'label_log_in'   => __( 'Entrar al Portal →', 'a-prueba-de-idiotas' ),
            ) );
            ?>
        </div>
        <?php
    }

    private function render_orders_section( $role, $can_quote, $can_pay, $can_prod ) {
        $orders = wc_get_orders( array(
            'limit'   => 25,
            'orderby' => 'date',
            'order'   => 'DESC',
        ) );

        if ( empty( $orders ) ) {
            echo '<div class="apdi-card"><p>No hay pedidos registrados todavía.</p></div>';
            return;
        }
        ?>
        <div style="margin-bottom: 14px;">
            <input type="search" id="apdi-order-search" placeholder="🔍 Buscar pedido por #número, cliente o producto..." style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 13.5px; background: #ffffff;">
        </div>
        <div class="apdi-orders-list" id="apdi-orders-list">
            <?php foreach ( $orders as $order ) :
                $oid         = $order->get_id();
                $status      = $order->get_status();
                $status_name = wc_get_order_status_name( $status );
                $receipt_url = $order->get_meta( '_mi_pago_receipt_url' );
                $is_quote    = ( 'yes' === $order->get_meta( '_mi_imprenta_is_quote_order' ) );
                $search_blob = strtolower( $order->get_order_number() . ' ' . $order->get_formatted_billing_full_name() . ' ' . $status_name );
            ?>
                <div class="apdi-order-card" data-search="<?php echo esc_attr( $search_blob ); ?>">
                    <div class="apdi-order-top">
                        <div>
                            <strong>Pedido #<?php echo esc_html( $order->get_order_number() ); ?></strong>
                            <span class="apdi-muted">• <?php echo esc_html( $order->get_formatted_billing_full_name() ?: 'Cliente Web' ); ?></span>
                            <span class="apdi-muted">• <?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span class="apdi-status-badge status-<?php echo esc_attr( $status ); ?>">
                                <?php echo esc_html( $status_name ); ?>
                            </span>
                            <strong style="font-size: 16px; color: #e30613;">
                                <?php echo wp_kses_post( $order->get_formatted_order_total() ); ?>
                            </strong>
                        </div>
                    </div>

                    <!-- Artículos y enlaces de descarga de artes -->
                    <div class="apdi-order-items">
                        <?php foreach ( $order->get_items() as $item ) :
                            $svg_url = $item->get_meta( '_mi_vector_svg_url' );
                            $art_url = $item->get_meta( '_mi_imprenta_artwork_url' );
                        ?>
                            <div class="apdi-order-item-row">
                                <span>📦 <strong><?php echo esc_html( $item->get_name() ); ?></strong> × <?php echo esc_html( $item->get_quantity() ); ?></span>
                                <div class="apdi-item-files">
                                    <?php if ( $svg_url ) : ?>
                                        <a href="<?php echo esc_url( $svg_url ); ?>" download class="apdi-file-btn">📐 Descargar SVG (Mi Vector)</a>
                                    <?php endif; ?>
                                    <?php if ( $art_url ) : ?>
                                        <a href="<?php echo esc_url( $art_url ); ?>" download class="apdi-file-btn">📎 Descargar Arte Subido</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Acciones permitidas según Cargo -->
                    <div class="apdi-order-actions">
                        <?php if ( $can_quote && in_array( $status, array( 'imprenta-recibido', 'pending', 'on-hold' ), true ) && ( $is_quote || floatval( $order->get_total() ) <= 0 ) ) : ?>
                            <div class="apdi-quote-inline">
                                <input type="number" step="0.01" class="apdi-quote-price-input" placeholder="Total RD$" value="<?php echo esc_attr( $order->get_total() > 0 ? $order->get_total() : '' ); ?>">
                                <input type="text" class="apdi-quote-notes-input" placeholder="Nota / medidas (opcional)">
                                <button type="button" class="apdi-btn apdi-btn-primary apdi-btn-set-quote" data-order-id="<?php echo esc_attr( $oid ); ?>">
                                    💰 Fijar Precio y Aprobar
                                </button>
                            </div>
                        <?php endif; ?>

                        <?php if ( $can_pay && $receipt_url && in_array( $status, array( 'on-hold', 'pending', 'imprenta-aprobado' ), true ) ) : ?>
                            <a href="<?php echo esc_url( $receipt_url ); ?>" target="_blank" class="apdi-btn apdi-btn-outline">🧾 Ver Comprobante</a>
                            <button type="button" class="apdi-btn apdi-btn-success apdi-btn-approve-pay" data-order-id="<?php echo esc_attr( $oid ); ?>">
                                ✅ Aprobar Transferencia
                            </button>
                        <?php endif; ?>

                        <?php if ( $can_quote ) : ?>
                            <a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>" class="apdi-btn apdi-btn-outline" style="margin-left: auto;">
                                ✏️ Editar Pedido
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }

    private function render_products_section() {
        $products = wc_get_products( array(
            'limit'  => -1,
            'status' => array( 'publish', 'draft' ),
            'orderby'=> 'date',
            'order'  => 'DESC',
        ) );
        ?>
        <div class="apdi-card" style="margin-bottom: 20px;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                <div>
                    <h3 style="margin: 0;">🛍️ Editor Rápido de Productos (Sin entrar a wp-admin)</h3>
                    <p class="apdi-muted" style="margin: 4px 0 0;">Crea o edita precios, unidades y ofertas del mes de forma segura.</p>
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>" class="apdi-btn apdi-btn-primary">➕ Crear Producto</a>
                    <button type="button" class="apdi-btn apdi-btn-outline" id="apdi-btn-new-product">⚡ Creación Rápida</button>
                </div>
            </div>

            <form id="apdi-product-form" style="display: none; margin-top: 20px; border-top: 1px solid #e2e8f0; padding-top: 20px;">
                <input type="hidden" name="product_id" id="apdi-prod-id" value="0">
                <div class="apdi-form-grid">
                    <div>
                        <label>Nombre del Producto / Servicio *</label>
                        <input type="text" id="apdi-prod-name" required placeholder="Ej: Impresión DTF Textil">
                    </div>
                    <div>
                        <label>Precio Normal (RD$)</label>
                        <input type="number" step="0.01" id="apdi-prod-regular" placeholder="450">
                    </div>
                    <div>
                        <label>Oferta del Mes (RD$ - dejar vacío si no aplica)</label>
                        <input type="number" step="0.01" id="apdi-prod-sale" placeholder="350">
                    </div>
                    <div>
                        <label>Unidad después del precio</label>
                        <input type="text" id="apdi-prod-unit" placeholder="Ej: la yarda, el pie², el pliego">
                    </div>
                    <div>
                        <label>Estado en Tienda</label>
                        <select id="apdi-prod-status">
                            <option value="publish">Publicado (Visible)</option>
                            <option value="draft">Borrador (Oculto)</option>
                        </select>
                    </div>
                    <div>
                        <label>Descripción corta</label>
                        <input type="text" id="apdi-prod-desc" placeholder="Breve descripción para el cliente...">
                    </div>
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 18px; margin: 16px 0;">
                    <label><input type="checkbox" id="apdi-prod-quote" checked> 📋 Modo Cotización (cobra RD$0 hasta revisar arte)</label>
                    <label><input type="checkbox" id="apdi-prod-require-art" checked> 📎 Exigir subir imagen o diseño obligatorio</label>
                    <label><input type="checkbox" id="apdi-prod-vector"> 📐 Habilitar diseñador Mi Vector</label>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="apdi-btn apdi-btn-primary">💾 Guardar Producto</button>
                    <button type="button" class="apdi-btn apdi-btn-outline" id="apdi-btn-cancel-product">Cancelar</button>
                </div>
            </form>
        </div>

        <div class="apdi-card" style="overflow-x: auto;">
            <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; align-items: center;">
                <input type="search" id="apdi-product-search" placeholder="🔍 Buscar producto por nombre..." style="flex: 1; min-width: 220px; padding: 9px 12px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 13.5px;">
                <select id="apdi-product-filter" style="padding: 9px 12px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 13px; font-weight: 600;">
                    <option value="all">Todos los productos</option>
                    <option value="publish">🟢 Solo Publicados</option>
                    <option value="sale">🔥 Solo Ofertas del Mes</option>
                    <option value="draft">⚪ Solo Borradores</option>
                </select>
            </div>
            <table class="apdi-table" id="apdi-products-table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Precio Normal</th>
                        <th>Oferta</th>
                        <th>Unidad</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $products as $p ) :
                        $pid     = $p->get_id();
                        $unit    = get_post_meta( $pid, '_mi_imprenta_price_unit', true );
                        $quote   = ( 'yes' === get_post_meta( $pid, '_mi_imprenta_quote_mode', true ) );
                        $req_art = ( 'yes' === get_post_meta( $pid, '_mi_imprenta_upload_required', true ) );
                        $vector  = ( 'yes' === get_post_meta( $pid, '_mi_vector_enabled', true ) );
                        $is_sale = $p->is_on_sale() ? '1' : '0';
                    ?>
                        <tr class="apdi-prod-row" data-name="<?php echo esc_attr( strtolower( $p->get_name() ) ); ?>" data-status="<?php echo esc_attr( $p->get_status() ); ?>" data-sale="<?php echo esc_attr( $is_sale ); ?>">
                            <td><strong><?php echo esc_html( $p->get_name() ); ?></strong></td>
                            <td><?php echo $p->get_regular_price() !== '' ? 'RD$' . esc_html( $p->get_regular_price() ) : '—'; ?></td>
                            <td><?php echo $p->get_sale_price() !== '' ? '<strong style="color:#e30613;">RD$' . esc_html( $p->get_sale_price() ) . '</strong>' : '—'; ?></td>
                            <td><?php echo $unit ? esc_html( '/ ' . $unit ) : '—'; ?></td>
                            <td><?php echo 'publish' === $p->get_status() ? '🟢 Publicado' : '⚪ Borrador'; ?></td>
                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <a href="<?php echo esc_url( admin_url( 'post.php?post=' . $pid . '&action=edit' ) ); ?>" class="apdi-btn apdi-btn-dark">
                                        ✏️ Editar
                                    </a>
                                    <button type="button"
                                        class="apdi-btn apdi-btn-outline apdi-btn-edit-prod"
                                        data-id="<?php echo esc_attr( $pid ); ?>"
                                        data-name="<?php echo esc_attr( $p->get_name() ); ?>"
                                        data-regular="<?php echo esc_attr( $p->get_regular_price() ); ?>"
                                        data-sale="<?php echo esc_attr( $p->get_sale_price() ); ?>"
                                        data-unit="<?php echo esc_attr( $unit ); ?>"
                                        data-status="<?php echo esc_attr( $p->get_status() ); ?>"
                                        data-desc="<?php echo esc_attr( wp_strip_all_tags( $p->get_short_description() ) ); ?>"
                                        data-quote="<?php echo $quote ? '1' : '0'; ?>"
                                        data-req-art="<?php echo $req_art ? '1' : '0'; ?>"
                                        data-vector="<?php echo $vector ? '1' : '0'; ?>">
                                        💲 Precio
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    private function render_staff_section( $current_role ) {
        $staff_users = get_users( array(
            'role__in' => array( APDI_Roles::ROLE_ENCARGADA, APDI_Roles::ROLE_PRODUCCION, APDI_Roles::ROLE_CAJA ),
        ) );
        ?>
        <div class="apdi-card" style="margin-bottom: 20px;">
            <h3 style="margin-top: 0;">➕ Crear Cuenta de Empleado</h3>
            <form id="apdi-staff-form" class="apdi-form-grid">
                <div>
                    <label>Nombre completo *</label>
                    <input type="text" id="apdi-staff-name" required placeholder="Ej: María Pérez">
                </div>
                <div>
                    <label>Usuario de acceso *</label>
                    <input type="text" id="apdi-staff-user" required placeholder="Ej: maria_taller">
                </div>
                <div>
                    <label>Correo electrónico *</label>
                    <input type="email" id="apdi-staff-email" required placeholder="maria@huesoprint.local">
                </div>
                <div>
                    <label>Contraseña (mín. 6 caracteres) *</label>
                    <input type="password" id="apdi-staff-pass" required minlength="6" placeholder="••••••••">
                </div>
                <div>
                    <label>Cargo asignado *</label>
                    <select id="apdi-staff-role">
                        <option value="<?php echo esc_attr( APDI_Roles::ROLE_PRODUCCION ); ?>">🖨️ Producción / Impresor</option>
                        <option value="<?php echo esc_attr( APDI_Roles::ROLE_CAJA ); ?>">💳 Caja / Recepción</option>
                        <?php if ( 'admin' === $current_role ) : ?>
                            <option value="<?php echo esc_attr( APDI_Roles::ROLE_ENCARGADA ); ?>">📋 Encargada de Taller</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div style="display: flex; align-items: flex-end;">
                    <button type="submit" class="apdi-btn apdi-btn-primary" style="width: 100%;">Crear Empleado</button>
                </div>
            </form>
        </div>

        <div class="apdi-card">
            <h3 style="margin-top: 0;">👥 Personal Activo del Taller</h3>
            <?php if ( ! empty( $staff_users ) ) : ?>
                <table class="apdi-table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Usuario</th>
                            <th>Cargo</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $staff_users as $u ) :
                            $u_role = APDI_Roles::get_user_staff_role( $u->ID );
                        ?>
                            <tr>
                                <td><strong><?php echo esc_html( $u->display_name ); ?></strong></td>
                                <td><code><?php echo esc_html( $u->user_login ); ?></code></td>
                                <td><?php echo esc_html( APDI_Roles::get_role_label( $u_role ) ); ?></td>
                                <td>
                                    <?php if ( $u->ID !== get_current_user_id() ) : ?>
                                        <button type="button" class="apdi-btn apdi-btn-danger apdi-btn-toggle-staff" data-user-id="<?php echo esc_attr( $u->ID ); ?>" data-state="disable">
                                            🚫 Desactivar Acceso
                                        </button>
                                    <?php else : ?>
                                        <span class="apdi-muted">(Tu cuenta)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p class="apdi-muted">Aún no has creado empleados de Producción o Caja.</p>
            <?php endif; ?>
        </div>
        <?php
    }
}
