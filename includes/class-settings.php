<?php
declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Plugin-wide settings manager.
 * Stored as a single wp_options entry with autoload=false.
 */
class WMFC_Settings {

	private const OPTION = 'wmfc_plugin_settings';

	/** In-request cache to avoid repeated get_option calls. */
	private static ?array $cache = null;

	/** Default values for every setting. */
	public static function defaults(): array {
		return [
			// Access
			'minimum_role'           => 'administrator',

			// Uninstall
			'keep_data_on_uninstall' => true,
		];
	}

	/** Return all settings, merged with defaults. */
	public static function all(): array {
		if ( self::$cache !== null ) return self::$cache;
		$saved       = get_option( self::OPTION, [] );
		self::$cache = wp_parse_args( is_array( $saved ) ? $saved : [], self::defaults() );
		return self::$cache;
	}

	/** Return a single setting value. */
	public static function get( string $key, mixed $fallback = null ): mixed {
		$all = self::all();
		return $all[ $key ] ?? $fallback;
	}

	/**
	 * Map a role name to its representative capability for current_user_can() checks.
	 */
	public static function required_capability(): string {
		$role_caps = [
			'administrator' => 'manage_options',
			'editor'        => 'edit_others_posts',
			'author'        => 'publish_posts',
			'contributor'   => 'edit_posts',
			'subscriber'    => 'read',
		];
		$role = self::get( 'minimum_role', 'administrator' );
		return $role_caps[ $role ] ?? 'manage_options';
	}

	/** Validate and save incoming settings array. Returns sanitised array. */
	public static function save( array $raw ): array {
		$s = [
			'minimum_role'         => in_array( $raw['minimum_role'] ?? '', [ 'administrator', 'editor', 'author', 'contributor', 'subscriber' ], true )
				? sanitize_text_field( $raw['minimum_role'] )
				: 'administrator',
			'keep_data_on_uninstall' => (bool) ( $raw['keep_data_on_uninstall'] ?? true ),
		];
		update_option( self::OPTION, $s, false );
		self::$cache = null;
		return $s;
	}
}
