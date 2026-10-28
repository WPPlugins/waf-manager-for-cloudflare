'use strict';
(function(){
const DATA       = window.wmfcSettings || {};
const NONCE      = DATA.nonce   || '';
const AJAX_URL   = DATA.ajaxUrl || '';
const HAS_CREDS  = !! DATA.hasCreds;

function qs(s){ return document.querySelector(s); }
function ajax(action, data, cb){
  const fd = new FormData();
  fd.append('action', action); fd.append('nonce', NONCE);
  Object.entries(data).forEach(([k,v]) => fd.append(k, v));
  fetch(AJAX_URL, {method:'POST', body:fd}).then(r=>r.json()).then(cb)
    .catch(e => cb({success:false, data:{message:e.message}}));
}

// ── Toggle labels ─────────────────────────────────────────────────────────────
function wireToggle(inputId, labelId, onText, offText, onDeps, offDeps){
  const input = qs('#' + inputId);
  const label = qs('#' + labelId);
  if (!input || !label) return;
  function update(){
    label.textContent = input.checked ? onText : offText;
    onDeps?.forEach(id => {
      const row = qs('#' + id);
      if (row) row.style.cssText = input.checked ? '' : 'opacity:.4;pointer-events:none';
    });
    offDeps?.forEach(id => {
      const row = qs('#' + id);
      if (row) row.style.cssText = !input.checked ? '' : 'opacity:.4;pointer-events:none';
    });
  }
  input.addEventListener('change', update);
  update();
}

wireToggle('st-keep-data', 'st-keep-data-lbl', 'Keep data', 'Delete data on uninstall');

// ── Test Connection ────────────────────────────────────────────────────────
qs('#wpwaf-st-test-conn')?.addEventListener('click', function(){
  const btn = this;
  const res = qs('#wpwaf-st-test-result');
  btn.disabled = true; btn.textContent = 'Testing…'; res.textContent = '';
  ajax('wmfc_test_connection', {}, (r) => {
    btn.disabled = false; btn.textContent = 'Test Connection';
    if (r.success) {
      res.style.color = '#059669';
      wmfcSetText(res, 'check', 'Connected: ' + r.data.account + ' · ' + r.data.zone_count + ' zone' + (r.data.zone_count !== 1 ? 's' : ''));
    } else {
      res.style.color = '#dc2626';
      wmfcSetText(res, 'x', (r.data?.message || 'Connection failed'));
    }
  });
});

// ── Save Access Users ────────────────────────────────────────────────────────
qs('#wpwaf-save-access-users')?.addEventListener('click', function(){
  const btn  = this;
  const msg  = qs('#wpwaf-access-msg');
  const cbs  = document.querySelectorAll('.wpwaf-user-access-cb:checked');
  const ids  = Array.from(cbs).map(cb => parseInt(cb.value, 10));
  btn.disabled = true; btn.textContent = 'Saving…'; msg.textContent = ''; msg.className = 'wpwaf-st-save-msg';
  ajax('wmfc_save_access_users', { user_ids: JSON.stringify(ids) }, (res) => {
    btn.disabled = false; btn.textContent = 'Save Access Settings';
    if (res.success){
      wmfcSetText(msg, 'check', 'Access settings saved'); msg.className = 'wpwaf-st-save-msg ok';
    } else {
      wmfcSetText(msg, 'x', (res.data?.message || 'Save failed')); msg.className = 'wpwaf-st-save-msg err';
    }
  });
});

// ── Save ──────────────────────────────────────────────────────────────────────
qs('#wpwaf-st-save')?.addEventListener('click', function(){
  const btn   = this;
  const msg   = qs('#wpwaf-st-msg');

  const settings = {
    minimum_role: document.querySelector('input[name="st-minimum-role"]:checked')?.value || 'administrator',
    keep_data_on_uninstall: qs('#st-keep-data')?.checked     ? '1' : '0',
  };

  btn.disabled     = true;
  btn.textContent  = 'Saving…';
  msg.textContent  = '';
  msg.className    = 'wpwaf-st-save-msg';

  ajax('wmfc_save_plugin_settings', {settings: JSON.stringify(settings)}, (res) => {
    btn.disabled    = false;
    btn.textContent = 'Save Settings';
    if (res.success){
      wmfcSetText(msg, 'check', 'Settings saved');
      msg.className   = 'wpwaf-st-save-msg ok';
      // Reload after short delay so admin bar / menu changes take effect
      setTimeout(() => window.location.reload(), 800);
    } else {
      wmfcSetText(msg, 'x', (res.data?.message || 'Save failed'));
      msg.className   = 'wpwaf-st-save-msg err';
    }
  });
});
})();
