<?php declare( strict_types=1 ); defined( 'ABSPATH' ) || exit; ?>
<div class="cfwaf-wrap" id="cfwaf-app">

	<!-- Header -->
	<div class="cfwaf-header">
		<div class="cfwaf-header-inner">
			<a href="https://www.wpwafmanager.com" target="_blank" rel="noopener" class="cfwaf-logo" style="text-decoration:none;">
				<span class="dashicons dashicons-shield"></span>
				<div>
					<h1>WAF Manager for Cloudflare <span style="font-size:12px;font-weight:500;color:#9ca3af;letter-spacing:.3px;">v<?php echo esc_html( WMFC_VERSION ); ?></span></h1>
					<p>Visual WAF Rule Builder &amp; One-Click Deployer</p>
				</div>
			</a>
			<div class="cfwaf-header-meta">
				<div class="cfwaf-header-meta-updated">Rules last updated: <?php echo esc_html( gmdate( 'F j, Y', (int) strtotime( WMFC_Service_IPs::RULES_DATE . ' 00:00:00 UTC' ) ) ); ?>, from <a href="https://wafrules.com" target="_blank" rel="noopener">wafrules.com</a></div>
				<a href="https://github.com/jaimealnassim/wpwafmanager" target="_blank" rel="noopener" class="cfwaf-header-github" title="View on GitHub" style="justify-content:flex-end;">
					<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg>
					<span>GitHub</span>
				</a>
			</div>
		</div>
	</div>

	<div class="cfwaf-body">

		<!-- API Credentials -->
		<div class="cfwaf-card cfwaf-card-token">
			<div class="cfwaf-card-header">
				<h2><span class="dashicons dashicons-admin-network"></span> Cloudflare API Credentials</h2>
				<span class="cfwaf-status-badge<?php echo ( $api_token || ( $email && $api_key ) ) ? ' connected' : ''; ?>" id="cfwaf-token-status"><?php echo ( $api_token || ( $email && $api_key ) ) ? 'Connected' : 'Not Connected'; ?></span>
			</div>
			<div class="cfwaf-card-body">

				<?php if ( ! empty( $accounts ) ) : ?>
				<!-- Saved Accounts List -->
				<div style="margin-bottom:18px;">
					<p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#6b7280;margin:0 0 10px;">Connected Account</p>
					<div class="cfwaf-accounts-list" id="cfwaf-accounts-list">
						<?php foreach ( $accounts as $wmfc_acc ) :
							$wmfc_is_active    = ( $wmfc_acc['id'] === $active_id );
							$wmfc_is_constant  = ! empty( $wmfc_acc['_constant'] );
							$wmfc_acc_label    = (string) ( $wmfc_acc['label'] ?? 'Unnamed Account' );
							$wmfc_acc_method   = $wmfc_acc['auth_method'] === 'key' ? 'Email + Key' : 'API Token';
							$wmfc_acc_expires  = (int) ( $wmfc_acc['expires_at'] ?? 0 );
							$wmfc_acc_meta     = $wmfc_acc_method . ( $wmfc_is_constant ? ' · Defined in wp-config.php' : ( $wmfc_acc_expires > 0 ? ' · Expires ' . wp_date( 'M j', $wmfc_acc_expires ) : ' · Saved forever' ) );
						?>
						<div class="cfwaf-account-item<?php echo $wmfc_is_active ? ' active-account' : ''; ?>" data-account-id="<?php echo esc_attr( $wmfc_acc['id'] ); ?>">
							<div>
								<div class="cfwaf-account-item-name" id="cfwaf-acct-label-<?php echo esc_attr( $wmfc_acc['id'] ); ?>"><?php echo esc_html( $wmfc_acc_label ); ?></div>
								<div class="cfwaf-account-item-meta"><?php echo esc_html( $wmfc_acc_meta ); ?></div>
							</div>
							<span class="cfwaf-account-badge<?php echo $wmfc_is_active ? ' active' : ''; ?>"><?php echo $wmfc_is_active ? 'Active' : 'Inactive'; ?></span>
							<div class="cfwaf-account-item-actions">
								<?php if ( ! $wmfc_is_constant ) : ?>
									<button type="button" class="cfwaf-btn-account-edit" style="background:#3B8BD4;color:#fff;border:none;border-radius:5px;padding:4px 12px;font-size:11px;font-weight:600;cursor:pointer;" data-edit-id="<?php echo esc_attr( $wmfc_acc['id'] ); ?>">Edit</button>
									<button type="button" class="cfwaf-btn-account-delete" data-account-id="<?php echo esc_attr( $wmfc_acc['id'] ); ?>">Remove</button>
								<?php else : ?>
									<span style="font-size:11px;color:#888;font-style:italic;">Read-only</span>
								<?php endif; ?>
							</div>
						</div>
						<?php endforeach; ?>
					</div>
				</div>
				<?php endif; ?>

				<!-- Add / Edit Account Form -->
				<details id="cfwaf-add-account-details"<?php echo empty( $accounts ) ? ' open' : ''; ?>>
					<summary class="cfwaf-account-form-toggle">
						<span class="dashicons dashicons-plus-alt2"></span>
						<span id="cfwaf-form-title"><?php echo empty( $accounts ) ? 'Connect Cloudflare Account' : 'Change Credentials'; ?></span>
					</summary>

					<div class="cfwaf-account-form">
						<input type="hidden" id="cfwaf-editing-account-id" value="">

						<div class="cfwaf-notice cfwaf-notice--info" style="margin-bottom:16px;padding:10px 14px;background:#eef6ff;border-left:3px solid #3B8BD4;border-radius:4px;font-size:12px;line-height:1.6;color:#1e3a5f;">
							<strong>Note:</strong> Only one Cloudflare credential can be used at a time. Saving here replaces the currently connected credential.
						</div>

						<!-- Label row -->
						<div class="cfwaf-form-field">
							<label class="cfwaf-form-label" for="cfwaf-account-label">Account Name / Label</label>
							<input type="text" id="cfwaf-account-label" class="cfwaf-input cfwaf-input-md" placeholder="e.g. Main Account, Client A&hellip;">
						</div>

						<!-- Auth method tabs -->
						<div class="cfwaf-auth-toggle">
							<button class="cfwaf-auth-tab <?php echo $auth_method !== 'key' ? 'active' : ''; ?>" data-method="token">API Token</button>
							<button class="cfwaf-auth-tab <?php echo $auth_method === 'key' ? 'active' : ''; ?>" data-method="key">Email + Global API Key</button>
						</div>

						<!-- API Token panel -->
						<div class="cfwaf-auth-panel" id="cfwaf-auth-token" <?php echo $auth_method === 'key' ? 'style="display:none"' : ''; ?>>
							<p class="cfwaf-hint">Requires <strong>Zone &rarr; WAF &rarr; Edit</strong> and <strong>Zone &rarr; Zone &rarr; Read</strong> permissions. <a href="<?php echo esc_url( WMFC_Admin::cf_url( 'api-tokens' ) ); ?>" target="_blank" rel="noopener">Create token &rarr;</a></p>
							<div class="cfwaf-form-field">
								<label class="cfwaf-form-label" for="cfwaf-api-token">API Token</label>
								<input type="password" id="cfwaf-api-token" class="cfwaf-input" placeholder="Paste your Cloudflare API token&hellip;" value="" autocomplete="new-password">
							</div>
							<div class="cfwaf-expiry-row cfwaf-verify-row">
								<button class="cfwaf-btn cfwaf-btn-verify" id="cfwaf-verify-token">Verify &amp; Save</button>
								<span class="cfwaf-expiry-divider">|</span>
								<label class="cfwaf-expiry-label" for="cfwaf-token-expiry">Keep for</label>
								<select id="cfwaf-token-expiry" class="cfwaf-expiry-select">
									<option value="0">Forever</option>
									<option value="3600">1 hour</option>
									<option value="28800">8 hours</option>
									<option value="86400">1 day</option>
								</select>
								<span class="cfwaf-expiry-status" id="cfwaf-token-expiry-status"></span>
								<button class="cfwaf-btn cfwaf-btn-cancel-form" id="cfwaf-cancel-form" style="display:none">Cancel</button>
							</div>
						</div>

						<!-- Email + Key panel -->
						<div class="cfwaf-auth-panel" id="cfwaf-auth-key" <?php echo $auth_method !== 'key' ? 'style="display:none"' : ''; ?>>
							<p class="cfwaf-hint">API Token is recommended. Global API Key grants full account access. <a href="<?php echo esc_url( WMFC_Admin::cf_url( 'api-tokens' ) ); ?>" target="_blank" rel="noopener">Find your key &rarr;</a></p>
							<div class="cfwaf-cred-grid">
								<div class="cfwaf-form-field">
									<label class="cfwaf-form-label" for="cfwaf-email">Cloudflare Account Email</label>
									<input type="email" id="cfwaf-email" class="cfwaf-input" placeholder="you@example.com" value="" autocomplete="email">
								</div>
								<div class="cfwaf-form-field">
									<label class="cfwaf-form-label" for="cfwaf-api-key">Global API Key</label>
									<input type="password" id="cfwaf-api-key" class="cfwaf-input" placeholder="Your Global API Key&hellip;" value="" autocomplete="new-password">
								</div>
							</div>
							<div class="cfwaf-expiry-row cfwaf-verify-row">
								<button class="cfwaf-btn cfwaf-btn-verify" id="cfwaf-verify-key">Verify &amp; Save</button>
								<span class="cfwaf-expiry-divider">|</span>
								<label class="cfwaf-expiry-label" for="cfwaf-key-expiry">Keep for</label>
								<select id="cfwaf-key-expiry" class="cfwaf-expiry-select">
									<option value="0">Forever</option>
									<option value="3600">1 hour</option>
									<option value="28800">8 hours</option>
									<option value="86400">1 day</option>
								</select>
								<span class="cfwaf-expiry-status" id="cfwaf-key-expiry-status"></span>
								<button class="cfwaf-btn cfwaf-btn-cancel-form" id="cfwaf-cancel-form-key" style="display:none">Cancel</button>
							</div>
						</div>

					</div><!-- /.cfwaf-account-form -->
				</details>

			</div>
		</div>

		<!-- How To Use -->
		<div class="cfwaf-howto">
			<h2>How to Use This Plugin</h2>
			<div class="cfwaf-howto-steps">

				<div class="cfwaf-howto-step">
					<div class="cfwaf-step-num">1</div>
					<div class="cfwaf-step-content">
						<h3>Connect &amp; Configure</h3>
						<p>Enter your Cloudflare API credentials above and click <strong>Verify &amp; Save</strong>. Then customize the five WAF rules below to match your site&rsquo;s needs. Every checkbox option is saved to your WordPress database, so your configuration persists between sessions. You can return any time and your settings will be exactly as you left them.</p>
					</div>
				</div>

				<div class="cfwaf-howto-step">
					<div class="cfwaf-step-num">2</div>
					<div class="cfwaf-step-content">
						<h3>Deploy to Your Sites</h3>
						<p>Once configured, scroll to the bottom and click <strong>Deploy Rules to Your Sites</strong>. All your Cloudflare zones will load automatically. Pick one site, a handful, or all of them at once, then click <strong>Deploy</strong>. The plugin pushes all five rules directly to Cloudflare via API in the correct order. No copy-pasting expressions into the Cloudflare dashboard required.</p>
						<p class="cfwaf-hint"><strong>Why order matters:</strong> Rule 1 (Allow Good Bots) must be first because it uses the Skip action to whitelist legitimate bots before any blocking rules run. Block rules come before Challenge rules because a blocked request stops evaluation immediately, so no further rules are checked.</p>
					</div>
				</div>

				<div class="cfwaf-howto-step">
					<div class="cfwaf-step-num">3</div>
					<div class="cfwaf-step-content">
						<h3>Monitor &amp; Adjust</h3>
						<p>After deploying, monitor your Cloudflare Security Events log at <strong>Security &rarr; Analytics &rarr; Events</strong>. Watch closely for false positives: legitimate traffic being blocked or challenged. If a service you need is being blocked, enable it in Rule 1 and redeploy. These rules work well for most sites with default settings, but every site is different. Use the <strong>Zone Rules</strong> tab below to inspect what&rsquo;s live on any zone at any time.</p>
					</div>
				</div>

			</div>
		</div>

		<!-- Tabs -->
		<div class="cfwaf-tabs" id="cfwaf-main-tabs" role="tablist" aria-label="WAF Manager sections">
			<button class="cfwaf-tab active" data-tab="rules" role="tab" aria-selected="true"><span class="dashicons dashicons-editor-ul"></span> Configure Rules</button>
			<button class="cfwaf-tab" data-tab="expressions" role="tab" aria-selected="false"><span class="dashicons dashicons-editor-code"></span> Expressions</button>
			<button class="cfwaf-tab" data-tab="details" role="tab" aria-selected="false"><span class="dashicons dashicons-info-outline"></span> Details</button>
			<button class="cfwaf-tab" data-tab="zones" role="tab" aria-selected="false"><span class="dashicons dashicons-admin-site"></span> Zone Rules</button>
		</div>
		<div class="cfwaf-swipe-dots" id="cfwaf-main-dots"></div>

		<!-- TAB: Configure Rules -->
		<div class="cfwaf-tab-content active" id="cfwaf-tab-rules">

			<?php
			$wmfc_moved_agents = get_option( 'wmfc_rules_moved_agents', [] );
			if ( is_array( $wmfc_moved_agents ) && $wmfc_moved_agents ) : ?>
			<div class="cfwaf-notice cfwaf-notice-info cfwaf-rules-moved" id="cfwaf-rules-moved">
				<p><strong>WAF rules updated to the October 2026 ruleset.</strong> Rule 1 no longer allows services by user agent, because a user agent is easy to fake. Services Cloudflare verifies are covered by &ldquo;Allow every Cloudflare verified bot&rdquo;, and services with a published IP list now have their own switch.</p>
				<p>So nothing stops working, these user agents were moved to <strong>Custom User Agents to Allow</strong> in your saved settings: <?php foreach ( array_values( $wmfc_moved_agents ) as $wmfc_i => $wmfc_ua ) : ?><?php echo $wmfc_i ? ', ' : ''; ?><code><?php echo esc_html( (string) $wmfc_ua ); ?></code><?php endforeach; ?>. Remove any you don&rsquo;t need, and add those services&rsquo; server IPs under <strong>Your server IPs</strong> instead where you can. Deploy again to apply the new rules.</p>
				<button type="button" class="cfwaf-btn cfwaf-btn-sm" id="cfwaf-rules-moved-dismiss">Got it</button>
			</div>
			<?php endif; ?>

			<!-- RULE 1 -->
			<div class="cfwaf-rule-card">
				<div class="cfwaf-rule-header">
					<div class="cfwaf-rule-info">
						<span class="cfwaf-rule-num cfwaf-num-skip">1</span>
						<div>
							<h3>Allow Good Bots</h3>
							<p>Lets Cloudflare verified bots and services with a published IP list skip the later custom rules, rate limiting, Super Bot Fight Mode and legacy security products. Managed rules still run. <strong>Skip</strong> action, always Rule #1.</p>
						</div>
					</div>
					<div class="cfwaf-rule-controls">
						<span class="cfwaf-action-badge cfwaf-badge-skip">SKIP</span>
						<label class="cfwaf-toggle"><input type="checkbox" data-setting="rule1.enabled"><span></span></label>
					</div>
				</div>
				<div class="cfwaf-rule-body">

					<div class="cfwaf-section">
						<h4>Cloudflare Verified Bots</h4>
						<label class="cfwaf-check-label cfwaf-check-strong">
							<input type="checkbox" data-setting="rule1.include_client_bot" id="cfwaf-include-client-bot">
							<span><strong>Allow every Cloudflare verified bot</strong> <span class="cfwaf-recommended">Recommended</span><span class="cfwaf-check-desc">Adds <code>(cf.client.bot)</code>, which matches every bot Cloudflare has verified. Turn this off to allow only the categories you pick below.</span></span>
						</label>
						<p class="cfwaf-hint" id="cfwaf-cat-hint">The categories below are only used when &ldquo;Allow every Cloudflare verified bot&rdquo; is off.</p>
						<div class="cfwaf-cat-grid" id="cfwaf-cat-grid">
							<?php
							$wmfc_cats = [
								'Accessibility'              => 'Accessible Web Bot',
								'Academic Research'          => 'Library of Congress, TurnItInBot, Bibliothèque nationale de France',
								'Advertising & Marketing'    => 'Google Adsbot',
								'Aggregator'                 => 'Pinterest, Indeed Jobsbot',
								'AI Assistant'               => 'Perplexity-User, DuckAssistBot',
								'AI Crawler'                 => 'Google Bard, ChatGPT bot',
								'AI Search'                  => 'SearchGPT',
								'Archiver'                   => 'Internet Archive, CommonCrawl',
								'Feed Fetcher'               => 'RSS or Podcast feed updaters',
								'Monitoring & Analytics'     => 'Uptime Monitors, GT Metrix, Pingdom',
								'Page Preview'               => 'Facebook, Slack, Twitter, or Discord link preview tools',
								'Search Engine Crawler'      => 'Googlebot, Bingbot, Yandexbot, Baidubot',
								'Search Engine Optimization' => 'Google Lighthouse, AddThis, Ahrefs, Moz, SEMrush',
								'Security'                   => 'Vulnerability Scanners, SSL Domain Control Validation (DCV) Check Tools',
								'Social Media Marketing'     => 'Brandwatch',
								'Webhooks'                   => 'Payment processors, WordPress Integration tools',
							];
							foreach ( $wmfc_cats as $cat => $wmfc_desc ) : ?>
							<label class="cfwaf-cat-card">
								<input type="checkbox" class="cfwaf-cat-check" value="<?php echo esc_attr( $cat ); ?>">
								<div class="cfwaf-cat-card-text">
									<span class="cfwaf-cat-card-name"><?php echo esc_html( $cat ); ?></span>
									<span class="cfwaf-cat-card-desc"><?php echo esc_html( $wmfc_desc ); ?></span>
								</div>
							</label>
							<?php endforeach; ?>
						</div>

						<div class="cfwaf-covered" id="cfwaf-covered">
							<p class="cfwaf-covered-title">Covered by Cloudflare verified bots</p>
							<p class="cfwaf-hint">These services are verified by Cloudflare, so they need no switch of their own. Each line shows whether your current choice covers them.</p>
							<?php
							$wmfc_covered = [
								'Monitoring & Analytics'     => 'GTmetrix, Pingdom, StatusCake, UptimeRobot, Usercentrics, BlogVault',
								'Search Engine Optimization' => 'AddThis, Ahrefs, Ahrefs Site Audit, Babbar, Botify, Cxense, DataForSEO, Google AdWords Express, marketgoo, Moz rogerbot, Moz dotbot, Online Webceo, Prerender, SEO Audit Check, Semrush Site Audit, Siteimprove',
								'Search Engine Crawler'      => 'Google (Search, Images, Scholar, Videos), Microsoft (Bing), Apple, DuckDuckGo, Yahoo, Yandex, Baidu, Sogou, Naver, Seznam, Qwant, Mojeek, Majestic, SISTRIX, Cốc Cốc, Coveo, Alexa, Helpfeel, Marginalia, Mars Flag, ZoomInfo',
								'Security'                   => 'SiteLock, Sucuri, VirusTotal, Wordfence',
								'Page Preview'               => 'Facebook, LinkedIn, Twitter / X',
								'Webhooks'                   => 'Jetpack, MainWP',
							];
							foreach ( $wmfc_covered as $cat => $wmfc_list ) : ?>
							<div class="cfwaf-covered-row" data-cat="<?php echo esc_attr( $cat ); ?>">
								<span class="cfwaf-covered-state"></span>
								<span><strong><?php echo esc_html( $cat ); ?>:</strong> <?php echo esc_html( $wmfc_list ); ?></span>
							</div>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="cfwaf-section">
						<h4>Services with a Published IP List</h4>
						<p class="cfwaf-hint">Each switch adds the IP addresses the service publishes. Turn one on when the service is not a Cloudflare verified bot, or when another rule would challenge its network (for example AWS or Hetzner).</p>
						<div class="cfwaf-service-list">
							<?php
							$wmfc_svc_rows = [
								'allow_betterstack' => [ 'Better Stack', 'Verified', 'Covered by verified bots already. Adds the optional IP list. Drop these IPs first if the expression gets too long.' ],
								'allow_managewp'    => [ 'ManageWP', 'Verified', 'Verified for most traffic. Adds the published backup IPs so AWS traffic still passes the rules that challenge large providers.' ],
								'allow_semrush'     => [ 'SEMrush', 'Verified', 'Covered by verified bots already. Adds the optional Site Audit range.' ],
								'allow_ewww'        => [ 'EWWW Image Optimizer', '', 'Adds the published Easy IO / ExactDN origin IPs.' ],
								'allow_easyio_cdn'  => [ 'Easy IO CDN', '', 'Adds the same Easy IO / ExactDN origin IPs as EWWW.' ],
								'allow_imagify'     => [ 'Imagify', '', 'Adds Imagify\'s published optimization IPs.' ],
								'allow_shortpixel'  => [ 'ShortPixel', '', 'Adds the published IPv4 list. ShortPixel runs on Hetzner, which Rule 3 blocks.' ],
								'allow_patchstack'  => [ 'Patchstack', '', 'Adds Patchstack\'s published IPs. Patchstack says the list may change without notice.' ],
								'allow_wpumbrella'  => [ 'WP Umbrella', '', 'Adds WP Umbrella\'s published management, uptime monitoring, broken-link checker and Lighthouse IPs (IP only, no user agent match). WP Umbrella traffic does not verify as a Cloudflare bot.' ],
								'allow_gosweetspot' => [ 'GoSweetSpot', '', 'Adds the integration-service IPs used for webhooks and order fetches.' ],
							];
							foreach ( $wmfc_svc_rows as $wmfc_key => [ $wmfc_label, $tag, $wmfc_desc ] ) :
								$wmfc_svc  = WMFC_Service_IPs::for_setting( $wmfc_key );
								$wmfc_meta = $wmfc_svc ? sprintf( '%d %s, updated %s', count( $wmfc_svc['ips'] ), count( $wmfc_svc['ips'] ) === 1 ? 'IP range' : 'IPs', $wmfc_svc['updated'] ) : '';
								?>
							<label class="cfwaf-check-label cfwaf-service-row">
								<input type="checkbox" data-setting="rule1.<?php echo esc_attr( $wmfc_key ); ?>">
								<span><strong><?php echo esc_html( $wmfc_label ); ?></strong><?php if ( $tag ) : ?> <span class="cfwaf-tag"><?php echo esc_html( $tag ); ?></span><?php endif; ?>
									<span class="cfwaf-check-desc"><?php echo esc_html( $wmfc_desc ); ?></span>
									<?php if ( $wmfc_meta ) : ?><span class="cfwaf-check-meta"><?php echo esc_html( $wmfc_meta ); ?></span><?php endif; ?>
								</span>
							</label>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="cfwaf-section">
						<h4>Other Allowances</h4>
						<div class="cfwaf-service-list">
							<label class="cfwaf-check-label cfwaf-service-row">
								<input type="checkbox" data-setting="rule1.allow_letsencrypt">
								<span><strong>Allow Let&rsquo;s Encrypt verification</strong><span class="cfwaf-check-desc">Matches paths that start with <code>/.well-known/acme-challenge/</code>, so SSL renewals never fail. No user agent is needed.</span></span>
							</label>
							<label class="cfwaf-check-label cfwaf-service-row">
								<input type="checkbox" data-setting="rule1.allow_apple_messages">
								<span><strong>Apple Messages link previews</strong><span class="cfwaf-check-desc">GET requests whose user agent contains facebookexternalhit. iMessage fetches previews from the sender&rsquo;s device, so this can only match on user agent; a faked GET could match it.</span></span>
							</label>
							<label class="cfwaf-check-label cfwaf-service-row">
								<input type="checkbox" data-setting="rule1.allow_flyingpress">
								<span><strong>FlyingPress</strong><span class="cfwaf-check-desc">GET requests with the FlyingPress user agent. FlyingPress publishes no IPs, so a faked GET could match this.</span></span>
							</label>
						</div>
						<p class="cfwaf-hint" style="margin-top:10px"><strong>Can&rsquo;t be allowlisted safely:</strong> Cloudflare Image Resizing, TinyPNG and UpdraftPlus publish no IP addresses. BackupBuddy and Screaming Frog run from your own server or office, so enter that address under Your server IPs.</p>
					</div>

					<div class="cfwaf-section">
						<h4>Your Server IPs</h4>
						<p class="cfwaf-hint">This site&rsquo;s own servers (loopback, cron and cache-preload requests) and any other IP you trust. One IPv4, IPv6 or CIDR per line, for example <code>203.0.113.10</code>, <code>10.0.0.0/8</code> or <code>2001:db8::/32</code>. Invalid lines are dropped when you save.</p>
						<textarea id="cfwaf-allow-ips" class="cfwaf-ip-textarea" rows="4" placeholder="203.0.113.10&#10;10.0.0.0/8&#10;2001:db8::1" spellcheck="false" autocomplete="off"></textarea>
						<p class="cfwaf-hint cfwaf-hint-muted" id="cfwaf-allow-ips-count"></p>
					</div>

					<div class="cfwaf-section">
						<h4>Custom User Agents to Allow</h4>
						<p class="cfwaf-hint">One user agent per line; any user agent containing the text matches. A user agent is easy to fake, so prefer an IP under Your server IPs when the service publishes one. To find blocked user agents, check <strong>Security &rarr; Analytics &rarr; Events</strong> in Cloudflare.</p>
						<textarea id="cfwaf-allow-uas" class="cfwaf-ip-textarea" rows="4" placeholder="SiteGuruCrawler&#10;MyCustomBot" spellcheck="false" autocomplete="off"></textarea>
						<p class="cfwaf-hint cfwaf-hint-muted" id="cfwaf-allow-uas-count"></p>
					</div>

					<div class="cfwaf-section">
						<h4>Custom Allow Expressions</h4>
						<p class="cfwaf-hint">Add one Cloudflare expression per entry. Each is added to Rule 1 as an OR condition. Leave out the leading <code>or</code>; parentheses are added automatically.</p>
						<div id="cfwaf-expressions-list" class="cfwaf-expr-list"></div>
						<button type="button" id="cfwaf-expr-add" class="cfwaf-btn cfwaf-btn-sm" style="margin-top:6px;">+ Add Expression</button>
						<p class="cfwaf-warn-text" style="margin-top:8px;"><?php WMFC_Icons::render( 'alert' ); ?> Expressions must be valid <a href="<?php echo esc_url( WMFC_Admin::cf_url( 'rules-language' ) ); ?>" target="_blank" rel="noopener">Cloudflare rules language</a> syntax. An invalid expression makes the deploy fail for that zone.</p>
					</div>

					<div class="cfwaf-notice cfwaf-notice-api-skip">
						<div class="cfwaf-notice-api-icon">
							<span class="dashicons dashicons-cloud"></span>
						</div>
						<div class="cfwaf-notice-api-body">
							<span class="cfwaf-notice-api-title">Skip action is configured automatically via API.</span>
							<p>When this rule is deployed, the plugin sets it to skip: all remaining custom rules, all rate limiting rules, all Super Bot Fight Mode rules, Zone Lockdown, User Agent Blocking, Browser Integrity Check, Hotlink Protection, Security Level and rate limiting rules (previous version). Managed rules are deliberately not skipped, so Cloudflare&rsquo;s emergency CVE patches still protect allowed traffic.</p>
						</div>
					</div>

				</div>
			</div>

			<!-- RULE 2 -->
			<div class="cfwaf-rule-card">
				<div class="cfwaf-rule-header">
					<div class="cfwaf-rule-info">
						<span class="cfwaf-rule-num cfwaf-num-block">2</span>
						<div>
							<h3>Block Aggressive Crawlers &amp; WordPress Paths</h3>
							<p>Blocks persistent bots, exploit scanners, sensitive WordPress paths and exposed files.</p>
						</div>
					</div>
					<div class="cfwaf-rule-controls">
						<span class="cfwaf-action-badge cfwaf-badge-block">BLOCK</span>
						<label class="cfwaf-toggle"><input type="checkbox" data-setting="rule2.enabled"><span></span></label>
					</div>
				</div>
				<div class="cfwaf-rule-body">

					<div class="cfwaf-section">
						<h4>Aggressive Crawlers</h4>
						<p class="cfwaf-hint" id="cfwaf-crawler-hint">Yandex, Sogou and Baidu are verified search engine crawlers, and SEMrush and Ahrefs are verified SEO bots. While Rule 1 allows them, checking them here does not block them. To block one, turn off &ldquo;Allow every Cloudflare verified bot&rdquo; in Rule 1 and turn off its category there.</p>
						<div class="cfwaf-checkbox-grid">
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_yandex"> Yandex</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_sogou"> Sogou</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_semrush"> SEMrush</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_ahrefs"> Ahrefs</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_baidu"> Baidu</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_neevabot"> Neevabot</label>
						</div>
					</div>

					<div class="cfwaf-section">
						<h4>Generic Bot Patterns</h4>
						<div class="cfwaf-checkbox-grid">
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_python"> Python Requests</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_crawl"> Generic &ldquo;crawl&rdquo; in User-Agent</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_bot"> Generic &ldquo;bot&rdquo; in User-Agent</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_spider"> Generic &ldquo;spider&rdquo; in User-Agent</label>
						</div>
						<p class="cfwaf-hint" style="margin-top:6px">The generic patterns never match Cloudflare verified bots.</p>
						<label class="cfwaf-check-label cfwaf-check-strong" style="margin-top:10px">
							<input type="checkbox" data-setting="rule2.block_curl" id="cfwaf-block-curl">
							<span><strong>Block curl user agents</strong>
								<span class="cfwaf-check-desc">Turn this off for app or API hosts (Workers, Vercel, webhook endpoints) where people or scripts legitimately call you with curl. Allow server-side monitors in Rule 1 instead.</span>
							</span>
						</label>
						<div class="cfwaf-curl-hosts">
							<label for="cfwaf-curl-hosts" class="cfwaf-field-label">Except these hostnames</label>
							<textarea id="cfwaf-curl-hosts" class="cfwaf-ip-textarea" rows="2" placeholder="api.example.com&#10;hooks.example.com" spellcheck="false" autocomplete="off"></textarea>
							<p class="cfwaf-hint cfwaf-hint-muted">One hostname per line. curl requests to these hostnames are not blocked. IP addresses and ports are ignored.</p>
						</div>
					</div>

					<div class="cfwaf-section">
						<h4>Exploit Scanners</h4>
						<div class="cfwaf-checkbox-grid">
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_nikto"> Nikto</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_sqlmap"> SQLMap</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_masscan"> Masscan</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_nmap"> Nmap</label>
						</div>
					</div>

					<div class="cfwaf-section">
						<h4>WordPress Path Protection</h4>
						<div class="cfwaf-checkbox-grid">
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_xmlrpc"> Block XML-RPC</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_wpconfig"> Block wp-config</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_wpjson"> Block WP-JSON (REST API)</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_wpinstall"> Block install.php</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_wlwmanifest"> Block WLW Manifest</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_readme"> Block readme.html</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_license"> Block license.txt</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_sensitive_paths"> Sensitive file exposure</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule2.block_wpcron" id="cfwaf-block-wpcron"> Block wp-cron.php</label>
						</div>
						<p class="cfwaf-hint" style="margin-top:6px"><strong>Sensitive file exposure</strong> blocks probes for <code>.env</code>, <code>.git</code>, <code>composer.json</code>/<code>composer.lock</code>, <code>debug.log</code>, <code>phpunit</code> and <code>server-status</code>.</p>
						<p class="cfwaf-check-warning" id="cfwaf-wpcron-warning" style="display:none;">Only enable wp-cron.php blocking if you are not using a real server cron that hits wp-cron.php via HTTP. Enabling this on sites that do will break scheduled tasks.</p>
					</div>

					<p class="cfwaf-hint">Exploit URI patterns (path traversal, SQL injection, XSS) are in Rule 3.</p>

				</div>
			</div>

			<!-- RULE 3 -->
			<div class="cfwaf-rule-card">
				<div class="cfwaf-rule-header">
					<div class="cfwaf-rule-info">
						<span class="cfwaf-rule-num cfwaf-num-block">3</span>
						<div>
							<h3>Block or Challenge Web Hosts / TOR &amp; Exploit URIs</h3>
							<p>Blocks or challenges data center and TOR traffic, plus exploit URI patterns from any IP.</p>
						</div>
					</div>
					<div class="cfwaf-rule-controls">
						<span class="cfwaf-action-badge" id="rule3-action-badge">BLOCK</span>
						<label class="cfwaf-toggle"><input type="checkbox" data-setting="rule3.enabled"><span></span></label>
					</div>
				</div>
				<div class="cfwaf-rule-body">

					<div class="cfwaf-section">
						<h4>Web Hosting Providers (ASN-based)</h4>
						<label class="cfwaf-check-label cfwaf-check-strong">
							<input type="checkbox" data-setting="rule3.block_hosts" id="cfwaf-block-hosts">
							<span><strong>Block Web Host ASNs</strong><span class="cfwaf-check-desc">Challenge or block traffic from scripts running on popular hosting providers. Verified bots and certificate checks are never matched.</span></span>
						</label>
						<div class="cfwaf-checkbox-grid" id="cfwaf-host-grid">
							<label class="cfwaf-check-label"><input type="checkbox" class="cfwaf-host-check" data-setting="rule3.block_do"> DigitalOcean</label>
							<label class="cfwaf-check-label"><input type="checkbox" class="cfwaf-host-check" data-setting="rule3.block_linode"> Linode (Akamai)</label>
							<label class="cfwaf-check-label"><input type="checkbox" class="cfwaf-host-check" data-setting="rule3.block_vultr"> Vultr</label>
							<label class="cfwaf-check-label"><input type="checkbox" class="cfwaf-host-check" data-setting="rule3.block_hetzner"> Hetzner</label>
							<label class="cfwaf-check-label"><input type="checkbox" class="cfwaf-host-check" data-setting="rule3.block_ovh"> OVH</label>
							<label class="cfwaf-check-label"><input type="checkbox" class="cfwaf-host-check" data-setting="rule3.block_contabo"> Contabo</label>
							<label class="cfwaf-check-label"><input type="checkbox" class="cfwaf-host-check" data-setting="rule3.block_scaleway"> Scaleway</label>
							<label class="cfwaf-check-label"><input type="checkbox" class="cfwaf-host-check" data-setting="rule3.block_dreamhost"> DreamHost</label>
							<label class="cfwaf-check-label"><input type="checkbox" class="cfwaf-host-check" data-setting="rule3.block_m247"> M247</label>
							<label class="cfwaf-check-label"><input type="checkbox" class="cfwaf-host-check" data-setting="rule3.block_leaseweb"> LeaseWeb</label>
							<label class="cfwaf-check-label"><input type="checkbox" class="cfwaf-host-check" data-setting="rule3.block_godaddy"> GoDaddy</label>
							<label class="cfwaf-check-label"><input type="checkbox" class="cfwaf-host-check" data-setting="rule3.block_alibaba"> Alibaba</label>
							<label class="cfwaf-check-label"><input type="checkbox" class="cfwaf-host-check" data-setting="rule3.block_hostroyale"> HostRoyale</label>
							<label class="cfwaf-check-label"><input type="checkbox" class="cfwaf-host-check" data-setting="rule3.block_cloudvider"> Cloudvider</label>
						</div>
					</div>

					<div class="cfwaf-section">
						<h4>Attack Hosting Networks</h4>
						<p class="cfwaf-hint">These stay in the rule even when <strong>Block Web Host ASNs</strong> is off. Untick any network you need to allow.</p>
						<div class="cfwaf-service-list">
							<label class="cfwaf-check-label cfwaf-service-row">
								<input type="checkbox" data-setting="rule3.block_techoff">
								<span><strong>AS48090 TECHOFF SRV / DMZHOST</strong><span class="cfwaf-check-desc">Exploit spray and credential probing.</span></span>
							</label>
							<label class="cfwaf-check-label cfwaf-service-row">
								<input type="checkbox" data-setting="rule3.block_bucklog">
								<span><strong>AS211590 Bucklog / FBW Networks</strong><span class="cfwaf-check-desc">Secrets scanning from this network.</span></span>
							</label>
							<label class="cfwaf-check-label cfwaf-service-row">
								<input type="checkbox" data-setting="rule3.block_tcdatacenter">
								<span><strong>AS218785 TC Datacenter</strong><span class="cfwaf-check-desc">WordPress exploit traffic from this network.</span></span>
							</label>
						</div>
					</div>

					<div class="cfwaf-section">
						<div class="cfwaf-checkbox-grid">
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule3.block_tor"> Block TOR Exit Nodes</label>
						</div>
					</div>

					<div class="cfwaf-section">
						<h4>Exploit URI Patterns (site-wide)</h4>
						<p class="cfwaf-hint">These match any visitor IP, not only web hosts or TOR. They live in this rule to stay within Cloudflare&rsquo;s five custom rules on the Free plan.</p>
						<div class="cfwaf-checkbox-grid">
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule3.block_lfi_traversal"> Path traversal / LFI</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule3.block_legacy_paths"> Legacy / scanner exploit paths</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule3.block_foreign_cms"> Non-WordPress CMS / admin probes</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule3.block_time_delay_sqli"> Time-delay / blind SQLi primitives</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule3.block_union_sqli"> Union / schema SQLi probes</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule3.block_reflected_xss"> Reflected XSS probes</label>
						</div>
						<p class="cfwaf-hint" style="margin-top:6px">Path traversal blocks <code>../</code>, <code>etc/passwd</code>, encoded traversal and null bytes. Legacy paths cover Samba CGI, story.pl, Synology Webman and similar fingerprints. CMS probes cover SPIP, Symphony, Temenos, Sympa and generic CMS login queries. SQLi covers <code>pg_sleep</code>, <code>sleep(</code>, <code>benchmark(</code>, <code>waitfor delay</code>, <code>union select</code>, <code>information_schema</code> and similar. XSS covers script tags, <code>javascript:</code> URLs and event-handler payloads.</p>
					</div>

					<div class="cfwaf-section">
						<h4>Action</h4>
						<div class="cfwaf-radio-group">
							<label class="cfwaf-radio-label">
								<input type="radio" name="rule3_action" value="block" data-setting="rule3.action">
								<span><strong>Block</strong> <span class="cfwaf-recommended">Recommended</span>: immediately block matching traffic. Best for exploit payloads.</span>
							</label>
							<label class="cfwaf-radio-label">
								<input type="radio" name="rule3_action" value="managed_challenge" data-setting="rule3.action">
								<span><strong>Managed Challenge</strong>: challenge instead of blocking. Use if you need to allow legitimate proxy connections from web hosts or TOR users.</span>
							</label>
						</div>
					</div>

				</div>
			</div>

			<!-- RULE 4 -->
			<div class="cfwaf-rule-card">
				<div class="cfwaf-rule-header">
					<div class="cfwaf-rule-info">
						<span class="cfwaf-rule-num cfwaf-num-challenge">4</span>
						<div>
							<h3>Challenge Large Providers / Country</h3>
							<p>Managed challenge for AWS, GCP, Azure and optionally visitors outside your target countries.</p>
						</div>
					</div>
					<div class="cfwaf-rule-controls">
						<span class="cfwaf-action-badge cfwaf-badge-challenge">CHALLENGE</span>
						<label class="cfwaf-toggle"><input type="checkbox" data-setting="rule4.enabled"><span></span></label>
					</div>
				</div>
				<div class="cfwaf-rule-body">

					<div class="cfwaf-section">
						<h4>Cloud Providers</h4>
						<div class="cfwaf-checkbox-grid">
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule4.challenge_aws"> Amazon AWS (16509, 14618, 7224)</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule4.challenge_gcp"> Google Cloud (15169, 396982)</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule4.challenge_azure"> Microsoft Azure (8075)</label>
						</div>
					</div>

					<div class="cfwaf-section">
						<h4>Country Restriction</h4>
						<label class="cfwaf-check-label">
							<input type="checkbox" data-setting="rule4.challenge_country" id="cfwaf-country-toggle">
							Challenge visitors from outside your selected countries
						</label>
						<p class="cfwaf-hint" style="margin-top:6px">When checked, a country picker will appear directly below this rule card.</p>
					</div>

				</div>
			</div>

			<!-- Country Picker Panel - outside accordion so it's always accessible -->
			<div class="cfwaf-country-panel" id="cfwaf-country-panel" style="display:none">

				<div class="cfwaf-deploy-panel-header">
					<h3><span class="dashicons dashicons-admin-site"></span> Select Allowed Countries</h3>
				</div>
				<p class="cfwaf-hint" style="margin:0 0 14px;">Select every country you want to <strong>allow</strong>. Visitors from all other countries will receive a managed challenge.</p>

				<div class="cfwaf-deploy-toolbar" style="margin-bottom:10px;flex-wrap:wrap;gap:8px;">
					<label class="cfwaf-check-label cfwaf-select-all-label" style="width:auto;padding:7px 14px;margin:0;">
						<input type="checkbox" id="cfwaf-country-select-all"> <strong>Select All</strong>
					</label>
					<button type="button" class="cfwaf-btn cfwaf-btn-ghost-dark" id="cfwaf-country-clear-all" style="padding:6px 14px;font-size:12px;"><?php WMFC_Icons::render( 'x' ); ?> Clear All</button>
					<input type="search" id="cfwaf-country-search" class="cfwaf-input cfwaf-search-input" placeholder="Search countries&hellip;" style="max-width:220px;">
					<span style="margin-left:auto;font-size:12px;font-weight:600;color:#6b7280;" id="cfwaf-country-count">0 selected</span>
				</div>

				<div class="cfwaf-country-regions">
					<span class="cfwaf-country-regions-label">Quick Pick:</span>
					<button type="button" class="cfwaf-region-btn" data-region="north-america"><?php WMFC_Icons::render_region( 'north-america' ); ?> North America</button>
					<button type="button" class="cfwaf-region-btn" data-region="europe"><?php WMFC_Icons::render_region( 'europe' ); ?> Europe</button>
					<button type="button" class="cfwaf-region-btn" data-region="asia"><?php WMFC_Icons::render_region( 'asia' ); ?> Asia</button>
					<button type="button" class="cfwaf-region-btn" data-region="oceania"><?php WMFC_Icons::render_region( 'oceania' ); ?> Oceania</button>
					<button type="button" class="cfwaf-region-btn" data-region="latin-america"><?php WMFC_Icons::render_region( 'latin-america' ); ?> Latin America</button>
					<button type="button" class="cfwaf-region-btn" data-region="mena"><?php WMFC_Icons::render_region( 'mena' ); ?> MENA</button>
					<button type="button" class="cfwaf-region-btn" data-region="gcc"><?php WMFC_Icons::render_region( 'gcc' ); ?> GCC</button>
					<button type="button" class="cfwaf-region-btn" data-region="africa"><?php WMFC_Icons::render_region( 'africa' ); ?> Africa</button>
				</div>

				<?php $wmfc_flag_url = WMFC_URL . 'assets/flags/'; ?>
				<div class="cfwaf-zones-grid" id="cfwaf-country-grid" style="max-height:420px;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));margin-top:12px;">
					<div class="cfwaf-zone-item" data-cc="AF"><input type="checkbox" class="cfwaf-country-check" value="AF"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'af.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Afghanistan</div><div class="cfwaf-zone-plan">AF</div></div></div>
					<div class="cfwaf-zone-item" data-cc="AL"><input type="checkbox" class="cfwaf-country-check" value="AL"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'al.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Albania</div><div class="cfwaf-zone-plan">AL</div></div></div>
					<div class="cfwaf-zone-item" data-cc="DZ"><input type="checkbox" class="cfwaf-country-check" value="DZ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'dz.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Algeria</div><div class="cfwaf-zone-plan">DZ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="AD"><input type="checkbox" class="cfwaf-country-check" value="AD"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ad.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Andorra</div><div class="cfwaf-zone-plan">AD</div></div></div>
					<div class="cfwaf-zone-item" data-cc="AO"><input type="checkbox" class="cfwaf-country-check" value="AO"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ao.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Angola</div><div class="cfwaf-zone-plan">AO</div></div></div>
					<div class="cfwaf-zone-item" data-cc="AG"><input type="checkbox" class="cfwaf-country-check" value="AG"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ag.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Antigua &amp; Barbuda</div><div class="cfwaf-zone-plan">AG</div></div></div>
					<div class="cfwaf-zone-item" data-cc="AR"><input type="checkbox" class="cfwaf-country-check" value="AR"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ar.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Argentina</div><div class="cfwaf-zone-plan">AR</div></div></div>
					<div class="cfwaf-zone-item" data-cc="AM"><input type="checkbox" class="cfwaf-country-check" value="AM"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'am.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Armenia</div><div class="cfwaf-zone-plan">AM</div></div></div>
					<div class="cfwaf-zone-item" data-cc="AU"><input type="checkbox" class="cfwaf-country-check" value="AU"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'au.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Australia</div><div class="cfwaf-zone-plan">AU</div></div></div>
					<div class="cfwaf-zone-item" data-cc="AT"><input type="checkbox" class="cfwaf-country-check" value="AT"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'at.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Austria</div><div class="cfwaf-zone-plan">AT</div></div></div>
					<div class="cfwaf-zone-item" data-cc="AZ"><input type="checkbox" class="cfwaf-country-check" value="AZ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'az.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Azerbaijan</div><div class="cfwaf-zone-plan">AZ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BS"><input type="checkbox" class="cfwaf-country-check" value="BS"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'bs.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Bahamas</div><div class="cfwaf-zone-plan">BS</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BH"><input type="checkbox" class="cfwaf-country-check" value="BH"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'bh.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Bahrain</div><div class="cfwaf-zone-plan">BH</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BD"><input type="checkbox" class="cfwaf-country-check" value="BD"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'bd.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Bangladesh</div><div class="cfwaf-zone-plan">BD</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BB"><input type="checkbox" class="cfwaf-country-check" value="BB"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'bb.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Barbados</div><div class="cfwaf-zone-plan">BB</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BY"><input type="checkbox" class="cfwaf-country-check" value="BY"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'by.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Belarus</div><div class="cfwaf-zone-plan">BY</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BE"><input type="checkbox" class="cfwaf-country-check" value="BE"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'be.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Belgium</div><div class="cfwaf-zone-plan">BE</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BZ"><input type="checkbox" class="cfwaf-country-check" value="BZ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'bz.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Belize</div><div class="cfwaf-zone-plan">BZ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BJ"><input type="checkbox" class="cfwaf-country-check" value="BJ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'bj.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Benin</div><div class="cfwaf-zone-plan">BJ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BT"><input type="checkbox" class="cfwaf-country-check" value="BT"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'bt.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Bhutan</div><div class="cfwaf-zone-plan">BT</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BO"><input type="checkbox" class="cfwaf-country-check" value="BO"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'bo.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Bolivia</div><div class="cfwaf-zone-plan">BO</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BA"><input type="checkbox" class="cfwaf-country-check" value="BA"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ba.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Bosnia &amp; Herzegovina</div><div class="cfwaf-zone-plan">BA</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BW"><input type="checkbox" class="cfwaf-country-check" value="BW"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'bw.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Botswana</div><div class="cfwaf-zone-plan">BW</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BR"><input type="checkbox" class="cfwaf-country-check" value="BR"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'br.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Brazil</div><div class="cfwaf-zone-plan">BR</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BN"><input type="checkbox" class="cfwaf-country-check" value="BN"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'bn.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Brunei</div><div class="cfwaf-zone-plan">BN</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BG"><input type="checkbox" class="cfwaf-country-check" value="BG"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'bg.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Bulgaria</div><div class="cfwaf-zone-plan">BG</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BF"><input type="checkbox" class="cfwaf-country-check" value="BF"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'bf.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Burkina Faso</div><div class="cfwaf-zone-plan">BF</div></div></div>
					<div class="cfwaf-zone-item" data-cc="BI"><input type="checkbox" class="cfwaf-country-check" value="BI"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'bi.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Burundi</div><div class="cfwaf-zone-plan">BI</div></div></div>
					<div class="cfwaf-zone-item" data-cc="CV"><input type="checkbox" class="cfwaf-country-check" value="CV"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'cv.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Cabo Verde</div><div class="cfwaf-zone-plan">CV</div></div></div>
					<div class="cfwaf-zone-item" data-cc="KH"><input type="checkbox" class="cfwaf-country-check" value="KH"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'kh.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Cambodia</div><div class="cfwaf-zone-plan">KH</div></div></div>
					<div class="cfwaf-zone-item" data-cc="CM"><input type="checkbox" class="cfwaf-country-check" value="CM"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'cm.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Cameroon</div><div class="cfwaf-zone-plan">CM</div></div></div>
					<div class="cfwaf-zone-item" data-cc="CA"><input type="checkbox" class="cfwaf-country-check" value="CA"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ca.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Canada</div><div class="cfwaf-zone-plan">CA</div></div></div>
					<div class="cfwaf-zone-item" data-cc="CF"><input type="checkbox" class="cfwaf-country-check" value="CF"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'cf.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Central African Rep.</div><div class="cfwaf-zone-plan">CF</div></div></div>
					<div class="cfwaf-zone-item" data-cc="TD"><input type="checkbox" class="cfwaf-country-check" value="TD"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'td.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Chad</div><div class="cfwaf-zone-plan">TD</div></div></div>
					<div class="cfwaf-zone-item" data-cc="CL"><input type="checkbox" class="cfwaf-country-check" value="CL"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'cl.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Chile</div><div class="cfwaf-zone-plan">CL</div></div></div>
					<div class="cfwaf-zone-item" data-cc="CN"><input type="checkbox" class="cfwaf-country-check" value="CN"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'cn.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">China</div><div class="cfwaf-zone-plan">CN</div></div></div>
					<div class="cfwaf-zone-item" data-cc="CO"><input type="checkbox" class="cfwaf-country-check" value="CO"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'co.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Colombia</div><div class="cfwaf-zone-plan">CO</div></div></div>
					<div class="cfwaf-zone-item" data-cc="KM"><input type="checkbox" class="cfwaf-country-check" value="KM"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'km.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Comoros</div><div class="cfwaf-zone-plan">KM</div></div></div>
					<div class="cfwaf-zone-item" data-cc="CG"><input type="checkbox" class="cfwaf-country-check" value="CG"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'cg.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Congo</div><div class="cfwaf-zone-plan">CG</div></div></div>
					<div class="cfwaf-zone-item" data-cc="CR"><input type="checkbox" class="cfwaf-country-check" value="CR"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'cr.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Costa Rica</div><div class="cfwaf-zone-plan">CR</div></div></div>
					<div class="cfwaf-zone-item" data-cc="HR"><input type="checkbox" class="cfwaf-country-check" value="HR"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'hr.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Croatia</div><div class="cfwaf-zone-plan">HR</div></div></div>
					<div class="cfwaf-zone-item" data-cc="CU"><input type="checkbox" class="cfwaf-country-check" value="CU"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'cu.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Cuba</div><div class="cfwaf-zone-plan">CU</div></div></div>
					<div class="cfwaf-zone-item" data-cc="CY"><input type="checkbox" class="cfwaf-country-check" value="CY"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'cy.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Cyprus</div><div class="cfwaf-zone-plan">CY</div></div></div>
					<div class="cfwaf-zone-item" data-cc="CZ"><input type="checkbox" class="cfwaf-country-check" value="CZ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'cz.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Czech Republic</div><div class="cfwaf-zone-plan">CZ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="DK"><input type="checkbox" class="cfwaf-country-check" value="DK"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'dk.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Denmark</div><div class="cfwaf-zone-plan">DK</div></div></div>
					<div class="cfwaf-zone-item" data-cc="DJ"><input type="checkbox" class="cfwaf-country-check" value="DJ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'dj.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Djibouti</div><div class="cfwaf-zone-plan">DJ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="DM"><input type="checkbox" class="cfwaf-country-check" value="DM"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'dm.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Dominica</div><div class="cfwaf-zone-plan">DM</div></div></div>
					<div class="cfwaf-zone-item" data-cc="DO"><input type="checkbox" class="cfwaf-country-check" value="DO"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'do.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Dominican Republic</div><div class="cfwaf-zone-plan">DO</div></div></div>
					<div class="cfwaf-zone-item" data-cc="EC"><input type="checkbox" class="cfwaf-country-check" value="EC"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ec.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Ecuador</div><div class="cfwaf-zone-plan">EC</div></div></div>
					<div class="cfwaf-zone-item" data-cc="EG"><input type="checkbox" class="cfwaf-country-check" value="EG"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'eg.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Egypt</div><div class="cfwaf-zone-plan">EG</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SV"><input type="checkbox" class="cfwaf-country-check" value="SV"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'sv.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">El Salvador</div><div class="cfwaf-zone-plan">SV</div></div></div>
					<div class="cfwaf-zone-item" data-cc="GQ"><input type="checkbox" class="cfwaf-country-check" value="GQ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'gq.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Equatorial Guinea</div><div class="cfwaf-zone-plan">GQ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="ER"><input type="checkbox" class="cfwaf-country-check" value="ER"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'er.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Eritrea</div><div class="cfwaf-zone-plan">ER</div></div></div>
					<div class="cfwaf-zone-item" data-cc="EE"><input type="checkbox" class="cfwaf-country-check" value="EE"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ee.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Estonia</div><div class="cfwaf-zone-plan">EE</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SZ"><input type="checkbox" class="cfwaf-country-check" value="SZ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'sz.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Eswatini</div><div class="cfwaf-zone-plan">SZ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="ET"><input type="checkbox" class="cfwaf-country-check" value="ET"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'et.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Ethiopia</div><div class="cfwaf-zone-plan">ET</div></div></div>
					<div class="cfwaf-zone-item" data-cc="FJ"><input type="checkbox" class="cfwaf-country-check" value="FJ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'fj.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Fiji</div><div class="cfwaf-zone-plan">FJ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="FI"><input type="checkbox" class="cfwaf-country-check" value="FI"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'fi.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Finland</div><div class="cfwaf-zone-plan">FI</div></div></div>
					<div class="cfwaf-zone-item" data-cc="FR"><input type="checkbox" class="cfwaf-country-check" value="FR"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'fr.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">France</div><div class="cfwaf-zone-plan">FR</div></div></div>
					<div class="cfwaf-zone-item" data-cc="GA"><input type="checkbox" class="cfwaf-country-check" value="GA"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ga.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Gabon</div><div class="cfwaf-zone-plan">GA</div></div></div>
					<div class="cfwaf-zone-item" data-cc="GM"><input type="checkbox" class="cfwaf-country-check" value="GM"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'gm.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Gambia</div><div class="cfwaf-zone-plan">GM</div></div></div>
					<div class="cfwaf-zone-item" data-cc="GE"><input type="checkbox" class="cfwaf-country-check" value="GE"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ge.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Georgia</div><div class="cfwaf-zone-plan">GE</div></div></div>
					<div class="cfwaf-zone-item" data-cc="DE"><input type="checkbox" class="cfwaf-country-check" value="DE"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'de.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Germany</div><div class="cfwaf-zone-plan">DE</div></div></div>
					<div class="cfwaf-zone-item" data-cc="GH"><input type="checkbox" class="cfwaf-country-check" value="GH"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'gh.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Ghana</div><div class="cfwaf-zone-plan">GH</div></div></div>
					<div class="cfwaf-zone-item" data-cc="GR"><input type="checkbox" class="cfwaf-country-check" value="GR"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'gr.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Greece</div><div class="cfwaf-zone-plan">GR</div></div></div>
					<div class="cfwaf-zone-item" data-cc="GD"><input type="checkbox" class="cfwaf-country-check" value="GD"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'gd.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Grenada</div><div class="cfwaf-zone-plan">GD</div></div></div>
					<div class="cfwaf-zone-item" data-cc="GT"><input type="checkbox" class="cfwaf-country-check" value="GT"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'gt.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Guatemala</div><div class="cfwaf-zone-plan">GT</div></div></div>
					<div class="cfwaf-zone-item" data-cc="GN"><input type="checkbox" class="cfwaf-country-check" value="GN"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'gn.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Guinea</div><div class="cfwaf-zone-plan">GN</div></div></div>
					<div class="cfwaf-zone-item" data-cc="GW"><input type="checkbox" class="cfwaf-country-check" value="GW"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'gw.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Guinea-Bissau</div><div class="cfwaf-zone-plan">GW</div></div></div>
					<div class="cfwaf-zone-item" data-cc="GY"><input type="checkbox" class="cfwaf-country-check" value="GY"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'gy.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Guyana</div><div class="cfwaf-zone-plan">GY</div></div></div>
					<div class="cfwaf-zone-item" data-cc="HT"><input type="checkbox" class="cfwaf-country-check" value="HT"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ht.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Haiti</div><div class="cfwaf-zone-plan">HT</div></div></div>
					<div class="cfwaf-zone-item" data-cc="HN"><input type="checkbox" class="cfwaf-country-check" value="HN"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'hn.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Honduras</div><div class="cfwaf-zone-plan">HN</div></div></div>
					<div class="cfwaf-zone-item" data-cc="HK"><input type="checkbox" class="cfwaf-country-check" value="HK"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'hk.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Hong Kong</div><div class="cfwaf-zone-plan">HK</div></div></div>
					<div class="cfwaf-zone-item" data-cc="HU"><input type="checkbox" class="cfwaf-country-check" value="HU"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'hu.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Hungary</div><div class="cfwaf-zone-plan">HU</div></div></div>
					<div class="cfwaf-zone-item" data-cc="IS"><input type="checkbox" class="cfwaf-country-check" value="IS"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'is.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Iceland</div><div class="cfwaf-zone-plan">IS</div></div></div>
					<div class="cfwaf-zone-item" data-cc="IN"><input type="checkbox" class="cfwaf-country-check" value="IN"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'in.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">India</div><div class="cfwaf-zone-plan">IN</div></div></div>
					<div class="cfwaf-zone-item" data-cc="ID"><input type="checkbox" class="cfwaf-country-check" value="ID"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'id.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Indonesia</div><div class="cfwaf-zone-plan">ID</div></div></div>
					<div class="cfwaf-zone-item" data-cc="IR"><input type="checkbox" class="cfwaf-country-check" value="IR"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ir.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Iran</div><div class="cfwaf-zone-plan">IR</div></div></div>
					<div class="cfwaf-zone-item" data-cc="IQ"><input type="checkbox" class="cfwaf-country-check" value="IQ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'iq.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Iraq</div><div class="cfwaf-zone-plan">IQ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="IE"><input type="checkbox" class="cfwaf-country-check" value="IE"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ie.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Ireland</div><div class="cfwaf-zone-plan">IE</div></div></div>
					<div class="cfwaf-zone-item" data-cc="IL"><input type="checkbox" class="cfwaf-country-check" value="IL"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'il.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Israel</div><div class="cfwaf-zone-plan">IL</div></div></div>
					<div class="cfwaf-zone-item" data-cc="IT"><input type="checkbox" class="cfwaf-country-check" value="IT"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'it.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Italy</div><div class="cfwaf-zone-plan">IT</div></div></div>
					<div class="cfwaf-zone-item" data-cc="JM"><input type="checkbox" class="cfwaf-country-check" value="JM"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'jm.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Jamaica</div><div class="cfwaf-zone-plan">JM</div></div></div>
					<div class="cfwaf-zone-item" data-cc="JP"><input type="checkbox" class="cfwaf-country-check" value="JP"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'jp.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Japan</div><div class="cfwaf-zone-plan">JP</div></div></div>
					<div class="cfwaf-zone-item" data-cc="JO"><input type="checkbox" class="cfwaf-country-check" value="JO"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'jo.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Jordan</div><div class="cfwaf-zone-plan">JO</div></div></div>
					<div class="cfwaf-zone-item" data-cc="KZ"><input type="checkbox" class="cfwaf-country-check" value="KZ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'kz.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Kazakhstan</div><div class="cfwaf-zone-plan">KZ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="KE"><input type="checkbox" class="cfwaf-country-check" value="KE"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ke.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Kenya</div><div class="cfwaf-zone-plan">KE</div></div></div>
					<div class="cfwaf-zone-item" data-cc="KI"><input type="checkbox" class="cfwaf-country-check" value="KI"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ki.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Kiribati</div><div class="cfwaf-zone-plan">KI</div></div></div>
					<div class="cfwaf-zone-item" data-cc="KW"><input type="checkbox" class="cfwaf-country-check" value="KW"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'kw.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Kuwait</div><div class="cfwaf-zone-plan">KW</div></div></div>
					<div class="cfwaf-zone-item" data-cc="KG"><input type="checkbox" class="cfwaf-country-check" value="KG"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'kg.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Kyrgyzstan</div><div class="cfwaf-zone-plan">KG</div></div></div>
					<div class="cfwaf-zone-item" data-cc="LA"><input type="checkbox" class="cfwaf-country-check" value="LA"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'la.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Laos</div><div class="cfwaf-zone-plan">LA</div></div></div>
					<div class="cfwaf-zone-item" data-cc="LV"><input type="checkbox" class="cfwaf-country-check" value="LV"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'lv.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Latvia</div><div class="cfwaf-zone-plan">LV</div></div></div>
					<div class="cfwaf-zone-item" data-cc="LB"><input type="checkbox" class="cfwaf-country-check" value="LB"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'lb.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Lebanon</div><div class="cfwaf-zone-plan">LB</div></div></div>
					<div class="cfwaf-zone-item" data-cc="LS"><input type="checkbox" class="cfwaf-country-check" value="LS"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ls.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Lesotho</div><div class="cfwaf-zone-plan">LS</div></div></div>
					<div class="cfwaf-zone-item" data-cc="LR"><input type="checkbox" class="cfwaf-country-check" value="LR"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'lr.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Liberia</div><div class="cfwaf-zone-plan">LR</div></div></div>
					<div class="cfwaf-zone-item" data-cc="LY"><input type="checkbox" class="cfwaf-country-check" value="LY"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ly.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Libya</div><div class="cfwaf-zone-plan">LY</div></div></div>
					<div class="cfwaf-zone-item" data-cc="LI"><input type="checkbox" class="cfwaf-country-check" value="LI"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'li.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Liechtenstein</div><div class="cfwaf-zone-plan">LI</div></div></div>
					<div class="cfwaf-zone-item" data-cc="LT"><input type="checkbox" class="cfwaf-country-check" value="LT"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'lt.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Lithuania</div><div class="cfwaf-zone-plan">LT</div></div></div>
					<div class="cfwaf-zone-item" data-cc="LU"><input type="checkbox" class="cfwaf-country-check" value="LU"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'lu.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Luxembourg</div><div class="cfwaf-zone-plan">LU</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MG"><input type="checkbox" class="cfwaf-country-check" value="MG"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'mg.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Madagascar</div><div class="cfwaf-zone-plan">MG</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MW"><input type="checkbox" class="cfwaf-country-check" value="MW"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'mw.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Malawi</div><div class="cfwaf-zone-plan">MW</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MY"><input type="checkbox" class="cfwaf-country-check" value="MY"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'my.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Malaysia</div><div class="cfwaf-zone-plan">MY</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MV"><input type="checkbox" class="cfwaf-country-check" value="MV"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'mv.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Maldives</div><div class="cfwaf-zone-plan">MV</div></div></div>
					<div class="cfwaf-zone-item" data-cc="ML"><input type="checkbox" class="cfwaf-country-check" value="ML"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ml.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Mali</div><div class="cfwaf-zone-plan">ML</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MT"><input type="checkbox" class="cfwaf-country-check" value="MT"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'mt.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Malta</div><div class="cfwaf-zone-plan">MT</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MH"><input type="checkbox" class="cfwaf-country-check" value="MH"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'mh.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Marshall Islands</div><div class="cfwaf-zone-plan">MH</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MR"><input type="checkbox" class="cfwaf-country-check" value="MR"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'mr.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Mauritania</div><div class="cfwaf-zone-plan">MR</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MU"><input type="checkbox" class="cfwaf-country-check" value="MU"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'mu.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Mauritius</div><div class="cfwaf-zone-plan">MU</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MX"><input type="checkbox" class="cfwaf-country-check" value="MX"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'mx.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Mexico</div><div class="cfwaf-zone-plan">MX</div></div></div>
					<div class="cfwaf-zone-item" data-cc="FM"><input type="checkbox" class="cfwaf-country-check" value="FM"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'fm.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Micronesia</div><div class="cfwaf-zone-plan">FM</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MD"><input type="checkbox" class="cfwaf-country-check" value="MD"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'md.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Moldova</div><div class="cfwaf-zone-plan">MD</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MC"><input type="checkbox" class="cfwaf-country-check" value="MC"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'mc.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Monaco</div><div class="cfwaf-zone-plan">MC</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MN"><input type="checkbox" class="cfwaf-country-check" value="MN"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'mn.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Mongolia</div><div class="cfwaf-zone-plan">MN</div></div></div>
					<div class="cfwaf-zone-item" data-cc="ME"><input type="checkbox" class="cfwaf-country-check" value="ME"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'me.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Montenegro</div><div class="cfwaf-zone-plan">ME</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MA"><input type="checkbox" class="cfwaf-country-check" value="MA"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ma.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Morocco</div><div class="cfwaf-zone-plan">MA</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MZ"><input type="checkbox" class="cfwaf-country-check" value="MZ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'mz.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Mozambique</div><div class="cfwaf-zone-plan">MZ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MM"><input type="checkbox" class="cfwaf-country-check" value="MM"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'mm.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Myanmar</div><div class="cfwaf-zone-plan">MM</div></div></div>
					<div class="cfwaf-zone-item" data-cc="NA"><input type="checkbox" class="cfwaf-country-check" value="NA"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'na.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Namibia</div><div class="cfwaf-zone-plan">NA</div></div></div>
					<div class="cfwaf-zone-item" data-cc="NR"><input type="checkbox" class="cfwaf-country-check" value="NR"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'nr.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Nauru</div><div class="cfwaf-zone-plan">NR</div></div></div>
					<div class="cfwaf-zone-item" data-cc="NP"><input type="checkbox" class="cfwaf-country-check" value="NP"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'np.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Nepal</div><div class="cfwaf-zone-plan">NP</div></div></div>
					<div class="cfwaf-zone-item" data-cc="NL"><input type="checkbox" class="cfwaf-country-check" value="NL"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'nl.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Netherlands</div><div class="cfwaf-zone-plan">NL</div></div></div>
					<div class="cfwaf-zone-item" data-cc="NZ"><input type="checkbox" class="cfwaf-country-check" value="NZ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'nz.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">New Zealand</div><div class="cfwaf-zone-plan">NZ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="NI"><input type="checkbox" class="cfwaf-country-check" value="NI"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ni.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Nicaragua</div><div class="cfwaf-zone-plan">NI</div></div></div>
					<div class="cfwaf-zone-item" data-cc="NE"><input type="checkbox" class="cfwaf-country-check" value="NE"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ne.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Niger</div><div class="cfwaf-zone-plan">NE</div></div></div>
					<div class="cfwaf-zone-item" data-cc="NG"><input type="checkbox" class="cfwaf-country-check" value="NG"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ng.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Nigeria</div><div class="cfwaf-zone-plan">NG</div></div></div>
					<div class="cfwaf-zone-item" data-cc="KP"><input type="checkbox" class="cfwaf-country-check" value="KP"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'kp.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">North Korea</div><div class="cfwaf-zone-plan">KP</div></div></div>
					<div class="cfwaf-zone-item" data-cc="MK"><input type="checkbox" class="cfwaf-country-check" value="MK"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'mk.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">North Macedonia</div><div class="cfwaf-zone-plan">MK</div></div></div>
					<div class="cfwaf-zone-item" data-cc="NO"><input type="checkbox" class="cfwaf-country-check" value="NO"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'no.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Norway</div><div class="cfwaf-zone-plan">NO</div></div></div>
					<div class="cfwaf-zone-item" data-cc="OM"><input type="checkbox" class="cfwaf-country-check" value="OM"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'om.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Oman</div><div class="cfwaf-zone-plan">OM</div></div></div>
					<div class="cfwaf-zone-item" data-cc="PK"><input type="checkbox" class="cfwaf-country-check" value="PK"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'pk.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Pakistan</div><div class="cfwaf-zone-plan">PK</div></div></div>
					<div class="cfwaf-zone-item" data-cc="PW"><input type="checkbox" class="cfwaf-country-check" value="PW"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'pw.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Palau</div><div class="cfwaf-zone-plan">PW</div></div></div>
					<div class="cfwaf-zone-item" data-cc="PS"><input type="checkbox" class="cfwaf-country-check" value="PS"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ps.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Palestine</div><div class="cfwaf-zone-plan">PS</div></div></div>
					<div class="cfwaf-zone-item" data-cc="PA"><input type="checkbox" class="cfwaf-country-check" value="PA"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'pa.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Panama</div><div class="cfwaf-zone-plan">PA</div></div></div>
					<div class="cfwaf-zone-item" data-cc="PG"><input type="checkbox" class="cfwaf-country-check" value="PG"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'pg.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Papua New Guinea</div><div class="cfwaf-zone-plan">PG</div></div></div>
					<div class="cfwaf-zone-item" data-cc="PY"><input type="checkbox" class="cfwaf-country-check" value="PY"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'py.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Paraguay</div><div class="cfwaf-zone-plan">PY</div></div></div>
					<div class="cfwaf-zone-item" data-cc="PE"><input type="checkbox" class="cfwaf-country-check" value="PE"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'pe.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Peru</div><div class="cfwaf-zone-plan">PE</div></div></div>
					<div class="cfwaf-zone-item" data-cc="PH"><input type="checkbox" class="cfwaf-country-check" value="PH"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ph.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Philippines</div><div class="cfwaf-zone-plan">PH</div></div></div>
					<div class="cfwaf-zone-item" data-cc="PL"><input type="checkbox" class="cfwaf-country-check" value="PL"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'pl.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Poland</div><div class="cfwaf-zone-plan">PL</div></div></div>
					<div class="cfwaf-zone-item" data-cc="PT"><input type="checkbox" class="cfwaf-country-check" value="PT"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'pt.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Portugal</div><div class="cfwaf-zone-plan">PT</div></div></div>
					<div class="cfwaf-zone-item" data-cc="QA"><input type="checkbox" class="cfwaf-country-check" value="QA"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'qa.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Qatar</div><div class="cfwaf-zone-plan">QA</div></div></div>
					<div class="cfwaf-zone-item" data-cc="RO"><input type="checkbox" class="cfwaf-country-check" value="RO"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ro.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Romania</div><div class="cfwaf-zone-plan">RO</div></div></div>
					<div class="cfwaf-zone-item" data-cc="RU"><input type="checkbox" class="cfwaf-country-check" value="RU"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ru.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Russia</div><div class="cfwaf-zone-plan">RU</div></div></div>
					<div class="cfwaf-zone-item" data-cc="RW"><input type="checkbox" class="cfwaf-country-check" value="RW"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'rw.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Rwanda</div><div class="cfwaf-zone-plan">RW</div></div></div>
					<div class="cfwaf-zone-item" data-cc="KN"><input type="checkbox" class="cfwaf-country-check" value="KN"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'kn.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Saint Kitts &amp; Nevis</div><div class="cfwaf-zone-plan">KN</div></div></div>
					<div class="cfwaf-zone-item" data-cc="LC"><input type="checkbox" class="cfwaf-country-check" value="LC"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'lc.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Saint Lucia</div><div class="cfwaf-zone-plan">LC</div></div></div>
					<div class="cfwaf-zone-item" data-cc="VC"><input type="checkbox" class="cfwaf-country-check" value="VC"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'vc.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Saint Vincent</div><div class="cfwaf-zone-plan">VC</div></div></div>
					<div class="cfwaf-zone-item" data-cc="WS"><input type="checkbox" class="cfwaf-country-check" value="WS"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ws.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Samoa</div><div class="cfwaf-zone-plan">WS</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SM"><input type="checkbox" class="cfwaf-country-check" value="SM"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'sm.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">San Marino</div><div class="cfwaf-zone-plan">SM</div></div></div>
					<div class="cfwaf-zone-item" data-cc="ST"><input type="checkbox" class="cfwaf-country-check" value="ST"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'st.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Sao Tome &amp; Principe</div><div class="cfwaf-zone-plan">ST</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SA"><input type="checkbox" class="cfwaf-country-check" value="SA"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'sa.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Saudi Arabia</div><div class="cfwaf-zone-plan">SA</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SN"><input type="checkbox" class="cfwaf-country-check" value="SN"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'sn.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Senegal</div><div class="cfwaf-zone-plan">SN</div></div></div>
					<div class="cfwaf-zone-item" data-cc="RS"><input type="checkbox" class="cfwaf-country-check" value="RS"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'rs.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Serbia</div><div class="cfwaf-zone-plan">RS</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SC"><input type="checkbox" class="cfwaf-country-check" value="SC"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'sc.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Seychelles</div><div class="cfwaf-zone-plan">SC</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SL"><input type="checkbox" class="cfwaf-country-check" value="SL"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'sl.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Sierra Leone</div><div class="cfwaf-zone-plan">SL</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SG"><input type="checkbox" class="cfwaf-country-check" value="SG"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'sg.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Singapore</div><div class="cfwaf-zone-plan">SG</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SK"><input type="checkbox" class="cfwaf-country-check" value="SK"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'sk.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Slovakia</div><div class="cfwaf-zone-plan">SK</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SI"><input type="checkbox" class="cfwaf-country-check" value="SI"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'si.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Slovenia</div><div class="cfwaf-zone-plan">SI</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SB"><input type="checkbox" class="cfwaf-country-check" value="SB"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'sb.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Solomon Islands</div><div class="cfwaf-zone-plan">SB</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SO"><input type="checkbox" class="cfwaf-country-check" value="SO"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'so.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Somalia</div><div class="cfwaf-zone-plan">SO</div></div></div>
					<div class="cfwaf-zone-item" data-cc="ZA"><input type="checkbox" class="cfwaf-country-check" value="ZA"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'za.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">South Africa</div><div class="cfwaf-zone-plan">ZA</div></div></div>
					<div class="cfwaf-zone-item" data-cc="KR"><input type="checkbox" class="cfwaf-country-check" value="KR"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'kr.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">South Korea</div><div class="cfwaf-zone-plan">KR</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SS"><input type="checkbox" class="cfwaf-country-check" value="SS"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ss.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">South Sudan</div><div class="cfwaf-zone-plan">SS</div></div></div>
					<div class="cfwaf-zone-item" data-cc="ES"><input type="checkbox" class="cfwaf-country-check" value="ES"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'es.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Spain</div><div class="cfwaf-zone-plan">ES</div></div></div>
					<div class="cfwaf-zone-item" data-cc="LK"><input type="checkbox" class="cfwaf-country-check" value="LK"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'lk.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Sri Lanka</div><div class="cfwaf-zone-plan">LK</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SD"><input type="checkbox" class="cfwaf-country-check" value="SD"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'sd.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Sudan</div><div class="cfwaf-zone-plan">SD</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SR"><input type="checkbox" class="cfwaf-country-check" value="SR"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'sr.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Suriname</div><div class="cfwaf-zone-plan">SR</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SE"><input type="checkbox" class="cfwaf-country-check" value="SE"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'se.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Sweden</div><div class="cfwaf-zone-plan">SE</div></div></div>
					<div class="cfwaf-zone-item" data-cc="CH"><input type="checkbox" class="cfwaf-country-check" value="CH"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ch.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Switzerland</div><div class="cfwaf-zone-plan">CH</div></div></div>
					<div class="cfwaf-zone-item" data-cc="SY"><input type="checkbox" class="cfwaf-country-check" value="SY"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'sy.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Syria</div><div class="cfwaf-zone-plan">SY</div></div></div>
					<div class="cfwaf-zone-item" data-cc="TW"><input type="checkbox" class="cfwaf-country-check" value="TW"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'tw.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Taiwan</div><div class="cfwaf-zone-plan">TW</div></div></div>
					<div class="cfwaf-zone-item" data-cc="TJ"><input type="checkbox" class="cfwaf-country-check" value="TJ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'tj.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Tajikistan</div><div class="cfwaf-zone-plan">TJ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="TZ"><input type="checkbox" class="cfwaf-country-check" value="TZ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'tz.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Tanzania</div><div class="cfwaf-zone-plan">TZ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="TH"><input type="checkbox" class="cfwaf-country-check" value="TH"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'th.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Thailand</div><div class="cfwaf-zone-plan">TH</div></div></div>
					<div class="cfwaf-zone-item" data-cc="TL"><input type="checkbox" class="cfwaf-country-check" value="TL"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'tl.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Timor-Leste</div><div class="cfwaf-zone-plan">TL</div></div></div>
					<div class="cfwaf-zone-item" data-cc="TG"><input type="checkbox" class="cfwaf-country-check" value="TG"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'tg.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Togo</div><div class="cfwaf-zone-plan">TG</div></div></div>
					<div class="cfwaf-zone-item" data-cc="TO"><input type="checkbox" class="cfwaf-country-check" value="TO"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'to.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Tonga</div><div class="cfwaf-zone-plan">TO</div></div></div>
					<div class="cfwaf-zone-item" data-cc="TT"><input type="checkbox" class="cfwaf-country-check" value="TT"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'tt.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Trinidad &amp; Tobago</div><div class="cfwaf-zone-plan">TT</div></div></div>
					<div class="cfwaf-zone-item" data-cc="TN"><input type="checkbox" class="cfwaf-country-check" value="TN"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'tn.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Tunisia</div><div class="cfwaf-zone-plan">TN</div></div></div>
					<div class="cfwaf-zone-item" data-cc="TR"><input type="checkbox" class="cfwaf-country-check" value="TR"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'tr.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Turkey</div><div class="cfwaf-zone-plan">TR</div></div></div>
					<div class="cfwaf-zone-item" data-cc="TM"><input type="checkbox" class="cfwaf-country-check" value="TM"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'tm.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Turkmenistan</div><div class="cfwaf-zone-plan">TM</div></div></div>
					<div class="cfwaf-zone-item" data-cc="TV"><input type="checkbox" class="cfwaf-country-check" value="TV"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'tv.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Tuvalu</div><div class="cfwaf-zone-plan">TV</div></div></div>
					<div class="cfwaf-zone-item" data-cc="UG"><input type="checkbox" class="cfwaf-country-check" value="UG"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ug.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Uganda</div><div class="cfwaf-zone-plan">UG</div></div></div>
					<div class="cfwaf-zone-item" data-cc="UA"><input type="checkbox" class="cfwaf-country-check" value="UA"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ua.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Ukraine</div><div class="cfwaf-zone-plan">UA</div></div></div>
					<div class="cfwaf-zone-item" data-cc="AE"><input type="checkbox" class="cfwaf-country-check" value="AE"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ae.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">United Arab Emirates</div><div class="cfwaf-zone-plan">AE</div></div></div>
					<div class="cfwaf-zone-item" data-cc="GB"><input type="checkbox" class="cfwaf-country-check" value="GB"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'gb.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">United Kingdom</div><div class="cfwaf-zone-plan">GB</div></div></div>
					<div class="cfwaf-zone-item" data-cc="US"><input type="checkbox" class="cfwaf-country-check" value="US"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'us.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">United States</div><div class="cfwaf-zone-plan">US</div></div></div>
					<div class="cfwaf-zone-item" data-cc="UY"><input type="checkbox" class="cfwaf-country-check" value="UY"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'uy.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Uruguay</div><div class="cfwaf-zone-plan">UY</div></div></div>
					<div class="cfwaf-zone-item" data-cc="UZ"><input type="checkbox" class="cfwaf-country-check" value="UZ"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'uz.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Uzbekistan</div><div class="cfwaf-zone-plan">UZ</div></div></div>
					<div class="cfwaf-zone-item" data-cc="VU"><input type="checkbox" class="cfwaf-country-check" value="VU"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'vu.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Vanuatu</div><div class="cfwaf-zone-plan">VU</div></div></div>
					<div class="cfwaf-zone-item" data-cc="VE"><input type="checkbox" class="cfwaf-country-check" value="VE"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 've.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Venezuela</div><div class="cfwaf-zone-plan">VE</div></div></div>
					<div class="cfwaf-zone-item" data-cc="VN"><input type="checkbox" class="cfwaf-country-check" value="VN"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'vn.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Vietnam</div><div class="cfwaf-zone-plan">VN</div></div></div>
					<div class="cfwaf-zone-item" data-cc="YE"><input type="checkbox" class="cfwaf-country-check" value="YE"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'ye.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Yemen</div><div class="cfwaf-zone-plan">YE</div></div></div>
					<div class="cfwaf-zone-item" data-cc="ZM"><input type="checkbox" class="cfwaf-country-check" value="ZM"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'zm.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Zambia</div><div class="cfwaf-zone-plan">ZM</div></div></div>
					<div class="cfwaf-zone-item" data-cc="ZW"><input type="checkbox" class="cfwaf-country-check" value="ZW"><img class="wmfc-flag" src="<?php echo esc_url( $wmfc_flag_url . 'zw.png' ); ?>" width="20" height="15" alt="" loading="lazy" decoding="async"><div><div class="cfwaf-zone-name">Zimbabwe</div><div class="cfwaf-zone-plan">ZW</div></div></div>
					<div id="cfwaf-country-empty" style="display:none;grid-column:1/-1;text-align:center;padding:24px;color:#6b7280;font-size:13px;">No countries match your search.</div>
				</div>

			</div><!-- /cfwaf-country-panel -->

			<!-- RULE 5 -->
			<div class="cfwaf-rule-card">
				<div class="cfwaf-rule-header">
					<div class="cfwaf-rule-info">
						<span class="cfwaf-rule-num cfwaf-num-challenge">5</span>
						<div>
							<h3>Challenge VPN Connections &amp; wp-login</h3>
							<p>Managed challenge for known VPN providers and the WordPress login page.</p>
						</div>
					</div>
					<div class="cfwaf-rule-controls">
						<span class="cfwaf-action-badge cfwaf-badge-challenge">CHALLENGE</span>
						<label class="cfwaf-toggle"><input type="checkbox" data-setting="rule5.enabled"><span></span></label>
					</div>
				</div>
				<div class="cfwaf-rule-body">

					<div class="cfwaf-section">
						<h4>VPN Providers</h4>
						<label class="cfwaf-check-label cfwaf-select-all-label">
							<input type="checkbox" data-setting="rule5.challenge_all_vpn" id="cfwaf-vpn-all">
							<strong>Challenge All VPN Connections</strong>: apply a managed challenge to all known VPN providers below
						</label>
						<div class="cfwaf-checkbox-grid" style="margin-top:10px">
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule5.challenge_nordvpn" class="cfwaf-vpn-check"> NordVPN</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule5.challenge_expressvpn" class="cfwaf-vpn-check"> ExpressVPN</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule5.challenge_purevpn" class="cfwaf-vpn-check"> PureVPN</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule5.challenge_surfshark" class="cfwaf-vpn-check"> Surfshark</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule5.challenge_ipvanish" class="cfwaf-vpn-check"> IPVanish</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule5.challenge_quadranet" class="cfwaf-vpn-check"> QuadraNet</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule5.challenge_ovhfr" class="cfwaf-vpn-check"> OVH France</label>
					<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule5.challenge_internetutils" class="cfwaf-vpn-check"> Internet Utilities</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule5.challenge_mullvad" class="cfwaf-vpn-check"> Mullvad VPN</label>
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule5.challenge_privlayer" class="cfwaf-vpn-check"> Private Layer</label>
						</div>
					</div>

					<div class="cfwaf-section">
						<h4>Protected Paths</h4>
						<div class="cfwaf-checkbox-grid">
							<label class="cfwaf-check-label"><input type="checkbox" data-setting="rule5.challenge_wplogin"> WordPress Login (wp-login.php)</label>
						</div>
					</div>

				</div>
			</div>

			<!-- Bottom action bar -->
			<div class="cfwaf-bottom-bar">
				<div class="cfwaf-bottom-left">
					<button class="cfwaf-btn cfwaf-btn-save" id="cfwaf-save-settings">
						<span class="dashicons dashicons-saved"></span> Save Settings
					</button>
					<button class="cfwaf-btn cfwaf-btn-reset" id="cfwaf-reset-settings">
						<span class="dashicons dashicons-image-rotate"></span> Reset All Settings to Default
					</button>
					<button class="cfwaf-btn cfwaf-btn-export" id="cfwaf-export-settings">
						<span class="dashicons dashicons-download"></span> Export Settings
					</button>
					<label class="cfwaf-btn cfwaf-btn-import" id="cfwaf-import-label">
						<span class="dashicons dashicons-upload"></span> Import Settings
						<input type="file" id="cfwaf-import-file" accept=".json" style="display:none">
					</label>
				</div>
				<button class="cfwaf-btn cfwaf-btn-deploy" id="cfwaf-toggle-deploy">
					<span class="dashicons dashicons-upload"></span> Deploy Rules to Your Sites
				</button>
			</div>

			<!-- Inline deploy zone picker -->
			<div class="cfwaf-deploy-panel" id="cfwaf-deploy-panel" style="display:none">
				<div class="cfwaf-deploy-panel-header">
					<h3><span class="dashicons dashicons-upload"></span> Select Sites to Deploy To</h3>
					<button class="cfwaf-btn cfwaf-btn-ghost-dark" id="cfwaf-deploy-close"><?php WMFC_Icons::render( 'x' ); ?> Cancel</button>
				</div>

				<div id="cfwaf-deploy-loading" class="cfwaf-loading-state">
					<span class="cfwaf-spinner"></span> Loading your Cloudflare zones&hellip;
				</div>

				<div id="cfwaf-deploy-ready" style="display:none">
					<!-- Zone check: which zones need a deploy -->
					<div class="cfwaf-rule-check" id="cfwaf-rule-check">
						<div class="cfwaf-rule-check__bar">
							<button type="button" class="cfwaf-btn cfwaf-btn-sm cfwaf-rule-check__run" id="cfwaf-check-sites"><?php WMFC_Icons::render( 'refresh' ); ?> Check zones</button>
							<span class="cfwaf-rule-check__status" id="cfwaf-check-status" role="status">Compare the rules on each zone with the settings on this screen to find the zones that need a deploy.</span>
							<button type="button" class="cfwaf-btn cfwaf-btn-sm" id="cfwaf-select-outdated" hidden></button>
						</div>
						<div class="cfwaf-rule-check__list" id="cfwaf-check-list" hidden></div>
					</div>
					<!-- Recent deploys that can be undone -->
					<div class="cfwaf-undo-recent" id="cfwaf-undo-recent" hidden></div>
					<div class="cfwaf-deploy-toolbar">
						<label class="cfwaf-check-label cfwaf-select-all-label">
							<input type="checkbox" id="cfwaf-select-all-zones"> <strong>Select All Zones</strong>
						</label>
						<input type="search" id="cfwaf-zone-search" class="cfwaf-input cfwaf-search-input" placeholder="Filter zones&hellip;">
					</div>
					<div class="cfwaf-zones-grid" id="cfwaf-zones-grid"></div>
					<div class="cfwaf-deploy-rules-summary" id="cfwaf-deploy-summary"></div>
					<div class="cfwaf-deploy-mode">
						<p class="cfwaf-hint">The five rules are placed first in each zone&rsquo;s custom rules, so Rule 1 runs before anything else. Custom rules you created in Cloudflare are kept after them. Earlier copies of these rules are replaced.</p>
						<label class="cfwaf-check-label">
							<input type="checkbox" id="cfwaf-replace-all">
							<span><strong>Replace all custom rules in the zone</strong><span class="cfwaf-check-desc">Deletes the zone&rsquo;s other custom rules. Use it when a Free zone has no room: the Free plan allows five custom rules in total.</span></span>
						</label>
					</div>
					<div class="cfwaf-preview" id="cfwaf-preview" hidden></div>
					<div id="cfwaf-deploy-results"></div>
					<div class="cfwaf-deploy-footer">
						<p class="cfwaf-deploy-save-reminder"><?php WMFC_Icons::render( 'alert' ); ?> The deploy uses the settings on this screen, saved or not.</p>
						<div class="cfwaf-deploy-buttons">
							<button type="button" class="cfwaf-btn cfwaf-btn-large cfwaf-btn-preview" id="cfwaf-preview-deploy" disabled>
								<?php WMFC_Icons::render( 'eye' ); ?> Preview changes
							</button>
							<button class="cfwaf-btn cfwaf-btn-deploy cfwaf-btn-large" id="cfwaf-confirm-deploy" disabled>
								<span class="dashicons dashicons-upload"></span> Deploy to Selected Zones
							</button>
						</div>
					</div>
				</div>

				<div id="cfwaf-deploy-no-creds" style="display:none">
					<div class="cfwaf-zone-load-error">
						<strong>No Cloudflare account connected.</strong><br>
						Add a Cloudflare account in the <strong>Accounts</strong> section at the top of this page before deploying. You'll need either an API Token (recommended) or your Global API Key and account email.
					</div>
				</div>
			</div>

		</div><!-- /tab-rules -->

		<!-- TAB: Rule Details -->
		<div class="cfwaf-tab-content" id="cfwaf-tab-details">

			<!-- Rule 1 Details -->
			<div class="cfwaf-detail-card">
				<div class="cfwaf-detail-header" data-detail="r1">
					<div class="cfwaf-detail-title">
						<span class="cfwaf-rule-num cfwaf-num-skip">1</span>
						<div>
							<strong>Allow Good Bots</strong>
							<span class="cfwaf-action-badge cfwaf-badge-skip">SKIP</span>
						</div>
					</div>
					<span class="cfwaf-detail-chevron dashicons dashicons-arrow-down-alt2"></span>
				</div>
				<div class="cfwaf-detail-body" id="cfwaf-detail-r1">
					<div class="cfwaf-detail-grid">
						<div class="cfwaf-detail-col">
							<h4><span class="dashicons dashicons-flag"></span> Purpose</h4>
							<p>This rule lets Cloudflare verified bots, services with a published IP list, Let&rsquo;s Encrypt checks, this site&rsquo;s own servers and Apple Messages link previews pass the later custom rules. It must be Rule #1 so this traffic is let through before any blocking or challenge rule runs.</p>

							<h4><span class="dashicons dashicons-yes-alt"></span> Key Benefits</h4>
							<ul>
								<li>Keeps search engines and other verified bots from being challenged</li>
								<li>Allows monitoring and backup services that publish an IP list</li>
								<li>Leaves managed rules in place, including Cloudflare&rsquo;s emergency CVE patches</li>
								<li>Gives cron and cache-preload traffic from your own servers a place to be entered per site</li>
							</ul>
						</div>
						<div class="cfwaf-detail-col">
							<h4><span class="dashicons dashicons-warning"></span> Important Considerations</h4>
							<ul>
								<li>The Skip action is configured automatically when you deploy</li>
								<li>Managed rules are intentionally not skipped</li>
								<li>Services are matched by IP address, not user agent, because a user agent is easy to fake. FlyingPress and Apple Messages previews are the only user agent matches, and only for GET requests</li>
								<li>The expression must stay under 4,096 characters. The Expressions tab shows the count</li>
							</ul>

							<h4><span class="dashicons dashicons-lightbulb"></span> Recommendation</h4>
							<p>Leave &ldquo;Allow every Cloudflare verified bot&rdquo; on. Turn on a service IP list when that service is not verified, or when another rule would challenge its network. Put this site&rsquo;s server addresses in Your server IPs.</p>
						</div>
					</div>
				</div>
			</div>

			<!-- Rule 2 Details -->
			<div class="cfwaf-detail-card">
				<div class="cfwaf-detail-header" data-detail="r2">
					<div class="cfwaf-detail-title">
						<span class="cfwaf-rule-num cfwaf-num-block">2</span>
						<div>
							<strong>Block Aggressive Crawlers &amp; WordPress Paths</strong>
							<span class="cfwaf-action-badge cfwaf-badge-block">BLOCK</span>
						</div>
					</div>
					<span class="cfwaf-detail-chevron dashicons dashicons-arrow-down-alt2"></span>
				</div>
				<div class="cfwaf-detail-body" id="cfwaf-detail-r2">
					<div class="cfwaf-detail-grid">
						<div class="cfwaf-detail-col">
							<h4><span class="dashicons dashicons-flag"></span> Purpose</h4>
							<p>This rule targets bots that consume excessive resources or crawl your site too aggressively, and protects sensitive WordPress paths from unauthorized access. It uses User-Agent matching and URI pattern detection to identify bad actors.</p>

							<h4><span class="dashicons dashicons-yes-alt"></span> Key Benefits</h4>
							<ul>
								<li>Reduces server load from aggressive crawlers that don&rsquo;t respect crawl limits</li>
								<li>Prevents bandwidth consumption from unauthorized SEO tools</li>
								<li>Blocks common penetration testing tools (Nikto, SQLMap, Masscan, Nmap) and curl scripts</li>
								<li>Protects sensitive WordPress paths (xmlrpc, wp-config, wp-json, install.php)</li>
								<li>Hides WordPress version info by blocking readme.html and license.txt</li>
								<li>Blocks probes for exposed files (.env, .git, composer files, debug.log, phpunit, server-status)</li>
								<li>Prevents XML-RPC amplification attacks and brute force attempts</li>
							</ul>
						</div>
						<div class="cfwaf-detail-col">
							<h4><span class="dashicons dashicons-warning"></span> Important Considerations</h4>
							<ul>
								<li>Verified bots such as Ahrefs, SEMrush, Yandex, Sogou and Baidu are skipped by Rule 1 before this rule runs. To block one, turn off &ldquo;Allow every Cloudflare verified bot&rdquo; and its category in Rule 1</li>
								<li>If you use the WordPress REST API (wp-json), don&rsquo;t enable that path protection</li>
								<li>Some WordPress plugins or mobile apps may require XML-RPC access</li>
								<li>If the site is an API or webhook host that people call with curl, list those hostnames under &ldquo;Except these hostnames&rdquo; or turn off curl blocking</li>
								<li>Monitor your Event logs after implementing, as some legitimate bots may be caught</li>
							</ul>

							<h4><span class="dashicons dashicons-lightbulb"></span> Recommendation</h4>
							<p>Start with blocking generic unverified crawlers and bots first. For WordPress paths, enable xmlrpc and wlwmanifest blocking by default, and only enable wp-json blocking if you don&rsquo;t use the REST API. Exploit URI patterns are configured in Rule 3.</p>
						</div>
					</div>
				</div>
			</div>

			<!-- Rule 3 Details -->
			<div class="cfwaf-detail-card">
				<div class="cfwaf-detail-header" data-detail="r3">
					<div class="cfwaf-detail-title">
						<span class="cfwaf-rule-num cfwaf-num-block">3</span>
						<div>
							<strong>Block or Challenge Web Hosts / TOR &amp; Exploit URIs</strong>
							<span class="cfwaf-action-badge cfwaf-badge-block">BLOCK</span>
						</div>
					</div>
					<span class="cfwaf-detail-chevron dashicons dashicons-arrow-down-alt2"></span>
				</div>
				<div class="cfwaf-detail-body" id="cfwaf-detail-r3">
					<div class="cfwaf-detail-grid">
						<div class="cfwaf-detail-col">
							<h4><span class="dashicons dashicons-flag"></span> Purpose</h4>
							<p>This rule manages traffic from common web hosting providers and TOR exit nodes, which are frequent sources of automated attacks, and blocks exploit-style URI and query patterns from any source.</p>

							<h4><span class="dashicons dashicons-yes-alt"></span> Key Benefits</h4>
							<ul>
								<li>Blocks or challenges automated attacks from web hosting providers where malicious scripts often run</li>
								<li>Always blocks three hosting networks known for WordPress exploit and secrets-scanning traffic, even when the main host list is off</li>
								<li>Prevents TOR-based attacks while optionally allowing legitimate TOR users</li>
								<li>Blocks path traversal, SQL injection, legacy CGI paths, other CMSs&rsquo; login probes and XSS patterns site-wide</li>
								<li>Reduces fraudulent transactions and spam registrations</li>
								<li>Helps prevent credential stuffing attacks</li>
								<li>Flexible: Block for maximum security or Managed Challenge for legitimate proxy users</li>
							</ul>
						</div>
						<div class="cfwaf-detail-col">
							<h4><span class="dashicons dashicons-warning"></span> Important Considerations</h4>
							<ul>
								<li>Some legitimate visitors may use TOR for privacy reasons</li>
								<li>Corporate traffic sometimes routes through cloud providers or proxies</li>
								<li>External services you use may be hosted on blocked ASNs. Allowlist them in Rule #1 with their published IPs</li>
								<li>Monitor WAF events after deployment to check for false positives</li>
							</ul>

							<h4><span class="dashicons dashicons-lightbulb"></span> Recommendation</h4>
							<p>Start with the Block action for maximum security. If you see false positives or need to allow legitimate proxy connections, switch to Managed Challenge: it still stops automated attacks while letting real people through after a quick challenge.</p>
						</div>
					</div>
				</div>
			</div>

			<!-- Rule 4 Details -->
			<div class="cfwaf-detail-card">
				<div class="cfwaf-detail-header" data-detail="r4">
					<div class="cfwaf-detail-title">
						<span class="cfwaf-rule-num cfwaf-num-challenge">4</span>
						<div>
							<strong>Challenge Large Providers / Country</strong>
							<span class="cfwaf-action-badge cfwaf-badge-challenge">CHALLENGE</span>
						</div>
					</div>
					<span class="cfwaf-detail-chevron dashicons dashicons-arrow-down-alt2"></span>
				</div>
				<div class="cfwaf-detail-body" id="cfwaf-detail-r4">
					<div class="cfwaf-detail-grid">
						<div class="cfwaf-detail-col">
							<h4><span class="dashicons dashicons-flag"></span> Purpose</h4>
							<p>This rule adds security by challenging traffic from cloud provider IP ranges (AWS, Google Cloud, Azure) where many automated attacks originate, and optionally challenges visitors from outside your target country audience.</p>

							<h4><span class="dashicons dashicons-yes-alt"></span> Key Benefits</h4>
							<ul>
								<li>Reduces automated attacks that often originate from cloud providers</li>
								<li>Helps prevent credential stuffing and brute force attempts</li>
								<li>Can limit spam and bot registrations from contact forms</li>
								<li>Adds geographic protection if your site only serves specific countries</li>
								<li>Uses Managed Challenge, so legitimate visitors pass through transparently</li>
							</ul>
						</div>
						<div class="cfwaf-detail-col">
							<h4><span class="dashicons dashicons-warning"></span> Important Considerations</h4>
							<ul>
								<li>If you target a multi-national audience, leave the country option unchecked</li>
								<li>Corporate traffic and remote workers sometimes route through cloud providers</li>
								<li>API integrations with third-party services might be affected if they use these ASNs</li>
								<li>The country picker is always accessible below the Rule 4 card when the option is enabled</li>
							</ul>

							<h4><span class="dashicons dashicons-lightbulb"></span> Recommendation</h4>
							<p>Managed Challenge is barely invasive to humans but very effective against bots. Check all cloud provider options to start. Only enable the country restriction if your site serves a specific geographic audience.</p>
						</div>
					</div>
				</div>
			</div>

			<!-- Rule 5 Details -->
			<div class="cfwaf-detail-card">
				<div class="cfwaf-detail-header" data-detail="r5">
					<div class="cfwaf-detail-title">
						<span class="cfwaf-rule-num cfwaf-num-challenge">5</span>
						<div>
							<strong>Challenge VPN Connections &amp; wp-login</strong>
							<span class="cfwaf-action-badge cfwaf-badge-challenge">CHALLENGE</span>
						</div>
					</div>
					<span class="cfwaf-detail-chevron dashicons dashicons-arrow-down-alt2"></span>
				</div>
				<div class="cfwaf-detail-body" id="cfwaf-detail-r5">
					<div class="cfwaf-detail-grid">
						<div class="cfwaf-detail-col">
							<h4><span class="dashicons dashicons-flag"></span> Purpose</h4>
							<p>This rule protects WordPress login paths from unauthorized access and adds security against connections coming through VPN providers, which are frequently used for manual and automated attacks against WordPress sites.</p>

							<h4><span class="dashicons dashicons-yes-alt"></span> Key Benefits</h4>
							<ul>
								<li>Prevents most brute force attacks and credential stuffing on wp-login.php</li>
								<li>Blocks automated attacks targeting WordPress vulnerabilities</li>
								<li>Adds security against attacks originating from VPN services</li>
								<li>The Managed Challenge is transparent to real humans but stops automated scripts</li>
							</ul>
						</div>
						<div class="cfwaf-detail-col">
							<h4><span class="dashicons dashicons-warning"></span> Important Considerations</h4>
							<ul>
								<li>Legitimate visitors may use VPNs, so monitor the Challenge Solve Rate (low CSR = good)</li>
								<li>For higher security, consider using a Cloudflare Configuration Rule to set &ldquo;I&rsquo;m Under Attack&rdquo; mode on wp-login.php</li>
								<li>For the highest security, use Cloudflare Access to protect wp-login.php and wp-admin instead</li>
							</ul>

							<h4><span class="dashicons dashicons-lightbulb"></span> Recommendation</h4>
							<p>Enable wp-login.php protection and select all VPN providers. This is one of the most impactful rules for WordPress security and won&rsquo;t noticeably disrupt legitimate users.</p>
						</div>
					</div>
				</div>
			</div>

		</div><!-- /tab-details -->

		<!-- TAB: Preview Expressions -->
		<div class="cfwaf-tab-content" id="cfwaf-tab-expressions">
			<div class="cfwaf-card">
				<div class="cfwaf-card-header">
					<h2>Generated Rule Expressions</h2>
					<button class="cfwaf-btn cfwaf-btn-ghost-dark" id="cfwaf-refresh-preview">
						<span class="dashicons dashicons-update"></span> Refresh
					</button>
				</div>
				<div class="cfwaf-card-body" id="cfwaf-expressions-container">
					<p class="cfwaf-hint">Click Refresh to generate expressions from your current settings.</p>
				</div>
			</div>
		</div>

		<!-- TAB: View Zone Rules -->
		<div class="cfwaf-tab-content" id="cfwaf-tab-zones">
			<div class="cfwaf-card">
				<div class="cfwaf-card-header">
					<h2>Live Zone WAF Rules</h2>
				</div>
				<div class="cfwaf-card-body">
					<div class="cfwaf-zone-inspect-row">
						<select id="cfwaf-zone-inspect" class="cfwaf-input" style="flex:1">
							<option value="">-- Select a zone to inspect --</option>
						</select>
						<button class="cfwaf-btn cfwaf-btn-ghost-dark" id="cfwaf-inspect-zone">
							<span class="dashicons dashicons-search"></span> Load Rules
						</button>
					</div>
					<div id="cfwaf-zone-rules-output"></div>
				</div>
			</div>
		</div>

		<!-- Credits -->
		<div class="cfwaf-credits">
			<div class="cfwaf-credits-inner">
				<div class="cfwaf-credits-col">
					<h4>Additional Resources</h4>
					<ul>
						<li><a href="<?php echo esc_url( WMFC_Admin::cf_url( 'custom-rules' ) ); ?>" target="_blank">Custom Rules Documentation</a></li>
						<li><a href="<?php echo esc_url( WMFC_Admin::cf_url( 'rules-language' ) ); ?>" target="_blank">Rules Language Reference</a></li>
						<li><a href="<?php echo esc_url( WMFC_Admin::cf_url( 'verified-bots' ) ); ?>" target="_blank">Verified Bot Categories</a></li>
						<li><a href="<?php echo esc_url( WMFC_Admin::cf_url( 'radar-bots' ) ); ?>" target="_blank">Cloudflare Radar &amp; Verified Bots</a></li>
						<li><a href="https://github.com/jaimealnassim/wpwafmanager" target="_blank">Plugin on GitHub</a></li>
					</ul>
				</div>
				<div class="cfwaf-credits-col">
					<h4>Credits</h4>
					<ul>
						<li><a href="https://webagencyhero.com/" target="_blank"><strong>WebAgencyHero</strong></a>: Troy Glancy, for creating the original &ldquo;5 Cloudflare WAF rules&rdquo; that formed the foundation of this tool.</li>
						<li><strong>URSA6</strong>: Michael Bourne, for building <a href="https://wafrules.com" target="_blank">wafrules.com</a> and making broad changes and security adjustments to the rules.</li>
						<li><a href="https://www.nahnuplugins.com" target="_blank"><strong>Nahnu Plugins</strong></a>: plugin development, UI enhancements, country picker, and one-click API deployment.</li>
					</ul>
				</div>
				<div class="cfwaf-credits-disclaimer">
					<strong>Trademark Notice:</strong> Cloudflare is a registered trademark of Cloudflare, Inc. This plugin is not affiliated with, endorsed by, or sponsored by Cloudflare, Inc. in any way.<br><br>
					<strong>Disclaimer:</strong> This plugin is provided &ldquo;as is&rdquo; without warranty of any kind, express or implied, including but not limited to warranties of merchantability, fitness for a particular purpose, or non-infringement. The creators and contributors are not responsible for any damage, data loss, security incidents, or other issues arising from the installation, configuration, or use of this plugin or the WAF rules it deploys. WAF rules interact directly with your live Cloudflare configuration. Always test thoroughly in a staging environment before applying to production. Monitor your Cloudflare Security Events log closely after deployment and watch for false positives. By using this plugin you accept full responsibility for your Cloudflare WAF configuration.
				</div>
			</div>
		</div>

	</div><!-- /cfwaf-body -->
</div><!-- /cfwaf-wrap -->
