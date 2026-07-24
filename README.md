# WAF Manager for Cloudflare

> Deploy five battle-tested Cloudflare WAF rules to any zone in one click — directly from WordPress. No Cloudflare dashboard or expression language required.

## What it does

**WAF Manager for Cloudflare** is a focused WordPress plugin for deploying a set of proven Cloudflare Web Application Firewall (WAF) rules to your zones, built entirely from checkboxes.

### WAF Rules Builder

Deploy five pre-configured, battle-tested security rules to any Cloudflare zone in one click, based on the open-source [wafrules.com](https://wafrules.com) ruleset:

- **Allow Good Bots** — verified bots (Googlebot, Bingbot, uptime monitors, payment processors) plus custom IP / user-agent allowlists
- **Block Aggressive Crawlers** — SEO scrapers, exploit scanners (SQLMap, Nikto, Masscan, Nmap), and sensitive WordPress paths
- **Block Web Hosts & TOR** — cloud hosting ASNs (DigitalOcean, Vultr, Hetzner, OVH, Contabo, …) and TOR exit nodes
- **Challenge Large Cloud Providers** — managed challenge for AWS EC2, Google Cloud, Azure
- **Challenge VPN & wp-login** — managed challenge for major VPN providers plus the WordPress login page

Each rule is fully customizable with checkboxes. Additional features:

- Live Cloudflare expression preview as you toggle options
- Custom Allow Expressions — add your own Cloudflare rules language expressions to Rule 1 to always skip the WAF
- Deploy to any single Cloudflare zone, or select multiple zones at once
- Automatic Cloudflare Free plan compatibility (restricted phases are stripped and retried)

### Settings

- Access control — minimum role picker
- User access allowlist — restrict the plugin to specific administrators
- Keep-data-on-uninstall toggle
- Test Connection

## Requirements

- WordPress 6.0+
- PHP 8.0+
- A Cloudflare account with at least one active zone
- An API Token with `Zone → WAF → Edit` and `Zone → Zone → Read`

## Installation

1. Upload the `waf-manager-for-cloudflare` folder to `/wp-content/plugins/`, or install the zip via **Plugins → Add New → Upload Plugin**
2. Activate the plugin
3. Open **WAF Manager** in the admin sidebar
4. Enter your Cloudflare API Token and click **Verify & Save**

## License

GPL-2.0-or-later.
