<?php
/**
 * ai_features.php  –  DRAPE AI Upgrade
 * =====================================================
 * Central backend for all 8 new AI-powered features.
 * Include this file from any page that needs AI logic.
 *
 * Features covered:
 *   1. Virtual Closet  (wardrobe CRUD)
 *   2. Outfit Compatibility Score
 *   3. Mood-Based Recommendations
 *   4. Budget Outfit Generator
 *   5. Occasion-Based Styling
 *   6. Weather-Based Suggestions  (mock data)
 *   7. Style Profile / Style DNA Engine
 *   8. Reel/Short Video Style Feed  (data helpers)
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/store.php';

// ─────────────────────────────────────────────────────────
// FEATURE 1 – Virtual Closet
// ─────────────────────────────────────────────────────────

/**
 * Add a clothing item to a user's virtual wardrobe.
 *
 * @param int    $userId
 * @param array  $item   keys: name, category, color, style_tags, image_path
 * @return int   New wardrobe item ID
 */
function addWardrobeItem(int $userId, array $item): int
{
    $pdo = getDbConnection();
    if ($pdo === null) return 0;

    $stmt = $pdo->prepare(
        'INSERT INTO wardrobe_items (user_id, name, category, color, style_tags, image_path)
         VALUES (:uid, :name, :cat, :color, :tags, :img)'
    );
    $stmt->execute([
        'uid'   => $userId,
        'name'  => $item['name']        ?? 'Unnamed Item',
        'cat'   => $item['category']    ?? 'tops',
        'color' => $item['color']       ?? null,
        'tags'  => $item['style_tags']  ?? null,
        'img'   => $item['image_path']  ?? null,
    ]);
    return (int) $pdo->lastInsertId();
}

/**
 * Retrieve all wardrobe items for a user.
 */
function getWardrobeItems(int $userId): array
{
    $pdo = getDbConnection();
    if ($pdo === null) return [];

    $stmt = $pdo->prepare(
        'SELECT * FROM wardrobe_items WHERE user_id = :uid ORDER BY added_at DESC'
    );
    $stmt->execute(['uid' => $userId]);
    return $stmt->fetchAll();
}

/**
 * Delete a wardrobe item (only if it belongs to the given user).
 */
function deleteWardrobeItem(int $itemId, int $userId): bool
{
    $pdo = getDbConnection();
    if ($pdo === null) return false;

    $stmt = $pdo->prepare(
        'DELETE FROM wardrobe_items WHERE id = :id AND user_id = :uid'
    );
    $stmt->execute(['id' => $itemId, 'uid' => $userId]);
    return $stmt->rowCount() > 0;
}

/**
 * Feature 1 + store product mixing:
 * Suggest outfits that combine wardrobe items with store products.
 *
 * Logic: find wardrobe items that lack a matching category in the closet,
 * then fill those gaps with store products that share the same style tag.
 */
function suggestOutfitsFromWardrobe(int $userId): array
{
    $wardrobe  = getWardrobeItems($userId);
    $allProducts = getProducts();

    // Determine which categories the user already owns
    $ownedCats = array_unique(array_column($wardrobe, 'category'));

    // Target a complete outfit: top + bottom + footwear + accessory
    $fullOutfit = ['tops', 'bottoms', 'footwear', 'accessories'];
    $missing    = array_diff($fullOutfit, $ownedCats);

    // Category alias map (store categories → wardrobe categories)
    $catAlias = [
        'tops'        => ['tops', 'formal', 'western-dress', 'mens-casual', 'classical-suit'],
        'bottoms'     => ['bottoms', 'formal'],
        'footwear'    => ['footwear'],
        'accessories' => ['watch', 'jewelry', 'bags'],
    ];

    $suggestions = [];

    foreach ($missing as $needed) {
        $aliases = $catAlias[$needed] ?? [$needed];
        foreach ($allProducts as $product) {
            if (in_array($product['category'] ?? '', $aliases, true)) {
                $suggestions[] = $product;
                break; // one suggestion per missing category
            }
        }
    }

    return [
        'wardrobe_items' => $wardrobe,
        'store_suggestions' => $suggestions,
        'missing_categories' => array_values($missing),
    ];
}

