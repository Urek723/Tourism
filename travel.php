<?php
// Database connection (adjust as per your setup)
$conn = new mysqli("localhost", "root", "", "tourism_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch location data based on ID (passed via GET, e.g., ?id=1)
$location_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$query = "SELECT * FROM location WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $location_id);
$stmt->execute();
$result = $stmt->get_result();
$location = $result->fetch_assoc();

if (!$location) {
    die("Location not found.");
}

// Function to calculate mid-range and luxury costs
function calculateCostRange($budget_range, $multiplier) {
    if (!$budget_range || !preg_match('/₱([\d,]+)\s*-\s*₱([\d,]+)/', $budget_range, $matches)) {
        return "N/A";
    }
    $min = intval(str_replace(",", "", $matches[1])) * $multiplier;
    $max = intval(str_replace(",", "", $matches[2])) * $multiplier;
    return "₱" . number_format($min, 0) . " - ₱" . number_format($max, 0);
}

// Calculate total budget range
$budget_total_min = 0;
$budget_total_max = 0;
$budget_fields = ['budget_accommodation', 'budget_food_drinks', 'budget_transportation', 'budget_activities', 'budget_souvenirs'];
foreach ($budget_fields as $field) {
    if ($location[$field] && preg_match('/₱([\d,]+)\s*-\s*₱([\d,]+)/', $location[$field], $matches)) {
        $budget_total_min += intval(str_replace(",", "", $matches[1]));
        $budget_total_max += intval(str_replace(",", "", $matches[2]));
    }
}
$budget_total = "₱" . number_format($budget_total_min, 0) . " - ₱" . number_format($budget_total_max, 0);

// Multipliers for mid-range and luxury
$midrange_multiplier = 1.8;
$luxury_multiplier = 3.2;
?>

<div class="tab-pane fade" id="expenses" role="tabpanel" aria-labelledby="expenses-tab">
    <div class="expenses">
        <!-- Travel Estimator Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h3 class="mb-0"><i class="fas fa-calculator me-2"></i><?php echo htmlspecialchars($location['title']); ?> Travel Cost Estimator</h3>
                        <p class="mb-0 mt-2">Plan your budget for an amazing <?php echo htmlspecialchars($location['tour_location']); ?> adventure</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Budget Categories -->
        <div class="row">
            <!-- Budget Travel -->
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100 border-success">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-wallet me-2"></i>Budget Travel</h5>
                        <small>Basic comfort, great value</small>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <h3 class="text-success"><?php echo htmlspecialchars($budget_total); ?></h3>
                            <p class="text-muted">per person / 2 days</p>
                        </div>
                        <div class="expense-breakdown">
                            <div class="expense-item d-flex justify-content-between mb-2">
                                <span><i class="fas fa-bed text-success me-2"></i>Accommodation</span>
                                <span><?php echo htmlspecialchars($location['budget_accommodation'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="expense-item d-flex justify-content-between mb-2">
                                <span><i class="fas fa-utensils text-success me-2"></i>Food & Drinks</span>
                                <span><?php echo htmlspecialchars($location['budget_food_drinks'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="expense-item d-flex justify-content-between mb-2">
                                <span><i class="fas fa-bus text-success me-2"></i>Transportation</span>
                                <span><?php echo htmlspecialchars($location['budget_transportation'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="expense-item d-flex justify-content-between mb-2">
                                <span><i class="fas fa-ticket-alt text-success me-2"></i>Activities</span>
                                <span><?php echo htmlspecialchars($location['budget_activities'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="expense-item d-flex justify-content-between">
                                <span><i class="fas fa-shopping-bag text-success me-2"></i>Souvenirs</span>
                                <span><?php echo htmlspecialchars($location['budget_souvenirs'] ?? 'N/A'); ?></span>
                            </div>
                        </div>
                        <div class="mt-3">
                            <small class="text-muted">
                                <strong>Includes:</strong> Basic inn, local eateries, public transport, boat tour, cultural experience
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mid-Range Travel -->
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100 border-warning">
                    <div class="card-header bg-warning text-white">
                        <h5 class="mb-0"><i class="fas fa-star me-2"></i>Mid-Range Travel</h5>
                        <small>Comfort meets adventure</small>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <h3 class="text-warning"><?php echo calculateCostRange($budget_total, $midrange_multiplier); ?></h3>
                            <p class="text-muted">per person / 2 days</p>
                        </div>
                        <div class="expense-breakdown">
                            <div class="expense-item d-flex justify-content-between mb-2">
                                <span><i class="fas fa-bed text-warning me-2"></i>Accommodation</span>
                                <span><?php echo calculateCostRange($location['budget_accommodation'], $midrange_multiplier); ?></span>
                            </div>
                            <div class="expense-item d-flex justify-content-between mb-2">
                                <span><i class="fas fa-utensils text-warning me-2"></i>Food & Drinks</span>
                                <span><?php echo calculateCostRange($location['budget_food_drinks'], $midrange_multiplier); ?></span>
                            </div>
                            <div class="expense-item d-flex justify-content-between mb-2">
                                <span><i class="fas fa-car text-warning me-2"></i>Transportation</span>
                                <span><?php echo calculateCostRange($location['budget_transportation'], $midrange_multiplier); ?></span>
                            </div>
                            <div class="expense-item d-flex justify-content-between mb-2">
                                <span><i class="fas fa-parachute-box text-warning me-2"></i>Activities</span>
                                <span><?php echo calculateCostRange($location['budget_activities'], $midrange_multiplier); ?></span>
                            </div>
                            <div class="expense-item d-flex justify-content-between">
                                <span><i class="fas fa-gift text-warning me-2"></i>Souvenirs</span>
                                <span><?php echo calculateCostRange($location['budget_souvenirs'], $midrange_multiplier); ?></span>
                            </div>
                        </div>
                        <div class="mt-3">
                            <small class="text-muted">
                                <strong>Includes:</strong> Lake view lodge, floating restaurant, private transport, zipline, cultural tour, T'nalak shopping
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Luxury Travel -->
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100 border-danger">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><i class="fas fa-crown me-2"></i>Luxury Travel</h5>
                        <small>Premium experience</small>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <h3 class="text-danger"><?php echo calculateCostRange($budget_total, $luxury_multiplier); ?></h3>
                            <p class="text-muted">per person / 2 days</p>
                        </div>
                        <div class="expense-breakdown">
                            <div class="expense-item d-flex justify-content-between mb-2">
                                <span><i class="fas fa-hotel text-danger me-2"></i>Accommodation</span>
                                <span><?php echo calculateCostRange($location['budget_accommodation'], $luxury_multiplier); ?></span>
                            </div>
                            <div class="expense-item d-flex justify-content-between mb-2">
                                <span><i class="fas fa-concierge-bell text-danger me-2"></i>Food & Drinks</span>
                                <span><?php echo calculateCostRange($location['budget_food_drinks'], $luxury_multiplier); ?></span>
                            </div>
                            <div class="expense-item d-flex justify-content-between mb-2">
                                <span><i class="fas fa-car-side text-danger me-2"></i>Transportation</span>
                                <span><?php echo calculateCostRange($location['budget_transportation'], $luxury_multiplier); ?></span>
                            </div>
                            <div class="expense-item d-flex justify-content-between mb-2">
                                <span><i class="fas fa-helicopter text-danger me-2"></i>Premium Activities</span>
                                <span><?php echo calculateCostRange($location['budget_activities'], $luxury_multiplier); ?></span>
                            </div>
                            <div class="expense-item d-flex justify-content-between">
                                <span><i class="fas fa-gem text-danger me-2"></i>Premium Shopping</span>
                                <span><?php echo calculateCostRange($location['budget_souvenirs'], $luxury_multiplier); ?></span>
                            </div>
                        </div>
                        <div class="mt-3">
                            <small class="text-muted">
                                <strong>Includes:</strong> Premium resort, fine dining, private vehicle, all activities, guided tours, premium T'boli crafts
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Activity-Specific Costs -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-list-ul me-2"></i>Individual Activity Costs</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="activity-cost-item d-flex justify-content-between py-2 border-bottom">
                                    <span><i class="fas fa-ship text-primary me-2"></i>Lake Sebu Boat Tour</span>
                                    <span class="fw-bold">₱150 - ₱300</span>
                                </div>
                                <div class="activity-cost-item d-flex justify-content-between py-2 border-bottom">
                                    <span><i class="fas fa-parachute-box text-primary me-2"></i>Seven Falls Zipline</span>
                                    <span class="fw-bold">₱800 - ₱1,200</span>
                                </div>
                                <div class="activity-cost-item d-flex justify-content-between py-2 border-bottom">
                                    <span><i class="fas fa-users text-primary me-2"></i>T'boli Cultural Tour</span>
                                    <span class="fw-bold">₱200 - ₱500</span>
                                </div>
                                <div class="activity-cost-item d-flex justify-content-between py-2 border-bottom">
                                    <span><i class="fas fa-hiking text-primary me-2"></i>Hiking Guide</span>
                                    <span class="fw-bold">₱300 - ₱600</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="activity-cost-item d-flex justify-content-between py-2 border-bottom">
                                    <span><i class="fas fa-camera text-primary me-2"></i>Photography Tour</span>
                                    <span class="fw-bold">₱250 - ₱400</span>
                                </div>
                                <div class="activity-cost-item d-flex justify-content-between py-2 border-bottom">
                                    <span><i class="fas fa-seedling text-primary me-2"></i>Strawberry Farm Visit</span>
                                    <span class="fw-bold">₱100 - ₱200</span>
                                </div>
                                <div class="activity-cost-item d-flex justify-content-between py-2 border-bottom">
                                    <span><i class="fas fa-hot-tub text-primary me-2"></i>Hot Springs</span>
                                    <span class="fw-bold">₱50 - ₱150</span>
                                </div>
                                <div class="activity-cost-item d-flex justify-content-between py-2">
                                    <span><i class="fas fa-fish text-primary me-2"></i>Floating Restaurant</span>
                                    <span class="fw-bold">₱300 - ₱800</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Money-Saving Tips -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card bg-light">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-lightbulb me-2"></i>Money-Saving Tips for <?php echo htmlspecialchars($location['tour_location']); ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <ul class="list-unstyled">
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Visit during weekdays for lower accommodation rates</li>
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Book activities as a group for discounts</li>
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Try local eateries instead of tourist restaurants</li>
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Use public transportation (habal-habal) for short distances</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <ul class="list-unstyled">
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Bring your own water bottle and snacks</li>
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Negotiate prices at local markets</li>
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Stay in homestays for cultural immersion and savings</li>
                                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Combine activities in the same area to save on transport</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Important Notes -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="alert alert-info">
                    <h6><i class="fas fa-info-circle me-2"></i>Important Notes:</h6>
                    <ul class="mb-0">
                        <li>All prices are estimates and may vary depending on season, availability, and current rates</li>
                        <li>Prices are in Philippine Peso (₱) and exclude airfare to General Santos City</li>
                        <li>Consider bringing extra cash as ATM access may be limited in some areas</li>
                        <li>Group bookings and longer stays may qualify for additional discounts</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$stmt->close();
$conn->close();
?>