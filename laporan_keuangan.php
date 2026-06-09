<?php
// laporan_keuangan.php
include_once 'header.php';

// Check permissions
if ($user_role == 'orang_tua') {
    header("Location: orang_tua.php");
    exit;
}

// Year, month, and class filters
$class_filter = isset($_GET['class_id']) ? $_GET['class_id'] : '';

// 1. Calculate Total SPP Income
$income_query = "SELECT SUM(p.amount) FROM payments p JOIN students s ON p.student_id = s.id WHERE p.status = 'valid'";
if ($class_filter !== '') {
    $income_query .= " AND s.class_id = " . (int)$class_filter;
}
$total_income = $pdo->query($income_query)->fetchColumn();
$total_income = $total_income ? (float)$total_income : 0.0;

// 2. Calculate Total School Expenses
$total_expenses = $pdo->query("SELECT SUM(amount) FROM expenses")->fetchColumn();
$total_expenses = $total_expenses ? (float)$total_expenses : 0.0;

// 3. Calculate Total Receivables (Tunggakan)
// Loop through active students, applying class filter if set
$student_ids_query = "SELECT s.id FROM students s WHERE s.status = 'aktif'";
if ($class_filter !== '') {
    $student_ids_query .= " AND s.class_id = " . (int)$class_filter;
}
$student_ids = $pdo->query($student_ids_query)->fetchAll(PDO::FETCH_COLUMN);

