<?php
session_start();
require_once 'db.php';
require_once 'functions.php';

if (!is_logged_in() || !isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('index.php');
}

 $photo_id = $_GET['id'];

// Ambil data foto untuk memeriksa kepemilikan
 $stmt = $conn->prepare("SELECT user_id, title FROM photos WHERE id = ?");
 $stmt->bind_param("i", $photo_id);
 $stmt->execute();
 $result = $stmt->get_result();
 $photo = $result->fetch_assoc();

// Cek izin
if (!$photo || ($photo['user_id'] != $_SESSION['user_id'] && !is_admin())) {
    die("Anda tidak memiliki izin untuk mengedit foto ini.");
}

 $errors = [];
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_title = trim($_POST['title']);
    if (empty($new_title)) {
        $errors[] = "Judul tidak boleh kosong.";
    } else {
        $stmt = $conn->prepare("UPDATE photos SET title = ? WHERE id = ?");
        $stmt->bind_param("si", $new_title, $photo_id);
        if ($stmt->execute()) {
            redirect("index.php?edited=1");
        } else {
            $errors[] = "Gagal memperbarui judul.";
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
    <title>Edit Judul Foto</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="form-container">
        <h2>Edit Judul Foto</h2>
        <?php if (!empty($errors)): ?>
            <div class="error-message" style="color: red;">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form action="edit_photo.php?id=<?php echo $photo_id; ?>" method="post">
            <div class="form-group">
                <label for="title">Judul Baru</label>
                <input type="text" name="title" id="title" value="<?php echo escape($photo['title']); ?>" required>
            </div>
            <div class="form-group">
                <input type="submit" value="Simpan Perubahan">
            </div>
            <p><a href="javascript:history.back()">Batal</a></p>
        </form>
    </div>
</body>
</html>