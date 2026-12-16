<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pdo = db();

if (is_post()) {
    csrf_verify();
    $id = (int)post('id');
    $action = post('action');
    if ($action === 'toggle') {
        $pdo->prepare('UPDATE products SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        flash('success', 'Product visibility updated.');
    } elseif ($action === 'delete') {
        $used = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?'); $used->execute([$id]);
        if ((int)$used->fetchColumn() > 0) {
            flash('error', 'This product appears in past orders, so it cannot be deleted. Hide it instead.');
        } else {
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            flash('success', 'Product deleted.');
        }
    }
    redirect('admin/products.php');
}
$products = $pdo->query('SELECT * FROM products ORDER BY id')->fetchAll();
$pageTitle = 'Products';
require ROOT . '/includes/header.php';
require ROOT . '/includes/admin_nav.php';
?>
<div class="container">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
    <h2 class="page-title" style="margin:0">Products</h2>
    <a class="btn-green" href="<?= e(url('admin/product_edit.php')) ?>">+ Add product</a>
  </div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th></th><th>Name</th><th>Price</th><th>Stock</th><th>Visible</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
      <tr>
        <td><img class="thumb" src="<?= e(url($p['image'])) ?>" alt=""></td>
        <td><?= e($p['name']) ?></td><td><?= money($p['price']) ?></td>
        <td><?= (int)$p['stock'] ?><?= $p['stock'] <= 5 ? ' <span class="badge st-cancelled">low</span>' : '' ?></td>
        <td><?= $p['is_active'] ? 'Yes' : '<span class="muted">Hidden</span>' ?></td>
        <td class="actions">
          <a class="btn-outline btn-sm" href="<?= e(url('admin/product_edit.php?id=' . (int)$p['id'])) ?>">Edit</a>
          <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="toggle">
            <button class="btn-outline btn-sm" type="submit"><?= $p['is_active'] ? 'Hide' : 'Show' ?></button></form>
          <form method="post" class="inline-form" data-confirm="Delete this product permanently?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="delete">
            <button class="btn-green btn-danger btn-sm" type="submit">Delete</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php require ROOT . '/includes/footer.php'; ?>
