<?php
// sidebar.php
$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
?>
<aside class="paud-sidebar" id="paudSidebar">
    <!-- Brand Info -->
    <div class="paud-sidebar-brand text-white">
        <div class="bg-primary rounded p-2 d-flex align-items-center justify-center text-white" style="width: 38px; height: 38px;">
            <span class="material-symbols-outlined text-white" style="font-variation-settings: 'FILL' 1;">school</span>
        </div>
        <div>
            <h6 class="m-0 fw-bold text-white">PAUD SPP</h6>
            <small class="text-white-50 text-uppercase" style="font-size: 8px; letter-spacing: 1px; font-weight: 700;"><?= htmlspecialchars($role) ?></small>
        </div>
    </div>
    
    <!-- Navigation Menu -->
    <nav class="paud-sidebar-nav nav flex-column">
        <?php if ($role == 'admin' || $role == 'bendahara'): ?>
            <!-- Dashboard -->
            <a class="nav-link <?= is_active(['index.php', '']) ?>" href="index.php">
                <span class="material-symbols-outlined">dashboard</span>
                Dashboard
            </a>
            
            <!-- SPP Payment Input & History -->
            <a class="nav-link <?= is_active(['pembayaran.php', 'pembayaran_tambah.php']) ?>" href="pembayaran.php">
                <span class="material-symbols-outlined">payments</span>
                Pembayaran SPP
            </a>
            
            <!-- Student Management -->
            <a class="nav-link <?= is_active(['siswa.php', 'siswa_tambah.php', 'siswa_edit.php']) ?>" href="siswa.php">
                <span class="material-symbols-outlined">group</span>
                Data Siswa
            </a>
            
            <!-- Financial Reports -->
            <a class="nav-link <?= is_active('laporan_keuangan.php') ?>" href="laporan_keuangan.php">
                <span class="material-symbols-outlined">assessment</span>
                Laporan Keuangan
            </a>

            <!-- Arrears Monitoring -->
            <a class="nav-link <?= is_active('laporan_tunggakan.php') ?>" href="laporan_tunggakan.php">
                <span class="material-symbols-outlined">warning</span>
                Monitoring Tunggakan
            </a>
            
            <!-- User Management (Admin only) -->
            <?php if ($role == 'admin'): ?>
                <a class="nav-link <?= is_active('pengguna.php') ?>" href="pengguna.php">
                    <span class="material-symbols-outlined">person</span>
                    Manajemen Pengguna
                </a>
            <?php endif; ?>
            
            <!-- Access Management (Admin only) -->
            <a class="nav-link <?= is_active('role.php') ?>" href="role.php">
                <span class="material-symbols-outlined">shield</span>
                Role & Akses
            </a>
            
        <?php elseif ($role == 'orang_tua'): ?>
            <!-- Parent Dashboard Portal -->
            <a class="nav-link <?= is_active(['orang_tua.php', 'index.php']) ?>" href="orang_tua.php">
                <span class="material-symbols-outlined">dashboard</span>
                Dashboard Anak
            </a>
            
            <!-- My Child's Historical Payment Report -->
            <a class="nav-link <?= is_active('laporan_siswa.php') ?>" href="laporan_siswa.php">
                <span class="material-symbols-outlined">receipt_long</span>
                Riwayat SPP
            </a>

            <!-- Arrears/Tunggakan -->
            <a class="nav-link <?= is_active('laporan_tunggakan.php') ?>" href="laporan_tunggakan.php">
                <span class="material-symbols-outlined">pending_actions</span>
                Tunggakan SPP
            </a>
        <?php endif; ?>
    </nav>
    
    <!-- Quick Action for Staff -->
    <?php if ($role == 'admin' || $role == 'bendahara'): ?>
        <div class="px-3 py-2">
            <a href="pembayaran_tambah.php" class="btn btn-paud-secondary w-100 py-2 d-flex align-items-center justify-content-center gap-1" style="font-size: 13px;">
                <span class="material-symbols-outlined" style="font-size: 18px;">add_circle</span>
                Bayar Baru
            </a>
        </div>
    <?php endif; ?>
    
    <!-- Footer Nav -->
    <div class="paud-sidebar-footer">
        <a class="nav-link text-white-50 py-2 d-flex align-items-center gap-2 text-decoration-none" href="#" style="font-size: 13px;">
            <span class="material-symbols-outlined" style="font-size: 18px;">help</span>
            Bantuan
        </a>
        <a class="nav-link text-danger py-2 d-flex align-items-center gap-2 text-decoration-none" href="login.php?logout=1" style="font-size: 13px;">
            <span class="material-symbols-outlined" style="font-size: 18px;">logout</span>
            Keluar
        </a>
    </div>
</aside>
