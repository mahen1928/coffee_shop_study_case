<?php
require_once 'config/koneksi.php';

// 1. Filter Tanggal (Default: Bulan Berjalan)
$tgl_mulai   = $_GET['mulai'] ?? date('Y-m-01');
$tgl_selesai = $_GET['selesai'] ?? date('Y-m-d');

// 2. Ringkasan Kinerja Penjualan (KPI)
$qKpi = mysqli_query($conn, "
    SELECT 
        COUNT(id_transaksi) AS total_trx,
        COALESCE(SUM(total_bayar), 0) AS total_omzet,
        COALESCE(AVG(total_bayar), 0) AS rata_rata_order,
        COALESCE(SUM(CASE WHEN metode_pembayaran = 'Tunai' THEN total_bayar ELSE 0 END), 0) AS omzet_tunai,
        COALESCE(SUM(CASE WHEN metode_pembayaran = 'Non-Tunai' THEN total_bayar ELSE 0 END), 0) AS omzet_qris
    FROM transaksi
    WHERE DATE(tanggal) BETWEEN '$tgl_mulai' AND '$tgl_selesai'
");
$kpi = mysqli_fetch_assoc($qKpi);

// 3. Analisis Menu Terlaris (Top 5 Best Seller)
$qTopMenu = mysqli_query($conn, "
    SELECT m.nama_menu, SUM(dt.qty) AS total_terjual, SUM(dt.subtotal) AS total_pendapatan
    FROM detail_transaksi dt
    JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
    JOIN menu m ON dt.id_menu = m.id_menu
    WHERE DATE(t.tanggal) BETWEEN '$tgl_mulai' AND '$tgl_selesai'
    GROUP BY dt.id_menu
    ORDER BY total_terjual DESC
    LIMIT 5
");

// 4. Peringatan Stok Kritis (Stok <= 5 untuk Keputusan Restock)
$qStokKritis = mysqli_query($conn, "SELECT nama_menu, stok FROM menu WHERE stok <= 5 ORDER BY stok ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Laporan Manajerial (MIS) — Aplikasi Kasir</title>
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
<body class="min-h-screen flex flex-col antialiased selection:bg-terracotta selection:text-white">

  <!-- TOP NAVIGATION BAR (IDENTIK DENGAN INDEX.PHP) -->
  <header class="bg-espresso text-cream sticky top-0 z-30 shadow-md no-print">
    <div class="max-w-[1500px] mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-3">
      
      <!-- Brand Logo -->
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-terracotta flex items-center justify-center text-white shadow-inner">
          <i class="fa-solid fa-chart-line text-lg"></i>
        </div>
        <div>
          <div class="flex items-center gap-2">
            <h1 class="font-extrabold text-lg tracking-tight leading-none">Aplikasi Kasir & MIS</h1>
            <span class="text-[10px] uppercase tracking-wider bg-sage text-white px-2.5 py-0.5 rounded-full font-semibold">● Online</span>
          </div>
          <p class="text-xs text-stone-300 mt-0.5">Management Information System • Analisis & Pengambilan Keputusan</p>
        </div>
      </div>

      <!-- Navigation Links dengan Simbol -->
      <nav class="flex flex-wrap items-center bg-mocha/70 p-1 rounded-2xl border border-white/10">
        <a href="index.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold text-stone-200 hover:text-white transition">
          <i class="fa-solid fa-drumstick-bite"></i>
          <span>Kasir & Order</span>
        </a>
        <a href="kelola_menu.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold text-stone-200 hover:text-white transition">
          <i class="fa-solid fa-boxes-stacked"></i>
          <span>Data Barang</span>
        </a>
        <a href="riwayat.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold text-stone-200 hover:text-white transition">
          <i class="fa-solid fa-receipt"></i>
          <span>Riwayat Transaksi</span>
        </a>
        <a href="laporan_mis.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold bg-terracotta text-white shadow">
          <i class="fa-solid fa-chart-pie"></i>
          <span>Laporan MIS</span>
        </a>
      </nav>

      <!-- Live Clock & User Badge -->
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

  <!-- MAIN CONTENT -->
 <!-- MAIN CONTENT -->
  <main class="flex-1 max-w-[1500px] w-full mx-auto p-4 sm:p-6 space-y-6">

    <!-- Judul Khusus Saat Dicetak (Print Only) -->
    <div class="hidden print:block border-b-2 border-espresso pb-3 mb-4">
      <h1 class="text-xl font-extrabold text-espresso">LAPORAN ANALISIS MANAJERIAL (MIS)</h1>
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
          <div class="text-2xl font-extrabold text-sage mt-1">Rp <?= number_format($kpi['total_omzet'], 0, ',', '.') ?></div>
        </div>
        <div class="w-11 h-11 rounded-2xl bg-sageLight text-sage flex items-center justify-center text-lg">
          <i class="fa-solid fa-sack-dollar"></i>
        </div>
      </div>

      <div class="bg-white rounded-3xl p-5 border border-stone-200/80 shadow-sm flex items-center justify-between">
        <div>
          <span class="text-xs font-bold uppercase text-stone-400">Rata-Rata Nilai Order</span>
          <div class="text-2xl font-extrabold text-espresso mt-1">Rp <?= number_format($kpi['rata_rata_order'], 0, ',', '.') ?></div>
        </div>
        <div class="w-11 h-11 rounded-2xl bg-latte text-espresso flex items-center justify-center text-lg">
          <i class="fa-solid fa-basket-shopping"></i>
        </div>
      </div>

      <div class="bg-white rounded-3xl p-5 border border-stone-200/80 shadow-sm flex items-center justify-between">
        <div>
          <span class="text-xs font-bold uppercase text-stone-400">Pendapatan Tunai</span>
          <div class="text-2xl font-extrabold text-amber-700 mt-1">Rp <?= number_format($kpi['omzet_tunai'], 0, ',', '.') ?></div>
        </div>
        <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-700 flex items-center justify-center text-lg">
          <i class="fa-solid fa-money-bill-wave"></i>
        </div>
      </div>

      <div class="bg-white rounded-3xl p-5 border border-stone-200/80 shadow-sm flex items-center justify-between">
        <div>
          <span class="text-xs font-bold uppercase text-stone-400">Pendapatan Non-Tunai (QR)</span>
          <div class="text-2xl font-extrabold text-blue-700 mt-1">Rp <?= number_format($kpi['omzet_qris'], 0, ',', '.') ?></div>
        </div>
        <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center text-lg">
          <i class="fa-solid fa-qrcode"></i>
        </div>
      </div>
    </div>

    <!-- Dua Kolom Analisis Keputusan -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
      <!-- Analisis Menu Terlaris -->
      <div class="lg:col-span-7 bg-white rounded-3xl p-6 border border-stone-200/80 shadow-sm">
        <div class="flex items-center gap-2.5 mb-1">
          <i class="fa-solid fa-fire text-terracotta"></i>
          <h2 class="font-extrabold text-lg text-espresso">Analisis Menu Terlaris (Best Seller)</h2>
        </div>
        <p class="text-xs text-stone-500 mb-4">Membantu manajer menentukan fokus promosi & pengadaan bahan utama</p>
        
        <table class="w-full text-left text-sm">
          <thead>
            <tr class="border-b border-stone-200 text-xs uppercase text-stone-500">
              <th class="py-2.5">Peringkat & Menu</th>
              <th class="py-2.5 text-center">Terjual</th>
              <th class="py-2.5 text-right">Kontribusi Omzet</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-100">
            <?php if (mysqli_num_rows($qTopMenu) === 0) : ?>
              <tr><td colspan="3" class="text-center py-6 text-stone-400 text-xs">Belum ada data penjualan pada periode ini.</td></tr>
            <?php else : ?>
              <?php $no = 1; while ($top = mysqli_fetch_assoc($qTopMenu)) : ?>
                <tr class="hover:bg-cream/60 transition">
                  <td class="py-3 font-bold text-espresso">#<?= $no++ ?> — <?= htmlspecialchars($top['nama_menu']) ?></td>
                  <td class="py-3 text-center font-extrabold text-terracotta"><?= (int)$top['total_terjual'] ?> Porsi</td>
                  <td class="py-3 text-right font-bold text-sage">Rp <?= number_format($top['total_pendapatan'], 0, ',', '.') ?></td>
                </tr>
              <?php endwhile; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Peringatan Stok Kritis -->
      <div class="lg:col-span-5 bg-white rounded-3xl p-6 border border-stone-200/80 shadow-sm">
        <div class="flex items-center gap-2.5 mb-1">
          <i class="fa-solid fa-triangle-exclamation text-amber-500"></i>
          <h2 class="font-extrabold text-lg text-espresso">Rekomendasi Restock (Stok &le; 5)</h2>
        </div>
        <p class="text-xs text-stone-500 mb-4">Peringatan dini barang habis agar operasional kasir tidak terhambat</p>
        
        <div class="space-y-2.5">
          <?php if (mysqli_num_rows($qStokKritis) === 0) : ?>
            <div class="p-4 rounded-2xl bg-sageLight text-sage text-xs font-bold flex items-center gap-2">
              <i class="fa-solid fa-circle-check"></i>
              <span>Seluruh stok menu dalam kondisi aman (> 5).</span>
            </div>
          <?php else : ?>
            <?php while ($sk = mysqli_fetch_assoc($qStokKritis)) : ?>
              <div class="flex items-center justify-between p-3.5 rounded-2xl <?= (int)$sk['stok'] === 0 ? 'bg-red-50 border border-red-200' : 'bg-amber-50 border border-amber-200' ?>">
                <span class="font-bold text-sm text-espresso"><?= htmlspecialchars($sk['nama_menu']) ?></span>
                <span class="px-3 py-1 rounded-full text-xs font-extrabold <?= (int)$sk['stok'] === 0 ? 'bg-red-600 text-white' : 'bg-amber-500 text-white' ?>">
                  Sisa: <?= (int)$sk['stok'] ?>
                </span>
              </div>
            <?php endwhile; ?>
          <?php endif; ?>
        </div>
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
</body>
</html>