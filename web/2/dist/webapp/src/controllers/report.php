<?php

function report_index() {
    $url = trim($_POST['url'] ?? $_GET['url'] ?? '');

    if ($_SERVER['REQUEST_METHOD'] === 'POST' || $url !== '') {
        if (!preg_match('#^https?://#', $url)) {
            flash('error', 'Report URL must start with http:// or https://.');
        } elseif (report_to_bot($url, forwarded_for_header())) {
            flash('success', 'Report sent to the bot.');
        } else {
            flash('error', 'Bot could not visit that URL.');
        }
    }

    $title = 'Report';
    ob_start();
    require __DIR__ . '/../views/report.php';
    $content = ob_get_clean();
    require __DIR__ . '/../views/base.php';
}

function forwarded_for_header() {
    $remote_addr = $_SERVER['REMOTE_ADDR'] ?? '';
    return $remote_addr;
}

function report_to_bot($url, $forwarded_for) {
    $bot_url = rtrim(BOT_URL, '/');
    $visit_url = $bot_url . '/visit?' . http_build_query(['url' => $url]);

    $context_opts = [
        'http' => [
            'timeout' => 5,
            'ignore_errors' => true,
        ],
    ];
    if ($forwarded_for !== '') {
        $context_opts['http']['header'] = "X-Forwarded-For: {$forwarded_for}\r\n";
    }

    $context = stream_context_create($context_opts);
    $response = @file_get_contents($visit_url, false, $context);

    if ($response === false) {
        return false;
    }

    if (isset($http_response_header)) {
        $status = $http_response_header[0] ?? '';
        return preg_match('#^HTTP/\d\.\d 2\d\d#', $status) === 1;
    }

    return false;
}
