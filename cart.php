<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $qty = max(1, (int) ($_POST['quantity'] ?? 1));

        $pStmt = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = ?');
        $pStmt->execute([$productId]);
        $product = $pStmt->fetch();

        if (!$product || (int) $product['stock'] <= 0) {
            set_flash('error', 'This product is out of stock.');
        } else {
            $existing = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ?');
            $existing->execute([$user['id'], $productId]);
            $row = $existing->fetch();

            $newQty = min((int) $product['stock'], $qty + ($row ? (int) $row['quantity'] : 0));
            if ($row) {
                $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
                $upd->execute([$newQty, $row['id']]);
            } else {
                $ins = $pdo->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)');
                $ins->execute([$user['id'], $productId, $newQty]);
            }
            set_flash('success', 'Added "' . $product['name'] . '" to your cart.');
        }
        header('Location: /cart.php');
        exit;
    }

    if ($action === 'update') {
        $cartItemId = (int) ($_POST['cart_item_id'] ?? 0);
        $qty = (int) ($_POST['quantity'] ?? 1);
        if ($qty <= 0) {
            $del = $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?');
            $del->execute([$cartItemId, $user['id']]);
            set_flash('info', 'Item removed from cart.');
        } else {
            $check = $pdo->prepare(
                'SELECT ci.id, p.stock
                 FROM cart_items ci
                 JOIN products p ON p.id = ci.product_id
                 WHERE ci.id = ? AND ci.user_id = ?'
            );
            $check->execute([$cartItemId, $user['id']]);
            $row = $check->fetch();

            if ($row) {
                $stock = (int) $row['stock'];
                if ($stock <= 0) {
                    $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?')->execute([$cartItemId, $user['id']]);
                    set_flash('error', 'This product is currently out of stock and was removed from your cart.');
                } else {
                    $newQty = min($qty, $stock);
                    $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?');
                    $upd->bindValue(1, $newQty, PDO::PARAM_INT);
                    $upd->bindValue(2, $cartItemId, PDO::PARAM_INT);
                    $upd->bindValue(3, (int) $user['id'], PDO::PARAM_INT);
                    $upd->execute();

                    if ($qty > $stock) {
                        set_flash('warning', 'Requested quantity exceeds current availability; adjusted to maximum available.');
                    } else {
                        set_flash('success', 'Cart updated.');
                    }
                }
            }
        }
        header('Location: /cart.php');
        exit;
    }

    if ($action === 'remove') {
        $cartItemId = (int) ($_POST['cart_item_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?');
        $del->execute([$cartItemId, $user['id']]);
        set_flash('info', 'Item removed from cart.');
        header('Location: /cart.php');
        exit;
    }
}

$stmt = $pdo->prepare(
    'SELECT ci.id AS cart_item_id, ci.quantity, p.id AS product_id, p.name, p.sku, p.price, p.stock
     FROM cart_items ci
     JOIN products p ON p.id = ci.product_id
     WHERE ci.user_id = ?
     ORDER BY ci.id DESC'
);
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

$subtotal = 0.0;
foreach ($items as $it) {
    $subtotal += (float) $it['price'] * (int) $it['quantity'];
}

render_header('Shopping Cart — Anker Store');
?>

<div class="panel">
    <h2>Your Shopping Cart</h2>

    <?php if (empty($items)): ?>
        <p style="color:var(--muted); margin-bottom:18px;">Your cart is empty right now.</p>
        <a href="/index.php" class="btn btn-primary">Browse Anker Products</a>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Unit Price</th>
                        <th>Quantity</th>
                        <th>Line Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <?php $lineTotal = (float) $item['price'] * (int) $item['quantity']; ?>
                        <tr>
                            <td>
                                <a href="/product.php?id=<?= (int) $item['product_id'] ?>" style="font-weight:700;">
                                    <?= h($item['name']) ?>
                                </a>
                                <div style="font-size:0.8rem; color:var(--muted);"><?= h($item['sku']) ?></div>
                            </td>
                            <td class="nowrap"><?= format_price((float) $item['price']) ?></td>
                            <td>
                                <form method="post" action="/cart.php" style="display:flex; gap:6px; align-items:center;">
                                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                                    <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="1"
                                           class="inline-input" style="width:72px;">
                                    <button type="submit" class="btn btn-outline btn-sm">Update</button>
                                </form>
                            </td>
                            <td class="nowrap"><strong><?= format_price($lineTotal) ?></strong></td>
                            <td>
                                <form method="post" action="/cart.php">
                                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; margin-top:22px; padding-top:18px; border-top:1px solid var(--border);">
            <a href="/index.php" class="btn btn-outline">← Continue Shopping</a>
            <div style="text-align:right;">
                <div style="font-size:0.9rem; color:var(--muted);">Estimated Total (Free Express Shipping)</div>
                <div style="font-size:1.6rem; font-weight:800; color:var(--navy); margin-bottom:10px;"><?= format_price($subtotal) ?></div>
                <a href="/checkout.php" class="btn btn-primary">Proceed to Checkout →</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php render_footer(); ?>
