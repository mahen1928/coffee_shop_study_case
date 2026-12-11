<?php
require_once 'config/koneksi.php';
require_once __DIR__ . '/config/auth.php';
wajib_login();

// Buat folder uploads/nota jika belum ada
if (!is_dir('uploads/nota')) {
    mkdir('uploads/nota', 0777, true);
}

$pesan = "";

// 1. Proses Buka Sesi Kas Harian (Default Modal Awal Rp 500.000)
if (isset($_POST['buka_sesi'])) {
    $modal_awal = (float) $_POST['modal_awal'];
    $tgl = date('Y-m-d');

    mysqli_begin_transaction($conn);
    try {
        mysqli_query($conn, "INSERT INTO sesi_kas (tanggal, modal_awal, status) VALUES ('$tgl', $modal_awal, 'Buka')");
        // Carry-over stok akhir menjadi stok awal hari ini dan reset counter harian bahan baku
        mysqli_query($conn, "UPDATE bahan_baku SET stok_awal = stok_akhir, stok_masuk = 0, stok_keluar = 0, penyesuaian = 0");
        mysqli_commit($conn);
        $pesan = "Sesi kas harian dibuka (Modal Rp " . number_format($modal_awal, 0, ',', '.') . ") & stok bahan baku di-carry-over.";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $pesan = "Gagal membuka sesi kas: " . $e->getMessage();
    }
}
// 2. Proses Catat Pengeluaran + Unggah Foto Nota
if (isset($_POST['simpan_pengeluaran'])) {
    $id_sesi    = (int) $_POST['id_sesi'];
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    $kategori   = mysqli_real_escape_string($conn, $_POST['kategori']);
    $nominal    = (float) $_POST['nominal'];
    $nama_nota  = null;

    if (!empty($_FILES['bukti_nota']['name'])) {
        $ext = pathinfo($_FILES['bukti_nota']['name'], PATHINFO_EXTENSION);
        $nama_nota = "NOTA_" . date("Ymd_His") . "." . $ext;
        move_uploaded_file($_FILES['bukti_nota']['tmp_name'], "uploads/nota/" . $nama_nota);
    }

    mysqli_query($conn, "INSERT INTO pengeluaran (id_sesi, keterangan, kategori, nominal, bukti_nota) VALUES ($id_sesi, '$keterangan', '$kategori', $nominal, '$nama_nota')");
    $pesan = "Pengeluaran kas berhasil dicatat dan langsung mengurangi Saldo Kas Sistem.";
}

// 3. Proses Tutup Sesi Kas & Hitung Selisih Kas (Rumus 2)
if (isset($_POST['tutup_sesi'])) {
    $id_sesi = (int) $_POST['id_sesi'];
    $uang_fisik = (float) $_POST['uang_fisik_aktual'];
    $saldo_sistem = (float) $_POST['saldo_kas_sistem'];
    $selisih = $uang_fisik - $saldo_sistem;

    mysqli_query($conn, "UPDATE sesi_kas SET waktu_tutup = NOW(), uang_fisik_aktual = $uang_fisik, saldo_kas_sistem = $saldo_sistem, selisih_kas = $selisih, status = 'Tutup' WHERE id_sesi = $id_sesi");
    $pesan = "Sesi kas berhasil ditutup. Selisih kas tercatat sebesar Rp " . number_format($selisih, 0, ',', '.');
}

// Ambil Sesi Kas Aktif
$qSesi = mysqli_query($conn, "SELECT * FROM sesi_kas WHERE status = 'Buka' ORDER BY id_sesi DESC LIMIT 1");
$sesi = mysqli_fetch_assoc($qSesi);

$pemasukan_tunai = 0;
$pemasukan_nontunai = 0;
$total_pengeluaran = 0;
$saldo_kas_sistem = 0;

