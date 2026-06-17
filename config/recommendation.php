<?php

declare(strict_types=1);

require_once __DIR__ . '/store.php';

function ensureUser(PDO $pdo, string $name, string $email): int
{
    $lookup = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $lookup->execute(['email' => $email]);
    $existingId = $lookup->fetchColumn();

    if ($existingId !== false) {
        return (int) $existingId;
    }

    $passwordHash = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
    $insert = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :password_hash)'
    );
    $insert->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => $passwordHash,
    ]);

    return (int) $pdo->lastInsertId();
}

function tableColumnExists(PDO $pdo, string $table, string $column): bool
{
    static $cache = [];

    $cacheKey = strtolower($table . '.' . $column);
    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }

    $statement = $pdo->prepare(
        'SELECT 1
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = :table_name
           AND COLUMN_NAME = :column_name
         LIMIT 1'
    );
    $statement->execute([
        'table_name' => $table,
        'column_name' => $column,
    ]);

    $cache[$cacheKey] = $statement->fetchColumn() !== false;

    return $cache[$cacheKey];
}

function savePreferenceOnce(array $payload): array
{
    $pdo = getDbConnection();

    if ($pdo === null) {
        return [
            'success' => false,
            'message' => 'Database connection is not available.',
        ];
    }

    $name = trim((string) ($payload['name'] ?? 'Guest User'));
    $email = strtolower(trim((string) ($payload['email'] ?? '')));
    $style = trim((string) ($payload['favourite_style'] ?? ''));
    $color = trim((string) ($payload['favourite_color'] ?? ''));
    $occasion = trim((string) ($payload['occasion'] ?? ''));
    $sizeTop = trim((string) ($payload['size_top'] ?? ''));
    $sizeBottom = trim((string) ($payload['size_bottom'] ?? ''));
    $budget = (float) ($payload['budget'] ?? 0);

    if ($name === '' || $email === '') {
        return [
            'success' => false,
            'message' => 'Name and email are required.',
        ];
    }

    try {
        $pdo->beginTransaction();
        $userId = ensureUser($pdo, $name, $email);

        $check = $pdo->prepare('SELECT id FROM user_preferences WHERE user_id = :user_id LIMIT 1');
        $check->execute(['user_id' => $userId]);

        if ($check->fetchColumn() !== false) {
            $pdo->rollBack();

            return [
                'success' => true,
                'saved' => false,
                'message' => 'Preference already saved. Only one saved preference is allowed per user.',
                'user_id' => $userId,
            ];
        }

        $supportsBudget = tableColumnExists($pdo, 'user_preferences', 'budget');
        $insert = $pdo->prepare(
            $supportsBudget
                ? 'INSERT INTO user_preferences (user_id, favourite_style, favourite_color, occasion, size_top, size_bottom, budget)
                   VALUES (:user_id, :favourite_style, :favourite_color, :occasion, :size_top, :size_bottom, :budget)'
                : 'INSERT INTO user_preferences (user_id, favourite_style, favourite_color, occasion, size_top, size_bottom)
                   VALUES (:user_id, :favourite_style, :favourite_color, :occasion, :size_top, :size_bottom)'
        );
        $params = [
            'user_id' => $userId,
            'favourite_style' => $style,
            'favourite_color' => $color,
            'occasion' => $occasion,
            'size_top' => $sizeTop,
            'size_bottom' => $sizeBottom,
        ];
        if ($supportsBudget) {
            $params['budget'] = $budget;
        }
        $insert->execute($params);

        $pdo->commit();

        return [
            'success' => true,
            'saved' => true,
            'message' => 'Preference saved successfully.',
            'user_id' => $userId,
        ];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        return [
            'success' => false,
            'message' => 'Preference could not be saved.',
        ];
    }
}

function fetchUserPreference(PDO $pdo, int $userId): ?array
{
    $supportsBudget = tableColumnExists($pdo, 'user_preferences', 'budget');
    $statement = $pdo->prepare(
        $supportsBudget
            ? 'SELECT favourite_style, favourite_color, occasion, size_top, size_bottom, budget
               FROM user_preferences WHERE user_id = :user_id LIMIT 1'
            : 'SELECT favourite_style, favourite_color, occasion, size_top, size_bottom, 0 AS budget
               FROM user_preferences WHERE user_id = :user_id LIMIT 1'
    );
    $statement->execute(['user_id' => $userId]);
    $row = $statement->fetch();

    return $row ?: null;
}

