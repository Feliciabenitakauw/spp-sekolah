<?php
// pembayaran.php
include_once 'header.php';

// Check permissions
if ($user_role == 'orang_tua') {
    // If parent, only show payments for their own children
    $stmt = $pdo->prepare("SELECT id FROM students WHERE parent_user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $my_student_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($my_student_ids)) {
        echo "<div class='alert alert-warning'>Tidak ada data siswa yang terkait dengan akun Anda.</div>";
        include_once 'footer.php';
        exit;
    }
    $my_student_ids_str = implode(',', $my_student_ids);
    $role_where = "AND p.student_id IN ($my_student_ids_str)";
} else {
    $role_where = "";
}

// 1. RECEIPT/INVOICE DETAIL VIEW MODE
if (isset($_GET['invoice'])) {
    $invoice_no = trim($_GET['invoice']);
    $stmt = $pdo->prepare("SELECT p.*, s.name as student_name, s.nis, c.class_name, u.name as admin_name 
                           FROM payments p 
                           JOIN students s ON p.student_id = s.id 
                           JOIN classes c ON s.class_id = c.id 
                           LEFT JOIN users u ON p.created_by = u.id
                           WHERE p.invoice_no = ? $role_where");
    $stmt->execute([$invoice_no]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        echo "<div class='alert alert-danger'>Kwitansi tidak ditemukan atau Anda tidak memiliki akses.</div>";
        echo "<a href='pembayaran.php' class='btn btn-paud-primary mt-2'>Kembali</a>";
        include_once 'footer.php';
        exit;
    }
    
    // Render Invoice
    ?>
    <div class="d-print-none mb-4 d-flex align-items-center gap-2">
        <a href="pembayaran.php" class="btn btn-outline-secondary btn-sm rounded-circle p-1 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
            <span class="material-symbols-outlined">arrow_back</span>
        </a>
        <h4 class="fw-bold m-0">Detail Kwitansi Pembayaran</h4>
        <button onclick="window.print();" class="btn btn-paud-primary ms-auto d-flex align-items-center gap-2">
            <span class="material-symbols-outlined" style="font-size: 18px;">print</span>
            Cetak Kwitansi
        </button>
    </div>

    <div class="row justify-content-center">
        <div class="col-12 col-md-8">
            <div class="paud-card card border-0 p-5 shadow-sm" id="printableInvoice" style="background-color: white;">
                <!-- Receipt Header -->
                <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <div class="bg-primary text-white rounded p-1" style="width: 28px; height: 28px; display: flex; align-items: center; justify-content: center;">
                                <span class="material-symbols-outlined text-white" style="font-size: 18px;">school</span>
                            </div>
                            <h5 class="fw-bold m-0 text-primary">PAUD Management System</h5>
                        </div>
                        <small class="text-muted d-block">Jl. Pendidikan No. 45, Jakarta Selatan</small>
                        <small class="text-muted d-block">Telp: (021) 789-1011 | Email: info@paud-system.sch.id</small>
                    </div>
                    <div class="text-end">
                        <h4 class="fw-bold text-uppercase m-0 text-secondary">Kwitansi SPP</h4>
                        <div class="fw-bold text-primary mt-1" style="font-size: 14px;"><?= htmlspecialchars($payment['invoice_no']) ?></div>
                        <small class="text-muted mt-2 d-block">Tanggal: <?= date('d M Y H:i', strtotime($payment['payment_date'])) ?></small>
                    </div>
                </div>

                <!-- Receipt Body (Metadata) -->
                <div class="bg-light rounded p-4 mb-4">
                    <div class="row g-3" style="font-size: 13px;">
                        <div class="col-6">
                            <span class="text-muted d-block uppercase" style="font-size: 9px; font-weight: 700; letter-spacing: 0.5px;">Nomor Induk Siswa</span>
                            <span class="fw-bold text-dark"><?= htmlspecialchars($payment['nis']) ?></span>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block uppercase" style="font-size: 9px; font-weight: 700; letter-spacing: 0.5px;">Wali Kelas / Kelompok</span>
                            <span class="fw-bold text-dark"><?= htmlspecialchars($payment['class_name']) ?></span>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block uppercase" style="font-size: 9px; font-weight: 700; letter-spacing: 0.5px;">Nama Lengkap Siswa</span>
                            <span class="fw-bold text-dark"><?= htmlspecialchars($payment['student_name']) ?></span>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block uppercase" style="font-size: 9px; font-weight: 700; letter-spacing: 0.5px;">Metode Pembayaran</span>
                            <span class="fw-bold text-dark"><?= htmlspecialchars($payment['payment_method']) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Transaction Details Table -->
                <table class="table table-bordered mb-4 align-middle" style="font-size: 13px;">
                    <thead>
                        <tr class="table-light">
                            <th class="py-2">Item Pembayaran</th>
                            <th class="py-2 text-center" style="width: 120px;">Periode</th>
                            <th class="py-2 text-end" style="width: 180px;">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="py-3">
                                <strong>Sumbangan Pembinaan Pendidikan (SPP)</strong><br>
                                <small class="text-muted">Biaya sekolah bulanan rutin PAUD</small>
                            </td>
                            <td class="text-center py-3">
                                <?= get_short_month($payment['payment_month']) ?> <?= $payment['payment_year'] ?>
                            </td>
                            <td class="text-end py-3 fw-bold"><?= format_rupiah($payment['amount']) ?></td>
                        </tr>
                        <tr class="fw-bold fs-5">
                            <td colspan="2" class="text-end py-3 border-0">Total Pembayaran</td>
                            <td class="text-end py-3 text-primary border-0"><?= format_rupiah($payment['amount']) ?></td>
                        </tr>
                    </tbody>
                </table>

                <!-- Receipt Signatures -->
                <div class="row mt-5 pt-4 text-center" style="font-size: 13px;">
                    <div class="col-6">
                        <p class="text-muted mb-5">Orang Tua / Wali Murid</p>
                        <hr class="w-50 mx-auto mt-4">
                    </div>
                    <div class="col-6">
                        <p class="text-muted mb-0">Petugas Administrasi / Kasir</p>
                        <p class="fw-bold mb-5"><?= htmlspecialchars($payment['admin_name'] ? $payment['admin_name'] : 'Bendahara PAUD') ?></p>
                        <hr class="w-50 mx-auto">
                    </div>
                </div>
                
                <!-- Print Footnote -->
                <div class="text-center text-muted mt-5 pt-3 border-top d-none d-print-block" style="font-size: 10px;">
                    Terima kasih atas pembayaran Anda. Kwitansi ini diterbitkan secara sah oleh sistem PAUD Management.
                </div>
            </div>
        </div>
    </div>
    
    <!-- Printable Invoice Styles Override -->
    <style>
        @media print {
            body * {
                visibility: hidden;
            }
            #printableInvoice, #printableInvoice * {
                visibility: visible;
            }
            #printableInvoice {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
            }
            .paud-main-wrapper {
                margin: 0 !important;
                padding: 0 !important;
            }
        }
    </style>
    <?php
    include_once 'footer.php';
    exit;
}

