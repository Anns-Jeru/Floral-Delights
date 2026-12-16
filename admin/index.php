<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pdo = db();

$counts = array_fill_keys(array_keys(STATUS_LABELS), 0);
foreach ($pdo->query('SELECT status, COUNT(*) c FROM orders GROUP BY status')->fetchAll() as $r) $counts[$r['status']] = (int)$r['c'];
$revenue   = (int)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'cancelled'")->fetchColumn();
$customers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$lowStock  = $pdo->query('SELECT id,name,stock FROM products WHERE is_active = 1 AND stock <= 5 ORDER BY stock')->fetchAll();
$recent    = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 8')->fetchAll();
$msgs      = (int)$pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn();

$pageTitle = 'Admin dashboard';
require ROOT . '/includes/header.php';
require ROOT . '/includes/admin_nav.php';
?>
<div class="container">
  <h2 class="page-title">Dashboard</h2>
  <div class="stats">
    <div class="stat"><b><?= array_sum($counts) ?></b><span>Total orders</span></div>
    <div class="stat"><b><?= $counts['pending'] ?></b><span>Pending – need action</span></div>
    <div class="stat"><b><?= $counts['confirmed'] + $counts['out_for_delivery'] ?></b><span>In progress</span></div>
    <div class="stat"><b><?= $counts['delivered'] ?></b><span>Delivered</span></div>
    <div class="stat"><b><?= money($revenue) ?></b><span>Order value (excl. cancelled)</span></div>
    <div class="stat"><b><?= $customers ?></b><span>Customers</span></div>
    <div class="stat"><b><?= $msgs ?></b><span>Messages</span></div>
  </div>

  <?php if ($lowStock): ?>
    <div class="flash flash-info" style="margin:0 0 28px">
      <strong>Low stock:</strong>
      <?php foreach ($lowStock as $i => $p): ?><?= $i ? ', ' : ' ' ?><a href="<?= e(url('admin/product_edit.php?id=' . (int)$p['id'])) ?>"><?= e($p['name']) ?> (<?= (int)$p['stock'] ?>)</a><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <h2 class="page-title" style="font-size:1.3rem">Recent orders</h2>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Order</th><th>Customer</th><th>Placed</th><th>Total</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($recent as $o): ?>
      <tr>
        <td><strong><?= e($o['order_code']) ?></strong></td><td><?= e($o['customer_name']) ?></td>
        <td><?= e(fmt_date($o['placed_at'])) ?></td><td><?= money($o['total']) ?></td><td><?= status_badge($o['status']) ?></td>
        <td><a href="<?= e(url('admin/order.php?code=' . urlencode($o['order_code']))) ?>">Manage</a></td>
      </tr>
    <?php endforeach; if (!$recent): ?><tr><td colspan="6" class="muted">No orders yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php require ROOT . '/includes/footer.php'; ?>
