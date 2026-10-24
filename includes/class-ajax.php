<?php
declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Registers and handles all wp_ajax_* actions for the plugin.
 * Every public handler calls $this->check() first, which verifies the nonce
 * and confirms the user has manage_options capability.
 */
class WMFC_Ajax {

	public static function init(): void {
		$self = new self();

		// Credentials & zones
		add_action( 'wp_ajax_wmfc_verify_credentials',   [ $self, 'verify_credentials' ] );
		add_action( 'wp_ajax_wmfc_list_zones',           [ $self, 'list_zones' ] );
		add_action( 'wp_ajax_wmfc_delete_account',       [ $self, 'delete_account' ] );

		// WAF rules
		add_action( 'wp_ajax_wmfc_deploy_rules',         [ $self, 'deploy_rules' ] );
		add_action( 'wp_ajax_wmfc_list_zone_rules',      [ $self, 'list_zone_rules' ] );
		add_action( 'wp_ajax_wmfc_save_settings',        [ $self, 'save_settings' ] );
		add_action( 'wp_ajax_wmfc_preview_rules',        [ $self, 'preview_rules' ] );
		add_action( 'wp_ajax_wmfc_import_settings',      [ $self, 'import_settings' ] );
		add_action( 'wp_ajax_wmfc_dismiss_rules_notice', [ $self, 'dismiss_rules_notice' ] );

		// Plugin settings
		add_action( 'wp_ajax_wmfc_save_plugin_settings', [ $self, 'save_plugin_settings' ] );
		add_action( 'wp_ajax_wmfc_save_access_users',    [ $self, 'save_access_users' ] );

		add_action( 'wp_ajax_wmfc_test_connection',       [ $self, 'test_connection' ] );

	}

	// ── Security gate ──────────────────────────────────────────────────────────

	private function check(): void {
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		if ( ! WMFC_Access::current_user_can() ) {
			wp_send_json_error( [ 'message' => 'Insufficient permissions.' ], 403 );
			wp_die();
		}
	}

