<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$admin = require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add_product') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $sku = strtoupper(trim((string) ($_POST['sku'] ?? '')));
        $categoryId = (int) ($_POST['category_id'] ?? 1);
        $price = (float) ($_POST['price'] ?? 0);
        $stock = max(0, (int) ($_POST['stock'] ?? 0));
        $badge = trim((string) ($_POST['badge'] ?? 'New'));
        $specs = trim((string) ($_POST['specs'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $iconType = (string) ($_POST['icon_type'] ?? 'powerbank');
        $imageUrl = '';
        $uploadError = '';

        // Handle optional product picture upload
        if (!empty($_FILES['product_image']) && ($_FILES['product_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['product_image'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $uploadError = 'Image upload failed (error code ' . (int) $file['error'] . ').';
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $uploadError = 'Product image must be smaller than 5 MB.';
            } else {
                $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
                $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = (string) $finfo->file($file['tmp_name']);
                $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

                if (!in_array($ext, $allowedExts, true) || !in_array($mime, $allowedMimes, true)) {
                    $uploadError = 'Please upload a valid JPG, PNG, WEBP, or GIF image.';
                } else {
                    $imgDir = __DIR__ . '/../assets/img';
                    if (!is_dir($imgDir)) {
                        mkdir($imgDir, 0775, true);
                    }
                    $safeBase = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $sku ?: $name), '-'));
                    $fileName = 'prod-' . ($safeBase ?: 'item') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $destPath = $imgDir . '/' . $fileName;
                    if (move_uploaded_file($file['tmp_name'], $destPath)) {
                        $imageUrl = '/assets/img/' . $fileName;
                    } else {
                        $uploadError = 'Could not save uploaded image file.';
                    }
                }
            }
        }

        if ($uploadError !== '') {
            set_flash('error', $uploadError);
        } elseif ($name === '' || $sku === '' || $price <= 0) {
            set_flash('error', 'Name, SKU, and a positive price are required.');
        } else {
            try {
                $ins = $pdo->prepare(
                    'INSERT INTO products (category_id, name, sku, description, price, stock, badge, specs, accent_color, icon_type, image_url)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([$categoryId, $name, $sku, $description, $price, $stock, $badge, $specs, '#00A9E0', $iconType, $imageUrl]);
                set_flash('success', 'Product "' . $name . '" added to catalog.');
            } catch (PDOException $e) {
                set_flash('error', 'Could not add product (SKU may already exist).');
            }
        }
        header('Location: /admin/products.php');
        exit;
    }

    if ($action === 'update_stock') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $stock = max(0, (int) ($_POST['stock'] ?? 0));
        $price = (float) ($_POST['price'] ?? 0);
        if ($price > 0) {
            $pdo->prepare('UPDATE products SET stock = ?, price = ? WHERE id = ?')->execute([$stock, $price, $productId]);
            set_flash('success', 'Inventory and pricing updated.');
        }
        header('Location: /admin/products.php');
        exit;
    }

    if ($action === 'delete_product') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        try {
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$productId]);
            set_flash('info', 'Product deleted.');
        } catch (PDOException $e) {
            set_flash('error', 'Cannot delete a product that is referenced by existing orders.');
        }
        header('Location: /admin/products.php');
        exit;
    }

    if ($action === 'add_category') {
        $catName = trim((string) ($_POST['cat_name'] ?? ''));
        if ($catName !== '') {
            $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $catName), '-'));
            try {
                $pdo->prepare('INSERT INTO categories (name, slug) VALUES (?, ?)')->execute([$catName, $slug]);
                set_flash('success', 'Category "' . $catName . '" created.');
            } catch (PDOException $e) {
                set_flash('error', 'Category already exists.');
            }
        }
        header('Location: /admin/products.php');
        exit;
    }
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY id ASC')->fetchAll();
$products = $pdo->query(
    'SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC'
)->fetchAll();

$totalRevenue = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'CANCELLED'")->fetchColumn();
$totalOrders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'CUSTOMER'")->fetchColumn();

render_header('Admin Products — Anker Store');
?>

