<?php
/* Order creation + the order-status workflow */

/** Allowed status transitions (the "workflow"). */
function order_transitions(): array
{
    return [
        'pending'          => ['confirmed', 'cancelled'],
        'confirmed'        => ['out_for_delivery', 'cancelled'],
        'out_for_delivery' => ['delivered'],
        'delivered'        => [],
        'cancelled'        => [],
    ];
}

/** @return array [deliveryFee, codFee, total] – always computed on the server */
function calc_totals(int $subtotal, string $delivery, string $payMethod): array
{
    global $CONFIG;
    $dfee = (int)($CONFIG['delivery_fees'][$delivery] ?? 0);
    $cod  = $payMethod === 'cod' ? (int)$CONFIG['cod_fee'] : 0;
    return [$dfee, $cod, $subtotal + $dfee + $cod];
}

/**
 * Creates an order from the cart lines inside one transaction:
 * reserves stock, inserts order + items + first history row.
 * @return string the new order code
 */
function create_order(PDO $pdo, array $user, array $d, array $lines): string
{
    $pdo->beginTransaction();
    try {
        $reserve = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND is_active = 1 AND stock >= ?');
        foreach ($lines as $l) {
            $reserve->execute([$l['qty'], $l['product']['id'], $l['qty']]);
            if ($reserve->rowCount() !== 1) {
                throw new RuntimeException($l['product']['name'] . ' just sold out or has less stock than you asked for. Please review your cart.');
            }
        }

        $subtotal = cart_subtotal($lines);
        [$dfee, $cod, $total] = calc_totals($subtotal, $d['delivery'], $d['payment']);
        $code    = 'FD-' . strtoupper(bin2hex(random_bytes(5)));
        $payStat = $d['payment'] === 'cod' ? 'unpaid' : 'paid';   // online payment is simulated in this demo

        $pdo->prepare(
            'INSERT INTO orders (order_code,user_id,customer_name,email,phone,address,city,pin,state,
                delivery_method,delivery_fee,payment_method,payment_status,cod_fee,subtotal,total,status,gift_message)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $code, $user['id'], $d['name'], $d['email'], $d['phone'], $d['address'], $d['city'], $d['pin'], $d['state'],
            $d['delivery'], $dfee, $d['payment'], $payStat, $cod, $subtotal, $total, 'pending', $d['gift'] ?: null,
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $item = $pdo->prepare('INSERT INTO order_items (order_id,product_id,name,price,qty,line_total) VALUES (?,?,?,?,?,?)');
        foreach ($lines as $l) {
            $item->execute([$orderId, $l['product']['id'], $l['product']['name'], $l['product']['price'], $l['qty'], $l['line_total']]);
        }
        $pdo->prepare('INSERT INTO order_status_history (order_id,status,note,changed_by) VALUES (?,?,?,?)')
            ->execute([$orderId, 'pending', 'Order placed', $user['id']]);

        $pdo->commit();
        return $code;
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $t;
    }
}

/** Moves an order to a new status if the workflow allows it. Throws RuntimeException otherwise. */
function change_order_status(PDO $pdo, int $orderId, string $new, ?int $byUser, string $note = ''): void
{
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare('SELECT status,payment_method,payment_status FROM orders WHERE id = ?');
        $s->execute([$orderId]);
        $o = $s->fetch();
        if (!$o) throw new RuntimeException('Order not found.');

        $allowed = order_transitions()[$o['status']] ?? [];
        if (!in_array($new, $allowed, true)) {
            throw new RuntimeException('An order that is "' . (STATUS_LABELS[$o['status']] ?? $o['status'])
                . '" cannot be changed to "' . (STATUS_LABELS[$new] ?? $new) . '".');
        }

        $pay = $o['payment_status'];
        if ($new === 'delivered' && $o['payment_method'] === 'cod') $pay = 'paid';   // cash collected
        if ($new === 'cancelled') {
            $items = $pdo->prepare('SELECT product_id, qty FROM order_items WHERE order_id = ?');
            $items->execute([$orderId]);
            $restock = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            foreach ($items->fetchAll() as $it) $restock->execute([$it['qty'], $it['product_id']]);
            if ($pay === 'paid') $pay = 'refund_due';
        }

        $pdo->prepare('UPDATE orders SET status = ?, payment_status = ? WHERE id = ?')->execute([$new, $pay, $orderId]);
        $pdo->prepare('INSERT INTO order_status_history (order_id,status,note,changed_by) VALUES (?,?,?,?)')
            ->execute([$orderId, $new, $note !== '' ? mb_substr($note, 0, 250) : null, $byUser]);
        $pdo->commit();
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $t;
    }
}

function order_items_of(int $orderId): array
{
    $s = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
    $s->execute([$orderId]);
    return $s->fetchAll();
}
function order_history_of(int $orderId): array
{
    $s = db()->prepare('SELECT h.*, u.name AS by_name FROM order_status_history h
                        LEFT JOIN users u ON u.id = h.changed_by WHERE h.order_id = ? ORDER BY h.id');
    $s->execute([$orderId]);
    return $s->fetchAll();
}
