<?php
// dashboard/customer/index.php - Customer Dashboard
session_start();
require_once '../../db.php';

// Verify customer role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    $_SESSION['error'] = "Access denied. Please log in first.";
    header("Location: ../../login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];

try {
    // 1. Fetch count stats
    // Total Enquiries Sent
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    $stat_enquiries = $stmt->fetchColumn();

    // Artisans Contacted (unique count)
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT artisan_id) FROM enquiries WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    $stat_artisans_contacted = $stmt->fetchColumn();

    // Reviews Written
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    $stat_reviews = $stmt->fetchColumn();

    // Saved Artisans
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM saved_artisans WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    $stat_saved = $stmt->fetchColumn();

    // 2. Recent Enquiries (Last 5)
    $stmt_enq = $pdo->prepare("SELECT e.*, u.full_name AS artisan_name, c.name AS category_name
                               FROM enquiries e
                               LEFT JOIN users u ON e.artisan_id = u.id
                               LEFT JOIN categories c ON u.trade_category_id = c.id
                               WHERE e.customer_id = ?
                               ORDER BY e.id DESC LIMIT 5");
    $stmt_enq->execute([$customer_id]);
    $recent_enquiries = $stmt_enq->fetchAll(PDO::FETCH_ASSOC);

    // 3. Recommended Artisans (Top 3 highest-rated)
    $stmt_rec = $pdo->prepare("SELECT u.*, c.name AS category_name, 
                                      COALESCE(AVG(r.rating), 0) AS average_rating,
                                      COUNT(r.id) AS review_count
                               FROM users u
                               LEFT JOIN categories c ON u.trade_category_id = c.id
                               LEFT JOIN reviews r ON u.id = r.artisan_id
                               WHERE u.role = 'artisan' AND u.is_approved = 1
                               GROUP BY u.id
                               ORDER BY average_rating DESC, u.profile_views DESC
                               LIMIT 3");
    $stmt_rec->execute();
    $recommended_artisans = $stmt_rec->fetchAll(PDO::FETCH_ASSOC);

    // 4. My Recent Reviews (Last 2)
    $stmt_rev = $pdo->prepare("SELECT r.*, u.full_name AS artisan_name
                               FROM reviews r
                               LEFT JOIN users u ON r.artisan_id = u.id
                               WHERE r.customer_id = ?
                               ORDER BY r.id DESC LIMIT 2");
    $stmt_rev->execute([$customer_id]);
    $my_recent_reviews = $stmt_rev->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error fetching customer dashboard data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - SkillsConnect Ghana</title>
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
        <aside class="dashboard-sidebar" id="dashboard-sidebar">
            <div class="dashboard-sidebar-header">
                <a class="navbar-brand text-white fw-bold d-flex align-items-center gap-2 fs-4" href="../../index.php">
                    <i class="fa-solid fa-screwdriver-wrench text-warning"></i> SkillsConnect
                </a>
            </div>
            <ul class="dashboard-sidebar-menu">
                <li class="active">
                    <a href="index.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
                </li>
                <li>
                    <a href="../../browse.php"><i class="fa-solid fa-users"></i> Browse Artisans</a>
                </li>
                <li>
                    <a href="my_enquiries.php" class="d-flex justify-content-between align-items-center w-100">
                        <span><i class="fa-solid fa-envelope"></i> My Enquiries</span>
                        <?php if ($stat_enquiries > 0): ?>
                            <span class="badge bg-danger rounded-pill"><?php echo $stat_enquiries; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="saved_artisans.php"><i class="fa-solid fa-bookmark"></i> Saved Artisans</a>
                </li>
                <li>
                    <a href="my_reviews.php"><i class="fa-solid fa-star"></i> My Reviews</a>
                </li>
                <li>
                    <a href="profile_settings.php"><i class="fa-solid fa-user-gear"></i> Profile Settings</a>
                </li>
                <li class="mt-5 border-top border-secondary pt-3">
                    <a href="../../auth/logout.php" class="text-white-50"><i class="fa-solid fa-right-from-bracket text-danger"></i> Logout</a>
                </li>
            </ul>
        </aside>

        <!-- Main Content Area -->
        <div class="dashboard-content-area">
            <!-- Topbar header -->
            <header class="dashboard-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-outline-success d-lg-none" id="mobile-sidebar-toggle">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h4 class="mb-0 text-primary">Customer Dashboard</h4>
                </div>
                <div class="d-flex align-items-center gap-4">
                    <!-- Notification Bell -->
                    <div class="position-relative cursor-pointer">
                        <i class="fa-solid fa-bell fs-5 text-muted"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                            <?php echo $stat_enquiries; ?>
                        </span>
                    </div>
                    <!-- User Dropdown -->
                    <div class="dropdown">
                        <div class="d-flex align-items-center gap-2 cursor-pointer" id="avatarDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                                <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                            </div>
                            <span class="fw-semibold d-none d-sm-block text-dark"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                        </div>
                        <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="avatarDropdown">
                            <li><a class="dropdown-item" href="profile_settings.php"><i class="fa-solid fa-user-gear me-2"></i> Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../../auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a></li>
                        </ul>
                    </div>
                </div>
            </header>

            <div class="dashboard-body">
                <!-- Welcome Banner -->
                <div class="welcome-banner">
                    <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h2>
                    <p class="mb-0 opacity-75">Today is <?php echo date('l, F d, Y'); ?>. Manage your enquiries and review responses below.</p>
                </div>

                <!-- Statistics Grid -->
                <div class="row">
                    <div class="col-6 col-md-3">
                        <div class="stat-card" id="stat-enquiries-sent">
                            <div class="stat-card-info">
                                <span class="stat-card-value"><?php echo $stat_enquiries; ?></span>
                                <span class="stat-card-title">Enquiries</span>
                            </div>
                            <div class="stat-card-icon"><i class="fa-solid fa-paper-plane"></i></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card" id="stat-artisans-contacted">
                            <div class="stat-card-info">
                                <span class="stat-card-value"><?php echo $stat_artisans_contacted; ?></span>
                                <span class="stat-card-title">Artisans</span>
                            </div>
                            <div class="stat-card-icon"><i class="fa-solid fa-user-check"></i></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card" id="stat-reviews-written">
                            <div class="stat-card-info">
                                <span class="stat-card-value"><?php echo $stat_reviews; ?></span>
                                <span class="stat-card-title">Reviews</span>
                            </div>
                            <div class="stat-card-icon"><i class="fa-solid fa-star"></i></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card" id="stat-saved-artisans">
                            <div class="stat-card-info">
                                <span class="stat-card-value"><?php echo $stat_saved; ?></span>
                                <span class="stat-card-title">Saved</span>
                            </div>
                            <div class="stat-card-icon"><i class="fa-solid fa-bookmark"></i></div>
                        </div>
                    </div>
                </div>

                <!-- Recent Enquiries Section -->
                <div class="row mt-4">
                    <div class="col-lg-8">
                        <div class="card p-4 shadow-sm border-0 mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0 text-primary fw-bold"><i class="fa-solid fa-paper-plane me-2"></i>Recent Enquiries</h5>
                                <a href="my_enquiries.php" class="btn btn-outline-success btn-sm">View All</a>
                            </div>
                            <div class="table-responsive">
                                <table class="table custom-table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Artisan Name</th>
                                            <th>Category</th>
                                            <th>Date Sent</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="customer-enquiries-table">
                                        <?php if (!empty($recent_enquiries)): ?>
                                            <?php foreach ($recent_enquiries as $index => $enq): ?>
                                                <tr>
                                                    <td><?php echo $index + 1; ?></td>
                                                    <td><a href="../../profile.php?id=<?php echo $enq['artisan_id']; ?>" class="fw-semibold"><?php echo htmlspecialchars($enq['artisan_name']); ?></a></td>
                                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($enq['category_name'] ?? 'General'); ?></span></td>
                                                    <td class="text-muted"><?php echo date('M d, Y', strtotime($enq['date_sent'])); ?></td>
                                                    <td>
                                                        <span class="badge <?php echo $enq['status'] === 'Replied' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                                            <?php echo htmlspecialchars($enq['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <a href="my_enquiries.php" class="btn btn-sm btn-outline-primary">View</a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-4">
                                                    <div class="empty-state border-0 py-2">
                                                        <i class="fa-regular fa-envelope empty-state-icon"></i>
                                                        <p class="text-muted">You have not sent any enquiries yet. Browse artisans to get started.</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- My Recent Reviews -->
                        <div class="card p-4 shadow-sm border-0">
                            <h5 class="mb-3 text-primary fw-bold"><i class="fa-solid fa-star me-2"></i>My Recent Reviews</h5>
                            <div class="row g-3" id="customer-reviews-list">
                                <?php if (!empty($my_recent_reviews)): ?>
                                    <?php foreach ($my_recent_reviews as $rev): ?>
                                        <div class="col-md-6">
                                            <div class="card p-3 bg-light border-0 rounded h-100">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($rev['artisan_name']); ?></h6>
                                                    <span class="text-warning small">
                                                        <?php
                                                        for ($i = 1; $i <= 5; $i++) {
                                                            echo $i <= $rev['rating'] ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star text-secondary"></i>';
                                                        }
                                                        ?>
                                                    </span>
                                                </div>
                                                <small class="text-muted block mb-2"><i class="fa-regular fa-calendar-days me-1"></i><?php echo date('M d, Y', strtotime($rev['date_created'])); ?></small>
                                                <p class="text-muted small mb-3" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?php echo htmlspecialchars($rev['text']); ?></p>
                                                <a href="my_reviews.php" class="text-primary small mt-auto fw-semibold"><i class="fa-regular fa-pen-to-square me-1"></i>Edit Review</a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="col-12">
                                        <div class="empty-state py-3 border-0 bg-transparent">
                                            <i class="fa-regular fa-face-smile empty-state-icon fs-2"></i>
                                            <p class="text-muted">You haven't written any reviews yet.</p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recommended Artisans Sidebar column -->
                    <div class="col-lg-4">
                        <div class="card p-4 shadow-sm border-0">
                            <h5 class="mb-3 text-primary fw-bold"><i class="fa-solid fa-award me-2"></i>Recommended</h5>
                            <div class="d-flex flex-column gap-3" id="recommended-artisans-panel">
                                <?php if (!empty($recommended_artisans)): ?>
                                    <?php foreach ($recommended_artisans as $rec_art): ?>
                                        <div class="card border rounded p-3 bg-white h-100">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 50px; height: 50px; flex-shrink: 0;">
                                                    <?php echo strtoupper(substr($rec_art['full_name'], 0, 1)); ?>
                                                </div>
                                                <div class="min-w-0">
                                                    <h6 class="mb-1 text-truncate fw-bold text-dark mb-0"><?php echo htmlspecialchars($rec_art['full_name']); ?></h6>
                                                    <span class="badge bg-success-subtle text-success small py-1 px-2 mb-1" style="font-size:0.7rem;"><?php echo htmlspecialchars($rec_art['category_name'] ?? 'Artisan'); ?></span>
                                                    <div class="text-muted small"><i class="fa-solid fa-location-dot me-1 text-primary"></i><?php echo htmlspecialchars($rec_art['district']); ?></div>
                                                </div>
                                            </div>
                                            <hr class="my-2 border-light">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="text-warning small"><i class="fa-solid fa-star"></i> <strong><?php echo round($rec_art['average_rating'], 1); ?></strong></span>
                                                <a href="../../profile.php?id=<?php echo $rec_art['id']; ?>" class="btn btn-sm btn-outline-success px-3">Hire</a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="empty-state py-4">
                                        <i class="fa-solid fa-users empty-state-icon"></i>
                                        <p class="text-muted">No artisans in this category yet</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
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
