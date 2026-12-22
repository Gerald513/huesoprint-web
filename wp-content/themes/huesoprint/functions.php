<?php
/**
 * Funciones y definiciones del tema Hueso Print
 *
 * @package Hueso_Print
 * @author Gerald Alberto
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'HUESOPRINT_VERSION', '1.0.1' );

/**
 * Configuración inicial del tema
 */
function huesoprint_setup() {
    load_theme_textdomain( 'huesoprint', get_template_directory() . '/languages' );

    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
    add_theme_support( 'custom-logo', array(
        'height'      => 80,
        'width'       => 240,
        'flex-height' => true,
        'flex-width'  => true,
    ) );

    // Soporte completo para WooCommerce
    add_theme_support( 'woocommerce' );
    add_theme_support( 'wc-product-gallery-zoom' );
    add_theme_support( 'wc-product-gallery-lightbox' );
    add_theme_support( 'wc-product-gallery-slider' );

    register_nav_menus( array(
        'primary' => __( 'Menú Principal', 'huesoprint' ),
        'footer'  => __( 'Menú Pie de Página', 'huesoprint' ),
    ) );
}
add_action( 'after_setup_theme', 'huesoprint_setup' );

/**
 * Encolar fuentes y estilos del tema
 */
function huesoprint_enqueue_assets() {
    wp_enqueue_style(
        'huesoprint-fonts',
        'https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',
        array(),
        null
    );

    wp_enqueue_style( 'huesoprint-style', get_stylesheet_uri(), array( 'huesoprint-fonts' ), HUESOPRINT_VERSION );
}
add_action( 'wp_enqueue_scripts', 'huesoprint_enqueue_assets' );

/**
 * Actualiza el contador del carrito en el header vía AJAX de WooCommerce
 */
function huesoprint_cart_count_fragment( $fragments ) {
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        return $fragments;
    }

    ob_start();
    ?>
    <span class="hp-cart-count"><?php echo esc_html( WC()->cart->get_cart_contents_count() ); ?></span>
    <?php
    $fragments['span.hp-cart-count'] = ob_get_clean();
    return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'huesoprint_cart_count_fragment' );

/**
 * Muestra un badge en las tarjetas del catálogo si el producto es personalizable con Mi Vector
 */
function huesoprint_loop_mi_vector_badge() {
    global $product;
    if ( ! $product ) {
        return;
    }

    if ( 'yes' === get_post_meta( $product->get_id(), '_mi_vector_enabled', true ) ) {
        echo '<span class="hp-vector-product-pill">📐 Personalizable Online</span>';
    }
}
add_action( 'woocommerce_shop_loop_item_title', 'huesoprint_loop_mi_vector_badge', 5 );

/**
 * Fallback de menú principal cuando aún no se ha asignado un menú en WP Admin
 */
function huesoprint_fallback_menu() {
    $shop_url    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
    $account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );
    ?>
    <ul>
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Inicio', 'huesoprint' ); ?></a></li>
        <li><a href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Catálogo', 'huesoprint' ); ?></a></li>
        <li><a href="<?php echo esc_url( home_url( '/#servicios' ) ); ?>"><?php esc_html_e( 'Servicios', 'huesoprint' ); ?></a></li>
        <li><a href="<?php echo esc_url( home_url( '/#sucursales' ) ); ?>"><?php esc_html_e( 'Sucursales', 'huesoprint' ); ?></a></li>
        <li><a href="<?php echo esc_url( $account_url ); ?>"><?php esc_html_e( 'Mis Pedidos', 'huesoprint' ); ?></a></li>
    </ul>
    <?php
}

/**
 * Logo SVG oficial CMYK de Hueso Print (cuando no hay imagen de custom-logo subida)
 */
function huesoprint_get_cmyk_mark_svg( $size = 44 ) {
    $s = absint( $size );
    return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M50 50 C50 20, 82 14, 90 42 C72 34, 58 40, 50 50 Z" fill="#00AEEF"/>
        <path d="M50 50 C80 50, 86 82, 58 90 C66 72, 60 58, 50 50 Z" fill="#EC008C"/>
        <path d="M50 50 C50 80, 18 86, 10 58 C28 66, 42 60, 50 50 Z" fill="#FFF200"/>
        <path d="M50 50 C20 50, 14 18, 42 10 C34 28, 40 42, 50 50 Z" fill="#111111"/>
        <circle cx="50" cy="50" r="8" fill="#FFFFFF"/>
    </svg>';
}

/**
 * Evita añadir al carrito directo desde el catálogo si el producto exige imagen/archivo o diseño
 */
function huesoprint_require_product_page_for_artwork( $html, $product ) {
    if ( ! $product ) {
        return $html;
    }

    $requires_upload = ( 'yes' === get_post_meta( $product->get_id(), '_mi_imprenta_upload_required', true ) );
    $has_vector      = ( 'yes' === get_post_meta( $product->get_id(), '_mi_vector_enabled', true ) );

    if ( $requires_upload || $has_vector ) {
        $label = $has_vector
            ? __( '📐 Diseñar / Subir Arte', 'huesoprint' )
            : __( '📎 Subir Arte / Ordenar', 'huesoprint' );

        return sprintf(
            '<a href="%s" class="button product_type_simple">%s</a>',
            esc_url( get_permalink( $product->get_id() ) ),
            esc_html( $label )
        );
    }

    return $html;
}
add_filter( 'woocommerce_loop_add_to_cart_link', 'huesoprint_require_product_page_for_artwork', 20, 2 );

/**
 * Desactiva el footer inyectado por Header Footer Elementor para mantener el sitio limpio
 */
add_action( 'wp', function() {
    if ( function_exists( 'hfe_render_footer' ) ) {
        remove_action( 'hfe_footer', 'hfe_render_footer' );
    }
    remove_all_actions( 'hfe_footer' );
}, 99 );
