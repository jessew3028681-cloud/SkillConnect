<?php
// browse.php - SkillsConnect Ghana Browse and Search Results Page
session_start();
require_once 'db.php';

// Pagination variables
$limit = 6;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter and Search parameters
$search_location = isset($_GET['location']) ? trim($_GET['location']) : '';
$search_category_id = isset($_GET['category_id']) && is_numeric($_GET['category_id']) ? (int)$_GET['category_id'] : null;

// Multi-select categories from sidebar
$selected_categories = isset($_GET['categories']) && is_array($_GET['categories']) ? array_map('intval', $_GET['categories']) : [];
if ($search_category_id && !in_array($search_category_id, $selected_categories)) {
    $selected_categories[] = $search_category_id;
}

$selected_region = isset($_GET['region']) ? trim($_GET['region']) : '';
$selected_rating = isset($_GET['rating']) && is_numeric($_GET['rating']) ? (int)$_GET['rating'] : 0;
$sort_by = isset($_GET['sort_by']) ? trim($_GET['sort_by']) : 'relevance';

// 1. Fetch all categories for filter checkboxes
try {
    $stmt = $pdo->prepare("SELECT * FROM categories ORDER BY name ASC");
    $stmt->execute();
    $all_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $all_categories = [];
}

// 16 Regions of Ghana
$regions = [
    'Greater Accra', 'Ashanti', 'Western', 'Eastern', 'Central', 
    'Northern', 'Volta', 'Upper East', 'Upper West', 'Bono', 
    'Bono East', 'Ahafo', 'Oti', 'North East', 'Savannah', 'Western North'
];

// 2. Build Dynamic SQL Query for Artisans
$query = "SELECT u.*, c.name AS category_name, 
                 COALESCE(AVG(r.rating), 0) AS average_rating, 
                 COUNT(r.id) AS review_count
          FROM users u
          LEFT JOIN categories c ON u.trade_category_id = c.id
          LEFT JOIN reviews r ON u.id = r.artisan_id
          WHERE u.role = 'artisan' AND u.is_approved = 1";

$params = [];

// Apply location filter
if ($search_location !== '') {
    $query .= " AND (u.region LIKE ? OR u.district LIKE ?)";
    $params[] = '%' . $search_location . '%';
    $params[] = '%' . $search_location . '%';
}

// Apply selected categories filter
if (!empty($selected_categories)) {
    $placeholders = implode(',', array_fill(0, count($selected_categories), '?'));
    $query .= " AND u.trade_category_id IN ($placeholders)";
    foreach ($selected_categories as $cat_id) {
        $params[] = $cat_id;
    }
}

// Apply selected region filter
if ($selected_region !== '') {
    $query .= " AND u.region = ?";
    $params[] = $selected_region;
}

$query .= " GROUP BY u.id";

// Apply rating filter (HAVING is used since average_rating is an aggregate function)
if ($selected_rating > 0) {
    $query .= " HAVING average_rating >= ?";
    $params[] = $selected_rating;
}

// Sorting
if ($sort_by === 'highest_rated') {
    $query .= " ORDER BY average_rating DESC";
} elseif ($sort_by === 'newest') {
    $query .= " ORDER BY u.id DESC";
} else {
    // Relevance / default: highest rating + views
    $query .= " ORDER BY average_rating DESC, u.profile_views DESC";
}

// For pagination, fetch total count first by running query without limits
try {
    $count_stmt = $pdo->prepare($query);
    $count_stmt->execute($params);
    $total_results = count($count_stmt->fetchAll());
    $total_pages = ceil($total_results / $limit);
} catch (PDOException $e) {
    $total_results = 0;
    $total_pages = 0;
}

// Append LIMIT and OFFSET to get paginated results
$query .= " LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

