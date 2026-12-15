
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage_bills.php");
    exit;
}

$room_id = filter_var($_POST["room_id"] ?? "", FILTER_VALIDATE_INT);
$month = $_POST["month"] ?? "";

$water_previous = $_POST["water_previous"] ?? "";
$water_current = $_POST["water_current"] ?? "";
$electric_previous = $_POST["electric_previous"] ?? "";
$electric_current = $_POST["electric_current"] ?? "";

$water_rate = $_POST["water_rate"] ?? "";
$electric_rate = $_POST["electric_rate"] ?? "";

$values = [
    $water_previous,
    $water_current,
    $electric_previous,
    $electric_current,
    $water_rate,
    $electric_rate
];

foreach ($values as $value) {
    if ($value === "" || !is_numeric($value) || $value < 0) {
        $_SESSION["bill_message"] = "กรุณากรอกตัวเลขให้ถูกต้อง";
        $_SESSION["bill_message_type"] = "error";
        header("Location: manage_bills.php");
        exit;
    }
}

if (!$room_id || !preg_match('/^\d{4}-\d{2}$/', $month)) {
    $_SESSION["bill_message"] = "ข้อมูลห้องหรือเดือนไม่ถูกต้อง";
    $_SESSION["bill_message_type"] = "error";
    header("Location: manage_bills.php");
    exit;
}

if (
    $water_current < $water_previous ||
    $electric_current < $electric_previous
) {
    $_SESSION["bill_message"] = "เลขมิเตอร์ปัจจุบันต้องไม่น้อยกว่าครั้งก่อน";
    $_SESSION["bill_message_type"] = "error";
    header("Location: manage_bills.php");
    exit;
}

$stmt = $conn->prepare(
    "SELECT price FROM rooms WHERE id = ?"
);
$stmt->execute([$room_id]);
$room = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$room) {
    $_SESSION["bill_message"] = "ไม่พบห้องพัก";
    $_SESSION["bill_message_type"] = "error";
    header("Location: manage_bills.php");
    exit;
}

$water_cost = ($water_current - $water_previous) * $water_rate;
$electric_cost = ($electric_current - $electric_previous) * $electric_rate;

$room_price = $room["price"];
$total_amount = $room_price + $water_cost + $electric_cost;

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare(
        "INSERT INTO meter_records
        (room_id, month, water_previous, water_current,
         electric_previous, electric_current)
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    $stmt->execute([
        $room_id,
        $month,
        $water_previous,
        $water_current,
        $electric_previous,
        $electric_current
    ]);

    $stmt = $conn->prepare(
        "INSERT INTO bills
        (room_id, month, room_price, water_cost,
         electric_cost, total_amount)
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    $stmt->execute([
        $room_id,
        $month,
        $room_price,
        $water_cost,
        $electric_cost,
        $total_amount
    ]);

    $conn->commit();

    $_SESSION["bill_message"] = "สร้างบิลสำเร็จ!";
    $_SESSION["bill_message_type"] = "success";

} catch (PDOException $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    $_SESSION["bill_message"] = "สร้างบิลไม่สำเร็จ อาจมีบิลของห้องนี้ในเดือนดังกล่าวแล้ว";
    $_SESSION["bill_message_type"] = "error";
}

header("Location: manage_bills.php");
exit;
?>