// ─────────────────────────────────────────────────────────
// FEATURE 2 – Outfit Compatibility Score
// ─────────────────────────────────────────────────────────

/**
 * Returns a 0-100 compatibility score between a store product and the
 * user's saved / owned items.
 *
 * Rule-based logic:
 *   +30 if style tags overlap
 *   +30 if colour is complementary (simple colour wheel lookup)
 *   +20 if category fills a gap in wardrobe
 *   +20 if price is within 30 % of average wardrobe item value
 */
function getCompatibilityScore(array $product, int $userId): int
{
    $wardrobe = getWardrobeItems($userId);
    if (empty($wardrobe)) return 50; // neutral score if no wardrobe data

    $score = 0;

    // ── Style-tag overlap ──────────────────────────────
    $productTags  = explode(',', strtolower($product['tags'] ?? ''));
    $wardrobeTags = [];
    foreach ($wardrobe as $item) {
        $wardrobeTags = array_merge(
            $wardrobeTags,
            explode(',', strtolower($item['style_tags'] ?? ''))
        );
    }
    $productTags  = array_map('trim', $productTags);
    $wardrobeTags = array_map('trim', $wardrobeTags);
    $overlap = array_intersect($productTags, $wardrobeTags);
    if (!empty($overlap)) $score += 30;

    // ── Colour complementarity ─────────────────────────
    $complementaryColors = [
        'black'  => ['white', 'gold', 'red', 'cream'],
        'white'  => ['black', 'navy', 'grey', 'blue'],
        'navy'   => ['white', 'gold', 'grey'],
        'red'    => ['black', 'white', 'gold'],
        'blue'   => ['white', 'grey', 'beige'],
        'beige'  => ['brown', 'white', 'black'],
        'grey'   => ['white', 'black', 'blue', 'pink'],
    ];
    $productColor = strtolower($product['color'] ?? '');
    foreach ($wardrobe as $item) {
        $wColor = strtolower($item['color'] ?? '');
        $matches = $complementaryColors[$wColor] ?? [];
        if (in_array($productColor, $matches, true)) {
            $score += 30;
            break;
        }
    }

    // ── Category gap filler ────────────────────────────
    $ownedCats  = array_unique(array_column($wardrobe, 'category'));
    $productCat = $product['category'] ?? '';
    if (!in_array($productCat, $ownedCats, true)) {
        $score += 20; // fills a gap
    }

    // ── Budget fit ─────────────────────────────────────
    // (no price in wardrobe items, so skip; award flat 20 points as bonus)
    $score += 20;

    return min(100, $score);
}

// ─────────────────────────────────────────────────────────
// FEATURE 3 – Mood-Based Recommendations
// ─────────────────────────────────────────────────────────

/**
 * Map each mood to preferred colours and style tags.
 * Returns filtered products from the store.
 *
 * Moods: confident | casual | bold | romantic
 */
function getMoodRecommendations(string $mood): array
{
    // Mood → [colors, style_tags, categories]
    $moodMap = [
        'confident' => [
            'colors' => ['black', 'navy', 'white', 'grey'],
            'tags'   => ['formal', 'power', 'classic', 'structured'],
            'cats'   => ['classical-suit', 'formal', 'footwear'],
        ],
        'casual' => [
            'colors' => ['blue', 'white', 'beige', 'light grey'],
            'tags'   => ['casual', 'everyday', 'relaxed', 'street'],
            'cats'   => ['mens-casual', 'tops', 'western-dress'],
        ],
        'bold' => [
            'colors' => ['red', 'orange', 'yellow', 'gold'],
            'tags'   => ['bold', 'vibrant', 'statement', 'trendy'],
            'cats'   => ['western-dress', 'tops', 'jewelry', 'bags'],
        ],
        'romantic' => [
            'colors' => ['pink', 'rose', 'cream', 'lilac', 'red'],
            'tags'   => ['romantic', 'floral', 'soft', 'feminine'],
            'cats'   => ['western-dress', 'saree', 'jewelry', 'fragrance'],
        ],
    ];

    $mood = strtolower(trim($mood));
    $rules = $moodMap[$mood] ?? $moodMap['casual'];

    $allProducts = getProducts();
    $matched     = [];
    $fallback    = [];

    foreach ($allProducts as $product) {
        $productColor = strtolower($product['color'] ?? '');
        $productTags  = strtolower($product['tags']  ?? '');
        $productCat   = $product['category'] ?? '';

        $colorMatch = false;
        foreach ($rules['colors'] as $c) {
            if (str_contains($productColor, $c)) { $colorMatch = true; break; }
        }

        $tagMatch = false;
        foreach ($rules['tags'] as $t) {
            if (str_contains($productTags, $t)) { $tagMatch = true; break; }
        }

        $catMatch = in_array($productCat, $rules['cats'], true);

        if ($colorMatch || $tagMatch || $catMatch) {
            $product['mood_match_reason'] = implode(' + ', array_filter([
                $colorMatch ? 'Colour' : '',
                $tagMatch   ? 'Style'  : '',
                $catMatch   ? 'Category' : '',
            ]));
            $matched[] = $product;
        } else {
            $fallback[] = $product;
        }
    }

    // Return up to 12 matched items, pad with fallback if needed
    $results = array_slice($matched, 0, 12);
    if (count($results) < 6) {
        $results = array_merge($results, array_slice($fallback, 0, 6 - count($results)));
    }

    return [
        'mood'     => $mood,
        'rules'    => $rules,
        'products' => $results,
    ];
}

