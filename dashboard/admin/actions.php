<?php
// dashboard/admin/actions.php - Admin actions handler router
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = "Access denied.";
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    try {
        // 1. Approve Artisan
        if ($action === 'approve' && isset($_POST['user_id'])) {
            $user_id = (int)$_POST['user_id'];
            $stmt = $pdo->prepare("UPDATE users SET is_approved = 1 WHERE id = ? AND role = 'artisan'");
            $stmt->execute([$user_id]);
            $_SESSION['success'] = "Artisan verified and approved successfully!";
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit();
        }

        // 2. Suspend User
        if ($action === 'suspend' && isset($_POST['user_id'])) {
            $user_id = (int)$_POST['user_id'];
            $stmt = $pdo->prepare("UPDATE users SET is_approved = -1 WHERE id = ?");
            $stmt->execute([$user_id]);
            $_SESSION['success'] = "User account suspended successfully!";
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit();
        }

        // 3. Delete User
        if ($action === 'delete' && isset($_POST['user_id'])) {
            $user_id = (int)$_POST['user_id'];

            // Also delete their sub-records to keep DB clean
            $pdo->prepare("DELETE FROM reviews WHERE customer_id = ? OR artisan_id = ?")->execute([$user_id, $user_id]);
            $pdo->prepare("DELETE FROM enquiries WHERE customer_id = ? OR artisan_id = ?")->execute([$user_id, $user_id]);
            $pdo->prepare("DELETE FROM saved_artisans WHERE customer_id = ? OR artisan_id = ?")->execute([$user_id, $user_id]);
            $pdo->prepare("DELETE FROM gallery_photos WHERE artisan_id = ?")->execute([$user_id]);

            // Now delete user
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);

            $_SESSION['success'] = "User account and all associated records deleted permanently.";
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit();
        }

        // 4. Remove Review
        if ($action === 'remove_review' && isset($_POST['review_id'])) {
            $review_id = (int)$_POST['review_id'];
            $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
            $stmt->execute([$review_id]);
            $_SESSION['success'] = "Review removed successfully from platform.";
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit();
        }

        // 5. Add Category
        if ($action === 'add_category' && isset($_POST['category_name'])) {
            $category_name = trim($_POST['category_name']);
            if (!empty($category_name)) {
                $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->execute([$category_name]);
                $_SESSION['success'] = "New category '$category_name' created successfully!";
            } else {
                $_SESSION['error'] = "Category name cannot be empty.";
            }
            header("Location: manage_categories.php");
            exit();
        }

        // 6. Delete Category
        if ($action === 'delete_category' && isset($_POST['category_id'])) {
            $category_id = (int)$_POST['category_id'];

            // Nullify associated artisan trade category links
            $pdo->prepare("UPDATE users SET trade_category_id = NULL WHERE trade_category_id = ?")->execute([$category_id]);

            // Delete the category
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$category_id]);

            $_SESSION['success'] = "Trade category deleted successfully.";
            header("Location: manage_categories.php");
            exit();
        }

    } catch (PDOException $e) {
        $_SESSION['error'] = "Action failed due to SQL error: " . $e->getMessage();
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit();
    }
}

// Fallback redirect
header("Location: index.php");
exit();
?>
