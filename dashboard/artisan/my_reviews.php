<?php
// dashboard/artisan/my_reviews.php - All reviews left for this artisan
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'artisan') {
    $_SESSION['error'] = "Access denied.";
    header("Location: ../../login.php");
    exit();
}

$artisan_id = $_SESSION['user_id'];

try {
    // Get reviews
    $stmt = $pdo->prepare("SELECT r.*, u.full_name AS customer_name
                           FROM reviews r
                           LEFT JOIN users u ON r.customer_id = u.id
                           WHERE r.artisan_id = ?
                           ORDER BY r.id DESC");
    $stmt->execute([$artisan_id]);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviews Received - SkillsConnect Ghana</title>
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
                <li><a href="my_profile.php"><i class="fa-solid fa-id-card"></i> My Profile</a></li>
                <li><a href="my_enquiries.php"><i class="fa-solid fa-envelope"></i> Enquiries</a></li>
                <li class="active"><a href="my_reviews.php"><i class="fa-solid fa-star"></i> My Reviews</a></li>
                <li><a href="my_profile.php#gallery-section"><i class="fa-solid fa-images"></i> My Gallery</a></li>
                <li><a href="my_profile.php#settings-section"><i class="fa-solid fa-user-gear"></i> Account Settings</a></li>
                <li class="mt-5 border-top border-secondary pt-3">
                    <a href="../../auth/logout.php" class="text-white-50"><i class="fa-solid fa-right-from-bracket text-danger"></i> Logout</a>
                </li>
            </ul>
        </aside>

        <!-- Main Content -->
        <div class="dashboard-content-area">
            <header class="dashboard-topbar">
                <h4 class="mb-0 text-primary">My Reviews & Ratings</h4>
                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                    <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                </div>
            </header>

            <div class="dashboard-body text-dark">
                <div class="card p-4 shadow-sm border-0 bg-transparent">
                    <h5 class="mb-4 text-primary fw-bold"><i class="fa-solid fa-star me-2"></i>What My Customers Say About Me</h5>

                    <div class="row g-4" id="artisan-complete-reviews-grid">
                        <?php if (!empty($reviews)): ?>
                            <?php foreach ($reviews as $rev): ?>
                                <?php
                                $r_initials = strtoupper(substr($rev['customer_name'] ?? 'CU', 0, 2));
                                ?>
                                <div class="col-md-6 col-xl-4">
                                    <div class="card p-4 bg-white border-0 rounded shadow-sm h-100 d-flex flex-column">
                                        <div class="d-flex align-items-center gap-3 mb-3">
                                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 45px; height: 45px; flex-shrink: 0;">
                                                <?php echo htmlspecialchars($r_initials); ?>
                                            </div>
                                            <div>
                                                <h6 class="mb-0 fw-bold text-dark"><?php echo htmlspecialchars($rev['customer_name'] ?? 'Guest Customer'); ?></h6>
                                                <span class="text-warning small">
                                                    <?php
                                                    for ($i = 1; $i <= 5; $i++) {
                                                        echo $i <= $rev['rating'] ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star text-secondary"></i>';
                                                    }
                                                    ?>
                                                </span>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mb-3"><i class="fa-regular fa-calendar-days me-1"></i><?php echo date('M d, Y', strtotime($rev['date_created'])); ?></small>
                                        <p class="text-muted small mb-0" style="line-height:1.6;"><?php echo htmlspecialchars($rev['text']); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="empty-state">
                                    <i class="fa-regular fa-comment-dots empty-state-icon text-muted"></i>
                                    <h5>No reviews yet</h5>
                                    <p class="text-muted">Customers have not reviewed your services yet. Do a great job to receive feedback!</p>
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
