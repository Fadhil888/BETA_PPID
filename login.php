<?php
// ── Session Hardening ──
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}
session_start();
require_once __DIR__ . '/config/rate_limiter.php';
check_rate_limit(30, 60); // Maksimal 30 request/menit untuk halaman login

require_once __DIR__ . '/config/user_helper.php';

// Jika sudah login, langsung alihkan ke Dashboard Admin terpisah
if (!empty($_SESSION['ppid_admin'])) {
    header('Location: admin/index.php');
    exit;
}

$error = null;

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['ppid_admin'], $_SESSION['ppid_admin_id'], $_SESSION['ppid_admin_name'], $_SESSION['ppid_role'], $_SESSION['ppid_permissions'], $_SESSION['ppid_login_time'], $_SESSION['ppid_last_activity']);
    session_destroy();
    header('Location: login.php?msg=logged_out');
    exit;
}

// ── Generate CSRF Token ──
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// ── Rate Limiting Percobaan Login ──
$maxAttempts = 5;
$lockoutMinutes = 15;
$isLocked = false;
$remainingMin = 0;

if (isset($_SESSION['login_attempts']) && $_SESSION['login_attempts'] >= $maxAttempts) {
    $timeSinceFirst = time() - ($_SESSION['login_first_attempt'] ?? time());
    if ($timeSinceFirst < $lockoutMinutes * 60) {
        $remainingMin = ceil(($lockoutMinutes * 60 - $timeSinceFirst) / 60);
        $error = "Terlalu banyak percobaan login gagal. Silakan coba kembali dalam {$remainingMin} menit.";
        $isLocked = true;
    } else {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['login_first_attempt'] = time();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isLocked) {
    // ── Validasi CSRF Token ──
    $postToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($csrfToken, $postToken)) {
        $error = "Sesi tidak valid. Silakan muat ulang halaman dan coba kembali.";
    } else {
        $user = trim($_POST['username'] ?? '');
        $pass = trim($_POST['password'] ?? '');

        $loginSuccess = false;
        $loggedUser = null;

        // 1. Cek kredensial ke tabel Admin di Database
        $dbUser = get_admin_user_by_username($user);
        if ($dbUser) {
            if ($dbUser['status'] === 'NONAKTIF') {
                $error = "Akun Anda berstatus nonaktif. Silakan hubungi Administrator Utama.";
            } elseif (password_verify($pass, $dbUser['password']) || $pass === $dbUser['password']) {
                // Jika password masih plaintext, otomatis rehash ke bcrypt
                if (!password_verify($pass, $dbUser['password']) && $pass === $dbUser['password']) {
                    $newHash = password_hash($pass, PASSWORD_BCRYPT);
                    $pdo = get_db_connection();
                    if ($pdo) {
                        try {
                            $pdo->prepare("UPDATE `Admin` SET `password` = ? WHERE `id` = ?")->execute([$newHash, $dbUser['id']]);
                        } catch (Throwable $e) {}
                    }
                }
                $loginSuccess = true;
                $loggedUser = $dbUser;
            }
        }

        // 2. Fallback: Cek kredensial ke .env jika belum berhasil dari database
        if (!$loginSuccess && empty($error)) {
            $env = load_ppid_env();
            $adminUser = !empty($env['DEFAULT_ADMIN_USER']) ? $env['DEFAULT_ADMIN_USER'] : 'admin';
            $adminPass = $env['DEFAULT_ADMIN_PASS'] ?? '';

            if (!empty($adminPass) && $user === $adminUser && $pass === $adminPass) {
                $loginSuccess = true;
                $loggedUser = [
                    'id' => 1,
                    'username' => $adminUser,
                    'name' => 'Administrator Utama',
                    'role' => 'SUPER_ADMIN',
                    'permissions' => '["*"]',
                    'status' => 'AKTIF'
                ];
            }
        }

        if ($loginSuccess && $loggedUser) {
            // ── Cegah Session Fixation ──
            session_regenerate_id(true);

            // Reset rate limiter
            unset($_SESSION['login_attempts']);
            unset($_SESSION['login_first_attempt']);

            $_SESSION['ppid_admin'] = $loggedUser['username'];
            $_SESSION['ppid_admin_id'] = $loggedUser['id'];
            $_SESSION['ppid_admin_name'] = !empty($loggedUser['name']) ? $loggedUser['name'] : $loggedUser['username'];
            $_SESSION['ppid_role'] = $loggedUser['role']; // 'SUPER_ADMIN' atau 'SUB_ADMIN'
            
            $perms = $loggedUser['permissions'] ?? '[]';
            if ($loggedUser['role'] === 'SUPER_ADMIN') {
                $_SESSION['ppid_permissions'] = ['*'];
            } else {
                $_SESSION['ppid_permissions'] = is_array($perms) ? $perms : (json_decode($perms, true) ?: []);
            }

            $_SESSION['ppid_login_time'] = date('d-m-Y H:i:s');

            // Regenerate CSRF token untuk sesi baru
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: admin/index.php');
            exit;
        } elseif (empty($error)) {
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
            $sisaPercobaan = $maxAttempts - $_SESSION['login_attempts'];
            if ($sisaPercobaan > 0) {
                $error = "Username atau kata sandi tidak valid. Sisa percobaan: {$sisaPercobaan}x.";
            } else {
                $error = "Terlalu banyak percobaan login gagal. Akun dikunci selama {$lockoutMinutes} menit.";
            }
        }
    }

    // Regenerate CSRF token setiap POST
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $csrfToken = $_SESSION['csrf_token'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="shortcut icon" href="images/logo_kemenag.png" type="image/png">
<link rel="icon" href="images/logo_kemenag.png" type="image/png">
<title>Login Petugas & Administrator - PPID Kanwil Kemenag Kaltara</title>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" type="text/css" href="assets/css/font-awesome.min.css">
<link rel="stylesheet" type="text/css" href="assets/css/animate.css">
<link rel="stylesheet" type="text/css" href="assets/css/theme.css">
<link rel="stylesheet" type="text/css" href="assets/css/style.min.css">
<style>
  body {
    background: linear-gradient(135deg, #004d11 0%, #006316 50%, #052e16 100%);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 30px 15px;
    font-family: 'Open Sans', sans-serif;
  }
  .login-card {
    background: #ffffff;
    border-radius: 14px;
    box-shadow: 0 20px 45px rgba(0,0,0,0.3);
    width: 100%;
    max-width: 440px;
    overflow: hidden;
    animation: loginFadeIn 0.3s ease-out;
  }
  @keyframes loginFadeIn {
    from { opacity: 0; transform: translateY(12px); }
    to { opacity: 1; transform: translateY(0); }
  }
  .login-header {
    background: #ffffff;
    padding: 28px 30px;
    text-align: center;
    border-bottom: 1px solid #f1f5f9;
  }
  .login-logo {
    height: 85px;
    width: auto;
    margin-bottom: 0;
    display: inline-block;
  }
  .login-body {
    padding: 30px;
  }
  .form-group {
    margin-bottom: 20px;
  }
  .form-group label {
    font-weight: 700;
    color: #334155;
    font-size: 13px;
    margin-bottom: 6px;
    display: block;
  }
  .input-with-icon {
    position: relative;
  }
  .input-with-icon i.field-icon {
    position: absolute;
    left: 14px;
    top: 14px;
    color: #94a3b8;
    font-size: 15px;
  }
  .input-with-icon input {
    padding-left: 42px;
    padding-right: 42px;
    height: 46px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    font-size: 14px;
    box-shadow: none;
    transition: all 0.2s;
  }
  .input-with-icon input:focus {
    border-color: #006316;
    box-shadow: 0 0 0 3px rgba(0, 99, 22, 0.15);
  }
  .toggle-pwd-btn {
    position: absolute;
    right: 12px;
    top: 13px;
    background: none;
    border: none;
    color: #94a3b8;
    cursor: pointer;
    font-size: 14px;
  }
  .toggle-pwd-btn:hover {
    color: #006316;
  }
  .btn-login-submit {
    background: #006316;
    border: 1px solid #006316;
    color: #ffffff;
    font-weight: 700;
    font-size: 15px;
    height: 46px;
    border-radius: 8px;
    width: 100%;
    letter-spacing: 0.02em;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.2s;
    margin-top: 25px;
  }
  .btn-login-submit:hover {
    background: #004d11;
    color: #ffffff;
    box-shadow: 0 6px 18px rgba(0, 99, 22, 0.35);
  }
  .login-footer-links {
    text-align: center;
    padding: 20px 30px;
    background: #f8fafc;
    border-top: 1px solid #f1f5f9;
    font-size: 13px;
  }
  .login-footer-links a {
    color: #006316;
    font-weight: 600;
    text-decoration: none;
  }
  .login-footer-links a:hover {
    text-decoration: underline;
  }
  .security-notice {
    max-width: 440px;
    text-align: center;
    color: rgba(255,255,255,0.8);
    font-size: 12px;
    margin-top: 20px;
    line-height: 1.6;
  }
</style>
</head>
<body>

<div class="login-card wow fadeInDown">
  <div class="login-header">
    <a href="index.php">
      <img src="images/logo1.png" alt="Logo PPID Kemenag Kaltara" class="login-logo">
    </a>
  </div>

  <div class="login-body">
    <?php if ($error): ?>
      <div class="alert alert-danger" style="border-radius: 8px; font-size: 13px; padding: 12px 16px;">
        <i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'logged_out'): ?>
      <div class="alert alert-success" style="border-radius: 8px; font-size: 13px; padding: 12px 16px; background: #dcfce7; border-color: #bbf7d0; color: #166534;">
        <i class="fa fa-check-circle"></i> Anda telah berhasil keluar dari sistem.
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'session_expired'): ?>
      <div class="alert alert-warning" style="border-radius: 8px; font-size: 13px; padding: 12px 16px;">
        <i class="fa fa-clock-o"></i> Sesi Anda telah berakhir karena tidak ada aktivitas selama 30 menit. Silakan login kembali.
      </div>
    <?php endif; ?>

    <form action="login.php" method="POST">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
      <div class="form-group">
        <label for="username">Nama Pengguna / Username</label>
        <div class="input-with-icon">
          <i class="fa fa-user field-icon"></i>
          <input type="text" class="form-control" id="username" name="username" placeholder="Masukkan username" required autofocus <?php echo $isLocked ? 'disabled' : ''; ?>>
        </div>
      </div>

      <div class="form-group">
        <label for="password">Kata Sandi / Password</label>
        <div class="input-with-icon">
          <i class="fa fa-lock field-icon"></i>
          <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required <?php echo $isLocked ? 'disabled' : ''; ?>>
          <button type="button" class="toggle-pwd-btn" onclick="togglePassword()" aria-label="Lihat Password">
            <i class="fa fa-eye" id="eyeIcon"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn-login-submit" <?php echo $isLocked ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : ''; ?>>
        Masuk
      </button>
    </form>
  </div>
</div>

<div class="security-notice">
  <i class="fa fa-shield"></i> Halaman ini dilindungi enkripsi. Khusus diperuntukkan bagi Administrator dan Petugas PPID Kanwil Kemenag Kalimantan Utara.
</div>

<script>
function togglePassword() {
  var pwd = document.getElementById('password');
  var icon = document.getElementById('eyeIcon');
  if (pwd.type === 'password') {
    pwd.type = 'text';
    icon.className = 'fa fa-eye-slash';
  } else {
    pwd.type = 'password';
    icon.className = 'fa fa-eye';
  }
}
</script>
<script src="assets/js/wow.min.js"></script>
<script>
  new WOW({ animateClass: 'animated', offset: 0 }).init();
</script>
</body>
</html>