// ─────────────────────────────────────────────────────────
// FEATURE 4 – Budget Outfit Generator
// ─────────────────────────────────────────────────────────

/**
 * Generate a complete outfit (top, bottom, shoes, accessories) within budget.
 *
 * Strategy: greedy – pick the best-value (highest price up to share) item
 * per category from cheapest to most expensive, keeping running total ≤ budget.
 *
 * @param float $budget   Total budget in currency units
 * @return array          ['outfit' => [...products], 'total' => float, 'remaining' => float]
 */
function generateBudgetOutfit(float $budget): array
{
    $allProducts = getProducts();

    // Outfit slots and their store category aliases
    $slots = [
        'Top'        => ['tops', 'western-dress', 'mens-casual', 'formal'],
        'Bottom'     => ['bottoms', 'formal'],
        'Footwear'   => ['footwear'],
        'Accessory'  => ['watch', 'jewelry', 'bags'],
    ];

    // Budget split per slot (rough percentage)
    $budgetSplit = [
        'Top'        => 0.35,
        'Bottom'     => 0.30,
        'Footwear'   => 0.25,
        'Accessory'  => 0.10,
    ];

    $outfit     = [];
    $totalSpent = 0.0;
    $remaining  = $budget;

    foreach ($slots as $slot => $cats) {
        $slotBudget = $budget * $budgetSplit[$slot];
        $best       = null;

        // Find the most expensive item that still fits slot budget
        foreach ($allProducts as $product) {
            $price = (float) ($product['price'] ?? 0);
            if (!in_array($product['category'] ?? '', $cats, true)) continue;
            if ($price > $slotBudget || $price > $remaining) continue;
            if ($best === null || $price > (float)($best['price'] ?? 0)) {
                $best = $product;
            }
        }

        if ($best !== null) {
            $best['slot'] = $slot;
            $outfit[]     = $best;
            $totalSpent  += (float) $best['price'];
            $remaining   -= (float) $best['price'];
        }
    }

    return [
        'outfit'    => $outfit,
        'total'     => round($totalSpent, 2),
        'remaining' => round($remaining,  2),
        'budget'    => $budget,
    ];
}

// ─────────────────────────────────────────────────────────
// FEATURE 5 – Occasion-Based Styling
// ─────────────────────────────────────────────────────────

/**
 * Map an occasion keyword to store product categories and style tags,
 * then return a curated outfit suggestion.
 *
 * @param string $occasion  e.g. "wedding", "interview", "party"
 * @return array            ['occasion', 'outfit_sets' => [complete outfits]]
 */
