<?php
declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * WMFC_Deploy_Check - Check zones, preview a deploy, and undo the last one.
 *
 * Check: the rules on each zone are read from Cloudflare and compared with
 * what the settings on the WAF Rules screen build now, so it catches a plugin
 * update that changed the rules, settings changed since the last deploy, and a
 * rule edited by hand in Cloudflare.
 *
 * Each deploy from this site is recorded per zone ('wmfc_deploy_log': a
 * fingerprint of the rules sent, the time, the plugin version, a hash of the
 * settings and the account), so the check can say why a zone differs.
 *
 * Before a deploy replaces a zone's rules, the rules it had are saved
 * ('wmfc_backup_<zone ID>', the last deploy only), so the deploy can be
 * undone. Nothing is added to the rules in Cloudflare.
 */
final class WMFC_Deploy_Check {

	private const LOG_OPTION    = 'wmfc_deploy_log';
	private const BACKUP_PREFIX = 'wmfc_backup_';

	/** Most zones remembered; the oldest entries (and their backups) are dropped first. */
	private const MAX_LOG = 500;

	/** Most zones checked or previewed in one request (two Cloudflare calls each). */
	public const BATCH = 10;

	/** Rule fields Cloudflare accepts when rules are written back. */
	private const WRITABLE = [ 'description', 'expression', 'action', 'action_parameters', 'enabled', 'logging' ];

	// ── Recording deploys ─────────────────────────────────────────────────────

	/**
	 * Records a deploy: for each zone that succeeded, what was sent (for the
	 * check) and the rules it had before (for undo).
	 *
	 * @param array<string, array> $results  Zone ID => result of WMFC_API::deploy_rules().
	 * @param array<string, mixed> $rules    The rules that were built.
	 * @param array                $settings The settings they were built from.
	 * @param bool                 $replace_all Whether other custom rules were removed.
	 * @param array<string, string> $names   Zone ID => domain, for the undo list.
	 */
	public static function deployed( array $results, array $rules, array $settings, bool $replace_all, array $names = [] ): void {
		$log   = self::log();
		$hash  = self::settings_hash( $settings );
		$acct  = WMFC_Accounts::active_id();
		$free  = WMFC_Rule_Builder::without_restricted_phases( $rules );
		$any   = false;
		foreach ( $results as $zone_id => $r ) {
			$zone_id = (string) $zone_id;
			if ( empty( $r['success'] ) || ! self::valid_zone( $zone_id ) ) {
				continue;
			}
			$any  = true;
			$name = sanitize_text_field( (string) ( $names[ $zone_id ] ?? '' ) );
			update_option( self::BACKUP_PREFIX . $zone_id, [
				'time'        => time(),
				'account'     => $acct,
				'replace_all' => $replace_all,
				'previous'    => array_map( [ __CLASS__, 'writable' ], array_values( (array) ( $r['previous'] ?? [] ) ) ),
				'entry'       => $log[ $zone_id ] ?? null,
			], false );
			unset( $log[ $zone_id ] );
			$log[ $zone_id ] = [
				'fp'       => self::fingerprint( empty( $r['phases_removed'] ) ? $rules : $free ),
				'time'     => time(),
				'version'  => WMFC_VERSION,
				'settings' => $hash,
				'account'  => $acct,
				'name'     => $name !== '' ? $name : (string) ( $log[ $zone_id ]['name'] ?? '' ),
				'backup'   => true,
			];
		}
		if ( ! $any ) {
			return;
		}
		while ( count( $log ) > self::MAX_LOG ) {
			$oldest = (string) array_key_first( $log );
			unset( $log[ $oldest ] );
			delete_option( self::BACKUP_PREFIX . $oldest );
		}
		update_option( self::LOG_OPTION, $log, false );
	}

	/** @return array<string, array> Zone ID => last deploy from this site. */
	public static function log(): array {
		$log = get_option( self::LOG_OPTION, [] );
		return is_array( $log ) ? $log : [];
	}

