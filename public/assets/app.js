(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var ICONS = {
    success: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>',
    error: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M12 17h.01"/><circle cx="12" cy="12" r="10"/></svg>',
    info: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>'
  };
  var T = window.I18N || {};
  function t(k, d) { return T[k] || d; }
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

  /* ---------- Toasts ---------- */
  function toast(type, title, message) {
    var stack = $('.toasts');
    if (!stack) { stack = document.createElement('div'); stack.className = 'toasts'; stack.setAttribute('aria-live', 'polite'); document.body.appendChild(stack); }
    var el = document.createElement('div');
    el.className = 'toast ' + (type || 'info');
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    el.innerHTML = '<div class="ti">' + (ICONS[type] || ICONS.info) + '</div><div><b>' + esc(title) + '</b>' + (message ? '<p>' + esc(message) + '</p>' : '') + '</div>' +
      '<button class="x" type="button" aria-label="' + esc(t('dismiss', 'Dismiss')) + '"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button><div class="bar"></div>';
    stack.appendChild(el);
    var close = function () { if (el.classList.contains('out')) return; el.classList.add('out'); setTimeout(function () { el.remove(); }, 300); };
    el.querySelector('.x').addEventListener('click', close);
    var timer = setTimeout(close, 4800);
    el.addEventListener('mouseenter', function () { clearTimeout(timer); el.querySelector('.bar').style.animationPlayState = 'paused'; });
    el.addEventListener('mouseleave', function () { timer = setTimeout(close, 1600); });
  }
  window.GM = { toast: toast };
  var flash = $('#flash-data');
  if (flash) { try { JSON.parse(flash.textContent).forEach(function (f) { toast(f.type, f.title, f.message); }); } catch (e) {} }

  /* ---------- Topbar shadow on scroll ---------- */
  var topbar = $('.topbar');
  if (topbar) {
    var onScroll = function () { topbar.classList.toggle('scrolled', window.scrollY > 4); };
    window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  }

  /* ---------- Mobile drawer ---------- */
  function setDrawer(open) { document.body.classList.toggle('drawer-open', open); $$('[data-drawer-toggle]').forEach(function (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); }); }
  $$('[data-drawer-toggle]').forEach(function (b) { b.addEventListener('click', function () { setDrawer(!document.body.classList.contains('drawer-open')); }); });
  var backdrop = $('.drawer-backdrop'); if (backdrop) backdrop.addEventListener('click', function () { setDrawer(false); });

  /* ---------- Dropdowns ---------- */
  function closeMenus(except) { $$('.dropdown.open').forEach(function (d) { if (d !== except) { d.classList.remove('open'); var t = d.querySelector('[data-dropdown-toggle]'); if (t) t.setAttribute('aria-expanded', 'false'); } }); }
  $$('[data-dropdown-toggle]').forEach(function (btn) {
    btn.setAttribute('aria-haspopup', 'true'); btn.setAttribute('aria-expanded', 'false');
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var dd = btn.closest('.dropdown'); var open = !dd.classList.contains('open');
      closeMenus(dd); dd.classList.toggle('open', open); btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });
  document.addEventListener('click', function (e) { if (!e.target.closest('.dropdown')) closeMenus(); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { closeMenus(); setDrawer(false); var m = $('.modal-backdrop'); if (m) m.remove(); }
    if (e.key === '/' && !/input|textarea|select/i.test((document.activeElement || {}).tagName || '')) { var s = $('.topbar-search input'); if (s && s.offsetParent) { e.preventDefault(); s.focus(); } }
  });

  /* ---------- Confirm modal ---------- */
  function confirmModal(opts) {
    return new Promise(function (resolve) {
      var wrap = document.createElement('div');
      wrap.className = 'modal-backdrop';
      wrap.innerHTML = '<div class="modal" role="dialog" aria-modal="true" aria-labelledby="mt"><div class="mi">' + ICONS.error + '</div><h3 id="mt">' + esc(opts.title) + '</h3><p>' + esc(opts.message) + '</p>' +
        '<div class="actions"><button type="button" class="btn btn-secondary" data-no>' + esc(t('cancel', 'Cancel')) + '</button><button type="button" class="btn ' + (opts.tone === 'primary' ? 'btn-primary' : 'btn-danger') + '" data-yes>' + esc(opts.confirm) + '</button></div></div>';
      document.body.appendChild(wrap);
      var done = function (v) { wrap.remove(); resolve(v); };
      wrap.addEventListener('click', function (e) { if (e.target === wrap) done(false); });
      wrap.querySelector('[data-no]').addEventListener('click', function () { done(false); });
      var yes = wrap.querySelector('[data-yes]'); yes.addEventListener('click', function () { done(true); }); yes.focus();
    });
  }
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.dataset.confirm && form.dataset.confirmed !== '1') {
      e.preventDefault();
      confirmModal({ title: form.dataset.confirmTitle || t('areYouSure', 'Are you sure?'), message: form.dataset.confirm, confirm: form.dataset.confirmLabel || t('confirm', 'Confirm'), tone: form.dataset.confirmTone })
        .then(function (ok) { if (ok) { form.dataset.confirmed = '1'; if (form.requestSubmit) form.requestSubmit(); else form.submit(); } });
      return;
    }
    if (form.dataset.submitting === '1') { e.preventDefault(); return; }
    if ((form.getAttribute('method') || '').toLowerCase() === 'post') {
      form.dataset.submitting = '1';
      var btn = e.submitter || form.querySelector('[type=submit]');
      if (btn && btn.classList.contains('btn')) btn.classList.add('is-loading');
      setTimeout(function () { form.dataset.submitting = ''; if (btn) btn.classList.remove('is-loading'); }, 9000);
    }
  }, true);

  /* ---------- Count up ---------- */
  function countUp(el) {
    var end = parseFloat(el.dataset.count || '0'); var dec = parseInt(el.dataset.decimals || '0', 10);
    var pre = el.dataset.prefix || ''; var suf = el.dataset.suffix || '';
    var loc = T.locale || 'en-US'; var server = el.textContent;
    var fmt = function (v) { var neg = v < 0; v = Math.abs(v); var n; try { n = v.toLocaleString(loc, { minimumFractionDigits: dec, maximumFractionDigits: dec }); } catch (e) { n = v.toFixed(dec); } return (neg ? '-' : '') + pre + n + suf; };
    if (reduced || end === 0) { return; }
    var start = performance.now(), dur = 1100;
    (function tick(now) { var p = Math.min(1, (now - start) / dur); var e = 1 - Math.pow(1 - p, 3); el.textContent = p < 1 ? fmt(end * e) : server; if (p < 1) requestAnimationFrame(tick); })(start);
  }
  var counters = $$('[data-count]');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) { entries.forEach(function (en) { if (en.isIntersecting) { countUp(en.target); io.unobserve(en.target); } }); }, { threshold: .3 });
    counters.forEach(function (c) { io.observe(c); });
  } else counters.forEach(countUp);

  /* ---------- Chart helpers ---------- */
  $$('.chart .line').forEach(function (p) { try { p.style.setProperty('--len', Math.ceil(p.getTotalLength())); } catch (e) {} });
  var tip = null;
  function showTip(el, x, y) {
    if (!tip) { tip = document.createElement('div'); tip.className = 'tip'; document.body.appendChild(tip); }
    tip.innerHTML = '<b>' + esc(el.dataset.tip) + '</b>' + (el.dataset.tipSub ? '<small>' + esc(el.dataset.tipSub) + '</small>' : '');
    var r = tip.getBoundingClientRect();
    tip.style.left = Math.min(window.innerWidth - r.width - 8, Math.max(8, x - r.width / 2)) + 'px';
    tip.style.top = Math.max(8, y - r.height - 14) + 'px';
    tip.classList.add('show');
  }
  $$('[data-tip]').forEach(function (el) {
    el.addEventListener('mousemove', function (e) { showTip(el, e.clientX, e.clientY); });
    el.addEventListener('mouseleave', function () { if (tip) tip.classList.remove('show'); });
    el.addEventListener('click', function (e) { showTip(el, e.clientX, e.clientY); });
  });

  /* ---------- Misc ---------- */
  $$('[data-toggle-password]').forEach(function (b) {
    b.addEventListener('click', function () { var i = $(b.dataset.togglePassword); if (!i) return; var show = i.type === 'password'; i.type = show ? 'text' : 'password'; b.setAttribute('aria-pressed', show ? 'true' : 'false'); b.classList.toggle('on', show); });
  });
  $$('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
  $$('[data-autosubmit]').forEach(function (el) { el.addEventListener('change', function () { el.form && el.form.submit(); }); });

  /* ---------- Logo dropzone ---------- */
  $$('[data-dropzone]').forEach(function (zone) {
    var input = zone.querySelector('input[type=file]'); var img = zone.querySelector('.preview img'); var name = zone.querySelector('[data-file-name]');
    var show = function (file) {
      if (!file || !/^image\//.test(file.type)) return;
      var rd = new FileReader(); rd.onload = function () { if (img) { img.src = rd.result; img.hidden = false; } var ph = zone.querySelector('.preview .ph'); if (ph) ph.hidden = true; }; rd.readAsDataURL(file);
      if (name) name.textContent = file.name;
    };
    input.addEventListener('change', function () { show(input.files[0]); });
    ['dragenter', 'dragover'].forEach(function (ev) { zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('drag'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('drag'); }); });
    zone.addEventListener('drop', function (e) { if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; show(input.files[0]); } });
  });

  /* ---------- Brand colour swatches ---------- */
  $$('[data-color-sync]').forEach(function (wrap) {
    var picker = wrap.querySelector('input[type=color]'); var radios = $$('input[type=radio]', wrap); var hidden = wrap.querySelector('input[type=hidden]');
    radios.forEach(function (r) { r.addEventListener('change', function () { hidden.value = r.value; picker.value = r.value; }); });
    picker.addEventListener('input', function () { hidden.value = picker.value; radios.forEach(function (r) { r.checked = r.value.toLowerCase() === picker.value.toLowerCase(); }); });
  });

  /* ---------- Signature pad ---------- */
  $$('[data-signature-pad]').forEach(function (pad) {
    var canvas = pad.querySelector('canvas'); var input = $(pad.dataset.signaturePad); var ctx = canvas.getContext('2d');
    var drawing = false, drawn = false, last = null;
    function size() {
      var ratio = Math.max(window.devicePixelRatio || 1, 1); var rect = canvas.getBoundingClientRect();
      var data = drawn ? canvas.toDataURL() : null;
      canvas.width = rect.width * ratio; canvas.height = rect.height * ratio; ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
      ctx.lineWidth = 2.4; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#0f1222';
      if (data) { var im = new Image(); im.onload = function () { ctx.drawImage(im, 0, 0, rect.width, rect.height); }; im.src = data; }
    }
    function pos(e) { var r = canvas.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; }
    canvas.addEventListener('pointerdown', function (e) { drawing = true; last = pos(e); canvas.setPointerCapture(e.pointerId); e.preventDefault(); });
    canvas.addEventListener('pointermove', function (e) {
      if (!drawing) return; var p = pos(e);
      ctx.beginPath(); ctx.moveTo(last.x, last.y); ctx.quadraticCurveTo(last.x, last.y, (last.x + p.x) / 2, (last.y + p.y) / 2); ctx.lineTo(p.x, p.y); ctx.stroke();
      last = p; if (!drawn) { drawn = true; pad.classList.add('signed'); var h = pad.querySelector('.hint'); if (h) h.textContent = t('signed', 'Signed. Thank you.'); }
    });
    ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (ev) { canvas.addEventListener(ev, function () { drawing = false; }); });
    var clear = pad.querySelector('[data-clear]');
    if (clear) clear.addEventListener('click', function () { ctx.clearRect(0, 0, canvas.width, canvas.height); drawn = false; pad.classList.remove('signed'); var h = pad.querySelector('.hint'); if (h) h.textContent = h.dataset.text; input.value = ''; });
    var form = pad.closest('form'); if (form) form.addEventListener('submit', function () { input.value = drawn ? canvas.toDataURL('image/png') : ''; });
    window.addEventListener('resize', size); size();
  });
})();
