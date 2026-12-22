<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$materials = Mi_Imprenta_Calculator::get_default_materials();
$finishes  = Mi_Imprenta_Calculator::get_default_finishes();
?>
<div class="wrap mi-imprenta-wrap">
    <h1><span class="dashicons dashicons-money-alt"></span> <?php esc_html_e( 'Materiales, Papeles y Tarifas', 'mi-imprenta' ); ?></h1>
    <p>Ajusta los costos base por metro cuadrado o acabados especiales de tu imprenta.</p>

    <form method="post" action="">
        <?php wp_nonce_field( 'mi_imprenta_pricing_nonce' ); ?>

        <h2>Materiales y Sustratos</h2>
        <?php $pricing_currency_sym = html_entity_decode( get_woocommerce_currency_symbol() ); ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Material</th>
                    <th>Costo Base por m² (<?php echo esc_html( $pricing_currency_sym ); ?>)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $materials as $key => $mat ) : ?>
                    <tr>
                        <td><strong><?php echo esc_html( $mat['name'] ); ?></strong></td>
                        <td>
                            <input type="number" step="0.01" name="pricing[materials][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $mat['cost_per_m2'] ); ?>" class="small-text" />
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <br>
        <h2>Acabados y Terminaciones</h2>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Acabado</th>
                    <th>Tipo de Cobro</th>
                    <th>Precio (<?php echo esc_html( $pricing_currency_sym ); ?>)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $finishes as $key => $fin ) : ?>
                    <tr>
                        <td><strong><?php echo esc_html( $fin['name'] ); ?></strong></td>
                        <td><?php echo isset( $fin['fixed_cost'] ) ? 'Costo Fijo por pedido' : 'Por m²'; ?></td>
                        <td>
                            <input type="number" step="0.01" name="pricing[finishes][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( isset( $fin['fixed_cost'] ) ? $fin['fixed_cost'] : ( isset( $fin['cost_per_m2'] ) ? $fin['cost_per_m2'] : 0 ) ); ?>" class="small-text" />
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p class="submit">
            <input type="submit" name="mi_imprenta_save_pricing" class="button button-primary" value="Guardar Tarifas" />
        </p>
    </form>

    <div class="mi-imprenta-footer" style="margin-top: 35px; padding-top: 15px; border-top: 1px solid #cbd5e1; display: flex; justify-content: space-between; align-items: center; color: #64748b; font-size: 13px;">
        <span>🖨️ <strong>Mi Imprenta</strong> v1.0.0 — Solución profesional de impresión y cotizaciones.</span>
        <span>Creado con excelencia por <strong>Gerald Alberto</strong></span>
    </div>
</div>
