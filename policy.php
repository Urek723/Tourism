<section class="page-section" id="budget_finder" style="padding-top:150px;">
    <div class="container">
        <div class="text-center">
            <h2 class="section-heading text-uppercase">Find Tours Within Your Budget</h2>
            <h3 class="section-subheading text-muted">Discover affordable tour packages tailored to your budget range</h3>
        </div>
        <div class="card w-100 shadow">
            <div class="card-body">
                <form action="" method="POST" class="row g-3 justify-content-center">
                    <div class="col-md-3">
                        <label for="min_budget" class="form-label">Minimum Budget (₱):</label>
                        <input type="number" name="min_budget" id="min_budget" min="0" 
                               class="form-control" placeholder="e.g., 2000" required>
                    </div>
                    <div class="col-md-3">
                        <label for="max_budget" class="form-label">Maximum Budget (₱):</label>
                        <input type="number" name="max_budget" id="max_budget" min="0" 
                               class="form-control" placeholder="e.g., 5000" required>
                    </div>
                    <div class="col-md-12 text-center">
                        <button type="submit" class="btn btn-primary">Find Tours</button>
                    </div>
                </form>
            </div>
        </div>


        <!-- Results Section -->
        <?php if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['min_budget']) && isset($_POST['max_budget'])): ?>
            <div class="mt-4">
                <h3 class="text-center text-uppercase">Matching Tours</h3>
                <div class="row">
                    <?php
                    // Database connection
                    $servername = "localhost";
                    $username = "root";
                    $password = "";
                    $dbname = "tourism_db";

                    try {
                        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
                        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                        $min_budget = floatval($_POST['min_budget']);
                        $max_budget = floatval($_POST['max_budget']);

                        // Validate budget inputs
                        if ($min_budget > $max_budget) {
                            echo '<div class="col-12"><p class="text-center text-danger">Minimum budget cannot exceed maximum budget.</p></div>';
                        } else {
                            $sql = "SELECT id, title, tour_location, cost, description, upload_path,
                                    budget_accommodation, budget_food_drinks, budget_transportation,
                                    budget_activities, budget_souvenirs
                                    FROM location
                                    WHERE status = 1";
                            $stmt = $conn->prepare($sql);
                            $stmt->execute();
                            $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

                            $found = false;
                            $budget_fields = ['budget_accommodation', 'budget_food_drinks', 'budget_transportation', 'budget_activities', 'budget_souvenirs'];

                            foreach ($packages as $package) {
                                // Calculate total budget range
                                $budget_total_min = 0;
                                $budget_total_max = 0;

                                foreach ($budget_fields as $field) {
                                    if ($package[$field] && preg_match('/₱([\d,]+)\s*-\s*₱([\d,]+)/', $package[$field], $matches)) {
                                        $budget_total_min += intval(str_replace(",", "", $matches[1]));
                                        $budget_total_max += intval(str_replace(",", "", $matches[2]));
                                    }
                                }

                                if ($budget_total_max >= $min_budget && $budget_total_min <= $max_budget && ($budget_total_min > 0 || $budget_total_max > 0)) {
                                    $found = true;
                                    $budget_total = "₱" . number_format($budget_total_min, 0) . " - ₱" . number_format($budget_total_max, 0);

                                    $cover = '';
                                    if (is_dir(base_app . 'uploads/package_' . $package['id'])) {
                                        $img = scandir(base_app . 'uploads/package_' . $package['id']);
                                        $k = array_search('.', $img);
                                        if ($k !== false) unset($img[$k]);
                                        $k = array_search('..', $img);
                                        if ($k !== false) unset($img[$k]);
                                        $cover = isset($img[2]) ? 'uploads/package_' . $package['id'] . '/' . $img[2] : "";
                                    }

                                    $package['description'] = strip_tags(stripslashes(html_entity_decode($package['description'])));

                                    $stmt = $conn->prepare("SELECT AVG(rate) as avg_rate, COUNT(*) as review_count FROM rate_review WHERE package_id = :id");
                                    $stmt->bindValue(':id', $package['id']);
                                    $stmt->execute();
                                    $rating = $stmt->fetch(PDO::FETCH_ASSOC);
                                    $review_count = $rating['review_count'];
                                    $rate = $rating['avg_rate'] ? number_format($rating['avg_rate'], 0) : 0;

                                    if (!function_exists('validate_image')) {
                                        function validate_image($path) {
                                            return !empty($path) && file_exists(base_app . $path) ? base_url . $path : base_url . 'dist/img/no-image-available.png';
                                        }
                                    }
                                    ?>
                                    <div class="col-md-6 col-lg-4 mb-4">
                                        <div class="card h-100 shadow-sm rounded-lg package-item">
                                            <div class="position-relative">
                                                <img class="card-img-top" src="<?php echo validate_image($cover); ?>" alt="<?php echo htmlspecialchars($package['title']); ?>" height="200rem" style="object-fit:cover">
                                                <?php if ($review_count > 0): ?>
                                                    <div class="position-absolute top-0 end-0 bg-primary text-dark px-2 py-1 m-2 rounded">
                                                        <small><i class="fa fa-star"></i> <?php echo $rate; ?>/5</small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="card-body">
                                                <h5 class="card-title text-dark fw-bold"><?php echo htmlspecialchars($package['title']); ?></h5>
                                                <p class="card-text text-muted small"><?php echo substr($package['description'], 0, 100) . '...'; ?></p>
                                            </div>
                                            <div class="card-footer bg-white border-top-0 d-flex justify-content-between align-items-center">
                                                <div class="me-5 fw-bold <?php echo isset($package['cost']) && strtolower(trim($package['cost'])) == 'free entry' ? 'text-success' : 'text-primary'; ?>">
                                                    <?php echo htmlspecialchars($budget_total); ?>
                                                </div>
                                                <a href="./?page=view_package&id=<?php echo md5($package['id']); ?>" class="btn btn-sm btn-primary">View Details <i class="fa fa-arrow-right"></i></a>
                                            </div>
                                        </div>
                                    </div>
                                    <?php
                                }
                            }

                            if (!$found) {
                                echo '<div class="col-12"><p class="text-center text-muted">No tours found within your budget range.</p></div>';
                            }
                        }

                        $conn = null;
                    } catch (PDOException $e) {
                        echo '<div class="col-12"><p class="text-center text-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</p></div>';
                    }
                    ?>
                    
                </div>
   

            </div>
        <?php endif; ?>
                             <!-- Budgeting Tips and Tricks Section -->
                             <div class="mt-4">
            <h3 class="text-center text-uppercase">Budgeting Tips and Tricks</h3>
            <div class="row">
                <div class="col-md-8 offset-md-2">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <strong>Travel Off-Peak:</strong> Save money by visiting destinations during off-season periods when prices for accommodations and activities are lower.
                                </li>
                                <li class="list-group-item">
                                    <strong>Book in Advance:</strong> Secure flights and accommodations early to lock in lower rates and avoid last-minute price surges.
                                </li>
                                <li class="list-group-item">
                                    <strong>Opt for Local Eats:</strong> Dine at local markets or food stalls instead of tourist-heavy restaurants to enjoy authentic cuisine at a fraction of the cost.
                                </li>
                                <li class="list-group-item">
                                    <strong>Use Public Transport:</strong> Explore destinations using public buses or trains, which are often cheaper than taxis or private transfers.
                                </li>
                                <li class="list-group-item">
                                    <strong>Look for Free Activities:</strong> Research free attractions like parks, museums with free entry days, or cultural festivals to maximize your experience without extra costs.
                                </li>
                                <li class="list-group-item">
                                    <strong>Bundle Packages:</strong> Choose tour packages that combine accommodations, activities, and meals for better value and convenience.
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>