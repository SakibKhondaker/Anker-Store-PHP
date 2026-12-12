<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Generates a crisp inline SVG product illustration based on product category icon type.
 */
function render_product_visual(string $iconType, string $accent = '#00A9E0', string $badge = '', string $imageUrl = ''): string
{
    $safeAccent = h($accent);
    $badgeHtml = $badge !== '' ? '<span class="product-badge">' . h($badge) . '</span>' : '';

    if ($imageUrl !== '') {
        return '<div class="product-visual has-photo" style="--card-accent:' . $safeAccent . '">'
            . $badgeHtml
            . '<img src="' . h($imageUrl) . '" alt="Product photo" class="product-photo">'
            . '</div>';
    }

    $svg = match ($iconType) {
        'powerbank' => '<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="34" y="14" width="52" height="92" rx="12" fill="#0F172A" stroke="' . $safeAccent . '" stroke-width="3"/>
            <rect x="44" y="28" width="32" height="22" rx="4" fill="' . $safeAccent . '" fill-opacity="0.2" stroke="' . $safeAccent . '" stroke-width="1.5"/>
            <text x="60" y="43" text-anchor="middle" fill="#E0F2FE" font-size="11" font-weight="700" font-family="sans-serif">250W</text>
            <path d="M62 60L53 74H61L58 88L68 72H60L62 60Z" fill="' . $safeAccent . '"/>
            <circle cx="52" cy="96" r="2.5" fill="#94A3B8"/>
            <circle cx="60" cy="96" r="2.5" fill="#94A3B8"/>
            <circle cx="68" cy="96" r="2.5" fill="' . $safeAccent . '"/>
        </svg>',
        'maggo' => '<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="30" y="18" width="60" height="84" rx="14" fill="#0F172A" stroke="' . $safeAccent . '" stroke-width="3"/>
            <circle cx="60" cy="56" r="18" stroke="' . $safeAccent . '" stroke-width="4" stroke-dasharray="90 12"/>
            <path d="M61 46L54 57H60L58 66L66 55H60L61 46Z" fill="#E0F2FE"/>
            <rect x="55" y="79" width="10" height="4" rx="2" fill="' . $safeAccent . '"/>
        </svg>',
        'charger' => '<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="28" y="30" width="64" height="62" rx="12" fill="#0F172A" stroke="' . $safeAccent . '" stroke-width="3"/>
            <rect x="44" y="16" width="8" height="14" rx="2" fill="#94A3B8"/>
            <rect x="68" y="16" width="8" height="14" rx="2" fill="#94A3B8"/>
            <rect x="42" y="48" width="16" height="6" rx="3" fill="' . $safeAccent . '"/>
            <rect x="62" y="48" width="16" height="6" rx="3" fill="' . $safeAccent . '"/>
            <rect x="48" y="64" width="24" height="8" rx="3" fill="#334155" stroke="#94A3B8" stroke-width="1.5"/>
            <text x="60" y="84" text-anchor="middle" fill="#94A3B8" font-size="8" font-weight="700" font-family="sans-serif">GaNPrime</text>
        </svg>',
        'audio' => '<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="24" y="34" width="72" height="54" rx="22" fill="#0F172A" stroke="' . $safeAccent . '" stroke-width="3"/>
            <path d="M26 56H94" stroke="#334155" stroke-width="2"/>
            <circle cx="48" cy="56" r="10" fill="#1E293B" stroke="' . $safeAccent . '" stroke-width="2"/>
            <circle cx="72" cy="56" r="10" fill="#1E293B" stroke="' . $safeAccent . '" stroke-width="2"/>
            <circle cx="60" cy="76" r="3" fill="' . $safeAccent . '"/>
        </svg>',
        'headphones' => '<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M28 64C28 42 42 26 60 26C78 26 92 42 92 64" stroke="' . $safeAccent . '" stroke-width="5" stroke-linecap="round"/>
            <rect x="20" y="58" width="18" height="34" rx="9" fill="#0F172A" stroke="' . $safeAccent . '" stroke-width="3"/>
            <rect x="82" y="58" width="18" height="34" rx="9" fill="#0F172A" stroke="' . $safeAccent . '" stroke-width="3"/>
            <path d="M46 68C50 62 54 74 60 68C66 62 70 74 74 68" stroke="#E0F2FE" stroke-width="2.5" stroke-linecap="round"/>
        </svg>',
        'cable' => '<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M36 40C20 40 20 82 44 82H76C100 82 100 40 84 40" stroke="' . $safeAccent . '" stroke-width="6" stroke-linecap="round"/>
            <rect x="34" y="28" width="16" height="24" rx="4" fill="#0F172A" stroke="' . $safeAccent . '" stroke-width="2.5"/>
            <rect x="70" y="28" width="16" height="24" rx="4" fill="#0F172A" stroke="' . $safeAccent . '" stroke-width="2.5"/>
            <rect x="38" y="20" width="8" height="8" rx="1.5" fill="#CBD5E1"/>
            <rect x="74" y="20" width="8" height="8" rx="1.5" fill="#CBD5E1"/>
        </svg>',
        'hub' => '<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="18" y="42" width="84" height="36" rx="8" fill="#0F172A" stroke="' . $safeAccent . '" stroke-width="3"/>
            <rect x="28" y="54" width="12" height="12" rx="2" fill="' . $safeAccent . '"/>
            <rect x="46" y="56" width="14" height="8" rx="2" fill="#38BDF8"/>
            <rect x="66" y="56" width="14" height="8" rx="2" fill="#38BDF8"/>
            <circle cx="90" cy="60" r="4" fill="#10B981"/>
        </svg>',
        default => '<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="26" y="26" width="68" height="68" rx="14" fill="#0F172A" stroke="' . $safeAccent . '" stroke-width="3"/>
            <path d="M62 38L48 64H60L57 82L72 56H60L62 38Z" fill="' . $safeAccent . '"/>
        </svg>',
    };

    return '<div class="product-visual" style="--card-accent:' . $safeAccent . '">' . $badgeHtml . $svg . '</div>';
}

