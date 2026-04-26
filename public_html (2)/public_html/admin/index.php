<?php
session_start();
// Kiểm tra nếu chưa đăng nhập thì đẩy về trang login
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bảng Điều Khiển Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .dashboard-card {
            transition: 0.3s;
            border-radius: 10px;
            text-decoration: none;
            color: inherit;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
        }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="fas fa-cogs"></i> HỆ THỐNG QUẢN TRỊ
        </a>
        <div class="d-flex">
            <span class="navbar-text me-3 text-white">
                Xin chào, Admin!
            </span>
            <a href="logout.php" class="btn btn-sm btn-danger"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
        </div>
    </div>
</nav>

<div class="container mt-5">
    <h3 class="mb-4 text-secondary border-bottom pb-2">Bảng điều khiển trung tâm</h3>
    
<div class="row g-4">
    <div class="col-md-4">
        <a href="order.php" class="card dashboard-card bg-white shadow-sm border-0 h-100">
            <div class="card-body text-center p-4">
                <i class="fas fa-file-invoice-dollar fa-3x text-warning mb-3"></i>
                <h5 class="card-title fw-bold">ĐƠN HÀNG & LỊCH HẸN</h5>
                <p class="text-muted small">Xem yêu cầu dịch vụ và đơn mua máy của khách.</p>
            </div>
        </a>
    </div>

    <div class="col-md-4">
        <a href="category.php" class="card dashboard-card bg-white shadow-sm border-0 h-100">
            <div class="card-body text-center p-4">
                <i class="fas fa-folder-open fa-3x text-primary mb-3"></i>
                <h5 class="card-title fw-bold">DANH MỤC</h5>
                <p class="text-muted small">Quản lý các nhóm hàng.</p>
            </div>
        </a>
    </div>

    <div class="col-md-4">
        <a href="product.php" class="card dashboard-card bg-white shadow-sm border-0 h-100">
            <div class="card-body text-center p-4">
                <i class="fas fa-box-open fa-3x text-success mb-3"></i>
                <h5 class="card-title fw-bold">SẢN PHẨM & DỊCH VỤ</h5>
                <p class="text-muted small">Thêm mới máy lạnh hoặc gói sửa chữa.</p>
            </div>
        </a>
    </div>
</div>
    
    <div class="text-center mt-5">
        <a href="../index.php" target="_blank" class="btn btn-outline-secondary">
            <i class="fas fa-external-link-alt"></i> Xem trang chủ website
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>