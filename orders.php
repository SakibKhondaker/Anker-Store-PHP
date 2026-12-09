<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$pdo = get_db();

$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();

render_header('My Orders — Anker Store');
?>

<div class="panel">
    <h2>My Orders</h2>

    <?php if (empty($orders)): ?>
        <p style="color:var(--muted); margin-bottom:16px;">You haven't placed any orders yet.</p>
        <a href="/index.php" class="btn btn-primary">Start Shopping</a>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Date</th>
                        <th>Payment</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong><?= h($order['invoice_no']) ?></strong></td>
                            <td><?= h($order['created_at']) ?></td>
                            <td><?= h($order['payment_method']) ?> (<?= h($order['payment_status']) ?>)</td>
                            <td><strong><?= format_price((float) $order['total_amount']) ?></strong></td>
                            <td><span class="status-badge status-<?= h($order['status']) ?>"><?= h($order['status']) ?></span></td>
                            <td><a href="/order_detail.php?id=<?= (int) $order['id'] ?>" class="btn btn-outline btn-sm">Track / Invoice</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php render_footer(); ?>
