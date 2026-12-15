
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: index.php");
    exit;
}

$stmt = $conn->query("
    SELECT bills.*, rooms.room_number
    FROM bills
    INNER JOIN rooms ON rooms.id = bills.room_id
    WHERE bills.status = 'ชำระแล้ว'
    ORDER BY bills.paid_at DESC
");

$bills = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติการชำระเงิน | DMRP</title>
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

            <a href="payment_history.php" class="active">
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
                <h1>ประวัติการชำระเงิน</h1>
                <p>ตรวจสอบรายการชำระเงินย้อนหลังของผู้เช่า</p>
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

            <div class="payment-history-heading">
                <div>
                    <h2>รายการชำระเงินทั้งหมด</h2>
                    <p>รายการบิลที่ได้รับการยืนยันการชำระเงินแล้ว</p>
                </div>

                <div class="payment-history-count">
                    <?= count($bills) ?> รายการ
                </div>
            </div>

            <?php if (count($bills) > 0): ?>

                <div class="payment-history-grid">

                    <?php foreach ($bills as $bill): ?>

                        <div class="payment-history-card">

                            <div class="history-card-header">
                                <div>
                                    <span class="history-room-label">หมายเลขห้อง</span>
                                    <h3>ห้อง <?= htmlspecialchars($bill["room_number"]) ?></h3>
                                </div>

                                <span class="paid-status">ชำระแล้ว</span>
                            </div>

                            <div class="history-card-details">

                                <div class="history-detail-item">
                                    <span>รอบบิล</span>
                                    <strong>
                                        <?= htmlspecialchars($bill["month"]) ?>
                                    </strong>
                                </div>

                                <div class="history-detail-item">
                                    <span>ยอดชำระ</span>
                                    <strong class="history-total">
                                        <?= number_format($bill["total_amount"], 2) ?> บาท
                                    </strong>
                                </div>

                                <div class="history-detail-item history-paid-date">
                                    <span>วันที่ชำระ</span>
                                    <strong>
                                        <?= htmlspecialchars($bill["paid_at"] ?? "-") ?>
                                    </strong>
                                </div>

                            </div>

                            <?php if (!empty($bill["slip_image"])): ?>

                                <div class="history-slip-section">
                                    <h4>หลักฐานการชำระเงิน</h4>

                                    <a
                                        href="uploads/slips/<?= rawurlencode($bill["slip_image"]) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <img
                                            src="uploads/slips/<?= htmlspecialchars($bill["slip_image"]) ?>"
                                            alt="สลิปการชำระเงิน"
                                            class="history-slip-image"
                                        >
                                    </a>

                                    <p>คลิกที่รูปเพื่อดูภาพขนาดเต็ม</p>
                                </div>

                            <?php endif; ?>

                            <form
                                method="POST"
                                action="delete_payment.php"
                                class="history-delete-form"
                                onsubmit="return confirm('ยืนยันการลบประวัติการชำระเงินนี้หรือไม่?');"
                            >

                                <input
                                    type="hidden"
                                    name="bill_id"
                                    value="<?= (int)$bill["id"] ?>"
                                >

                                <button type="submit" class="history-delete-button">
                                    ลบประวัติรายการนี้
                                </button>

                            </form>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="history-empty-state">
                    <div class="history-empty-icon">◷</div>
                    <h3>ยังไม่มีประวัติการชำระเงิน</h3>
                    <p>เมื่อมีการยืนยันการชำระเงิน รายการจะแสดงที่หน้านี้</p>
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
