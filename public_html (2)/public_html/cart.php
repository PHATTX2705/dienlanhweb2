<?php
session_start();
require_once 'config.php';

// Khởi tạo giỏ hàng nếu chưa có
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Xử lý Thêm vào giỏ hàng
if (isset($_GET['action']) && $_GET['action'] == 'add' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]++; // Tăng số lượng nếu đã có
    } else {
        $_SESSION['cart'][$id] = 1; // Thêm mới với số lượng 1
    }
    header('Location: cart.php');
    exit;
}

// Xử lý Xóa khỏi giỏ hàng
if (isset($_GET['action']) && $_GET['action'] == 'remove' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    unset($_SESSION['cart'][$id]);
    header('Location: cart.php');
    exit;
}

// Xử lý Cập nhật số lượng
if (isset($_POST['update_cart'])) {
    if (isset($_POST['qty'])) {
        foreach ($_POST['qty'] as $id => $quantity) {
            if ($quantity <= 0) {
                unset($_SESSION['cart'][$id]);
            } else {
                $_SESSION['cart'][$id] = (int)$quantity;
            }
        }
    }
    header('Location: cart.php');
    exit;
}

// Lấy thông tin chi tiết các sản phẩm trong giỏ từ Database
$cart_items = [];
$total_price = 0;
if (!empty($_SESSION['cart'])) {
    // Tạo chuỗi ?,?,? để query an toàn
    $ids = implode(',', array_fill(0, count($_SESSION['cart']), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($ids)");
    $stmt->execute(array_keys($_SESSION['cart']));
    $products = $stmt->fetchAll();

    foreach ($products as $p) {
        $qty = $_SESSION['cart'][$p['id']];
        $subtotal = $p['price'] * $qty;
        $total_price += $subtotal;
        $p['qty'] = $qty;
        $p['subtotal'] = $subtotal;
        $cart_items[] = $p;
    }
}

$cart_count = 0;
foreach ($_SESSION['cart'] as $q) $cart_count += $q;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giỏ Hàng – Điện Lạnh Vĩnh Long</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary:#0a3d8f; --primary-light:#1557cc;
            --accent:#f77f00; --dark:#0d1b2a;
            --text:#2d3748; --muted:#718096;
            --bg:#f7f9fc; --border:#e2e8f0;
        }
        body { font-family:'Be Vietnam Pro',sans-serif; background:var(--bg); color:var(--text); }

        /* Navbar */
        .site-nav { background:#fff; box-shadow:0 2px 12px rgba(10,61,143,.1); padding:0; }
        .nav-inner { display:flex;align-items:center;justify-content:space-between;padding:13px 0; }
        .brand { display:flex;align-items:center;gap:10px;text-decoration:none; }
        .brand-ico { width:42px;height:42px;background:linear-gradient(135deg,var(--primary),var(--primary-light));border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:19px; }
        .brand-txt .t { font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;font-weight:500; }
        .brand-txt .b { font-size:16px;font-weight:900;color:var(--primary);line-height:1.1; }
        .btn-back { display:flex;align-items:center;gap:8px;padding:8px 16px;border-radius:9px;background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:600;font-size:13.5px;text-decoration:none;transition:.2s; }
        .btn-back:hover { background:var(--primary);color:#fff;border-color:var(--primary); }

        /* Page layout */
        .page-header { background:linear-gradient(135deg,var(--primary) 0%,var(--primary-light) 100%); color:#fff; padding:32px 0; margin-bottom:32px; }
        .page-header h1 { font-size:26px;font-weight:800;margin:0; }
        .breadcrumb-text { font-size:13px;opacity:.7;margin-top:4px; }

        /* Cart card */
        .cart-card { background:#fff;border-radius:16px;border:1px solid var(--border);overflow:hidden;box-shadow:0 4px 16px rgba(10,61,143,.06); }
        .cart-card-header { padding:16px 20px;background:var(--bg);border-bottom:1px solid var(--border);font-weight:700;font-size:14px;color:var(--dark);display:flex;align-items:center;gap:8px; }

        /* Table */
        .cart-table th { font-size:12.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);padding:12px 16px;background:var(--bg);border-bottom:1px solid var(--border); }
        .cart-table td { padding:14px 16px;vertical-align:middle;border-bottom:1px solid var(--border); }
        .cart-table tr:last-child td { border-bottom:none; }
        .item-img { width:60px;height:60px;object-fit:cover;border-radius:9px;border:1px solid var(--border); }
        .item-name { font-weight:700;color:var(--dark);font-size:14px; }
        .item-type { font-size:11.5px;color:var(--muted);margin-top:3px; }
        .qty-input { width:70px;border:1px solid var(--border);border-radius:8px;padding:6px 10px;text-align:center;font-size:14px;font-weight:600;color:var(--dark); }
        .qty-input:focus { outline:none;border-color:var(--primary); }
        .price-cell { font-size:13.5px;color:var(--muted); }
        .subtotal-cell { font-size:15px;font-weight:800;color:#c53030; }
        .btn-remove { background:#fff;border:1px solid #fecdd3;color:#e53e3e;border-radius:8px;width:34px;height:34px;display:flex;align-items:center;justify-content:center;text-decoration:none;transition:.2s;font-size:13px; }
        .btn-remove:hover { background:#e53e3e;color:#fff;border-color:#e53e3e; }

        /* Footer bar */
        .cart-footer { padding:18px 20px;background:var(--bg);border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px; }
        .btn-update { background:#fff;border:1px solid var(--border);color:var(--text);padding:9px 18px;border-radius:9px;font-size:13.5px;font-weight:600;cursor:pointer;transition:.2s; }
        .btn-update:hover { border-color:var(--primary);color:var(--primary); }
        .total-wrap { font-size:15px;font-weight:700;color:var(--dark); }
        .total-amount { font-size:22px;font-weight:900;color:#c53030; }

        /* Summary card */
        .summary-card { background:#fff;border-radius:16px;border:1px solid var(--border);overflow:hidden;box-shadow:0 4px 16px rgba(10,61,143,.06); }
        .summary-card-header { padding:16px 20px;background:linear-gradient(135deg,var(--primary),var(--primary-light));color:#fff;font-weight:800;font-size:15px; }
        .summary-card-body { padding:20px; }
        .summary-row { display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border);font-size:14px; }
        .summary-row:last-child { border:none;font-size:16px;font-weight:800; }
        .summary-row .lbl { color:var(--muted); }
        .summary-row.total .lbl { color:var(--dark); }
        .summary-row.total .val { color:#c53030;font-size:20px; }
        .btn-checkout { display:block;width:100%;padding:14px;background:linear-gradient(135deg,#2d8a4e,#3da563);color:#fff;border:none;border-radius:11px;font-weight:800;font-size:15px;cursor:pointer;transition:.2s;text-decoration:none;text-align:center; }
        .btn-checkout:hover { background:linear-gradient(135deg,#256b3e,#2d8a4e);color:#fff;transform:translateY(-2px); }
        .commit-list { list-style:none;padding:0;margin:16px 0 0; }
        .commit-list li { display:flex;align-items:center;gap:8px;font-size:13px;color:var(--muted);margin-bottom:8px; }
        .commit-list li i { color:#3da563;width:16px; }

        /* Empty */
        .empty-state { text-align:center;padding:60px 20px; }
        .empty-icon { width:100px;height:100px;background:var(--bg);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:40px;color:var(--border);margin:0 auto 20px; }
        .btn-shop { display:inline-flex;align-items:center;gap:8px;background:var(--primary);color:#fff;padding:12px 24px;border-radius:11px;font-weight:700;text-decoration:none;font-size:14px;transition:.2s;margin-top:16px; }
        .btn-shop:hover { background:var(--primary-light);color:#fff; }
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
            <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Tiếp tục xem hàng</a>
        </div>
    </div>
</nav>

<!-- PAGE HEADER -->
<div class="page-header">
    <div class="container">
        <h1><i class="fas fa-shopping-cart me-3"></i>Giỏ Hàng Của Bạn</h1>
        <div class="breadcrumb-text">
            <a href="index.php" style="color:rgba(255,255,255,.7);text-decoration:none;">Trang chủ</a>
            <span style="margin:0 8px;opacity:.5;">/</span>
            <span>Giỏ hàng</span>
        </div>
    </div>
</div>

<div class="container pb-5">
    <?php if (empty($cart_items)): ?>
        <!-- GIỎ TRỐNG -->
        <div class="cart-card">
            <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-cart-shopping"></i></div>
                <h4 style="font-weight:800;color:var(--dark);margin-bottom:8px;">Giỏ hàng đang trống!</h4>
                <p style="color:var(--muted);margin:0;">Quay lại trang chủ để chọn dịch vụ hoặc sản phẩm bạn cần.</p>
                <a href="index.php" class="btn-shop"><i class="fas fa-home"></i>Quay lại Trang Chủ</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4 align-items-start">

            <!-- CART TABLE -->
            <div class="col-lg-8">
                <div class="cart-card">
                    <div class="cart-card-header">
                        <i class="fas fa-list-check" style="color:var(--primary);"></i>
                        Danh sách dịch vụ / sản phẩm (<?= $cart_count ?> mục)
                    </div>
                    <form method="POST" action="cart.php">
                        <div class="table-responsive">
                            <table class="cart-table w-100">
                                <thead>
                                    <tr>
                                        <th colspan="2">Sản phẩm / Dịch vụ</th>
                                        <th class="text-center">Đơn giá</th>
                                        <th class="text-center">Số lượng</th>
                                        <th class="text-center">Thành tiền</th>
                                        <th class="text-center"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cart_items as $item): ?>
                                    <tr>
                                        <td style="width:72px;">
                                            <?php $img = $item['image'] ? 'assets/images/'.$item['image'] : 'https://via.placeholder.com/60?text=SP'; ?>
                                            <img src="<?= $img ?>" class="item-img" alt="<?= htmlspecialchars($item['name']) ?>">
                                        </td>
                                        <td>
                                            <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                                            <div class="item-type">
                                                <?php if($item['type'] == 'service'): ?>
                                                    <span style="color:var(--primary);font-weight:600;"><i class="fas fa-tools me-1"></i>Dịch vụ</span>
                                                <?php else: ?>
                                                    <span style="color:var(--accent);font-weight:600;"><i class="fas fa-tag me-1"></i>Sản phẩm</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="text-center price-cell"><?= number_format($item['price'],0,',','.') ?>đ</td>
                                        <td class="text-center">
                                            <input type="number" name="qty[<?= $item['id'] ?>]" value="<?= $item['qty'] ?>" min="1" class="qty-input">
                                        </td>
                                        <td class="text-center subtotal-cell"><?= number_format($item['subtotal'],0,',','.') ?>đ</td>
                                        <td class="text-center">
                                            <a href="cart.php?action=remove&id=<?= $item['id'] ?>" class="btn-remove" title="Xóa"><i class="fas fa-trash-alt"></i></a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="cart-footer">
                            <button type="submit" name="update_cart" class="btn-update">
                                <i class="fas fa-rotate me-2"></i>Cập nhật giỏ hàng
                            </button>
                            <div class="total-wrap text-end">
                                <div style="font-size:13px;color:var(--muted);margin-bottom:2px;">Tổng cộng:</div>
                                <div class="total-amount"><?= number_format($total_price,0,',','.') ?> VNĐ</div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ORDER SUMMARY -->
            <div class="col-lg-4">
                <div class="summary-card">
                    <div class="summary-card-header">
                        <i class="fas fa-receipt me-2"></i>Tóm tắt đơn hàng
                    </div>
                    <div class="summary-card-body">
                        <?php foreach ($cart_items as $item): ?>
                        <div class="summary-row">
                            <span class="lbl"><?= htmlspecialchars(mb_substr($item['name'],0,30)) ?><?= mb_strlen($item['name'])>30?'...':'' ?> &times;<?= $item['qty'] ?></span>
                            <span><?= number_format($item['subtotal'],0,',','.') ?>đ</span>
                        </div>
                        <?php endforeach; ?>
                        <div class="summary-row" style="margin-top:4px;">
                            <span class="lbl">Phí khảo sát</span>
                            <span style="color:#2d8a4e;font-weight:700;">Miễn phí</span>
                        </div>
                        <div class="summary-row total">
                            <span class="lbl">Tổng cộng</span>
                            <span class="val"><?= number_format($total_price,0,',','.') ?>đ</span>
                        </div>
                        <a href="checkout.php" class="btn-checkout mt-3">
                            <i class="fas fa-circle-check me-2"></i>TIẾN HÀNH THANH TOÁN
                        </a>
                        <ul class="commit-list">
                            <li><i class="fas fa-check-circle"></i>Có mặt sau 30 phút gọi</li>
                            <li><i class="fas fa-check-circle"></i>Kiểm tra & báo giá miễn phí</li>
                            <li><i class="fas fa-check-circle"></i>Thanh toán sau khi hoàn thành</li>
                            <li><i class="fas fa-check-circle"></i>Bảo hành dài hạn</li>
                        </ul>
                    </div>
                </div>
            </div>

        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>