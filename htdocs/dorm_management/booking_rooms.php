
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "tenant") {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION["user_id"];

// ดึงข้อมูลห้องที่ว่าง
$stmt = $conn->prepare("
    SELECT * FROM rooms
    WHERE status = 'ว่าง'
    ORDER BY room_number ASC
");
$stmt->execute();
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ตรวจสอบว่าผู้เช่ามีห้องอยู่แล้วหรือไม่
$stmt = $conn->prepare("
    SELECT room_id FROM users WHERE id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$hasRoom = !empty($user["room_id"]);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จองห้องพัก | DMRP</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="tenant-container">
    <h1>จองห้องพัก</h1>
    <p>เลือกห้องพักที่ต้องการจอง</p>

    <?php if ($hasRoom): ?>
        <p>คุณมีห้องพักอยู่แล้ว ไม่สามารถจองห้องเพิ่มได้</p>
    <?php elseif (count($rooms) > 0): ?>

        <div class="room-list">
            <?php foreach ($rooms as $room): ?>
                <div class="room-card">
                    <h2>ห้อง <?= htmlspecialchars($room["room_number"]) ?></h2>

                    <p>ประเภท: <?= htmlspecialchars($room["room_type"]) ?></p>

                    <p>
                        ราคา:
                        <?= number_format($room["price"], 2) ?> บาท / เดือน
                    </p>

                    <p>สถานะ: <?= htmlspecialchars($room["status"]) ?></p>

                    <form action="create_booking.php" method="POST">
                        <input
                            type="hidden"
                            name="room_id"
                            value="<?= $room["id"] ?>"
                        >

                        <button type="submit">
                            จองห้องนี้
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <p>ขณะนี้ไม่มีห้องพักว่าง</p>
    <?php endif; ?>

    <a href="tenant_dashboard.php">กลับหน้าหลัก</a>
</div>

</body>
</html>
