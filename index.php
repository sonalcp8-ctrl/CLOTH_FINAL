<?php

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/store.php';

$products        = getProducts();
$currentCustomer = getCurrentCustomer();
$styleVersion    = (string) filemtime(__DIR__ . '/style.css');
$scriptVersion   = (string) filemtime(__DIR__ . '/ai-stylist.js');

// Category quick-links with unique images (no repeats)
$categoryCards = [
    ['label' => 'Sarees',        'filter' => 'saree',          'img' => 'https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=600&q=80'],
    ['label' => 'Western Dress', 'filter' => 'western-dress',  'img' => 'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?auto=format&fit=crop&w=600&q=80'],
    ['label' => 'Men\'s Casual', 'filter' => 'mens-casual',    'img' => 'https://images.unsplash.com/photo-1516826957135-700dedea698c?auto=format&fit=crop&w=600&q=80'],
    ['label' => 'Formal Wear',   'filter' => 'formal',         'img' => 'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?auto=format&fit=crop&w=600&q=80'],
    ['label' => 'Footwear',      'filter' => 'footwear',       'img' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80'],
    ['label' => 'Jewelry',       'filter' => 'jewelry',        'img' => 'https://images.unsplash.com/photo-1515562141207-7a88fb7ce338?auto=format&fit=crop&w=600&q=80'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DRAPE | Smart Fashion Store</title>
    <link rel="stylesheet" href="style.css?v=<?= htmlspecialchars($styleVersion) ?>">
    <link rel="stylesheet" href="ai-features.css?v=<?= htmlspecialchars($styleVersion) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
    /* ── Inline homepage extras ── */
    body { background: linear-gradient(180deg, #fff5fb 0%, #ffe9f5 46%, #fff7fb 100%); }
    .page-wrap { max-width: 1220px; margin: 0 auto; padding: 0 20px; }

    /* HEADER */
    .header {
        position: sticky; top: 0; z-index: 20;
        padding: 0 28px;
        background: rgba(13,21,38,0.97);
        border-bottom: 1px solid rgba(99,118,160,0.2);
        backdrop-filter: blur(18px);
    }
    .header-inner {
        max-width: 1220px; margin: 0 auto;
        display: flex; align-items: center;
        height: 68px; gap: 16px;
    }
    .logo {
        font-family: 'Playfair Display', serif;
        font-size: 1.6rem; letter-spacing: 0.28rem;
        color: #fff; text-decoration: none; flex-shrink: 0;
    }
    .header-search {
        flex: 1; max-width: 380px;
        display: flex; align-items: center; gap: 8px;
    }
    .search-shell {
        flex: 1; display: flex; align-items: center;
        height: 42px; border-radius: 999px;
        border: 1.5px solid rgba(255,255,255,0.15);
        background: rgba(255,255,255,0.08);
        padding: 0 14px; gap: 8px;
        transition: border-color 0.2s;
    }
    .search-shell:focus-within { border-color: rgba(201,168,76,0.6); }
    .search-icon { color: rgba(255,255,255,0.4); font-size: 0.72rem; font-weight:700; text-transform:uppercase; }
    .search-shell input {
        flex: 1; border: none; outline: none;
        background: transparent; color: #fff;
        font-family: inherit; font-size: 0.9rem;
    }
    .search-shell input::placeholder { color: rgba(255,255,255,0.35); }
    .search-clear {
        background: none; border: none; color: rgba(255,255,255,0.4);
        cursor: pointer; opacity: 0; pointer-events: none; transition: 0.2s;
    }
    .search-clear.visible { opacity: 1; pointer-events: auto; }
    .search-btn {
        height: 42px; padding: 0 18px; border: none; border-radius: 999px;
        background: linear-gradient(135deg, #e91e8c, #f48fb1);
        color: #fff; font-weight: 700; font-size: 0.88rem;
        cursor: pointer; flex-shrink: 0; transition: transform 0.2s;
    }
    .search-btn:hover { transform: translateY(-1px); }
    .search-status { display: none; }
    .nav {
        display: flex; align-items: center; gap: 4px;
        flex-wrap: nowrap; margin-left: auto;
    }
    .nav-link, .cart-btn, .nav-tab-btn {
        padding: 8px 12px; border-radius: 999px;
        color: rgba(255,255,255,0.72); font-size: 0.88rem;
        text-decoration: none; background: none; border: none;
        cursor: pointer; font-family: inherit; white-space: nowrap;
        transition: color 0.2s, background 0.2s;
    }
    .nav-link:hover, .nav-link.active,
    .cart-btn:hover, .nav-tab-btn:hover { color: #fff; background: rgba(255,255,255,0.08); }
    .cart-btn { display: flex; align-items: center; gap: 6px; }
    .cart-count {
        display: inline-flex; align-items: center; justify-content: center;
        width: 22px; height: 22px; border-radius: 50%;
        background: #c9a84c; color: #0d1526;
        font-size: 0.75rem; font-weight: 700;
    }

    /* HERO */
    .hero { padding: 28px 20px 0; }
    .hero-shell {
        max-width: 1220px; margin: 0 auto;
        display: grid; grid-template-columns: 1fr 1fr;
        border-radius: 28px; overflow: hidden;
        background: linear-gradient(135deg, #2d0a1a, #5c1033);
        border: 1px solid rgba(233,30,140,0.25);
        min-height: 480px;
    }
    .hero-text { padding: 60px 52px; display: flex; flex-direction: column; justify-content: center; }
    .hero-sub {
        color: #c9a84c; text-transform: uppercase;
        letter-spacing: 0.22rem; font-size: 0.74rem;
        font-weight: 700; margin-bottom: 18px;
    }
    .hero-title {
        font-family: 'Playfair Display', serif;
        font-size: clamp(2.6rem, 5vw, 4rem);
        line-height: 1.05; color: #fff; margin: 0 0 18px;
    }
    .hero-title span { color: #e8c96a; }
    .hero-copy { color: rgba(200,215,255,0.75); line-height: 1.75; margin: 0 0 28px; max-width: 440px; }
    .hero-actions { display: flex; gap: 12px; flex-wrap: wrap; }
    .hero-cta {
        display: inline-flex; align-items: center; justify-content: center;
        height: 50px; padding: 0 26px; border-radius: 999px;
        background: linear-gradient(135deg, #e91e8c, #f48fb1);
        color: #fff; font-weight: 700; font-size: 0.95rem;
        text-decoration: none; border: none; cursor: pointer;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .hero-cta:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(201,168,76,0.35); }
    .hero-secondary {
        display: inline-flex; align-items: center; justify-content: center;
        height: 50px; padding: 0 22px; border-radius: 999px;
        border: 1.5px solid rgba(255,255,255,0.25);
        background: transparent; color: #fff;
        font-family: inherit; font-size: 0.95rem; cursor: pointer;
        transition: background 0.2s;
    }
    .hero-secondary:hover { background: rgba(255,255,255,0.08); }
    .hero-points { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 24px; }
    .hero-points span {
        padding: 8px 14px; border-radius: 999px;
        border: 1px solid rgba(255,255,255,0.12);
        color: rgba(255,255,255,0.55); font-size: 0.82rem;
    }
    .hero-media { position: relative; overflow: hidden; }
    .hero-model-image {
        position: absolute; inset: 0; width: 100%; height: 100%;
        object-fit: cover; object-position: top center;
    }
    .hero-media-overlay {
        position: absolute; inset: 0;
        background: linear-gradient(to right, rgba(13,21,38,0.5) 0%, transparent 45%);
    }
    .hero-media-badges {
        position: absolute; bottom: 24px; left: 50%;
        transform: translateX(-50%); display: flex; gap: 10px;
    }
    .hero-badge {
        display: flex; flex-direction: column; align-items: center;
        padding: 12px 18px; border-radius: 16px;
        background: rgba(13,21,38,0.72); border: 1px solid rgba(201,168,76,0.35);
        backdrop-filter: blur(10px); min-width: 82px;
    }
    .hero-badge-num { font-family: 'Playfair Display', serif; font-size: 1.4rem; color: #e8c96a; font-weight: 700; line-height: 1; }
    .hero-badge-label { font-size: 0.68rem; color: rgba(255,255,255,0.6); text-transform: uppercase; letter-spacing: 0.08rem; margin-top: 4px; }

    /* CATEGORY STRIP */
    .cat-strip { padding: 36px 20px 0; }
    .cat-strip-inner { max-width: 1220px; margin: 0 auto; }
    .section-head { display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 20px; }
    .section-title { font-family: 'Playfair Display', serif; font-size: 1.5rem; color: #0d1526; margin: 0; }
    .section-link { color: #2d6be4; font-size: 0.88rem; text-decoration: none; }
    .section-link:hover { text-decoration: underline; }
    .cat-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 12px; }
    .cat-card {
        position: relative; border-radius: 18px; overflow: hidden;
        aspect-ratio: 3/4; cursor: pointer; text-decoration: none;
        transition: transform 0.25s, box-shadow 0.25s;
    }
    .cat-card:hover { transform: translateY(-4px); box-shadow: 0 16px 40px rgba(20,40,100,0.15); }
    .cat-card img { width: 100%; height: 100%; object-fit: cover; }
    .cat-card-label {
        position: absolute; bottom: 0; left: 0; right: 0;
        padding: 28px 12px 14px;
        background: linear-gradient(to top, rgba(13,21,38,0.88), transparent);
        color: #fff; font-weight: 700; font-size: 0.88rem; text-align: center;
    }

    /* FILTERS */
    .filters-bar { padding: 36px 20px 0; }
    .filters-inner {
        max-width: 1220px; margin: 0 auto;
        display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
        padding: 14px 18px; border-radius: 999px;
        background: rgba(255,255,255,0.92); border: 1px solid rgba(233,30,140,0.18);
        box-shadow: 0 10px 30px rgba(180,20,80,0.08);
    }
    .filter-label { color: #b06080; font-size: 0.86rem; margin-right: 4px; }
    .filter-btn {
        border: 1.5px solid rgba(233,30,140,0.2); background: transparent;
        color: #7a2040; padding: 8px 16px; border-radius: 999px;
        cursor: pointer; font-family: inherit; font-size: 0.86rem;
        transition: all 0.2s;
    }
    .filter-btn:hover, .filter-btn.active { background: #e91e8c; border-color: #e91e8c; color: #fff; }
    .ai-filter-btn { margin-left: auto; background: rgba(233,30,140,0.08); border-color: rgba(233,30,140,0.3); color: #e91e8c; }
    .ai-filter-btn:hover, .ai-filter-btn.active { background: #e91e8c; border-color: #e91e8c; color: #fff; }

    /* PRODUCTS GRID */
    .products-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 22px;
        align-items: stretch;
        max-width: 1220px; margin: 26px auto 0; padding: 0 20px 64px;
    }
    .product-card {
        display: flex; flex-direction: column;
        border-radius: 18px; overflow: hidden;
        background: #fff; border: 1px solid rgba(233,30,140,0.14);
        box-shadow: 0 10px 28px rgba(180,20,80,0.09);
        transition: transform 0.25s, box-shadow 0.25s;
    }
    .product-card:hover { transform: translateY(-4px); box-shadow: 0 18px 44px rgba(180,20,80,0.16); }
    .product-card.hidden { display: none; }
    .product-card.ai-suggested { border-color: rgba(201,168,76,0.6); box-shadow: 0 0 0 2px rgba(201,168,76,0.2); }
    .product-img-wrap { position: relative; aspect-ratio: 3 / 4; background: #fff0f7; overflow: hidden; }
    .product-img { width: 100%; height: 100%; object-fit: cover; object-position: top center; display: block; }
    .wishlist-btn {
        position: absolute; top: 12px; height: 38px; min-width: 38px; padding: 0 10px;
        border-radius: 999px; border: 1px solid rgba(255,255,255,0.3);
        background: rgba(255,255,255,0.88); color: #0d1526;
        cursor: pointer; font-size: 0.78rem; font-weight: 600;
        transition: background 0.2s;
    }
    .wishlist-btn:hover { background: #fff; }
    .wishlist-btn.active { background: rgba(201,168,76,0.2); border-color: rgba(201,168,76,0.5); color: #b5872a; }
    .save-btn { right: 12px; }
    .like-btn { right: 88px; }
    .product-info { padding: 16px; display: flex; flex: 1; flex-direction: column; }
    .product-topline { display: flex; justify-content: space-between; color: #6b7a99; text-transform: uppercase; letter-spacing: 0.07rem; font-size: 0.7rem; margin-bottom: 6px; }
    .product-name { font-size: 1rem; font-weight: 600; color: #0d1526; margin: 0 0 14px; min-height: 2.6em; }
    .product-budget-line { display: flex; align-items: center; justify-content: space-between; }
    .product-price { font-size: 1.08rem; font-weight: 700; color: #d81b7c; }
    .budget-chip { font-size: 0.74rem; color: #a44770; background: #fff0f7; padding: 4px 10px; border-radius: 999px; }
    .product-actions { display: flex; gap: 8px; margin-top: auto; padding-top: 12px; }
    .add-to-cart {
        flex: 1; height: 40px; border: none; border-radius: 12px;
        background: linear-gradient(135deg, #e91e8c, #f48fb1);
        color: #fff; font-weight: 700; font-size: 0.84rem;
        cursor: pointer; font-family: inherit; transition: transform 0.2s;
    }
    .add-to-cart:hover { transform: translateY(-1px); }
    .buy-now-btn {
        height: 40px; padding: 0 14px; border-radius: 12px;
        border: none;
        background: linear-gradient(135deg, #ff5aa7, #e91e8c); color: #fff; font-size: 0.84rem;
        cursor: pointer; font-family: inherit; font-weight: 700; transition: transform 0.2s, box-shadow 0.2s;
    }
    .buy-now-btn:hover { transform: translateY(-1px); box-shadow: 0 8px 18px rgba(233,30,140,0.22); }

    /* FOOTER */
    .footer { text-align: center; padding: 20px; color: #6b7a99; font-size: 0.88rem; border-top: 1px solid rgba(99,118,160,0.12); margin-top: 40px; }

    /* MODAL */
    .modal-overlay { position: fixed; inset: 0; background: rgba(45,10,26,0.55); display: flex; align-items: center; justify-content: center; padding: 24px; opacity: 0; pointer-events: none; transition: opacity 0.2s; z-index: 50; }
    .modal-overlay.open { opacity: 1; pointer-events: auto; }
    .modal { width: min(760px,100%); max-height: 90vh; overflow-y: auto; padding: 28px; border-radius: 28px; border: 1px solid rgba(233,30,140,0.2); background: linear-gradient(180deg,#fff7fb,#ffe8f4); box-shadow: 0 24px 80px rgba(80,20,48,0.24); }
    .studio-modal { width: min(1040px,100%); }
    .modal-close { display: block; margin-left: auto; width: 40px; height: 40px; border: none; border-radius: 50%; background: rgba(255,255,255,0.08); color: #fff; cursor: pointer; font-size: 1rem; }
    .modal-header h2 { font-family: 'Playfair Display',serif; color: #2d0a1a; margin: 8px 0 6px; }
    .modal-header p { color: #8c4d6b; font-size: 0.9rem; margin: 0 0 16px; }
    .studio-steps { display: grid; grid-template-columns: repeat(4,1fr); gap: 8px; margin-bottom: 20px; }
    .studio-step { display: flex; align-items: center; gap: 8px; padding: 10px 12px; border-radius: 14px; border: 1px solid rgba(99,118,160,0.2); background: rgba(255,255,255,0.03); color: rgba(200,215,255,0.5); font-size: 0.84rem; }
    .studio-step span { display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; border-radius: 50%; background: rgba(255,255,255,0.08); color: #fff; font-weight: 700; font-size: 0.8rem; }
    .studio-step.is-active { border-color: rgba(201,168,76,0.4); background: rgba(201,168,76,0.1); color: #fff; }
    .studio-step.is-active span { background: linear-gradient(135deg,#c9a84c,#e8c96a); color: #0d1526; }
    .studio-grid { display: grid; grid-template-columns: 0.9fr 1.1fr; gap: 16px; }
    .studio-panel { padding: 18px; border-radius: 20px; background: #fff; border: 1px solid rgba(233,30,140,0.14); }
    .panel-head span { display: block; color: #e91e8c; text-transform: uppercase; letter-spacing: 0.1rem; font-size: 0.72rem; margin-bottom: 4px; }
    .panel-head strong { color: #2d0a1a; font-size: 0.96rem; }
    .preference-form { display: grid; gap: 10px; margin-top: 14px; }
    .preference-form input, .preference-form select { width: 100%; height: 44px; border-radius: 12px; border: 1px solid rgba(233,30,140,0.18); background: #fff7fb; color: #2d0a1a; padding: 0 12px; font-family: inherit; font-size: 0.88rem; outline: none; }
    .preference-form option { color: #111; }
    .size-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .manual-body-panel label { color: rgba(200,215,255,0.7); font-size: 0.84rem; display: block; margin-bottom: 6px; }
    .secondary-action { height: 42px; padding: 0 16px; border-radius: 999px; border: 1px solid rgba(233,30,140,0.25); background: #fff7fb; color: #b21465; cursor: pointer; font-family: inherit; font-size: 0.86rem; transition: background 0.2s; }
    .secondary-action:hover { background: #ffe4f2; }
    .inline-message { color: #8c4d6b; font-size: 0.84rem; margin: 4px 0 0; }
    .camera-shell { position: relative; min-height: 200px; border-radius: 18px; border: 1px solid rgba(233,30,140,0.16); background: #fff7fb; overflow: hidden; margin: 14px 0; }
    .camera-placeholder { min-height: 200px; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #9d5978; text-align: center; padding: 20px; }
    .camera-feed { width: 100%; height: 280px; object-fit: cover; display: none; }
    .capture-canvas { display: none; }
    .preview-img { width: 100%; max-height: 280px; object-fit: cover; border-radius: 16px; display: none; }
    .camera-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }
    .occasion-select { margin-top: 18px; }
    .occasion-select label { color: #2d0a1a; font-size: 0.88rem; display: block; margin-bottom: 10px; }
    .occasion-btns { display: flex; gap: 8px; flex-wrap: wrap; }
    .occ-btn, .cloth-btn { border: 1px solid rgba(233,30,140,0.2); background: #fff; color: #9b245d; padding: 8px 14px; border-radius: 999px; cursor: pointer; font-family: inherit; font-size: 0.84rem; transition: all 0.2s; }
    .occ-btn:hover, .occ-btn.active, .cloth-btn:hover, .cloth-btn.active { background: #e91e8c; border-color: #e91e8c; color: #fff; }
    .analyse-btn { width: 100%; height: 48px; margin-top: 18px; border: none; border-radius: 14px; background: linear-gradient(135deg,#e91e8c,#f48fb1); color: #fff; font-weight: 700; font-size: 0.95rem; cursor: pointer; font-family: inherit; transition: transform 0.2s; }
    .analyse-btn:hover { transform: translateY(-2px); }
    .analyse-btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
    .ai-results { margin-top: 20px; }
    .ai-loading { display: flex; flex-direction: column; align-items: center; gap: 14px; padding: 28px 0; }
    .spinner { width: 42px; height: 42px; border-radius: 50%; border: 3px solid rgba(255,255,255,0.12); border-top-color: #c9a84c; animation: spin 0.9s linear infinite; }
    @keyframes spin { to { transform: rotate(360deg); } }
    .ai-loading p { color: #8c4d6b; }
    .result-badges { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 14px; }
    .trait-badge { padding: 8px 12px; border-radius: 999px; background: #fff0f7; border: 1px solid rgba(233,30,140,0.18); color: #8c4d6b; font-size: 0.8rem; }
    .body-type-badge { display: flex; width: 100%; justify-content: center; border-radius: 16px; padding: 14px 16px; font-size: 1.35rem; color: #fff; background: linear-gradient(135deg,#e91e8c,#f48fb1); }
    .body-type-result { margin: 0 0 10px; font-size: clamp(1.8rem, 4vw, 2.5rem); font-weight: 800; color: #e91e8c; text-transform: capitalize; }
    .ai-advice { color: #6d3652; font-size: 0.9rem; line-height: 1.6; margin-bottom: 14px; }
    .ai-advice h3 { color: #2d0a1a; font-family: 'Playfair Display',serif; margin: 0 0 8px; }
    .saved-note { color: #b21465; font-size: 0.82rem; }
    .suggested-products { display: grid; gap: 14px; }
    .suggested-card { display: grid; grid-template-columns: 100px 1fr; gap: 14px; padding: 14px; border-radius: 18px; background: #fff; border: 1px solid rgba(233,30,140,0.14); }
    .suggested-card img { width: 100%; height: 100px; object-fit: cover; border-radius: 12px; }
    .match-banner { display: inline-flex; margin-bottom: 8px; padding: 5px 10px; border-radius: 999px; background: #fff0f7; border: 1px solid rgba(233,30,140,0.2); color: #d81b7c; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04rem; }
    .suggested-copy h3 { margin: 0 0 6px; color: #2d0a1a; font-size: 0.9rem; }
    .suggested-copy p { margin: 0 0 10px; color: #7c5368; font-size: 0.82rem; line-height: 1.5; }
    .suggested-meta { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .suggested-meta span { color: #d81b7c; font-weight: 700; }
    .suggested-btns { display: flex; gap: 8px; }
    .mini-cart-btn { height: 34px; padding: 0 12px; border: none; border-radius: 10px; background: linear-gradient(135deg,#e91e8c,#f48fb1); color: #fff; font-weight: 700; font-size: 0.78rem; cursor: pointer; font-family: inherit; }
    .mini-buy-btn { height: 34px; padding: 0 12px; border-radius: 10px; border: none; background: linear-gradient(135deg,#ff5aa7,#e91e8c); color: #fff; font-size: 0.78rem; font-weight: 700; cursor: pointer; font-family: inherit; }

    .size-modal-overlay { position: fixed; inset: 0; z-index: 80; display: none; align-items: center; justify-content: center; padding: 20px; background: rgba(5,4,8,0.72); }
    .size-modal-overlay.open { display: flex; }
    .size-modal {
        width: min(420px, 100%); border-radius: 24px; padding: 24px;
        background: #fff; border: 1px solid rgba(233,30,140,0.18);
        box-shadow: 0 24px 80px rgba(0,0,0,0.35);
    }
    .size-modal h3 { margin: 0 0 8px; color: #2d0a1a; font-size: 1.25rem; }
    .size-modal p { margin: 0 0 18px; color: #6b7a99; font-size: 0.9rem; }
    .size-options { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
    .size-option {
        height: 44px; border-radius: 12px; border: 1.5px solid rgba(99,118,160,0.2);
        background: #fff; color: #0d1526; cursor: pointer; font-weight: 700;
        font-family: inherit; transition: 0.2s;
    }
    .size-option:hover, .size-option.active { border-color: #e91e8c; background: #e91e8c; color: #fff; }
    .size-modal-actions { display: flex; gap: 10px; margin-top: 18px; }
    .size-modal-actions button { flex: 1; height: 44px; border-radius: 12px; cursor: pointer; font-family: inherit; font-weight: 700; }
    .size-cancel { border: 1.5px solid rgba(99,118,160,0.2); background: #fff; color: #0d1526; }
    .size-confirm { border: none; background: linear-gradient(135deg, #e91e8c, #f48fb1); color: #fff; }

    /* TOAST */
    .cart-toast { position: fixed; right: 20px; bottom: 20px; z-index: 100; padding: 12px 18px; border-radius: 999px; background: #0d1526; border: 1px solid rgba(201,168,76,0.35); color: #fff; font-size: 0.88rem; opacity: 0; transform: translateY(10px); pointer-events: none; transition: all 0.3s; }
    .cart-toast.show { opacity: 1; transform: translateY(0); }

    /* SEARCH EMPTY */
    .search-empty-state { max-width: 1220px; margin: 0 auto; padding: 0 20px; }

    /* SIMILAR DRAWER */
    .similar-drawer { max-width: 1220px; margin: 28px auto; border-radius: 24px; border: 1px solid rgba(99,118,160,0.15); background: #fff; box-shadow: 0 8px 32px rgba(20,40,100,0.1); overflow: hidden; }
    .similar-drawer-head { display: flex; align-items: center; justify-content: space-between; padding: 20px 24px 14px; border-bottom: 1px solid rgba(99,118,160,0.12); }
    .similar-drawer-head h3 { margin: 0; color: #0d1526; font-family: 'Playfair Display',serif; }
    .similar-drawer-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px,1fr)); gap: 16px; padding: 20px 24px; }

    /* RESPONSIVE */
    @media (max-width: 1024px) { .cat-grid { grid-template-columns: repeat(3,1fr); } .products-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 768px) {
        .hero-shell { grid-template-columns: 1fr; }
        .hero-media { min-height: 280px; }
        .cat-grid { grid-template-columns: repeat(2,1fr); }
        .products-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .studio-grid { grid-template-columns: 1fr; }
        .studio-steps { grid-template-columns: 1fr 1fr; }
        .hero-text { padding: 36px 28px; }
        .nav-link[href="wardrobe.php"] { display: none; }
    }
    @media (max-width: 480px) { .cat-grid { grid-template-columns: repeat(2,1fr); } .products-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<header class="header">
    <div class="header-inner">
        <a href="index.php" class="logo">DRAPE</a>
        <form class="header-search" id="productSearchForm">
            <label class="search-shell" for="productSearchInput">
                <span class="search-icon">Go</span>
                <input type="search" id="productSearchInput" name="search" placeholder="Search sarees, dresses, men...">
                <button type="button" class="search-clear" id="clearSearchBtn">✕</button>
            </label>
            <button type="submit" class="search-btn">Search</button>
            <p class="search-status" id="searchStatus">Browse all products</p>
        </form>
        <nav class="nav">
            <button class="nav-link nav-tab-btn" type="button" data-search-shortcut="women">Women</button>
            <button class="nav-link nav-tab-btn" type="button" data-search-shortcut="men">Men</button>
            <button class="nav-link nav-tab-btn" type="button" data-search-shortcut="kids">Kids</button>
            <a href="wardrobe.php" class="nav-link">Wardrobe</a>
            <?php if ($currentCustomer !== null): ?>
                <span class="nav-link active"><?= htmlspecialchars($currentCustomer['name']) ?></span>
                <a href="logout.php?redirect_to=index.php" class="nav-link">Logout</a>
            <?php else: ?>
                <a href="login.php?redirect_to=index.php" class="nav-link">Login</a>
            <?php endif; ?>
            <a href="cart.php" class="cart-btn">🛍 Bag <span class="cart-count" id="cartCount">0</span></a>
        </nav>
    </div>
</header>

<!-- HERO -->
<section class="hero">
    <div class="hero-shell">
        <div class="hero-text">
            <p class="hero-sub">New Season Fashion 2026</p>
            <h1 class="hero-title"><span>Sale 20% Off</span><br>On Everything</h1>
            <p class="hero-copy">Discover sarees, western wear, ethnic fusion, and more — curated by AI that understands your body type and personal style.</p>
            <div class="hero-actions">
                <a href="#products" class="hero-cta">Shop Now</a>
                <button class="hero-secondary" type="button" id="openAIHero">AI Styling Studio</button>
            </div>
            <div class="hero-points">
                <span>500+ Products</span>
                <span>AI Body Scan</span>
                <span>Fast Delivery</span>
                <span>Easy Returns</span>
            </div>
        </div>
        <div class="hero-media">
            <img src="https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=900&q=85" alt="Fashion" class="hero-model-image">
            <div class="hero-media-overlay"></div>
            <div class="hero-media-badges">
                <div class="hero-badge">
                    <span class="hero-badge-num">500+</span>
                    <span class="hero-badge-label">Products</span>
                </div>
                <div class="hero-badge">
                    <span class="hero-badge-num">20%</span>
                    <span class="hero-badge-label">Off Today</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CATEGORY STRIP -->
<section class="cat-strip">
    <div class="cat-strip-inner">
        <div class="section-head">
            <h2 class="section-title">Shop by Category</h2>
            <a href="#products" class="section-link">View all →</a>
        </div>
        <div class="cat-grid">
            <?php foreach ($categoryCards as $cat): ?>
            <a href="#products" class="cat-card" data-cat-filter="<?= htmlspecialchars($cat['filter']) ?>">
                <img src="<?= htmlspecialchars($cat['img']) ?>" alt="<?= htmlspecialchars($cat['label']) ?>" loading="lazy">
                <div class="cat-card-label"><?= htmlspecialchars($cat['label']) ?></div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- FILTERS -->
<section class="filters-bar" id="products">
    <div class="filters-inner">
        <span class="filter-label">Filter:</span>
        <button class="filter-btn active" data-filter="all" type="button">All</button>
        <button class="filter-btn" data-filter="saree" type="button">🥻 Saree</button>
        <button class="filter-btn" data-filter="western-dress" type="button">👗 Western</button>
        <button class="filter-btn" data-filter="formal" type="button">👔 Formal/Office</button>
        <button class="filter-btn" data-filter="classical-suit" type="button">🎽 Ethnic Suits</button>
        <button class="filter-btn" data-filter="mens-casual" type="button">👕 Men</button>
        <button class="filter-btn" data-filter="footwear" type="button">👠 Footwear</button>
        <button class="filter-btn" data-filter="jewelry" type="button">💎 Jewelry</button>
        <button class="filter-btn" data-filter="bags" type="button">👜 Bags</button>
        <button class="filter-btn ai-filter-btn" data-filter="ai" type="button">✨ AI Picks</button>
    </div>
</section>

<!-- PRODUCTS -->
<main class="products-grid" id="productsGrid">
    <?php $shownProductImages = []; ?>
    <?php foreach ($products as $product): ?>
    <?php
        $productImage = (string)($product['img'] ?? '');
        if ($productImage === '' || strpos($productImage, 'source.unsplash.com') !== false) {
            continue;
        }
        if (isset($shownProductImages[$productImage])) {
            continue;
        }
        $shownProductImages[$productImage] = true;
        $productTags = array_map('strtolower', $product['tags'] ?? []);
        $productCategory = (string)($product['category'] ?? '');
        $clothingCategories = ['saree', 'western-dress', 'classical-suit', 'formal', 'tops', 'mens-casual', 'kidswear', 'activewear', 'denim'];
        $productGender = in_array('women', $productTags, true) || in_array('ladies', $productTags, true)
            ? 'women'
            : (in_array('men', $productTags, true) ? 'men' : (in_array('kids', $productTags, true) || in_array('kidswear', $productTags, true) || in_array('boys', $productTags, true) || in_array('girls', $productTags, true) ? 'kids' : ''));
        $productKind = in_array($productCategory, $clothingCategories, true) ? 'clothing' : 'accessory';
    ?>
    <article
        class="product-card"
        data-category="<?= htmlspecialchars($product['category']) ?>"
        data-id="<?= (int)$product['id'] ?>"
        data-product-id="<?= (int)$product['id'] ?>"
        data-gender="<?= htmlspecialchars($productGender) ?>"
        data-product-kind="<?= htmlspecialchars($productKind) ?>"
        data-style-tag="<?= htmlspecialchars($product['tags'][0] ?? 'casual') ?>"
        data-price="<?= htmlspecialchars((string)$product['price']) ?>"
        data-name="<?= htmlspecialchars($product['name']) ?>"
        data-color="<?= htmlspecialchars($product['color']) ?>"
        data-tags="<?= htmlspecialchars(implode(',', $product['tags'])) ?>"
    >
        <div class="product-img-wrap">
            <img src="<?= htmlspecialchars($productImage) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-img" loading="lazy">
            <button class="wishlist-btn save-btn" type="button" data-id="<?= (int)$product['id'] ?>" data-name="<?= htmlspecialchars($product['name']) ?>">♡ Save</button>
            <button class="wishlist-btn like-btn" type="button" data-id="<?= (int)$product['id'] ?>" data-name="<?= htmlspecialchars($product['name']) ?>">👍</button>
        </div>
        <div class="product-info">
            <div class="product-topline">
                <span><?= ucfirst(htmlspecialchars($product['category'])) ?></span>
                <span><?= ucfirst(htmlspecialchars($product['color'])) ?></span>
            </div>
            <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
            <div class="product-budget-line">
                <span class="product-price">₹<?= number_format((float)$product['price'], 0) ?></span>
                <span class="budget-chip">Stock <?= (int)($product['stock'] ?? 0) ?></span>
            </div>
            <div class="product-actions">
                <button class="add-to-cart" type="button" data-id="<?= (int)$product['id'] ?>" data-name="<?= htmlspecialchars($product['name']) ?>">Add to Bag</button>
                <button class="buy-now-btn" type="button" data-id="<?= (int)$product['id'] ?>">Buy Now</button>
            </div>
        </div>
    </article>
    <?php endforeach; ?>
</main>

<section class="search-empty-state" id="searchEmptyState" hidden>
    <div style="text-align:center;padding:60px 20px;color:#6b7a99;">
        <p style="font-size:2rem;margin-bottom:12px;">🔍</p>
        <h2 style="color:#0d1526;margin:0 0 10px;">No products found</h2>
        <p id="searchEmptyMessage">Try searching for saree, western dress, men shirt, kids wear, jewelry, footwear.</p>
    </div>
</section>

<!-- AI STUDIO MODAL -->
<div class="modal-overlay" id="aiModal" aria-hidden="true">
    <div class="modal studio-modal" id="ai-stylist">
        <button class="modal-close" id="closeModal" type="button">✕</button>
        <div class="modal-header">
            <h2>✨ Fashion AI Studio</h2>
            <p>Upload photo, choose style &amp; occasion — get outfit picks matched to your body type.</p>
        </div>

        <?php if ($currentCustomer === null): ?>
        <div style="text-align:center;padding:48px 20px 40px;">
            <div style="font-size:3.5rem;margin-bottom:18px;">🔐</div>
            <h3 style="color:#fff;font-family:'Playfair Display',serif;font-size:1.5rem;margin:0 0 12px;">Login to use AI Studio</h3>
            <p style="color:rgba(200,215,255,0.6);max-width:360px;margin:0 auto 28px;line-height:1.65;font-size:0.95rem;">
                Apna body scan save karo, preferences set karo aur budget ke hisaab se personalized outfit recommendations pao.
            </p>
            <a href="login.php?redirect_to=index.php" style="display:inline-flex;align-items:center;height:52px;padding:0 32px;border-radius:999px;background:linear-gradient(135deg,#c9a84c,#e8c96a);color:#0d1526;font-weight:700;text-decoration:none;font-size:1rem;letter-spacing:0.02rem;">
                Login / Sign Up →
            </a>
            <div style="display:flex;gap:28px;justify-content:center;margin-top:36px;flex-wrap:wrap;">
                <div style="text-align:center;color:rgba(200,215,255,0.5);font-size:0.82rem;"><div style="font-size:1.6rem;margin-bottom:8px;">🤖</div>AI Body Scan</div>
                <div style="text-align:center;color:rgba(200,215,255,0.5);font-size:0.82rem;"><div style="font-size:1.6rem;margin-bottom:8px;">👗</div>Outfit Picks</div>
                <div style="text-align:center;color:rgba(200,215,255,0.5);font-size:0.82rem;"><div style="font-size:1.6rem;margin-bottom:8px;">💰</div>Budget Filter</div>
                <div style="text-align:center;color:rgba(200,215,255,0.5);font-size:0.82rem;"><div style="font-size:1.6rem;margin-bottom:8px;">📦</div>Order History</div>
            </div>
        </div>
        <?php else: ?>
        <div style="padding:8px 0 14px;color:rgba(200,215,255,0.65);font-size:0.88rem;">
            Welcome back, <strong style="color:#e8c96a;"><?= htmlspecialchars($currentCustomer['name']) ?></strong> — your scan &amp; preferences will be saved automatically.
        </div>
        <div class="studio-steps">
            <div class="studio-step is-active" data-step-indicator="1"><span>1</span> Photo</div>
            <div class="studio-step" data-step-indicator="2"><span>2</span> Style</div>
            <div class="studio-step" data-step-indicator="3"><span>3</span> Occasion</div>
            <div class="studio-step" data-step-indicator="4"><span>4</span> Results</div>
        </div>
        <div class="studio-grid">
            <section class="studio-panel">
                <div class="panel-head"><span>Your Profile</span><strong>Preferences &amp; budget</strong></div>
                <form id="preferenceForm" class="preference-form">
                    <input type="text" name="name" id="prefName" placeholder="Your name" value="<?= htmlspecialchars($currentCustomer['name'] ?? '') ?>" required>
                    <input type="email" name="email" id="prefEmail" placeholder="Email" value="<?= htmlspecialchars($currentCustomer['email'] ?? '') ?>" required>
                    <button class="secondary-action" type="submit" id="savePreferenceBtn">Save Profile</button>
                    <p class="inline-message" id="preferenceMessage"></p>
                </form>
            </section>
            <section class="studio-panel">
                <div class="panel-head"><span>Step 1</span><strong>Upload your photo (optional)</strong></div>
                <div class="camera-shell" id="cameraShell">
                    <video id="cameraFeed" class="camera-feed" autoplay playsinline muted></video>
                    <canvas id="captureCanvas" width="480" height="640" hidden></canvas>
                    <img id="previewImg" class="preview-img" alt="Preview" style="display:none">
                    <div class="camera-placeholder" id="cameraPlaceholder">
                        <p style="font-size:2rem;margin-bottom:8px;">📷</p>
                        <strong style="color:rgba(200,215,255,0.7)">Upload full body photo</strong>
                        <p style="font-size:0.8rem;margin-top:6px;color:rgba(200,215,255,0.45);">Better photo = better outfit match</p>
                    </div>
                </div>
                <div class="camera-actions">
                    <button class="secondary-action" type="button" id="startCameraBtn">📷 Camera</button>
                    <button class="secondary-action" type="button" id="captureBtn" disabled>Capture</button>
                    <button class="secondary-action" type="button" id="retakeBtn">Retake</button>
                    <button class="secondary-action" type="button" id="uploadTriggerBtn">⬆ Upload</button>
                </div>
                <p class="inline-message" id="cameraMessage">Photo optional — manual body type bhi kaam karega.</p>
                <input type="file" id="photoInput" accept="image/*" hidden>
                <div class="occasion-select">
                    <label>Step 2: Dress Type</label>
                    <div class="occasion-btns">
                        <button class="cloth-btn" data-cloth="saree" type="button">🥻 Saree</button>
                        <button class="cloth-btn active" data-cloth="western-dress" type="button">👗 Western</button>
                        <button class="cloth-btn" data-cloth="casual-wear" type="button">👕 Casual</button>
                        <button class="cloth-btn" data-cloth="formal-wear" type="button">👔 Formal</button>
                    </div>
                </div>
                <div class="occasion-select">
                    <label>Step 3: Occasion</label>
                    <div class="occasion-btns">
                        <button class="occ-btn" data-occ="party" type="button">🎉 Party</button>
                        <button class="occ-btn" data-occ="office" type="button">💼 Office</button>
                        <button class="occ-btn" data-occ="wedding" type="button">💒 Wedding</button>
                        <button class="occ-btn active" data-occ="daily-wear" type="button">☀️ Daily</button>
                    </div>
                </div>
                <button class="analyse-btn" id="analyseBtn" type="button">Get AI Recommendations ✨</button>
            </section>
        </div>
        <div class="ai-results" id="aiResults" style="display:none">
            <div class="ai-loading" id="aiLoading">
                <div class="spinner"></div>
                <p>Analysing your photo and finding best matches...</p>
            </div>
            <div id="aiOutput" style="display:none">
                <div class="result-badges" id="traitBadges"></div>
                <div class="ai-advice" id="aiAdvice"></div>
                <div class="suggested-products" id="suggestedProducts"></div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
</div>

<!-- SIMILAR DRAWER -->
<div class="similar-drawer" id="similarDrawer" hidden>
    <div class="similar-drawer-head">
        <h3 id="similarDrawerTitle">Similar Products</h3>
        <button class="modal-close" id="closeSimilarDrawer" style="background:rgba(99,118,160,0.1);color:#0d1526;">✕</button>
    </div>
    <div class="similar-drawer-grid" id="similarDrawerGrid"></div>
</div>

<div class="size-modal-overlay" id="sizeModal" aria-hidden="true">
    <div class="size-modal" role="dialog" aria-modal="true" aria-labelledby="sizeModalTitle">
        <h3 id="sizeModalTitle">Select Size</h3>
        <p>Buy Now se pehle apna size choose karein.</p>
        <div class="size-options" id="sizeOptions">
            <button class="size-option" type="button" data-size="XS">XS</button>
            <button class="size-option" type="button" data-size="S">S</button>
            <button class="size-option" type="button" data-size="M">M</button>
            <button class="size-option" type="button" data-size="L">L</button>
            <button class="size-option" type="button" data-size="XL">XL</button>
            <button class="size-option" type="button" data-size="XXL">XXL</button>
            <button class="size-option" type="button" data-size="Free Size">Free</button>
        </div>
        <div class="size-modal-actions">
            <button class="size-cancel" type="button" id="cancelSizeBtn">Cancel</button>
            <button class="size-confirm" type="button" id="confirmSizeBtn">Continue</button>
        </div>
    </div>
</div>

<footer class="footer">
    <p>&copy; 2026 DRAPE — Smart fashion picks for every body &nbsp;|&nbsp; <a href="admin.php" style="color:#6b7a99;">Admin</a></p>
</footer>

<script>window.PRODUCTS = <?= json_encode($products, JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="ai-stylist.js?v=<?= htmlspecialchars($scriptVersion) ?>"></script>
<script>
(function() {
    // Category card click → filter
    document.querySelectorAll('.cat-card[data-cat-filter]').forEach(card => {
        card.addEventListener('click', (e) => {
            e.preventDefault();
            const f = card.dataset.catFilter;
            const searchInput = document.getElementById('productSearchInput');
            if (searchInput) searchInput.value = '';
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            const fb = document.querySelector('.filter-btn[data-filter="'+f+'"]');
            if (fb) fb.classList.add('active');
            if (typeof applyFilter === 'function') applyFilter(f);
            document.getElementById('products')?.scrollIntoView({behavior:'smooth', block:'start'});
        });
    });

    // Product card click → similar drawer
    document.querySelectorAll('.product-card').forEach(card => {
        card.addEventListener('click', (e) => {
            if (e.target.closest('button')) return;
            const pid = card.dataset.productId;
            const name = card.dataset.name || 'Product';
            const category = card.dataset.category || '';
            const color = card.dataset.color || '';
            const tags = (card.dataset.tags || '').split(',').map(t => t.trim().toLowerCase()).filter(Boolean);
            if (!pid) return;

            fetch('ai_api.php', {method:'POST', headers:{'Content-Type':'application/json'},
                body: JSON.stringify({action:'style_event', product_id:pid, event_type:'click'})
            }).catch(()=>{});

            const seenSimilarImages = new Set();
            const similar = (window.PRODUCTS||[]).filter(p => {
                if (String(p.id) === String(pid)) return false;
                if (!p.img || String(p.img).includes('source.unsplash.com')) return false;
                const pt = (p.tags||[]).map(t=>String(t).toLowerCase());
                const matches = p.category===category || p.color===color || tags.some(t=>pt.includes(t));
                if (!matches || seenSimilarImages.has(p.img)) return false;
                seenSimilarImages.add(p.img);
                return true;
            }).slice(0,6);

            const drawer = document.getElementById('similarDrawer');
            const grid   = document.getElementById('similarDrawerGrid');
            document.getElementById('similarDrawerTitle').textContent = 'Similar to: '+name;

            grid.innerHTML = similar.length === 0
                ? '<p style="color:#6b7a99;padding:20px">No similar products found.</p>'
                : similar.map(p => {
                    const sn = p.name.replace(/"/g,'&quot;');
                    const pr = Number(p.price).toLocaleString('en-IN');
                    return `<article class="product-card" data-category="${p.category}" data-id="${p.id}" data-product-id="${p.id}" data-style-tag="${(p.tags||[])[0]||'casual'}" data-price="${p.price}" data-name="${sn}" data-color="${p.color}" data-tags="${(p.tags||[]).join(',')}">
                        <div class="product-img-wrap"><img src="${p.img}" alt="${sn}" class="product-img" loading="lazy"></div>
                        <div class="product-info">
                            <div class="product-topline"><span>${p.category}</span><span>${p.color}</span></div>
                            <h3 class="product-name">${p.name}</h3>
                            <div class="product-budget-line"><span class="product-price">₹${pr}</span></div>
                            <div class="product-actions">
                                <button class="add-to-cart" type="button" data-id="${p.id}" data-name="${sn}">Add to Bag</button>
                                <button class="buy-now-btn" type="button" data-id="${p.id}">Buy</button>
                            </div>
                        </div>
                    </article>`;
                }).join('');

            drawer.hidden = false;
            drawer.scrollIntoView({behavior:'smooth', block:'nearest'});
        });
    });

    document.getElementById('closeSimilarDrawer')?.addEventListener('click', () => {
        document.getElementById('similarDrawer').hidden = true;
    });
})();
</script>

<!-- ── DRAPE AI CHAT ASSISTANT ─────────────────────────── -->
<div id="drapeChat" style="
  position:fixed; bottom:24px; right:24px; z-index:999;
  font-family:'DM Sans',sans-serif;
">
  <!-- Toggle bubble -->
  <button id="chatToggle" onclick="toggleChat()" style="
    width:58px; height:58px; border-radius:50%; border:none; cursor:pointer;
    background:linear-gradient(135deg,#0d1526,#1a2d5a);
    box-shadow:0 8px 24px rgba(13,21,38,0.35);
    font-size:1.5rem; color:#fff; display:flex; align-items:center; justify-content:center;
    transition:transform 0.2s;
  " title="Chat with DRAPE AI">✨</button>

  <!-- Chat window -->
  <div id="chatWindow" style="
    display:none; position:absolute; bottom:70px; right:0;
    width:340px; height:480px; border-radius:24px; overflow:hidden;
    background:#fff; box-shadow:0 24px 64px rgba(13,21,38,0.22);
    border:1px solid rgba(99,118,160,0.18);
    flex-direction:column;
  ">
    <!-- Header -->
    <div style="
      background:linear-gradient(135deg,#0d1526,#1a2d5a);
      padding:16px 18px; display:flex; align-items:center; justify-content:space-between;
    ">
      <div style="display:flex;align-items:center;gap:10px;">
        <div style="width:36px;height:36px;border-radius:50%;background:rgba(201,168,76,0.2);display:flex;align-items:center;justify-content:center;font-size:1.1rem;">👗</div>
        <div>
          <div style="color:#fff;font-weight:700;font-size:0.9rem;">DRAPE AI Assistant</div>
          <div style="color:rgba(200,215,255,0.6);font-size:0.72rem;">Photo ki zaroorat nahi ✨</div>
        </div>
      </div>
      <button onclick="toggleChat()" style="background:none;border:none;color:rgba(255,255,255,0.6);cursor:pointer;font-size:1.1rem;padding:4px;">✕</button>
    </div>

    <!-- Messages area -->
    <div id="chatMessages" style="
      flex:1; overflow-y:auto; padding:16px; display:flex; flex-direction:column; gap:10px;
      background:#f8f9fd; height:320px;
    "></div>

    <!-- Input area -->
    <div style="
      padding:12px 14px; background:#fff;
      border-top:1px solid rgba(99,118,160,0.12);
      display:flex; gap:8px; align-items:flex-end;
    ">
      <textarea id="chatInput" placeholder="Outfit ke baare mein poochho..." rows="1" oninput="autoResize(this)" onkeydown="handleKey(event)" style="
        flex:1; border:1.5px solid #e2e6f0; border-radius:12px; padding:10px 12px;
        font-family:inherit; font-size:0.88rem; color:#0d1526; resize:none;
        outline:none; transition:border-color 0.2s; background:#f8f9fd; max-height:80px;
      "></textarea>
      <button onclick="sendMessage()" style="
        width:38px; height:38px; border-radius:50%; border:none; cursor:pointer;
        background:linear-gradient(135deg,#0d1526,#1a2d5a); color:#c9a84c;
        font-size:1rem; display:flex; align-items:center; justify-content:center;
        flex-shrink:0;
      ">→</button>
    </div>

    <!-- Quick suggestions -->
    <div id="quickSuggestions" style="
      padding:0 14px 10px; display:flex; gap:6px; flex-wrap:wrap; background:#fff;
    ">
      <?php
      $suggestions = ["Saree for wedding 💒","Western dress 👗","Budget under ₹70K","Office formal 💼","No photo needed 😊"];
      foreach ($suggestions as $s):
      ?>
      <button onclick="quickSend('<?= htmlspecialchars($s) ?>')" style="
        border:1px solid rgba(99,118,160,0.2); background:#f0f4ff; border-radius:999px;
        padding:4px 10px; font-size:0.76rem; color:#334466; cursor:pointer;
        font-family:inherit; white-space:nowrap;
      "><?= htmlspecialchars($s) ?></button>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<style>
#chatMessages::-webkit-scrollbar { width:4px; }
#chatMessages::-webkit-scrollbar-track { background:transparent; }
#chatMessages::-webkit-scrollbar-thumb { background:rgba(99,118,160,0.3); border-radius:2px; }
.chat-msg-user {
  align-self:flex-end; background:linear-gradient(135deg,#0d1526,#1a2d5a);
  color:#fff; padding:9px 13px; border-radius:16px 16px 4px 16px;
  max-width:82%; font-size:0.88rem; line-height:1.5;
}
.chat-msg-ai {
  align-self:flex-start; background:#fff;
  color:#0d1526; padding:9px 13px; border-radius:16px 16px 16px 4px;
  max-width:88%; font-size:0.88rem; line-height:1.55;
  box-shadow:0 2px 8px rgba(13,21,38,0.08);
  border:1px solid rgba(99,118,160,0.12);
}
.chat-typing {
  align-self:flex-start; background:#fff; padding:10px 14px;
  border-radius:16px 16px 16px 4px; font-size:1.1rem;
  box-shadow:0 2px 8px rgba(13,21,38,0.08);
  border:1px solid rgba(99,118,160,0.12);
  animation:pulse 1.2s infinite;
}
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.4} }
#chatToggle:hover { transform:scale(1.08); }
</style>

<script>
const CHAT_USER_INFO = {
  name: '<?= htmlspecialchars($currentCustomer["name"] ?? "") ?>',
  budget: ''
};

let chatHistory = [];
let chatOpen = false;
let chatGreeted = false;

function toggleChat() {
  chatOpen = !chatOpen;
  const win = document.getElementById('chatWindow');
  win.style.display = chatOpen ? 'flex' : 'none';
  win.style.flexDirection = 'column';
  if (chatOpen && !chatGreeted) {
    chatGreeted = true;
    const name = CHAT_USER_INFO.name;
    const greeting = name
      ? `Namaste ${name}! 👋 Main DRAPE ka AI Fashion Assistant hoon. Photo upload ki zaroorat nahi — sirf batao kya dhundh rahi/rahe hain, main perfect outfit suggest karunga! ✨

Kis occasion ke liye shopping hai?`
      : `Namaste! 👋 Main DRAPE ka AI Fashion Assistant hoon.

Photo ki **bilkul zaroorat nahi** — sirf apni preferences batao, main aapke liye best outfit recommend karunga! 😊

Kis occasion ke liye outfit chahiye?`;
    appendMsg('ai', greeting);
    chatHistory.push({ role: 'assistant', content: greeting });
  }
  if (chatOpen) document.getElementById('chatInput').focus();
}

function appendMsg(role, text) {
  const div = document.getElementById('chatMessages');
  const msg = document.createElement('div');
  msg.className = role === 'user' ? 'chat-msg-user' : 'chat-msg-ai';
  msg.textContent = text;
  div.appendChild(msg);
  div.scrollTop = div.scrollHeight;
  return msg;
}

function showTyping() {
  const div = document.getElementById('chatMessages');
  const t = document.createElement('div');
  t.className = 'chat-typing';
  t.id = 'chatTyping';
  t.textContent = '✨ ...';
  div.appendChild(t);
  div.scrollTop = div.scrollHeight;
}

function removeTyping() {
  const t = document.getElementById('chatTyping');
  if (t) t.remove();
}

function autoResize(el) {
  el.style.height = 'auto';
  el.style.height = Math.min(el.scrollHeight, 80) + 'px';
}

function handleKey(e) {
  if (e.key === 'Enter' && !e.shiftKey) {
    e.preventDefault();
    sendMessage();
  }
}

function quickSend(text) {
  document.getElementById('chatInput').value = text;
  sendMessage();
}

async function sendMessage() {
  const input = document.getElementById('chatInput');
  const text = input.value.trim();
  if (!text) return;

  // Hide quick suggestions after first message
  document.getElementById('quickSuggestions').style.display = 'none';

  appendMsg('user', text);
  chatHistory.push({ role: 'user', content: text });
  input.value = '';
  input.style.height = 'auto';
  showTyping();

  try {
    const res = await fetch('chat_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ messages: chatHistory, user_info: CHAT_USER_INFO }),
    });
    const data = await res.json();
    removeTyping();
    const reply = data.reply || 'Zaroor help karunga! Thoda aur detail batao please. 😊';
    appendMsg('ai', reply);
    chatHistory.push({ role: 'assistant', content: reply });
  } catch (e) {
    removeTyping();
    appendMsg('ai', 'Oops! Connection mein thodi problem hai. Please dobara try karein. 🙏');
  }
}
</script>

</body>
</html>
