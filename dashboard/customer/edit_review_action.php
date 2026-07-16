<?php
// dashboard/customer/edit_review_action.php
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_id'], $_POST['rating'], $_POST['text'])) {
    $customer_id = $_SESSION['user_id'];
    $review_id = (int)$_POST['review_id'];
    $rating = (int)$_POST['rating'];
    $text = trim($_POST['text']);

    if (empty($text) || $rating < 1 || $rating > 5) {
        $_SESSION['error'] = "Invalid input values.";
        header("Location: my_reviews.php");
        exit();
    }

    try {
        $stmt = $pdo->prepare("UPDATE reviews SET rating = ?, text = ? WHERE id = ? AND customer_id = ?");
        $stmt->execute([$rating, $text, $review_id, $customer_id]);
        $_SESSION['success'] = "Review updated successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating review: " . $e->getMessage();
    }
}

header("Location: my_reviews.php");
exit();
?>