function render_header(string $title = 'Anker Store'): void
{
    $user = current_user();
    $isAdmin = $user !== null && $user['role'] === 'ADMIN';
    $cartTotal = $isAdmin ? 0 : cart_count();
    $flash = get_flash();
    $theme = current_theme();
    $nextTheme = $theme === 'dark' ? 'light' : 'dark';
    $currentUri = (string) ($_SERVER['REQUEST_URI'] ?? '/index.php');
    $currentPath = parse_url($currentUri, PHP_URL_PATH) ?: '/';
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= h($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="navbar">
    <div class="container nav-inner">
        <a href="/index.php" class="brand" aria-label="Anker Store">
            <img src="/assets/img/anker-logo.png" alt="Anker" class="brand-logo">
        </a>

        <nav class="nav-links">
            <a href="/index.php" class="<?= $currentPath === '/' || $currentPath === '/index.php' ? 'active' : '' ?>">Shop</a>
            <?php if ($user): ?>
                <?php if (!$isAdmin): ?>
                    <a href="/orders.php" class="<?= str_starts_with($currentPath, '/order') ? 'active' : '' ?>">Orders</a>
                    <a href="/cart.php" class="cart-link <?= $currentPath === '/cart.php' ? 'active' : '' ?>">
                        Cart
                        <?php if ($cartTotal > 0): ?>
                            <span class="cart-badge"><?= $cartTotal ?></span>
                        <?php endif; ?>
                    </a>
                <?php else: ?>
                    <a href="/admin/products.php" class="<?= str_starts_with($currentPath, '/admin') ? 'active' : '' ?>">Admin</a>
                <?php endif; ?>
                <a href="/logout.php" class="btn btn-outline btn-sm">Logout</a>
            <?php else: ?>
                <a href="/login.php" class="<?= $currentPath === '/login.php' ? 'active' : '' ?>">Sign In</a>
                <a href="/register.php" class="btn btn-primary btn-sm">Sign Up</a>
            <?php endif; ?>

            <form method="post" action="/theme.php" class="theme-form">
                <input type="hidden" name="mode" value="<?= h($nextTheme) ?>">
                <input type="hidden" name="redirect" value="<?= h($currentUri) ?>">
                <button type="submit" class="theme-toggle" title="Switch to <?= h(ucfirst($nextTheme)) ?> mode">
                    <?= $theme === 'dark' ? '☀ Light' : '🌙 Dark' ?>
                </button>
            </form>
        </nav>
    </div>
</header>

<main class="container main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash['type']) ?>">
            <?= h($flash['message']) ?>
        </div>
    <?php endif; ?>
    <?php
}

function render_footer(): void
{
    $isAdmin = is_admin();
    ?>
</main>

<footer class="footer">
    <div class="container footer-inner">
        <div>
            <strong>ANKER STORE</strong> &copy; <?= date('Y') ?>
        </div>
        <div class="footer-links">
            <a href="/index.php">Shop</a>
            <?php if (!$isAdmin): ?>
                <a href="/cart.php">Cart</a>
                <a href="/orders.php">Orders</a>
            <?php else: ?>
                <a href="/admin/products.php">Admin Products</a>
                <a href="/admin/orders.php">Admin Orders</a>
            <?php endif; ?>
            <a href="/login.php">Account</a>
        </div>
    </div>
</footer>
</body>
</html>
    <?php
}
