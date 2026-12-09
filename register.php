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
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $address = trim((string) ($_POST['address'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $error = 'Please provide a valid name, email, and a password of at least 6 characters.';
    } else {
        $pdo = get_db();
        $exists = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ?');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role, address, phone) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'CUSTOMER', $address, $phone]);
            $_SESSION['user_id'] = (int) $pdo->lastInsertId();
            set_flash('success', 'Account created! Welcome to Anker Store, ' . $name . '.');
            header('Location: /index.php');
            exit;
        }
    }
}

render_header('Create Account — Anker Store');
?>

<div class="auth-wrap">
    <div class="panel">
        <h2>Create Customer Account</h2>
        <p style="color:var(--muted); font-size:0.9rem; margin-bottom:18px;">
            Join Anker Store to shop fast-charging gear and track your orders.
        </p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="post" action="/register.php">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <div class="form-group">
                <label for="name">Full Name</label>
                <input id="name" type="text" name="name" required value="<?= h((string) ($_POST['name'] ?? '')) ?>" placeholder="Sakib Khondaker">
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input id="email" type="email" name="email" required value="<?= h((string) ($_POST['email'] ?? '')) ?>" placeholder="sakib@example.com">
            </div>
            <div class="form-group">
                <label for="password">Password (min 6 chars)</label>
                <input id="password" type="password" name="password" required minlength="6">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input id="phone" type="text" name="phone" value="<?= h((string) ($_POST['phone'] ?? '')) ?>" placeholder="+880 17...">
                </div>
                <div class="form-group">
                    <label for="address">Shipping Address</label>
                    <input id="address" type="text" name="address" value="<?= h((string) ($_POST['address'] ?? '')) ?>" placeholder="Dhaka, Bangladesh">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
        </form>

        <p style="margin-top:16px; text-align:center; font-size:0.9rem; color:var(--muted);">
            Already registered? <a href="/login.php" style="color:var(--primary-dark); font-weight:600;">Sign in</a>
        </p>
    </div>
</div>

<?php render_footer(); ?>
