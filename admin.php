<?php

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/commerce.php';

$dashboard = fetchAdminDashboardData();
$currentCustomer = getCurrentCustomer();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | DRAPE</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="cart-body">
    <header class="header">
        <div class="header-inner">
            <a href="index.php" class="logo">DRAPE</a>
            <nav class="nav">
                <a href="index.php" class="nav-link">Shop</a>
                <a href="cart.php" class="nav-link">Bag</a>
                <?php if ($currentCustomer !== null): ?>
                    <span class="nav-link active"><?= htmlspecialchars($currentCustomer['name']) ?></span>
                    <a href="logout.php?redirect_to=admin.php" class="nav-link">Logout</a>
                <?php else: ?>
                    <a href="login.php?redirect_to=admin.php" class="nav-link">Login</a>
                <?php endif; ?>
                <a href="admin.php" class="cart-btn active">Admin</a>
            </nav>
        </div>
    </header>

    <main class="cart-page">
        <div class="cart-heading">
            <h1>Admin Records</h1>
            <p>Users, preferences, scans, orders, and wishlist records are shown here.</p>
        </div>

        <section class="admin-grid">
            <article class="admin-panel">
                <h2>Users</h2>
                <div class="admin-table">
                    <?php foreach ($dashboard['users'] as $row): ?>
                        <div class="admin-row"><strong><?= htmlspecialchars($row['name']) ?></strong><span><?= htmlspecialchars($row['email']) ?></span></div>
                    <?php endforeach; ?>
                </div>
            </article>

            <article class="admin-panel">
                <h2>Preferences</h2>
                <div class="admin-table">
                    <?php foreach ($dashboard['preferences'] as $row): ?>
                        <div class="admin-row"><strong><?= htmlspecialchars($row['name']) ?></strong><span><?= htmlspecialchars(($row['favourite_style'] ?? '') . ' / ' . ($row['favourite_color'] ?? '') . ' / Budget $' . number_format((float) ($row['budget'] ?? 0), 2)) ?></span></div>
                    <?php endforeach; ?>
                </div>
            </article>

            <article class="admin-panel">
                <h2>Body Scans</h2>
                <div class="admin-table">
                    <?php foreach ($dashboard['scans'] as $row): ?>
                        <div class="admin-scan-row">
                            <?php if (!empty($row['photo_path'])): ?>
                                <img src="<?= htmlspecialchars($row['photo_path']) ?>" alt="scan">
                            <?php endif; ?>
                            <div>
                                <strong><?= htmlspecialchars($row['name']) ?></strong>
                                <span><?= htmlspecialchars(($row['body_shape'] ?? '') . ' / ' . ($row['skin_tone'] ?? '') . ' / ' . ($row['height_estimate'] ?? '')) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>

            <article class="admin-panel">
                <h2>Orders</h2>
                <div class="admin-table">
                    <?php foreach ($dashboard['orders'] as $row): ?>
                        <div class="admin-row"><strong>#<?= (int) $row['id'] ?> <?= htmlspecialchars($row['name']) ?></strong><span>$<?= number_format((float) $row['total_amount'], 2) ?> / <?= htmlspecialchars($row['payment_method']) ?> / Budget $<?= number_format((float) ($row['customer_budget'] ?? 0), 2) ?></span></div>
                    <?php endforeach; ?>
                </div>
            </article>

            <article class="admin-panel admin-panel-wide">
                <h2>Wishlist / Likes</h2>
                <div class="admin-table">
                    <?php foreach ($dashboard['wishlist'] as $row): ?>
                        <div class="admin-row"><strong><?= htmlspecialchars($row['name']) ?></strong><span>Saved product #<?= (int) $row['product_id'] ?> on <?= htmlspecialchars($row['added_at']) ?></span></div>
                    <?php endforeach; ?>
                </div>
            </article>
        </section>
    </main>
</body>
</html>
