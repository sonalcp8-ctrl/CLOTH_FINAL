<?php
/**
 * reel-feed.php  –  Feature 8: Reel / Short Video Style Feed
 * ===========================================================
 * A scrollable, TikTok/Instagram-style outfit card feed.
 * Each card shows a hero outfit image with buy-the-look products.
 * Users can tap a card to expand the full outfit, like it,
 * or add individual items to cart.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/ai_features.php';

$currentUser  = getCurrentCustomer();
$cards        = getReelFeedCards(10);
$styleVersion = (string) filemtime(__DIR__ . '/style.css');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Style Feed – DRAPE</title>
    <link rel="stylesheet" href="style.css?v=<?= htmlspecialchars($styleVersion) ?>">
    <link rel="stylesheet" href="ai-features.css?v=<?= htmlspecialchars($styleVersion) ?>">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<header class="header">
    <div class="header-inner">
        <a href="index.php" class="logo">DRAPE</a>
        <nav class="nav">
            <a href="index.php" class="nav-link">Shop</a>
            <a href="wardrobe.php" class="nav-link">My Wardrobe</a>
            <a href="style-profile.php" class="nav-link">Style DNA</a>
            <a href="reel-feed.php" class="nav-link active">Style Feed</a>
            <?php if ($currentUser): ?>
                <a href="logout.php?redirect_to=index.php" class="nav-link">Logout</a>
            <?php else: ?>
                <a href="login.php?redirect_to=reel-feed.php" class="nav-link">Login</a>
            <?php endif; ?>
            <a href="cart.php" class="cart-btn">Bag</a>
        </nav>
    </div>
</header>

<main class="reel-page">
    <div class="reel-header">
        <p class="hero-sub">Swipe. Discover. Shop.</p>
        <h1 class="hero-title">Style <span>Feed</span></h1>
    </div>

    <!-- ── Reel Feed Container ──────────────────────────── -->
    <div class="reel-feed" id="reelFeed">
        <?php foreach ($cards as $index => $card): ?>
        <div class="reel-card" data-index="<?= $index ?>">

            <!-- Hero image (full-bleed) -->
            <div class="reel-hero">
                <?php if ($card['hero']): ?>
                <img src="<?= htmlspecialchars($card['hero']['img'] ?? '') ?>"
                     alt="<?= htmlspecialchars($card['title']) ?>"
                     class="reel-hero-img" loading="lazy">
                <?php else: ?>
                <div class="reel-hero-placeholder">✨</div>
                <?php endif; ?>

                <!-- Overlay badges -->
                <div class="reel-overlay">
                    <div class="reel-badges">
                        <span class="reel-mood-badge"><?= htmlspecialchars($card['mood']) ?></span>
                        <span class="reel-occ-badge"><?= htmlspecialchars(ucfirst($card['occasion'])) ?></span>
                    </div>
                    <h3 class="reel-title"><?= htmlspecialchars($card['title']) ?></h3>

                    <!-- Side action buttons -->
                    <div class="reel-actions">
                        <button class="reel-action-btn like-btn" title="Like" data-liked="0">
                            <span class="reel-action-icon">♡</span>
                            <span class="reel-action-label">Like</span>
                        </button>
                        <button class="reel-action-btn save-btn" title="Save outfit">
                            <span class="reel-action-icon">🔖</span>
                            <span class="reel-action-label">Save</span>
                        </button>
                        <button class="reel-action-btn expand-btn" title="View outfit"
                                data-index="<?= $index ?>">
                            <span class="reel-action-icon">👁</span>
                            <span class="reel-action-label">Shop</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Expandable product strip (hidden by default) -->
            <div class="reel-products-strip" id="strip-<?= $index ?>" style="display:none">
                <p class="strip-label">Shop this look →</p>
                <div class="strip-scroll">
                    <?php foreach ($card['products'] as $p): ?>
                    <div class="strip-card">
                        <img src="<?= htmlspecialchars($p['img'] ?? '') ?>"
                             alt="<?= htmlspecialchars($p['name']) ?>"
                             class="strip-img" loading="lazy">
                        <p class="strip-name"><?= htmlspecialchars($p['name']) ?></p>
                        <p class="strip-price">₹<?= number_format((float)$p['price'], 0) ?></p>
                        <button class="strip-buy-btn" type="button">+ Add to Bag</button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
        <?php endforeach; ?>
    </div>

    <!-- Load more button (could load from API in a real app) -->
    <div class="reel-load-more">
        <button class="secondary-action" id="loadMoreBtn" type="button">Load More Looks ↓</button>
    </div>
</main>

<footer class="footer">
    <p>&copy; 2026 DRAPE. Smart fashion picks for every body.</p>
</footer>

<script>
// ── Reel Feed JS ───────────────────────────────────────────

// Like toggle
document.querySelectorAll('.like-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const liked = btn.dataset.liked === '1';
        btn.dataset.liked = liked ? '0' : '1';
        btn.querySelector('.reel-action-icon').textContent = liked ? '♡' : '♥';
        btn.classList.toggle('liked', !liked);
    });
});

// Expand / collapse outfit strip
document.querySelectorAll('.expand-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const index = btn.dataset.index;
        const strip = document.getElementById('strip-' + index);
        const isOpen = strip.style.display !== 'none';
        // Close all strips first
        document.querySelectorAll('.reel-products-strip').forEach(s => s.style.display = 'none');
        document.querySelectorAll('.expand-btn .reel-action-label').forEach(l => l.textContent = 'Shop');
        if (!isOpen) {
            strip.style.display = 'block';
            btn.querySelector('.reel-action-label').textContent = 'Close';
            strip.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    });
});

// Save outfit (visual feedback only – a real app would call the API)
document.querySelectorAll('.save-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        btn.classList.toggle('saved');
        btn.querySelector('.reel-action-label').textContent =
            btn.classList.contains('saved') ? 'Saved ✓' : 'Save';
    });
});

// Add to bag (connects to existing cart logic if present)
document.querySelectorAll('.strip-buy-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        btn.textContent = '✓ Added';
        btn.disabled = true;
        // In a full integration you'd call the cart API here
        setTimeout(() => { btn.textContent = '+ Add to Bag'; btn.disabled = false; }, 2000);
    });
});

// Load more (reloads same cards as demo; in production, paginate via API)
document.getElementById('loadMoreBtn').addEventListener('click', async () => {
    const btn  = document.getElementById('loadMoreBtn');
    btn.textContent = 'Loading…';
    const res  = await fetch('ai_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'reel_feed', limit: 5 }),
    });
    const data = await res.json();
    btn.textContent = 'Load More Looks ↓';

    if (data.ok && data.cards) {
        // In a real app, render new cards and append to #reelFeed
        // For this demo, just show an alert
        alert(`${data.cards.length} more outfit cards available! Integrate pagination to show them.`);
    }
});

// ── Keyboard navigation (arrow keys scroll between reels) ──
let currentReel = 0;
const cards = document.querySelectorAll('.reel-card');
document.addEventListener('keydown', e => {
    if (e.key === 'ArrowDown' && currentReel < cards.length - 1) {
        currentReel++;
        cards[currentReel].scrollIntoView({ behavior: 'smooth' });
    }
    if (e.key === 'ArrowUp' && currentReel > 0) {
        currentReel--;
        cards[currentReel].scrollIntoView({ behavior: 'smooth' });
    }
});
</script>
</body>
</html>
