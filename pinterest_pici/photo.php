<?php
session_start();
require_once 'db.php';
require_once 'functions.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('index.php');
}
 $photo_id = $_GET['id'];

// Ambil data foto
 $stmt = $conn->prepare("SELECT p.*, u.username FROM photos p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
 $stmt->bind_param("i", $photo_id);
 $stmt->execute();
 $photo_result = $stmt->get_result();
if ($photo_result->num_rows !== 1) { redirect('index.php'); }
 $photo = $photo_result->fetch_assoc();

// Ambil data Like
 $stmt = $conn->prepare("SELECT COUNT(*) as like_count FROM likes WHERE photo_id = ?");
 $stmt->bind_param("i", $photo_id);
 $stmt->execute();
 $like_count = $stmt->get_result()->fetch_assoc()['like_count'];

// Ambil komentar
 $comments_sql = "SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id = u.id WHERE c.photo_id = ? ORDER BY c.created_at ASC";
 $stmt = $conn->prepare($comments_sql);
 $stmt->bind_param("i", $photo_id);
 $stmt->execute();
 $comments_result = $stmt->get_result();

// Cek izin edit/hapus
 $can_edit_delete = (is_logged_in() && ($photo['user_id'] == $_SESSION['user_id'] || is_admin()));

// --- LOGIKA UNTUK FITUR SIMPAN ---
 $user_collections = [];
if (is_logged_in()) {
    // Ambil semua koleksi milik user yang sedang login
    $stmt = $conn->prepare("SELECT id, name FROM collections WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $user_collections = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Proses pembuatan koleksi baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_collection' && is_logged_in()) {
    $collection_name = trim($_POST['new_collection_name']);
    if (!empty($collection_name)) {
        $stmt = $conn->prepare("INSERT INTO collections (user_id, name) VALUES (?, ?)");
        $stmt->bind_param("is", $_SESSION['user_id'], $collection_name);
        $stmt->execute();
        redirect("photo.php?id=$photo_id"); // Refresh untuk menampilkan koleksi baru
    }
}

// Proses penyimpanan foto ke koleksi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_to_collection' && is_logged_in()) {
    $collection_id = $_POST['collection_id'];
    // Cek apakah foto sudah ada di koleksi ini
    $stmt = $conn->prepare("SELECT id FROM saved_photos WHERE user_id = ? AND photo_id = ? AND collection_id = ?");
    $stmt->bind_param("iii", $_SESSION['user_id'], $photo_id, $collection_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 0) {
        // Jika belum ada, simpan
        $stmt = $conn->prepare("INSERT INTO saved_photos (user_id, photo_id, collection_id) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $_SESSION['user_id'], $photo_id, $collection_id);
        $stmt->execute();
    }
    redirect("photo.php?id=$photo_id");
}

// --- LOGIKA UNTUK FITUR LIKE ---
 $user_liked = false;
if (is_logged_in()) {
    $stmt = $conn->prepare("SELECT id FROM likes WHERE user_id = ? AND photo_id = ?");
    $stmt->bind_param("ii", $_SESSION['user_id'], $photo_id);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) { $user_liked = true; }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_like' && is_logged_in()) {
    if ($user_liked) {
        $stmt = $conn->prepare("DELETE FROM likes WHERE user_id = ? AND photo_id = ?");
        $stmt->bind_param("ii", $_SESSION['user_id'], $photo_id);
    } else {
        $stmt = $conn->prepare("INSERT INTO likes (user_id, photo_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $_SESSION['user_id'], $photo_id);
    }
    $stmt->execute();
    redirect("photo.php?id=$photo_id");
}

// --- LOGIKA UNTUK KOMENTAR ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_comment' && is_logged_in()) {
    $comment_text = trim($_POST['comment']);
    if (!empty($comment_text)) {
        $stmt = $conn->prepare("INSERT INTO comments (user_id, photo_id, comment) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $_SESSION['user_id'], $photo_id, $comment_text);
        $stmt->execute();
    }
    redirect("photo.php?id=$photo_id");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($photo['title']); ?> - Gallery Clone</title>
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
                <?php if (is_logged_in()): ?>
                    <span>Selamat datang, <strong><?php echo escape($_SESSION['username']); ?></strong></span>
                    <a href="collections.php" class="btn">Koleksi Saya</a>
                    <a href="upload.php" class="btn">Upload Foto</a>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <main class="container">

<div class="photo-detail-container">
    <div class="photo-detail-image">
        <img src="uploads/<?php echo escape($photo['file_name']); ?>" alt="<?php echo escape($photo['title']); ?>">
    </div>
    <div class="photo-detail-info">
        <h1><?php echo escape($photo['title']); ?></h1>
        <p>Diunggah oleh <strong><?php echo escape($photo['username']); ?></strong></p>

        <div class="photo-actions">
            <!-- FITUR SIMPAN -->
            <?php if (is_logged_in() && !empty($user_collections)): ?>
                <form action="photo.php?id=<?php echo $photo_id; ?>" method="post" style="display:inline;">
                    <input type="hidden" name="action" value="save_to_collection">
                    <select name="collection_id" required>
                        <option value="" disabled selected>Simpan ke Koleksi...</option>
                        <?php foreach($user_collections as $collection): ?>
                            <option value="<?php echo $collection['id']; ?>"><?php echo escape($collection['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Simpan</button>
                </form>
            <?php elseif(is_logged_in()): ?>
                 <p><a href="collections.php">Buat koleksi terlebih dahulu untuk menyimpan foto.</a></p>
            <?php else: ?>
                <p><a href="login.php">Login</a> untuk menyimpan foto.</p>
            <?php endif; ?>

            <!-- FITUR LIKE -->
            <?php if (is_logged_in()): ?>
                <form action="photo.php?id=<?php echo $photo_id; ?>" method="post" style="display:inline;">
                    <input type="hidden" name="action" value="toggle_like">
                    <button type="submit"><?php echo $user_liked ? 'Unlike' : 'Like'; ?> (<?php echo $like_count; ?>)</button>
                </form>
            <?php else: ?>
                <span>Like (<?php echo $like_count; ?>) - <a href="login.php">Login untuk like</a></span>
            <?php endif; ?>

            <button onclick="sharePhoto()">Bagikan</button>

            <!-- FITUR EDIT/HAPUS -->
            <?php if ($can_edit_delete): ?>
                <a href="edit_photo.php?id=<?php echo $photo['id']; ?>" class="edit-btn">Edit Judul</a>
                <a href="delete_photo.php?id=<?php echo $photo['id']; ?>" class="delete-btn" onclick="return confirm('Apakah Anda yakin ingin menghapus foto ini?');">Hapus Foto</a>
            <?php endif; ?>
        </div>

        <!-- FORM UNTUK MEMBUAT KOLEKSI BARU -->
        <?php if (is_logged_in()): ?>
        <div class="create-collection-form">
            <h4>Buat Koleksi Baru</h4>
            <form action="photo.php?id=<?php echo $photo_id; ?>" method="post">
                <input type="hidden" name="action" value="create_collection">
                <input type="text" name="new_collection_name" placeholder="Nama koleksi baru" required>
                <button type="submit">Buat</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="comments-section">
            <h3>Komentar</h3>
            <?php while($comment = $comments_result->fetch_assoc()): ?>
                <div class="comment">
                    <strong><?php echo escape($comment['username']); ?>:</strong>
                    <p><?php echo escape($comment['comment']); ?></p>
                </div>
            <?php endwhile; ?>
            <?php if (is_logged_in()): ?>
                <div class="comment-form">
                    <form action="photo.php?id=<?php echo $photo_id; ?>" method="post">
                        <input type="hidden" name="action" value="add_comment">
                        <div class="form-group">
                            <textarea name="comment" rows="3" placeholder="Tulis komentar..." required></textarea>
                        </div>
                        <div class="form-group">
                            <input type="submit" value="Komentar">
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <p><a href="login.php">Login</a> untuk memberikan komentar.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function sharePhoto() {
    if (navigator.share) {
        navigator.share({
            title: '<?php echo escape($photo['title']); ?>',
            text: 'Lihat foto keren ini di GalleryKu!',
            url: window.location.href
        }).then(() => console.log('Berhasil dibagikan')).catch((error) => console.log('Error sharing:', error));
    } else {
        navigator.clipboard.writeText(window.location.href).then(() => {
            alert('Link foto telah disalin ke clipboard!');
        });
    }
}
</script>

    </main>
    <footer>
        <p>&copy; <?php echo date('Y'); ?> Gallery Clone. Dibuat dengan PHP & MySQLi.</p>
    </footer>
</body>
</html>