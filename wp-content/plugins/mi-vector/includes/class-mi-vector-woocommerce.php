<?php
/**
 * Integración de Mi Vector con WooCommerce
 *
 * @package Mi_Vector
 * @author Gerald Alberto
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Mi_Vector_WooCommerce {

    public function __construct() {
        // Pestaña o campos de configuración en el producto (Admin)
        add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_product_data_tab' ) );
        add_action( 'woocommerce_product_data_panels', array( $this, 'add_product_data_panel' ) );
        add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_data' ) );

        // Botón de personalización en la ficha de producto (Frontend)
        add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render_customize_button' ), 15 );
        add_action( 'wp_footer', array( $this, 'render_studio_modal' ) );

        // Manejo del carrito de WooCommerce
        add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_design_to_cart_item' ), 10, 3 );
        add_filter( 'woocommerce_get_item_data', array( $this, 'display_design_in_cart' ), 10, 2 );
        add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_design_to_order_item' ), 10, 4 );

        // Visualización del diseño en el panel de administración del pedido
        add_action( 'woocommerce_after_order_itemmeta', array( $this, 'render_admin_order_item_design' ), 10, 3 );
    }

    /**
     * Agrega la pestaña de Mi Vector en los datos del producto
     */
    public function add_product_data_tab( $tabs ) {
        $tabs['mi_vector'] = array(
            'label'    => __( '📐 Mi Vector (Diseñador)', 'mi-vector' ),
            'target'   => 'mi_vector_product_data',
            'class'    => array( 'show_if_simple', 'show_if_variable' ),
            'priority' => 75,
        );
        return $tabs;
    }

    /**
     * Panel de configuración de Mi Vector en el producto
     */
    public function add_product_data_panel() {
        global $post;
        $product_id = $post->ID;

        $enabled  = get_post_meta( $product_id, '_mi_vector_enabled', true );
        $width    = get_post_meta( $product_id, '_mi_vector_canvas_width_cm', true ) ?: '30';
        $height   = get_post_meta( $product_id, '_mi_vector_canvas_height_cm', true ) ?: '40';
        $mockup   = get_post_meta( $product_id, '_mi_vector_mockup_url', true ) ?: '';
        $btn_text = get_post_meta( $product_id, '_mi_vector_btn_text', true ) ?: __( '🎨 Diseñar en Mi Vector', 'mi-vector' );
        ?>
        <div id="mi_vector_product_data" class="panel woocommerce_options_panel">
            <div class="options_group">
                <p class="form-field" style="padding: 12px 20px; background: #e0e7ff; border-left: 4px solid #6366f1; margin: 15px 0 20px;">
                    <strong><?php esc_html_e( 'Estudio de Diseño Vectorial en Vivo (Mi Vector):', 'mi-vector' ); ?></strong><br>
                    <span style="font-size: 12px; color: #3730a3;">
                        Permite a tus clientes crear su propio diseño o logo vectorial directamente en la tienda antes de comprar.
                    </span>
                </p>

                <?php
                woocommerce_wp_checkbox( array(
                    'id'          => '_mi_vector_enabled',
                    'label'       => __( '¿Habilitar Diseñador?', 'mi-vector' ),
                    'description' => __( 'Activa el botón interactivo de diseño en la página de este producto.', 'mi-vector' ),
                    'desc_tip'    => true,
                    'value'       => $enabled,
                ) );

                woocommerce_wp_text_input( array(
                    'id'          => '_mi_vector_btn_text',
                    'label'       => __( 'Texto del Botón', 'mi-vector' ),
                    'placeholder' => __( '🎨 Diseñar en Mi Vector', 'mi-vector' ),
                    'description' => __( 'Texto mostrado en el botón junto al carrito.', 'mi-vector' ),
                    'desc_tip'    => true,
                    'value'       => $btn_text,
                ) );

                woocommerce_wp_text_input( array(
                    'id'          => '_mi_vector_canvas_width_cm',
                    'label'       => __( 'Ancho imprimible (cm)', 'mi-vector' ),
                    'description' => __( 'Medida horizontal real del área imprimible.', 'mi-vector' ),
                    'type'        => 'number',
                    'custom_attributes' => array( 'step' => 'any', 'min' => '1' ),
                    'value'       => $width,
                ) );

                woocommerce_wp_text_input( array(
                    'id'          => '_mi_vector_canvas_height_cm',
                    'label'       => __( 'Alto imprimible (cm)', 'mi-vector' ),
                    'description' => __( 'Medida vertical real del área imprimible.', 'mi-vector' ),
                    'type'        => 'number',
                    'custom_attributes' => array( 'step' => 'any', 'min' => '1' ),
                    'value'       => $height,
                ) );

                woocommerce_wp_text_input( array(
                    'id'          => '_mi_vector_mockup_url',
                    'label'       => __( 'URL Imagen Maqueta (Opcional)', 'mi-vector' ),
                    'placeholder' => 'https://.../franela-blanca.png',
                    'description' => __( 'Imagen PNG transparente de fondo sobre la que el cliente diseñará (ej. franela, taza, gorra, sticker).', 'mi-vector' ),
                    'desc_tip'    => true,
                    'value'       => $mockup,
                ) );
                ?>
            </div>
        </div>
        <?php
    }

    /**
     * Guarda la configuración del producto
     */
    public function save_product_data( $product_id ) {
        $enabled = isset( $_POST['_mi_vector_enabled'] ) ? 'yes' : 'no';
        update_post_meta( $product_id, '_mi_vector_enabled', $enabled );

        if ( isset( $_POST['_mi_vector_btn_text'] ) ) {
            update_post_meta( $product_id, '_mi_vector_btn_text', sanitize_text_field( wp_unslash( $_POST['_mi_vector_btn_text'] ) ) );
        }

        if ( isset( $_POST['_mi_vector_canvas_width_cm'] ) ) {
            update_post_meta( $product_id, '_mi_vector_canvas_width_cm', floatval( $_POST['_mi_vector_canvas_width_cm'] ) );
        }

        if ( isset( $_POST['_mi_vector_canvas_height_cm'] ) ) {
            update_post_meta( $product_id, '_mi_vector_canvas_height_cm', floatval( $_POST['_mi_vector_canvas_height_cm'] ) );
        }

        if ( isset( $_POST['_mi_vector_mockup_url'] ) ) {
            update_post_meta( $product_id, '_mi_vector_mockup_url', esc_url_raw( wp_unslash( $_POST['_mi_vector_mockup_url'] ) ) );
        }
    }

    /**
     * Renderiza el botón de diseño en la página del producto
     */
    public function render_customize_button() {
        global $product;
        if ( ! $product ) {
            $product = wc_get_product( get_the_ID() );
        }
        if ( ! $product || ! is_a( $product, 'WC_Product' ) ) return;

        $enabled = get_post_meta( $product->get_id(), '_mi_vector_enabled', true );
        if ( 'yes' !== $enabled ) return;

        $btn_text = get_post_meta( $product->get_id(), '_mi_vector_btn_text', true ) ?: __( '🎨 Diseñar en Mi Vector', 'mi-vector' );
        $w        = get_post_meta( $product->get_id(), '_mi_vector_canvas_width_cm', true ) ?: '30';
        $h        = get_post_meta( $product->get_id(), '_mi_vector_canvas_height_cm', true ) ?: '40';
        $mockup   = get_post_meta( $product->get_id(), '_mi_vector_mockup_url', true ) ?: '';

        // Si el cliente ya diseñó algo en esta sesión, ocultar o mostrar diseño adjunto
        ?>
        <div class="mi-vector-launch-wrapper" style="margin: 15px 0;">
            <button type="button" class="button alt btn-open-mi-vector" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>" data-product-name="<?php echo esc_attr( $product->get_name() ); ?>" data-width="<?php echo esc_attr( $w ); ?>" data-height="<?php echo esc_attr( $h ); ?>" data-mockup="<?php echo esc_url( $mockup ); ?>" style="background: #4f46e5; border-color: #4338ca; color: #ffffff; padding: 12px 24px; font-size: 15px; font-weight: 700; border-radius: 8px; width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer; transition: all 0.2s; box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2);">
                <span>🎨</span> <?php echo esc_html( $btn_text ); ?>
                <span style="font-size: 11px; background: rgba(255,255,255,0.2); padding: 2px 8px; border-radius: 12px; font-weight: normal;">
                    <?php echo esc_html( $w . '×' . $h . ' cm' ); ?>
                </span>
            </button>

            <!-- Campo oculto donde se inyecta el token del diseño vectorial generado -->
            <input type="hidden" name="mi_vector_design_token" id="mi_vector_design_token" value="">
            <input type="hidden" name="mi_vector_svg_url" id="mi_vector_svg_url" value="">
            <input type="hidden" name="mi_vector_preview_url" id="mi_vector_preview_url" value="">

            <div id="mi-vector-attached-preview" style="display: none; margin-top: 12px; background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px; padding: 10px; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <img id="mi-vector-badge-thumb" src="" style="width: 45px; height: 45px; object-fit: contain; border-radius: 4px; border: 1px solid #cbd5e1; background: #ffffff;">
                    <div>
                        <strong style="font-size: 13px; color: #166534; display: block;">✅ Diseño Vectorial Adjunto</strong>
                        <span style="font-size: 11px; color: #15803d;">Listo para agregar al carrito e imprimir</span>
                    </div>
                </div>
                <button type="button" class="btn-open-mi-vector" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>" data-product-name="<?php echo esc_attr( $product->get_name() ); ?>" data-width="<?php echo esc_attr( $w ); ?>" data-height="<?php echo esc_attr( $h ); ?>" data-mockup="<?php echo esc_url( $mockup ); ?>" style="background: #ffffff; border: 1px solid #86efac; color: #166534; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 4px; cursor: pointer;">
                    Editar
                </button>
            </div>
        </div>
        <?php
    }

    /**
     * Renderiza el modal del estudio interactivo en el footer
     */
    public function render_studio_modal() {
        if ( ! is_product() ) return;
        $product_id = get_the_ID();
        if ( ! $product_id || 'yes' !== get_post_meta( $product_id, '_mi_vector_enabled', true ) ) return;

        $fonts    = Mi_Vector_Admin::get_curated_fonts();
        $library  = Mi_Vector_API::get_elements_library();
        $lib_cats = $library['categories'];
        $lib_items = $library['items'];
        ?>
        <!-- MODAL ESTUDIO MI VECTOR (ESTILO ILLUSTRATOR MINIMALISTA) -->
        <div id="mi-vector-modal-overlay" style="display: none;">
            <div id="mi-vector-studio-app">

                <!-- BARRA SUPERIOR -->
                <header class="mv-topbar">
                    <div class="mv-topbar-left">
                        <span class="mv-logo">📐 Mi Vector</span>
                        <span class="mv-product-title" id="mv-current-product-name">Cargando...</span>
                        <span class="mv-dimensions-badge" id="mv-current-dimensions">30 × 40 cm</span>
                    </div>

                    <div class="mv-topbar-center">
                        <button type="button" class="mv-btn-icon" id="mv-btn-undo" title="Deshacer (Ctrl+Z)">↩️</button>
                        <button type="button" class="mv-btn-icon" id="mv-btn-redo" title="Rehacer (Ctrl+Y)">↪️</button>
                        <div class="mv-divider"></div>
                        <button type="button" class="mv-btn-icon" id="mv-btn-zoom-in" title="Acercar">🔍+</button>
                        <button type="button" class="mv-btn-icon" id="mv-btn-zoom-out" title="Alejar">🔍-</button>
                        <button type="button" class="mv-btn-icon" id="mv-btn-zoom-fit" title="Ajustar a pantalla">🔲</button>
                        <div class="mv-divider"></div>
                        <button type="button" class="mv-btn-icon" id="mv-btn-clear" title="Limpiar todo el lienzo">🗑️</button>
                    </div>

                    <div class="mv-topbar-right">
                        <button type="button" class="mv-btn-close" id="mv-btn-close-studio" title="Cerrar sin guardar">✖ Salir</button>
                        <button type="button" class="mv-btn-save-primary" id="mv-btn-save-design">
                            <span>✅ Guardar y Usar Diseño</span>
                        </button>
                    </div>
                </header>

                <!-- ÁREA PRINCIPAL: HERRAMIENTAS | LIENZO | PROPIEDADES -->
                <div class="mv-workspace">

                    <!-- BARRA DE HERRAMIENTAS (IZQUIERDA) -->
                    <aside class="mv-toolbar">
                        <button type="button" class="mv-tool-btn active" data-tool="select" title="Seleccionar y Mover (V)">
                            <span class="tool-icon">↖️</span>
                            <span class="tool-label">Mover</span>
                        </button>

                        <button type="button" class="mv-tool-btn" data-tool="text" title="Añadir Texto">
                            <span class="tool-icon">🔤</span>
                            <span class="tool-label">Texto</span>
                        </button>

                        <button type="button" class="mv-tool-btn" data-tool="elements" title="Biblioteca de Elementos y Vectores">
                            <span class="tool-icon">📚</span>
                            <span class="tool-label">Elementos</span>
                        </button>

                        <button type="button" class="mv-tool-btn" data-tool="shapes" title="Formas Vectoriales">
                            <span class="tool-icon">⬛</span>
                            <span class="tool-label">Formas</span>
                        </button>

                        <button type="button" class="mv-tool-btn" data-tool="upload" title="Subir Logo PNG">
                            <span class="tool-icon">🖼️</span>
                            <span class="tool-label">Subir Logo</span>
                        </button>

                        <button type="button" class="mv-tool-btn" data-tool="background" title="Color de Fondo">
                            <span class="tool-icon">🎨</span>
                            <span class="tool-label">Fondo</span>
                        </button>
                    </aside>

                    <!-- CAJÓN SECUNDARIO DE OPCIONES (SE ABRE SEGÚN LA HERRAMIENTA) -->
                    <div class="mv-drawer" id="mv-drawer">
                        
                        <!-- Panel Texto -->
                        <div class="mv-drawer-section" id="drawer-text" style="display: none;">
                            <h3>Añadir Texto Vectorial</h3>
                            <button type="button" class="mv-btn-block btn-add-heading">➕ Título Grande</button>
                            <button type="button" class="mv-btn-block btn-add-subheading" style="margin-top: 6px;">➕ Subtítulo</button>
                            <button type="button" class="mv-btn-block btn-add-paragraph" style="margin-top: 6px;">➕ Texto Normal</button>
                        </div>

                        <!-- Panel Biblioteca de Elementos Prediseñados -->
                        <div class="mv-drawer-section" id="drawer-elements" style="display: none;">
                            <h3>Biblioteca de Elementos</h3>
                            <div class="mv-elements-filters">
                                <select id="mv-element-cat-filter" class="mv-drawer-select">
                                    <option value="all">📁 Todas las categorías (<?php echo count( $lib_items ); ?>)</option>
                                    <?php foreach ( $lib_cats as $cat ) : ?>
                                        <option value="<?php echo esc_attr( $cat['slug'] ); ?>">
                                            <?php echo esc_html( $cat['label'] ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" id="mv-element-search" class="mv-drawer-input" placeholder="🔍 Buscar elemento...">
                            </div>

                            <div class="mv-elements-grid" id="mv-elements-grid">
                                <?php if ( ! empty( $lib_items ) ) : ?>
                                    <?php foreach ( $lib_items as $el ) : ?>
                                        <button type="button" class="mv-element-card" data-rel-path="<?php echo esc_attr( $el['rel_path'] ); ?>" data-category="<?php echo esc_attr( $el['category'] ); ?>" data-name="<?php echo esc_attr( strtolower( $el['name'] ) ); ?>" title="<?php echo esc_attr( $el['name'] ); ?>">
                                            <div class="mv-element-thumb">
                                                <img src="<?php echo esc_url( $el['url'] ); ?>" alt="<?php echo esc_attr( $el['name'] ); ?>" loading="lazy">
                                            </div>
                                            <span class="mv-element-title"><?php echo esc_html( $el['name'] ); ?></span>
                                        </button>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <p style="font-size: 12px; color: #94a3b8; grid-column: 1 / -1; text-align: center;">No hay elementos cargados.</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Panel Formas -->
                        <div class="mv-drawer-section" id="drawer-shapes" style="display: none;">
                            <h3>Formas Vectoriales</h3>
                            <div class="mv-shapes-grid">
                                <button type="button" class="mv-shape-btn" data-shape="rect">⬛ Rectángulo</button>
                                <button type="button" class="mv-shape-btn" data-shape="rounded_rect">🔲 Rectángulo Redondeado</button>
                                <button type="button" class="mv-shape-btn" data-shape="circle">⚪ Círculo / Elipse</button>
                                <button type="button" class="mv-shape-btn" data-shape="triangle">▲ Triángulo</button>
                                <button type="button" class="mv-shape-btn" data-shape="star">⭐ Estrella (5 puntas)</button>
                                <button type="button" class="mv-shape-btn" data-shape="line">➖ Línea de División</button>
                                <button type="button" class="mv-shape-btn" data-shape="arrow">➡️ Flecha</button>
                                <button type="button" class="mv-shape-btn" data-shape="heart">❤️ Corazón</button>
                                <button type="button" class="mv-shape-btn" data-shape="shield">🛡️ Escudo / Insignia</button>
                            </div>
                        </div>

                        <!-- Panel Subir Logo -->
                        <div class="mv-drawer-section" id="drawer-upload" style="display: none;">
                            <h3>Subir Logo o Imagen</h3>
                            <p style="font-size: 11.5px; color: #64748b; margin-top: 0;">Sube tu logo en PNG transparente o vector SVG para colocarlo en tu producto.</p>
                            
                            <div class="mv-upload-dropzone">
                                <input type="file" id="mv-logo-file-input" accept=".png,.jpg,.jpeg,.svg,.webp">
                                <span>📤</span>
                                <strong>Haz clic o arrastra tu logo</strong>
                                <small>PNG, SVG o JPG hasta 15MB</small>
                            </div>
                            <div id="mv-upload-status" style="margin-top: 8px; font-size: 11.5px; font-weight: 600;"></div>
                        </div>

                        <!-- Panel Fondo -->
                        <div class="mv-drawer-section" id="drawer-background" style="display: none;">
                            <h3>Color del Lienzo</h3>
                            <div class="mv-color-presets">
                                <span class="color-swatch bg-swatch" data-color="#ffffff" style="background:#ffffff; border:1px solid #cbd5e1;"></span>
                                <span class="color-swatch bg-swatch" data-color="#000000" style="background:#000000;"></span>
                                <span class="color-swatch bg-swatch" data-color="#1e293b" style="background:#1e293b;"></span>
                                <span class="color-swatch bg-swatch" data-color="#dc2626" style="background:#dc2626;"></span>
                                <span class="color-swatch bg-swatch" data-color="#2563eb" style="background:#2563eb;"></span>
                                <span class="color-swatch bg-swatch" data-color="#16a34a" style="background:#16a34a;"></span>
                                <span class="color-swatch bg-swatch" data-color="#eab308" style="background:#eab308;"></span>
                                <span class="color-swatch bg-swatch" data-color="transparent" style="background: repeating-conic-gradient(#cbd5e1 0% 25%, transparent 0% 50%) 50% / 10px 10px;" title="Transparente"></span>
                            </div>
                        </div>

                    </div>

                    <!-- ÁREA DEL LIENZO (CENTRO) -->
                    <main class="mv-canvas-area" id="mv-canvas-container">
                        <div class="mv-artboard-wrapper">
                            <!-- El Canvas HTML5 controlado por Fabric.js -->
                            <canvas id="mi-vector-canvas" width="600" height="600"></canvas>
                        </div>
                    </main>

                    <!-- PANEL DE PROPIEDADES DEL OBJETO SELECCIONADO (DERECHA) -->
                    <aside class="mv-properties-panel" id="mv-properties-panel">
                        <div class="mv-prop-header">
                            <span id="mv-selected-type-label">Propiedades</span>
                        </div>

                        <!-- Opciones de Texto -->
                        <div class="mv-prop-group prop-text-only" style="display: none;">
                            <label>Fuente:</label>
                            <select id="mv-font-family">
                                <?php foreach ( $fonts as $f ) : ?>
                                    <option value="<?php echo esc_attr( $f['family'] ); ?>" style="font-family: '<?php echo esc_attr( $f['family'] ); ?>';">
                                        <?php echo esc_html( $f['name'] ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 8px;">
                                <div>
                                    <label>Tamaño:</label>
                                    <input type="number" id="mv-font-size" value="40" min="8" max="200">
                                </div>
                                <div>
                                    <label>Estilo:</label>
                                    <div style="display: flex; gap: 4px;">
                                        <button type="button" class="mv-style-btn" id="mv-btn-bold" title="Negrita"><strong>B</strong></button>
                                        <button type="button" class="mv-style-btn" id="mv-btn-italic" title="Cursiva"><em>I</em></button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Opciones de Color (Relleno y Borde / Stroke) -->
                        <div class="mv-prop-group prop-color-group">
                            <label>Color de Relleno:</label>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input type="color" id="mv-fill-color" value="#000000" style="width: 36px; height: 32px; padding: 0; border: none; cursor: pointer; border-radius: 4px;">
                                <input type="text" id="mv-fill-color-hex" value="#000000" style="width: 80px; font-size: 12px; font-family: monospace;">
                            </div>

                            <label style="margin-top: 10px;">Borde / Trazo (Stroke):</label>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input type="color" id="mv-stroke-color" value="#000000" style="width: 36px; height: 32px; padding: 0; border: none; cursor: pointer; border-radius: 4px;">
                                <input type="number" id="mv-stroke-width" value="0" min="0" max="20" style="width: 60px; font-size: 12px;" placeholder="Grosor">
                            </div>
                        </div>

                        <!-- Opciones de Alineación y Capas -->
                        <div class="mv-prop-group">
                            <label>Alineación en Lienzo:</label>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 6px;">
                                <button type="button" class="mv-align-btn" id="mv-align-center-h">↔ Centrar H</button>
                                <button type="button" class="mv-align-btn" id="mv-align-center-v">↕ Centrar V</button>
                            </div>

                            <label style="margin-top: 10px;">Capas:</label>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 6px;">
                                <button type="button" class="mv-align-btn" id="mv-layer-up">Traer al frente</button>
                                <button type="button" class="mv-align-btn" id="mv-layer-down">Enviar atrás</button>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin-top: 8px;">
                                <button type="button" class="mv-align-btn" id="mv-obj-duplicate">📋 Duplicar</button>
                                <button type="button" class="mv-align-btn" id="mv-obj-delete" style="color: #dc2626; border-color: #fca5a5;">🗑️ Eliminar</button>
                            </div>
                        </div>

                        <div id="mv-empty-selection-note" style="color: #94a3b8; font-size: 12px; text-align: center; padding: 20px 0;">
                            Selecciona un objeto en el lienzo para ver y editar sus propiedades.
                        </div>
                    </aside>

                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Agrega el diseño al carrito de WooCommerce verificando el token en el servidor
     */
    public function add_design_to_cart_item( $cart_item_data, $product_id, $variation_id ) {
        if ( ! empty( $_POST['mi_vector_design_token'] ) ) {
            $raw_token = sanitize_text_field( wp_unslash( $_POST['mi_vector_design_token'] ) );
            $resolved  = Mi_Vector_API::resolve_design_by_token( $raw_token );

            if ( $resolved ) {
                $cart_item_data['mi_vector_token']       = $resolved['token'];
                $cart_item_data['mi_vector_svg_url']     = $resolved['svg_url'];
                $cart_item_data['mi_vector_preview_url'] = $resolved['preview_url'];
                $cart_item_data['unique_key']            = md5( $resolved['token'] . microtime() );
            }
        }
        return $cart_item_data;
    }

    /**
     * Muestra la miniatura y el enlace del vector en el carrito y checkout
     */
    public function display_design_in_cart( $item_data, $cart_item ) {
        if ( ! empty( $cart_item['mi_vector_svg_url'] ) ) {
            $preview = ! empty( $cart_item['mi_vector_preview_url'] ) ? $cart_item['mi_vector_preview_url'] : $cart_item['mi_vector_svg_url'];
            
            $item_data[] = array(
                'key'     => __( 'Diseño Personalizado', 'mi-vector' ),
                'value'   => sprintf( '<div style="margin-top: 4px;"><img src="%s" style="width: 55px; height: 55px; object-fit: contain; border-radius: 4px; border: 1px solid #cbd5e1; background: #ffffff; display: block; margin-bottom: 4px;"><span style="color: #4f46e5; font-size: 11px; font-weight: 700;">📐 Vector SVG Incluido</span></div>', esc_url( $preview ) ),
                'display' => '',
            );
        }
        return $item_data;
    }

    /**
     * Guarda el SVG y preview en el pedido definitivo
     */
    public function save_design_to_order_item( $item, $cart_item_key, $values, $order ) {
        if ( ! empty( $values['mi_vector_svg_url'] ) ) {
            $item->add_meta_data( '_mi_vector_token', $values['mi_vector_token'] );
            $item->add_meta_data( '_mi_vector_svg_url', $values['mi_vector_svg_url'] );
            $item->add_meta_data( '_mi_vector_preview_url', $values['mi_vector_preview_url'] );
        }
    }

    /**
     * Muestra el diseño y el botón de descarga en el pedido de WooCommerce (Admin)
     */
    public function render_admin_order_item_design( $item_id, $item, $order ) {
        $svg_url     = $item->get_meta( '_mi_vector_svg_url' );
        $preview_url = $item->get_meta( '_mi_vector_preview_url' );

        if ( ! $svg_url ) return;
        ?>
        <div class="mi-vector-order-box" style="margin-top: 8px; background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 6px; padding: 10px; display: inline-flex; align-items: center; gap: 12px;">
            <?php if ( $preview_url ) : ?>
                <a href="<?php echo esc_url( $svg_url ); ?>" target="_blank" title="Clic para ver SVG">
                    <img src="<?php echo esc_url( $preview_url ); ?>" alt="Diseño" style="width: 60px; height: 60px; object-fit: contain; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 4px;">
                </a>
            <?php endif; ?>
            <div>
                <strong style="display: block; font-size: 12.5px; color: #0f172a;">📐 Diseño Creado por el Cliente</strong>
                <span style="font-size: 11px; color: #16a34a; font-weight: 600;">Vector SVG Puro listo para Illustrator</span>
                <div style="margin-top: 5px;">
                    <a href="<?php echo esc_url( $svg_url ); ?>" download class="button button-small" style="background: #4f46e5; border-color: #4338ca; color: #ffffff; font-weight: 700;">
                        📥 Descargar Archivo SVG
                    </a>
                </div>
            </div>
        </div>
        <?php
    }
}
