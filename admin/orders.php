<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$status = $_GET['status'] ?? '';
$q      = trim($_GET['q'] ?? '');
$sql = 'SELECT * FROM orders WHERE 1=1'; $args = [];
if (isset(STATUS_LABELS[$status])) { $sql .= ' AND status = ?'; $args[] = $status; } else { $status = ''; }
if ($q !== '') {
    $sql .= ' AND (order_code LIKE ? OR customer_name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $like = '%' . $q . '%'; array_push($args, $like, $like, $like, $like);
}
$sql .= ' ORDER BY id DESC LIMIT 300';
$s = db()->prepare($sql); $s->execute($args);
$orders = $s->fetchAll();

$pageTitle = 'Orders';
require ROOT . '/includes/header.php';
require ROOT . '/includes/admin_nav.php';
?>
<div class="container">
  <h2 class="page-title">Orders</h2>
  <form class="filters" method="get">
    <select name="status">
      <option value="">All statuses</option>
      <?php foreach (STATUS_LABELS as $k => $l): ?><option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Order ID, name, email, phone">
    <button class="btn-green btn-sm" type="submit">Filter</button>
    <a class="btn-outline btn-sm" href="<?= e(url('admin/orders.php')) ?>">Reset</a>
  </form>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Order</th><th>Customer</th><th>Placed</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td><strong><?= e($o['order_code']) ?></strong></td>
        <td><?= e($o['customer_name']) ?><br><span class="muted"><?= e($o['email']) ?></span></td>
        <td><?= e(fmt_date($o['placed_at'])) ?></td><td><?= money($o['total']) ?></td>
        <td><?= e(PAYMENT_LABELS[$o['payment_method']] ?? '') ?><br><span class="muted"><?= e(PAYSTATUS_LABELS[$o['payment_status']] ?? '') ?></span></td>
        <td><?= status_badge($o['status']) ?></td>
        <td><a href="<?= e(url('admin/order.php?code=' . urlencode($o['order_code']))) ?>">Manage</a></td>
      </tr>
    <?php endforeach; if (!$orders): ?><tr><td colspan="7" class="muted">No orders match.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php require ROOT . '/includes/footer.php'; ?>
