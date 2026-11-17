<?php
defined( 'ABSPATH' ) || exit;
$wmfc_s        = $settings; // passed from render_settings_page()
?>

<div class="wpwaf-st-wrap">
  <div class="wpwaf-st-header">
    <h1><span class="dashicons dashicons-admin-settings"></span> Settings</h1>
    <div class="wpwaf-st-header-sub">Global plugin preferences that apply across all pages</div>
  </div>

  <!-- ── Access Control ────────────────────────────────────────────────────── -->
  <div class="wpwaf-st-section">
    <div class="wpwaf-st-section-header">
      <span class="wpwaf-st-section-icon"><?php WMFC_Icons::render( 'lock' ); ?></span>
      <h2>Access Control</h2>
    </div>
    <div class="wpwaf-st-section-body">

      <?php
      $wmfc_current_role = $wmfc_s['minimum_role'] ?? 'administrator';
      $wmfc_roles = [
        'administrator' => [ 'label' => 'Administrator',  'desc' => 'Full site admin access',            'icon' => 'shield', 'warn' => false ],
        'editor'        => [ 'label' => 'Editor',         'desc' => 'Can manage all posts and pages',    'icon' => 'pencil', 'warn' => true  ],
        'author'        => [ 'label' => 'Author',         'desc' => 'Can publish their own posts',       'icon' => 'file-text', 'warn' => true  ],
        'contributor'   => [ 'label' => 'Contributor',    'desc' => 'Can write but not publish',         'icon' => 'user', 'warn' => true  ],
        'subscriber'    => [ 'label' => 'Subscriber',     'desc' => 'Registered users only',             'icon' => 'eye', 'warn' => true  ],
      ];
      ?>
      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Minimum role</div>
          <div class="wpwaf-st-hint">All users with this role <em>or higher</em> can access the plugin. Default is Administrator. Granting access below Administrator is not recommended for a security plugin.</div>
        </div>
        <div class="wpwaf-st-control">
          <div class="wpwaf-st-role-grid">
            <?php foreach ( $wmfc_roles as $wmfc_role_key => $wmfc_role ) : ?>
            <label class="wpwaf-st-role-option <?php echo $wmfc_role['warn'] ? 'warn' : ''; ?>">
              <input type="radio" name="st-minimum-role" value="<?php echo esc_attr( $wmfc_role_key ); ?>"
                     id="st-role-<?php echo esc_attr( $wmfc_role_key ); ?>"
                     <?php checked( $wmfc_current_role, $wmfc_role_key ); ?>>
              <span class="wpwaf-st-role-icon"><?php WMFC_Icons::render( $wmfc_role['icon'] ); ?></span>
              <span class="wpwaf-st-role-info">
                <strong><?php echo esc_html( $wmfc_role['label'] ); ?></strong>
                <span><?php echo esc_html( $wmfc_role['desc'] ); ?></span>
                <?php if ( $wmfc_role['warn'] ) : ?>
                <span class="wpwaf-st-role-warn"><?php WMFC_Icons::render( 'alert' ); ?> Not recommended for security plugins</span>
                <?php endif; ?>
              </span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Keep data on uninstall</div>
          <div class="wpwaf-st-hint">When <strong>on</strong>: all plugin data (accounts, settings, cache) is kept if you delete the plugin. When <strong>off</strong>: everything is permanently deleted on uninstall.</div>
        </div>
        <div class="wpwaf-st-control">
          <div class="wpwaf-st-toggle-row">
            <label class="wpwaf-st-switch">
              <input type="checkbox" id="st-keep-data" <?php checked( $wmfc_s['keep_data_on_uninstall'] ); ?>>
              <span class="wpwaf-st-slider"></span>
            </label>
            <span class="wpwaf-st-switch-label" id="st-keep-data-lbl">
              <?php echo $wmfc_s['keep_data_on_uninstall'] ? 'Keep data' : 'Delete data on uninstall'; ?>
            </span>
          </div>
        </div>
      </div>

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Test connection</div>
          <div class="wpwaf-st-hint">Verify the active API credentials are still working</div>
        </div>
        <div class="wpwaf-st-control">
          <?php if ( $has_creds ) : ?>
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <button id="wpwaf-st-test-conn" class="wpwaf-st-btn-save" style="background:#1a1a2e;padding:8px 18px;font-size:13px;">Test Connection</button>
            <span id="wpwaf-st-test-result" style="font-size:13px;font-weight:600;"></span>
          </div>
          <?php else : ?>
          <span style="font-size:12px;color:var(--st-muted);">No account connected</span>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>

  <!-- ── User Access ───────────────────────────────────────────────────────── -->
  <div class="wpwaf-st-section">
    <div class="wpwaf-st-section-header">
      <span class="wpwaf-st-section-icon"><?php WMFC_Icons::render( 'users' ); ?></span>
      <h2>User Access</h2>
    </div>
    <div class="wpwaf-st-section-body">

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Allowed admin users</div>
          <div class="wpwaf-st-hint">Restrict plugin access to specific administrator accounts. When no users are selected, all administrators can access the plugin. Super Admins always have access. You cannot remove your own account.</div>
        </div>
        <div class="wpwaf-st-control">
          <?php
          $wmfc_admin_users  = WMFC_Access::admin_users();
          $wmfc_allowed_ids  = WMFC_Access::allowed_ids();
          $wmfc_current_uid  = get_current_user_id();
          $wmfc_is_super     = is_multisite() && is_super_admin();
          ?>
          <div class="wpwaf-st-user-list" id="wpwaf-user-access-list">
            <?php foreach ( $wmfc_admin_users as $wmfc_u ) :
              $wmfc_uid      = (int) $wmfc_u->ID;
              $wmfc_is_self  = $wmfc_uid === $wmfc_current_uid;
              $wmfc_is_super_user = is_multisite() && is_super_admin( $wmfc_uid );
              $wmfc_checked  = empty( $wmfc_allowed_ids ) || in_array( $wmfc_uid, $wmfc_allowed_ids, true );
              $wmfc_locked   = $wmfc_is_self || $wmfc_is_super_user;
            ?>
            <label class="wpwaf-st-user-option <?php echo $wmfc_locked ? 'locked' : ''; ?>">
              <input type="checkbox"
                     class="wpwaf-user-access-cb"
                     value="<?php echo esc_attr( $wmfc_uid ); ?>"
                     <?php checked( $wmfc_checked ); ?>
                     <?php disabled( $wmfc_locked ); ?>>
              <span class="wpwaf-st-user-info">
                <strong><?php echo esc_html( $wmfc_u->display_name ); ?></strong>
                <span><?php echo esc_html( $wmfc_u->user_email ); ?></span>
              </span>
              <?php if ( $wmfc_is_self ) : ?>
                <span class="wpwaf-st-user-tag">You</span>
              <?php elseif ( $wmfc_is_super_user ) : ?>
                <span class="wpwaf-st-user-tag">Super Admin</span>
              <?php endif; ?>
            </label>
            <?php endforeach; ?>
          </div>
          <div style="margin-top:10px;display:flex;align-items:center;gap:10px;">
            <button type="button" id="wpwaf-save-access-users" class="wpwaf-st-btn-save" style="font-size:13px;padding:8px 18px;">Save Access Settings</button>
            <span id="wpwaf-access-msg" class="wpwaf-st-save-msg"></span>
          </div>
          <p style="margin:10px 0 0;font-size:11px;color:var(--st-muted);">Saving with all users checked is the same as no restriction. All administrators have access.</p>
        </div>
      </div>

    </div>
  </div>

  <!-- ── Save bar ────────────────────────────────────────────────────────────── -->
  <div class="wpwaf-st-save-bar">
    <button id="wpwaf-st-save" class="wpwaf-st-btn-save">Save Settings</button>
    <span id="wpwaf-st-msg" class="wpwaf-st-save-msg"></span>
  </div>

</div>

