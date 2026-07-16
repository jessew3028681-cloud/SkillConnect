<?php
// dashboard/artisan/index.php - Artisan Dashboard
session_start();
require_once '../../db.php';

// Verify artisan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'artisan') {
    $_SESSION['error'] = "Access denied. Please log in first.";
    header("Location: ../../login.php");
    exit();
}

$artisan_id = $_SESSION['user_id'];

try {
    // 1. Fetch Artisan Profile Data
    $stmt = $pdo->prepare("SELECT u.*, c.name AS category_name 
                           FROM users u 
                           LEFT JOIN categories c ON u.trade_category_id = c.id
                           WHERE u.id = ?");
    $stmt->execute([$artisan_id]);
    $artisan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$artisan) {
        die("Artisan record not found.");
    }

    // 2. Profile Views (direct from DB)
    $profile_views = $artisan['profile_views'] ?? 0;

    // 3. Enquiries count received
    $stmt_enq_count = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE artisan_id = ?");
    $stmt_enq_count->execute([$artisan_id]);
    $stat_enquiries = $stmt_enq_count->fetchColumn();

    // 4. Average Rating
    $stmt_avg = $pdo->prepare("SELECT AVG(rating) as avg, COUNT(*) as cnt FROM reviews WHERE artisan_id = ?");
    $stmt_avg->execute([$artisan_id]);
    $rating_stats = $stmt_avg->fetch(PDO::FETCH_ASSOC);
    $average_rating = round((float)($rating_stats['avg'] ?? 0.0), 1);
    $total_reviews = $rating_stats['cnt'] ?? 0;

    // 5. Recent Enquiries (Last 5)
    $stmt_enq = $pdo->prepare("SELECT e.*, u.full_name AS customer_name
                               FROM enquiries e
                               LEFT JOIN users u ON e.customer_id = u.id
                               WHERE e.artisan_id = ?
                               ORDER BY e.id DESC LIMIT 5");
    $stmt_enq->execute([$artisan_id]);
    $recent_enquiries = $stmt_enq->fetchAll(PDO::FETCH_ASSOC);

    // 6. Recent Reviews (Last 3)
    $stmt_rev = $pdo->prepare("SELECT r.*, u.full_name AS customer_name
                               FROM reviews r
                               LEFT JOIN users u ON r.customer_id = u.id
                               WHERE r.artisan_id = ?
                               ORDER BY r.id DESC LIMIT 3");
    $stmt_rev->execute([$artisan_id]);
    $recent_reviews = $stmt_rev->fetchAll(PDO::FETCH_ASSOC);

    // 7. Profile Completion calculation
    $fields_to_check = [
        'profile_photo' => !empty($artisan['profile_photo']),
        'bio' => !empty($artisan['bio']),
        'trade_category_id' => !empty($artisan['trade_category_id']),
        'region' => !empty($artisan['region']) && !empty($artisan['district']),
        'phone' => !empty($artisan['phone'])
    ];
    $filled_count = count(array_filter($fields_to_check));
    $completion_percentage = ($filled_count / count($fields_to_check)) * 100;

} catch (PDOException $e) {
    die("Error fetching artisan dashboard data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artisan Dashboard - SkillsConnect Ghana</title>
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
                <li class="active">
                    <a href="index.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
                </li>
                <li>
                    <a href="my_profile.php"><i class="fa-solid fa-id-card"></i> My Profile</a>
                </li>
                <li>
                    <a href="my_enquiries.php" class="d-flex justify-content-between align-items-center w-100">
                        <span><i class="fa-solid fa-envelope-open-text"></i> Enquiries</span>
                        <?php if ($stat_enquiries > 0): ?>
                            <span class="badge bg-danger rounded-pill"><?php echo $stat_enquiries; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="my_reviews.php"><i class="fa-solid fa-star"></i> My Reviews</a>
                </li>
                <li>
                    <a href="my_profile.php#gallery-section"><i class="fa-solid fa-images"></i> My Gallery</a>
                </li>
                <li>
                    <a href="my_profile.php#settings-section"><i class="fa-solid fa-user-gear"></i> Account Settings</a>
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
                    <h4 class="mb-0 text-primary">Artisan Dashboard</h4>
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
                                <?php echo strtoupper(substr($artisan['full_name'], 0, 1)); ?>
                            </div>
                            <span class="fw-semibold d-none d-sm-block text-dark"><?php echo htmlspecialchars($artisan['full_name']); ?></span>
                        </div>
                        <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="avatarDropdown">
                            <li><a class="dropdown-item" href="my_profile.php"><i class="fa-solid fa-user-gear me-2"></i> Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../../auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a></li>
                        </ul>
                    </div>
                </div>
            </header>

            <div class="dashboard-body">
                <!-- Welcome Banner -->
                <div class="welcome-banner" id="artisan-welcome-banner">
                    <h2>Welcome back, <?php echo htmlspecialchars($artisan['full_name']); ?>!</h2>
                    <p class="mb-0 opacity-75">Your profile has been viewed <strong class="text-warning"><?php echo $profile_views; ?></strong> times this week.</p>
                </div>

                <!-- Statistics Grid -->
                <div class="row">
                    <div class="col-6 col-md-3">
                        <div class="stat-card" id="stat-profile-views">
                            <div class="stat-card-info">
                                <span class="stat-card-value"><?php echo $profile_views; ?></span>
                                <span class="stat-card-title">Profile Views</span>
                            </div>
                            <div class="stat-card-icon"><i class="fa-solid fa-eye"></i></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card" id="stat-enquiries-received">
                            <div class="stat-card-info">
                                <span class="stat-card-value"><?php echo $stat_enquiries; ?></span>
                                <span class="stat-card-title">Enquiries</span>
                            </div>
                            <div class="stat-card-icon"><i class="fa-solid fa-envelope-open-text"></i></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card" id="stat-average-rating">
                            <div class="stat-card-info">
                                <span class="stat-card-value"><?php echo $average_rating; ?></span>
                                <span class="stat-card-title">Avg Rating</span>
                            </div>
                            <div class="stat-card-icon text-warning" style="background-color:rgba(245, 166, 35, 0.15);"><i class="fa-solid fa-star"></i></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card" id="stat-total-reviews">
                            <div class="stat-card-info">
                                <span class="stat-card-value"><?php echo $total_reviews; ?></span>
                                <span class="stat-card-title">Total Reviews</span>
                            </div>
                            <div class="stat-card-icon"><i class="fa-solid fa-comments"></i></div>
                        </div>
                    </div>
                </div>

                <!-- Main Content Grid -->
                <div class="row">
                    <div class="col-lg-8">
                        <!-- Recent Enquiries -->
                        <div class="card p-4 shadow-sm border-0 mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0 text-primary fw-bold"><i class="fa-solid fa-envelope-open-text me-2"></i>Recent Enquiries Received</h5>
                                <a href="my_enquiries.php" class="btn btn-outline-success btn-sm">View All</a>
                            </div>
                            <div class="table-responsive">
                                <table class="table custom-table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Customer Name</th>
                                            <th>Date Received</th>
                                            <th>Message Preview</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="artisan-enquiries-table">
                                        <?php if (!empty($recent_enquiries)): ?>
                                            <?php foreach ($recent_enquiries as $index => $enq): ?>
                                                <tr>
                                                    <td><?php echo $index + 1; ?></td>
                                                    <td><strong class="text-dark"><?php echo htmlspecialchars($enq['customer_name'] ?? 'Guest'); ?></strong></td>
                                                    <td class="text-muted small"><?php echo date('M d, Y', strtotime($enq['date_sent'])); ?></td>
                                                    <td><span class="text-muted text-truncate d-inline-block" style="max-width: 150px;"><?php echo htmlspecialchars(substr($enq['message'], 0, 45)); ?>...</span></td>
                                                    <td>
                                                        <span class="badge <?php echo $enq['status'] === 'Replied' ? 'bg-success' : 'bg-danger'; ?>">
                                                            <?php echo $enq['status'] === 'Replied' ? 'Replied' : 'Unread'; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <a href="my_enquiries.php" class="btn btn-sm btn-outline-primary">Reply</a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-4">
                                                    <div class="empty-state border-0 py-2">
                                                        <i class="fa-regular fa-envelope empty-state-icon"></i>
                                                        <p class="text-muted">No enquiries received yet.</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Chart Section (Dashed placeholder) -->
                        <div class="card p-4 shadow-sm border-0 mb-4">
                            <h5 class="mb-3 text-primary fw-bold"><i class="fa-solid fa-chart-bar me-2"></i>Enquiries This Month</h5>
                            <div class="d-flex align-items-center justify-content-center" style="height: 180px; border: 2px dashed #dee2e6; background-color: #fcfcfc; border-radius: 8px;">
                                <div class="text-center text-muted">
                                    <i class="fa-solid fa-chart-line fs-2 mb-2 text-primary-subtle"></i>
                                    <p class="mb-0 fw-medium">Enquiry activity chart — Chart.js integration coming in Chapter Four implementation</p>
                                </div>
                            </div>
                        </div>

                        <!-- What Customers Are Saying (Last 3 reviews) -->
                        <div class="card p-4 shadow-sm border-0">
                            <h5 class="mb-3 text-primary fw-bold"><i class="fa-solid fa-comments me-2"></i>What Customers Are Saying</h5>
                            <div class="d-flex flex-column gap-3" id="reviews-list-artisan-dashboard">
                                <?php if (!empty($recent_reviews)): ?>
                                    <?php foreach ($recent_reviews as $rev): ?>
                                        <?php
                                        $r_initials = strtoupper(substr($rev['customer_name'] ?? 'CU', 0, 2));
                                        ?>
                                        <div class="card border rounded p-3 bg-white">
                                            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 44px; height: 44px; font-size:0.85rem;">
                                                        <?php echo htmlspecialchars($r_initials); ?>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-0 fw-bold text-dark"><?php echo htmlspecialchars($rev['customer_name']); ?></h6>
                                                        <span class="text-warning small">
                                                            <?php
                                                            for ($i = 1; $i <= 5; $i++) {
                                                                echo $i <= $rev['rating'] ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star text-secondary"></i>';
                                                            }
                                                            ?>
                                                        </span>
                                                    </div>
                                                </div>
                                                <span class="text-muted small"><i class="fa-regular fa-calendar-days me-1"></i><?php echo date('M d, Y', strtotime($rev['date_created'])); ?></span>
                                            </div>
                                            <p class="text-muted small mt-2 mb-0" style="line-height:1.5;">
                                                <?php echo htmlspecialchars($rev['text']); ?>
                                            </p>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="empty-state py-4 border-0">
                                        <i class="fa-regular fa-comment-dots empty-state-icon text-muted"></i>
                                        <p class="text-muted">No reviews received yet.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Profile Completion Progress & Checklists sidebar column -->
                    <div class="col-lg-4">
                        <div class="card p-4 shadow-sm border-0 mb-4">
                            <h5 class="mb-3 text-primary fw-bold"><i class="fa-solid fa-circle-notch me-2"></i>Profile Completion</h5>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1 small">
                                    <span class="fw-semibold text-muted">Strength</span>
                                    <span class="fw-bold text-primary"><?php echo round($completion_percentage); ?>%</span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $completion_percentage; ?>%;" aria-valuenow="<?php echo $completion_percentage; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>

                            <hr class="my-3">

                            <ul class="list-unstyled mb-0" id="completion-checklist">
                                <li class="mb-2 d-flex align-items-center justify-content-between">
                                    <span class="text-muted small">Upload Profile Photo</span>
                                    <?php if ($fields_to_check['profile_photo']): ?>
                                        <span class="text-success"><i class="fa-solid fa-circle-check"></i></span>
                                    <?php else: ?>
                                        <span class="text-danger"><i class="fa-solid fa-circle-xmark"></i></span>
                                    <?php endif; ?>
                                </li>
                                <li class="mb-2 d-flex align-items-center justify-content-between">
                                    <span class="text-muted small">Add Professional Bio</span>
                                    <?php if ($fields_to_check['bio']): ?>
                                        <span class="text-success"><i class="fa-solid fa-circle-check"></i></span>
                                    <?php else: ?>
                                        <span class="text-danger"><i class="fa-solid fa-circle-xmark"></i></span>
                                    <?php endif; ?>
                                </li>
                                <li class="mb-2 d-flex align-items-center justify-content-between">
                                    <span class="text-muted small">Select Trade Category</span>
                                    <?php if ($fields_to_check['trade_category_id']): ?>
                                        <span class="text-success"><i class="fa-solid fa-circle-check"></i></span>
                                    <?php else: ?>
                                        <span class="text-danger"><i class="fa-solid fa-circle-xmark"></i></span>
                                    <?php endif; ?>
                                </li>
                                <li class="mb-2 d-flex align-items-center justify-content-between">
                                    <span class="text-muted small">Set Region / District</span>
                                    <?php if ($fields_to_check['region']): ?>
                                        <span class="text-success"><i class="fa-solid fa-circle-check"></i></span>
                                    <?php else: ?>
                                        <span class="text-danger"><i class="fa-solid fa-circle-xmark"></i></span>
                                    <?php endif; ?>
                                </li>
                                <li class="mb-0 d-flex align-items-center justify-content-between">
                                    <span class="text-muted small">Verified Phone Number</span>
                                    <?php if ($fields_to_check['phone']): ?>
                                        <span class="text-success"><i class="fa-solid fa-circle-check"></i></span>
                                    <?php else: ?>
                                        <span class="text-danger"><i class="fa-solid fa-circle-xmark"></i></span>
                                    <?php endif; ?>
                                </li>
                            </ul>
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
