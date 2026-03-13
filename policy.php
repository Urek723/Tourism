<section class="page-section" id="budget_finder" style="padding-top:150px;">
    <div class="container">
        <div class="text-center">
            <h2 class="section-heading text-uppercase">AI Travel Cost Estimator</h2>
            <h3 class="section-subheading text-muted">Get smart cost estimates and destination recommendations tailored to your trip</h3>
        </div>
        <div class="card w-100 shadow">
            <div class="card-body">
                <form action="" method="POST" class="row g-3 justify-content-center" id="estimator-form">
                    <div class="col-md-3">
    <label for="total_budget" class="form-label">Total Budget (₱):</label>
    <input type="number" name="total_budget" id="total_budget" min="0"
           class="form-control" placeholder="e.g., 5000" required
           value="<?= isset($_POST['total_budget']) ? (int)$_POST['total_budget'] : '' ?>">
</div>
<div class="col-md-2">
    <label for="duration" class="form-label">Duration (days):</label>
    <input type="number" name="duration" id="duration" min="1" max="30"
           class="form-control" placeholder="e.g., 3" required
           value="<?= isset($_POST['duration']) ? (int)$_POST['duration'] : '' ?>">
</div>
<div class="col-md-2">
    <label for="travelers" class="form-label">Travelers:</label>
    <input type="number" name="travelers" id="travelers" min="1" max="50"
           class="form-control" placeholder="e.g., 2" required
           value="<?= isset($_POST['travelers']) ? (int)$_POST['travelers'] : '' ?>">
</div>
<div class="col-md-2">
    <label for="travel_style" class="form-label">Travel Style:</label>
    <select name="travel_style" id="travel_style" class="form-control" required>
        <option value="">-- Select --</option>
        <option value="budget"   <?= (($_POST['travel_style'] ?? '') === 'budget')   ? 'selected' : '' ?>>Budget</option>
        <option value="standard" <?= (($_POST['travel_style'] ?? '') === 'standard') ? 'selected' : '' ?>>Standard</option>
        <option value="luxury"   <?= (($_POST['travel_style'] ?? '') === 'luxury')   ? 'selected' : '' ?>>Luxury</option>
    </select>
</div>
<div class="col-md-2">
    <label for="dest_type" class="form-label">Destination Type:</label>
    <select name="dest_type" id="dest_type" class="form-control">
        <option value="">-- Any --</option>
        <?php
        $cat_result = $conn->query("SELECT * FROM categories ORDER BY name ASC");
        while ($cat_row = $cat_result->fetch_assoc()):
        ?>
            <option value="<?= htmlspecialchars($cat_row['name']) ?>"
                <?= (($_POST['dest_type'] ?? '') === $cat_row['name']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat_row['name']) ?>
            </option>
        <?php endwhile; ?>
    </select>
