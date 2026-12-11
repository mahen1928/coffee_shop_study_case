-- MariaDB dump 10.19  Distrib 10.4.25-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: kasir
-- ------------------------------------------------------
-- Server version	10.4.25-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id_audit` int(11) NOT NULL AUTO_INCREMENT,
  `id_sesi` int(11) DEFAULT NULL,
  `id_bahan` int(11) DEFAULT NULL,
  `tanggal` datetime DEFAULT current_timestamp(),
  `modul` varchar(50) NOT NULL,
  `aksi` varchar(50) NOT NULL,
  `nilai_sistem` decimal(12,3) DEFAULT NULL,
  `nilai_fisik` decimal(12,3) DEFAULT NULL,
  `selisih` decimal(12,3) DEFAULT NULL,
  `alasan` text NOT NULL,
  `status_persetujuan` enum('Menunggu Persetujuan','Disetujui Pemilik') DEFAULT 'Menunggu Persetujuan',
  PRIMARY KEY (`id_audit`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,NULL,2,'2026-12-11 14:26:01','Inventori Bahan Baku','Penyesuaian Stok',15.000,2.000,-13.000,'beras bmw','Menunggu Persetujuan');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bahan_baku`
--

DROP TABLE IF EXISTS `bahan_baku`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bahan_baku` (
  `id_bahan` int(11) NOT NULL AUTO_INCREMENT,
  `nama_bahan` varchar(100) NOT NULL,
  `satuan` varchar(20) NOT NULL,
  `stok_awal` decimal(10,3) NOT NULL DEFAULT 0.000,
  `stok_masuk` decimal(10,3) NOT NULL DEFAULT 0.000,
  `stok_keluar` decimal(10,3) NOT NULL DEFAULT 0.000,
  `penyesuaian` decimal(10,3) NOT NULL DEFAULT 0.000,
  `stok_akhir` decimal(10,3) NOT NULL DEFAULT 0.000,
  `stok_minimum` decimal(10,3) NOT NULL DEFAULT 1.000,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_bahan`),
  UNIQUE KEY `nama_bahan` (`nama_bahan`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bahan_baku`
--

LOCK TABLES `bahan_baku` WRITE;
/*!40000 ALTER TABLE `bahan_baku` DISABLE KEYS */;
INSERT INTO `bahan_baku` VALUES (1,'Ayam Potong','kg',10.000,0.000,0.000,0.000,10.000,3.000,'2026-12-11 13:58:37'),(2,'Beras','kg',15.000,0.000,0.000,-13.000,2.000,5.000,'2026-12-11 14:26:01'),(3,'Tepung Bumbu','kg',5.000,0.000,0.000,0.000,5.000,1.500,'2026-12-11 13:58:37'),(4,'Cabai Rawit','kg',3.000,0.000,0.000,0.000,3.000,1.000,'2026-12-11 13:58:37'),(5,'Minyak Goreng','liter',10.000,0.000,0.000,0.000,10.000,3.000,'2026-12-11 13:58:37'),(6,'Keju Lembaran','lembar',50.000,0.000,0.000,0.000,50.000,15.000,'2026-12-11 13:58:37'),(7,'Teh Celup','pcs',100.000,0.000,0.000,0.000,100.000,25.000,'2026-12-11 13:58:37'),(8,'Gula Pasir','kg',5.000,0.000,0.000,0.000,5.000,1.500,'2026-12-11 13:58:37');
/*!40000 ALTER TABLE `bahan_baku` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_transaksi`
--

DROP TABLE IF EXISTS `detail_transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detail_transaksi` (
  `id_detail` int(11) NOT NULL AUTO_INCREMENT,
  `id_transaksi` int(11) NOT NULL,
  `id_menu` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `harga_satuan` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `fk_detail_transaksi` (`id_transaksi`),
  KEY `fk_detail_menu` (`id_menu`),
  CONSTRAINT `fk_detail_menu` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_transaksi` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_transaksi`
--

LOCK TABLES `detail_transaksi` WRITE;
/*!40000 ALTER TABLE `detail_transaksi` DISABLE KEYS */;
INSERT INTO `detail_transaksi` VALUES (1,1,1,1,25000.00,25000.00),(2,1,4,1,18000.00,18000.00),(3,2,2,1,22000.00,22000.00),(4,2,7,1,15000.00,15000.00),(5,3,8,1,5000.00,5000.00),(6,3,4,1,18000.00,18000.00),(7,4,4,1,18000.00,18000.00),(8,5,2,1,22000.00,22000.00),(9,5,8,9,5000.00,45000.00),(10,5,7,1,15000.00,15000.00);
/*!40000 ALTER TABLE `detail_transaksi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log_stok`
--

DROP TABLE IF EXISTS `log_stok`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `log_stok` (
  `id_log` int(11) NOT NULL AUTO_INCREMENT,
  `id_menu` int(11) NOT NULL,
  `tanggal` datetime DEFAULT current_timestamp(),
  `jenis` enum('Stok Masuk','Stok Keluar','Penyesuaian') NOT NULL,
  `jumlah` int(11) NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  PRIMARY KEY (`id_log`),
  KEY `id_menu` (`id_menu`),
  CONSTRAINT `log_stok_ibfk_1` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_stok`
--

LOCK TABLES `log_stok` WRITE;
/*!40000 ALTER TABLE `log_stok` DISABLE KEYS */;
/*!40000 ALTER TABLE `log_stok` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `menu`
--

DROP TABLE IF EXISTS `menu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `menu` (
  `id_menu` int(11) NOT NULL AUTO_INCREMENT,
  `kode_barcode` varchar(50) NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `harga` decimal(10,2) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_menu`),
  UNIQUE KEY `kode_barcode` (`kode_barcode`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `menu`
--

LOCK TABLES `menu` WRITE;
/*!40000 ALTER TABLE `menu` DISABLE KEYS */;
INSERT INTO `menu` VALUES (1,'MN001','Nasi Goreng Spesial',25000.00,30,'2026-11-24 12:25:23','2026-11-24 12:25:23'),(2,'MN002','Ayam Geprek Sambal Matah',22000.00,24,'2026-11-24 12:25:23','2026-11-24 13:15:13'),(3,'MN003','Mie Goreng Jawa',20000.00,15,'2026-11-24 12:25:23','2026-11-24 12:25:23'),(4,'MN004','Kopi Susu Gula Aren',18000.00,38,'2026-11-24 12:25:23','2026-11-24 13:14:19'),(5,'MN005','Es Teh Manis',6000.00,50,'2026-11-24 12:25:23','2026-11-24 12:25:23'),(6,'MN006','Matcha Latte',23000.00,0,'2026-11-24 12:25:23','2026-11-24 12:25:23'),(7,'MN007','Kentang Goreng',15000.00,19,'2026-11-24 12:25:23','2026-11-24 13:15:13'),(8,'MN008','Air Mineral 600ml',5000.00,50,'2026-11-24 12:25:23','2026-11-24 13:15:13');
/*!40000 ALTER TABLE `menu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pembelian_bahan`
--

DROP TABLE IF EXISTS `pembelian_bahan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pembelian_bahan` (
  `id_pembelian` int(11) NOT NULL AUTO_INCREMENT,
  `id_sesi` int(11) NOT NULL,
  `id_bahan` int(11) NOT NULL,
  `tanggal` datetime DEFAULT current_timestamp(),
  `qty_beli` decimal(10,3) NOT NULL,
  `harga_total` decimal(12,2) NOT NULL,
  `bukti_nota` varchar(255) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_pembelian`),
  KEY `id_sesi` (`id_sesi`),
  KEY `id_bahan` (`id_bahan`),
  CONSTRAINT `pembelian_bahan_ibfk_1` FOREIGN KEY (`id_sesi`) REFERENCES `sesi_kas` (`id_sesi`) ON DELETE CASCADE,
  CONSTRAINT `pembelian_bahan_ibfk_2` FOREIGN KEY (`id_bahan`) REFERENCES `bahan_baku` (`id_bahan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pembelian_bahan`
--

LOCK TABLES `pembelian_bahan` WRITE;
/*!40000 ALTER TABLE `pembelian_bahan` DISABLE KEYS */;
/*!40000 ALTER TABLE `pembelian_bahan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengeluaran`
--

DROP TABLE IF EXISTS `pengeluaran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pengeluaran` (
  `id_pengeluaran` int(11) NOT NULL AUTO_INCREMENT,
  `id_sesi` int(11) NOT NULL,
  `tanggal` datetime DEFAULT current_timestamp(),
  `keterangan` varchar(255) NOT NULL,
  `kategori` enum('Belanja Bahan Baku','Operasional Lainnya') DEFAULT 'Belanja Bahan Baku',
  `nominal` decimal(12,2) NOT NULL,
  `bukti_nota` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_pengeluaran`),
  KEY `id_sesi` (`id_sesi`),
  CONSTRAINT `pengeluaran_ibfk_1` FOREIGN KEY (`id_sesi`) REFERENCES `sesi_kas` (`id_sesi`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengeluaran`
--

LOCK TABLES `pengeluaran` WRITE;
/*!40000 ALTER TABLE `pengeluaran` DISABLE KEYS */;
/*!40000 ALTER TABLE `pengeluaran` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `resep_menu`
--

DROP TABLE IF EXISTS `resep_menu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `resep_menu` (
  `id_resep` int(11) NOT NULL AUTO_INCREMENT,
  `id_menu` int(11) NOT NULL,
  `id_bahan` int(11) NOT NULL,
  `takaran_per_porsi` decimal(10,3) NOT NULL,
  PRIMARY KEY (`id_resep`),
  UNIQUE KEY `uq_menu_bahan` (`id_menu`,`id_bahan`),
  KEY `id_bahan` (`id_bahan`),
  CONSTRAINT `resep_menu_ibfk_1` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON DELETE CASCADE,
  CONSTRAINT `resep_menu_ibfk_2` FOREIGN KEY (`id_bahan`) REFERENCES `bahan_baku` (`id_bahan`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `resep_menu`
--

LOCK TABLES `resep_menu` WRITE;
/*!40000 ALTER TABLE `resep_menu` DISABLE KEYS */;
INSERT INTO `resep_menu` VALUES (1,5,7,1.000);
/*!40000 ALTER TABLE `resep_menu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sesi_kas`
--

DROP TABLE IF EXISTS `sesi_kas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sesi_kas` (
  `id_sesi` int(11) NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `waktu_buka` datetime DEFAULT current_timestamp(),
  `waktu_tutup` datetime DEFAULT NULL,
  `modal_awal` decimal(12,2) NOT NULL DEFAULT 500000.00,
  `uang_fisik_aktual` decimal(12,2) DEFAULT NULL,
  `saldo_kas_sistem` decimal(12,2) DEFAULT NULL,
  `selisih_kas` decimal(12,2) DEFAULT NULL,
  `status` enum('Buka','Tutup') DEFAULT 'Buka',
  `stok_fisik_tutup` decimal(10,3) DEFAULT NULL,
  `catatan_selisih` text DEFAULT NULL,
  PRIMARY KEY (`id_sesi`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sesi_kas`
--

LOCK TABLES `sesi_kas` WRITE;
/*!40000 ALTER TABLE `sesi_kas` DISABLE KEYS */;
/*!40000 ALTER TABLE `sesi_kas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transaksi`
--

DROP TABLE IF EXISTS `transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transaksi` (
  `id_transaksi` int(11) NOT NULL AUTO_INCREMENT,
  `no_struk` varchar(30) NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  `total_bayar` decimal(10,2) NOT NULL,
  `metode_pembayaran` enum('Tunai','Non-Tunai') NOT NULL,
  `uang_diterima` decimal(10,2) NOT NULL,
  `kembalian` decimal(10,2) NOT NULL DEFAULT 0.00,
  `id_sesi` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_transaksi`),
  UNIQUE KEY `no_struk` (`no_struk`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transaksi`
--

LOCK TABLES `transaksi` WRITE;
/*!40000 ALTER TABLE `transaksi` DISABLE KEYS */;
INSERT INTO `transaksi` VALUES (1,'TRX-20261124-001','2026-11-24 10:15:00',43000.00,'Tunai',50000.00,7000.00,NULL),(2,'TRX-20261124-002','2026-11-24 11:30:00',37000.00,'Non-Tunai',37000.00,0.00,NULL),(3,'TRX-20261124-200808-95','2026-11-24 20:08:08',23000.00,'Non-Tunai',23000.00,0.00,NULL),(4,'TRX-20261124-201419-95','2026-11-24 20:14:19',18000.00,'Non-Tunai',18000.00,0.00,NULL),(5,'TRX-20261124-201513-70','2026-11-24 20:15:13',82000.00,'Tunai',100000.00,18000.00,NULL);
/*!40000 ALTER TABLE `transaksi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('kasir','manajerial') NOT NULL DEFAULT 'kasir',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Karyawan Kasir','kasir','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','kasir','2026-12-11 14:09:56'),(2,'Fajar (Pemilik / Manajer)','manajer','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','manajerial','2026-12-11 14:09:56');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-11 14:44:21
