<?php
declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Registers and handles all wp_ajax_* actions for the plugin.
 * Every public handler first verifies the nonce (check_ajax_referer) and then
 * calls $this->require_access(), which confirms the user may use the plugin.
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
		add_action( 'wp_ajax_wmfc_check_rules',          [ $self, 'check_rules' ] );
		add_action( 'wp_ajax_wmfc_preview_deploy',       [ $self, 'preview_deploy' ] );
		add_action( 'wp_ajax_wmfc_undo_deploy',          [ $self, 'undo_deploy' ] );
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

	private function require_access(): void {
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
		$id = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Callers verify the nonce first.
		return preg_match( '/^[a-f0-9]{32}$/', $id ) ? $id : '';
	}

	/**
	 * A JSON payload from $_POST, decoded (null when missing or not valid).
	 * The caller sanitizes the decoded data (sanitize_settings() and similar)
	 * before it is used or stored.
	 */
	private function post_json( string $key ): mixed {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Callers verify the nonce first; the JSON is sanitized after decoding.
		$raw = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
		return $raw === '' ? null : json_decode( $raw, true );
	}

	/** Zone IDs posted as zone_ids[], keeping only valid Cloudflare zone IDs. */
	private function posted_zone_ids(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Callers verify the nonce first.
		if ( ! isset( $_POST['zone_ids'] ) || ! is_array( $_POST['zone_ids'] ) ) {
			return [];
		}
		// sanitize_key() turns anything that is not a string or number into ''.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Callers verify the nonce first.
		$ids = array_map( 'sanitize_key', (array) wp_unslash( $_POST['zone_ids'] ) );
		return array_values( array_unique( array_filter( $ids, static fn( $z ) => (bool) preg_match( '/^[a-f0-9]{32}$/', $z ) ) ) );
	}

	/** Zone ID => domain, posted as JSON in zone_names (used for the undo list only). */
	private function posted_zone_names(): array {
		$names = $this->post_json( 'zone_names' );
		$out   = [];
		foreach ( is_array( $names ) ? $names : [] as $id => $name ) {
			if ( is_string( $id ) && preg_match( '/^[a-f0-9]{32}$/', $id ) && is_string( $name ) ) {
				$out[ $id ] = sanitize_text_field( $name );
			}
		}
		return $out;
	}

	/** The settings posted from the screen, or the saved settings. */
	private function posted_settings(): array {
		$settings = $this->post_json( 'settings' );
		if ( ! is_array( $settings ) ) {
			$settings = get_option( 'wmfc_rule_settings', WMFC_Rule_Builder::default_settings() );
		}
		return WMFC_Rule_Builder::sanitize_settings( is_array( $settings ) ? $settings : [] );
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
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();

		$method     = sanitize_key( wp_unslash( $_POST['auth_method'] ?? 'token' ) );
		$expiry     = absint( wp_unslash( $_POST['expiry'] ?? 0 ) );
		$label      = sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) );
		$account_id = sanitize_text_field( wp_unslash( $_POST['account_id'] ?? '' ) );
		// Single-account mode: if not editing a specific account, reuse the existing
		// connected account so new credentials overwrite it rather than adding another.
		if ( $account_id === '' ) {
			$account_id = WMFC_Accounts::active_id();
		}
		$expires_at = $expiry > 0 ? time() + $expiry : 0;

		if ( $method === 'key' ) {
			$email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
			$api_key = sanitize_text_field( wp_unslash( $_POST['api_key'] ?? '' ) );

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
			$token = sanitize_text_field( wp_unslash( $_POST['api_token'] ?? '' ) );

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
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();
		$id = sanitize_text_field( wp_unslash( $_POST['account_id'] ?? '' ) );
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
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$result = WMFC_Accounts::api()->list_zones();
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	// ── WAF rule handlers ──────────────────────────────────────────────────────

	public function deploy_rules(): void {
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();

		$zone_ids = $this->posted_zone_ids();
		if ( empty( $zone_ids ) ) {
			wp_send_json_error( [ 'message' => 'No zones selected.' ] );
			wp_die();
		}

		$settings = $this->posted_settings();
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

		$replace_all = '1' === sanitize_text_field( wp_unslash( $_POST['replace_all'] ?? '' ) );
		$api         = WMFC_Accounts::api();
		$results     = [];
		foreach ( $zone_ids as $zone_id ) {
			$results[ $zone_id ] = $api->deploy_rules( $zone_id, $rules, $replace_all );
		}
		// Record each deploy for the zone check, and keep the rules it replaced for undo.
		WMFC_Deploy_Check::deployed( $results, $rules, $settings, $replace_all, $this->posted_zone_names() );
		foreach ( $results as $zone_id => $r ) {
			unset( $results[ $zone_id ]['previous'] );
		}

		$success_count = count( array_filter( $results, fn( $r ) => ! empty( $r['success'] ) ) );
		wp_send_json_success( [
			'results'       => $results,
			'success_count' => $success_count,
			'fail_count'    => count( $results ) - $success_count,
			'rule_count'    => count( $rules ),
			'undoable'      => WMFC_Deploy_Check::undoable(),
		] );
		wp_die();
	}

	/** Compares the rules on up to BATCH zones with what the settings on the screen build. */
	public function check_rules(): void {
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();

		$zone_ids = $this->posted_zone_ids();
		if ( empty( $zone_ids ) || count( $zone_ids ) > WMFC_Deploy_Check::BATCH ) {
			wp_send_json_error( [ 'message' => sprintf( 'Check 1 to %d zones at a time.', WMFC_Deploy_Check::BATCH ) ] );
			wp_die();
		}
		wp_send_json_success( [ 'results' => WMFC_Deploy_Check::check( WMFC_Accounts::api(), $zone_ids, $this->posted_settings() ) ] );
		wp_die();
	}

	/** What a deploy would change on up to BATCH zones. Changes nothing. */
	public function preview_deploy(): void {
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();

		$zone_ids = $this->posted_zone_ids();
		if ( empty( $zone_ids ) || count( $zone_ids ) > WMFC_Deploy_Check::BATCH ) {
			wp_send_json_error( [ 'message' => sprintf( 'Preview 1 to %d zones at a time.', WMFC_Deploy_Check::BATCH ) ] );
			wp_die();
		}
		$settings = $this->posted_settings();
		if ( empty( WMFC_Rule_Builder::build_rules( $settings ) ) ) {
			wp_send_json_error( [ 'message' => 'No rules to deploy. All rules are disabled.' ] );
			wp_die();
		}
		$replace_all = '1' === sanitize_text_field( wp_unslash( $_POST['replace_all'] ?? '' ) );
		wp_send_json_success( [ 'results' => WMFC_Deploy_Check::preview( WMFC_Accounts::api(), $zone_ids, $settings, $replace_all ) ] );
		wp_die();
	}

	/** Undoes the last deploy on up to BATCH zones. */
	public function undo_deploy(): void {
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();

		$zone_ids = $this->posted_zone_ids();
		if ( empty( $zone_ids ) || count( $zone_ids ) > WMFC_Deploy_Check::BATCH ) {
			wp_send_json_error( [ 'message' => sprintf( 'Undo 1 to %d zones at a time.', WMFC_Deploy_Check::BATCH ) ] );
			wp_die();
		}
		$force = '1' === sanitize_text_field( wp_unslash( $_POST['force'] ?? '' ) );
		wp_send_json_success( [
			'results'  => WMFC_Deploy_Check::undo( WMFC_Accounts::api(), $zone_ids, $force ),
			'undoable' => WMFC_Deploy_Check::undoable(),
		] );
		wp_die();
	}

	public function list_zone_rules(): void {
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();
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
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();
		$settings = $this->post_json( 'settings' );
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
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();
		$data = $this->post_json( 'file' );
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
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();
		delete_option( 'wmfc_rules_moved_agents' );
		wp_send_json_success();
		wp_die();
	}

	public function preview_rules(): void {
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();
		$settings = $this->post_json( 'settings' );
		if ( ! is_array( $settings ) ) {
			$settings = WMFC_Rule_Builder::default_settings();
		}
		$settings = WMFC_Rule_Builder::sanitize_settings( $settings );
		$rules    = WMFC_Rule_Builder::build_rules( $settings );
		wp_send_json_success( [ 'rules' => $rules ] );
		wp_die();
	}

	// ── Plugin settings ────────────────────────────────────────────────────────

	public function save_plugin_settings(): void {
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();
		$raw = $this->post_json( 'settings' );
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
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();
		$user_ids = $this->post_json( 'user_ids' );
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
		check_ajax_referer( 'wmfc_nonce', 'nonce' );
		$this->require_access();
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
