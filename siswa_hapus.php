<?php
// siswa_hapus.php
require_once 'config.php';

// Check permissions
check_login(['admin', 'bendahara']);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    try {
        $pdo->beginTransaction();
        
        // Fetch student's parent_user_id to delete the portal account too if it exists
        $stmt = $pdo->prepare("SELECT parent_user_id FROM students WHERE id = ?");
        $stmt->execute([$id]);
        $parent_user_id = $stmt->fetchColumn();
        
        // Delete student (Cascade deletes payments)
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$id]);
        
        // Delete parent portal user account if exists
        if ($parent_user_id) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$parent_user_id]);
        }
        
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Terjadi kesalahan saat menghapus data: " . $e->getMessage());
    }
}

header("Location: siswa.php");
exit;
?>
