<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$admin = require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $status = (string) ($_POST['status'] ?? '');
    if (in_array($status, ['CONFIRMED', 'SHIPPED', 'DELIVERED', 'CANCELLED'], true)) {
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $orderId]);
        set_flash('success', 'Order #' . $orderId . ' marked as ' . $status . '.');
    }
    header('Location: /admin/orders.php');
    exit;
}

$orders = $pdo->query(
    'SELECT o.*, u.name AS customer_name, u.email AS customer_email
     FROM orders o
     JOIN users u ON u.id = o.user_id
     ORDER BY o.id DESC'
)->fetchAll();

render_header('Admin Orders — Anker Store');
?>

<div class="admin-tabs">
    <a href="/admin/products.php" class="btn btn-outline btn-sm">Products &amp; Inventory</a>
    <a href="/admin/orders.php" class="btn btn-dark btn-sm">Manage Orders (<?= count($orders) ?>)</a>
</div>

<div class="panel">
    <h2>All Customer Orders</h2>

    <?php if (empty($orders)): ?>
        <p style="color:var(--muted);">No customer orders have been placed yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Update Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td>
                                <a href="/order_detail.php?id=<?= (int) $o['id'] ?>" style="font-weight:700; color:var(--primary-dark);">
                                    <?= h($o['invoice_no']) ?>
                                </a>
                            </td>
                            <td>
                                <strong><?= h($o['customer_name']) ?></strong>
                                <div style="font-size:0.8rem; color:var(--muted);"><?= h($o['customer_email']) ?></div>
                            </td>
                            <td><strong><?= format_price((float) $o['total_amount']) ?></strong></td>
                            <td><?= h($o['payment_method']) ?></td>
                            <td><span class="status-badge status-<?= h($o['status']) ?>"><?= h($o['status']) ?></span></td>
                            <td>
                                <form method="post" action="/admin/orders.php" style="display:flex; gap:6px;">
                                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                    <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                                    <select name="status" style="padding:5px 8px; border:1px solid var(--border); border-radius:6px;">
                                        <?php foreach (['CONFIRMED', 'SHIPPED', 'DELIVERED', 'CANCELLED'] as $st): ?>
                                            <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php render_footer(); ?>
