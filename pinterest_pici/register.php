<?php
session_start();
require_once 'db.php';
require_once 'functions.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Gallery Clone</title>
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
                <a href="login.php">Login</a>
                <a href="register.php">Daftar</a>
            </div>
        </div>
    </nav>
    <main class="container">

<div class="form-container">
    <h2>Daftar Akun</h2>
    <?php
    $errors = [];
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);

        if (empty($username) || empty($password)) {
            $errors[] = "Username dan password wajib diisi.";
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $errors[] = "Username sudah digunakan.";
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
                $stmt->bind_param("ss", $username, $password_hash);
                
                if ($stmt->execute()) {
                    redirect('login.php?registered=1');
                } else {
                    $errors[] = "Terjadi kesalahan. Silakan coba lagi.";
                }
            }
            $stmt->close();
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
    <form action="register.php" method="post">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" name="username" id="username" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" name="password" id="password" required>
        </div>
        <div class="form-group">
            <input type="submit" value="Daftar">
        </div>
    </form>
</div>

    </main>
    <footer>
        <p>&copy; <?php echo date('Y'); ?> Gallery Clone. Dibuat dengan PHP & MySQLi.</p>
    </footer>
</body>
</html>