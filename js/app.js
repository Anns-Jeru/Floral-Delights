/* Floral Delights – tiny UI helpers (all real validation happens on the server) */
document.addEventListener('DOMContentLoaded', function () {

  // Auto-hide flash messages after a few seconds
  document.querySelectorAll('.flash').forEach(function (el) {
    setTimeout(function () { el.style.opacity = '0'; setTimeout(function () { el.remove(); }, 400); }, 6000);
  });

  // Live totals on the checkout page (server recalculates everything on submit)
  var box = document.getElementById('order-summary');
  if (box) {
    var sub = parseInt(box.dataset.subtotal, 10) || 0;
    var cod = parseInt(box.dataset.codFee, 10) || 0;
    var fees = JSON.parse(box.dataset.fees || '{}');
    var fmt = function (n) { return '₹' + n.toLocaleString('en-IN'); };
    var update = function () {
      var d = document.querySelector('input[name="delivery"]:checked');
      var p = document.querySelector('input[name="payment"]:checked');
      var df = d ? (fees[d.value] || 0) : 0;
      var cf = (p && p.value === 'cod') ? cod : 0;
      document.getElementById('sum-delivery').textContent = df ? fmt(df) : 'Free';
      document.getElementById('row-cod').style.display = cf ? 'flex' : 'none';
      document.getElementById('sum-total').textContent = fmt(sub + df + cf);
    };
    document.querySelectorAll('input[name="delivery"], input[name="payment"]').forEach(function (i) {
      i.addEventListener('change', update);
    });
    update();
  }

  // Confirm before destructive actions
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
  });
});
