<?php
session_start();
require_once 'db.php';
require_once 'functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

// Ambil semua koleksi milik user
 $stmt = $conn->prepare("SELECT * FROM collections WHERE user_id = ? ORDER BY created_at DESC");
 $stmt->bind_param("i", $_SESSION['user_id']);
 $stmt->execute();
 $collections_result = $stmt->get_result();

// Ambil foto untuk koleksi yang dipilih (jika ada)
 $photos_in_collection = [];
 $selected_collection_name = '';
if (isset($_GET['collection_id']) && is_numeric($_GET['collection_id'])) {
    $collection_id = $_GET['collection_id'];
    
    // Ambil nama koleksi
    $stmt = $conn->prepare("SELECT name FROM collections WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $collection_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $selected_collection_name = $result->fetch_assoc()['name'];
    }

    // Ambil foto di dalam koleksi tersebut
    $sql = "SELECT p.* FROM photos p
            JOIN saved_photos sp ON p.id = sp.photo_id
            WHERE sp.collection_id = ? AND sp.user_id = ?
            ORDER BY sp.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $collection_id, $_SESSION['user_id']);
    $stmt->execute();
    $photos_in_collection = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koleksi Saya - Gallery Clone</title>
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
                <a href="collections.php" class="btn">Koleksi Saya</a>
                <a href="upload.php" class="btn">Upload Foto</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>
    <main class="container" style="display: flex; gap: 30px;">
        <div class="collections-sidebar">
            <h3>Koleksi Saya</h3>
            <a href="collections.php">Semua Koleksi</a>
            <ul>
                <?php while($collection = $collections_result->fetch_assoc()): ?>
                    <li>
                        <a href="?collection_id=<?php echo $collection['id']; ?>">
                            <?php echo escape($collection['name']); ?>
                        </a>
                    </li>
                <?php endwhile; ?>
            </ul>
        </div>

        <div class="collection-content">
            <?php if ($selected_collection_name): ?>
                <h2>Foto dalam koleksi: "<?php echo escape($selected_collection_name); ?>"</h2>
                <div class="pinterest-grid">
                    <?php if ($photos_in_collection->num_rows > 0): ?>
                        <?php while($row = $photos_in_collection->fetch_assoc()): ?>
                            <div class="pin-card">
                                <a href="photo.php?id=<?php echo $row['id']; ?>">
                                    <img src="uploads/<?php echo escape($row['file_name']); ?>" alt="<?php echo escape($row['title']); ?>">
                                </a>
                                <div class="pin-card-content">
                                    <h3 class="pin-card-title"><?php echo escape($row['title']); ?></h3>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>Koleksi ini masih kosong.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                 <h2>Pilih koleksi dari daftar di sebelah kiri untuk melihat fotonya.</h2>
            <?php endif; ?>
        </div>
    </main>

    <style>
        .collections-sidebar {
            flex: 0 0 250px;
            border-right: 1px solid #eee;
            padding-right: 20px;
        }
        .collections-sidebar ul {
            list-style: none;
            padding: 0;
        }
        .collections-sidebar li a {
            display: block;
            padding: 8px 0;
            text-decoration: none;
            color: #333;
            border-bottom: 1px solid #f0f0f0;
        }
        .collections-sidebar li a:hover {
            font-weight: 600;
        }
        .collection-content {
            flex-grow: 1;
        }
    </style>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Gallery Clone. Dibuat dengan PHP & MySQLi.</p>
    </footer>
</body>
</html>