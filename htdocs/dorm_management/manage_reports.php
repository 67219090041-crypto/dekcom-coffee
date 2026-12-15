
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: index.php");
    exit;
}

$sql = "SELECT reports.*, users.fullname
        FROM reports
        JOIN users ON reports.user_id = users.id
        ORDER BY reports.created_at DESC";

$stmt = $conn->query($sql);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการรายการแจ้งปัญหา | DMRP</title>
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
            <a href="admin_dashboard.php">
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

            <a href="manage_reports.php" class="active">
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
                <h1>จัดการรายการแจ้งปัญหา</h1>
                <p>ตรวจสอบและติดตามปัญหาที่ผู้เช่าแจ้งเข้ามา</p>
            </div>

            <div class="tenant-user">
                <div class="user-avatar">
                    <?= htmlspecialchars(mb_substr($_SESSION["fullname"] ?? "A", 0, 1, "UTF-8")) ?>
                </div>
                <div>
                    <strong><?= htmlspecialchars($_SESSION["fullname"] ?? "ผู้ดูแลระบบ") ?></strong>
                    <span>ผู้ดูแลระบบ</span>
                </div>
            </div>
        </header>

        <section class="tenant-section">

            <div class="report-page-heading">
                <div>
                    <h2>รายการแจ้งปัญหาทั้งหมด</h2>
                    <p>ตรวจสอบรายละเอียดและอัปเดตสถานะการดำเนินงาน</p>
                </div>

                <div class="report-count">
                    <?= count($reports) ?> รายการ
                </div>
            </div>

            <?php if (count($reports) > 0): ?>

                <div class="report-management-grid">

                    <?php foreach ($reports as $report): ?>

                        <div class="report-management-card">

                            <div class="report-card-top">

                                <div class="report-card-icon">!</div>

                                <div class="report-status-badge
                                    <?= $report["status"] === "ดำเนินการแล้ว"
                                        ? "report-status-done"
                                        : "report-status-pending" ?>">
                                    <?= htmlspecialchars($report["status"]) ?>
                                </div>

                            </div>

                            <h3 class="report-subject">
                                <?= htmlspecialchars($report["subject"]) ?>
                            </h3>

                            <div class="report-info">
                                <span>ผู้แจ้ง</span>
                                <strong>
                                    <?= htmlspecialchars($report["fullname"]) ?>
                                </strong>
                            </div>

                            <div class="report-detail-box">
                                <span>รายละเอียดปัญหา</span>
                                <p>
                                    <?= nl2br(htmlspecialchars($report["detail"])) ?>
                                </p>
                            </div>

                            <div class="report-created-date">
                                <span>วันที่แจ้ง</span>
                                <strong>
                                    <?= htmlspecialchars($report["created_at"]) ?>
                                </strong>
                            </div>

                            <div class="report-card-actions">

                                <a
                                    href="update_report.php?id=<?= (int)$report["id"] ?>"
                                    class="report-update-button"
                                >
                                    อัปเดตสถานะ
                                </a>

                                <?php if ($report["status"] === "ดำเนินการแล้ว"): ?>

                                    <form
                                        action="delete_report.php"
                                        method="POST"
                                        onsubmit="return confirm('ยืนยันการลบรายการแจ้งปัญหานี้หรือไม่?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$report["id"] ?>"
                                        >

                                        <button type="submit" class="report-delete-button">
                                            ลบรายการ
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="report-empty-state">
                    <div class="report-empty-icon">✓</div>
                    <h3>ยังไม่มีรายการแจ้งปัญหา</h3>
                    <p>เมื่อมีผู้เช่าแจ้งปัญหา รายการจะแสดงที่หน้านี้</p>
                </div>

            <?php endif; ?>

        </section>

        <footer class="tenant-footer">
            Dormitory Management and Maintenance Request Platform
            <span>DMRP Admin Portal</span>
        </footer>

    </main>

</div>

</body>
</html>
