<?php
// functions.php

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function escape($html) {
    return htmlspecialchars($html, ENT_QUOTES, 'UTF-8');
}
?>