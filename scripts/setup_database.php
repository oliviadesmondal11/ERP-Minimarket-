<?php

/**
 * Script Setup & Migrasi Database Terpisah
 * Mendukung: MySQL / MariaDB (XAMPP), PostgreSQL, dan SQLite
 * 
 * Cara Penggunaan:
 *   php scripts/setup_database.php
 * atau cukup klik ganda: setup_database.bat
 */

require_once dirname(__DIR__) . '/app/Database.php';
require_once dirname(__DIR__) . '/app/Helpers.php';
require_once dirname(__DIR__) . '/app/Models/DashboardModel.php';

use App\Database;
use App\Helpers;
use App\Models\DashboardModel;

echo "=================================================================\n";
echo "   SISTEM SETUP & MIGRASI DATABASE - PT RANTAU MART RIAU\n";
echo "=================================================================\n\n";

Database::loadEnv(dirname(__DIR__) . '/.env');

$driver = strtolower(getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? 'sqlite'));
$host = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? '127.0.0.1');
$port = getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '3306');
$dbName = getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? 'rantaumart_erp');
$user = getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? 'root');
$password = getenv('DB_PASSWORD') ?? ($_ENV['DB_PASSWORD'] ?? '');

echo "Tipe Database Terpilih di .env : " . strtoupper($driver) . "\n";

if ($driver === 'mysql') {
    echo "Host Target                    : {$host}:{$port}\n";
    echo "Nama Database                  : {$dbName}\n";
    echo "User                           : {$user}\n\n";
    echo "[1/3] Menghubungkan ke MySQL Server...\n";

    try {
        $rootPdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5
        ]);
        echo "      -> Berhasil terhubung ke server MySQL!\n";

        echo "[2/3] Memastikan database `{$dbName}` tersedia...\n";
        $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");

        $pdo = new PDO("mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4", $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);

        echo "[3/3] Menjalankan skema tabel & seed data dari database/schema_mysql.sql...\n";
        $sql = file_get_contents(dirname(__DIR__) . '/database/schema_mysql.sql');
        $pdo->exec($sql);
        echo "      -> Skema & data master berhasil diisi ke database MySQL!\n\n";

    } catch (\Throwable $e) {
        echo "\n[ERROR] Gagal melakukan setup MySQL: " . $e->getMessage() . "\n";
        echo "Tips: Pastikan modul MySQL pada XAMPP Control Panel sudah berstatus 'Started' (running di port {$port}).\n";
        exit(1);
    }

} elseif ($driver === 'pgsql') {
    $port = $port ?: '5432';
    echo "Host Target                    : {$host}:{$port}\n";
    echo "Nama Database                  : {$dbName}\n";
    echo "User                           : {$user}\n\n";
    echo "[1/3] Menghubungkan ke PostgreSQL...\n";

    try {
        $pdo = new PDO("pgsql:host={$host};port={$port};dbname={$dbName};", $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        echo "      -> Berhasil terhubung ke PostgreSQL!\n";

        echo "[2/3] Menjalankan skema tabel & seed data dari outputs/01_rantau_mart_schema_seed.sql...\n";
        $sql = file_get_contents(dirname(__DIR__) . '/outputs/01_rantau_mart_schema_seed.sql');
        $pdo->exec($sql);
        echo "      -> Skema & data master berhasil diisi ke PostgreSQL!\n\n";
    } catch (\Throwable $e) {
        echo "\n[ERROR] Gagal melakukan setup PostgreSQL: " . $e->getMessage() . "\n";
        echo "Tips: Pastikan service PostgreSQL sudah berjalan dan database '{$dbName}' sudah dibuat di pgAdmin.\n";
        exit(1);
    }

} else {
    echo "Pilihan: Embedded Persistent SQLite (database/rantaumart.db)\n\n";
    echo "[1/2] Menginisialisasi SQLite database...\n";
    Database::resetFixture();
    $pdo = Database::getConnection();
    echo "[2/2] Inisialisasi tabel dan master data selesai!\n\n";
}

// Verifikasi kontrol data baseline
$dash = new DashboardModel($pdo);
$m = $dash->getBaselineMetrics();

echo "=================================================================\n";
echo "VERIFIKASI INTEGRITAS DATA MASTER & SALDO AWAL:\n";
echo "=================================================================\n";
echo "1. Total Stok Fisik On Hand : " . number_format($m['total_on_hand'], 0, ',', '.') . " pcs (Target: 1.500 pcs) " . ($m['total_on_hand'] === 1500 ? "OK" : "CHECK") . "\n";
echo "2. Valuasi Persediaan       : Rp " . number_format($m['total_stock_value'], 0, ',', '.') . " (Target: Rp9.628.900) " . ($m['total_stock_value'] === 9628900 ? "OK" : "CHECK") . "\n";
echo "3. Piutang Usaha (AR)       : Rp " . number_format($m['total_ar'], 0, ',', '.') . " (Target: Rp888.000) " . ($m['total_ar'] === 888000 ? "OK" : "CHECK") . "\n";
echo "4. Utang Usaha (AP)         : Rp " . number_format($m['total_ap'], 0, ',', '.') . " (Target: Rp555.000) " . ($m['total_ap'] === 555000 ? "OK" : "CHECK") . "\n";
echo "5. Saldo Kas & Bank         : Rp " . number_format($m['bank_balance'], 0, ',', '.') . " (Target: Rp15.000.000) " . ($m['bank_balance'] === 15000000 ? "OK" : "CHECK") . "\n";
echo "6. Kas Laci Toko (POS)      : Rp " . number_format($m['pos_cash'], 0, ',', '.') . " (Target: Rp200.000) " . ($m['pos_cash'] === 200000 ? "OK" : "CHECK") . "\n";
echo "7. Available AIR-600 WH-PKU : {$m['available_air600_wh']} pcs (Target: 72 pcs) " . ($m['available_air600_wh'] === 72 ? "OK" : "CHECK") . "\n";
echo "=================================================================\n";
echo "SETUP DATABASE BERHASIL 100%! Aplikasi siap digunakan di browser.\n";
echo "Tautan: http://localhost:8000\n";
echo "=================================================================\n";
