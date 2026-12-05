<?php
declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

class WMFC_Admin {

	public static function init(): void {
		$self = new self();
		add_action( 'admin_menu',            [ $self, 'register_menu' ] );
		add_action( 'admin_menu',            [ $self, 'maybe_hide_menu' ], 999 );
		add_action( 'admin_enqueue_scripts', [ $self, 'enqueue_assets' ] );
		add_filter( 'admin_body_class',      [ $self, 'body_class' ] );

		// Hide plugin from Plugins screen for locked-out users.
		if ( ! WMFC_Access::current_user_can() ) {
			add_filter( 'all_plugins', static function ( array $plugins ): array {
				unset( $plugins['waf-manager-for-cloudflare/waf-manager-for-cloudflare.php'] );
				return $plugins;
			} );
		}
	}

	/** Menu slug for the top-level page. */
	private const SLUG = 'waf-manager-for-cloudflare';

	/** Hook suffixes returned by add_menu_page()/add_submenu_page(). */
	private array $page_hooks = [];

	/** Remove the plugin menu entirely for users not in the access allowlist. */
	public function maybe_hide_menu(): void {
		if ( WMFC_Access::current_user_can() ) return;
		remove_menu_page( self::SLUG );
		// Also remove all submenu pages so they're not accessible via direct URL.
		foreach ( [ self::SLUG . '-settings', self::SLUG . '-about' ] as $slug ) {
			remove_submenu_page( self::SLUG, $slug );
		}
	}

	public function register_menu(): void {
		$cap = WMFC_Settings::required_capability();

		// Capture the hook suffixes WordPress generates rather than hardcoding them:
		// submenu hooks derive from the sanitised parent menu *title*, not the slug.
		$this->page_hooks['main'] = add_menu_page(
			'WAF Manager for Cloudflare',
			'WAF Manager',
			$cap,
			self::SLUG,
			[ $this, 'render_page' ],
			'dashicons-shield',
			80
		);
		add_submenu_page(
			self::SLUG,
			'WAF Rules',
			'WAF Rules',
			$cap,
			self::SLUG,
			[ $this, 'render_page' ]
		);
		$this->page_hooks['settings'] = add_submenu_page(
			self::SLUG,
			'Settings',
			'Settings',
			$cap,
			self::SLUG . '-settings',
			[ $this, 'render_settings_page' ]
		);
		$this->page_hooks['about'] = add_submenu_page(
			self::SLUG,
			'About',
			'About',
			$cap,
			self::SLUG . '-about',
			[ $this, 'render_about_page' ]
		);
	}

	/** Data passed to admin.js on the WAF Rules page. */
	private static function js_data(): array {
		$stored         = get_option( 'wmfc_rule_settings', [] );
		$saved_settings = WMFC_Rule_Builder::sanitize_settings( is_array( $stored ) ? $stored : [] );

		$active    = WMFC_Accounts::active();
		$has_creds = false;
		if ( $active ) {
			$m = $active['auth_method'] ?? 'token';
			$has_creds = $m === 'key'
				? ( ! empty( $active['email'] ) && ! empty( $active['api_key'] ) )
				: ! empty( $active['api_token'] );
		}

		return [
			'ajax_url'   => admin_url( 'admin-ajax.php' ),
			'nonce'      => wp_create_nonce( 'wmfc_nonce' ),
			'settings'   => $saved_settings,
			'defaults'   => WMFC_Rule_Builder::default_settings(),
			'has_creds'  => $has_creds,
			'expires_at' => (int) ( $active['expires_at'] ?? 0 ),
			'accounts'   => WMFC_Accounts::for_js(),
			'active_id'  => WMFC_Accounts::active_id(),
			'expression_limit' => WMFC_Rule_Builder::EXPRESSION_LIMIT,
			'version'          => WMFC_VERSION,
			'rules_date'       => WMFC_Service_IPs::RULES_DATE,
			'check_batch'      => WMFC_Deploy_Check::BATCH,
			'undoable'         => WMFC_Deploy_Check::undoable(),
		];
	}

	/** Small page-specific tweaks layered on top of admin.css. */
	private static function inline_css(): string {
		return '.cfwaf-wrap details > summary { list-style: none; }'
			. '.cfwaf-wrap details > summary::-webkit-details-marker { display: none; }'
			. '.cfwaf-header-meta { display: flex; flex-direction: column; gap: 2px; text-align: right; }'
			. '.cfwaf-header-meta-updated { font-size: 11px; color: #6b7280; }'
			. '.cfwaf-header-meta-updated a { color: #9ca3af; text-decoration: none; }'
			. '.cfwaf-header-meta-updated a:hover { color: #fff; text-decoration: underline; }';
	}

	/**
	 * Tag plugin pages with a body class. The shared layout and responsive
	 * stylesheets scope their selectors to it so they take precedence over
	 * each page's own stylesheet.
	 */
	public function body_class( string $classes ): string {
		$hook = $GLOBALS['hook_suffix'] ?? '';
		if ( $hook !== '' && in_array( $hook, array_filter( $this->page_hooks ), true ) ) {
			$classes .= ' wmfc-admin';
		}
		return $classes;
	}

