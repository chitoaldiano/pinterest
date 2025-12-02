<?php
session_start();
require_once 'db.php';
require_once 'functions.php';

// --- PROSES SEMUA AKSI YANG DATANG DARI FORM ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_logged_in()) {
    $action = $_POST['action'] ?? '';
    $photo_id = $_POST['photo_id'] ?? 0;

    // Aksi: Like/Unlike
    if ($action === 'toggle_like' && $photo_id) {
        $stmt = $conn->prepare("SELECT id FROM likes WHERE user_id = ? AND photo_id = ?");
        $stmt->bind_param("ii", $_SESSION['user_id'], $photo_id);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $stmt = $conn->prepare("DELETE FROM likes WHERE user_id = ? AND photo_id = ?");
        } else {
            $stmt = $conn->prepare("INSERT INTO likes (user_id, photo_id) VALUES (?, ?)");
        }
        $stmt->bind_param("ii", $_SESSION['user_id'], $photo_id);
        $stmt->execute();
    }

    // Aksi: Simpan ke Koleksi
    if ($action === 'save_to_collection' && $photo_id && isset($_POST['collection_id'])) {
        $collection_id = $_POST['collection_id'];
        $stmt = $conn->prepare("SELECT id FROM saved_photos WHERE user_id = ? AND photo_id = ? AND collection_id = ?");
        $stmt->bind_param("iii", $_SESSION['user_id'], $photo_id, $collection_id);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows == 0) { // Hanya simpan jika belum ada
            $stmt = $conn->prepare("INSERT INTO saved_photos (user_id, photo_id, collection_id) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $_SESSION['user_id'], $photo_id, $collection_id);
            $stmt->execute();
        }
    }

    // Aksi: Hapus Foto
    if ($action === 'delete_photo' && $photo_id) {
        // Cek kepemilikan foto
        $stmt = $conn->prepare("SELECT user_id, file_name FROM photos WHERE id = ?");
        $stmt->bind_param("i", $photo_id);
        $stmt->execute();
        $photo_to_delete = $stmt->get_result()->fetch_assoc();

        if ($photo_to_delete && ($photo_to_delete['user_id'] == $_SESSION['user_id'] || is_admin())) {
            // Hapus file dari server
            $file_path = 'uploads/' . $photo_to_delete['file_name'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            // Hapus dari database (ON DELETE CASCADE akan menghapus data terkait)
            $stmt = $conn->prepare("DELETE FROM photos WHERE id = ?");
            $stmt->bind_param("i", $photo_id);
            $stmt->execute();
        }
    }
    
    // Redirect kembali ke index untuk mencegah form resubmission
    redirect('index.php');
}

// --- SIAPKAN DATA UNTUK DITAMPILKAN ---

// Ambil semua koleksi user yang sedang login (untuk dropdown Simpan)
 $user_collections = [];
if (is_logged_in()) {
    $stmt = $conn->prepare("SELECT id, name FROM collections WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $user_collections = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Ambil semua foto yang di-like oleh user yang sedang login
 $user_liked_photos = [];
if (is_logged_in()) {
    $stmt = $conn->prepare("SELECT photo_id FROM likes WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()) {
        $user_liked_photos[] = $row['photo_id'];
    }
}

// Query utama untuk mengambil foto dan nama user
 $sql = "SELECT p.*, u.username FROM photos p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC";
 $result = $conn->query($sql);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gallery Clone</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>
<div class="nav-links">
    <?php if (is_logged_in()): ?>
        <span>Selamat datang, <strong><?php echo escape($_SESSION['username']); ?></strong></span>
        <a href="collections.php" class="btn">Koleksi Saya</a>
        <a href="create_collection.php" class="btn">Buat Koleksi Baru</a> <!-- TAMBAHKAN INI -->
        <a href="upload.php" class="btn">Upload Foto</a>
        <a href="logout.php">Logout</a>
    <?php else: ?>
    <?php endif; ?>
</div>
    <main class="container">

    <?php if (isset($_GET['upload_success'])): ?>
        <p style="text-align: center; color: green; font-weight: bold;">Foto berhasil diupload!</p>
    <?php endif; ?>

    <div class="pinterest-grid">
        <?php if ($result->num_rows > 0): ?>
            <?php while($photo = $result->fetch_assoc()): ?>
                <div class="pin-card">
                    <img src="uploads/<?php echo escape($photo['file_name']); ?>" alt="<?php echo escape($photo['title']); ?>">
                    <div class="pin-card-content">
                        <h3 class="pin-card-description"><?php echo escape($photo['title']); ?></h3>
                        <p class="pin-card-user">by <?php echo escape($photo['username']); ?></p>
                        
                        <div class="pin-card-actions">
                            <!-- TOMBOL LIKE -->
                            <?php if (is_logged_in()): ?>
                                <form action="index.php" method="post" class="action-form">
                                    <input type="hidden" name="action" value="toggle_like">
                                    <input type="hidden" name="photo_id" value="<?php echo $photo['id']; ?>">
                                    <button type="submit" class="action-btn like-btn">
                                        <?php echo in_array($photo['id'], $user_liked_photos) ? '❤️' : '🤍'; ?>
                                    </button>
                                </form>
                            <?php endif; ?>

                            <!-- TOMBOL SIMPAN -->
                            <!-- TOMBOL SIMPAN -->
<?php if (is_logged_in() && !empty($user_collections)): ?>
    <form action="index.php" method="post" class="action-form save-form">
        <input type="hidden" name="action" value="save_to_collection">
        <input type="hidden" name="photo_id" value="<?php echo $photo['id']; ?>">
        <select name="collection_id" required>
            <option value="" disabled selected>Simpan...</option>
            <?php foreach($user_collections as $collection): ?>
                <option value="<?php echo $collection['id']; ?>"><?php echo escape($collection['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="action-btn save-btn">💾</button> <!-- TOMBOL SIMPAN DITAMBAHKAN -->
    </form>
<?php endif; ?>

                            <!-- TOMBOL EDIT & HAPUS (Hanya untuk pemilik/admin) -->
                            <?php if (is_logged_in() && ($photo['user_id'] == $_SESSION['user_id'] || is_admin())): ?>
                                <a href="edit_photo.php?id=<?php echo $photo['id']; ?>" class="action-btn edit-btn">✏️ Edit</a>
                                <form action="index.php" method="post" class="action-form" onsubmit="return confirm('Hapus foto ini?');">
                                    <input type="hidden" name="action" value="delete_photo">
                                    <input type="hidden" name="photo_id" value="<?php echo $photo['id']; ?>">
                                    <button type="submit" class="action-btn delete-btn">🗑️</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="grid-column: 1/-1; text-align: center;">Belum ada foto. <a href="upload.php">Upload yang pertama!</a></p>
        <?php endif; ?>
    </div>

    </main>
    <footer>
        <p>&copy; <?php echo date('Y'); ?> Gallery Clone. Dibuat dengan PHP & MySQLi.</p>
    </footer>
</body>
</html>