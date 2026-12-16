<?php
require __DIR__ . '/includes/bootstrap.php';
$user  = require_login('checkout.php');
$lines = cart_lines();
if (!$lines) { flash('info', 'Your cart is empty. Add some flowers first.'); redirect('index.php#products'); }
$subtotal = cart_subtotal($lines);

$v = [
    'name' => $user['name'], 'email' => $user['email'], 'phone' => $user['phone'] ?? '',
    'address' => '', 'city' => '', 'pin' => '', 'state' => '', 'delivery' => 'standard', 'payment' => 'cod', 'gift' => '',
];
$errors = [];

if (is_post()) {
    csrf_verify();
    foreach (['name', 'email', 'phone', 'address', 'city', 'pin', 'state', 'delivery', 'payment', 'gift'] as $k) $v[$k] = post($k, $v[$k]);

    if (mb_strlen($v['name']) < 2)                              $errors[] = 'Full name is required.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL))        $errors[] = 'A valid email is required.';
    if (!preg_match('/^[6-9]\d{9}$/', $v['phone']))             $errors[] = 'A valid 10-digit phone number is required.';
    if (mb_strlen($v['address']) < 5)                           $errors[] = 'Delivery address is required (at least 5 characters).';
    if (mb_strlen($v['city']) < 2)                              $errors[] = 'City is required.';
    if (!preg_match('/^\d{6}$/', $v['pin']))                    $errors[] = 'A valid 6-digit PIN code is required.';
    if (!in_array($v['state'], indian_states(), true))          $errors[] = 'Please select a state.';
    if (!isset(DELIVERY_LABELS[$v['delivery']]))                $errors[] = 'Please choose a delivery option.';
    if (!isset(PAYMENT_LABELS[$v['payment']]))                  $errors[] = 'Please choose a payment method.';
    if (mb_strlen($v['gift']) > 255)                            $errors[] = 'Gift message is too long (max 255 characters).';

    if (!$errors) {
        try {
            $code = create_order(db(), $user, $v, $lines);
            cart_clear();
            redirect('order_success.php?code=' . urlencode($code));
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }
}

$pageTitle = 'Checkout';
require ROOT . '/includes/header.php';
[$dfee, $codFee, $total] = calc_totals($subtotal, $v['delivery'], $v['payment']);
?>
<div class="container">
  <h2 class="page-title">Checkout</h2>
  <?php if ($errors): ?><ul class="error-list"><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul><?php endif; ?>

  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="checkout-grid">
      <div>
        <div class="card" style="margin-bottom:24px">
          <h2>1. Delivery details</h2>
          <div class="form-row">
            <div class="form-group"><label for="name">Full name</label><input id="name" name="name" required value="<?= e($v['name']) ?>"></div>
            <div class="form-group"><label for="phone">Phone</label><input id="phone" name="phone" maxlength="10" required value="<?= e($v['phone']) ?>"></div>
          </div>
          <div class="form-group"><label for="email">Email</label><input id="email" type="email" name="email" required value="<?= e($v['email']) ?>"></div>
          <div class="form-group"><label for="address">Address</label><input id="address" name="address" required maxlength="255" value="<?= e($v['address']) ?>" placeholder="House no, street, area"></div>
          <div class="form-row">
            <div class="form-group"><label for="city">City</label><input id="city" name="city" required maxlength="80" value="<?= e($v['city']) ?>"></div>
            <div class="form-group"><label for="pin">PIN code</label><input id="pin" name="pin" maxlength="6" required value="<?= e($v['pin']) ?>"></div>
          </div>
          <div class="form-group">
            <label for="state">State</label>
            <select id="state" name="state" required>
              <option value="">-- Select state --</option>
              <?php foreach (indian_states() as $s): ?><option <?= $v['state'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label for="gift">Gift message <span class="muted">(optional)</span></label><input id="gift" name="gift" maxlength="255" value="<?= e($v['gift']) ?>"></div>
        </div>

        <div class="card" style="margin-bottom:24px">
          <h2>2. Delivery speed</h2>
          <?php foreach (DELIVERY_LABELS as $key => $label): $fee = $CONFIG['delivery_fees'][$key]; ?>
            <label class="radio-card">
              <input type="radio" name="delivery" value="<?= e($key) ?>" <?= $v['delivery'] === $key ? 'checked' : '' ?>>
              <strong><?= e($label) ?></strong><span><?= $fee ? '+' . money($fee) : 'Free' ?></span>
            </label>
          <?php endforeach; ?>
        </div>

        <div class="card">
          <h2>3. Payment</h2>
          <?php foreach (PAYMENT_LABELS as $key => $label): ?>
            <label class="radio-card">
              <input type="radio" name="payment" value="<?= e($key) ?>" <?= $v['payment'] === $key ? 'checked' : '' ?>>
              <strong><?= e($label) ?></strong><span><?= $key === 'cod' ? '+' . money($CONFIG['cod_fee']) . ' fee' : '' ?></span>
            </label>
          <?php endforeach; ?>
          <p class="muted">Demo store: card/UPI payments are simulated and <strong>no card or UPI details are collected or stored</strong>. Connect a gateway such as Razorpay for real payments.</p>
        </div>
      </div>

      <aside class="card sticky" id="order-summary"
             data-subtotal="<?= (int)$subtotal ?>" data-cod-fee="<?= (int)$CONFIG['cod_fee'] ?>"
             data-fees="<?= e(json_encode($CONFIG['delivery_fees'])) ?>">
        <h2>Order summary</h2>
        <?php foreach ($lines as $l): ?>
          <div class="sum-item"><span><?= e($l['product']['name']) ?> × <?= (int)$l['qty'] ?></span><span><?= money($l['line_total']) ?></span></div>
        <?php endforeach; ?>
        <hr style="margin:12px 0;border:0;border-top:1px solid #eee">
        <div class="totals-row"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
        <div class="totals-row"><span>Delivery</span><span id="sum-delivery"><?= $dfee ? money($dfee) : 'Free' ?></span></div>
        <div class="totals-row" id="row-cod" style="<?= $codFee ? '' : 'display:none' ?>"><span>COD fee</span><span><?= money($CONFIG['cod_fee']) ?></span></div>
        <div class="totals-row grand"><span>Total</span><span id="sum-total"><?= money($total) ?></span></div>
        <button class="btn-green btn-full" type="submit">Place Order</button>
        <p class="muted" style="margin-top:10px"><a href="<?= e(url('cart.php')) ?>">← Back to cart</a></p>
      </aside>
    </div>
  </form>
</div>
<?php require ROOT . '/includes/footer.php'; ?>
