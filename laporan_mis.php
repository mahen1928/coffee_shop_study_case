<?php
require_once __DIR__ . '/config/koneksi.php';
/** @var mysqli $conn */
require_once __DIR__ . '/config/auth.php';
wajib_role('manajerial');
$halaman_aktif = basename($_SERVER['PHP_SELF']);

// 1. Filter Tanggal (Default: Bulan Berjalan)
$tgl_mulai   = $_GET['mulai'] ?? date('Y-m-01');
$tgl_selesai = $_GET['selesai'] ?? date('Y-m-d');

$stmtKpi = mysqli_prepare($conn, "
    SELECT
        COUNT(id_transaksi) AS total_trx,
        COALESCE(SUM(total_bayar), 0) AS total_omzet,
        COALESCE(AVG(total_bayar), 0) AS rata_rata_order,
        COALESCE(SUM(CASE WHEN metode_pembayaran = 'Tunai' THEN total_bayar ELSE 0 END), 0) AS omzet_tunai,
        COALESCE(SUM(CASE WHEN metode_pembayaran != 'Tunai' THEN total_bayar ELSE 0 END), 0) AS omzet_nontunai
    FROM transaksi
    WHERE DATE(tanggal) BETWEEN ? AND ?
");
mysqli_stmt_bind_param($stmtKpi, "ss", $tgl_mulai, $tgl_selesai);
mysqli_stmt_execute($stmtKpi);
$kpi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtKpi));

