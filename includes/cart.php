<?php
/* Server-side cart stored in the PHP session: [product_id => qty] */

function cart_raw(): array { return $_SESSION['cart'] ?? []; }

function cart_count(): int { return array_sum(cart_raw()); }

function cart_add(int $pid, int $qty = 1): string
{
    $p = product_find($pid);
    if (!$p || !$p['is_active']) return 'That product is not available.';
    if ($p['stock'] < 1)         return $p['name'] . ' is out of stock.';
    $cart = cart_raw();
    $new  = min(($cart[$pid] ?? 0) + max(1, $qty), (int)$p['stock']);
    $cart[$pid] = $new;
    $_SESSION['cart'] = $cart;
    return '';
}

function cart_set(int $pid, int $qty): void
{
    $cart = cart_raw();
    if ($qty <= 0) { unset($cart[$pid]); }
    else {
        $p = product_find($pid);
        if ($p) $cart[$pid] = min($qty, max(1, (int)$p['stock']));
    }
    $_SESSION['cart'] = $cart;
}

function cart_clear(): void { unset($_SESSION['cart']); }

function product_find(int $id): ?array
{
    $s = db()->prepare('SELECT * FROM products WHERE id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

/**
 * Cart lines joined with live product data (prices ALWAYS come from the database).
 * Silently drops products that were deleted/deactivated.
 */
function cart_lines(): array
{
    $cart = cart_raw();
    if (!$cart) return [];
    $ids = array_keys($cart);
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $s = db()->prepare("SELECT * FROM products WHERE id IN ($in) AND is_active = 1");
    $s->execute($ids);
    $lines = [];
    foreach ($s->fetchAll() as $p) {
        $qty = min((int)$cart[$p['id']], (int)$p['stock']);
        if ($qty < 1) continue;
        $lines[] = ['product' => $p, 'qty' => $qty, 'line_total' => $qty * (int)$p['price']];
    }
    return $lines;
}

function cart_subtotal(array $lines): int { return array_sum(array_column($lines, 'line_total')); }
