<?php
// index.php
include_once 'header.php';

// If user is parent/orang_tua, redirect them to the parent portal
if ($user_role == 'orang_tua') {
    header("Location: orang_tua.php");
    exit;
}

// Function to calculate student arrears
function get_student_arrears($student_id, $pdo) {
    // Get student class and monthly fee
    $stmt = $pdo->prepare("SELECT s.*, c.spp_monthly FROM students s JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();
    if (!$student) return ['months' => [], 'total' => 0];

    $monthly_rate = $student['spp_monthly'];

    // Billing months to check (July 2023 to June 2024)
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

    // Get all valid payments for this student
    $stmt = $pdo->prepare("SELECT payment_month, payment_year FROM payments WHERE student_id = ? AND status = 'valid'");
    $stmt->execute([$student_id]);
    $paid_records = $stmt->fetchAll();

    $paid_keys = [];
    foreach ($paid_records as $rec) {
        $paid_keys[] = $rec['payment_month'] . '-' . $rec['payment_year'];
    }

    $arrears_months = [];
    $total_arrears = 0;

    // We assume current simulation date is June 2024. 
    // We check arrears up to month 6 (June) of year 2024.
    foreach ($billing_months as $billing) {
        $key = $billing['month'] . '-' . $billing['year'];
        if (!in_array($key, $paid_keys)) {
            $arrears_months[] = $billing;
            $total_arrears += $monthly_rate;
        }
    }

    return [
        'months' => $arrears_months,
        'total' => $total_arrears
    ];
}

// Calculate KPIs
// 1. Total Active Students
$stmt_siswa = $pdo->query("SELECT COUNT(*) FROM students WHERE status = 'aktif'");
$total_siswa = $stmt_siswa->fetchColumn();

// 2. Payments Month Ini (assume May 2024)
$curr_month = 5;
$curr_year = 2024;
$stmt_income = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE payment_month = ? AND payment_year = ? AND status = 'valid'");
$stmt_income->execute([$curr_month, $curr_year]);
$income_month_ini = $stmt_income->fetchColumn();
$income_month_ini = $income_month_ini ? $income_month_ini : 0;

// 3. Arrears calculation
$total_tunggakan = 0;
$debtors_list = [];
$stmt_active = $pdo->query("SELECT id FROM students WHERE status = 'aktif'");
$active_student_ids = $stmt_active->fetchAll(PDO::FETCH_COLUMN);

foreach ($active_student_ids as $sid) {
    $arr = get_student_arrears($sid, $pdo);
    if ($arr['total'] > 0) {
        $total_tunggakan += $arr['total'];
        
        $stmt_s = $pdo->prepare("SELECT s.name, c.class_name FROM students s JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
        $stmt_s->execute([$sid]);
        $sinfo = $stmt_s->fetch();
        
        $debtors_list[] = [
            'student_id' => $sid,
            'name' => $sinfo['name'],
            'class_name' => $sinfo['class_name'],
            'months' => $arr['months'],
            'total' => $arr['total']
        ];
    }
}

// Sort debtors descending
usort($debtors_list, function($a, $b) {
    return $b['total'] - $a['total'];
});

// 4. Pelunasan percentage
// Expected income this month = active students * active class rate
$stmt_expected = $pdo->query("SELECT SUM(c.spp_monthly) FROM students s JOIN classes c ON s.class_id = c.id WHERE s.status = 'aktif'");
$expected_monthly = $stmt_expected->fetchColumn();
$expected_monthly = $expected_monthly ? $expected_monthly : 1;
$pelunasan_percent = round(($income_month_ini / $expected_monthly) * 100);
if ($pelunasan_percent > 100) $pelunasan_percent = 100;

// Monthly Chart Data (Jan to Jun 2024)
$months_label = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun'];
$chart_values = [];
$max_chart_val = 1; // avoid divide by zero

for ($m = 1; $m <= 6; $m++) {
    $stmt_c = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE payment_month = ? AND payment_year = 2024 AND status = 'valid'");
    $stmt_c->execute([$m]);
    $c_val = $stmt_c->fetchColumn();
    $c_val = $c_val ? (float)$c_val : 0.0;
    $chart_values[$m] = $c_val;
    if ($c_val > $max_chart_val) {
        $max_chart_val = $c_val;
    }
}

// Recent Transactions
$stmt_recent = $pdo->query("SELECT p.*, s.name, s.parent_name FROM payments p JOIN students s ON p.student_id = s.id ORDER BY p.payment_date DESC LIMIT 4");
$recent_transactions = $stmt_recent->fetchAll();

?>

<!-- KPI Row -->
<div class="row g-4 mb-4">
    <!-- Total Siswa -->
    <div class="col-12 col-md-6 col-lg-3">
        <div class="paud-card card h-100 p-4 border-0">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">Total Siswa Aktif</span>
                    <h2 class="fw-bold m-0 text-dark"><?= $total_siswa ?></h2>
                </div>
                <div class="bg-primary-subtle text-primary rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                    <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">group</span>
                </div>
            </div>
            <div class="mt-3 text-primary d-flex align-items-center gap-1" style="font-size: 12px; font-weight: 500;">
                <span class="material-symbols-outlined" style="font-size: 16px;">trending_up</span>
                <span>+4 dari bulan lalu</span>
            </div>
        </div>
    </div>
    
    <!-- Pendapatan Bulan Ini -->
    <div class="col-12 col-md-6 col-lg-3">
        <div class="paud-card card h-100 p-4 border-0">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">Pembayaran Bulan Ini</span>
                    <h2 class="fw-bold m-0 text-dark"><?= format_rupiah($income_month_ini) ?></h2>
                </div>
                <div class="bg-success-subtle text-success rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                    <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">payments</span>
                </div>
            </div>
            <div class="mt-3 text-success d-flex align-items-center gap-1" style="font-size: 12px; font-weight: 500;">
                <span class="material-symbols-outlined" style="font-size: 16px; font-variation-settings: 'FILL' 1;">check_circle</span>
                <span>Update: Hari ini</span>
            </div>
        </div>
    </div>

    <!-- Total Tunggakan -->
    <div class="col-12 col-md-6 col-lg-3">
        <div class="paud-card card h-100 p-4 border-0">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">Total Tunggakan</span>
                    <h2 class="fw-bold m-0 text-danger"><?= format_rupiah($total_tunggakan) ?></h2>
                </div>
                <div class="bg-danger-subtle text-danger rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                    <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">warning</span>
                </div>
            </div>
            <div class="mt-3 text-danger d-flex align-items-center gap-1" style="font-size: 12px; font-weight: 500;">
                <span class="material-symbols-outlined" style="font-size: 16px;">arrow_downward</span>
                <span>Tunggakan Kumulatif</span>
            </div>
        </div>
    </div>

    <!-- Persentase Pelunasan -->
    <div class="col-12 col-md-6 col-lg-3">
        <div class="paud-card card h-100 p-4 border-0">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">Persentase Pelunasan</span>
                    <h2 class="fw-bold m-0 text-dark"><?= $pelunasan_percent ?>%</h2>
                </div>
                <div class="bg-info-subtle text-info rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                    <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">pie_chart</span>
                </div>
            </div>
            <div class="mt-3">
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $pelunasan_percent ?>%;" aria-valuenow="<?= $pelunasan_percent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 2: Chart & Recent Transactions -->
<div class="row g-4 mb-4">
    <!-- Chart -->
    <div class="col-12 col-lg-8">
        <div class="paud-card card p-4 border-0 h-100">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold m-0">Grafik Pembayaran Bulanan</h5>
                <select class="form-select form-select-sm" style="width: 200px;">
                    <option>Tahun Ajaran 2023/2024</option>
                    <option>Tahun Ajaran 2022/2023</option>
                </select>
            </div>
            
            <div class="d-flex align-items-end justify-content-between px-3 position-relative" style="height: 280px;">
                <!-- Simulated Grid Lines in Background -->
                <div class="position-absolute w-100 h-100 d-flex flex-column justify-content-between py-2" style="top: 0; left: 0; pointer-events: none; z-index: 1;">
                    <div class="border-top w-100 opacity-25"></div>
                    <div class="border-top w-100 opacity-25"></div>
                    <div class="border-top w-100 opacity-25"></div>
                    <div class="border-top w-100 opacity-25"></div>
                    <div class="border-top w-100 opacity-25"></div>
                </div>
                
                <!-- Dynamic Bars -->
                <?php for($m = 1; $m <= 6; $m++): 
                    $val = $chart_values[$m];
                    $percent = $max_chart_val > 0 ? ($val / $max_chart_val) * 100 : 0;
                    $lbl = $months_label[$m - 1];
                    $is_current = ($m == $curr_month);
                ?>
                    <div class="d-flex flex-column align-items-center flex-grow-1 position-relative" style="z-index: 2;">
                        <div class="w-50 rounded-top transition-all <?= $is_current ? 'bg-primary shadow' : 'bg-primary-subtle' ?>" 
                             style="height: calc(<?= $percent ?>% * 2.2 + 10px); min-height: 10px;" 
                             data-bs-toggle="tooltip" 
                             title="<?= format_rupiah($val) ?>">
                            
                            <?php if ($val > 0): ?>
                                <div class="position-absolute text-white bg-dark px-2 py-1 rounded text-center" 
                                     style="font-size: 9px; bottom: calc(<?= $percent ?>% * 2.2 + 25px); left: 50%; transform: translateX(-50%); white-space: nowrap;">
                                    <?= format_rupiah($val) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <span class="text-muted fw-semibold mt-2" style="font-size: 11px;"><?= $lbl ?></span>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>
    
    <!-- Recent Transactions -->
    <div class="col-12 col-lg-4">
        <div class="paud-card card p-4 border-0 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold m-0">Transaksi Terbaru</h5>
                <a href="pembayaran.php" class="btn btn-link p-0 text-primary text-decoration-none fw-semibold" style="font-size: 13px;">Lihat Semua</a>
            </div>
            
            <div class="d-flex flex-column gap-3">
                <?php if (empty($recent_transactions)): ?>
                    <p class="text-muted text-center py-4">Belum ada transaksi pembayaran.</p>
                <?php else: ?>
                    <?php foreach ($recent_transactions as $tx): ?>
                        <div class="d-flex align-items-center gap-3 p-2 rounded hover-bg" style="background-color: var(--paud-background);">
                            <div class="bg-success-subtle text-success rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                <span class="material-symbols-outlined" style="font-size: 20px;">account_balance_wallet</span>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <h6 class="m-0 fw-bold text-truncate" style="font-size: 13px;"><?= htmlspecialchars($tx['name']) ?></h6>
                                <small class="text-muted" style="font-size: 11px;"><?= get_indo_month($tx['payment_month']) ?> <?= $tx['payment_year'] ?></small>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-dark" style="font-size: 13px;"><?= format_rupiah($tx['amount']) ?></div>
                                <span class="badge bg-success-subtle text-success border-0 px-2 py-1 rounded" style="font-size: 9px; font-weight: 700;">VALID</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Row 3: Debtors List -->
<div class="row">
    <div class="col-12">
        <div class="paud-card card p-4 border-0 overflow-hidden">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
                <div>
                    <h5 class="fw-bold m-0">Siswa Menunggak SPP</h5>
                    <p class="text-muted m-0" style="font-size: 12px;">Daftar siswa aktif dengan total tunggakan belum terbayar.</p>
                </div>
                <button class="btn btn-danger btn-sm px-3 py-2 d-flex align-items-center gap-2 shadow-sm" onclick="alert('Kirim Pengingat Masal Berhasil Dikirim!')">
                    <span class="material-symbols-outlined" style="font-size: 18px;">mail</span>
                    Kirim Pengingat Masal
                </button>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr class="table-light text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                            <th class="py-3 px-4">Nama Siswa</th>
                            <th class="py-3">Kelas</th>
                            <th class="py-3">Periode Tunggakan</th>
                            <th class="py-3 text-end">Total Tunggakan</th>
                            <th class="py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($debtors_list)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Hebat! Semua siswa sudah melunasi SPP.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach (array_slice($debtors_list, 0, 5) as $debtor): ?>
                                <tr>
                                    <td class="py-3 px-4">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="bg-primary-subtle text-primary rounded-circle fw-bold d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 12px;">
                                                <?= strtoupper(substr($debtor['name'], 0, 1)) ?>
                                            </div>
                                            <span class="fw-bold text-dark"><?= htmlspecialchars($debtor['name']) ?></span>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($debtor['class_name']) ?></td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach ($debtor['months'] as $m): ?>
                                                <span class="badge bg-danger-subtle text-danger font-bold text-uppercase" style="font-size: 9px; font-weight: 700;"><?= get_short_month($m['month']) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                    <td class="text-end fw-bold text-danger"><?= format_rupiah($debtor['total']) ?></td>
                                    <td class="text-center">
                                        <a href="pembayaran_tambah.php?student_id=<?= $debtor['student_id'] ?>" class="btn btn-outline-primary btn-sm rounded-circle p-1 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Bayar SPP">
                                            <span class="material-symbols-outlined" style="font-size: 18px;">send</span>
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

<!-- Tooltips Activation script -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        })
    });
</script>

<?php include_once 'footer.php'; ?>
