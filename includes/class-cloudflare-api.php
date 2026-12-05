<?php
declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Cloudflare API wrapper.
 * Supports API Token auth and Email + Global API Key auth.
 * PHP 8.0+ with strict types.
 */
class WMFC_API {

	private const CF_BASE = 'https://api.cloudflare.com/client/v4/';

	public function __construct(
		private string $auth_method,
		private string $api_token = '',
		private string $email = '',
		private string $api_key = '',
	) {}

	private function auth_headers(): array {
		return match ( $this->auth_method ) {
			'key'   => [
				'X-Auth-Email' => $this->email,
				'X-Auth-Key'   => $this->api_key,
				'Content-Type' => 'application/json',
			],
			default => [
				'Authorization' => 'Bearer ' . $this->api_token,
				'Content-Type'  => 'application/json',
			],
		};
	}

	/**
	 * True when an endpoint path is made only of plain segments, so a value
	 * placed into it can never climb to another endpoint ("..") or cut the
	 * path short ("#"). The query string, if any, is not checked.
	 */
	private static function safe_endpoint( string $endpoint ): bool {
		$path = explode( '?', $endpoint, 2 )[0];
		if ( str_contains( $endpoint, '#' ) || $path === '' ) {
			return false;
		}
		foreach ( explode( '/', trim( $path, '/' ) ) as $segment ) {
			if ( $segment === '' || $segment === '.' || $segment === '..' || ! preg_match( '/^[A-Za-z0-9_.\-]+$/', $segment ) ) {
				return false;
			}
		}
		return true;
	}

	private function request( string $method, string $endpoint, array $body = [] ): array {
		if ( ! self::safe_endpoint( $endpoint ) ) {
			return [ 'success' => false, 'errors' => [ [ 'message' => 'Invalid Cloudflare API path.' ] ] ];
		}
		$args = [
			'method'  => strtoupper( $method ),
			'headers' => $this->auth_headers(),
			'timeout' => 20,
		];
		if ( ! empty( $body ) ) {
			$args['body'] = wp_json_encode( $body );
		}
		$response = wp_remote_request( self::CF_BASE . ltrim( $endpoint, '/' ), $args );
		if ( is_wp_error( $response ) ) {
			return [
				'success' => false,
				'errors'  => [ [ 'message' => $response->get_error_message() ] ],
			];
		}
		$decoded = json_decode( wp_remote_retrieve_body( $response ), associative: true );
		return is_array( $decoded ) ? $decoded : [
			'success' => false,
			'errors'  => [ [ 'message' => 'Invalid API response' ] ],
		];
	}

	private function first_error( array $result ): string {
		$msg  = $result['errors'][0]['message'] ?? 'Unknown Cloudflare API error';
		$code = $result['errors'][0]['code'] ?? '';
		$out  = $code ? "[{$code}] {$msg}" : $msg;
		if ( (int) $code === 20127 ) {
			$out .= '. Your rule expression exceeds Cloudflare\'s 4096-character limit. Try reducing the number of entries in the Custom IP Allowlist or custom user-agent list.';
		}
		return $out;
	}

	public function verify_credentials(): array {
		if ( $this->auth_method === 'key' ) {
			$result = $this->request( 'GET', 'user' );
			if ( empty( $result['success'] ) ) {
				return [ 'success' => false, 'message' => $this->first_error( $result ) ];
			}
			$email = $result['result']['email'] ?? $this->email;
			return [ 'success' => true, 'message' => "Authenticated as {$email}" ];
		}
		$result = $this->request( 'GET', 'user/tokens/verify' );
		if ( empty( $result['success'] ) ) {
			return [ 'success' => false, 'message' => $this->first_error( $result ) ];
		}
		$status = $result['result']['status'] ?? 'active';
		return [ 'success' => true, 'message' => "Token status: {$status}" ];
	}

	public function list_zones(): array {
		$zones = [];
		$page  = 1;
		do {
			$result = $this->request( 'GET', "zones?per_page=50&page={$page}&status=active" );
			if ( empty( $result['success'] ) ) {
				return [ 'success' => false, 'message' => $this->first_error( $result ) ];
			}
				foreach ( $result['result'] as $zone ) {
				$zones[] = [
					'id'         => $zone['id'],
					'name'       => $zone['name'],
					'plan'       => $zone['plan']['name'] ?? 'Unknown',
					'account_id' => $zone['account']['id'] ?? '',
				];
			}
			$total_pages = (int) ( $result['result_info']['total_pages'] ?? 1 );
			$page++;
		} while ( $page <= $total_pages );
		return [ 'success' => true, 'zones' => $zones ];
	}

	/**
	 * The zone's custom rules ruleset. ruleset is null when the zone has none
	 * yet; success is false when the rulesets could not be read (for example a
	 * token without the Zone WAF permission), which is not the same as having none.
	 *
	 * @return array{success: bool, ruleset: ?array, message: string}
	 */
	private function get_waf_ruleset( string $zone_id ): array {
		$result = $this->request( 'GET', "zones/{$zone_id}/rulesets" );
		if ( empty( $result['success'] ) ) {
			return [ 'success' => false, 'ruleset' => null, 'message' => $this->first_error( $result ) ];
		}
		foreach ( (array) ( $result['result'] ?? [] ) as $rs ) {
			if ( ( $rs['phase'] ?? '' ) === 'http_request_firewall_custom' && ( $rs['kind'] ?? '' ) === 'zone' ) {
				return [ 'success' => true, 'ruleset' => $rs, 'message' => '' ];
			}
		}
		return [ 'success' => true, 'ruleset' => null, 'message' => '' ];
	}

