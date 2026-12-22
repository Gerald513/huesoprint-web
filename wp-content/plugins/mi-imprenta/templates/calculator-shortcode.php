<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$materials = Mi_Imprenta_Calculator::get_default_materials();
$finishes  = Mi_Imprenta_Calculator::get_default_finishes();
?>
<div class="mi-imprenta-calculator-card" id="mi-imprenta-calculator">
    <div class="calculator-header">
        <h2><span class="icon">🖨️</span> Calculadora de Imprenta</h2>
        <p>Configura las medidas, material y acabados para cotizar al instante.</p>
    </div>

    <form class="calculator-form" id="mi-imprenta-form">
        <!-- Selector de Plantilla / Formato rápido -->
        <div class="form-group">
            <label for="calc-preset">Formato sugerido:</label>
            <select id="calc-preset" class="form-control">
                <option value="custom">Medida Personalizada (cm)</option>
                <option value="9x5">Tarjetas de Presentación (9 x 5 cm)</option>
                <option value="10.5x14.8">Volante A6 (10.5 x 14.8 cm)</option>
                <option value="14.8x21">Folleto A5 (14.8 x 21 cm)</option>
                <option value="21.5x28">Carta / A4 (21.5 x 28 cm)</option>
                <option value="29.7x42">Tabloide / Afiche A3 (29.7 x 42 cm)</option>
                <option value="100x100">Gigantografía (100 x 100 cm / 1 m²)</option>
            </select>
        </div>

        <div class="form-row dimensions-row">
            <div class="form-group col">
                <label for="calc-width">Ancho (cm):</label>
                <input type="number" step="0.1" id="calc-width" value="9" min="1" class="form-control" required />
            </div>
            <div class="form-group col">
                <label for="calc-height">Alto (cm):</label>
                <input type="number" step="0.1" id="calc-height" value="5" min="1" class="form-control" required />
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col">
                <label for="calc-material">Material / Papel:</label>
                <select id="calc-material" class="form-control">
                    <?php foreach ( $materials as $key => $mat ) : ?>
                        <option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $mat['name'] ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col">
                <label for="calc-sides">Impresión:</label>
                <select id="calc-sides" class="form-control">
                    <option value="single">Solo frente (1 cara)</option>
                    <option value="double">Frente y dorso (2 caras)</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col">
                <label for="calc-finish">Acabado / Terminación:</label>
                <select id="calc-finish" class="form-control">
                    <?php foreach ( $finishes as $key => $fin ) : ?>
                        <option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $fin['name'] ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col">
                <label for="calc-quantity">Cantidad de unidades:</label>
                <input type="number" id="calc-quantity" value="100" min="1" step="1" class="form-control" required />
            </div>
        </div>

        <!-- Botones de cantidades rápidas -->
        <div class="quick-qty-buttons">
            <span>Cantidades habituales:</span>
            <button type="button" class="btn-qty" data-qty="50">50</button>
            <button type="button" class="btn-qty active" data-qty="100">100</button>
            <button type="button" class="btn-qty" data-qty="250">250</button>
            <button type="button" class="btn-qty" data-qty="500">500</button>
            <button type="button" class="btn-qty" data-qty="1000">1,000</button>
        </div>

        <!-- Tarjeta de Resultado Dinámico -->
        <?php $calc_currency_sym = html_entity_decode( get_woocommerce_currency_symbol() ); ?>
        <div class="calculator-result-box">
            <div class="result-item">
                <span class="label">Precio Total Estimado:</span>
                <span class="price-val" id="calc-total-display"><?php echo esc_html( $calc_currency_sym ); ?> 0.00</span>
            </div>
            <div class="result-details">
                <span id="calc-unit-display">Costo por unidad: <?php echo esc_html( $calc_currency_sym ); ?> 0.00</span>
                <span class="discount-tag" id="calc-discount-tag" style="display:none;"></span>
            </div>
            <div class="action-buttons">
                <button type="button" id="btn-request-quote" class="btn-primary-action">
                    💬 Solicitar Pedido por WhatsApp
                </button>
            </div>
        </div>
    </form>
</div>
