<?php
// header.php
require_once 'config.php';

// Verify login (except for login page itself)
if (basename($_SERVER['PHP_SELF']) != 'login.php') {
    check_login();
}

$user_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Guest';
$user_role = isset($_SESSION['role']) ? $_SESSION['role'] : 'guest';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PAUD Management - Sistem Pembayaran SPP</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Google Fonts (Inter) -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Material Symbols Outlined -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    
    <!-- Custom Style System (PAUD Design System Overrides) -->
    <style>
        :root {
            --paud-primary: #004ac6;
            --paud-primary-hover: #003ea8;
            --paud-primary-container: #2563eb;
            --paud-secondary: #4b41e1;
            --paud-background: #f8f9ff;
            --paud-sidebar: #213145;
            --paud-surface-lowest: #ffffff;
            --paud-text-on-surface: #0b1c30;
            --paud-text-muted: #737686;
            --paud-border: #c3c6d7;
            --paud-error: #ba1a1a;
            --paud-error-bg: #ffdad6;
            --paud-success: #198754;
            --paud-success-bg: #d1e7dd;
            --paud-warning: #ffc107;
            --paud-warning-bg: #fff3cd;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--paud-background);
            color: var(--paud-text-on-surface);
            font-size: 14px;
        }

        /* Material Icon Styling */
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            vertical-align: middle;
        }

        /* Sidebar Styling */
        .paud-sidebar {
            width: 260px;
            background-color: var(--paud-sidebar);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
            display: flex;
            flex-direction: column;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }

        .paud-sidebar-brand {
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .paud-sidebar-nav {
            flex: 1;
            padding: 16px;
            overflow-y: auto;
        }

        .paud-sidebar-nav .nav-link {
            color: #c3c6d7;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .paud-sidebar-nav .nav-link:hover {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.1);
        }

        .paud-sidebar-nav .nav-link.active {
            color: #ffffff;
            background-color: var(--paud-primary);
            border-left: 4px solid var(--paud-primary-container);
        }

        .paud-sidebar-footer {
            padding: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Main Content Styling */
        .paud-main-wrapper {
            margin-left: 260px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .paud-topbar {
            height: 64px;
            background-color: var(--paud-surface-lowest);
            border-bottom: 1px solid var(--paud-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            position: sticky;
            top: 0;
            z-index: 90;
        }

        .paud-content {
            padding: 24px;
            flex: 1;
        }

        /* Custom Cards & Tables */
        .paud-card {
            background-color: var(--paud-surface-lowest);
            border: 1px solid var(--paud-border);
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .paud-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.04);
        }

        .btn-paud-primary {
            background-color: var(--paud-primary);
            color: white;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .btn-paud-primary:hover {
            background-color: var(--paud-primary-hover);
            color: white;
            transform: translateY(-1px);
        }

        .btn-paud-secondary {
            background-color: rgba(75, 65, 225, 0.1);
            color: var(--paud-secondary);
            border-radius: 8px;
            font-weight: 500;
            border: none;
        }

        .btn-paud-secondary:hover {
            background-color: rgba(75, 65, 225, 0.2);
            color: var(--paud-secondary);
        }

        /* Badge Customization */
        .badge-lunas {
            background-color: var(--paud-success-bg);
            color: var(--paud-success);
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 50px;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
        }

        .badge-tunggakan {
            background-color: var(--paud-error-bg);
            color: var(--paud-error);
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 50px;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
        }

        /* Responsive Sidebar Drawer (Mobile) */
        @media (max-width: 991.98px) {
            .paud-sidebar {
                left: -260px;
                transition: left 0.3s ease;
            }
            
            .paud-sidebar.show {
                left: 0;
            }

            .paud-main-wrapper {
                margin-left: 0;
            }
            
            .paud-topbar-toggle {
                display: block !important;
            }
        }
    </style>
</head>
<body>

<?php if (basename($_SERVER['PHP_SELF']) != 'login.php'): ?>
<div class="d-flex">
    
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>
    
    <!-- Main Content Area Wrapper -->
    <div class="paud-main-wrapper flex-grow-1">
        
        <!-- Top Navbar -->
        <header class="paud-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn paud-topbar-toggle d-none d-lg-none" type="button" id="sidebarToggle">
                    <span class="material-symbols-outlined">menu</span>
                </button>
                <h5 class="m-0 fw-bold d-none d-md-block">PAUD SPP Management</h5>
                
                <form action="siswa.php" method="GET" class="position-relative d-none d-sm-block ms-3">
                    <span class="material-symbols-outlined position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="font-size: 18px;">search</span>
                    <input type="text" name="search" class="form-control rounded-pill border-0 bg-light py-2 ps-5" placeholder="Cari siswa atau NIS..." style="width: 280px; font-size: 13px;">
                </form>
            </div>
            
            <div class="d-flex align-items-center gap-4">
                <div class="d-flex align-items-center gap-2">
                    <button class="btn p-2 rounded-circle hover-bg position-relative">
                        <span class="material-symbols-outlined text-secondary">notifications</span>
                        <span class="position-absolute top-1 start-100 translate-middle p-1 bg-danger border border-light rounded-circle"></span>
                    </button>
                    <button class="btn p-2 rounded-circle hover-bg">
                        <span class="material-symbols-outlined text-secondary">mail</span>
                    </button>
                </div>
                
                <div class="vr bg-secondary opacity-25" style="height: 24px;"></div>
                
                <div class="dropdown">
                    <div class="d-flex align-items-center gap-2 cursor-pointer dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" style="cursor: pointer;">
                        <div class="text-end d-none d-sm-block">
                            <div class="fw-bold lh-1" style="font-size: 13px;"><?= htmlspecialchars($user_name) ?></div>
                            <small class="text-muted text-uppercase" style="font-size: 9px; letter-spacing: 0.5px;"><?= htmlspecialchars($user_role == 'orang_tua' ? 'Wali Murid' : $user_role) ?></small>
                        </div>
                        <img src="https://lh3.googleusercontent.com/aida-public/AB6AXuD_kfC7XGiwQjSIE2FlrqsuIZYw__DpRuRIpIyoG_YWuJZqqemNLwvjHnQvDKcwNhT9QzNuiMOJeLl2iaSszffCiprUehUyIlUy7V5Lj83pfC9WrRxZlEYfNkiEUkUj2-4cv3v-vhTd1dwDvPPtJd1wShrgbGMelDPZ0-xjXT2EiXWDcAk34BU7EZhXIiKcp1-r1k8J97Ys1xAvpoYt8H_Qr0xsyruEAa14UPhb1JZjwh5zY7DdcZ0pcUcfMzq--vUO7q3ACg4KYjY" 
                             alt="Avatar" class="rounded-circle border border-primary-subtle" width="36" height="36" style="object-cover: cover;">
                    </div>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                        <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="orang_tua.php"><span class="material-symbols-outlined" style="font-size: 18px;">account_circle</span> Profil Saya</a></li>
                        <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="role.php"><span class="material-symbols-outlined" style="font-size: 18px;">settings</span> Pengaturan</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item d-flex align-items-center gap-2 py-2 text-danger" href="login.php?logout=1"><span class="material-symbols-outlined" style="font-size: 18px;">logout</span> Keluar</a></li>
                    </ul>
                </div>
            </div>
        </header>
        
        <!-- Main Page Content Starts here -->
        <main class="paud-content">
<?php endif; ?>