	// ── Checking ──────────────────────────────────────────────────────────────

	/**
	 * Checks zones against the rules the given settings build.
	 *
	 * @param string[] $zone_ids Cloudflare zone IDs.
	 * @return array[] One result per zone, in the order given.
	 */
	public static function check( WMFC_API $api, array $zone_ids, array $settings ): array {
		$settings = WMFC_Rule_Builder::sanitize_settings( $settings );
		$rules    = WMFC_Rule_Builder::build_rules( $settings );
		$free     = WMFC_Rule_Builder::without_restricted_phases( $rules );
		$build    = [
			'fp'       => self::fingerprint( $rules ),
			'fp_free'  => self::fingerprint( $free ),
			'slots'    => self::paired_slots( $rules, $free ),
			'settings' => self::settings_hash( $settings ),
		];
		$log = self::log();
		$out = [];
		foreach ( $zone_ids as $zone_id ) {
			$zone_id = (string) $zone_id;
			$out[]   = self::check_zone( $api, $zone_id, $build, $log[ $zone_id ] ?? null );
		}
		return $out;
	}

	/**
	 * One zone's status:
	 * - current:  the rules match the settings on the screen.
	 * - outdated: they do not; deployed before the settings or the plugin's
	 *             rule data changed, or no deploy from this site is recorded.
	 * - changed:  the rules were changed after the last deploy from this site,
	 *             or another custom rule now runs before them.
	 * - none:     the plugin's rules are not on the zone.
	 * - error:    the rules could not be read.
	 */
	private static function check_zone( WMFC_API $api, string $zone_id, array $build, ?array $entry ): array {
		$base = [
			'zone_id'     => $zone_id,
			'status'      => 'error',
			'message'     => '',
			'rules'       => [],
			'deployed_at' => $entry ? (int) ( $entry['time'] ?? 0 ) : 0,
		];

		$res = $api->list_rules( $zone_id );
		if ( empty( $res['success'] ) ) {
			$base['message'] = 'Could not read the rules: ' . (string) ( $res['message'] ?? 'Cloudflare request failed.' );
			return $base;
		}

		[ $live, $order_ok ] = self::plugin_rules( (array) ( $res['rules'] ?? [] ) );
		if ( ! $live ) {
			$base['status']  = 'none';
			$base['message'] = 'The plugin\'s rules are not on this zone.';
			return $base;
		}

		$fp = self::fingerprint( $live );
		if ( $fp === $build['fp'] || $fp === $build['fp_free'] ) {
			if ( $order_ok ) {
				$base['status']  = 'current';
				$base['message'] = 'Up to date with the settings on this screen.';
			} else {
				$base['status']  = 'changed';
				$base['message'] = 'The rules are up to date, but another custom rule now runs before them, so Rule 1 cannot let good bots past it. Deploy again to put the plugin\'s rules first.';
			}
			return $base;
		}

		$base['rules'] = self::differing( self::by_slot( $live ), $build['slots'] );
		$date          = $base['deployed_at'] ? wp_date( (string) get_option( 'date_format', 'F j, Y' ), $base['deployed_at'] ) : '';

		if ( $entry && $fp !== ( $entry['fp'] ?? '' ) ) {
			$base['status']  = 'changed';
			$base['message'] = sprintf( 'Changed after the deploy from this site on %s, in Cloudflare or from another site.', $date );
			return $base;
		}

		$base['status'] = 'outdated';
		if ( ! $entry ) {
			$base['message'] = 'Different from the settings on this screen, and no deploy from this site is recorded.';
		} elseif ( ( $entry['settings'] ?? '' ) === $build['settings'] ) {
			$from            = (string) ( $entry['version'] ?? '' );
			$base['message'] = $from !== '' && $from !== WMFC_VERSION
				? sprintf( 'Deployed on %1$s with version %2$s. The rules in version %3$s have changed since.', $date, $from, WMFC_VERSION )
				: sprintf( 'Deployed on %s. The plugin\'s rule data has changed since.', $date );
		} else {
			$base['message'] = sprintf( 'The settings on this screen have changed since the deploy on %s.', $date );
		}
		return $base;
	}