</div>
                    <div class="col-md-12 text-center mt-3">
                        <button type="submit" class="btn btn-primary px-5">
                            <i class="fa fa-magic"></i> Estimate My Trip
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php
        // ── Helper: parse "₱500 - ₱1200" → [500, 1200] ──────────────────────
        function parse_budget_range(string $field): array {
            if (preg_match('/₱([\d,]+)\s*-\s*₱([\d,]+)/', $field, $m)) {
                return [
                    intval(str_replace(',', '', $m[1])),
                    intval(str_replace(',', '', $m[2]))
                ];
            }
            return [0, 0];
        }

        // ── Helper: pick midpoint based on travel style ───────────────────────
        function style_cost(array $range, string $style): float {
            [$min, $max] = $range;
            $multiplier = match($style) {
                'budget'  => 0.8,
                'luxury'  => 1.5,
                default   => 1.0,
            };
            $mid = ($min + $max) / 2;
            return $mid * $multiplier;
        }

        // ── Helper: validate image path ───────────────────────────────────────
        if (!function_exists('validate_image')) {
            function validate_image($path) {
                return !empty($path) && file_exists(base_app . $path)
                    ? base_url . $path
                    : base_url . 'dist/img/no-image-available.png';
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST'
            && isset($_POST['total_budget'], $_POST['duration'], $_POST['travelers'], $_POST['travel_style'])
        ):
         
            $total_budget  = filter_var($_POST['total_budget'],  FILTER_VALIDATE_FLOAT);
            $duration      = filter_var($_POST['duration'],      FILTER_VALIDATE_INT);
            $travelers     = filter_var($_POST['travelers'],     FILTER_VALIDATE_INT);
            $travel_style  = in_array($_POST['travel_style'], ['budget','standard','luxury'])
                             ? $_POST['travel_style'] : 'standard';
            $dest_type     = trim($_POST['dest_type'] ?? '');

            $input_valid = ($total_budget !== false && $total_budget > 0)
                        && ($duration    !== false && $duration >= 1)
                        && ($travelers   !== false && $travelers >= 1);

            if (!$input_valid):
        ?>
            <div class="alert alert-danger mt-4 text-center">Please enter valid positive numbers for all required fields.</div>
        <?php
            else:
                
                $servername = "localhost";
                $db_user    = "root";
                $db_pass    = "";
                $dbname     = "tourism_db";

                try {
                    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $db_user, $db_pass);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                    
                    $sql = "SELECT l.id, l.title, l.tour_location, l.cost, l.description,
                                   l.upload_path, l.category,
                                   l.budget_accommodation, l.budget_food_drinks,
                                   l.budget_transportation, l.budget_activities,
                                   l.budget_souvenirs,
                                   AVG(r.rate)   AS avg_rate,
                                   COUNT(r.id)   AS review_count
                            FROM location l
                            LEFT JOIN rate_review r ON r.package_id = l.id
                            WHERE l.status = 1
                            GROUP BY l.id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute();
                    $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

             
                    $results = [];

                    foreach ($packages as $pkg) {
              
if (!empty($dest_type)) {
    $cat_ids = json_decode($pkg['category'] ?? '[]', true) ?: [];
    if (empty($cat_ids)) continue;

    $match_stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ? LIMIT 1");
    $match_stmt->execute([$dest_type]);
    $matched_cat = $match_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$matched_cat || !in_array((string)$matched_cat['id'], array_map('strval', $cat_ids))) {
        continue;
    }
}

                    
                        $acc    = parse_budget_range($pkg['budget_accommodation'] ?? '');
                        $food   = parse_budget_range($pkg['budget_food_drinks']   ?? '');
                        $trans  = parse_budget_range($pkg['budget_transportation'] ?? '');
                        $act    = parse_budget_range($pkg['budget_activities']    ?? '');
                        $souv   = parse_budget_range($pkg['budget_souvenirs']     ?? '');

                    
                        if ($acc[1] === 0 && $food[1] === 0 && $trans[1] === 0) continue;

                     
                        $est_accommodation  = style_cost($acc,   $travel_style) * $duration * $travelers;
                        $est_food           = style_cost($food,  $travel_style) * $duration * $travelers;
                        $est_transportation = style_cost($trans, $travel_style) * $travelers;
                        $est_activities     = style_cost($act,   $travel_style) * $travelers;
                        $est_souvenirs      = style_cost($souv,  $travel_style) * $travelers;

                        $estimated_total = $est_accommodation + $est_food
                                         + $est_transportation + $est_activities
                                         + $est_souvenirs;

                        $estimated_daily  = $estimated_total / $duration;

               
                        $budget_ratio = $total_budget / max($estimated_total, 1);

                        if ($budget_ratio >= 1.0) {
                            $match_label = 'Perfect Fit';
                            $match_class = 'success';
                            $match_score = 100;
                        } elseif ($budget_ratio >= 0.85) {
                            $match_label = 'Good Match';
                            $match_class = 'primary';
                            $match_score = 80;
                        } elseif ($budget_ratio >= 0.7) {
                            $match_label = 'Slightly Over Budget';
                            $match_class = 'warning';
                            $match_score = 50;
                        } else {
                            $match_label = 'Over Budget';
                            $match_class = 'danger';
                            $match_score = 20;
                        }

                
                        $cover = '';
                        if (is_dir(base_app . 'uploads/package_' . $pkg['id'])) {
                            $imgs = array_values(array_diff(
                                scandir(base_app . 'uploads/package_' . $pkg['id']),
                                ['.', '..']
                            ));
                            $cover = !empty($imgs) ? 'uploads/package_' . $pkg['id'] . '/' . $imgs[0] : '';
                        }

                        $pkg['description'] = strip_tags(stripslashes(html_entity_decode($pkg['description'])));
                        $avg_rate     = $pkg['avg_rate']     ? number_format($pkg['avg_rate'], 1) : 0;
                        $review_count = $pkg['review_count'] ?? 0;

                        $results[] = [
                            'pkg'             => $pkg,
                            'cover'           => $cover,
                            'estimated_total' => $estimated_total,
                            'estimated_daily' => $estimated_daily,
                            'match_label'     => $match_label,
                            'match_class'     => $match_class,
                            'match_score'     => $match_score,
                            'budget_ratio'    => $budget_ratio,
                            'avg_rate'        => $avg_rate,
                            'review_count'    => $review_count,
                            'breakdown'       => [
                                'accommodation'  => $est_accommodation,
                                'food'           => $est_food,
                                'transportation' => $est_transportation,
                                'activities'     => $est_activities,
                                'souvenirs'      => $est_souvenirs,
                            ],
                        ];
                    }

                
                    usort($results, function($a, $b) {
                        if ($a['match_score'] !== $b['match_score']) {
                            return $b['match_score'] - $a['match_score'];
                        }
                        if ($b['avg_rate'] !== $a['avg_rate']) {
                            return $b['avg_rate'] <=> $a['avg_rate'];
                        }
                        return abs(1 - $a['budget_ratio']) <=> abs(1 - $b['budget_ratio']);
                    });

                  
                    $style_label = ucfirst($travel_style);
                    $perfect     = count(array_filter($results, fn($r) => $r['match_label'] === 'Perfect Fit'));
                    $insight     = "Based on your budget of ₱" . number_format($total_budget, 0)
                                 . " for {$duration} " . ($duration == 1 ? 'day' : 'days')
                                 . " and {$travelers} " . ($travelers == 1 ? 'traveler' : 'travelers')
                                 . " ({$style_label} style), "
                                 . ($perfect > 0
                                     ? "we found {$perfect} destination" . ($perfect > 1 ? 's' : '') . " that fit your budget perfectly."
                                     : "here are the closest destinations to your budget.");
                ?>

                <!-- AI Insight Banner -->
                <div class="alert mt-4 d-flex align-items-center"
                     style="background: linear-gradient(135deg,#1877f2,#0056b3); color:#fff; border:none; border-radius:10px;">
                    <i class="fa fa-robot fa-2x me-3" style="margin-right:14px;"></i>
                    <span style="font-size:15px;"><?= htmlspecialchars($insight) ?></span>
                </div>

                <!-- Results -->
                <div class="mt-4">
                    <h3 class="text-center text-uppercase">Recommended Destinations</h3>
                    <div class="row">
                        <?php if (empty($results)): ?>
                            <div class="col-12">
                                <p class="text-center text-muted">No destinations found matching your criteria.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($results as $r):
                                $pkg = $r['pkg'];
                            ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card h-100 shadow-sm rounded-lg package-item">
                                    <div class="position-relative">
                                        <img class="card-img-top"
                                             src="<?= validate_image($r['cover']) ?>"
                                             alt="<?= htmlspecialchars($pkg['title']) ?>"
                                             height="200" style="object-fit:cover;">
                                        <!-- Budget match badge -->
                                        <div class="position-absolute"
                                             style="top:8px; left:8px;">
                                            <span class="badge bg-<?= $r['match_class'] ?>"
                                                  style="font-size:11px; padding:5px 8px;">
                                                <?= $r['match_label'] ?>
                                            </span>
                                        </div>
                                        <!-- Rating badge -->
                                        <?php if ($r['review_count'] > 0): ?>
                                        <div class="position-absolute"
                                             style="top:8px; right:8px;">
                                            <span class="badge bg-primary"
                                                  style="font-size:11px; padding:5px 8px;">
                                                <i class="fa fa-star"></i> <?= $r['avg_rate'] ?>/5
                                            </span>
                                        </div>
                                        <?php endif; ?>
                                        <!-- Duration badge -->
                                        <div class="position-absolute"
                                             style="bottom:8px; right:8px;">
                                            <span class="badge bg-dark"
                                                  style="font-size:11px; padding:5px 8px; opacity:0.85;">
                                                <i class="fa fa-clock"></i> <?= $duration ?> <?= $duration == 1 ? 'day' : 'days' ?>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="card-body">
                                        <h5 class="card-title text-dark fw-bold">
                                            <?= htmlspecialchars($pkg['title']) ?>
                                        </h5>
                                        <p class="card-text text-muted small">
                                            <?= substr($pkg['description'], 0, 100) . '...' ?>
                                        </p>

                                        <!-- Cost breakdown toggle -->
                                        <button class="btn btn-sm btn-outline-secondary w-100 mb-2"
                                                type="button"
                                                data-toggle="collapse"
                                                data-target="#breakdown_<?= $pkg['id'] ?>">
                                            <i class="fa fa-list"></i> Cost Breakdown
                                        </button>
                                        <div class="collapse" id="breakdown_<?= $pkg['id'] ?>">
                                            <ul class="list-group list-group-flush small">
                                                <li class="list-group-item d-flex justify-content-between px-0">
                                                    <span>🏨 Accommodation</span>
                                                    <strong>₱<?= number_format($r['breakdown']['accommodation'], 0) ?></strong>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between px-0">
                                                    <span>🍽️ Food & Drinks</span>
                                                    <strong>₱<?= number_format($r['breakdown']['food'], 0) ?></strong>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between px-0">
                                                    <span>🚌 Transportation</span>
                                                    <strong>₱<?= number_format($r['breakdown']['transportation'], 0) ?></strong>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between px-0">
                                                    <span>🎯 Activities</span>
                                                    <strong>₱<?= number_format($r['breakdown']['activities'], 0) ?></strong>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between px-0">
                                                    <span>🛍️ Souvenirs</span>
                                                    <strong>₱<?= number_format($r['breakdown']['souvenirs'], 0) ?></strong>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>

                                    <div class="card-footer bg-white border-top-0">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div>
                                                <div class="fw-bold text-primary" style="font-size:15px;">
                                                    ₱<?= number_format($r['estimated_total'], 0) ?> total
                                                </div>
                                                <div class="text-muted small">
                                                    ≈ ₱<?= number_format($r['estimated_daily'], 0) ?>/day
                                                </div>
                                            </div>
                                            <a href="./?page=view_package&id=<?= md5($pkg['id']) ?>"
                                               class="btn btn-sm btn-primary">
                                                View Details <i class="fa fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <?php
                    $pdo = null;
                } catch (PDOException $e) {
                    echo '<div class="alert alert-danger mt-4 text-center">Error: '
                        . htmlspecialchars($e->getMessage()) . '</div>';
                }
            endif;
        endif;
        ?>

        <!-- Budgeting Tips -->
        <div class="mt-4">
            <h3 class="text-center text-uppercase">Budgeting Tips and Tricks</h3>
            <div class="row">
                <div class="col-md-8 offset-md-2">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item"><strong>Travel Off-Peak:</strong> Save money by visiting destinations during off-season periods when prices are lower.</li>
                                <li class="list-group-item"><strong>Book in Advance:</strong> Secure flights and accommodations early to lock in lower rates.</li>
                                <li class="list-group-item"><strong>Opt for Local Eats:</strong> Dine at local markets or food stalls instead of tourist-heavy restaurants.</li>
                                <li class="list-group-item"><strong>Use Public Transport:</strong> Explore destinations using public buses or trains.</li>
                                <li class="list-group-item"><strong>Look for Free Activities:</strong> Research free attractions like parks or cultural festivals.</li>
                                <li class="list-group-item"><strong>Bundle Packages:</strong> Choose tour packages that combine accommodations, activities, and meals.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>