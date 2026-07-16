<?php
// dashboard/customer/delete_review.php
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_id'])) {
    $customer_id = $_SESSION['user_id'];
    $review_id = (int)$_POST['review_id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ? AND customer_id = ?");
        $stmt->execute([$review_id, $customer_id]);
        $_SESSION['success'] = "Review deleted successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error deleting review.";
    }
}

header("Location: my_reviews.php");
exit();
?>
