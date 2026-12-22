<?php
/**
 * Plantilla dedicada para WooCommerce (Tienda, Categorías, Producto Individual)
 *
 * @package Hueso_Print
 */

get_header();
?>

<main class="hp-main-content">
    <div class="hp-container woocommerce">
        <?php woocommerce_content(); ?>
    </div>
</main>

<?php
get_footer();
