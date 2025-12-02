<?php
require_once 'db.php';
require_once 'functions.php';

if (!is_logged_in() || !isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('index.php');
}

 $photo_id = $_GET['id'];

 $stmt = $conn->prepare("SELECT user_id, file_name FROM photos WHERE id = ?");
 $stmt->bind_param("i", $photo_id);
 $stmt->execute();
 $result = $stmt->get_result();
 $photo = $result->fetch_assoc();

if (!$photo || ($photo['user_id'] != $_SESSION['user_id'] && !is_admin())) {
    die("Anda tidak memiliki izin untuk menghapus foto ini.");
}

// Path diubah dari assets/uploads/ menjadi uploads/
 $file_path = 'uploads/' . $photo['file_name'];
if (file_exists($file_path)) {
    unlink($file_path);
}

 $stmt = $conn->prepare("DELETE FROM photos WHERE id = ?");
 $stmt->bind_param("i", $photo_id);
 $stmt->execute();
 $stmt->close();

redirect('index.php?deleted=1');
?>