// 3. Analisis Menu Terlaris (Top 5 Best Seller)
$stmtTopMenu = mysqli_prepare($conn, "
    SELECT m.nama_menu, SUM(dt.qty) AS total_terjual, SUM(dt.subtotal) AS total_pendapatan
    FROM detail_transaksi dt
    JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
    JOIN menu m ON dt.id_menu = m.id_menu
    WHERE DATE(t.tanggal) BETWEEN ? AND ?
    GROUP BY dt.id_menu
    ORDER BY total_terjual DESC
    LIMIT 5
");
mysqli_stmt_bind_param($stmtTopMenu, "ss", $tgl_mulai, $tgl_selesai);
mysqli_stmt_execute($stmtTopMenu);
$qTopMenu = mysqli_stmt_get_result($stmtTopMenu);

// 4. Rekap Bahan Baku & Peringatan Stok Minimum
$qBahan = mysqli_query($conn, "
    SELECT nama_bahan, satuan, stok_awal, stok_masuk, stok_keluar, penyesuaian, stok_akhir, stok_minimum
    FROM bahan_baku
    ORDER BY (stok_akhir <= stok_minimum) DESC, nama_bahan ASC
");

// 5. Rekap Audit Log Penyesuaian Stok pada Periode Terpilih
$stmtAudit = mysqli_prepare($conn, "
    SELECT a.tanggal, a.aksi, b.nama_bahan, b.satuan, a.nilai_sistem, a.nilai_fisik, a.selisih, a.alasan, a.status_persetujuan
    FROM audit_logs a
    LEFT JOIN bahan_baku b ON a.id_bahan = b.id_bahan
    WHERE DATE(a.tanggal) BETWEEN ? AND ?
    ORDER BY a.id_audit DESC
    LIMIT 15
");
mysqli_stmt_bind_param($stmtAudit, "ss", $tgl_mulai, $tgl_selesai);
mysqli_stmt_execute($stmtAudit);
$qAudit = mysqli_stmt_get_result($stmtAudit);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Laporan Manajerial (MIS) — Ayam Geprek Bejo</title>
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
<body class="min-h-screen flex flex-col antialiased bg-cream selection:bg-terracotta selection:text-white">

  <!-- TOP NAVIGATION BAR -->
  <header class="bg-espresso text-cream sticky top-0 z-30 shadow-md no-print">
    <div class="max-w-[1500px] mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-terracotta flex items-center justify-center text-white shadow-inner">
          <i class="fa-solid fa-chart-line text-lg"></i>
        </div>
        <div>
          <div class="flex items-center gap-2">
            <h1 class="font-extrabold text-lg tracking-tight leading-none">Ayam Geprek Bejo</h1>
            <span class="text-[10px] uppercase tracking-wider bg-sage text-white px-2.5 py-0.5 rounded-full font-semibold">● Online</span>
          </div>
          <p class="text-xs text-stone-300 mt-0.5">Management Information System • Penjualan, Bahan Baku & Audit</p>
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

      <div class="hidden md:flex items-center gap-3 text-xs text-stone-300">
        <div class="text-right">
          <div id="live-clock" class="font-bold text-cream text-sm">--:-- WIB</div>
          <div>Analitik Manajerial</div>
        </div>
        <div class="w-9 h-9 rounded-full bg-sage flex items-center justify-center text-white font-bold border border-white/20">
          MG
        </div>
      </div>
    </div>
  </header>

  <main class="flex-1 max-w-[1500px] w-full mx-auto p-4 sm:p-6 space-y-6">
    <!-- Kop Khusus Saat Dicetak -->
    <div class="hidden print:block border-b-2 border-espresso pb-3 mb-4">
      <h1 class="text-xl font-extrabold text-espresso">LAPORAN ANALISIS MANAJERIAL (MIS) — AYAM GEPREK BEJO</h1>
      <p class="text-xs text-stone-600">Periode Laporan: <?= date('d/m/Y', strtotime($tgl_mulai)) ?> s/d <?= date('d/m/Y', strtotime($tgl_selesai)) ?></p>
    </div>

    <!-- Filter Periode Laporan -->
    <form method="GET" class="bg-white rounded-3xl p-5 border border-stone-200/80 shadow-sm flex flex-wrap items-end justify-between gap-4 no-print">
      <div class="flex flex-wrap items-center gap-4">
        <div>
          <label class="block text-xs font-bold text-stone-500 mb-1">Dari Tanggal</label>
          <input type="date" name="mulai" value="<?= htmlspecialchars($tgl_mulai) ?>" class="px-3.5 py-2 rounded-xl bg-cream border border-stone-200 text-sm font-semibold focus:outline-none focus:border-terracotta" />
        </div>
        <div>
          <label class="block text-xs font-bold text-stone-500 mb-1">Sampai Tanggal</label>
          <input type="date" name="selesai" value="<?= htmlspecialchars($tgl_selesai) ?>" class="px-3.5 py-2 rounded-xl bg-cream border border-stone-200 text-sm font-semibold focus:outline-none focus:border-terracotta" />
        </div>
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-espresso hover:bg-terracotta text-white text-sm font-bold flex items-center gap-2 transition mt-4 sm:mt-0">
          <i class="fa-solid fa-filter"></i>
          <span>Tampilkan Analisis</span>
        </button>
      </div>
      <button type="button" onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-sage hover:opacity-90 text-white text-sm font-bold flex items-center gap-2 transition">
        <i class="fa-solid fa-print"></i>
        <span>Cetak Laporan Manajer</span>
      </button>
    </form>

    <!-- Ringkasan KPI Manajerial -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white rounded-3xl p-5 border border-stone-200/80 shadow-sm flex items-center justify-between">
        <div>
          <span class="text-xs font-bold uppercase text-stone-400">Total Omzet Periode Ini</span>
          <div class="text-2xl font-extrabold text-sage mt-1">Rp <?= number_format((float)$kpi['total_omzet'], 0, ',', '.') ?></div>
        </div>
        <div class="w-11 h-11 rounded-2xl bg-sageLight text-sage flex items-center justify-center text-lg">
          <i class="fa-solid fa-sack-dollar"></i>
        </div>
      </div>

      <div class="bg-white rounded-3xl p-5 border border-stone-200/80 shadow-sm flex items-center justify-between">
        <div>
          <span class="text-xs font-bold uppercase text-stone-400">Rata-Rata Nilai Order</span>
          <div class="text-2xl font-extrabold text-espresso mt-1">Rp <?= number_format((float)$kpi['rata_rata_order'], 0, ',', '.') ?></div>
        </div>
        <div class="w-11 h-11 rounded-2xl bg-latte text-espresso flex items-center justify-center text-lg">
          <i class="fa-solid fa-basket-shopping"></i>
        </div>
      </div>

      <div class="bg-white rounded-3xl p-5 border border-stone-200/80 shadow-sm flex items-center justify-between">
        <div>
          <span class="text-xs font-bold uppercase text-stone-400">Pendapatan Tunai</span>
          <div class="text-2xl font-extrabold text-amber-700 mt-1">Rp <?= number_format((float)$kpi['omzet_tunai'], 0, ',', '.') ?></div>
        </div>
        <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-700 flex items-center justify-center text-lg">
          <i class="fa-solid fa-money-bill-wave"></i>
        </div>
      </div>

      <div class="bg-white rounded-3xl p-5 border border-stone-200/80 shadow-sm flex items-center justify-between">
        <div>
          <span class="text-xs font-bold uppercase text-stone-400">Pendapatan Non-Tunai</span>
          <div class="text-2xl font-extrabold text-blue-700 mt-1">Rp <?= number_format((float)$kpi['omzet_nontunai'], 0, ',', '.') ?></div>
        </div>
        <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center text-lg">
          <i class="fa-solid fa-qrcode"></i>
        </div>
      </div>
    </div>

    <!-- Menu Terlaris & Posisi Bahan Baku -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
      <div class="lg:col-span-5 bg-white rounded-3xl p-6 border border-stone-200/80 shadow-sm">
        <div class="flex items-center gap-2.5 mb-1">
          <i class="fa-solid fa-fire text-terracotta"></i>
          <h2 class="font-extrabold text-lg text-espresso">Analisis Menu Terlaris</h2>
        </div>
        <p class="text-xs text-stone-500 mb-4">Kontribusi penjualan menu pada periode terpilih</p>

        <table class="w-full text-left text-sm">
          <thead>
            <tr class="border-b border-stone-200 text-xs uppercase text-stone-500">
              <th class="py-2.5">Menu</th>
              <th class="py-2.5 text-center">Terjual</th>
              <th class="py-2.5 text-right">Omzet</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-100">
            <?php if (mysqli_num_rows($qTopMenu) === 0) : ?>
              <tr><td colspan="3" class="text-center py-6 text-stone-400 text-xs">Belum ada data penjualan pada periode ini.</td></tr>
            <?php else : ?>
              <?php $no = 1; while ($top = mysqli_fetch_assoc($qTopMenu)) : ?>
                <tr>
                  <td class="py-3 font-bold text-espresso">#<?= $no++ ?> <?= htmlspecialchars($top['nama_menu']) ?></td>
                  <td class="py-3 text-center font-extrabold text-terracotta"><?= (int)$top['total_terjual'] ?></td>
                  <td class="py-3 text-right font-bold text-sage">Rp <?= number_format((float)$top['total_pendapatan'], 0, ',', '.') ?></td>
                </tr>
              <?php endwhile; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="lg:col-span-7 bg-white rounded-3xl p-6 border border-stone-200/80 shadow-sm">
        <div class="flex items-center gap-2.5 mb-1">
          <i class="fa-solid fa-warehouse text-sage"></i>
          <h2 class="font-extrabold text-lg text-espresso">Rekap Stok Bahan Baku & Peringatan Restock</h2>
        </div>
        <p class="text-xs text-stone-500 mb-4">Keseimbangan bahan baku (Stok Awal + Masuk - Keluar ± Koreksi)</p>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead>
              <tr class="border-b border-stone-200 text-xs uppercase text-stone-500">
                <th class="py-2.5">Bahan Baku</th>
                <th class="py-2.5 text-right">Awal</th>
                <th class="py-2.5 text-right">+Masuk</th>
                <th class="py-2.5 text-right">-Keluar</th>
                <th class="py-2.5 text-right">±Koreksi</th>
                <th class="py-2.5 text-right">Akhir</th>
                <th class="py-2.5 text-center">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
              <?php while ($b = mysqli_fetch_assoc($qBahan)) :
                $kritis = (float)$b['stok_akhir'] <= (float)$b['stok_minimum'];
              ?>
                <tr class="<?= $kritis ? 'bg-amber-50/70' : '' ?>">
                  <td class="py-2.5 font-bold text-espresso"><?= htmlspecialchars($b['nama_bahan']) ?> <span class="text-xs text-stone-400">(<?= htmlspecialchars($b['satuan']) ?>)</span></td>
                  <td class="py-2.5 text-right"><?= (float)$b['stok_awal'] ?></td>
                  <td class="py-2.5 text-right text-sage font-semibold"><?= (float)$b['stok_masuk'] ?></td>
                  <td class="py-2.5 text-right text-terracotta font-semibold"><?= (float)$b['stok_keluar'] ?></td>
                  <td class="py-2.5 text-right"><?= (float)$b['penyesuaian'] ?></td>
                  <td class="py-2.5 text-right font-extrabold text-espresso"><?= (float)$b['stok_akhir'] ?></td>
                  <td class="py-2.5 text-center">
                    <?php if ($kritis) : ?>
                      <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-amber-500 text-white">Restock</span>
                    <?php else : ?>
                      <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-sageLight text-sage">Aman</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Rekap Audit Log Penyesuaian Stok -->
    <div class="bg-white rounded-3xl p-6 border border-stone-200/80 shadow-sm">
      <div class="flex items-center gap-2.5 mb-1">
        <i class="fa-solid fa-clipboard-check text-espresso"></i>
        <h2 class="font-extrabold text-lg text-espresso">Audit Log Penyesuaian Stok & Persetujuan Pemilik</h2>
      </div>
      <p class="text-xs text-stone-500 mb-4">Jejak selisih stok sistem vs fisik beserta alasan pencatatan</p>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead>
            <tr class="border-b border-stone-200 text-xs uppercase text-stone-500">
              <th class="py-2.5">Tanggal</th>
              <th class="py-2.5">Bahan Baku</th>
              <th class="py-2.5 text-right">Sistem</th>
              <th class="py-2.5 text-right">Fisik</th>
              <th class="py-2.5 text-right">Selisih</th>
              <th class="py-2.5">Alasan</th>
              <th class="py-2.5">Persetujuan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-100">
            <?php if (mysqli_num_rows($qAudit) === 0) : ?>
              <tr><td colspan="7" class="text-center py-6 text-stone-400 text-xs">Belum ada log penyesuaian stok pada periode ini.</td></tr>
            <?php else : ?>
              <?php while ($a = mysqli_fetch_assoc($qAudit)) : ?>
                <tr>
                  <td class="py-2.5 text-xs text-stone-500"><?= date('d/m/Y H:i', strtotime($a['tanggal'])) ?></td>
                  <td class="py-2.5 font-bold text-espresso"><?= htmlspecialchars($a['nama_bahan'] ?? 'Umum') ?></td>
                  <td class="py-2.5 text-right"><?= (float)$a['nilai_sistem'] ?></td>
                  <td class="py-2.5 text-right"><?= (float)$a['nilai_fisik'] ?></td>
                  <td class="py-2.5 text-right font-extrabold <?= (float)$a['selisih'] < 0 ? 'text-red-600' : 'text-sage' ?>"><?= (float)$a['selisih'] ?></td>
                  <td class="py-2.5 text-xs text-stone-700"><?= htmlspecialchars($a['alasan']) ?></td>
                  <td class="py-2.5 text-xs font-bold <?= $a['status_persetujuan'] === 'Disetujui Pemilik' ? 'text-sage' : 'text-amber-700' ?>">
                    <?= htmlspecialchars($a['status_persetujuan']) ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <script>
    function updateClock() {
      const now = new Date();
      document.getElementById("live-clock").textContent =
        now.toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" }) + " WIB";
    }
    updateClock();
    setInterval(updateClock, 15000);
  </script>
<?php include __DIR__ . '/includes/logout_modal.php'; ?>
</body>
</html>