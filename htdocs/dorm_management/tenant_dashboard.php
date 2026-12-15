
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "tenant") {
    header("Location: index.php");
    exit;
}

$fullname = htmlspecialchars($_SESSION["fullname"] ?? "ผู้เช่า");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>หน้าหลักผู้เช่า | DMRP</title>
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

        <p class="sidebar-label">เมนูหลัก</p>

        <nav class="tenant-nav">

            <a href="tenant_dashboard.php" class="active">
                <span>⌂</span> หน้าหลัก
            </a>

            <a href="room_info.php">
                <span>▦</span> ข้อมูลห้องพัก
            </a>

            <a href="tenant_bills.php">
                <span>฿</span> บิลค่าน้ำค่าไฟ
            </a>

            <a href="report_problem.php">
                <span>＋</span> แจ้งปัญหาหอพัก
            </a>

            <a href="my_reports.php">
                <span>☷</span> ติดตามการแจ้งปัญหา
            </a>

            <a href="edit_profile.php">
                <span>⚙</span> แก้ไขข้อมูลส่วนตัว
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
                <h1>หน้าหลัก</h1>
                <p>ภาพรวมข้อมูลสำหรับผู้เช่า</p>
            </div>

            <div class="tenant-user">
                <div class="user-avatar">
                    <?= htmlspecialchars(mb_substr($fullname, 0, 1, "UTF-8")) ?>
                </div>
                <div>
                    <strong><?= $fullname ?></strong>
                    <span>ผู้เช่า</span>
                </div>
            </div>
        </header>

        <section class="tenant-welcome">
            <div>
                <span class="welcome-tag">DMRP TENANT PORTAL</span>
                <h2>ยินดีต้อนรับ, <?= $fullname ?></h2>
                <p>จัดการข้อมูลห้องพัก ตรวจสอบบิล และติดตามการแจ้งปัญหาได้ที่นี่</p>
            </div>
            <div class="welcome-decoration">DMRP</div>
        </section>

        <section class="tenant-section">

            <div class="section-heading">
                <div>
                    <h2>บริการสำหรับผู้เช่า</h2>
                    <p>เลือกเมนูที่ต้องการใช้งาน</p>
                </div>
            </div>

            <div class="tenant-service-grid">

                <a href="room_info.php" class="tenant-service-card">
                    <div class="service-icon orange">⌂</div>
                    <h3>ข้อมูลห้องพัก</h3>
                    <p>ตรวจสอบห้องพัก จองห้อง และติดตามรายการจองของคุณ</p>
                    <span class="service-link">ดูรายละเอียด →</span>
                </a>

                <a href="tenant_bills.php" class="tenant-service-card">
                    <div class="service-icon blue">฿</div>
                    <h3>บิลค่าน้ำค่าไฟ</h3>
                    <p>ตรวจสอบยอดค่าใช้จ่ายและรายการบิล</p>
                    <span class="service-link">ดูรายการบิล →</span>
                </a>

                <a href="report_problem.php" class="tenant-service-card">
                    <div class="service-icon purple">＋</div>
                    <h3>แจ้งปัญหาหอพัก</h3>
                    <p>แจ้งปัญหาหรือสิ่งที่ต้องการให้ดูแล</p>
                    <span class="service-link">แจ้งปัญหา →</span>
                </a>

                <a href="my_reports.php" class="tenant-service-card">
                    <div class="service-icon green">☷</div>
                    <h3>ติดตามสถานะ</h3>
                    <p>ตรวจสอบความคืบหน้าของรายการที่แจ้งไว้</p>
                    <span class="service-link">ตรวจสอบสถานะ →</span>
                </a>

                <a href="edit_profile.php" class="tenant-service-card">
                    <div class="service-icon gray">⚙</div>
                    <h3>ข้อมูลส่วนตัว</h3>
                    <p>แก้ไขข้อมูลบัญชีผู้ใช้งานของคุณ</p>
                    <span class="service-link">แก้ไขข้อมูล →</span>
                </a>

            </div>
        </section>

        <footer class="tenant-footer">
            Dormitory Management and Maintenance Request Platform
            <span>DMRP Tenant Portal</span>
        </footer>

    </main>

</div>

</body>
</html>
