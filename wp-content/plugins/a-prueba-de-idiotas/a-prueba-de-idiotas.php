<?php
/**
 * Plugin Name: A Prueba de Idiotas
 * Plugin URI: https://huesoprint.com
 * Description: Portal operativo 100% Frontend por cargos (Encargada, Producción, Caja) con bloqueo total de wp-admin y protecciones anti-error para equipo y clientes.
 * Version: 1.0.0
 * Author: Gerald Alberto
 * Author URI: https://geraldalberto.com
 * Text Domain: a-prueba-de-idiotas
 * Requires at least: 5.8
 * Requires PHP: 7.4
 *
 * @package A_Prueba_De_Idiotas
 * @author Gerald Alberto
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'APDI_VERSION', '1.0.0' );
define( 'APDI_PATH', plugin_dir_path( __FILE__ ) );
define( 'APDI_URL', plugin_dir_url( __FILE__ ) );

require_once APDI_PATH . 'includes/class-apdi-roles.php';
require_once APDI_PATH . 'includes/class-apdi-ajax.php';
require_once APDI_PATH . 'includes/class-apdi-portal.php';
require_once APDI_PATH . 'includes/class-apdi-client-guards.php';

final class APDI_Plugin {

    private static $instance = null;

    public static function get_instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
        add_action( 'plugins_loaded', array( $this, 'init' ) );
    }

    public function activate() {
        APDI_Roles::register_roles();
        self::ensure_portal_page();
    }

    public static function ensure_portal_page() {
        $slug = 'gestion-taller';
        $page = get_page_by_path( $slug, OBJECT, 'page' );
        if ( ! $page ) {
            wp_insert_post( array(
                'post_title'   => __( 'Gestión de Taller', 'a-prueba-de-idiotas' ),
                'post_name'    => $slug,
                'post_content' => '[apdi_portal_taller]',
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ) );
        }
    }

    public function init() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        // Asegurar roles registrados
        APDI_Roles::register_roles();

        // Bloquear wp-admin y barra de admin para cargos del taller (Encargada solo entra a editar productos/pedidos)
        add_action( 'admin_init', array( $this, 'block_wp_admin_for_staff' ) );
        add_action( 'admin_menu', array( $this, 'simplify_admin_menu_for_encargada' ), 999 );
        add_action( 'admin_notices', array( $this, 'render_back_to_portal_notice' ) );
        add_filter( 'show_admin_bar', array( $this, 'hide_admin_bar_for_staff' ) );
        add_filter( 'login_redirect', array( $this, 'redirect_staff_after_login' ), 10, 3 );

        new APDI_AJAX();
        new APDI_Portal();
        new APDI_Client_Guards();
    }

    /**
     * Bloquea wp-admin por completo para Producción/Caja, y restringe a Encargada
     * únicamente a edición de Productos, Pedidos y Biblioteca de Medios.
     */
    public function block_wp_admin_for_staff() {
        if ( wp_doing_ajax() ) {
            return;
        }

        if ( ! APDI_Roles::is_staff_member() || current_user_can( 'manage_options' ) ) {
            return;
        }

        $role = APDI_Roles::get_user_staff_role();
        if ( 'encargada' === $role ) {
            global $pagenow;
            $post_type = isset( $_GET['post_type'] ) ? sanitize_key( $_GET['post_type'] ) : '';
            $post_id   = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : ( isset( $_POST['post_ID'] ) ? absint( $_POST['post_ID'] ) : 0 );
            $page      = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';

            if ( ! $post_type && $post_id ) {
                $post_type = get_post_type( $post_id );
            }

            $is_allowed = false;
            if ( in_array( $pagenow, array( 'post.php', 'post-new.php', 'edit.php' ), true ) && in_array( $post_type, array( 'product', 'shop_order' ), true ) ) {
                $is_allowed = true;
            } elseif ( in_array( $pagenow, array( 'upload.php', 'media-upload.php', 'async-upload.php' ), true ) ) {
                $is_allowed = true;
            } elseif ( 'admin.php' === $pagenow && in_array( $page, array( 'wc-orders' ), true ) ) {
                $is_allowed = true;
            }

            if ( $is_allowed ) {
                return;
            }
        }

        wp_safe_redirect( APDI_Portal::get_portal_url() );
        exit;
    }

    /**
     * Deja el menú lateral limpio en wp-admin cuando entra la Encargada
     */
    public function simplify_admin_menu_for_encargada() {
        if ( 'encargada' !== APDI_Roles::get_user_staff_role() ) {
            return;
        }
        remove_menu_page( 'index.php' );
        remove_menu_page( 'edit.php' );
        remove_menu_page( 'edit-comments.php' );
        remove_menu_page( 'tools.php' );
        remove_menu_page( 'themes.php' );
        remove_menu_page( 'plugins.php' );
        remove_menu_page( 'users.php' );
        remove_menu_page( 'options-general.php' );
    }

    /**
     * Botón visible arriba en backend para volver al Portal Frontend del Taller
     */
    public function render_back_to_portal_notice() {
        if ( 'encargada' !== APDI_Roles::get_user_staff_role() ) {
            return;
        }
        ?>
        <div class="notice notice-info" style="display:flex; align-items:center; justify-content:space-between; padding:10px 16px; border-left-color:#e30613;">
            <span>🛡️ <strong>Modo Encargada (Seguro):</strong> Estás editando dentro del sistema sin acceso a configuraciones técnicas.</span>
            <a href="<?php echo esc_url( APDI_Portal::get_portal_url() ); ?>" class="button button-primary" style="background:#111111; border-color:#111111;">⬅️ Volver al Portal Taller</a>
        </div>
        <?php
    }

    /**
     * Oculta la barra negra superior de WordPress para el equipo del taller
     */
    public function hide_admin_bar_for_staff( $show ) {
        if ( APDI_Roles::is_staff_member() && ! current_user_can( 'manage_options' ) ) {
            return false;
        }
        return $show;
    }

    /**
     * Redirige al equipo directo al Portal Frontend al iniciar sesión
     */
    public function redirect_staff_after_login( $redirect_to, $request, $user ) {
        if ( isset( $user->ID ) && APDI_Roles::is_staff_member( $user->ID ) && ! user_can( $user, 'manage_options' ) ) {
            return APDI_Portal::get_portal_url();
        }
        return $redirect_to;
    }
}

APDI_Plugin::get_instance();
