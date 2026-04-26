<?php
session_start();
// Gọi file cấu hình kết nối Database
require_once 'config.php';

// Lấy danh sách Dịch Vụ
$stmt_services = $pdo->prepare("SELECT * FROM products WHERE type = 'service' ORDER BY id DESC LIMIT 8");
$stmt_services->execute();
$services = $stmt_services->fetchAll();

// Lấy danh sách Sản Phẩm 
$stmt_products = $pdo->prepare("SELECT * FROM products WHERE type = 'product' ORDER BY id DESC LIMIT 8");
$stmt_products->execute();
$products = $stmt_products->fetchAll();

// Đếm số lượng giỏ hàng
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) $cart_count += $qty;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sửa Điện Lạnh Vĩnh Long – Uy tín · Nhanh chóng · Giá hợp lý</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0a3d8f;
            --primary-light: #1557cc;
            --accent: #f77f00;
            --accent-light: #ffb347;
            --dark: #0d1b2a;
            --text: #2d3748;
            --muted: #718096;
            --bg: #f7f9fc;
            --white: #fff;
            --border: #e2e8f0;
            --radius: 12px;
            --radius-lg: 18px;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'Be Vietnam Pro', sans-serif; background: var(--bg); color: var(--text); margin: 0; }

        /* TOPBAR */
        .topbar { background: var(--dark); color: rgba(255,255,255,.7); font-size: 13px; padding: 7px 0; }
        .topbar a { color: rgba(255,255,255,.7); text-decoration: none; }
        .topbar a:hover, .topbar .hl { color: var(--accent-light); font-weight: 700; }

        /* NAVBAR */
        .site-nav { background: #fff; position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 16px rgba(10,61,143,.1); }
        .nav-wrap { display: flex; align-items: center; justify-content: space-between; padding: 13px 0; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; }
        .brand-ico { width: 44px; height: 44px; background: linear-gradient(135deg,var(--primary),var(--primary-light)); border-radius: 11px; display:flex;align-items:center;justify-content:center; color:#fff; font-size: 20px; }
        .brand-txt .t { font-size: 10px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; font-weight: 500; }
        .brand-txt .b { font-size: 17px; font-weight: 900; color: var(--primary); line-height: 1.1; }
        .nav-links-ul { list-style: none; margin: 0; padding: 0; display: flex; gap: 2px; }
        .nav-links-ul a { padding: 8px 13px; font-size: 13.5px; font-weight: 700; color: var(--text); text-decoration: none; border-radius: 8px; text-transform: uppercase; letter-spacing: .3px; transition: .2s; }
        .nav-links-ul a:hover { color: var(--primary); background: rgba(10,61,143,.06); }
        .btn-cart { display:flex;align-items:center;gap:8px; background:var(--primary); color:#fff; padding:9px 18px; border-radius:10px; font-weight:700; font-size:14px; text-decoration:none; transition:.2s; }
        .btn-cart:hover { background:var(--primary-light); color:#fff; }
        .cart-badge { background:var(--accent); color:#fff; font-size:11px; font-weight:800; width:20px; height:20px; border-radius:50%; display:inline-flex;align-items:center;justify-content:center; }
        .toggler { display:none; background:none; border:none; cursor:pointer; padding:6px; }
        .toggler span { display:block; width:24px; height:2px; background:var(--dark); margin:5px 0; border-radius:2px; transition:.3s; }
        @media(max-width:991px) { .nav-links-ul{display:none;} .toggler{display:block;} }
        .mob-menu { display:none; border-top:1px solid var(--border); }
        .mob-menu.open { display:block; }
        .mob-menu a { display:block; padding:11px 16px; font-weight:700; color:var(--text); text-decoration:none; font-size:15px; border-bottom:1px solid var(--border); }
        .mob-menu a:hover { color:var(--primary); background:var(--bg); }

        /* HERO */
        .hero { background: linear-gradient(135deg,#0a3d8f 0%,#0d52c0 55%,#0066cc 100%); color:#fff; padding:80px 0 70px; position:relative; overflow:hidden; }
        .hero::before { content:''; position:absolute;inset:0; background:url('https://images.unsplash.com/photo-1621905251189-08b45d6a269e?q=80&w=2069') center/cover; opacity:.07; }
        .hero-orb { position:absolute; border-radius:50%; background:rgba(255,255,255,.05); pointer-events:none; }
        .hero-orb.a { width:420px;height:420px;top:-120px;right:-80px; }
        .hero-orb.b { width:200px;height:200px;bottom:-60px;left:8%; }
        .hero-badge { display:inline-flex;align-items:center;gap:6px; background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.22); padding:5px 14px; border-radius:50px; font-size:13px; font-weight:500; margin-bottom:18px; }
        .hero h1 { font-size:clamp(26px,4.5vw,50px); font-weight:900; line-height:1.15; margin-bottom:15px; }
        .hero h1 .hl { color:var(--accent-light); }
        .hero .sub { font-size:15.5px; opacity:.85; margin-bottom:30px; max-width:490px; line-height:1.6; }
        .hero-btns { display:flex; gap:12px; flex-wrap:wrap; }
        .btn-primary-cta { background:var(--accent); color:#fff; padding:13px 26px; border-radius:11px; font-weight:700; font-size:15px; text-decoration:none; display:inline-flex;align-items:center;gap:8px; transition:.2s; box-shadow:0 4px 20px rgba(247,127,0,.4); }
        .btn-primary-cta:hover { background:#e07200; color:#fff; transform:translateY(-2px); }
        .btn-ghost-cta { background:rgba(255,255,255,.12); color:#fff; padding:13px 26px; border-radius:11px; font-weight:600; font-size:15px; text-decoration:none; display:inline-flex;align-items:center;gap:8px; border:1px solid rgba(255,255,255,.3); transition:.2s; }
        .btn-ghost-cta:hover { background:rgba(255,255,255,.22); color:#fff; }
        .hero-stats { display:flex; gap:36px; margin-top:36px; flex-wrap:wrap; }
        .hs { text-align:center; }
        .hs .n { font-size:28px; font-weight:900; color:var(--accent-light); display:block; }
        .hs .l { font-size:11.5px; opacity:.65; text-transform:uppercase; letter-spacing:.5px; font-weight:500; }
        .hero-float-card { background:rgba(255,255,255,.1); backdrop-filter:blur(14px); border:1px solid rgba(255,255,255,.2); border-radius:18px; padding:22px; animation:flt 3.5s ease-in-out infinite; }
        @keyframes flt { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-10px)} }
        .fc-lbl { font-size:12px; font-weight:700; opacity:.65; text-transform:uppercase; letter-spacing:1px; margin-bottom:10px; }
        .fc-item { display:flex;align-items:center;gap:12px; padding:10px 0; border-bottom:1px solid rgba(255,255,255,.1); }
        .fc-item:last-child { border:none; padding-bottom:0; }
        .fc-ico { width:40px;height:40px; background:var(--accent); border-radius:10px; display:flex;align-items:center;justify-content:center; font-size:16px; flex-shrink:0; }
        .fc-name { font-size:14px; font-weight:600; }
        .fc-sub { font-size:12px; opacity:.65; }

        /* SECTION LABELS */
        .sec-label { display:inline-block; background:rgba(10,61,143,.08); color:var(--primary); font-size:11.5px; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; padding:5px 14px; border-radius:50px; margin-bottom:10px; }
        .sec-title { font-size:clamp(20px,2.8vw,32px); font-weight:800; color:var(--dark); margin-bottom:8px; }
        .sec-sub { color:var(--muted); font-size:15px; max-width:540px; margin:0 auto; line-height:1.6; }

        /* FEATURES */
        .feat-card { background:var(--bg); border-radius:var(--radius-lg); padding:26px 22px; height:100%; border:1px solid var(--border); transition:.25s; position:relative; overflow:hidden; }
        .feat-card::after { content:''; position:absolute;top:0;left:0;right:0;height:3px; background:linear-gradient(90deg,var(--primary),var(--accent)); transform:scaleX(0); transform-origin:left; transition:.3s; }
        .feat-card:hover { transform:translateY(-5px); box-shadow:0 12px 32px rgba(10,61,143,.13); background:#fff; }
        .feat-card:hover::after { transform:scaleX(1); }
        .feat-ico { width:54px;height:54px; background:linear-gradient(135deg,var(--primary),var(--primary-light)); border-radius:14px; display:flex;align-items:center;justify-content:center; font-size:22px; color:#fff; margin-bottom:16px; }
        .feat-card h5 { font-size:15px; font-weight:700; margin-bottom:7px; color:var(--dark); }
        .feat-card p { font-size:13.5px; color:var(--muted); margin:0; line-height:1.6; }

        /* PRODUCT / SERVICE CARDS */
        .p-card { background:#fff; border-radius:var(--radius-lg); overflow:hidden; border:1px solid var(--border); transition:.25s; height:100%; display:flex;flex-direction:column; }
        .p-card:hover { transform:translateY(-6px); box-shadow:0 16px 44px rgba(10,61,143,.15); border-color:transparent; }
        .p-card-img { position:relative; overflow:hidden; background:#f0f4f8; }
        .p-card-img img { width:100%; height:196px; object-fit:cover; transition:.35s; }
        .p-card:hover .p-card-img img { transform:scale(1.06); }
        .p-card-img .type-tag { position:absolute;top:11px;left:11px; background:var(--primary); color:#fff; font-size:10.5px; font-weight:700; padding:4px 10px; border-radius:6px; text-transform:uppercase; letter-spacing:.5px; }
        .p-card-body { padding:18px; flex:1; display:flex;flex-direction:column; }
        .p-card-title { font-size:14.5px; font-weight:700; color:var(--dark); margin-bottom:6px; line-height:1.4; }
        .p-desc { font-size:12.5px; color:var(--muted); margin:0 0 4px; line-height:1.5; }
        .p-price { color:#c53030; font-size:16px; font-weight:800; margin-top:auto; padding-top:12px; }
        .p-price small { font-size:11.5px; color:var(--muted); font-weight:400; }
        .btn-order { display:block; width:100%; padding:10px; border-radius:9px; font-weight:700; font-size:13px; text-align:center; text-decoration:none; transition:.2s; margin-top:10px; border:none; cursor:pointer; }
        .btn-service { background:var(--primary); color:#fff; }
        .btn-service:hover { background:var(--primary-light); color:#fff; }
        .btn-product { background:var(--accent); color:#fff; }
        .btn-product:hover { background:#e07200; color:#fff; }

        /* CTA */
        .cta { background:linear-gradient(135deg,#0d1b2a 0%,#1a2d4a 100%); position:relative; overflow:hidden; }
        .cta::before { content:''; position:absolute;inset:0; background:radial-gradient(circle at 65% 50%,rgba(247,127,0,.18) 0%,transparent 60%); }

        /* PROCESS STEPS */
        .step-ico { width:80px;height:80px; border-radius:50%; display:flex;align-items:center;justify-content:center; font-size:28px; color:#fff; margin:0 auto 14px; box-shadow:0 8px 24px rgba(10,61,143,.3); }
        .step-card h6 { font-size:14px; font-weight:700; color:var(--dark); margin-bottom:5px; }
        .step-card p { font-size:12.5px; color:var(--muted); margin:0; }

        /* FOOTER */
        footer { background:var(--dark); color:rgba(255,255,255,.68); }
        footer h6 { color:#fff; font-weight:700; text-transform:uppercase; letter-spacing:.8px; font-size:11.5px; margin-bottom:14px; }
        footer ul { list-style:none; padding:0; margin:0; }
        footer ul li { margin-bottom:9px; font-size:13.5px; }
        footer a { color:rgba(255,255,255,.65); text-decoration:none; transition:.2s; }
        footer a:hover { color:var(--accent-light); }
        .foot-brand { display:flex;align-items:center;gap:10px; margin-bottom:14px; }
        .foot-ico { width:40px;height:40px; background:var(--accent); border-radius:10px; display:flex;align-items:center;justify-content:center; color:#fff; font-size:18px; }
        .foot-name { font-size:16px; font-weight:900; color:#fff; }
        .ci { display:flex;gap:10px;margin-bottom:11px;font-size:13.5px; }
        .ci-i { color:var(--accent-light); width:16px; flex-shrink:0; margin-top:3px; }
        .social-btn { width:36px;height:36px; background:rgba(255,255,255,.1); border-radius:8px; display:flex;align-items:center;justify-content:center; color:#fff; font-size:13px; text-decoration:none; transition:.2s; }
        .social-btn:hover { background:var(--accent); color:#fff; }

        /* CALL FLOAT */
        .call-float { position:fixed;bottom:22px;left:22px;z-index:9999; display:flex;align-items:center;gap:9px; background:#dc3545; color:#fff; padding:12px 20px; border-radius:50px; font-weight:700; font-size:14px; text-decoration:none; box-shadow:0 6px 24px rgba(220,53,69,.45); animation:pulse-btn 2s infinite; }
        .call-float:hover { color:#fff; background:#c82333; }
        @keyframes pulse-btn { 0%,100%{box-shadow:0 6px 24px rgba(220,53,69,.45),0 0 0 0 rgba(220,53,69,.4)} 50%{box-shadow:0 6px 24px rgba(220,53,69,.45),0 0 0 12px rgba(220,53,69,0)} }

        /* RESPONSIVE */
        @media(max-width:768px) { .hero{padding:55px 0 45px;} .hero-float-card{display:none;} }
    </style>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar d-none d-md-block">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex gap-4">
            <span><i class="fas fa-envelope me-2"></i>lienhe@dienlanhvinhlong.com</span>
            <span><i class="fas fa-clock me-2"></i>Làm việc: 7:00 – 20:00 (Cả T7 &amp; CN)</span>
        </div>
        <span><i class="fas fa-phone-alt me-2"></i>Hotline phản ánh: <a href="tel:0909xxxxxx" class="hl">0909.XXX.XXX</a></span>
    </div>
</div>

<!-- NAVBAR -->
<nav class="site-nav">
    <div class="container">
        <div class="nav-wrap">
            <a href="index.php" class="brand">
                <div class="brand-ico"><i class="fas fa-snowflake"></i></div>
                <div class="brand-txt">
                    <div class="t">Trung tâm kỹ thuật</div>
                    <div class="b">ĐIỆN LẠNH VĨNH LONG</div>
                </div>
            </a>
            <ul class="nav-links-ul">
                <li><a href="index.php">Trang Chủ</a></li>
                <li><a href="#dich-vu">Dịch Vụ</a></li>
                <li><a href="#san-pham">Sản Phẩm</a></li>
                <li><a href="#quy-trinh">Quy Trình</a></li>
                <li><a href="#lien-he">Liên Hệ</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <a href="cart.php" class="btn-cart">
                    <i class="fas fa-shopping-cart"></i>
                    Giỏ hàng
                    <span class="cart-badge"><?= $cart_count ?></span>
                </a>
                <button class="toggler" id="togBtn"><span></span><span></span><span></span></button>
            </div>
        </div>
        <div class="mob-menu" id="mobMenu">
            <a href="index.php">Trang Chủ</a>
            <a href="#dich-vu">Dịch Vụ</a>
            <a href="#san-pham">Sản Phẩm</a>
            <a href="#quy-trinh">Quy Trình</a>
            <a href="#lien-he">Liên Hệ</a>
        </div>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-orb a"></div>
    <div class="hero-orb b"></div>
    <div class="container position-relative">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <div class="hero-badge"><i class="fas fa-circle" style="font-size:8px;color:#7fff7f;"></i> Dịch vụ điện lạnh uy tín tại Vĩnh Long</div>
                <h1>Chuyên Gia <span class="hl">Sửa Chữa</span><br>Điện Lạnh Tận Nhà</h1>
                <p class="sub">Vệ sinh · Sửa chữa · Lắp đặt Máy lạnh, Máy giặt, Tủ lạnh. Có mặt trong 30 phút, bảo hành dài hạn, báo giá minh bạch.</p>
                <div class="hero-btns">
                    <a href="tel:0909xxxxxx" class="btn-primary-cta"><i class="fas fa-phone-volume"></i> GỌI NGAY: 0909.XXX.XXX</a>
                    <a href="#dich-vu" class="btn-ghost-cta"><i class="fas fa-list-check"></i> Xem bảng giá</a>
                </div>
                <div class="hero-stats">
                    <div class="hs"><span class="n">500+</span><span class="l">Khách hàng</span></div>
                    <div class="hs"><span class="n">7+</span><span class="l">Năm kinh nghiệm</span></div>
                    <div class="hs"><span class="n">30'</span><span class="l">Có mặt sau</span></div>
                    <div class="hs"><span class="n">12T</span><span class="l">Bảo hành</span></div>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="hero-float-card">
                    <div class="fc-lbl"><i class="fas fa-bolt me-1" style="color:var(--accent-light);"></i>Dịch vụ phổ biến nhất</div>
                    <div class="fc-item">
                        <div class="fc-ico"><i class="fas fa-wind"></i></div>
                        <div><div class="fc-name">Vệ sinh Máy lạnh</div><div class="fc-sub">Chỉ từ 150.000đ / bộ</div></div>
                    </div>
                    <div class="fc-item">
                        <div class="fc-ico"><i class="fas fa-tshirt"></i></div>
                        <div><div class="fc-name">Sửa Máy giặt</div><div class="fc-sub">Kiểm tra miễn phí tại nhà</div></div>
                    </div>
                    <div class="fc-item">
                        <div class="fc-ico"><i class="fas fa-snowflake"></i></div>
                        <div><div class="fc-name">Sửa Tủ lạnh</div><div class="fc-sub">Bảo hành linh kiện 12 tháng</div></div>
                    </div>
                    <div class="fc-item" style="padding-top:12px;border:none;">
                        <div style="background:rgba(255,255,255,.15);border-radius:9px;padding:9px 14px;font-size:13px;width:100%;text-align:center;">
                            <i class="fas fa-shield-halved me-2" style="color:var(--accent-light);"></i>Bảo đảm chất lượng 100%
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- VÌ SAO CHỌN CHÚNG TÔI -->
<section class="bg-white py-5">
    <div class="container py-3">
        <div class="text-center mb-5">
            <div class="sec-label">Tại sao chọn chúng tôi?</div>
            <h2 class="sec-title">Cam kết chất lượng hàng đầu</h2>
            <p class="sec-sub">Chúng tôi đặt sự hài lòng của khách hàng lên trên hết với phương châm uy tín – tận tâm – minh bạch.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="feat-card">
                    <div class="feat-ico"><i class="fas fa-stopwatch"></i></div>
                    <h5>Nhanh Chóng</h5>
                    <p>Có mặt sau 30 phút gọi. Xử lý triệt để sự cố trong ngày, không kéo dài.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feat-card">
                    <div class="feat-ico"><i class="fas fa-user-gear"></i></div>
                    <h5>Chuyên Nghiệp</h5>
                    <p>Kỹ thuật viên tay nghề cao, được đào tạo bài bản, kinh nghiệm thực chiến 7+ năm.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feat-card">
                    <div class="feat-ico"><i class="fas fa-file-invoice-dollar"></i></div>
                    <h5>Báo Giá Rõ Ràng</h5>
                    <p>Kiểm tra miễn phí tại nhà. Báo giá cụ thể theo khung quy định trước khi làm.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feat-card">
                    <div class="feat-ico"><i class="fas fa-shield-halved"></i></div>
                    <h5>Bảo Hành Dài Hạn</h5>
                    <p>Linh kiện chính hãng 100%. Dán tem bảo hành ngay sau khi sửa chữa hoàn thành.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- DỊCH VỤ -->
<section id="dich-vu" class="py-5" style="background:var(--bg);">
    <div class="container py-3">
        <div class="text-center mb-5">
            <div class="sec-label">Dịch vụ</div>
            <h2 class="sec-title">Dịch Vụ Nổi Bật</h2>
            <p class="sec-sub">Đặt lịch trực tuyến – Kỹ thuật viên đến tận nhà – Thanh toán sau khi hoàn thành.</p>
        </div>
        <div class="row g-4">
            <?php if (count($services) > 0): ?>
                <?php foreach ($services as $s): ?>
                    <div class="col-sm-6 col-lg-3">
                        <div class="p-card">
                            <div class="p-card-img">
                                <?php $img = $s['image'] ? 'assets/images/'.$s['image'] : 'https://via.placeholder.com/400x196/e2f0ff/0a3d8f?text=Dich+Vu'; ?>
                                <img src="<?= $img ?>" alt="<?= htmlspecialchars($s['name']) ?>">
                                <span class="type-tag"><i class="fas fa-tools me-1"></i>Dịch vụ</span>
                            </div>
                            <div class="p-card-body">
                                <div class="p-card-title"><?= htmlspecialchars($s['name']) ?></div>
                                <?php if(!empty($s['description'])): ?>
                                    <p class="p-desc"><?= htmlspecialchars(mb_substr($s['description'],0,75)) ?><?= mb_strlen($s['description'])>75?'...':'' ?></p>
                                <?php endif; ?>
                                <div class="p-price">Chỉ từ <?= number_format($s['price'],0,',','.') ?>đ <small>/lần</small></div>
                                <a href="cart.php?action=add&id=<?= $s['id'] ?>" class="btn-order btn-service">
                                    <i class="fas fa-calendar-check me-2"></i>ĐẶT LỊCH NGAY
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5 text-muted">
                    <i class="fas fa-tools fa-3x mb-3 d-block opacity-25"></i>Đang cập nhật dịch vụ...
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- CTA BANNER -->
<section class="cta py-5">
    <div class="container py-3 position-relative text-white text-center">
        <div class="sec-label" style="background:rgba(255,255,255,.12);color:var(--accent-light);">Liên hệ ngay hôm nay</div>
        <h2 style="font-size:clamp(20px,3.5vw,36px);font-weight:800;margin:12px 0 10px;">Máy lạnh không lạnh? Máy giặt kêu to bất thường?</h2>
        <p style="opacity:.8;font-size:15px;margin-bottom:26px;">Đừng để sự cố kéo dài – chuyên gia của chúng tôi sẵn sàng hỗ trợ ngay!</p>
        <a href="tel:0909xxxxxx" class="btn-primary-cta" style="display:inline-flex;"><i class="fas fa-headset"></i>Tư vấn miễn phí: 0909.XXX.XXX</a>
    </div>
</section>

<!-- QUY TRÌNH -->
<section id="quy-trinh" class="bg-white py-5">
    <div class="container py-3">
        <div class="text-center mb-5">
            <div class="sec-label">Quy trình làm việc</div>
            <h2 class="sec-title">5 Bước Phục Vụ Chuyên Nghiệp</h2>
            <p class="sec-sub">Quy trình rõ ràng, minh bạch – khách hàng biết từng bước đang diễn ra.</p>
        </div>
        <div class="row g-4 text-center">
            <div class="col-6 col-md">
                <div class="step-card">
                    <div class="step-ico" style="background:linear-gradient(135deg,var(--primary),var(--primary-light));"><i class="fas fa-headset"></i></div>
                    <h6>1. Tiếp nhận</h6>
                    <p>Gọi hotline hoặc đặt lịch online</p>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="step-card">
                    <div class="step-ico" style="background:linear-gradient(135deg,#1a5bb5,#2a80e8);"><i class="fas fa-map-location-dot"></i></div>
                    <h6>2. Khảo sát</h6>
                    <p>KTV đến tận nơi kiểm tra thiết bị</p>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="step-card">
                    <div class="step-ico" style="background:linear-gradient(135deg,var(--accent),#e07200);"><i class="fas fa-receipt"></i></div>
                    <h6>3. Báo giá</h6>
                    <p>Báo giá minh bạch trước khi làm</p>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="step-card">
                    <div class="step-ico" style="background:linear-gradient(135deg,#2d8a4e,#3da563);"><i class="fas fa-screwdriver-wrench"></i></div>
                    <h6>4. Sửa chữa</h6>
                    <p>Thi công kỹ lưỡng, linh kiện chính hãng</p>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="step-card">
                    <div class="step-ico" style="background:linear-gradient(135deg,#6c3483,#9b59b6);"><i class="fas fa-circle-check"></i></div>
                    <h6>5. Bàn giao</h6>
                    <p>Dán tem bảo hành, nghiệm thu xong mới thu tiền</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- SẢN PHẨM -->
<section id="san-pham" class="py-5" style="background:var(--bg);">
    <div class="container py-3">
        <div class="text-center mb-5">
            <div class="sec-label">Cửa hàng</div>
            <h2 class="sec-title">Thiết Bị & Linh Kiện Chính Hãng</h2>
            <p class="sec-sub">Máy lạnh, máy giặt, tủ lạnh và phụ kiện chính hãng, giá cạnh tranh, giao hàng tận nơi.</p>
        </div>
        <div class="row g-4">
            <?php if (count($products) > 0): ?>
                <?php foreach ($products as $p): ?>
                    <div class="col-sm-6 col-lg-3">
                        <div class="p-card">
                            <div class="p-card-img" style="background:#f8fafc;">
                                <?php $img = $p['image'] ? 'assets/images/'.$p['image'] : 'https://via.placeholder.com/400x196/fff7f0/f77f00?text=San+Pham'; ?>
                                <img src="<?= $img ?>" alt="<?= htmlspecialchars($p['name']) ?>" style="object-fit:contain;padding:12px;background:#f8fafc;">
                                <span class="type-tag" style="background:var(--accent);"><i class="fas fa-tag me-1"></i>Sản phẩm</span>
                            </div>
                            <div class="p-card-body">
                                <div class="p-card-title"><?= htmlspecialchars($p['name']) ?></div>
                                <?php if(!empty($p['description'])): ?>
                                    <p class="p-desc"><?= htmlspecialchars(mb_substr($p['description'],0,75)) ?><?= mb_strlen($p['description'])>75?'...':'' ?></p>
                                <?php endif; ?>
                                <div class="p-price"><?= number_format($p['price'],0,',','.') ?> <small>VNĐ</small></div>
                                <a href="cart.php?action=add&id=<?= $p['id'] ?>" class="btn-order btn-product">
                                    <i class="fas fa-cart-plus me-2"></i>THÊM VÀO GIỎ
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5 text-muted">
                    <i class="fas fa-box-open fa-3x mb-3 d-block opacity-25"></i>Đang cập nhật sản phẩm...
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- CALL FLOAT -->
<a href="tel:0909xxxxxx" class="call-float">
    <i class="fas fa-phone-alt"></i>
    <span class="d-none d-sm-inline">Gọi kỹ thuật: 0909.XXX.XXX</span>
    <span class="d-sm-none">Gọi ngay</span>
</a>

<!-- FOOTER -->
<footer id="lien-he" class="py-5">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4 col-md-6">
                <div class="foot-brand">
                    <div class="foot-ico"><i class="fas fa-snowflake"></i></div>
                    <div class="foot-name">ĐIỆN LẠNH VĨNH LONG</div>
                </div>
                <p style="font-size:13.5px;line-height:1.75;margin-bottom:18px;">Đơn vị tiên phong trong ngành sửa chữa, bảo trì điện lạnh tại Vĩnh Long. Cam kết mang đến dịch vụ chất lượng, minh bạch và tận tâm nhất cho mọi gia đình.</p>
                <div class="d-flex gap-2">
                    <a href="#" class="social-btn"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-btn"><i class="fab fa-youtube"></i></a>
                    <a href="#" class="social-btn"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-6 col-6">
                <h6>Dịch vụ</h6>
                <ul>
                    <li><a href="#"><i class="fas fa-chevron-right me-2" style="font-size:10px;"></i>Sửa Máy Lạnh</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right me-2" style="font-size:10px;"></i>Vệ sinh Máy Lạnh</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right me-2" style="font-size:10px;"></i>Sửa Máy Giặt</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right me-2" style="font-size:10px;"></i>Sửa Tủ Lạnh</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right me-2" style="font-size:10px;"></i>Lắp đặt Máy Lạnh</a></li>
                </ul>
            </div>
            <div class="col-lg-2 col-md-6 col-6">
                <h6>Hỗ trợ</h6>
                <ul>
                    <li><a href="#"><i class="fas fa-chevron-right me-2" style="font-size:10px;"></i>Chính sách bảo hành</a></li>
                    <li><a href="#quy-trinh"><i class="fas fa-chevron-right me-2" style="font-size:10px;"></i>Quy trình làm việc</a></li>
                    <li><a href="#dich-vu"><i class="fas fa-chevron-right me-2" style="font-size:10px;"></i>Bảng giá dịch vụ</a></li>
                    <li><a href="cart.php"><i class="fas fa-chevron-right me-2" style="font-size:10px;"></i>Giỏ hàng</a></li>
                </ul>
            </div>
            <div class="col-lg-4 col-md-6">
                <h6>Liên hệ</h6>
                <div class="ci"><i class="fas fa-map-marker-alt ci-i"></i><span>TP. Vĩnh Long, Tỉnh Vĩnh Long</span></div>
                <div class="ci"><i class="fas fa-phone-alt ci-i"></i><span>Hotline: <strong style="color:var(--accent-light);">0909.XXX.XXX</strong></span></div>
                <div class="ci"><i class="fas fa-envelope ci-i"></i><span>lienhe@dienlanhvinhlong.com</span></div>
                <div class="ci"><i class="fas fa-clock ci-i"></i><span>7:00 – 20:00 (Kể cả T7, CN)</span></div>
            </div>
        </div>
        <hr style="border-color:rgba(255,255,255,.1);margin-top:36px;">
        <div class="text-center" style="font-size:13px;color:rgba(255,255,255,.35);">
            &copy; <?= date('Y') ?> Bản quyền thuộc về Điện Lạnh Vĩnh Long. Thiết kế &amp; phát triển bởi Admin.
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('togBtn').addEventListener('click',()=>document.getElementById('mobMenu').classList.toggle('open'));
    document.querySelectorAll('a[href^="#"]').forEach(a=>{
        a.addEventListener('click',function(e){
            const t=document.querySelector(this.getAttribute('href'));
            if(t){e.preventDefault();t.scrollIntoView({behavior:'smooth'});}
        });
    });
</script>
</body>
</html>