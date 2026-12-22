<?php
/**
 * API y Manejador de Archivos para Mi Vector
 *
 * @package Mi_Vector
 * @author Gerald Alberto
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Mi_Vector_API {

    private static $upload_subfolder = 'mi-vector';

    public function __construct() {
        // Subida de logo / imagen por parte del cliente al lienzo
        add_action( 'wp_ajax_mi_vector_upload_image', array( $this, 'ajax_upload_image' ) );
        add_action( 'wp_ajax_nopriv_mi_vector_upload_image', array( $this, 'ajax_upload_image' ) );

        // Guardado de diseño terminado (SVG + Vista previa PNG)
        add_action( 'wp_ajax_mi_vector_save_design', array( $this, 'ajax_save_design' ) );
        add_action( 'wp_ajax_nopriv_mi_vector_save_design', array( $this, 'ajax_save_design' ) );

        // Obtener elemento prediseñado (en Base64 o SVG limpio para incrustar en lienzo)
        add_action( 'wp_ajax_mi_vector_get_element_data', array( $this, 'ajax_get_element_data' ) );
        add_action( 'wp_ajax_nopriv_mi_vector_get_element_data', array( $this, 'ajax_get_element_data' ) );

        // Acciones de administración para subir o eliminar elementos de la biblioteca
        add_action( 'admin_post_mi_vector_upload_elements', array( $this, 'handle_admin_upload_elements' ) );
        add_action( 'admin_post_mi_vector_delete_element', array( $this, 'handle_admin_delete_element' ) );
    }

    /**
     * Reglas .htaccess endurecidas para directorios de almacenamiento
     */
    private static function get_htaccess_rules() {
        return implode( "\n", array(
            'Options -Indexes',
            '<FilesMatch "\.(php|php5|php7|php8|phtml|phar|pl|py|cgi|sh)$">',
            '    Order Allow,Deny',
            '    Deny from all',
            '</FilesMatch>',
            '<IfModule mod_headers.c>',
            '    Header set X-Content-Type-Options "nosniff"',
            '    <FilesMatch "\.svg$">',
            '        Header set Content-Security-Policy "default-src \'none\'; style-src \'unsafe-inline\'; img-src data:; sandbox"',
            '    </FilesMatch>',
            '</IfModule>',
        ) );
    }

    /**
     * Directorio base para archivos de Mi Vector
     */
    public static function get_storage_dirs() {
        $wp_upload = wp_upload_dir();
        $base_dir  = $wp_upload['basedir'] . '/' . self::$upload_subfolder;
        $base_url  = $wp_upload['baseurl'] . '/' . self::$upload_subfolder;

        $designs_dir  = $base_dir . '/designs';
        $designs_url  = $base_url . '/designs';

        $uploads_dir  = $base_dir . '/customer-uploads';
        $uploads_url  = $base_url . '/customer-uploads';

        $elements_dir = $base_dir . '/elements';
        $elements_url = $base_url . '/elements';

        $htaccess = self::get_htaccess_rules();

        foreach ( array( $designs_dir, $uploads_dir, $elements_dir ) as $dir ) {
            if ( ! file_exists( $dir ) ) {
                wp_mkdir_p( $dir );
            }
            if ( ! file_exists( $dir . '/index.php' ) ) {
                @file_put_contents( $dir . '/index.php', '<?php // Silencio.' );
            }
            @file_put_contents( $dir . '/.htaccess', $htaccess );
        }

        // Sembrar elementos iniciales de ejemplo si aún no se han inicializado
        self::maybe_seed_starter_elements( $elements_dir );

        return array(
            'designs_path'  => $designs_dir,
            'designs_url'   => $designs_url,
            'uploads_path'  => $uploads_dir,
            'uploads_url'   => $uploads_url,
            'elements_path' => $elements_dir,
            'elements_url'  => $elements_url,
        );
    }

    /**
     * Crea carpetas de ejemplo con vectores iniciales la primera vez
     */
    private static function maybe_seed_starter_elements( $elements_dir ) {
        $seeded_flag = $elements_dir . '/.seeded_v1';
        if ( file_exists( $seeded_flag ) ) {
            return;
        }

        $starters = array(
            'insignias' => array(
                'corona-real.svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 100"><path fill="#eab308" d="M10 80 L20 30 L45 55 L60 20 L75 55 L100 30 L110 80 Z"/><rect x="10" y="84" width="100" height="8" rx="4" fill="#ca8a04"/></svg>',
                'escudo-premium.svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 120"><path fill="#1e293b" d="M50 8 L90 24 L90 60 C90 90 50 112 50 112 C50 112 10 90 10 60 L10 24 Z"/><path fill="#eab308" d="M50 28 L56 44 L73 44 L59 54 L64 70 L50 60 L36 70 L41 54 L27 44 L44 44 Z"/></svg>',
                'trofeo-campeon.svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 120"><path fill="#f59e0b" d="M25 15 H75 V45 C75 65 60 75 50 75 C40 75 25 65 25 45 Z"/><path fill="none" stroke="#f59e0b" stroke-width="6" d="M25 25 H12 V40 C12 50 20 55 26 55 M75 25 H88 V40 C88 50 80 55 74 55"/><rect x="44" y="74" width="12" height="22" fill="#d97706"/><rect x="28" y="96" width="44" height="12" rx="3" fill="#1e293b"/></svg>',
            ),
            'iconos' => array(
                'rayo-energia.svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 120"><polygon fill="#eab308" points="60,5 15,68 48,68 38,115 85,50 52,50"/></svg>',
                'fuego-llama.svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 120"><path fill="#ef4444" d="M52 8 C52 8 88 40 82 78 C78 102 60 114 48 114 C25 114 14 94 18 70 C22 48 42 38 52 8 Z"/><path fill="#f59e0b" d="M50 48 C50 48 70 68 65 92 C62 106 50 114 44 114 C32 114 26 102 30 88 C34 74 44 68 50 48 Z"/></svg>',
                'taza-cafe.svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 100"><path fill="#0f172a" d="M20 30 H85 V65 C85 82 72 92 52 92 C32 92 20 82 20 65 Z"/><path fill="none" stroke="#0f172a" stroke-width="8" d="M85 38 H98 C105 38 108 44 108 52 C108 60 105 66 98 66 H85"/><path fill="none" stroke="#64748b" stroke-width="4" stroke-linecap="round" d="M38 20 Q42 10 38 4 M54 20 Q58 10 54 4 M70 20 Q74 10 70 4"/></svg>',
            ),
            'decoracion' => array(
                'cinta-banner.svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 70"><polygon fill="#4338ca" points="10,20 40,20 30,40 40,60 10,60 22,40"/><polygon fill="#4338ca" points="230,20 200,20 210,40 200,60 230,60 218,40"/><rect x="30" y="10" width="180" height="42" rx="4" fill="#6366f1"/></svg>',
                'estrellas-cinco.svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 220 50"><g fill="#eab308"><polygon points="22,5 27,18 40,18 30,26 34,40 22,31 10,40 14,26 4,18 17,18"/><polygon points="66,5 71,18 84,18 74,26 78,40 66,31 54,40 58,26 48,18 61,18"/><polygon points="110,2 116,17 132,17 119,27 124,43 110,33 96,43 101,27 88,17 104,17"/><polygon points="154,5 159,18 172,18 162,26 166,40 154,31 142,40 146,26 136,18 149,18"/><polygon points="198,5 203,18 216,18 206,26 210,40 198,31 186,40 190,26 180,18 193,18"/></g></svg>',
            ),
        );

        foreach ( $starters as $folder => $files ) {
            $sub_dir = $elements_dir . '/' . $folder;
            if ( ! file_exists( $sub_dir ) ) {
                wp_mkdir_p( $sub_dir );
            }
            foreach ( $files as $filename => $svg ) {
                $target = $sub_dir . '/' . $filename;
                if ( ! file_exists( $target ) ) {
                    @file_put_contents( $target, '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $svg );
                }
            }
        }

        @file_put_contents( $seeded_flag, time() );
    }

    /**
     * Escanea la carpeta de elementos (wp-content/uploads/mi-vector/elements/)
     * y devuelve todas las categorías y archivos disponibles.
     *
     * @return array { categories: array, items: array }
     */
    public static function get_elements_library() {
        $dirs         = self::get_storage_dirs();
        $base_path    = $dirs['elements_path'];
        $base_url     = $dirs['elements_url'];
        $allowed_exts = array( 'svg', 'png', 'webp', 'jpg', 'jpeg' );

        $categories = array();
        $items      = array();

        if ( ! is_dir( $base_path ) ) {
            return array( 'categories' => $categories, 'items' => $items );
        }

        $entries = scandir( $base_path );
        foreach ( $entries as $entry ) {
            if ( '.' === $entry || '..' === $entry || 0 === strpos( $entry, '.' ) || 'index.php' === $entry ) {
                continue;
            }

            $full_path = $base_path . '/' . $entry;

            if ( is_dir( $full_path ) ) {
                $cat_slug  = sanitize_title( $entry );
                $cat_label = ucwords( str_replace( array( '-', '_' ), ' ', $entry ) );
                $categories[ $cat_slug ] = array(
                    'slug'   => $cat_slug,
                    'folder' => $entry,
                    'label'  => $cat_label,
                );

                $sub_entries = scandir( $full_path );
                foreach ( $sub_entries as $sub ) {
                    if ( '.' === $sub || '..' === $sub || 0 === strpos( $sub, '.' ) || 'index.php' === $sub ) {
                        continue;
                    }
                    $sub_path = $full_path . '/' . $sub;
                    if ( is_file( $sub_path ) ) {
                        $ext = strtolower( pathinfo( $sub, PATHINFO_EXTENSION ) );
                        if ( in_array( $ext, $allowed_exts, true ) ) {
                            $items[] = array(
                                'name'           => ucwords( str_replace( array( '-', '_' ), ' ', pathinfo( $sub, PATHINFO_FILENAME ) ) ),
                                'filename'       => $sub,
                                'category'       => $cat_slug,
                                'category_label' => $cat_label,
                                'rel_path'       => $entry . '/' . $sub,
                                'url'            => $base_url . '/' . rawurlencode( $entry ) . '/' . rawurlencode( $sub ),
                                'is_svg'         => 'svg' === $ext,
                            );
                        }
                    }
                }
            } elseif ( is_file( $full_path ) ) {
                $ext = strtolower( pathinfo( $entry, PATHINFO_EXTENSION ) );
                if ( in_array( $ext, $allowed_exts, true ) ) {
                    if ( ! isset( $categories['general'] ) ) {
                        $categories['general'] = array(
                            'slug'   => 'general',
                            'folder' => '',
                            'label'  => __( 'General', 'mi-vector' ),
                        );
                    }
                    $items[] = array(
                        'name'           => ucwords( str_replace( array( '-', '_' ), ' ', pathinfo( $entry, PATHINFO_FILENAME ) ) ),
                        'filename'       => $entry,
                        'category'       => 'general',
                        'category_label' => __( 'General', 'mi-vector' ),
                        'rel_path'       => $entry,
                        'url'            => $base_url . '/' . rawurlencode( $entry ),
                        'is_svg'         => 'svg' === $ext,
                    );
                }
            }
        }

        return array(
            'categories' => array_values( $categories ),
            'items'      => $items,
        );
    }

    /**
     * Endpoint AJAX para entregar un elemento prediseñado listo para colocar en el lienzo
     */
    public function ajax_get_element_data() {
        check_ajax_referer( 'mi_vector_nonce', 'nonce' );

        $rel_path = isset( $_POST['rel_path'] ) ? sanitize_text_field( wp_unslash( $_POST['rel_path'] ) ) : '';
        if ( empty( $rel_path ) || strpos( $rel_path, '..' ) !== false ) {
            wp_send_json_error( array( 'message' => __( 'Ruta de elemento inválida.', 'mi-vector' ) ) );
        }

        $dirs      = self::get_storage_dirs();
        $base_real = realpath( $dirs['elements_path'] );
        $file_real = realpath( $dirs['elements_path'] . '/' . ltrim( $rel_path, '/\\' ) );

        if ( ! $base_real || ! $file_real || strpos( $file_real, $base_real ) !== 0 || ! is_file( $file_real ) ) {
            wp_send_json_error( array( 'message' => __( 'El elemento solicitado no existe.', 'mi-vector' ) ) );
        }

        $ext   = strtolower( pathinfo( $file_real, PATHINFO_EXTENSION ) );
        $bytes = @file_get_contents( $file_real );

        if ( false === $bytes ) {
            wp_send_json_error( array( 'message' => __( 'No se pudo leer el elemento.', 'mi-vector' ) ) );
        }

        if ( 'svg' === $ext ) {
            wp_send_json_success( array(
                'is_svg'      => true,
                'svg_content' => $bytes,
            ) );
        } else {
            $mime = 'image/png';
            if ( 'jpg' === $ext || 'jpeg' === $ext ) {
                $mime = 'image/jpeg';
            } elseif ( 'webp' === $ext ) {
                $mime = 'image/webp';
            }
            wp_send_json_success( array(
                'is_svg'   => false,
                'data_url' => 'data:' . $mime . ';base64,' . base64_encode( $bytes ),
            ) );
        }
    }

    /**
     * Procesa la subida en lote de elementos prediseñados desde el Admin de WordPress
     */
    public function handle_admin_upload_elements() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'No tienes permisos para realizar esta acción.', 'mi-vector' ) );
        }

        check_admin_referer( 'mi_vector_admin_elements', 'mi_vector_elements_nonce' );

        $category_raw = isset( $_POST['element_category'] ) ? sanitize_text_field( wp_unslash( $_POST['element_category'] ) ) : 'general';
        $folder_name  = sanitize_file_name( strtolower( $category_raw ) );
        if ( empty( $folder_name ) ) {
            $folder_name = 'general';
        }

        $dirs       = self::get_storage_dirs();
        $target_dir = $dirs['elements_path'] . '/' . $folder_name;

        if ( ! file_exists( $target_dir ) ) {
            wp_mkdir_p( $target_dir );
        }

        $uploaded_count = 0;
        $allowed_exts   = array( 'svg', 'png', 'webp', 'jpg', 'jpeg' );

        if ( ! empty( $_FILES['element_files']['name'] ) && is_array( $_FILES['element_files']['name'] ) ) {
            $total = count( $_FILES['element_files']['name'] );

            for ( $i = 0; $i < $total; $i++ ) {
                if ( empty( $_FILES['element_files']['tmp_name'][ $i ] ) || UPLOAD_ERR_OK !== $_FILES['element_files']['error'][ $i ] ) {
                    continue;
                }

                $orig_name = $_FILES['element_files']['name'][ $i ];
                $tmp_name  = $_FILES['element_files']['tmp_name'][ $i ];
                $ext       = strtolower( pathinfo( $orig_name, PATHINFO_EXTENSION ) );

                if ( ! in_array( $ext, $allowed_exts, true ) ) {
                    continue;
                }

                $safe_filename = sanitize_file_name( pathinfo( $orig_name, PATHINFO_FILENAME ) ) . '.' . $ext;
                $dest_path     = $target_dir . '/' . $safe_filename;

                if ( 'svg' === $ext ) {
                    $raw_svg   = @file_get_contents( $tmp_name );
                    $clean_svg = self::sanitize_svg( $raw_svg );
                    if ( false !== $clean_svg && false !== @file_put_contents( $dest_path, $clean_svg ) ) {
                        $uploaded_count++;
                    }
                } else {
                    $img_info = @getimagesize( $tmp_name );
                    if ( false !== $img_info && move_uploaded_file( $tmp_name, $dest_path ) ) {
                        $uploaded_count++;
                    }
                }
            }
        }

        wp_safe_redirect( add_query_arg( array(
            'page'     => 'mi-vector-shapes',
            'uploaded' => $uploaded_count,
        ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Elimina un elemento de la biblioteca desde el Admin
     */
    public function handle_admin_delete_element() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'No tienes permisos para realizar esta acción.', 'mi-vector' ) );
        }

        check_admin_referer( 'mi_vector_delete_element' );

        $rel_path = isset( $_GET['rel_path'] ) ? sanitize_text_field( wp_unslash( $_GET['rel_path'] ) ) : '';
        if ( ! empty( $rel_path ) && strpos( $rel_path, '..' ) === false ) {
            $dirs      = self::get_storage_dirs();
            $base_real = realpath( $dirs['elements_path'] );
            $file_real = realpath( $dirs['elements_path'] . '/' . ltrim( $rel_path, '/\\' ) );

            // Verificar que el archivo esté estrictamente al menos un nivel dentro de elements_path
            if ( $base_real && $file_real && strpos( $file_real, $base_real ) === 0 && $file_real !== $base_real && is_file( $file_real ) ) {
                @unlink( $file_real );
            }
        }

        wp_safe_redirect( add_query_arg( array(
            'page'    => 'mi-vector-shapes',
            'deleted' => 1,
        ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Sanitiza contenido XML/SVG contra XSS y entidades externas (XXE)
     *
     * @param string $svg_content Contenido SVG crudo.
     * @return string|false Contenido SVG limpio o false si es inválido/peligroso.
     */
    public static function sanitize_svg( $svg_content ) {
        if ( empty( $svg_content ) || ! is_string( $svg_content ) ) {
            return false;
        }

        if ( preg_match( '/<!ENTITY/i', $svg_content ) ) {
            return false;
        }

        if ( stripos( $svg_content, '<svg' ) === false || stripos( $svg_content, '</svg>' ) === false ) {
            return false;
        }

        $dangerous_tags = array( 'script', 'foreignObject', 'iframe', 'object', 'embed', 'applet', 'meta' );
        foreach ( $dangerous_tags as $tag ) {
            $svg_content = preg_replace( '#<' . $tag . '\b[^>]*>.*?</' . $tag . '>#is', '', $svg_content );
            $svg_content = preg_replace( '#<' . $tag . '\b[^>]*/>#is', '', $svg_content );
        }

        $svg_content = preg_replace( '/\s+on[a-zA-Z]+\s*=\s*(["\']).*?\1/is', '', $svg_content );
        $svg_content = preg_replace( '/\s+on[a-zA-Z]+\s*=\s*[^\s>]+/is', '', $svg_content );
        $svg_content = preg_replace( '/(href|xlink:href)\s*=\s*(["\'])\s*(javascript|vbscript):.*?\2/is', '$1=$2#$2', $svg_content );

        return $svg_content;
    }

    /**
     * Valida un token de diseño y resuelve sus URLs reales en el servidor
     */
    public static function resolve_design_by_token( $token ) {
        $token = sanitize_text_field( $token );
        if ( ! preg_match( '/^vector_\d+_\d+_[a-zA-Z0-9]{6,12}$/', $token ) ) {
            return false;
        }

        $dirs     = self::get_storage_dirs();
        $svg_file = $dirs['designs_path'] . '/' . $token . '.svg';

        if ( ! is_file( $svg_file ) ) {
            return false;
        }

        $svg_url      = $dirs['designs_url'] . '/' . $token . '.svg';
        $preview_file = $dirs['designs_path'] . '/' . $token . '-preview.png';
        $preview_url  = is_file( $preview_file )
            ? $dirs['designs_url'] . '/' . $token . '-preview.png'
            : $svg_url;

        return array(
            'token'       => $token,
            'svg_url'     => $svg_url,
            'preview_url' => $preview_url,
        );
    }

    /**
     * Subida de logo PNG/JPG/SVG al lienzo de diseño
     */
    public function ajax_upload_image() {
        check_ajax_referer( 'mi_vector_nonce', 'nonce' );

        if ( empty( $_FILES['logo_file'] ) || empty( $_FILES['logo_file']['tmp_name'] ) ) {
            wp_send_json_error( array( 'message' => __( 'No se recibió ningún archivo.', 'mi-vector' ) ) );
        }

        $file         = $_FILES['logo_file'];
        $allowed_exts = array( 'png', 'jpg', 'jpeg', 'svg', 'webp' );
        $path_info    = pathinfo( $file['name'] );
        $ext          = strtolower( isset( $path_info['extension'] ) ? $path_info['extension'] : '' );

        if ( ! in_array( $ext, $allowed_exts, true ) ) {
            wp_send_json_error( array( 'message' => __( 'Solo se admiten archivos PNG, JPG, WEBP o SVG.', 'mi-vector' ) ) );
        }

        if ( $file['size'] > 15 * 1024 * 1024 ) {
            wp_send_json_error( array( 'message' => __( 'El archivo supera el tamaño máximo de 15 MB.', 'mi-vector' ) ) );
        }

        $dirs      = self::get_storage_dirs();
        $safe_name = sprintf( 'logo_%s_%s.%s', time(), wp_generate_password( 6, false ), $ext );
        $dest_path = $dirs['uploads_path'] . '/' . $safe_name;
        $dest_url  = $dirs['uploads_url'] . '/' . $safe_name;

        $mime_type = 'image/png';

        if ( 'svg' === $ext ) {
            $raw_svg   = @file_get_contents( $file['tmp_name'] );
            $clean_svg = self::sanitize_svg( $raw_svg );
            if ( false === $clean_svg ) {
                wp_send_json_error( array( 'message' => __( 'El archivo SVG no es válido o contiene código no permitido.', 'mi-vector' ) ) );
            }
            if ( false === @file_put_contents( $dest_path, $clean_svg ) ) {
                wp_send_json_error( array( 'message' => __( 'Error al guardar el vector en el servidor.', 'mi-vector' ) ) );
            }
            $mime_type = 'image/svg+xml';
        } else {
            $img_info      = @getimagesize( $file['tmp_name'] );
            $allowed_mimes = array( 'image/png', 'image/jpeg', 'image/webp' );
            if ( false === $img_info || ! in_array( $img_info['mime'], $allowed_mimes, true ) ) {
                wp_send_json_error( array( 'message' => __( 'El archivo subido no es una imagen válida.', 'mi-vector' ) ) );
            }
            $mime_type = $img_info['mime'];

            if ( ! move_uploaded_file( $file['tmp_name'], $dest_path ) ) {
                wp_send_json_error( array( 'message' => __( 'Error al guardar la imagen en el servidor.', 'mi-vector' ) ) );
            }
        }

        $file_bytes = @file_get_contents( $dest_path );
        $data_url   = $file_bytes ? 'data:' . $mime_type . ';base64,' . base64_encode( $file_bytes ) : $dest_url;

        wp_send_json_success( array(
            'url'      => $dest_url,
            'data_url' => $data_url,
            'filename' => sanitize_file_name( $file['name'] ),
            'is_svg'   => 'svg' === $ext,
        ) );
    }

    /**
     * Guarda el diseño final generado en SVG vectorial + vista previa PNG
     */
    public function ajax_save_design() {
        check_ajax_referer( 'mi_vector_nonce', 'nonce' );

        $svg_raw      = isset( $_POST['svg_data'] ) ? wp_unslash( $_POST['svg_data'] ) : '';
        $preview_data = isset( $_POST['preview_data'] ) ? $_POST['preview_data'] : '';
        $product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

        if ( empty( $svg_raw ) ) {
            wp_send_json_error( array( 'message' => __( 'No se recibieron datos de diseño vectorial.', 'mi-vector' ) ) );
        }

        if ( strlen( $svg_raw ) > 15 * 1024 * 1024 ) {
            wp_send_json_error( array( 'message' => __( 'El diseño supera el tamaño máximo permitido.', 'mi-vector' ) ) );
        }

        $svg_data = self::sanitize_svg( $svg_raw );
        if ( false === $svg_data ) {
            wp_send_json_error( array( 'message' => __( 'El formato SVG recibido es inválido.', 'mi-vector' ) ) );
        }

        $dirs  = self::get_storage_dirs();
        $token = sprintf( 'vector_%d_%s_%s', $product_id, time(), wp_generate_password( 6, false ) );

        $svg_filename = $token . '.svg';
        $svg_path     = $dirs['designs_path'] . '/' . $svg_filename;
        $svg_url      = $dirs['designs_url'] . '/' . $svg_filename;

        if ( strpos( $svg_data, '<?xml' ) === false ) {
            $svg_data = '<?xml version="1.0" encoding="UTF-8" standalone="no"?>' . "\n" . $svg_data;
        }

        file_put_contents( $svg_path, $svg_data );

        $preview_url = '';
        if ( ! empty( $preview_data ) && preg_match( '/^data:image\/png;base64,/', $preview_data ) ) {
            $data = substr( $preview_data, strpos( $preview_data, ',' ) + 1 );
            $data = base64_decode( $data, true );

            if ( false !== $data && strlen( $data ) <= 10 * 1024 * 1024 ) {
                $preview_filename = $token . '-preview.png';
                $preview_path     = $dirs['designs_path'] . '/' . $preview_filename;
                $preview_url      = $dirs['designs_url'] . '/' . $preview_filename;
                file_put_contents( $preview_path, $data );
            }
        }

        wp_send_json_success( array(
            'token'       => $token,
            'svg_url'     => $svg_url,
            'preview_url' => $preview_url ?: $svg_url,
        ) );
    }
}
