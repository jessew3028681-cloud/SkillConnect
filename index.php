<?php
// index.php - SkillsConnect Ghana Homepage
session_start();

// Database Connection
require_once 'db.php';

// Fetch dynamic counts for statistics banner
try {
    // Total Artisans
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'artisan' AND is_approved = 1");
    $stmt->execute();
    $total_artisans = $stmt->fetchColumn();

    // Total Services (sum of approved artisans who have listed a category)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'artisan' AND trade_category_id IS NOT NULL AND is_approved = 1");
    $stmt->execute();
    $total_services = $stmt->fetchColumn();

    // Total Reviews
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reviews");
    $stmt->execute();
    $total_reviews = $stmt->fetchColumn();

    // Total Regions Covered
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT region) FROM users WHERE is_approved = 1");
    $stmt->execute();
    $total_regions = $stmt->fetchColumn();

    // Fetch Trade Categories for Category Cards and Search Dropdown
    $stmt = $pdo->prepare("SELECT * FROM categories LIMIT 6");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch all categories for search select
    $stmt_all_cats = $pdo->prepare("SELECT * FROM categories ORDER BY name ASC");
    $stmt_all_cats->execute();
    $all_categories = $stmt_all_cats->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Fallbacks in case database connection fails during static previewing
    $total_artisans = 0;
    $total_services = 0;
    $total_reviews = 0;
    $total_regions = 0;
    $categories = [];
    $all_categories = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<?php
