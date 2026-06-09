<?php
// laporan_siswa.php
include_once 'header.php';

// Check if user is parent
$is_parent = ($user_role == 'orang_tua');

// Fetch student selection list
if ($is_parent) {
    // Parent can only view their own children
    $stmt = $pdo->prepare("SELECT s.*, c.class_name, c.spp_monthly 
                           FROM students s 
                           JOIN classes c ON s.class_id = c.id 
                           WHERE s.parent_user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $my_students = $stmt->fetchAll();
    
    if (empty($my_students)) {
        echo "<div class='alert alert-warning'>Tidak ada data siswa yang terhubung dengan akun Anda.</div>";
        include_once 'footer.php';
        exit;
    }
    
    // Default to first child if not specified
    $student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : $my_students[0]['id'];
    
    // Ensure selected student belongs to parent
    $valid_ids = array_column($my_students, 'id');
    if (!in_array($student_id, $valid_ids)) {
        $student_id = $my_students[0]['id'];
    }
} else {
    // Staff can view anyone
    $student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
    
    // Load student list for selector dropdown
    $all_students = $pdo->query("SELECT s.id, s.name, s.nis, c.class_name 
                                 FROM students s 
                                 JOIN classes c ON s.class_id = c.id 
                                 ORDER BY s.name ASC")->fetchAll();
}

$student = null;
if ($student_id > 0) {
    $stmt = $pdo->prepare("SELECT s.*, c.class_name, c.spp_monthly 
                           FROM students s 
                           JOIN classes c ON s.class_id = c.id 
                           WHERE s.id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();
}
?>

<div class="d-flex flex-column gap-4">
    <!-- Header -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 d-print-none">
        <div>
            <h3 class="fw-bold m-0 text-dark">Buku Saku SPP Siswa</h3>
            <p class="text-muted m-0" style="font-size: 13px;">Riwayat lengkap transaksi pembayaran dan status iuran SPP per siswa.</p>
        </div>
        
        <?php if ($student): ?>
            <button onclick="window.print();" class="btn btn-paud-primary d-flex align-items-center gap-2 shadow-sm">
                <span class="material-symbols-outlined" style="font-size: 18px;">print</span>
                Cetak Riwayat
            </button>
        <?php endif; ?>
    </div>

    <!-- Student Selector -->
    <div class="paud-card card border-0 p-4 d-print-none">
        <div class="row align-items-center">
            <div class="col-12 col-md-8">
                <?php if ($is_parent): ?>
                    <label class="form-label fw-bold text-muted" style="font-size: 12px;">Pilih Anak:</label>
                    <div class="d-flex gap-2">
                        <?php foreach ($my_students as $child): ?>
                            <a href="laporan_siswa.php?student_id=<?= $child['id'] ?>" class="btn <?= $student_id == $child['id'] ? 'btn-primary' : 'btn-outline-secondary' ?> px-4 py-2">
                                <?= htmlspecialchars($child['name']) ?> (<?= htmlspecialchars($child['class_name']) ?>)
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <label for="student_id" class="form-label fw-bold text-muted" style="font-size: 12px;">Cari dan Pilih Siswa:</label>
                    <select name="student_id" id="student_id" class="form-select py-2" onchange="location.href='laporan_siswa.php?student_id=' + this.value;">
                        <option value="">-- Pilih Siswa --</option>
                        <?php foreach ($all_students as $st): ?>
                            <option value="<?= $st['id'] ?>" <?= $student_id == $st['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($st['name']) ?> (NIS: <?= htmlspecialchars($st['nis']) ?> | <?= htmlspecialchars($st['class_name']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($student): 
        // 1. Calculate historical metrics
        // Billing periods to check
        $billing_months = [
            ['month' => 7, 'year' => 2023], ['month' => 8, 'year' => 2023],
            ['month' => 9, 'year' => 2023], ['month' => 10, 'year' => 2023],
            ['month' => 11, 'year' => 2023], ['month' => 12, 'year' => 2023],
            ['month' => 1, 'year' => 2024], ['month' => 2, 'year' => 2024],
            ['month' => 3, 'year' => 2024], ['month' => 4, 'year' => 2024],
            ['month' => 5, 'year' => 2024], ['month' => 6, 'year' => 2024]
        ];

        // Fetch student's paid months
        $stmt_paid = $pdo->prepare("SELECT payment_month, payment_year, amount, payment_date, invoice_no, payment_method FROM payments WHERE student_id = ? AND status = 'valid'");
        $stmt_paid->execute([$student_id]);
        $paid_transactions = $stmt_paid->fetchAll();

        $paid_lookup = [];
        $total_paid = 0;
        foreach ($paid_transactions as $tx) {
            $key = $tx['payment_month'] . '-' . $tx['payment_year'];
            $paid_lookup[$key] = $tx;
            $total_paid += $tx['amount'];
        }

        $unpaid_count = 0;
        $total_arrears = 0;
        $monthly_rate = $student['spp_monthly'];

        foreach ($billing_months as $billing) {
            $key = $billing['month'] . '-' . $billing['year'];
            if (!isset($paid_lookup[$key])) {
                $unpaid_count++;
                $total_arrears += $monthly_rate;
            }
        }
    ?>
        <div class="row g-4">
            <!-- Left Panel: Student Profile Summary -->
            <div class="col-12 col-md-4">
                <div class="paud-card card border-0 p-4 text-center h-100">
                    <div class="mb-3">
                        <div class="bg-primary-subtle text-primary rounded-circle fw-bold d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px; font-size: 28px;">
                            <?= strtoupper(substr($student['name'], 0, 2)) ?>
                        </div>
                    </div>
                    
                    <h5 class="fw-bold m-0 text-dark"><?= htmlspecialchars($student['name']) ?></h5>
                    <small class="text-primary fw-bold tracking-widest d-block mt-1">NIS: <?= htmlspecialchars($student['nis']) ?></small>
                    
                    <div class="mt-3">
                        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill"><?= htmlspecialchars($student['class_name']) ?></span>
                    </div>

                    <div class="mt-4 pt-4 border-top text-start" style="font-size: 13px;">
                        <span class="text-muted d-block fw-bold text-uppercase mb-2" style="font-size: 9px; letter-spacing: 0.5px;">Informasi Tambahan:</span>
                        <div class="mb-2"><strong>Wali Murid:</strong> <?= htmlspecialchars($student['parent_name']) ?></div>
                        <div class="mb-2"><strong>Biaya SPP:</strong> <?= format_rupiah($student['spp_monthly']) ?> / Bulan</div>
                        <div><strong>Status:</strong> 
                            <span class="badge <?= $student['status'] == 'aktif' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> text-uppercase" style="font-size: 9px;">
                                <?= htmlspecialchars($student['status']) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Panel: Month Status Grid -->
            <div class="col-12 col-md-8">
                <div class="paud-card card border-0 p-4 h-100">
                    <h5 class="fw-bold mb-4">Status Iuran SPP Bulanan</h5>
                    <div class="row g-3">
                        <?php foreach ($billing_months as $billing): 
                            $key = $billing['month'] . '-' . $billing['year'];
                            $is_paid = isset($paid_lookup[$key]);
                        ?>
                            <div class="col-6 col-sm-4 col-md-3">
                                <div class="border rounded p-3 text-center transition-all <?= $is_paid ? 'bg-success-subtle border-success text-success' : 'bg-danger-subtle border-danger text-danger' ?>">
                                    <div class="fw-bold" style="font-size: 13px;"><?= get_short_month($billing['month']) ?></div>
                                    <small class="d-block text-muted mb-2"><?= $billing['year'] ?></small>
                                    
                                    <?php if ($is_paid): ?>
                                        <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                                        <small class="d-block fw-bold text-uppercase mt-1" style="font-size: 9px;">Lunas</small>
                                    <?php else: ?>
                                        <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">cancel</span>
                                        <small class="d-block fw-bold text-uppercase mt-1" style="font-size: 9px;">Belum Bayar</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Financial Statistics -->
            <div class="col-12 col-md-4">
                <div class="paud-card card border-0 p-4 bg-success text-white">
                    <p class="text-white-50 fw-semibold text-uppercase m-0" style="font-size: 10px; letter-spacing: 0.5px;">Total SPP Dibayar</p>
                    <h3 class="fw-bold mt-2 mb-0"><?= format_rupiah($total_paid) ?></h3>
                    <small class="text-white-50 d-block mt-2">Tahun Ajaran 2023/2024</small>
                </div>
            </div>
            
            <div class="col-12 col-md-4">
                <div class="paud-card card border-0 p-4 bg-danger text-white">
                    <p class="text-white-50 fw-semibold text-uppercase m-0" style="font-size: 10px; letter-spacing: 0.5px;">Sisa Tunggakan</p>
                    <h3 class="fw-bold mt-2 mb-0"><?= format_rupiah($total_arrears) ?></h3>
                    <small class="text-white-50 d-block mt-2">Bulan Belum Lunas: <?= $unpaid_count ?></small>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="paud-card card border-0 p-4 bg-white text-dark">
                    <p class="text-muted fw-semibold text-uppercase m-0" style="font-size: 10px; letter-spacing: 0.5px;">Persentase Pelunasan</p>
                    <?php 
                    $total_months = count($billing_months);
                    $paid_months_count = $total_months - $unpaid_count;
                    $percent = $total_months > 0 ? round(($paid_months_count / $total_months) * 100) : 100;
                    ?>
                    <h3 class="fw-bold mt-2 mb-0"><?= $percent ?>%</h3>
                    <div class="progress mt-2" style="height: 5px;">
                        <div class="progress-bar bg-success" style="width: <?= $percent ?>%;"></div>
                    </div>
                </div>
            </div>

            <!-- Detailed Transaction History -->
            <div class="col-12">
                <div class="paud-card card border-0 p-4">
                    <h5 class="fw-bold mb-3">Histori Transaksi Pembayaran</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead>
                                <tr class="table-light text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">
                                    <th class="py-3 px-3">Tanggal Bayar</th>
                                    <th class="py-3">Invoice No</th>
                                    <th class="py-3">Bulan SPP</th>
                                    <th class="py-3">Metode</th>
                                    <th class="py-3 text-end">Jumlah</th>
                                    <th class="py-3 text-center d-print-none" style="width: 100px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($paid_transactions)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">Belum ada transaksi pembayaran untuk siswa ini.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($paid_transactions as $tx): ?>
                                        <tr>
                                            <td class="py-2.5 px-3 text-muted"><?= date('d M Y H:i', strtotime($tx['payment_date'])) ?></td>
                                            <td class="fw-bold text-primary"><?= htmlspecialchars($tx['invoice_no']) ?></td>
                                            <td>
                                                <span class="badge bg-primary-subtle text-primary text-uppercase px-2 py-1" style="font-size: 9px; font-weight: 700;">
                                                    <?= get_indo_month($tx['payment_month']) ?> <?= $tx['payment_year'] ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars($tx['payment_method']) ?></td>
                                            <td class="text-end fw-bold text-dark"><?= format_rupiah($tx['amount']) ?></td>
                                            <td class="text-center d-print-none">
                                                <a href="pembayaran.php?invoice=<?= urlencode($tx['invoice_no']) ?>" class="btn btn-sm btn-outline-secondary rounded-circle p-1 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Lihat Kwitansi">
                                                    <span class="material-symbols-outlined" style="font-size: 18px;">receipt</span>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="paud-card card border-0 p-5 text-center text-muted">
            <span class="material-symbols-outlined text-muted text-5xl mb-3" style="font-size: 48px;">person_search</span>
            <h5>Silakan cari atau pilih siswa di panel atas untuk melihat data.</h5>
        </div>
    <?php endif; ?>
</div>

<?php include_once 'footer.php'; ?>
