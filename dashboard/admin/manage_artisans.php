<?php
// dashboard/admin/manage_artisans.php - Admin Manage Artisans
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = "Access denied.";
    header("Location: ../../login.php");
    exit();
}

try {
    // Fetch all Artisans with category names
    $stmt = $pdo->query("SELECT u.*, c.name AS category_name 
                         FROM users u
                         LEFT JOIN categories c ON u.trade_category_id = c.id
                         WHERE u.role = 'artisan'
                         ORDER BY u.id DESC");
    $artisans = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Artisans - SkillsConnect Ghana</title>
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
                <li class="active"><a href="manage_artisans.php"><i class="fa-solid fa-user-shield"></i> Manage Artisans</a></li>
                <li><a href="manage_categories.php"><i class="fa-solid fa-tags"></i> Manage Categories</a></li>
                <li><a href="manage_reviews.php"><i class="fa-solid fa-comments"></i> Manage Reviews</a></li>
                <li><a href="reports.php"><i class="fa-solid fa-chart-pie"></i> Reports</a></li>
                <li class="mt-5 border-top border-secondary pt-3">
                    <a href="../../auth/logout.php" class="text-white-50"><i class="fa-solid fa-right-from-bracket text-danger"></i> Logout</a>
                </li>
            </ul>
        </aside>

        <!-- Main Content -->
        <div class="dashboard-content-area">
            <header class="dashboard-topbar">
                <h4 class="mb-0 text-primary">Manage Artisans</h4>
                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                    AD
                </div>
            </header>

            <div class="dashboard-body text-dark">
                <div class="card p-4 shadow-sm border-0 bg-white">
                    <h5 class="mb-4 text-primary fw-bold"><i class="fa-solid fa-user-shield me-2"></i>Artisan Approvals & Directory</h5>

                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fa-solid fa-circle-check me-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table custom-table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Photo</th>
                                    <th>Full Name</th>
                                    <th>Category</th>
                                    <th>Experience</th>
                                    <th>Location</th>
                                    <th>Phone</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="admin-artisans-directory-list">
                                <?php if (!empty($artisans)): ?>
                                    <?php foreach ($artisans as $art): ?>
                                        <tr>
                                            <td>
                                                <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center fw-bold" style="width: 44px; height: 44px;">
                                                    <?php echo strtoupper(substr($art['full_name'], 0, 1)); ?>
                                                </div>
                                            </td>
                                            <td>
                                                <strong class="text-dark"><?php echo htmlspecialchars($art['full_name']); ?></strong>
                                                <div class="small text-muted"><?php echo htmlspecialchars($art['email']); ?></div>
                                            </td>
                                            <td><span class="badge bg-success"><?php echo htmlspecialchars($art['category_name'] ?? 'Artisan'); ?></span></td>
                                            <td class="small fw-semibold text-muted"><?php echo htmlspecialchars($art['years_of_experience'] ?? '0'); ?> Yrs</td>
                                            <td class="small text-muted">
                                                <div><?php echo htmlspecialchars($art['district']); ?></div>
                                                <div style="font-size: 0.75rem;"><?php echo htmlspecialchars($art['region']); ?></div>
                                            </td>
                                            <td class="small text-dark fw-medium"><?php echo htmlspecialchars($art['phone']); ?></td>
                                            <td>
                                                <span class="badge <?php echo $art['is_approved'] === 1 ? 'bg-success' : ($art['is_approved'] === 0 ? 'bg-warning text-dark' : 'bg-danger'); ?>">
                                                    <?php echo $art['is_approved'] === 1 ? 'Approved' : ($art['is_approved'] === 0 ? 'Pending' : 'Suspended'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <form action="actions.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="user_id" value="<?php echo $art['id']; ?>">
                                                    <?php if ($art['is_approved'] !== 1): ?>
                                                        <button type="submit" name="action" value="approve" class="btn btn-sm btn-success py-1 px-2 mb-1" title="Approve Verification"><i class="fa-solid fa-check"></i> Approve</button>
                                                    <?php endif; ?>
                                                    <?php if ($art['is_approved'] !== -1): ?>
                                                        <button type="submit" name="action" value="suspend" class="btn btn-sm btn-outline-warning py-1 px-2 mb-1" title="Suspend"><i class="fa-solid fa-ban"></i> Suspend</button>
                                                    <?php endif; ?>
                                                    <button type="submit" name="action" value="delete" class="btn btn-sm btn-outline-danger py-1 px-2 mb-1" onclick="return confirm('Delete this artisan permanently?')" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <div class="empty-state border-0 py-2">
                                                <i class="fa-solid fa-user-slash empty-state-icon text-muted"></i>
                                                <p class="text-muted">No artisans found.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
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
