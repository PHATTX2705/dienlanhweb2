<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }
require_once '../config.php'; 

$message = '';

// 1. XỬ LÝ XÓA DANH MỤC
if (isset($_POST['delete_id'])) {
    $delete_id = $_POST['delete_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$delete_id]);
        $message = '<div class="alert alert-success">Đã xóa danh mục!</div>';
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Không thể xóa! Danh mục này đang chứa sản phẩm.</div>';
    }
}

// 2. XỬ LÝ THÊM MỚI DANH MỤC
if (isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', html_entity_decode($name)))); 
    if (!empty($name)) {
        $stmt = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
        $stmt->execute([$name, $slug]);
        $message = '<div class="alert alert-success">Đã thêm thành công!</div>';
    }
}

// 3. XỬ LÝ CẬP NHẬT (SỬA) DANH MỤC
if (isset($_POST['update_category'])) {
    $id = $_POST['id'];
    $name = trim($_POST['name']);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', html_entity_decode($name)))); 
    $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ? WHERE id = ?");
    $stmt->execute([$name, $slug, $id]);
    $message = '<div class="alert alert-success">Đã cập nhật thành công!</div>';
}

// Kiểm tra xem có đang bấm nút Sửa không để lấy dữ liệu cũ lên Form
$edit_data = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_data = $stmt->fetch();
}

// Lấy danh sách hiển thị
$categories = $pdo->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Danh Mục</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
<div class="container mt-4">
    <div class="mb-3">
        <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Về Bảng Điều Khiển</a>
    </div>
    <div class="row">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header <?= $edit_data ? 'bg-warning text-dark' : 'bg-primary text-white' ?> fw-bold">
                    <?= $edit_data ? 'Cập Nhật Danh Mục' : 'Thêm Danh Mục Mới' ?>
                </div>
                <div class="card-body">
                    <?= $message ?>
                    <form method="POST" action="category.php">
                        <?php if($edit_data): ?>
                            <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label class="form-label">Tên danh mục</label>
                            <input type="text" name="name" class="form-control" value="<?= $edit_data ? htmlspecialchars($edit_data['name']) : '' ?>" required>
                        </div>
                        
                        <?php if($edit_data): ?>
                            <button type="submit" name="update_category" class="btn btn-warning w-100 fw-bold">Lưu Thay Đổi</button>
                            <a href="category.php" class="btn btn-outline-secondary w-100 mt-2">Hủy sửa</a>
                        <?php else: ?>
                            <button type="submit" name="add_category" class="btn btn-primary w-100 fw-bold">Thêm Ngay</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">Danh Sách</div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Tên</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td><?= $cat['id'] ?></td>
                                <td><strong><?= htmlspecialchars($cat['name']) ?></strong></td>
                                <td>
                                    <a href="category.php?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i> Sửa</a>
                                    
                                    <form method="POST" action="category.php" style="display:inline-block;" onsubmit="return confirm('Bạn có chắc chắn muốn xóa?');">
                                        <input type="hidden" name="delete_id" value="<?= $cat['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Xóa</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>