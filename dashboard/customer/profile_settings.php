<?php
// dashboard/customer/profile_settings.php - Update Customer Profile
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    $_SESSION['error'] = "Access denied.";
    header("Location: ../../login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$customer_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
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
    <title>Profile Settings - SkillsConnect Ghana</title>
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
                <li><a href="my_reviews.php"><i class="fa-solid fa-star"></i> My Reviews</a></li>
                <li class="active"><a href="profile_settings.php"><i class="fa-solid fa-user-gear"></i> Profile Settings</a></li>
                <li class="mt-5 border-top border-secondary pt-3">
                    <a href="../../auth/logout.php" class="text-white-50"><i class="fa-solid fa-right-from-bracket text-danger"></i> Logout</a>
                </li>
            </ul>
        </aside>

        <!-- Main Content -->
        <div class="dashboard-content-area">
            <header class="dashboard-topbar">
                <h4 class="mb-0 text-primary">Profile Settings</h4>
                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                    <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                </div>
            </header>

            <div class="dashboard-body text-dark">
                <div class="row justify-content-center">
                    <div class="col-xl-9">
                        <div class="card p-4 shadow-sm border-0 bg-white">
                            <h5 class="mb-4 text-primary fw-bold"><i class="fa-solid fa-user-gear me-2"></i>Update My Personal Information</h5>

                            <!-- Flash messages -->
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

                            <form action="update_profile_action.php" method="POST" class="needs-validation" novalidate id="profile-settings-form">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="fullName" class="form-label">Full Name</label>
                                        <input type="text" name="full_name" class="form-control" id="fullName" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                        <div class="invalid-feedback">Please enter your full name.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Email Address (Readonly)</label>
                                        <input type="email" class="form-control bg-light text-muted" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <input type="tel" name="phone" class="form-control" id="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                                        <div class="invalid-feedback">Please enter your phone number.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="regionSelect" class="form-label">Region</label>
                                        <select name="region" class="form-select" id="regionSelect" required>
                                            <option value="">Select Region...</option>
                                            <?php foreach ($regions as $r): ?>
                                                <option value="<?php echo $r; ?>" <?php echo $user['region'] === $r ? 'selected' : ''; ?>><?php echo $r; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">Please select your region.</div>
                                    </div>
                                    <div class="col-12">
                                        <label for="districtSelect" class="form-label">District / City</label>
                                        <input type="text" name="district" class="form-control" id="districtSelect" value="<?php echo htmlspecialchars($user['district']); ?>" required>
                                        <div class="invalid-feedback">Please specify your district or city.</div>
                                    </div>

                                    <hr class="my-4 border-light">

                                    <h6 class="text-primary fw-bold mb-1"><i class="fa-solid fa-lock me-2"></i>Change Password (Leave blank to keep current)</h6>

                                    <div class="col-md-6">
                                        <label for="password" class="form-label">New Password</label>
                                        <div class="password-toggle-container">
                                            <input type="password" name="password" class="form-control" id="password" placeholder="New Password" minlength="6">
                                            <button type="button" class="password-toggle-btn" data-target="password">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                                        <div class="password-toggle-container">
                                            <input type="password" name="confirm_password" class="form-control" id="confirm_password" placeholder="Confirm Password" minlength="6">
                                            <button type="button" class="password-toggle-btn" data-target="confirm_password">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-register px-4 py-2 mt-4" id="save-settings-btn">
                                    <i class="fa-solid fa-circle-check me-2"></i> Save Changes
                                </button>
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
