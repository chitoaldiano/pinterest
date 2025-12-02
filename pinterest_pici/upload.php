<?php
session_start();
require_once 'db.php';
require_once 'functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Foto - Gallery Clone</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-logo">GalleryKu</a>
            <div class="nav-links">
                <span>Selamat datang, <strong><?php echo escape($_SESSION['username']); ?></strong></span>
                <a href="upload.php" class="btn">Upload Foto</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>
    <main class="container">

<div class="form-container">
    <h2>Upload Foto Baru</h2>
    <?php
    $errors = [];
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $title = trim($_POST['title']);
        $file = $_FILES['photo'];

        if ($file['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_type = mime_content_type($file['tmp_name']);
            $file_size = $file['size'];
            $max_size = 5 * 1024 * 1024; // 5MB

            if (!in_array($file_type, $allowed_types)) {
                $errors[] = "Tipe file tidak diizinkan. Hanya JPG, PNG, GIF, WEBP.";
            }
            if ($file_size > $max_size) {
                $errors[] = "Ukuran file terlalu besar. Maksimal 5MB.";
            }

            if (empty($errors)) {
                // Path diubah dari assets/uploads/ menjadi uploads/
                $upload_dir = 'uploads/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $file_name = uniqid('photo-', true) . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
                $destination = $upload_dir . $file_name;

                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    $stmt = $conn->prepare("INSERT INTO photos (user_id, title, file_name) VALUES (?, ?, ?)");
                    $stmt->bind_param("iss", $_SESSION['user_id'], $title, $file_name);
                    if ($stmt->execute()) {
                        redirect('index.php?upload_success=1');
                    } else {
                        $errors[] = "Gagal menyimpan info foto ke database.";
                    }
                    $stmt->close();
                } else {
                    $errors[] = "Gagal mengupload file.";
                }
            }
        } else {
            $errors[] = "Terjadi kesalahan saat mengupload file.";
        }
    }
    ?>
    <?php if (!empty($errors)): ?>
        <div class="error-message" style="color: red;">
            <?php foreach ($errors as $error): ?>
                <p><?php echo $error; ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form action="upload.php" method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label for="title">Judul Foto</label>
            <input type="text" name="title" id="title" required>
        </div>
        <div class="form-group">
            <label for="photo">Pilih Foto</label>
            <input type="file" name="photo" id="photo" accept="image/*" required>
        </div>
        <div class="form-group">
            <input type="submit" value="Upload">
        </div>
    </form>
</div>

    </main>
    <footer>
        <p>&copy; <?php echo date('Y'); ?> Gallery Clone. Dibuat dengan PHP & MySQLi.</p>
    </footer>
</body>
</html>