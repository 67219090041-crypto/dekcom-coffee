
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: index.php");
    exit;
}

$message = "";
$messageType = "";

if (empty($_SESSION["room_token"])) {
    $_SESSION["room_token"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// รับข้อความแจ้งเตือน
if (isset($_GET["msg"])) {
    $messages = [
        "added" => ["เพิ่มห้องพักเรียบร้อยแล้ว", "success"],
        "updated" => ["แก้ไขข้อมูลห้องพักเรียบร้อยแล้ว", "success"],
        "deleted" => ["ลบห้องพักเรียบร้อยแล้ว", "success"]
    ];

    if (isset($messages[$_GET["msg"]])) {
        $message = $messages[$_GET["msg"]][0];
        $messageType = $messages[$_GET["msg"]][1];
    }
}

// ประมวลผล POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["room_token"] ?? "";

    if (!hash_equals($_SESSION["room_token"], $token)) {
        $message = "คำขอไม่ถูกต้อง กรุณาลองใหม่";
        $messageType = "error";

    } else {

        $action = $_POST["action"] ?? "";

        // เพิ่มห้องพัก
        if ($action === "add") {

            $roomNumber = trim($_POST["room_number"] ?? "");
            $roomType = trim($_POST["room_type"] ?? "");
            $price = filter_var($_POST["price"] ?? "", FILTER_VALIDATE_FLOAT);

            if ($roomNumber === "" || $roomType === "" || $price === false || $price <= 0) {
                $message = "กรุณากรอกข้อมูลให้ครบถ้วนและถูกต้อง";
                $messageType = "error";

            } else {
                try {
                    $check = $conn->prepare(
                        "SELECT id FROM rooms WHERE room_number = ?"
                    );
                    $check->execute([$roomNumber]);

                    if ($check->fetch()) {
                        $message = "เลขห้องนี้มีอยู่แล้ว";
                        $messageType = "error";
                    } else {
                        $stmt = $conn->prepare("
                            INSERT INTO rooms (room_number, room_type, price, status)
                            VALUES (?, ?, ?, 'ว่าง')
                        ");
                        $stmt->execute([$roomNumber, $roomType, $price]);

                        $_SESSION["room_token"] = bin2hex(random_bytes(32));

                        header("Location: manage_rooms.php?msg=added");
                        exit;
                    }

                } catch (PDOException $error) {
                    $message = "เกิดข้อผิดพลาดในการเพิ่มห้องพัก";
                    $messageType = "error";
                }
            }
        }

        // แก้ไขห้องพัก
        elseif ($action === "update") {

            $roomId = filter_var($_POST["room_id"] ?? "", FILTER_VALIDATE_INT);
            $roomNumber = trim($_POST["room_number"] ?? "");
            $roomType = trim($_POST["room_type"] ?? "");
            $price = filter_var($_POST["price"] ?? "", FILTER_VALIDATE_FLOAT);

            if (!$roomId || $roomNumber === "" || $roomType === "" || $price === false || $price <= 0) {
                $message = "กรุณากรอกข้อมูลให้ครบถ้วนและถูกต้อง";
                $messageType = "error";

            } else {
                try {
                    $check = $conn->prepare("
                        SELECT id FROM rooms
                        WHERE room_number = ? AND id != ?
                    ");
                    $check->execute([$roomNumber, $roomId]);

                    if ($check->fetch()) {
                        $message = "เลขห้องนี้ถูกใช้แล้ว";
                        $messageType = "error";

                    } else {
                        $stmt = $conn->prepare("
                            UPDATE rooms
                            SET room_number = ?, room_type = ?, price = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $roomNumber,
                            $roomType,
                            $price,
                            $roomId
                        ]);

                        $_SESSION["room_token"] = bin2hex(random_bytes(32));

                        header("Location: manage_rooms.php?msg=updated");
                        exit;
                    }

                } catch (PDOException $error) {
                    $message = "เกิดข้อผิดพลาดในการแก้ไขห้องพัก";
                    $messageType = "error";
                }
            }
        }

        // ลบห้องพัก
        elseif ($action === "delete") {

            $roomId = filter_var($_POST["room_id"] ?? "", FILTER_VALIDATE_INT);

            if (!$roomId) {
                $message = "ไม่พบข้อมูลห้องพัก";
                $messageType = "error";

            } else {
                try {
                    $conn->beginTransaction();

                    // ล็อกข้อมูลห้องก่อนตรวจสอบ
                    $stmt = $conn->prepare("
                        SELECT id FROM rooms
                        WHERE id = ?
                        FOR UPDATE
                    ");
                    $stmt->execute([$roomId]);

                    if (!$stmt->fetch()) {
                        throw new Exception("ไม่พบห้องพักที่ต้องการลบ");
                    }

                    // ตรวจสอบว่ามีผู้เช่าอยู่หรือไม่
                    $checkUser = $conn->prepare("
                        SELECT id FROM users
                        WHERE room_id = ?
                        LIMIT 1
                    ");
                    $checkUser->execute([$roomId]);

                    if ($checkUser->fetch()) {
                        throw new Exception("ไม่สามารถลบได้ เนื่องจากมีผู้เช่าอยู่ในห้องนี้");
                    }

                    // ตรวจสอบประวัติการจองทุกสถานะ
                    $checkBooking = $conn->prepare("
                        SELECT id FROM bookings
                        WHERE room_id = ?
                        LIMIT 1
                    ");
                    $checkBooking->execute([$roomId]);

                    if ($checkBooking->fetch()) {
                        throw new Exception("ไม่สามารถลบได้ เนื่องจากห้องนี้มีประวัติการจองอยู่");
                    }

                    $delete = $conn->prepare("
                        DELETE FROM rooms WHERE id = ?
                    ");
                    $delete->execute([$roomId]);

                    $conn->commit();

                    $_SESSION["room_token"] = bin2hex(random_bytes(32));

                    header("Location: manage_rooms.php?msg=deleted");
                    exit;

                } catch (Exception $error) {

                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }

                    $message = $error->getMessage();
                    $messageType = "error";
                }
            }
        }
    }
}

// ตรวจสอบห้องที่กำลังแก้ไข
$editingRoom = null;
$editId = filter_input(INPUT_GET, "edit", FILTER_VALIDATE_INT);

if ($editId) {
    $stmt = $conn->prepare("
        SELECT id, room_number, room_type, price
        FROM rooms
        WHERE id = ?
    ");
    $stmt->execute([$editId]);
    $editingRoom = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$editingRoom) {
        $message = "ไม่พบห้องพักที่ต้องการแก้ไข";
        $messageType = "error";
    }
}

// ดึงรายการห้องพัก
$stmt = $conn->query("
    SELECT
        r.id,
        r.room_number,
        r.room_type,
        r.price,
        r.status,
        CASE
            WHEN EXISTS (
                SELECT 1 FROM users u
                WHERE u.room_id = r.id
            ) THEN 'ไม่ว่าง'
            WHEN EXISTS (
                SELECT 1 FROM bookings b
                WHERE b.room_id = r.id
                AND b.status = 'รออนุมัติ'
            ) THEN 'มีผู้จองแล้ว'
            ELSE r.status
        END AS display_status
    FROM rooms r
    ORDER BY r.room_number ASC
");
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>จัดการห้องพัก | DMRP</title>
<link rel="stylesheet" href="style.css">

<style>
.room-container {
    max-width: 1100px;
    margin: 25px auto;
}

.room-card {
    background: white;
    padding: 25px;
    border-radius: 16px;
    margin-bottom: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
}

.room-form-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
}

.room-form-grid label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
}

.room-form-grid input,
.room-form-grid select {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce2ec;
    border-radius: 9px;
    box-sizing: border-box;
}

.room-submit {
    margin-top: 20px;
    padding: 12px 22px;
    border: none;
    border-radius: 9px;
    background: #f28b24;
    color: white;
    cursor: pointer;
    font-weight: bold;
}

.room-submit:hover {
    background: #df7611;
}

.room-cancel {
    display: inline-block;
    margin-left: 10px;
    color: #64748b;
    text-decoration: none;
}

.room-message {
    padding: 13px;
    border-radius: 9px;
    margin: 15px 0;
}

.room-message.success {
    background: #e4f8ed;
    color: #16834a;
}

.room-message.error {
    background: #ffeded;
    color: #c62828;
}

.room-table-wrap {
    overflow-x: auto;
}

.room-table {
    width: 100%;
    border-collapse: collapse;
}

.room-table th,
.room-table td {
    padding: 15px;
    border-bottom: 1px solid #edf0f5;
    text-align: left;
    white-space: nowrap;
}

.room-table th {
    background: #f8f9fc;
}

.room-status {
    font-weight: bold;
}

.room-actions {
    display: flex;
    gap: 8px;
    align-items: center;
}

.room-edit-btn,
.room-delete-btn {
    display: inline-block;
    padding: 8px 13px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
    border: none;
    cursor: pointer;
}

.room-edit-btn {
    background: #e8f1ff;
    color: #2563eb;
}

.room-edit-btn:hover {
    background: #d4e5ff;
}

.room-delete-btn {
    background: #ffeded;
    color: #dc2626;
}

.room-delete-btn:hover {
    background: #ffdada;
}

.room-editing {
    border: 2px solid #f28b24;
}

@media(max-width:700px) {
    .room-form-grid {
        grid-template-columns: 1fr;
    }

    .room-card {
        padding: 18px;
    }
}
</style>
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
                <h1>จัดการห้องพัก</h1>
                <p>เพิ่ม แก้ไข ลบ และตรวจสอบข้อมูลห้องพักภายในหอ</p>
            </div>

            <div class="tenant-user">
                <div class="user-avatar">
                    <?= e(mb_substr($_SESSION["fullname"] ?? "A", 0, 1, "UTF-8")) ?>
                </div>
                <div>
                    <strong><?= e($_SESSION["fullname"] ?? "ผู้ดูแลระบบ") ?></strong>
                    <span>ผู้ดูแลระบบ</span>
                </div>
            </div>
        </header>

        <div class="room-container">

            <!-- ฟอร์มเพิ่มและแก้ไข -->
            <section class="room-card <?= $editingRoom ? 'room-editing' : '' ?>">

                <h2>
                    <?= $editingRoom ? "แก้ไขข้อมูลห้องพัก" : "เพิ่มห้องพักใหม่" ?>
                </h2>

                <?php if ($message !== ""): ?>
                    <div class="room-message <?= e($messageType) ?>">
                        <?= e($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">

                    <input type="hidden"
                           name="room_token"
                           value="<?= e($_SESSION["room_token"]) ?>">

                    <input type="hidden"
                           name="action"
                           value="<?= $editingRoom ? 'update' : 'add' ?>">

                    <?php if ($editingRoom): ?>
                        <input type="hidden"
                               name="room_id"
                               value="<?= (int)$editingRoom["id"] ?>">
                    <?php endif; ?>

                    <div class="room-form-grid">

                        <div>
                            <label>เลขห้อง</label>
                            <input
                                type="text"
                                name="room_number"
                                placeholder="เช่น 101"
                                value="<?= e($editingRoom["room_number"] ?? "") ?>"
                                required
                            >
                        </div>

                        <div>
                            <label>ประเภทห้อง</label>
                            <select name="room_type" required>
                                <option value="">เลือกประเภทห้อง</option>

                                <option value="ธรรมด"
                                    <?= ($editingRoom["room_type"] ?? "") === "ธรรมด" ? "selected" : "" ?>>
                                    ธรรมดา
                                </option>

                                <option value="VIP"
                                    <?= ($editingRoom["room_type"] ?? "") === "VIP" ? "selected" : "" ?>>
                                    VIP
                                </option>

                                <option value="VVIP"
                                    <?= ($editingRoom["room_type"] ?? "") === "VVIP" ? "selected" : "" ?>>
                                    VVIP
                                </option>
                            </select>
                        </div>

                        <div>
                            <label>ค่าเช่าต่อเดือน (บาท)</label>
                            <input
                                type="number"
                                name="price"
                                min="1"
                                step="0.01"
                                placeholder="เช่น 3000"
                                value="<?= e($editingRoom["price"] ?? "") ?>"
                                required
                            >
                        </div>

                    </div>

                    <button type="submit" class="room-submit">
                        <?= $editingRoom ? "บันทึกการแก้ไข" : "+ เพิ่มห้องพัก" ?>
                    </button>

                    <?php if ($editingRoom): ?>
                        <a href="manage_rooms.php" class="room-cancel">
                            ยกเลิก
                        </a>
                    <?php endif; ?>

                </form>

            </section>

            <!-- ตารางห้องพัก -->
            <section class="room-card">

                <h2>รายการห้องพักทั้งหมด</h2>

                <div class="room-table-wrap">

                    <table class="room-table">

                        <thead>
                            <tr>
                                <th>เลขห้อง</th>
                                <th>ประเภทห้อง</th>
                                <th>ค่าเช่าต่อเดือน</th>
                                <th>สถานะ</th>
                                <th>จัดการ</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (count($rooms) > 0): ?>

                            <?php foreach ($rooms as $room): ?>

                                <tr>

                                    <td>
                                        <?= e($room["room_number"]) ?>
                                    </td>

                                    <td>
                                        <?= e($room["room_type"]) ?>
                                    </td>

                                    <td>
                                        <?= number_format((float)$room["price"], 2) ?> บาท
                                    </td>

                                    <td class="room-status">
                                        <?= e($room["display_status"]) ?>
                                    </td>

                                    <td>

                                        <div class="room-actions">

                                            <a
                                                href="manage_rooms.php?edit=<?= (int)$room["id"] ?>"
                                                class="room-edit-btn"
                                            >
                                                ✎ แก้ไข
                                            </a>

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('ยืนยันที่จะลบห้อง <?= e($room["room_number"]) ?> ใช่หรือไม่?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="room_token"
                                                    value="<?= e($_SESSION["room_token"]) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="delete"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="room_id"
                                                    value="<?= (int)$room["id"] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="room-delete-btn"
                                                >
                                                    ลบ
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5">ยังไม่มีข้อมูลห้องพัก</td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </div>

        <footer class="tenant-footer">
            Dormitory Management and Maintenance Request Platform
            <span>DMRP Admin Portal</span>
        </footer>

    </main>

</div>

</body>
</html>