if ($sesi) {
    $id_sesi = (int)$sesi['id_sesi'];
    
    // Hitung Pemasukan Tunai vs Non-Tunai terpisah
    $qTrx = mysqli_query($conn, "
        SELECT 
            COALESCE(SUM(CASE WHEN metode_pembayaran = 'Tunai' THEN total_bayar ELSE 0 END), 0) AS tunai,
            COALESCE(SUM(CASE WHEN metode_pembayaran = 'Non-Tunai' THEN total_bayar ELSE 0 END), 0) AS nontunai
        FROM transaksi WHERE id_sesi = $id_sesi
    ");
    $trxData = mysqli_fetch_assoc($qTrx);
    $pemasukan_tunai = (float)$trxData['tunai'];
    $pemasukan_nontunai = (float)$trxData['nontunai'];

    // Hitung Total Pengeluaran Sesi Ini
    $qOut = mysqli_query($conn, "SELECT COALESCE(SUM(nominal), 0) AS total_out FROM pengeluaran WHERE id_sesi = $id_sesi");
    $total_pengeluaran = (float)mysqli_fetch_assoc($qOut)['total_out'];

    // Rumus 2: Saldo Kas Sistem = Modal Awal + Pemasukan Tunai - Total Pengeluaran
    $saldo_kas_sistem = (float)$sesi['modal_awal'] + $pemasukan_tunai - $total_pengeluaran;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sesi Kas Harian & Pengeluaran — Kasir Ayam Geprek</title>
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
<body class="min-h-screen flex flex-col antialiased">

  <header class="bg-espresso text-cream sticky top-0 z-30 shadow-md">
    <div class="max-w-[1500px] mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-terracotta flex items-center justify-center text-white">
          <i class="fa-solid fa-vault text-lg"></i>
        </div>
        <div>
          <h1 class="font-extrabold text-lg leading-none">Poros Sesi Kas Harian</h1>
          <p class="text-xs text-stone-300 mt-0.5">Keseimbangan Kas Fisik, Modal Rp500.000 & Bukti Nota Pengeluaran</p>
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
      <div class="p-4 rounded-2xl bg-sageLight border border-sage text-sage font-bold text-sm flex items-center gap-2">
        <i class="fa-solid fa-circle-check"></i><span><?= htmlspecialchars($pesan) ?></span>
      </div>
    <?php endif; ?>

    <?php if (!$sesi) : ?>
      <!-- FORM BUKA SESI KAS HARIAN -->
      <div class="max-w-md mx-auto bg-white rounded-3xl p-6 border border-stone-200 shadow-sm text-center space-y-4">
        <div class="w-14 h-14 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-2xl mx-auto">
          <i class="fa-solid fa-lock-open"></i>
        </div>
        <h2 class="font-extrabold text-xl text-espresso">Buka Sesi Kas Harian</h2>
        <p class="text-xs text-stone-500">Sesi kas wajib dibuka sebelum mencatat transaksi penjualan dan pengeluaran harian.</p>
        <form method="POST" class="space-y-4 text-left">
          <div>
            <label class="block text-xs font-bold text-espresso mb-1">Saldo / Modal Awal Laci (Rp)</label>
            <input type="number" name="modal_awal" value="500000" required class="w-full px-4 py-2.5 rounded-xl bg-cream border border-stone-300 font-extrabold text-base" />
          </div>
          <button type="submit" name="buka_sesi" class="w-full py-3 rounded-xl bg-terracotta hover:bg-terracottaDark text-white font-bold text-sm">
            Mulai Sesi Kas Hari Ini
          </button>
        </form>
      </div>
    <?php else : ?>
      <!-- KARTU RUMUS 2: KESEIMBANGAN KAS FISIK -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-stone-200">
          <span class="text-[11px] font-bold uppercase text-stone-400">Modal Awal Laci</span>
          <div class="text-lg font-extrabold text-espresso mt-1">Rp <?= number_format($sesi['modal_awal'], 0, ',', '.') ?></div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-stone-200">
          <span class="text-[11px] font-bold uppercase text-stone-400">+ Pemasukan Tunai</span>
          <div class="text-lg font-extrabold text-sage mt-1">Rp <?= number_format($pemasukan_tunai, 0, ',', '.') ?></div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-stone-200">
          <span class="text-[11px] font-bold uppercase text-stone-400">- Total Pengeluaran</span>
          <div class="text-lg font-extrabold text-red-600 mt-1">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></div>
        </div>
        <div class="bg-espresso text-cream rounded-2xl p-4 shadow-md">
          <span class="text-[11px] font-bold uppercase text-amber-300">Saldo Kas Sistem (Laci)</span>
          <div class="text-xl font-extrabold mt-1">Rp <?= number_format($saldo_kas_sistem, 0, ',', '.') ?></div>
        </div>
        <div class="bg-blue-50 rounded-2xl p-4 border border-blue-200">
          <span class="text-[11px] font-bold uppercase text-blue-700">Non-Tunai / QR (Terpisah)</span>
          <div class="text-lg font-extrabold text-blue-900 mt-1">Rp <?= number_format($pemasukan_nontunai, 0, ',', '.') ?></div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- FORM CATAT PENGELUARAN & UNGGAH NOTA (4 Cols) -->
        <div class="lg:col-span-4 bg-white rounded-3xl p-6 border border-stone-200 space-y-4">
          <h2 class="font-extrabold text-lg text-espresso">Catat Pengeluaran & Unggah Nota</h2>
          <p class="text-xs text-stone-500">Wajib unggah foto nota di hari yang sama agar tidak ada kas keluar tanpa jejak.</p>
          <form method="POST" enctype="multipart/form-data" class="space-y-3.5">
            <input type="hidden" name="id_sesi" value="<?= $sesi['id_sesi'] ?>" />
            <div>
              <label class="block text-xs font-bold mb-1">Keperluan / Nama Bahan *</label>
              <input type="text" name="keterangan" required placeholder="Contoh: Beli Ayam Potong 5 Kg & Cabai" class="w-full px-3.5 py-2 rounded-xl bg-cream border border-stone-200 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1">Kategori</label>
              <select name="kategori" class="w-full px-3.5 py-2 rounded-xl bg-cream border border-stone-200 text-sm">
                <option value="Belanja Bahan Baku">Belanja Bahan Baku</option>
                <option value="Operasional Lainnya">Operasional Lainnya (Gas/Plastik)</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold mb-1">Nominal Keluar (Rp) *</label>
              <input type="number" name="nominal" required min="500" placeholder="Contoh: 150000" class="w-full px-3.5 py-2 rounded-xl bg-cream border border-stone-200 text-sm font-bold" />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1">Foto Bukti Nota (Wajib)</label>
              <input type="file" name="bukti_nota" accept="image/*" required class="w-full text-xs file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-espresso file:text-white file:font-bold" />
            </div>
            <button type="submit" name="simpan_pengeluaran" class="w-full py-3 rounded-xl bg-terracotta hover:bg-terracottaDark text-white font-bold text-sm">
              Simpan Pengeluaran Kas
            </button>
          </form>

          <!-- FORM TUTUP SESI KAS & HITUNG SELISIH -->
          <div class="pt-4 border-t border-stone-200 space-y-3">
            <h3 class="font-extrabold text-sm text-espresso">Tutup Sesi Kas & Audit Selisih</h3>
            <form method="POST" class="space-y-3">
              <input type="hidden" name="id_sesi" value="<?= $sesi['id_sesi'] ?>" />
              <input type="hidden" name="saldo_kas_sistem" value="<?= $saldo_kas_sistem ?>" />
              <div>
                <label class="block text-xs font-bold mb-1">Uang Fisik Hasil Penghitungan di Laci (Rp)</label>
                <input type="number" name="uang_fisik_aktual" required placeholder="Hitung uang tunai fisik..." class="w-full px-3.5 py-2 rounded-xl bg-cream border border-stone-300 text-sm font-extrabold" />
              </div>
              <button type="submit" name="tutup_sesi" onclick="return confirm('Yakin menutup sesi kas hari ini?')" class="w-full py-2.5 rounded-xl bg-espresso hover:bg-mocha text-white font-bold text-xs">
                Hitung Selisih & Tutup Sesi Kas
              </button>
            </form>
          </div>
        </div>

        <!-- TABEL RIWAYAT PENGELUARAN & BUKTI NOTA (8 Cols) -->
        <div class="lg:col-span-8 bg-white rounded-3xl p-6 border border-stone-200">
          <h2 class="font-extrabold text-lg text-espresso mb-4">Daftar Pengeluaran Sesi Ini</h2>
          <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
              <thead>
                <tr class="border-b border-stone-200 text-xs uppercase text-stone-500">
                  <th class="py-2.5">Waktu</th>
                  <th class="py-2.5">Keterangan & Kategori</th>
                  <th class="py-2.5">Nominal</th>
                  <th class="py-2.5">Bukti Nota</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-stone-100">
                <?php
                $qListOut = mysqli_query($conn, "SELECT * FROM pengeluaran WHERE id_sesi = {$sesi['id_sesi']} ORDER BY tanggal DESC");
                while ($out = mysqli_fetch_assoc($qListOut)) :
                ?>
                  <tr>
                    <td class="py-3 text-xs text-stone-500"><?= date('H:i', strtotime($out['tanggal'])) ?> WIB</td>
                    <td class="py-3">
                      <div class="font-bold text-espresso"><?= htmlspecialchars($out['keterangan']) ?></div>
                      <div class="text-[11px] text-stone-400"><?= htmlspecialchars($out['kategori']) ?></div>
                    </td>
                    <td class="py-3 font-extrabold text-red-600">- Rp <?= number_format($out['nominal'], 0, ',', '.') ?></td>
                    <td class="py-3">
                      <?php if ($out['bukti_nota']) : ?>
                        <a href="uploads/nota/<?= htmlspecialchars($out['bukti_nota']) ?>" target="_blank" class="px-2.5 py-1 rounded-lg bg-sageLight text-sage text-xs font-bold">Lihat Nota</a>
                      <?php else : ?>
                        <span class="text-xs text-red-500">Tanpa Nota</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- RIWAYAT SESI KAS SEBELUMNYA (AUDIT SELISIH KAS) -->
    <div class="bg-white rounded-3xl p-6 border border-stone-200">
      <h2 class="font-extrabold text-lg text-espresso mb-3">Rekap Audit Sesi Kas Harian</h2>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead>
            <tr class="border-b border-stone-200 text-xs uppercase text-stone-500">
              <th class="py-2.5">Tanggal</th>
              <th class="py-2.5">Modal Awal</th>
              <th class="py-2.5">Saldo Sistem</th>
              <th class="py-2.5">Uang Fisik</th>
              <th class="py-2.5">Selisih Kas</th>
              <th class="py-2.5">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-100">
            <?php
            $qHist = mysqli_query($conn, "SELECT * FROM sesi_kas ORDER BY id_sesi DESC LIMIT 10");
            while ($h = mysqli_fetch_assoc($qHist)) :
            ?>
              <tr>
                <td class="py-3 font-bold"><?= date('d/m/Y', strtotime($h['tanggal'])) ?></td>
                <td class="py-3">Rp <?= number_format($h['modal_awal'], 0, ',', '.') ?></td>
                <td class="py-3 font-semibold">Rp <?= number_format($h['saldo_kas_sistem'] ?? 0, 0, ',', '.') ?></td>
                <td class="py-3 font-semibold">Rp <?= number_format($h['uang_fisik_aktual'] ?? 0, 0, ',', '.') ?></td>
                <td class="py-3 font-extrabold <?= ($h['selisih_kas'] ?? 0) < 0 ? 'text-red-600' : 'text-sage' ?>">
                  Rp <?= number_format($h['selisih_kas'] ?? 0, 0, ',', '.') ?>
                </td>
                <td class="py-3">
                  <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= $h['status'] === 'Buka' ? 'bg-amber-100 text-amber-800' : 'bg-stone-200 text-stone-700' ?>">
                    <?= $h['status'] ?>
                  </span>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
<?php include __DIR__ . '/includes/logout_modal.php'; ?>
</body>
</html>