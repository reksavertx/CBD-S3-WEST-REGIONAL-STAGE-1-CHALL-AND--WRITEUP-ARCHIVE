<?php

function auth_register() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '') {
            flash('error', 'Username is required.');
        } elseif ($password === '') {
            flash('error', 'Password is required.');
        } else {
            $db = getDB();
            $stmt = $db->prepare('SELECT id FROM users WHERE username = ?');
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                flash('error', 'Username is already registered.');
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
                $stmt->execute([$username, $password_hash]);
                $user_id = $db->lastInsertId();

                $_SESSION = [];
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user_id;
                flash('success', 'Account created.');
                header('Location: /');
                exit;
            }
        }
    }

    $title = 'Register';
    ob_start();
    require __DIR__ . '/../views/auth/register.php';
    $content = ob_get_clean();
    require __DIR__ . '/../views/base.php';
}

function auth_login() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            flash('error', 'Invalid username or password.');
        } else {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            flash('success', 'Logged in.');
            header('Location: /');
            exit;
        }
    }

    $title = 'Login';
    ob_start();
    require __DIR__ . '/../views/auth/login.php';
    $content = ob_get_clean();
    require __DIR__ . '/../views/base.php';
}

function auth_logout() {
    $_SESSION = [];
    session_destroy();
    flash('success', 'Logged out.');
    header('Location: /login');
    exit;
}