	// ── Preview ───────────────────────────────────────────────────────────────

	/**
	 * What a deploy of these settings would change on each zone, without
	 * changing anything: rules added, removed or changed, and for a changed
	 * rule the conditions added and removed. status is 'changes', 'same' or 'error'.
	 *
	 * @param string[] $zone_ids
	 * @return array[] One result per zone, in the order given.
	 */
	public static function preview( WMFC_API $api, array $zone_ids, array $settings, bool $replace_all = false ): array {
		$rules     = WMFC_Rule_Builder::build_rules( WMFC_Rule_Builder::sanitize_settings( $settings ) );
		$want      = self::by_slot( $rules );
		$want_free = self::by_slot( WMFC_Rule_Builder::without_restricted_phases( $rules ) );
		$out       = [];
		foreach ( $zone_ids as $zone_id ) {
			$zone_id = (string) $zone_id;
			$item    = [ 'zone_id' => $zone_id, 'status' => 'error', 'message' => '', 'changes' => [], 'others_removed' => 0, 'order_fix' => false ];
			$res     = $api->list_rules( $zone_id );
			if ( empty( $res['success'] ) ) {
				$item['message'] = 'Could not read the rules: ' . (string) ( $res['message'] ?? 'Cloudflare request failed.' );
				$out[]           = $item;
				continue;
			}
			$all            = (array) ( $res['rules'] ?? [] );
			[ $mine, $order ] = self::plugin_rules( $all );
			$others         = count( $all ) - count( $mine );
			$live           = self::by_slot( $mine );
			$slots          = array_unique( array_merge( array_keys( $want ), array_keys( $live ) ) );
			sort( $slots, SORT_NATURAL );
			foreach ( $slots as $slot ) {
				$l = $live[ $slot ] ?? null;
				$w = $want[ $slot ] ?? null;
				if ( $l !== null && $w !== null && ( $l === $w || $l === ( $want_free[ $slot ] ?? $w ) ) ) {
					continue;
				}
				$item['changes'][] = self::rule_change( (string) $slot, $l, $w, $want_free[ $slot ] ?? $w );
			}
			$item['others_removed'] = $replace_all ? $others : 0;
			$item['order_fix']      = ! $order && ! $replace_all;
			$item['status']         = ( $item['changes'] || $item['others_removed'] || $item['order_fix'] ) ? 'changes' : 'same';
			$out[]                  = $item;
		}
		return $out;
	}

	/** One rule's change, for preview(). $l is the live rule, $w the new one, $wf the new one on a plan without every skip phase. */
	private static function rule_change( string $slot, ?array $l, ?array $w, ?array $wf ): array {
		$change = [ 'rule' => self::label( $slot ), 'kind' => 'change', 'notes' => [], 'added' => [], 'removed' => [] ];
		if ( $l === null ) {
			$change['kind']    = 'add';
			$change['notes'][] = 'Will be added.';
			return $change;
		}
		if ( $w === null ) {
			$change['kind']    = 'remove';
			$change['notes'][] = preg_match( '/^rule[1-5]$/', $slot )
				? 'Will be removed: it is turned off in these settings.'
				: 'Will be removed: it is an old rule the plugin no longer uses.';
			return $change;
		}
		// Compare with the variant this zone's plan uses.
		$t = ( $wf !== null && $l['action_parameters'] === $wf['action_parameters'] ) ? $wf : $w;
		if ( $l['description'] !== $t['description'] ) {
			$change['notes'][] = 'Renamed to "' . $t['description'] . '".';
		}
		if ( $l['action'] !== $t['action'] ) {
			$change['notes'][] = 'Action changes from ' . $l['action'] . ' to ' . $t['action'] . '.';
		}
		if ( $l['enabled'] !== $t['enabled'] ) {
			$change['notes'][] = $t['enabled'] ? 'Will be turned on.' : 'Will be turned off.';
		}
		if ( $l['action_parameters'] !== $t['action_parameters'] ) {
			$change['notes'][] = $t['action'] === 'skip' ? 'What the rule skips changes.' : 'The action\'s settings change.';
		}
		if ( $l['expression'] !== $t['expression'] ) {
			[ $added, $removed, $sets ] = self::diff_expression( $l['expression'], $t['expression'] );
			$change['added']   = $added;
			$change['removed'] = $removed;
			$change['notes']   = array_merge( $change['notes'], $sets );
			if ( ! $added && ! $removed && ! $sets ) {
				$change['notes'][] = 'The same conditions in a different order.';
			}
		}
		return $change;
	}

