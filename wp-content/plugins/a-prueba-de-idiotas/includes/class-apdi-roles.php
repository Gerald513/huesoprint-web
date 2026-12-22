<?php
/**
 * Gestión de Cargos (Roles) del Taller - A Prueba de Idiotas
 *
 * @package A_Prueba_De_Idiotas
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class APDI_Roles {

    const ROLE_ENCARGADA  = 'apdi_encargada';
    const ROLE_PRODUCCION = 'apdi_produccion';
    const ROLE_CAJA       = 'apdi_caja';

    /**
     * Registra los 3 cargos del taller con capacidades mínimas seguras.
     * Encargada puede editar productos y pedidos en backend blindado (sin acceso a plugins, temas ni ajustes).
     */
    public static function register_roles() {
        $base_caps = array(
            'read' => true,
        );

        $encargada_caps = array(
            'read'                       => true,
            'upload_files'               => true,
            'edit_product'               => true,
            'read_product'               => true,
            'edit_products'              => true,
            'edit_published_products'    => true,
            'publish_products'           => true,
            'edit_others_products'       => true,
            'assign_product_terms'       => true,
            'edit_shop_order'            => true,
            'read_shop_order'            => true,
            'edit_shop_orders'           => true,
            'edit_others_shop_orders'    => true,
            'read_private_shop_orders'   => true,
            'edit_published_shop_orders' => true,
        );

        $enc_role = get_role( self::ROLE_ENCARGADA );
        if ( ! $enc_role ) {
            add_role( self::ROLE_ENCARGADA, __( 'Encargada de Taller', 'a-prueba-de-idiotas' ), $encargada_caps );
        } else {
            foreach ( $encargada_caps as $cap => $grant ) {
                if ( ! $enc_role->has_cap( $cap ) ) {
                    $enc_role->add_cap( $cap, $grant );
                }
            }
        }

        if ( ! get_role( self::ROLE_PRODUCCION ) ) {
            add_role( self::ROLE_PRODUCCION, __( 'Producción / Impresor', 'a-prueba-de-idiotas' ), $base_caps );
        }

        if ( ! get_role( self::ROLE_CAJA ) ) {
            add_role( self::ROLE_CAJA, __( 'Caja / Recepción', 'a-prueba-de-idiotas' ), $base_caps );
        }
    }

    /**
     * Retorna el cargo actual del usuario ('admin', 'encargada', 'produccion', 'caja' o '')
     */
    public static function get_user_staff_role( $user_id = 0 ) {
        $user = $user_id ? get_userdata( $user_id ) : wp_get_current_user();
        if ( ! $user || ! $user->exists() ) {
            return '';
        }

        if ( user_can( $user, 'manage_options' ) ) {
            return 'admin';
        }

        $roles = (array) $user->roles;
        if ( in_array( self::ROLE_ENCARGADA, $roles, true ) ) {
            return 'encargada';
        }
        if ( in_array( self::ROLE_PRODUCCION, $roles, true ) ) {
            return 'produccion';
        }
        if ( in_array( self::ROLE_CAJA, $roles, true ) ) {
            return 'caja';
        }

        return '';
    }

    public static function is_staff_member( $user_id = 0 ) {
        $role = self::get_user_staff_role( $user_id );
        return in_array( $role, array( 'encargada', 'produccion', 'caja' ), true );
    }

    public static function can_access_portal( $user_id = 0 ) {
        return '' !== self::get_user_staff_role( $user_id );
    }

    public static function can_manage_products( $user_id = 0 ) {
        return in_array( self::get_user_staff_role( $user_id ), array( 'admin', 'encargada' ), true );
    }

    public static function can_manage_staff( $user_id = 0 ) {
        return in_array( self::get_user_staff_role( $user_id ), array( 'admin', 'encargada' ), true );
    }

    public static function can_quote_orders( $user_id = 0 ) {
        return in_array( self::get_user_staff_role( $user_id ), array( 'admin', 'encargada' ), true );
    }

    public static function can_approve_payments( $user_id = 0 ) {
        return in_array( self::get_user_staff_role( $user_id ), array( 'admin', 'encargada', 'caja' ), true );
    }

    public static function can_update_production( $user_id = 0 ) {
        return in_array( self::get_user_staff_role( $user_id ), array( 'admin', 'encargada', 'produccion' ), true );
    }

    public static function get_role_label( $role_key ) {
        $labels = array(
            'admin'      => '👑 Administrador Full',
            'encargada'  => '📋 Encargada de Taller',
            'produccion' => '🖨️ Producción / Impresor',
            'caja'       => '💳 Caja / Recepción',
        );
        return isset( $labels[ $role_key ] ) ? $labels[ $role_key ] : $role_key;
    }
}
