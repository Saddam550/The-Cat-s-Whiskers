(function () {
  var form = document.getElementById('order-form'), products = [].slice.call(document.querySelectorAll('.product'));
  var cart = document.getElementById('cart'), bar = document.querySelector('.cart-bar'), toast = document.getElementById('toast');
  var button = form.querySelector('.place'), timer;
  function money(n) { return '$' + n.toFixed(2); }
  function set(id, text) { var el = document.getElementById(id); if (el) el.textContent = text; }
  function notify(text) {
    toast.textContent = text; toast.hidden = false;
    clearTimeout(timer); timer = setTimeout(function () { toast.hidden = true; }, 3500);
  }
  function totals() {
    var sum = 0, count = 0;
    cart.textContent = '';
    products.forEach(function (p) {
      var q = +p.querySelector('input').value || 0, line = q * +p.dataset.price;
      p.classList.toggle('picked', q > 0);
      if (!q) return;
      sum += line; count += q;
      var li = document.createElement('li'), name = document.createElement('span'), price = document.createElement('b');
      name.textContent = q + ' × ' + p.dataset.name; price.textContent = money(line);
      li.append(name, price); cart.appendChild(li);
    });
    var tax = sum * window.ORDER.taxRate / 100;
    var tip = Math.round(sum * (+form.elements.tip_percent.value)) / 100;
    var fee = sum && form.elements.order_type.value === 'delivery' ? window.ORDER.fee : 0;
    var all = sum + tax + tip + fee;
    set('subtotal', money(sum)); set('tax', money(tax)); set('tip', money(tip)); set('fee', money(fee)); set('total', money(all));
    document.querySelectorAll('[data-row]').forEach(function (el) { el.hidden = !(el.dataset.row === 'tip' ? tip : fee); });
    set('bar-count', count + (count === 1 ? ' item' : ' items')); set('bar-total', money(all));
    document.getElementById('cart-empty').hidden = count > 0;
    bar.dataset.count = count; showBar();
  }
  var checkoutSeen = false;
  function showBar() { bar.hidden = !(+bar.dataset.count) || checkoutSeen; }
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (e) { checkoutSeen = e[0].isIntersecting; showBar(); }).observe(button);
  }
  products.forEach(function (p) {
    var input = p.querySelector('input');
    function clamp() { input.value = Math.max(0, Math.min(30, Math.floor(+input.value || 0))); }
    p.querySelectorAll('[data-step]').forEach(function (b) {
      b.addEventListener('click', function () {
        var before = +input.value || 0;
        input.value = before + +b.dataset.step; clamp(); totals();
        if (+input.value > before) notify(p.dataset.name + ' added to your order');
      });
    });
    input.addEventListener('input', totals);
    input.addEventListener('change', function () { clamp(); totals(); });
  });

  var cat = '', find = document.getElementById('find');
  function filter() {
    var q = find.value.trim().toLowerCase(), shown = 0;
    products.forEach(function (p) {
      var ok = (!cat || p.dataset.cat === cat) && p.textContent.toLowerCase().indexOf(q) > -1;
      p.hidden = !ok; if (ok) shown++;
    });
    document.getElementById('no-match').hidden = shown > 0 || !products.length;
  }
  find.addEventListener('input', filter);
  find.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
  document.querySelectorAll('.chips button').forEach(function (b) {
    b.addEventListener('click', function () {
      cat = b.dataset.cat; filter();
      document.querySelectorAll('.chips button').forEach(function (o) { o.classList.toggle('on', o === b); });
    });
  });

  var address = document.getElementById('address');
  form.querySelectorAll('[name=order_type]').forEach(function (r) {
    r.addEventListener('change', function () {
      var delivery = r.value === 'delivery';
      address.hidden = !delivery; address.querySelector('textarea').required = delivery; totals();
    });
  });

  form.elements.tip_percent.addEventListener('change', totals);

  form.addEventListener('submit', function (e) {
    var picked = products.some(function (p) { return +p.querySelector('input').value > 0; });
    if (!picked) { e.preventDefault(); notify('Please add at least one dish first.'); return; }
    var name = form.elements.customer_name.value.trim();
    button.disabled = true; button.textContent = 'Placing order…';
    notify('Sending your order, ' + name + '…');
  });
  // Coming back with the browser's Back button must not leave the button locked.
  addEventListener('pageshow', function () { button.disabled = !window.ORDER.open; button.textContent = 'Place order'; totals(); });

  var done = document.getElementById('done');
  if (done) {
    var close = document.getElementById('done-close');
    close.focus();
    close.addEventListener('click', function () { done.remove(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') done.remove(); });
  }
  var error = document.querySelector('.order-error');
  if (error) error.scrollIntoView({ block: 'center' });
  totals();
})();