	public function enqueue_assets( string $hook ): void {
		// Only enqueue on this plugin's pages.
		$plugin_pages = array_filter( $this->page_hooks );
		if ( ! in_array( $hook, $plugin_pages, true ) ) return;
		if ( ! current_user_can( WMFC_Settings::required_capability() ) ) return;

		wp_enqueue_style(
			'wmfc-layout',
			WMFC_URL . 'assets/css/layout.css',
			[],
			WMFC_VERSION
		);

		wp_enqueue_style(
			'wmfc-mobile',
			WMFC_URL . 'assets/css/mobile.css',
			[ 'wmfc-layout' ],
			WMFC_VERSION
		);

		// The WAF Rules screen owns the builder stylesheet and script.
		if ( isset( $this->page_hooks['main'] ) && $hook === $this->page_hooks['main'] ) {
			wp_enqueue_style(
				'wmfc-admin',
				WMFC_URL . 'assets/css/admin.css',
				[],
				WMFC_VERSION
			);
			wp_add_inline_style( 'wmfc-admin', self::inline_css() );

			wp_enqueue_script(
				'wmfc-admin',
				WMFC_URL . 'assets/js/admin.js',
				[],
				WMFC_VERSION,
				true  // load in footer
			);
			wp_add_inline_script(
				'wmfc-admin',
				'window.cfWAF = ' . wp_json_encode( self::js_data() ) . ';',
				'before'
			);
			// Icon helpers (SVG icons instead of emoji).
			wp_add_inline_script( 'wmfc-admin', WMFC_Icons::script(), 'before' );
		}

		// Settings screen.
		if ( isset( $this->page_hooks['settings'] ) && $hook === $this->page_hooks['settings'] ) {
			wp_enqueue_style(
				'wmfc-settings',
				WMFC_URL . 'assets/css/settings.css',
				[],
				WMFC_VERSION
			);
			wp_enqueue_script(
				'wmfc-settings',
				WMFC_URL . 'assets/js/settings.js',
				[],
				WMFC_VERSION,
				true  // load in footer
			);
			wp_add_inline_script(
				'wmfc-settings',
				'window.wmfcSettings = ' . wp_json_encode(
					[
						'nonce'    => wp_create_nonce( 'wmfc_nonce' ),
						'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
						'hasCreds' => ! empty( WMFC_Accounts::active() ),
					]
				) . ';',
				'before'
			);
			wp_add_inline_script( 'wmfc-settings', WMFC_Icons::script(), 'before' );
		}

		// About screen.
		if ( isset( $this->page_hooks['about'] ) && $hook === $this->page_hooks['about'] ) {
			wp_enqueue_style(
				'wmfc-about',
				WMFC_URL . 'assets/css/about.css',
				[],
				WMFC_VERSION
			);
		}

		wp_enqueue_script(
			'wmfc-touch',
			WMFC_URL . 'assets/js/touch.js',
			[],
			WMFC_VERSION,
			true  // load in footer
		);

		// Viewport meta - WordPress admin doesn't set this; needed for mobile scaling.
		add_action( 'admin_head', static function (): void {
			echo '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">' . "\n";
		} );
	}

	/**
	 * Help and dashboard links on cloudflare.com. Plugin Check reports every
	 * cloudflare.com address as offloaded content; these are links people
	 * click, nothing is loaded from them.
	 */
	public static function cf_url( string $key ): string {
		// phpcs:disable PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Links people click; nothing is loaded from Cloudflare.
		$urls = [
			'api-tokens'      => 'https://dash.cloudflare.com/profile/api-tokens',
			'waf-docs'        => 'https://developers.cloudflare.com/waf/',
			'custom-rules'    => 'https://developers.cloudflare.com/waf/custom-rules/',
			'rules-language'  => 'https://developers.cloudflare.com/ruleset-engine/rules-language/',
			'verified-bots'   => 'https://developers.cloudflare.com/bots/concepts/bot/',
			'radar-bots'      => 'https://radar.cloudflare.com/traffic/verified-bots',
		];
		// phpcs:enable PluginCheck.CodeAnalysis.Offloading.OffloadedContent
		return $urls[ $key ] ?? '';
	}

	public function render_page(): void {
		$accounts    = WMFC_Accounts::all();
		$active      = WMFC_Accounts::active();
		$active_id   = WMFC_Accounts::active_id();
		$auth_method = $active['auth_method'] ?? 'token';
		$api_token   = $active['api_token']   ?? '';
		$email       = $active['email']        ?? '';
		$api_key     = $active['api_key']      ?? '';
		include WMFC_DIR . 'includes/views/page-main.php';
	}

	public function render_settings_page(): void {
		$settings  = WMFC_Settings::all();
		$has_creds = ! empty( WMFC_Accounts::active() );
		include WMFC_DIR . 'includes/views/page-settings.php';
	}

	public function render_about_page(): void {
		include WMFC_DIR . 'includes/views/page-about.php';
	}
}
