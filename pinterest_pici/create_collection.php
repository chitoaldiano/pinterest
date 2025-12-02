<?php
session_start();
require_once 'db.php';
require_once 'functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

 $errors = [];
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $collection_name = trim($_POST['collection_name']);
    if (empty($collection_name)) {
        $errors[] = "Nama koleksi tidak boleh kosong.";
    } else {
        $stmt = $conn->prepare("INSERT INTO collections (user_id, name) VALUES (?, ?)");
        $stmt->bind_param("is", $_SESSION['user_id'], $collection_name);
        if ($stmt->execute()) {
            redirect('index.php?collection_created=1');
        } else {
            $errors[] = "Gagal membuat koleksi.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Koleksi Baru</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-logo">GalleryKu</a>
            <div class="nav-links">
                <span>Selamat datang, <strong><?php echo escape($_SESSION['username']); ?></strong></span>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>
    <main class="container">

    <div class="form-container">
        <h2>Buat Koleksi Baru</h2>
        <?php if (!empty($errors)): ?>
            <div class="error-message" style="color: red;">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form action="create_collection.php" method="post">
            <div class="form-group">
                <label for="collection_name">Nama Koleksi</label>
                <input type="text" name="collection_name" id="collection_name" placeholder="Contoh: Foto Liburan" required>
            </div>
            <div class="form-group">
                <input type="submit" value="Buat Koleksi">
            </div>
        </form>
        <p><a href="index.php">Kembali ke Beranda</a></p>
    </div>

    </main>
</body>
</html>