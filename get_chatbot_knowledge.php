<?php
require_once('config.php');

header('Content-Type: application/json');

$db = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
if ($db->connect_error) {
    echo json_encode(['error' => 'DB connection failed']);
    exit;
}
$db->set_charset('utf8mb4');

$knowledge = [
    'greetings'     => [],
    'tourist_spots' => [],
    'activities'    => [],
    'travel_info'   => [],
];

// ── Greetings (static — no DB table for this) ─────────────────────────────────
$knowledge['greetings'] = [
    "Hello! I'm your Tupi Tourism Assistant. How can I help you explore the wonders of Tupi, South Cotabato today?",
    "Hi there! Welcome to Tupi Tourism Information. What amazing destinations would you like to discover?",
    "Greetings! I'm here to help you plan your perfect adventure in beautiful Tupi, South Cotabato - home to stunning lakes, waterfalls, and rich T'boli culture."
];

// ── Tourist spots from location table ────────────────────────────────────────
$stmt = $db->prepare("
    SELECT l.id, l.title, l.tour_location, l.description, l.cost,
           l.opening_hours,
           l.budget_accommodation, l.budget_food_drinks,
           l.budget_transportation, l.budget_activities, l.budget_souvenirs,
           ROUND(AVG(r.rate), 1)  AS avg_rate,
           COUNT(r.id)            AS review_count
    FROM location l
    LEFT JOIN rate_review r ON r.package_id = l.id
    WHERE l.status = 1
    GROUP BY l.id
    ORDER BY avg_rate DESC, l.title ASC
");
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $desc  = strip_tags(stripslashes(html_entity_decode($row['description'] ?? '')));
    $key   = strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', trim($row['title'])));

    $text  = "📍 {$row['title']}";
    if ($row['tour_location']) $text .= " — {$row['tour_location']}";
    $text .= "\n\n{$desc}";

    if ($row['cost'])           $text .= "\n\n💵 Entry: {$row['cost']}";
    if ($row['opening_hours'])  $text .= "\n🕐 Hours: {$row['opening_hours']}";

    // Budget breakdown
    $budget_parts = [];
    if ($row['budget_accommodation'])  $budget_parts[] = "🏨 Accommodation: {$row['budget_accommodation']}";
    if ($row['budget_food_drinks'])    $budget_parts[] = "🍽️ Food & Drinks: {$row['budget_food_drinks']}";
    if ($row['budget_transportation']) $budget_parts[] = "🚌 Transportation: {$row['budget_transportation']}";
    if ($row['budget_activities'])     $budget_parts[] = "🎯 Activities: {$row['budget_activities']}";
    if ($row['budget_souvenirs'])      $budget_parts[] = "🛍️ Souvenirs: {$row['budget_souvenirs']}";

    if (!empty($budget_parts)) {
        $text .= "\n\n💰 Estimated Costs:\n" . implode("\n", $budget_parts);
    }

    if ($row['avg_rate'] && $row['review_count'] > 0) {
        $text .= "\n\n⭐ Rating: {$row['avg_rate']}/5 ({$row['review_count']} review(s))";
    }

    $knowledge['tourist_spots'][$key] = [
        'id'    => $row['id'],
        'title' => $row['title'],
        'text'  => $text,
    ];
}
$stmt->close();

// ── Reviews per spot ──────────────────────────────────────────────────────────
$stmt = $db->prepare("
    SELECT r.package_id, r.review, r.rate,
           CONCAT(u.firstname, ' ', u.lastname) AS reviewer
    FROM rate_review r
    INNER JOIN users u ON u.id = r.user_id
    ORDER BY r.date_created DESC
");
$stmt->execute();
$result = $stmt->get_result();

$reviews_by_package = [];
while ($row = $result->fetch_assoc()) {
    $reviews_by_package[$row['package_id']][] = $row;
}
$stmt->close();

// Attach reviews to tourist spots
foreach ($knowledge['tourist_spots'] as $key => &$spot) {
    $pid = $spot['id'];
    if (!empty($reviews_by_package[$pid])) {
        $spot['reviews'] = array_slice($reviews_by_package[$pid], 0, 3);
    }
}
unset($spot);

// ── Categories ────────────────────────────────────────────────────────────────
$result = $db->query("SELECT id, name FROM categories ORDER BY name ASC");
$categories = [];
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}
$knowledge['categories'] = $categories;

// ── Travel info from system_info table ───────────────────────────────────────
$result = $db->query("SELECT meta_field, meta_value FROM system_info");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $knowledge['travel_info'][$row['meta_field']] = $row['meta_value'];
    }
}

// ── Always ensure base travel_info keys exist ─────────────────────────────────
$travel_defaults = [
    'best_time'    => "The ideal time to visit Tupi is during the dry season from December to May. The weather is generally cool and pleasant year-round due to the elevation (1,000 meters above sea level). Expect temperatures between 18-28°C.",
    'getting_there'=> "From General Santos City: Take a bus or van to Surallah (1.5 hours), then a habal-habal or tricycle to Lake Sebu (30 minutes). Within Lake Sebu, tricycles and habal-habal are available for local transportation.",
    'what_to_bring'=> "Bring: Comfortable hiking shoes, light waterproof jacket, warm clothes for cool evenings, camera, sunscreen, insect repellent, cash (limited ATM access), reusable water bottle, and swimwear.",
    'local_food'   => "Must-try: Fresh tilapia (grilled, sinigang, sweet and sour), T'boli traditional foods like tinagtag (rice cake), local coffee, fresh strawberries, and kakanin from local markets.",
];

foreach ($travel_defaults as $k => $v) {
    if (empty($knowledge['travel_info'][$k])) {
        $knowledge['travel_info'][$k] = $v;
    }
}

$db->close();

echo json_encode($knowledge, JSON_UNESCAPED_UNICODE);