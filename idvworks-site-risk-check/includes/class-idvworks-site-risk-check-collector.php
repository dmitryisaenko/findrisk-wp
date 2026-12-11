<?php
/**
 * What the website is made of: versions and settings.
 *
 * @package Idvworks_Site_Risk_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads, never writes.
 *
 * WordPress' own helpers that would write are avoided on purpose: wp_get_themes() stores a transient, get_transient()
 * deletes an expired one, wp_upload_dir() creates a folder.
 */
final class Idvworks_Site_Risk_Check_Collector {

	const FORMAT     = 1;
	const MAX_ADMINS = 100;

	/**
	 * Everything except the files.
	 *
	 * @return array<string, mixed>
	 */
	public static function site() {
		return array(
			'format'    => self::FORMAT,
			'plugin'    => IDVWORKS_SITE_RISK_CHECK_VERSION,
			'address'   => home_url( '/' ),
			'collected' => gmdate( 'Y-m-d\TH:i:s\Z' ),
			'wordpress' => self::wordpress(),
			'server'    => self::server(),
			'plugins'   => self::plugins(),
			'themes'    => self::themes(),
			'settings'  => self::settings(),
			'admins'    => self::admins(),
		);
	}

	/**
	 * The version from WordPress' own file: the variable in memory can be changed by a plugin that hides it, and the
	 * check of the core files would then compare them with another version's checksums. The file is read as text,
	 * never run; the variables in memory only when it cannot be read.
	 *
	 * @return array<string, mixed>
	 */
	private static function wordpress() {
		global $wp_version, $wp_local_package;

		$source  = is_readable( ABSPATH . WPINC . '/version.php' ) ? (string) file_get_contents( ABSPATH . WPINC . '/version.php' ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$version = self::assigned( $source, 'wp_version' );
		$locale  = self::assigned( $source, 'wp_local_package' );
		if ( null === $version ) {
			$version = $wp_version;
			$locale  = isset( $wp_local_package ) ? $wp_local_package : null;
		}

		return array(
			'version'   => self::text( $version, 40 ),
			'locale'    => self::text( null === $locale ? 'en_US' : $locale, 20 ),
			'multisite' => is_multisite(),
		);
	}

	/**
	 * The string a variable is given in a PHP file's text, as WordPress writes version.php: $name = '...';
	 *
	 * @param string $source The file's text.
	 * @param string $name   The variable, without the dollar sign.
	 * @return string|null
	 */
	private static function assigned( $source, $name ) {
		return preg_match( '/^\s*\$' . $name . '\s*=\s*[\'"]([^\'"]+)[\'"]\s*;/m', $source, $match ) ? $match[1] : null;
	}

	/**
	 * PHP and the database.
	 *
	 * @return array<string, mixed>
	 */
	private static function server() {
		global $wpdb;

		// db_version() says "5.5.5" about any MariaDB on an older WordPress; the server itself tells the truth.
		$version = (string) $wpdb->get_var( 'SELECT VERSION()' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return array(
			'php'      => PHP_VERSION,
			'database' => preg_match( '/^(?:5\.5\.5-)?(\d+(?:\.\d+)+)/', $version, $found ) ? $found[1] : null,
			'mariadb'  => false !== stripos( $version, 'mariadb' ),
		);
	}

	/**
	 * Every plugin on the disk, switched off ones too, and the ones WordPress loads by itself.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function plugins() {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$out = array();
		foreach ( get_plugins() as $file => $data ) {
			$out[] = array(
				'slug'    => self::text( self::slug( $file ), 100 ),
				'name'    => self::text( $data['Name'], 150 ),
				'version' => self::text( $data['Version'], 40 ),
				'kind'    => 'plugin',
				'active'  => is_plugin_active( $file ),
			);
		}
		foreach ( get_mu_plugins() as $file => $data ) {
			$out[] = self::always_on( $file, $data, 'mu' );
		}
		foreach ( get_dropins() as $file => $data ) {
			$out[] = self::always_on( $file, $data, 'dropin' );
		}

		return $out;
	}

	/**
	 * A plugin that cannot be switched off.
	 *
	 * @param string               $file Its file.
	 * @param array<string, mixed> $data Its header.
	 * @param string               $kind mu or dropin.
	 * @return array<string, mixed>
	 */
	private static function always_on( $file, $data, $kind ) {
		return array(
			'slug'    => self::text( self::slug( $file ), 100 ),
			'name'    => self::text( $data['Name'], 150 ),
			'version' => self::text( $data['Version'], 40 ),
			'kind'    => $kind,
			'active'  => true,
		);
	}

	/**
	 * The folder of a plugin, or the file name of one that has no folder.
	 *
	 * @param string $file Path inside the plugins folder.
	 * @return string
	 */
	private static function slug( $file ) {
		$folder = dirname( $file );

		return '.' === $folder ? basename( $file, '.php' ) : $folder;
	}

	/**
	 * Every theme on the disk, read straight from its style.css.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function themes() {
		global $wp_theme_directories;

		$roots  = is_array( $wp_theme_directories ) && $wp_theme_directories ? $wp_theme_directories : array( WP_CONTENT_DIR . '/themes' );
		$in_use = array( get_stylesheet(), get_template() );
		$out    = array();
		foreach ( array_unique( $roots ) as $root ) {
			$names = @scandir( $root ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			foreach ( is_array( $names ) ? $names : array() as $name ) {
				$style = $root . '/' . $name . '/style.css';
				if ( '.' === $name[0] || ! is_readable( $style ) ) {
					continue;
				}
				$data  = get_file_data(
					$style,
					array(
						'name'    => 'Theme Name',
						'version' => 'Version',
						'parent'  => 'Template',
					)
				);
				$out[] = array(
					'slug'    => self::text( $name, 100 ),
					'name'    => self::text( $data['name'], 150 ),
					'version' => self::text( $data['version'], 40 ),
					'parent'  => self::text( $data['parent'], 100 ),
					'active'  => in_array( $name, $in_use, true ),
				);
			}
		}

		return $out;
	}

	/**
	 * Settings that decide how easy the website is to break into.
	 *
	 * @return array<string, mixed>
	 */
	private static function settings() {
		return array(
			'debug'                => self::constant_on( 'WP_DEBUG' ),
			'debug_display'        => ! defined( 'WP_DEBUG_DISPLAY' ) || (bool) WP_DEBUG_DISPLAY,
			// On or off only: the constant may hold the path of the log.
			'debug_log'            => self::constant_on( 'WP_DEBUG_LOG' ),
			'debug_log_file'       => file_exists( WP_CONTENT_DIR . '/debug.log' ),
			'file_editor_off'      => self::constant_on( 'DISALLOW_FILE_EDIT' ) || self::constant_on( 'DISALLOW_FILE_MODS' ),
			'updates_off'          => self::updates_off(),
			'anyone_can_register'  => (bool) get_option( 'users_can_register' ),
			'new_user_role'        => self::text( get_option( 'default_role' ), 60 ),
			'https'                => 0 === strpos( home_url(), 'https://' ),
		);
	}

	/**
	 * WordPress does not install even its own security releases by itself. Asked in the order WordPress asks it:
	 * WP_Automatic_Updater::is_disabled() (file changes allowed at all, then the `automatic_updater_disabled` filter
	 * with AUTOMATIC_UPDATER_DISABLED), then Core_Upgrader::should_update_to_version() for the minor releases (the
	 * `auto_update_core_minor` option, WP_AUTO_UPDATE_CORE, the `allow_minor_auto_core_updates` filter). A filter of
	 * another plugin that says "on" does not hide a DISALLOW_FILE_MODS that keeps WordPress from writing.
	 *
	 * @return bool
	 */
	private static function updates_off() {
		if ( function_exists( 'wp_is_file_mod_allowed' ) ? ! wp_is_file_mod_allowed( 'automatic_updater' ) : self::constant_on( 'DISALLOW_FILE_MODS' ) ) {
			return true;
		}
		if ( apply_filters( 'automatic_updater_disabled', self::constant_on( 'AUTOMATIC_UPDATER_DISABLED' ) ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			return true;
		}

		$minor = 'enabled' === get_site_option( 'auto_update_core_minor', 'enabled' );
		if ( defined( 'WP_AUTO_UPDATE_CORE' ) ) {
			if ( false === WP_AUTO_UPDATE_CORE ) {
				$minor = false;
			} elseif ( true === WP_AUTO_UPDATE_CORE || in_array( WP_AUTO_UPDATE_CORE, array( 'minor', 'beta', 'rc', 'development', 'branch-development' ), true ) ) {
				$minor = true;
			}
		}

		return ! apply_filters( 'allow_minor_auto_core_updates', $minor ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	}

	/**
	 * Administrators: how many, masked logins, when each was created.
	 *
	 * @return array<string, mixed>
	 */
	private static function admins() {
		$users = get_users(
			array(
				'role'    => 'administrator',
				'fields'  => array( 'user_login', 'user_registered' ),
				'orderby' => 'registered',
				'order'   => 'DESC',
			)
		);
		$list  = array();
		$named = false;
		foreach ( $users as $user ) {
			$named = $named || in_array( strtolower( $user->user_login ), array( 'admin', 'administrator' ), true );
			if ( count( $list ) < self::MAX_ADMINS ) {
				$list[] = array(
					'login'   => Idvworks_Site_Risk_Check_Mask::login( $user->user_login ),
					'created' => substr( (string) $user->user_registered, 0, 10 ),
				);
			}
		}

		return array(
			'count'       => count( $users ),
			'named_admin' => $named,
			'list'        => $list,
		);
	}

	/**
	 * Is a constant defined and switched on.
	 *
	 * @param string $name Its name.
	 * @return bool
	 */
	private static function constant_on( $name ) {
		return defined( $name ) && (bool) constant( $name );
	}

	/**
	 * Plain text of a bounded length, or null.
	 *
	 * @param mixed $value Anything.
	 * @param int   $max   Characters.
	 * @return string|null
	 */
	private static function text( $value, $max ) {
		$value = trim( wp_strip_all_tags( wp_check_invalid_utf8( (string) $value, true ) ) );

		return '' === $value ? null : mb_substr( $value, 0, $max );
	}
}
