<?php
/**
 * Configuración de WordPress lista para EasyPanel (Docker) y XAMPP local.
 */

if ( file_exists( __DIR__ . '/wp-config-local.php' ) ) {
	require_once __DIR__ . '/wp-config-local.php';
} else {
	$env_or = static function ( $key, $default = '' ) {
		$val = getenv( $key );
		return ( false !== $val && '' !== $val ) ? $val : $default;
	};

	// Base de datos (únicas 4 variables necesarias en EasyPanel)
	define( 'DB_NAME', $env_or( 'WORDPRESS_DB_NAME', 'huesoprint' ) );
	define( 'DB_USER', $env_or( 'WORDPRESS_DB_USER', 'wordpress' ) );
	define( 'DB_PASSWORD', $env_or( 'WORDPRESS_DB_PASSWORD', '' ) );
	define( 'DB_HOST', $env_or( 'WORDPRESS_DB_HOST', 'probando_mysql:3306' ) );
	define( 'DB_CHARSET', 'utf8mb4' );
	define( 'DB_COLLATE', '' );

	// Claves/Salts automáticas persistentes (no requieren variables de entorno)
	$salts_file = __DIR__ . '/wp-content/uploads/.wp-salts.php';
	if ( ! file_exists( $salts_file ) && is_writable( dirname( $salts_file ) ) ) {
		$keys = array(
			'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY',
			'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT',
		);
		$php = "<?php\n";
		foreach ( $keys as $k ) {
			$secret = bin2hex( random_bytes( 32 ) );
			$php .= "define( '{$k}', '{$secret}' );\n";
		}
		@file_put_contents( $salts_file, $php );
	}
	if ( file_exists( $salts_file ) ) {
		require_once $salts_file;
	}

	$table_prefix = $env_or( 'WORDPRESS_TABLE_PREFIX', 'wp_' );
	define( 'WP_DEBUG', false );
	define( 'FS_METHOD', 'direct' );

	// Soporte HTTPS detrás del proxy de EasyPanel + URL automática
	if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && false !== strpos( $_SERVER['HTTP_X_FORWARDED_PROTO'], 'https' ) ) {
		$_SERVER['HTTPS'] = 'on';
	}
	if ( ! empty( $_SERVER['HTTP_HOST'] ) ) {
		$scheme = ( ! empty( $_SERVER['HTTPS'] ) && 'off' !== $_SERVER['HTTPS'] ) ? 'https' : 'http';
		$auto_url = $scheme . '://' . $_SERVER['HTTP_HOST'];
		define( 'WP_HOME', $env_or( 'WP_HOME', $auto_url ) );
		define( 'WP_SITEURL', $env_or( 'WP_SITEURL', $auto_url ) );
	}
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
