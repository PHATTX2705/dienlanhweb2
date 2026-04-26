<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }
require_once '../config.php';

$message = '';
$target_dir = "../assets/images/";

// 1. XỬ LÝ XÓA SẢN PHẨM/DỊCH VỤ
if (isset($_POST['delete_id'])) {
    $delete_id = $_POST['delete_id'];
    
    // Lấy tên ảnh để xóa file vật lý trên hosting trước
    $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->execute([$delete_id]);
    $img_to_delete = $stmt->fetchColumn();
    
    if ($img_to_delete && file_exists($target_dir . $img_to_delete)) {
        unlink($target_dir . $img_to_delete); // Xóa file ảnh
    }

    // Xóa data trong database
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$delete_id]);
    $message = '<div class="alert alert-success">Đã xóa sản phẩm và ảnh đính kèm!</div>';
}

// 2. XỬ LÝ THÊM MỚI
if (isset($_POST['add_product'])) {
    $name = $_POST['name']; $category_id = $_POST['category_id'];
    $price = $_POST['price']; $type = $_POST['type']; $description = $_POST['description'];
    
    $image_name = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $image_name = time() . '_' . preg_replace('/[^a-zA-Z0-9.\-_]/', '', strtolower($_FILES['image']['name']));
        if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);
        move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image_name);
    }

    $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, image, type) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$category_id, $name, $description, $price, $image_name, $type]);
    $message = '<div class="alert alert-success">Đã thêm mới thành công!</div>';
}

// 3. XỬ LÝ CẬP NHẬT (SỬA)
if (isset($_POST['update_product'])) {
    $id = $_POST['id'];
    $name = $_POST['name']; $category_id = $_POST['category_id'];
    $price = $_POST['price']; $type = $_POST['type']; $description = $_POST['description'];
    $old_image = $_POST['old_image'];
    
    $image_name = $old_image; // Mặc định giữ ảnh cũ
    
    // Nếu có up ảnh mới
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $image_name = time() . '_' . preg_replace('/[^a-zA-Z0-9.\-_]/', '', strtolower($_FILES['image']['name']));
        if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);
        move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image_name);
        
        // Xóa ảnh cũ đi cho nhẹ host
        if ($old_image && file_exists($target_dir . $old_image)) {
            unlink($target_dir . $old_image);
        }
    }

    $stmt = $pdo->prepare("UPDATE products SET category_id=?, name=?, description=?, price=?, image=?, type=? WHERE id=?");
    $stmt->execute([$category_id, $name, $description, $price, $image_name, $type, $id]);
    $message = '<div class="alert alert-success">Đã cập nhật dữ liệu thành công!</div>';
}

// Kiểm tra xem có đang bấm nút Sửa không
$edit_data = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_data = $stmt->fetch();
}

$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$products = $pdo->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Sản phẩm / Dịch vụ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
<div class="container-fluid mt-4 px-4">
    <div class="mb-3">
        <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Về Bảng Điều Khiển</a>
    </div>
    <div class="row">
        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header <?= $edit_data ? 'bg-warning text-dark' : 'bg-success text-white' ?> fw-bold">
                    <?= $edit_data ? 'Cập Nhật Dữ Liệu' : 'Thêm Mới Sản Phẩm / Dịch Vụ' ?>
                </div>
                <div class="card-body">
                    <?= $message ?>
                    <form method="POST" action="product.php" enctype="multipart/form-data">
                        <?php if($edit_data): ?>
                            <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                            <input type="hidden" name="old_image" value="<?= $edit_data['image'] ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Phân loại</label>
                            <select name="type" class="form-select">
                                <option value="product" <?= ($edit_data && $edit_data['type'] == 'product') ? 'selected' : '' ?>>Hàng hóa (Bán máy)</option>
                                <option value="service" <?= ($edit_data && $edit_data['type'] == 'service') ? 'selected' : '' ?>>Dịch vụ (Sửa/Vệ sinh)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Danh mục</label>
                            <select name="category_id" class="form-select" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= ($edit_data && $edit_data['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tên SP/Dịch vụ</label>
                            <input type="text" name="name" class="form-control" value="<?= $edit_data ? htmlspecialchars($edit_data['name']) : '' ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Giá (VNĐ)</label>
                            <input type="number" name="price" class="form-control" value="<?= $edit_data ? $edit_data['price'] : '' ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Hình ảnh</label>
                            <?php if($edit_data && $edit_data['image']): ?>
                                <div class="mb-2">
                                    <img src="../assets/images/<?= $edit_data['image'] ?>" width="100" class="img-thumbnail">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <?php if($edit_data): ?>
                                <small class="text-muted">Bỏ trống nếu không muốn thay ảnh mới</small>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mô tả</label>
                            <textarea name="description" class="form-control" rows="3"><?= $edit_data ? htmlspecialchars($edit_data['description']) : '' ?></textarea>
                        </div>
                        
                        <?php if($edit_data): ?>
                            <button type="submit" name="update_product" class="btn btn-warning w-100 fw-bold">Lưu Cập Nhật</button>
                            <a href="product.php" class="btn btn-outline-secondary w-100 mt-2">Hủy sửa</a>
                        <?php else: ?>
                            <button type="submit" name="add_product" class="btn btn-success w-100 fw-bold">Thêm Mới</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">Danh sách đã đăng</div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-hover align-middle text-center">
                        <thead class="table-light">
                            <tr>
                                <th>Ảnh</th>
                                <th>Tên hiển thị</th>
                                <th>Phân loại</th>
                                <th>Giá bán</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $p): ?>
                            <tr>
                                <td style="width: 80px;">
                                    <?php if ($p['image']): ?>
                                        <img src="../assets/images/<?= $p['image'] ?>" width="60" style="height: 60px; object-fit: cover;" class="rounded">
                                    <?php endif; ?>
                                </td>
                                <td class="text-start"><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                                <td>
                                    <?= $p['type'] == 'product' ? '<span class="badge bg-info text-dark">Hàng hóa</span>' : '<span class="badge bg-warning text-dark">Dịch vụ</span>' ?>
                                </td>
                                <td><strong class="text-danger"><?= number_format($p['price'], 0, ',', '.') ?>đ</strong></td>
                                <td>
                                    <a href="product.php?edit=<?= $p['id'] ?>" class="btn btn-sm btn-warning mb-1"><i class="fas fa-edit"></i> Sửa</a>
                                    
                                    <form method="POST" action="product.php" style="display:inline-block;" onsubmit="return confirm('Xóa sản phẩm này và toàn bộ ảnh của nó?');">
                                        <input type="hidden" name="delete_id" value="<?= $p['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger mb-1"><i class="fas fa-trash"></i> Xóa</button>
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