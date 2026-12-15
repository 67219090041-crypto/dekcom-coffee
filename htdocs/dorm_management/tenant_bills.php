
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "tenant") {
    header("Location: index.php");
    exit;
}

$fullname = htmlspecialchars($_SESSION["fullname"] ?? "ผู้เช่า");

$stmt = $conn->prepare("
    SELECT bills.*
    FROM bills
    INNER JOIN users ON users.room_id = bills.room_id
    WHERE users.id = ?
    ORDER BY bills.month DESC
");
$stmt->execute([$_SESSION["user_id"]]);
$bills = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>บิลค่าใช้จ่ายของฉัน | DMRP</title>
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

            <a href="tenant_bills.php" class="active">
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

    <!-- MAIN CONTENT -->
    <main class="tenant-main">

        <header class="tenant-topbar">
            <div>
                <h1>บิลค่าใช้จ่ายของฉัน</h1>
                <p>ตรวจสอบค่าเช่า ค่าน้ำ และค่าไฟ</p>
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
                <span class="welcome-tag">DMRP BILL MANAGEMENT</span>
                <h2>รายการบิลค่าใช้จ่าย</h2>
                <p>ตรวจสอบรายละเอียดค่าใช้จ่ายและสถานะการชำระเงินของคุณ</p>
            </div>
            <div class="welcome-decoration">DMRP</div>
        </section>

        <section class="tenant-section">

            <div class="section-heading">
                <div>
                    <h2>บิลทั้งหมด</h2>
                    <p>รายการค่าใช้จ่ายประจำเดือนของคุณ</p>
                </div>
            </div>

            <?php if (count($bills) > 0): ?>

                <div class="tenant-service-grid">

                    <?php foreach ($bills as $bill): ?>

                        <div class="tenant-bill-card">

                            <div class="service-icon orange">฿</div>

                            <h3>
                                เดือน <?= htmlspecialchars($bill["month"]) ?>
                            </h3>

                            <p>
                                ค่าเช่าห้อง:
                                <?= number_format($bill["room_price"], 2) ?> บาท
                            </p>

                            <p>
                                ค่าน้ำ:
                                <?= number_format($bill["water_cost"], 2) ?> บาท
                            </p>

                            <p>
                                ค่าไฟ:
                                <?= number_format($bill["electric_cost"], 2) ?> บาท
                            </p>

                            <h3>
                                รวม <?= number_format($bill["total_amount"], 2) ?> บาท
                            </h3>

                            <p>
                                สถานะ:
                                <?= htmlspecialchars($bill["status"]) ?>
                            </p>

                            <?php if ($bill["status"] === "รอชำระ"): ?>
                                <a href="pay_bill.php?id=<?= (int)$bill["id"] ?>">
                                    แจ้งชำระเงิน →
                                </a>
                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="report-empty-state">
                    <h3>ยังไม่มีบิลค่าใช้จ่าย</h3>
                    <p>ขณะนี้ยังไม่มีรายการบิลสำหรับบัญชีของคุณ</p>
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
