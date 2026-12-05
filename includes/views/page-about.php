<?php defined( 'ABSPATH' ) || exit; ?>

<div class="wpwaf-about-wrap">

	<!-- Hero -->
	<div class="wpwaf-about-hero">
		<div class="wpwaf-about-hero-left">
			<span class="wpwaf-about-hero-icon"><?php WMFC_Icons::render_about( 'shield', 48 ); ?></span>
			<div>
				<h1 class="wpwaf-about-hero-title">
					WAF Manager for Cloudflare
					<span class="wpwaf-about-badge">v<?php echo esc_html( WMFC_VERSION ); ?></span>
				</h1>
				<p class="wpwaf-about-hero-sub">Visual Cloudflare WAF rule builder, right in your WordPress admin</p>
			</div>
		</div>
		<div class="wpwaf-about-cta">
			<a href="https://www.wpwafmanager.com" target="_blank" rel="noopener" class="wpwaf-about-btn wpwaf-about-btn-primary">
				<?php WMFC_Icons::render_about( 'globe', 16 ); ?> wpwafmanager.com
			</a>
			<a href="https://github.com/jaimealnassim/wpwafmanager" target="_blank" rel="noopener" class="wpwaf-about-btn wpwaf-about-btn-secondary">
				<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg>
				GitHub
			</a>
		</div>
	</div>

	<!-- Feature grid -->
	<div class="wpwaf-about-features">
		<div class="wpwaf-about-feature">
			<span class="wpwaf-about-feature-icon"><?php WMFC_Icons::render_about( 'shield' ); ?></span>
			<div class="wpwaf-about-feature-title">WAF Rules Builder</div>
			<div class="wpwaf-about-feature-desc">Deploy 5 battle-tested security rules to any Cloudflare zone in one click. No expression language required.</div>
		</div>
	</div>

	<!-- Two columns: About + Get updates -->
	<div class="wpwaf-about-cols">

		<div class="wpwaf-about-card">
			<h2><?php WMFC_Icons::render_about( 'unlock', 18 ); ?> Free &amp; Open Source</h2>
			<p>WAF Manager for Cloudflare is <strong>free and open-source</strong>, licensed under GPL-2.0. The WAF Rules Builder you see here is available at no cost, forever.</p>
			<p>Deploy five battle-tested Cloudflare WAF rules to any zone in one click. No Cloudflare dashboard or expression language required.</p>
		</div>

		<div class="wpwaf-about-card" style="border-color:#fcd9c0;background:#fffaf7;">
			<h2><?php WMFC_Icons::render_about( 'star', 18 ); ?> Get the full WP WAF Manager</h2>
			<p>The full <strong>WP WAF Manager</strong> adds a complete Cloudflare toolkit on top of the WAF Rules Builder: DNS manager, zone analytics, zone controls &amp; cache purge, bot control, SSL monitoring, alerts &amp; health checks, Turnstile widget management, Page Rules migration, IP access rules, security events, email routing, white-label client reports, and multi-account support.</p>
			<p>Get it <strong>free on GitHub</strong>, or at <a href="https://www.wpwafmanager.com" target="_blank" rel="noopener" style="color:#FF6A00;font-weight:600;">wpwafmanager.com</a> for <strong>automatic updates</strong> and <strong>priority support</strong>.</p>
			<p style="font-size:12px;color:#9ca3af;margin-top:4px;">The full version is fully compatible with this WordPress.org build and runs on the same site.</p>
			<div class="wpwaf-about-cta">
				<a href="https://www.wpwafmanager.com" target="_blank" rel="noopener" class="wpwaf-about-btn wpwaf-about-btn-primary">
					Get WP WAF Manager →
				</a>
				<a href="https://github.com/jaimealnassim/wpwafmanager" target="_blank" rel="noopener" class="wpwaf-about-btn wpwaf-about-btn-secondary">
					<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg>
					Free on GitHub
				</a>
			</div>
		</div>

	</div>

	<!-- This build vs full version -->
	<div class="wpwaf-about-compare">
		<table>
			<thead>
				<tr>
					<th style="width:60%;">Feature</th>
					<th>This build</th>
					<th class="col-pro">Full version</th>
				</tr>
			</thead>
			<tbody>
				<?php
				$wmfc_rows = [
					[ 'WAF Rules Builder (5 rules)',   true,  true ],
					[ 'Check zones, Preview & Undo',   true,  true ],
					[ 'Rule Profiles',                 false, true ],
					[ 'Daily rule check & email',      false, true ],
					[ 'Deploy history',                false, true ],
					[ 'AI & MCP abilities',            false, true ],
					[ 'DNS Manager',                   false, true ],
					[ 'Zone Analytics',                false, true ],
					[ 'Zone Controls & Cache Purge',   false, true ],
					[ 'Bot Control',                   false, true ],
					[ 'SSL & Insights',                false, true ],
					[ 'Alerts & Health Checks',        false, true ],
					[ 'Turnstile Widgets',             false, true ],
					[ 'Page Rules Migration',          false, true ],
					[ 'IP Access Rules',               false, true ],
					[ 'Security Events',               false, true ],
					[ 'Email Routing',                 false, true ],
					[ 'Client Reports',                false, true ],
					[ 'Multi-account support',         false, true ],
				];
				foreach ( $wmfc_rows as [ $wmfc_label, $wmfc_free, $wmfc_pro ] ) :
				?>
				<tr>
					<td><?php echo esc_html( $wmfc_label ); ?></td>
					<td><?php if ( $wmfc_free ) : ?><span class="wpwaf-about-yes" role="img" aria-label="Included"><?php WMFC_Icons::render_about( 'check', 18 ); ?></span><?php else : ?><span class="wpwaf-about-no" aria-label="Not included">-</span><?php endif; ?></td>
					<td class="col-pro"><?php if ( $wmfc_pro ) : ?><span class="wpwaf-about-yes" role="img" aria-label="Included"><?php WMFC_Icons::render_about( 'check', 18 ); ?></span><?php else : ?><span class="wpwaf-about-no" aria-label="Not included">-</span><?php endif; ?></td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<!-- Credits -->
	<div class="wpwaf-about-card">
		<h2><?php WMFC_Icons::render_about( 'list', 18 ); ?> Credits &amp; Resources</h2>
		<ul>
			<li>WAF rules based on the five-rule pattern by <a href="https://webagencyhero.com" target="_blank" rel="noopener">Troy Glancy (WebAgencyHero)</a>, refined by <a href="https://wafrules.com" target="_blank" rel="noopener">Michael Bourne (URSA6) at wafrules.com</a></li>
			<li>Plugin by <a href="https://www.wpwafmanager.com" target="_blank" rel="noopener">WP WAF Manager</a>, built by <a href="https://nahnuplugins.com" target="_blank" rel="noopener">Nahnu Plugins</a></li>
			<li><a href="https://github.com/jaimealnassim/wpwafmanager" target="_blank" rel="noopener">View source on GitHub</a></li>
			<li><a href="<?php echo esc_url( WMFC_Admin::cf_url( 'waf-docs' ) ); ?>" target="_blank" rel="noopener">Cloudflare WAF Documentation</a></li>
		</ul>
		<div class="wpwaf-about-version">
			WAF Manager for Cloudflare v<?php echo esc_html( WMFC_VERSION ); ?> &nbsp;·&nbsp;
			PHP <?php echo esc_html( PHP_VERSION ); ?> &nbsp;·&nbsp;
			WordPress <?php echo esc_html( get_bloginfo( 'version' ) ); ?>
		</div>
		<p style="font-size:11px;color:#9ca3af;line-height:1.6;margin:10px 0 0;">
			This plugin is independent and is not affiliated with, endorsed by, or sponsored by Cloudflare, Inc.
			Cloudflare is a registered trademark of Cloudflare, Inc.
		</p>
	</div>

</div>