	private function get_ruleset_detail( string $zone_id, string $ruleset_id ): array {
		$result = $this->request( 'GET', "zones/{$zone_id}/rulesets/{$ruleset_id}" );
		if ( empty( $result['success'] ) ) {
			return [ 'success' => false, 'message' => $this->first_error( $result ) ];
		}
		return [ 'success' => true, 'rules' => $result['result']['rules'] ?? [] ];
	}

	public function list_rules( string $zone_id ): array {
		$found = $this->get_waf_ruleset( $zone_id );
		if ( ! $found['success'] ) {
			return [ 'success' => false, 'message' => $found['message'] ];
		}
		$ruleset = $found['ruleset'];
		if ( ! $ruleset ) {
			return [ 'success' => true, 'rules' => [], 'ruleset_id' => null ];
		}
		$data = $this->get_ruleset_detail( $zone_id, $ruleset['id'] );
		if ( empty( $data['success'] ) ) {
			return $data;
		}
		return [ 'success' => true, 'rules' => $data['rules'], 'ruleset_id' => $ruleset['id'] ];
	}

	/**
	 * Deploys the plugin's rules to a zone's custom rules.
	 *
	 * The plugin's own rules (named "[CF WAF] ...") are replaced and placed first,
	 * so Rule 1's Skip runs before everything else. Other custom rules in the
	 * zone are kept after them, unless $replace_all is true.
	 *
	 * On success, 'previous' holds every custom rule the zone had before, so
	 * the deploy can be undone, and 'phases_removed' says whether Rule 1 was
	 * sent without the phases this zone's plan cannot skip.
	 */
	public function deploy_rules( string $zone_id, array $new_rules, bool $replace_all = false ): array {
		$found = $this->get_waf_ruleset( $zone_id );
		if ( ! $found['success'] ) {
			return [ 'success' => false, 'message' => $found['message'] ];
		}
		$ruleset  = $found['ruleset'];
		$others   = [];
		$previous = [];

		if ( $ruleset ) {
			$detail = $this->get_ruleset_detail( $zone_id, $ruleset['id'] );
			if ( empty( $detail['success'] ) ) {
				return [ 'success' => false, 'message' => $detail['message'] ?? 'Could not read the zone\'s custom rules.' ];
			}
			$previous     = array_values( (array) $detail['rules'] );
			$existing_ids = [];
			foreach ( $detail['rules'] as $rule ) {
				$desc = (string) ( $rule['description'] ?? '' );
				if ( WMFC_Rule_Builder::is_plugin_rule( $desc ) ) {
					$slot = WMFC_Rule_Builder::slot_for( $desc );
					if ( $slot !== null && ! isset( $existing_ids[ $slot ] ) && ! empty( $rule['id'] ) ) {
						$existing_ids[ $slot ] = (string) $rule['id'];
					}
					continue;
				}
				if ( $replace_all ) continue;
				unset( $rule['version'], $rule['last_updated'] );
				$others[] = $rule;
			}
			// Update the plugin's existing rules in place so their history in Cloudflare is kept.
			foreach ( $new_rules as $i => $rule ) {
				$slot = WMFC_Rule_Builder::slot_for( (string) $rule['description'] );
				if ( $slot !== null && isset( $existing_ids[ $slot ] ) ) {
					$new_rules[ $i ]['id'] = $existing_ids[ $slot ];
				}
			}
		}

		$do_request = function( array $rules ) use ( $zone_id, $ruleset, $others ): array {
			$all = array_merge( $rules, $others );
			if ( $ruleset ) {
				return $this->request( 'PUT', "zones/{$zone_id}/rulesets/{$ruleset['id']}", [ 'rules' => $all ] );
			}
			return $this->request( 'POST', "zones/{$zone_id}/rulesets", [
				'name'  => 'WAF Custom Rules',
				'kind'  => 'zone',
				'phase' => 'http_request_firewall_custom',
				'rules' => $all,
			] );
		};

		$result         = $do_request( $new_rules );
		$phases_removed = false;

		// Error 20120: a skip phase is not authorized on this plan (e.g. Free/Pro).
		// Strip the restricted phase and retry automatically.
		if ( empty( $result['success'] ) && (int) ( $result['errors'][0]['code'] ?? 0 ) === 20120 ) {
			$result         = $do_request( WMFC_Rule_Builder::without_restricted_phases( $new_rules ) );
			$phases_removed = true;
		}

		if ( empty( $result['success'] ) ) {
			$message = $this->first_error( $result );
			if ( $others ) {
				$message  = rtrim( $message );
				$message .= preg_match( '/[.!?]$/', $message ) ? '' : '.';
				$message .= sprintf( ' Nothing was changed. This zone also has %d other custom rule(s); if the plan does not allow that many rules, remove some in Cloudflare or deploy with "Replace all custom rules in the zone".', count( $others ) );
			}
			return [ 'success' => false, 'message' => $message ];
		}
		$count   = count( $new_rules );
		$message = "{$count} rule(s) deployed.";
		if ( $others ) {
			$message .= sprintf( ' %d other custom rule(s) kept after them.', count( $others ) );
		}
		return [ 'success' => true, 'message' => $message, 'kept' => count( $others ), 'phases_removed' => $phases_removed, 'previous' => $previous ];
	}
}
