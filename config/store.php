<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function getProductImageUrl(array $item, int $index): string
{
    // Hand-picked category-matched unique images — no cross-category repeats
    $categoryImages = [
        'saree' => [
            'https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1535208632259-841d129a6af5?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1769275061088-85697a30ee50?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1769275061202-cf3ef67d7279?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1739429946375-0a703857a86a?auto=format&fit=crop&w=900&q=90',
        ],
        'western-dress' => [
            'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1581044777550-4cfa60707c03?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1496747611176-843222e1e57c?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1469334031218-e382a71b716b?auto=format&fit=crop&w=900&q=90',
        ],
        'classical-suit' => [
            'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1617127365659-c47fa864d8bc?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1598808503746-f34c53b9323e?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1593032465175-481ac7f401a0?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1552374196-1ab2a1c593e8?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=900&q=90',
        ],
        'formal' => [
            'https://images.unsplash.com/photo-1594938298603-c8148c4dae35?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1529139574466-a303027c1d8b?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1520975682031-a4de9c1752d2?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1551048632-24e444b48a3e?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1580894732444-8ecded7900cd?auto=format&fit=crop&w=900&q=90',
        ],
        'footwear' => [
            'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1549298916-b41d501d3772?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1560769629-975ec94e6a86?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1600185365483-26d7a4cc7519?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1606107557195-0e29a4b5b4aa?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?auto=format&fit=crop&w=900&q=90',
        ],
        'watch' => [
            'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1524805444758-089113d48a6d?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1533139502658-0198f920d8e8?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1547996160-81dfa63595aa?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1508057198894-247b23fe5ade?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1434056886845-dac89ffe9b56?auto=format&fit=crop&w=900&q=90',
        ],
        'makeup' => [
            'https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1596462502278-27bfdc403348?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1576426863848-c21f53c60b19?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1512496015851-a90fb38ba796?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1631214499153-b44b8e91e3c0?auto=format&fit=crop&w=900&q=90',
        ],
        'tops' => [
            'https://images.unsplash.com/photo-1434389677669-e08b4cac3105?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1551489186-cf8726f514f8?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1485462537746-965f33f4f4e5?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1564257631407-4deb1f99d992?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1487412720507-e7ab37603c6f?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1580870069867-74c57ee1bb07?auto=format&fit=crop&w=900&q=90',
        ],
        'mens-casual' => [
            'https://images.unsplash.com/photo-1516826957135-700dedea698c?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1555274175-6cbf6f3b137b?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1490114538077-0a7f8cb49891?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1527719327859-c6ce80353573?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1512436991641-6745cdb1723f?auto=format&fit=crop&w=900&q=90',
        ],
        'bags' => [
            'https://images.unsplash.com/photo-1584917865442-de89df76afd3?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1591561954557-26941169b49e?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1566150905458-1bf1fc113f0d?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1612423284934-2850a4ea6b0f?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1601924994987-69e26d50dc26?auto=format&fit=crop&w=900&q=90',
        ],
        'jewelry' => [
            'https://images.unsplash.com/photo-1515562141207-7a88fb7ce338?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1611652022419-a9419f74343d?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1602173574767-37ac01994b2a?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1617038220319-276d3cfab638?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1630019852942-f89202989a59?auto=format&fit=crop&w=900&q=90',
        ],
        'skincare' => [
            'https://images.unsplash.com/photo-1556228578-8c89e6adf883?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1598440947619-2c35fc9aa908?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1612817288484-6f916006741a?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1571781926291-c477ebfd024b?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1608248543803-ba4f8c70ae0b?auto=format&fit=crop&w=900&q=90',
        ],
        'fragrance' => [
            'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1547887538-047f814527a0?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1619994403073-2cec1fab10e4?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1587017539504-67cfbddac569?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1616949755610-8c9bbc08f138?auto=format&fit=crop&w=900&q=90',
        ],
        'electronics' => [
            'https://images.unsplash.com/photo-1511499767150-a48a237f0083?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1491553895911-0055eca6402d?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1546868871-7041f2a55e12?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1484704849700-f032a568e944?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1585386959984-a4155224a1ad?auto=format&fit=crop&w=900&q=90',
        ],
        'kidswear' => [
            'https://images.unsplash.com/photo-1519238359922-989348752efb?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1503454537195-1dcabb73ffb9?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1471286174890-9c112ac6823e?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1519345182560-3f2917c472ef?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1514090458221-65bb69cf63e6?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1543854589-fce31a9a0e75?auto=format&fit=crop&w=900&q=90',
        ],
        'activewear' => [
            'https://images.unsplash.com/photo-1506629905607-d9a31743c82f?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1534258936925-c58bed479fcb?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1549060279-7e168fcee0c2?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1538805060514-97d9cc17730c?auto=format&fit=crop&w=900&q=90',
        ],
        'home-decor' => [
            'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1484101403633-562f891dc89a?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1493809842364-78817add7ffb?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?auto=format&fit=crop&w=900&q=90',
        ],
        'home-kitchen' => [
            'https://images.unsplash.com/photo-1585515320310-259814833e62?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1505576633757-0ac1084af824?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1484154218962-a197022b5858?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1503602642458-232111445657?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1519710164239-da123dc03ef4?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1556909172-54557c7e4fb7?auto=format&fit=crop&w=900&q=90',
        ],
        'denim' => [
            'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1542272604-787c3835535d?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1604176354204-9268737828e4?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1473966968600-fa801b869a1a?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1582552938357-32b906df40cb?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1555689502-c4b22d76c56f?auto=format&fit=crop&w=900&q=90',
        ],
        'accessories' => [
            'https://images.unsplash.com/photo-1572635196237-14b3f281503f?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1574258495973-f010dfbb5371?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1523170335258-f5ed11844a49?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1509695507497-903c140c43b0?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1556306535-0f09a537f0a3?auto=format&fit=crop&w=900&q=90',
            'https://images.unsplash.com/photo-1611010344445-5f722cc9e0f5?auto=format&fit=crop&w=900&q=90',
        ],
    ];

    $category = $item['category'] ?? 'fashion';
    $images = $categoryImages[$category] ?? [
        'https://images.unsplash.com/photo-1445205170230-053b83016050?auto=format&fit=crop&w=900&q=90',
        'https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=900&q=90',
        'https://images.unsplash.com/photo-1469334031218-e382a71b716b?auto=format&fit=crop&w=900&q=90',
        'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?auto=format&fit=crop&w=900&q=90',
        'https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=900&q=90',
        'https://images.unsplash.com/photo-1581044777550-4cfa60707c03?auto=format&fit=crop&w=900&q=90',
    ];

    $categoryIndex = max(0, $index - 1) % count($images);

    if (isset($images[$categoryIndex])) {
        return $images[$categoryIndex];
    }

    $queryMap = [
        'saree' => 'indian saree fashion',
        'western-dress' => 'women western dress fashion',
        'classical-suit' => 'ethnic suit fashion',
        'formal' => 'formal office fashion',
        'footwear' => 'fashion footwear',
        'watch' => 'fashion watch',
        'makeup' => 'makeup beauty product',
        'tops' => 'women tops fashion',
        'mens-casual' => 'mens casual fashion',
        'bags' => 'fashion handbag',
        'jewelry' => 'jewelry fashion',
        'skincare' => 'skincare beauty product',
        'fragrance' => 'perfume fragrance product',
        'electronics' => 'fashion electronics accessories',
        'kidswear' => 'kids fashion clothes',
        'activewear' => 'activewear fashion',
        'home-decor' => 'home decor product',
        'home-kitchen' => 'kitchen product',
        'denim' => 'denim fashion',
        'accessories' => 'fashion accessories',
    ];
    $query = rawurlencode($queryMap[$category] ?? 'fashion product');

    return "https://source.unsplash.com/900x1200/?{$query}&sig={$index}";
}

