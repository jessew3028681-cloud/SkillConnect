<?php
// dashboard/artisan/my_profile.php - Update Artisan Profile
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'artisan') {
    $_SESSION['error'] = "Access denied.";
    header("Location: ../../login.php");
    exit();
}

$artisan_id = $_SESSION['user_id'];

try {
    // Fetch Artisan details
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$artisan_id]);
    $artisan = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fetch Categories
    $stmt_cat = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $stmt_cat->fetchAll(PDO::FETCH_ASSOC);

    // Fetch Gallery Photos
    $stmt_gal = $pdo->prepare("SELECT * FROM gallery_photos WHERE artisan_id = ?");
    $stmt_gal->execute([$artisan_id]);
    $gallery = $stmt_gal->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

$regions = [
    'Greater Accra', 'Ashanti', 'Western', 'Eastern', 'Central', 
    'Northern', 'Volta', 'Upper East', 'Upper West', 'Bono', 
    'Bono East', 'Ahafo', 'Oti', 'North East', 'Savannah', 'Western North'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile Settings - SkillsConnect Ghana</title>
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
                <li class="active"><a href="my_profile.php"><i class="fa-solid fa-id-card"></i> My Profile</a></li>
                <li><a href="my_enquiries.php"><i class="fa-solid fa-envelope"></i> Enquiries</a></li>
                <li><a href="my_reviews.php"><i class="fa-solid fa-star"></i> My Reviews</a></li>
                <li><a href="#gallery-section"><i class="fa-solid fa-images"></i> My Gallery</a></li>
                <li><a href="#settings-section"><i class="fa-solid fa-user-gear"></i> Account Settings</a></li>
                <li class="mt-5 border-top border-secondary pt-3">
                    <a href="../../auth/logout.php" class="text-white-50"><i class="fa-solid fa-right-from-bracket text-danger"></i> Logout</a>
                </li>
            </ul>
        </aside>

        <!-- Main Content -->
        <div class="dashboard-content-area">
            <header class="dashboard-topbar">
                <h4 class="mb-0 text-primary">Manage My Profile & Gallery</h4>
                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                    <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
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
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fa-solid fa-circle-exclamation me-2"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <div class="row g-4">
                    <!-- Column Left: Profile Edit Form -->
                    <div class="col-lg-8" id="settings-section">
                        <div class="card p-4 shadow-sm border-0 bg-white">
                            <h5 class="mb-4 text-primary fw-bold"><i class="fa-solid fa-user-pen me-2"></i>Edit Profile Details</h5>
                            
                            <form action="update_profile.php" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate id="artisan-profile-edit-form">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($artisan['full_name']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email Address (Readonly)</label>
                                        <input type="email" class="form-control bg-light text-muted" value="<?php echo htmlspecialchars($artisan['email']); ?>" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($artisan['phone']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Trade Category</label>
                                        <select name="trade_category_id" class="form-select" required>
                                            <option value="">Choose Trade...</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo $cat['id']; ?>" <?php echo $artisan['trade_category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($cat['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Years of Experience</label>
                                        <input type="number" name="years_of_experience" class="form-control" min="0" max="50" value="<?php echo htmlspecialchars($artisan['years_of_experience'] ?? '0'); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Region</label>
                                        <select name="region" class="form-select" required>
                                            <?php foreach ($regions as $r): ?>
                                                <option value="<?php echo $r; ?>" <?php echo $artisan['region'] === $r ? 'selected' : ''; ?>><?php echo $r; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">District / City</label>
                                        <input type="text" name="district" class="form-control" value="<?php echo htmlspecialchars($artisan['district']); ?>" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Short Bio (Max 300 characters)</label>
                                        <textarea name="bio" id="shortBio" rows="4" class="form-control" maxlength="300" required><?php echo htmlspecialchars($artisan['bio'] ?? ''); ?></textarea>
                                        <div class="text-end small text-muted mt-1" id="bioCharCounter">0 / 300 characters</div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Change Profile Photo</label>
                                        <input type="file" name="profile_photo" class="form-control" accept="image/*">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-register px-4 py-2 mt-4"><i class="fa-solid fa-circle-check me-2"></i> Save Changes</button>
                            </form>
                        </div>
                    </div>

                    <!-- Column Right: Gallery & Status -->
                    <div class="col-lg-4" id="gallery-section">
                        <!-- Upload Gallery Photo -->
                        <div class="card p-4 shadow-sm border-0 bg-white mb-4">
                            <h5 class="mb-3 text-primary fw-bold"><i class="fa-solid fa-upload me-2"></i>Upload to Gallery</h5>
                            <form action="upload_gallery.php" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate id="upload-gallery-form">
                                <div class="mb-3">
                                    <label class="form-label small text-muted">Select Work Photo</label>
                                    <input type="file" name="gallery_file" class="form-control" accept="image/*" required>
                                    <div class="invalid-feedback">Please select a photo.</div>
                                </div>
                                <button type="submit" class="btn btn-sm btn-register w-100 py-2"><i class="fa-solid fa-circle-plus me-1"></i> Upload Photo</button>
                            </form>
                        </div>

                        <!-- Current Gallery list -->
                        <div class="card p-4 shadow-sm border-0 bg-white">
                            <h5 class="mb-3 text-primary fw-bold"><i class="fa-solid fa-images me-2"></i>Current Gallery</h5>
                            <div class="row g-2" id="artisan-dashboard-gallery-grid">
                                <?php if (!empty($gallery)): ?>
                                    <?php foreach ($gallery as $photo): ?>
                                        <div class="col-6 position-relative">
                                            <img src="<?php echo htmlspecialchars($photo['photo_url']); ?>" alt="Gallery Work" class="img-fluid rounded border shadow-sm" style="height: 100px; width: 100%; object-fit: cover;">
                                            <form action="delete_gallery.php" method="POST" class="position-absolute top-0 end-0 m-1" onsubmit="return confirm('Remove this work photo?')">
                                                <input type="hidden" name="photo_id" value="<?php echo $photo['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm p-1 rounded-circle" style="font-size: 0.65rem;" title="Remove"><i class="fa-solid fa-times"></i></button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="col-12 text-center text-muted small py-3">
                                        No gallery photos uploaded yet.
                                    </div>
                                <?php endif; ?>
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
    <script>
        $(document).ready(function() {
            // Pre-fill characters length of bio
            const initialLength = $('#shortBio').val().length;
            $('#bioCharCounter').text(initialLength + ' / 300 characters');
        });
    </script>
</body>
</html>
