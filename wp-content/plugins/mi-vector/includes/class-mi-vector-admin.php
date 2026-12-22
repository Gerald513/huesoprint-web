<?php
/**
 * Panel de Administración para Mi Vector
 *
 * @package Mi_Vector
 * @author Gerald Alberto
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Mi_Vector_Admin {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    }

    /**
     * Registra el menú principal de Mi Vector en WordPress
     */
    public function register_admin_menu() {
        add_menu_page(
            __( 'Mi Vector - Estudio de Diseño', 'mi-vector' ),
            __( 'Mi Vector', 'mi-vector' ),
            'manage_woocommerce',
            'mi-vector',
            array( $this, 'render_dashboard_page' ),
            'dashicons-art',
            57
        );

        add_submenu_page(
            'mi-vector',
            __( 'Panel General - Mi Vector', 'mi-vector' ),
            __( 'Panel General', 'mi-vector' ),
            'manage_woocommerce',
            'mi-vector',
            array( $this, 'render_dashboard_page' )
        );

        add_submenu_page(
            'mi-vector',
            __( 'Tipografías Vectoriales', 'mi-vector' ),
            __( 'Tipografías', 'mi-vector' ),
            'manage_woocommerce',
            'mi-vector-fonts',
            array( $this, 'render_fonts_page' )
        );

        add_submenu_page(
            'mi-vector',
            __( 'Biblioteca de Elementos y Formas', 'mi-vector' ),
            __( '📚 Biblioteca de Elementos', 'mi-vector' ),
            'manage_woocommerce',
            'mi-vector-shapes',
            array( $this, 'render_shapes_page' )
        );
    }

    /**
     * Registra ajustes del plugin
     */
    public function register_settings() {
        register_setting( 'mi_vector_settings_group', 'mi_vector_settings' );
    }

    public function enqueue_admin_assets( $hook ) {
        if ( strpos( $hook, 'mi-vector' ) !== false || 'post.php' === $hook || 'post-new.php' === $hook ) {
            wp_enqueue_style( 'mi-vector-admin-css', MI_VECTOR_URL . 'assets/css/mi-vector-admin.css', array(), MI_VECTOR_VERSION );
        }
    }

    /**
     * Renderiza la página del panel de control
     */
    public function render_dashboard_page() {
        $products_with_designer = wc_get_products( array(
            'limit'        => -1,
            'meta_key'     => '_mi_vector_enabled',
            'meta_value'   => 'yes',
        ) );
        ?>
        <div class="wrap mi-vector-admin-wrap">
            <div class="mi-vector-header-card">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <h1 style="margin: 0; font-size: 24px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 10px;">
                            <span style="font-size: 28px;">📐</span> Mi Vector <span style="font-size: 13px; background: #e0e7ff; color: #4338ca; padding: 2px 10px; border-radius: 12px; font-weight: 700;">v<?php echo MI_VECTOR_VERSION; ?></span>
                        </h1>
                        <p style="margin: 6px 0 0; color: #475569; font-size: 14px;">
                            Estudio de diseño vectorial limpio para imprenta. Diseña en el navegador y abre directamente en <strong>Adobe Illustrator o CorelDraw</strong> sin pérdida de calidad.
                        </p>
                    </div>
                    <div style="font-size: 13px; color: #64748b; background: #ffffff; padding: 8px 16px; border-radius: 8px; border: 1px solid #e2e8f0;">
                        Desarrollado por: <strong style="color: #6366f1;">Gerald Alberto</strong>
                    </div>
                </div>
            </div>

            <!-- Métricas rápidas -->
            <div class="mi-vector-stats-grid">
                <div class="mi-vector-stat-card">
                    <div class="stat-label">Productos con Diseñador Activo</div>
                    <div class="stat-value"><?php echo count( $products_with_designer ); ?></div>
                    <div class="stat-desc" style="color: #16a34a;">✔ Habilitados para personalización</div>
                </div>

                <div class="mi-vector-stat-card">
                    <div class="stat-label">Formato de Salida</div>
                    <div class="stat-value" style="font-size: 26px; color: #0284c7;">SVG Vectorial 1:1 (cm)</div>
                    <div class="stat-desc">Compatible con Illustrator, Corel y Plotters</div>
                </div>

                <div class="mi-vector-stat-card">
                    <div class="stat-label">Tipografías Listas</div>
                    <div class="stat-value" style="color: #8b5cf6;"><?php echo count( self::get_curated_fonts() ); ?> Fuentes</div>
                    <div class="stat-desc">Optimizadas para rotulación y corte</div>
                </div>
            </div>

            <!-- Listado de productos activos -->
            <div class="mi-vector-card">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                    <h2 style="margin: 0; font-size: 17px; font-weight: 700; color: #0f172a;">
                        🛍️ Productos que tienen Mi Vector habilitado
                    </h2>
                    <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>" class="button button-primary">
                        Gestionar Productos en WooCommerce
                    </a>
                </div>

                <?php if ( ! empty( $products_with_designer ) ) : ?>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th style="width: 70px;">Imagen</th>
                                <th>Nombre del Producto</th>
                                <th>Área Imprimible (cm)</th>
                                <th>Precio</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $products_with_designer as $prod ) : 
                                $w = get_post_meta( $prod->get_id(), '_mi_vector_canvas_width_cm', true ) ?: '30';
                                $h = get_post_meta( $prod->get_id(), '_mi_vector_canvas_height_cm', true ) ?: '40';
                            ?>
                                <tr>
                                    <td><?php echo $prod->get_image( array( 45, 45 ) ); ?></td>
                                    <td>
                                        <strong><a href="<?php echo esc_url( get_edit_post_link( $prod->get_id() ) ); ?>"><?php echo esc_html( $prod->get_name() ); ?></a></strong>
                                    </td>
                                    <td><code><?php echo esc_html( $w . ' cm × ' . $h . ' cm' ); ?></code></td>
                                    <td><?php echo $prod->get_price_html(); ?></td>
                                    <td>
                                        <a href="<?php echo esc_url( get_permalink( $prod->get_id() ) ); ?>" target="_blank" class="button button-small">
                                            👁️ Ver en Tienda
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else : ?>
                    <div style="background: #f8fafc; border: 1.5px dashed #cbd5e1; border-radius: 8px; padding: 30px; text-align: center;">
                        <span style="font-size: 36px; display: block; margin-bottom: 8px;">🎨</span>
                        <h3 style="margin: 0 0 6px; font-size: 16px; color: #1e293b;">Aún no has activado Mi Vector en ningún producto</h3>
                        <p style="margin: 0 0 16px; color: #64748b; font-size: 13.5px;">
                            Ve a cualquier producto en <strong>Productos > Todos los productos</strong> y activa la casilla <em>"Habilitar Diseñador Mi Vector"</em>.
                        </p>
                        <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>" class="button button-primary">
                            Ir a Productos
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Renderiza página de tipografías
     */
    public function render_fonts_page() {
        $fonts = Mi_Vector_Admin::get_curated_fonts();
        ?>
        <div class="wrap mi-vector-admin-wrap">
            <h1 style="font-size: 22px; font-weight: 800; color: #0f172a; margin-bottom: 8px;">
                🔤 Tipografías Vectoriales para Diseños
            </h1>
            <p style="color: #64748b; font-size: 14px; margin-bottom: 20px;">
                Fuentes tipográficas preconfiguradas que tus clientes pueden usar en el estudio. Al generar el SVG se convierten en curvas para que abran limpiamente en tu Illustrator o CorelDraw.
            </p>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
                <?php foreach ( $fonts as $font ) : ?>
                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 18px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                            <strong style="font-size: 14px; color: #0f172a;"><?php echo esc_html( $font['name'] ); ?></strong>
                            <span style="font-size: 11px; background: #f1f5f9; color: #475569; padding: 2px 8px; border-radius: 4px; font-weight: 600;">
                                <?php echo esc_html( $font['category'] ); ?>
                            </span>
                        </div>
                        <div style="font-family: '<?php echo esc_attr( $font['family'] ); ?>', sans-serif; font-size: 26px; color: #1e293b; padding: 15px 0; border-top: 1px dashed #e2e8f0; border-bottom: 1px dashed #e2e8f0; text-align: center; overflow: hidden; white-space: nowrap;">
                            Mi Vector <?php echo esc_html( date( 'Y' ) ); ?>
                        </div>
                        <div style="font-size: 11px; color: #94a3b8; margin-top: 8px;">
                            Google Fonts: <?php echo esc_html( $font['family'] ); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Renderiza página de Biblioteca de Elementos Prediseñados (por carpetas) y Formas
     */
    public function render_shapes_page() {
        $dirs    = Mi_Vector_API::get_storage_dirs();
        $library = Mi_Vector_API::get_elements_library();
        $cats    = $library['categories'];
        $items   = $library['items'];
        ?>
        <div class="wrap mi-vector-admin-wrap">
            <h1 style="font-size: 22px; font-weight: 800; color: #0f172a; margin-bottom: 8px;">
                📚 Biblioteca de Elementos y Vectores Prediseñados
            </h1>
            <p style="color: #64748b; font-size: 14px; margin-bottom: 18px;">
                Sube carpetas o archivos <code>.svg</code> y <code>.png</code> para que tus clientes los coloquen en sus productos con un solo clic.
            </p>

            <?php if ( isset( $_GET['uploaded'] ) ) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><strong><?php echo sprintf( esc_html__( '¡Se subieron %d elementos correctamente a la biblioteca!', 'mi-vector' ), absint( $_GET['uploaded'] ) ); ?></strong></p>
                </div>
            <?php endif; ?>

            <?php if ( isset( $_GET['deleted'] ) ) : ?>
                <div class="notice notice-info is-dismissible">
                    <p><strong><?php esc_html_e( 'Elemento eliminado de la biblioteca.', 'mi-vector' ); ?></strong></p>
                </div>
            <?php endif; ?>

            <!-- Tarjeta 1: Instrucción de carpeta directa + Subida en lote -->
            <div class="mi-vector-card" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px;">
                <div>
                    <h2 style="margin-top: 0; font-size: 16px; color: #0f172a;">📂 Opción 1: Pegar Carpetas Directamente (Rápido)</h2>
                    <p style="font-size: 13px; color: #475569; line-height: 1.5;">
                        Puedes copiar y pegar tus carpetas llenas de vectores <code>.svg</code> o imágenes <code>.png</code> directamente desde el Explorador de Windows en esta ruta:
                    </p>
                    <div style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 12px; font-family: monospace; font-size: 12px; color: #1e293b; word-break: break-all;">
                        <?php echo esc_html( str_replace( '/', '\\', $dirs['elements_path'] ) ); ?>
                    </div>
                    <p style="font-size: 12px; color: #64748b; margin-top: 8px;">
                        💡 <strong>Tip:</strong> Cada subcarpeta que crees adentro (ej. <code>deportes</code>, <code>cumpleanos</code>, <code>calaveras</code>, <code>frases</code>) aparecerá automáticamente como una <strong>Categoría</strong> en el estudio del cliente.
                    </p>
                </div>

                <div style="border-left: 1px solid #e2e8f0; padding-left: 24px;">
                    <h2 style="margin-top: 0; font-size: 16px; color: #0f172a;">📤 Opción 2: Subir Archivos desde Aquí</h2>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="mi_vector_upload_elements">
                        <?php wp_nonce_field( 'mi_vector_admin_elements', 'mi_vector_elements_nonce' ); ?>

                        <div style="margin-bottom: 12px;">
                            <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 4px;">
                                Nombre de la Categoría / Carpeta:
                            </label>
                            <input type="text" name="element_category" list="mv-existing-cats" value="general" placeholder="Ej: insignias, deportes, iconos..." required style="width: 100%; max-width: 320px;">
                            <datalist id="mv-existing-cats">
                                <?php foreach ( $cats as $c ) : ?>
                                    <option value="<?php echo esc_attr( $c['slug'] ); ?>"><?php echo esc_html( $c['label'] ); ?></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>

                        <div style="margin-bottom: 14px;">
                            <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 4px;">
                                Selecciona uno o varios archivos (.svg, .png, .webp):
                            </label>
                            <input type="file" name="element_files[]" multiple accept=".svg,.png,.webp,.jpg,.jpeg" required>
                        </div>

                        <button type="submit" class="button button-primary">
                            ➕ Subir a la Biblioteca
                        </button>
                    </form>
                </div>
            </div>

            <!-- Tarjeta 2: Galería de Elementos Activos por Categoría -->
            <div class="mi-vector-card">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                    <h2 style="margin: 0; font-size: 17px; color: #0f172a;">
                        🎨 Elementos Disponibles en el Estudio (<?php echo count( $items ); ?> archivos en <?php echo count( $cats ); ?> categorías)
                    </h2>
                </div>

                <?php if ( ! empty( $cats ) ) : ?>
                    <?php foreach ( $cats as $cat ) :
                        $cat_items = array_filter( $items, function( $it ) use ( $cat ) {
                            return $it['category'] === $cat['slug'];
                        } );
                        if ( empty( $cat_items ) ) continue;
                    ?>
                        <div style="margin-bottom: 24px;">
                            <h3 style="font-size: 14px; font-weight: 700; color: #334155; background: #f8fafc; padding: 8px 12px; border-left: 4px solid #6366f1; border-radius: 4px; margin: 0 0 12px;">
                                📁 <?php echo esc_html( $cat['label'] ); ?> <span style="font-weight: normal; color: #64748b; font-size: 12px;">(<?php echo count( $cat_items ); ?>)</span>
                            </h3>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 14px;">
                                <?php foreach ( $cat_items as $item ) :
                                    $del_url = wp_nonce_url(
                                        add_query_arg( array(
                                            'action'   => 'mi_vector_delete_element',
                                            'rel_path' => $item['rel_path'],
                                        ), admin_url( 'admin-post.php' ) ),
                                        'mi_vector_delete_element'
                                    );
                                ?>
                                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; text-align: center; position: relative; display: flex; flex-direction: column; justify-content: space-between;">
                                        <div style="height: 80px; display: flex; align-items: center; justify-content: center; background: #f8fafc; border-radius: 6px; padding: 8px; margin-bottom: 8px;">
                                            <img src="<?php echo esc_url( $item['url'] ); ?>" alt="<?php echo esc_attr( $item['name'] ); ?>" style="max-width: 100%; max-height: 64px; object-fit: contain;">
                                        </div>
                                        <div>
                                            <strong style="font-size: 12px; color: #1e293b; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo esc_attr( $item['name'] ); ?>">
                                                <?php echo esc_html( $item['name'] ); ?>
                                            </strong>
                                            <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 6px;">
                                                <span style="font-size: 10px; font-weight: 700; padding: 1px 6px; border-radius: 4px; background: <?php echo $item['is_svg'] ? '#dcfce7' : '#e0e7ff'; ?>; color: <?php echo $item['is_svg'] ? '#166534' : '#3730a3'; ?>;">
                                                    <?php echo $item['is_svg'] ? 'SVG' : 'PNG'; ?>
                                                </span>
                                                <a href="<?php echo esc_url( $del_url ); ?>" onclick="return confirm('¿Eliminar este elemento de la biblioteca?');" style="color: #ef4444; text-decoration: none; font-size: 11px; font-weight: 600;">
                                                    🗑️ Borrar
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else : ?>
                    <p style="color: #64748b;"><?php esc_html_e( 'No hay elementos en la biblioteca todavía.', 'mi-vector' ); ?></p>
                <?php endif; ?>
            </div>

            <!-- Tarjeta 3: Formas Geométricas Básicas Integradas -->
            <div class="mi-vector-card">
                <h2 style="margin: 0 0 12px; font-size: 16px; color: #0f172a;">
                    ⬛ Formas Geométricas Básicas (Integradas de serie)
                </h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px;">
                    <?php 
                    $shapes = array(
                        array( 'name' => 'Rectángulo', 'icon' => '⬛' ),
                        array( 'name' => 'Rect. Redondeado', 'icon' => '🔲' ),
                        array( 'name' => 'Círculo / Elipse', 'icon' => '⚪' ),
                        array( 'name' => 'Triángulo', 'icon' => '▲' ),
                        array( 'name' => 'Estrella (5 puntas)', 'icon' => '⭐' ),
                        array( 'name' => 'Línea de División', 'icon' => '➖' ),
                        array( 'name' => 'Flecha', 'icon' => '➡️' ),
                        array( 'name' => 'Corazón', 'icon' => '❤️' ),
                        array( 'name' => 'Escudo / Insignia', 'icon' => '🛡️' ),
                    );
                    foreach ( $shapes as $s ) : ?>
                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; text-align: center;">
                            <span style="font-size: 24px; display: block; margin-bottom: 4px;"><?php echo $s['icon']; ?></span>
                            <strong style="font-size: 12px; color: #1e293b;"><?php echo esc_html( $s['name'] ); ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Lista de fuentes predefinidas curadas para rotulación e imprenta
     */
    public static function get_curated_fonts() {
        return array(
            array( 'name' => 'Montserrat (Moderna)', 'family' => 'Montserrat', 'category' => 'Sans-serif' ),
            array( 'name' => 'Roboto (Limpia)', 'family' => 'Roboto', 'category' => 'Sans-serif' ),
            array( 'name' => 'Oswald (Condensada / Títulos)', 'family' => 'Oswald', 'category' => 'Sans-serif' ),
            array( 'name' => 'Bebas Neue (Impacto)', 'family' => 'Bebas Neue', 'category' => 'Display' ),
            array( 'name' => 'Playfair Display (Elegante)', 'family' => 'Playfair Display', 'category' => 'Serif' ),
            array( 'name' => 'Pacifico (Manuscrita Retro)', 'family' => 'Pacifico', 'category' => 'Script' ),
            array( 'name' => 'Anton (Titulares Gruesos)', 'family' => 'Anton', 'category' => 'Display' ),
            array( 'name' => 'Dancing Script (Cursiva)', 'family' => 'Dancing Script', 'category' => 'Script' ),
            array( 'name' => 'Righteous (Urbana)', 'family' => 'Righteous', 'category' => 'Display' ),
            array( 'name' => 'Lobster (Popular)', 'family' => 'Lobster', 'category' => 'Display' ),
            array( 'name' => 'Abril Fatface (Clásica Gruesa)', 'family' => 'Abril Fatface', 'category' => 'Display' ),
            array( 'name' => 'Cinzel (Romana / Lujo)', 'family' => 'Cinzel', 'category' => 'Serif' ),
        );
    }
}