// 2. LISTING PAYMENTS MODE
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$class_filter = isset($_GET['class_id']) ? $_GET['class_id'] : '';

// Pagination
$limit = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// SQL Filter Clauses
$query_parts = [];
$params = [];

if ($search !== '') {
    $query_parts[] = "(s.name LIKE ? OR s.nis LIKE ? OR p.invoice_no LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($class_filter !== '') {
    $query_parts[] = "s.class_id = ?";
    $params[] = $class_filter;
}

$where_clause = 'WHERE 1=1';
if ($role_where !== '') {
    $where_clause .= ' ' . $role_where;
}
if (!empty($query_parts)) {
    $where_clause .= ' AND ' . implode(' AND ', $query_parts);
}

// Count total
$count_query = "SELECT COUNT(*) FROM payments p JOIN students s ON p.student_id = s.id $where_clause";
$stmt_count = $pdo->prepare($count_query);
$stmt_count->execute($params);
$total_rows = $stmt_count->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// Fetch transactions
$data_query = "SELECT p.*, s.name as student_name, s.nis, c.class_name 
               FROM payments p 
               JOIN students s ON p.student_id = s.id 
               JOIN classes c ON s.class_id = c.id
               $where_clause 
               ORDER BY p.payment_date DESC 
               LIMIT $limit OFFSET $offset";
$stmt_data = $pdo->prepare($data_query);
$stmt_data->execute($params);
$payments = $stmt_data->fetchAll();

// Classes list for filter
$classes = $pdo->query("SELECT * FROM classes ORDER BY class_name ASC")->fetchAll();
?>

