<?php
require_once('config.php');

// ── Rate limiting ─────────────────────────────────────────────────────────────
session_start();
$_SESSION['chat_requests'] = $_SESSION['chat_requests'] ?? [];

// Remove requests older than 60 seconds
$_SESSION['chat_requests'] = array_filter(
    $_SESSION['chat_requests'],
    fn($t) => (time() - $t) < 60
);

if (count($_SESSION['chat_requests']) >= 20) {
    echo json_encode(['response' => 'Too many requests. Please wait a moment.', 'source' => 'limit']);
    exit;
}
$_SESSION['chat_requests'][] = time();

// ── Input ─────────────────────────────────────────────────────────────────────
header('Content-Type: application/json');

$raw     = file_get_contents('php://input');
$body    = json_decode($raw, true);
$message = trim(strip_tags($body['message'] ?? ''));

if (empty($message) || strlen($message) > 500) {
    echo json_encode(['response' => 'Invalid message.', 'source' => 'error']);
    exit;
}

// ── DB connection ─────────────────────────────────────────────────────────────
$db = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
if ($db->connect_error) {
    echo json_encode(['response' => 'Service unavailable.', 'source' => 'error']);
    exit;
}
$db->set_charset('utf8mb4');

// ── STEP 1: Search database ───────────────────────────────────────────────────
$db_response = searchDatabase($db, $message);

if (!empty($db_response)) {
    echo json_encode(['response' => $db_response, 'source' => 'database']);
    $db->close();
    exit;
}

// ── STEP 2: AI fallback ───────────────────────────────────────────────────────
$ai_response = callGeminiAPI($message);

if (!empty($ai_response)) {
    echo json_encode(['response' => $ai_response, 'source' => 'ai']);
    $db->close();
    exit;
}

// ── STEP 3: Default fallback ──────────────────────────────────────────────────
echo json_encode([
    'response' => "I can help you explore Tupi, South Cotabato! Ask me about tourist spots, activities, travel tips, accommodations, or local food.",
    'source'   => 'default'
]);
$db->close();