	/**
	 * A Cloudflare object ID (zone, rule) from $_POST.
	 * Cloudflare IDs are 32 hex characters; anything else returns '' so the
	 * handler's "is required" check rejects it and no user input can reshape
	 * the API path.
	 */
	private function cf_id( string $key ): string {
		$id = strtolower( trim( (string) wp_unslash( $_POST[ $key ] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in check().
		return preg_match( '/^[a-f0-9]{32}$/', $id ) ? $id : '';
	}

	/** Die immediately without any output if the check fails. */
	private function require_active_account(): void {
		if ( ! WMFC_Accounts::active() ) {
			wp_send_json_error( [ 'message' => 'No Cloudflare account connected.' ], 400 );
			wp_die();
		}
	}

	// ── Account handlers ───────────────────────────────────────────────────────

	public function verify_credentials(): void {
		$this->check();

		$method     = sanitize_text_field( $_POST['auth_method'] ?? 'token' );
		$expiry     = max( 0, (int) ( $_POST['expiry'] ?? 0 ) );
		$label      = sanitize_text_field( $_POST['label'] ?? '' );
		$account_id = sanitize_text_field( $_POST['account_id'] ?? '' );
		// Single-account mode: if not editing a specific account, reuse the existing
		// connected account so new credentials overwrite it rather than adding another.
		if ( $account_id === '' ) {
			$account_id = WMFC_Accounts::active_id();
		}
		$expires_at = $expiry > 0 ? time() + $expiry : 0;

		if ( $method === 'key' ) {
			$email   = sanitize_email( $_POST['email'] ?? '' );
			$api_key = sanitize_text_field( $_POST['api_key'] ?? '' );

			if ( empty( $email ) || empty( $api_key ) ) {
				wp_send_json_error( [ 'message' => 'Email and API Key are required.' ] );
				wp_die();
			}

			$api    = new WMFC_API( auth_method: 'key', email: $email, api_key: $api_key );
			$result = $api->verify_credentials();
			if ( ! $result['success'] ) {
				wp_send_json_error( [ 'message' => $result['message'] ] );
				wp_die();
			}

			$id = WMFC_Accounts::save( [
				'id'          => $account_id,
				'label'       => $label ?: $email,
				'auth_method' => 'key',
				'email'       => $email,
				'api_key'     => $api_key,
				'api_token'   => '',
				'expires_at'  => $expires_at,
			] );

		} else {
			$token = sanitize_text_field( $_POST['api_token'] ?? '' );

			// If the field contains our masked placeholder, re-use the stored token.
			if ( empty( $token ) || str_contains( $token, '****' ) ) {
				$acc   = WMFC_Accounts::active();
				$token = $acc['api_token'] ?? '';
			}

			if ( empty( $token ) ) {
				wp_send_json_error( [ 'message' => 'No API token provided.' ] );
				wp_die();
			}

			$api    = new WMFC_API( auth_method: 'token', api_token: $token );
			$result = $api->verify_credentials();
			if ( ! $result['success'] ) {
				wp_send_json_error( [ 'message' => $result['message'] ] );
				wp_die();
			}

			$count = count( WMFC_Accounts::all() );
			$id    = WMFC_Accounts::save( [
				'id'          => $account_id,
				'label'       => $label ?: ( 'Account ' . ( $count + 1 ) ),
				'auth_method' => 'token',
				'api_token'   => $token,
				'email'       => '',
				'api_key'     => '',
				'expires_at'  => $expires_at,
			] );
		}

		WMFC_Accounts::switch_to( $id );

		wp_send_json_success( [
			'message'    => $result['message'],
			'account_id' => $id,
			'expires_at' => $expires_at,
			'accounts'   => WMFC_Accounts::for_js(),
			'active_id'  => WMFC_Accounts::active_id(),
		] );
		wp_die();
	}

	/** Disconnect the connected Cloudflare account. */
	public function delete_account(): void {
		$this->check();
		$id = sanitize_text_field( $_POST['account_id'] ?? '' );
		if ( empty( $id ) ) {
			wp_send_json_error( [ 'message' => 'No account ID provided.' ] );
			wp_die();
		}
		WMFC_Accounts::delete( $id );
		wp_send_json_success( [
			'accounts'  => WMFC_Accounts::for_js(),
			'active_id' => WMFC_Accounts::active_id(),
		] );
		wp_die();
	}

	public function list_zones(): void {
		$this->check();
		$this->require_active_account();
		$result = WMFC_Accounts::api()->list_zones();
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	// ── WAF rule handlers ──────────────────────────────────────────────────────

	public function deploy_rules(): void {
		$this->check();
		$this->require_active_account();

		$zone_ids = [];
		if ( isset( $_POST['zone_ids'] ) && is_array( $_POST['zone_ids'] ) ) {
			$zone_ids = array_values( array_filter( array_map( 'sanitize_text_field', wp_unslash( $_POST['zone_ids'] ) ), static fn( $z ) => (bool) preg_match( '/^[a-f0-9]{32}$/', (string) $z ) ) );
		}
		if ( empty( $zone_ids ) ) {
			wp_send_json_error( [ 'message' => 'No zones selected.' ] );
			wp_die();
		}

		$settings_raw = wp_unslash( $_POST['settings'] ?? '' );
		$settings     = json_decode( $settings_raw, associative: true );
		if ( ! is_array( $settings ) ) {
			$settings = get_option( 'wmfc_rule_settings', WMFC_Rule_Builder::default_settings() );
		}

		// Validate settings structure before using it.
		$settings = WMFC_Rule_Builder::sanitize_settings( $settings );
		$rules    = WMFC_Rule_Builder::build_rules( $settings );

		if ( empty( $rules ) ) {
			wp_send_json_error( [ 'message' => 'No rules to deploy. All rules are disabled.' ] );
			wp_die();
		}
		$too_long = WMFC_Rule_Builder::too_long( $rules );
		if ( $too_long !== null ) {
			wp_send_json_error( [ 'message' => $too_long ] );
			wp_die();
		}

		$replace_all = ( $_POST['replace_all'] ?? '' ) === '1'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in check().
		$api         = WMFC_Accounts::api();
		$results     = [];
		foreach ( $zone_ids as $zone_id ) {
			$results[ $zone_id ] = $api->deploy_rules( $zone_id, $rules, $replace_all );
		}

		$success_count = count( array_filter( $results, fn( $r ) => ! empty( $r['success'] ) ) );
		wp_send_json_success( [
			'results'       => $results,
			'success_count' => $success_count,
			'fail_count'    => count( $results ) - $success_count,
			'rule_count'    => count( $rules ),
		] );
		wp_die();
	}

	public function list_zone_rules(): void {
		$this->check();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		if ( empty( $zone_id ) ) {
			wp_send_json_error( [ 'message' => 'No zone ID provided.' ] );
			wp_die();
		}
		$result = WMFC_Accounts::api()->list_rules( $zone_id );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function save_settings(): void {
		$this->check();
		$settings_raw = wp_unslash( $_POST['settings'] ?? '' );
		$settings     = json_decode( $settings_raw, associative: true );
		if ( ! is_array( $settings ) ) {
			wp_send_json_error( [ 'message' => 'Invalid settings payload.' ] );
			wp_die();
		}
		// Sanitize before persisting - never store arbitrary JSON from POST.
		$settings = WMFC_Rule_Builder::sanitize_settings( $settings );
		update_option( 'wmfc_rule_settings', $settings, false );

		wp_send_json_success( [ 'message' => 'Settings saved.' ] );
		wp_die();
	}

	/**
	 * Imports a settings file exported by any version of the plugin. Unknown
	 * keys are ignored and older formats are converted, then the result is
	 * saved and returned for the screen.
	 */
	public function import_settings(): void {
		$this->check();
		$data = json_decode( wp_unslash( $_POST['file'] ?? '' ), associative: true ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked in check(); decoded JSON is sanitised below.
		if ( ! is_array( $data ) ) {
			wp_send_json_error( [ 'message' => 'That file is not valid JSON.' ] );
			wp_die();
		}
		$imported = isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : $data;
		$found    = array_intersect( array_keys( $imported ), [ 'rule1', 'rule2', 'rule3', 'rule4', 'rule5' ] );
		if ( ! $found ) {
			wp_send_json_error( [ 'message' => 'No WAF rule settings were found in that file.' ] );
			wp_die();
		}

		// Rules missing from the file keep their current values.
		$stored   = get_option( 'wmfc_rule_settings', [] );
		$current  = WMFC_Rule_Builder::sanitize_settings( is_array( $stored ) ? $stored : [] );
		$imported = WMFC_Rule_Builder::migrate( $imported );
		foreach ( $found as $rule ) {
			if ( is_array( $imported[ $rule ] ) ) $current[ $rule ] = array_merge( $current[ $rule ], $imported[ $rule ] );
		}
		$settings = WMFC_Rule_Builder::sanitize_settings( $current );
		update_option( 'wmfc_rule_settings', $settings, false );

		wp_send_json_success( [
			'settings' => $settings,
			'message'  => 'Settings imported and saved.',
		] );
		wp_die();
	}

	/** Hides the "rules updated" notice on the WAF Rules screen. */
	public function dismiss_rules_notice(): void {
		$this->check();
		delete_option( 'wmfc_rules_moved_agents' );
		wp_send_json_success();
		wp_die();
	}

	public function preview_rules(): void {
		$this->check();
		$settings_raw = wp_unslash( $_POST['settings'] ?? '' );
		$settings     = json_decode( $settings_raw, associative: true );
		if ( ! is_array( $settings ) ) {
			$settings = WMFC_Rule_Builder::default_settings();
		}
		$settings = WMFC_Rule_Builder::sanitize_settings( $settings );
		$rules    = WMFC_Rule_Builder::build_rules( $settings );
		wp_send_json_success( [ 'rules' => $rules ] );
		wp_die();
	}

	// ── DNS handlers ───────────────────────────────────────────────────────────

	// ── Per-account API helper ────────────────────────────────────────────────

	/**
	 * Return a WMFC_API instance for a specific plugin account ID.
	 * Returns null if the account is not found.
	 */
	private function api_for( string $plugin_account_id ): ?WMFC_API {
		if ( empty( $plugin_account_id ) ) return null;
		$accounts = WMFC_Accounts::all();
		foreach ( $accounts as $acc ) {
			if ( ( $acc['id'] ?? '' ) !== $plugin_account_id ) continue;
			return new WMFC_API(
				auth_method: $acc['auth_method'] ?? 'token',
				api_token:   $acc['api_token']   ?? '',
				email:       $acc['email']        ?? '',
				api_key:     $acc['api_key']      ?? '',
			);
		}
		return null;
	}

	/**
	 * Detect if an API error is a permissions/auth issue.
	 */
	private function is_permission_error( string $message ): bool {
		$signals = [ '403', '10000', '9109', 'Authentication', 'Unauthorized', 'permission', 'Forbidden', 'not authorized', 'access' ];
		foreach ( $signals as $s ) {
			if ( stripos( $message, $s ) !== false ) return true;
		}
		return false;
	}

	// ── Plugin settings ────────────────────────────────────────────────────────

	public function save_plugin_settings(): void {
		$this->check();
		$raw = json_decode( wp_unslash( $_POST['settings'] ?? '{}' ), associative: true );
		if ( ! is_array( $raw ) ) {
			wp_send_json_error( [ 'message' => 'Invalid settings payload.' ] );
			wp_die();
		}
		$saved = WMFC_Settings::save( $raw );

		wp_send_json_success( [ 'settings' => $saved ] );
		wp_die();
	}

	// ── Access control ─────────────────────────────────────────────────────────

	public function save_access_users(): void {
		$this->check();
		$raw      = wp_unslash( $_POST['user_ids'] ?? '[]' );
		$user_ids = json_decode( $raw, true );
		if ( ! is_array( $user_ids ) ) {
			wp_send_json_error( [ 'message' => 'Invalid payload.' ] ); wp_die();
		}
		$error = WMFC_Access::save( $user_ids );
		if ( $error ) {
			wp_send_json_error( [ 'message' => $error ] ); wp_die();
		}
		wp_send_json_success( [
			'message'      => 'Access settings saved.',
			'allowed_ids'  => WMFC_Access::allowed_ids(),
		] );
		wp_die();
	}

	// ── Test connection ────────────────────────────────────────────────────────

	public function test_connection(): void {
		$this->check();
		$active = WMFC_Accounts::active();
		if ( ! $active ) {
			wp_send_json_error( [ 'message' => 'No account connected.' ] ); wp_die();
		}
		$result = WMFC_Accounts::api()->verify_credentials();
		if ( $result['success'] ) {
			$zones  = WMFC_Accounts::api()->list_zones();
			$count  = count( $zones['zones'] ?? [] );
			wp_send_json_success( [
				'message'    => $result['message'],
				'zone_count' => $count,
				'account'    => $active['label'] ?? 'Unknown',
			] );
		} else {
			wp_send_json_error( [ 'message' => $result['message'] ] );
		}
		wp_die();
	}
}
