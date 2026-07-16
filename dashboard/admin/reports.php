<?php
// dashboard/admin/reports.php - Admin Reports
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = "Access denied.";
    header("Location: ../../login.php");
    exit();
}

try {
    // 1. Total users breakdown
    $stmt = $pdo->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
    $users_breakdown = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Artisans by category
    $stmt = $pdo->query("SELECT c.name AS category_name, COUNT(u.id) AS artisan_count, COALESCE(AVG(r.rating), 0) AS avg_rating
                         FROM categories c
                         LEFT JOIN users u ON c.id = u.trade_category_id AND u.role = 'artisan'
                         LEFT JOIN reviews r ON u.id = r.artisan_id
                         GROUP BY c.id
                         ORDER BY artisan_count DESC");
    $category_reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Registrations by Region
    $stmt = $pdo->query("SELECT region, COUNT(*) as user_count FROM users WHERE region IS NOT NULL AND region != '' GROUP BY region ORDER BY user_count DESC");
    $region_reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Platform general totals
    $total_enquiries = $pdo->query("SELECT COUNT(*) FROM enquiries")->fetchColumn();
    $total_reviews = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - SkillsConnect Ghana</title>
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
                <li><a href="manage_users.php"><i class="fa-solid fa-users"></i> Manage Users</a></li>
                <li><a href="manage_artisans.php"><i class="fa-solid fa-user-shield"></i> Manage Artisans</a></li>
                <li><a href="manage_categories.php"><i class="fa-solid fa-tags"></i> Manage Categories</a></li>
                <li><a href="manage_reviews.php"><i class="fa-solid fa-comments"></i> Manage Reviews</a></li>
                <li class="active"><a href="reports.php"><i class="fa-solid fa-chart-pie"></i> Reports</a></li>
                <li class="mt-5 border-top border-secondary pt-3">
                    <a href="../../auth/logout.php" class="text-white-50"><i class="fa-solid fa-right-from-bracket text-danger"></i> Logout</a>
                </li>
            </ul>
        </aside>

        <!-- Main Content -->
        <div class="dashboard-content-area">
            <header class="dashboard-topbar">
                <h4 class="mb-0 text-primary">Reports & Analytics Dashboard</h4>
                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                    AD
                </div>
            </header>

            <div class="dashboard-body text-dark">
                <!-- General statistics widgets -->
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="stat-card" style="border-left: 5px solid var(--primary-green);">
                            <div class="stat-card-info">
                                <span class="stat-card-value"><?php echo $total_enquiries; ?></span>
                                <span class="stat-card-title">Enquiries Routed</span>
                            </div>
                            <div class="stat-card-icon"><i class="fa-solid fa-paper-plane"></i></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card" style="border-left: 5px solid var(--secondary-gold);">
                            <div class="stat-card-info">
                                <span class="stat-card-value"><?php echo $total_reviews; ?></span>
                                <span class="stat-card-title">Total Ratings Left</span>
                            </div>
                            <div class="stat-card-icon"><i class="fa-solid fa-star text-warning"></i></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card" style="border-left: 5px solid #000;">
                            <div class="stat-card-info">
                                <span class="stat-card-value">
                                    <?php 
                                    $tot = 0;
                                    foreach ($users_breakdown as $ub) {
                                        $tot += $ub['count'];
                                        if ($ub['role'] === 'artisan') {
                                            $art_cnt = $ub['count'];
                                        }
                                    }
                                    echo $tot;
                                    ?>
                                </span>
                                <span class="stat-card-title">Active Members</span>
                            </div>
                            <div class="stat-card-icon"><i class="fa-solid fa-users"></i></div>
                        </div>
                    </div>
                </div>

                <div class="row g-4 mt-2">
                    <!-- Categories and Artisans distribution -->
                    <div class="col-lg-6">
                        <div class="card p-4 shadow-sm border-0 bg-white h-100">
                            <h5 class="mb-3 text-primary fw-bold"><i class="fa-solid fa-chart-simple me-2"></i>Artisan Breakdown by Trade</h5>
                            <div class="table-responsive">
                                <table class="table custom-table">
                                    <thead>
                                        <tr>
                                            <th>Trade Category</th>
                                            <th>Artisan Count</th>
                                            <th>Average Rating</th>
                                        </tr>
                                    </thead>
                                    <tbody id="admin-report-trades">
                                        <?php if (!empty($category_reports)): ?>
                                            <?php foreach ($category_reports as $cat): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($cat['category_name']); ?></strong></td>
                                                    <td><span class="badge bg-success-subtle text-success py-1 px-3 fw-bold"><?php echo $cat['artisan_count']; ?> Registered</span></td>
                                                    <td class="text-warning small"><i class="fa-solid fa-star me-1"></i> <?php echo round($cat['avg_rating'], 1); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="3" class="text-center py-3">No data.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Regional registration reports -->
                    <div class="col-lg-6">
                        <div class="card p-4 shadow-sm border-0 bg-white h-100">
                            <h5 class="mb-3 text-primary fw-bold"><i class="fa-solid fa-location-dot me-2"></i>User Breakdown by Region</h5>
                            <div class="table-responsive">
                                <table class="table custom-table">
                                    <thead>
                                        <tr>
                                            <th>Region Name</th>
                                            <th>Registered Members</th>
                                            <th>Percentage</th>
                                        </tr>
                                    </thead>
                                    <tbody id="admin-report-regions">
                                        <?php if (!empty($region_reports) && $tot > 0): ?>
                                            <?php foreach ($region_reports as $reg): ?>
                                                <?php
                                                $perc = round(($reg['user_count'] / $tot) * 100);
                                                ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($reg['region']); ?> Region</strong></td>
                                                    <td><span class="badge bg-secondary py-1 px-3 fw-bold"><?php echo $reg['user_count']; ?> Users</span></td>
                                                    <td>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $perc; ?>%;" aria-valuenow="<?php echo $perc; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                            </div>
                                                            <span class="small fw-bold text-muted"><?php echo $perc; ?>%</span>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="3" class="text-center py-3">No data.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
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
