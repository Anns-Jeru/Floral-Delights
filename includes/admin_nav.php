<?php $cur = basename($_SERVER['SCRIPT_NAME']); ?>
<div class="admin-subnav">
  <a href="<?= e(url('admin/index.php')) ?>"    class="<?= $cur === 'index.php' ? 'active' : '' ?>">Dashboard</a>
  <a href="<?= e(url('admin/orders.php')) ?>"   class="<?= in_array($cur, ['orders.php','order.php']) ? 'active' : '' ?>">Orders</a>
  <a href="<?= e(url('admin/products.php')) ?>" class="<?= in_array($cur, ['products.php','product_edit.php']) ? 'active' : '' ?>">Products</a>
  <a href="<?= e(url('admin/messages.php')) ?>" class="<?= $cur === 'messages.php' ? 'active' : '' ?>">Messages</a>
</div>
