<?php
// pengguna.php
include_once 'header.php';

// Check permissions (Admin only)
if ($user_role != 'admin') {
    header("Location: index.php?error=unauthorized");
    exit;
}

$error = '';
$success = '';

// Handle Add/Edit Form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $role_input = $_POST['role'];
    $password = trim($_POST['password']);
    
    if (empty($name) || empty($username) || empty($role_input)) {
        $error = 'Nama, username, dan role wajib diisi.';
    } else {
        if ($action == 'add') {
            if (empty($password)) {
                $error = 'Password wajib diisi untuk pengguna baru.';
            } else {
                try {
                    // Check duplicate username
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
                    $stmt->execute([$username]);
                    if ($stmt->fetchColumn() > 0) {
                        throw new Exception("Username $username sudah digunakan.");
                    }
                    
                    $pass_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (username, password, name, role) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$username, $pass_hash, $name, $role_input]);
                    $success = 'Pengguna baru berhasil ditambahkan!';
                } catch (Exception $e) {
                    $error = $e->getMessage();
                }
            }
        } elseif ($action == 'edit') {
            $user_id = (int)$_POST['user_id'];
            try {
                // Check duplicate username excluding current user
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
                $stmt->execute([$username, $user_id]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception("Username $username sudah digunakan oleh pengguna lain.");
                }
                
                if (!empty($password)) {
                    // Update name, username, role, and password
                    $pass_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET username = ?, password = ?, name = ?, role = ? WHERE id = ?");
                    $stmt->execute([$username, $pass_hash, $name, $role_input, $user_id]);
                } else {
                    // Update name, username, and role only
                    $stmt = $pdo->prepare("UPDATE users SET username = ?, name = ?, role = ? WHERE id = ?");
                    $stmt->execute([$username, $name, $role_input, $user_id]);
                }
                $success = 'Data pengguna berhasil diperbarui!';
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        }
    }
}

// Handle Delete Account
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    if ($delete_id == $_SESSION['user_id']) {
        $error = 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.';
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$delete_id]);
            $success = 'Pengguna berhasil dihapus.';
        } catch (Exception $e) {
            $error = 'Gagal menghapus pengguna: ' . $e->getMessage();
        }
    }
}

// Fetch all users list
$users = $pdo->query("SELECT * FROM users ORDER BY role ASC, name ASC")->fetchAll();
?>

