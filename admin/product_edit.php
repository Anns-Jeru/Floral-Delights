<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pdo = db();
$id  = (int)($_GET['id'] ?? 0);
$p   = $id ? product_find($id) : null;
if ($id && !$p) { flash('error', 'Product not found.'); redirect('admin/products.php'); }

$v = $p ?: ['name' => '', 'description' => '', 'price' => '', 'stock' => 10, 'image' => '', 'is_active' => 1];
$errors = [];

if (is_post()) {
    csrf_verify();
    $v['name']        = post('name');
    $v['description'] = post('description');
    $v['price']       = post('price');
    $v['stock']       = post('stock');
    $v['is_active']   = isset($_POST['is_active']) ? 1 : 0;

    if (mb_strlen($v['name']) < 2 || mb_strlen($v['name']) > 120) $errors[] = 'Name must be 2-120 characters.';
    if (mb_strlen($v['description']) < 5)                          $errors[] = 'Please add a short description.';
    if (!ctype_digit($v['price']) || (int)$v['price'] < 1 || (int)$v['price'] > 1000000) $errors[] = 'Price must be a whole number of rupees (1 or more).';
    if (!ctype_digit($v['stock']) || (int)$v['stock'] > 100000)    $errors[] = 'Stock must be a whole number (0 or more).';

    $image = $p['image'] ?? '';
    if (!empty($_FILES['image']['name'])) {
        $f = $_FILES['image'];
        $mimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if ($f['error'] !== UPLOAD_ERR_OK)                $errors[] = 'Image upload failed (error ' . (int)$f['error'] . ').';
        elseif ($f['size'] > 2 * 1024 * 1024)             $errors[] = 'Image must be 2 MB or smaller.';
        else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if (!isset($mimes[$mime]) || !@getimagesize($f['tmp_name'])) $errors[] = 'Only JPG, PNG or WebP images are allowed.';
            elseif (!$errors) {
                $dir = ROOT . '/images/uploads';
                if (!is_dir($dir)) mkdir($dir, 0775, true);
                $name = bin2hex(random_bytes(8)) . '.' . $mimes[$mime];     // never use the client's file name
                if (move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) $image = 'images/uploads/' . $name;
                else $errors[] = 'Could not save the uploaded image.';
            }
        }
    }
    if ($image === '' && !$errors) $errors[] = 'Please upload a product image.';

    if (!$errors) {
        if ($p) {
            $pdo->prepare('UPDATE products SET name=?, description=?, price=?, stock=?, image=?, is_active=? WHERE id=?')
                ->execute([$v['name'], $v['description'], (int)$v['price'], (int)$v['stock'], $image, $v['is_active'], $id]);
            flash('success', 'Product updated.');
        } else {
            $pdo->prepare('INSERT INTO products (name,description,price,stock,image,is_active) VALUES (?,?,?,?,?,?)')
                ->execute([$v['name'], $v['description'], (int)$v['price'], (int)$v['stock'], $image, $v['is_active']]);
            flash('success', 'Product added.');
        }
        redirect('admin/products.php');
    }
}
$pageTitle = $p ? 'Edit product' : 'Add product';
require ROOT . '/includes/header.php';
require ROOT . '/includes/admin_nav.php';
?>
<div class="container narrow">
  <div class="card">
    <h2 class="page-title" style="font-size:1.4rem"><?= $p ? 'Edit' : 'Add' ?> product</h2>
    <?php if ($errors): ?><ul class="error-list"><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form method="post" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <div class="form-group"><label for="name">Name</label><input id="name" name="name" value="<?= e($v['name']) ?>" required></div>
      <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" required><?= e($v['description']) ?></textarea></div>
      <div class="form-row">
        <div class="form-group"><label for="price">Price (₹)</label><input id="price" name="price" inputmode="numeric" value="<?= e($v['price']) ?>" required></div>
        <div class="form-group"><label for="stock">Stock</label><input id="stock" name="stock" inputmode="numeric" value="<?= e($v['stock']) ?>" required></div>
      </div>
      <div class="form-group"><label for="image">Image</label>
        <?php if (!empty($v['image'])): ?><img class="thumb" style="width:90px;height:90px;display:block;margin-bottom:8px" src="<?= e(url($v['image'])) ?>" alt=""><?php endif; ?>
        <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
        <small>JPG, PNG or WebP, max 2 MB.<?= $p ? ' Leave empty to keep the current image.' : '' ?></small></div>
      <div class="form-group"><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="is_active" style="width:auto" <?= $v['is_active'] ? 'checked' : '' ?>> Visible in the shop</label></div>
      <button class="btn-green" type="submit">Save</button>
      <a class="btn-outline" href="<?= e(url('admin/products.php')) ?>">Cancel</a>
    </form>
  </div>
</div>
<?php require ROOT . '/includes/footer.php'; ?>
