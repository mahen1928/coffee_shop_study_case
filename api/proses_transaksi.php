<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/koneksi.php';
/** @var mysqli $conn */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "pesan" => "Metode tidak diizinkan."]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$items = $input['items'] ?? [];
$metode_pembayaran = $input['metode_pembayaran'] ?? 'Tunai';
$uang_diterima = (float) ($input['uang_diterima'] ?? 0);

if (empty($items)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "pesan" => "Keranjang pesanan masih kosong."]);
    exit;
}

$qSesi = mysqli_query($conn, "SELECT id_sesi FROM sesi_kas WHERE status = 'Buka' ORDER BY id_sesi DESC LIMIT 1");
$sesiAktif = mysqli_fetch_assoc($qSesi);
if (!$sesiAktif) {
    http_response_code(400);
    echo json_encode(["status" => "error", "pesan" => "Sesi Kas Harian belum dibuka! Buka sesi kas terlebih dahulu."]);
    exit;
}
$id_sesi = (int)$sesiAktif['id_sesi'];

mysqli_begin_transaction($conn);

try {
    $total_bayar = 0;
    $detail_valid = [];
    $kebutuhan_bahan = []; // [id_bahan => total_qty_terpakai]

    foreach ($items as $item) {
        $id_menu = (int)$item['id_menu'];
        $qty = (int)$item['qty'];

        $stmtMenu = mysqli_prepare($conn, "SELECT nama_menu, harga, stok FROM menu WHERE id_menu = ? FOR UPDATE");
        mysqli_stmt_bind_param($stmtMenu, "i", $id_menu);
        mysqli_stmt_execute($stmtMenu);
        $menuDb = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtMenu));

        if (!$menuDb || $menuDb['stok'] < $qty) {
            throw new Exception("Stok menu '{$menuDb['nama_menu']}' tidak mencukupi.");
        }

        $subtotal = (float)$menuDb['harga'] * $qty;
        $total_bayar += $subtotal;

        $detail_valid[] = [
            'id_menu' => $id_menu,
            'nama_menu' => $menuDb['nama_menu'],
            'qty' => $qty,
            'harga_satuan' => (float)$menuDb['harga'],
            'subtotal' => $subtotal
        ];

        // Hitung pemakaian bahan baku berdasarkan resep menu
        $stmtResep = mysqli_prepare($conn, "SELECT id_bahan, takaran_per_porsi FROM resep_menu WHERE id_menu = ?");
        mysqli_stmt_bind_param($stmtResep, "i", $id_menu);
        mysqli_stmt_execute($stmtResep);
        $resResep = mysqli_stmt_get_result($stmtResep);
        while ($resep = mysqli_fetch_assoc($resResep)) {
            $idB = (int)$resep['id_bahan'];
            $pakai = (float)$resep['takaran_per_porsi'] * $qty;
            $kebutuhan_bahan[$idB] = ($kebutuhan_bahan[$idB] ?? 0) + $pakai;
        }
    }

    // Validasi ketersediaan stok bahan baku sesuai resep
    foreach ($kebutuhan_bahan as $idB => $totalPakai) {
        $stmtBhn = mysqli_prepare($conn, "SELECT nama_bahan, satuan, stok_akhir FROM bahan_baku WHERE id_bahan = ? FOR UPDATE");
        mysqli_stmt_bind_param($stmtBhn, "i", $idB);
        mysqli_stmt_execute($stmtBhn);
        $bhnDb = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtBhn));

        if (!$bhnDb || (float)$bhnDb['stok_akhir'] < $totalPakai) {
            throw new Exception("Bahan baku '{$bhnDb['nama_bahan']}' tidak cukup (Butuh {$totalPakai} {$bhnDb['satuan']}, Tersedia {$bhnDb['stok_akhir']} {$bhnDb['satuan']}).");
        }
    }

    if ($metode_pembayaran === 'Tunai' && $uang_diterima < $total_bayar) {
        throw new Exception("Uang tunai kurang dari total pembayaran.");
    }

    $kembalian = ($metode_pembayaran === 'Tunai') ? ($uang_diterima - $total_bayar) : 0;
    $no_struk = "TRX-" . date("Ymd-His");
    $tanggal = date("Y-m-d H:i:s");

    $stmtTrx = mysqli_prepare($conn, "INSERT INTO transaksi (id_sesi, no_struk, tanggal, total_bayar, metode_pembayaran, uang_diterima, kembalian) VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmtTrx, "issdsdd", $id_sesi, $no_struk, $tanggal, $total_bayar, $metode_pembayaran, $uang_diterima, $kembalian);
    mysqli_stmt_execute($stmtTrx);
    $id_transaksi = mysqli_insert_id($conn);

    $stmtDet = mysqli_prepare($conn, "INSERT INTO detail_transaksi (id_transaksi, id_menu, qty, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
    $stmtStokMenu = mysqli_prepare($conn, "UPDATE menu SET stok = stok - ? WHERE id_menu = ?");
    $stmtUpdBhn = mysqli_prepare($conn, "UPDATE bahan_baku SET stok_keluar = stok_keluar + ?, stok_akhir = stok_akhir - ? WHERE id_bahan = ?");

    foreach ($detail_valid as $d) {
        mysqli_stmt_bind_param($stmtDet, "iiidd", $id_transaksi, $d['id_menu'], $d['qty'], $d['harga_satuan'], $d['subtotal']);
        mysqli_stmt_execute($stmtDet);

        mysqli_stmt_bind_param($stmtStokMenu, "ii", $d['qty'], $d['id_menu']);
        mysqli_stmt_execute($stmtStokMenu);
    }

    foreach ($kebutuhan_bahan as $idB => $totalPakai) {
        mysqli_stmt_bind_param($stmtUpdBhn, "ddi", $totalPakai, $totalPakai, $idB);
        mysqli_stmt_execute($stmtUpdBhn);
    }

    mysqli_commit($conn);

    echo json_encode([
        "status" => "success",
        "struk" => [
            "no_struk" => $no_struk,
            "tanggal" => date("d/m/Y H:i", strtotime($tanggal)),
            "items" => $detail_valid,
            "total_bayar" => $total_bayar,
            "metode_pembayaran" => $metode_pembayaran,
            "uang_diterima" => $uang_diterima,
            "kembalian" => $kembalian
        ]
    ]);
} catch (Exception $e) {
    mysqli_rollback($conn);
    http_response_code(400);
    echo json_encode(["status" => "error", "pesan" => $e->getMessage()]);
}