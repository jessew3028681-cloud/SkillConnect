<?php
// dashboard/customer/saved_artisans.php - Customer Saved Artisans
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    $_SESSION['error'] = "Access denied.";
    header("Location: ../../login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];

try {
    // Fetch Saved Artisans
    $stmt = $pdo->prepare("SELECT s.id AS save_id, u.*, c.name AS category_name,
                                  COALESCE(AVG(r.rating), 0) AS average_rating,
                                  COUNT(r.id) AS review_count
                           FROM saved_artisans s
                           JOIN users u ON s.artisan_id = u.id
                           LEFT JOIN categories c ON u.trade_category_id = c.id
                           LEFT JOIN reviews r ON u.id = r.artisan_id
                           WHERE s.customer_id = ?
                           GROUP BY u.id");
    $stmt->execute([$customer_id]);
    $saved_artisans = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saved Artisans - SkillsConnect Ghana</title>
    <!-- Bootstrap 5.3 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 CDN -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom Style -->
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>

    <div class="dashboard-wrapper">
        <!-- Sidebar Navigation -->
        <aside class="dashboard-sidebar">
            <div class="dashboard-sidebar-header">
                <a class="navbar-brand text-white fw-bold d-flex align-items-center gap-2 fs-4" href="../../index.php">
                    <i class="fa-solid fa-screwdriver-wrench text-warning"></i> SkillsConnect
                </a>
            </div>
            <ul class="dashboard-sidebar-menu">
                <li><a href="index.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a></li>
                <li><a href="../../browse.php"><i class="fa-solid fa-users"></i> Browse Artisans</a></li>
                <li><a href="my_enquiries.php"><i class="fa-solid fa-envelope"></i> My Enquiries</a></li>
                <li class="active"><a href="saved_artisans.php"><i class="fa-solid fa-bookmark"></i> Saved Artisans</a></li>
                <li><a href="my_reviews.php"><i class="fa-solid fa-star"></i> My Reviews</a></li>
                <li><a href="profile_settings.php"><i class="fa-solid fa-user-gear"></i> Profile Settings</a></li>
                <li class="mt-5 border-top border-secondary pt-3">
                    <a href="../../auth/logout.php" class="text-white-50"><i class="fa-solid fa-right-from-bracket text-danger"></i> Logout</a>
                </li>
            </ul>
        </aside>

        <!-- Main Content -->
        <div class="dashboard-content-area">
            <header class="dashboard-topbar">
                <h4 class="mb-0 text-primary">Saved Artisans</h4>
                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                    <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                </div>
            </header>

            <div class="dashboard-body">
                <div class="card p-4 shadow-sm border-0 bg-transparent">
                    <h5 class="mb-4 text-primary fw-bold"><i class="fa-solid fa-bookmark me-2"></i>My Bookmarked Artisans</h5>

                    <div class="row g-4" id="saved-artisans-grid">
                        <?php if (!empty($saved_artisans)): ?>
                            <?php foreach ($saved_artisans as $art): ?>
                                <?php
                                $avg_rate = round((float)$art['average_rating'], 1);
                                $full_stars = floor($avg_rate);
                                $has_half = ($avg_rate - $full_stars) >= 0.5 ? true : false;
                                ?>
                                <div class="col-md-6 col-lg-4" id="saved-card-<?php echo $art['id']; ?>">
                                    <div class="artisan-card bg-white">
                                        <div class="artisan-card-header">
                                            <?php if (!empty($art['profile_photo'])): ?>
                                                <img src="<?php echo htmlspecialchars($art['profile_photo']); ?>" alt="Profile Photo" class="artisan-photo">
                                            <?php else: ?>
                                                <div class="artisan-initials-avatar">
                                                    <?php echo strtoupper(substr($art['full_name'], 0, 2)); ?>
                                                </div>
                                            <?php endif; ?>
                                            <span class="artisan-badge"><?php echo htmlspecialchars($art['category_name'] ?? 'Artisan'); ?></span>
                                        </div>
                                        <div class="artisan-card-body">
                                            <h5 class="artisan-name"><?php echo htmlspecialchars($art['full_name']); ?></h5>
                                            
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

                                            <p class="artisan-bio-truncated text-muted mb-0">
                                                <?php echo htmlspecialchars($art['bio'] ?? 'No bio provided.'); ?>
                                            </p>
                                        </div>
                                        <div class="artisan-card-footer bg-transparent border-0 pt-0 d-flex gap-2">
                                            <a href="../../profile.php?id=<?php echo $art['id']; ?>" class="btn btn-sm btn-outline-success flex-grow-1 py-2 fw-semibold">View Profile</a>
                                            
                                            <form action="unsave.php" method="POST" class="d-inline" onsubmit="return confirm('Remove this artisan from your saved list?')">
                                                <input type="hidden" name="artisan_id" value="<?php echo $art['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-2 px-3" title="Unsave"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12 text-center">
                                <div class="empty-state">
                                    <i class="fa-solid fa-bookmark empty-state-icon"></i>
                                    <h5>No saved artisans</h5>
                                    <p class="text-muted">You have not saved any artisans yet. Browse services to find skilled providers!</p>
                                    <a href="../../browse.php" class="btn btn-register btn-sm px-4 mt-2">Browse Services</a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5.3 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery 3.7 CDN -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <!-- Custom Main JS -->
    <script src="../../assets/js/main.js"></script>
</body>
</html>