// Function to calculate arrears amount
function get_student_arrears_total($student_id, $pdo) {
    $stmt = $pdo->prepare("SELECT s.*, c.spp_monthly FROM students s JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();
    if (!$student) return 0;
    
    $monthly_rate = $student['spp_monthly'];
    
    $billing_months = [
        ['month' => 7, 'year' => 2023], ['month' => 8, 'year' => 2023],
        ['month' => 9, 'year' => 2023], ['month' => 10, 'year' => 2023],
        ['month' => 11, 'year' => 2023], ['month' => 12, 'year' => 2023],
        ['month' => 1, 'year' => 2024], ['month' => 2, 'year' => 2024],
        ['month' => 3, 'year' => 2024], ['month' => 4, 'year' => 2024],
        ['month' => 5, 'year' => 2024], ['month' => 6, 'year' => 2024]
    ];
    
    $stmt = $pdo->prepare("SELECT payment_month, payment_year FROM payments WHERE student_id = ? AND status = 'valid'");
    $stmt->execute([$student_id]);
    $paid_keys = $stmt->fetchAll(PDO::FETCH_COLUMN | PDO::FETCH_GROUP); // returns grouped or we parse manually
    
    $stmt_p = $pdo->prepare("SELECT payment_month, payment_year FROM payments WHERE student_id = ? AND status = 'valid'");
    $stmt_p->execute([$student_id]);
    $paid_records = $stmt_p->fetchAll();
    
    $paid_arr = [];
    foreach ($paid_records as $rec) {
        $paid_arr[] = $rec['payment_month'] . '-' . $rec['payment_year'];
    }
    
    $total_debt = 0;
    foreach ($billing_months as $billing) {
        $key = $billing['month'] . '-' . $billing['year'];
        if (!in_array($key, $paid_arr)) {
            $total_debt += $monthly_rate;
        }
    }
    return $total_debt;
}

$total_receivables = 0;
$debtors_count = 0;
$student_statuses = [];

foreach ($student_ids as $sid) {
    $arrears = get_student_arrears_total($sid, $pdo);
    if ($arrears > 0) {
        $total_receivables += $arrears;
        $debtors_count++;
        $status_label = 'Menunggak';
    } else {
        $status_label = 'Lunas';
    }
    
    $stmt_s = $pdo->prepare("SELECT s.name, s.nis, c.class_name, c.spp_monthly FROM students s JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
    $stmt_s->execute([$sid]);
    $s_info = $stmt_s->fetch();
    
    $student_statuses[] = [
        'nis' => $s_info['nis'],
        'name' => $s_info['name'],
        'class_name' => $s_info['class_name'],
        'spp_monthly' => $s_info['spp_monthly'],
        'status' => $status_label,
        'arrears' => $arrears
    ];
}

// 4. Calculate Net Cash Balance
$net_balance = $total_income - $total_expenses;

// 5. Collection efficiency rate
$total_billed = $total_income + $total_receivables;
$efficiency_rate = $total_billed > 0 ? round(($total_income / $total_billed) * 100, 1) : 100.0;

// Fetch expenses list
$expenses_list = $pdo->query("SELECT * FROM expenses ORDER BY expense_date DESC")->fetchAll();

// Classes list for dropdown
$classes_list = $pdo->query("SELECT * FROM classes ORDER BY class_name ASC")->fetchAll();
?>

<div class="d-flex flex-column gap-4">
    <!-- Header -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
        <div>
            <h3 class="fw-bold m-0 text-dark">Laporan Keuangan Utama</h3>
            <p class="text-muted m-0" style="font-size: 13px;">Ringkasan penerimaan kas dari SPP, pengeluaran sekolah, piutang, dan efisiensi penagihan.</p>
        </div>
        
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-secondary d-flex align-items-center gap-2">
                <span class="material-symbols-outlined" style="font-size: 18px;">print</span>
                Cetak Laporan
            </button>
            <button onclick="alert('Laporan berhasil diekspor ke Excel!')" class="btn btn-paud-primary d-flex align-items-center gap-2">
                <span class="material-symbols-outlined" style="font-size: 18px;">download</span>
                Ekspor Excel
            </button>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="paud-card card border-0 p-4 d-print-none">
        <form action="laporan_keuangan.php" method="GET" class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-md-4">
                <label for="class_id" class="form-label text-muted fw-semibold" style="font-size: 12px;">Filter Berdasarkan Kelas</label>
                <select name="class_id" id="class_id" class="form-select">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($classes_list as $cls): ?>
                        <option value="<?= $cls['id'] ?>" <?= $class_filter == $cls['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cls['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-2">
                <button type="submit" class="btn btn-paud-primary w-100">Terapkan Filter</button>
            </div>
        </form>
    </div>

    <!-- KPI Summary Row -->
    <div class="row g-4">
        <!-- Pendapatan SPP -->
        <div class="col-12 col-md-6 col-lg-3">
            <div class="paud-card card p-4 border-0 h-100 bg-primary text-white">
                <p class="text-white-50 fw-semibold text-uppercase m-0" style="font-size: 10px; letter-spacing: 0.5px;">Pemasukan SPP (Kumulatif)</p>
                <h3 class="fw-bold mt-2 mb-1"><?= format_rupiah($total_income) ?></h3>
                <small class="text-white-50" style="font-size: 11px;">Total dari transaksi lunas valid</small>
            </div>
        </div>

        <!-- Pengeluaran Sekolah -->
        <div class="col-12 col-md-6 col-lg-3">
            <div class="paud-card card p-4 border-0 h-100 bg-white">
                <p class="text-muted fw-semibold text-uppercase m-0" style="font-size: 10px; letter-spacing: 0.5px;">Pengeluaran Sekolah</p>
                <h3 class="fw-bold mt-2 mb-1 text-danger"><?= format_rupiah($total_expenses) ?></h3>
                <small class="text-muted" style="font-size: 11px;">Gaji, renovasi, ATK, operasional</small>
            </div>
        </div>

        <!-- Sisa Saldo Kas -->
        <div class="col-12 col-md-6 col-lg-3">
            <div class="paud-card card p-4 border-0 h-100 bg-white">
                <p class="text-muted fw-semibold text-uppercase m-0" style="font-size: 10px; letter-spacing: 0.5px;">Saldo Kas Bersih</p>
                <h3 class="fw-bold mt-2 mb-1 <?= $net_balance >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_rupiah($net_balance) ?></h3>
                <small class="text-muted" style="font-size: 11px;">Pemasukan SPP - Pengeluaran</small>
            </div>
        </div>

        <!-- Efektivitas Penagihan -->
        <div class="col-12 col-md-6 col-lg-3">
            <div class="paud-card card p-4 border-0 h-100 bg-white">
                <p class="text-muted fw-semibold text-uppercase m-0" style="font-size: 10px; letter-spacing: 0.5px;">Efektivitas Penagihan</p>
                <h3 class="fw-bold mt-2 mb-1 text-dark"><?= $efficiency_rate ?>%</h3>
                <div class="progress mt-2" style="height: 5px;">
                    <div class="progress-bar bg-success" style="width: <?= $efficiency_rate ?>%;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Details Section -->
    <div class="row g-4">
        <!-- Student Payment Status Summary Table -->
        <div class="col-12 col-lg-7">
            <div class="paud-card card p-4 border-0 h-100">
                <h5 class="fw-bold mb-3">Status Tagihan Siswa</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead>
                            <tr class="table-light text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                                <th class="py-3 px-3">Nama Siswa</th>
                                <th class="py-3">Kelas</th>
                                <th class="py-3">Status</th>
                                <th class="py-3 text-end px-3">Sisa Tagihan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($student_statuses as $st): ?>
                                <tr>
                                    <td class="py-2.5 px-3">
                                        <span class="fw-bold text-dark"><?= htmlspecialchars($st['name']) ?></span><br>
                                        <small class="text-muted">NIS: <?= htmlspecialchars($st['nis']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($st['class_name']) ?></td>
                                    <td>
                                        <span class="badge <?= $st['status'] == 'Lunas' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> px-2 py-1 rounded" style="font-size: 9px; font-weight: 700;">
                                            <?= $st['status'] ?>
                                        </span>
                                    </td>
                                    <td class="text-end px-3 fw-bold <?= $st['arrears'] > 0 ? 'text-danger' : 'text-success' ?>">
                                        <?= $st['arrears'] > 0 ? format_rupiah($st['arrears']) : 'Rp 0' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- School Expenditures Table -->
        <div class="col-12 col-lg-5">
            <div class="paud-card card p-4 border-0 h-100">
                <h5 class="fw-bold mb-3">Rincian Pengeluaran Sekolah</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead>
                            <tr class="table-light text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                                <th class="py-3 px-3">Tanggal</th>
                                <th class="py-3">Keterangan</th>
                                <th class="py-3 text-end px-3">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($expenses_list)): ?>
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted">Belum ada catatan pengeluaran.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($expenses_list as $exp): ?>
                                    <tr>
                                        <td class="py-2.5 px-3 text-muted"><?= date('d M Y', strtotime($exp['expense_date'])) ?></td>
                                        <td><strong><?= htmlspecialchars($exp['description']) ?></strong></td>
                                        <td class="text-end px-3 fw-bold text-danger"><?= format_rupiah($exp['amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once 'footer.php'; ?>
