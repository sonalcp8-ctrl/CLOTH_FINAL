<?php

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/commerce.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'save-preference') {
    $result = savePreferenceOnce($_POST);
    if ($result['success'] ?? false) {
        logCustomerIn(
            trim((string) ($_POST['name'] ?? 'Guest User')),
            strtolower(trim((string) ($_POST['email'] ?? '')))
        );
    }
    echo json_encode($result);
    exit;
}

if ($action === 'scan-body') {
    logCustomerIn(
        trim((string) ($_POST['name'] ?? 'Guest User')),
        strtolower(trim((string) ($_POST['email'] ?? '')))
    );
    echo json_encode(scanBodyAndRecommend($_POST));
    exit;
}

if ($action === 'toggle-wishlist') {
    $email = (string) ($_POST['email'] ?? ($_SESSION['customer_email'] ?? ''));
    $name = (string) ($_POST['name'] ?? ($_SESSION['customer_name'] ?? 'Guest User'));
    echo json_encode(toggleWishlist($email, $name, (int) ($_POST['product_id'] ?? 0)));
    exit;
}

if ($action === 'customer-profile') {
    echo json_encode([
        'success' => true,
        'profile' => getCustomerProfileByEmail((string) ($_GET['email'] ?? ($_SESSION['customer_email'] ?? ''))),
        'wishlist' => $_SESSION['wishlist'] ?? [],
    ]);
    exit;
}

http_response_code(400);
echo json_encode([
    'success' => false,
    'message' => 'Invalid action.',
]);
