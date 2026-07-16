<?php
// profile.php - Artisan Public Profile Page
session_start();
require_once 'db.php';

// Validate GET parameters
$artisan_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;

if (!$artisan_id) {
    header("Location: browse.php");
    exit();
}

try {
    // 1. Fetch Artisan Details
    $stmt = $pdo->prepare("SELECT u.*, c.name AS category_name 
                           FROM users u
                           LEFT JOIN categories c ON u.trade_category_id = c.id
                           WHERE u.id = ? AND u.role = 'artisan'");
    $stmt->execute([$artisan_id]);
    $artisan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$artisan) {
        die("Artisan not found or not approved yet.");
    }

    // 2. Increment Profile Views count
    $update_views = $pdo->prepare("UPDATE users SET profile_views = profile_views + 1 WHERE id = ?");
    $update_views->execute([$artisan_id]);

    // 3. Fetch Artisan Reviews with Reviewer Info
    $stmt_reviews = $pdo->prepare("SELECT r.*, u.full_name AS reviewer_name 
                                   FROM reviews r
                                   LEFT JOIN users u ON r.customer_id = u.id
                                   WHERE r.artisan_id = ?
                                   ORDER BY r.id DESC");
    $stmt_reviews->execute([$artisan_id]);
    $reviews = $stmt_reviews->fetchAll(PDO::FETCH_ASSOC);

    // Calculate Average Rating
    $stmt_avg = $pdo->prepare("SELECT AVG(rating) as avg, COUNT(*) as cnt FROM reviews WHERE artisan_id = ?");
    $stmt_avg->execute([$artisan_id]);
    $rating_stats = $stmt_avg->fetch(PDO::FETCH_ASSOC);
    $average_rating = round((float)($rating_stats['avg'] ?? 0), 1);
    $review_count = $rating_stats['cnt'] ?? 0;

    // 4. Fetch Gallery Photos
    $stmt_gallery = $pdo->prepare("SELECT * FROM gallery_photos WHERE artisan_id = ?");
    $stmt_gallery->execute([$artisan_id]);
    $gallery = $stmt_gallery->fetchAll(PDO::FETCH_ASSOC);

    // Check if the current user has already saved this artisan
    $is_saved = false;
    if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer') {
        $stmt_saved = $pdo->prepare("SELECT COUNT(*) FROM saved_artisans WHERE customer_id = ? AND artisan_id = ?");
        $stmt_saved->execute([$_SESSION['user_id'], $artisan_id]);
        $is_saved = $stmt_saved->fetchColumn() > 0;
    }

    // Check if user is logged in as a customer who has contacted this artisan to allow leaving a review
    $has_contacted = false;
    $has_reviewed = false;
    if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer') {
        // Contact check
        $stmt_contact = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE customer_id = ? AND artisan_id = ?");
        $stmt_contact->execute([$_SESSION['user_id'], $artisan_id]);
        $has_contacted = $stmt_contact->fetchColumn() > 0;

        // Review check
        $stmt_rev_check = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE customer_id = ? AND artisan_id = ?");
        $stmt_rev_check->execute([$_SESSION['user_id'], $artisan_id]);
        $has_reviewed = $stmt_rev_check->fetchColumn() > 0;
    }

} catch (PDOException $e) {
    die("Database query error: " . $e->getMessage());
}