function getSampleProducts(): array
{
    $catalog = [
        ['name' => 'Royal Bandhgala Suit', 'category' => 'classical-suit', 'color' => 'navy', 'price' => 12999, 'tags' => ['classical', 'suit', 'men']],
        ['name' => 'Ivory Wedding Sherwani', 'category' => 'classical-suit', 'color' => 'ivory', 'price' => 24999, 'tags' => ['classical', 'suit', 'men']],
        ['name' => 'Classic Kurta Pajama Set', 'category' => 'classical-suit', 'color' => 'cream', 'price' => 8999, 'tags' => ['classical', 'ethnic', 'men']],
        ['name' => 'Heritage Jodhpuri Suit', 'category' => 'classical-suit', 'color' => 'maroon', 'price' => 32999, 'tags' => ['classical', 'suit', 'men']],
        ['name' => 'Silk Anarkali Suit', 'category' => 'classical-suit', 'color' => 'wine', 'price' => 18999, 'tags' => ['classical', 'suit', 'women']],
        ['name' => 'Embroidered Palazzo Suit', 'category' => 'classical-suit', 'color' => 'teal', 'price' => 28999, 'tags' => ['classical', 'suit', 'women']],
        ['name' => 'Festive Straight Suit', 'category' => 'classical-suit', 'color' => 'mustard', 'price' => 15999, 'tags' => ['classical', 'suit', 'women']],
        ['name' => 'Regal Indo Western Suit', 'category' => 'classical-suit', 'color' => 'black', 'price' => 42999, 'tags' => ['classical', 'fusion', 'men']],
        ['name' => 'Velvet Occasion Suit', 'category' => 'classical-suit', 'color' => 'emerald', 'price' => 21999, 'tags' => ['classical', 'premium', 'women']],
        ['name' => 'Traditional Layered Suit', 'category' => 'classical-suit', 'color' => 'beige', 'price' => 35999, 'tags' => ['classical', 'occasion', 'women']],

        ['name' => 'Mens Office Blazer Set', 'category' => 'formal', 'color' => 'charcoal', 'price' => 5999, 'tags' => ['formal', 'office', 'men']],
        ['name' => 'Slim Fit Formal Suit', 'category' => 'formal', 'color' => 'black', 'price' => 9999, 'tags' => ['formal', 'classic', 'men']],
        ['name' => 'Business Shirt Trouser Combo', 'category' => 'formal', 'color' => 'blue', 'price' => 7499, 'tags' => ['formal', 'office', 'men']],
        ['name' => 'Executive Three Piece Suit', 'category' => 'formal', 'color' => 'grey', 'price' => 14999, 'tags' => ['formal', 'premium', 'men']],
        ['name' => 'Formal Pencil Dress', 'category' => 'formal', 'color' => 'navy', 'price' => 11999, 'tags' => ['formal', 'office', 'women']],
        ['name' => 'Ladies Blazer Trouser Set', 'category' => 'formal', 'color' => 'taupe', 'price' => 8499, 'tags' => ['formal', 'office', 'women']],
        ['name' => 'Elegant Workwear Co-ord', 'category' => 'formal', 'color' => 'olive', 'price' => 6499, 'tags' => ['formal', 'modern', 'women']],
        ['name' => 'Formal Midi Shirt Dress', 'category' => 'formal', 'color' => 'white', 'price' => 17999, 'tags' => ['formal', 'minimal', 'women']],
        ['name' => 'Structured Blazer Dress', 'category' => 'formal', 'color' => 'burgundy', 'price' => 12999, 'tags' => ['formal', 'party', 'women']],
        ['name' => 'Classic Office Saree Suiting', 'category' => 'formal', 'color' => 'steel', 'price' => 16999, 'tags' => ['formal', 'office', 'women']],

        ['name' => 'Mens Leather Oxford Shoes', 'category' => 'footwear', 'color' => 'brown', 'price' => 1999, 'tags' => ['footwear', 'formal', 'men']],
        ['name' => 'Mens White Sneakers', 'category' => 'footwear', 'color' => 'white', 'price' => 3499, 'tags' => ['footwear', 'casual', 'men']],
        ['name' => 'Mens Loafers', 'category' => 'footwear', 'color' => 'tan', 'price' => 2499, 'tags' => ['footwear', 'classic', 'men']],
        ['name' => 'Mens Running Trainers', 'category' => 'footwear', 'color' => 'black', 'price' => 4999, 'tags' => ['footwear', 'sport', 'men']],
        ['name' => 'Mens Ethnic Mojari', 'category' => 'footwear', 'color' => 'gold', 'price' => 1499, 'tags' => ['footwear', 'ethnic', 'men']],
        ['name' => 'Ladies Block Heels', 'category' => 'footwear', 'color' => 'nude', 'price' => 3999, 'tags' => ['footwear', 'formal', 'women']],
        ['name' => 'Ladies Strappy Sandals', 'category' => 'footwear', 'color' => 'rose', 'price' => 2999, 'tags' => ['footwear', 'party', 'women']],
        ['name' => 'Ladies Sneakers', 'category' => 'footwear', 'color' => 'pink', 'price' => 5499, 'tags' => ['footwear', 'casual', 'women']],
        ['name' => 'Ladies Kolhapuri Flats', 'category' => 'footwear', 'color' => 'brown', 'price' => 1799, 'tags' => ['footwear', 'ethnic', 'women']],
        ['name' => 'Ladies Ankle Boots', 'category' => 'footwear', 'color' => 'black', 'price' => 4499, 'tags' => ['footwear', 'winter', 'women']],

        ['name' => 'Latest Banarasi Saree', 'category' => 'saree', 'color' => 'red', 'price' => 8999, 'tags' => ['saree', 'latest', 'women']],
        ['name' => 'Designer Organza Saree', 'category' => 'saree', 'color' => 'lavender', 'price' => 12499, 'tags' => ['saree', 'latest', 'women']],
        ['name' => 'Party Sequin Saree', 'category' => 'saree', 'color' => 'silver', 'price' => 6999, 'tags' => ['saree', 'party', 'women']],
        ['name' => 'Printed Georgette Saree', 'category' => 'saree', 'color' => 'peach', 'price' => 18999, 'tags' => ['saree', 'latest', 'women']],
        ['name' => 'Ruffle Saree Set', 'category' => 'saree', 'color' => 'mint', 'price' => 9999, 'tags' => ['saree', 'western', 'women']],
        ['name' => 'Silk Bridal Saree', 'category' => 'saree', 'color' => 'magenta', 'price' => 15999, 'tags' => ['saree', 'premium', 'women']],
        ['name' => 'Pastel Tissue Saree', 'category' => 'saree', 'color' => 'powder blue', 'price' => 7499, 'tags' => ['saree', 'latest', 'women']],
        ['name' => 'Mirror Work Saree', 'category' => 'saree', 'color' => 'emerald', 'price' => 22999, 'tags' => ['saree', 'festive', 'women']],
        ['name' => 'Ready Pleated Saree', 'category' => 'saree', 'color' => 'champagne', 'price' => 11999, 'tags' => ['saree', 'latest', 'women']],
        ['name' => 'Contemporary Designer Saree', 'category' => 'saree', 'color' => 'black', 'price' => 16999, 'tags' => ['saree', 'fashion', 'women']],

        ['name' => 'Western Bodycon Dress', 'category' => 'western-dress', 'color' => 'black', 'price' => 3999, 'tags' => ['western', 'dress', 'women']],
        ['name' => 'Satin Slip Dress', 'category' => 'western-dress', 'color' => 'wine', 'price' => 6499, 'tags' => ['western', 'party', 'women']],
        ['name' => 'Floral Maxi Dress', 'category' => 'western-dress', 'color' => 'yellow', 'price' => 2999, 'tags' => ['western', 'summer', 'women']],
        ['name' => 'Off Shoulder Dress', 'category' => 'western-dress', 'color' => 'coral', 'price' => 8999, 'tags' => ['western', 'date', 'women']],
        ['name' => 'Pleated Cocktail Dress', 'category' => 'western-dress', 'color' => 'navy', 'price' => 5499, 'tags' => ['western', 'party', 'women']],
        ['name' => 'Casual Shirt Dress', 'category' => 'western-dress', 'color' => 'olive', 'price' => 7999, 'tags' => ['western', 'casual', 'women']],
        ['name' => 'Ribbed Midi Dress', 'category' => 'western-dress', 'color' => 'grey', 'price' => 4499, 'tags' => ['western', 'minimal', 'women']],
        ['name' => 'Designer Evening Gown', 'category' => 'western-dress', 'color' => 'maroon', 'price' => 9999, 'tags' => ['western', 'premium', 'women']],
        ['name' => 'Wrap Western Dress', 'category' => 'western-dress', 'color' => 'teal', 'price' => 6999, 'tags' => ['western', 'classic', 'women']],
        ['name' => 'Sequined Party Dress', 'category' => 'western-dress', 'color' => 'gold', 'price' => 5999, 'tags' => ['western', 'party', 'women']],

        ['name' => 'Mens Chronograph Watch', 'category' => 'watch', 'color' => 'silver', 'price' => 4999, 'tags' => ['watch', 'men', 'classic']],
        ['name' => 'Mens Leather Strap Watch', 'category' => 'watch', 'color' => 'brown', 'price' => 8999, 'tags' => ['watch', 'men', 'formal']],
        ['name' => 'Mens Smart Watch', 'category' => 'watch', 'color' => 'black', 'price' => 12999, 'tags' => ['watch', 'men', 'smart']],
        ['name' => 'Mens Minimal Dial Watch', 'category' => 'watch', 'color' => 'white', 'price' => 6499, 'tags' => ['watch', 'men', 'minimal']],
        ['name' => 'Mens Sport Watch', 'category' => 'watch', 'color' => 'blue', 'price' => 24999, 'tags' => ['watch', 'men', 'sport']],
        ['name' => 'Mens Rose Gold Watch', 'category' => 'watch', 'color' => 'rose gold', 'price' => 9999, 'tags' => ['watch', 'men', 'premium']],
        ['name' => 'Mens Mesh Strap Watch', 'category' => 'watch', 'color' => 'gunmetal', 'price' => 3999, 'tags' => ['watch', 'men', 'modern']],
        ['name' => 'Mens Automatic Watch', 'category' => 'watch', 'color' => 'navy', 'price' => 18999, 'tags' => ['watch', 'men', 'luxury']],
        ['name' => 'Mens Square Dial Watch', 'category' => 'watch', 'color' => 'olive', 'price' => 7499, 'tags' => ['watch', 'men', 'trendy']],
        ['name' => 'Mens Stainless Steel Watch', 'category' => 'watch', 'color' => 'grey', 'price' => 14999, 'tags' => ['watch', 'men', 'classic']],
        ['name' => 'Ladies Bracelet Watch', 'category' => 'watch', 'color' => 'gold', 'price' => 4999, 'tags' => ['watch', 'women', 'classic']],
        ['name' => 'Ladies Stone Studded Watch', 'category' => 'watch', 'color' => 'rose', 'price' => 8999, 'tags' => ['watch', 'women', 'party']],
        ['name' => 'Ladies Smart Watch', 'category' => 'watch', 'color' => 'pink', 'price' => 12999, 'tags' => ['watch', 'women', 'smart']],
        ['name' => 'Ladies Oval Dial Watch', 'category' => 'watch', 'color' => 'silver', 'price' => 6499, 'tags' => ['watch', 'women', 'elegant']],
        ['name' => 'Ladies Leather Watch', 'category' => 'watch', 'color' => 'tan', 'price' => 24999, 'tags' => ['watch', 'women', 'formal']],
        ['name' => 'Ladies Minimal Watch', 'category' => 'watch', 'color' => 'white', 'price' => 9999, 'tags' => ['watch', 'women', 'minimal']],
        ['name' => 'Ladies Pearl Strap Watch', 'category' => 'watch', 'color' => 'ivory', 'price' => 3999, 'tags' => ['watch', 'women', 'premium']],
        ['name' => 'Ladies Mesh Watch', 'category' => 'watch', 'color' => 'champagne', 'price' => 18999, 'tags' => ['watch', 'women', 'modern']],
        ['name' => 'Ladies Designer Watch', 'category' => 'watch', 'color' => 'black', 'price' => 7499, 'tags' => ['watch', 'women', 'fashion']],
        ['name' => 'Ladies Slim Strap Watch', 'category' => 'watch', 'color' => 'lilac', 'price' => 14999, 'tags' => ['watch', 'women', 'daily']],

        ['name' => 'Matte Liquid Lipstick', 'category' => 'makeup', 'color' => 'red', 'price' => 999, 'tags' => ['makeup', 'lip', 'beauty']],
        ['name' => 'Hydrating Foundation', 'category' => 'makeup', 'color' => 'beige', 'price' => 1499, 'tags' => ['makeup', 'face', 'beauty']],
        ['name' => 'Compact Powder', 'category' => 'makeup', 'color' => 'natural', 'price' => 1999, 'tags' => ['makeup', 'face', 'daily']],
        ['name' => 'Waterproof Kajal', 'category' => 'makeup', 'color' => 'black', 'price' => 2499, 'tags' => ['makeup', 'eye', 'beauty']],
        ['name' => 'Volume Mascara', 'category' => 'makeup', 'color' => 'black', 'price' => 799, 'tags' => ['makeup', 'eye', 'beauty']],
        ['name' => 'Glow Highlighter', 'category' => 'makeup', 'color' => 'champagne', 'price' => 1299, 'tags' => ['makeup', 'face', 'glow']],
        ['name' => 'Blush Palette', 'category' => 'makeup', 'color' => 'peach', 'price' => 2999, 'tags' => ['makeup', 'face', 'beauty']],
        ['name' => 'Eyeshadow Palette', 'category' => 'makeup', 'color' => 'multicolor', 'price' => 1799, 'tags' => ['makeup', 'eye', 'party']],
        ['name' => 'Lip Gloss', 'category' => 'makeup', 'color' => 'pink', 'price' => 699, 'tags' => ['makeup', 'lip', 'beauty']],
        ['name' => 'Makeup Primer', 'category' => 'makeup', 'color' => 'clear', 'price' => 1099, 'tags' => ['makeup', 'face', 'base']],
        ['name' => 'Setting Spray', 'category' => 'makeup', 'color' => 'clear', 'price' => 999, 'tags' => ['makeup', 'face', 'longwear']],
        ['name' => 'Cream Concealer', 'category' => 'makeup', 'color' => 'honey', 'price' => 1499, 'tags' => ['makeup', 'face', 'beauty']],
        ['name' => 'Brow Definer', 'category' => 'makeup', 'color' => 'brown', 'price' => 1999, 'tags' => ['makeup', 'brow', 'beauty']],
        ['name' => 'Lip Liner Set', 'category' => 'makeup', 'color' => 'nude', 'price' => 2499, 'tags' => ['makeup', 'lip', 'daily']],
        ['name' => 'BB Cream', 'category' => 'makeup', 'color' => 'warm beige', 'price' => 799, 'tags' => ['makeup', 'face', 'daily']],
        ['name' => 'Color Corrector', 'category' => 'makeup', 'color' => 'orange', 'price' => 1299, 'tags' => ['makeup', 'face', 'beauty']],
        ['name' => 'Shimmer Bronzer', 'category' => 'makeup', 'color' => 'bronze', 'price' => 2999, 'tags' => ['makeup', 'face', 'glow']],
        ['name' => 'Gel Eyeliner', 'category' => 'makeup', 'color' => 'jet black', 'price' => 1799, 'tags' => ['makeup', 'eye', 'beauty']],
        ['name' => 'Tinted Lip Balm', 'category' => 'makeup', 'color' => 'berry', 'price' => 699, 'tags' => ['makeup', 'lip', 'daily']],
        ['name' => 'Nail Paint Set', 'category' => 'makeup', 'color' => 'mixed', 'price' => 1099, 'tags' => ['makeup', 'nail', 'beauty']],

        ['name' => 'Cotton Everyday Top', 'category' => 'tops', 'color' => 'white', 'price' => 1299, 'tags' => ['tops', 'casual', 'women']],
        ['name' => 'Printed Peplum Top', 'category' => 'tops', 'color' => 'coral', 'price' => 1999, 'tags' => ['tops', 'party', 'women']],
        ['name' => 'Ribbed Crop Top', 'category' => 'tops', 'color' => 'black', 'price' => 2499, 'tags' => ['tops', 'summer', 'women']],
        ['name' => 'Office Satin Blouse', 'category' => 'tops', 'color' => 'champagne', 'price' => 999, 'tags' => ['tops', 'formal', 'women']],
        ['name' => 'Winter Knit Top', 'category' => 'tops', 'color' => 'beige', 'price' => 1699, 'tags' => ['tops', 'winter', 'women']],
        ['name' => 'Boho Wrap Top', 'category' => 'tops', 'color' => 'olive', 'price' => 2999, 'tags' => ['tops', 'casual', 'women']],

        ['name' => 'Mens Graphic Tee', 'category' => 'mens-casual', 'color' => 'black', 'price' => 1499, 'tags' => ['men', 'casual', 'tshirt']],
        ['name' => 'Mens Polo T-Shirt', 'category' => 'mens-casual', 'color' => 'navy', 'price' => 2499, 'tags' => ['men', 'casual', 'polo']],
        ['name' => 'Checked Casual Shirt', 'category' => 'mens-casual', 'color' => 'red', 'price' => 3999, 'tags' => ['men', 'casual', 'shirt']],
        ['name' => 'Weekend Linen Shirt', 'category' => 'mens-casual', 'color' => 'sky blue', 'price' => 1999, 'tags' => ['men', 'summer', 'shirt']],
        ['name' => 'Relaxed Fit Hoodie', 'category' => 'mens-casual', 'color' => 'grey', 'price' => 2999, 'tags' => ['men', 'winter', 'hoodie']],
        ['name' => 'Cargo Jogger Set', 'category' => 'mens-casual', 'color' => 'olive', 'price' => 1299, 'tags' => ['men', 'streetwear', 'casual']],

        ['name' => 'Classic Tote Bag', 'category' => 'bags', 'color' => 'tan', 'price' => 2999, 'tags' => ['bags', 'daily', 'women']],
        ['name' => 'Party Sling Bag', 'category' => 'bags', 'color' => 'gold', 'price' => 5999, 'tags' => ['bags', 'party', 'women']],
        ['name' => 'Travel Duffle Bag', 'category' => 'bags', 'color' => 'black', 'price' => 4499, 'tags' => ['bags', 'travel', 'unisex']],
        ['name' => 'Laptop Office Backpack', 'category' => 'bags', 'color' => 'charcoal', 'price' => 8999, 'tags' => ['bags', 'office', 'unisex']],
        ['name' => 'Mini Crossbody Bag', 'category' => 'bags', 'color' => 'pink', 'price' => 3499, 'tags' => ['bags', 'casual', 'women']],
        ['name' => 'Premium Handbag', 'category' => 'bags', 'color' => 'burgundy', 'price' => 7499, 'tags' => ['bags', 'premium', 'women']],

        ['name' => 'Temple Necklace Set', 'category' => 'jewelry', 'color' => 'gold', 'price' => 1999, 'tags' => ['jewelry', 'ethnic', 'women']],
        ['name' => 'Crystal Drop Earrings', 'category' => 'jewelry', 'color' => 'silver', 'price' => 3999, 'tags' => ['jewelry', 'party', 'women']],
        ['name' => 'Layered Chain Necklace', 'category' => 'jewelry', 'color' => 'rose gold', 'price' => 2499, 'tags' => ['jewelry', 'fashion', 'women']],
        ['name' => 'Pearl Bracelet', 'category' => 'jewelry', 'color' => 'ivory', 'price' => 5999, 'tags' => ['jewelry', 'classic', 'women']],
        ['name' => 'Bridal Choker Set', 'category' => 'jewelry', 'color' => 'kundan', 'price' => 1499, 'tags' => ['jewelry', 'wedding', 'women']],
        ['name' => 'Minimal Stud Combo', 'category' => 'jewelry', 'color' => 'silver', 'price' => 4499, 'tags' => ['jewelry', 'daily', 'women']],

        ['name' => 'Vitamin C Face Serum', 'category' => 'skincare', 'color' => 'amber', 'price' => 799, 'tags' => ['skincare', 'serum', 'beauty']],
        ['name' => 'Hydrating Day Cream', 'category' => 'skincare', 'color' => 'white', 'price' => 1299, 'tags' => ['skincare', 'cream', 'daily']],
        ['name' => 'Aloe Gel Moisturizer', 'category' => 'skincare', 'color' => 'green', 'price' => 1999, 'tags' => ['skincare', 'gel', 'soothing']],
        ['name' => 'Night Repair Cream', 'category' => 'skincare', 'color' => 'lavender', 'price' => 2499, 'tags' => ['skincare', 'night', 'beauty']],
        ['name' => 'SPF 50 Sunscreen', 'category' => 'skincare', 'color' => 'yellow', 'price' => 999, 'tags' => ['skincare', 'sun', 'daily']],
        ['name' => 'Brightening Sheet Mask Pack', 'category' => 'skincare', 'color' => 'mixed', 'price' => 1699, 'tags' => ['skincare', 'mask', 'beauty']],

        ['name' => 'Floral Eau De Parfum', 'category' => 'fragrance', 'color' => 'pink', 'price' => 2999, 'tags' => ['fragrance', 'perfume', 'women']],
        ['name' => 'Woody Mens Perfume', 'category' => 'fragrance', 'color' => 'black', 'price' => 4999, 'tags' => ['fragrance', 'perfume', 'men']],
        ['name' => 'Fresh Citrus Mist', 'category' => 'fragrance', 'color' => 'orange', 'price' => 7999, 'tags' => ['fragrance', 'mist', 'daily']],
        ['name' => 'Luxury Oud Scent', 'category' => 'fragrance', 'color' => 'brown', 'price' => 3499, 'tags' => ['fragrance', 'premium', 'unisex']],
        ['name' => 'Vanilla Body Mist', 'category' => 'fragrance', 'color' => 'cream', 'price' => 5999, 'tags' => ['fragrance', 'mist', 'women']],
        ['name' => 'Sport Deodorant Spray', 'category' => 'fragrance', 'color' => 'blue', 'price' => 8999, 'tags' => ['fragrance', 'sport', 'men']],

        ['name' => 'Wireless Earbuds Pro', 'category' => 'electronics', 'color' => 'white', 'price' => 8999, 'tags' => ['electronics', 'audio', 'smart']],
        ['name' => 'Smart Fitness Band', 'category' => 'electronics', 'color' => 'black', 'price' => 14999, 'tags' => ['electronics', 'fitness', 'smart']],
        ['name' => 'Portable Bluetooth Speaker', 'category' => 'electronics', 'color' => 'navy', 'price' => 24999, 'tags' => ['electronics', 'audio', 'party']],
        ['name' => 'Phone Charging Stand', 'category' => 'electronics', 'color' => 'silver', 'price' => 18999, 'tags' => ['electronics', 'mobile', 'desk']],
        ['name' => 'Mini Ring Light', 'category' => 'electronics', 'color' => 'white', 'price' => 12999, 'tags' => ['electronics', 'camera', 'creator']],
        ['name' => 'Noise Cancelling Headphones', 'category' => 'electronics', 'color' => 'grey', 'price' => 9999, 'tags' => ['electronics', 'audio', 'premium']],

        ['name' => 'Kids Party Frock', 'category' => 'kidswear', 'color' => 'pink', 'price' => 799, 'tags' => ['kidswear', 'party', 'girls']],
        ['name' => 'Boys Casual Shirt Set', 'category' => 'kidswear', 'color' => 'blue', 'price' => 1299, 'tags' => ['kidswear', 'casual', 'boys']],
        ['name' => 'Kids Winter Hoodie', 'category' => 'kidswear', 'color' => 'yellow', 'price' => 999, 'tags' => ['kidswear', 'winter', 'kids']],
        ['name' => 'Baby Romper Pack', 'category' => 'kidswear', 'color' => 'mint', 'price' => 1699, 'tags' => ['kidswear', 'baby', 'daily']],
        ['name' => 'School Sports Set', 'category' => 'kidswear', 'color' => 'red', 'price' => 2199, 'tags' => ['kidswear', 'sport', 'kids']],
        ['name' => 'Traditional Kids Kurta', 'category' => 'kidswear', 'color' => 'cream', 'price' => 1499, 'tags' => ['kidswear', 'ethnic', 'kids']],

        ['name' => 'Yoga Co-ord Set', 'category' => 'activewear', 'color' => 'lavender', 'price' => 1999, 'tags' => ['activewear', 'fitness', 'women']],
        ['name' => 'Running Shorts Combo', 'category' => 'activewear', 'color' => 'black', 'price' => 3499, 'tags' => ['activewear', 'sport', 'men']],
        ['name' => 'Training Dry-Fit Tee', 'category' => 'activewear', 'color' => 'teal', 'price' => 2499, 'tags' => ['activewear', 'sport', 'unisex']],
        ['name' => 'Zip-Up Gym Jacket', 'category' => 'activewear', 'color' => 'grey', 'price' => 4999, 'tags' => ['activewear', 'winter', 'unisex']],
        ['name' => 'Performance Leggings', 'category' => 'activewear', 'color' => 'plum', 'price' => 1499, 'tags' => ['activewear', 'fitness', 'women']],
        ['name' => 'Track Pants Duo', 'category' => 'activewear', 'color' => 'navy', 'price' => 3999, 'tags' => ['activewear', 'casual', 'men']],

        ['name' => 'Velvet Cushion Cover Set', 'category' => 'home-decor', 'color' => 'mustard', 'price' => 1499, 'tags' => ['home', 'decor', 'living']],
        ['name' => 'Modern Table Lamp', 'category' => 'home-decor', 'color' => 'beige', 'price' => 2999, 'tags' => ['home', 'decor', 'lamp']],
        ['name' => 'Wall Art Frame Trio', 'category' => 'home-decor', 'color' => 'multicolor', 'price' => 4999, 'tags' => ['home', 'decor', 'art']],
        ['name' => 'Decorative Vase', 'category' => 'home-decor', 'color' => 'white', 'price' => 1999, 'tags' => ['home', 'decor', 'minimal']],
        ['name' => 'Boho Floor Rug', 'category' => 'home-decor', 'color' => 'ivory', 'price' => 3499, 'tags' => ['home', 'decor', 'boho']],
        ['name' => 'Scented Candle Duo', 'category' => 'home-decor', 'color' => 'amber', 'price' => 7999, 'tags' => ['home', 'decor', 'gift']],

        ['name' => 'Non Stick Cookware Set', 'category' => 'home-kitchen', 'color' => 'black', 'price' => 1299, 'tags' => ['kitchen', 'cookware', 'home']],
        ['name' => 'Glass Storage Jar Set', 'category' => 'home-kitchen', 'color' => 'clear', 'price' => 2499, 'tags' => ['kitchen', 'storage', 'home']],
        ['name' => 'Electric Kettle', 'category' => 'home-kitchen', 'color' => 'silver', 'price' => 3999, 'tags' => ['kitchen', 'appliance', 'home']],
        ['name' => 'Cutlery Dinner Set', 'category' => 'home-kitchen', 'color' => 'steel', 'price' => 1699, 'tags' => ['kitchen', 'dining', 'home']],
        ['name' => 'Microwave Safe Bowl Set', 'category' => 'home-kitchen', 'color' => 'white', 'price' => 2999, 'tags' => ['kitchen', 'dining', 'home']],
        ['name' => 'Kitchen Organizer Rack', 'category' => 'home-kitchen', 'color' => 'black', 'price' => 4999, 'tags' => ['kitchen', 'storage', 'home']],

        ['name' => 'High Rise Blue Jeans', 'category' => 'denim', 'color' => 'blue', 'price' => 2499, 'tags' => ['denim', 'casual', 'women']],
        ['name' => 'Mens Slim Fit Jeans', 'category' => 'denim', 'color' => 'indigo', 'price' => 3999, 'tags' => ['denim', 'casual', 'men']],
        ['name' => 'Distressed Denim Jacket', 'category' => 'denim', 'color' => 'washed blue', 'price' => 4999, 'tags' => ['denim', 'jacket', 'unisex']],
        ['name' => 'Black Skinny Jeans', 'category' => 'denim', 'color' => 'black', 'price' => 1999, 'tags' => ['denim', 'party', 'women']],
        ['name' => 'Denim Shirt Dress', 'category' => 'denim', 'color' => 'light blue', 'price' => 5499, 'tags' => ['denim', 'dress', 'women']],
        ['name' => 'Relaxed Fit Cargo Jeans', 'category' => 'denim', 'color' => 'charcoal', 'price' => 3499, 'tags' => ['denim', 'streetwear', 'men']],

        ['name' => 'Classic Sunglasses', 'category' => 'accessories', 'color' => 'black', 'price' => 999, 'tags' => ['accessories', 'fashion', 'unisex']],
        ['name' => 'Leather Wallet', 'category' => 'accessories', 'color' => 'brown', 'price' => 1999, 'tags' => ['accessories', 'men', 'daily']],
        ['name' => 'Silk Scarf', 'category' => 'accessories', 'color' => 'navy', 'price' => 2999, 'tags' => ['accessories', 'women', 'fashion']],
        ['name' => 'Premium Belt', 'category' => 'accessories', 'color' => 'tan', 'price' => 1499, 'tags' => ['accessories', 'men', 'formal']],
        ['name' => 'Statement Hair Clip Set', 'category' => 'accessories', 'color' => 'gold', 'price' => 3499, 'tags' => ['accessories', 'women', 'beauty']],
        ['name' => 'Travel Cap', 'category' => 'accessories', 'color' => 'olive', 'price' => 1299, 'tags' => ['accessories', 'casual', 'unisex']],
    ];

    $products = [];
    foreach ($catalog as $index => $item) {
        $products[] = [
            'id' => $index + 1,
            'name' => $item['name'],
            'price' => $item['price'],
            'category' => $item['category'],
            'color' => $item['color'],
            'img' => getProductImageUrl($item, $index + 1),
            'tags' => $item['tags'],
            'stock' => 15 + ($index % 35),
        ];
    }

    return $products;
}

