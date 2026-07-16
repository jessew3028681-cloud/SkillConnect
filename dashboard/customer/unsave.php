<?php
// dashboard/customer/unsave.php
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['artisan_id'])) {
    $customer_id = $_SESSION['user_id'];
    $artisan_id = (int)$_POST['artisan_id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM saved_artisans WHERE customer_id = ? AND artisan_id = ?");
        $stmt->execute([$customer_id, $artisan_id]);
        $_SESSION['success'] = "Artisan removed from saved list.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error removing artisan.";
    }
}

header("Location: saved_artisans.php");
exit();
