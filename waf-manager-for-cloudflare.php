<?php
/**
 * Plugin Name:       WAF Manager for Cloudflare
 * Plugin URI:        https://wpwafmanager.com
 * Description:       Visual Cloudflare WAF rule builder. Deploy five battle-tested security rules to any Cloudflare zone in one click — no API docs or expression language required.
 * Version:           1.0.23
 * Requires at least: 6.0
 * Tested up to:      7.1
 * Requires PHP:      8.0
 * Author:            ja1me4
 * Author URI:        https://www.wpwafmanager.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       waf-manager-for-cloudflare
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

// ── Coexistence guard ─────────────────────────────────────────────────────────
// The full "WP WAF Manager" plugin can be installed alongside this build. This
// build uses its own WMFC_ prefix, so the two never collide at the PHP level.
// When the full version is active this build stands down before registering any
// hooks and defers entirely to it; on its own it runs as a normal plugin.
//
// The full version's main file is wpwafmanager.php; match by filename so a
// renamed plugin folder is still detected.
$wmfc_standdown = false;
foreach ( (array) get_option( 'active_plugins', [] ) as $wmfc_p ) {
	if ( basename( (string) $wmfc_p ) === 'wpwafmanager.php' ) {
		$wmfc_standdown = true;
		break;
	}
}

if ( ! $wmfc_standdown && is_multisite() ) {
	foreach ( array_keys( (array) get_site_option( 'active_sitewide_plugins', [] ) ) as $wmfc_p ) {
		if ( basename( (string) $wmfc_p ) === 'wpwafmanager.php' ) {
			$wmfc_standdown = true;
			break;
		}
	}
}

// Defence in depth: if the full version has already loaded, it will have defined
// its own WPWAF_ namespace. Stand down in that case too.
if ( ! $wmfc_standdown && ( defined( 'WPWAF_VERSION' ) || class_exists( 'WPWAF_Admin', false ) ) ) {
	$wmfc_standdown = true;
}

if ( $wmfc_standdown ) {
	return; // Full version is active — do nothing, defer entirely to it.
}
unset( $wmfc_standdown, $wmfc_p );

define( 'WMFC_VERSION', '1.0.23' );
define( 'WMFC_DIR',     plugin_dir_path( __FILE__ ) );
define( 'WMFC_URL',     plugin_dir_url( __FILE__ ) );

// Core classes — order matters (API must load before consumers).
require_once WMFC_DIR . 'includes/class-settings.php';
require_once WMFC_DIR . 'includes/class-cloudflare-api.php';
require_once WMFC_DIR . 'includes/class-accounts.php';
require_once WMFC_DIR . 'includes/class-rule-builder.php';
require_once WMFC_DIR . 'includes/class-access.php';

require_once WMFC_DIR . 'includes/class-admin.php';
require_once WMFC_DIR . 'includes/class-ajax.php';

add_action( 'admin_notices', static function (): void {
	// Only on our own pages, only if no account connected.
	$screen = get_current_screen();
	if ( ! $screen || strpos( $screen->id, 'waf-manager-for-cloudflare' ) === false ) return;
	if ( WMFC_Accounts::active() ) return;
	// Don't show on the main credentials page.
	$wmfc_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen check, no action taken.
	if ( in_array( $wmfc_page, [ 'waf-manager-for-cloudflare', 'waf-manager-for-cloudflare-settings' ], true ) ) return;
	printf(
		'<div class="notice notice-warning"><p><strong>WAF Manager for Cloudflare:</strong> No Cloudflare account connected. '
		. '<a href="%s">Add your API credentials →</a></p></div>',
		esc_url( admin_url( 'admin.php?page=waf-manager-for-cloudflare' ) )
	);
} );

add_action( 'plugins_loaded', static function (): void {
	WMFC_Admin::init();
	WMFC_Ajax::init();
} );
