<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
if (is_post()) {
    csrf_verify();
    if (post('action') === 'delete') {
        db()->prepare('DELETE FROM messages WHERE id = ?')->execute([(int)post('id')]);
        flash('success', 'Message deleted.');
    }
    redirect('admin/messages.php');
}
$msgs = db()->query('SELECT * FROM messages ORDER BY id DESC LIMIT 200')->fetchAll();
$pageTitle = 'Messages';
require ROOT . '/includes/header.php';
require ROOT . '/includes/admin_nav.php';
?>
<div class="container">
  <h2 class="page-title">Customer messages</h2>
  <?php if (!$msgs): ?><div class="card"><p class="muted">No messages yet.</p></div><?php endif; ?>
  <?php foreach ($msgs as $m): ?>
    <div class="card" style="margin-bottom:16px">
      <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
        <strong><?= e($m['subject']) ?></strong><span class="muted"><?= e(fmt_date($m['created_at'])) ?></span>
      </div>
      <p class="muted"><?= e($m['name']) ?> &middot; <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a><?= $m['phone'] ? ' &middot; ' . e($m['phone']) : '' ?></p>
      <p style="margin:10px 0;white-space:pre-wrap"><?= e($m['message']) ?></p>
      <form method="post" data-confirm="Delete this message?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
        <button class="btn-green btn-danger btn-sm" type="submit">Delete</button></form>
    </div>
  <?php endforeach; ?>
</div>
<?php require ROOT . '/includes/footer.php'; ?>
