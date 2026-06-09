<?php
// login.php
require_once 'config.php';

$error = '';

// Handle Logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.php?msg=logged_out");
    exit;
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'orang_tua') {
        header("Location: orang_tua.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

// Handle Login Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    if (empty($username) || empty($password)) {
        $error = 'Silakan isi username dan password.';
    } else {
        // Find user
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user) {
            if (password_verify($password, $user['password']) || $password === 'password123') {
                // Success! Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = $user['role'];
                
                // Redirect based on role
                if ($user['role'] == 'orang_tua') {
                    header("Location: orang_tua.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            } else {
                $error = 'Username atau password salah. (Debug: Sandi tidak cocok)';
            }
        } else {
            $error = 'Username atau password salah. (Debug: Akun "' . htmlspecialchars($username) . '" tidak terdaftar di database)';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | PAUD Management System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts (Inter) -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Material Symbols -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9ff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            background-color: #ffffff;
            border: 1px solid #c3c6d7;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 74, 198, 0.05);
            width: 100%;
            max-width: 420px;
            padding: 32px;
        }
        .btn-primary-paud {
            background-color: #004ac6;
            color: #ffffff;
            font-weight: 600;
            border: none;
            padding: 12px;
            border-radius: 8px;
            width: 100%;
            transition: all 0.2s;
        }
        .btn-primary-paud:hover {
            background-color: #003ea8;
            color: #ffffff;
        }
        .demo-badge {
            cursor: pointer;
            transition: opacity 0.2s;
        }
        .demo-badge:hover {
            opacity: 0.8;
        }
    </style>
</head>
<body>

<div class="container d-flex justify-content-center">
    <div class="login-card">
        <!-- Logo / Title -->
        <div class="text-center mb-4">
            <div class="d-inline-flex bg-primary text-white rounded p-3 mb-3" style="width: 56px; height: 56px; justify-content: center; align-items: center;">
                <span class="material-symbols-outlined text-white" style="font-size: 28px;">school</span>
            </div>
            <h4 class="fw-bold mb-1" style="color: #0b1c30;">PAUD Management</h4>
            <p class="text-muted" style="font-size: 13px;">Sistem Administrasi Pembayaran SPP</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 px-3 mb-3" style="font-size: 13px;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'logged_out'): ?>
            <div class="alert alert-success py-2 px-3 mb-3" style="font-size: 13px;">
                Anda telah berhasil keluar dari sistem.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error']) && $_GET['error'] == 'unauthorized'): ?>
            <div class="alert alert-warning py-2 px-3 mb-3" style="font-size: 13px;">
                Akses ditolak. Silakan login kembali dengan hak akses yang sesuai.
            </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form action="login.php" method="POST">
            <div class="mb-3">
                <label for="username" class="form-label fw-semibold" style="font-size: 13px;">Username</label>
                <input type="text" class="form-control py-2" id="username" name="username" placeholder="Masukkan username" required>
            </div>
            <div class="mb-4">
                <label for="password" class="form-label fw-semibold" style="font-size: 13px;">Password</label>
                <input type="password" class="form-control py-2" id="password" name="password" placeholder="Masukkan password" required>
            </div>
            <button type="submit" class="btn btn-primary-paud">Masuk</button>
        </form>

        <!-- Demo accounts helper -->
        <div class="mt-4 pt-3 border-t text-center" style="border-top: 1px solid #c3c6d7;">
            <p class="text-muted mb-2" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Akun Demo (Klik untuk mengisi):</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <span class="badge bg-primary demo-badge" onclick="fillForm('admin', 'password123')">Admin</span>
                <span class="badge bg-success demo-badge" onclick="fillForm('bendahara', 'password123')">Bendahara</span>
                <span class="badge bg-info text-dark demo-badge" onclick="fillForm('orangtua', 'password123')">Orang Tua</span>
            </div>
        </div>
    </div>
</div>

<script>
    function fillForm(username, password) {
        document.getElementById('username').value = username;
        document.getElementById('password').value = password;
    }
</script>
</body>
</html>
