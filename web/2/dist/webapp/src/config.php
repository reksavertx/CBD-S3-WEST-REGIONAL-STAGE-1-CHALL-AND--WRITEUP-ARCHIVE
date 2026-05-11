<?php

define('INSTANCE_PATH', __DIR__ . '/../instance');
define('DATABASE_PATH', INSTANCE_PATH . '/wonder.sqlite3');
define('UPLOAD_FOLDER', INSTANCE_PATH . '/uploads');
define('MAX_CONTENT_LENGTH', 10 * 1024 * 1024);
define('ALLOWED_EXTENSIONS', ['pdf']);
define('BOT_URL', getenv('BOT_URL') ?: 'http://127.0.0.1:3001');
define('FLAG', getenv('FLAG') ?: 'FLAG{redacted}');
define('ADMIN_USERNAME', getenv('ADMIN_USERNAME') ?: 'admin');
define('ADMIN_PASSWORD', getenv('ADMIN_PASSWORD') ?: 'admin_password_change_me');
define('ADMIN_UPLOAD_FILENAME', getenv('ADMIN_UPLOAD_FILENAME') ?: 'admin-private.pdf');