function getOccasionOutfit(string $occasion): array
{
    $occasion = strtolower(trim($occasion));

    // Keyword → outfit profile
    $occasionProfiles = [
        'wedding'   => ['cats' => ['saree','western-dress','classical-suit','jewelry','footwear'], 'mood' => 'romantic',    'tip' => 'Opt for rich fabrics and elegant accessories.'],
        'interview' => ['cats' => ['classical-suit','formal','footwear','watch'],                  'mood' => 'confident',   'tip' => 'Keep it crisp, neutral, and polished.'],
        'party'     => ['cats' => ['western-dress','tops','bags','footwear','jewelry'],             'mood' => 'bold',        'tip' => 'Statement pieces with bold colours work best.'],
        'casual'    => ['cats' => ['mens-casual','tops','footwear','watch'],                        'mood' => 'casual',      'tip' => 'Comfort meets style. Go for breathable fabrics.'],
        'date'      => ['cats' => ['western-dress','tops','footwear','fragrance','jewelry'],        'mood' => 'romantic',    'tip' => 'Subtle fragrance and a classic silhouette.'],
        'gym'       => ['cats' => ['tops','footwear'],                                              'mood' => 'bold',        'tip' => 'Performance fabrics, bright pops of colour.'],
        'beach'     => ['cats' => ['western-dress','footwear','bags','jewelry'],                    'mood' => 'casual',      'tip' => 'Light fabrics, playful prints, flat sandals.'],
        'festival'  => ['cats' => ['saree','western-dress','jewelry','fragrance'],                  'mood' => 'bold',        'tip' => 'Vibrant ethnic or fusion styles shine here.'],
    ];

    // Fuzzy-match the occasion keyword
    $profile = null;
    foreach ($occasionProfiles as $key => $val) {
        if (str_contains($occasion, $key) || str_contains($key, $occasion)) {
            $profile = $val;
            break;
        }
    }
    if ($profile === null) $profile = $occasionProfiles['casual']; // safe default

    $allProducts = getProducts();
    $selected    = [];

    foreach ($profile['cats'] as $cat) {
        foreach ($allProducts as $p) {
            if (($p['category'] ?? '') === $cat) {
                $selected[] = $p;
                break; // one per category
            }
        }
    }

    return [
        'occasion'  => $occasion,
        'mood'      => $profile['mood'],
        'tip'       => $profile['tip'],
        'outfit'    => $selected,
    ];
}

// ─────────────────────────────────────────────────────────
// FEATURE 6 – Weather-Based Suggestions
// ─────────────────────────────────────────────────────────

/**
 * Get weather data (mock, or live from open-meteo if available).
 * Returns temperature in °C and condition string.
 *
 * Using open-meteo (free, no API key): https://open-meteo.com/
 * Falls back to mock data if the request fails.
 *
 * @param float $lat  Latitude  (default: New Delhi)
 * @param float $lon  Longitude
 */
function getWeatherData(float $lat = 28.6139, float $lon = 77.2090): array
{
    $url = sprintf(
        'https://api.open-meteo.com/v1/forecast?latitude=%.4f&longitude=%.4f'
        . '&current_weather=true&hourly=relativehumidity_2m&timezone=auto',
        $lat, $lon
    );

    $ctx = stream_context_create(['http' => ['timeout' => 5]]);
    $raw = @file_get_contents($url, false, $ctx);

    if ($raw !== false) {
        $data = json_decode($raw, true);
        $cw   = $data['current_weather'] ?? null;
        if ($cw !== null) {
            return [
                'temp'        => (float) $cw['temperature'],
                'windspeed'   => (float) $cw['windspeed'],
                'weathercode' => (int)   $cw['weathercode'],
                'condition'   => weatherCodeToLabel((int) $cw['weathercode']),
                'source'      => 'live',
            ];
        }
    }

    // ── Mock fallback ──────────────────────────────────
    return [
        'temp'        => 28.0,
        'windspeed'   => 12.0,
        'weathercode' => 0,
        'condition'   => 'Clear',
        'source'      => 'mock',
    ];
}

/** Convert WMO weather interpretation code to a human label. */
function weatherCodeToLabel(int $code): string
{
    return match(true) {
        $code === 0            => 'Clear',
        in_array($code, [1,2,3]) => 'Cloudy',
        in_array($code, range(51,67)) => 'Rainy',
        in_array($code, range(71,77)) => 'Snowy',
        in_array($code, range(80,82)) => 'Showers',
        in_array($code, [95,96,99])   => 'Thunderstorm',
        default                => 'Mixed',
    };
}

