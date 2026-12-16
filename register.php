<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('index.php');

$errors = []; $v = ['name' => '', 'email' => '', 'phone' => ''];
if (is_post()) {
    csrf_verify();
    $v = ['name' => post('name'), 'email' => strtolower(post('email')), 'phone' => post('phone')];
    $pass = $_POST['password'] ?? ''; $pass2 = $_POST['password2'] ?? '';

    if (mb_strlen($v['name']) < 2 || mb_strlen($v['name']) > 100) $errors[] = 'Please enter your name (2-100 characters).';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL))         $errors[] = 'Please enter a valid email address.';
    if ($v['phone'] !== '' && !preg_match('/^[6-9]\d{9}$/', $v['phone'])) $errors[] = 'Phone must be a valid 10-digit number (or leave it empty).';
    if (!is_string($pass) || strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass))
        $errors[] = 'Password must be at least 8 characters and contain a letter and a number.';
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $s = db()->prepare('SELECT 1 FROM users WHERE email = ?'); $s->execute([$v['email']]);
        if ($s->fetch()) $errors[] = 'An account with this email already exists. Try logging in.';
    }
    if (!$errors) {
        db()->prepare('INSERT INTO users (name,email,phone,password_hash,role) VALUES (?,?,?,?,?)')
            ->execute([$v['name'], $v['email'], $v['phone'] ?: null, password_hash($pass, PASSWORD_DEFAULT), 'customer']);
        $id = (int)db()->lastInsertId();
        login_user($id);
        flash('success', 'Welcome to Floral Delights, ' . $v['name'] . '! 🌸');
        redirect(safe_next($_SESSION['next'] ?? null));
    }
}
$pageTitle = 'Create account';
require ROOT . '/includes/header.php';
?>
<div class="container narrow">
  <div class="card">
    <h2 class="page-title" style="font-size:1.5rem">Create your account</h2>
    <?php if ($errors): ?><ul class="error-list"><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="form-group"><label for="name">Full name</label><input id="name" name="name" required value="<?= e($v['name']) ?>"></div>
      <div class="form-group"><label for="email">Email</label><input id="email" type="email" name="email" required value="<?= e($v['email']) ?>"></div>
      <div class="form-group"><label for="phone">Phone <span class="muted">(optional)</span></label><input id="phone" name="phone" maxlength="10" value="<?= e($v['phone']) ?>"></div>
      <div class="form-group"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="new-password"><small>At least 8 characters, with a letter and a number.</small></div>
      <div class="form-group"><label for="password2">Confirm password</label><input id="password2" type="password" name="password2" required autocomplete="new-password"></div>
      <button class="btn-green btn-full" type="submit">Register</button>
    </form>
    <p class="auth-links">Already have an account? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
  </div>
</div>
<?php require ROOT . '/includes/footer.php'; ?>
