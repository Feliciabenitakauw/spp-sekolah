<?php
// role.php
include_once 'header.php';

// Check permissions (Admin only)
if ($user_role != 'admin') {
    header("Location: index.php?error=unauthorized");
    exit;
}

$selected_role = isset($_GET['role']) ? $_GET['role'] : 'admin';
if (!in_array($selected_role, ['admin', 'bendahara', 'orang_tua'])) {
    $selected_role = 'admin';
}

$error = '';
$success = '';

// Handle updating permissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $role_to_update = $_POST['role_to_update'];
    $allowed_features = isset($_POST['features']) ? $_POST['features'] : []; // array of allowed feature strings
    
    // List of all system features to update
    $all_features = ['dashboard', 'siswa', 'pembayaran', 'laporan', 'pengguna', 'role'];
    
    try {
        $pdo->beginTransaction();
        
        // Loop through all features and update their allowed status
        foreach ($all_features as $feature) {
            $is_allowed = in_array($feature, $allowed_features) ? 1 : 0;
            
            // Check if record exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM permissions WHERE role = ? AND feature = ?");
            $stmt->execute([$role_to_update, $feature]);
            
            if ($stmt->fetchColumn() > 0) {
                // Update
                $stmt = $pdo->prepare("UPDATE permissions SET is_allowed = ? WHERE role = ? AND feature = ?");
                $stmt->execute([$is_allowed, $role_to_update, $feature]);
            } else {
                // Insert
                $stmt = $pdo->prepare("INSERT INTO permissions (role, feature, is_allowed) VALUES (?, ?, ?)");
                $stmt->execute([$role_to_update, $feature, $is_allowed]);
            }
        }
        
        $pdo->commit();
        $success = 'Hak akses role berhasil diperbarui!';
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Gagal memperbarui hak akses: ' . $e->getMessage();
    }
}

// Fetch permissions for the selected role
$stmt = $pdo->prepare("SELECT * FROM permissions WHERE role = ?");
$stmt->execute([$selected_role]);
$permissions_records = $stmt->fetchAll();

$permissions_lookup = [];
foreach ($permissions_records as $rec) {
    $permissions_lookup[$rec['feature']] = $rec['is_allowed'];
}

// System features list with friendly names and descriptions
$features_list = [
    [
        'key' => 'dashboard',
        'name' => 'Dashboard Utama',
        'desc' => 'Ringkasan data, statistik keuangan, grafik penerimaan SPP, dan daftar penunggak.',
        'icon' => 'dashboard',
        'color' => 'text-primary bg-primary-subtle'
    ],
    [
        'key' => 'siswa',
        'name' => 'Manajemen Data Siswa',
        'desc' => 'Kelola profil murid, NIS, data kelas, nama orang tua/wali murid, dan status keaktifan.',
        'icon' => 'group',
        'color' => 'text-success bg-success-subtle'
    ],
    [
        'key' => 'pembayaran',
        'name' => 'Transaksi SPP',
        'desc' => 'Pencatatan pembayaran SPP masuk, pencetakan kwitansi/invoice pembayaran, dan daftar riwayat.',
        'icon' => 'payments',
        'color' => 'text-warning bg-warning-subtle'
    ],
    [
        'key' => 'laporan',
        'name' => 'Laporan Keuangan',
        'desc' => 'Halaman rekap pendapatan bulanan, data pengeluaran sekolah, dan ekspor laporan ke Excel.',
        'icon' => 'assessment',
        'color' => 'text-danger bg-danger-subtle'
    ],
    [
        'key' => 'pengguna',
        'name' => 'Manajemen Pengguna',
        'desc' => 'Kelola akun log masuk untuk staff administrator, bendahara, dan akun wali murid.',
        'icon' => 'person',
        'color' => 'text-info bg-info-subtle'
    ],
    [
        'key' => 'role',
        'name' => 'Hak Akses Sistem',
        'desc' => 'Konfigurasi pembatasan akses modul-modul sistem untuk tiap jenis role pengguna.',
        'icon' => 'shield',
        'color' => 'text-secondary bg-light'
    ]
];
?>

