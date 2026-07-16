<?php
// dashboard/admin/manage_reviews.php - Admin Manage Reviews
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = "Access denied.";
    header("Location: ../../login.php");
    exit();
}

try {
    // Fetch all reviews with reviewer and artisan names
    $stmt = $pdo->query("SELECT r.*, cu.full_name AS customer_name, ar.full_name AS artisan_name
                         FROM reviews r
                         LEFT JOIN users cu ON r.customer_id = cu.id
                         LEFT JOIN users ar ON r.artisan_id = ar.id
                         ORDER BY r.id DESC");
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
    <title>Manage Reviews - SkillsConnect Ghana</title>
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
                <li class="active"><a href="manage_reviews.php"><i class="fa-solid fa-comments"></i> Manage Reviews</a></li>
                <li><a href="reports.php"><i class="fa-solid fa-chart-pie"></i> Reports</a></li>
                <li class="mt-5 border-top border-secondary pt-3">
                    <a href="../../auth/logout.php" class="text-white-50"><i class="fa-solid fa-right-from-bracket text-danger"></i> Logout</a>
                </li>
            </ul>
        </aside>

        <!-- Main Content -->
        <div class="dashboard-content-area">
            <header class="dashboard-topbar">
                <h4 class="mb-0 text-primary">Manage Reviews</h4>
                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                    AD
                </div>
            </header>

            <div class="dashboard-body text-dark">
                <div class="card p-4 shadow-sm border-0 bg-white">
                    <h5 class="mb-4 text-primary fw-bold"><i class="fa-solid fa-comments me-2"></i>Platform Reviews Moderation Queue</h5>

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
                                    <th>Reviewer</th>
                                    <th>Artisan Name</th>
                                    <th>Rating</th>
                                    <th>Review Content</th>
                                    <th>Submitted Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="admin-complete-reviews-list">
                                <?php if (!empty($reviews)): ?>
                                    <?php foreach ($reviews as $rev): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($rev['customer_name'] ?? 'Guest Customer'); ?></strong></td>
                                            <td><span class="text-primary fw-semibold"><?php echo htmlspecialchars($rev['artisan_name'] ?? 'N/A'); ?></span></td>
                                            <td class="text-warning">
                                                <?php
                                                for ($i = 1; $i <= 5; $i++) {
                                                    echo $i <= $rev['rating'] ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star text-secondary"></i>';
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <div class="text-muted small" style="max-width: 320px; white-space: normal; line-height: 1.5;">
                                                    <?php echo htmlspecialchars($rev['text']); ?>
                                                </div>
                                            </td>
                                            <td class="text-muted small"><?php echo date('M d, Y H:i', strtotime($rev['date_created'])); ?></td>
                                            <td>
                                                <form action="actions.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to permanently delete this review? This action is irreversible.')">
                                                    <input type="hidden" name="review_id" value="<?php echo $rev['id']; ?>">
                                                    <button type="submit" name="action" value="remove_review" class="btn btn-sm btn-outline-danger"><i class="fa-regular fa-trash-can me-1"></i> Remove</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <div class="empty-state border-0 py-2">
                                                <i class="fa-regular fa-comment-dots empty-state-icon text-muted"></i>
                                                <p class="text-muted">No reviews found.</p>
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
