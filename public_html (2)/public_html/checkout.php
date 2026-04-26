<?php
session_start();
require_once 'config.php';

// Khai báo sử dụng PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Nhúng các file cốt lõi của PHPMailer vào
require 'libs/src/Exception.php';
require 'libs/src/PHPMailer.php';
require 'libs/src/SMTP.php';

if (empty($_SESSION['cart'])) {
    header('Location: index.php');
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    $name = $_POST['customer_name'];
    $phone = $_POST['customer_phone'];
    $address = $_POST['customer_address'];
    $payment_method = $_POST['payment_method'];
    
    $ids = implode(',', array_fill(0, count($_SESSION['cart']), '?'));
    $stmt = $pdo->prepare("SELECT id, name, price FROM products WHERE id IN ($ids)");
    $stmt->execute(array_keys($_SESSION['cart']));
    $products = $stmt->fetchAll();
    
    $total_amount = 0;
    $chi_tiet_don = ""; // Tạo chuỗi để ghi vào nội dung Email
    
    foreach ($products as $p) {
        $qty = $_SESSION['cart'][$p['id']];
        $total_amount += $p['price'] * $qty;
        $chi_tiet_don .= "- " . $p['name'] . " (x" . $qty . ")<br>";
    }

    try {
        $pdo->beginTransaction();

        $stmt_order = $pdo->prepare("INSERT INTO orders (customer_name, customer_phone, customer_address, total_amount, payment_method) VALUES (?, ?, ?, ?, ?)");
        $stmt_order->execute([$name, $phone, $address, $total_amount, $payment_method]);
        $order_id = $pdo->lastInsertId(); 

        $stmt_item = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        foreach ($products as $p) {
            $qty = $_SESSION['cart'][$p['id']];
            $stmt_item->execute([$order_id, $p['id'], $qty, $p['price']]);
        }

        $pdo->commit(); 
        unset($_SESSION['cart']);
        $message = 'success';

        // ==========================================
        // BẮT ĐẦU QUÁ TRÌNH GỬI EMAIL THÔNG BÁO TỰ ĐỘNG
        // ==========================================
        $mail = new PHPMailer(true);
        try {
            $mail->CharSet = 'UTF-8';
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            
            // --- CẤU HÌNH EMAIL CỦA BẠN TẠI ĐÂY ---
            $mail->Username   = 'ntphat12.11lvl@gmail.com'; // Điền Gmail của bạn
            $mail->Password   = 'pmrgdrzcnmkkrqhw';        // Mật khẩu ứng dụng viết liền không dấu cách
            
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = 465;

            // Thông tin người gửi (Là chính hệ thống web của bạn)
            $mail->setFrom('email_cua_ban@gmail.com', 'Hệ Thống Điện Lạnh Vĩnh Long');
            
            // Thông tin người nhận (Bắn thông báo về chính mail của bạn)
            $mail->addAddress('ntphat12.11lvl@gmail.com', 'Admin Điện Lạnh'); 

            // Nội dung Email
            $mail->isHTML(true);
            $mail->Subject = '🚨 CÓ ĐƠN ĐẶT LỊCH MỚI! - Đơn #' . $order_id;
            $mail->Body    = "
                <h3>Bạn vừa nhận được một yêu cầu đặt lịch/đơn hàng mới:</h3>
                <p><b>Khách hàng:</b> $name</p>
                <p><b>Số điện thoại:</b> <span style='color:red; font-size:18px;'>$phone</span></p>
                <p><b>Địa chỉ:</b> $address</p>
                <p><b>Phương thức thanh toán:</b> $payment_method</p>
                <hr>
                <p><b>Dịch vụ / Sản phẩm khách chọn:</b></p>
                <p>$chi_tiet_don</p>
                <h4 style='color:blue;'>Tổng tiền: " . number_format($total_amount, 0, ',', '.') . " VNĐ</h4>
                <p><i>Hãy liên hệ với khách hàng sớm nhất có thể nhé!</i></p>
            ";

            $mail->send(); // Thực thi gửi mail
        } catch (Exception $e) {
            // Lỗi mail thì đơn hàng vẫn được lưu bình thường, không làm gián đoạn khách
            error_log("Lỗi gửi email: {$mail->ErrorInfo}");
        }
        // ==========================================

    } catch (Exception $e) {
        $pdo->rollBack();
        $message = 'error';
    }
}

