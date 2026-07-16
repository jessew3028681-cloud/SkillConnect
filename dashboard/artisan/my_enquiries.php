<?php
// dashboard/artisan/my_enquiries.php - Artisan Received Enquiries
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'artisan') {
    $_SESSION['error'] = "Access denied.";
    header("Location: ../../login.php");
    exit();
}

$artisan_id = $_SESSION['user_id'];

// Pagination
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

try {
    // Total Count
    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE artisan_id = ?");
    $stmt_count->execute([$artisan_id]);
    $total_rows = $stmt_count->fetchColumn();
    $total_pages = ceil($total_rows / $limit);

    // Enquiries List Join with Customer
    $stmt = $pdo->prepare("SELECT e.*, u.full_name AS customer_name, u.phone AS customer_phone, u.email AS customer_email
                           FROM enquiries e
                           LEFT JOIN users u ON e.customer_id = u.id
                           WHERE e.artisan_id = ?
                           ORDER BY e.id DESC
                           LIMIT ? OFFSET ?");
    $stmt->bindValue(1, $artisan_id, PDO::PARAM_INT);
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
    <title>Manage Enquiries - SkillsConnect Ghana</title>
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
                <li class="active"><a href="my_enquiries.php"><i class="fa-solid fa-envelope"></i> Enquiries</a></li>
                <li><a href="my_reviews.php"><i class="fa-solid fa-star"></i> My Reviews</a></li>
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
                <h4 class="mb-0 text-primary">Manage Customer Enquiries</h4>
                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                    AD
                </div>
            </header>

            <div class="dashboard-body text-dark">
                <div class="card p-4 shadow-sm border-0">
                    <h5 class="mb-4 text-primary fw-bold"><i class="fa-solid fa-envelope-open-text me-2"></i>Inbox (Enquiries Received)</h5>

                    <!-- Success or Error Alerts -->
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
                                    <th>#</th>
                                    <th>Customer Name</th>
                                    <th>Contact Info</th>
                                    <th>Message Preview</th>
                                    <th>Date Received</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="artisan-enquiries-complete-list">
                                <?php if (!empty($enquiries)): ?>
                                    <?php foreach ($enquiries as $index => $enq): ?>
                                        <tr>
                                            <td><?php echo $offset + $index + 1; ?></td>
                                            <td><strong class="text-dark"><?php echo htmlspecialchars($enq['customer_name'] ?? 'Guest'); ?></strong></td>
                                            <td class="small text-muted">
                                                <div><i class="fa-solid fa-phone me-1"></i><?php echo htmlspecialchars($enq['customer_phone'] ?? ''); ?></div>
                                                <div><i class="fa-solid fa-envelope me-1"></i><?php echo htmlspecialchars($enq['customer_email'] ?? ''); ?></div>
                                            </td>
                                            <td>
                                                <span class="text-muted d-inline-block text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($enq['message']); ?>">
                                                    <?php echo htmlspecialchars($enq['message']); ?>
                                                </span>
                                            </td>
                                            <td class="text-muted small"><?php echo date('M d, Y H:i', strtotime($enq['date_sent'])); ?></td>
                                            <td>
                                                <span class="badge <?php echo $enq['status'] === 'Replied' ? 'bg-success' : 'bg-danger'; ?>">
                                                    <?php echo $enq['status'] === 'Replied' ? 'Replied' : 'Unread'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-success" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#replyModal"
                                                        data-id="<?php echo $enq['id']; ?>"
                                                        data-customer="<?php echo htmlspecialchars($enq['customer_name'] ?? 'Guest'); ?>"
                                                        data-message="<?php echo htmlspecialchars($enq['message']); ?>"
                                                        data-reply="<?php echo htmlspecialchars($enq['reply'] ?? ''); ?>">
                                                    <i class="fa-regular fa-paper-plane me-1"></i> Reply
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
                                                <p class="text-muted">You have not received any customer enquiries yet.</p>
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

    <!-- Reply Modal -->
    <div class="modal fade" id="replyModal" tabindex="-1" aria-labelledby="replyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="submit_reply.php" method="POST" class="needs-validation" novalidate id="reply-submission-form">
                    <div class="modal-header">
                        <h5 class="modal-title" id="replyModalLabel"><i class="fa-regular fa-paper-plane me-2"></i>Reply to Customer</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="enquiry_id" id="modalEnquiryId">
                        
                        <div class="mb-3">
                            <label class="fw-bold text-muted small d-block">From Customer</label>
                            <span class="fs-6 fw-bold text-dark" id="modalCustomerName">Ama Koomson</span>
                        </div>
                        <div class="mb-3">
                            <label class="fw-bold text-muted small d-block">Customer Enquiry Message</label>
                            <div class="p-3 bg-light rounded text-muted small" id="modalCustomerMessage">
                                Enquiry text...
                            </div>
                        </div>
                        <div class="mb-0">
                            <label for="modalReplyMessage" class="form-label fw-bold">Your Response Reply</label>
                            <textarea name="reply" id="modalReplyMessage" rows="5" class="form-control" placeholder="Type your reply answer to the customer..." required></textarea>
                            <div class="invalid-feedback">Please enter your reply message.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-register btn-sm px-3">Send Reply</button>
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
            $('#replyModal').on('show.bs.modal', function (event) {
                const button = $(event.relatedTarget);
                const id = button.data('id');
                const customer = button.data('customer');
                const message = button.data('message');
                const reply = button.data('reply');

                const modal = $(this);
                modal.find('#modalEnquiryId').val(id);
                modal.find('#modalCustomerName').text(customer);
                modal.find('#modalCustomerMessage').text(message);
                modal.find('#modalReplyMessage').val(reply);
            });
        });
    </script>
</body>
</html>
