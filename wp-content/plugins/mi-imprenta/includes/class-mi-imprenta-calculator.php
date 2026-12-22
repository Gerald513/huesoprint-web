<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Mi_Imprenta_Calculator {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_shortcode( 'mi_imprenta_calculadora', array( $this, 'render_calculator_shortcode' ) );
        add_action( 'wp_ajax_mi_imprenta_calculate', array( $this, 'ajax_calculate_quote' ) );
        add_action( 'wp_ajax_nopriv_mi_imprenta_calculate', array( $this, 'ajax_calculate_quote' ) );
    }

    public static function get_default_materials() {
        return array(
            'couche_150' => array( 'name' => 'Papel Couché 150g (Flyers / Folletos)', 'cost_per_m2' => 0.85 ),
            'couche_300' => array( 'name' => 'Papel Couché 300g (Tarjetas / Portadas)', 'cost_per_m2' => 1.45 ),
            'bond_90'    => array( 'name' => 'Papel Bond 90g (Hojas membretadas)', 'cost_per_m2' => 0.50 ),
            'kraft_250'  => array( 'name' => 'Papel Kraft 250g (Ecológico)', 'cost_per_m2' => 1.20 ),
            'vinil_adh'  => array( 'name' => 'Vinil Adhesivo Brillante (Pegatinas)', 'cost_per_m2' => 3.50 ),
            'lona_front' => array( 'name' => 'Lona Frontlit 13oz (Gigantografía)', 'cost_per_m2' => 4.20 ),
        );
    }

    public static function get_default_finishes() {
        return array(
            'none'           => array( 'name' => 'Sin acabado adicional', 'cost' => 0 ),
            'lam_brillante'  => array( 'name' => 'Laminado Brillante', 'cost_per_m2' => 0.60 ),
            'lam_mate'       => array( 'name' => 'Laminado Mate Soft Touch', 'cost_per_m2' => 0.80 ),
            'barniz_uv'      => array( 'name' => 'Barniz UV a Registro', 'cost_per_m2' => 1.10 ),
            'troquelado'     => array( 'name' => 'Corte Troquelado Especial', 'fixed_cost' => 15.00 ),
            'ojales'         => array( 'name' => 'Ojales metálicos perimetrales', 'fixed_cost' => 5.00 ),
        );
    }

    public function render_calculator_shortcode( $atts ) {
        ob_start();
        include MI_IMPRENTA_DIR . 'templates/calculator-shortcode.php';
        return ob_get_clean();
    }

    public function ajax_calculate_quote() {
        check_ajax_referer( 'mi_imprenta_nonce', 'nonce' );

        $width     = isset( $_POST['width'] ) ? floatval( $_POST['width'] ) : 0; // en cm
        $height    = isset( $_POST['height'] ) ? floatval( $_POST['height'] ) : 0; // en cm
        $quantity  = isset( $_POST['quantity'] ) ? intval( $_POST['quantity'] ) : 1;
        $material  = isset( $_POST['material'] ) ? sanitize_text_field( $_POST['material'] ) : '';
        $finish    = isset( $_POST['finish'] ) ? sanitize_text_field( $_POST['finish'] ) : '';
        $sides     = isset( $_POST['sides'] ) ? sanitize_text_field( $_POST['sides'] ) : 'single';
        $calc_unit = isset( $_POST['unit'] ) ? sanitize_text_field( $_POST['unit'] ) : 'pie2';

        if ( $width <= 0 || $height <= 0 || $quantity <= 0 ) {
            wp_send_json_error( array( 'message' => 'Medidas o cantidad no válidas.' ) );
        }

        $area_m2 = ( $width / 100 ) * ( $height / 100 );
        $area_pie2 = $area_m2 * 10.76391;
        $active_area = ( 'pie2' === $calc_unit ) ? $area_pie2 : $area_m2;
        $materials = self::get_default_materials();
        $finishes = self::get_default_finishes();

        $mat_price_per_m2 = isset( $materials[$material] ) ? $materials[$material]['cost_per_m2'] : 1.0;
        $finish_obj = isset( $finishes[$finish] ) ? $finishes[$finish] : array();

        // Cálculo base por unidad
        $sides_multiplier = ( 'double' === $sides ) ? 1.6 : 1.0;
        $unit_print_cost = ( $area_m2 * $mat_price_per_m2 * $sides_multiplier );

        // Acabado
        $finish_cost = 0;
        if ( ! empty( $finish_obj['cost_per_m2'] ) ) {
            $finish_cost = $area_m2 * $finish_obj['cost_per_m2'];
        }
        $fixed_finish = ! empty( $finish_obj['fixed_cost'] ) ? $finish_obj['fixed_cost'] : 0;

        // Descuento por volumen
        $discount = 1.0;
        if ( $quantity >= 1000 ) {
            $discount = 0.65; // 35% dto
        } elseif ( $quantity >= 500 ) {
            $discount = 0.75; // 25% dto
        } elseif ( $quantity >= 100 ) {
            $discount = 0.85; // 15% dto
        } elseif ( $quantity >= 50 ) {
            $discount = 0.92; // 8% dto
        }

        $total_unit = ( $unit_print_cost + $finish_cost ) * $discount;
        $subtotal = ( $total_unit * $quantity ) + $fixed_finish;

        // Margen mínimo de preparación
        $setup_fee = 5.00;
        $total = round( $subtotal + $setup_fee, 2 );
        $unit_final = round( $total / $quantity, 3 );

        wp_send_json_success( array(
            'total'          => number_format( $total, 2, '.', ',' ),
            'unit_price'     => number_format( $unit_final, 3, '.', ',' ),
            'quantity'       => $quantity,
            'area_total_m2'  => round( $area_m2 * $quantity, 2 ),
            'area_total_pie2'=> round( $area_pie2 * $quantity, 2 ),
            'active_unit'    => $calc_unit,
            'discount_pct'   => round( ( 1 - $discount ) * 100 ),
            'currency'       => html_entity_decode( get_woocommerce_currency_symbol() ) . ' ',
        ) );
    }
}
