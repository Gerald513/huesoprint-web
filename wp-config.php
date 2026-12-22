<?php
/**
 * Configuración de WordPress lista para producción en EasyPanel (Docker)
 * y desarrollo local en XAMPP (vía wp-config-local.php).
 */

if ( file_exists( __DIR__ . '/wp-config-local.php' ) ) {
	require_once __DIR__ . '/wp-config-local.php';
} else {
	// Helper para leer variables de entorno con valor por defecto
	$env_or = static function ( $key, $default = '' ) {
		$val = getenv( $key );
		return ( false !== $val && '' !== $val ) ? $val : $default;
	};

	// ** Ajustes de MySQL desde Variables de Entorno ** //
	define( 'DB_NAME', $env_or( 'WORDPRESS_DB_NAME', 'huesoprint' ) );
	define( 'DB_USER', $env_or( 'WORDPRESS_DB_USER', 'wordpress' ) );
	define( 'DB_PASSWORD', $env_or( 'WORDPRESS_DB_PASSWORD', '' ) );
	define( 'DB_HOST', $env_or( 'WORDPRESS_DB_HOST', 'mysql:3306' ) );
	define( 'DB_CHARSET', 'utf8mb4' );
	define( 'DB_COLLATE', '' );

	// ** Claves únicas de autenticación desde Variables de Entorno ** //
	define( 'AUTH_KEY',         $env_or( 'WORDPRESS_AUTH_KEY',         'change-me-in-easypanel' ) );
	define( 'SECURE_AUTH_KEY',  $env_or( 'WORDPRESS_SECURE_AUTH_KEY',  'change-me-in-easypanel' ) );
	define( 'LOGGED_IN_KEY',    $env_or( 'WORDPRESS_LOGGED_IN_KEY',    'change-me-in-easypanel' ) );
	define( 'NONCE_KEY',        $env_or( 'WORDPRESS_NONCE_KEY',        'change-me-in-easypanel' ) );
	define( 'AUTH_SALT',        $env_or( 'WORDPRESS_AUTH_SALT',        'change-me-in-easypanel' ) );
	define( 'SECURE_AUTH_SALT', $env_or( 'WORDPRESS_SECURE_AUTH_SALT', 'change-me-in-easypanel' ) );
	define( 'LOGGED_IN_SALT',   $env_or( 'WORDPRESS_LOGGED_IN_SALT',   'change-me-in-easypanel' ) );
	define( 'NONCE_SALT',       $env_or( 'WORDPRESS_NONCE_SALT',       'change-me-in-easypanel' ) );

	$table_prefix = $env_or( 'WORDPRESS_TABLE_PREFIX', 'wp_' );

	define( 'WP_DEBUG', filter_var( $env_or( 'WP_DEBUG', 'false' ), FILTER_VALIDATE_BOOLEAN ) );
	define( 'FS_METHOD', 'direct' );

	// Soporte de HTTPS detrás de Proxy Inverso (EasyPanel / Traefik)
	if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && false !== strpos( $_SERVER['HTTP_X_FORWARDED_PROTO'], 'https' ) ) {
		$_SERVER['HTTPS'] = 'on';
	}

	// URL dinámica o configurada por variable de entorno (WP_HOME / WP_SITEURL)
	$wp_home = $env_or( 'WP_HOME', '' );
	$wp_site = $env_or( 'WP_SITEURL', '' );
	if ( '' !== $wp_home ) {
		define( 'WP_HOME', rtrim( $wp_home, '/' ) );
	}
	if ( '' !== $wp_site ) {
		define( 'WP_SITEURL', rtrim( $wp_site, '/' ) );
	} elseif ( '' !== $wp_home ) {
		define( 'WP_SITEURL', rtrim( $wp_home, '/' ) );
	}
}

/* ¡Eso es todo, deja de editar! Feliz blogging */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
