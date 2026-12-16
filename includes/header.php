<?php
$user      = current_user();
$cartCount = cart_count();
$pageTitle = $pageTitle ?? 'Floral Delights';
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($pageTitle) ?> – Floral Delights</title>
  <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>" />
  <link rel="stylesheet" href="<?= e(url('css/app.css')) ?>" />
</head>
<body>
<header>
  <h1><a href="<?= e(url('index.php')) ?>">&#127800; Floral Delights</a></h1>
  <nav>
    <a href="<?= e(url('index.php')) ?>">Home</a>
    <a href="<?= e(url('index.php#products')) ?>">Products</a>
    <a href="<?= e(url('cart.php')) ?>" id="cart-nav-link">&#128722; Cart <span id="cart-count"><?= (int)$cartCount ?></span></a>
    <?php if ($user): ?>
      <a href="<?= e(url('orders.php')) ?>">My Orders</a>
      <?php if ($user['role'] === 'admin'): ?><a href="<?= e(url('admin/index.php')) ?>">Admin</a><?php endif; ?>
      <form method="post" action="<?= e(url('logout.php')) ?>" class="nav-form">
        <?= csrf_field() ?>
        <button type="submit" class="link-btn">Logout (<?= e(explode(' ', $user['name'])[0]) ?>)</button>
      </form>
    <?php else: ?>
      <a href="<?= e(url('login.php')) ?>">Login</a>
      <a href="<?= e(url('register.php')) ?>">Register</a>
    <?php endif; ?>
    <a href="<?= e(url('index.php#contact')) ?>">Contact</a>
  </nav>
</header>
<?php foreach (flash_pull() as [$type, $msg]): ?>
  <div class="flash flash-<?= e($type) ?>"><?= e($msg) ?></div>
<?php endforeach; ?>
