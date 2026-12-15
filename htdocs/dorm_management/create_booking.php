
<?php
session_start();
require_once "database.php";

date_default_timezone_set("Asia/Bangkok");

// ตรวจสอบสิทธิ์ผู้เช่า
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "tenant") {
    header("Location: index.php");
    exit;
}

// ต้องส่งข้อมูลด้วย POST เท่านั้น
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: room_info.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];
$room_id = filter_input(INPUT_POST, "room_id", FILTER_VALIDATE_INT);

$start_date = trim($_POST["start_date"] ?? "");
$end_date = trim($_POST["end_date"] ?? "");

function validDate($date) {
    $d = DateTime::createFromFormat("!Y-m-d", $date);
    return $d && $d->format("Y-m-d") === $date;
}

try {

    // ตรวจสอบข้อมูลห้อง
    if (!$room_id || $room_id <= 0) {
        throw new Exception("ข้อมูลห้องพักไม่ถูกต้อง");
    }

    // ตรวจสอบวันที่
    if (!validDate($start_date) || !validDate($end_date)) {
        throw new Exception("กรุณาเลือกวันที่เริ่มต้นและสิ้นสุดสัญญาให้ถูกต้อง");
    }

    $today = date("Y-m-d");

    if ($start_date < $today) {
        throw new Exception("วันที่เริ่มต้นสัญญาต้องไม่เป็นวันที่ผ่านมาแล้ว");
    }

    if ($end_date <= $start_date) {
        throw new Exception("วันที่สิ้นสุดสัญญาต้องอยู่หลังวันที่เริ่มต้น");
    }

    $conn->beginTransaction();

    // ล็อกห้องพัก
    $stmt = $conn->prepare("
        SELECT id, status
        FROM rooms
        WHERE id = ?
        FOR UPDATE
    ");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$room || $room["status"] !== "ว่าง") {
        throw new Exception("ห้องนี้ไม่ว่างแล้ว กรุณาเลือกห้องอื่น");
    }

    // ล็อกข้อมูลผู้เช่า
    $stmt = $conn->prepare("
        SELECT room_id
        FROM users
        WHERE id = ? AND role = 'tenant'
        FOR UPDATE
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !empty($user["room_id"])) {
        throw new Exception("คุณมีห้องพักอยู่แล้ว");
    }

    // ตรวจสอบคำขอจองที่ยังรออนุมัติ
    $stmt = $conn->prepare("
        SELECT id
        FROM bookings
        WHERE user_id = ?
        AND status = 'รออนุมัติ'
        LIMIT 1
    ");
    $stmt->execute([$user_id]);

    if ($stmt->fetch()) {
        throw new Exception("คุณมีคำขอจองที่รออนุมัติอยู่แล้ว");
    }

    // ตรวจสอบว่าห้องมีผู้จองรออนุมัติหรือไม่
    $stmt = $conn->prepare("
        SELECT id
        FROM bookings
        WHERE room_id = ?
        AND status = 'รออนุมัติ'
        LIMIT 1
    ");
    $stmt->execute([$room_id]);

    if ($stmt->fetch()) {
        throw new Exception("ห้องนี้มีผู้จองแล้ว กรุณาเลือกห้องอื่น");
    }

    // บันทึกคำขอจองพร้อมวันที่เสนอ
    $stmt = $conn->prepare("
        INSERT INTO bookings (
            user_id,
            room_id,
            proposed_start_date,
            proposed_end_date,
            status
        )
        VALUES (?, ?, ?, ?, 'รออนุมัติ')
    ");

    $stmt->execute([
        $user_id,
        $room_id,
        $start_date,
        $end_date
    ]);

    $conn->commit();

    $_SESSION["booking_message"] =
        "ส่งคำขอจองห้องพักเรียบร้อยแล้ว กรุณารอผู้ดูแลระบบอนุมัติ";

} catch (Throwable $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    $_SESSION["booking_message"] = $e instanceof PDOException
        ? "เกิดข้อผิดพลาดในการบันทึก กรุณาลองใหม่อีกครั้ง"
        : $e->getMessage();
}

header("Location: room_info.php");
exit;
