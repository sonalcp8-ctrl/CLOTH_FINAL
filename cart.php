<?php

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/commerce.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (!isset($_SESSION['wishlist']) || !is_array($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

function cartCount(array $cart): int
{
    return array_sum(array_column($cart, 'qty'));
}

function cartTotals(array $cart): array
{
    $subtotal = array_reduce(
        $cart,
        static fn(float $carry, array $item): float => $carry + ((float) $item['price'] * (int) $item['qty']),
        0.0
    );
    $tax = $subtotal * 0.18;
    return ['subtotal' => $subtotal, 'tax' => $tax, 'total' => $subtotal + $tax];
}

function sendJson(array $payload): void
{
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

$productsById = getProductsById();
$allProducts  = getProducts();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'buy_now') {
    $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
    $size = trim((string) ($_POST['size'] ?? $_GET['size'] ?? ''));
    $product = $productsById[$id] ?? null;
    if ($product !== null) {
        $_SESSION['cart'] = [$product['id'] => [
            'id' => $product['id'], 'name' => $product['name'],
            'price' => $product['price'], 'img' => $product['img'], 'qty' => 1,
            'size' => $size !== '' ? $size : 'Not selected',
        ]];
    }
}

if ($action === 'add') {
    $id = (int) ($_POST['id'] ?? 0);
    $product = $productsById[$id] ?? null;
    if ($product === null) { sendJson(['success' => false, 'message' => 'Product not found.']); }
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['qty']++;
    } else {
        $_SESSION['cart'][$id] = ['id' => $product['id'], 'name' => $product['name'],
            'price' => $product['price'], 'img' => $product['img'], 'qty' => 1];
    }
    sendJson(['success' => true, 'count' => cartCount($_SESSION['cart'])]);
}

if ($action === 'update') {
    $id = (int) ($_POST['id'] ?? 0);
    $qty = max(0, (int) ($_POST['qty'] ?? 0));
    if ($qty === 0) { unset($_SESSION['cart'][$id]); }
    elseif (isset($_SESSION['cart'][$id])) { $_SESSION['cart'][$id]['qty'] = $qty; }
    $totals = cartTotals($_SESSION['cart']);
    sendJson(['success' => true, 'count' => cartCount($_SESSION['cart']),
        'subtotal' => $totals['subtotal'], 'tax' => $totals['tax'], 'total' => $totals['total']]);
}

if ($action === 'remove') {
    $id = (int) ($_POST['id'] ?? 0);
    unset($_SESSION['cart'][$id]);
    $totals = cartTotals($_SESSION['cart']);
    sendJson(['success' => true, 'count' => cartCount($_SESSION['cart']),
        'subtotal' => $totals['subtotal'], 'tax' => $totals['tax'], 'total' => $totals['total']]);
}

if ($action === 'count') { sendJson(['count' => cartCount($_SESSION['cart'])]); }
if ($action === 'clear') { $_SESSION['cart'] = []; sendJson(['success' => true, 'count' => 0]); }

if ($action === 'place_order') {
    $result = placeOrder($_POST, $_SESSION['cart']);
    if ($result['success'] ?? false) { $_SESSION['cart'] = []; }
    sendJson($result);
}

$cartItems      = $_SESSION['cart'];
$totals         = cartTotals($cartItems);
$profile        = getCustomerProfileByEmail((string) ($_SESSION['customer_email'] ?? ''));
$currentCustomer = getCurrentCustomer();
$wishlistProducts = array_values(array_filter($productsById, static fn(array $p): bool => in_array($p['id'], $_SESSION['wishlist'], true)));

// Build "You May Also Like" — based on categories in cart
$cartCategories = [];
foreach ($cartItems as $item) {
    $p = $productsById[$item['id']] ?? null;
    if ($p) $cartCategories[] = $p['category'];
}
$cartCategories = array_unique($cartCategories);
$cartIds = array_keys($cartItems);

$suggestedProducts = array_values(array_filter($allProducts, function($p) use ($cartCategories, $cartIds) {
    return in_array($p['category'], $cartCategories) && !in_array($p['id'], $cartIds);
}));

// Shuffle & take 6 — if not enough from same category, add from other categories
if (count($suggestedProducts) < 4) {
    $extras = array_values(array_filter($allProducts, fn($p) => !in_array($p['id'], $cartIds) && !in_array($p, $suggestedProducts)));
    shuffle($extras);
    $suggestedProducts = array_merge($suggestedProducts, array_slice($extras, 0, 6 - count($suggestedProducts)));
}
shuffle($suggestedProducts);
$suggestedProducts = array_slice($suggestedProducts, 0, 6);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Bag | DRAPE</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ── Cart page extras ───────────────────────── */
        .cart-body { background: linear-gradient(180deg, #fff5fb, #ffe8f4); }

        .cart-item-image {
            width: 88px; height: 88px; object-fit: cover;
            border-radius: 14px; flex-shrink: 0;
        }

        .checkout-form { display: flex; flex-direction: column; gap: 12px; margin-top: 20px; }
        .checkout-form input,
        .checkout-form select,
        .checkout-form textarea {
            width: 100%; border: 1.5px solid #e2e6f0; border-radius: 14px;
            padding: 12px 16px; font-family: inherit; font-size: 0.93rem;
            color: #2d0a1a; background: #fff0f6; outline: none;
            transition: border-color 0.2s; box-sizing: border-box;
        }
        .checkout-form input:focus,
        .checkout-form select:focus,
        .checkout-form textarea:focus {
            border-color: #e91e8c;
            box-shadow: 0 0 0 3px rgba(45,107,228,0.08);
        }
        .checkout-form textarea { resize: vertical; min-height: 80px; }
        .payment-label {
            display: flex; align-items: center; justify-content: space-between;
            gap: 10px; padding: 12px 14px; border-radius: 16px;
            border: 1.5px solid rgba(233,30,140,0.28);
            background: linear-gradient(135deg, #fff0f7, #ffe1f0);
            color: #9b245d; font-weight: 800; box-shadow: 0 8px 22px rgba(233,30,140,0.08);
        }
        .payment-label span:last-child { font-size: 0.78rem; color: #d81b7c; }
        #paymentMethod {
            border-color: #e91e8c; background: #fff; color: #9b245d;
            font-weight: 800; box-shadow: 0 0 0 4px rgba(233,30,140,0.08);
        }

        /* ── You May Also Like ─────────────────────── */
        .may-like-section {
            width: min(1180px, calc(100% - 40px));
            margin: 40px auto 60px;
        }
        .may-like-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem; color: #2d0a1a; margin: 0 0 6px;
        }
        .may-like-section p {
            color: #b06080; font-size: 0.9rem; margin: 0 0 24px;
        }
        .may-like-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 18px;
        }
        .may-like-card {
            background: #fff; border-radius: 18px;
            border: 1px solid rgba(233,30,140,0.12);
            box-shadow: 0 4px 16px rgba(180,20,80,0.07);
            overflow: hidden;
            transition: transform 0.22s, box-shadow 0.22s;
        }
        .may-like-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(180,20,80,0.13);
        }
        .may-like-card img {
            width: 100%; height: 220px; object-fit: cover; display: block;
        }
        .may-like-info { padding: 14px 16px; }
        .may-like-cat {
            font-size: 0.7rem; text-transform: uppercase;
            letter-spacing: 0.08rem; color: #b06080; margin-bottom: 4px;
        }
        .may-like-name {
            font-size: 0.95rem; font-weight: 600;
            color: #2d0a1a; margin: 0 0 6px;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .may-like-price {
            font-size: 1rem; font-weight: 700;
            background: linear-gradient(135deg, #e91e8c, #f48fb1);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            background-clip: text; margin-bottom: 12px;
        }
        .may-like-btns { display: flex; gap: 8px; }
        .may-like-btns button {
            flex: 1; height: 36px; border: none; border-radius: 10px;
            font-family: inherit; font-size: 0.8rem; font-weight: 700;
            cursor: pointer; transition: 0.2s;
        }
        .btn-add-cart {
            background: linear-gradient(135deg, #e91e8c, #c4176f);
            color: #fff;
        }
        .btn-buy-now {
            background: linear-gradient(135deg, #e91e8c, #f48fb1);
            color: #fff;
        }
        .btn-add-cart:hover, .btn-buy-now:hover { transform: translateY(-1px); }

        /* Summary box */
        .cart-summary { background: #fff; border-radius: 24px; padding: 24px; }
        .summary-row { display: flex; justify-content: space-between; margin-top: 14px; color: #b06080; }
        .summary-total { display: flex; justify-content: space-between; margin-top: 20px;
            padding-top: 18px; border-top: 1px solid #f0f2f8;
            font-size: 1.12rem; font-weight: 700; color: #2d0a1a; }

        .checkout-btn {
            width: 100%; height: 52px; margin-top: 20px; border: none;
            border-radius: 14px; background: linear-gradient(135deg, #e91e8c, #f48fb1);
            color: #fff; font-family: inherit; font-size: 1rem; font-weight: 700;
            cursor: pointer; transition: 0.2s; letter-spacing: 0.02rem;
        }
        .checkout-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(201,168,76,0.3); }

        .cart-items { background: #fff; border-radius: 24px; padding: 18px; }
        .cart-item {
            display: grid; grid-template-columns: 88px 1fr auto auto;
            gap: 16px; align-items: center; padding: 14px 0;
        }
        .cart-item + .cart-item { border-top: 1px solid #f0f2f8; }
        .cart-item-info h2 { margin: 0 0 6px; font-size: 1rem; color: #2d0a1a; }
        .cart-item-info p { margin: 0; font-weight: 700; color: #d81b7c; }

        .qty-controls { display: flex; align-items: center; gap: 10px; }
        .qty-btn {
            width: 34px; height: 34px; border: 1.5px solid #e2e6f0;
            border-radius: 50%; background: #fff0f6; color: #2d0a1a;
            font-size: 1rem; cursor: pointer; transition: 0.2s;
        }
        .qty-btn:hover { background: #e91e8c; color: #fff; border-color: #e91e8c; }
        .remove-btn {
            border: 1.5px solid #fee2e2; border-radius: 999px;
            background: transparent; color: #e05050; padding: 8px 14px;
            font-family: inherit; font-size: 0.84rem; cursor: pointer; transition: 0.2s;
        }
        .remove-btn:hover { background: #fee2e2; }

        .cart-empty { text-align: center; padding: 60px 20px; background: #fff; border-radius: 24px; }
        .cart-empty h2 { font-family: 'Playfair Display', serif; color: #2d0a1a; margin-bottom: 10px; }
        .cart-empty p { color: #b06080; margin-bottom: 28px; }

        .back-link { display: inline-flex; align-items: center; gap: 6px;
            color: #b06080; font-size: 0.9rem; margin-bottom: 20px; text-decoration: none; }
        .back-link:hover { color: #0d1526; }

        @media(max-width:768px) {
            .cart-layout { grid-template-columns: 1fr; }
            .cart-item { grid-template-columns: 72px 1fr; grid-template-rows: auto auto; }
            .qty-controls, .remove-btn { grid-column: 2; }
            .may-like-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body class="cart-body">
    <header class="header">
        <div class="header-inner">
            <a href="index.php" class="logo">DRAPE</a>
            <nav class="nav">
                <a href="index.php" class="nav-link">Shop</a>
                <a href="admin.php" class="nav-link">Admin</a>
                <?php if ($currentCustomer !== null): ?>
                    <span class="nav-link active"><?= htmlspecialchars($currentCustomer['name']) ?></span>
                    <a href="logout.php?redirect_to=cart.php" class="nav-link">Logout</a>
                <?php else: ?>
                    <a href="login.php?redirect_to=cart.php" class="nav-link">Login</a>
                <?php endif; ?>
                <a href="cart.php" class="cart-btn active">Bag <span class="cart-count" id="cartCount"><?= cartCount($cartItems) ?></span></a>
            </nav>
        </div>
    </header>

    <main class="cart-page">
        <a href="index.php" class="back-link">← Back to Shop</a>
        <div class="cart-heading">
            <h1>Your Bag</h1>
            <p><?= cartCount($cartItems) ?> item(s) ready for checkout. Wishlist: <?= count($wishlistProducts) ?> saved items.</p>
        </div>

        <?php if (empty($cartItems)): ?>
            <section class="cart-empty">
                <div style="font-size:3rem;margin-bottom:16px;">🛍️</div>
                <h2>Your bag is empty</h2>
                <p>Add a few pieces from the shop and they will show up here.</p>
                <a href="index.php" class="checkout-btn" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none;width:auto;padding:0 32px;">Continue Shopping →</a>
            </section>
        <?php else: ?>
            <section class="cart-layout">
                <!-- LEFT: Cart items -->
                <div class="cart-items" id="cartItems">
                    <?php foreach ($cartItems as $item): ?>
                        <article class="cart-item" id="item-<?= (int) $item['id'] ?>">
                            <img src="<?= htmlspecialchars($item['img']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="cart-item-image">
                            <div class="cart-item-info">
                                <h2><?= htmlspecialchars($item['name']) ?></h2>
                                <p>&#8377;<?= number_format((float) $item['price'], 0) ?></p>
                                <?php if (!empty($item['size'])): ?>
                                    <p style="color:#6b7a99;font-size:0.82rem;font-weight:600;margin-top:4px;">Size: <?= htmlspecialchars((string) $item['size']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="qty-controls">
                                <button class="qty-btn" type="button" data-id="<?= (int) $item['id'] ?>" data-delta="-1">−</button>
                                <span class="qty-num" id="qty-<?= (int) $item['id'] ?>"><?= (int) $item['qty'] ?></span>
                                <button class="qty-btn" type="button" data-id="<?= (int) $item['id'] ?>" data-delta="1">+</button>
                            </div>
                            <button class="remove-btn" type="button" data-id="<?= (int) $item['id'] ?>">Remove</button>
                        </article>
                    <?php endforeach; ?>
                </div>

                <!-- RIGHT: Order Summary -->
                <aside class="cart-summary">
                    <h2 style="font-family:'Playfair Display',serif;margin:0 0 4px;color:#0d1526;">Order Summary</h2>
                    <div class="summary-row"><span>Subtotal</span><span id="subtotal">&#8377;<?= number_format($totals['subtotal'], 0) ?></span></div>
                    <div class="summary-row"><span>Shipping</span><span style="color:#22c55e;font-weight:600;">Free</span></div>
                    <div class="summary-row"><span>Tax (18% GST)</span><span id="tax">&#8377;<?= number_format($totals['tax'], 0) ?></span></div>
                    <div class="summary-total"><span>Total</span><span id="grandTotal">&#8377;<?= number_format($totals['total'], 0) ?></span></div>

                    <div class="checkout-form">
                        <input type="text" id="checkoutName" placeholder="Full name" value="<?= htmlspecialchars((string) ($profile['name'] ?? ($_SESSION['customer_name'] ?? ''))) ?>">
                        <input type="email" id="checkoutEmail" placeholder="Email address" value="<?= htmlspecialchars((string) ($profile['email'] ?? ($_SESSION['customer_email'] ?? ''))) ?>">
                        <textarea id="checkoutAddress" placeholder="Delivery address — house no., street, city, pincode"></textarea>
                        <div class="payment-label"><span>Payment Method</span><span>Required</span></div>
                        <select id="paymentMethod">
                            <option value="cod">Cash on Delivery</option>
                            <option value="upi">UPI</option>
                            <option value="card">Card</option>
                            <option value="netbanking">Net Banking</option>
                        </select>
                    </div>
                    <p style="color:#6b7a99;font-size:0.85rem;margin:10px 0 0;">Enter your address, select a payment method, and place your order.</p>
                    <p class="inline-message" id="checkoutMessage" style="color:#22c55e;font-size:0.88rem;min-height:1.2em;margin:6px 0 0;"></p>
                    <button class="checkout-btn" type="button" id="checkoutBtn">Place Order →</button>
                </aside>
            </section>
        <?php endif; ?>

        <!-- Wishlist strip -->
        <?php if (!empty($wishlistProducts)): ?>
            <section style="width:min(1180px,calc(100% - 40px));margin:32px auto 0;">
                <h2 style="font-family:'Playfair Display',serif;font-size:1.5rem;color:#0d1526;margin:0 0 6px;">❤️ Saved & Liked</h2>
                <p style="color:#6b7a99;font-size:0.88rem;margin:0 0 20px;">Your wishlist items for quick access.</p>
                <div class="may-like-grid">
                    <?php foreach (array_slice($wishlistProducts, 0, 4) as $p): ?>
                        <div class="may-like-card">
                            <img src="<?= htmlspecialchars($p['img']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                            <div class="may-like-info">
                                <div class="may-like-cat"><?= htmlspecialchars($p['category']) ?></div>
                                <div class="may-like-name"><?= htmlspecialchars($p['name']) ?></div>
                                <div class="may-like-price">&#8377;<?= number_format((float) $p['price'], 0) ?></div>
                                <div class="may-like-btns">
                                    <button class="btn-add-cart may-add" data-id="<?= (int) $p['id'] ?>" data-name="<?= htmlspecialchars($p['name']) ?>">Add to Bag</button>
                                    <button class="btn-buy-now may-buy" data-id="<?= (int) $p['id'] ?>">Buy Now</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- YOU MAY ALSO LIKE -->
        <?php if (!empty($suggestedProducts)): ?>
            <section class="may-like-section">
                <h2>You May Also Like</h2>
                <p>
                    <?php if (!empty($cartCategories)): ?>
                        Similar picks from <?= implode(', ', array_map('ucfirst', $cartCategories)) ?> — curated for you
                    <?php else: ?>
                        Handpicked fashion pieces you'll love
                    <?php endif; ?>
                </p>
                <div class="may-like-grid">
                    <?php foreach ($suggestedProducts as $p): ?>
                        <div class="may-like-card">
                            <img src="<?= htmlspecialchars($p['img']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                            <div class="may-like-info">
                                <div class="may-like-cat"><?= ucfirst(htmlspecialchars($p['category'])) ?> · <?= ucfirst(htmlspecialchars($p['color'])) ?></div>
                                <div class="may-like-name"><?= htmlspecialchars($p['name']) ?></div>
                                <div class="may-like-price">&#8377;<?= number_format((float) $p['price'], 0) ?></div>
                                <div class="may-like-btns">
                                    <button class="btn-add-cart may-add" data-id="<?= (int) $p['id'] ?>" data-name="<?= htmlspecialchars($p['name']) ?>">Add to Bag</button>
                                    <button class="btn-buy-now may-buy" data-id="<?= (int) $p['id'] ?>">Buy Now</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <script>
    const fmt = (v) => '₹' + Number(v).toLocaleString('en-IN', { maximumFractionDigits: 0 });

    async function postCart(body) {
        const r = await fetch('cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(body)
        });
        return r.json();
    }

    function updateSummary(data) {
        const f = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = fmt(val ?? 0); };
        const el = document.getElementById('cartCount');
        if (el) el.textContent = data.count;
        f('subtotal', data.subtotal);
        f('tax', data.tax);
        f('grandTotal', data.total);
    }

    // Payment method memory
    const pmField = document.getElementById('paymentMethod');
    const saved = localStorage.getItem('preferredPaymentMethod');
    if (pmField && saved) pmField.value = saved;
    pmField?.addEventListener('change', () => localStorage.setItem('preferredPaymentMethod', pmField.value));

    // Qty buttons
    document.querySelectorAll('.qty-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const id = Number(btn.dataset.id);
            const delta = Number(btn.dataset.delta);
            const qtyEl = document.getElementById(`qty-${id}`);
            const next = Math.max(0, Number(qtyEl.textContent) + delta);
            const data = await postCart({ action: 'update', id, qty: next });
            if (next <= 0) { document.getElementById(`item-${id}`)?.remove(); }
            else { qtyEl.textContent = next; }
            updateSummary(data);
            if (data.count === 0) window.location.reload();
        });
    });

    // Remove buttons
    document.querySelectorAll('.remove-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const id = Number(btn.dataset.id);
            const data = await postCart({ action: 'remove', id });
            document.getElementById(`item-${id}`)?.remove();
            updateSummary(data);
            if (data.count === 0) window.location.reload();
        });
    });

    // Add to bag from suggestions
    document.querySelectorAll('.may-add').forEach(btn => {
        btn.addEventListener('click', async () => {
            const data = await postCart({ action: 'add', id: btn.dataset.id });
            if (data.success) {
                btn.textContent = '✓ Added';
                btn.style.background = '#22c55e';
                const el = document.getElementById('cartCount');
                if (el) el.textContent = data.count;
                setTimeout(() => { btn.textContent = 'Add to Bag'; btn.style.background = ''; }, 2000);
            }
        });
    });

    // Buy now from suggestions
    document.querySelectorAll('.may-buy').forEach(btn => {
        btn.addEventListener('click', () => {
            const size = window.prompt('Select size: XS, S, M, L, XL, XXL, Free Size', 'M');
            if (size) {
                window.location.href = `cart.php?action=buy_now&id=${btn.dataset.id}&size=${encodeURIComponent(size)}`;
            }
        });
    });

    // Place order
    document.getElementById('checkoutBtn')?.addEventListener('click', async () => {
        const msgEl = document.getElementById('checkoutMessage');
        const payload = {
            action: 'place_order',
            name: document.getElementById('checkoutName').value,
            email: document.getElementById('checkoutEmail').value,
            address: document.getElementById('checkoutAddress').value,
            payment_method: pmField?.value || 'cod'
        };
        const data = await postCart(payload);
        msgEl.textContent = data.message || 'Order response received.';
        msgEl.style.color = data.success ? '#22c55e' : '#e05050';
        if (data.success) { setTimeout(() => window.location.reload(), 1400); }
    });
    </script>
</body>
</html>
