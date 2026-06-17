<?php

declare(strict_types=1);

require_once __DIR__ . '/recommendation.php';

function getCustomerProfileByEmail(string $email): ?array
{
    $email = strtolower(trim($email));
    $pdo = getDbConnection();

    if ($email === '' || $pdo === null) {
        return null;
    }

    $supportsBudget = tableColumnExists($pdo, 'user_preferences', 'budget');
    $statement = $pdo->prepare(
        $supportsBudget
            ? 'SELECT u.id, u.name, u.email, up.favourite_style, up.favourite_color, up.occasion, up.size_top, up.size_bottom, up.budget
               FROM users u
               LEFT JOIN user_preferences up ON up.user_id = u.id
               WHERE u.email = :email
               LIMIT 1'
            : 'SELECT u.id, u.name, u.email, up.favourite_style, up.favourite_color, up.occasion, up.size_top, up.size_bottom, 0 AS budget
               FROM users u
               LEFT JOIN user_preferences up ON up.user_id = u.id
               WHERE u.email = :email
               LIMIT 1'
    );
    $statement->execute(['email' => $email]);
    $row = $statement->fetch();

    return $row ?: null;
}

function toggleWishlist(string $email, string $name, int $productId): array
{
    if (!isset($_SESSION['wishlist']) || !is_array($_SESSION['wishlist'])) {
        $_SESSION['wishlist'] = [];
    }

    $active = !in_array($productId, $_SESSION['wishlist'], true);

    if ($active) {
        $_SESSION['wishlist'][] = $productId;
    } else {
        $_SESSION['wishlist'] = array_values(array_filter($_SESSION['wishlist'], static fn(int $id): bool => $id !== $productId));
    }

    $pdo = getDbConnection();
    if ($pdo !== null && trim($email) !== '') {
        try {
            $userId = ensureUser($pdo, $name !== '' ? $name : 'Guest User', strtolower(trim($email)));

            if ($active) {
                $statement = $pdo->prepare(
                    'INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (:user_id, :product_id)'
                );
            } else {
                $statement = $pdo->prepare(
                    'DELETE FROM wishlist WHERE user_id = :user_id AND product_id = :product_id'
                );
            }

            $statement->execute([
                'user_id' => $userId,
                'product_id' => $productId,
            ]);
        } catch (Throwable $exception) {
        }
    }

    return [
        'success' => true,
        'active' => $active,
        'count' => count($_SESSION['wishlist']),
    ];
}

function placeOrder(array $payload, array $items): array
{
    $email = strtolower(trim((string) ($payload['email'] ?? '')));
    $name = trim((string) ($payload['name'] ?? 'Guest User'));
    $paymentMethod = trim((string) ($payload['payment_method'] ?? 'cod'));
    $customerBudget = (float) ($payload['customer_budget'] ?? 0);

    if ($email === '') {
        return ['success' => false, 'message' => 'Email is required to place the order.'];
    }

    if (empty($items)) {
        return ['success' => false, 'message' => 'Your cart is empty.'];
    }

    $subtotal = array_reduce(
        $items,
        static fn(float $carry, array $item): float => $carry + ((float) $item['price'] * (int) $item['qty']),
        0.0
    );
    $tax = $subtotal * 0.18;
    $total = $subtotal + $tax;

    $pdo = getDbConnection();
    if ($pdo === null) {
        return [
            'success' => true,
            'message' => 'Demo order placed. It will also be saved once the database connection is available.',
            'total' => $total,
            'over_budget' => $customerBudget > 0 && $total > $customerBudget,
        ];
    }

    try {
        $pdo->beginTransaction();
        $userId = ensureUser($pdo, $name, $email);
        $supportsPaymentMethod = tableColumnExists($pdo, 'orders', 'payment_method');
        $supportsCustomerBudget = tableColumnExists($pdo, 'orders', 'customer_budget');
        $supportsStatus = tableColumnExists($pdo, 'orders', 'status');

        $order = $pdo->prepare(
            sprintf(
                'INSERT INTO orders (%s) VALUES (%s)',
                implode(', ', array_keys(array_filter([
                    'user_id' => true,
                    'total_amount' => true,
                    'payment_method' => $supportsPaymentMethod,
                    'customer_budget' => $supportsCustomerBudget,
                    'status' => $supportsStatus,
                ]))),
                implode(', ', array_keys(array_filter([
                    ':user_id' => true,
                    ':total_amount' => true,
                    ':payment_method' => $supportsPaymentMethod,
                    ':customer_budget' => $supportsCustomerBudget,
                    ':status' => $supportsStatus,
                ])))
            )
        );
        $orderParams = array_filter([
            'user_id' => $userId,
            'total_amount' => $total,
            'payment_method' => $supportsPaymentMethod ? $paymentMethod : null,
            'customer_budget' => $supportsCustomerBudget ? $customerBudget : null,
            'status' => $supportsStatus ? 'confirmed' : null,
        ], static fn(mixed $value): bool => $value !== null);
        $order->execute($orderParams);

        $orderId = (int) $pdo->lastInsertId();
        $itemInsert = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, qty, price_each) VALUES (:order_id, :product_id, :qty, :price_each)'
        );

        foreach ($items as $item) {
            $itemInsert->execute([
                'order_id' => $orderId,
                'product_id' => $item['id'],
                'qty' => $item['qty'],
                'price_each' => $item['price'],
            ]);
        }

        $pdo->commit();

        return [
            'success' => true,
            'message' => 'Order placed successfully.',
            'order_id' => $orderId,
            'total' => $total,
            'over_budget' => $customerBudget > 0 && $total > $customerBudget,
        ];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        return ['success' => false, 'message' => 'The order could not be placed.'];
    }
}

