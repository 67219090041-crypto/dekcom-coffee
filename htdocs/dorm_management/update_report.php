
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: index.php");
    exit;
}

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id <= 0) {
    header("Location: manage_reports.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM reports WHERE id = ?");
$stmt->execute([$id]);
$report = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$report) {
    die("ไม่พบรายการแจ้งปัญหา");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $status = $_POST["status"] ?? "";
    $admin_note = trim($_POST["admin_note"] ?? "");

    $allowed = [
        "รอดำเนินการ",
        "กำลังดำเนินการ",
        "ดำเนินการแล้ว"
    ];

    if (!in_array($status, $allowed, true)) {
        $message = "สถานะไม่ถูกต้อง";
    } else {
        $update = $conn->prepare(
            "UPDATE reports SET status = ?, admin_note = ? WHERE id = ?"
        );

        $update->execute([$status, $admin_note, $id]);

        header("Location: manage_reports.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>อัปเดตสถานะปัญหา | DMRP</title>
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
                <h2>อัปเดตสถานะปัญหา</h2>
                <p>จัดการและติดตามการดำเนินงานของรายการแจ้งปัญหา</p>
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

            <div class="update-report-heading">
                <div>
                    <h2>แก้ไขข้อมูลการแจ้งปัญหา</h2>
                    <p>ตรวจสอบรายละเอียดและบันทึกความคืบหน้า</p>
                </div>
            </div>

            <div class="update-report-container">

                <div class="update-report-info">

                    <div class="update-report-icon">!</div>

                    <div>
                        <span>หัวข้อปัญหา</span>
                        <h3>
                            <?= htmlspecialchars($report["subject"]) ?>
                        </h3>
                    </div>

                </div>

                <div class="update-report-detail">
                    <label>รายละเอียดปัญหา</label>

                    <p>
                        <?= nl2br(htmlspecialchars($report["detail"])) ?>
                    </p>
                </div>

                <div class="update-current-status">
                    <span>สถานะปัจจุบัน</span>

                    <strong>
                        <?= htmlspecialchars($report["status"]) ?>
                    </strong>
                </div>

                <?php if ($message !== ""): ?>
                    <div class="update-report-error">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="update-report-form">

                    <div class="update-form-group">
                        <label for="status">สถานะการดำเนินงาน</label>

                        <select name="status" id="status" required>

                            <option value="รอดำเนินการ"
                                <?= $report["status"] === "รอดำเนินการ" ? "selected" : "" ?>>
                                รอดำเนินการ
                            </option>

                            <option value="กำลังดำเนินการ"
                                <?= $report["status"] === "กำลังดำเนินการ" ? "selected" : "" ?>>
                                กำลังดำเนินการ
                            </option>

                            <option value="ดำเนินการแล้ว"
                                <?= $report["status"] === "ดำเนินการแล้ว" ? "selected" : "" ?>>
                                ดำเนินการแล้ว
                            </option>

                        </select>
                    </div>

                    <div class="update-form-group">
                        <label for="admin_note">หมายเหตุจากผู้ดูแล</label>

                        <textarea
                            name="admin_note"
                            id="admin_note"
                            rows="5"
                            placeholder="เขียนรายละเอียดการดำเนินงาน..."
                        ><?= htmlspecialchars($report["admin_note"] ?? "") ?></textarea>
                    </div>

                    <div class="update-report-actions">

                        <a href="manage_reports.php" class="update-cancel-button">
                            ยกเลิก
                        </a>

                        <button type="submit" class="update-save-button">
                            ✓ บันทึกสถานะ
                        </button>

                    </div>

                </form>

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
