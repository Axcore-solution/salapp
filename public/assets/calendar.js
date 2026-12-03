/* Salapp calendar: day / week / month / per-staff views, hover tooltip, details drawer, click-to-book, drag-to-reschedule.
   Vanilla JS, no dependencies. All text comes from window.CAL.i18n (server translated); dates use Intl in the page language. */
(function () {
  'use strict';
  var CFG = window.CAL || {}; var T = CFG.i18n || {};
  var root = document.getElementById('cal'); if (!root) return;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var I = window.I18N || {};
  var ZOOMS = [40, 56, 72, 96, 128];
  var touchDev = !!(window.matchMedia && window.matchMedia('(pointer:coarse)').matches);
  var HH = (function () { var v = 0; try { v = +localStorage.getItem('salapp-cal-hh'); } catch (e) {} return ZOOMS.indexOf(v) >= 0 ? v : (touchDev ? 96 : 56); })(); // pixels per hour (zoomable)
  function isDark() { return document.documentElement.getAttribute('data-theme') === 'dark'; }
  // per-staff colours are tuned for contrast on the dark surface (lift lightness, keep hue)
  function tune(hex) {
    if (!isDark()) return hex;
    var m = /^#?([0-9a-f]{6})$/i.exec(String(hex || '')); if (!m) return hex;
    var n = parseInt(m[1], 16), r = (n >> 16) / 255, g = ((n >> 8) & 255) / 255, b = (n & 255) / 255;
    var mx = Math.max(r, g, b), mn = Math.min(r, g, b), l = (mx + mn) / 2, h = 0, sat = 0, d = mx - mn;
    if (d) { sat = l > .5 ? d / (2 - mx - mn) : d / (mx + mn); if (mx === r) h = ((g - b) / d + (g < b ? 6 : 0)); else if (mx === g) h = (b - r) / d + 2; else h = (r - g) / d + 4; h /= 6; }
    l = Math.max(l, .66); sat = Math.min(Math.max(sat, .45), .85);
    var q = l < .5 ? l * (1 + sat) : l + sat - l * sat, pp = 2 * l - q;
    function f(t) { if (t < 0) t += 1; if (t > 1) t -= 1; if (t < 1 / 6) return pp + (q - pp) * 6 * t; if (t < 1 / 2) return q; if (t < 2 / 3) return pp + (q - pp) * (2 / 3 - t) * 6; return pp; }
    var out = [f(h + 1 / 3), f(h), f(h - 1 / 3)].map(function (x) { var v = Math.round(x * 255).toString(16); return v.length < 2 ? '0' + v : v; });
    return '#' + out.join('');
  }
  var DOW = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
  var STATUS_COLORS = { pending_payment: '#d68910', confirmed: '#7a1f56', checked_in: '#2f6f8f', completed: '#3d8a5f', cancelled: '#8b90a8', no_show: '#c0392b', expired: '#8b90a8' };
  var state = { view: CFG.view || 'staff', date: CFG.date, staff: '', status: '', colorBy: 'staff', data: { events: [], staff: [] }, loading: false };
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var loc = CFG.locale || 'en-US';
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; };
  var toast = function (type, title, msg) { if (window.GM && GM.toast) GM.toast(type, title, msg); };

  /* ---------- date helpers (dates are salon-local "YYYY-MM-DD" strings, never timezone converted) ---------- */
  function utc(d) { var p = d.split('-'); return new Date(Date.UTC(+p[0], +p[1] - 1, +p[2])); }
  function str(dt) { return dt.getUTCFullYear() + '-' + pad(dt.getUTCMonth() + 1) + '-' + pad(dt.getUTCDate()); }
  function addDays(d, n) { var x = utc(d); x.setUTCDate(x.getUTCDate() + n); return str(x); }
  function dow(d) { return utc(d).getUTCDay(); }
  function weekStart(d) { var w = dow(d); return addDays(d, -((w + 6) % 7)); }
  function fmt(d, opts) { return new Intl.DateTimeFormat(loc, Object.assign({ timeZone: 'UTC' }, opts)).format(utc(d)); }
  function fmtTime(min) { return new Intl.DateTimeFormat(loc, { hour: 'numeric', minute: min % 60 ? '2-digit' : undefined, timeZone: 'UTC' }).format(new Date(Date.UTC(2000, 0, 1, Math.floor(min / 60) % 24, min % 60))); }
  function minutesOf(s) { return +s.slice(11, 13) * 60 + +s.slice(14, 16); }
  function isMobile() { return window.innerWidth < 760; }

  function range() {
    var d = state.date;
    if (isMobile() && state.view !== 'month') { return state.view === 'day' || state.view === 'staff' ? [d, d] : [weekStart(d), addDays(weekStart(d), 6)]; }
    if (state.view === 'week') { var w = weekStart(d); return [w, addDays(w, 6)]; }
    if (state.view === 'month') { var f = d.slice(0, 8) + '01'; var s = weekStart(f); return [s, addDays(s, 41)]; }
    return [d, d];
  }

  /* ---------- data ---------- */
  var cache = {}; var inflight = null;
  function load(force) {
    var r = range(); var key = r[0] + '|' + r[1];
    if (!force && cache[key]) { state.data = cache[key]; render(); return; }
    state.loading = true; root.classList.add('is-loading');
    if (inflight && inflight.abort) inflight.abort();
    var ctl = window.AbortController ? new AbortController() : null; inflight = ctl;
    fetch(CFG.eventsUrl + '?from=' + r[0] + '&to=' + r[1], { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', signal: ctl ? ctl.signal : undefined })
      .then(function (res) { if (!res.ok) throw new Error(res.status); return res.json(); })
      .then(function (d) { cache[key] = d; state.data = d; state.loading = false; root.classList.remove('is-loading'); render(); })
      .catch(function (e) { if (e && e.name === 'AbortError') return; state.loading = false; root.classList.remove('is-loading'); toast('error', T.error || 'Error'); });
  }
  function bust() { cache = {}; }

  function visibleEvents() {
    return state.data.events.filter(function (e) { return (!state.staff || String(e.staff_id) === state.staff) && (!state.status || e.status === state.status); });
  }
  function visibleStaff() { return state.data.staff.filter(function (s) { return !state.staff || String(s.id) === state.staff; }); }
  function colorOf(e) { var c; if (state.colorBy === 'status') c = STATUS_COLORS[e.status] || '#7a1f56'; else { var s = state.data.staff.filter(function (x) { return x.id === e.staff_id; })[0]; c = s ? s.color : '#7a1f56'; } return tune(c); }

  /* ---------- working hours ---------- */
  function windowsFor(staff, date) {
    for (var i = 0; i < (staff.off || []).length; i++) { var o = staff.off[i]; if (o[0] <= date && o[1] >= date) return null; }
    var w = (staff.hours || {})[DOW[dow(date)]] || [];
    return w.map(function (x) { return [+x[0].slice(0, 2) * 60 + +x[0].slice(3, 5), +x[1].slice(0, 2) * 60 + +x[1].slice(3, 5)]; });
  }
  function unionWindows(staffList, date) {
    var all = []; var anyAvail = false;
    staffList.forEach(function (s) { var w = windowsFor(s, date); if (w) { anyAvail = true; all = all.concat(w); } });
    all.sort(function (a, b) { return a[0] - b[0]; });
    var out = []; all.forEach(function (w) { var l = out[out.length - 1]; if (l && w[0] <= l[1]) l[1] = Math.max(l[1], w[1]); else out.push([w[0], w[1]]); });
    return { windows: out, leave: !anyAvail && staffList.length > 0 };
  }
  function visibleHours(dates, staffList, events) {
    var lo = 24 * 60, hi = 0;
    dates.forEach(function (d) { staffList.forEach(function (s) { (windowsFor(s, d) || []).forEach(function (w) { lo = Math.min(lo, w[0]); hi = Math.max(hi, w[1]); }); }); });
    events.forEach(function (e) { if (dates.indexOf(e.date) < 0) return; lo = Math.min(lo, minutesOf(e.start)); hi = Math.max(hi, e.end.slice(0, 10) === e.start.slice(0, 10) ? minutesOf(e.end) : 24 * 60); });
    if (lo >= hi) { lo = 9 * 60; hi = 18 * 60; }
    lo = Math.max(0, Math.floor(lo / 60) * 60 - 60); hi = Math.min(24 * 60, Math.ceil(hi / 60) * 60 + 60);
    if (hi - lo < 6 * 60) hi = Math.min(24 * 60, lo + 6 * 60);
    return [lo, hi];
  }

  /* ---------- lane layout for overlapping events ---------- */
  function lanes(evs) {
    var items = evs.map(function (e) { return { e: e, s: minutesOf(e.start), en: e.end.slice(0, 10) === e.start.slice(0, 10) ? minutesOf(e.end) : 24 * 60 }; }).sort(function (a, b) { return a.s - b.s || b.en - a.en; });
    var cluster = [], end = -1, out = [];
    function flush() { var n = 0; cluster.forEach(function (c) { n = Math.max(n, c.lane + 1); }); cluster.forEach(function (c) { c.n = n; out.push(c); }); cluster = []; }
    var laneEnds = [];
    items.forEach(function (it) {
      if (cluster.length && it.s >= end) { flush(); laneEnds = []; end = -1; }
      var l = 0; while (laneEnds[l] > it.s) l++; laneEnds[l] = it.en; it.lane = l; cluster.push(it); end = Math.max(end, it.en);
    });
    if (cluster.length) flush();
    return out;
  }

  /* ---------- rendering ---------- */
  function title() {
    var d = state.date;
    if (state.view === 'month') return fmt(d, { month: 'long', year: 'numeric' });
    if (state.view === 'week' || (isMobile() && state.view !== 'day' && state.view !== 'staff')) {
      var a = weekStart(d), b = addDays(a, 6);
      try { return new Intl.DateTimeFormat(loc, { timeZone: 'UTC', month: 'short', day: 'numeric', year: 'numeric' }).formatRange(utc(a), utc(b)); } catch (e) { return fmt(a, { month: 'short', day: 'numeric' }) + ' - ' + fmt(b, { month: 'short', day: 'numeric', year: 'numeric' }); }
    }
    if (window.innerWidth < 1024) return fmt(d, { weekday: 'short', month: 'short', day: 'numeric' });
    return fmt(d, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
  }

  function render() {
    $('#cal-title').textContent = title();
    $$('.cal-views button').forEach(function (b) { var on = b.dataset.view === state.view; b.classList.toggle('active', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
    var stage = $('#cal-stage'); hideTip();
    if (isMobile() && state.view !== 'month') renderAgenda(stage);
    else if (state.view === 'month') renderMonth(stage);
    else renderGrid(stage);
    $('#cal-legend').innerHTML = legendHtml();
    try { var u = new URL(location.href); u.searchParams.set('view', state.view); u.searchParams.set('date', state.date); history.replaceState(null, '', u); } catch (e) {}
  }

  function legendHtml() {
    if (state.colorBy === 'status') return Object.keys(CFG.statuses || {}).filter(function (k) { return k !== 'expired'; }).map(function (k) { return '<span><i style="background:' + tune(STATUS_COLORS[k]) + '"></i>' + esc(CFG.statuses[k]) + '</span>'; }).join('');
    return visibleStaff().map(function (s) { return '<span><i style="background:' + esc(tune(s.color)) + '"></i>' + esc(s.name) + '</span>'; }).join('');
  }

  function evHtml(e, pos) {
    var c = colorOf(e); var dim = (e.status === 'cancelled' || e.status === 'no_show') ? ' is-dim' : ''; var pend = e.status === 'pending_payment' ? ' is-pending' : '';
    var h = pos.h; var small = h < 40 ? ' is-small' : '';
    var dep = e.deposit ? '<span class="cal-ev-dep' + (e.deposit.paid ? ' ok' : '') + '" title="' + esc(e.deposit.label) + '">$</span>' : '';
    return '<div class="cal-ev' + dim + pend + small + '" role="button" tabindex="0" data-id="' + e.id + '" data-drag="' + (e.draggable ? 1 : 0) + '" style="--c:' + esc(c) + ';top:' + pos.top + 'px;height:' + h + 'px;left:' + pos.left + '%;width:calc(' + pos.w + '% - 4px)"' +
      ' aria-label="' + esc(e.startLabel + ', ' + e.client + ', ' + e.services.join(', ') + ', ' + e.statusLabel) + '">' +
      '<div class="cal-ev-t"><b>' + esc(e.startLabel) + '</b> ' + esc(e.client) + dep + '</div>' + (h >= 52 ? '<div class="cal-ev-s">' + esc(e.services.join(', ')) + '</div>' : '') + '</div>';
  }

  function colHtml(opts) {
    // opts: date, staffId, events, staffList, lo, hi
    var lo = opts.lo, hi = opts.hi, h = (hi - lo) / 60 * HH, off = '';
    var u = opts.staffOne ? { windows: windowsFor(opts.staffOne, opts.date) || [], leave: windowsFor(opts.staffOne, opts.date) === null } : unionWindows(opts.staffList, opts.date);
    if (u.leave) off = '<div class="cal-off" style="top:0;height:' + h + 'px"><span>' + esc(T.onLeave) + '</span></div>';
    else if (!u.windows.length) off = '<div class="cal-off" style="top:0;height:' + h + 'px"><span>' + esc(T.closed) + '</span></div>';
    else { var cur = lo; u.windows.forEach(function (w) { if (w[0] > cur) off += '<div class="cal-off" style="top:' + ((cur - lo) / 60 * HH) + 'px;height:' + ((Math.min(w[0], hi) - cur) / 60 * HH) + 'px"></div>'; cur = Math.max(cur, w[1]); }); if (cur < hi) off += '<div class="cal-off" style="top:' + ((cur - lo) / 60 * HH) + 'px;height:' + ((hi - cur) / 60 * HH) + 'px"></div>'; }
    var evs = lanes(opts.events).map(function (it) {
      var s = Math.max(it.s, lo), en = Math.min(it.en, hi); if (en <= s) return '';
      var w = 100 / it.n; return evHtml(it.e, { top: (s - lo) / 60 * HH, h: Math.max(22, (en - s) / 60 * HH - 2), left: it.lane * w, w: w - (it.n > 1 ? 1 : 0) });
    }).join('');
    var now = opts.date === CFG.today ? '<div class="cal-now" data-now style="top:0"></div>' : '';
    return '<div class="cal-col' + (opts.date === CFG.today ? ' is-today' : '') + '" data-date="' + opts.date + '" data-staff="' + (opts.staffId || '') + '" style="height:' + h + 'px">' + off + evs + now + '<div class="cal-ghost" hidden></div></div>';
  }

  function renderGrid(stage) {
    var staffList = visibleStaff(); var evs = visibleEvents(); var cols = [];
    var dates, byStaff = state.view === 'staff';
    dates = state.view === 'week' ? [0, 1, 2, 3, 4, 5, 6].map(function (i) { return addDays(weekStart(state.date), i); }) : [state.date];
    var hrs = visibleHours(dates, staffList, evs); var lo = hrs[0], hi = hrs[1]; stage.dataset.lo = lo;
    var head = '<div class="cal-corner"></div>', body = '';
    var gutter = ''; for (var m = lo; m < hi; m += 60) gutter += '<div class="cal-hour" style="height:' + HH + 'px"><span>' + esc(fmtTime(m)) + '</span></div>';
    if (byStaff) {
      if (!staffList.length) { stage.innerHTML = '<div class="empty"><h3>' + esc(T.none) + '</h3></div>'; return; }
      staffList.forEach(function (s) {
        head += '<div class="cal-colhead" title="' + esc(s.name) + '"><span class="dot" style="background:' + esc(tune(s.color)) + '"></span><b>' + esc(s.name) + '</b>' + (s.title ? '<small>' + esc(s.title) + '</small>' : '') + '</div>';
        body += colHtml({ date: state.date, staffId: s.id, events: evs.filter(function (e) { return e.staff_id === s.id && e.date === state.date; }), staffOne: s, lo: lo, hi: hi, staffList: [s] });
      });
    } else {
      dates.forEach(function (d) {
        var isT = d === CFG.today;
        head += '<button type="button" class="cal-colhead as-day' + (isT ? ' is-today' : '') + '" data-goto="' + d + '"><small>' + esc(fmt(d, { weekday: 'short' })) + '</small><b>' + esc(fmt(d, { day: 'numeric' })) + '</b>' + (state.view === 'day' ? '<small>' + esc(fmt(d, { month: 'long' })) + '</small>' : '') + '</button>';
        body += colHtml({ date: d, staffId: state.staff, events: evs.filter(function (e) { return e.date === d; }), staffList: staffList, lo: lo, hi: hi });
      });
    }
    var n = byStaff ? staffList.length : dates.length;
    stage.innerHTML = '<div class="cal-scroll"><div class="cal-grid cal-grid-' + (byStaff ? 'staff' : (state.view === 'week' ? 'week' : 'day')) + '" style="--n:' + n + ';--hh:' + HH + 'px"><div class="cal-head">' + head + '</div><div class="cal-body"><div class="cal-gutter">' + gutter + '</div>' + body + '</div></div></div>';
    var sc = $('.cal-scroll', stage); sc.dataset.hh = HH; var first = $('.cal-ev', stage);
    if (!stage.dataset.scrolled || stage.dataset.scrolled !== state.view + state.date) { stage.dataset.scrolled = state.view + state.date; var target = first ? Math.floor(parseFloat(first.style.top) / HH) * HH - 14 : (9 * 60 - lo) / 60 * HH - 14; sc.scrollTop = Math.max(0, target); }
    tickNow();
  }

  function tickNow() {
    var stage = $('#cal-stage'); var lo = +stage.dataset.lo || 0;
    var d = new Date(); var tz = null;
    // "now" in the salon timezone
    try { var p = new Intl.DateTimeFormat('en-GB', { timeZone: CFG.tz, hour: '2-digit', minute: '2-digit', hour12: false }).formatToParts(d); var hh = +p.filter(function (x) { return x.type === 'hour'; })[0].value % 24; var mm = +p.filter(function (x) { return x.type === 'minute'; })[0].value; tz = hh * 60 + mm; } catch (e) {}
    if (tz == null) return;
    $$('[data-now]', stage).forEach(function (n) { n.style.top = ((tz - lo) / 60 * HH) + 'px'; });
  }
  setInterval(tickNow, 60000);

  function renderMonth(stage) {
    var r = range(); var evs = visibleEvents(); var month = state.date.slice(0, 7);
    var heads = ''; for (var i = 0; i < 7; i++) heads += '<div class="cal-mh">' + esc(fmt(addDays(r[0], i), { weekday: 'short' })) + '</div>';
    var cells = '';
    for (var k = 0; k < 42; k++) {
      var d = addDays(r[0], k); var list = evs.filter(function (e) { return e.date === d; }).sort(function (a, b) { return a.start < b.start ? -1 : 1; });
      if (isMobile()) {
        var dots = list.slice(0, 4).map(function (e) { return '<i class="cal-dot' + ((e.status === 'cancelled' || e.status === 'no_show') ? ' is-dim' : '') + '" style="--c:' + esc(colorOf(e)) + '"></i>'; }).join('');
        cells += '<div class="cal-cell' + (d.slice(0, 7) !== month ? ' is-out' : '') + (d === CFG.today ? ' is-today' : '') + '" data-date="' + d + '"><button type="button" class="cal-dn cal-dn-m" data-goto="' + d + '" aria-label="' + esc(fmt(d, { weekday: 'long', month: 'long', day: 'numeric' }) + (list.length ? ', ' + list.length : '')) + '"><span>' + esc(fmt(d, { day: 'numeric' })) + '</span>' + (list.length ? '<span class="cal-dots">' + dots + (list.length > 4 ? '<em>+' + (list.length - 4) + '</em>' : '') + '</span>' : '') + '</button></div>';
        continue;
      }
      var chips = list.slice(0, 3).map(function (e) { return '<div class="cal-chip' + ((e.status === 'cancelled' || e.status === 'no_show') ? ' is-dim' : '') + '" role="button" tabindex="0" data-id="' + e.id + '" style="--c:' + esc(colorOf(e)) + '"><i></i><b>' + esc(e.startLabel) + '</b> ' + esc(e.client) + '</div>'; }).join('');
      var more = list.length > 3 ? '<button type="button" class="cal-more" data-goto="' + d + '">' + esc((T.more || '+:n more').replace(':n', list.length - 3)) + '</button>' : '';
      cells += '<div class="cal-cell' + (d.slice(0, 7) !== month ? ' is-out' : '') + (d === CFG.today ? ' is-today' : '') + '" data-date="' + d + '"><button type="button" class="cal-dn" data-goto="' + d + '" aria-label="' + esc(fmt(d, { weekday: 'long', month: 'long', day: 'numeric' })) + '">' + esc(fmt(d, { day: 'numeric' })) + '</button>' + chips + more + '</div>';
    }
    stage.innerHTML = '<div class="cal-month"><div class="cal-mheads">' + heads + '</div><div class="cal-mgrid">' + cells + '</div></div>';
  }

  function renderAgenda(stage) {
    var r = range(); var evs = visibleEvents().sort(function (a, b) { return a.start < b.start ? -1 : 1; }); var out = '';
    for (var d = r[0]; d <= r[1]; d = addDays(d, 1)) {
      var list = evs.filter(function (e) { return e.date === d; });
      out += '<section class="cal-ag-day' + (d === CFG.today ? ' is-today' : '') + '"><h4>' + esc(fmt(d, { weekday: 'long', month: 'short', day: 'numeric' })) + '</h4>';
      if (!list.length) out += '<p class="cal-ag-none">' + esc(T.noneDay) + '</p>';
      list.forEach(function (e) {
        out += '<div class="cal-ag-ev' + ((e.status === 'cancelled' || e.status === 'no_show') ? ' is-dim' : '') + '" role="button" tabindex="0" data-id="' + e.id + '" style="--c:' + esc(colorOf(e)) + '"><div class="t"><b>' + esc(e.startLabel) + '</b><small>' + esc(e.duration) + '</small></div><div class="m"><b>' + esc(e.client) + '</b><small>' + esc(e.services.join(', ')) + ' · ' + esc(e.staff || '') + '</small></div><span class="badge plain badge-' + esc(e.tone) + '">' + esc(e.statusLabel) + '</span></div>';
      });
      out += '</section>';
    }
    stage.innerHTML = '<div class="cal-agenda">' + out + '</div>';
  }

  /* ---------- tooltip + drawer ---------- */
  var tip = null;
  function find(id) { return state.data.events.filter(function (e) { return String(e.id) === String(id); })[0]; }
  function detailRows(e) {
    var rows = [
      [T.client, '<b>' + esc(e.client) + '</b> · ' + esc(e.phone)], [T.services, esc(e.services.join(', '))], [T.staff, esc(e.staff || '-')],
      [T.when, esc(e.dateLabel) + '<br>' + esc(e.timeLabel) + ' · ' + esc(e.duration)], [T.total, esc(e.total)], [T.paid, esc(e.paid)], [T.balance, '<b>' + esc(e.balance) + '</b>'], [T.payment, esc(e.mode)]
    ];
    if (e.deposit) rows.push([e.deposit.title || T.deposit, esc(e.deposit.amount) + ' (' + e.deposit.percent + '%) · <span class="' + (e.deposit.paid ? 'ok' : 'warn') + '">' + esc(e.deposit.label) + '</span>']);
    if (e.notes) rows.push([T.notes, esc(e.notes)]);
    return rows.map(function (r) { return '<dt>' + esc(r[0]) + '</dt><dd>' + r[1] + '</dd>'; }).join('');
  }
  function showTip(el, e) {
    if (!tip) { tip = document.createElement('div'); tip.className = 'cal-tip'; tip.setAttribute('role', 'tooltip'); document.body.appendChild(tip); }
    tip.innerHTML = '<div class="cal-tip-h"><b>' + esc(e.client) + '</b><span class="badge plain badge-' + esc(e.tone) + '">' + esc(e.statusLabel) + '</span></div><dl>' + detailRows(e) + '</dl>';
    tip.classList.add('show'); var r = el.getBoundingClientRect(); var tr = tip.getBoundingClientRect();
    var x = r.right + 10; if (x + tr.width > window.innerWidth - 8) x = Math.max(8, r.left - tr.width - 10);
    var y = Math.min(window.innerHeight - tr.height - 8, Math.max(8, r.top)); tip.style.left = x + 'px'; tip.style.top = y + 'px';
  }
  function hideTip() { if (tip) tip.classList.remove('show'); }

  function moveHtml(e) {
    if (!CFG.canDrag || !e.draggable) return '';
    var opts = state.data.staff.map(function (s) { return '<option value="' + s.id + '"' + (s.id === e.staff_id ? ' selected' : '') + '>' + esc(s.name) + '</option>'; }).join('');
    return '<button type="button" class="btn btn-secondary btn-block cal-move-open" data-move-open>' + MOVE_ICON + esc(I.moveBooking || I.move || 'Move') + '</button>' +
      '<form class="cal-move" data-move-form data-id="' + esc(e.id) + '" hidden>' +
      '<label class="field"><span class="label">' + esc(I.date || 'Date') + '</span><input class="input" type="date" name="date" value="' + esc(e.date) + '" required></label>' +
      '<label class="field"><span class="label">' + esc(I.time || 'Time') + '</span><input class="input" type="time" name="time" step="' + (CFG.step * 60) + '" value="' + esc(e.start.slice(11, 16)) + '" required></label>' +
      '<label class="field"><span class="label">' + esc(T.staff || 'Staff') + '</span><select class="select" name="staff_id">' + opts + '</select></label>' +
      '<div class="cal-move-b"><button type="button" class="btn btn-secondary" data-move-cancel>' + esc(I.cancel || 'Cancel') + '</button><button type="submit" class="btn btn-primary">' + esc(I.save || 'Save') + '</button></div></form>';
  }
  var MOVE_ICON = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 9l-3 3 3 3"/><path d="M9 5l3-3 3 3"/><path d="M15 19l-3 3-3-3"/><path d="M19 9l3 3-3 3"/><path d="M2 12h20"/><path d="M12 2v20"/></svg>';
  var X_ICON = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
  function reschedule(id, date, time, staffId) {
    var body = new URLSearchParams({ date: date, time: time, staff_id: staffId });
    return fetch(CFG.rescheduleUrl.replace('__ID__', id), { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) { if (res.ok && res.j.ok) { toast('success', res.j.message || T.moved); bust(); load(true); return true; } toast('error', (res.j && res.j.message) || T.error); return false; })
      .catch(function () { toast('error', T.error); return false; });
  }
  document.addEventListener('click', function (ev) {
    if (!drawer || drawer.hidden) return;
    var o = ev.target.closest('[data-move-open]'); if (o) { var f = $('[data-move-form]', drawer); f.hidden = false; o.hidden = true; var i1 = $('input', f); if (i1) i1.focus(); return; }
    if (ev.target.closest('[data-move-cancel]')) { $('[data-move-form]', drawer).hidden = true; $('[data-move-open]', drawer).hidden = false; }
  });
  document.addEventListener('submit', function (ev) {
    var f = ev.target.closest && ev.target.closest('[data-move-form]'); if (!f) return;
    ev.preventDefault(); var fd = new FormData(f); var btn = $('button[type=submit]', f); if (btn) btn.classList.add('is-loading');
    reschedule(f.dataset.id, fd.get('date'), fd.get('time'), fd.get('staff_id')).then(function (ok) { if (btn) btn.classList.remove('is-loading'); if (ok) closeDrawer(); });
  });

  var drawer = null, lastFocus = null;
  function openDrawer(e) {
    hideTip(); lastFocus = document.activeElement;
    if (!drawer) { drawer = document.createElement('div'); drawer.className = 'cal-drawer-wrap'; document.body.appendChild(drawer); }
    drawer.innerHTML = '<div class="cal-drawer-bg" data-close></div><aside class="cal-drawer" role="dialog" aria-modal="true" aria-label="' + esc(e.client) + '"><div class="cal-drawer-h"><div><h3>' + esc(e.client) + '</h3><span class="badge plain badge-' + esc(e.tone) + '">' + esc(e.statusLabel) + '</span></div><button type="button" class="btn btn-ghost btn-icon" data-close aria-label="' + esc(window.I18N ? I18N.close : 'Close') + '">' + X_ICON + '</button></div><div class="cal-drawer-grab" aria-hidden="true"></div><dl class="cal-dl">' + detailRows(e) + '</dl><div class="cal-drawer-f">' + moveHtml(e) + '<a class="btn btn-primary btn-block" href="' + esc(e.url) + '">' + esc(T.open) + '</a></div></aside>';
    drawer.hidden = false; requestAnimationFrame(function () { drawer.classList.add('open'); var b = $('[data-close].btn', drawer); if (b) b.focus(); });
  }
  function closeDrawer() { if (!drawer || drawer.hidden) return; drawer.classList.remove('open'); setTimeout(function () { drawer.hidden = true; }, 180); if (lastFocus && lastFocus.focus) lastFocus.focus(); }

  /* ---------- interaction ---------- */
  var suppressClick = false;
  root.addEventListener('mouseover', function (ev) { var el = ev.target.closest('.cal-ev, .cal-chip, .cal-ag-ev'); if (!el || drag) return; var e = find(el.dataset.id); if (e && window.matchMedia('(hover:hover)').matches) showTip(el, e); });
  root.addEventListener('mouseout', function (ev) { var el = ev.target.closest('.cal-ev, .cal-chip, .cal-ag-ev'); if (el && !el.contains(ev.relatedTarget)) hideTip(); });
  root.addEventListener('focusin', function (ev) { var el = ev.target.closest('.cal-ev, .cal-chip'); if (!el) return; var e = find(el.dataset.id); if (e) showTip(el, e); });
  root.addEventListener('focusout', hideTip);
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') { hideTip(); closeDrawer(); }
    var el = ev.target.closest && ev.target.closest('.cal-ev, .cal-chip, .cal-ag-ev');
    if (el && (ev.key === 'Enter' || ev.key === ' ')) { ev.preventDefault(); var e = find(el.dataset.id); if (e) openDrawer(e); }
    if (/input|select|textarea/i.test(ev.target.tagName || '') || ev.metaKey || ev.ctrlKey || ev.altKey) return;
    if (ev.key === 't') go(CFG.today); else if (ev.key === 'ArrowLeft' && !el) step(-1); else if (ev.key === 'ArrowRight' && !el) step(1);
    else if (ev.key === 'n' && CFG.canCreate) location.href = CFG.createUrl + '?date=' + state.date;
  });
  document.addEventListener('click', function (ev) {
    if (ev.target.closest('[data-close]') && drawer) { closeDrawer(); return; }
    if (!root.contains(ev.target)) return;
    if (suppressClick) { suppressClick = false; return; }
    var g = ev.target.closest('[data-goto]'); if (g) { state.date = g.dataset.goto; if (state.view === 'month') state.view = 'staff'; load(); return; }
    var el = ev.target.closest('.cal-ev, .cal-chip, .cal-ag-ev'); if (el) { var e = find(el.dataset.id); if (e) openDrawer(e); return; }
    var col = ev.target.closest('.cal-col');
    if (col && CFG.canCreate) {
      var gh = ev.target.closest('.cal-ghost'); var t = gh && gh.dataset.t ? gh.dataset.t : slotTime(col, ev.clientY);
      var book = function () { location.href = CFG.createUrl + '?' + new URLSearchParams({ date: col.dataset.date, time: t, staff: col.dataset.staff || '' }).toString(); };
      if (ev.pointerType === 'touch' || ev.pointerType === 'pen' && touchDev) { // touch: first tap marks the slot, second tap on it books (no accidental bookings)
        if (gh && gh.dataset.t) return book();
        $$('.cal-ghost', root).forEach(function (g) { g.hidden = true; g.removeAttribute('data-t'); });
        var g = $('.cal-ghost', col), lo = +$('#cal-stage').dataset.lo, m = +t.slice(0, 2) * 60 + +t.slice(3);
        g.hidden = false; g.dataset.t = t; g.classList.add('is-touch'); g.style.top = ((m - lo) / 60 * HH) + 'px'; g.style.height = Math.max(CFG.step / 60 * HH, 44) + 'px'; g.textContent = '+ ' + fmtTime(m) + ' · ' + (I.bookHere || 'Book here');
        return;
      }
      book();
    }
  });
  function slotTime(col, clientY) {
    var lo = +$('#cal-stage').dataset.lo; var y = clientY - col.getBoundingClientRect().top; var m = lo + Math.floor(y / HH * 60 / CFG.step) * CFG.step;
    return pad(Math.floor(m / 60)) + ':' + pad(m % 60);
  }
  root.addEventListener('mousemove', function (ev) {
    if (drag || !window.matchMedia('(hover:hover)').matches) return; var col = ev.target.closest('.cal-col'); $$('.cal-ghost', root).forEach(function (g) { g.hidden = true; });
    if (!col || ev.target.closest('.cal-ev') || !CFG.canCreate) return;
    var g = $('.cal-ghost', col); var lo = +$('#cal-stage').dataset.lo; var t = slotTime(col, ev.clientY); var m = +t.slice(0, 2) * 60 + +t.slice(3);
    g.hidden = false; g.style.top = ((m - lo) / 60 * HH) + 'px'; g.style.height = (CFG.step / 60 * HH) + 'px'; g.textContent = '+ ' + fmtTime(m);
  });

  /* drag to reschedule (mouse / pen on grid views) */
  var drag = null;
  root.addEventListener('pointerdown', function (ev) {
    if (!CFG.canDrag || ev.pointerType === 'touch' || ev.button !== 0) return;
    var el = ev.target.closest('.cal-ev'); if (!el || el.dataset.drag !== '1') return;
    drag = { el: el, id: el.dataset.id, x: ev.clientX, y: ev.clientY, started: false, offY: ev.clientY - el.getBoundingClientRect().top };
  });
  window.addEventListener('pointermove', function (ev) {
    if (!drag) return;
    if (!drag.started) { if (Math.abs(ev.clientX - drag.x) + Math.abs(ev.clientY - drag.y) < 6) return; drag.started = true; drag.el.classList.add('is-dragging'); hideTip(); document.body.classList.add('cal-dragging'); }
    var r = drag.el.getBoundingClientRect();
    drag.el.style.transform = 'translate(' + (ev.clientX - drag.x) + 'px,' + (ev.clientY - drag.y) + 'px)';
    var under = document.elementsFromPoint(ev.clientX, ev.clientY).filter(function (n) { return n.classList && n.classList.contains('cal-col'); })[0];
    $$('.cal-col.drop', root).forEach(function (c) { c.classList.remove('drop'); }); if (under) under.classList.add('drop'); drag.col = under;
    drag.top = r.top;
  });
  window.addEventListener('pointerup', function (ev) {
    if (!drag) return; var d = drag; drag = null; document.body.classList.remove('cal-dragging'); $$('.cal-col.drop', root).forEach(function (c) { c.classList.remove('drop'); });
    if (!d.started) return; suppressClick = true; setTimeout(function () { suppressClick = false; }, 50);
    d.el.classList.remove('is-dragging'); d.el.style.transform = '';
    if (!d.col) return;
    var ev0 = find(d.id); var lo = +$('#cal-stage').dataset.lo; var y = (ev.clientY - d.offY) - d.col.getBoundingClientRect().top;
    var m = lo + Math.round(y / HH * 60 / CFG.step) * CFG.step; m = Math.max(0, Math.min(24 * 60 - 5, m));
    var time = pad(Math.floor(m / 60)) + ':' + pad(m % 60);
    if (d.col.dataset.date === ev0.date && time === ev0.start.slice(11, 16) && String(d.col.dataset.staff || ev0.staff_id) === String(ev0.staff_id)) return;
    reschedule(d.id, d.col.dataset.date, time, d.col.dataset.staff || ev0.staff_id);
  });

  /* ---------- toolbar ---------- */
  function step(n) {
    var v = state.view;
    if (v === 'month') { var p = state.date.split('-'); var dt = new Date(Date.UTC(+p[0], +p[1] - 1 + n, 1)); state.date = str(dt); }
    else if (v === 'week' || (isMobile() && v !== 'day' && v !== 'staff')) state.date = addDays(state.date, 7 * n); else state.date = addDays(state.date, n);
    load();
  }
  function go(d) { state.date = d; load(); }
  $('#cal-prev').addEventListener('click', function () { step(-1); });
  $('#cal-next').addEventListener('click', function () { step(1); });
  $('#cal-today').addEventListener('click', function () { go(CFG.today); });
  $('#cal-date').addEventListener('change', function (e) { if (e.target.value) go(e.target.value); });
  $$('.cal-views button').forEach(function (b) { b.addEventListener('click', function () { state.view = b.dataset.view; load(); }); });
  function zoom(dir) { var i = Math.max(0, Math.min(ZOOMS.length - 1, ZOOMS.indexOf(HH) + dir)); HH = ZOOMS[i]; try { localStorage.setItem('salapp-cal-hh', String(HH)); } catch (e) {} var sc = $('.cal-scroll'); var ratio = sc ? (sc.scrollTop + sc.clientHeight / 2) : 0; var oldHH = sc ? +sc.dataset.hh || HH : HH; render(); sc = $('.cal-scroll'); if (sc && oldHH) sc.scrollTop = Math.max(0, ratio * HH / oldHH - sc.clientHeight / 2); zoomState(); }
  function zoomState() { var zi = $('#cal-zoom-in'), zo = $('#cal-zoom-out'); if (zi) zi.disabled = HH >= ZOOMS[ZOOMS.length - 1]; if (zo) zo.disabled = HH <= ZOOMS[0]; }
  var zin = $('#cal-zoom-in'), zout = $('#cal-zoom-out'); if (zin) zin.addEventListener('click', function () { zoom(1); }); if (zout) zout.addEventListener('click', function () { zoom(-1); }); zoomState();
  document.addEventListener('themechange', function () { render(); });
  var fs = $('#cal-f-staff'); if (fs) fs.addEventListener('change', function () { state.staff = fs.value; render(); });
  $('#cal-f-status').addEventListener('change', function (e) { state.status = e.target.value; render(); });
  $('#cal-f-color').addEventListener('change', function (e) { state.colorBy = e.target.value; render(); });
  /* filters: inline on tablet/desktop, a bottom sheet on phones */
  var fbtn = $('#cal-filter-btn'), fbg = $('.cal-sheet-bg');
  function sheet(open) { root.classList.toggle('filters-open', open); if (fbg) fbg.hidden = !open; if (fbtn) fbtn.setAttribute('aria-expanded', open ? 'true' : 'false'); document.body.classList.toggle('cal-sheet-lock', open); if (!open && fbtn && fbtn.offsetParent) fbtn.focus(); }
  if (fbtn) fbtn.addEventListener('click', function () { sheet(!root.classList.contains('filters-open')); });
  $$('[data-filters-close]').forEach(function (b) { b.addEventListener('click', function () { sheet(false); }); });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && root.classList.contains('filters-open')) sheet(false); });
  function filterDot() { var dot = $('.cal-filter-dot'); if (dot) dot.hidden = !(state.staff || state.status || state.colorBy !== 'staff'); }
  $$('#cal-filters select').forEach(function (s) { s.addEventListener('change', filterDot); });
  var dj = $('#cal-date'); if (dj) dj.addEventListener('click', function () { try { if (dj.showPicker) dj.showPicker(); } catch (e) {} });
  var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { var was = root.dataset.mobile; var now = isMobile() ? '1' : '0'; if (was !== now) { root.dataset.mobile = now; load(); } else $('#cal-title').textContent = title(); }, 150); });
  root.dataset.mobile = isMobile() ? '1' : '0';
  load();
})();
