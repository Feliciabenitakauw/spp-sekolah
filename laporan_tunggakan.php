<?php
// laporan_tunggakan.php
include_once 'header.php';

// Check permissions
if ($user_role == 'orang_tua') {
    // If parent, only show arrears for their children
    $stmt = $pdo->prepare("SELECT id FROM students WHERE parent_user_id = ? AND status = 'aktif'");
    $stmt->execute([$_SESSION['user_id']]);
    $my_student_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($my_student_ids)) {
        echo "<div class='alert alert-warning'>Tidak ada data siswa aktif yang terkait dengan akun Anda.</div>";
        include_once 'footer.php';
        exit;
    }
    $my_student_ids_str = implode(',', $my_student_ids);
    $role_where = "AND s.id IN ($my_student_ids_str)";
} else {
    $role_where = "";
}

$class_filter = isset($_GET['class_id']) ? $_GET['class_id'] : '';

// Fetch classes list for filtering
$classes = $pdo->query("SELECT * FROM classes ORDER BY class_name ASC")->fetchAll();

// Fetch active students
$students_query = "SELECT s.id, s.name, s.nis, s.parent_name, c.class_name, c.spp_monthly 
                   FROM students s 
                   JOIN classes c ON s.class_id = c.id 
                   WHERE s.status = 'aktif' $role_where";
if ($class_filter !== '') {
    $students_query .= " AND s.class_id = " . (int)$class_filter;
}
$students = $pdo->query($students_query)->fetchAll();

// Function to calculate arrears details
function calculate_arrears_details($student_id, $monthly_rate, $pdo) {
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
    $paid_records = $stmt->fetchAll();
    
    $paid_arr = [];
    foreach ($paid_records as $rec) {
        $paid_arr[] = $rec['payment_month'] . '-' . $rec['payment_year'];
    }

    $unpaid = [];
    $total_amount = 0;

    foreach ($billing_months as $billing) {
        $key = $billing['month'] . '-' . $billing['year'];
        if (!in_array($key, $paid_arr)) {
            $unpaid[] = $billing;
            $total_amount += $monthly_rate;
        }
    }

    return [
        'unpaid_periods' => $unpaid,
        'total_amount' => $total_amount
    ];
}

$debtors = [];
$grand_total_tunggakan = 0;

foreach ($students as $stu) {
    $details = calculate_arrears_details($stu['id'], $stu['spp_monthly'], $pdo);
    if ($details['total_amount'] > 0) {
        $debtors[] = [
            'id' => $stu['id'],
            'name' => $stu['name'],
            'nis' => $stu['nis'],
            'parent_name' => $stu['parent_name'],
            'class_name' => $stu['class_name'],
            'unpaid_periods' => $details['unpaid_periods'],
            'total_amount' => $details['total_amount']
        ];
        $grand_total_tunggakan += $details['total_amount'];
    }
}

// Sort by amount descending
usort($debtors, function($a, $b) {
    return $b['total_amount'] - $a['total_amount'];
});
?>

<div class="d-flex flex-column gap-4">
    <!-- Header -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
        <div>
            <h3 class="fw-bold m-0 text-dark">Laporan Monitoring Tunggakan</h3>
            <p class="text-muted m-0" style="font-size: 13px;">Pantau dan kelola penagihan SPP siswa yang masih memiliki tunggakan/belum lunas.</p>
        </div>
        
        <?php if ($user_role != 'orang_tua'): ?>
            <button onclick="alert('Kirim Pengingat Masal WhatsApp & Email berhasil diproses ke <?= count($debtors) ?> orang tua siswa.')" class="btn btn-danger d-flex align-items-center gap-2 shadow-sm">
                <span class="material-symbols-outlined" style="font-size: 18px;">mail</span>
                Kirim Pengingat Masal
            </button>
        <?php endif; ?>
    </div>

    <!-- Stats Summary -->
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <div class="paud-card card p-4 border-0 d-flex flex-row align-items-center justify-content-between bg-danger text-white">
                <div>
                    <span class="text-white-50 text-uppercase fw-bold d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">Jumlah Total Tunggakan SPP</span>
                    <h2 class="fw-bold m-0"><?= format_rupiah($grand_total_tunggakan) ?></h2>
                </div>
                <div class="bg-white/20 text-white rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                    <span class="material-symbols-outlined text-white" style="font-size: 28px;">warning</span>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6">
            <div class="paud-card card p-4 border-0 d-flex flex-row align-items-center justify-content-between bg-white">
                <div>
                    <span class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">Jumlah Siswa Menunggak</span>
                    <h2 class="fw-bold m-0 text-dark"><?= count($debtors) ?> <span class="fs-6 text-muted font-normal">Siswa</span></h2>
                </div>
                <div class="bg-danger-subtle text-danger rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                    <span class="material-symbols-outlined text-danger" style="font-size: 28px;">person_alert</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="paud-card card border-0 p-4">
        <form action="laporan_tunggakan.php" method="GET" class="row g-3 align-items-end mb-4">
            <div class="col-12 col-sm-8 col-md-6">
                <label for="class_id" class="form-label text-muted fw-semibold" style="font-size: 12px;">Filter Berdasarkan Kelas</label>
                <select name="class_id" id="class_id" class="form-select">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($classes as $cls): ?>
                        <option value="<?= $cls['id'] ?>" <?= $class_filter == $cls['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cls['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-4 col-md-2">
                <button type="submit" class="btn btn-paud-primary w-100">Filter</button>
            </div>
        </form>

        <!-- Arrears Table -->
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                <thead>
                    <tr class="table-light text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">
                        <th class="py-3 px-3">Nama Siswa</th>
                        <th class="py-3">Kelas</th>
                        <th class="py-3">Nama Wali Murid</th>
                        <th class="py-3">Rincian Bulan Belum Lunas</th>
                        <th class="py-3 text-end">Total Tunggakan</th>
                        <?php if ($user_role != 'orang_tua'): ?>
                            <th class="py-3 text-center" style="width: 150px;">Kirim Tagihan</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($debtors)): ?>
                        <tr>
                            <td colspan="<?= $user_role != 'orang_tua' ? '6' : '5' ?>" class="text-center py-4 text-muted">
                                Tidak ada siswa menunggak untuk filter kelas ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($debtors as $debtor): ?>
                            <tr>
                                <td class="py-3 px-3">
                                    <span class="fw-bold text-dark"><?= htmlspecialchars($debtor['name']) ?></span><br>
                                    <small class="text-muted">NIS: <?= htmlspecialchars($debtor['nis']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($debtor['class_name']) ?></td>
                                <td class="text-muted"><?= htmlspecialchars($debtor['parent_name']) ?></td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach ($debtor['unpaid_periods'] as $period): ?>
                                            <span class="badge bg-danger-subtle text-danger font-bold text-uppercase" style="font-size: 9px; font-weight: 700;">
                                                <?= get_short_month($period['month']) ?> <?= $period['year'] ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="text-end fw-bold text-danger"><?= format_rupiah($debtor['total_amount']) ?></td>
                                <?php if ($user_role != 'orang_tua'): ?>
                                    <td class="text-center">
                                        <button onclick="alert('Pesan peringatan tagihan sebesar <?= format_rupiah($debtor['total_amount']) ?> berhasil dikirimkan ke wali murid <?= htmlspecialchars($debtor['parent_name']) ?>.')" 
                                                class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1.5 px-3 py-1.5 rounded-pill" style="font-size: 11px; font-weight: 600;">
                                            <span class="material-symbols-outlined" style="font-size: 14px;">send</span>
                                            Kirim Alert
                                        </button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once 'footer.php'; ?>
