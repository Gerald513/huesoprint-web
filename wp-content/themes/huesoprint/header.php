<?php
/**
 * Cabecera del tema Hueso Print
 *
 * @package Hueso_Print
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$shop_url    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' );
$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );
$cart_count  = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;

$is_staff_user = class_exists( 'APDI_Roles' ) && APDI_Roles::can_access_portal();
$staff_role    = $is_staff_user ? APDI_Roles::get_user_staff_role() : '';
$portal_url    = ( $is_staff_user && class_exists( 'APDI_Portal' ) ) ? APDI_Portal::get_portal_url() : home_url( '/gestion-taller/' );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="<?php echo esc_url( get_template_directory_uri() . '/assets/images/huesoprint-favicon.svg' ); ?>">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<!-- Banda CMYK característica de Hueso Print -->
<div class="hp-cmyk-strip" aria-hidden="true">
    <span></span><span></span><span></span><span></span>
</div>

<!-- Barra informativa superior (diferente para Equipo vs Cliente) -->
<div class="hp-topbar">
    <div class="hp-container hp-topbar-inner">
        <?php if ( $is_staff_user ) : ?>
            <div>
                <span>🛡️ <strong>MODO TALLER ACTIVO</strong> • <?php echo esc_html( APDI_Roles::get_role_label( $staff_role ) ); ?></span>
            </div>
            <div class="hp-topbar-links">
                <a href="<?php echo esc_url( $portal_url ); ?>">📋 Ir al Portal de Gestión</a>
                <a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">🚪 Cerrar Sesión</a>
            </div>
        <?php else : ?>
            <div>
                <span>🖨️ <strong>TU CREATIVIDAD, NUESTRA ESPECIALIDAD</strong> • Envíos nacionales y retiro en tienda</span>
            </div>
            <div class="hp-topbar-links">
                <a href="<?php echo esc_url( home_url( '/#sucursales' ) ); ?>">📍 Los Mina &amp; Sabana Perdida</a>
                <a href="<?php echo esc_url( $account_url ); ?>">👤 <?php echo is_user_logged_in() ? 'Mi Cuenta' : 'Iniciar Sesión'; ?></a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Cabecera principal -->
<header class="hp-header">
    <div class="hp-container hp-header-inner">
        <?php
        $custom_logo_id  = get_theme_mod( 'custom_logo' );
        $custom_logo_url = $custom_logo_id ? wp_get_attachment_url( $custom_logo_id ) : '';
        $is_demo_logo    = $custom_logo_url && strpos( $custom_logo_url, 'print-1.svg' ) !== false;
        ?>
        <?php if ( $custom_logo_id && ! $is_demo_logo ) : ?>
            <div class="hp-brand-custom">
                <?php the_custom_logo(); ?>
            </div>
        <?php else : ?>
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hp-brand" aria-label="HUESO PRINT">
                <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/huesoprint-logo.svg' ); ?>" alt="HUESO PRINT - Tu creatividad, nuestra especialidad" style="height: 54px; width: auto; display: block;">
            </a>
        <?php endif; ?>

        <button type="button" class="hp-mobile-toggle" id="hp-mobile-toggle" aria-label="<?php esc_attr_e( 'Abrir menú', 'huesoprint' ); ?>">
            ☰
        </button>

        <nav class="hp-nav" id="hp-main-nav" aria-label="<?php esc_attr_e( 'Menú principal', 'huesoprint' ); ?>">
            <?php if ( $is_staff_user ) : ?>
                <ul>
                    <li><a href="<?php echo esc_url( $portal_url . '#orders' ); ?>">📋 Pedidos</a></li>
                    <?php if ( APDI_Roles::can_manage_products() ) : ?>
                        <li><a href="<?php echo esc_url( $portal_url . '#products' ); ?>">🛍️ Productos</a></li>
                    <?php endif; ?>
                    <?php if ( APDI_Roles::can_manage_staff() ) : ?>
                        <li><a href="<?php echo esc_url( $portal_url . '#staff' ); ?>">👥 Equipo</a></li>
                    <?php endif; ?>
                    <li><a href="<?php echo esc_url( $shop_url ); ?>">👁️ Tienda</a></li>
                    <?php if ( 'admin' === $staff_role ) : ?>
                        <li><a href="<?php echo esc_url( admin_url() ); ?>">⚙️ WP Admin</a></li>
                    <?php endif; ?>
                </ul>
            <?php else : ?>
                <?php
                wp_nav_menu( array(
                    'theme_location' => 'primary',
                    'container'      => false,
                    'fallback_cb'    => 'huesoprint_fallback_menu',
                ) );
                ?>
            <?php endif; ?>
        </nav>

        <div class="hp-header-actions">
            <form role="search" method="get" class="hp-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
                <input type="search" placeholder="<?php esc_attr_e( 'Buscar servicio o producto...', 'huesoprint' ); ?>" value="<?php echo get_search_query(); ?>" name="s" />
                <input type="hidden" name="post_type" value="product" />
                <button type="submit" aria-label="<?php esc_attr_e( 'Buscar', 'huesoprint' ); ?>">🔍</button>
            </form>

            <?php if ( $is_staff_user ) : ?>
                <a href="<?php echo esc_url( $portal_url ); ?>" class="hp-cart-btn" style="background: var(--hp-red);">
                    <span>🛡️ Portal Taller</span>
                </a>
            <?php else : ?>
                <a href="<?php echo esc_url( $cart_url ); ?>" class="hp-cart-btn">
                    <span>🛒 Carrito</span>
                    <span class="hp-cart-count"><?php echo esc_html( $cart_count ); ?></span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>