// Artisan initials for avatar fallback
$words = explode(" ", $artisan['full_name']);
$initials = "";
foreach ($words as $w) {
    $initials .= strtoupper(substr($w, 0, 1));
}
$initials = substr($initials, 0, 2);
?>
<!DOCTYPE html>
<html lang="en">
<?php
$page_title = htmlspecialchars($artisan['full_name']) . " - " . htmlspecialchars($artisan['category_name']) . " | SkillsConnect Ghana";
$body_class = "bg-light";
require_once 'includes/header.php';
?>

    <?php require_once 'includes/navbar.php'; ?>

    <div class="container py-5">
        <!-- Profile Header Card -->
        <div class="profile-header-card mb-4">
            <div class="row align-items-center g-4">
                <div class="col-md-auto text-center">
                    <?php if (!empty($artisan['profile_photo'])): ?>
                        <img src="<?php echo htmlspecialchars($artisan['profile_photo']); ?>" alt="<?php echo htmlspecialchars($artisan['full_name']); ?>" class="profile-avatar-large">
                    <?php else: ?>
                        <div class="profile-initials-large mx-auto">
                            <?php echo htmlspecialchars($initials); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md text-center text-md-start">
                    <span class="badge bg-success mb-2 px-3 py-2 fs-7"><?php echo htmlspecialchars($artisan['category_name'] ?? 'Artisan'); ?></span>
                    <h2 class="mb-1 text-dark fw-bold"><?php echo htmlspecialchars($artisan['full_name']); ?></h2>
                    <p class="mb-2 text-muted fs-6"><i class="fa-solid fa-location-dot text-primary me-2"></i><?php echo htmlspecialchars($artisan['district'] . ', ' . $artisan['region']); ?></p>
                    
                    <div class="d-flex justify-content-center justify-content-md-start align-items-center gap-2 mb-3">
                        <span class="text-warning fs-5">
                            <?php
                            $full_stars = floor($average_rating);
                            $has_half = ($average_rating - $full_stars) >= 0.5 ? true : false;
                            for ($i = 1; $i <= 5; $i++) {
                                if ($i <= $full_stars) {
                                    echo '<i class="fa-solid fa-star"></i>';
                                } elseif ($i == $full_stars + 1 && $has_half) {
                                    echo '<i class="fa-solid fa-star-half-stroke"></i>';
                                } else {
                                    echo '<i class="fa-regular fa-star text-secondary"></i>';
                                }
                            }
                            ?>
                        </span>
                        <strong class="fs-5"><?php echo $average_rating; ?></strong>
                        <span class="text-muted">(<?php echo $review_count; ?> Reviews)</span>
                    </div>
                </div>
                <div class="col-md-auto text-center">
                    <div class="d-flex flex-row flex-md-column gap-2 justify-content-center">
                        <button class="btn btn-register px-4 py-2" data-bs-toggle="modal" data-bs-target="#enquiryModal" id="btn-send-enquiry">
                            <i class="fa-solid fa-paper-plane me-2"></i> Send Enquiry
                        </button>
                        
                        <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                            <button class="btn save-artisan-btn <?php echo $is_saved ? 'saved btn-warning' : 'btn-outline-warning'; ?> px-4 py-2" data-artisan-id="<?php echo $artisan_id; ?>" id="btn-save-artisan">
                                <i class="<?php echo $is_saved ? 'fa-solid' : 'fa-regular'; ?> fa-bookmark me-2"></i> <?php echo $is_saved ? 'Saved' : 'Save Artisan'; ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabbed Section -->
        <div class="card shadow-sm p-4">
            <ul class="nav nav-tabs border-bottom mb-4" id="profileTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold text-uppercase fs-7 py-3" id="about-tab" data-bs-toggle="tab" data-bs-target="#about" type="button" role="tab" aria-controls="about" aria-selected="true">
                        <i class="fa-solid fa-circle-info me-1"></i> About Details
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold text-uppercase fs-7 py-3" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab" aria-controls="reviews" aria-selected="false">
                        <i class="fa-solid fa-star me-1"></i> Reviews (<?php echo $review_count; ?>)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold text-uppercase fs-7 py-3" id="gallery-tab" data-bs-toggle="tab" data-bs-target="#gallery" type="button" role="tab" aria-controls="gallery" aria-selected="false">
                        <i class="fa-solid fa-images me-1"></i> Gallery Grid
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="profileTabsContent">
                <!-- About Tab -->
                <div class="tab-pane fade show active" id="about" role="tabpanel" aria-labelledby="about-tab">
                    <div class="row g-4">
                        <div class="col-md-8">
                            <h4 class="mb-3 text-primary">Professional Biography</h4>
                            <p class="fs-6 text-muted" style="line-height: 1.8;">
                                <?php echo nl2br(htmlspecialchars($artisan['bio'] ?? 'This artisan has not provided a biography yet.')); ?>
                            </p>
                        </div>
                        <div class="col-md-4 border-start ps-4">
                            <h4 class="mb-3 text-primary">Artisan Profile</h4>
                            <div class="mb-3 d-flex align-items-center gap-3">
                                <div class="bg-success-subtle p-2 rounded text-success fs-5"><i class="fa-solid fa-briefcase"></i></div>
                                <div>
                                    <div class="small text-muted">Trade Category</div>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($artisan['category_name'] ?? 'General Service'); ?></div>
                                </div>
                            </div>
                            <div class="mb-3 d-flex align-items-center gap-3">
                                <div class="bg-success-subtle p-2 rounded text-success fs-5"><i class="fa-solid fa-award"></i></div>
                                <div>
                                    <div class="small text-muted">Experience</div>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($artisan['years_of_experience'] ?? '0'); ?> Years</div>
                                </div>
                            </div>
                            <div class="mb-3 d-flex align-items-center gap-3">
                                <div class="bg-success-subtle p-2 rounded text-success fs-5"><i class="fa-solid fa-map-location-dot"></i></div>
                                <div>
                                    <div class="small text-muted">Service Location</div>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($artisan['district'] . ', ' . $artisan['region']); ?></div>
                                </div>
                            </div>
                            <div class="mb-3 d-flex align-items-center gap-3">
                                <div class="bg-success-subtle p-2 rounded text-success fs-5"><i class="fa-solid fa-phone"></i></div>
                                <div>
                                    <div class="small text-muted">Phone Number</div>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($artisan['phone']); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reviews Tab -->
                <div class="tab-pane fade" id="reviews" role="tabpanel" aria-labelledby="reviews-tab">
                    <!-- Reviews Loop -->
                    <div class="row g-4 mb-5" id="reviews-list-container">
                        <?php if (!empty($reviews)): ?>
                            <?php foreach ($reviews as $rev): ?>
                                <?php
                                $r_words = explode(" ", $rev['reviewer_name'] ?? 'Customer User');
                                $r_initials = "";
                                foreach ($r_words as $w) {
                                    $r_initials .= strtoupper(substr($w, 0, 1));
                                }
                                $r_initials = substr($r_initials, 0, 2);
                                ?>
                                <div class="col-12">
                                    <div class="card p-3 border-0 bg-light rounded shadow-sm review-item">
                                        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 48px; height: 48px; font-size: 0.95rem;">
                                                    <?php echo htmlspecialchars($r_initials); ?>
                                                </div>
                                                <div>
                                                    <h6 class="mb-1 text-dark fw-bold"><?php echo htmlspecialchars($rev['reviewer_name']); ?></h6>
                                                    <span class="text-warning small">
                                                        <?php
                                                        for ($i = 1; $i <= 5; $i++) {
                                                            echo $i <= $rev['rating'] ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star text-secondary"></i>';
                                                        }
                                                        ?>
                                                    </span>
                                                </div>
                                            </div>
                                            <span class="text-muted small"><i class="fa-regular fa-calendar-days me-2"></i><?php echo date('M d, Y', strtotime($rev['date_created'])); ?></span>
                                        </div>
                                        <p class="mt-3 text-muted mb-0" style="font-size: 0.92rem; line-height: 1.6;">
                                            <?php echo htmlspecialchars($rev['text']); ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="empty-state">
                                    <i class="fa-regular fa-star empty-state-icon"></i>
                                    <h5>No reviews yet</h5>
                                    <p class="text-muted">No reviews yet. Be the first to review.</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Write a Review Form (If conditions met) -->
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer' && $has_contacted && !$has_reviewed): ?>
                        <div class="card p-4 border bg-white rounded mt-4" id="review-submission-box">
                            <h4 class="mb-3 text-primary"><i class="fa-solid fa-pen-to-square me-2"></i>Write a Review</h4>
                            <form action="auth/submit_review.php" method="POST" class="needs-validation" novalidate id="write-review-form">
                                <input type="hidden" name="artisan_id" value="<?php echo $artisan_id; ?>">
                                
                                <div class="mb-3">
                                    <label class="form-label d-block">Your Rating</label>
                                    <div class="d-flex gap-3 text-warning fs-3" id="rating-stars-interactive">
                                        <div class="form-check form-check-inline p-0 m-0">
                                            <input class="form-check-input d-none" type="radio" name="rating" id="r_star1" value="1" required>
                                            <label class="form-check-label cursor-pointer" for="r_star1"><i class="fa-regular fa-star" data-index="1"></i></label>
                                        </div>
                                        <div class="form-check form-check-inline p-0 m-0">
                                            <input class="form-check-input d-none" type="radio" name="rating" id="r_star2" value="2">
                                            <label class="form-check-label cursor-pointer" for="r_star2"><i class="fa-regular fa-star" data-index="2"></i></label>
                                        </div>
                                        <div class="form-check form-check-inline p-0 m-0">
                                            <input class="form-check-input d-none" type="radio" name="rating" id="r_star3" value="3">
                                            <label class="form-check-label cursor-pointer" for="r_star3"><i class="fa-regular fa-star" data-index="3"></i></label>
                                        </div>
                                        <div class="form-check form-check-inline p-0 m-0">
                                            <input class="form-check-input d-none" type="radio" name="rating" id="r_star4" value="4">
                                            <label class="form-check-label cursor-pointer" for="r_star4"><i class="fa-regular fa-star" data-index="4"></i></label>
                                        </div>
                                        <div class="form-check form-check-inline p-0 m-0">
                                            <input class="form-check-input d-none" type="radio" name="rating" id="r_star5" value="5">
                                            <label class="form-check-label cursor-pointer" for="r_star5"><i class="fa-regular fa-star" data-index="5"></i></label>
                                        </div>
                                    </div>
                                    <div class="invalid-feedback d-block mt-1">Please specify a rating.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="review_text" class="form-label">Review Comment</label>
                                    <textarea name="text" id="review_text" rows="4" class="form-control" placeholder="Share your experience working with this artisan..." required></textarea>
                                    <div class="invalid-feedback">Please enter your review feedback comments.</div>
                                </div>

                                <button type="submit" class="btn btn-register px-4 py-2" id="submit-review-btn">
                                    <i class="fa-solid fa-paper-plane me-2"></i> Submit Review
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Gallery Tab -->
                <div class="tab-pane fade" id="gallery" role="tabpanel" aria-labelledby="gallery-tab">
                    <div class="row g-4" id="gallery-grid-container">
                        <?php if (!empty($gallery)): ?>
                            <?php foreach ($gallery as $photo): ?>
                                <div class="col-sm-6 col-md-4">
                                    <img src="<?php echo htmlspecialchars($photo['photo_url']); ?>" alt="Artisan Work Photo" class="gallery-grid-img">
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="empty-state">
                                    <i class="fa-solid fa-images empty-state-icon text-muted"></i>
                                    <h5>No gallery photos yet</h5>
                                    <p class="text-muted">This artisan has not uploaded gallery photos yet.</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Send Enquiry Bootstrap Modal -->
    <div class="modal fade" id="enquiryModal" tabindex="-1" aria-labelledby="enquiryModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="enquiryModalLabel"><i class="fa-solid fa-paper-plane me-2"></i>Send Enquiry</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <form action="auth/send_enquiry.php" method="POST" class="needs-validation" novalidate id="enquiry-modal-form">
                            <input type="hidden" name="artisan_id" value="<?php echo $artisan_id; ?>">
                            <div class="mb-3">
                                <label class="form-label">To Artisan</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($artisan['full_name']); ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label for="enquiry_message" class="form-label">Your Message</label>
                                <textarea name="message" id="enquiry_message" rows="5" class="form-control" placeholder="Describe the job you need help with. Include location details..." required></textarea>
                                <div class="invalid-feedback">Please describe the enquiry details.</div>
                            </div>
                            <div class="text-end">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-register px-3" id="submit-enquiry-btn">Send Message</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fa-solid fa-lock text-muted fs-1 mb-3"></i>
                            <h5>Authentication Required</h5>
                            <p class="text-muted small">You must be registered or logged in as a customer to send enquiries to artisans.</p>
                            <a href="login.php" class="btn btn-register px-4 btn-sm mt-2">Login Now</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php require_once 'includes/footer.php'; ?>
    <script>
        // Interactive Star Rating Highlight
        $('#rating-stars-interactive i').on('mouseover', function() {
            let index = $(this).attr('data-index');
            $('#rating-stars-interactive i').each(function() {
                if ($(this).attr('data-index') <= index) {
                    $(this).removeClass('fa-regular').addClass('fa-solid');
                } else {
                    $(this).removeClass('fa-solid').addClass('fa-regular');
                }
            });
        });

        $('#rating-stars-interactive label').on('click', function() {
            let index = $(this).find('i').attr('data-index');
            $('#r_star' + index).prop('checked', true);
        });
    </script>