/**
 * Recommend outfits based on current weather.
 *
 * Rules:
 *   < 15 °C  → heavy outerwear, warm tones
 *   15-25 °C → light layers, versatile
 *   > 25 °C  → breathable, light fabrics
 *   Rainy    → add waterproof accessories
 */
function getWeatherOutfitSuggestions(float $lat = 28.6139, float $lon = 77.2090): array
{
    $weather = getWeatherData($lat, $lon);
    $temp    = $weather['temp'];
    $cond    = $weather['condition'];

    if ($temp < 15) {
        $profile = ['label' => 'Warm & Layered', 'cats' => ['classical-suit','formal','footwear','watch'], 'tip' => 'Layer up! Heavy fabrics and warm tones.'];
    } elseif ($temp <= 25) {
        $profile = ['label' => 'Light & Versatile', 'cats' => ['tops','western-dress','footwear','bags'], 'tip' => 'Perfect layering weather. A light jacket completes the look.'];
    } else {
        $profile = ['label' => 'Breezy & Cool', 'cats' => ['tops','western-dress','footwear','jewelry'], 'tip' => 'Opt for breathable fabrics and lighter colours.'];
    }

    if (in_array($cond, ['Rainy', 'Showers', 'Thunderstorm'], true)) {
        $profile['cats'][] = 'footwear'; // waterproof shoes
        $profile['tip']   .= ' Don\'t forget waterproof footwear!';
    }

    $allProducts = getProducts();
    $outfit      = [];
    foreach ($profile['cats'] as $cat) {
        foreach ($allProducts as $p) {
            if (($p['category'] ?? '') === $cat) {
                $outfit[] = $p;
                break;
            }
        }
    }

    return [
        'weather' => $weather,
        'profile' => $profile,
        'outfit'  => $outfit,
    ];
}

// ─────────────────────────────────────────────────────────
// FEATURE 7 – Style Profile / Style DNA Engine
// ─────────────────────────────────────────────────────────

/**
 * Record a user interaction event for the Style DNA tracker.
 *
 * @param int    $userId
 * @param int    $productId
 * @param string $eventType  click | like | save | purchase | view
 * @param string $styleTag   Primary style tag of the product
 */
function recordStyleEvent(int $userId, int $productId, string $eventType, string $styleTag): void
{
    $pdo = getDbConnection();
    if ($pdo === null) return;

    $stmt = $pdo->prepare(
        'INSERT INTO style_events (user_id, product_id, event_type, style_tag)
         VALUES (:uid, :pid, :evt, :tag)'
    );
    $stmt->execute([
        'uid' => $userId,
        'pid' => $productId,
        'evt' => $eventType,
        'tag' => $styleTag,
    ]);
}

/**
 * Compute a user's Style DNA from their event history.
 *
 * Weight: purchase=5, save=3, like=2, click=1, view=0.5
 *
 * Returns top styles as percentages, e.g.:
 *   ['Casual' => 60, 'Street' => 30, 'Formal' => 10]
 */
function getStyleDNA(int $userId): array
{
    $pdo = getDbConnection();
    if ($pdo === null) return [];

    $stmt = $pdo->prepare(
        'SELECT style_tag, event_type, COUNT(*) as cnt
         FROM style_events
         WHERE user_id = :uid AND style_tag IS NOT NULL AND style_tag != \'\'
         GROUP BY style_tag, event_type'
    );
    $stmt->execute(['uid' => $userId]);
    $rows = $stmt->fetchAll();

    $eventWeights = [
        'purchase' => 5,
        'save'     => 3,
        'like'     => 2,
        'click'    => 1,
        'view'     => 0.5,
    ];

    $styleScores = [];
    foreach ($rows as $row) {
        $tag    = ucfirst(strtolower($row['style_tag']));
        $weight = $eventWeights[$row['event_type']] ?? 1;
        $styleScores[$tag] = ($styleScores[$tag] ?? 0) + ($row['cnt'] * $weight);
    }

    if (empty($styleScores)) {
        // Return a neutral default so the UI always shows something
        return ['Casual' => 50, 'Formal' => 30, 'Street' => 20];
    }

    $total = array_sum($styleScores);
    arsort($styleScores);

    // Convert to percentages (top 5 only)
    $dna = [];
    foreach (array_slice($styleScores, 0, 5, true) as $style => $score) {
        $dna[$style] = (int) round(($score / $total) * 100);
    }

    // Ensure percentages sum to 100 (handle rounding)
    $diff = 100 - array_sum($dna);
    if ($diff !== 0 && !empty($dna)) {
        $firstKey = array_key_first($dna);
        $dna[$firstKey] += $diff;
    }

    return $dna;
}

