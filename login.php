<?php
// login.php - SkillsConnect Ghana Login Page
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard/" . $_SESSION['role'] . "/index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<?php
$page_title = "Login - SkillsConnect Ghana";
$body_class = "bg-light";
require_once 'includes/header.php';
?>

    <?php require_once 'includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5 col-xl-4" style="max-width: 440px;">
                <div class="form-card py-5">
                    <div class="text-center mb-4">
                        <h2 class="mb-1" id="login-welcome-title">Welcome Back</h2>
                        <p class="text-muted">Log in to manage your connections</p>
                    </div>

                    <!-- PHP Session Flash Messages -->
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert" id="login-error-alert">
                            <i class="fa-solid fa-circle-exclamation me-2"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert" id="login-success-alert">
                            <i class="fa-solid fa-circle-check me-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Login Form -->
                    <form action="auth/login.php" method="POST" class="needs-validation" novalidate id="login-form">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" id="email" placeholder="john@example.com" required>
                            <div class="invalid-feedback">Please enter your email address.</div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="password" class="form-label mb-0">Password</label>
                                <a href="forgot_password.php" class="text-muted fs-7">Forgot password?</a>
                            </div>
                            <div class="password-toggle-container">
                                <input type="password" name="password" class="form-control" id="password" placeholder="Password" required>
                                <button type="button" class="password-toggle-btn" data-target="password">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback">Please enter your password.</div>
                        </div>

                        <div class="mb-4 form-check d-flex align-items-center justify-content-between">
                            <div>
                                <input type="checkbox" name="remember_me" class="form-check-input" id="rememberMe">
                                <label class="form-check-label text-muted" for="rememberMe">Remember Me</label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-register w-100 py-2 fs-5" id="login-submit-btn">
                            <i class="fa-solid fa-right-to-bracket me-2"></i> Login
                        </button>

                        <div class="text-center mt-4">
                            <span class="text-muted">Don't have an account?</span>
                            <a href="register.php" class="fw-bold text-primary ms-1" id="link-register-here">Register here</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php require_once 'includes/footer.php'; ?>
