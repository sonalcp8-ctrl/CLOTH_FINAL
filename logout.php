<?php

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

$redirectTo = sanitizeRedirectTarget($_GET['redirect_to'] ?? $_POST['redirect_to'] ?? 'index.php');
$previousCustomer = getCurrentCustomer();

logCustomerOut();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logged Out | DRAPE</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
</head>
<body class="cart-body">
    <header class="header">
        <div class="header-inner">
            <a href="index.php" class="logo">DRAPE</a>
            <nav class="nav">
                <a href="index.php" class="nav-link">Shop</a>
                <a href="cart.php" class="nav-link">Bag</a>
                <a href="login.php?redirect_to=<?= htmlspecialchars($redirectTo) ?>" class="nav-link">Login Again</a>
            </nav>
        </div>
    </header>

    <main class="cart-page">
        <div class="cart-heading">
            <h1>Signed Out</h1>
            <p>Your session has ended safely. You can continue shopping or sign in again whenever you want.</p>
        </div>

        <section class="auth-layout">
            <article class="cart-empty auth-card auth-info-card">
                <span class="match-banner">Last Account</span>
                <h2>Recent profile details</h2>
                <div class="auth-account-list">
                    <div class="auth-account-row">
                        <strong>Name</strong>
                        <span><?= htmlspecialchars((string) ($previousCustomer['name'] ?? 'Guest User')) ?></span>
                    </div>
                    <div class="auth-account-row">
                        <strong>Email</strong>
                        <span><?= htmlspecialchars((string) ($previousCustomer['email'] ?? 'Not available')) ?></span>
                    </div>
                    <div class="auth-account-row">
                        <strong>Phone</strong>
                        <span><?= htmlspecialchars((string) (($previousCustomer['phone'] ?? '') !== '' ? $previousCustomer['phone'] : 'Not saved')) ?></span>
                    </div>
                    <div class="auth-account-row">
                        <strong>City</strong>
                        <span><?= htmlspecialchars((string) (($previousCustomer['city'] ?? '') !== '' ? $previousCustomer['city'] : 'Not saved')) ?></span>
                    </div>
                </div>
            </article>

            <section class="cart-empty auth-card auth-form-card">
                <span class="match-banner">What Next</span>
                <h2>Come back anytime</h2>
                <p>Your public shopping pages remain available. Sign in again to access wishlist continuity, profile-based checkout, and saved AI studio details.</p>
                <div class="auth-benefit-list">
                    <div class="auth-benefit-item">
                        <strong>Continue browsing</strong>
                        <span>Explore catalog and product search without logging in.</span>
                    </div>
                    <div class="auth-benefit-item">
                        <strong>Login again</strong>
                        <span>Restore wishlist, bag convenience, and scan-related preferences.</span>
                    </div>
                </div>
                <div class="auth-action-row">
                    <a href="<?= htmlspecialchars($redirectTo) ?>" class="hero-secondary">Continue Shopping</a>
                    <a href="login.php?redirect_to=<?= htmlspecialchars($redirectTo) ?>" class="checkout-btn auth-link-btn">Login Again</a>
                </div>
            </section>
        </section>
    </main>
</body>
</html>