	/**
	 * Conditions added and removed between two expressions, split at the top
	 * level "or" and "and". A list such as ip.src in {...} that changes is
	 * shown as the values it gains and loses, not as two long conditions.
	 *
	 * @return array{0: string[], 1: string[], 2: string[]} Added, removed, list notes.
	 */
	public static function diff_expression( string $old, string $new ): array {
		$a       = self::split_clauses( $old );
		$b       = self::split_clauses( $new );
		$added   = array_values( array_diff( $b, $a ) );
		$removed = array_values( array_diff( $a, $b ) );
		$sets    = [];
		foreach ( $added as $i => $clause ) {
			if ( ! preg_match( '/^(.*?)\{([^{}]*)\}(.*)$/s', $clause, $m ) ) {
				continue;
			}
			foreach ( $removed as $j => $was ) {
				if ( ! preg_match( '/^(.*?)\{([^{}]*)\}(.*)$/s', $was, $n ) || $n[1] !== $m[1] || $n[3] !== $m[3] ) {
					continue;
				}
				$new_items = preg_split( '/\s+/', trim( $m[2] ) ) ?: [];
				$old_items = preg_split( '/\s+/', trim( $n[2] ) ) ?: [];
				$plus      = array_values( array_diff( $new_items, $old_items ) );
				$minus     = array_values( array_diff( $old_items, $new_items ) );
				$parts     = [];
				if ( $plus ) {
					$parts[] = 'adds ' . self::few( $plus );
				}
				if ( $minus ) {
					$parts[] = 'removes ' . self::few( $minus );
				}
				$sets[] = 'In ' . self::short( trim( $m[1] ) . ' {...}' . $m[3] ) . ': ' . ( $parts ? implode( '; ', $parts ) : 'the same values in a different order' ) . '.';
				unset( $added[ $i ], $removed[ $j ] );
				break;
			}
		}
		$cap = static function ( array $list ): array {
			$list = array_map( [ __CLASS__, 'short' ], array_values( $list ) );
			return count( $list ) > 15 ? array_merge( array_slice( $list, 0, 15 ), [ sprintf( 'and %d more', count( $list ) - 15 ) ] ) : $list;
		};
		return [ $cap( $added ), $cap( $removed ), $sets ];
	}

	/** An expression's top-level conditions, split at "or" and "and" outside brackets and quotes. */
	public static function split_clauses( string $expr ): array {
		$out   = [];
		$depth = 0;
		$quote = false;
		$start = 0;
		$len   = strlen( $expr );
		for ( $i = 0; $i < $len; $i++ ) {
			$c = $expr[ $i ];
			if ( $quote ) {
				if ( $c === '\\' ) {
					$i++;
				} elseif ( $c === '"' ) {
					$quote = false;
				}
				continue;
			}
			if ( $c === '"' ) {
				$quote = true;
			} elseif ( $c === '(' || $c === '{' || $c === '[' ) {
				$depth++;
			} elseif ( $c === ')' || $c === '}' || $c === ']' ) {
				$depth--;
			} elseif ( $depth === 0 && ( $c === ' ' || $c === "\t" || $c === "\n" ) && preg_match( '/\G\s+(or|and|\|\||&&)\s+/i', $expr, $m, 0, $i ) ) {
				$out[] = trim( substr( $expr, $start, $i - $start ) );
				$i    += strlen( $m[0] ) - 1;
				$start = $i + 1;
			}
		}
		$out[] = trim( substr( $expr, $start ) );
		return array_values( array_unique( array_filter( $out, 'strlen' ) ) );
	}

