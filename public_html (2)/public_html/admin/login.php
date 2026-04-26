<?php
session_start();
require_once '../config.php'; // Kết nối Database

$error = '';

// Nếu đã đăng nhập thì vào thẳng Bảng điều khiển
if (isset($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = trim($_POST['username']);
    $pass = $_POST['password'];

    // Truy vấn tìm User trong Database
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$user]);
    $admin_account = $stmt->fetch();

    // SỬ DỤNG md5() ĐỂ KHỚP VỚI THAO TÁC TRÊN PHPMYADMIN CỦA BẠN
    if ($admin_account && md5($pass) === $admin_account['password']) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $admin_account['username'];
        header('Location: index.php'); 
        exit;
    } else {
        $error = 'Tài khoản hoặc mật khẩu không chính xác!';
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập Quản Trị - Bảo Mật</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #212529; height: 100vh; display: flex; align-items: center; }
        .login-card { border: none; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); overflow: hidden;}
        .login-header { background: linear-gradient(135deg, #0d6efd, #0043a8); color: white; text-align: center; padding: 30px 20px; }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card login-card bg-light">
                <div class="login-header">
                    <i class="fas fa-shield-alt fa-3x mb-3 text-warning"></i>
                    <h4 class="mb-0 fw-bold">ĐĂNG NHẬP HỆ THỐNG</h4>
                </div>
                <div class="card-body p-4">
                    <?php if($error): ?> 
                        <div class="alert alert-danger text-center"><i class="fas fa-lock"></i> <?= $error ?></div> 
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-secondary">Tài khoản</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fas fa-user text-primary"></i></span>
                                <input type="text" name="username" class="form-control" required autofocus>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold text-secondary">Mật khẩu</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fas fa-key text-primary"></i></span>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2 shadow-sm">
                            <i class="fas fa-sign-in-alt me-2"></i> TRUY CẬP HỆ THỐNG
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>