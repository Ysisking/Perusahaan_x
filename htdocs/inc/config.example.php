<?php
/*
 * Konfigurasi koneksi untuk InfinityFree.
 * Isi nilai di bawah dari panel InfinityFree: Client Area > akun hosting > MySQL Databases.
 * (Nama host berbentuk sqlXXX.infinityfree.com, BUKAN localhost.)
 * Jangan membagikan file ini setelah password diisi.
 */
const DB_HOST = 'ISI_MYSQL_HOSTNAME';      // contoh: sql123.infinityfree.com
const DB_PORT = 3306;
const DB_NAME = 'ISI_NAMA_DATABASE';       // contoh: if0_12345678_perusahaan_x
const DB_USER = 'ISI_USERNAME_DB';         // contoh: if0_12345678
const DB_PASS = 'ISI_PASSWORD_DB';

const APP_NAME = 'SI Perusahaan X';
const APP_DEBUG = false;                   // dimatikan di salinan deploy

date_default_timezone_set('Asia/Jakarta');