	// ── Undo ──────────────────────────────────────────────────────────────────

	/** The saved rules from before a zone's last deploy, or null. */
	public static function backup( string $zone_id ): ?array {
		if ( ! self::valid_zone( $zone_id ) ) {
			return null;
		}
		$b = get_option( self::BACKUP_PREFIX . $zone_id, null );
		return is_array( $b ) ? $b : null;
	}

	/**
	 * The most recent deploys that can still be undone, newest first.
	 *
	 * @return array<int, array{zone_id: string, name: string, time: int, when: string}>
	 */
	public static function undoable( int $limit = 10 ): array {
		$out = [];
		foreach ( self::log() as $zone_id => $entry ) {
			$zone_id = (string) $zone_id;
			if ( empty( $entry['backup'] ) ) {
				continue;
			}
			$time  = (int) ( $entry['time'] ?? 0 );
			$out[] = [
				'zone_id' => $zone_id,
				'name'    => (string) ( $entry['name'] ?? '' ),
				'time'    => $time,
				'when'    => (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ),
			];
		}
		usort( $out, static fn( array $a, array $b ): int => $b['time'] <=> $a['time'] );
		return array_slice( $out, 0, max( 1, $limit ) );
	}

	/**
	 * Undoes the last deploy to each zone: the plugin's rules go back to what
	 * they were before it, and custom rules a "Replace all" deploy removed are
	 * added back after them. Custom rules added in Cloudflare since are kept.
	 *
	 * Refuses a zone whose plugin rules changed after that deploy (in
	 * Cloudflare or by a deploy from another site), unless $force is true,
	 * since undoing would overwrite that change too.
	 *
	 * @param string[] $zone_ids
	 * @return array<string, array{success: bool, message: string, code?: string}>
	 */
	public static function undo( WMFC_API $api, array $zone_ids, bool $force = false ): array {
		$results = [];
		$log     = self::log();
		foreach ( $zone_ids as $zone_id ) {
			$zone_id = (string) $zone_id;
			$b       = self::backup( $zone_id );
			if ( ! $b ) {
				$results[ $zone_id ] = [ 'success' => false, 'code' => 'none', 'message' => 'There is no deploy to undo on this zone.' ];
				continue;
			}
			$account = (string) ( $b['account'] ?? '' );
			if ( $account !== '' && $account !== WMFC_Accounts::active_id() ) {
				$results[ $zone_id ] = [ 'success' => false, 'code' => 'account', 'message' => sprintf( 'This deploy was made with the Cloudflare account "%s". Switch to that account to undo it.', self::account_label( $account ) ) ];
				continue;
			}

			$live = $api->list_rules( $zone_id );
			if ( empty( $live['success'] ) ) {
				$results[ $zone_id ] = [ 'success' => false, 'message' => 'Could not read the rules: ' . (string) ( $live['message'] ?? 'Cloudflare request failed.' ) ];
				continue;
			}
			[ $mine ] = self::plugin_rules( (array) $live['rules'] );
			$entry    = $log[ $zone_id ] ?? null;
			if ( ! $force && ( ! $entry || self::fingerprint( $mine ) !== ( $entry['fp'] ?? '' ) ) ) {
				$results[ $zone_id ] = [ 'success' => false, 'code' => 'changed', 'message' => 'The plugin\'s rules on this zone changed after that deploy, in Cloudflare or from another site. Undoing it would replace that change too.' ];
				continue;
			}

			$prev    = (array) ( $b['previous'] ?? [] );
			$restore = array_values( array_filter( $prev, static fn( $r ) => WMFC_Rule_Builder::is_plugin_rule( (string) ( $r['description'] ?? '' ) ) ) );
			$removed = [];
			if ( ! empty( $b['replace_all'] ) ) {
				$kept = [];
				foreach ( (array) $live['rules'] as $r ) {
					$kept[] = self::key( self::writable( (array) $r ) );
				}
				foreach ( $prev as $r ) {
					if ( ! WMFC_Rule_Builder::is_plugin_rule( (string) ( $r['description'] ?? '' ) ) && ! in_array( self::key( (array) $r ), $kept, true ) ) {
						$removed[] = $r;
					}
				}
			}

			$res = $api->deploy_rules( $zone_id, array_merge( $restore, $removed ), false );
			if ( empty( $res['success'] ) ) {
				$results[ $zone_id ] = [ 'success' => false, 'message' => (string) ( $res['message'] ?? 'Cloudflare request failed.' ) ];
				continue;
			}

			// The zone's record goes back to what it was before that deploy.
			$before = is_array( $b['entry'] ?? null ) ? $b['entry'] : null;
			$name   = (string) ( $log[ $zone_id ]['name'] ?? '' );
			unset( $log[ $zone_id ] );
			if ( $before !== null ) {
				// Its own backup was replaced by the deploy just undone.
				$log[ $zone_id ] = [ 'backup' => false ] + $before + [ 'name' => $name ];
			}
			update_option( self::LOG_OPTION, $log, false );
			delete_option( self::BACKUP_PREFIX . $zone_id );

			$message = $restore
				? sprintf( 'Undone. The %d rule(s) from before that deploy are back.', count( $restore ) )
				: 'Undone. The plugin\'s rules are removed, as before that deploy.';
			if ( $removed ) {
				$message .= sprintf( ' %d custom rule(s) that deploy removed are back too.', count( $removed ) );
			}
			$results[ $zone_id ] = [ 'success' => true, 'message' => $message ];
		}
		return $results;
	}