<div class="d-flex flex-column gap-4">
    <!-- Header -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
        <div>
            <h3 class="fw-bold m-0 text-dark">Manajemen Pengguna</h3>
            <p class="text-muted m-0" style="font-size: 13px;">Kelola akun petugas administrasi (Admin/Bendahara) dan akses portal wali murid.</p>
        </div>
        
        <button class="btn btn-paud-primary d-flex align-items-center gap-2 px-4 py-2.5 shadow-sm" data-bs-toggle="modal" data-bs-target="#addUserModal" onclick="prepareAddForm()">
            <span class="material-symbols-outlined">person_add</span>
            Tambah Pengguna Baru
        </button>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger py-2 px-3 m-0"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success py-2 px-3 m-0"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- User Table -->
    <div class="paud-card card border-0 p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                <thead>
                    <tr class="table-light text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">
                        <th class="py-3 px-3" style="width: 60px;">No</th>
                        <th class="py-3">Nama Lengkap</th>
                        <th class="py-3">Username</th>
                        <th class="py-3 text-center">Role / Hak Akses</th>
                        <th class="py-3 text-center">Tanggal Dibuat</th>
                        <th class="py-3 text-end px-3" style="width: 150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    foreach ($users as $u): 
                        $is_self = ($u['id'] == $_SESSION['user_id']);
                        $role_badge = 'bg-secondary';
                        if ($u['role'] == 'admin') $role_badge = 'bg-primary';
                        if ($u['role'] == 'bendahara') $role_badge = 'bg-success';
                    ?>
                        <tr>
                            <td class="py-3 px-3 text-muted"><?= sprintf("%02d", $no++) ?></td>
                            <td class="py-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="bg-primary-subtle text-primary rounded-circle fw-bold d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 12px;">
                                        <?= strtoupper(substr($u['name'], 0, 2)) ?>
                                    </div>
                                    <span class="fw-bold text-dark"><?= htmlspecialchars($u['name']) ?> <?= $is_self ? '<span class="text-muted fw-normal">(Anda)</span>' : '' ?></span>
                                </div>
                            </td>
                            <td class="py-3 font-code"><?= htmlspecialchars($u['username']) ?></td>
                            <td class="py-3 text-center">
                                <span class="badge <?= $role_badge ?> text-uppercase px-2.5 py-1 rounded" style="font-size: 9px; font-weight: 700;">
                                    <?= htmlspecialchars($u['role']) ?>
                                </span>
                            </td>
                            <td class="py-3 text-center text-muted"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                            <td class="py-3 px-3">
                                <div class="d-flex justify-content-end gap-2">
                                    <button class="btn btn-sm btn-outline-secondary rounded-circle p-1 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Ubah Akun" 
                                            data-bs-toggle="modal" data-bs-target="#addUserModal" 
                                            onclick="prepareEditForm(<?= $u['id'] ?>, '<?= htmlspecialchars($u['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($u['username'], ENT_QUOTES) ?>', '<?= $u['role'] ?>')">
                                        <span class="material-symbols-outlined" style="font-size: 18px;">edit</span>
                                    </button>
                                    <?php if (!$is_self): ?>
                                        <a href="pengguna.php?delete=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger rounded-circle p-1 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Hapus Akun" onclick="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?');">
                                            <span class="material-symbols-outlined" style="font-size: 18px;">delete</span>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit User Modal Dialog -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="addUserModalLabel">Tambah Pengguna Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="pengguna.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="user_id" id="formUserId" value="">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold" style="font-size: 13px;">Nama Lengkap</label>
                        <input type="text" class="form-control" name="name" id="formName" placeholder="Nama lengkap pengguna..." required>
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label fw-semibold" style="font-size: 13px;">Username</label>
                        <input type="text" class="form-control" name="username" id="formUsername" placeholder="Username untuk login..." required>
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label fw-semibold" style="font-size: 13px;">Role / Hak Akses</label>
                        <select name="role" id="formRole" class="form-select" required>
                            <option value="admin">Admin</option>
                            <option value="bendahara">Bendahara</option>
                            <option value="orang_tua">Orang Tua</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold" id="passwordLabel" style="font-size: 13px;">Password</label>
                        <input type="password" class="form-control" name="password" id="formPassword" placeholder="Masukkan password...">
                        <small class="text-muted d-block mt-1" id="passwordHelp" style="font-size: 11px;"></small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-paud-primary px-4">Simpan</button>
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function prepareAddForm() {
        document.getElementById('addUserModalLabel').innerText = 'Tambah Pengguna Baru';
        document.getElementById('formAction').value = 'add';
        document.getElementById('formUserId').value = '';
        document.getElementById('formName').value = '';
        document.getElementById('formUsername').value = '';
        document.getElementById('formRole').value = 'admin';
        document.getElementById('formPassword').value = '';
        document.getElementById('formPassword').required = true;
        document.getElementById('passwordHelp').innerText = 'Minimal 6 karakter.';
    }

    function prepareEditForm(id, name, username, role) {
        document.getElementById('addUserModalLabel').innerText = 'Ubah Pengguna';
        document.getElementById('formAction').value = 'edit';
        document.getElementById('formUserId').value = id;
        document.getElementById('formName').value = name;
        document.getElementById('formUsername').value = username;
        document.getElementById('formRole').value = role;
        document.getElementById('formPassword').value = '';
        document.getElementById('formPassword').required = false;
        document.getElementById('passwordHelp').innerText = 'Biarkan kosong jika tidak ingin mengubah password.';
    }
</script>

<?php include_once 'footer.php'; ?>
