<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$pdo = get_db();

$search = trim((string) ($_GET['search'] ?? ''));
$categoryId = (int) ($_GET['category'] ?? 0);

$categories = $pdo->query('SELECT * FROM categories ORDER BY id ASC')->fetchAll();

$sql = 'SELECT p.*, c.name AS category_name,
        (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id) AS avg_rating,
        (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS review_count
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE 1=1';
$params = [];

if ($categoryId > 0) {
    $sql .= ' AND p.category_id = ?';
    $params[] = $categoryId;
}

if ($search !== '') {
    $sql .= ' AND (p.name LIKE ? OR p.description LIKE ? OR p.specs LIKE ? OR p.sku LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql .= ' ORDER BY p.id ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

render_header('Anker Store — Fast Charging & Audio');
?>

<section class="hero">
    <div class="hero-content">
        <span class="hero-eyebrow">Charge Fast, Live More</span>
        <h1>Power Banks, GaN Chargers &amp; Soundcore Audio</h1>
        <p>Reliable, ultra-fast everyday charging gear designed for laptops, phones, and life on the go.</p>
    </div>
    <div class="hero-action">
        <a href="#catalog" class="btn btn-primary">Shop Collection</a>
    </div>
</section>

<section id="catalog">
    <div class="toolbar">
        <div class="category-pills">
            <a href="/index.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>"
               class="pill <?= $categoryId === 0 ? 'active' : '' ?>">All</a>
            <?php foreach ($categories as $cat): ?>
                <a href="/index.php?category=<?= (int) $cat['id'] ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>"
                   class="pill <?= $categoryId === (int) $cat['id'] ? 'active' : '' ?>">
                    <?= h($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form class="search-form" method="get" action="/index.php">
            <?php if ($categoryId > 0): ?>
                <input type="hidden" name="category" value="<?= $categoryId ?>">
            <?php endif; ?>
            <input type="text" name="search" value="<?= h($search) ?>" placeholder="Search products...">
            <button type="submit" class="btn btn-dark btn-sm">Search</button>
        </form>
    </div>

    <?php if (empty($products)): ?>
        <div class="panel" style="text-align:center; padding:44px 20px;">
            <h3>No products found</h3>
            <p style="color:var(--muted); margin:8px 0 18px;">Try another keyword or browse all categories.</p>
            <a href="/index.php" class="btn btn-primary">Show All Products</a>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $p): ?>
                <?php
                $stock = (int) $p['stock'];
                $stockClass = $stock <= 0 ? 'stock-out' : ($stock <= 15 ? 'stock-low' : 'stock-in');
                $stockLabel = $stock <= 0 ? 'Out of stock' : 'In stock';
                ?>
                <article class="product-card">
                    <a href="/product.php?id=<?= (int) $p['id'] ?>" class="product-visual-link">
                        <?= render_product_visual($p['icon_type'], $p['accent_color'], $p['badge'], (string) ($p['image_url'] ?? '')) ?>
                    </a>
                    <div class="product-body">
                        <div class="product-top-row">
                            <span class="product-cat"><?= h($p['category_name']) ?></span>
                            <?php if ((int) $p['review_count'] > 0): ?>
                                <span class="rating-chip"><span class="stars">★</span> <?= h((string) $p['avg_rating']) ?></span>
                            <?php endif; ?>
                        </div>
                        <a href="/product.php?id=<?= (int) $p['id'] ?>" class="product-title"><?= h($p['name']) ?></a>
                        <p class="product-specs"><?= h($p['specs']) ?></p>

                        <div class="product-meta">
                            <span class="price"><?= format_price((float) $p['price']) ?></span>
                            <span class="stock-pill <?= $stockClass ?>"><?= h($stockLabel) ?></span>
                        </div>

                        <div class="card-actions">
                            <form method="post" action="/cart.php">
                                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn btn-primary btn-sm btn-block" <?= $stock <= 0 ? 'disabled' : '' ?>>
                                    <?= $stock <= 0 ? 'Sold Out' : 'Add to Cart' ?>
                                </button>
                            </form>
                            <a href="/product.php?id=<?= (int) $p['id'] ?>" class="btn btn-outline btn-sm">Details</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php render_footer(); ?>
