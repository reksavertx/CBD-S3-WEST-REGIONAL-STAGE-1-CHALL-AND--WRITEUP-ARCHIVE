<?php

function pdfs_index() {
    $db = getDB();
    $stmt = $db->prepare(
        'SELECT pdfs.*, users.username
         FROM pdfs
         JOIN users ON users.id = pdfs.user_id
         WHERE pdfs.is_public = 1
         ORDER BY pdfs.created_at DESC, pdfs.id DESC
         LIMIT 12'
    );
    $stmt->execute();
    $recent_public = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $own_pdfs = [];
    if (is_logged_in()) {
        $stmt = $db->prepare(
            'SELECT pdfs.*, users.username
             FROM pdfs
             JOIN users ON users.id = pdfs.user_id
             WHERE pdfs.user_id = ?
             ORDER BY pdfs.created_at DESC, pdfs.id DESC'
        );
        $stmt->execute([current_user()['id']]);
        $own_pdfs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $title = 'Home';
    ob_start();
    require __DIR__ . '/../views/pdfs/index.php';
    $content = ob_get_clean();
    require __DIR__ . '/../views/base.php';
}

function pdfs_upload() {
    login_required();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $title = trim($_POST['title'] ?? '');
        $is_public = ($_POST['visibility'] ?? '') === 'public';
        $file = $_FILES['pdf'] ?? null;

        if ($title === '') {
            flash('error', 'Title is required.');
        } elseif (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['name'] === '') {
            flash('error', 'Choose a PDF file to upload.');
        } elseif (!allowed_extension($file['name'])) {
            flash('error', 'Only PDF files are allowed.');
        } else {
            $original_filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
            $ext = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
            $stored_filename = uuid_hex() . '.' . $ext;
            $destination = UPLOAD_FOLDER . '/' . $stored_filename;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $mimetype = 'application/pdf';
                $db = getDB();
                $stmt = $db->prepare(
                    'INSERT INTO pdfs (user_id, title, original_filename, stored_filename, mimetype, is_public)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    current_user()['id'],
                    $title,
                    $original_filename,
                    $stored_filename,
                    $mimetype,
                    (int)$is_public,
                ]);
                flash('success', 'PDF uploaded.');
                header('Location: /');
                exit;
            } else {
                flash('error', 'Failed to save file.');
            }
        }
    }

    $title = 'Upload';
    ob_start();
    require __DIR__ . '/../views/pdfs/upload.php';
    $content = ob_get_clean();
    require __DIR__ . '/../views/base.php';
}

function pdfs_search() {
    $query = trim($_GET['q'] ?? '');
    $matches = null;

    if ($query !== '') {
        $db = getDB();
        $pattern = '%' . $query . '%';
        $params = [$pattern, $pattern];

        $visibility_clause = 'pdfs.is_public = 1';
        if (is_logged_in()) {
            $visibility_clause = '(pdfs.is_public = 1 OR pdfs.user_id = ?)';
            array_unshift($params, current_user()['id']);
        }

        $stmt = $db->prepare(
            "SELECT pdfs.*, users.username
             FROM pdfs
             JOIN users ON users.id = pdfs.user_id
             WHERE {$visibility_clause}
               AND (pdfs.title LIKE ? OR pdfs.original_filename LIKE ?)
             ORDER BY
               CASE WHEN pdfs.title = ? THEN 0 ELSE 1 END,
               pdfs.created_at ASC,
               pdfs.id ASC"
        );
        $stmt->execute(array_merge($params, [$query]));
        $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $title = 'Search';
    ob_start();
    require __DIR__ . '/../views/pdfs/search.php';
    $content = ob_get_clean();
    require __DIR__ . '/../views/base.php';
}

function pdfs_raw($pdf_id) {
    $db = getDB();
    $params = [$pdf_id];

    $visibility_clause = 'pdfs.is_public = 1';
    if (is_logged_in()) {
        $visibility_clause = '(pdfs.is_public = 1 OR pdfs.user_id = ?)';
        $params[] = current_user()['id'];
    }

    $stmt = $db->prepare(
        "SELECT pdfs.*, users.username
         FROM pdfs
         JOIN users ON users.id = pdfs.user_id
         WHERE pdfs.id = ? AND {$visibility_clause}
         LIMIT 1"
    );
    $stmt->execute($params);
    $pdf = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pdf) {
        http_response_code(404);
        header('Content-Type: text/plain');
        echo '404 Not Found';
        return;
    }

    $path = UPLOAD_FOLDER . '/' . $pdf['stored_filename'];
    if (!file_exists($path)) {
        http_response_code(404);
        header('Content-Type: text/plain');
        echo '404 Not Found';
        return;
    }

    header('Content-Type: ' . $pdf['mimetype']);
    header('Content-Disposition: inline; filename="' . addcslashes($pdf['original_filename'], '"\\') . '"');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    readfile($path);
    exit;
}
