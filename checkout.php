<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$pdo = get_db();

$stmt = $pdo->prepare(
    'SELECT ci.id AS cart_item_id, ci.quantity, p.id AS product_id, p.name, p.price, p.stock
     FROM cart_items ci
     JOIN products p ON p.id = ci.product_id
     WHERE ci.user_id = ?'
);
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

if (empty($items)) {
    set_flash('warning', 'Your cart is empty. Add products before checking out.');
    header('Location: /index.php');
    exit;
}

$subtotal = 0.0;
foreach ($items as $it) {
    $subtotal += (float) $it['price'] * (int) $it['quantity'];
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $shippingAddress = trim((string) ($_POST['shipping_address'] ?? ''));
    $paymentMethod = (string) ($_POST['payment_method'] ?? 'CARD');
    $allowedMethods = ['CARD', 'BKASH', 'COD'];

    if ($shippingAddress === '' || !in_array($paymentMethod, $allowedMethods, true)) {
        $error = 'Please enter a shipping address and select a valid payment method.';
    } else {
        try {
            $pdo->beginTransaction();

            // Verify inventory for every item
            foreach ($items as $it) {
                $check = $pdo->prepare('SELECT stock, name FROM products WHERE id = ?');
                $check->execute([$it['product_id']]);
                $fresh = $check->fetch();
                if (!$fresh || (int) $fresh['stock'] < (int) $it['quantity']) {
                    throw new RuntimeException('Insufficient stock for ' . $it['name'] . '.');
                }
            }

            $invoiceNo = 'INV-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $paymentStatus = $paymentMethod === 'COD' ? 'PENDING_COD' : 'PAID';

            $ordIns = $pdo->prepare(
                'INSERT INTO orders (invoice_no, user_id, total_amount, shipping_address, payment_method, payment_status, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $ordIns->execute([$invoiceNo, $user['id'], $subtotal, $shippingAddress, $paymentMethod, $paymentStatus, 'CONFIRMED']);
            $orderId = (int) $pdo->lastInsertId();

            $itemIns = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)'
            );
            $stockUpd = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');

            foreach ($items as $it) {
                $itemIns->execute([$orderId, $it['product_id'], $it['name'], $it['price'], $it['quantity']]);
                $stockUpd->execute([$it['quantity'], $it['product_id']]);
            }

            $clear = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
            $clear->execute([$user['id']]);

            $pdo->commit();
            set_flash('success', 'Order placed! Invoice ' . $invoiceNo . ' has been generated.');
            header('Location: /order_detail.php?id=' . $orderId);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}

render_header('Checkout — Anker Store');
?>

<div class="detail-grid">
    <div class="panel">
        <h2>Checkout &amp; Payment</h2>
        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="post" action="/checkout.php">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

            <div class="form-group">
                <label for="shipping_address">Shipping Address</label>
                <textarea id="shipping_address" name="shipping_address" rows="3" required
                          placeholder="House, Road, Area, City"><?= h((string) ($_POST['shipping_address'] ?? $user['address'])) ?></textarea>
            </div>

            <div class="form-group">
                <label for="payment_method">Payment Method</label>
                <select id="payment_method" name="payment_method">
                    <option value="CARD">Credit / Debit Card (Instant Confirmation)</option>
                    <option value="BKASH">bKash / Mobile Wallet</option>
                    <option value="COD">Cash on Delivery</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Place Order — <?= format_price($subtotal) ?></button>
        </form>
    </div>

    <div class="panel">
        <h3>Order Summary</h3>
        <?php foreach ($items as $it): ?>
            <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid var(--border);">
                <div>
                    <strong><?= h($it['name']) ?></strong>
                    <div style="font-size:0.82rem; color:var(--muted);">Qty: <?= (int) $it['quantity'] ?> × <?= format_price((float) $it['price']) ?></div>
                </div>
                <strong class="nowrap"><?= format_price((float) $it['price'] * (int) $it['quantity']) ?></strong>
            </div>
        <?php endforeach; ?>
        <div style="display:flex; justify-content:space-between; padding-top:16px; font-size:1.15rem; font-weight:800;">
            <span>Total</span>
            <span><?= format_price($subtotal) ?></span>
        </div>
    </div>
</div>

<?php render_footer(); ?>
