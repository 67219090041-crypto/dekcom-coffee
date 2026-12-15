
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: index.php");
    exit;
}

// นับจำนวนห้องพัก
$roomCount = $conn->query(
    "SELECT COUNT(*) FROM rooms"
)->fetchColumn();

// นับจำนวนผู้เช่า
$userCount = $conn->query(
    "SELECT COUNT(*) FROM users WHERE role = 'tenant'"
)->fetchColumn();

// นับจำนวนรายการแจ้งปัญหา
$reportCount = $conn->query(
    "SELECT COUNT(*) FROM reports"
)->fetchColumn();

// นับจำนวนคำขอจองที่รออนุมัติ
$bookingCount = $conn->query(
    "SELECT COUNT(*) FROM bookings WHERE status = 'รออนุมัติ'"
)->fetchColumn();

$fullname = htmlspecialchars($_SESSION["fullname"] ?? "ผู้ดูแลระบบ");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>หน้าหลักผู้ดูแลระบบ | DMRP</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="tenant-home">

<div class="tenant-layout">

    <aside class="tenant-sidebar">

        <div class="tenant-brand">
            <div class="brand-icon">DMRP</div>
            <div>
                <h2>DMRP</h2>
                <span>Dormitory Management</span>
            </div>
        </div>

        <p class="sidebar-label">เมนูผู้ดูแลระบบ</p>

        <nav class="tenant-nav">

            <a href="admin_dashboard.php" class="active">
                <span>⌂</span> หน้าหลัก
            </a>

            <a href="manage_rooms.php">
                <span>▦</span> จัดการห้องพัก
            </a>

            <a href="manage_bookings.php">
                <span>☷</span> จัดการคำขอจองห้องพัก
            </a>

            <a href="manage_users.php">
                <span>♙</span> จัดการผู้เช่า
            </a>

            <a href="manage_bills.php">
                <span>฿</span> จัดการบิลค่าน้ำค่าไฟ
            </a>

            <a href="manage_payments.php">
                <span>✓</span> ตรวจสอบการชำระเงิน
            </a>

            <a href="payment_history.php">
                <span>☷</span> ประวัติการชำระเงิน
            </a>

            <a href="manage_reports.php">
                <span>＋</span> จัดการปัญหาที่แจ้ง
            </a>

        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php" class="tenant-logout">
                <span>↪</span> ออกจากระบบ
            </a>
        </div>

    </aside>

    <main class="tenant-main">

        <header class="tenant-topbar">
            <div>
                <h1>หน้าหลักผู้ดูแลระบบ</h1>
                <p>ภาพรวมและจัดการระบบหอพัก</p>
            </div>

            <div class="tenant-user">
                <div class="user-avatar">
                    <?= htmlspecialchars(mb_substr($fullname, 0, 1, "UTF-8")) ?>
                </div>
                <div>
                    <strong><?= $fullname ?></strong>
                    <span>ผู้ดูแลระบบ</span>
                </div>
            </div>
        </header>

        <section class="tenant-welcome">
            <div>
                <span class="welcome-tag">DMRP ADMIN PORTAL</span>
                <h2>ยินดีต้อนรับ, <?= $fullname ?></h2>
                <p>จัดการข้อมูลห้องพัก ผู้เช่า บิลค่าใช้จ่าย และตรวจสอบการทำงานของระบบได้ที่นี่</p>
            </div>

            <div class="welcome-decoration">DMRP</div>
        </section>

        <section class="tenant-section">

            <div class="section-heading">
                <div>
                    <h2>ภาพรวมระบบ</h2>
                    <p>สรุปข้อมูลทั้งหมดภายในหอพัก</p>
                </div>
            </div>

            <div class="tenant-service-grid admin-stats-grid">

                <div class="tenant-service-card admin-stat-card">
                    <div class="service-icon orange">▦</div>
                    <h3>ห้องพักทั้งหมด</h3>
                    <p class="admin-stat-number"><?= $roomCount ?> <span>ห้อง</span></p>
                    <span class="service-link">ข้อมูลห้องพัก</span>
                </div>

                <div class="tenant-service-card admin-stat-card">
                    <div class="service-icon blue">♙</div>
                    <h3>ผู้เช่าทั้งหมด</h3>
                    <p class="admin-stat-number"><?= $userCount ?> <span>คน</span></p>
                    <span class="service-link">ข้อมูลผู้เช่า</span>
                </div>

                <div class="tenant-service-card admin-stat-card">
                    <div class="service-icon purple">＋</div>
                    <h3>รายการแจ้งปัญหา</h3>
                    <p class="admin-stat-number"><?= $reportCount ?> <span>รายการ</span></p>
                    <span class="service-link">ข้อมูลแจ้งปัญหา</span>
                </div>

                <div class="tenant-service-card admin-stat-card">
                    <div class="service-icon orange">☷</div>
                    <h3>คำขอจองที่รออนุมัติ</h3>
                    <p class="admin-stat-number"><?= $bookingCount ?> <span>รายการ</span></p>
                    <span class="service-link">รายการจองห้องพัก</span>
                </div>

            </div>

        </section>

        <section class="tenant-section">

            <div class="section-heading">
                <div>
                    <h2>เมนูจัดการระบบ</h2>
                    <p>เลือกเมนูเพื่อจัดการข้อมูลภายในหอพัก</p>
                </div>
            </div>

            <div class="tenant-service-grid">

                <a href="manage_rooms.php" class="tenant-service-card">
                    <div class="service-icon orange">▦</div>
                    <h3>จัดการข้อมูลห้องพัก</h3>
                    <p>เพิ่ม แก้ไข และจัดการข้อมูลห้องพัก</p>
                    <span class="service-link">จัดการข้อมูล →</span>
                </a>

                <a href="manage_bookings.php" class="tenant-service-card">
                    <div class="service-icon orange">☷</div>
                    <h3>จัดการคำขอจองห้องพัก</h3>
                    <p>ตรวจสอบ อนุมัติ หรือปฏิเสธคำขอจองจากผู้เช่า</p>
                    <span class="service-link">จัดการรายการจอง →</span>
                </a>

                <a href="manage_users.php" class="tenant-service-card">
                    <div class="service-icon blue">♙</div>
                    <h3>จัดการข้อมูลผู้เช่า</h3>
                    <p>ตรวจสอบและจัดการบัญชีผู้เช่า</p>
                    <span class="service-link">จัดการข้อมูล →</span>
                </a>

                <a href="manage_bills.php" class="tenant-service-card">
                    <div class="service-icon purple">฿</div>
                    <h3>จัดการบิลค่าน้ำค่าไฟ</h3>
                    <p>จัดการรายการบิลและค่าใช้จ่าย</p>
                    <span class="service-link">จัดการบิล →</span>
                </a>

                <a href="manage_payments.php" class="tenant-service-card">
                    <div class="service-icon green">✓</div>
                    <h3>ตรวจสอบการชำระเงิน</h3>
                    <p>ตรวจสอบรายการชำระเงินของผู้เช่า</p>
                    <span class="service-link">ตรวจสอบ →</span>
                </a>

                <a href="payment_history.php" class="tenant-service-card">
                    <div class="service-icon gray">☷</div>
                    <h3>ประวัติการชำระเงิน</h3>
                    <p>ดูประวัติรายการชำระเงินย้อนหลัง</p>
                    <span class="service-link">ดูประวัติ →</span>
                </a>

                <a href="manage_reports.php" class="tenant-service-card">
                    <div class="service-icon orange">＋</div>
                    <h3>จัดการปัญหาที่แจ้ง</h3>
                    <p>ตรวจสอบและติดตามปัญหาจากผู้เช่า</p>
                    <span class="service-link">จัดการปัญหา →</span>
                </a>

            </div>

        </section>

        <footer class="tenant-footer">
            Dormitory Management and Maintenance Request Platform
            <span>DMRP Admin Portal</span>
        </footer>

    </main>

</div>

</body>
</html>
