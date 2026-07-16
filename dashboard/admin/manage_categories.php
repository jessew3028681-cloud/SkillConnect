<?php
// dashboard/admin/manage_categories.php - Admin Manage Categories
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = "Access denied.";
    header("Location: ../../login.php");
    exit();
}

try {
    // Fetch categories with corresponding artisan count
    $stmt = $pdo->query("SELECT c.*, COUNT(u.id) AS artisan_count 
                         FROM categories c
                         LEFT JOIN users u ON c.id = u.trade_category_id AND u.role = 'artisan'
                         GROUP BY c.id
                         ORDER BY c.name ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - SkillsConnect Ghana</title>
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
                <li class="active"><a href="manage_categories.php"><i class="fa-solid fa-tags"></i> Manage Categories</a></li>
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
                <h4 class="mb-0 text-primary">Manage Trade Categories</h4>
                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                    AD
                </div>
            </header>

            <div class="dashboard-body text-dark">
                <!-- Alerts -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fa-solid fa-circle-check me-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <div class="row g-4">
                    <!-- Column Left: Category List -->
                    <div class="col-lg-8">
                        <div class="card p-4 shadow-sm border-0 bg-white">
                            <h5 class="mb-4 text-primary fw-bold"><i class="fa-solid fa-tags me-2"></i>Active Trade Categories</h5>

                            <div class="table-responsive">
                                <table class="table custom-table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Category Name</th>
                                            <th>Artisan Count</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="admin-categories-list">
                                        <?php if (!empty($categories)): ?>
                                            <?php foreach ($categories as $index => $cat): ?>
                                                <tr>
                                                    <td><?php echo $index + 1; ?></td>
                                                    <td><strong><?php echo htmlspecialchars($cat['name']); ?></strong></td>
                                                    <td><span class="badge bg-success-subtle text-success py-1 px-3 fw-bold"><?php echo $cat['artisan_count']; ?> Artisans</span></td>
                                                    <td>
                                                        <form action="actions.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this category? All associated artisans will lose their category association.')">
                                                            <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                                            <button type="submit" name="action" value="delete_category" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash me-1"></i> Delete</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center py-4">
                                                    <div class="empty-state border-0 py-2">
                                                        <i class="fa-solid fa-tags empty-state-icon text-muted"></i>
                                                        <p class="text-muted">No categories created yet.</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Column Right: Add Category Form -->
                    <div class="col-lg-4">
                        <div class="card p-4 shadow-sm border-0 bg-white">
                            <h5 class="mb-3 text-primary fw-bold"><i class="fa-solid fa-circle-plus me-2"></i>Add New Category</h5>
                            <form action="actions.php" method="POST" class="needs-validation" novalidate id="add-category-form">
                                <div class="mb-3">
                                    <label for="categoryName" class="form-label small text-muted">Category / Trade Name</label>
                                    <input type="text" name="category_name" class="form-control" id="categoryName" placeholder="e.g. Fashion Designer" required>
                                    <div class="invalid-feedback">Please specify a category name.</div>
                                </div>
                                <button type="submit" name="action" value="add_category" class="btn btn-register w-100 py-2"><i class="fa-solid fa-plus me-1"></i> Add Category</button>
                            </form>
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
