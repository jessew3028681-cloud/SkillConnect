<?php
// includes/footer.php - Shared public footer
$base_path = isset($base_path) ? $base_path : '';
?>
    <!-- Footer Component -->
    <footer class="footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <h5>About SkillsConnect</h5>
                    <p class="text-white-50">SkillsConnect Ghana is a national directory platform dedicated to connecting local, vetted, and verified artisans with clients requiring plumbing, electrical, carpentry, masonry, and styling services.</p>
                </div>
                <div class="col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="footer-links">
                        <li><a href="<?php echo $base_path; ?>index.php">Home</a></li>
                        <li><a href="<?php echo $base_path; ?>browse.php">Browse Services</a></li>
                        <li><a href="<?php echo $base_path; ?>register.php">Register</a></li>
                        <li><a href="<?php echo $base_path; ?>login.php">Login</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Contact Us</h5>
                    <p class="text-white-50 mb-1"><i class="fa-solid fa-envelope me-2"></i> info@skillsconnectgh.com</p>
                    <p class="text-white-50 mb-1"><i class="fa-solid fa-phone me-2"></i> +233 24 123 4567</p>
                    <p class="text-white-50"><i class="fa-solid fa-location-dot me-2"></i> Accra, Ghana</p>
                    <div class="footer-social-icons">
                        <a href="#" class="footer-social-icon"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#" class="footer-social-icon"><i class="fa-brands fa-twitter"></i></a>
                        <a href="#" class="footer-social-icon"><i class="fa-brands fa-instagram"></i></a>
                        <a href="#" class="footer-social-icon"><i class="fa-brands fa-linkedin-in"></i></a>
                    </div>
                </div>
            </div>
            <hr class="mt-4 mb-3 border-secondary">
            <div class="text-center text-white-50">
                <p class="mb-0">&copy; 2026 SkillsConnect Ghana. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5.3 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery 3.7 CDN -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <!-- Custom Main JS -->
    <script src="<?php echo $base_path; ?>assets/js/main.js"></script>
</body>
</html>
