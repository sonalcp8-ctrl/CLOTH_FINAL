<?php

declare(strict_types=1);

function ensureSessionStarted(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function sanitizeRedirectTarget(?string $target): string
{
    $allowed = [
        'index.php',
        'cart.php',
        'admin.php',
        'login.php',
        'wardrobe.php',
        'style-profile.php',
        'reel-feed.php',
    ];

    $target = trim((string) $target);

    return in_array($target, $allowed, true) ? $target : 'index.php';
}

function logCustomerIn(string $name, string $email, ?string $phone = null, ?string $city = null): void
{
    ensureSessionStarted();

    $_SESSION['customer_name'] = trim($name) !== '' ? trim($name) : 'Guest User';
    $_SESSION['customer_email'] = strtolower(trim($email));
    $_SESSION['customer_phone'] = trim((string) $phone);
    $_SESSION['customer_city'] = trim((string) $city);
    $_SESSION['auth_logged_in'] = true;
}

function logCustomerOut(): void
{
    ensureSessionStarted();

    unset(
        $_SESSION['customer_name'],
        $_SESSION['customer_email'],
        $_SESSION['customer_phone'],
        $_SESSION['customer_city'],
        $_SESSION['customer_id'],
        $_SESSION['auth_logged_in']
    );
}

function isCustomerLoggedIn(): bool
{
    ensureSessionStarted();

    return !empty($_SESSION['auth_logged_in']) && !empty($_SESSION['customer_email']);
}

function getCurrentCustomer(): ?array
{
    if (!isCustomerLoggedIn()) {
        return null;
    }

    $email = (string) ($_SESSION['customer_email'] ?? '');

    // Look up the DB id for this session email so AI features can use it.
    // We cache it in the session to avoid a query on every page load.
    if (empty($_SESSION['customer_id']) && $email !== '') {
        // Load db.php if getDbConnection isn't available yet
        if (!function_exists('getDbConnection')) {
            $dbPath = __DIR__ . '/db.php';
            if (file_exists($dbPath)) require_once $dbPath;
        }
        if (function_exists('getDbConnection')) {
            $pdo = getDbConnection();
            if ($pdo !== null) {
                $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
                $stmt->execute(['email' => $email]);
                $row = $stmt->fetch();
                if ($row) {
                    $_SESSION['customer_id'] = (int) $row['id'];
                }
            }
        }
    }

    return [
        'id'    => (int) ($_SESSION['customer_id'] ?? 0),
        'name'  => (string) ($_SESSION['customer_name']  ?? 'Guest User'),
        'email' => $email,
        'phone' => (string) ($_SESSION['customer_phone'] ?? ''),
        'city'  => (string) ($_SESSION['customer_city']  ?? ''),
    ];
}

ensureSessionStarted();
