<?php
// dashboard/customer/my_enquiries.php - Customer Enquiries Page
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    $_SESSION['error'] = "Access denied.";
    header("Location: ../../login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];

// Pagination
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

try {
    // Total Count
    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE customer_id = ?");
    $stmt_count->execute([$customer_id]);
    $total_rows = $stmt_count->fetchColumn();
    $total_pages = ceil($total_rows / $limit);

    // Enquiries List Join with Artisans and Categories
    $stmt = $pdo->prepare("SELECT e.*, u.full_name AS artisan_name, u.phone AS artisan_phone, c.name AS category_name
                           FROM enquiries e
                           LEFT JOIN users u ON e.artisan_id = u.id
                           LEFT JOIN categories c ON u.trade_category_id = c.id
                           WHERE e.customer_id = ?
                           ORDER BY e.id DESC
                           LIMIT ? OFFSET ?");
    $stmt->bindValue(1, $customer_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $enquiries = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Enquiries - SkillsConnect Ghana</title>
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
                <li class="active"><a href="my_enquiries.php"><i class="fa-solid fa-envelope"></i> My Enquiries</a></li>
                <li><a href="saved_artisans.php"><i class="fa-solid fa-bookmark"></i> Saved Artisans</a></li>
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
                <h4 class="mb-0 text-primary">My Enquiries History</h4>
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                        <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                    </div>
                </div>
            </header>

            <div class="dashboard-body">
                <div class="card p-4 shadow-sm border-0">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0 text-primary fw-bold"><i class="fa-solid fa-envelope me-2"></i>All Enquiries Sent</h5>
                    </div>

                    <div class="table-responsive">
                        <table class="table custom-table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Artisan Name</th>
                                    <th>Trade Category</th>
                                    <th>Phone</th>
                                    <th>Date Sent</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="enquiries-complete-list">
                                <?php if (!empty($enquiries)): ?>
                                    <?php foreach ($enquiries as $index => $enq): ?>
                                        <tr>
                                            <td><?php echo $offset + $index + 1; ?></td>
                                            <td><strong class="text-dark"><?php echo htmlspecialchars($enq['artisan_name']); ?></strong></td>
                                            <td><span class="badge bg-success-subtle text-success"><?php echo htmlspecialchars($enq['category_name'] ?? 'General'); ?></span></td>
                                            <td class="small"><?php echo htmlspecialchars($enq['artisan_phone']); ?></td>
                                            <td class="text-muted small"><?php echo date('M d, Y H:i', strtotime($enq['date_sent'])); ?></td>
                                            <td>
                                                <span class="badge <?php echo $enq['status'] === 'Replied' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                                    <?php echo htmlspecialchars($enq['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#viewModal"
                                                        data-message="<?php echo htmlspecialchars($enq['message']); ?>"
                                                        data-reply="<?php echo htmlspecialchars($enq['reply'] ?? ''); ?>"
                                                        data-artisan="<?php echo htmlspecialchars($enq['artisan_name']); ?>"
                                                        data-phone="<?php echo htmlspecialchars($enq['artisan_phone']); ?>">
                                                    View Conversation
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <div class="empty-state border-0">
                                                <i class="fa-regular fa-envelope empty-state-icon"></i>
                                                <h5>No enquiries found</h5>
                                                <p class="text-muted">You have not sent any enquiries yet.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav class="mt-4">
                            <ul class="pagination justify-content-center">
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                                        <a class="page-link" href="my_enquiries.php?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- View Enquiry Modal -->
    <div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success-subtle">
                    <h5 class="modal-title" id="viewModalLabel"><i class="fa-regular fa-comment-dots me-2"></i>Enquiry Conversation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="fw-bold text-muted small">Artisan</label>
                        <div class="fs-6 fw-bold text-dark" id="modalArtisanName">Emmanuel Mensah</div>
                        <div class="small text-muted" id="modalArtisanPhone">+233 24 123 4567</div>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <label class="badge bg-primary mb-2">My Message</label>
                        <div class="p-3 bg-light rounded text-muted small" id="modalCustomerMessage">
                            Is there a leaking pipe under my sink?
                        </div>
                    </div>
                    <div class="mb-0" id="reply-container">
                        <label class="badge bg-success mb-2">Artisan Reply</label>
                        <div class="p-3 bg-success-subtle rounded text-dark small fw-medium" id="modalArtisanReply">
                            Yes I can fix that.
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5.3 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery 3.7 CDN -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#viewModal').on('show.bs.modal', function (event) {
                const button = $(event.relatedTarget);
                const artisan = button.data('artisan');
                const phone = button.data('phone');
                const message = button.data('message');
                const reply = button.data('reply');

                const modal = $(this);
                modal.find('#modalArtisanName').text(artisan);
                modal.find('#modalArtisanPhone').text(phone);
                modal.find('#modalCustomerMessage').text(message);

                if (reply && reply.trim() !== "") {
                    modal.find('#reply-container').show();
                    modal.find('#modalArtisanReply').text(reply);
                } else {
                    modal.find('#reply-container').hide();
                }
            });
        });
    </script>
</body>
</html>