<div class="d-flex flex-column gap-4">
    <!-- Header -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
        <div>
            <h3 class="fw-bold m-0 text-dark">Riwayat Pembayaran SPP</h3>
            <p class="text-muted m-0" style="font-size: 13px;">Daftar transaksi pembayaran SPP siswa PAUD yang telah tercatat.</p>
        </div>
        <?php if ($user_role != 'orang_tua'): ?>
            <a href="pembayaran_tambah.php" class="btn btn-paud-primary d-flex align-items-center gap-2 px-4 py-2.5 shadow-sm">
                <span class="material-symbols-outlined">add_circle</span>
                Catat Transaksi Baru
            </a>
        <?php endif; ?>
    </div>

    <!-- Table & Filters -->
    <div class="paud-card card border-0 p-4">
        <!-- Filter Form -->
        <form action="pembayaran.php" method="GET" class="row g-3 mb-4 align-items-end">
            <div class="col-12 col-md-6">
                <label for="search" class="form-label text-muted fw-semibold" style="font-size: 12px;">Cari Pembayaran</label>
                <div class="position-relative">
                    <span class="material-symbols-outlined position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="font-size: 18px;">search</span>
                    <input type="text" name="search" id="search" class="form-control ps-5" placeholder="Cari nama, NIS, atau No. Invoice..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            
            <div class="col-12 col-sm-8 col-md-4">
                <label for="class_id" class="form-label text-muted fw-semibold" style="font-size: 12px;">Kelas / Kelompok</label>
                <select name="class_id" id="class_id" class="form-select">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($classes as $cls): ?>
                        <option value="<?= $cls['id'] ?>" <?= $class_filter == $cls['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cls['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-12 col-sm-4 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-paud-primary flex-grow-1">Filter</button>
                <a href="pembayaran.php" class="btn btn-outline-secondary" title="Reset Filters">
                    <span class="material-symbols-outlined" style="font-size: 18px;">restart_alt</span>
                </a>
            </div>
        </form>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="table-light text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">
                        <th class="py-3 px-4">Invoice No</th>
                        <th class="py-3">Tanggal Bayar</th>
                        <th class="py-3">Nama Siswa</th>
                        <th class="py-3">Kelas</th>
                        <th class="py-3">Bulan SPP</th>
                        <th class="py-3 text-end">Jumlah</th>
                        <th class="py-3 text-center" style="width: 120px;">Kwitansi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada data pembayaran yang cocok.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td class="py-3 px-4 fw-bold text-primary"><?= htmlspecialchars($payment['invoice_no']) ?></td>
                                <td class="py-3 text-muted"><?= date('d M Y H:i', strtotime($payment['payment_date'])) ?></td>
                                <td class="py-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="bg-primary-subtle text-primary rounded-circle fw-bold d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 11px;">
                                            <?= strtoupper(substr($payment['student_name'], 0, 1)) ?>
                                        </div>
                                        <span class="fw-bold text-dark"><?= htmlspecialchars($payment['student_name']) ?></span>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($payment['class_name']) ?></td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary font-bold px-2 py-1 text-uppercase" style="font-size: 9px; font-weight: 700;">
                                        <?= get_indo_month($payment['payment_month']) ?> <?= $payment['payment_year'] ?>
                                    </span>
                                </td>
                                <td class="text-end fw-bold text-dark"><?= format_rupiah($payment['amount']) ?></td>
                                <td class="text-center">
                                    <a href="pembayaran.php?invoice=<?= urlencode($payment['invoice_no']) ?>" class="btn btn-sm btn-outline-secondary rounded-circle p-1 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Cetak Kwitansi">
                                        <span class="material-symbols-outlined" style="font-size: 18px;">receipt</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 mt-4 pt-3 border-top">
                <span class="text-muted" style="font-size: 13px;">
                    Menampilkan <span class="fw-bold text-dark"><?= min($offset + 1, $total_rows) ?></span> sampai <span class="fw-bold text-dark"><?= min($offset + $limit, $total_rows) ?></span> dari <span class="fw-bold text-dark"><?= $total_rows ?></span> transaksi
                </span>
                
                <nav aria-label="Navigasi halaman">
                    <ul class="pagination pagination-sm m-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="pembayaran.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&class_id=<?= $class_filter ?>" aria-label="Sebelumnya">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                                <a class="page-link <?= $page == $i ? 'bg-primary border-primary' : '' ?>" href="pembayaran.php?page=<?= $i ?>&search=<?= urlencode($search) ?>&class_id=<?= $class_filter ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                            <a class="page-link" href="pembayaran.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&class_id=<?= $class_filter ?>" aria-label="Berikutnya">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include_once 'footer.php'; ?>
