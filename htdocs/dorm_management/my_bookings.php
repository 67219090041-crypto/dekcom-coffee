
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "tenant") {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare("
    SELECT
        bookings.id,
        bookings.booking_date,
        bookings.status,
        rooms.room_number,
        rooms.room_type,
        rooms.price
    FROM bookings
    INNER JOIN rooms ON bookings.room_id = rooms.id
    WHERE bookings.user_id = ?
    ORDER BY bookings.booking_date DESC
");

$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายการจองของฉัน | DMRP</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="tenant-container">

    <h1>รายการจองห้องพักของฉัน</h1>
    <p>ตรวจสอบสถานะคำขอจองห้องพัก</p>

    <?php if (count($bookings) > 0): ?>

        <?php foreach ($bookings as $booking): ?>

            <div class="room-card">

                <h2>ห้อง <?= htmlspecialchars($booking["room_number"]) ?></h2>

                <p>
                    ประเภทห้อง:
                    <?= htmlspecialchars($booking["room_type"]) ?>
                </p>

                <p>
                    ราคา:
                    <?= number_format($booking["price"], 2) ?> บาท / เดือน
                </p>

                <p>
                    วันที่จอง:
                    <?= htmlspecialchars($booking["booking_date"]) ?>
                </p>

                <p>
                    สถานะ:
                    <strong>
                        <?= htmlspecialchars($booking["status"]) ?>
                    </strong>
                </p>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p>คุณยังไม่มีรายการจองห้องพัก</p>

        <a href="booking_rooms.php">เลือกจองห้องพัก</a>

    <?php endif; ?>

    <br><br>
    <a href="tenant_dashboard.php">กลับหน้าหลัก</a>

</div>

</body>
</html>
