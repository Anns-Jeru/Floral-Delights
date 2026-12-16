<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('index.php');

$error = ''; $email = '';
if (is_post()) {
    csrf_verify();
    $email = strtolower(post('email'));
    $pass  = $_POST['password'] ?? '';

    if (($_SESSION['lock_until'] ?? 0) > time()) {
        $error = 'Too many failed attempts. Please wait a minute and try again.';
    } else {
        $s = db()->prepare('SELECT id,password_hash,role FROM users WHERE email = ?');
        $s->execute([$email]);
        $u = $s->fetch();
        // Always run password_verify (against a dummy hash if no user) to keep timing similar
        $hash = $u['password_hash'] ?? '$2y$10$usesomesillystringforsalt.invalidinvalidinvalidinvalidinv';
        if (is_string($pass) && password_verify($pass, $hash) && $u) {
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
            }
            $next = safe_next($_SESSION['next'] ?? null);
            login_user((int)$u['id']);
            if ($u['role'] === 'admin' && $next === 'index.php') $next = 'admin/index.php';
            redirect($next);
        }
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 60; $_SESSION['fails'] = 0; }
        $error = 'Incorrect email or password.';
    }
}
$pageTitle = 'Log in';
require ROOT . '/includes/header.php';
?>
<div class="container narrow">
  <div class="card">
    <h2 class="page-title" style="font-size:1.5rem">Log in</h2>
    <?php if ($error): ?><ul class="error-list"><li><?= e($error) ?></li></ul><?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="form-group"><label for="email">Email</label><input id="email" type="email" name="email" required value="<?= e($email) ?>" autofocus></div>
      <div class="form-group"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
      <button class="btn-green btn-full" type="submit">Log in</button>
    </form>
    <p class="auth-links">New here? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
  </div>
</div>
<?php require ROOT . '/includes/footer.php'; ?>
