<?php
/**
 * Cierre de documento del tema Hueso Print (sin pie de página visual)
 *
 * @package Hueso_Print
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var toggle = document.getElementById('hp-mobile-toggle');
    var nav = document.getElementById('hp-main-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', function() {
            nav.classList.toggle('is-open');
        });
    }
});
</script>

<?php wp_footer(); ?>
</body>
</html>
