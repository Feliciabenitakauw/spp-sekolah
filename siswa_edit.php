<?php
// siswa_edit.php
include_once 'header.php';

// Check permissions
if ($user_role == 'orang_tua') {
    header("Location: orang_tua.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = '';
$success = '';

// Fetch student profile details
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    echo "<div class='alert alert-danger'>Data siswa tidak ditemukan.</div>";
    include_once 'footer.php';
    exit;
}

// Fetch classes list for dropdown
$classes = $pdo->query("SELECT * FROM classes ORDER BY class_name ASC")->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $class_id = $_POST['class_id'];
    $parent_name = trim($_POST['parent_name']);
    $status = $_POST['status'];
    
    if (empty($name) || empty($class_id) || empty($parent_name)) {
        $error = 'Semua field wajib diisi.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE students SET name = ?, class_id = ?, parent_name = ?, status = ? WHERE id = ?");
            $stmt->execute([$name, $class_id, $parent_name, $status, $id]);
            
            $success = 'Data siswa berhasil diperbarui!';
            
            // Reload updated student details
            $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
            $stmt->execute([$id]);
            $student = $stmt->fetch();
            
            // Redirect back to siswa.php
            echo "<script>
                setTimeout(function() {
                    window.location.href = 'siswa.php';
                }, 1500);
            </script>";
        } catch (Exception $e) {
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
            <h4 class="fw-bold m-0 text-dark">Ubah Data Siswa</h4>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-3 py-2 px-3"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success mb-3 py-2 px-3"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="paud-card card border-0 p-4 mb-4">
            <form action="siswa_edit.php?id=<?= $id ?>" method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-muted" style="font-size: 13px;">Nomor Induk Siswa (NIS)</label>
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($student['nis']) ?>" readonly>
                        <small class="text-muted" style="font-size: 11px;">NIS tidak dapat diubah setelah disimpan.</small>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="name" class="form-label fw-semibold" style="font-size: 13px;">Nama Lengkap Siswa</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars($student['name']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="class_id" class="form-label fw-semibold" style="font-size: 13px;">Kelompok / Kelas</label>
                        <select class="form-select" id="class_id" name="class_id" required>
                            <?php foreach ($classes as $cls): ?>
                                <option value="<?= $cls['id'] ?>" <?= $student['class_id'] == $cls['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cls['class_name']) ?> (<?= format_rupiah($cls['spp_monthly']) ?> / bulan)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="parent_name" class="form-label fw-semibold" style="font-size: 13px;">Nama Wali Murid (Orang Tua)</label>
                        <input type="text" class="form-control" id="parent_name" name="parent_name" value="<?= htmlspecialchars($student['parent_name']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="status" class="form-label fw-semibold" style="font-size: 13px;">Status Siswa</label>
                        <select class="form-select" id="status" name="status">
                            <option value="aktif" <?= $student['status'] == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="non_aktif" <?= $student['status'] == 'non_aktif' ? 'selected' : '' ?>>Non-Aktif</option>
                        </select>
                    </div>

                    <div class="col-12 mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-paud-primary px-4 py-2.5">Simpan Perubahan</button>
                        <a href="siswa.php" class="btn btn-outline-secondary px-4 py-2.5">Batal</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once 'footer.php'; ?>
