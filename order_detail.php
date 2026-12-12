<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$pdo = get_db();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT o.*, u.name AS customer_name, u.email AS customer_email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order || ($order['user_id'] != $user['id'] && $user['role'] !== 'ADMIN')) {
    http_response_code(404);
    render_header('Order Not Found');
    echo '<div class="panel"><h2>Order not found</h2><a href="/orders.php" class="btn btn-primary">Back to Orders</a></div>';
    render_footer();
    exit;
}

// Cancel order action (only while CONFIRMED)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    verify_csrf();
    if ($order['status'] === 'CONFIRMED') {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE orders SET status = 'CANCELLED' WHERE id = ?")->execute([$order['id']]);
        $oiStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
        $oiStmt->execute([$order['id']]);
        $restock = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
        foreach ($oiStmt->fetchAll() as $oi) {
            $restock->execute([$oi['quantity'], $oi['product_id']]);
        }
        $pdo->commit();
        set_flash('info', 'Order ' . $order['invoice_no'] . ' has been cancelled and stock restored.');
    }
    header('Location: /order_detail.php?id=' . (int) $order['id']);
    exit;
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itemsStmt->execute([$order['id']]);
$items = $itemsStmt->fetchAll();

render_header('Invoice ' . $order['invoice_no'] . ' — Anker Store');
?>

<div style="margin-bottom:16px;">
    <a href="/orders.php" style="color:var(--primary-dark); font-weight:600;">← Back to My Orders</a>
</div>

<div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:14px; margin-bottom:20px;">
        <div>
            <span class="product-cat">Official Invoice</span>
            <h2><?= h($order['invoice_no']) ?></h2>
            <p style="color:var(--muted); font-size:0.9rem;">Placed on <?= h($order['created_at']) ?> by <?= h($order['customer_name']) ?> (<?= h($order['customer_email']) ?>)</p>
        </div>
        <div style="text-align:right;">
            <span class="status-badge status-<?= h($order['status']) ?>" style="font-size:0.85rem; padding:6px 14px;"><?= h($order['status']) ?></span>
            <?php if ($order['status'] === 'CONFIRMED'): ?>
                <form method="post" action="/order_detail.php?id=<?= (int) $order['id'] ?>" style="margin-top:10px;">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" class="btn btn-danger btn-sm">Cancel Order</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-row" style="margin-bottom:20px;">
        <div style="background:var(--bg); padding:14px; border-radius:10px; border:1px solid var(--border);">
            <strong style="font-size:0.8rem; color:var(--muted); text-transform:uppercase;">Shipping Address</strong>
            <p style="margin-top:4px;"><?= h($order['shipping_address']) ?></p>
        </div>
        <div style="background:var(--bg); padding:14px; border-radius:10px; border:1px solid var(--border);">
            <strong style="font-size:0.8rem; color:var(--muted); text-transform:uppercase;">Payment Details</strong>
            <p style="margin-top:4px;"><?= h($order['payment_method']) ?> • Status: <strong><?= h($order['payment_status']) ?></strong></p>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Unit Price</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td><strong><?= h($it['product_name']) ?></strong></td>
                        <td><?= format_price((float) $it['unit_price']) ?></td>
                        <td><?= (int) $it['quantity'] ?></td>
                        <td><strong><?= format_price((float) $it['unit_price'] * (int) $it['quantity']) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align:right; font-weight:700;">Total Paid</td>
                    <td style="font-size:1.2rem; font-weight:800; color:var(--navy);"><?= format_price((float) $order['total_amount']) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php render_footer(); ?>
