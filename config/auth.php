<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Wajib login untuk mengakses halaman
 */
function wajib_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

/**
 * Wajib role tertentu (misal: 'manajerial')
 */
function wajib_role(string $role_diizinkan) {
    wajib_login();
    if (($_SESSION['role'] ?? '') !== $role_diizinkan) {
        header("Location: index.php?pesan_akses=ditolak");
        exit;
    }
}

/**
 * Proteksi endpoint API (mengembalikan JSON 401/403, bukan redirect HTML)
 */
function wajib_login_api(?string $role_diizinkan = null) {
    if (!isset($_SESSION['user_id'])) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode(["status" => "error", "pesan" => "Sesi berakhir. Silakan login kembali."]);
        exit;
    }
    if ($role_diizinkan !== null && ($_SESSION['role'] ?? '') !== $role_diizinkan) {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode(["status" => "error", "pesan" => "Akses ditolak. Fitur ini khusus Manajerial."]);
        exit;
    }
}