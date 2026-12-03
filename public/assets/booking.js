/* Salapp public booking wizard (vanilla JS). Server validates everything again; this only guides the visitor. */
(function () {
  'use strict';
  var B = window.BOOK; if (!B) return;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var T = B.i18n || {};
  var form = $('#book');
  var svcById = {}; B.services.forEach(function (s) { svcById[s.id] = s; });
  var money = function (v) { try { return new Intl.NumberFormat(B.locale, { style: 'currency', currency: B.currency }).format(v); } catch (e) { return v.toFixed(2); } };
  var esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; };
  var staffChoice = B.old.staff || 'any'; var time = B.old.time || ''; var timer = null;

  function selected() { return $$('input[name="services[]"]:checked', form).map(function (i) { return +i.value; }); }
  function eligibleStaff(ids) { return B.staff.filter(function (s) { return ids.every(function (id) { return s.services.indexOf(id) >= 0; }); }); }
  function lock(id, on) { $('#' + id).classList.toggle('locked', on); }

  function renderSummary(ids) {
    var el = $('#sum');
    if (!ids.length) { el.innerHTML = '<span class="muted">' + esc(T.pickService) + '</span>'; return; }
    var mins = 0, total = 0, rows = '';
    ids.forEach(function (id) { var s = svcById[id]; mins += s.minutes; total += s.price; rows += '<div class="row2"><span>' + esc(s.name) + '</span><span>' + esc(s.priceLabel) + '</span></div>'; });
    var dur = mins >= 60 ? Math.floor(mins / 60) + ' h' + (mins % 60 ? ' ' + (mins % 60) + ' min' : '') : mins + ' min';
    rows += '<div class="row2 tot"><span>' + esc(T.total) + ' · ' + esc(dur) + '</span><span>' + esc(money(total)) + '</span></div>';
    if (B.online && B.depositPct > 0) rows += '<div class="row2"><span class="muted">' + esc(T.dep) + ' (' + B.depositPct + '%)</span><span>' + esc(money(Math.round(total * B.depositPct) / 100)) + '</span></div>';
    el.innerHTML = rows;
  }

  function renderStaff(ids) {
    var box = $('#staff-opts'); var list = eligibleStaff(ids);
    if (!list.some(function (s) { return String(s.id) === String(staffChoice); })) staffChoice = 'any';
    var html = '<label class="staff-opt"><input type="radio" name="staff" value="any"' + (staffChoice === 'any' ? ' checked' : '') + '><span class="avatar c1" style="display:grid;place-items:center;color:#fff;font-weight:700;background:var(--brand)">*</span><b>' + esc(T.any) + '</b></label>';
    list.forEach(function (s) {
      var pic = s.photo ? '<img src="' + esc(s.photo) + '" alt="">' : '<span class="avatar c' + ((s.id % 6) + 1) + '" style="display:grid;place-items:center;color:#fff;font-weight:700">' + esc(s.name.charAt(0)) + '</span>';
      html += '<label class="staff-opt"><input type="radio" name="staff" value="' + s.id + '"' + (String(s.id) === String(staffChoice) ? ' checked' : '') + '>' + pic + '<b>' + esc(s.name) + '</b>' + (s.title ? '<small>' + esc(s.title) + '</small>' : '') + '</label>';
    });
    box.innerHTML = html;
  }

  function loadSlots() {
    clearTimeout(timer);
    timer = setTimeout(function () {
      var ids = selected(); var d = $('#date').value; var box = $('#slots');
      if (!ids.length || !d) { box.innerHTML = ''; update(); return; }
      box.innerHTML = '<span class="muted" style="grid-column:1/-1">' + esc(T.loading) + '</span>';
      var q = new URLSearchParams(); ids.forEach(function (i) { q.append('services[]', i); }); q.set('staff', staffChoice); q.set('date', d);
      fetch(B.slotsUrl + '?' + q.toString(), { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (res) {
        var slots = res.slots || [];
        if (!slots.length) { box.innerHTML = '<span class="muted" style="grid-column:1/-1">' + esc(T.noSlots) + '</span>'; time = ''; update(); return; }
        var found = false;
        box.innerHTML = slots.map(function (s) { var on = s.time === time; if (on) found = true; return '<label class="slot"><input type="radio" name="time" value="' + s.time + '"' + (on ? ' checked' : '') + '><span>' + esc(s.label) + '</span></label>'; }).join('');
        if (!found) time = '';
        update();
      }).catch(function () { box.innerHTML = '<span class="error">' + esc(T.error) + '</span>'; });
    }, 150);
  }

  function update() {
    var ids = selected(); var has = ids.length > 0; var t = $('input[name="time"]:checked', form);
    lock('st-staff', !has); lock('st-date', !has); lock('st-you', !has || !t); lock('st-pay', !has || !t);
    var ok = has && !!t && $('#b-name').value.trim() && $('#b-phone').value.trim().length >= 6;
    $('#go').disabled = !ok;
    var online = $('input[name="payment_mode"]:checked', form); var prov = $('#prov');
    if (prov) prov.style.display = online && online.value === 'online' ? 'block' : 'none';
    var tt = $('#go-t');
    if (online && online.value === 'online' && has) { var tot = ids.reduce(function (a, id) { return a + svcById[id].price; }, 0); tt.textContent = T.payNow ? T.payNow.replace(':amount', money(Math.round(tot * B.depositPct) / 100)) : tt.textContent; }
  }

  form.addEventListener('change', function (e) {
    if (e.target.matches('input[name="services[]"]')) { var ids = selected(); renderSummary(ids); renderStaff(ids); loadSlots(); }
    else if (e.target.matches('input[name="staff"]')) { staffChoice = e.target.value; time = ''; loadSlots(); }
    else if (e.target.id === 'date') { time = ''; loadSlots(); }
    else if (e.target.matches('input[name="time"]')) { time = e.target.value; }
    update();
  });
  form.addEventListener('input', update);
  form.addEventListener('submit', function (e) { if ($('#go').disabled) { e.preventDefault(); } });

  var ids0 = selected(); renderSummary(ids0); renderStaff(ids0); update(); if (ids0.length && $('#date').value) loadSlots();
  if (B.old.mode === 'online') { var r = $('input[name="payment_mode"][value="online"]'); if (r) { r.checked = true; update(); } }
})();
