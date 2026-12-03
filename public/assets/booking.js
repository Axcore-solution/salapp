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
  var staffChoice = B.old.staff || 'any'; var time = B.old.time || ''; var timer = null; var timeLabel = '';
  var ANY_ICON = '<span class="any" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>';

  function selected() { return $$('input[name="services[]"]:checked', form).map(function (i) { return +i.value; }); }
  function eligibleStaff(ids) { return B.staff.filter(function (s) { return ids.every(function (id) { return s.services.indexOf(id) >= 0; }); }); }
  function lock(id, on) { var el = $('#' + id); if (el) el.classList.toggle('locked', on); }
  function dur(mins) { return mins >= 60 ? Math.floor(mins / 60) + ' h' + (mins % 60 ? ' ' + (mins % 60) + ' min' : '') : mins + ' min'; }
  function minsOf(ids) { return ids.reduce(function (a, id) { return a + svcById[id].minutes; }, 0); }

  /* ---------- dates ---------- */
  function ymd(d) { return d.getUTCFullYear() + '-' + String(d.getUTCMonth() + 1).padStart(2, '0') + '-' + String(d.getUTCDate()).padStart(2, '0'); }
  function utc(s) { var p = s.split('-'); return new Date(Date.UTC(+p[0], +p[1] - 1, +p[2])); }
  function fmtD(s, o) { try { return new Intl.DateTimeFormat(B.locale, Object.assign({ timeZone: 'UTC' }, o)).format(utc(s)); } catch (e) { return s; } }
  function renderDays() {
    var box = $('#days'); if (!box) return;
    var out = '', d = utc(B.today), max = utc(B.maxDate), closed = B.closed || [], cur = $('#date').value;
    for (var i = 0; i < 21 && d <= max; i++) {
      var s = ymd(d), shut = closed.indexOf(d.getUTCDay()) >= 0;
      out += '<button type="button" class="day' + (shut ? ' is-closed' : '') + '" data-day="' + s + '" aria-pressed="' + (s === cur ? 'true' : 'false') + '"' + (shut ? ' aria-disabled="true"' : '') +
        ' aria-label="' + esc(fmtD(s, { weekday: 'long', month: 'long', day: 'numeric' })) + '">' + esc(i === 0 && T.today ? T.today : fmtD(s, { weekday: 'short' })) + '<b>' + esc(fmtD(s, { day: 'numeric' })) + '</b><small>' + esc(fmtD(s, { month: 'short' })) + '</small></button>';
      d.setUTCDate(d.getUTCDate() + 1);
    }
    box.innerHTML = out;
  }
  function markDay() { var cur = $('#date').value; $$('.day', form).forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.day === cur ? 'true' : 'false'); }); var on = $('.day[aria-pressed="true"]', form); if (on && on.scrollIntoView && on.parentNode.scrollWidth > on.parentNode.clientWidth) on.parentNode.scrollLeft = Math.max(0, on.offsetLeft - 40); }
  form.addEventListener('click', function (e) {
    var b = e.target.closest('.day'); if (!b || b.getAttribute('aria-disabled') === 'true') return;
    var inp = $('#date'); inp.value = b.dataset.day; inp.dispatchEvent(new Event('change', { bubbles: true }));
  });

  function renderSummary(ids) {
    var el = $('#sum');
    if (!ids.length) { el.innerHTML = '<span class="muted">' + esc(T.pickService) + '</span>'; return; }
    var total = 0, rows = '';
    ids.forEach(function (id) { var s = svcById[id]; total += s.price; rows += '<div class="row2"><span>' + esc(s.name) + '</span><span>' + esc(s.priceLabel) + '</span></div>'; });
    rows += '<div class="row2 tot"><span>' + esc(T.total) + ' · ' + esc(dur(minsOf(ids))) + '</span><span>' + esc(money(total)) + '</span></div>';
    var ch = choice();
    if (ch === 'deposit') rows += '<div class="row2"><span class="muted">' + esc(T.dep) + ' (' + B.depositPct + '%)</span><span>' + esc(money(due('deposit', total))) + '</span></div>';
    else if (ch === 'full') rows += '<div class="row2"><span class="muted">' + esc(T.dueNow) + '</span><span>' + esc(money(total)) + '</span></div>';
    if (time && $('#date').value && timeLabel) rows += '<div class="when"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>' + esc(fmtD($('#date').value, { weekday: 'short', month: 'short', day: 'numeric' }) + ' · ' + timeLabel) + '</div>';
    el.innerHTML = rows;
    labels(total);
  }

  // The chosen payment option: a checked radio, or the single hidden value when the salon offers only one. The server re-validates it.
  function choice() {
    var r = $('input[name="payment_choice"]:checked', form) || $('input[type="hidden"][name="payment_choice"]', form);
    return r ? r.value : 'cash';
  }
  function due(kind, total) { return kind === 'full' ? total : Math.round(total * B.depositPct) / 100; }
  function totalOf(ids) { return ids.reduce(function (a, id) { return a + svcById[id].price; }, 0); }
  function labels(total) {
    $$('[data-pay-label]', form).forEach(function (b) {
      var k = b.getAttribute('data-pay-label'); if (k !== 'deposit' && k !== 'full') return;
      var t = k === 'full' ? T.payFull : T.payDeposit; if (!b.getAttribute('data-orig')) b.setAttribute('data-orig', b.textContent);
      b.textContent = total > 0 && t ? t.replace(':amount', money(due(k, total))) : b.getAttribute('data-orig');
    });
  }

  function renderStaff(ids) {
    var box = $('#staff-opts'); var list = eligibleStaff(ids);
    if (!list.some(function (s) { return String(s.id) === String(staffChoice); })) staffChoice = 'any';
    var html = '<label class="staff-opt"><input type="radio" name="staff" value="any"' + (staffChoice === 'any' ? ' checked' : '') + '>' + ANY_ICON + '<b>' + esc(T.any) + '</b></label>';
    list.forEach(function (s) {
      var pic = s.photo ? '<img src="' + esc(s.photo) + '" alt="">' : '<span class="avatar c' + ((s.id % 6) + 1) + '" style="display:grid;place-items:center;color:#fff;font-weight:700">' + esc(s.name.charAt(0)) + '</span>';
      html += '<label class="staff-opt"><input type="radio" name="staff" value="' + s.id + '"' + (String(s.id) === String(staffChoice) ? ' checked' : '') + '>' + pic + '<b>' + esc(s.name) + '</b>' + (s.title ? '<small>' + esc(s.title) + '</small>' : '') + '</label>';
    });
    box.innerHTML = html;
  }

  function group(t) { var h = +t.slice(0, 2); return h < 12 ? 'morning' : (h < 17 ? 'afternoon' : 'evening'); }
  function loadSlots() {
    clearTimeout(timer);
    timer = setTimeout(function () {
      var ids = selected(); var d = $('#date').value; var box = $('#slots');
      if (!ids.length || !d) { box.innerHTML = ''; update(); return; }
      box.innerHTML = '<span class="msg">' + esc(T.loading) + '</span>';
      var q = new URLSearchParams(); ids.forEach(function (i) { q.append('services[]', i); }); q.set('staff', staffChoice); q.set('date', d);
      fetch(B.slotsUrl + '?' + q.toString(), { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (res) {
        var slots = res.slots || [];
        if (!slots.length) { box.innerHTML = '<span class="msg">' + esc(T.noSlots) + '</span>'; time = ''; timeLabel = ''; update(); return; }
        var found = false, last = '', html = '';
        slots.forEach(function (s) {
          var g = group(s.time); if (g !== last && T[g]) { html += '<span class="grp">' + esc(T[g]) + '</span>'; last = g; }
          var on = s.time === time; if (on) { found = true; timeLabel = s.label; }
          html += '<label class="slot"><input type="radio" name="time" value="' + s.time + '" data-label="' + esc(s.label) + '"' + (on ? ' checked' : '') + '><span>' + esc(s.label) + '</span></label>';
        });
        box.innerHTML = html;
        if (!found) { time = ''; timeLabel = ''; }
        update();
      }).catch(function () { box.innerHTML = '<span class="error">' + esc(T.error) + '</span>'; });
    }, 150);
  }

  /* ---------- sticky bottom bar (phones and tablets) ---------- */
  var bar = $('#book-bar'), barBtn = $('#bb-go');
  function nextStep() {
    var ids = selected();
    if (!ids.length) return { el: $('#st-svc'), label: T.pickService };
    if (!$('input[name="time"]:checked', form)) return { el: $('#st-date'), label: T.chooseTime, focus: '#date' };
    if (!($('#b-name').value.trim() && $('#b-phone').value.trim().length >= 6)) return { el: $('#st-you'), label: T.addDetails, focus: !$('#b-name').value.trim() ? '#b-name' : '#b-phone' };
    return null;
  }
  function updateBar(ids) {
    if (!bar) return;
    var show = ids.length > 0; bar.classList.toggle('show', show); document.body.classList.toggle('has-book-bar', show);
    if (!show) return;
    var ch = choice(), total = totalOf(ids);
    $('#bb-total').textContent = money(total);
    $('#bb-meta').textContent = (ids.length === 1 ? (T.service1 || '1') : (T.servicesN || ':n').replace(':n', ids.length)) + ' · ' + dur(minsOf(ids)) + (time && timeLabel ? ' · ' + timeLabel : '');
    var n = nextStep();
    barBtn.textContent = n ? n.label : ($('#go-t').textContent || T.confirm);
  }
  if (barBtn) barBtn.addEventListener('click', function () {
    var n = nextStep();
    if (!n) { var go = $('#go'); if (!go.disabled) { if (form.requestSubmit) form.requestSubmit(go); else go.click(); } return; }
    n.el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    if (n.focus) setTimeout(function () { var f = $(n.focus); if (f && f.offsetParent) { try { f.focus({ preventScroll: true }); } catch (e) { f.focus(); } } }, 450);
  });

  function update() {
    var ids = selected(); var has = ids.length > 0; var t = $('input[name="time"]:checked', form);
    lock('st-staff', !has); lock('st-date', !has); lock('st-you', !has || !t); lock('st-pay', !has || !t);
    var detailsOk = $('#b-name').value.trim() && $('#b-phone').value.trim().length >= 6;
    var ok = has && !!t && detailsOk;
    $('#st-date').classList.toggle('done', has && !!t);
    $('#st-you').classList.toggle('done', !!ok);
    $('#go').disabled = !ok;
    var ch = choice(); var prov = $('#prov');
    if (prov) prov.style.display = ch !== 'cash' ? 'block' : 'none';
    var tt = $('#go-t'); if (!tt.getAttribute('data-orig')) tt.setAttribute('data-orig', tt.textContent);
    tt.textContent = ch !== 'cash' && has && T.payNow ? T.payNow.replace(':amount', money(due(ch, totalOf(ids)))) : tt.getAttribute('data-orig');
    renderSummary(ids);
    updateBar(ids);
  }

  form.addEventListener('change', function (e) {
    if (e.target.matches('input[name="services[]"]')) { var ids = selected(); renderSummary(ids); renderStaff(ids); loadSlots(); }
    else if (e.target.matches('input[name="staff"]')) { staffChoice = e.target.value; time = ''; timeLabel = ''; loadSlots(); }
    else if (e.target.id === 'date') { time = ''; timeLabel = ''; markDay(); loadSlots(); }
    else if (e.target.matches('input[name="time"]')) { time = e.target.value; timeLabel = e.target.getAttribute('data-label') || ''; }
    update();
  });
  form.addEventListener('input', update);
  form.addEventListener('submit', function (e) { if ($('#go').disabled) { e.preventDefault(); } });

  renderDays();
  var ids0 = selected(); renderStaff(ids0); update(); if (ids0.length && $('#date').value) { markDay(); loadSlots(); }
  if (B.old.choice) { var r = $('input[name="payment_choice"][value="' + B.old.choice + '"]'); if (r) { r.checked = true; update(); } }
})();