try {
    $stmt = $pdo->prepare($query);
    // Explicitly bind param values as integer for limits in sqlite / mysql if strict
    $param_index = 1;
    foreach ($params as $param) {
        $stmt->bindValue($param_index++, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->execute();
    $artisans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $artisans = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<?php
$page_title = "Browse Skilled Artisans - SkillsConnect Ghana";
$body_class = "bg-light";
require_once 'includes/header.php';
?>

    <?php require_once 'includes/navbar.php'; ?>

    <div class="container py-4">
        <!-- Search bar pre-filled at top of results -->
        <div class="row mb-4">
            <div class="col-12">
                <form action="browse.php" method="GET" class="card p-3 shadow-sm" id="search-bar-form">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-briefcase"></i></span>
                                <select name="category_id" class="form-select border-start-0 ps-0" id="topCategorySelect">
                                    <option value="">All Services...</option>
                                    <?php foreach ($all_categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo $search_category_id === (int)$cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-location-dot"></i></span>
                                <input type="text" name="location" class="form-control border-start-0 ps-0" placeholder="Enter Region or District" value="<?php echo htmlspecialchars($search_location); ?>" id="topLocationInput">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-register w-100 py-2" id="search-filter-submit"><i class="fa-solid fa-magnifying-glass me-2"></i> Find</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="row">
            <!-- Sidebar Filters -->
            <div class="col-lg-3 mb-4">
                <form action="browse.php" method="GET" id="sidebar-filters-form">
                    <!-- Preserve top search bar state in form submission -->
                    <input type="hidden" name="location" value="<?php echo htmlspecialchars($search_location); ?>">
                    <input type="hidden" name="category_id" value="<?php echo htmlspecialchars($search_category_id); ?>">

                    <div class="card shadow-sm p-4" id="filter-panel">
                        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                            <h5 class="mb-0 text-dark"><i class="fa-solid fa-sliders me-2 text-primary"></i>Filters</h5>
                            <a href="browse.php" class="text-danger small fw-semibold" id="clear-filters-link"><i class="fa-solid fa-rotate-left me-1"></i>Clear All</a>
                        </div>

                        <!-- Trade Categories -->
                        <div class="mb-4">
                            <h6 class="fw-bold text-primary mb-3">Trade Categories</h6>
                            <div style="max-height: 200px; overflow-y: auto;" class="pe-2">
                                <?php foreach ($all_categories as $cat): ?>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input filter-category-checkbox" type="checkbox" name="categories[]" value="<?php echo $cat['id']; ?>" id="cat_<?php echo $cat['id']; ?>" <?php echo in_array((int)$cat['id'], $selected_categories) ? 'checked' : ''; ?>>
                                        <label class="form-check-label text-muted small" for="cat_<?php echo $cat['id']; ?>">
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Regions Select -->
                        <div class="mb-4 border-top pt-3">
                            <h6 class="fw-bold text-primary mb-3">Region</h6>
                            <select name="region" class="form-select form-select-sm" id="sidebar-region-select">
                                <option value="">Any Region...</option>
                                <?php foreach ($regions as $reg): ?>
                                    <option value="<?php echo $reg; ?>" <?php echo $selected_region === $reg ? 'selected' : ''; ?>><?php echo $reg; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Star Rating Radio Group -->
                        <div class="mb-4 border-top pt-3">
                            <h6 class="fw-bold text-primary mb-3">Rating</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="rating" value="0" id="rate_any" <?php echo $selected_rating === 0 ? 'checked' : ''; ?>>
                                <label class="form-check-label text-muted small" for="rate_any">Any Rating</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="rating" value="3" id="rate_3" <?php echo $selected_rating === 3 ? 'checked' : ''; ?>>
                                <label class="form-check-label text-muted small" for="rate_3">
                                    3+ Stars <span class="text-warning"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></span>
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="rating" value="4" id="rate_4" <?php echo $selected_rating === 4 ? 'checked' : ''; ?>>
                                <label class="form-check-label text-muted small" for="rate_4">
                                    4+ Stars <span class="text-warning"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></span>
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="rating" value="5" id="rate_5" <?php echo $selected_rating === 5 ? 'checked' : ''; ?>>
                                <label class="form-check-label text-muted small" for="rate_5">
                                    5 Stars Only <span class="text-warning"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></span>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-register w-100 py-2 mt-2 btn-sm" id="btn-apply-filters"><i class="fa-solid fa-filter me-2"></i>Apply Filters</button>
                    </div>
                </form>
            </div>

            <!-- Results Grid Area -->
            <div class="col-lg-9">
                <div class="d-flex justify-content-between align-items-center mb-3 bg-white p-3 rounded shadow-sm">
                    <div class="text-muted small">
                        Showing <strong><?php echo min($limit, $total_results); ?></strong> of <strong><?php echo $total_results; ?></strong> verified artisans
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <label class="text-muted small text-nowrap mb-0 d-none d-sm-block">Sort By:</label>
                        <!-- Keep filters on sort change -->
                        <select class="form-select form-select-sm" style="width: 160px;" id="sortSelect" onchange="location = this.value;">
                            <?php
                            $base_url = 'browse.php?' . http_build_query(array_diff_key($_GET, ['sort_by' => '']));
                            ?>
                            <option value="<?php echo $base_url . '&sort_by=relevance'; ?>" <?php echo $sort_by === 'relevance' ? 'selected' : ''; ?>>Relevance</option>
                            <option value="<?php echo $base_url . '&sort_by=highest_rated'; ?>" <?php echo $sort_by === 'highest_rated' ? 'selected' : ''; ?>>Highest Rated</option>
                            <option value="<?php echo $base_url . '&sort_by=newest'; ?>" <?php echo $sort_by === 'newest' ? 'selected' : ''; ?>>Newest</option>
                        </select>
                    </div>
                </div>

                <div class="row g-4" id="artisans-results-grid">
                    <?php if (!empty($artisans)): ?>
                        <?php foreach ($artisans as $art): ?>
                            <?php
                            // Format rating
                            $avg_rate = round((float)$art['average_rating'], 1);
                            $full_stars = floor($avg_rate);
                            $has_half = ($avg_rate - $full_stars) >= 0.5 ? true : false;
                            
                            // Initials for avatar
                            $words = explode(" ", $art['full_name']);
                            $initials = "";
                            foreach ($words as $w) {
                                $initials .= strtoupper(substr($w, 0, 1));
                            }
                            $initials = substr($initials, 0, 2);
                            ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="artisan-card" id="artisan-card-<?php echo $art['id']; ?>">
                                    <div class="artisan-card-header">
                                        <?php if (!empty($art['profile_photo'])): ?>
                                            <img src="<?php echo htmlspecialchars($art['profile_photo']); ?>" alt="<?php echo htmlspecialchars($art['full_name']); ?>" class="artisan-photo">
                                        <?php else: ?>
                                            <div class="artisan-initials-avatar">
                                                <?php echo htmlspecialchars($initials); ?>
                                            </div>
                                        <?php endif; ?>
                                        <span class="artisan-badge"><?php echo htmlspecialchars($art['category_name'] ?? 'Artisan'); ?></span>
                                    </div>
                                    <div class="artisan-card-body">
                                        <h5 class="artisan-name"><?php echo htmlspecialchars($art['full_name']); ?></h5>
                                        
                                        <!-- Dynamic Rating -->
                                        <div class="artisan-rating-box">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?php if ($i <= $full_stars): ?>
                                                    <i class="fa-solid fa-star star-filled"></i>
                                                <?php elseif ($i == $full_stars + 1 && $has_half): ?>
                                                    <i class="fa-solid fa-star-half-stroke star-filled"></i>
                                                <?php else: ?>
                                                    <i class="fa-regular fa-star star-empty"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                            <span class="text-muted small ms-1">(<?php echo $art['review_count']; ?>)</span>
                                        </div>

                                        <div class="artisan-location">
                                            <i class="fa-solid fa-location-dot text-primary"></i> 
                                            <?php echo htmlspecialchars($art['district'] . ', ' . $art['region']); ?>
                                        </div>

                                        <p class="artisan-bio-truncated mb-3">
                                            <?php echo htmlspecialchars($art['bio'] ?? 'No bio provided.'); ?>
                                        </p>
                                    </div>
                                    <div class="artisan-card-footer">
                                        <a href="profile.php?id=<?php echo $art['id']; ?>" class="btn btn-outline-success w-100 py-2 fw-semibold" id="view-profile-btn-<?php echo $art['id']; ?>">
                                            <i class="fa-solid fa-user me-2"></i> View Profile
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Empty State message centered -->
                        <div class="col-12">
                            <div class="empty-state">
                                <i class="fa-solid fa-users-slash empty-state-icon text-muted"></i>
                                <h4>No artisans found</h4>
                                <p class="text-muted">Try adjusting your filters or search keywords to find service providers.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination Section -->
                <?php if ($total_pages > 1): ?>
                    <nav class="mt-5" aria-label="Artisan pagination">
                        <ul class="pagination justify-content-center" id="pagination-list">
                            <?php
                            $get_params = $_GET;
                            ?>
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <?php $get_params['page'] = $page - 1; ?>
                                <a class="page-link" href="browse.php?<?php echo http_build_query($get_params); ?>"><i class="fa-solid fa-chevron-left"></i> Previous</a>
                            </li>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <?php $get_params['page'] = $i; ?>
                                <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                                    <a class="page-link" href="browse.php?<?php echo http_build_query($get_params); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <?php $get_params['page'] = $page + 1; ?>
                                <a class="page-link" href="browse.php?<?php echo http_build_query($get_params); ?>">Next <i class="fa-solid fa-chevron-right"></i></a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php require_once 'includes/footer.php'; ?>
