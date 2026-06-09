<?php
// siswa.php
include_once 'header.php';

// Check permissions
if ($user_role == 'orang_tua') {
    header("Location: orang_tua.php");
    exit;
}

// Filters and search parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$class_filter = isset($_GET['class_id']) ? $_GET['class_id'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Pagination settings
$limit = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Base query construction
$query_parts = [];
$params = [];

if ($search !== '') {
    $query_parts[] = "(s.name LIKE ? OR s.nis LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($class_filter !== '') {
    $query_parts[] = "s.class_id = ?";
    $params[] = $class_filter;
}

if ($status_filter !== '') {
    $query_parts[] = "s.status = ?";
    $params[] = $status_filter;
}

$where_clause = '';
if (!empty($query_parts)) {
    $where_clause = 'WHERE ' . implode(' AND ', $query_parts);
}

// 1. Get total records count for pagination
$count_query = "SELECT COUNT(*) FROM students s $where_clause";
$stmt_count = $pdo->prepare($count_query);
$stmt_count->execute($params);
$total_rows = $stmt_count->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// 2. Fetch paginated records
$data_query = "SELECT s.*, c.class_name 
               FROM students s 
               JOIN classes c ON s.class_id = c.id 
               $where_clause 
               ORDER BY s.nis ASC 
               LIMIT $limit OFFSET $offset";
$stmt_data = $pdo->prepare($data_query);
$stmt_data->execute($params);
$students = $stmt_data->fetchAll();

// 3. Fetch classes list for filters
$classes = $pdo->query("SELECT * FROM classes ORDER BY class_name ASC")->fetchAll();

// KPI Stats
$stat_total = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$stat_active = $pdo->query("SELECT COUNT(*) FROM students WHERE status = 'aktif'")->fetchColumn();
$stat_kel_a = $pdo->query("SELECT COUNT(*) FROM students s JOIN classes c ON s.class_id = c.id WHERE c.class_name LIKE 'TK A%'")->fetchColumn();
$stat_kel_b = $pdo->query("SELECT COUNT(*) FROM students s JOIN classes c ON s.class_id = c.id WHERE c.class_name LIKE 'TK B%'")->fetchColumn();
?>

