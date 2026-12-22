<?php
/**
 * Plugin Name: Mi Vector
 * Plugin URI: https://geraldalberto.com/mi-vector
 * Description: Estudio de diseño y creación de logos vectoriales limpio para imprenta. Diseña en el navegador y abre directamente en Adobe Illustrator o CorelDraw con salida SVG pura.
 * Version: 1.0.0
 * Author: Gerald Alberto
 * Author URI: https://geraldalberto.com
 * Text Domain: mi-vector
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 9.0
 *
 * @package Mi_Vector
 * @author Gerald Alberto
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Constantes globales de Mi Vector
define( 'MI_VECTOR_VERSION', '1.0.0' );
define( 'MI_VECTOR_FILE', __FILE__ );
define( 'MI_VECTOR_PATH', plugin_dir_path( __FILE__ ) );
define( 'MI_VECTOR_URL', plugin_dir_url( __FILE__ ) );

/**
 * Clase principal del plugin Mi Vector
 */
final class Mi_Vector_Plugin {

    private static $instance = null;

    public static function get_instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Inicializar cuando los plugins estén cargados
        add_action( 'plugins_loaded', array( $this, 'init_plugin' ) );
        // Registrar enlaces de acción del plugin
        add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_action_links' ) );
        // Encolar assets de frontend
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
        // Activation hook
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
    }

    /**
     * Acciones al activar el plugin
     */
    public function activate() {
        require_once MI_VECTOR_PATH . 'includes/class-mi-vector-api.php';
        Mi_Vector_API::get_storage_dirs();
    }

    /**
     * Inicializa componentes
     */
    public function init_plugin() {
        // Verificar si WooCommerce está activo
        if ( ! class_exists( 'WooCommerce' ) ) {
            add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
            return;
        }

        // Cargar clases
        require_once MI_VECTOR_PATH . 'includes/class-mi-vector-admin.php';
        require_once MI_VECTOR_PATH . 'includes/class-mi-vector-api.php';
        require_once MI_VECTOR_PATH . 'includes/class-mi-vector-woocommerce.php';

        new Mi_Vector_Admin();
        new Mi_Vector_API();
        new Mi_Vector_WooCommerce();
    }

    /**
     * Aviso si WooCommerce no está activo
     */
    public function woocommerce_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p><?php esc_html_e( 'Mi Vector requiere que WooCommerce esté instalado y activado para funcionar.', 'mi-vector' ); ?></p>
        </div>
        <?php
    }

    /**
     * Enlaces rápidos en la lista de plugins
     */
    public function add_action_links( $links ) {
        $plugin_links = array(
            '<a href="' . esc_url( admin_url( 'admin.php?page=mi-vector' ) ) . '">' . esc_html__( 'Panel de Control', 'mi-vector' ) . '</a>',
            '<a href="' . esc_url( admin_url( 'admin.php?page=mi-vector-fonts' ) ) . '">' . esc_html__( 'Tipografías', 'mi-vector' ) . '</a>',
        );
        return array_merge( $plugin_links, $links );
    }

    /**
     * Encolar estilos y scripts en páginas de producto
     */
    public function enqueue_frontend_assets() {
        if ( ! is_product() ) {
            return;
        }

        $product_id = get_the_ID();
        if ( ! $product_id ) {
            return;
        }

        $enabled = get_post_meta( $product_id, '_mi_vector_enabled', true );
        if ( 'yes' !== $enabled ) {
            return;
        }

        // Google Fonts curadas para el estudio vectorial
        $google_fonts_url = 'https://fonts.googleapis.com/css2?family=Abril+Fatface&family=Anton&family=Bebas+Neue&family=Cinzel:wght@600;800&family=Dancing+Script:wght@700&family=Lobster&family=Montserrat:wght@400;700;900&family=Oswald:wght@500;700&family=Pacifico&family=Playfair+Display:wght@700&family=Righteous&family=Roboto:wght@400;700;900&display=swap';
        wp_enqueue_style( 'mi-vector-google-fonts', $google_fonts_url, array(), null );

        // Estilos del estudio
        wp_enqueue_style( 'mi-vector-studio-css', MI_VECTOR_URL . 'assets/css/mi-vector-studio.css', array(), MI_VECTOR_VERSION );

        // Fabric.js Vendor
        wp_enqueue_script( 'fabric-js', MI_VECTOR_URL . 'assets/js/vendor/fabric.min.js', array(), '5.3.1', true );

        // Script del estudio Mi Vector
        wp_enqueue_script( 'mi-vector-studio-js', MI_VECTOR_URL . 'assets/js/mi-vector-studio.js', array( 'jquery', 'fabric-js' ), MI_VECTOR_VERSION, true );

        // Localizar variables necesarias para AJAX
        wp_localize_script( 'mi-vector-studio-js', 'miVectorData', array(
            'ajax_url'   => admin_url( 'admin-ajax.php' ),
            'nonce'      => wp_create_nonce( 'mi_vector_nonce' ),
            'product_id' => $product_id,
            'i18n'       => array(
                'saving'         => __( 'Guardando diseño vectorial...', 'mi-vector' ),
                'saved'          => __( '¡Diseño guardado con éxito!', 'mi-vector' ),
                'error'          => __( 'Hubo un error al procesar el diseño.', 'mi-vector' ),
                'empty_canvas'   => __( 'El lienzo está vacío. Añade algún texto, forma o logo antes de guardar.', 'mi-vector' ),
                'confirm_clear'  => __( '¿Estás seguro de que deseas borrar todo el diseño del lienzo?', 'mi-vector' ),
                'confirm_close'  => __( 'Tienes cambios en tu diseño. ¿Seguro que deseas salir sin guardar?', 'mi-vector' ),
                'uploading_logo' => __( 'Subiendo logo...', 'mi-vector' ),
            ),
        ) );
    }
}

// Inicializar singleton
Mi_Vector_Plugin::get_instance();
