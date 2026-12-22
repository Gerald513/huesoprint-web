<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Mi_Imprenta_Admin {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    public function register_admin_menu() {
        add_menu_page(
            __( 'Mi Imprenta', 'mi-imprenta' ),
            __( 'Mi Imprenta', 'mi-imprenta' ),
            'manage_options',
            'mi-imprenta',
            array( $this, 'render_dashboard_page' ),
            'dashicons-printer',
            30
        );

        add_submenu_page(
            'mi-imprenta',
            __( 'Panel General', 'mi-imprenta' ),
            __( 'Panel General', 'mi-imprenta' ),
            'manage_options',
            'mi-imprenta',
            array( $this, 'render_dashboard_page' )
        );

        add_submenu_page(
            'mi-imprenta',
            __( 'Materiales y Precios', 'mi-imprenta' ),
            __( 'Materiales y Precios', 'mi-imprenta' ),
            'manage_options',
            'mi-imprenta-precios',
            array( $this, 'render_pricing_page' )
        );
    }

    public function register_settings() {
        register_setting( 'mi_imprenta_settings_group', 'mi_imprenta_config' );
    }

    public function render_dashboard_page() {
        include_once MI_IMPRENTA_DIR . 'templates/admin-dashboard.php';
    }

    public function render_pricing_page() {
        if ( isset( $_POST['mi_imprenta_save_pricing'] ) && check_admin_referer( 'mi_imprenta_pricing_nonce' ) ) {
            $pricing_data = isset( $_POST['pricing'] ) ? $_POST['pricing'] : array();
            update_option( 'mi_imprenta_pricing_config', $pricing_data );
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Configuración guardada correctamente.', 'mi-imprenta' ) . '</p></div>';
        }
        include_once MI_IMPRENTA_DIR . 'templates/admin-pricing.php';
    }
}
