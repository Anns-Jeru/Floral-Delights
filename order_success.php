<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login('orders.php');
$s = db()->prepare('SELECT * FROM orders WHERE order_code = ? AND user_id = ?');
$s->execute([$_GET['code'] ?? '', $user['id']]);
$o = $s->fetch();
if (!$o) { http_response_code(404); flash('error', 'Order not found.'); redirect('orders.php'); }
$pageTitle = 'Order placed';
require ROOT . '/includes/header.php';
?>
<div class="container narrow">
  <div class="card" style="text-align:center">
    <div style="font-size:3rem">&#127801;</div>
    <h2 class="page-title" style="font-size:1.5rem;margin-bottom:8px">Thank you, <?= e(explode(' ', $o['customer_name'])[0]) ?>!</h2>
    <p>Your order has been placed.</p>
    <p style="margin:14px 0;font-size:1.2rem"><strong>Order ID: <?= e($o['order_code']) ?></strong></p>
    <p>Total: <strong><?= money($o['total']) ?></strong> &middot; <?= e(PAYMENT_LABELS[$o['payment_method']]) ?></p>
    <p class="muted" style="margin:14px 0 22px">You can follow its progress any time under “My Orders”.</p>
    <a class="btn-green" href="<?= e(url('order.php?code=' . urlencode($o['order_code']))) ?>">View order</a>
    <a class="btn-outline" href="<?= e(url('index.php')) ?>">Keep shopping</a>
  </div>
</div>
<?php require ROOT . '/includes/footer.php'; ?>
