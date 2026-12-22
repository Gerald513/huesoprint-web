<?php
/**
 * Plugin Name:       Mi Pago
 * Plugin URI:        https://localhost/wordpress/
 * Description:       Pasarela de pago por transferencia bancaria con verificación de comprobante y cambio automático de estado del pedido. Diseñado para trabajar de forma independiente o en conjunto con Mi Imprenta.
 * Version:           1.0.0
 * Author:            Gerald Alberto
 * Author URI:        https://localhost/wordpress/
 * Text Domain:       mi-pago
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MI_PAGO_VERSION', '1.0.0' );
define( 'MI_PAGO_DIR', plugin_dir_path( __FILE__ ) );
define( 'MI_PAGO_URL', plugin_dir_url( __FILE__ ) );

/**
 * Clase principal del Plugin Mi Pago
 */
class Mi_Pago {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Verificar si WooCommerce está activo
        add_action( 'plugins_loaded', array( $this, 'init_plugin' ) );
    }

    public function init_plugin() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
            return;
        }

        $this->load_dependencies();
        $this->init_hooks();
    }

    public function woocommerce_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p><?php esc_html_e( 'Mi Pago requiere que WooCommerce esté instalado y activado.', 'mi-pago' ); ?></p>
        </div>
        <?php
    }

    private function load_dependencies() {
        require_once MI_PAGO_DIR . 'includes/class-mi-pago-order-status.php';
        require_once MI_PAGO_DIR . 'includes/class-mi-pago-receipt-handler.php';
        require_once MI_PAGO_DIR . 'includes/class-mi-pago-gateway.php';
    }

    private function init_hooks() {
        // Instanciar manejadores
        new Mi_Pago_Order_Status();
        new Mi_Pago_Receipt_Handler();

        // Registrar la pasarela en WooCommerce
        add_filter( 'woocommerce_payment_gateways', array( $this, 'register_gateway' ) );

        // Cargar scripts y estilos
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_scripts' ) );

        // Enlace directo de ajustes en el listado de plugins
        add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_action_links' ) );

        // Firma en el pie de página de ajustes
        add_filter( 'admin_footer_text', array( $this, 'admin_footer_branding' ), 20 );
    }

    /**
     * Registra la pasarela en WooCommerce
     */
    public function register_gateway( $gateways ) {
        $gateways[] = 'Mi_Pago_Gateway';
        return $gateways;
    }

    /**
     * Carga estilos y scripts en el frontend
     */
    public function enqueue_frontend_scripts() {
        $css_ver = file_exists( MI_PAGO_DIR . 'assets/css/mi-pago-frontend.css' ) ? filemtime( MI_PAGO_DIR . 'assets/css/mi-pago-frontend.css' ) : MI_PAGO_VERSION;
        $js_ver  = file_exists( MI_PAGO_DIR . 'assets/js/mi-pago-frontend.js' ) ? filemtime( MI_PAGO_DIR . 'assets/js/mi-pago-frontend.js' ) : MI_PAGO_VERSION;

        wp_enqueue_style(
            'mi-pago-frontend',
            MI_PAGO_URL . 'assets/css/mi-pago-frontend.css',
            array(),
            $css_ver
        );

        wp_enqueue_script(
            'mi-pago-frontend',
            MI_PAGO_URL . 'assets/js/mi-pago-frontend.js',
            array( 'jquery' ),
            $js_ver,
            true
        );

        wp_localize_script( 'mi-pago-frontend', 'miPagoData', array(
            'ajax_url'  => admin_url( 'admin-ajax.php' ),
            'nonce'     => wp_create_nonce( 'mi_pago_nonce' ),
            'site_name' => get_bloginfo( 'name' ) ?: 'Miweb',
        ) );
    }

    /**
     * Enlace directo a los ajustes de la pasarela
     */
    public function add_action_links( $links ) {
        $settings_url = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=mi_pago_transfer' );
        $settings_link = '<a href="' . esc_url( $settings_url ) . '">' . __( 'Configurar Cuentas', 'mi-pago' ) . '</a>';
        array_unshift( $links, $settings_link );
        return $links;
    }

    /**
     * Firma en el footer del panel de ajustes
     */
    public function admin_footer_branding( $text ) {
        $screen = get_current_screen();
        if ( $screen && ( strpos( $screen->id, 'woocommerce' ) !== false || strpos( $screen->id, 'shop_order' ) !== false ) ) {
            return $text . ' | <span style="color: #6366f1; font-weight: 600;">💳 Mi Pago creado por Gerald Alberto</span>';
        }
        return $text;
    }
}

// Inicializar el plugin
Mi_Pago::get_instance();
