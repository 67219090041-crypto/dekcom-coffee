
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: index.php");
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $bill_id = filter_var($_POST["bill_id"] ?? "", FILTER_VALIDATE_INT);

    if ($bill_id && ($_POST["action"] ?? "") === "approve") {
        $stmt = $conn->prepare("
            UPDATE bills
            SET status = 'ชำระแล้ว', paid_at = NOW()
            WHERE id = ? AND status = 'รอตรวจสอบ'
        ");

        $stmt->execute([$bill_id]);

        $message = $stmt->rowCount() > 0
            ? "ยืนยันการชำระเงินสำเร็จ"
            : "ไม่สามารถยืนยันรายการนี้ได้";
    }
}

$stmt = $conn->query("
    SELECT bills.*, rooms.room_number
    FROM bills
    INNER JOIN rooms ON rooms.id = bills.room_id
    WHERE bills.status = 'รอตรวจสอบ'
    ORDER BY bills.month DESC
");

$bills = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตรวจสอบการชำระเงิน | DMRP</title>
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

            <a href="manage_payments.php" class="active">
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
                <h1>ตรวจสอบการชำระเงิน</h1>
                <p>ตรวจสอบหลักฐานและยืนยันการชำระเงินของผู้เช่า</p>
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

            <div class="payment-review-heading">
                <div>
                    <h2>รายการรอตรวจสอบ</h2>
                    <p>ตรวจสอบข้อมูลและหลักฐานการโอนเงินก่อนยืนยัน</p>
                </div>

                <div class="payment-pending-count">
                    <?= count($bills) ?> รายการ
                </div>
            </div>

            <?php if ($message !== ""): ?>
                <div class="payment-message">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <?php if (count($bills) > 0): ?>

                <div class="payment-review-grid">

                    <?php foreach ($bills as $bill): ?>

                        <div class="payment-review-card">

                            <div class="payment-card-header">
                                <div>
                                    <span class="payment-room-label">หมายเลขห้อง</span>
                                    <h3>ห้อง <?= htmlspecialchars($bill["room_number"]) ?></h3>
                                </div>

                                <span class="payment-status-badge">
                                    รอตรวจสอบ
                                </span>
                            </div>

                            <div class="payment-card-details">

                                <div class="payment-detail-item">
                                    <span>รอบบิล</span>
                                    <strong>
                                        <?= htmlspecialchars($bill["month"]) ?>
                                    </strong>
                                </div>

                                <div class="payment-detail-item">
                                    <span>ยอดชำระ</span>
                                    <strong class="payment-total">
                                        <?= number_format($bill["total_amount"], 2) ?> บาท
                                    </strong>
                                </div>

                            </div>

                            <div class="payment-slip-section">
                                <h4>หลักฐานการโอนเงิน</h4>

                                <?php if (!empty($bill["slip_image"])): ?>

                                    <a
                                        href="uploads/slips/<?= rawurlencode($bill["slip_image"]) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <img
                                            src="uploads/slips/<?= htmlspecialchars($bill["slip_image"]) ?>"
                                            alt="สลิปการโอนเงิน"
                                            class="payment-slip-image"
                                        >
                                    </a>

                                    <p>คลิกที่รูปเพื่อดูภาพขนาดเต็ม</p>

                                <?php else: ?>

                                    <div class="payment-no-slip">
                                        ยังไม่มีหลักฐานการโอนเงิน
                                    </div>

                                <?php endif; ?>
                            </div>

                            <form method="POST" class="payment-approve-form"
                                  onsubmit="return confirm('ต้องการยืนยันการชำระเงินรายการนี้หรือไม่?');">

                                <input
                                    type="hidden"
                                    name="bill_id"
                                    value="<?= (int)$bill["id"] ?>"
                                >

                                <button
                                    type="submit"
                                    name="action"
                                    value="approve"
                                    class="payment-approve-button"
                                >
                                    ✓ ยืนยันการชำระเงิน
                                </button>

                            </form>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="payment-empty-state">
                    <div class="payment-empty-icon">✓</div>
                    <h3>ไม่มีรายการรอตรวจสอบ</h3>
                    <p>ขณะนี้ไม่มีรายการชำระเงินที่รอการตรวจสอบ</p>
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
