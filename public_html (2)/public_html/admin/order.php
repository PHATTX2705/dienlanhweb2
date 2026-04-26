<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }
require_once '../config.php';

$message = '';

// 1. XỬ LÝ CẬP NHẬT TRẠNG THÁI ĐƠN HÀNG
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$status, $order_id]);
    $message = '<div class="alert alert-success text-center">Đã cập nhật trạng thái đơn hàng #'.$order_id.'</div>';
}

// 2. XỬ LÝ XÓA ĐƠN HÀNG
if (isset($_POST['delete_order'])) {
    $order_id = $_POST['order_id'];
    // Xóa chi tiết đơn trước (khóa ngoại)
    $pdo->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$order_id]);
    // Xóa đơn hàng chính
    $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$order_id]);
    $message = '<div class="alert alert-danger text-center">Đã xóa đơn hàng #'.$order_id.'</div>';
}

// 3. LẤY DANH SÁCH ĐƠN HÀNG
$orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC")->fetchAll();

// 4. LẤY CHI TIẾT ĐƠN HÀNG (Nếu khách bấm nút Xem chi tiết)
$order_details = [];
$current_order_id = null;
if (isset($_GET['view_id'])) {
    $current_order_id = $_GET['view_id'];
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name as product_name 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$current_order_id]);
    $order_details = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Đơn Hàng - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">

<div class="container-fluid mt-4 px-4">
    <div class="mb-3">
        <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Về Bảng Điều Khiển</a>
    </div>

    <?= $message ?>

    <div class="row">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">Danh Sách Đơn Hàng / Lịch Hẹn</div>
                <div class="card-body table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light text-center">
                            <tr>
                                <th>Mã Đơn</th>
                                <th>Khách Hàng</th>
                                <th>Số Điện Thoại</th>
                                <th>Tổng Tiền</th>
                                <th>Trạng Thái</th>
                                <th>Ngày Đặt</th>
                                <th>Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o): ?>
                            <tr class="text-center <?= $current_order_id == $o['id'] ? 'table-info' : '' ?>">
                                <td>#<?= $o['id'] ?></td>
                                <td class="text-start"><strong><?= htmlspecialchars($o['customer_name']) ?></strong></td>
                                <td><?= htmlspecialchars($o['customer_phone']) ?></td>
                                <td class="text-danger fw-bold"><?= number_format($o['total_amount'], 0, ',', '.') ?>đ</td>
                                <td>
                                    <?php 
                                        $badge = 'bg-warning';
                                        $status_text = 'Chờ xử lý';
                                        if($o['status'] == 'processing') { $badge = 'bg-info'; $status_text = 'Đang làm'; }
                                        if($o['status'] == 'completed') { $badge = 'bg-success'; $status_text = 'Xong'; }
                                        if($o['status'] == 'cancelled') { $badge = 'bg-secondary'; $status_text = 'Hủy'; }
                                    ?>
                                    <span class="badge <?= $badge ?>"><?= $status_text ?></span>
                                </td>
                                <td><?= date('d/m/H:i', strtotime($o['created_at'])) ?></td>
                                <td>
                                    <a href="order.php?view_id=<?= $o['id'] ?>" class="btn btn-sm btn-primary"><i class="fas fa-eye"></i> Xem</a>
                                    
                                    <form method="POST" action="order.php" style="display:inline-block;" onsubmit="return confirm('Xóa đơn hàng này?');">
                                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                        <button type="submit" name="delete_order" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white fw-bold">Chi Tiết Đơn Hàng <?= $current_order_id ? '#'.$current_order_id : '' ?></div>
                <div class="card-body">
                    <?php if ($current_order_id): ?>
                        <div class="mb-4">
                            <h6><strong>Sản phẩm/Dịch vụ:</strong></h6>
                            <ul class="list-group mb-3">
                                <?php foreach ($order_details as $item): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <?= htmlspecialchars($item['product_name']) ?>
                                        <span class="badge bg-secondary rounded-pill">x<?= $item['quantity'] ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            
                            <h6><strong>Cập nhật trạng thái:</strong></h6>
                            <form method="POST" action="order.php">
                                <input type="hidden" name="order_id" value="<?= $current_order_id ?>">
                                <select name="status" class="form-select mb-3">
                                    <option value="pending">Chờ xử lý</option>
                                    <option value="processing">Đang thực hiện</option>
                                    <option value="completed">Đã hoàn thành</option>
                                    <option value="cancelled">Hủy đơn</option>
                                </select>
                                <button type="submit" name="update_status" class="btn btn-success w-100 fw-bold">Cập Nhật</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <p class="text-muted text-center py-5">Chọn một đơn hàng để xem chi tiết.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>