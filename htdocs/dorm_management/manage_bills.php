
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: index.php");
    exit;
}

$stmt = $conn->query("SELECT id, room_number, price FROM rooms ORDER BY room_number ASC");
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการบิลค่าน้ำค่าไฟ | DMRP</title>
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

            <a href="manage_bills.php" class="active">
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
                <h1>จัดการบิลค่าน้ำค่าไฟ</h1>
                <p>สร้างบิลและบันทึกค่าใช้จ่ายประจำเดือน</p>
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

        <section class="tenant-welcome">
            <div>
                <span class="welcome-tag">DMRP BILL MANAGEMENT</span>
                <h2>สร้างบิลค่าน้ำค่าไฟ</h2>
                <p>กรอกข้อมูลมิเตอร์และอัตราค่าบริการเพื่อสร้างบิลให้ผู้เช่า</p>
            </div>
            <div class="welcome-decoration">DMRP</div>
        </section>

        <section class="tenant-section">

            <div class="bill-form-container">

                <div class="bill-form-heading">
                    <h2>ข้อมูลสำหรับสร้างบิล</h2>
                    <p>กรอกข้อมูลให้ครบถ้วนก่อนกดสร้างบิล</p>
                </div>

                <form action="create_bill.php" method="POST" class="bill-management-form">

                    <div class="bill-form-group">
                        <label>เลือกห้องพัก</label>
                        <select name="room_id" required>
                            <option value="">-- เลือกห้องพัก --</option>

                            <?php foreach ($rooms as $room): ?>
                                <option value="<?= $room["id"] ?>">
                                    ห้อง <?= htmlspecialchars($room["room_number"]) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="bill-form-group">
                        <label>เดือนที่เรียกเก็บ</label>
                        <input type="month" name="month" required>
                    </div>

                    <div class="bill-form-divider">
                        <span>ข้อมูลมิเตอร์น้ำ</span>
                    </div>

                    <div class="bill-form-grid">

                        <div class="bill-form-group">
                            <label>เลขมิเตอร์น้ำครั้งก่อน</label>
                            <input type="number" name="water_previous"
                                   min="0" step="0.01" required>
                        </div>

                        <div class="bill-form-group">
                            <label>เลขมิเตอร์น้ำปัจจุบัน</label>
                            <input type="number" name="water_current"
                                   min="0" step="0.01" required>
                        </div>

                    </div>

                    <div class="bill-form-divider">
                        <span>ข้อมูลมิเตอร์ไฟฟ้า</span>
                    </div>

                    <div class="bill-form-grid">

                        <div class="bill-form-group">
                            <label>เลขมิเตอร์ไฟครั้งก่อน</label>
                            <input type="number" name="electric_previous"
                                   min="0" step="0.01" required>
                        </div>

                        <div class="bill-form-group">
                            <label>เลขมิเตอร์ไฟปัจจุบัน</label>
                            <input type="number" name="electric_current"
                                   min="0" step="0.01" required>
                        </div>

                    </div>

                    <div class="bill-form-divider">
                        <span>อัตราค่าบริการ</span>
                    </div>

                    <div class="bill-form-grid">

                        <div class="bill-form-group">
                            <label>ราคาค่าน้ำต่อหน่วย (บาท)</label>
                            <input type="number" name="water_rate"
                                   min="0" step="0.01" required>
                        </div>

                        <div class="bill-form-group">
                            <label>ราคาค่าไฟต่อหน่วย (บาท)</label>
                            <input type="number" name="electric_rate"
                                   min="0" step="0.01" required>
                        </div>

                    </div>

                    <div class="bill-form-actions">
                        <button type="submit" class="bill-submit-button">
                            สร้างบิล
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