function detectBodyTraitsFromMetrics(array $payload): array
{
    $heightRatio = (float) ($payload['height_ratio'] ?? 1.7);
    $brightness = (float) ($payload['brightness'] ?? 145);
    $shoulderRatio = (float) ($payload['shoulder_ratio'] ?? 1.0);
    $manualBodyType = strtolower(trim((string) ($payload['manual_body_type'] ?? '')));

    $heightEstimate = 'average';
    if ($heightRatio > 1.95) {
        $heightEstimate = 'tall';
    } elseif ($heightRatio < 1.45) {
        $heightEstimate = 'petite';
    }

    $posture = 'balanced';
    if ($shoulderRatio > 1.12) {
        $posture = 'upright';
    } elseif ($shoulderRatio < 0.92) {
        $posture = 'soft-relaxed';
    }

    $shoulderWidth = 'average';
    if ($shoulderRatio > 1.08) {
        $shoulderWidth = 'broad';
    } elseif ($shoulderRatio < 0.92) {
        $shoulderWidth = 'narrow';
    }

    $bodyShape = 'rectangle';
    if ($shoulderRatio > 1.12) {
        $bodyShape = 'inverted-triangle';
    } elseif ($shoulderRatio < 0.9) {
        $bodyShape = 'pear';
    }

    $skinTone = 'medium';
    if ($brightness >= 190) {
        $skinTone = 'fair';
    } elseif ($brightness >= 150) {
        $skinTone = 'light-medium';
    } elseif ($brightness >= 110) {
        $skinTone = 'olive';
    } else {
        $skinTone = 'deep';
    }

    $bodyType = 'average';
    if ($manualBodyType !== '' && in_array($manualBodyType, ['slim', 'average', 'curvy', 'petite'], true)) {
        $bodyType = $manualBodyType;
    } elseif ($heightEstimate === 'petite' || $heightRatio < 1.45) {
        $bodyType = 'petite';
    } elseif ($shoulderRatio >= 1.1) {
        $bodyType = 'curvy';
    } elseif ($heightRatio >= 1.82 && $shoulderRatio <= 1.0) {
        $bodyType = 'slim';
    }

    return [
        'body_type' => $bodyType,
        'body_shape' => $bodyShape,
        'shoulder_width' => $shoulderWidth,
        'height_estimate' => $heightEstimate,
        'height_ratio' => number_format($heightRatio, 2, '.', ''),
        'posture' => $posture,
        'skin_tone' => $skinTone,
        'manual_used' => $manualBodyType !== '',
    ];
}

function categoryMatchesDressType(string $dressType, array $product): bool
{
    $category = (string) ($product['category'] ?? '');

    return match ($dressType) {
        'saree' => $category === 'saree',
        'western-dress' => $category === 'western-dress',
        'casual-wear' => in_array($category, ['tops', 'mens-casual', 'denim', 'activewear'], true),
        'formal-wear' => in_array($category, ['formal', 'classical-suit'], true),
        default => true,
    };
}

function bodyTypeRuleText(string $bodyType): string
{
    return match ($bodyType) {
        'slim' => 'fitted cuts and soft layering add shape without looking heavy',
        'curvy' => 'structured waists and flowy drapes balance the silhouette well',
        'petite' => 'vertical lines and high-waist styling help create a taller look',
        default => 'balanced tailoring keeps the proportions polished and versatile',
    };
}

function occasionRuleText(string $occasion): string
{
    return match ($occasion) {
        'party' => 'party-ready details keep the look elevated for evening plans',
        'office' => 'clean, polished lines suit a work-focused setting',
        'wedding' => 'richer fabrics and statement styling suit celebratory events',
        default => 'comfortable everyday styling keeps the outfit easy to wear',
    };
}

function recommendationReason(array $traits, string $dressType, string $occasion): string
{
    $dressLabel = match ($dressType) {
        'saree' => 'saree styling',
        'western-dress' => 'western silhouettes',
        'casual-wear' => 'casual layers',
        'formal-wear' => 'formal tailoring',
        default => 'this style',
    };

    return sprintf(
        '%s and %s. This %s suits your body shape and occasion.',
        ucfirst(bodyTypeRuleText((string) ($traits['body_type'] ?? 'average'))),
        occasionRuleText($occasion),
        $dressLabel
    );
}

function saveBodyScan(PDO $pdo, int $userId, array $traits, string $advice, ?string $photoData): void
{
    $statement = $pdo->prepare(
        'INSERT INTO body_scans (user_id, body_shape, shoulder_width, height_estimate, skin_tone, ai_advice, photo_path)
         VALUES (:user_id, :body_shape, :shoulder_width, :height_estimate, :skin_tone, :ai_advice, :photo_path)'
    );
    $statement->execute([
        'user_id' => $userId,
        'body_shape' => $traits['body_shape'],
        'shoulder_width' => $traits['shoulder_width'],
        'height_estimate' => $traits['height_estimate'],
        'skin_tone' => $traits['skin_tone'],
        'ai_advice' => $advice,
        'photo_path' => $photoData,
    ]);
}

