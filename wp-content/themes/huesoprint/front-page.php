<?php
/**
 * Portada principal de Hueso Print
 * Todo el flujo contenido dentro de la web + direcciones presenciales
 *
 * @package Hueso_Print
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );

// Buscar el primer producto con Mi Vector habilitado para acceso directo a "Diseñar Online"
$design_url = $shop_url;
if ( function_exists( 'wc_get_products' ) ) {
    $vector_products = wc_get_products( array(
        'limit'      => 1,
        'status'     => 'publish',
        'meta_key'   => '_mi_vector_enabled',
        'meta_value' => 'yes',
    ) );
    if ( ! empty( $vector_products ) ) {
        $design_url = get_permalink( $vector_products[0]->get_id() );
    }
}
?>

<!-- HERO PRINCIPAL CMYK + OFERTA DEL MES -->
<section class="hp-hero">
    <div class="hp-cmyk-blob hp-blob-cyan"></div>
    <div class="hp-cmyk-blob hp-blob-magenta"></div>
    <div class="hp-cmyk-blob hp-blob-yellow"></div>

    <div class="hp-container hp-hero-grid">
        <div>
            <span class="hp-hero-badge">🔥 Tu creatividad, nuestra especialidad</span>
            <h1>
                Impresión profesional <span class="hp-accent-red">DTF, UV-DTF</span> y personalización online
            </h1>
            <p class="hp-hero-tagline">
                Diseña tus propios logos en nuestro estudio vectorial web, cotiza trabajos a medida o compra directo en línea con pago por transferencia y seguimiento en tiempo real.
            </p>

            <div class="hp-hero-cta">
                <a href="<?php echo esc_url( $design_url ); ?>" class="hp-btn hp-btn-primary">
                    📐 Diseñar Online (Mi Vector)
                </a>
                <a href="<?php echo esc_url( $shop_url ); ?>" class="hp-btn hp-btn-dark">
                    🛍️ Ver Catálogo Completo
                </a>
            </div>

            <div class="hp-hero-specs">
                <span class="hp-spec-pill">✔ Full HD + Base Blanca</span>
                <span class="hp-spec-pill">✔ Barniz UV Disponible</span>
                <span class="hp-spec-pill">✔ Retiro en Los Mina &amp; Sabana Perdida</span>
            </div>
        </div>

        <!-- Tarjeta promocional estilo flyer @huesoprint -->
        <aside class="hp-promo-card">
            <span class="hp-promo-burst">⚡ Oferta del Mes</span>
            <h2>DTF &amp; UV-DTF</h2>
            <p>Alta definición con tinta blanca y barniz protector. Ordena directo desde la tienda web.</p>

            <div class="hp-price-tiers">
                <div class="hp-price-tier">
                    <span class="tier-size">DTF Textil (Yarda)</span>
                    <span class="tier-price">RD$350</span>
                </div>
                <div class="hp-price-tier">
                    <span class="tier-size">UV-DTF 22 × 9"</span>
                    <span class="tier-price">RD$300</span>
                </div>
                <div class="hp-price-tier">
                    <span class="tier-size">UV-DTF 22 × 18"</span>
                    <span class="tier-price">RD$500</span>
                </div>
                <div class="hp-price-tier">
                    <span class="tier-size">UV-DTF 22 × 36"</span>
                    <span class="tier-price">RD$900</span>
                </div>
            </div>

            <a href="<?php echo esc_url( $shop_url ); ?>" class="hp-btn" style="background: #FFF200; color: #111111; width: 100%;">
                Ordenar Ahora en la Web →
            </a>
        </aside>
    </div>
</section>

<!-- SERVICIOS Y CATÁLOGO DINÁMICO DESDE WOOCOMMERCE -->
<section class="hp-section hp-section-alt" id="servicios">
    <div class="hp-container">
        <div class="hp-section-header">
            <div>
                <span class="hp-section-kicker">Catálogo en Vivo</span>
                <h2>Servicios y Productos de Impresión</h2>
            </div>
            <a href="<?php echo esc_url( $shop_url ); ?>" class="hp-btn hp-btn-dark">Ir a la Tienda</a>
        </div>

        <?php
        $dynamic_products = function_exists( 'wc_get_products' ) ? wc_get_products( array(
            'limit'   => 12,
            'status'  => 'publish',
            'orderby' => 'menu_order date',
            'order'   => 'ASC',
        ) ) : array();
        ?>

        <?php if ( ! empty( $dynamic_products ) ) : ?>
            <div class="hp-services-grid">
                <?php foreach ( $dynamic_products as $wc_p ) :
                    $pid           = $wc_p->get_id();
                    $card_url      = get_permalink( $pid );
                    $price_unit    = get_post_meta( $pid, '_mi_imprenta_price_unit', true );
                    $is_quote      = ( 'yes' === get_post_meta( $pid, '_mi_imprenta_quote_mode', true ) );
                    $has_vector    = ( 'yes' === get_post_meta( $pid, '_mi_vector_enabled', true ) );
                    $is_on_sale    = $wc_p->is_on_sale();
                    $regular_price = $wc_p->get_regular_price();
                    $active_price  = $wc_p->get_price();
                    $thumb_url     = get_the_post_thumbnail_url( $pid, 'medium' );
                    $short_desc    = wp_trim_words( wp_strip_all_tags( $wc_p->get_short_description() ?: $wc_p->get_description() ), 18 );
                ?>
                    <a href="<?php echo esc_url( $card_url ); ?>" class="hp-service-card hp-service-link">
                        <div>
                            <?php if ( $thumb_url ) : ?>
                                <div style="margin-bottom: 12px; border-radius: 8px; overflow: hidden; height: 150px; background: #f8fafc;">
                                    <img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $wc_p->get_name() ); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                </div>
                            <?php endif; ?>

                            <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px;">
                                <?php if ( $is_on_sale ) : ?>
                                    <span class="hp-service-sale-badge">🔥 Oferta del Mes</span>
                                <?php endif; ?>
                                <?php if ( $has_vector ) : ?>
                                    <span class="hp-vector-product-pill" style="margin-bottom: 0;">📐 Mi Vector</span>
                                <?php endif; ?>
                            </div>

                            <h3><?php echo esc_html( $wc_p->get_name() ); ?></h3>
                            <?php if ( $short_desc ) : ?>
                                <p><?php echo esc_html( $short_desc ); ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="hp-service-footer">
                            <div class="hp-service-price-wrap">
                                <?php if ( '' !== $active_price && floatval( $active_price ) > 0 ) : ?>
                                    <?php if ( $is_on_sale && '' !== $regular_price ) : ?>
                                        <del class="hp-service-regular-price">RD$<?php echo esc_html( number_format( (float) $regular_price, 0 ) ); ?></del>
                                    <?php endif; ?>
                                    <span class="hp-service-price">RD$<?php echo esc_html( number_format( (float) $active_price, 0 ) ); ?></span>
                                    <?php if ( ! empty( $price_unit ) ) : ?>
                                        <span style="font-size: 11px; color: var(--hp-text-muted); font-weight: 700;">/ <?php echo esc_html( $price_unit ); ?></span>
                                    <?php endif; ?>
                                <?php elseif ( $is_quote ) : ?>
                                    <span class="hp-service-price" style="font-size: 13px; color: #0369A1;">📋 A cotizar</span>
                                <?php endif; ?>
                            </div>
                            <span class="hp-service-cta">Ver →</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <p style="color: var(--hp-text-muted);"><?php esc_html_e( 'Agrega productos en WooCommerce para mostrarlos aquí automáticamente.', 'huesoprint' ); ?></p>
        <?php endif; ?>
    </div>
</section>

<!-- CÓMO FUNCIONA (100% EN LA WEB) -->
<section class="hp-section">
    <div class="hp-container">
        <div class="hp-section-header">
            <div>
                <span class="hp-section-kicker">Sin salir de la página</span>
                <h2>Tu Pedido de Principio a Fin en la Web</h2>
            </div>
        </div>

        <div class="hp-steps-grid">
            <div class="hp-step-card">
                <span class="hp-step-num">1</span>
                <h3>Diseña o Elige Online</h3>
                <p style="color: var(--hp-text-muted); font-size: 14px; margin: 0;">
                    Personaliza tu producto con textos, formas, biblioteca de vectores y tu logo PNG en <strong>Mi Vector</strong>, listo para producción.
                </p>
            </div>
            <div class="hp-step-card">
                <span class="hp-step-num" style="background: var(--hp-red); color: #ffffff;">2</span>
                <h3>Cotiza o Paga Aquí Mismo</h3>
                <p style="color: var(--hp-text-muted); font-size: 14px; margin: 0;">
                    Realiza tu transferencia bancaria y sube tu comprobante directo en el checkout con <strong>Mi Pago</strong>, o solicita cotización sin salir del sitio.
                </p>
            </div>
            <div class="hp-step-card">
                <span class="hp-step-num" style="background: var(--hp-cyan); color: #111111;">3</span>
                <h3>Sigue tu Producción y Retira</h3>
                <p style="color: var(--hp-text-muted); font-size: 14px; margin: 0;">
                    Consulta el estado de tu orden en <strong>Mis Pedidos</strong> (En Producción / Listo para Retiro) y pasa por cualquiera de nuestras dos sucursales.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- SUCURSALES PRESENCIALES -->
<section class="hp-section hp-section-alt" id="sucursales">
    <div class="hp-container">
        <div class="hp-section-header">
            <div>
                <span class="hp-section-kicker">Atención Presencial y Retiro</span>
                <h2>Visítanos en Nuestras Sucursales</h2>
            </div>
        </div>

        <div class="hp-branches-grid">
            <div class="hp-branch-card">
                <span class="hp-branch-badge">Sucursal Santo Domingo Este</span>
                <h3>📍 HUESO PRINT — Los Mina</h3>
                <p style="font-size: 15px; color: var(--hp-text); margin-bottom: 12px;">
                    <strong>Dirección:</strong> Av. San Vicente de Paul #262, Altos Próximo a la Calle Ñ, Los Mina, Santo Domingo Este.
                </p>
                <p style="font-size: 13.5px; color: var(--hp-text-muted); margin: 0;">
                    ✔ Retiro de pedidos web &nbsp;|&nbsp; ✔ Impresión DTF, UV-DTF, Cama Plana UV, Láser y Lonas.<br>
                    📞 Teléfono: <strong>809-239-5300</strong>
                </p>
            </div>

            <div class="hp-branch-card">
                <span class="hp-branch-badge" style="background: rgba(236, 0, 140, 0.12); color: #9D174D;">Sucursal Santo Domingo Norte</span>
                <h3>📍 HUESO JEANS — Sabana Perdida</h3>
                <p style="font-size: 15px; color: var(--hp-text); margin-bottom: 12px;">
                    <strong>Dirección:</strong> Calle 10 No. 36, Sabana Centro, Sabana Perdida, Santo Domingo Norte.
                </p>
                <p style="font-size: 13.5px; color: var(--hp-text-muted); margin: 0;">
                    ✔ Retiro de pedidos web &nbsp;|&nbsp; ✔ Taller textil, sublimación y personalización de prendas.<br>
                    ✉️ Correo: <strong>huesojeans01@gmail.com</strong>
                </p>
            </div>
        </div>
    </div>
</section>

<?php
get_footer();
