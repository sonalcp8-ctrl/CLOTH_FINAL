<?php
/**
 * wardrobe.php  –  Feature 1: Virtual Closet
 * ============================================
 * Lets a logged-in user upload clothes photos, label them,
 * view their digital wardrobe, and get outfit suggestions
 * combining wardrobe items with store products.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/ai_features.php';

$currentUser = getCurrentCustomer();
if ($currentUser === null) {
    header('Location: login.php?redirect_to=wardrobe.php');
    exit;
}

$userId       = (int) $currentUser['id'];
$wardrobeItems = getWardrobeItems($userId);
$suggestions   = suggestOutfitsFromWardrobe($userId);
$styleVersion  = (string) filemtime(__DIR__ . '/style.css');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wardrobe – DRAPE</title>
    <link rel="stylesheet" href="style.css?v=<?= htmlspecialchars($styleVersion) ?>">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="ai-features.css?v=<?= htmlspecialchars($styleVersion) ?>">
</head>
<body>

<!-- ── Header (reused from main site) ──────────────────── -->
<header class="header">
    <div class="header-inner">
        <a href="index.php" class="logo">DRAPE</a>
        <nav class="nav">
            <a href="index.php" class="nav-link">Shop</a>
            <a href="wardrobe.php" class="nav-link active">My Wardrobe</a>
            <a href="style-profile.php" class="nav-link">Style DNA</a>
            <a href="reel-feed.php" class="nav-link">Style Feed</a>
            <a href="logout.php?redirect_to=index.php" class="nav-link">Logout</a>
            <a href="cart.php" class="cart-btn">Bag</a>
        </nav>
    </div>
</header>

<main class="ai-page">
    <div class="ai-page-hero">
        <p class="hero-sub">Your Digital Closet</p>
        <h1 class="hero-title">Virtual <span>Wardrobe</span></h1>
        <p class="hero-copy">Upload your clothes, organise them, and let AI mix your wardrobe with our store to suggest perfect outfits.</p>
    </div>

    <!-- ── Upload Form ──────────────────────────────────── -->
    <section class="ai-card" id="uploadSection">
        <h2 class="ai-card-title">➕ Add a Clothing Item</h2>
        <div class="upload-form-grid">
            <!-- Image upload with preview -->
            <div class="upload-preview-wrap">
                <div class="upload-drop-zone" id="uploadDropZone">
                    <img id="wardrobePreview" src="" alt="" style="display:none">
                    <div id="uploadPlaceholder">
                        <span class="upload-icon">👗</span>
                        <p>Click or drag to upload clothing photo</p>
                    </div>
                    <input type="file" id="wardrobeImageInput" accept="image/*" hidden>
                </div>
            </div>

            <!-- Item details -->
            <div class="upload-fields">
                <div class="field-group">
                    <label for="itemName">Item Name</label>
                    <input type="text" id="itemName" placeholder="e.g. Blue Denim Jacket" class="ai-input">
                </div>
                <div class="field-group">
                    <label for="itemCategory">Category</label>
                    <select id="itemCategory" class="ai-input">
                        <option value="tops">Tops</option>
                        <option value="bottoms">Bottoms</option>
                        <option value="footwear">Footwear</option>
                        <option value="accessories">Accessories</option>
                        <option value="outerwear">Outerwear</option>
                        <option value="dress">Dress / Full Outfit</option>
                    </select>
                </div>
                <div class="field-group">
                    <label for="itemColor">Colour</label>
                    <input type="text" id="itemColor" placeholder="e.g. Navy Blue" class="ai-input">
                </div>
                <div class="field-group">
                    <label for="itemTags">Style Tags</label>
                    <input type="text" id="itemTags" placeholder="casual, street, formal" class="ai-input">
                </div>
                <button class="hero-cta" id="addToWardrobeBtn" type="button">Add to Wardrobe</button>
                <p class="inline-message" id="wardrobeAddMsg"></p>
            </div>
        </div>
    </section>

    <!-- ── Wardrobe Grid ────────────────────────────────── -->
    <section class="ai-card" id="myWardrobeSection">
        <h2 class="ai-card-title">👚 My Wardrobe (<?= count($wardrobeItems) ?> items)</h2>
        <?php if (empty($wardrobeItems)): ?>
            <p class="ai-empty">Your wardrobe is empty. Add some items above!</p>
        <?php else: ?>
        <div class="wardrobe-grid" id="wardrobeGrid">
            <?php foreach ($wardrobeItems as $item): ?>
            <div class="wardrobe-card" data-id="<?= (int)$item['id'] ?>">
                <?php if (!empty($item['image_path'])): ?>
                    <img src="<?= htmlspecialchars($item['image_path']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="wardrobe-card-img">
                <?php else: ?>
                    <div class="wardrobe-card-placeholder">👗</div>
                <?php endif; ?>
                <div class="wardrobe-card-info">
                    <strong><?= htmlspecialchars($item['name']) ?></strong>
                    <span class="badge"><?= htmlspecialchars($item['category']) ?></span>
                    <?php if ($item['color']): ?>
                        <span class="badge badge-color"><?= htmlspecialchars($item['color']) ?></span>
                    <?php endif; ?>
                    <?php if ($item['style_tags']): ?>
                        <p class="wardrobe-tags"><?= htmlspecialchars($item['style_tags']) ?></p>
                    <?php endif; ?>
                </div>
                <button class="delete-btn" data-id="<?= (int)$item['id'] ?>" title="Remove">✕</button>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- ── AI Outfit Suggestions ───────────────────────── -->
    <section class="ai-card" id="outfitSuggestionsSection">
        <h2 class="ai-card-title">✨ Outfit Suggestions (Wardrobe + Store)</h2>
        <?php if (!empty($suggestions['missing_categories'])): ?>
            <p class="ai-tip">Your wardrobe is missing: <strong><?= implode(', ', array_map('ucfirst', $suggestions['missing_categories'])) ?></strong> — here are store picks to complete your look.</p>
        <?php endif; ?>

        <?php if (!empty($suggestions['store_suggestions'])): ?>
        <div class="products-grid" style="margin-top:1.5rem">
            <?php foreach ($suggestions['store_suggestions'] as $p): ?>
            <div class="product-card">
                <div class="product-media">
                    <img src="<?= htmlspecialchars($p['img'] ?? '') ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
                </div>
                <div class="product-info">
                    <p class="product-name"><?= htmlspecialchars($p['name']) ?></p>
                    <p class="product-price">₹<?= number_format((float)$p['price'], 0) ?></p>
                    <span class="badge"><?= htmlspecialchars($p['category']) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
            <p class="ai-empty">Your wardrobe is already well-rounded! Browse our store for new additions.</p>
        <?php endif; ?>
    </section>
</main>

<footer class="footer">
    <p>&copy; 2026 DRAPE. Smart fashion picks for every body.</p>
</footer>

<script>
// ── Virtual Closet JS ──────────────────────────────────────
const API = 'ai_api.php';

// Image preview on upload
const dropZone    = document.getElementById('uploadDropZone');
const imgInput    = document.getElementById('wardrobeImageInput');
const preview     = document.getElementById('wardrobePreview');
const placeholder = document.getElementById('uploadPlaceholder');

dropZone.addEventListener('click', () => imgInput.click());
dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
dropZone.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.classList.remove('drag-over');
    if (e.dataTransfer.files[0]) handleImageFile(e.dataTransfer.files[0]);
});
imgInput.addEventListener('change', () => { if (imgInput.files[0]) handleImageFile(imgInput.files[0]); });

let base64Image = '';
function handleImageFile(file) {
    const reader = new FileReader();
    reader.onload = e => {
        base64Image = e.target.result;
        preview.src = base64Image;
        preview.style.display = 'block';
        placeholder.style.display = 'none';
    };
    reader.readAsDataURL(file);
}

// Add to wardrobe
document.getElementById('addToWardrobeBtn').addEventListener('click', async () => {
    const name     = document.getElementById('itemName').value.trim();
    const category = document.getElementById('itemCategory').value;
    const color    = document.getElementById('itemColor').value.trim();
    const tags     = document.getElementById('itemTags').value.trim();
    const msg      = document.getElementById('wardrobeAddMsg');

    if (!name) { msg.textContent = 'Please enter an item name.'; return; }

    msg.textContent = 'Saving…';
    const res = await fetch(API, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'wardrobe_add', name, category, color, style_tags: tags, image_path: base64Image || null }),
    });
    const data = await res.json();
    if (data.ok) {
        msg.textContent = '✓ Added! Refresh to see your updated wardrobe.';
        // Reset form
        document.getElementById('itemName').value = '';
        document.getElementById('itemColor').value = '';
        document.getElementById('itemTags').value = '';
        base64Image = '';
        preview.style.display = 'none';
        placeholder.style.display = 'flex';
    } else {
        msg.textContent = data.error || 'Error saving. Please try again.';
    }
});

// Delete wardrobe item
document.querySelectorAll('.delete-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
        const id   = btn.dataset.id;
        const card = btn.closest('.wardrobe-card');
        const res  = await fetch(API, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'wardrobe_delete', id }),
        });
        const data = await res.json();
        if (data.ok) card.remove();
    });
});
<div class="chat-btn" onclick="openChat()">
   💬
</div>

</script>
</body>
</html>
