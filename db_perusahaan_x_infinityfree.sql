/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.19-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: db_perusahaan_x
-- ------------------------------------------------------
-- Server version	10.11.19-MariaDB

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
-- Table structure for table `faktur`
--

-- View lama dibuang (InfinityFree tidak mengizinkan VIEW); aman bila belum ada.
DROP VIEW IF EXISTS `v_piutang`;
DROP VIEW IF EXISTS `v_perlu_restok`;

DROP TABLE IF EXISTS `faktur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `faktur` (
  `no_faktur` varchar(20) NOT NULL,
  `jenis` enum('JUAL','BELI') NOT NULL,
  `tgl_faktur` date NOT NULL,
  `jatuh_tempo` date NOT NULL,
  `total` decimal(15,2) NOT NULL,
  PRIMARY KEY (`no_faktur`),
  CHECK (`jatuh_tempo` >= `tgl_faktur`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `faktur`
--

/*!40000 ALTER TABLE `faktur` DISABLE KEYS */;
INSERT INTO `faktur` VALUES
('FB-2026-0021','BELI','2026-10-08','2026-11-22',27000000.00),
('FJ-2026-0410','JUAL','2026-10-03','2026-11-02',12000000.00),
('FJ-2026-0411','JUAL','2026-10-06','2026-11-05',8800000.00);
/*!40000 ALTER TABLE `faktur` ENABLE KEYS */;

--
-- Table structure for table `faktur_pembelian`
--

DROP TABLE IF EXISTS `faktur_pembelian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `faktur_pembelian` (
  `no_faktur` varchar(20) NOT NULL,
  `no_po` varchar(20) NOT NULL,
  PRIMARY KEY (`no_faktur`),
  KEY `fk_fb_po` (`no_po`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `faktur_pembelian`
--

/*!40000 ALTER TABLE `faktur_pembelian` DISABLE KEYS */;
INSERT INTO `faktur_pembelian` VALUES
('FB-2026-0021','PO-2026-10-021');
/*!40000 ALTER TABLE `faktur_pembelian` ENABLE KEYS */;

--
-- Table structure for table `faktur_penjualan`
--

DROP TABLE IF EXISTS `faktur_penjualan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `faktur_penjualan` (
  `no_faktur` varchar(20) NOT NULL,
  `no_pesanan` varchar(20) NOT NULL,
  PRIMARY KEY (`no_faktur`),
  KEY `fk_fj_pesanan` (`no_pesanan`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `faktur_penjualan`
--

/*!40000 ALTER TABLE `faktur_penjualan` DISABLE KEYS */;
INSERT INTO `faktur_penjualan` VALUES
('FJ-2026-0410','PJ-2026-10-0410'),
('FJ-2026-0411','PJ-2026-10-0411');
/*!40000 ALTER TABLE `faktur_penjualan` ENABLE KEYS */;

--
-- Table structure for table `item_pesanan`
--

DROP TABLE IF EXISTS `item_pesanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `item_pesanan` (
  `no_pesanan` varchar(20) NOT NULL,
  `id_produk` char(6) NOT NULL,
  `qty` int(11) NOT NULL,
  `harga_satuan` decimal(15,2) NOT NULL,
  PRIMARY KEY (`no_pesanan`,`id_produk`),
  KEY `fk_item_produk` (`id_produk`),
  CHECK (`qty` > 0)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `item_pesanan`
--

/*!40000 ALTER TABLE `item_pesanan` DISABLE KEYS */;
INSERT INTO `item_pesanan` VALUES
('PJ-2026-10-0410','PRD001',20,450000.00),
('PJ-2026-10-0410','PRD004',15,200000.00),
('PJ-2026-10-0411','PRD002',10,600000.00),
('PJ-2026-10-0411','PRD003',8,350000.00),
('PJ-2026-10-0412','PRD005',10,1800000.00),
('PJ-2026-10-0413','PRD001',5,450000.00);
/*!40000 ALTER TABLE `item_pesanan` ENABLE KEYS */;

--
-- Table structure for table `item_po`
--

DROP TABLE IF EXISTS `item_po`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `item_po` (
  `no_po` varchar(20) NOT NULL,
  `id_produk` char(6) NOT NULL,
  `qty` int(11) NOT NULL,
  `harga_beli` decimal(15,2) NOT NULL,
  PRIMARY KEY (`no_po`,`id_produk`),
  KEY `fk_itempo_produk` (`id_produk`),
  CHECK (`qty` > 0)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `item_po`
--

/*!40000 ALTER TABLE `item_po` DISABLE KEYS */;
INSERT INTO `item_po` VALUES
('PO-2026-10-021','PRD002',60,450000.00),
('PO-2026-10-022','PRD004',50,140000.00);
/*!40000 ALTER TABLE `item_po` ENABLE KEYS */;

--
-- Table structure for table `pelanggan`
--

DROP TABLE IF EXISTS `pelanggan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pelanggan` (
  `id_pelanggan` char(6) NOT NULL,
  `nama_usaha` varchar(100) NOT NULL,
  `kota` varchar(50) NOT NULL,
  `limit_kredit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `termin_hari` tinyint(3) unsigned NOT NULL DEFAULT 30,
  `status` enum('AKTIF','NONAKTIF') NOT NULL DEFAULT 'AKTIF',
  PRIMARY KEY (`id_pelanggan`),
  CHECK (`limit_kredit` >= 0)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pelanggan`
--

/*!40000 ALTER TABLE `pelanggan` DISABLE KEYS */;
INSERT INTO `pelanggan` VALUES
('PLG001','Toko Elektronik Maju Jaya','Bandung',50000000.00,30,'AKTIF'),
('PLG002','CV Sinar Rumah Tangga','Cimahi',30000000.00,30,'AKTIF'),
('PLG003','Toko Berkah Elektrik','Garut',20000000.00,14,'AKTIF'),
('PLG004','UD Sentosa Abadi','Sumedang',15000000.00,14,'NONAKTIF'),
('PLG005','Toko Elektronik Sejahtera','Surabaya',1000000.00,30,'AKTIF'),
('PLG990','UJI SINKRON - baris uji, boleh dihapus','Uji',1000.00,30,'AKTIF');
/*!40000 ALTER TABLE `pelanggan` ENABLE KEYS */;

--
-- Table structure for table `pemasok`
--

DROP TABLE IF EXISTS `pemasok`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pemasok` (
  `id_pemasok` char(6) NOT NULL,
  `nama_pemasok` varchar(100) NOT NULL,
  `termin_hari` tinyint(3) unsigned NOT NULL DEFAULT 30,
  `lead_time_hari` tinyint(3) unsigned NOT NULL DEFAULT 7,
  PRIMARY KEY (`id_pemasok`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pemasok`
--

/*!40000 ALTER TABLE `pemasok` DISABLE KEYS */;
INSERT INTO `pemasok` VALUES
('SUP001','PT Cahaya Elektrindo',30,7),
('SUP002','PT Mitra Home Appliance',45,14);
/*!40000 ALTER TABLE `pemasok` ENABLE KEYS */;

--
-- Table structure for table `pembayaran`
--

DROP TABLE IF EXISTS `pembayaran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pembayaran` (
  `id_bayar` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `no_faktur` varchar(20) NOT NULL,
  `tgl_bayar` date NOT NULL,
  `jumlah` decimal(15,2) NOT NULL,
  `metode` enum('TRANSFER','TUNAI','GIRO') NOT NULL DEFAULT 'TRANSFER',
  PRIMARY KEY (`id_bayar`),
  KEY `fk_bayar_faktur` (`no_faktur`),
  CHECK (`jumlah` > 0)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pembayaran`
--

/*!40000 ALTER TABLE `pembayaran` DISABLE KEYS */;
INSERT INTO `pembayaran` VALUES
(1,'FJ-2026-0410','2026-10-28',12000000.00,'TRANSFER'),
(2,'FJ-2026-0411','2026-10-30',5000000.00,'TRANSFER');
/*!40000 ALTER TABLE `pembayaran` ENABLE KEYS */;

--
-- Table structure for table `penerimaan_barang`
--

DROP TABLE IF EXISTS `penerimaan_barang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `penerimaan_barang` (
  `no_gr` varchar(20) NOT NULL,
  `no_po` varchar(20) NOT NULL,
  `id_produk` char(6) NOT NULL,
  `tgl_terima` date NOT NULL,
  `qty_diterima` int(11) NOT NULL,
  PRIMARY KEY (`no_gr`,`id_produk`),
  KEY `fk_gr_itempo` (`no_po`,`id_produk`),
  CHECK (`qty_diterima` > 0)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penerimaan_barang`
--

/*!40000 ALTER TABLE `penerimaan_barang` DISABLE KEYS */;
INSERT INTO `penerimaan_barang` VALUES
('GR-2026-10-015','PO-2026-10-021','PRD002','2026-10-08',60);
/*!40000 ALTER TABLE `penerimaan_barang` ENABLE KEYS */;

--
-- Table structure for table `pengiriman`
--

DROP TABLE IF EXISTS `pengiriman`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengiriman` (
  `no_pengiriman` varchar(20) NOT NULL,
  `no_pesanan` varchar(20) NOT NULL,
  `nama_ekspedisi` varchar(50) NOT NULL,
  `no_resi` varchar(30) DEFAULT NULL,
  `status` enum('DISIAPKAN','DALAM_PERJALANAN','DITERIMA') NOT NULL DEFAULT 'DISIAPKAN',
  PRIMARY KEY (`no_pengiriman`),
  UNIQUE KEY `uq_kirim_pesanan` (`no_pesanan`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengiriman`
--

/*!40000 ALTER TABLE `pengiriman` DISABLE KEYS */;
INSERT INTO `pengiriman` VALUES
('KRM-0410','PJ-2026-10-0410','JNE Cargo','JNC0410773','DITERIMA'),
('KRM-0411','PJ-2026-10-0411','SiCepat Cargo','SCP0411289','DALAM_PERJALANAN');
/*!40000 ALTER TABLE `pengiriman` ENABLE KEYS */;

--
-- Table structure for table `persediaan`
--

DROP TABLE IF EXISTS `persediaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `persediaan` (
  `id_produk` char(6) NOT NULL,
  `qty_onhand` int(11) NOT NULL DEFAULT 0,
  `qty_reserved` int(11) NOT NULL DEFAULT 0,
  `reorder_point` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_produk`),
  CHECK (`qty_onhand` >= 0 and `qty_reserved` >= 0)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `persediaan`
--

/*!40000 ALTER TABLE `persediaan` DISABLE KEYS */;
INSERT INTO `persediaan` VALUES
('PRD001',120,0,40),
('PRD002',95,0,50),
('PRD003',60,0,30),
('PRD004',18,0,25),
('PRD005',12,10,10);
/*!40000 ALTER TABLE `persediaan` ENABLE KEYS */;

--
-- Table structure for table `pesanan_pembelian`
--

DROP TABLE IF EXISTS `pesanan_pembelian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pesanan_pembelian` (
  `no_po` varchar(20) NOT NULL,
  `id_pemasok` char(6) NOT NULL,
  `tgl_po` date NOT NULL,
  `status` enum('DRAFT','TERBIT','DITERIMA','BATAL') NOT NULL DEFAULT 'DRAFT',
  PRIMARY KEY (`no_po`),
  KEY `fk_po_pemasok` (`id_pemasok`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pesanan_pembelian`
--

/*!40000 ALTER TABLE `pesanan_pembelian` DISABLE KEYS */;
INSERT INTO `pesanan_pembelian` VALUES
('PO-2026-10-021','SUP002','2026-10-06','DITERIMA'),
('PO-2026-10-022','SUP001','2026-10-10','TERBIT');
/*!40000 ALTER TABLE `pesanan_pembelian` ENABLE KEYS */;

--
-- Table structure for table `pesanan_penjualan`
--

DROP TABLE IF EXISTS `pesanan_penjualan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pesanan_penjualan` (
  `no_pesanan` varchar(20) NOT NULL,
  `id_pelanggan` char(6) NOT NULL,
  `tgl_pesanan` date NOT NULL,
  `alamat_kirim` varchar(200) NOT NULL,
  `status` enum('BARU','DIKONFIRMASI','DIKIRIM','SELESAI','BATAL') NOT NULL DEFAULT 'BARU',
  PRIMARY KEY (`no_pesanan`),
  KEY `fk_pesanan_pelanggan` (`id_pelanggan`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pesanan_penjualan`
--

/*!40000 ALTER TABLE `pesanan_penjualan` DISABLE KEYS */;
INSERT INTO `pesanan_penjualan` VALUES
('PJ-2026-10-0410','PLG001','2026-10-02','Jl. Asia Afrika 12, Bandung','SELESAI'),
('PJ-2026-10-0411','PLG002','2026-10-05','Jl. Gandawijaya 7, Cimahi','DIKIRIM'),
('PJ-2026-10-0412','PLG001','2026-10-09','Jl. Asia Afrika 12, Bandung','DIKONFIRMASI'),
('PJ-2026-10-0413','PLG003','2026-10-12','Jl. Ciledug 40, Garut','BARU');
/*!40000 ALTER TABLE `pesanan_penjualan` ENABLE KEYS */;

--
-- Table structure for table `produk`
--

DROP TABLE IF EXISTS `produk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `produk` (
  `id_produk` char(6) NOT NULL,
  `nama_produk` varchar(100) NOT NULL,
  `satuan` varchar(10) NOT NULL DEFAULT 'unit',
  `harga_jual` decimal(15,2) NOT NULL,
  PRIMARY KEY (`id_produk`),
  CHECK (`harga_jual` > 0)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `produk`
--

/*!40000 ALTER TABLE `produk` DISABLE KEYS */;
INSERT INTO `produk` VALUES
('PRD001','Kipas Angin Berdiri 16\"','unit',450000.00),
('PRD002','Rice Cooker 1,8 L','unit',600000.00),
('PRD003','Blender 2 in 1','unit',350000.00),
('PRD004','Setrika Listrik','unit',200000.00),
('PRD005','Dispenser Galon Bawah','unit',1800000.00);
/*!40000 ALTER TABLE `produk` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-22 23:41:30