$page_title = "SkillsConnect Ghana - Find Trusted Skilled Artisans Near You";
require_once 'includes/header.php';
?>

    <?php require_once 'includes/navbar.php'; ?>

    <!-- Section 1: Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-7 mb-5 mb-lg-0">
                    <h1 class="hero-title fade-in">Find Trusted Skilled Artisans Near You</h1>
                    <p class="hero-subtitle fade-in">Connect with verified plumbers, electricians, carpenters, and more across Ghana</p>
                </div>
                <div class="col-lg-5">
                    <div class="search-box-container fade-in">
                        <h4 class="text-white mb-3">Quick Search</h4>
                        <form action="browse.php" method="GET">
                            <div class="mb-3">
                                <label class="form-label text-white-50">What service do you need?</label>
                                <select name="category_id" class="form-select" id="searchCategory">
                                    <option value="">All Trade Categories...</option>
                                    <?php if (!empty($all_categories)): ?>
                                        <?php foreach ($all_categories as $cat): ?>
                                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="">No categories available</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-white-50">Location</label>
                                <input type="text" name="location" class="form-control" placeholder="Enter region or district e.g. Accra, Kumasi" id="searchLocation">
                            </div>
                            <button type="submit" class="btn btn-register w-full w-100 mt-2 py-2">
                                <i class="fa-solid fa-magnifying-glass me-2"></i> Search Artisans
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 2: How It Works -->
    <section class="py-5" id="how-it-works">
        <div class="container py-4">
            <div class="text-center mb-5">
                <h2 class="section-title">How It Works</h2>
                <p class="text-muted">Get your job done in 3 simple steps</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-tile text-center">
                        <div class="feature-icon-box">
                            <i class="fa-solid fa-magnifying-glass-location"></i>
                        </div>
                        <h5 class="mb-3">Browse Artisans</h5>
                        <p class="text-muted mb-0">Browse verified artisans by trade and location across all 16 regions of Ghana.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-tile text-center">
                        <div class="feature-icon-box">
                            <i class="fa-solid fa-user-check"></i>
                        </div>
                        <h5 class="mb-3">Contact Providers</h5>
                        <p class="text-muted mb-0">View profiles, read genuine customer reviews, and send enquiries directly to providers.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-tile text-center">
                        <div class="feature-icon-box">
                            <i class="fa-solid fa-star"></i>
                        </div>
                        <h5 class="mb-3">Rate Experience</h5>
                        <p class="text-muted mb-0">Rate your experience and write reviews to help other customers find reliable talent.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 3: Browse by Category -->
    <section class="bg-light py-5">
        <div class="container py-4">
            <div class="text-center mb-5">
                <h2>Browse by Category</h2>
                <p class="text-muted">Select a trade to find skilled professionals in your area</p>
            </div>
            <div class="row g-4 justify-content-center">
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $cat): ?>
                        <div class="col-6 col-md-4 col-lg-2">
                            <a href="browse.php?category_id=<?php echo $cat['id']; ?>" class="category-card" id="category-card-<?php echo $cat['id']; ?>">
                                <div class="category-icon-wrapper">
                                    <i class="<?php echo htmlspecialchars($cat['icon']); ?>"></i>
                                </div>
                                <h6 class="category-title"><?php echo htmlspecialchars($cat['name']); ?></h6>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <div class="empty-state">
                            <i class="fa-solid fa-tags empty-state-icon"></i>
                            <p class="text-muted">No categories in this category yet</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Section 4: Why SkillsConnect? -->
    <section class="py-5" id="about-us">
        <div class="container py-4">
            <div class="text-center mb-5">
                <h2>Why SkillsConnect?</h2>
                <p class="text-muted">Designed specifically to connect trustworthy Ghanaian artisans with local clients</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="feature-tile d-flex align-items-start gap-3">
                        <div class="feature-icon-box fs-2 mt-1">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <div>
                            <h5>Verified Profiles</h5>
                            <p class="text-muted mb-0">We verify the identity, skills, and certifications of our service providers to ensure the highest standards.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="feature-tile d-flex align-items-start gap-3">
                        <div class="feature-icon-box fs-2 mt-1">
                            <i class="fa-solid fa-map-location-dot"></i>
                        </div>
                        <div>
                            <h5>Location-Based Search</h5>
                            <p class="text-muted mb-0">Find tradespeople in your immediate district, saving time and transportation costs.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="feature-tile d-flex align-items-start gap-3">
                        <div class="feature-icon-box fs-2 mt-1">
                            <i class="fa-solid fa-comments"></i>
                        </div>
                        <div>
                            <h5>Customer Reviews</h5>
                            <p class="text-muted mb-0">Read transparent feedback from real clients who have hired and worked with these artisans.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="feature-tile d-flex align-items-start gap-3">
                        <div class="feature-icon-box fs-2 mt-1">
                            <i class="fa-solid fa-envelope-open-text"></i>
                        </div>
                        <div>
                            <h5>Direct Messaging</h5>
                            <p class="text-muted mb-0">Send enquiries directly to the service providers inbox with full tracking and replies.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 5: Platform Statistics Banner -->
    <section class="stats-banner text-center">
        <div class="container">
            <div class="row g-4">
                <div class="col-6 col-md-3">
                    <div class="stat-number" id="stat-artisans"><?php echo number_format($total_artisans); ?></div>
                    <div class="stat-label">Total Artisans</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-number" id="stat-services"><?php echo number_format($total_services); ?></div>
                    <div class="stat-label">Services Listed</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-number" id="stat-reviews"><?php echo number_format($total_reviews); ?></div>
                    <div class="stat-label">Total Reviews</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-number" id="stat-regions"><?php echo number_format($total_regions); ?></div>
                    <div class="stat-label">Regions Covered</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 6: Call to Action -->
    <section class="cta-section text-center">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <h2 class="text-white mb-3">Are You a Skilled Artisan?</h2>
                    <p class="text-white-50 mb-4 fs-5">Join SkillsConnect Ghana today to showcase your craft, win more clients, and grow your service business.</p>
                    <a href="register.php" class="btn btn-outline-light btn-lg px-4" id="cta-register-btn">Register as a Service Provider</a>
                </div>
            </div>
        </div>
    </section>

    <?php require_once 'includes/footer.php'; ?>