// ── Database search function ──────────────────────────────────────────────────
function searchDatabase(mysqli $db, string $message): string
{
    $msg_lower = strtolower($message);
    $keyword   = '%' . $db->real_escape_string($message) . '%';

    // ── Ratings / reviews query ───────────────────────────────────────────────
    if (preg_match('/rating|review|rated|top rated|best rated/i', $message)) {
        $stmt = $db->prepare("
            SELECT l.title, l.tour_location,
                   ROUND(AVG(r.rate), 1) AS avg_rate,
                   COUNT(r.id)           AS review_count
            FROM location l
            INNER JOIN rate_review r ON r.package_id = l.id
            WHERE l.status = 1
            GROUP BY l.id
            HAVING review_count > 0
            ORDER BY avg_rate DESC, review_count DESC
            LIMIT 5
        ");
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) return '';

        $text = "⭐ Here are our top-rated destinations in Tupi:\n\n";
        while ($row = $result->fetch_assoc()) {
            $text .= "• {$row['title']} ({$row['tour_location']}) — {$row['avg_rate']}/5 from {$row['review_count']} review(s)\n";
        }
        $stmt->close();
        return trim($text);
    }

    // ── Budget / cost query ───────────────────────────────────────────────────
    if (preg_match('/budget|cost|cheap|afford|price|how much/i', $message)) {
        $stmt = $db->prepare("
            SELECT title, tour_location, cost,
                   budget_accommodation, budget_food_drinks,
                   budget_transportation, budget_activities, budget_souvenirs
            FROM location
            WHERE status = 1
              AND (budget_accommodation IS NOT NULL OR budget_food_drinks IS NOT NULL)
            ORDER BY title ASC
            LIMIT 5
        ");
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) return '';

        $text = "💰 Here are estimated travel costs for destinations in Tupi:\n\n";
        while ($row = $result->fetch_assoc()) {
            $text .= "📍 {$row['title']} ({$row['tour_location']})\n";
            if ($row['budget_accommodation'])  $text .= "   🏨 Accommodation: {$row['budget_accommodation']}\n";
            if ($row['budget_food_drinks'])    $text .= "   🍽️ Food & Drinks: {$row['budget_food_drinks']}\n";
            if ($row['budget_transportation']) $text .= "   🚌 Transportation: {$row['budget_transportation']}\n";
            if ($row['budget_activities'])     $text .= "   🎯 Activities: {$row['budget_activities']}\n";
            if ($row['budget_souvenirs'])      $text .= "   🛍️ Souvenirs: {$row['budget_souvenirs']}\n";
            $text .= "\n";
        }
        $stmt->close();
        return trim($text);
    }

    // ── Category / type query ─────────────────────────────────────────────────
    if (preg_match('/beach|mountain|cultural|city|adventure|nature|heritage/i', $message, $cat_match)) {
        $cat_keyword = '%' . $cat_match[0] . '%';
        $stmt = $db->prepare("
            SELECT l.title, l.tour_location, l.description, l.cost
            FROM location l
            WHERE l.status = 1
              AND (l.title LIKE ? OR l.description LIKE ? OR l.tour_location LIKE ?)
            LIMIT 4
        ");
        $stmt->bind_param("sss", $cat_keyword, $cat_keyword, $cat_keyword);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $text = "🏞️ Here are matching destinations for your interest:\n\n";
            while ($row = $result->fetch_assoc()) {
                $desc = substr(strip_tags(stripslashes(html_entity_decode($row['description']))), 0, 120);
                $text .= "📍 {$row['title']} — {$row['tour_location']}\n";
                $text .= "   {$desc}...\n";
                if ($row['cost']) $text .= "   Entry: {$row['cost']}\n";
                $text .= "\n";
            }
            $stmt->close();
            return trim($text);
        }
        $stmt->close();
    }

    // ── General location keyword search ───────────────────────────────────────
    if (preg_match('/place|spot|destination|visit|attraction|where|tour|go|location/i', $message)
        || strlen($message) > 3
    ) {
        $stmt = $db->prepare("
            SELECT l.title, l.tour_location, l.description, l.cost,
                   ROUND(AVG(r.rate), 1) AS avg_rate
            FROM location l
            LEFT JOIN rate_review r ON r.package_id = l.id
            WHERE l.status = 1
              AND (l.title LIKE ? OR l.description LIKE ? OR l.tour_location LIKE ?)
            GROUP BY l.id
            ORDER BY avg_rate DESC
            LIMIT 4
        ");
        $stmt->bind_param("sss", $keyword, $keyword, $keyword);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $text = "🗺️ Here's what I found in our database:\n\n";
            while ($row = $result->fetch_assoc()) {
                $desc = substr(strip_tags(stripslashes(html_entity_decode($row['description']))), 0, 150);
                $text .= "📍 {$row['title']} — {$row['tour_location']}\n";
                $text .= "   {$desc}...\n";
                if ($row['cost'])     $text .= "   Entry: {$row['cost']}\n";
                if ($row['avg_rate']) $text .= "   ⭐ Rating: {$row['avg_rate']}/5\n";
                $text .= "\n";
            }
            $stmt->close();
            return trim($text);
        }
        $stmt->close();
    }

    return '';
}


// ── Gemini API call ───────────────────────────────────────────────────────────
function callGeminiAPI(string $message): string
{
    $api_key = 'AIzaSyB7Wt6JZb0ZezSbLCfaHM8h0YEr2NLpwOs'; // Get free key at aistudio.google.com

    $system_context = "You are a helpful tourism assistant for Tupi, South Cotabato in the Philippines. "
        . "You specialize in tourist attractions, activities, accommodations, local food, travel tips, "
        . "and the T'boli indigenous culture. Keep responses concise, friendly, and informative. "
        . "If a question is unrelated to Tupi tourism, politely redirect the conversation to tourism topics.";

    $payload = json_encode([
        'contents' => [[
            'parts' => [[
                'text' => $system_context . "\n\nUser question: " . $message
            ]]
        ]],
        'generationConfig' => [
            'maxOutputTokens' => 300,
            'temperature'     => 0.7,
        ]
    ]);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key={$api_key}",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 10,
    ]);

    $response = curl_exec($ch);
    $err      = curl_error($ch);
    curl_close($ch);

    if ($err || empty($response)) return '';

    $data = json_decode($response, true);
    return $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
}