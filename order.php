<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login('orders.php');
$code = $_GET['code'] ?? '';
$s = db()->prepare('SELECT * FROM orders WHERE order_code = ? AND user_id = ?');   // customers only ever see their own orders
$s->execute([$code, $user['id']]);
$o = $s->fetch();
if (!$o) { http_response_code(404); flash('error', 'Order not found.'); redirect('orders.php'); }

if (is_post()) {
    csrf_verify();
    if (post('action') === 'cancel') {
        if ($o['status'] !== 'pending') {
            flash('error', 'This order can no longer be cancelled online. Please contact us.');
        } else {
            try {
                change_order_status(db(), (int)$o['id'], 'cancelled', (int)$user['id'], 'Cancelled by customer');
                flash('success', 'Your order has been cancelled.');
            } catch (RuntimeException $ex) { flash('error', $ex->getMessage()); }
        }
    }
    redirect('order.php?code=' . urlencode($code));
}

$items   = order_items_of((int)$o['id']);
$history = order_history_of((int)$o['id']);
$pageTitle = 'Order ' . $o['order_code'];
require ROOT . '/includes/header.php';
?>
<div class="container">
  <p><a href="<?= e(url('orders.php')) ?>">← All orders</a></p>
  <h2 class="page-title" style="margin-top:10px">Order <?= e($o['order_code']) ?> <?= status_badge($o['status']) ?></h2>

  <div class="detail-grid">
    <div class="card">
      <h2>Delivery</h2>
      <p><strong><?= e($o['customer_name']) ?></strong></p>
      <p><?= e($o['address']) ?>, <?= e($o['city']) ?> – <?= e($o['pin']) ?>, <?= e($o['state']) ?></p>
      <p><?= e($o['phone']) ?> &middot; <?= e($o['email']) ?></p>
      <p>Speed: <?= e(DELIVERY_LABELS[$o['delivery_method']] ?? $o['delivery_method']) ?></p>
      <?php if ($o['gift_message']): ?><p>Gift message: “<?= e($o['gift_message']) ?>”</p><?php endif; ?>
      <p>Payment: <?= e(PAYMENT_LABELS[$o['payment_method']] ?? $o['payment_method']) ?> (<?= e(PAYSTATUS_LABELS[$o['payment_status']] ?? $o['payment_status']) ?>)</p>
      <p class="muted">Placed <?= e(fmt_date($o['placed_at'])) ?></p>
    </div>
    <div class="card">
      <h2>Progress</h2>
      <ul class="timeline">
        <?php foreach ($history as $h): ?>
          <li><strong><?= e(STATUS_LABELS[$h['status']] ?? $h['status']) ?></strong>
            <?php if ($h['note']): ?> – <?= e($h['note']) ?><?php endif; ?><br>
            <span class="muted"><?= e(fmt_date($h['changed_at'])) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($o['status'] === 'pending'): ?>
        <form method="post" data-confirm="Cancel this order?">
          <?= csrf_field() ?><input type="hidden" name="action" value="cancel">
          <button class="btn-green btn-danger btn-sm" type="submit">Cancel order</button>
        </form>
      <?php endif; ?>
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