<div class="admin-tabs">
    <a href="/admin/products.php" class="btn btn-dark btn-sm">Products &amp; Inventory</a>
    <a href="/admin/orders.php" class="btn btn-outline btn-sm">Manage Orders (<?= $totalOrders ?>)</a>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <span>Total Products</span>
        <strong><?= count($products) ?></strong>
    </div>
    <div class="kpi-card">
        <span>Total Orders</span>
        <strong><?= $totalOrders ?></strong>
    </div>
    <div class="kpi-card">
        <span>Active Revenue</span>
        <strong><?= format_price($totalRevenue) ?></strong>
    </div>
    <div class="kpi-card">
        <span>Customers</span>
        <strong><?= $totalUsers ?></strong>
    </div>
</div>

<div class="detail-grid" style="margin-bottom:22px;">
    <div class="panel" style="margin-bottom:0;">
        <h3>Add New Product</h3>
        <form method="post" action="/admin/products.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="add_product">

            <div class="form-group">
                <label>Product Name</label>
                <input type="text" name="name" required placeholder="Anker 737 PowerCore 24K">
            </div>
            <div class="form-group">
                <label for="product_image">Product Picture (JPG, PNG, WEBP)</label>
                <input id="product_image" type="file" name="product_image" accept="image/png,image/jpeg,image/webp,image/gif">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>SKU</label>
                    <input type="text" name="sku" required placeholder="ANK-A1289">
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id">
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= h($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Price (BDT)</label>
                    <input type="number" step="0.01" min="1" name="price" required placeholder="2999">
                </div>
                <div class="form-group">
                    <label>Initial Stock</label>
                    <input type="number" min="0" name="stock" required value="20">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Badge</label>
                    <input type="text" name="badge" placeholder="New Arrival">
                </div>
                <div class="form-group">
                    <label>Icon Style</label>
                    <select name="icon_type">
                        <option value="powerbank">Power Bank</option>
                        <option value="maggo">MagGo Wireless</option>
                        <option value="charger">GaN Charger</option>
                        <option value="audio">Earbuds</option>
                        <option value="headphones">Headphones</option>
                        <option value="cable">Cable</option>
                        <option value="hub">USB-C Hub</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Key Specs</label>
                <input type="text" name="specs" placeholder="140W Bi-Directional | Smart Display">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="2" required placeholder="Product details..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-block">+ Add Product</button>
        </form>
    </div>

    <div class="panel" style="margin-bottom:0;">
        <h3>Add Category</h3>
        <form method="post" action="/admin/products.php" style="display:flex; gap:10px; margin-bottom:20px;">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="add_category">
            <input type="text" name="cat_name" required placeholder="e.g. Solar Generators"
                   class="inline-input" style="flex:1; padding:10px 12px; border-radius:9px;">
            <button type="submit" class="btn btn-dark btn-sm">Add</button>
        </form>

        <h3>Active Categories</h3>
        <ul style="list-style:none; display:flex; flex-direction:column; gap:8px;">
            <?php foreach ($categories as $c): ?>
                <li class="cat-row">
                    <strong><?= h($c['name']) ?></strong>
                    <span style="color:var(--muted); font-size:0.84rem;">/<?= h($c['slug']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<div class="panel">
    <h3>Inventory Management</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Photo</th>
                    <th>SKU</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price &amp; Stock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td>
                            <?php if (!empty($p['image_url'])): ?>
                                <img src="<?= h($p['image_url']) ?>" alt="<?= h($p['name']) ?>" class="admin-thumb">
                            <?php else: ?>
                                <span class="admin-thumb-placeholder">No photo</span>
                            <?php endif; ?>
                        </td>
                        <td><code><?= h($p['sku']) ?></code></td>
                        <td><strong><?= h($p['name']) ?></strong></td>
                        <td><?= h($p['category_name']) ?></td>
                        <td>
                            <form method="post" action="/admin/products.php" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                <input type="hidden" name="action" value="update_stock">
                                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                <input type="number" step="0.01" name="price" value="<?= h((string) $p['price']) ?>" class="inline-input" style="width:92px;">
                                <input type="number" name="stock" value="<?= (int) $p['stock'] ?>" class="inline-input" style="width:68px;">
                                <button type="submit" class="btn btn-outline btn-sm">Save</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="/admin/products.php">
                                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete_product">
                                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_footer(); ?>