// Lấy sản phẩm trong giỏ để hiển thị tóm tắt (chỉ khi chưa đặt hàng)
$preview_items = [];
$preview_total = 0;
if ($message == '' && !empty($_SESSION['cart'])) {
    $ids2 = implode(',', array_fill(0, count($_SESSION['cart']), '?'));
    $stmt2 = $pdo->prepare("SELECT id, name, price, type FROM products WHERE id IN ($ids2)");
    $stmt2->execute(array_keys($_SESSION['cart']));
    $pr = $stmt2->fetchAll();
    foreach ($pr as $item) {
        $q = $_SESSION['cart'][$item['id']];
        $item['qty'] = $q;
        $item['sub'] = $item['price'] * $q;
        $preview_total += $item['sub'];
        $preview_items[] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh Toán – Điện Lạnh Vĩnh Long</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary:#0a3d8f; --primary-light:#1557cc;
            --accent:#f77f00; --dark:#0d1b2a;
            --text:#2d3748; --muted:#718096;
            --bg:#f7f9fc; --border:#e2e8f0;
        }
        body { font-family:'Be Vietnam Pro',sans-serif; background:var(--bg); color:var(--text); }
        .site-nav { background:#fff; box-shadow:0 2px 12px rgba(10,61,143,.1); }
        .nav-inner { display:flex;align-items:center;justify-content:space-between;padding:13px 0; }
        .brand { display:flex;align-items:center;gap:10px;text-decoration:none; }
        .brand-ico { width:42px;height:42px;background:linear-gradient(135deg,var(--primary),var(--primary-light));border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:19px; }
        .brand-txt .t { font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;font-weight:500; }
        .brand-txt .b { font-size:16px;font-weight:900;color:var(--primary);line-height:1.1; }

        .page-header { background:linear-gradient(135deg,var(--primary) 0%,var(--primary-light) 100%);color:#fff;padding:30px 0;margin-bottom:32px; }
        .page-header h1 { font-size:24px;font-weight:800;margin:0; }

        /* Steps indicator */
        .steps { display:flex;align-items:center;gap:0;margin-top:14px; }
        .step-item { display:flex;align-items:center;gap:6px;font-size:13px; }
        .step-dot { width:24px;height:24px;border-radius:50%;background:rgba(255,255,255,.25);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700; }
        .step-dot.active { background:#fff;color:var(--primary); }
        .step-line { width:32px;height:2px;background:rgba(255,255,255,.25);margin:0 4px; }

        /* Form card */
        .form-card { background:#fff;border-radius:16px;border:1px solid var(--border);overflow:hidden;box-shadow:0 4px 16px rgba(10,61,143,.06); }
        .form-card-header { padding:16px 22px;background:var(--bg);border-bottom:1px solid var(--border);font-weight:700;font-size:14px;color:var(--dark);display:flex;align-items:center;gap:8px; }
        .form-card-body { padding:24px; }
        .form-label { font-weight:700;font-size:13.5px;color:var(--dark);margin-bottom:6px; }
        .form-control, .form-select {
            border:1.5px solid var(--border);border-radius:10px;padding:11px 14px;font-family:'Be Vietnam Pro',sans-serif;font-size:14px;
            transition:border-color .2s,box-shadow .2s;
        }
        .form-control:focus, .form-select:focus { border-color:var(--primary);box-shadow:0 0 0 3px rgba(10,61,143,.1);outline:none; }

        /* Payment options */
        .pay-option { border:2px solid var(--border);border-radius:11px;padding:14px 16px;cursor:pointer;transition:.2s;display:flex;align-items:center;gap:12px; }
        .pay-option:hover { border-color:var(--primary-light); }
        .pay-option input[type="radio"] { display:none; }
        .pay-option.selected { border-color:var(--primary);background:rgba(10,61,143,.04); }
        .pay-ico { width:40px;height:40px;border-radius:9px;background:var(--bg);display:flex;align-items:center;justify-content:center;font-size:18px;color:var(--primary); }
        .pay-name { font-weight:700;font-size:14px;color:var(--dark); }
        .pay-desc { font-size:12px;color:var(--muted); }

        /* Submit button */
        .btn-confirm { display:block;width:100%;padding:15px;background:linear-gradient(135deg,#2d8a4e,#3da563);color:#fff;border:none;border-radius:12px;font-weight:800;font-size:16px;cursor:pointer;transition:.2s;font-family:'Be Vietnam Pro',sans-serif; }
        .btn-confirm:hover { background:linear-gradient(135deg,#256b3e,#2d8a4e);transform:translateY(-2px); }

        /* Order summary sidebar */
        .summary-card { background:#fff;border-radius:16px;border:1px solid var(--border);overflow:hidden;box-shadow:0 4px 16px rgba(10,61,143,.06); }
        .summary-card-header { padding:16px 20px;background:linear-gradient(135deg,var(--dark),#1a2d4a);color:#fff;font-weight:800;font-size:15px; }
        .summary-card-body { padding:20px; }
        .s-item { display:flex;justify-content:space-between;align-items:flex-start;padding:10px 0;border-bottom:1px solid var(--border);font-size:13.5px;gap:10px; }
        .s-item:last-child { border:none; }
        .s-item .name { color:var(--dark);font-weight:600;flex:1;line-height:1.4; }
        .s-item .qty { color:var(--muted);font-size:12px; }
        .s-item .price { color:var(--dark);font-weight:700;white-space:nowrap; }
        .s-total { display:flex;justify-content:space-between;align-items:center;padding:14px 0 0;font-size:15px;font-weight:800;color:var(--dark); }
        .s-total .amt { font-size:20px;color:#c53030; }
        .commit-box { background:var(--bg);border-radius:11px;padding:16px;margin-top:16px; }
        .commit-box h6 { font-size:13px;font-weight:700;color:var(--primary);margin-bottom:10px; }
        .commit-item { display:flex;align-items:center;gap:8px;font-size:13px;color:var(--muted);margin-bottom:7px; }
        .commit-item i { color:#3da563;width:14px; }

        /* Success page */
        .success-card { text-align:center;background:#fff;border-radius:20px;padding:60px 40px;box-shadow:0 8px 32px rgba(10,61,143,.1);max-width:520px;margin:0 auto; }
        .success-icon { width:110px;height:110px;background:linear-gradient(135deg,#2d8a4e,#3da563);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 24px;font-size:48px;color:#fff; }
        .btn-home { display:inline-flex;align-items:center;gap:8px;background:var(--primary);color:#fff;padding:13px 28px;border-radius:11px;font-weight:700;text-decoration:none;margin-top:20px;font-size:15px;transition:.2s; }
        .btn-home:hover { background:var(--primary-light);color:#fff; }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="site-nav">
    <div class="container">
        <div class="nav-inner">
            <a href="index.php" class="brand">
                <div class="brand-ico"><i class="fas fa-snowflake"></i></div>
                <div class="brand-txt">
                    <div class="t">Trung tâm kỹ thuật</div>
                    <div class="b">ĐIỆN LẠNH VĨNH LONG</div>
                </div>
            </a>
            <a href="cart.php" style="color:var(--muted);text-decoration:none;font-size:13.5px;font-weight:600;">
                <i class="fas fa-arrow-left me-2"></i>Quay lại giỏ hàng
            </a>
        </div>
    </div>
</nav>

<!-- PAGE HEADER -->
<div class="page-header">
    <div class="container">
        <h1><i class="fas fa-clipboard-check me-3"></i>Xác Nhận Đặt Hàng</h1>
        <div class="steps">
            <div class="step-item"><div class="step-dot">1</div><span style="opacity:.7;">Giỏ hàng</span></div>
            <div class="step-line"></div>
            <div class="step-item"><div class="step-dot active">2</div><span>Thông tin & Thanh toán</span></div>
            <div class="step-line"></div>
            <div class="step-item"><div class="step-dot">3</div><span style="opacity:.7;">Hoàn thành</span></div>
        </div>
    </div>
</div>

<div class="container pb-5">

    <?php if ($message == 'success'): ?>
        <!-- SUCCESS STATE -->
        <div class="success-card">
            <div class="success-icon"><i class="fas fa-check"></i></div>
            <h2 style="font-weight:900;color:#2d8a4e;margin-bottom:10px;">Đặt Lịch Thành Công!</h2>
            <p style="color:var(--muted);font-size:15px;line-height:1.7;margin:0;">Cảm ơn bạn đã tin tưởng Điện Lạnh Vĩnh Long. Chúng tôi sẽ liên hệ qua số điện thoại của bạn trong thời gian sớm nhất để xác nhận lịch hẹn.</p>
            <div style="background:#f0fff4;border:1px solid #c6f6d5;border-radius:11px;padding:14px;margin:20px 0;font-size:13.5px;color:#2d8a4e;">
                <i class="fas fa-bell me-2"></i>Thông báo đã được gửi tới email của quản trị viên để xử lý ngay.
            </div>
            <a href="index.php" class="btn-home"><i class="fas fa-home"></i>Quay Lại Trang Chủ</a>
        </div>

    <?php elseif ($message == 'error'): ?>
        <div class="alert alert-danger" style="border-radius:12px;">
            <i class="fas fa-triangle-exclamation me-2"></i>
            Có lỗi xảy ra trong quá trình xử lý đơn hàng. Vui lòng thử lại hoặc gọi hotline: <strong>0909.XXX.XXX</strong>
        </div>

    <?php else: ?>
        <div class="row g-4 align-items-start">

            <!-- FORM -->
            <div class="col-lg-7">
                <div class="form-card">
                    <div class="form-card-header">
                        <i class="fas fa-user-circle" style="color:var(--primary);font-size:18px;"></i>
                        Thông tin khách hàng
                    </div>
                    <div class="form-card-body">
                        <form method="POST" action="checkout.php">
                            <div class="mb-4">
                                <label class="form-label">Họ và Tên đầy đủ <span style="color:#e53e3e;">*</span></label>
                                <input type="text" name="customer_name" class="form-control" required placeholder="Ví dụ: Nguyễn Văn A">
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Số điện thoại liên hệ <span style="color:#e53e3e;">*</span></label>
                                <input type="tel" name="customer_phone" class="form-control" required placeholder="VD: 0909xxxxxx">
                                <div style="font-size:12.5px;color:var(--muted);margin-top:5px;"><i class="fas fa-info-circle me-1"></i>KTV sẽ gọi lại số này để xác nhận lịch hẹn</div>
                            </div>
                            <div class="mb-5">
                                <label class="form-label">Địa chỉ tới sửa / Giao hàng <span style="color:#e53e3e;">*</span></label>
                                <textarea name="customer_address" class="form-control" rows="3" required placeholder="Số nhà, Tên đường, Phường/Xã, Quận/Huyện..."></textarea>
                            </div>

                            <div class="form-card-header" style="margin:-24px -24px 20px;padding:16px 22px;border-radius:0;border-top:1px solid var(--border);">
                                <i class="fas fa-credit-card" style="color:var(--primary);font-size:18px;"></i>
                                Phương thức thanh toán
                            </div>

                            <div class="d-flex flex-column gap-3 mb-4">
                                <label class="pay-option selected" id="pay-cod" onclick="selectPay('COD')">
                                    <input type="radio" name="payment_method" value="COD" checked id="radio-cod">
                                    <div class="pay-ico"><i class="fas fa-money-bill-wave"></i></div>
                                    <div>
                                        <div class="pay-name">Tiền mặt khi hoàn thành (COD)</div>
                                        <div class="pay-desc">Thanh toán trực tiếp sau khi KTV hoàn thành công việc</div>
                                    </div>
                                    <i class="fas fa-circle-check ms-auto" style="color:var(--primary);font-size:18px;" id="check-cod"></i>
                                </label>
                                <label class="pay-option" id="pay-bank" onclick="selectPay('ChuyenKhoan')">
                                    <input type="radio" name="payment_method" value="ChuyenKhoan" id="radio-bank">
                                    <div class="pay-ico"><i class="fas fa-qrcode"></i></div>
                                    <div>
                                        <div class="pay-name">Chuyển khoản / Quét mã QR</div>
                                        <div class="pay-desc">Chuyển khoản ngân hàng hoặc quét mã VietQR</div>
                                    </div>
                                    <i class="fas fa-circle ms-auto" style="color:var(--border);font-size:18px;" id="check-bank"></i>
                                </label>
                            </div>

                            <button type="submit" name="place_order" class="btn-confirm">
                                <i class="fas fa-circle-check me-2"></i>XÁC NHẬN ĐẶT HÀNG
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ORDER SUMMARY SIDEBAR -->
            <div class="col-lg-5">
                <div class="summary-card">
                    <div class="summary-card-header">
                        <i class="fas fa-receipt me-2"></i>Tóm tắt đơn hàng
                    </div>
                    <div class="summary-card-body">
                        <?php foreach ($preview_items as $item): ?>
                        <div class="s-item">
                            <div>
                                <div class="name"><?= htmlspecialchars($item['name']) ?></div>
                                <div class="qty">
                                    <?= $item['type'] == 'service' ? '<i class="fas fa-tools me-1"></i>Dịch vụ' : '<i class="fas fa-tag me-1"></i>Sản phẩm' ?>
                                    &nbsp;×&nbsp;<?= $item['qty'] ?>
                                </div>
                            </div>
                            <div class="price"><?= number_format($item['sub'],0,',','.') ?>đ</div>
                        </div>
                        <?php endforeach; ?>
                        <div style="border-top:2px solid var(--border);margin-top:6px;"></div>
                        <div class="s-total">
                            <span>Tổng cộng</span>
                            <span class="amt"><?= number_format($preview_total,0,',','.') ?>đ</span>
                        </div>
                        <div class="commit-box">
                            <h6><i class="fas fa-shield-halved me-2"></i>Cam kết dịch vụ</h6>
                            <div class="commit-item"><i class="fas fa-check"></i>Có mặt nhanh chóng sau 30 phút</div>
                            <div class="commit-item"><i class="fas fa-check"></i>KTV chuyên nghiệp, tay nghề cao</div>
                            <div class="commit-item"><i class="fas fa-check"></i>Linh kiện thay thế chính hãng</div>
                            <div class="commit-item"><i class="fas fa-check"></i>Báo giá minh bạch trước khi làm</div>
                            <div class="commit-item"><i class="fas fa-check"></i>Bảo hành dài hạn sau sửa chữa</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function selectPay(val) {
    if (val === 'COD') {
        document.getElementById('radio-cod').checked = true;
        document.getElementById('pay-cod').classList.add('selected');
        document.getElementById('pay-bank').classList.remove('selected');
        document.getElementById('check-cod').className = 'fas fa-circle-check ms-auto';
        document.getElementById('check-cod').style.color = 'var(--primary)';
        document.getElementById('check-bank').className = 'fas fa-circle ms-auto';
        document.getElementById('check-bank').style.color = 'var(--border)';
    } else {
        document.getElementById('radio-bank').checked = true;
        document.getElementById('pay-bank').classList.add('selected');
        document.getElementById('pay-cod').classList.remove('selected');
        document.getElementById('check-bank').className = 'fas fa-circle-check ms-auto';
        document.getElementById('check-bank').style.color = 'var(--primary)';
        document.getElementById('check-cod').className = 'fas fa-circle ms-auto';
        document.getElementById('check-cod').style.color = 'var(--border)';
    }
}
</script>
</body>
</html>