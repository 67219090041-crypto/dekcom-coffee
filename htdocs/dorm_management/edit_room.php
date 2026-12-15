
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: index.php");
    exit;
}

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id <= 0) {
    header("Location: manage_rooms.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->execute([$id]);
$room = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$room) {
    die("ไม่พบข้อมูลห้องพัก");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $room_number = trim($_POST["room_number"] ?? "");
    $room_type = trim($_POST["room_type"] ?? "");
    $price = $_POST["price"] ?? "";
    $status = $_POST["status"] ?? "";

    if ($room_number === "" || $room_type === "") {
        $message = "กรุณากรอกข้อมูลให้ครบ";

    } elseif (!is_numeric($price) || $price < 0) {
        $message = "กรุณากรอกราคาห้องพักให้ถูกต้อง";

    } elseif (!in_array($status, ["ว่าง", "ไม่ว่าง"], true)) {
        $message = "สถานะห้องพักไม่ถูกต้อง";

    } else {

        $sql = "UPDATE rooms
                SET room_number = ?, room_type = ?, price = ?, status = ?
                WHERE id = ?";

        $update = $conn->prepare($sql);
        $update->execute([
            $room_number,
            $room_type,
            $price,
            $status,
            $id
        ]);

        header("Location: manage_rooms.php");
        exit;
    }
}

$fullname = htmlspecialchars($_SESSION["fullname"] ?? "ผู้ดูแลระบบ");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขข้อมูลห้องพัก | DMRP</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="tenant-home">

<div class="tenant-layout">

    <aside class="tenant-sidebar">

        <div class="tenant-brand">
            <h2>DMRP</h2>
            <p>Dormitory Management</p>
        </div>

        <div class="sidebar-label">เมนูหลัก</div>

        <nav class="tenant-nav">
            <a href="admin_dashboard.php">
                <span>⌂</span> หน้าหลัก
            </a>

            <a href="manage_rooms.php" class="active">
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
                <h2>แก้ไขข้อมูลห้องพัก</h2>
                <p>จัดการข้อมูลห้องพักภายในหอพัก</p>
            </div>

            <div class="tenant-user">
                <span><?= $fullname ?></span>
            </div>
        </header>

        <section class="tenant-section">

            <div class="tenant-welcome">
                <div>
                    <span class="welcome-tag">ROOM MANAGEMENT</span>
                    <h1>แก้ไขข้อมูลห้องพัก</h1>
                    <p>แก้ไขรายละเอียดของห้องพักที่เลือก</p>
                </div>

                <div class="welcome-decoration">▦</div>
            </div>

            <div class="room-form-card">

                <div class="room-form-heading">
                    <h2>ข้อมูลห้องพัก</h2>
                    <p>แก้ไขรายละเอียดห้องพักแล้วกดบันทึกการแก้ไข</p>
                </div>

                <?php if ($message !== ""): ?>
                    <div class="room-error">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">

                    <div class="room-form-grid">

                        <div class="room-form-group">
                            <label>เลขห้อง</label>
                            <input
                                type="text"
                                name="room_number"
                                value="<?= htmlspecialchars($room["room_number"]) ?>"
                                required
                            >
                        </div>

                        <div class="room-form-group">
                            <label>ประเภทห้อง</label>
                            <input
                                type="text"
                                name="room_type"
                                value="<?= htmlspecialchars($room["room_type"]) ?>"
                                required
                            >
                        </div>

                        <div class="room-form-group">
                            <label>ราคาห้องพัก (บาท/เดือน)</label>
                            <input
                                type="number"
                                name="price"
                                value="<?= htmlspecialchars($room["price"]) ?>"
                                min="0"
                                step="0.01"
                                required
                            >
                        </div>

                        <div class="room-form-group">
                            <label>สถานะห้องพัก</label>
                            <select name="status" required>
                                <option value="ว่าง" <?= $room["status"] === "ว่าง" ? "selected" : "" ?>>
                                    ว่าง
                                </option>

                                <option value="ไม่ว่าง" <?= $room["status"] === "ไม่ว่าง" ? "selected" : "" ?>>
                                    ไม่ว่าง
                                </option>
                            </select>
                        </div>

                    </div>

                    <div class="room-form-actions">

                        <a href="manage_rooms.php" class="room-cancel-btn">
                            ยกเลิก
                        </a>

                        <button type="submit" class="room-save-btn">
                            บันทึกการแก้ไข
                        </button>

                    </div>

                </form>

            </div>

        </section>

        <footer class="tenant-footer">
            © 2026 DMRP Dormitory Management System
        </footer>

    </main>

</div>

</body>
</html>
