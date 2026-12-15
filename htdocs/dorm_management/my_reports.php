
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "tenant") {
    header("Location: index.php");
    exit;
}

$fullname = htmlspecialchars($_SESSION["fullname"] ?? "ผู้เช่า");
$user_id = $_SESSION["user_id"];

$sql = "SELECT * FROM reports
        WHERE user_id = ?
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ติดตามสถานะการแจ้งปัญหา | DMRP</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="tenant-home">

<div class="tenant-layout">

    <!-- SIDEBAR -->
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
            <a href="tenant_dashboard.php">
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

            <a href="my_reports.php" class="active">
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

    <!-- MAIN CONTENT -->
    <main class="tenant-main">

        <header class="tenant-topbar">
            <div>
                <h1>ติดตามสถานะการแจ้งปัญหา</h1>
                <p>ตรวจสอบความคืบหน้าของรายการที่คุณแจ้งไว้</p>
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
                <span class="welcome-tag">DMRP REPORT TRACKING</span>
                <h2>ติดตามรายการแจ้งปัญหา</h2>
                <p>ดูสถานะและอ่านข้อความตอบกลับจากผู้ดูแลหอพัก</p>
            </div>
            <div class="welcome-decoration">DMRP</div>
        </section>

        <section class="tenant-section">

            <div class="section-heading">
                <div>
                    <h2>รายการแจ้งปัญหาของฉัน</h2>
                    <p>ประวัติการแจ้งปัญหาทั้งหมด</p>
                </div>
            </div>

            <?php if (count($reports) > 0): ?>

                <div class="tenant-service-grid">

                    <?php foreach ($reports as $report): ?>

                        <div class="my-report-card">

                            <div class="service-icon orange">☷</div>

                            <h3>
                                <?= htmlspecialchars($report["subject"]); ?>
                            </h3>

                            <p>
                                **รายละเอียด:**
                                <?= nl2br(htmlspecialchars($report["detail"])); ?>
                            </p>

                            <p>
                                **สถานะ:**
                                <?= htmlspecialchars($report["status"]); ?>
                            </p>

                            <p>
                                **วันที่แจ้ง:**
                                <?= htmlspecialchars($report["created_at"]); ?>
                            </p>

                            <?php if (!empty($report["admin_note"])): ?>
                                <div class="report-detail-box">
                                    <strong>หมายเหตุจากผู้ดูแล</strong>
                                    <p>
                                        <?= nl2br(htmlspecialchars($report["admin_note"])); ?>
                                    </p>
                                </div>
                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="report-empty-state">
                    <h3>ยังไม่มีรายการแจ้งปัญหา</h3>
                    <p>คุณยังไม่มีประวัติการแจ้งปัญหาในระบบ</p>
                    <a href="report_problem.php" class="update-save-button">
                        แจ้งปัญหาใหม่
                    </a>
                </div>

            <?php endif; ?>

        </section>

        <footer class="tenant-footer">
            Dormitory Management and Maintenance Request Platform
            <span>DMRP Tenant Portal</span>
        </footer>

    </main>

</div>

</body>
</html>
