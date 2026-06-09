<?php
// orang_tua.php
include_once 'header.php';

// Check permissions
if ($user_role != 'orang_tua' && $user_role != 'admin' && $user_role != 'bendahara') {
    header("Location: login.php");
    exit;
}

// If user is admin/bendahara, let them view parent portal of a sample parent (e.g. parent of student Ahmad Rifai, who is user id 3)
$parent_user_id = ($user_role == 'orang_tua') ? $_SESSION['user_id'] : 3;

// Fetch students associated with this parent
$stmt_kids = $pdo->prepare("SELECT s.*, c.class_name, c.spp_monthly 
                            FROM students s 
                            JOIN classes c ON s.class_id = c.id 
                            WHERE s.parent_user_id = ?");
$stmt_kids->execute([$parent_user_id]);
$kids = $stmt_kids->fetchAll();

if (empty($kids)) {
    echo "<div class='alert alert-warning py-3 px-4'>Tidak ada data siswa yang terkait dengan akun wali murid ini. Silakan hubungi staff admin sekolah untuk menghubungkan akun.</div>";
    include_once 'footer.php';
    exit;
}

// Select child
$selected_child_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : $kids[0]['id'];
$child = null;
foreach ($kids as $k) {
    if ($k['id'] == $selected_child_id) {
        $child = $k;
        break;
    }
}
if (!$child) {
    $child = $kids[0];
    $selected_child_id = $child['id'];
}

// Calculate Arrears & Payment for selected child
$monthly_rate = $child['spp_monthly'];

$billing_months = [
    ['month' => 7, 'year' => 2023], ['month' => 8, 'year' => 2023],
    ['month' => 9, 'year' => 2023], ['month' => 10, 'year' => 2023],
    ['month' => 11, 'year' => 2023], ['month' => 12, 'year' => 2023],
    ['month' => 1, 'year' => 2024], ['month' => 2, 'year' => 2024],
    ['month' => 3, 'year' => 2024], ['month' => 4, 'year' => 2024],
    ['month' => 5, 'year' => 2024], ['month' => 6, 'year' => 2024]
];

// Fetch child's payments
$stmt_p = $pdo->prepare("SELECT * FROM payments WHERE student_id = ? AND status = 'valid' ORDER BY payment_date DESC");
$stmt_p->execute([$selected_child_id]);
$child_payments = $stmt_p->fetchAll();

$paid_lookup = [];
foreach ($child_payments as $p) {
    $key = $p['payment_month'] . '-' . $p['payment_year'];
    $paid_lookup[$key] = $p;
}

// Calculate total arrears
$arrears_details = [];
$total_arrears = 0;
foreach ($billing_months as $billing) {
    $key = $billing['month'] . '-' . $billing['year'];
    if (!isset($paid_lookup[$key])) {
        // Unpaid month
        $total_arrears += $monthly_rate;
        
        // Calculate delay in days (for demo, simulate based on billing date e.g. 10th of that month)
        $due_date_str = $billing['year'] . '-' . sprintf('%02d', $billing['month']) . '-10';
        $due_date = new DateTime($due_date_str);
        $current_date = new DateTime('2024-06-09'); // simulated current date
        
        $delay_days = 0;
        if ($current_date > $due_date) {
            $interval = $current_date->diff($due_date);
            $delay_days = $interval->days;
        }
        
        $arrears_details[] = [
            'period' => get_indo_month($billing['month']) . ' ' . $billing['year'],
            'due_date' => date('d M Y', strtotime($due_date_str)),
            'amount' => $monthly_rate,
            'delay_days' => $delay_days
        ];
    }
}

// Check current month status (May 2024)
$curr_m = 5;
$curr_y = 2024;
$curr_key = $curr_m . '-' . $curr_y;
$is_curr_paid = isset($paid_lookup[$curr_key]);
$curr_payment_record = $is_curr_paid ? $paid_lookup[$curr_key] : null;

?>

<div class="d-flex flex-column gap-4">
    <!-- Welcome Header -->
    <div class="mb-2">
        <h3 class="fw-bold m-0 text-dark">Selamat Datang, <?= htmlspecialchars($_SESSION['name']) ?></h3>
        <p class="text-muted m-0" style="font-size: 13px;">Pantau status iuran administrasi sekolah dan histori pembayaran SPP ananda dengan mudah.</p>
    </div>

    <!-- Children Switcher tabs (Only show if parent has multiple children) -->
    <?php if (count($kids) > 1): ?>
        <div class="paud-card card border-0 p-3 bg-light">
            <label class="form-label fw-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Pilih Profil Anak:</label>
            <div class="d-flex gap-2 flex-wrap">
                <?php foreach ($kids as $kd): ?>
                    <a href="orang_tua.php?student_id=<?= $kd['id'] ?>" class="btn <?= $selected_child_id == $kd['id'] ? 'btn-primary' : 'btn-outline-secondary' ?> px-4 py-2">
                        <?= htmlspecialchars($kd['name']) ?> (<?= htmlspecialchars($kd['class_name']) ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Left: Child Information & Quick Links -->
        <div class="col-12 col-lg-4 d-flex flex-column gap-4">
            <!-- Child Profile Summary -->
            <div class="paud-card card border-0 p-4 text-center">
                <div class="mb-3 position-relative d-inline-block mx-auto">
                    <div class="bg-primary-subtle text-primary rounded-circle fw-bold d-flex align-items-center justify-content-center" style="width: 100px; height: 100px; font-size: 32px;">
                        <?= strtoupper(substr($child['name'], 0, 2)) ?>
                    </div>
                    <div class="position-absolute bottom-0 end-0 bg-primary text-white p-1 rounded-circle border border-white" style="width: 28px; height: 28px; display: flex; align-items: center; justify-content: center;">
                        <span class="material-symbols-outlined text-white" style="font-size: 16px; font-variation-settings: 'FILL' 1;">verified</span>
                    </div>
                </div>
                
                <h5 class="fw-bold m-0 text-dark"><?= htmlspecialchars($child['name']) ?></h5>
                <small class="text-primary fw-bold tracking-widest d-block mt-1">NIS: <?= htmlspecialchars($child['nis']) ?></small>
                
                <div class="w-full mt-4 pt-4 border-top text-start" style="font-size: 13px;">
                    <div class="row g-3">
                        <div class="col-6">
                            <span class="text-muted d-block uppercase" style="font-size: 9px; font-weight: 700; letter-spacing: 0.5px;">Kelas</span>
                            <span class="fw-bold text-dark"><?= htmlspecialchars($child['class_name']) ?></span>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block uppercase" style="font-size: 9px; font-weight: 700; letter-spacing: 0.5px;">Tahun Ajaran</span>
                            <span class="fw-bold text-dark">2023 / 2024</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Info / Payment Guide -->
            <div class="paud-card card border-0 p-4 bg-light">
                <h6 class="fw-bold mb-3 text-dark">Panduan Pembayaran Transfer</h6>
                <p class="text-muted mb-2" style="font-size: 12px; line-height: 1.5;">SPP Bulanan dapat ditransfer melalui rekening resmi PAUD:</p>
                <div class="bg-white p-3 rounded border" style="font-size: 12px;">
                    <div><strong>Bank:</strong> Bank Central Asia (BCA)</div>
                    <div><strong>No Rekening:</strong> 829-0129-912</div>
                    <div><strong>Atas Nama:</strong> PAUD Bina Lestari</div>
                    <div class="mt-2 text-primary font-bold">Kirim bukti transfer ke WhatsApp Bendahara setelah transfer.</div>
                </div>
            </div>
        </div>

        <!-- Right: Current Month SPP Status & Arrears detail -->
        <div class="col-12 col-lg-8 d-flex flex-column gap-4">
            <!-- Current Status Overview Cards -->
            <div class="row g-4">
                <!-- Status SPP Bulan Ini -->
                <div class="col-12 col-md-6">
                    <div class="paud-card card border-0 p-4 h-100 bg-primary text-white relative overflow-hidden">
                        <p class="text-white-50 fw-semibold text-uppercase m-0" style="font-size: 10px; letter-spacing: 0.5px;">Status SPP Bulan Ini</p>
                        <h4 class="fw-bold mt-2 text-white">Mei 2024</h4>
                        
                        <div class="mt-4 d-flex justify-content-between align-items-center">
                            <?php if ($is_curr_paid): ?>
                                <span class="badge bg-white text-success border-0 px-3 py-2 rounded-pill fw-bold" style="font-size: 13px;">LUNAS</span>
                                <small class="text-white-50">Dibayar: <?= date('d M Y', strtotime($curr_payment_record['payment_date'])) ?></small>
                            <?php else: ?>
                                <span class="badge bg-danger text-white border-0 px-3 py-2 rounded-pill fw-bold" style="font-size: 13px;">BELUM BAYAR</span>
                                <small class="text-white-50">Jatuh Tempo: 10 Mei</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Total Arrears -->
                <div class="col-12 col-md-6">
                    <div class="paud-card card border-0 p-4 h-100 bg-danger-subtle border-danger text-danger">
                        <p class="text-danger fw-semibold text-uppercase m-0" style="font-size: 10px; letter-spacing: 0.5px; opacity: 0.8;">Total Tunggakan SPP</p>
                        <h3 class="fw-bold mt-2 mb-1 text-danger"><?= format_rupiah($total_arrears) ?></h3>
                        <small class="text-danger" style="font-size: 11px;">
                            <span class="material-symbols-outlined" style="font-size: 14px;">warning</span> 
                            Ada <?= count($arrears_details) ?> bulan yang belum lunas.
                        </small>
                    </div>
                </div>
            </div>

            <!-- Arrears Breakdown Table -->
            <?php if (!empty($arrears_details)): ?>
                <div class="paud-card card border-0 p-4">
                    <h6 class="fw-bold mb-3 text-dark">Rincian Tunggakan SPP</h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead>
                                <tr class="table-light text-uppercase text-muted" style="font-size: 10px; letter-spacing: 0.5px;">
                                    <th class="py-2 px-3">Bulan SPP</th>
                                    <th class="py-2">Jatuh Tempo</th>
                                    <th class="py-2 text-end">Nominal</th>
                                    <th class="py-2 text-center px-3" style="width: 180px;">Keterangan Terlambat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($arrears_details as $det): ?>
                                    <tr>
                                        <td class="py-2.5 px-3"><strong><?= $det['period'] ?></strong></td>
                                        <td><?= $det['due_date'] ?></td>
                                        <td class="text-end fw-bold text-dark"><?= format_rupiah($det['amount']) ?></td>
                                        <td class="text-center px-3">
                                            <span class="badge bg-danger-subtle text-danger font-bold text-uppercase px-2 py-1" style="font-size: 9px; font-weight: 700;">
                                                Terlambat <?= $det['delay_days'] ?> Hari
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Recent Transaction History -->
            <div class="paud-card card border-0 p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold m-0 text-dark">Riwayat Transaksi Pembayaran SPP</h6>
                    <a href="laporan_siswa.php?student_id=<?= $selected_child_id ?>" class="btn btn-link p-0 text-primary text-decoration-none fw-semibold" style="font-size: 12px;">Lihat Riwayat Lengkap</a>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead>
                            <tr class="table-light text-uppercase text-muted" style="font-size: 10px; letter-spacing: 0.5px;">
                                <th class="py-2 px-3">Tanggal Bayar</th>
                                <th class="py-2">Invoice No</th>
                                <th class="py-2">Bulan SPP</th>
                                <th class="py-2 text-end">Jumlah</th>
                                <th class="py-2 text-center px-3" style="width: 100px;">Kwitansi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($child_payments)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-3 text-muted">Belum ada catatan transaksi pembayaran untuk anak Anda.</td>
                                </tr>
                            <?php else: 
                                // Limit to last 3 payments for dashboard summary
                                foreach (array_slice($child_payments, 0, 3) as $pay):
                            ?>
                                <tr>
                                    <td class="py-2.5 px-3 text-muted"><?= date('d M Y H:i', strtotime($pay['payment_date'])) ?></td>
                                    <td class="fw-bold text-dark"><?= htmlspecialchars($pay['invoice_no']) ?></td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary text-uppercase px-2 py-0.5" style="font-size: 9px;">
                                            <?= get_indo_month($pay['payment_month']) ?> <?= $pay['payment_year'] ?>
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold text-success"><?= format_rupiah($pay['amount']) ?></td>
                                    <td class="text-center px-3">
                                        <a href="pembayaran.php?invoice=<?= urlencode($pay['invoice_no']) ?>" class="btn btn-sm btn-outline-secondary rounded-circle p-1 d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px;" title="Lihat Kwitansi">
                                            <span class="material-symbols-outlined" style="font-size: 16px;">receipt</span>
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
</div>

<?php include_once 'footer.php'; ?>
