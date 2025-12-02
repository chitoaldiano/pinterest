<?php
// db.php

 $host = 'localhost';
 $user = 'root';
 $pass = '';    
 $db_name = 'gallery_app';

 $conn = new mysqli($host, $user, $pass, $db_name);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

 $conn->set_charset("utf8mb4");
?>