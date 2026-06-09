<?php
// setup.php - Database Re-initialization & Diagnostics Tool

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'spp_paud';

echo "<h3>Alat Diagnosis & Inisialisasi Database SPP PAUD</h3>";

try {
    // Connect to MySQL
    $pdo = new PDO("mysql:host=$db_host;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8 COLLATE utf8_general_ci;");
    $pdo->exec("USE `$db_name`");
    echo "[OK] Database `$db_name` berhasil dibuat/ditemukan.<br>";
    
    // Re-create tables
    $pdo->exec("DROP TABLE IF EXISTS expenses");
    $pdo->exec("DROP TABLE IF EXISTS payments");
    $pdo->exec("DROP TABLE IF EXISTS students");
    $pdo->exec("DROP TABLE IF EXISTS classes");
    $pdo->exec("DROP TABLE IF EXISTS permissions");
    $pdo->exec("DROP TABLE IF EXISTS users");
    echo "[OK] Tabel lama berhasil dihapus (drop).<br>";
    
    // Create users table
    $pdo->exec("CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        name VARCHAR(100) NOT NULL,
        role ENUM('admin', 'bendahara', 'orang_tua') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Create classes table
    $pdo->exec("CREATE TABLE classes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_name VARCHAR(50) NOT NULL UNIQUE,
        spp_monthly DECIMAL(10,2) NOT NULL
    )");
    
    // Create students table
    $pdo->exec("CREATE TABLE students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nis VARCHAR(20) NOT NULL UNIQUE,
        name VARCHAR(100) NOT NULL,
        class_id INT NOT NULL,
        parent_name VARCHAR(100) NOT NULL,
        parent_user_id INT NULL,
        status ENUM('aktif', 'non_aktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
        FOREIGN KEY (parent_user_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    
    // Create payments table
    $pdo->exec("CREATE TABLE payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        invoice_no VARCHAR(20) NOT NULL UNIQUE,
        student_id INT NOT NULL,
        payment_month INT NOT NULL,
        payment_year INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        payment_date DATETIME NOT NULL,
        payment_method ENUM('Cash', 'Transfer Bank', 'Lainnya') NOT NULL,
        status ENUM('valid', 'pending', 'unpaid') DEFAULT 'valid',
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    )");
    
    // Create expenses table
    $pdo->exec("CREATE TABLE expenses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        expense_date DATE NOT NULL,
        description VARCHAR(255) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Create permissions table
    $pdo->exec("CREATE TABLE permissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        role ENUM('admin', 'bendahara', 'orang_tua') NOT NULL,
        feature VARCHAR(100) NOT NULL,
        is_allowed TINYINT(1) DEFAULT 1
    )");
    echo "[OK] Semua struktur tabel berhasil dibuat ulang.<br>";
    
    // Seed Classes
    $pdo->exec("INSERT INTO classes (id, class_name, spp_monthly) VALUES
    (1, 'TK A - Mawar', 250000.00),
    (2, 'TK B - Melati', 250000.00),
    (3, 'Playgroup - Tulip', 200000.00),
    (4, 'TK B - Bintang', 375000.00),
    (5, 'TK A1', 350000.00),
    (6, 'TK A2', 350000.00),
    (7, 'TK B1', 375000.00),
    (8, 'TK B2', 375000.00)");
    
    // Seed Users using NATIVE PHP password_hash for absolute correctness
    $password_raw = 'password123';
    $password_hash = password_hash($password_raw, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (id, username, password, name, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([1, 'admin', $password_hash, 'Admin Utama', 'admin']);
    $stmt->execute([2, 'bendahara', $password_hash, 'Siti Aminah (Bendahara)', 'bendahara']);
    $stmt->execute([3, 'orangtua', $password_hash, 'Ibu Siti Aminah (Wali)', 'orang_tua']);
    $stmt->execute([4, 'bambang', $password_hash, 'Bpk. Bambang', 'orang_tua']);
    $stmt->execute([5, 'sari', $password_hash, 'Ibu Sari', 'orang_tua']);
    $stmt->execute([6, 'irwan', $password_hash, 'Bpk. Irwan', 'orang_tua']);
    $stmt->execute([7, 'maya', $password_hash, 'Ibu Maya', 'orang_tua']);
    
    echo "[OK] Akun pengguna berhasil diseed (password menggunakan hash native PHP).<br>";
    
    // Seed Students
    $pdo->exec("INSERT INTO students (id, nis, name, class_id, parent_name, parent_user_id, status) VALUES
    (1, '2023001', 'Aditya Saputra', 5, 'Bpk. Bambang', 4, 'aktif'),
    (2, '2023005', 'Citra Rahayu', 2, 'Ibu Sari', 5, 'aktif'),
    (3, '2022142', 'Deni Kusuma', 1, 'Bpk. Irwan', 6, 'non_aktif'),
    (4, '2023012', 'Farah Nadira', 8, 'Ibu Maya', 7, 'aktif'),
    (5, '202301045', 'Ahmad Rifai', 4, 'Ibu Siti Aminah', 3, 'aktif'),
    (6, '2023002', 'Budi Setiawan', 1, 'Bpk. Budi', NULL, 'aktif'),
    (7, '2023003', 'Lestari Indah', 2, 'Bpk. Lestari', NULL, 'aktif'),
    (8, '2023004', 'Dedi Kurniawan', 3, 'Bpk. Dedi', NULL, 'aktif'),
    (9, '2023006', 'Bunga Wijaya', 6, 'Bpk. Wijaya', NULL, 'aktif'),
    (10, '2023007', 'Candra Pratama', 7, 'Bpk. Pratama', NULL, 'aktif'),
    (11, '2023008', 'Dina Rahmawati', 5, 'Bpk. Rahma', NULL, 'aktif'),
    (12, '2023009', 'Eka Ramadhan', 8, 'Bpk. Ramadhan', NULL, 'aktif')");
    
    // Seed Payments
    $pdo->exec("INSERT INTO payments (invoice_no, student_id, payment_month, payment_year, amount, payment_date, payment_method, status, created_by) VALUES
    ('INV-202311-001', 5, 11, 2023, 375000.00, '2023-11-05 09:12:00', 'Transfer Bank', 'valid', 2),
    ('INV-202308-002', 5, 8, 2023, 375000.00, '2023-08-12 14:30:00', 'Cash', 'valid', 2),
    ('INV-202307-003', 5, 7, 2023, 450000.00, '2023-07-10 10:05:00', 'Transfer Bank', 'valid', 2),
    ('INV-202405-001', 1, 5, 2024, 350000.00, '2024-05-15 08:30:00', 'Transfer Bank', 'valid', 2),
    ('INV-202405-002', 9, 5, 2024, 350000.00, '2024-05-18 10:00:00', 'Transfer Bank', 'valid', 2),
    ('INV-202405-003', 10, 5, 2024, 375000.00, '2024-05-20 11:15:00', 'Transfer Bank', 'valid', 2),
    ('INV-202405-004', 12, 5, 2024, 375000.00, '2024-05-22 09:45:00', 'Transfer Bank', 'valid', 2),
    ('INV-202404-001', 11, 4, 2024, 350000.00, '2024-04-10 14:20:00', 'Cash', 'valid', 2)");
    
    // Seed Expenses
    $pdo->exec("INSERT INTO expenses (expense_date, description, amount) VALUES
    ('2024-05-02', 'Pembelian ATK dan Buku Mewarnai', 750000.00),
    ('2024-05-10', 'Gaji Guru dan Staf PAUD', 15000000.00),
    ('2024-05-15', 'Biaya Listrik dan Internet Bulanan', 450000.00),
    ('2024-05-25', 'Renovasi Ringan Area Bermain Anak', 3200000.00)");
    
    // Seed Permissions
    $pdo->exec("INSERT INTO permissions (role, feature, is_allowed) VALUES
    ('admin', 'dashboard', 1),
    ('admin', 'siswa', 1),
    ('admin', 'pembayaran', 1),
    ('admin', 'laporan', 1),
    ('admin', 'pengguna', 1),
    ('admin', 'role', 1),
    ('bendahara', 'dashboard', 1),
    ('bendahara', 'siswa', 1),
    ('bendahara', 'pembayaran', 1),
    ('bendahara', 'laporan', 1),
    ('bendahara', 'pengguna', 0),
    ('bendahara', 'role', 0),
    ('orang_tua', 'dashboard', 1),
    ('orang_tua', 'siswa', 0),
    ('orang_tua', 'pembayaran', 0),
    ('orang_tua', 'laporan', 0),
    ('orang_tua', 'pengguna', 0),
    ('orang_tua', 'role', 0)");
    
    echo "[OK] Seluruh data awal (*seed data*) berhasil dimasukkan.<br><br>";
    echo "<h4 style='color: green;'>Proses inisialisasi sukses!</h4>";
    echo "Silakan coba login kembali:<br>";
    echo "- URL Login: <a href='login.php'>login.php</a><br>";
    echo "- Username: <strong>admin</strong> atau <strong>bendahara</strong> atau <strong>orangtua</strong><br>";
    echo "- Password: <strong>password123</strong><br>";
    
} catch (PDOException $e) {
    echo "<h4 style='color: red;'>Error: " . $e->getMessage() . "</h4>";
}
?>
