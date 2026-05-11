<?php

define('SCHEMA', "
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS pdfs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    title TEXT NOT NULL,
    original_filename TEXT NOT NULL,
    stored_filename TEXT UNIQUE NOT NULL,
    mimetype TEXT NOT NULL,
    is_public INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_pdfs_title ON pdfs (title);
CREATE INDEX IF NOT EXISTS idx_pdfs_visibility ON pdfs (is_public, user_id);

CREATE TABLE IF NOT EXISTS migrations (
    name TEXT PRIMARY KEY,
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
");

function getDB() {
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . DATABASE_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON');
    }
    return $db;
}

function initDB() {
    $db = getDB();
    $db->exec(SCHEMA);
    runMigrations();
}

function runMigrations() {
    applyMigration('001_seed_admin_account_and_upload', 'seedAdminAccountAndUpload');
}

function applyMigration($name, $callback) {
    $db = getDB();
    $stmt = $db->prepare('SELECT 1 FROM migrations WHERE name = ?');
    $stmt->execute([$name]);
    if ($stmt->fetch()) {
        return;
    }
    $applied = $callback();
    if ($applied !== false) {
        $stmt = $db->prepare('INSERT OR IGNORE INTO migrations (name) VALUES (?)');
        $stmt->execute([$name]);
    }
}

function seedAdminAccountAndUpload() {
    $username = ADMIN_USERNAME;
    $password = ADMIN_PASSWORD;
    if (!$username || !$password) {
        return false;
    }

    $db = getDB();
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $db->prepare('INSERT OR IGNORE INTO users (username, password_hash) VALUES (?, ?)');
    $stmt->execute([$username, $password_hash]);

    $stmt = $db->prepare('UPDATE users SET password_hash = ? WHERE username = ?');
    $stmt->execute([$password_hash, $username]);

    $stmt = $db->prepare('SELECT id FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    $admin_id = $user['id'];

    $stored_filename = 'admin_seed.pdf';
    $original_filename = ADMIN_UPLOAD_FILENAME;
    $title = FLAG;
    $destination = UPLOAD_FOLDER . '/' . $stored_filename;

    $pdf = "%PDF-1.0\n"
         . "1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n"
         . "2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
         . "3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 1 1]>>endobj\n"
         . "xref\n0 4\n"
         . "0000000000 65535 f \n"
         . "0000000009 00000 n \n"
         . "0000000058 00000 n \n"
         . "0000000115 00000 n \n"
         . "trailer<</Size 4/Root 1 0 R>>\nstartxref\n"
         . "188\n%%EOF\n";
    file_put_contents($destination, $pdf);

    $stmt = $db->prepare(
        'INSERT OR IGNORE INTO pdfs (user_id, title, original_filename, stored_filename, mimetype, is_public)
         VALUES (?, ?, ?, ?, ?, 0)'
    );
    $stmt->execute([$admin_id, $title, $original_filename, $stored_filename, 'application/pdf']);

    $stmt = $db->prepare(
        'UPDATE pdfs SET user_id = ?, title = ?, original_filename = ?, mimetype = ?, is_public = 0
         WHERE stored_filename = ?'
    );
    $stmt->execute([$admin_id, $title, $original_filename, 'application/pdf', $stored_filename]);

    return true;
}
