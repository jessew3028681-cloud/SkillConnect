<?php
// dashboard/artisan/delete_gallery.php
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'artisan') {
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['photo_id'])) {
    $artisan_id = $_SESSION['user_id'];
    $photo_id = (int)$_POST['photo_id'];

    try {
        // Fetch file path first to unlink it if needed
        $stmt_get = $pdo->prepare("SELECT photo_url FROM gallery_photos WHERE id = ? AND artisan_id = ?");
        $stmt_get->execute([$photo_id, $artisan_id]);
        $photo = $stmt_get->fetch(PDO::FETCH_ASSOC);

        if ($photo) {
            // Delete from database
            $stmt_del = $pdo->prepare("DELETE FROM gallery_photos WHERE id = ? AND artisan_id = ?");
            $stmt_del->execute([$photo_id, $artisan_id]);

            // Attempt file deletion
            $file_path = $photo['photo_url'];
            if (file_exists($file_path)) {
                @unlink($file_path);
            }
            $_SESSION['success'] = "Gallery photo deleted successfully!";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error deleting photo: " . $e->getMessage();
    }
}

header("Location: my_profile.php#gallery-section");
exit();
?>
