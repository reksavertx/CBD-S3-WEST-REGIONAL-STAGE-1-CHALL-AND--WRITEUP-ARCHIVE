<?php

function current_user() {
    return $GLOBALS['current_user'] ?? null;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function login_required() {
    if (!is_logged_in()) {
        flash('error', 'Please log in first.');
        header('Location: /login');
        exit;
    }
}

function flash($category, $message) {
    $_SESSION['_flash'] = [$category, $message];
}

function get_flash() {
    if (isset($_SESSION['_flash'])) {
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }
    return null;
}

function uuid_hex() {
    return bin2hex(random_bytes(16));
}

function allowed_extension($filename) {
    if (strpos($filename, '.') === false) {
        return false;
    }
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, ALLOWED_EXTENSIONS, true);
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