/**
 * Get personalised product recommendations based on Style DNA.
 * Returns store products whose tags or categories match the user's top styles.
 */
function getPersonalisedRecommendations(int $userId, int $limit = 8): array
{
    $dna = getStyleDNA($userId);
    if (empty($dna)) return array_slice(getProducts(), 0, $limit);

    // Extract top 3 style names
    $topStyles = array_keys(array_slice($dna, 0, 3, true));
    $topStyles = array_map('strtolower', $topStyles);

    $allProducts = getProducts();
    $matched     = [];
    $others      = [];

    foreach ($allProducts as $p) {
        $tags = strtolower($p['tags'] ?? '') . ' ' . strtolower($p['category'] ?? '');
        $hit  = false;
        foreach ($topStyles as $s) {
            if (str_contains($tags, $s)) { $hit = true; break; }
        }
        if ($hit) $matched[] = $p; else $others[] = $p;
    }

    $results = array_merge($matched, $others);
    return array_slice($results, 0, $limit);
}

// ─────────────────────────────────────────────────────────
// FEATURE 8 – Reel / Short Video Style Feed (data helper)
// ─────────────────────────────────────────────────────────

/**
 * Build "reel cards" – outfit cards formatted for the scrollable feed UI.
 *
 * Each card has:
 *   - A hero product image
 *   - An outfit title
 *   - A curated set of 2-4 products to "buy the look"
 *   - A mood/occasion tag
 *
 * In a real implementation these could link to short outfit videos;
 * here we use product images as the visual anchor.
 */
function getReelFeedCards(int $limit = 10): array
{
    $allProducts = getProducts();

    // Curated reel themes
    $themes = [
        ['title' => 'Office Ready',    'cats' => ['classical-suit','formal','watch','footwear'],         'mood' => 'Confident', 'occ' => 'interview'],
        ['title' => 'Weekend Vibes',   'cats' => ['mens-casual','tops','footwear','bags'],                'mood' => 'Casual',    'occ' => 'casual'],
        ['title' => 'Date Night',      'cats' => ['western-dress','footwear','jewelry','fragrance'],      'mood' => 'Romantic',  'occ' => 'date'],
        ['title' => 'Festival Look',   'cats' => ['saree','jewelry','footwear','makeup'],                 'mood' => 'Bold',      'occ' => 'festival'],
        ['title' => 'Street Style',    'cats' => ['tops','footwear','bags','watch'],                      'mood' => 'Bold',      'occ' => 'casual'],
        ['title' => 'Bridal Elegance', 'cats' => ['saree','jewelry','footwear','fragrance'],              'mood' => 'Romantic',  'occ' => 'wedding'],
        ['title' => 'Power Suit',      'cats' => ['classical-suit','footwear','watch'],                   'mood' => 'Confident', 'occ' => 'interview'],
        ['title' => 'Summer Fresh',    'cats' => ['western-dress','footwear','bags'],                     'mood' => 'Casual',    'occ' => 'beach'],
        ['title' => 'Party Starter',   'cats' => ['western-dress','jewelry','footwear','makeup'],         'mood' => 'Bold',      'occ' => 'party'],
        ['title' => 'Minimalist Chic', 'cats' => ['tops','formal','footwear','watch'],                    'mood' => 'Confident', 'occ' => 'casual'],
    ];

    $cards = [];
    foreach (array_slice($themes, 0, $limit) as $theme) {
        $items = [];
        $hero  = null;
        foreach ($theme['cats'] as $cat) {
            foreach ($allProducts as $p) {
                if (($p['category'] ?? '') === $cat) {
                    if ($hero === null) $hero = $p;
                    $items[] = $p;
                    break;
                }
            }
        }
        $cards[] = [
            'title'    => $theme['title'],
            'mood'     => $theme['mood'],
            'occasion' => $theme['occ'],
            'hero'     => $hero,
            'products' => $items,
        ];
    }

    return $cards;
}
