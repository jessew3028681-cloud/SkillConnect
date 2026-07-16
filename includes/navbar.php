<?php
// includes/navbar.php - Shared public navigation bar
$current_page = basename($_SERVER['PHP_SELF']);
$base_path = isset($base_path) ? $base_path : '';
?>
<!-- Shared Navigation Bar -->
<nav class="navbar navbar-expand-lg sticky-top" id="navbar">
    <div class="container">
        <a class="navbar-brand" href="<?php echo $base_path; ?>index.php">
            <i class="fa-solid fa-screwdriver-wrench text-success"></i> SkillsConnect
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>" href="<?php echo $base_path; ?>index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'browse.php' ? 'active' : ''; ?>" href="<?php echo $base_path; ?>browse.php">Browse Services</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $current_page == 'index.php' ? '#how-it-works' : $base_path . 'index.php#how-it-works'; ?>">How It Works</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $current_page == 'index.php' ? '#about-us' : $base_path . 'index.php#about-us'; ?>">About Us</a>
                </li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- User Avatar Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-login dropdown-toggle d-flex align-items-center gap-2" type="button" id="userMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-circle-user"></i> 
                            <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenuButton">
                            <li>
                                <a class="dropdown-item" href="<?php echo $base_path; ?>dashboard/<?php echo $_SESSION['role']; ?>/index.php">
                                    <i class="fa-solid fa-gauge me-2"></i> Dashboard
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="<?php echo $base_path; ?>auth/logout.php">
                                    <i class="fa-solid fa-right-from-bracket me-2"></i> Logout
                                </a>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?php echo $base_path; ?>login.php" class="btn btn-login <?php echo $current_page == 'login.php' ? 'active' : ''; ?>">Login</a>
                    <a href="<?php echo $base_path; ?>register.php" class="btn btn-register <?php echo $current_page == 'register.php' ? 'active' : ''; ?>">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
