<?php
// ── Session Hardening ──
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek autentikasi admin
$isAjaxReq = isset($_GET['action']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

if (empty($_SESSION['ppid_admin'])) {
    if ($isAjaxReq) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Sesi login telah berakhir. Silakan muat ulang halaman dan login kembali.']);
        exit;
    }
    header('Location: ../login.php');
    exit;
}

// ── Auto-Logout: Maksimal 15 menit tanpa aktivitas ──
$sessionTimeout = 15 * 60; // 15 menit dalam detik

if (isset($_SESSION['ppid_last_activity'])) {
    $elapsed = time() - $_SESSION['ppid_last_activity'];
    if ($elapsed > $sessionTimeout) {
        // Sesi kedaluwarsa karena tidak ada aktivitas
        unset($_SESSION['ppid_admin'], $_SESSION['ppid_admin_id'], $_SESSION['ppid_admin_name'], $_SESSION['ppid_role'], $_SESSION['ppid_permissions'], $_SESSION['ppid_login_time'], $_SESSION['ppid_last_activity']);
        session_destroy();
        if ($isAjaxReq) {
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Sesi login telah kedaluwarsa. Silakan login kembali.']);
            exit;
        }
        header('Location: ../login.php?msg=session_expired');
        exit;
    }
}
// Perbarui waktu aktivitas terakhir setiap kali halaman diakses
$_SESSION['ppid_last_activity'] = time();

// Tangani aksi logout manual
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['ppid_admin'], $_SESSION['ppid_admin_id'], $_SESSION['ppid_admin_name'], $_SESSION['ppid_role'], $_SESSION['ppid_permissions'], $_SESSION['ppid_login_time'], $_SESSION['ppid_last_activity']);
    session_destroy();
    header('Location: ../login.php?msg=logged_out');
    exit;
}

// ── Helper Hak Akses & Peran Pengguna ──
function ppid_is_super_admin() {
    $role = strtoupper(trim($_SESSION['ppid_role'] ?? ''));
    return $role === 'SUPER_ADMIN' || $role === 'ADMINISTRATOR';
}

function ppid_can_access($menuKey) {
    if (ppid_is_super_admin()) {
        return true;
    }
    $permissions = $_SESSION['ppid_permissions'] ?? [];
    if (!is_array($permissions)) {
        $permissions = json_decode($permissions, true) ?: [];
    }
    if (in_array('*', $permissions)) {
        return true;
    }
    return in_array($menuKey, $permissions);
}