function scoreRecommendation(array $product, array $traits, ?array $preference, string $occasion, string $clothingType = 'all'): int
{
    $haystack = strtolower(
        implode(' ', [
            $product['category'],
            $product['color'],
            implode(' ', $product['tags']),
        ])
    );

    $score = 0;
    $occasionMap = [
        'daily-wear' => ['casual', 'versatile', 'everyday', 'daily'],
        'office' => ['formal', 'office', 'classic', 'smart'],
        'party' => ['party', 'fashion', 'premium', 'smart'],
        'wedding' => ['ethnic', 'wedding', 'premium', 'festive', 'bridal'],
    ];

    foreach ($occasionMap[$occasion] ?? [] as $needle) {
        if (str_contains($haystack, $needle)) {
            $score += 5;
        }
    }

    if ($clothingType !== 'all') {
        if (categoryMatchesDressType($clothingType, $product)) {
            $score += 30;
        } else {
            $score -= 12;
        }
    }

    if ($preference !== null) {
        if (($preference['favourite_style'] ?? '') !== '' && str_contains($haystack, strtolower($preference['favourite_style']))) {
            $score += 8;
        }

        if (($preference['favourite_color'] ?? '') !== '' && str_contains($haystack, strtolower($preference['favourite_color']))) {
            $score += 10;
        }

        if ((float) ($preference['budget'] ?? 0) > 0 && (float) $product['price'] <= (float) $preference['budget']) {
            $score += 9;
        }
    }

    $bodyType = (string) ($traits['body_type'] ?? 'average');
    if ($bodyType === 'slim' && (str_contains($haystack, 'fitted') || str_contains($haystack, 'layer') || str_contains($haystack, 'structured'))) {
        $score += 8;
    }

    if ($bodyType === 'curvy' && (str_contains($haystack, 'flowy') || str_contains($haystack, 'structured') || str_contains($haystack, 'classic'))) {
        $score += 9;
    }

    if ($bodyType === 'petite' && (str_contains($haystack, 'vertical') || str_contains($haystack, 'high') || str_contains($haystack, 'classic'))) {
        $score += 10;
    }

    if ($bodyType === 'average' && (str_contains($haystack, 'balanced') || str_contains($haystack, 'versatile') || str_contains($haystack, 'classic'))) {
        $score += 7;
    }

    return $score;
}

function bodyAdvice(array $traits, ?array $preference, string $occasion, string $dressType): string
{
    $style = $preference['favourite_style'] ?? 'balanced';
    $color = $preference['favourite_color'] ?? 'neutral';
    $budget = (float) ($preference['budget'] ?? 0);
    $bodyType = ucfirst((string) ($traits['body_type'] ?? 'Average'));
    $budgetText = $budget > 0 ? sprintf(' Your budget is around $%.2f, so options within that range were prioritized.', $budget) : '';

    return sprintf(
        'Detected body type: %s. Posture looks %s and height ratio is approximately %s. For %s and %s, %s styling with %s tones should work best. %s.%s',
        $bodyType,
        $traits['posture'],
        $traits['height_ratio'],
        str_replace('-', ' ', $dressType),
        $occasion,
        $style,
        $color,
        ucfirst(bodyTypeRuleText((string) ($traits['body_type'] ?? 'average'))),
        $budgetText
    );
}

function scanBodyAndRecommend(array $payload): array
{
    $email = strtolower(trim((string) ($payload['email'] ?? '')));
    $name = trim((string) ($payload['name'] ?? 'Guest User'));
    $occasion = trim((string) ($payload['occasion'] ?? 'daily-wear'));
    $clothingType = trim((string) ($payload['clothing_type'] ?? 'western-dress'));
    $photoData = trim((string) ($payload['photo_data'] ?? ''));

    if ($email === '') {
        return [
            'success' => false,
            'message' => 'Email is required for the scan.',
        ];
    }

    $pdo = getDbConnection();
    $traits = detectBodyTraitsFromMetrics($payload);
    $products = getProducts();

    if ($pdo === null) {
        $preference = null;
        $advice = bodyAdvice($traits, $preference, $occasion, $clothingType);
    } else {
        try {
            $userId = ensureUser($pdo, $name, $email);
            $preference = fetchUserPreference($pdo, $userId);
            $advice = bodyAdvice($traits, $preference, $occasion, $clothingType);
            saveBodyScan($pdo, $userId, $traits, $advice, $photoData !== '' ? $photoData : null);
        } catch (Throwable $exception) {
            $preference = null;
            $advice = bodyAdvice($traits, $preference, $occasion, $clothingType);
        }
    }

    usort(
        $products,
        static fn(array $a, array $b): int
            => scoreRecommendation($b, $traits, $preference ?? null, $occasion, $clothingType)
            <=> scoreRecommendation($a, $traits, $preference ?? null, $occasion, $clothingType)
    );

    if ($clothingType !== 'all') {
        $matchingProducts = array_values(array_filter(
            $products,
            static fn(array $product): bool => categoryMatchesDressType($clothingType, $product)
        ));

        if ($matchingProducts !== []) {
            $products = $matchingProducts;
        }
    }

    $recommendations = array_map(
        static fn(array $product, int $index): array => $product + [
            'match_label' => $index === 0 ? 'Best match for your body type' : 'Recommended match',
            'reason' => recommendationReason($traits, $clothingType, $occasion),
        ],
        array_slice($products, 0, 4),
        array_keys(array_slice($products, 0, 4))
    );

    return [
        'success' => true,
        'traits' => $traits,
        'advice' => $advice,
        'recommendations' => $recommendations,
        'preference_saved' => $preference !== null,
    ];
}
