<?php
require_once __DIR__ . '/config/koneksi.php';
/** @var mysqli $conn */
require_once __DIR__ . '/config/auth.php';
wajib_role('manajerial');
if (!is_dir('uploads/nota')) {
    mkdir('uploads/nota', 0777, true);
}

$halaman_aktif = basename($_SERVER['PHP_SELF']);
$pesan = "";
$error = "";

// Ambil sesi kas aktif (jika ada)
$qSesi = mysqli_query($conn, "SELECT * FROM sesi_kas WHERE status = 'Buka' ORDER BY id_sesi DESC LIMIT 1");
$sesiAktif = mysqli_fetch_assoc($qSesi);

// 1. Pembelian Bahan Baku: mengurangi kas sesi + menambah stok bahan + simpan nota
if (isset($_POST['beli_bahan'])) {
    if (!$sesiAktif) {
        $error = "Buka sesi kas harian terlebih dahulu sebelum mencatat pembelian bahan baku.";
    } else {
        $id_sesi = (int)$sesiAktif['id_sesi'];
        $id_bahan = (int)$_POST['id_bahan'];
        $qty_beli = (float)$_POST['qty_beli'];
        $harga_total = (float)$_POST['harga_total'];
        $keterangan = trim($_POST['keterangan'] ?? 'Pembelian bahan baku');
        $nama_nota = null;

        if ($id_bahan <= 0 || $qty_beli <= 0 || $harga_total <= 0) {
            $error = "Lengkapi bahan baku, jumlah beli, dan nominal yang valid.";
        } elseif (empty($_FILES['bukti_nota']['name'])) {
            $error = "Foto bukti nota wajib diunggah.";
        } else {
            $ext = strtolower(pathinfo($_FILES['bukti_nota']['name'], PATHINFO_EXTENSION));
            $nama_nota = "NOTA_BHN_" . date("Ymd_His") . "_" . bin2hex(random_bytes(3)) . "." . $ext;
            move_uploaded_file($_FILES['bukti_nota']['tmp_name'], "uploads/nota/" . $nama_nota);

            mysqli_begin_transaction($conn);
            try {
                $stmtP = mysqli_prepare($conn, "INSERT INTO pembelian_bahan (id_sesi, id_bahan, qty_beli, harga_total, bukti_nota, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmtP, "iiddss", $id_sesi, $id_bahan, $qty_beli, $harga_total, $nama_nota, $keterangan);
                mysqli_stmt_execute($stmtP);

                $stmtB = mysqli_prepare($conn, "UPDATE bahan_baku SET stok_masuk = stok_masuk + ?, stok_akhir = stok_akhir + ? WHERE id_bahan = ?");
                mysqli_stmt_bind_param($stmtB, "ddi", $qty_beli, $qty_beli, $id_bahan);
                mysqli_stmt_execute($stmtB);

                // Catat juga ke tabel pengeluaran agar saldo kas sesi terpotong otomatis
                $ketOut = "[Bahan Baku] " . $keterangan . " (" . $qty_beli . ")";
                $katOut = "Belanja Bahan Baku";
                $stmtO = mysqli_prepare($conn, "INSERT INTO pengeluaran (id_sesi, keterangan, kategori, nominal, bukti_nota) VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmtO, "issds", $id_sesi, $ketOut, $katOut, $harga_total, $nama_nota);
                mysqli_stmt_execute($stmtO);

                mysqli_commit($conn);
                $pesan = "Pembelian bahan baku tercatat: kas sesi berkurang dan stok bahan bertambah.";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error = "Gagal menyimpan pembelian: " . $e->getMessage();
            }
        }
    }
}

// 2. Penyesuaian Stok Beralasan -> masuk audit_logs (menunggu/disetujui pemilik)
if (isset($_POST['sesuaikan_stok'])) {
    $id_bahan = (int)$_POST['id_bahan'];
    $stok_fisik = (float)$_POST['stok_fisik'];
    $alasan = trim($_POST['alasan'] ?? '');

    if ($id_bahan <= 0 || $stok_fisik < 0 || $alasan === '') {
        $error = "Stok fisik dan alasan penyesuaian wajib diisi.";
    } else {
        $qB = mysqli_query($conn, "SELECT stok_akhir FROM bahan_baku WHERE id_bahan = $id_bahan");
        $rowB = mysqli_fetch_assoc($qB);
        $stok_sistem = (float)$rowB['stok_akhir'];
        $selisih = $stok_fisik - $stok_sistem;
        $idSesiVal = $sesiAktif ? (int)$sesiAktif['id_sesi'] : null;

        mysqli_begin_transaction($conn);
        try {
            $stmtU = mysqli_prepare($conn, "UPDATE bahan_baku SET penyesuaian = penyesuaian + ?, stok_akhir = ? WHERE id_bahan = ?");
            mysqli_stmt_bind_param($stmtU, "ddi", $selisih, $stok_fisik, $id_bahan);
            mysqli_stmt_execute($stmtU);

            $stmtA = mysqli_prepare($conn, "INSERT INTO audit_logs (id_sesi, id_bahan, modul, aksi, nilai_sistem, nilai_fisik, selisih, alasan, status_persetujuan) VALUES (?, ?, 'Inventori Bahan Baku', 'Penyesuaian Stok', ?, ?, ?, ?, 'Menunggu Persetujuan')");
            mysqli_stmt_bind_param($stmtA, "iiddds", $idSesiVal, $id_bahan, $stok_sistem, $stok_fisik, $selisih, $alasan);
            mysqli_stmt_execute($stmtA);

            mysqli_commit($conn);
            $pesan = "Penyesuaian stok tersimpan dan tercatat di Audit Log (menunggu persetujuan pemilik).";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Gagal menyesuaikan stok: " . $e->getMessage();
        }
    }
}

// 3. Persetujuan Pemilik pada Audit Log
if (isset($_POST['setujui_audit'])) {
    $id_audit = (int)$_POST['id_audit'];
    mysqli_query($conn, "UPDATE audit_logs SET status_persetujuan = 'Disetujui Pemilik' WHERE id_audit = $id_audit");
    $pesan = "Item audit #$id_audit telah disetujui oleh pemilik.";
}

// 4. Simpan / Perbarui Resep Menu
if (isset($_POST['simpan_resep'])) {
    $id_menu = (int)$_POST['id_menu'];
    $id_bahan = (int)$_POST['id_bahan'];
    $takaran = (float)$_POST['takaran_per_porsi'];

    if ($id_menu > 0 && $id_bahan > 0 && $takaran > 0) {
        $stmtR = mysqli_prepare($conn, "INSERT INTO resep_menu (id_menu, id_bahan, takaran_per_porsi) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE takaran_per_porsi = VALUES(takaran_per_porsi)");
        mysqli_stmt_bind_param($stmtR, "iid", $id_menu, $id_bahan, $takaran);
        mysqli_stmt_execute($stmtR);
        $pesan = "Resep baku per porsi berhasil disimpan.";
    } else {
        $error = "Pilih menu, bahan baku, dan takaran (> 0).";
    }
}

$bahanList = mysqli_query($conn, "SELECT * FROM bahan_baku ORDER BY nama_bahan ASC");
$bahanSelect = [];
while ($b = mysqli_fetch_assoc($bahanList)) {
    $bahanSelect[] = $b;
}

$menuList = [];
$qMenu = mysqli_query($conn, "SELECT id_menu, nama_menu FROM menu ORDER BY nama_menu ASC");
while ($m = mysqli_fetch_assoc($qMenu)) {
    $menuList[] = $m;
}

$qResep = mysqli_query($conn, "
    SELECT r.id_resep, m.nama_menu, b.nama_bahan, b.satuan, r.takaran_per_porsi
    FROM resep_menu r
    JOIN menu m ON r.id_menu = m.id_menu
    JOIN bahan_baku b ON r.id_bahan = b.id_bahan
    ORDER BY m.nama_menu ASC, b.nama_bahan ASC
");

$qAudit = mysqli_query($conn, "
    SELECT a.*, b.nama_bahan, b.satuan
    FROM audit_logs a
    LEFT JOIN bahan_baku b ON a.id_bahan = b.id_bahan
    ORDER BY a.id_audit DESC
    LIMIT 20
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Inventori Bahan Baku & Resep — Ayam Geprek Bejo</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <link rel="stylesheet" href="assets/css/style.css" />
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
<body class="min-h-screen flex flex-col antialiased bg-cream">

  <header class="bg-espresso text-cream sticky top-0 z-30 shadow-md">
    <div class="max-w-[1500px] mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-terracotta flex items-center justify-center text-white">
          <i class="fa-solid fa-warehouse text-lg"></i>
        </div>
        <div>
          <h1 class="font-extrabold text-lg leading-none">Inventori Bahan Baku & Resep</h1>
          <p class="text-xs text-stone-300 mt-0.5">Stok Awal + Masuk - Keluar ± Penyesuaian • Audit & Persetujuan Pemilik</p>
        </div>
      </div>
      <?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
$role_aktif = $_SESSION['role'] ?? 'kasir';
$nama_user = $_SESSION['nama_lengkap'] ?? 'Pengguna';
?>
      <nav class="flex flex-wrap items-center bg-mocha/70 p-1 rounded-2xl border border-white/10">
        <a href="index.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition <?= $halaman_aktif === 'index.php' ? 'bg-terracotta text-white shadow' : 'text-stone-200 hover:text-white' ?>">
          <i class="fa-solid fa-drumstick-bite"></i>
          <span>Kasir & Order</span>
        </a>
        <a href="sesi_kas.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition <?= $halaman_aktif === 'sesi_kas.php' ? 'bg-terracotta text-white shadow' : 'text-stone-200 hover:text-white' ?>">
          <i class="fa-solid fa-vault"></i>
          <span>Sesi Kas</span>
        </a>
        <a href="riwayat.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition <?= $halaman_aktif === 'riwayat.php' ? 'bg-terracotta text-white shadow' : 'text-stone-200 hover:text-white' ?>">
          <i class="fa-solid fa-receipt"></i>
          <span>Riwayat Transaksi</span>
        </a>

        <?php if ($role_aktif === 'manajerial') : ?>
          <a href="inventori_bahan.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition <?= $halaman_aktif === 'inventori_bahan.php' ? 'bg-terracotta text-white shadow' : 'text-stone-200 hover:text-white' ?>">
            <i class="fa-solid fa-warehouse"></i>
            <span>Bahan Baku</span>
          </a>
          <a href="kelola_menu.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition <?= $halaman_aktif === 'kelola_menu.php' ? 'bg-terracotta text-white shadow' : 'text-stone-200 hover:text-white' ?>">
            <i class="fa-solid fa-boxes-stacked"></i>
            <span>Data Barang</span>
          </a>
          <a href="laporan_mis.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition <?= $halaman_aktif === 'laporan_mis.php' ? 'bg-terracotta text-white shadow' : 'text-stone-200 hover:text-white' ?>">
            <i class="fa-solid fa-chart-pie"></i>
            <span>Laporan MIS</span>
          </a>
        <?php endif; ?>
      </nav>

      <!-- Info Akun & Tombol Logout -->
      <div class="flex items-center gap-3 text-xs text-stone-300">
        <div class="hidden sm:block text-right">
          <div class="font-bold text-cream text-sm"><?= htmlspecialchars($nama_user) ?></div>
          <div class="uppercase tracking-wider text-[10px] font-bold <?= $role_aktif === 'manajerial' ? 'text-amber-300' : 'text-emerald-300' ?>">
            Role: <?= htmlspecialchars($role_aktif) ?>
          </div>
        </div>
        <button type="button" onclick="toggleLogout(true)" class="px-3 py-2 rounded-xl bg-red-600/80 hover:bg-red-600 text-white font-bold flex items-center gap-1.5 transition">
  <i class="fa-solid fa-right-from-bracket"></i>
  <span>Keluar</span>
</button>
      </div>
    </div>
  </header>

  <main class="flex-1 max-w-[1500px] w-full mx-auto p-4 sm:p-6 space-y-6">
    <?php if ($pesan) : ?>
      <div class="p-4 rounded-2xl bg-sageLight border border-sage text-sage font-bold text-sm"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>
    <?php if ($error) : ?>
      <div class="p-4 rounded-2xl bg-red-50 border border-red-300 text-red-700 font-bold text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Tabel Stok Bahan Baku -->
    <div class="bg-white rounded-3xl p-6 border border-stone-200 shadow-sm">
      <h2 class="font-extrabold text-lg text-espresso mb-1">Stok Bahan Baku Dapur & Gudang</h2>
      <p class="text-xs text-stone-500 mb-4">Rumus: Stok Akhir = Stok Awal + Stok Masuk - Stok Keluar ± Penyesuaian</p>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead>
            <tr class="border-b border-stone-200 text-xs uppercase text-stone-500">
              <th class="py-2.5">Bahan Baku</th>
              <th class="py-2.5 text-right">Awal</th>
              <th class="py-2.5 text-right">+ Masuk</th>
              <th class="py-2.5 text-right">- Keluar</th>
              <th class="py-2.5 text-right">± Koreksi</th>
              <th class="py-2.5 text-right">Stok Akhir</th>
              <th class="py-2.5 text-center">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-100">
            <?php foreach ($bahanSelect as $b) :
              $kritis = (float)$b['stok_akhir'] <= (float)$b['stok_minimum'];
            ?>
              <tr class="<?= $kritis ? 'bg-amber-50/70' : '' ?>">
                <td class="py-3 font-bold text-espresso"><?= htmlspecialchars($b['nama_bahan']) ?> <span class="text-xs text-stone-400">(<?= htmlspecialchars($b['satuan']) ?>)</span></td>
                <td class="py-3 text-right"><?= (float)$b['stok_awal'] ?></td>
                <td class="py-3 text-right text-sage font-semibold"><?= (float)$b['stok_masuk'] ?></td>
                <td class="py-3 text-right text-terracotta font-semibold"><?= (float)$b['stok_keluar'] ?></td>
                <td class="py-3 text-right"><?= (float)$b['penyesuaian'] ?></td>
                <td class="py-3 text-right font-extrabold text-espresso"><?= (float)$b['stok_akhir'] ?></td>
                <td class="py-3 text-center">
                  <?php if ($kritis) : ?>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-500 text-white">Stok Min (<?= (float)$b['stok_minimum'] ?>)</span>
                  <?php else : ?>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-sageLight text-sage">Aman</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Form Pembelian Bahan, Penyesuaian Stok & Resep -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Pembelian Bahan -->
      <div class="bg-white rounded-3xl p-6 border border-stone-200 space-y-4">
        <h3 class="font-extrabold text-base text-espresso">Pembelian Bahan Baku (+Stok / -Kas)</h3>
        <form method="POST" enctype="multipart/form-data" class="space-y-3">
          <div>
            <label class="block text-xs font-bold mb-1">Bahan Baku</label>
            <select name="id_bahan" required class="w-full px-3 py-2 rounded-xl bg-cream border border-stone-200 text-sm">
              <?php foreach ($bahanSelect as $b) : ?>
                <option value="<?= $b['id_bahan'] ?>"><?= htmlspecialchars($b['nama_bahan']) ?> (<?= htmlspecialchars($b['satuan']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold mb-1">Jumlah Beli</label>
              <input type="number" step="0.001" name="qty_beli" required class="w-full px-3 py-2 rounded-xl bg-cream border border-stone-200 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1">Total Biaya (Rp)</label>
              <input type="number" name="harga_total" required class="w-full px-3 py-2 rounded-xl bg-cream border border-stone-200 text-sm" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-bold mb-1">Keterangan</label>
            <input type="text" name="keterangan" placeholder="Beli di pasar / toko" class="w-full px-3 py-2 rounded-xl bg-cream border border-stone-200 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-bold mb-1">Foto Bukti Nota *</label>
            <input type="file" name="bukti_nota" accept="image/*" required class="w-full text-xs" />
          </div>
          <button type="submit" name="beli_bahan" class="w-full py-2.5 rounded-xl bg-terracotta text-white font-bold text-sm">Simpan Pembelian</button>
        </form>
      </div>

      <!-- Penyesuaian Stok Beralasan -->
      <div class="bg-white rounded-3xl p-6 border border-stone-200 space-y-4">
        <h3 class="font-extrabold text-base text-espresso">Penyesuaian Stok Fisik (Wajib Alasan)</h3>
        <form method="POST" class="space-y-3">
          <div>
            <label class="block text-xs font-bold mb-1">Bahan Baku</label>
            <select name="id_bahan" required class="w-full px-3 py-2 rounded-xl bg-cream border border-stone-200 text-sm">
              <?php foreach ($bahanSelect as $b) : ?>
                <option value="<?= $b['id_bahan'] ?>"><?= htmlspecialchars($b['nama_bahan']) ?> (Sistem: <?= (float)$b['stok_akhir'] ?> <?= htmlspecialchars($b['satuan']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold mb-1">Stok Fisik Aktual</label>
            <input type="number" step="0.001" name="stok_fisik" required class="w-full px-3 py-2 rounded-xl bg-cream border border-stone-200 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-bold mb-1">Alasan Penyesuaian *</label>
            <textarea name="alasan" rows="2" required placeholder="Contoh: Minyak susut / selisih timbang" class="w-full px-3 py-2 rounded-xl bg-cream border border-stone-200 text-sm"></textarea>
          </div>
          <button type="submit" name="sesuaikan_stok" class="w-full py-2.5 rounded-xl bg-espresso text-white font-bold text-sm">Catat & Kirim ke Audit</button>
        </form>
      </div>

      <!-- Resep Per Porsi Menu -->
      <div class="bg-white rounded-3xl p-6 border border-stone-200 space-y-4">
        <h3 class="font-extrabold text-base text-espresso">Takaran Resep per Porsi Menu</h3>
        <form method="POST" class="space-y-3">
          <div>
            <label class="block text-xs font-bold mb-1">Menu Jualan</label>
            <select name="id_menu" required class="w-full px-3 py-2 rounded-xl bg-cream border border-stone-200 text-sm">
              <?php foreach ($menuList as $m) : ?>
                <option value="<?= $m['id_menu'] ?>"><?= htmlspecialchars($m['nama_menu']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold mb-1">Bahan Baku</label>
            <select name="id_bahan" required class="w-full px-3 py-2 rounded-xl bg-cream border border-stone-200 text-sm">
              <?php foreach ($bahanSelect as $b) : ?>
                <option value="<?= $b['id_bahan'] ?>"><?= htmlspecialchars($b['nama_bahan']) ?> (<?= htmlspecialchars($b['satuan']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold mb-1">Pemakaian per 1 Porsi</label>
            <input type="number" step="0.001" name="takaran_per_porsi" required placeholder="Contoh: 0.150" class="w-full px-3 py-2 rounded-xl bg-cream border border-stone-200 text-sm" />
          </div>
          <button type="submit" name="simpan_resep" class="w-full py-2.5 rounded-xl bg-sage text-white font-bold text-sm">Simpan Resep</button>
        </form>
      </div>
    </div>

    <!-- Daftar Resep & Audit Logs -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="bg-white rounded-3xl p-6 border border-stone-200">
        <h3 class="font-extrabold text-base text-espresso mb-3">Daftar Resep Terpasang</h3>
        <table class="w-full text-left text-sm">
          <thead>
            <tr class="border-b border-stone-200 text-xs uppercase text-stone-500">
              <th class="py-2">Menu</th>
              <th class="py-2">Bahan</th>
              <th class="py-2 text-right">Takaran/Porsi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-100">
            <?php while ($r = mysqli_fetch_assoc($qResep)) : ?>
              <tr>
                <td class="py-2.5 font-semibold"><?= htmlspecialchars($r['nama_menu']) ?></td>
                <td class="py-2.5"><?= htmlspecialchars($r['nama_bahan']) ?></td>
                <td class="py-2.5 text-right font-bold"><?= (float)$r['takaran_per_porsi'] ?> <?= htmlspecialchars($r['satuan']) ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>

      <div class="bg-white rounded-3xl p-6 border border-stone-200">
        <h3 class="font-extrabold text-base text-espresso mb-3">Audit Logs & Persetujuan Pemilik</h3>
        <div class="space-y-2.5">
          <?php while ($a = mysqli_fetch_assoc($qAudit)) : ?>
            <div class="p-3 rounded-2xl bg-cream border border-stone-200 flex items-center justify-between gap-3">
              <div>
                <div class="font-bold text-xs text-espresso"><?= htmlspecialchars($a['aksi']) ?> — <?= htmlspecialchars($a['nama_bahan'] ?? 'Umum') ?> (Selisih: <?= (float)$a['selisih'] ?>)</div>
                <div class="text-xs text-stone-600 mt-0.5">Alasan: <?= htmlspecialchars($a['alasan']) ?></div>
                <div class="text-[11px] font-bold mt-1 <?= $a['status_persetujuan'] === 'Disetujui Pemilik' ? 'text-sage' : 'text-amber-700' ?>">
                  <?= htmlspecialchars($a['status_persetujuan']) ?>
                </div>
              </div>
              <?php if ($a['status_persetujuan'] !== 'Disetujui Pemilik') : ?>
                <form method="POST">
                  <input type="hidden" name="id_audit" value="<?= (int)$a['id_audit'] ?>" />
                  <button type="submit" name="setujui_audit" class="px-3 py-1.5 rounded-xl bg-espresso text-white text-xs font-bold">Setujui</button>
                </form>
              <?php endif; ?>
            </div>
          <?php endwhile; ?>
        </div>
      </div>
    </div>
  </main>
<?php include __DIR__ . '/includes/logout_modal.php'; ?>
</body>
</html>