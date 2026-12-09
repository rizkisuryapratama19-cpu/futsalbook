
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// MENGAMANKAN OUTPUT
function e($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// FORMAT RUPIAH
function rupiah($value) {

    return 'Rp ' . number_format(
        (float)$value,
        0,
        ',',
        '.'
    );
}

// REDIRECT
function redirect($url) {

    header('Location: ' . $url);
    exit;
}

// TOKEN KEAMANAN
function csrf_token() {

    if (empty($_SESSION['csrf_token'])) {

        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );

    }

    return $_SESSION['csrf_token'];
}

// VALIDASI TOKEN
function verify_csrf() {

    $token = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {

        http_response_code(419);

        exit(
            'Permintaan tidak valid. Silakan muat ulang halaman.'
        );

    }
}

// FORMAT TANGGAL
function format_date_id($date) {

    if (!$date) {
        return '-';
    }

    $bulan = [
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    ];

    $time = strtotime($date);

    return date('d', $time) . ' ' .
        $bulan[(int)date('n', $time)] . ' ' .
        date('Y', $time);
}
