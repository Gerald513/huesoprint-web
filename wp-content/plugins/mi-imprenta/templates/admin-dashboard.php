<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="wrap mi-imprenta-wrap">
    <div class="mi-imprenta-header">
        <h1><span class="dashicons dashicons-printer"></span> <?php esc_html_e( 'Mi Imprenta - Panel de Control', 'mi-imprenta' ); ?></h1>
        <p class="mi-imprenta-tagline"><?php esc_html_e( 'Sistema de gestión de cotizaciones, tarifas de impresión, papeles y formatos para imprenta.', 'mi-imprenta' ); ?></p>
    </div>

    <div class="mi-imprenta-cards-grid">
        <div class="mi-imprenta-card">
            <div class="card-icon"><span class="dashicons dashicons-media-document"></span></div>
            <div class="card-content">
                <h3>Calculadora Frontend</h3>
                <p>Puedes colocar el cotizador interactivo en cualquier página o entrada usando el shortcode:</p>
                <code>[mi_imprenta_calculadora]</code>
            </div>
        </div>

        <div class="mi-imprenta-card">
            <div class="card-icon"><span class="dashicons dashicons-money-alt"></span></div>
            <div class="card-content">
                <h3>Materiales y Precios</h3>
                <p>Personaliza tus papeles (Couché, Bond, Kraft), vinilos, lonas y acabados (laminados, UV, troqueles).</p>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=mi-imprenta-precios' ) ); ?>" class="button button-primary">Configurar Tarifas</a>
            </div>
        </div>

        <div class="mi-imprenta-card">
            <div class="card-icon"><span class="dashicons dashicons-cart"></span></div>
            <div class="card-content">
                <h3>Integración WooCommerce</h3>
                <p>Permite vincular productos de WooCommerce con cálculo de área m², medidas personalizadas y subida de archivos de diseño.</p>
                <span class="badge badge-success">Listo para vincular</span>
            </div>
        </div>
    </div>

    <div class="mi-imprenta-section">
        <h2>Formatos predeterminados soportados</h2>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Formato</th>
                    <th>Dimensiones (cm)</th>
                    <th>Uso recomendado</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Tarjetas de Presentación</strong></td>
                    <td>9.0 x 5.0 cm</td>
                    <td>Couché 300g / Laminado Mate / Puntas redondeadas</td>
                </tr>
                <tr>
                    <td><strong>Volantes / Flyers A6</strong></td>
                    <td>10.5 x 14.8 cm</td>
                    <td>Couché 150g Brillante</td>
                </tr>
                <tr>
                    <td><strong>Folletos / Dípticos A5</strong></td>
                    <td>14.8 x 21.0 cm</td>
                    <td>Couché 150g / Plegado</td>
                </tr>
                <tr>
                    <td><strong>Afiches / Posters A3</strong></td>
                    <td>29.7 x 42.0 cm</td>
                    <td>Couché 200g</td>
                </tr>
                <tr>
                    <td><strong>Medida Personalizada (m²)</strong></td>
                    <td>Libre (Ancho x Alto)</td>
                    <td>Gigantografía, Vinilos, Lonas, Banners</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="mi-imprenta-footer" style="margin-top: 35px; padding-top: 15px; border-top: 1px solid #cbd5e1; display: flex; justify-content: space-between; align-items: center; color: #64748b; font-size: 13px;">
        <span>🖨️ <strong>Mi Imprenta</strong> v1.0.0 — Solución profesional de impresión y cotizaciones.</span>
        <span>Creado con excelencia por <strong>Gerald Alberto</strong></span>
    </div>
</div>
