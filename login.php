<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

if (is_logged_in()) {
    header('Location: /index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        set_flash('success', 'Welcome back, ' . $user['name'] . '!');
        header('Location: ' . ($user['role'] === 'ADMIN' ? '/admin/products.php' : '/index.php'));
        exit;
    }

    $error = 'Invalid email or password.';
}

render_header('Sign In — Anker Store');
?>

<div class="auth-wrap">
    <div class="panel">
        <h2>Sign In to Anker Store</h2>
        <p style="color:var(--muted); font-size:0.9rem; margin-bottom:18px;">
            Access your shopping cart, order history, and product reviews.
        </p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="post" action="/login.php">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input id="email" type="email" name="email" required value="<?= h((string) ($_POST['email'] ?? '')) ?>" placeholder="you@example.com">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>

        <p style="margin-top:16px; text-align:center; font-size:0.9rem; color:var(--muted);">
            New to Anker Store? <a href="/register.php" style="color:var(--primary-dark); font-weight:600;">Create an account</a>
        </p>

        <div class="demo-box">
            <strong>Seeded Demo Accounts (from README):</strong><br>
            Admin: <code>admin@ecommerce.com</code> / <code>admin123</code><br>
            Customer: <code>customer@ankerstore.com</code> / <code>customer123</code>
        </div>
    </div>
</div>

<?php render_footer(); ?>