function fetchAdminDashboardData(): array
{
    $pdo = getDbConnection();
    if ($pdo === null) {
        return [
            'users' => [],
            'preferences' => [],
            'scans' => [],
            'orders' => [],
            'wishlist' => [],
        ];
    }

    $supportsPreferenceBudget = tableColumnExists($pdo, 'user_preferences', 'budget');
    $supportsOrderPaymentMethod = tableColumnExists($pdo, 'orders', 'payment_method');
    $supportsOrderCustomerBudget = tableColumnExists($pdo, 'orders', 'customer_budget');
    $supportsOrderStatus = tableColumnExists($pdo, 'orders', 'status');
    $queries = [
        'users' => 'SELECT id, name, email, created_at FROM users ORDER BY id DESC LIMIT 100',
        'preferences' => $supportsPreferenceBudget
            ? 'SELECT u.name, u.email, up.favourite_style, up.favourite_color, up.occasion, up.size_top, up.size_bottom, up.budget, up.saved_at
               FROM user_preferences up
               INNER JOIN users u ON u.id = up.user_id
               ORDER BY up.id DESC LIMIT 100'
            : 'SELECT u.name, u.email, up.favourite_style, up.favourite_color, up.occasion, up.size_top, up.size_bottom, 0 AS budget, up.saved_at
               FROM user_preferences up
               INNER JOIN users u ON u.id = up.user_id
               ORDER BY up.id DESC LIMIT 100',
        'scans' => 'SELECT u.name, u.email, b.body_shape, b.shoulder_width, b.height_estimate, b.skin_tone, b.photo_path, b.scanned_at
                    FROM body_scans b
                    INNER JOIN users u ON u.id = b.user_id
                    ORDER BY b.id DESC LIMIT 100',
        'orders' => sprintf(
            'SELECT o.id, u.name, u.email, o.total_amount, %s, %s, %s, o.created_at
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id
             ORDER BY o.id DESC LIMIT 100',
            $supportsOrderPaymentMethod ? 'o.payment_method' : '\'N/A\' AS payment_method',
            $supportsOrderCustomerBudget ? 'o.customer_budget' : '0 AS customer_budget',
            $supportsOrderStatus ? 'o.status' : '\'confirmed\' AS status'
        ),
        'wishlist' => 'SELECT u.name, u.email, w.product_id, w.added_at
                       FROM wishlist w
                       INNER JOIN users u ON u.id = w.user_id
                       ORDER BY w.id DESC LIMIT 100',
    ];

    $result = [];
    foreach ($queries as $key => $sql) {
        $result[$key] = $pdo->query($sql)->fetchAll();
    }

    return $result;
}
