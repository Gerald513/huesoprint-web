<?php
/**
 * Plugin Name:       Mi Imprenta
 * Plugin URI:        https://localhost/wordpress/
 * Description:       Solución integral de gestión y cotizaciones para imprentas digitales y offset. Permite configurar materiales, formatos, acabados y calcular presupuestos dinámicos.
 * Version:           1.0.0
 * Author:            Gerald Alberto
 * Author URI:        https://localhost/wordpress/
 * Text Domain:       mi-imprenta
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Evitar acceso directo
}

// Constantes del plugin
define( 'MI_IMPRENTA_VERSION', '1.1.0' );
define( 'MI_IMPRENTA_DIR', plugin_dir_path( __FILE__ ) );
define( 'MI_IMPRENTA_URL', plugin_dir_url( __FILE__ ) );

/**
 * Clase principal del Plugin Mi Imprenta
 */
class Mi_Imprenta {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    private function load_dependencies() {
        require_once MI_IMPRENTA_DIR . 'includes/class-mi-imprenta-admin.php';
        require_once MI_IMPRENTA_DIR . 'includes/class-mi-imprenta-calculator.php';
        require_once MI_IMPRENTA_DIR . 'includes/class-mi-imprenta-woocommerce.php';
        require_once MI_IMPRENTA_DIR . 'includes/class-mi-imprenta-production-status.php';
        require_once MI_IMPRENTA_DIR . 'includes/class-mi-imprenta-quotation.php';
        require_once MI_IMPRENTA_DIR . 'includes/class-mi-imprenta-customer-designs.php';
    }

    private function init_hooks() {
        add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_scripts' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
        add_filter( 'woocommerce_payment_gateways', array( $this, 'register_payment_gateway' ) );
    }

    public function register_payment_gateway( $gateways ) {
        if ( class_exists( 'WC_Payment_Gateway' ) ) {
            require_once MI_IMPRENTA_DIR . 'includes/class-mi-imprenta-gateway-quote.php';
            $gateways[] = 'WC_Gateway_Mi_Imprenta_Quote';
        }
        return $gateways;
    }

    public function on_plugins_loaded() {
        // Inicializar administracion y calculadora
        Mi_Imprenta_Admin::get_instance();
        Mi_Imprenta_Calculator::get_instance();

        // Inicializar módulos de WooCommerce si está activo
        if ( class_exists( 'WooCommerce' ) ) {
            Mi_Imprenta_WooCommerce::get_instance();
            Mi_Imprenta_Production_Status::get_instance();
            Mi_Imprenta_Quotation::get_instance();
            Mi_Imprenta_Customer_Designs::get_instance();
        }
    }

    public function enqueue_frontend_scripts() {
        $css_ver = file_exists( MI_IMPRENTA_DIR . 'assets/css/frontend.css' ) ? filemtime( MI_IMPRENTA_DIR . 'assets/css/frontend.css' ) : MI_IMPRENTA_VERSION;
        $js_ver  = file_exists( MI_IMPRENTA_DIR . 'assets/js/calculator.js' ) ? filemtime( MI_IMPRENTA_DIR . 'assets/js/calculator.js' ) : MI_IMPRENTA_VERSION;

        wp_enqueue_style(
            'mi-imprenta-frontend',
            MI_IMPRENTA_URL . 'assets/css/frontend.css',
            array(),
            $css_ver
        );

        wp_enqueue_script(
            'mi-imprenta-calculator',
            MI_IMPRENTA_URL . 'assets/js/calculator.js',
            array( 'jquery' ),
            $js_ver,
            true
        );

        wp_localize_script( 'mi-imprenta-calculator', 'miImprentaData', array(
            'ajax_url'  => admin_url( 'admin-ajax.php' ),
            'nonce'     => wp_create_nonce( 'mi_imprenta_nonce' ),
            'site_name' => get_bloginfo( 'name' ) ?: 'Miweb',
        ) );
    }

    public function enqueue_admin_scripts( $hook ) {
        if ( strpos( $hook, 'mi-imprenta' ) === false ) {
            return;
        }

        wp_enqueue_style(
            'mi-imprenta-admin',
            MI_IMPRENTA_URL . 'assets/css/admin.css',
            array(),
            MI_IMPRENTA_VERSION
        );
    }

    /**
     * Tareas de activación del plugin en cualquier sitio WordPress
     */
    public static function activate() {
        // Registrar endpoint de Mis Diseños en Mi Cuenta y regenerar reglas de reescritura
        add_rewrite_endpoint( 'mis-disenos', EP_ROOT | EP_PAGES );
        flush_rewrite_rules();

        // Crear carpeta de almacenamiento de archivos de clientes con protección
        $upload_dir = wp_upload_dir();
        $target_dir = $upload_dir['basedir'] . '/mi-imprenta-archivos';
        if ( ! file_exists( $target_dir ) ) {
            wp_mkdir_p( $target_dir );
            file_put_contents( $target_dir . '/index.php', '<?php // Silence is golden' );
        }
    }

    /**
     * Tareas de desactivación
     */
    public static function deactivate() {
        flush_rewrite_rules();
    }
}

// Ganchos de ciclo de vida del plugin
register_activation_hook( __FILE__, array( 'Mi_Imprenta', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Mi_Imprenta', 'deactivate' ) );

// Inicialización del plugin
function run_mi_imprenta() {
    return Mi_Imprenta::get_instance();
}
run_mi_imprenta();
