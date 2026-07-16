<?php
// dashboard/artisan/update_profile.php
session_start();
require_once '../../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'artisan') {
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $artisan_id = $_SESSION['user_id'];
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $trade_category_id = (int)$_POST['trade_category_id'];
    $years_of_experience = (int)$_POST['years_of_experience'];
    $region = trim($_POST['region']);
    $district = trim($_POST['district']);
    $bio = trim($_POST['bio']);

    if (empty($full_name) || empty($phone) || empty($trade_category_id) || empty($region) || empty($district)) {
        $_SESSION['error'] = "Required fields cannot be empty.";
        header("Location: my_profile.php");
        exit();
    }

    try {
        // Base update statement
        $query = "UPDATE users SET full_name = ?, phone = ?, trade_category_id = ?, years_of_experience = ?, region = ?, district = ?, bio = ?";
        $params = [$full_name, $phone, $trade_category_id, $years_of_experience, $region, $district, $bio];

        // Process profile photo upload if provided
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['profile_photo']['tmp_name'];
            $file_name = basename($_FILES['profile_photo']['name']);
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array($file_ext, $allowed_exts)) {
                // Ensure target directory exists
                $upload_dir = '../../uploads/profiles/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $new_file_name = 'profile_' . $artisan_id . '_' . time() . '.' . $file_ext;
                $target_path = $upload_dir . $new_file_name;

                if (move_uploaded_file($file_tmp, $target_path)) {
                    // Save relative path for easy serving
                    $relative_path = 'uploads/profiles/' . $new_file_name;
                    $query .= ", profile_photo = ?";
                    $params[] = $relative_path;
                }
            }
        }

        $query .= " WHERE id = ?";
        $params[] = $artisan_id;

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);

        $_SESSION['full_name'] = $full_name;
        $_SESSION['success'] = "Profile details updated successfully!";

    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating profile details: " . $e->getMessage();
    }
}

header("Location: my_profile.php");
exit();
?>
