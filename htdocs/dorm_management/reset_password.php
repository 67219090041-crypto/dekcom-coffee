
<?php
session_start();
require_once "database.php";

// ตรวจสอบสิทธิ์ผู้ดูแลระบบ
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: index.php");
    exit;
}

$message = "";
$messageType = "";

// รับ ID ผู้เช่า
$tenant_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

// ตรวจสอบการส่งฟอร์ม
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tenant_id = filter_input(INPUT_POST, "tenant_id", FILTER_VALIDATE_INT);
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if (!$tenant_id || $tenant_id <= 0) {
        $message = "ไม่พบข้อมูลผู้เช่า";
        $messageType = "error";

    } elseif (strlen($password) < 8) {
        $message = "รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร";
        $messageType = "error";

    } elseif ($password !== $confirm_password) {
        $message = "รหัสผ่านทั้งสองช่องไม่ตรงกัน";
        $messageType = "error";

    } else {

        $check = $conn->prepare(
            "SELECT id FROM users
             WHERE id = ? AND role = 'tenant'"
        );
        $check->execute([$tenant_id]);
        $tenantCheck = $check->fetch(PDO::FETCH_ASSOC);

        if (!$tenantCheck) {
            $message = "ไม่พบข้อมูลผู้เช่า";
            $messageType = "error";

        } else {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "UPDATE users
                 SET password = ?
                 WHERE id = ? AND role = 'tenant'"
            );

            $stmt->execute([$hashedPassword, $tenant_id]);

            header("Location: manage_users.php");
            exit;
        }
    }
}

// ดึงข้อมูลผู้เช่า
if (!$tenant_id || $tenant_id <= 0) {
    header("Location: manage_users.php");
    exit;
}

$stmt = $conn->prepare(
    "SELECT id, fullname, username
     FROM users
     WHERE id = ? AND role = 'tenant'"
);
$stmt->execute([$tenant_id]);
$tenant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tenant) {
    header("Location: manage_users.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รีเซ็ตรหัสผ่านผู้เช่า | DMRP</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="tenant-home">

<div class="tenant-layout">

    <!-- Sidebar -->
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

            <a href="manage_users.php" class="active">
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

    <!-- Main -->
    <main class="tenant-main">

        <!-- Topbar -->
        <header class="tenant-topbar">

            <div>
                <h1>รีเซ็ตรหัสผ่านผู้เช่า</h1>
                <p>กำหนดรหัสผ่านใหม่ให้กับบัญชีผู้เช่า</p>
            </div>

            <div class="tenant-user">

                <div class="user-avatar">
                    <?= htmlspecialchars(
                        mb_substr($_SESSION["fullname"] ?? "A", 0, 1, "UTF-8")
                    ) ?>
                </div>

                <div>
                    <strong>
                        <?= htmlspecialchars($_SESSION["fullname"] ?? "ผู้ดูแลระบบ") ?>
                    </strong>
                    <span>ผู้ดูแลระบบ</span>
                </div>

            </div>

        </header>

        <!-- Welcome Banner -->
        <section class="tenant-welcome">

            <div>
                <span class="welcome-tag">DMRP TENANT MANAGEMENT</span>
                <h2>รีเซ็ตรหัสผ่าน</h2>
                <p>กำหนดรหัสผ่านใหม่สำหรับบัญชีผู้เช่าที่เลือก</p>
            </div>

            <div class="welcome-decoration">DMRP</div>

        </section>

        <!-- Content -->
        <section class="tenant-section">

            <div class="section-heading">
                <div>
                    <h2>กำหนดรหัสผ่านใหม่</h2>
                    <p>กรุณาตรวจสอบข้อมูลผู้เช่าก่อนบันทึกรหัสผ่าน</p>
                </div>
            </div>

            <div class="reset-password-container">

                <div class="reset-password-heading">
                    <div class="reset-password-icon">🔒</div>
                    <h2>ข้อมูลบัญชีผู้เช่า</h2>
                    <p>บัญชีที่กำลังเปลี่ยนรหัสผ่าน</p>
                </div>

                <div class="reset-tenant-info">

                    <span>ชื่อผู้เช่า</span>
                    <strong>
                        <?= htmlspecialchars($tenant["fullname"]) ?>
                    </strong>

                    <span>ชื่อผู้ใช้งาน</span>
                    <strong>
                        <?= htmlspecialchars($tenant["username"]) ?>
                    </strong>

                </div>

                <?php if ($message !== ""): ?>
                    <div class="reset-message <?= htmlspecialchars($messageType) ?>">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="reset-password-form">

                    <input
                        type="hidden"
                        name="tenant_id"
                        value="<?= htmlspecialchars((string)$tenant["id"]) ?>"
                    >

                    <div class="login-form-group">
                        <label for="password">รหัสผ่านใหม่</label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            minlength="8"
                            placeholder="กรอกรหัสผ่านใหม่"
                            required
                        >
                    </div>

                    <div class="login-form-group">
                        <label for="confirm_password">ยืนยันรหัสผ่านใหม่</label>

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            minlength="8"
                            placeholder="กรอกรหัสผ่านอีกครั้ง"
                            required
                        >
                    </div>

                    <p class="reset-password-hint">
                        รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร
                    </p>

                    <div class="reset-password-actions">

                        <a href="manage_users.php"
                           class="reset-cancel-button">
                            ยกเลิก
                        </a>

                        <button type="submit"
                                class="reset-save-button">
                            บันทึกรหัสผ่านใหม่
                        </button>

                    </div>

                </form>

            </div>

        </section>

        <!-- Footer -->
        <footer class="tenant-footer">
            Dormitory Management and Maintenance Request Platform
            <span>DMRP Admin Portal</span>
        </footer>

    </main>

</div>

</body>
</html>
