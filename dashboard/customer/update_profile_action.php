<?php
// dashboard/customer/update_profile_action.php
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = $_SESSION['user_id'];
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $region = trim($_POST['region']);
    $district = trim($_POST['district']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($full_name) || empty($phone) || empty($region) || empty($district)) {
        $_SESSION['error'] = "All standard profile fields are required.";
        header("Location: profile_settings.php");
        exit();
    }

    try {
        // Base update query
        $query = "UPDATE users SET full_name = ?, phone = ?, region = ?, district = ?";
        $params = [$full_name, $phone, $region, $district];

        // Password change handling
        if (!empty($password)) {
            if ($password !== $confirm_password) {
                $_SESSION['error'] = "Passwords do not match.";
                header("Location: profile_settings.php");
                exit();
            }
            if (strlen($password) < 6) {
                $_SESSION['error'] = "Password must be at least 6 characters.";
                header("Location: profile_settings.php");
                exit();
            }
            $query .= ", password = ?";
            $params[] = password_hash($password, PASSWORD_DEFAULT);
        }

        $query .= " WHERE id = ?";
        $params[] = $customer_id;

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);

        $_SESSION['full_name'] = $full_name; // update active session name
        $_SESSION['success'] = "Profile details updated successfully!";

    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating profile: " . $e->getMessage();
    }
}

header("Location: profile_settings.php");
exit();
?>
