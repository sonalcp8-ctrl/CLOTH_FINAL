<?php
/**
 * ai_api.php  –  DRAPE AI Upgrade  –  AJAX Endpoint
 * ====================================================
 * All 8 new AI features are accessible via this single
 * endpoint. The frontend calls it with:
 *
 *   POST /ai_api.php
 *   Content-Type: application/json
 *   Body: { "action": "<feature>", ...params }
 *
 * Supported actions:
 *   wardrobe_add        Feature 1 – add item to virtual closet
 *   wardrobe_get        Feature 1 – list wardrobe items
 *   wardrobe_delete     Feature 1 – remove item
 *   wardrobe_suggest    Feature 1 – suggest outfit from wardrobe + store
 *   compatibility       Feature 2 – get compatibility score for a product
 *   mood                Feature 3 – get mood-based product list
 *   budget_outfit       Feature 4 – generate outfit within budget
 *   occasion_outfit     Feature 5 – get occasion-based outfit
 *   weather_outfit      Feature 6 – get weather-based outfit
 *   style_dna           Feature 7 – get / compute Style DNA
 *   style_event         Feature 7 – record interaction event
 *   reel_feed           Feature 8 – get reel card data
 */

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/ai_features.php';

// ── CORS / headers ─────────────────────────────────────────
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

// ── Parse request ──────────────────────────────────────────
$raw    = file_get_contents('php://input');
$body   = json_decode($raw ?: '{}', true) ?? [];
$action = trim($body['action'] ?? $_GET['action'] ?? '');

// ── Auth helper  (some endpoints need a logged-in user) ────
$currentUser = getCurrentCustomer();
$userId      = (int) ($currentUser['id'] ?? 0);

// ── Route ──────────────────────────────────────────────────
$response = match($action) {

    // ── Feature 1 ─────────────────────────────────────────
    'wardrobe_add' => (function () use ($body, $userId): array {
        if ($userId === 0) return ['ok' => false, 'error' => 'Login required'];
        $id = addWardrobeItem($userId, [
            'name'       => $body['name']       ?? 'My Item',
            'category'   => $body['category']   ?? 'tops',
            'color'      => $body['color']       ?? null,
            'style_tags' => $body['style_tags']  ?? null,
            'image_path' => $body['image_path']  ?? null,
        ]);
        return ['ok' => true, 'id' => $id];
    })(),

    'wardrobe_get' => (function () use ($userId): array {
        if ($userId === 0) return ['ok' => false, 'error' => 'Login required'];
        return ['ok' => true, 'items' => getWardrobeItems($userId)];
    })(),

    'wardrobe_delete' => (function () use ($body, $userId): array {
        if ($userId === 0) return ['ok' => false, 'error' => 'Login required'];
        $deleted = deleteWardrobeItem((int)($body['id'] ?? 0), $userId);
        return ['ok' => $deleted];
    })(),

    'wardrobe_suggest' => (function () use ($userId): array {
        if ($userId === 0) return ['ok' => false, 'error' => 'Login required'];
        return ['ok' => true, 'data' => suggestOutfitsFromWardrobe($userId)];
    })(),

    // ── Feature 2 ─────────────────────────────────────────
    'compatibility' => (function () use ($body, $userId): array {
        $productId = (int)($body['product_id'] ?? 0);
        $allProducts = getProducts();
        $product = null;
        foreach ($allProducts as $p) {
            if ((int)($p['id'] ?? 0) === $productId) { $product = $p; break; }
        }
        if ($product === null) return ['ok' => false, 'error' => 'Product not found'];
        $score = getCompatibilityScore($product, $userId);
        return ['ok' => true, 'score' => $score, 'product_id' => $productId];
    })(),

    // ── Feature 3 ─────────────────────────────────────────
    'mood' => (function () use ($body): array {
        $mood = $body['mood'] ?? 'casual';
        return ['ok' => true, 'data' => getMoodRecommendations($mood)];
    })(),

    // ── Feature 4 ─────────────────────────────────────────
    'budget_outfit' => (function () use ($body): array {
        $budget = (float)($body['budget'] ?? 2000);
        if ($budget <= 0) return ['ok' => false, 'error' => 'Invalid budget'];
        return ['ok' => true, 'data' => generateBudgetOutfit($budget)];
    })(),

    // ── Feature 5 ─────────────────────────────────────────
    'occasion_outfit' => (function () use ($body): array {
        $occasion = $body['occasion'] ?? 'casual';
        return ['ok' => true, 'data' => getOccasionOutfit($occasion)];
    })(),

    // ── Feature 6 ─────────────────────────────────────────
    'weather_outfit' => (function () use ($body): array {
        $lat = (float)($body['lat'] ?? 28.6139);
        $lon = (float)($body['lon'] ?? 77.2090);
        return ['ok' => true, 'data' => getWeatherOutfitSuggestions($lat, $lon)];
    })(),

    // ── Feature 7 ─────────────────────────────────────────
    'style_dna' => (function () use ($userId): array {
        if ($userId === 0) return ['ok' => false, 'error' => 'Login required'];
        $dna   = getStyleDNA($userId);
        $recs  = getPersonalisedRecommendations($userId);
        return ['ok' => true, 'dna' => $dna, 'recommendations' => $recs];
    })(),

    'style_event' => (function () use ($body, $userId): array {
        if ($userId === 0) return ['ok' => true]; // silently ignore guests
        recordStyleEvent(
            $userId,
            (int)($body['product_id'] ?? 0),
            $body['event_type'] ?? 'view',
            $body['style_tag']  ?? ''
        );
        return ['ok' => true];
    })(),

    // ── Feature 8 ─────────────────────────────────────────
    'reel_feed' => (function () use ($body): array {
        $limit = min((int)($body['limit'] ?? 10), 20);
        return ['ok' => true, 'cards' => getReelFeedCards($limit)];
    })(),

    default => ['ok' => false, 'error' => "Unknown action: {$action}"],
};

echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
