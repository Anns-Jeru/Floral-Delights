<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Fresh Flowers for Every Occasion';
$products = db()->query('SELECT * FROM products WHERE is_active = 1 ORDER BY id')->fetchAll();
$old = $_SESSION['contact_old'] ?? []; unset($_SESSION['contact_old']);
$errs = $_SESSION['contact_errors'] ?? []; unset($_SESSION['contact_errors']);
require ROOT . '/includes/header.php';
?>

<section id="home">
  <img id="hero-bg" src="<?= e(url('bg.jpeg')) ?>" alt="Beautiful flower arrangement" />
  <div class="hero-content">
    <h2>Beautiful Flowers for Every Occasion</h2>
    <p>Discover our exquisite collection of fresh flowers and arrangements, handpicked with love.</p>
    <a href="#products" class="btn-green">View Our Flowers</a>
  </div>
</section>

<section id="products">
  <div class="section-wrap">
    <h2 class="section-title">Our Flower Collection</h2>
    <?php if (!$products): ?>
      <p class="muted" style="text-align:center">No products available right now. Please check back soon!</p>
    <?php endif; ?>
    <div class="product-grid">
      <?php foreach ($products as $p): ?>
        <div class="product-card">
          <img src="<?= e(url($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy" />
          <div class="product-info">
            <h3><?= e($p['name']) ?></h3>
            <p><?= e($p['description']) ?></p>
            <div class="product-price"><?= money($p['price']) ?></div>
            <?php if ($p['stock'] < 1): ?>
              <div class="stock-note out">Out of stock</div>
              <button class="btn-add" disabled>Add to Cart</button>
            <?php else: ?>
              <div class="stock-note <?= $p['stock'] <= 5 ? 'low' : '' ?>">
                <?= $p['stock'] <= 5 ? 'Only ' . (int)$p['stock'] . ' left' : 'In stock' ?>
              </div>
              <form method="post" action="<?= e(url('cart.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <input type="hidden" name="back" value="home">
                <button type="submit" class="btn-add">Add to Cart</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section id="contact">
  <div class="section-wrap">
    <h2 class="section-title">Feedback</h2>
    <div class="form-wrap">
      <?php if ($errs): ?>
        <ul class="error-list"><?php foreach ($errs as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <form method="post" action="<?= e(url('contact.php')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="cname">Name</label>
          <input type="text" id="cname" name="name" required minlength="2" maxlength="100" value="<?= e($old['name'] ?? ($user['name'] ?? '')) ?>" placeholder="Your full name">
        </div>
        <div class="form-group">
          <label for="cemail">Email</label>
          <input type="email" id="cemail" name="email" required maxlength="190" value="<?= e($old['email'] ?? ($user['email'] ?? '')) ?>" placeholder="you@example.com">
        </div>
        <div class="form-group">
          <label for="cphone">Phone <span style="color:#999;font-weight:400">(optional)</span></label>
          <input type="tel" id="cphone" name="phone" maxlength="10" value="<?= e($old['phone'] ?? '') ?>" placeholder="e.g. 9876543210">
        </div>
        <div class="form-group">
          <label for="csubject">Subject</label>
          <select id="csubject" name="subject" required>
            <option value="">-- Select a subject --</option>
            <?php foreach (['Order enquiry', 'Product feedback', 'Delivery issue', 'General question'] as $s): ?>
              <option <?= ($old['subject'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="cmsg">Message</label>
          <textarea id="cmsg" name="message" required minlength="10" maxlength="2000" placeholder="Write your message here..."><?= e($old['message'] ?? '') ?></textarea>
        </div>
        <div class="form-submit"><button type="submit" class="btn-green" style="min-width:180px">Send Message</button></div>
      </form>
    </div>
  </div>
</section>

<?php require ROOT . '/includes/footer.php'; ?>