	// ── Comparing ─────────────────────────────────────────────────────────────

	/**
	 * A rule reduced to what decides its behaviour, in a stable form: the
	 * name, the expression (runs of white space collapsed), the action,
	 * whether it is on, and the action parameters with keys and lists sorted.
	 * Cloudflare's own fields (id, version, last_updated, ref, logging) are left out.
	 */
	public static function normalize( array $rule ): array {
		$params = $rule['action_parameters'] ?? [];
		return [
			'description'       => (string) ( $rule['description'] ?? '' ),
			'expression'        => trim( (string) preg_replace( '/\s+/', ' ', (string) ( $rule['expression'] ?? '' ) ) ),
			'action'            => (string) ( $rule['action'] ?? '' ),
			'enabled'           => ! array_key_exists( 'enabled', $rule ) || (bool) $rule['enabled'],
			'action_parameters' => self::canon( is_array( $params ) ? $params : [] ),
		];
	}

	/** A fingerprint of a list of rules, in order. */
	public static function fingerprint( array $rules ): string {
		return md5( (string) wp_json_encode( array_map( [ __CLASS__, 'normalize' ], array_values( $rules ) ) ) );
	}

	/** A rule with only the fields Cloudflare accepts when it is written back. */
	public static function writable( array $rule ): array {
		return array_intersect_key( $rule, array_flip( self::WRITABLE ) );
	}

	/**
	 * The plugin's rules among a zone's custom rules, and whether they all
	 * run before every other custom rule.
	 *
	 * @return array{0: array[], 1: bool}
	 */
	private static function plugin_rules( array $rules ): array {
		$mine  = [];
		$first = true;
		$other = false;
		foreach ( $rules as $rule ) {
			$rule = (array) $rule;
			if ( WMFC_Rule_Builder::is_plugin_rule( (string) ( $rule['description'] ?? '' ) ) ) {
				$first  = $first && ! $other;
				$mine[] = $rule;
			} else {
				$other = true;
			}
		}
		return [ $mine, $first ];
	}

