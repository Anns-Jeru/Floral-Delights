<?php
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();
$code  = $_GET['code'] ?? '';
$s = db()->prepare('SELECT * FROM orders WHERE order_code = ?');
$s->execute([$code]);
$o = $s->fetch();
if (!$o) { http_response_code(404); flash('error', 'Order not found.'); redirect('admin/orders.php'); }

if (is_post()) {
    csrf_verify();
    try {
        change_order_status(db(), (int)$o['id'], post('status'), (int)$admin['id'], post('note'));
        flash('success', 'Order status updated to “' . (STATUS_LABELS[post('status')] ?? '') . '”.');
    } catch (RuntimeException $ex) { flash('error', $ex->getMessage()); }
    redirect('admin/order.php?code=' . urlencode($code));
}

$items   = order_items_of((int)$o['id']);
$history = order_history_of((int)$o['id']);
$next    = order_transitions()[$o['status']] ?? [];

$pageTitle = 'Order ' . $o['order_code'];
require ROOT . '/includes/header.php';
require ROOT . '/includes/admin_nav.php';
?>
<div class="container">
  <p><a href="<?= e(url('admin/orders.php')) ?>">← All orders</a></p>
  <h2 class="page-title" style="margin-top:10px">Order <?= e($o['order_code']) ?> <?= status_badge($o['status']) ?></h2>

  <div class="detail-grid">
    <div class="card">
      <h2>Customer & delivery</h2>
      <p><strong><?= e($o['customer_name']) ?></strong></p>
      <p><?= e($o['email']) ?> &middot; <?= e($o['phone']) ?></p>
      <p><?= e($o['address']) ?>, <?= e($o['city']) ?> – <?= e($o['pin']) ?>, <?= e($o['state']) ?></p>
      <p>Speed: <?= e(DELIVERY_LABELS[$o['delivery_method']] ?? $o['delivery_method']) ?></p>
      <?php if ($o['gift_message']): ?><p>Gift message: “<?= e($o['gift_message']) ?>”</p><?php endif; ?>
      <p>Payment: <?= e(PAYMENT_LABELS[$o['payment_method']] ?? '') ?> – <strong><?= e(PAYSTATUS_LABELS[$o['payment_status']] ?? '') ?></strong></p>
      <p class="muted">Placed <?= e(fmt_date($o['placed_at'])) ?></p>
    </div>
    <div class="card">
      <h2>Update status</h2>
      <?php if ($next): ?>
        <form method="post">
          <?= csrf_field() ?>
          <div class="form-group"><label for="status">Move to</label>
            <select id="status" name="status">
              <?php foreach ($next as $n): ?><option value="<?= e($n) ?>"><?= e(STATUS_LABELS[$n]) ?></option><?php endforeach; ?>
            </select></div>
          <div class="form-group"><label for="note">Note <span class="muted">(optional, customer can see it)</span></label>
            <input id="note" name="note" maxlength="250" placeholder="e.g. Courier: Delhivery, tracking 12345"></div>
          <button class="btn-green" type="submit">Update</button>
        </form>
        <p class="muted" style="margin-top:10px">Cancelling returns the items to stock<?= $o['payment_status'] === 'paid' ? ' and flags the payment as “refund due”' : '' ?>.</p>
      <?php else: ?>
        <p class="muted">This order is <?= e(strtolower(STATUS_LABELS[$o['status']])) ?> – no further changes possible.</p>
      <?php endif; ?>
      <h2 style="margin-top:22px">History</h2>
      <ul class="timeline">
        <?php foreach ($history as $h): ?>
          <li><strong><?= e(STATUS_LABELS[$h['status']] ?? $h['status']) ?></strong>
            <?php if ($h['note']): ?> – <?= e($h['note']) ?><?php endif; ?><br>
            <span class="muted"><?= e(fmt_date($h['changed_at'])) ?><?= $h['by_name'] ? ' · ' . e($h['by_name']) : '' ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="table-wrap"><table class="table">
    <thead><tr><th>Item</th><th>Unit price</th><th>Qty</th><th class="text-right">Line total</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr><td><?= e($it['name']) ?></td><td><?= money($it['price']) ?></td><td><?= (int)$it['qty'] ?></td><td class="text-right"><?= money($it['line_total']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="totals-box">
    <div class="totals-row"><span>Subtotal</span><span><?= money($o['subtotal']) ?></span></div>
    <div class="totals-row"><span>Delivery</span><span><?= $o['delivery_fee'] ? money($o['delivery_fee']) : 'Free' ?></span></div>
    <?php if ($o['cod_fee']): ?><div class="totals-row"><span>COD fee</span><span><?= money($o['cod_fee']) ?></span></div><?php endif; ?>
    <div class="totals-row grand"><span>Total</span><span><?= money($o['total']) ?></span></div>
  </div>
</div>
<?php require ROOT . '/includes/footer.php'; ?>
