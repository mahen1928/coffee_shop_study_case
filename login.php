<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';
/** @var mysqli $conn */

if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role'] === 'manajerial' ? 'laporan_mis.php' : 'index.php'));
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn, "SELECT id_user, nama_lengkap, username, password, role FROM users WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id_user'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] === 'manajerial') {
            header("Location: laporan_mis.php");
        } else {
            header("Location: index.php");
        }
        exit;
    } else {
        $error = "Username atau kata sandi salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login Sistem — Ayam Geprek Bejo</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] },
          colors: {
            cream: '#FAF7F2', latte: '#F2ECE1', espresso: '#2C1E16',
            mocha: '#4A3528', terracotta: '#C85A32', terracottaDark: '#A84622',
            sage: '#4A6B5D', sageLight: '#E6EFEA'
          }
        }
      }
    }
  </script>
</head>
<body class="min-h-screen bg-cream flex items-center justify-center p-4 antialiased">

  <div class="w-full max-w-md bg-white rounded-3xl shadow-lg border border-stone-200 overflow-hidden">
    <div class="bg-espresso text-cream p-6 text-center">
      <div class="w-14 h-14 rounded-2xl bg-terracotta flex items-center justify-center text-white text-2xl mx-auto mb-3 shadow">
        <i class="fa-solid fa-drumstick-bite"></i>
      </div>
      <h1 class="font-extrabold text-xl tracking-tight">Ayam Geprek Bejo</h1>
      <p class="text-xs text-stone-300 mt-1">Sistem Informasi Manajemen & Kasir Terintegrasi</p>
    </div>

    <div class="p-6 space-y-5">
      <?php if ($error) : ?>
        <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs font-bold flex items-center gap-2">
          <i class="fa-solid fa-circle-exclamation"></i>
          <span><?= htmlspecialchars($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" class="space-y-4">
        <div>
          <label class="block text-xs font-bold text-espresso mb-1.5">Username</label>
          <div class="relative">
            <i class="fa-solid fa-user absolute left-3.5 top-3 text-stone-400 text-sm"></i>
            <input type="text" name="username" required autofocus placeholder="Masukkan username..." class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-cream border border-stone-200 text-sm font-semibold focus:outline-none focus:border-terracotta" />
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold text-espresso mb-1.5">Kata Sandi</label>
          <div class="relative">
            <i class="fa-solid fa-lock absolute left-3.5 top-3 text-stone-400 text-sm"></i>
            <input type="password" name="password" required placeholder="••••••••" class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-cream border border-stone-200 text-sm font-semibold focus:outline-none focus:border-terracotta" />
          </div>
        </div>

        <button type="submit" class="w-full py-3 rounded-xl bg-terracotta hover:bg-terracottaDark text-white font-bold text-sm shadow transition">
          Masuk ke Sistem
        </button>
      </form>

      <div class="pt-4 border-t border-stone-100 text-[11px] text-stone-500 space-y-1">
        <div class="font-bold text-espresso">Akun Uji Coba (Password: <code class="bg-cream px-1.5 py-0.5 rounded">password</code>):</div>
        <div>• <strong>Kasir (TPS):</strong> username <code class="bg-cream px-1.5 py-0.5 rounded">kasir</code></div>
        <div>• <strong>Manajerial (MIS/Full):</strong> username <code class="bg-cream px-1.5 py-0.5 rounded">manajer</code></div>
      </div>
    </div>
  </div>

</body>
</html>