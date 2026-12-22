<?php
/**
 * Protecciones Anti-Error para Clientes en Tienda y Estudio - A Prueba de Idiotas
 *
 * @package A_Prueba_De_Idiotas
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class APDI_Client_Guards {

    public function __construct() {
        add_action( 'wp_footer', array( $this, 'inject_client_guards_script' ), 99 );
    }

    /**
     * Inyecta validaciones ligeras en fichas de producto:
     * 1) Confirmar antes de salir de Mi Vector si hay objetos en el lienzo sin guardar.
     * 2) Advertir si la imagen subida por el cliente es de muy baja resolución (<400px).
     */
    public function inject_client_guards_script() {
        if ( ! function_exists( 'is_product' ) || ! is_product() ) {
            return;
        }
        ?>
        <script>
        (function() {
            // 1. Aviso de baja resolución al seleccionar imagen para imprimir
            document.addEventListener('change', function(e) {
                var input = e.target;
                if (!input || input.type !== 'file') return;
                if (input.id !== 'mi_imprenta_artwork_file' && input.id !== 'mv-logo-file-input') return;

                var file = input.files && input.files[0];
                if (!file || !file.type || file.type.indexOf('image/') !== 0 || file.type === 'image/svg+xml') return;

                var img = new Image();
                var url = URL.createObjectURL(file);
                img.onload = function() {
                    URL.revokeObjectURL(url);
                    if (img.width < 400 || img.height < 400) {
                        alert('⚠️ Aviso de Calidad ("A Prueba de Idiotas"):\n\nLa imagen que seleccionaste mide ' + img.width + '×' + img.height + ' píxeles.\nPara imprimir con buena nitidez recomendamos al menos 800px o un archivo vectorial (.SVG / .PDF / .AI). Si continúas con esta foto pequeña, podría salir pixelada.');
                    }
                };
                img.src = url;
            }, true);

            // 2. Confirmar antes de cerrar Mi Vector si el cliente no ha guardado su diseño
            document.addEventListener('click', function(e) {
                var btn = e.target.closest ? e.target.closest('#mv-btn-close-studio') : null;
                if (!btn) return;
                var tokenInput = document.getElementById('mi_vector_design_token');
                var canvasEl = document.getElementById('mi-vector-canvas');
                if (canvasEl && tokenInput && !tokenInput.value) {
                    if (!confirm('⚠️ ¿Seguro que deseas salir de Mi Vector sin guardar?\n\nSi cierras ahora, perderás lo que hayas diseñado en el lienzo.')) {
                        e.stopImmediatePropagation();
                        e.preventDefault();
                    }
                }
            }, true);
        })();
        </script>
        <?php
    }
}
