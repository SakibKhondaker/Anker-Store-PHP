<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$pdo = get_db();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    render_header('Product Not Found — Anker Store');
    echo '<div class="panel"><h2>Product not found</h2><p>The item you requested does not exist.</p><a class="btn btn-primary" href="/index.php" style="margin-top:14px;">Back to Store</a></div>';
    render_footer();
    exit;
}

// Handle new review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
    verify_csrf();
    $user = require_login();
    $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
    $comment = trim((string) ($_POST['comment'] ?? ''));

    if ($comment === '') {
        set_flash('error', 'Please enter a review comment.');
    } else {
        $ins = $pdo->prepare('INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)');
        $ins->execute([$product['id'], $user['id'], $rating, $comment]);
        set_flash('success', 'Thank you! Your review has been posted.');
    }
    header('Location: /product.php?id=' . (int) $product['id']);
    exit;
}

$revStmt = $pdo->prepare(
    'SELECT r.*, u.name AS reviewer_name
     FROM reviews r
     JOIN users u ON u.id = r.user_id
     WHERE r.product_id = ?
     ORDER BY r.created_at DESC, r.id DESC'
);
$revStmt->execute([$product['id']]);
$reviews = $revStmt->fetchAll();

$avgRating = count($reviews) > 0
    ? round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1)
    : null;

render_header($product['name'] . ' — Anker Store');
?>

<div style="margin-bottom:16px;">
    <a href="/index.php" style="color:var(--primary-dark); font-weight:600;">← Back to Catalog</a>
</div>

<div class="panel">
    <div class="detail-grid">
        <div class="detail-visual">
            <?= render_product_visual($product['icon_type'], $product['accent_color'], $product['badge'], (string) ($product['image_url'] ?? '')) ?>
        </div>

        <div>
            <div class="product-cat"><?= h($product['category_name']) ?> • SKU: <?= h($product['sku']) ?></div>
            <h1 style="font-size:1.75rem; margin:6px 0 10px;"><?= h($product['name']) ?></h1>

            <div style="display:flex; align-items:center; gap:14px; margin-bottom:14px;">
                <span class="price" style="font-size:1.65rem;"><?= format_price((float) $product['price']) ?></span>
                <?php $stock = (int) $product['stock']; ?>
                <span class="stock-pill <?= $stock > 0 ? 'stock-in' : 'stock-out' ?>">
                    <?= $stock > 0 ? $stock . ' available' : 'Out of stock' ?>
                </span>
                <?php if ($avgRating !== null): ?>
                    <span style="color:var(--muted); font-size:0.9rem;">
                        <span class="stars">★</span> <strong><?= $avgRating ?></strong> (<?= count($reviews) ?> reviews)
                    </span>
                <?php endif; ?>
            </div>

            <p style="color:var(--muted); margin-bottom:16px;"><?= h($product['description']) ?></p>

            <div style="background:#f8fafc; border:1px solid var(--border); border-radius:10px; padding:12px 14px; margin-bottom:20px;">
                <strong style="font-size:0.84rem; text-transform:uppercase; color:var(--muted);">Key Specs</strong>
                <div style="margin-top:4px; font-weight:600;"><?= h($product['specs']) ?></div>
            </div>

            <form method="post" action="/cart.php" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">

                <div class="form-group" style="margin-bottom:0; width:110px;">
                    <label for="qty">Quantity</label>
                    <input id="qty" type="number" name="quantity" value="1" min="1" max="<?= max(1, $stock) ?>">
                </div>

                <button type="submit" class="btn btn-primary" <?= $stock <= 0 ? 'disabled' : '' ?>>
                    <?= $stock <= 0 ? 'Currently Sold Out' : 'Add to Shopping Cart' ?>
                </button>
            </form>
        </div>
    </div>
</div>

<div class="panel">
    <h2>Customer Reviews (<?= count($reviews) ?>)</h2>

    <?php if (is_logged_in()): ?>
        <form method="post" action="/product.php?id=<?= (int) $product['id'] ?>" style="margin-bottom:20px;">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="review">
            <div class="form-row">
                <div class="form-group">
                    <label for="rating">Rating</label>
                    <select id="rating" name="rating">
                        <option value="5">★★★★★ (5 — Excellent)</option>
                        <option value="4">★★★★☆ (4 — Great)</option>
                        <option value="3">★★★☆☆ (3 — Good)</option>
                        <option value="2">★★☆☆☆ (2 — Fair)</option>
                        <option value="1">★☆☆☆☆ (1 — Poor)</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="comment">Write a Review</label>
                <textarea id="comment" name="comment" rows="3" placeholder="Share your experience with this Anker product..." required></textarea>
            </div>
            <button type="submit" class="btn btn-dark btn-sm">Submit Review</button>
        </form>
    <?php else: ?>
        <p style="color:var(--muted); margin-bottom:16px;">
            <a href="/login.php" style="color:var(--primary-dark); font-weight:600;">Sign in</a> to write a review for this product.
        </p>
    <?php endif; ?>

    <?php if (empty($reviews)): ?>
        <p style="color:var(--muted);">No reviews yet. Be the first to review this product!</p>
    <?php else: ?>
        <?php foreach ($reviews as $rev): ?>
            <div class="review-item">
                <div class="review-head">
                    <strong><?= h($rev['reviewer_name']) ?></strong>
                    <span class="stars"><?= str_repeat('★', (int) $rev['rating']) . str_repeat('☆', 5 - (int) $rev['rating']) ?></span>
                </div>
                <p style="color:var(--text); margin-bottom:4px;"><?= h($rev['comment']) ?></p>
                <small style="color:var(--muted);"><?= h($rev['created_at']) ?></small>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php render_footer(); ?>
