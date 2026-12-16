<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login('orders.php');
$s = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$s->execute([$user['id']]);
$orders = $s->fetchAll();
$pageTitle = 'My Orders';
require ROOT . '/includes/header.php';
?>
<div class="container">
  <h2 class="page-title">My Orders</h2>
  <?php if (!$orders): ?>
    <div class="card" style="text-align:center"><p class="cart-empty">You haven't placed any orders yet.</p>
      <a class="btn-green" href="<?= e(url('index.php#products')) ?>">Start shopping</a></div>
  <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Order</th><th>Placed</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><strong><?= e($o['order_code']) ?></strong></td>
          <td><?= e(fmt_date($o['placed_at'])) ?></td>
          <td><?= money($o['total']) ?></td>
          <td><?= e(PAYSTATUS_LABELS[$o['payment_status']] ?? $o['payment_status']) ?></td>
          <td><?= status_badge($o['status']) ?></td>
          <td><a href="<?= e(url('order.php?code=' . urlencode($o['order_code']))) ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
<?php require ROOT . '/includes/footer.php'; ?>
