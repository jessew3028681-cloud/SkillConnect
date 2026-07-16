<?php
// dashboard/artisan/submit_reply.php
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'artisan') {
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enquiry_id'], $_POST['reply'])) {
    $artisan_id = $_SESSION['user_id'];
    $enquiry_id = (int)$_POST['enquiry_id'];
    $reply = trim($_POST['reply']);

    if (empty($reply)) {
        $_SESSION['error'] = "Reply message cannot be empty.";
        header("Location: my_enquiries.php");
        exit();
    }

    try {
        // Update query
        $stmt = $pdo->prepare("UPDATE enquiries SET reply = ?, status = 'Replied' WHERE id = ? AND artisan_id = ?");
        $stmt->execute([$reply, $enquiry_id, $artisan_id]);
        $_SESSION['success'] = "Reply sent successfully to customer!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error sending reply: " . $e->getMessage();
    }
}

header("Location: my_enquiries.php");
exit();
?>
