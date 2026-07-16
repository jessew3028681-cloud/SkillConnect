<?php
// register.php - SkillsConnect Ghana Registration Page
session_start();
require_once 'db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard/" . $_SESSION['role'] . "/index.php");
    exit();
}

// Fetch categories for the service provider trade selection
try {
    $stmt = $pdo->prepare("SELECT * FROM categories ORDER BY name ASC");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

$regions = [
    'Greater Accra', 'Ashanti', 'Western', 'Eastern', 'Central', 
    'Northern', 'Volta', 'Upper East', 'Upper West', 'Bono', 
    'Bono East', 'Ahafo', 'Oti', 'North East', 'Savannah', 'Western North'
];
?>
<!DOCTYPE html>
<html lang="en">
<?php
$page_title = "Create Your Account - SkillsConnect Ghana";
$body_class = "bg-light";
require_once 'includes/header.php';
?>

    <?php require_once 'includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-7">
                <div class="form-card">
                    <div class="text-center mb-4">
                        <h2 class="mb-1">Create Your Account</h2>
                        <p class="text-muted">Join the SkillsConnect Ghana community today</p>
                    </div>

                    <!-- PHP Session Flash Messages -->
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert" id="register-error-alert">
                            <i class="fa-solid fa-circle-exclamation me-2"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert" id="register-success-alert">
                            <i class="fa-solid fa-circle-check me-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Role Tab Toggles -->
                    <div class="form-tabs">
                        <button type="button" class="form-tab-btn active" id="customer-tab-btn">
                            <i class="fa-solid fa-user me-2"></i> I am a Customer
                        </button>
                        <button type="button" class="form-tab-btn" id="provider-tab-btn">
                            <i class="fa-solid fa-user-gear me-2"></i> I am a Service Provider
                        </button>
                    </div>

                    <!-- Registration Form -->
                    <form action="auth/register.php" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate id="register-form">
                        <!-- Hidden Role Field -->
                        <input type="hidden" name="role" id="user_role_input" value="customer">

                        <!-- Common Fields -->
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="fullName" class="form-label">Full Name</label>
                                <input type="text" name="full_name" class="form-control" id="fullName" placeholder="John Doe" required>
                                <div class="invalid-feedback">Please enter your full name.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control" id="email" placeholder="john@example.com" required>
                                <div class="invalid-feedback">Please enter a valid email address.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" name="phone" class="form-control" id="phone" placeholder="+233 XX XXX XXXX" required>
                                <div class="invalid-feedback">Please enter your phone number.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="regionSelect" class="form-label">Region</label>
                                <select name="region" class="form-select" id="regionSelect" required>
                                    <option value="">Select Region...</option>
                                    <?php foreach ($regions as $r): ?>
                                        <option value="<?php echo $r; ?>"><?php echo $r; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Please select your region.</div>
                            </div>
                            <div class="col-md-12">
                                <label for="districtSelect" class="form-label">District / City</label>
                                <select name="district" class="form-select" id="districtSelect" required>
                                    <option value="">Choose District...</option>
                                </select>
                                <div class="invalid-feedback">Please specify your district or city.</div>
                            </div>

                            <!-- Password Fields with Toggle Buttons -->
                            <div class="col-md-6">
                                <label for="password" class="form-label">Password</label>
                                <div class="password-toggle-container">
                                    <input type="password" name="password" class="form-control" id="password" placeholder="Password" required minlength="6">
                                    <button type="button" class="password-toggle-btn" data-target="password">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback">Password must be at least 6 characters long.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                <div class="password-toggle-container">
                                    <input type="password" name="confirm_password" class="form-control" id="confirm_password" placeholder="Confirm Password" required minlength="6">
                                    <button type="button" class="password-toggle-btn" data-target="confirm_password">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback">Please confirm your password.</div>
                            </div>
                        </div>

                        <!-- Service Provider Specific Fields -->
                        <div id="artisan-fields-section" style="display: none;" class="mt-4 border-top pt-4">
                            <h5 class="mb-3 text-primary"><i class="fa-solid fa-briefcase me-2"></i> Professional Details</h5>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="tradeCategory" class="form-label">Trade Category</label>
                                    <select name="trade_category_id" class="form-select provider-required-input" id="tradeCategory">
                                        <option value="">Choose Trade...</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Please select your trade category.</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="experience" class="form-label">Years of Experience</label>
                                    <input type="number" name="years_of_experience" class="form-control provider-required-input" id="experience" min="0" max="50" placeholder="e.g. 5">
                                    <div class="invalid-feedback">Please enter valid years of experience (0-50).</div>
                                </div>
                                <div class="col-12">
                                    <label for="shortBio" class="form-label">Short Bio (Max 300 chars)</label>
                                    <textarea name="bio" class="form-control provider-required-input" id="shortBio" rows="3" maxlength="300" placeholder="Tell customers about your skills and style of work..."></textarea>
                                    <div class="d-flex justify-content-between align-items-center mt-1">
                                        <div class="invalid-feedback">Please provide a short bio.</div>
                                        <small class="text-muted ms-auto" id="bioCharCounter">0 / 300 characters</small>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label for="profilePhoto" class="form-label">Upload Profile Photo</label>
                                    <input type="file" name="profile_photo" class="form-control provider-required-input" id="profilePhoto" accept="image/*">
                                    <div class="form-text text-muted">Accepts JPEG, PNG, or GIF. Recommended square dimension.</div>
                                    <div class="invalid-feedback">Please upload a profile photo.</div>
                                </div>
                            </div>
                        </div>

                        <!-- Agreement Checkbox -->
                        <div class="mb-4 mt-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="termsCheck" required>
                                <label class="form-check-label text-muted" for="termsCheck">
                                    I agree to the <a href="#" class="text-primary fw-medium">Terms and Conditions</a> and <a href="#" class="text-primary fw-medium">Privacy Policy</a>
                                </label>
                                <div class="invalid-feedback">You must agree before submitting.</div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-register w-100 py-2 fs-5" id="register-submit-btn">
                            <i class="fa-solid fa-user-plus me-2"></i> Create Account
                        </button>

                        <div class="text-center mt-3">
                            <span class="text-muted">Already have an account?</span> 
                            <a href="login.php" class="fw-bold text-primary ms-1" id="link-login-here">Login here</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php require_once 'includes/footer.php'; ?>
