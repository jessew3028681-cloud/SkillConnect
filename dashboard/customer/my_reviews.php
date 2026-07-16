<?php
// dashboard/customer/my_reviews.php - Reviews written by customer
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    $_SESSION['error'] = "Access denied.";
    header("Location: ../../login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];

try {
    // Fetch customer's reviews
    $stmt = $pdo->prepare("SELECT r.*, u.full_name AS artisan_name, c.name AS category_name
                           FROM reviews r
                           JOIN users u ON r.artisan_id = u.id
                           LEFT JOIN categories c ON u.trade_category_id = c.id
                           WHERE r.customer_id = ?
                           ORDER BY r.id DESC");
    $stmt->execute([$customer_id]);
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
    <title>My Reviews - SkillsConnect Ghana</title>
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
                <li><a href="saved_artisans.php"><i class="fa-solid fa-bookmark"></i> Saved Artisans</a></li>
                <li class="active"><a href="my_reviews.php"><i class="fa-solid fa-star"></i> My Reviews</a></li>
                <li><a href="profile_settings.php"><i class="fa-solid fa-user-gear"></i> Profile Settings</a></li>
                <li class="mt-5 border-top border-secondary pt-3">
                    <a href="../../auth/logout.php" class="text-white-50"><i class="fa-solid fa-right-from-bracket text-danger"></i> Logout</a>
                </li>
            </ul>
        </aside>

        <!-- Main Content -->
        <div class="dashboard-content-area">
            <header class="dashboard-topbar">
                <h4 class="mb-0 text-primary">My Reviews</h4>
                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                    <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                </div>
            </header>

            <div class="dashboard-body">
                <div class="card p-4 shadow-sm border-0 bg-transparent">
                    <h5 class="mb-4 text-primary fw-bold"><i class="fa-solid fa-star me-2"></i>All Reviews I Have Written</h5>

                    <div class="row g-4" id="my-reviews-list-grid">
                        <?php if (!empty($reviews)): ?>
                            <?php foreach ($reviews as $rev): ?>
                                <div class="col-md-6" id="review-card-<?php echo $rev['id']; ?>">
                                    <div class="card p-4 bg-white border-0 rounded shadow-sm h-100 d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h5 class="mb-1 fw-bold text-dark"><?php echo htmlspecialchars($rev['artisan_name']); ?></h5>
                                                <span class="badge bg-secondary-subtle text-secondary small py-1 px-2"><?php echo htmlspecialchars($rev['category_name'] ?? 'General'); ?></span>
                                            </div>
                                            <span class="text-warning fs-5">
                                                <?php
                                                for ($i = 1; $i <= 5; $i++) {
                                                    echo $i <= $rev['rating'] ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star text-secondary"></i>';
                                                }
                                                ?>
                                            </span>
                                        </div>
                                        <small class="text-muted block mb-3"><i class="fa-regular fa-calendar-days me-1"></i><?php echo date('F d, Y', strtotime($rev['date_created'])); ?></small>
                                        <p class="text-muted small mb-4" style="line-height:1.6; flex:1;"><?php echo htmlspecialchars($rev['text']); ?></p>
                                        <div class="d-flex gap-2 mt-auto border-top pt-3">
                                            <button class="btn btn-sm btn-outline-success px-3" data-bs-toggle="modal" data-bs-target="#editReviewModal" data-id="<?php echo $rev['id']; ?>" data-rating="<?php echo $rev['rating']; ?>" data-text="<?php echo htmlspecialchars($rev['text']); ?>"><i class="fa-regular fa-pen-to-square me-1"></i> Edit</button>
                                            <form action="delete_review.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this review?')">
                                                <input type="hidden" name="review_id" value="<?php echo $rev['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger px-3"><i class="fa-regular fa-trash-can me-1"></i> Delete</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="empty-state">
                                    <i class="fa-regular fa-star empty-state-icon text-muted"></i>
                                    <h5>No reviews found</h5>
                                    <p class="text-muted">You have not submitted any reviews yet.</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Review Modal -->
    <div class="modal fade" id="editReviewModal" tabindex="-1" aria-labelledby="editReviewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="edit_review_action.php" method="POST" class="needs-validation" novalidate id="edit-review-form">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editReviewModalLabel"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Review</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="review_id" id="modalReviewId">
                        <div class="mb-3">
                            <label class="form-label">Rating Stars (1-5)</label>
                            <select name="rating" id="modalRating" class="form-select" required>
                                <option value="5">5 Stars</option>
                                <option value="4">4 Stars</option>
                                <option value="3">3 Stars</option>
                                <option value="2">2 Stars</option>
                                <option value="1">1 Star</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="modalReviewText" class="form-label">Review text</label>
                            <textarea name="text" id="modalReviewText" rows="5" class="form-control" required></textarea>
                            <div class="invalid-feedback">Please provide feedback text.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-register btn-sm px-3">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5.3 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery 3.7 CDN -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#editReviewModal').on('show.bs.modal', function (event) {
                const button = $(event.relatedTarget);
                const id = button.data('id');
                const rating = button.data('rating');
                const text = button.data('text');

                const modal = $(this);
                modal.find('#modalReviewId').val(id);
                modal.find('#modalRating').val(rating);
                modal.find('#modalReviewText').val(text);
            });
        });
    </script>
</body>
</html>
