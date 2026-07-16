<?php
// dashboard/admin/index.php - Admin Dashboard
session_start();
require_once '../../db.php';

// Verify admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = "Access denied. Admin access only.";
    header("Location: ../../login.php");
    exit();
}

try {
    // 1. Fetch counts
    // Total Registered Users (Customers + Artisans + Admin)
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $total_users = $stmt->fetchColumn();

    // Total Artisans
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'artisan'");
    $total_artisans = $stmt->fetchColumn();

    // Total Reviews
    $stmt = $pdo->query("SELECT COUNT(*) FROM reviews");
    $total_reviews = $stmt->fetchColumn();

    // Pending Approvals (artisans with is_approved = 0)
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'artisan' AND is_approved = 0");
    $pending_approvals = $stmt->fetchColumn();

    // 2. Recent Registrations (Last 5 users)
    $stmt_reg = $pdo->query("SELECT * FROM users ORDER BY id DESC LIMIT 5");
    $recent_users = $stmt_reg->fetchAll(PDO::FETCH_ASSOC);

    // 3. Recent Reviews (Last 5 reviews)
    $stmt_rev = $pdo->query("SELECT r.*, cu.full_name AS customer_name, ar.full_name AS artisan_name
                             FROM reviews r
                             LEFT JOIN users cu ON r.customer_id = cu.id
                             LEFT JOIN users ar ON r.artisan_id = ar.id
                             ORDER BY r.id DESC LIMIT 5");
    $recent_reviews = $stmt_rev->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error fetching admin dashboard stats: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SkillsConnect Ghana</title>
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
                    <a href="manage_users.php"><i class="fa-solid fa-users"></i> Manage Users</a>
                </li>
                <li>
                    <a href="manage_artisans.php" class="d-flex justify-content-between align-items-center w-100">
                        <span><i class="fa-solid fa-user-shield"></i> Manage Artisans</span>
                        <?php if ($pending_approvals > 0): ?>
                            <span class="badge bg-danger rounded-pill"><?php echo $pending_approvals; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="manage_categories.php"><i class="fa-solid fa-tags"></i> Manage Categories</a>
                </li>
                <li>
                    <a href="manage_reviews.php"><i class="fa-solid fa-comments"></i> Manage Reviews</a>
                </li>
                <li>
                    <a href="reports.php"><i class="fa-solid fa-chart-pie"></i> Reports</a>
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
                    <h4 class="mb-0 text-primary">Admin Control Panel</h4>
                </div>
                <div class="d-flex align-items-center gap-4">
                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                        AD
                    </div>
                    <span class="fw-semibold d-none d-sm-block text-dark">Administrator</span>
                </div>
            </header>

            <div class="dashboard-body">
                <!-- Welcome Banner -->
                <div class="welcome-banner">
                    <h2>Welcome to the Admin Portal, Administrator!</h2>
                    <p class="mb-0 opacity-75">Ghana SkillsConnect Platform Overview. There are currently <strong class="text-warning"><?php echo $pending_approvals; ?></strong> artisan approvals pending.</p>
                </div>

                <!-- Statistics Grid -->
                <div class="row">
                    <div class="col-6 col-md-3">
                        <div class="stat-card" id="stat-registered-users">
                            <div class="stat-card-info">
                                <span class="stat-card-value"><?php echo $total_users; ?></span>
                                <span class="stat-card-title">Registered Users</span>
                            </div>
                            <div class="stat-card-icon"><i class="fa-solid fa-users"></i></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card" id="stat-active-artisans">
                            <div class="stat-card-info">
                                <span class="stat-card-value"><?php echo $total_artisans; ?></span>
                                <span class="stat-card-title">Total Artisans</span>
                            </div>
                            <div class="stat-card-icon"><i class="fa-solid fa-user-gear"></i></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card" id="stat-all-reviews">
                            <div class="stat-card-info">
                                <span class="stat-card-value"><?php echo $total_reviews; ?></span>
                                <span class="stat-card-title">Reviews Submitted</span>
                            </div>
                            <div class="stat-card-icon"><i class="fa-solid fa-comments"></i></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card" id="stat-pending-approvals">
                            <div class="stat-card-info">
                                <span class="stat-card-value"><?php echo $pending_approvals; ?></span>
                                <span class="stat-card-title">Pending Approvals</span>
                            </div>
                            <div class="stat-card-icon bg-danger-subtle text-danger"><i class="fa-solid fa-circle-exclamation"></i></div>
                        </div>
                    </div>
                </div>

                <!-- Main tables row -->
                <div class="row">
                    <!-- Recent Registrations -->
                    <div class="col-lg-12 mb-4">
                        <div class="card p-4 shadow-sm border-0">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0 text-primary fw-bold"><i class="fa-solid fa-user-plus me-2"></i>Recent Registrations</h5>
                                <a href="manage_users.php" class="btn btn-outline-success btn-sm">Manage All</a>
                            </div>
                            <div class="table-responsive">
                                <table class="table custom-table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Role</th>
                                            <th>Email</th>
                                            <th>Region</th>
                                            <th>Date Registered</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="admin-registrations-table">
                                        <?php if (!empty($recent_users)): ?>
                                            <?php foreach ($recent_users as $user): ?>
                                                <tr>
                                                    <td><strong class="text-dark"><?php echo htmlspecialchars($user['full_name']); ?></strong></td>
                                                    <td>
                                                        <span class="badge <?php echo $user['role'] === 'admin' ? 'bg-dark' : ($user['role'] === 'artisan' ? 'bg-primary' : 'bg-secondary'); ?>">
                                                            <?php echo strtoupper($user['role']); ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-muted"><?php echo htmlspecialchars($user['email']); ?></td>
                                                    <td class="small"><?php echo htmlspecialchars($user['region']); ?></td>
                                                    <td class="text-muted small"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                                    <td>
                                                        <span class="badge <?php echo $user['is_approved'] === 1 ? 'bg-success' : ($user['is_approved'] === 0 ? 'bg-warning text-dark' : 'bg-danger'); ?>">
                                                            <?php echo $user['is_approved'] === 1 ? 'Approved' : ($user['is_approved'] === 0 ? 'Pending' : 'Suspended'); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <form action="actions.php" method="POST" class="d-inline">
                                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                            <?php if ($user['role'] === 'artisan' && $user['is_approved'] === 0): ?>
                                                                <button type="submit" name="action" value="approve" class="btn btn-sm btn-success py-1 px-2 mb-1" title="Approve"><i class="fa-solid fa-check"></i></button>
                                                            <?php endif; ?>
                                                            <button type="submit" name="action" value="suspend" class="btn btn-sm btn-warning py-1 px-2 mb-1" title="Suspend"><i class="fa-solid fa-ban"></i></button>
                                                            <button type="submit" name="action" value="delete" class="btn btn-sm btn-danger py-1 px-2 mb-1" onclick="return confirm('Are you sure you want to delete this user?')" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center py-4">
                                                    <div class="empty-state border-0 py-2">
                                                        <i class="fa-solid fa-users-slash empty-state-icon"></i>
                                                        <p class="text-muted">No pending approvals.</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Reviews -->
                    <div class="col-lg-12">
                        <div class="card p-4 shadow-sm border-0 mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0 text-primary fw-bold"><i class="fa-solid fa-comments me-2"></i>Recent Reviews Queue</h5>
                                <a href="manage_reviews.php" class="btn btn-outline-success btn-sm">Manage Reviews</a>
                            </div>
                            <div class="table-responsive">
                                <table class="table custom-table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Reviewer</th>
                                            <th>Artisan Name</th>
                                            <th>Rating</th>
                                            <th>Review Excerpt</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="admin-reviews-table">
                                        <?php if (!empty($recent_reviews)): ?>
                                            <?php foreach ($recent_reviews as $rev): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($rev['customer_name'] ?? 'Guest'); ?></strong></td>
                                                    <td><span class="text-primary fw-medium"><?php echo htmlspecialchars($rev['artisan_name'] ?? 'Unspecified'); ?></span></td>
                                                    <td class="text-warning">
                                                        <?php
                                                        for ($i = 1; $i <= 5; $i++) {
                                                            echo $i <= $rev['rating'] ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star text-secondary"></i>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td><span class="text-muted text-truncate d-inline-block" style="max-width: 250px;"><?php echo htmlspecialchars($rev['text']); ?></span></td>
                                                    <td class="text-muted small"><?php echo date('M d, Y', strtotime($rev['date_created'])); ?></td>
                                                    <td>
                                                        <form action="actions.php" method="POST" class="d-inline">
                                                            <input type="hidden" name="review_id" value="<?php echo $rev['id']; ?>">
                                                            <button type="submit" name="action" value="remove_review" class="btn btn-sm btn-outline-danger py-1" onclick="return confirm('Are you sure you want to remove this review?')">Remove</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-4">
                                                    <div class="empty-state border-0 py-2">
                                                        <i class="fa-regular fa-comment-dots empty-state-icon"></i>
                                                        <p class="text-muted">No reviews submitted yet.</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Activity chart placeholder -->
                        <div class="card p-4 shadow-sm border-0">
                            <h5 class="mb-3 text-primary fw-bold"><i class="fa-solid fa-chart-line me-2"></i>Platform Registration Trends</h5>
                            <div class="d-flex align-items-center justify-content-center" style="height: 180px; border: 2px dashed #dee2e6; background-color: #fcfcfc; border-radius: 8px;">
                                <div class="text-center text-muted">
                                    <i class="fa-solid fa-chart-simple fs-2 mb-2 text-primary-subtle"></i>
                                    <p class="mb-0 fw-medium">Platform Activity placeholder — Chart.js integration coming in Chapter Four implementation</p>
                                </div>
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