	private static function settings_hash( array $settings ): string {
		return md5( (string) wp_json_encode( WMFC_Rule_Builder::sanitize_settings( $settings ) ) );
	}

	/** Arrays with sorted keys; lists of plain values sorted too. */
	private static function canon( array $a ): array {
		foreach ( $a as $k => $v ) {
			if ( is_array( $v ) ) {
				$a[ $k ] = self::canon( $v );
			}
		}
		if ( $a === [] || array_keys( $a ) === range( 0, count( $a ) - 1 ) ) {
			if ( ! array_filter( $a, 'is_array' ) ) {
				sort( $a, SORT_STRING );
			}
			return $a;
		}
		ksort( $a, SORT_STRING );
		return $a;
	}

	/**
	 * Normalized rules keyed by slot (rule1 to rule5). A rule with a name the
	 * plugin does not know is keyed by its name; a second copy of a slot by
	 * slot and position.
	 */
	private static function by_slot( array $rules ): array {
		$out = [];
		foreach ( array_values( $rules ) as $i => $rule ) {
			$desc = (string) ( $rule['description'] ?? '' );
			$slot = WMFC_Rule_Builder::slot_for( $desc ) ?? $desc;
			if ( isset( $out[ $slot ] ) ) {
				$slot .= '#' . $i;
			}
			$out[ $slot ] = self::normalize( (array) $rule );
		}
		return $out;
	}

	/** Slot => [ the rule, the rule on a plan without every skip phase ]. */
	private static function paired_slots( array $rules, array $free ): array {
		$free_slot = self::by_slot( $free );
		$slots     = [];
		foreach ( self::by_slot( $rules ) as $slot => $rule ) {
			$slots[ $slot ] = [ $rule, $free_slot[ $slot ] ?? $rule ];
		}
		return $slots;
	}

	/** Names of the rules that differ from the build, such as "Rule 2". */
	private static function differing( array $by_slot, array $slots ): array {
		$out = [];
		foreach ( array_unique( array_merge( array_keys( $by_slot ), array_keys( $slots ) ) ) as $slot ) {
			$live = $by_slot[ $slot ] ?? null;
			$want = $slots[ $slot ] ?? null;
			if ( $live !== null && $want !== null && ( $live === $want[0] || $live === $want[1] ) ) {
				continue;
			}
			$out[] = self::label( (string) $slot );
		}
		$out = array_values( array_unique( $out ) );
		sort( $out, SORT_NATURAL );
		return $out;
	}

	private static function label( string $slot ): string {
		if ( preg_match( '/^rule([1-5])(?:#\d+)?$/', $slot, $m ) ) {
			return 'Rule ' . $m[1];
		}
		$slot = (string) preg_replace( '/#\d+$/', '', $slot );
		return str_starts_with( $slot, WMFC_Rule_Builder::NAME_PREFIX ) ? trim( substr( $slot, strlen( WMFC_Rule_Builder::NAME_PREFIX ) ) ) : $slot;
	}

	/** Compares rules by content, ignoring Cloudflare's own fields. */
	private static function key( array $rule ): string {
		return (string) wp_json_encode( self::normalize( $rule ) );
	}

	private static function account_label( string $id ): string {
		foreach ( WMFC_Accounts::all() as $acc ) {
			if ( (string) ( $acc['id'] ?? '' ) === $id ) {
				return (string) ( $acc['label'] ?? $id );
			}
		}
		return 'a removed account';
	}

	private static function few( array $items ): string {
		$shown = implode( ', ', array_slice( $items, 0, 8 ) );
		return count( $items ) > 8 ? sprintf( '%s and %d more', $shown, count( $items ) - 8 ) : $shown;
	}

	private static function short( string $text ): string {
		return strlen( $text ) > 220 ? substr( $text, 0, 217 ) . '...' : $text;
	}

	private static function valid_zone( string $zone_id ): bool {
		return (bool) preg_match( '/^[a-f0-9]{32}$/', $zone_id );
	}
}
