<?php
// siswa_tambah.php
include_once 'header.php';

// Check permissions
if ($user_role == 'orang_tua') {
    header("Location: orang_tua.php");
    exit;
}

$error = '';
$success = '';

// Fetch classes list for dropdown
$classes = $pdo->query("SELECT * FROM classes ORDER BY class_name ASC")->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nis = trim($_POST['nis']);
    $name = trim($_POST['name']);
    $class_id = $_POST['class_id'];
    $parent_name = trim($_POST['parent_name']);
    $status = $_POST['status'];
    $create_parent_user = isset($_POST['create_parent_user']) ? 1 : 0;
    
    if (empty($nis) || empty($name) || empty($class_id) || empty($parent_name)) {
        $error = 'Semua field wajib diisi.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Check if NIS already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE nis = ?");
            $stmt->execute([$nis]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("NIS $nis sudah terdaftar.");
            }
            
            $parent_user_id = null;
            if ($create_parent_user) {
                // Check if username already exists
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
                $stmt->execute([$nis]); // username is same as NIS
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception("Username parent (menggunakan NIS $nis) sudah terdaftar.");
                }
                
                // Create parent user account
                $parent_pass_hash = password_hash('password123', PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, name, role) VALUES (?, ?, ?, 'orang_tua')");
                $stmt->execute([$nis, $parent_pass_hash, 'Orang Tua ' . $name]);
                $parent_user_id = $pdo->lastInsertId();
            }
            
            // Insert Student
            $stmt = $pdo->prepare("INSERT INTO students (nis, name, class_id, parent_name, parent_user_id, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nis, $name, $class_id, $parent_name, $parent_user_id, $status]);
            
            $pdo->commit();
            $success = 'Siswa baru berhasil ditambahkan!';
            
            // Redirect after brief delay
            echo "<script>
                setTimeout(function() {
                    window.location.href = 'siswa.php';
                }, 1500);
            </script>";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="d-flex align-items-center gap-2 mb-4">
            <a href="siswa.php" class="btn btn-outline-secondary btn-sm rounded-circle p-1 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <h4 class="fw-bold m-0 text-dark">Tambah Siswa Baru</h4>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-3 py-2 px-3"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success mb-3 py-2 px-3"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="paud-card card border-0 p-4 mb-4">
            <form action="siswa_tambah.php" method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="nis" class="form-label fw-semibold" style="font-size: 13px;">Nomor Induk Siswa (NIS)</label>
                        <input type="text" class="form-control" id="nis" name="nis" placeholder="Contoh: 2023001" required>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="name" class="form-label fw-semibold" style="font-size: 13px;">Nama Lengkap Siswa</label>
                        <input type="text" class="form-control" id="name" name="name" placeholder="Nama lengkap siswa..." required>
                    </div>

                    <div class="col-md-6">
                        <label for="class_id" class="form-label fw-semibold" style="font-size: 13px;">Kelompok / Kelas</label>
                        <select class="form-select" id="class_id" name="class_id" required>
                            <option value="">Pilih Kelas</option>
                            <?php foreach ($classes as $cls): ?>
                                <option value="<?= $cls['id'] ?>"><?= htmlspecialchars($cls['class_name']) ?> (<?= format_rupiah($cls['spp_monthly']) ?> / bulan)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="parent_name" class="form-label fw-semibold" style="font-size: 13px;">Nama Wali Murid (Orang Tua)</label>
                        <input type="text" class="form-control" id="parent_name" name="parent_name" placeholder="Nama ayah/ibu wali..." required>
                    </div>

                    <div class="col-md-6">
                        <label for="status" class="form-label fw-semibold" style="font-size: 13px;">Status Siswa</label>
                        <select class="form-select" id="status" name="status">
                            <option value="aktif">Aktif</option>
                            <option value="non_aktif">Non-Aktif</option>
                        </select>
                    </div>

                    <div class="col-12 mt-4">
                        <div class="form-check p-3 bg-light rounded border">
                            <input class="form-check-input ms-0 me-2" type="checkbox" value="1" id="create_parent_user" name="create_parent_user" checked>
                            <label class="form-check-input-label fw-semibold text-dark" for="create_parent_user" style="font-size: 13px; cursor: pointer;">
                                Buat Akun Portal Orang Tua Otomatis
                            </label>
                            <p class="text-muted m-0 mt-1" style="font-size: 11px;">Jika dicentang, sistem akan membuatkan akun untuk orang tua dengan username = NIS dan password default = <code>password123</code>.</p>
                        </div>
                    </div>

                    <div class="col-12 mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-paud-primary px-4 py-2.5">Simpan Data</button>
                        <a href="siswa.php" class="btn btn-outline-secondary px-4 py-2.5">Batal</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once 'footer.php'; ?>
