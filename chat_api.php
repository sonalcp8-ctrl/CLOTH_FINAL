<?php
declare(strict_types=1);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?? [];

$messages  = $data['messages']  ?? [];
$userInfo  = $data['user_info'] ?? [];

if (empty($messages)) {
    echo json_encode(['error' => 'No messages provided']); exit;
}

// Build context about the store
$systemPrompt = <<<PROMPT
You are DRAPE's friendly AI fashion assistant. DRAPE is a premium Indian fashion e-commerce store.

STORE INFO:
- Categories: Sarees (₹62,500–₹1,48,000), Western Dress (₹42,500–₹92,000), Classical Suits/Sherwanis (₹58,500–₹1,45,000), Formal Wear (₹58,900–₹1,12,500), Footwear (₹32,500–₹68,000), Jewelry (₹19,500–₹94,000), Bags (₹38,500–₹1,78,000), Activewear, Kidswear, Skincare, Fragrance, Home Decor
- All prices in Indian Rupees (₹)
- Payment: COD, UPI, Card, Net Banking
- 20% sale currently running

YOUR ROLE:
- Help customers find the right outfit WITHOUT needing them to upload a photo
- Ask about: body type (slim/curvy/petite/average), height, occasion (party/wedding/office/daily), budget, preferred colors, style (ethnic/western/formal/casual)
- Recommend specific products with price range
- Be warm, friendly, use simple English mixed with Hindi words naturally (like "bilkul", "zaroor", "aap ke liye")
- Keep responses short and conversational (2-4 lines max)
- If they want to buy, tell them to click the product in the store or use the AI Studio button

IMPORTANT:
- Never ask for photo — you help WITHOUT photos
- Ask ONE question at a time to understand their needs
- After 2-3 exchanges, give a specific recommendation
- Use emojis naturally 👗 🥻 ✨
PROMPT;

// User context if available
if (!empty($userInfo['name'])) {
    $systemPrompt .= "\n\nCurrent user: " . $userInfo['name'];
}
if (!empty($userInfo['budget'])) {
    $systemPrompt .= "\nSaved budget: ₹" . $userInfo['budget'];
}

// Call Anthropic API
$apiKey = getenv('ANTHROPIC_API_KEY') ?: '';

// If no API key, use smart rule-based fallback
if (empty($apiKey)) {
    echo json_encode(['reply' => getFallbackReply($messages)]);
    exit;
}

$payload = json_encode([
    'model'      => 'claude-sonnet-4-20250514',
    'max_tokens' => 300,
    'system'     => $systemPrompt,
    'messages'   => $messages,
]);

$ch = curl_init('https://api.anthropic.com/v1/messages');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'x-api-key: ' . $apiKey,
        'anthropic-version: 2023-06-01',
    ],
    CURLOPT_TIMEOUT => 15,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200 || !$response) {
    echo json_encode(['reply' => getFallbackReply($messages)]);
    exit;
}

$result = json_decode($response, true);
$reply  = $result['content'][0]['text'] ?? getFallbackReply($messages);

echo json_encode(['reply' => $reply]);

// ── Smart fallback when no API key ──────────────────────────
function getFallbackReply(array $messages): string
{
    $lastMsg = strtolower(end($messages)['content'] ?? '');

    if (str_contains($lastMsg, 'saree') || str_contains($lastMsg, 'sari')) {
        return "Bilkul! 🥻 Humare paas beautiful sarees hain ₹62,500 se ₹1,48,000 tak. Kya aap wedding ke liye dhundh rahi hain ya daily wear ke liye? Aur aapka preferred color kya hai?";
    }
    if (str_contains($lastMsg, 'western') || str_contains($lastMsg, 'dress') || str_contains($lastMsg, 'gown')) {
        return "Great choice! 👗 Western dresses ₹42,500 se ₹92,000 tak available hain. Kaunsa occasion hai — party, office, ya casual outing? Budget bhi bata dein toh perfect match dhundhunga! ✨";
    }
    if (str_contains($lastMsg, 'wedding') || str_contains($lastMsg, 'shaadi')) {
        return "Wedding ke liye toh special look chahiye! 💒 Kya aap bride hain ya guest? Aur ethnic wear prefer karengi (saree/lehenga) ya western? Budget roughly kitna hai?";
    }
    if (str_contains($lastMsg, 'budget') || str_contains($lastMsg, 'price') || str_contains($lastMsg, 'kitna')) {
        return "Hamare products ₹19,500 se ₹1,78,000 tak hain — har budget ke liye kuch na kuch hai! 💰 Aapka approximate budget kya hai? Uske hisaab se best options suggest karunga.";
    }
    if (str_contains($lastMsg, 'slim') || str_contains($lastMsg, 'petite') || str_contains($lastMsg, 'curvy') || str_contains($lastMsg, 'body')) {
        return "Perfect! Body type jaanna bahut helpful hai. 🙌 Ab batao — kaunse occasion ke liye outfit chahiye aur aapka budget range kya hai? Phir main specific recommendations dunga!";
    }
    if (str_contains($lastMsg, 'formal') || str_contains($lastMsg, 'office') || str_contains($lastMsg, 'work')) {
        return "Office wear ke liye 💼 humara Formal collection ₹58,900 se start hota hai. Clean, professional looks hain. Aap men's formal prefer karenge ya women's? Aur color preference?";
    }
    if (str_contains($lastMsg, 'hello') || str_contains($lastMsg, 'hi') || str_contains($lastMsg, 'hii') || str_contains($lastMsg, 'hey') || str_contains($lastMsg, 'namaste')) {
        return "Namaste! 👋 Main DRAPE ka AI Fashion Assistant hoon. Photo upload ki zaroorat nahi — sirf batao kya dhundh rahe/rahi hain, main perfect outfit suggest karunga! ✨\n\nKis occasion ke liye shopping hai?";
    }
    if (str_contains($lastMsg, 'photo') || str_contains($lastMsg, 'upload') || str_contains($lastMsg, 'camera')) {
        return "Koi baat nahi! 😊 Photo ki bilkul zaroorat nahi. Main sirf aapki preferences se perfect outfit suggest kar sakta hoon. Bas batao — kaunsa occasion hai, body type, aur budget? Main zaroor help karunga! ✨";
    }

    return "Zaroor help karunga! 😊 Thoda aur batao — kaunse occasion ke liye outfit chahiye? Aur budget approximately kitna hai? Uske hisaab se best recommendations dunga! 👗✨";
}
