<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Wonder PDFs') ?></title>
    <link rel="stylesheet" href="/static/css/style.css">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="/">Wonder PDFs</a>
        <nav>
            <a href="/search">Search</a>
            <a href="/report">Report</a>
            <?php if (is_logged_in()): ?>
                <a href="/upload">Upload</a>
                <span class="user"><?= e(current_user()['username']) ?></span>
                <form action="/logout" method="post">
                    <button type="submit">Logout</button>
                </form>
            <?php else: ?>
                <a href="/login">Login</a>
                <a href="/register">Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="shell">
        <?php $flash = get_flash(); if ($flash): ?>
            <div class="flash-list">
                <p class="flash <?= e($flash[0]) ?>"><?= e($flash[1]) ?></p>
            </div>
        <?php endif; ?>

        <?= $content ?? '' ?>
    </main>
</body>
</html>
