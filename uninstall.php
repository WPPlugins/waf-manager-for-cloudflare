<?php
/**
 * Uninstall handler for WAF Manager for Cloudflare.
 *
 * WordPress calls this file automatically when the plugin is deleted via
 * Plugins → Delete. It only runs on delete, not on deactivation.
 *
 * We check the keep_data_on_uninstall setting before removing anything.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Load just enough to read the setting — no full plugin bootstrap needed.
$wmfc_settings = get_option( 'wmfc_plugin_settings', [] );
$wmfc_keep     = isset( $wmfc_settings['keep_data_on_uninstall'] )
    ? (bool) $wmfc_settings['keep_data_on_uninstall']
    : true; // default: keep data, fail-safe

if ( $wmfc_keep ) {
    // User chose to keep data — do nothing.
    return;
}

// ── Delete all plugin data ────────────────────────────────────────────────────

$wmfc_options_to_delete = [
    // Accounts & credentials
    'wmfc_accounts',
    'wmfc_active_account',

    // WAF rule settings
    'wmfc_rule_settings',
    'wmfc_rules_version',
    'wmfc_rules_moved_agents',

    // Deploy records for Check zones; the backups for undo are removed below
    'wmfc_deploy_log',

    // User access allowlist
    'wmfc_allowed_user_ids',

    // Plugin-wide settings (must be last so the keep flag is gone)
    'wmfc_plugin_settings',
];

/** Deletes the plugin's options on the current site, with one undo backup per deployed zone. */
$wmfc_delete_options = static function ( array $options ): void {
    $log = get_option( 'wmfc_deploy_log', [] );
    foreach ( is_array( $log ) ? array_keys( $log ) : [] as $zone_id ) {
        if ( preg_match( '/^[a-f0-9]{32}$/', (string) $zone_id ) ) {
            delete_option( 'wmfc_backup_' . $zone_id );
        }
    }
    foreach ( $options as $option ) {
        delete_option( $option );
    }
};

$wmfc_delete_options( $wmfc_options_to_delete );

// Multisite: remove options from every sub-site.
if ( is_multisite() ) {
    $wmfc_sites = get_sites( [ 'number' => 0, 'fields' => 'ids' ] );
    foreach ( $wmfc_sites as $wmfc_site_id ) {
        switch_to_blog( $wmfc_site_id );
        $wmfc_delete_options( $wmfc_options_to_delete );
        restore_current_blog();
    }
}
