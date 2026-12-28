(function () {
  // Poll for new orders and show who placed them.
  var KEY = 'tcw-last-order', memory = null;
  function read() { try { var v = localStorage.getItem(KEY); return v === null ? memory : +v; } catch (e) { return memory; } }
  function write(v) { memory = v; try { localStorage.setItem(KEY, v); } catch (e) {} }
  function show(o) {
    var stack = document.querySelector('.toasts');
    if (!stack) { stack = document.createElement('div'); stack.className = 'toasts'; stack.setAttribute('role', 'status'); document.body.appendChild(stack); }
    var t = document.createElement('div'), title = document.createElement('b'), info = document.createElement('span'), link = document.createElement('a'), x = document.createElement('button');
    title.textContent = 'New order from ' + o.customer_name;
    info.textContent = o.order_number + ' · ' + o.order_type.replace('_', '-') + ' · $' + (+o.total_amount).toFixed(2);
    link.href = 'orders.php'; link.textContent = 'View orders';
    x.type = 'button'; x.textContent = '×'; x.setAttribute('aria-label', 'Dismiss'); x.onclick = function () { t.remove(); };
    t.append(title, info, link, x); stack.appendChild(t);
    setTimeout(function () { t.remove(); }, 15000);
  }
  function badge(n) {
    document.querySelectorAll('[data-new-count]').forEach(function (el) { el.textContent = n; el.hidden = !n; });
    var dot = document.querySelector('.dot'); if (dot) dot.hidden = !n;
  }
  var busy = false;
  function poll() {
    if (busy) return; busy = true;
    var last = read();
    fetch('notify.php?after=' + (last === null ? 2147483647 : last), { headers: { Accept: 'application/json' }, cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        badge(d.count);
        // Another tab may have announced these while this request was running.
        if (read() === last) {
          if (last !== null && d.latest >= last) d.orders.forEach(show);
          write(d.latest);
        }
      })
      .catch(function () {})
      .then(function () { busy = false; });
  }
  poll(); setInterval(poll, 10000);

  var side = document.querySelectorAll('[data-side]');
  side.forEach(function (b) { b.addEventListener('click', function () { document.body.classList.toggle('side-toggled'); }); });

  var q = document.getElementById('q');
  if (q) q.addEventListener('input', function () {
    var v = q.value.trim().toLowerCase();
    document.querySelectorAll('.content tbody tr, .content .list li, .content .kitchen-card, .content .order-item').forEach(function (row) {
      if (row.querySelector('th')) return;
      row.style.display = row.textContent.toLowerCase().indexOf(v) > -1 ? '' : 'none';
    });
  });

  var box = document.getElementById('chart');
  if (!box) return;
  var data = JSON.parse(box.dataset.series), range = 'year', metric = 1;
  var NS = 'http://www.w3.org/2000/svg';
  function el(tag, attrs, parent, text) {
    var n = document.createElementNS(NS, tag);
    for (var k in attrs) n.setAttribute(k, attrs[k]);
    if (text !== undefined) n.textContent = text;
    if (parent) parent.appendChild(n);
    return n;
  }
  function draw() {
    var rows = data[range], W = Math.max(280, box.clientWidth), H = 260, L = 52, R = 14, T = 14, B = 30;
    var max = Math.max.apply(null, rows.map(function (r) { return r[metric]; }));
    var step = Math.pow(10, Math.floor(Math.log10(max / 4 || 1)));
    var unit = [1, 2, 5, 10].map(function (m) { return m * step; }).filter(function (s) { return s * 4 >= max; })[0] || 1;
    var top = Math.max(unit * 4, 4), color = metric === 1 ? '#ff5a1f' : '#6c5ce7';
    function fmt(v) { return (metric === 1 ? '$' : '') + (v >= 1000 ? +(v / 1000).toFixed(1) + 'k' : +v.toFixed(2)); }
    function x(i) { return L + i * (W - L - R) / (rows.length - 1); }
    function y(v) { return T + (1 - v / top) * (H - T - B); }
    box.textContent = '';
    var svg = el('svg', { viewBox: '0 0 ' + W + ' ' + H, width: '100%', height: H, role: 'img', 'aria-label': metric === 1 ? 'Revenue chart' : 'Orders chart' }, box);
    for (var g = 0; g <= 4; g++) {
      var v = top * g / 4;
      el('line', { x1: L, x2: W - R, y1: y(v), y2: y(v), stroke: '#e9ebf2', 'stroke-dasharray': '4 4' }, svg);
      el('text', { x: L - 8, y: y(v) + 4, 'text-anchor': 'end' }, svg, fmt(v));
    }
    var line = rows.map(function (r, i) {
      if (!i) return 'M' + x(0) + ' ' + y(r[metric]);
      var mid = (x(i - 1) + x(i)) / 2;
      return 'C' + mid + ' ' + y(rows[i - 1][metric]) + ' ' + mid + ' ' + y(r[metric]) + ' ' + x(i) + ' ' + y(r[metric]);
    }).join('');
    el('path', { d: line + 'L' + x(rows.length - 1) + ' ' + y(0) + 'L' + L + ' ' + y(0) + 'Z', fill: color, opacity: .1 }, svg);
    el('path', { d: line, fill: 'none', stroke: color, 'stroke-width': 2.5 }, svg);
    var every = Math.ceil(rows.length / Math.max(2, Math.floor((W - L) / 58)));
    rows.forEach(function (r, i) {
      if ((rows.length - 1 - i) % every === 0) el('text', { x: x(i), y: H - 8, 'text-anchor': i === rows.length - 1 ? 'end' : 'middle' }, svg, r[0]);
      var dot = el('circle', { cx: x(i), cy: y(r[metric]), r: 7, fill: color, class: 'pt' }, svg);
      el('title', {}, dot, r[0] + ': ' + (metric === 1 ? '$' + r[1].toFixed(2) : r[2] + ' orders'));
    });
    var total = rows.reduce(function (s, r) { return s + r[metric]; }, 0);
    document.getElementById('chartSub').textContent = { week: 'Last 7 days', month: 'Last 30 days', year: 'Last 12 months' }[range] + ' · ' + (metric === 1 ? '$' + total.toFixed(2) : total + ' orders');
  }
  function bind(sel, fn) {
    document.querySelectorAll(sel + ' button').forEach(function (b) {
      b.addEventListener('click', function () {
        b.parentNode.querySelectorAll('button').forEach(function (o) { o.classList.toggle('on', o === b); });
        fn(b.dataset.v); draw();
      });
    });
  }
  bind('[data-range]', function (v) { range = v; });
  bind('[data-metric]', function (v) { metric = +v; });
  addEventListener('resize', draw);
  draw();
})();
