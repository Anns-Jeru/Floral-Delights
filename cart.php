<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_post()) {
    csrf_verify();
    $action = post('action');
    $pid    = (int)post('product_id');

    if ($action === 'add') {
        $err = cart_add($pid, 1);
        if ($err) flash('error', $err);
        else { $p = product_find($pid); flash('success', $p['name'] . ' added to your cart. 🌸'); }
        redirect(post('back') === 'home' ? 'index.php#products' : 'cart.php');
    }
    if ($action === 'update') { cart_set($pid, (int)post('qty')); flash('success', 'Cart updated.'); }
    if ($action === 'remove') { cart_set($pid, 0);               flash('success', 'Item removed from cart.'); }
    if ($action === 'clear')  { cart_clear();                    flash('success', 'Cart cleared.'); }
    redirect('cart.php');
}

$lines    = cart_lines();
$subtotal = cart_subtotal($lines);
$pageTitle = 'Your Cart';
require ROOT . '/includes/header.php';
?>
<div class="container">
  <h2 class="page-title">&#128722; Shopping Cart</h2>

  <?php if (!$lines): ?>
    <div class="card" style="text-align:center">
      <p class="cart-empty">Your cart is empty. Add some flowers!</p>
      <a class="btn-green" href="<?= e(url('index.php#products')) ?>">Browse flowers</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="cart-table">
        <thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Total</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($lines as $l): $p = $l['product']; ?>
          <tr>
            <td><img src="<?= e(url($p['image'])) ?>" alt=""><?= e($p['name']) ?></td>
            <td><?= money($p['price']) ?></td>
            <td>
              <form method="post" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <input class="qty-input" type="number" name="qty" min="1" max="<?= (int)$p['stock'] ?>" value="<?= (int)$l['qty'] ?>">
                <button class="btn-outline btn-sm" type="submit">Update</button>
              </form>
            </td>
            <td><strong><?= money($l['line_total']) ?></strong></td>
            <td>
              <form method="post" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <button class="remove-btn" type="submit" title="Remove">&#10005;</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="totals-box">
      <div class="totals-row grand"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
      <p class="muted">Delivery and payment fees are added at checkout.</p>
    </div>

    <div class="cart-footer">
      <form method="post" data-confirm="Remove everything from your cart?">
        <?= csrf_field() ?><input type="hidden" name="action" value="clear">
        <button class="btn-outline" type="submit">Clear cart</button>
      </form>
      <a class="btn-green" href="<?= e(url('checkout.php')) ?>">Proceed to Checkout</a>
    </div>
  <?php endif; ?>
</div>
<?php require ROOT . '/includes/footer.php'; ?>
