<?php
// pembayaran_tambah.php
include_once 'header.php';

// Check permissions
if ($user_role == 'orang_tua') {
    header("Location: orang_tua.php");
    exit;
}

$error = '';
$success = '';

// Selected student details
$selected_student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$student = null;
$unpaid_months = [];

// Fetch list of active students for dropdown
$students_list = $pdo->query("SELECT s.id, s.name, s.nis, c.class_name 
                             FROM students s 
                             JOIN classes c ON s.class_id = c.id 
                             WHERE s.status = 'aktif' 
                             ORDER BY s.name ASC")->fetchAll();

if ($selected_student_id > 0) {
    // Fetch detailed student class profile
    $stmt = $pdo->prepare("SELECT s.*, c.class_name, c.spp_monthly 
                           FROM students s 
                           JOIN classes c ON s.class_id = c.id 
                           WHERE s.id = ? AND s.status = 'aktif'");
    $stmt->execute([$selected_student_id]);
    $student = $stmt->fetch();
    
    if ($student) {
        // Calculate unpaid months
        // Let's check from July 2023 to June 2024
        $billing_months = [
            ['month' => 7, 'year' => 2023],
            ['month' => 8, 'year' => 2023],
            ['month' => 9, 'year' => 2023],
            ['month' => 10, 'year' => 2023],
            ['month' => 11, 'year' => 2023],
            ['month' => 12, 'year' => 2023],
            ['month' => 1, 'year' => 2024],
            ['month' => 2, 'year' => 2024],
            ['month' => 3, 'year' => 2024],
            ['month' => 4, 'year' => 2024],
            ['month' => 5, 'year' => 2024],
            ['month' => 6, 'year' => 2024]
        ];
        
        // Paid months
        $stmt_paid = $pdo->prepare("SELECT payment_month, payment_year FROM payments WHERE student_id = ? AND status = 'valid'");
        $stmt_paid->execute([$selected_student_id]);
        $paid_records = $stmt_paid->fetchAll();
        
        $paid_keys = [];
        foreach ($paid_records as $rec) {
            $paid_keys[] = $rec['payment_month'] . '-' . $rec['payment_year'];
        }
        
        foreach ($billing_months as $billing) {
            $key = $billing['month'] . '-' . $billing['year'];
            if (!in_array($key, $paid_keys)) {
                $unpaid_months[] = $billing;
            }
        }
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = (int)$_POST['student_id'];
    $payment_date = $_POST['payment_date'];
    $payment_method = $_POST['payment_method'];
    $selected_periods = isset($_POST['periods']) ? $_POST['periods'] : []; // array of "month-year"
    $notes = trim($_POST['notes']);
    
    if ($student_id <= 0 || empty($selected_periods)) {
        $error = 'Silakan pilih siswa dan minimal satu bulan pembayaran.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Re-fetch class info for safety
            $stmt = $pdo->prepare("SELECT s.*, c.spp_monthly FROM students s JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
            $stmt->execute([$student_id]);
            $s_data = $stmt->fetch();
            $spp_amount = $s_data['spp_monthly'];
            
            // Insert payment for each selected month
            foreach ($selected_periods as $period) {
                list($p_month, $p_year) = explode('-', $period);
                
                // Check if already paid to prevent double entry
                $stmt_chk = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE student_id = ? AND payment_month = ? AND payment_year = ? AND status = 'valid'");
                $stmt_chk->execute([$student_id, $p_month, $p_year]);
                if ($stmt_chk->fetchColumn() > 0) {
                    continue; // Skip already paid
                }
                
                // Generate Invoice Number: INV-YYYYMMDD-STU-RAND
                // e.g. INV-20240609-05-1234
                $rand = rand(1000, 9999);
                $invoice_no = 'INV-' . date('Ymd', strtotime($payment_date)) . '-' . $student_id . '-' . $rand;
                
                $stmt_ins = $pdo->prepare("INSERT INTO payments (invoice_no, student_id, payment_month, payment_year, amount, payment_date, payment_method, status, created_by) 
                                           VALUES (?, ?, ?, ?, ?, ?, ?, 'valid', ?)");
                $stmt_ins->execute([
                    $invoice_no, 
                    $student_id, 
                    (int)$p_month, 
                    (int)$p_year, 
                    $spp_amount, 
                    $payment_date . ' ' . date('H:i:s'), 
                    $payment_method, 
                    $_SESSION['user_id']
                ]);
            }
            
            $pdo->commit();
            $success = 'Pembayaran SPP berhasil disimpan!';
            
            // Redirect to history
            echo "<script>
                setTimeout(function() {
                    window.location.href = 'pembayaran.php';
                }, 1500);
            </script>";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Gagal menyimpan pembayaran: ' . $e->getMessage();
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-12 col-xl-10">
        <!-- Page Title -->
        <div class="d-flex align-items-center gap-2 mb-4">
            <a href="pembayaran.php" class="btn btn-outline-secondary btn-sm rounded-circle p-1 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <h4 class="fw-bold m-0 text-dark">Input Pembayaran Baru</h4>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-3 py-2 px-3"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success mb-3 py-2 px-3"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left: Select student and preview details -->
            <div class="col-12 col-lg-4">
                <!-- Dropdown selector -->
                <div class="paud-card card border-0 p-4 mb-4">
                    <label for="studentSelector" class="form-label fw-bold text-dark mb-3">Cari & Pilih Siswa</label>
                    <div class="position-relative">
                        <select id="studentSelector" class="form-select py-2.5 ps-4" onchange="loadStudent(this.value)">
                            <option value="">-- Pilih Siswa --</option>
                            <?php foreach ($students_list as $stu): ?>
                                <option value="<?= $stu['id'] ?>" <?= $selected_student_id == $stu['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($stu['name']) ?> (<?= htmlspecialchars($stu['class_name']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Brief card -->
                <?php if ($student): ?>
                    <div class="paud-card card border-0 overflow-hidden shadow-sm">
                        <div class="bg-primary" style="height: 6px;"></div>
                        <div class="p-4">
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <div class="bg-primary-subtle text-primary rounded-circle fw-bold d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; font-size: 16px;">
                                    <?= strtoupper(substr($student['name'], 0, 2)) ?>
                                </div>
                                <div>
                                    <h6 class="m-0 fw-bold text-dark"><?= htmlspecialchars($student['name']) ?></h6>
                                    <small class="text-muted">NIS: <?= htmlspecialchars($student['nis']) ?></small>
                                </div>
                            </div>
                            
                            <div class="row g-2">
                                <div class="col-6">
                                    <div class="p-2.5 bg-light rounded text-center">
                                        <small class="text-muted d-block" style="font-size: 10px; font-weight: 700; text-transform: uppercase;">Kelas</small>
                                        <span class="fw-bold text-primary" style="font-size: 13px;"><?= htmlspecialchars($student['class_name']) ?></span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-2.5 bg-danger-subtle rounded text-center">
                                        <small class="text-danger d-block" style="font-size: 10px; font-weight: 700; text-transform: uppercase;">Tunggakan</small>
                                        <span class="fw-bold text-danger" style="font-size: 13px;"><?= format_rupiah(count($unpaid_months) * $student['spp_monthly']) ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-top" style="font-size: 12px;">
                                <span class="fw-bold text-muted text-uppercase d-block mb-2" style="font-size: 10px; letter-spacing: 0.5px;">Informasi Wali:</span>
                                <div><strong>Nama:</strong> <?= htmlspecialchars($student['parent_name']) ?></div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right: Payment form details -->
            <div class="col-12 col-lg-8">
                <?php if (!$student): ?>
                    <div class="paud-card card border-0 p-5 text-center text-muted">
                        <span class="material-symbols-outlined text-muted text-5xl mb-3" style="font-size: 48px;">person_search</span>
                        <h5>Silakan pilih siswa terlebih dahulu di panel sebelah kiri untuk mencatat transaksi.</h5>
                    </div>
                <?php else: ?>
                    <div class="paud-card card border-0 overflow-hidden h-100 d-flex flex-column">
                        <div class="p-4 border-bottom bg-light d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold m-0 text-dark">Detail Pembayaran</h5>
                            <span class="badge bg-primary px-3 py-2" style="font-size: 11px;">SPP: <?= format_rupiah($student['spp_monthly']) ?> / Bulan</span>
                        </div>
                        
                        <form action="pembayaran_tambah.php?student_id=<?= $selected_student_id ?>" method="POST" class="p-4 flex-grow-1">
                            <input type="hidden" name="student_id" value="<?= $selected_student_id ?>">
                            
                            <!-- Month Checkboxes -->
                            <div class="mb-4">
                                <label class="form-label fw-bold text-dark mb-3">Pilih Bulan Pembayaran</label>
                                <?php if (empty($unpaid_months)): ?>
                                    <div class="alert alert-success py-2 px-3" style="font-size: 13px;">
                                        Siswa ini sudah melunasi SPP untuk semua bulan di tahun ajaran ini!
                                    </div>
                                <?php else: ?>
                                    <div class="row g-2">
                                        <?php foreach ($unpaid_months as $m): 
                                            $val_key = $m['month'] . '-' . $m['year'];
                                        ?>
                                            <div class="col-6 col-sm-4">
                                                <div class="border rounded p-3 d-flex flex-column align-items-center justify-content-center cursor-pointer hover-bg month-box" style="position: relative; transition: all 0.2s;">
                                                    <input type="checkbox" name="periods[]" value="<?= $val_key ?>" id="chk_<?= $val_key ?>" class="form-check-input position-absolute top-0 end-0 m-2 period-checkbox" onchange="recalculateTotal(<?= $student['spp_monthly'] ?>)" style="cursor: pointer;">
                                                    <label for="chk_<?= $val_key ?>" class="fw-bold text-dark text-center m-0" style="font-size: 12px; cursor: pointer; display: block; width: 100%;">
                                                        <?= get_short_month($m['month']) ?><br>
                                                        <small class="text-muted fw-normal" style="font-size: 10px;"><?= $m['year'] ?></small>
                                                    </label>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Financial inputs & Method -->
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark" style="font-size: 13px;">Metode Pembayaran</label>
                                    <select name="payment_method" class="form-select py-2" required>
                                        <option value="Cash">Cash / Tunai</option>
                                        <option value="Transfer Bank">Transfer Bank</option>
                                        <option value="Lainnya">Lainnya</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark" style="font-size: 13px;">Tanggal Transaksi</label>
                                    <input type="date" name="payment_date" class="form-control py-2" value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>

                            <!-- Total Display and Notes -->
                            <div class="row g-3 mb-4 align-items-end">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark" style="font-size: 13px;">Total Pembayaran</label>
                                    <div class="input-group">
                                        <span class="input-group-text fw-bold text-primary bg-primary-subtle">Rp</span>
                                        <input type="text" id="totalDisplay" class="form-control fw-bold text-primary py-2 fs-5" value="0" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="notes" class="form-label fw-semibold text-muted" style="font-size: 13px;">Catatan (Opsional)</label>
                                    <input type="text" name="notes" id="notes" class="form-control py-2" placeholder="Catatan pembayaran...">
                                </div>
                            </div>

                            <!-- Save actions -->
                            <div class="border-top pt-4 d-flex justify-content-end gap-2">
                                <button type="submit" class="btn btn-paud-primary px-5 py-2.5 d-flex align-items-center gap-2">
                                    <span class="material-symbols-outlined" style="font-size: 18px;">save</span>
                                    Simpan Pembayaran
                                </button>
                                <a href="pembayaran.php" class="btn btn-outline-secondary px-4 py-2.5">Batal</a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    function loadStudent(studentId) {
        if (studentId) {
            window.location.href = 'pembayaran_tambah.php?student_id=' + studentId;
        } else {
            window.location.href = 'pembayaran_tambah.php';
        }
    }

    function recalculateTotal(rate) {
        const checkboxes = document.querySelectorAll('.period-checkbox:checked');
        const total = checkboxes.length * rate;
        
        // Format to Indonesian format
        document.getElementById('totalDisplay').value = total.toLocaleString('id-ID');
        
        // Highlight active boxes styling
        document.querySelectorAll('.month-box').forEach(box => {
            const chk = box.querySelector('.period-checkbox');
            if (chk && chk.checked) {
                box.classList.add('bg-primary-subtle', 'border-primary');
            } else {
                box.classList.remove('bg-primary-subtle', 'border-primary');
            }
        });
    }
</script>