function normalizeDbProduct(array $row): array
{
    $fallbackItem = [
        'category' => $row['category'] ?? 'fashion',
        'color' => $row['color'] ?? '',
        'tags' => array_values(array_filter(array_map('trim', explode(',', (string) ($row['tags'] ?? ''))))),
    ];
    $fallbackImage = getProductImageUrl($fallbackItem, (int) ($row['id'] ?? 1));
    return [
        'id' => (int) $row['id'],
        'name' => $row['name'],
        'price' => (float) $row['price'],
        'category' => $row['category'],
        'color' => $row['color'] ?? '',
        'img' => $fallbackImage,
        'tags' => $fallbackItem['tags'],
        'stock' => isset($row['stock']) ? (int) $row['stock'] : 0,
    ];
}

function ensureUniqueProductImages(array $products): array
{
    $seenImages = [];

    foreach ($products as $index => $product) {
        $image = (string) ($product['img'] ?? '');

        if ($image === '' || isset($seenImages[$image])) {
            $products[$index]['img'] = getProductImageUrl($product, 10000 + $index);
            $image = $products[$index]['img'];
        }

        $seenImages[$image] = true;
    }

    return $products;
}

function getProducts(): array
{
    $fallback = getSampleProducts();
    $pdo = getDbConnection();

    if ($pdo === null) {
        return ensureUniqueProductImages($fallback);
    }

    try {
        $statement = $pdo->query('SELECT id, name, price, category, color, img_url, tags, stock FROM products ORDER BY id');
        $databaseProducts = [];

        foreach ($statement as $row) {
            $product = normalizeDbProduct($row);
            $databaseProducts[$product['id']] = $product;
        }

        if (count($databaseProducts) >= count($fallback)) {
            return ensureUniqueProductImages(array_values($databaseProducts));
        }

        $merged = [];
        foreach ($fallback as $product) {
            $merged[] = $databaseProducts[$product['id']] ?? $product;
        }

        foreach ($databaseProducts as $id => $product) {
            if ($id > count($fallback)) {
                $merged[] = $product;
            }
        }

        return ensureUniqueProductImages($merged);
    } catch (Throwable $exception) {
        return ensureUniqueProductImages($fallback);
    }
}

function getProductsById(): array
{
    $productsById = [];

    foreach (getProducts() as $product) {
        $productsById[$product['id']] = $product;
    }

    return $productsById;
}