<div class="d-flex flex-column gap-4">
    <!-- Header -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
        <div>
            <h3 class="fw-bold m-0 text-dark">Pengaturan Role & Hak Akses</h3>
            <p class="text-muted m-0" style="font-size: 13px;">Kelola wewenang dan batasan akses modul aplikasi SPP untuk setiap tingkatan pengguna.</p>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger py-2 px-3"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success py-2 px-3"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Left Sidebar: Role selector -->
        <div class="col-12 col-md-4 col-lg-3">
            <div class="paud-card card border-0 overflow-hidden shadow-sm">
                <div class="p-3 bg-light border-bottom">
                    <h6 class="fw-bold m-0 text-dark">Daftar Role</h6>
                </div>
                <div class="list-group list-group-flush">
                    <a href="role.php?role=admin" class="list-group-item list-group-item-action py-3 d-flex align-items-center justify-content-between <?= $selected_role == 'admin' ? 'active bg-primary border-primary text-white' : '' ?>">
                        <div class="d-flex align-items-center gap-2">
                            <span class="material-symbols-outlined">admin_panel_settings</span>
                            <div>
                                <div class="fw-bold" style="font-size: 13px;">Administrator</div>
                                <small class="<?= $selected_role == 'admin' ? 'text-white-50' : 'text-muted' ?>" style="font-size: 10px;">Akses Penuh Sistem</small>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                    </a>
                    
                    <a href="role.php?role=bendahara" class="list-group-item list-group-item-action py-3 d-flex align-items-center justify-content-between <?= $selected_role == 'bendahara' ? 'active bg-primary border-primary text-white' : '' ?>">
                        <div class="d-flex align-items-center gap-2">
                            <span class="material-symbols-outlined">payments</span>
                            <div>
                                <div class="fw-bold" style="font-size: 13px;">Bendahara</div>
                                <small class="<?= $selected_role == 'bendahara' ? 'text-white-50' : 'text-muted' ?>" style="font-size: 10px;">Fokus SPP & Keuangan</small>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                    </a>
                    
                    <a href="role.php?role=orang_tua" class="list-group-item list-group-item-action py-3 d-flex align-items-center justify-content-between <?= $selected_role == 'orang_tua' ? 'active bg-primary border-primary text-white' : '' ?>">
                        <div class="d-flex align-items-center gap-2">
                            <span class="material-symbols-outlined">person</span>
                            <div>
                                <div class="fw-bold" style="font-size: 13px;">Orang Tua (Wali)</div>
                                <small class="<?= $selected_role == 'orang_tua' ? 'text-white-50' : 'text-muted' ?>" style="font-size: 10px;">Pemantauan Mandiri SPP</small>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Right Side: Permissions list form -->
        <div class="col-12 col-md-8 col-lg-9">
            <div class="paud-card card border-0 overflow-hidden shadow-sm h-100 d-flex flex-column">
                <form action="role.php?role=<?= $selected_role ?>" method="POST" class="h-100 d-flex flex-column">
                    <input type="hidden" name="role_to_update" value="<?= $selected_role ?>">
                    
                    <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold m-0 text-dark">Detail Izin Hak Akses: <span class="text-primary text-capitalize"><?= $selected_role == 'orang_tua' ? 'Orang Tua' : $selected_role ?></span></h6>
                        </div>
                        <button type="submit" class="btn btn-paud-primary btn-sm px-4">
                            Simpan Perubahan
                        </button>
                    </div>
                    
                    <div class="list-group list-group-flush flex-grow-1">
                        <?php foreach ($features_list as $feat): 
                            $is_allowed = isset($permissions_lookup[$feat['key']]) && $permissions_lookup[$feat['key']] == 1;
                            // Special protection: Admin role can never disable settings/role module to prevent accidental lockouts
                            $disabled_checkbox = ($selected_role == 'admin' && ($feat['key'] == 'role' || $feat['key'] == 'pengguna')) ? 'disabled checked' : '';
                        ?>
                            <div class="list-group-item py-3 px-4 d-flex align-items-center gap-4 justify-content-between hover-bg" style="transition: background-color 0.2s;">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded p-2.5 d-flex align-items-center justify-content-center <?= $feat['color'] ?>" style="width: 42px; height: 42px;">
                                        <span class="material-symbols-outlined" style="font-size: 22px;"><?= $feat['icon'] ?></span>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold m-0 text-dark" style="font-size: 14px;"><?= htmlspecialchars($feat['name']) ?></h6>
                                        <small class="text-muted" style="font-size: 12px;"><?= htmlspecialchars($feat['desc']) ?></small>
                                    </div>
                                </div>
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input ms-0" type="checkbox" name="features[]" value="<?= $feat['key'] ?>" id="sw_<?= $feat['key'] ?>" <?= $is_allowed ? 'checked' : '' ?> <?= $disabled_checkbox ?> style="width: 44px; height: 22px; cursor: pointer;">
                                    <?php if ($disabled_checkbox): ?>
                                        <!-- Hidden input to ensure value is still sent since disabled checkboxes are omitted in POST -->
                                        <input type="hidden" name="features[]" value="<?= $feat['key'] ?>">
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Warning info card -->
    <div class="paud-card card border-0 p-4 bg-light">
        <div class="d-flex gap-3">
            <span class="material-symbols-outlined text-primary" style="font-size: 28px;">info</span>
            <div>
                <h6 class="fw-bold text-dark">Informasi Penting Perubahan Akses</h6>
                <p class="text-muted m-0" style="font-size: 12px; line-height: 1.5;">
                    Perubahan konfigurasi perizinan akses di atas akan langsung aktif. Akun dengan role tersebut hanya dapat mengakses halaman menu yang diaktifkan kontaknya. Hak akses menu Pengaturan & Role dikunci default aktif bagi akun Administrator agar sistem tidak terkunci dari pengaturan.
                </p>
            </div>
        </div>
    </div>
</div>

<?php include_once 'footer.php'; ?>