<div class="d-flex flex-column gap-4">
    <!-- Page Header -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
        <div>
            <h3 class="fw-bold m-0 text-dark">Manajemen Data Siswa</h3>
            <p class="text-muted m-0" style="font-size: 13px;">Kelola data profil siswa PAUD, pembagian kelompok/kelas, dan status keaktifan.</p>
        </div>
        <a href="siswa_tambah.php" class="btn btn-paud-primary d-flex align-items-center gap-2 px-4 py-2.5 shadow-sm">
            <span class="material-symbols-outlined">person_add</span>
            Tambah Siswa Baru
        </a>
    </div>

    <!-- Stats Row -->
    <div class="row g-3">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="paud-card card p-3 border-0 d-flex flex-row align-items-center justify-content-between">
                <div>
                    <span class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">Total Siswa</span>
                    <h4 class="fw-bold m-0"><?= $stat_total ?></h4>
                </div>
                <div class="bg-primary-subtle text-primary rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <span class="material-symbols-outlined" style="font-size: 20px;">group</span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="paud-card card p-3 border-0 d-flex flex-row align-items-center justify-content-between">
                <div>
                    <span class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">Aktif</span>
                    <h4 class="fw-bold m-0"><?= $stat_active ?></h4>
                </div>
                <div class="bg-success-subtle text-success rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <span class="material-symbols-outlined" style="font-size: 20px;">verified</span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="paud-card card p-3 border-0 d-flex flex-row align-items-center justify-content-between">
                <div>
                    <span class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">Kelompok A</span>
                    <h4 class="fw-bold m-0"><?= $stat_kel_a ?></h4>
                </div>
                <div class="bg-warning-subtle text-warning rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <span class="material-symbols-outlined" style="font-size: 20px;">mood</span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="paud-card card p-3 border-0 d-flex flex-row align-items-center justify-content-between">
                <div>
                    <span class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">Kelompok B</span>
                    <h4 class="fw-bold m-0"><?= $stat_kel_b ?></h4>
                </div>
                <div class="bg-info-subtle text-info rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <span class="material-symbols-outlined" style="font-size: 20px;">smart_toy</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Table Card -->
    <div class="paud-card card border-0 p-4">
        <!-- Filter Form -->
        <form action="siswa.php" method="GET" class="row g-3 mb-4 align-items-end">
            <div class="col-12 col-md-5">
                <label for="search" class="form-label text-muted fw-semibold" style="font-size: 12px;">Pencarian NIS / Nama</label>
                <div class="position-relative">
                    <span class="material-symbols-outlined position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="font-size: 18px;">search</span>
                    <input type="text" name="search" id="search" class="form-control ps-5" placeholder="Cari berdasarkan nama atau NIS..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            
            <div class="col-12 col-sm-6 col-md-3">
                <label for="class_id" class="form-label text-muted fw-semibold" style="font-size: 12px;">Kelas / Kelompok</label>
                <select name="class_id" id="class_id" class="form-select">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($classes as $cls): ?>
                        <option value="<?= $cls['id'] ?>" <?= $class_filter == $cls['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cls['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-12 col-sm-6 col-md-2">
                <label for="status" class="form-label text-muted fw-semibold" style="font-size: 12px;">Status Siswa</label>
                <select name="status" id="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="aktif" <?= $status_filter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="non_aktif" <?= $status_filter === 'non_aktif' ? 'selected' : '' ?>>Non-Aktif</option>
                </select>
            </div>
            
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-paud-primary flex-grow-1">Filter</button>
                <a href="siswa.php" class="btn btn-outline-secondary" title="Reset Filters">
                    <span class="material-symbols-outlined" style="font-size: 18px;">restart_alt</span>
                </a>
            </div>
        </form>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="table-light text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">
                        <th class="py-3 px-4" style="width: 60px;">No</th>
                        <th class="py-3" style="width: 120px;">NIS</th>
                        <th class="py-3">Nama Lengkap</th>
                        <th class="py-3">Kelas</th>
                        <th class="py-3">Wali Murid</th>
                        <th class="py-3" style="width: 120px;">Status</th>
                        <th class="py-3 text-end px-4" style="width: 180px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Data siswa tidak ditemukan.</td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $no = $offset + 1;
                        foreach ($students as $student): 
                            $is_active = ($student['status'] == 'aktif');
                        ?>
                            <tr>
                                <td class="py-3 px-4 text-muted"><?= sprintf("%02d", $no++) ?></td>
                                <td class="py-3 fw-bold text-dark"><?= htmlspecialchars($student['nis']) ?></td>
                                <td class="py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="bg-primary-subtle text-primary rounded-circle fw-bold d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 12px;">
                                            <?= strtoupper(substr($student['name'], 0, 2)) ?>
                                        </div>
                                        <span class="fw-bold text-dark"><?= htmlspecialchars($student['name']) ?></span>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($student['class_name']) ?></td>
                                <td class="text-muted"><?= htmlspecialchars($student['parent_name']) ?></td>
                                <td>
                                    <span class="badge <?= $is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> text-uppercase px-2 py-1 rounded" style="font-size: 9px; font-weight: 700;">
                                        <?= $is_active ? 'Aktif' : 'Non-Aktif' ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="laporan_siswa.php?student_id=<?= $student['id'] ?>" class="btn btn-sm btn-outline-primary rounded-circle p-1 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Detail SPP">
                                            <span class="material-symbols-outlined" style="font-size: 18px;">visibility</span>
                                        </a>
                                        <a href="siswa_edit.php?id=<?= $student['id'] ?>" class="btn btn-sm btn-outline-secondary rounded-circle p-1 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Ubah Profil">
                                            <span class="material-symbols-outlined" style="font-size: 18px;">edit</span>
                                        </a>
                                        <a href="siswa_hapus.php?id=<?= $student['id'] ?>" class="btn btn-sm btn-outline-danger rounded-circle p-1 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Hapus Siswa" onclick="return confirm('Apakah Anda yakin ingin menghapus siswa ini? Semua data pembayaran juga akan dihapus.');">
                                            <span class="material-symbols-outlined" style="font-size: 18px;">delete</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <?php if ($total_pages > 1): ?>
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 mt-4 pt-3 border-top">
                <span class="text-muted" style="font-size: 13px;">
                    Menampilkan <span class="fw-bold text-dark"><?= min($offset + 1, $total_rows) ?></span> sampai <span class="fw-bold text-dark"><?= min($offset + $limit, $total_rows) ?></span> dari <span class="fw-bold text-dark"><?= $total_rows ?></span> siswa
                </span>
                
                <nav aria-label="Navigasi halaman">
                    <ul class="pagination pagination-sm m-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="siswa.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&class_id=<?= $class_filter ?>&status=<?= $status_filter ?>" aria-label="Sebelumnya">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                                <a class="page-link <?= $page == $i ? 'bg-primary border-primary' : '' ?>" href="siswa.php?page=<?= $i ?>&search=<?= urlencode($search) ?>&class_id=<?= $class_filter ?>&status=<?= $status_filter ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                            <a class="page-link" href="siswa.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&class_id=<?= $class_filter ?>&status=<?= $status_filter ?>" aria-label="Berikutnya">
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
