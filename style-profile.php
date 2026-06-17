<?php
/**
 * style-profile.php  –  Features 3, 4, 5, 6, 7
 * ==============================================
 * Combined page for:
 *   - Style DNA display (Feature 7)
 *   - Mood-Based Recommendations (Feature 3)
 *   - Budget Outfit Generator (Feature 4)
 *   - Occasion-Based Styling (Feature 5)
 *   - Weather-Based Suggestions (Feature 6)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/ai_features.php';

$currentUser  = getCurrentCustomer();
$userId       = (int) ($currentUser['id'] ?? 0);
$styleDNA     = $userId > 0 ? getStyleDNA($userId) : ['Casual' => 50, 'Formal' => 30, 'Street' => 20];
$personRecs   = $userId > 0 ? getPersonalisedRecommendations($userId, 6) : array_slice(getProducts(), 0, 6);
$weatherData  = getWeatherOutfitSuggestions(); // uses default lat/lon (New Delhi)
$styleVersion = (string) filemtime(__DIR__ . '/style.css');

// DNA colour palette for the chart bars
$dnaColors = ['#d9b06d','#f1ca88','#b87c3a','#e8c87a','#c49552'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Style Profile – DRAPE</title>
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
            <a href="style-profile.php" class="nav-link active">Style DNA</a>
            <a href="reel-feed.php" class="nav-link">Style Feed</a>
            <?php if ($currentUser): ?>
                <a href="logout.php?redirect_to=index.php" class="nav-link">Logout</a>
            <?php else: ?>
                <a href="login.php?redirect_to=style-profile.php" class="nav-link">Login</a>
            <?php endif; ?>
            <a href="cart.php" class="cart-btn">Bag</a>
        </nav>
    </div>
</header>

<main class="ai-page">

    <!-- ── Hero ─────────────────────────────────────────── -->
    <div class="ai-page-hero">
        <p class="hero-sub">AI-Powered Fashion Intelligence</p>
        <h1 class="hero-title">Your <span>Style Profile</span></h1>
        <p class="hero-copy">Discover your Style DNA, find outfits by mood, budget, occasion, and weather — all in one place.</p>
    </div>

    <!-- ── FEATURE 7: Style DNA ─────────────────────────── -->
    <section class="ai-card" id="styleDNASection">
        <h2 class="ai-card-title">🧬 Your Style DNA</h2>
        <?php if ($userId === 0): ?>
            <p class="ai-tip"><a href="login.php?redirect_to=style-profile.php">Log in</a> to see your personalised Style DNA based on your browsing and purchase history.</p>
        <?php endif; ?>
        <div class="dna-chart">
            <?php $i = 0; foreach ($styleDNA as $style => $pct): ?>
            <div class="dna-bar-row">
                <span class="dna-label"><?= htmlspecialchars($style) ?></span>
                <div class="dna-bar-bg">
                    <div class="dna-bar-fill"
                         style="width:<?= $pct ?>%; background:<?= $dnaColors[$i % count($dnaColors)] ?>;"
                         data-pct="<?= $pct ?>">
                    </div>
                </div>
                <span class="dna-pct"><?= $pct ?>%</span>
            </div>
            <?php $i++; endforeach; ?>
        </div>

        <!-- Personalised recommendations based on DNA -->
        <h3 class="ai-sub-title">✨ Picked For You</h3>
        <div class="products-grid mini-grid" id="personRecGrid">
            <?php foreach ($personRecs as $p): ?>
            <div class="product-card mini-card"
                 data-product-id="<?= (int)($p['id'] ?? 0) ?>"
                 data-style-tag="<?= htmlspecialchars(explode(',', $p['tags'] ?? 'casual')[0]) ?>">
                <div class="product-media">
                    <img src="<?= htmlspecialchars($p['img'] ?? '') ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
                </div>
                <div class="product-info">
                    <p class="product-name"><?= htmlspecialchars($p['name']) ?></p>
                    <p class="product-price">₹<?= number_format((float)$p['price'], 0) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ── FEATURE 3: Mood-Based ─────────────────────────── -->
    <section class="ai-card" id="moodSection">
        <h2 class="ai-card-title">😊 Mood-Based Recommendations</h2>
        <p class="ai-tip">How are you feeling today? We'll suggest outfits that match your vibe.</p>
        <div class="mood-btns">
            <button class="mood-btn" data-mood="confident">💼 Confident</button>
            <button class="mood-btn" data-mood="casual">😌 Casual</button>
            <button class="mood-btn" data-mood="bold">🔥 Bold</button>
            <button class="mood-btn" data-mood="romantic">💕 Romantic</button>
        </div>
        <div id="moodResults" class="products-grid mini-grid" style="margin-top:1.5rem;display:none"></div>
        <p id="moodLoading" class="ai-loading-text" style="display:none">Finding your vibe… 🎨</p>
    </section>

    <!-- ── FEATURE 4: Budget Outfit ──────────────────────── -->
    <section class="ai-card" id="budgetSection">
        <h2 class="ai-card-title">💰 Budget Outfit Generator</h2>
        <p class="ai-tip">Enter your total budget and we'll build a complete outfit (top + bottom + shoes + accessory) within it.</p>
        <div class="budget-input-row">
            <span class="currency-symbol">₹</span>
            <input type="number" id="budgetInput" class="ai-input budget-input" placeholder="Enter budget (e.g. 3000)" min="100" step="100">
            <button class="hero-cta" id="budgetBtn" type="button">Generate Outfit</button>
        </div>
        <div id="budgetResults" style="display:none">
            <div class="budget-summary" id="budgetSummary"></div>
            <div class="products-grid mini-grid" id="budgetProductGrid"></div>
        </div>
        <p id="budgetLoading" class="ai-loading-text" style="display:none">Assembling your perfect look… 👗</p>
    </section>

    <!-- ── FEATURE 5: Occasion Styling ───────────────────── -->
    <section class="ai-card" id="occasionSection">
        <h2 class="ai-card-title">🎉 Occasion-Based Styling</h2>
        <p class="ai-tip">Tell us the occasion and we'll curate the perfect outfit.</p>
        <div class="occasion-input-row">
            <input type="text" id="occasionInput" class="ai-input" placeholder="wedding, interview, party, date, gym…">
            <button class="hero-cta" id="occasionBtn" type="button">Style Me</button>
        </div>
        <!-- Quick occasion chips -->
        <div class="occasion-chips">
            <?php foreach (['wedding','interview','party','date','casual','festival','beach','gym'] as $occ): ?>
            <button class="occ-chip" data-occ="<?= $occ ?>"><?= ucfirst($occ) ?></button>
            <?php endforeach; ?>
        </div>
        <div id="occasionResults" style="display:none">
            <div class="occasion-tip-box" id="occasionTip"></div>
            <div class="products-grid mini-grid" id="occasionProductGrid"></div>
        </div>
        <p id="occasionLoading" class="ai-loading-text" style="display:none">Styling your look… ✨</p>
    </section>

    <!-- ── FEATURE 6: Weather ─────────────────────────────── -->
    <section class="ai-card" id="weatherSection">
        <h2 class="ai-card-title">🌤️ Weather-Based Outfit</h2>
        <div class="weather-info-box">
            <div class="weather-stats">
                <span class="weather-temp"><?= number_format($weatherData['weather']['temp'], 1) ?>°C</span>
                <span class="weather-cond"><?= htmlspecialchars($weatherData['weather']['condition']) ?></span>
                <span class="weather-source"><?= $weatherData['weather']['source'] === 'live' ? '🌐 Live' : '📌 Mock' ?> data</span>
            </div>
            <p class="weather-tip"><?= htmlspecialchars($weatherData['profile']['tip']) ?></p>
            <p class="weather-label">Outfit Style: <strong><?= htmlspecialchars($weatherData['profile']['label']) ?></strong></p>
        </div>
        <div class="products-grid mini-grid">
            <?php foreach ($weatherData['outfit'] as $p): ?>
            <div class="product-card mini-card">
                <div class="product-media">
                    <img src="<?= htmlspecialchars($p['img'] ?? '') ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
                </div>
                <div class="product-info">
                    <p class="product-name"><?= htmlspecialchars($p['name']) ?></p>
                    <p class="product-price">₹<?= number_format((float)$p['price'], 0) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <button class="secondary-action" id="refreshWeatherBtn" type="button" style="margin-top:1rem">
            📍 Use My Location
        </button>
    </section>

</main>

<footer class="footer">
    <p>&copy; 2026 DRAPE. Smart fashion picks for every body.</p>
</footer>

<script>
const API = 'ai_api.php';

// ── FEATURE 7: Track product clicks for Style DNA ──────────
document.querySelectorAll('[data-product-id]').forEach(card => {
    card.addEventListener('click', async () => {
        const pid  = card.dataset.productId;
        const tag  = card.dataset.styleTag || 'casual';
        await fetch(API, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'style_event', product_id: pid, event_type: 'click', style_tag: tag }),
        });
    });
});

// ── DNA bar animation ──────────────────────────────────────
window.addEventListener('load', () => {
    document.querySelectorAll('.dna-bar-fill').forEach(bar => {
        const target = bar.dataset.pct;
        bar.style.width = '0%';
        setTimeout(() => { bar.style.width = target + '%'; }, 200);
    });
});

// ── FEATURE 3: Mood ───────────────────────────────────────
document.querySelectorAll('.mood-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
        document.querySelectorAll('.mood-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        const mood    = btn.dataset.mood;
        const results = document.getElementById('moodResults');
        const loading = document.getElementById('moodLoading');
        results.style.display = 'none';
        loading.style.display = 'block';

        const res  = await fetch(API, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({action:'mood', mood}) });
        const data = await res.json();
        loading.style.display = 'none';

        if (data.ok) {
            results.innerHTML = data.data.products.slice(0,6).map(p => productCardHTML(p)).join('');
            results.style.display = 'grid';
        }
    });
});

// ── FEATURE 4: Budget ─────────────────────────────────────
document.getElementById('budgetBtn').addEventListener('click', async () => {
    const budget  = parseFloat(document.getElementById('budgetInput').value);
    if (!budget || budget <= 0) { alert('Please enter a valid budget.'); return; }

    const loading = document.getElementById('budgetLoading');
    const results = document.getElementById('budgetResults');
    loading.style.display = 'block';
    results.style.display = 'none';

    const res  = await fetch(API, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({action:'budget_outfit', budget}) });
    const data = await res.json();
    loading.style.display = 'none';

    if (data.ok) {
        const d = data.data;
        document.getElementById('budgetSummary').innerHTML =
            `<span>Budget: ₹${d.budget.toLocaleString()}</span>` +
            `<span class="spent">Spent: ₹${d.total.toLocaleString()}</span>` +
            `<span class="saved">Saved: ₹${d.remaining.toLocaleString()}</span>`;

        document.getElementById('budgetProductGrid').innerHTML =
            d.outfit.map(p => `
                <div class="product-card mini-card">
                    <div class="badge slot-badge">${p.slot}</div>
                    <div class="product-media"><img src="${escHtml(p.img||'')}" alt="${escHtml(p.name)}" loading="lazy"></div>
                    <div class="product-info">
                        <p class="product-name">${escHtml(p.name)}</p>
                        <p class="product-price">₹${parseFloat(p.price).toLocaleString()}</p>
                    </div>
                </div>`).join('');
        results.style.display = 'block';
    }
});

// ── FEATURE 5: Occasion ───────────────────────────────────
async function loadOccasion(occasion) {
    const loading = document.getElementById('occasionLoading');
    const results = document.getElementById('occasionResults');
    loading.style.display = 'block';
    results.style.display = 'none';

    const res  = await fetch(API, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({action:'occasion_outfit', occasion}) });
    const data = await res.json();
    loading.style.display = 'none';

    if (data.ok) {
        const d = data.data;
        document.getElementById('occasionTip').innerHTML =
            `<strong>${d.occasion.charAt(0).toUpperCase()+d.occasion.slice(1)}</strong> — ${escHtml(d.tip)}`;
        document.getElementById('occasionProductGrid').innerHTML =
            d.outfit.map(p => productCardHTML(p)).join('');
        results.style.display = 'block';
    }
}

document.getElementById('occasionBtn').addEventListener('click', () => {
    const occ = document.getElementById('occasionInput').value.trim();
    if (occ) loadOccasion(occ);
});
document.querySelectorAll('.occ-chip').forEach(chip => {
    chip.addEventListener('click', () => {
        document.querySelectorAll('.occ-chip').forEach(c => c.classList.remove('active'));
        chip.classList.add('active');
        document.getElementById('occasionInput').value = chip.dataset.occ;
        loadOccasion(chip.dataset.occ);
    });
});

// ── FEATURE 6: Weather with geolocation ───────────────────
document.getElementById('refreshWeatherBtn').addEventListener('click', () => {
    if (!navigator.geolocation) { alert('Geolocation not supported.'); return; }
    navigator.geolocation.getCurrentPosition(async pos => {
        const { latitude: lat, longitude: lon } = pos.coords;
        const res  = await fetch(API, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({action:'weather_outfit', lat, lon}) });
        const data = await res.json();
        if (data.ok) {
            // Reload page with new data (simple approach)
            location.reload();
        }
    }, () => alert('Could not get your location.'));
});

// ── Helpers ────────────────────────────────────────────────
function escHtml(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}
function productCardHTML(p) {
    return `<div class="product-card mini-card">
        <div class="product-media"><img src="${escHtml(p.img||'')}" alt="${escHtml(p.name)}" loading="lazy"></div>
        <div class="product-info">
            <p class="product-name">${escHtml(p.name)}</p>
            <p class="product-price">₹${parseFloat(p.price).toLocaleString()}</p>
        </div>
    </div>`;
}
</script>
</body>
</html>
