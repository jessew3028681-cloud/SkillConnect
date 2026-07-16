<?php
// dashboard/artisan/upload_gallery.php
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'artisan') {
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['gallery_file'])) {
    $artisan_id = $_SESSION['user_id'];

    if ($_FILES['gallery_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['gallery_file']['tmp_name'];
        $file_name = basename($_FILES['gallery_file']['name']);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($file_ext, $allowed_exts)) {
            $upload_dir = '../../uploads/gallery/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $new_file_name = 'gallery_' . $artisan_id . '_' . time() . '_' . rand(100, 999) . '.' . $file_ext;
            $target_path = $upload_dir . $new_file_name;

            if (move_uploaded_file($file_tmp, $target_path)) {
                $relative_path = '../../uploads/gallery/' . $new_file_name;
                
                try {
                    $stmt = $pdo->prepare("INSERT INTO gallery_photos (artisan_id, photo_url) VALUES (?, ?)");
                    $stmt->execute([$artisan_id, $relative_path]);
                    $_SESSION['success'] = "Gallery photo uploaded successfully!";
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Database error: " . $e->getMessage();
                }
            } else {
                $_SESSION['error'] = "Failed to save the uploaded file.";
            }
        } else {
            $_SESSION['error'] = "Only JPG, PNG and GIF formats are allowed.";
        }
    } else {
        $_SESSION['error'] = "Please select a valid file to upload.";
    }
}

header("Location: my_profile.php#gallery-section");
exit();
?>
