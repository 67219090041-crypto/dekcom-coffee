<?php
session_start();
require_once "database.php";

// ตรวจสอบสิทธิ์ Admin
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: index.php");
    exit;
}

date_default_timezone_set("Asia/Bangkok");

$message = "";
$messageType = "";

// สร้าง CSRF Token
if (empty($_SESSION["booking_token"])) {
    $_SESSION["booking_token"] = bin2hex(random_bytes(32));
}

// ป้องกัน HTML Injection
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// ตรวจสอบรูปแบบวันที่
function validLeaseDate($date) {
    if (!is_string($date) || $date === "") {
        return false;
    }

    $dateObject = DateTime::createFromFormat("!Y-m-d", $date);

    return $dateObject && $dateObject->format("Y-m-d") === $date;
}

// แปลงวันที่
function thaiDate($date) {
    if (empty($date)) {
        return "-";
    }

    $timestamp = strtotime($date);

    return $timestamp ? date("d/m/Y", $timestamp) : "-";
}

// รับคำสั่งอนุมัติหรือปฏิเสธ
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";

    if (!is_string($token) || !hash_equals($_SESSION["booking_token"], $token)) {

        $message = "คำขอไม่ถูกต้อง กรุณาลองใหม่";
        $messageType = "error";

    } else {

        $booking_id = filter_input(INPUT_POST, "booking_id", FILTER_VALIDATE_INT);
        $action = $_POST["action"] ?? "";

        if (!$booking_id || !in_array($action, ["approve", "reject"], true)) {

            $message = "ข้อมูลไม่ถูกต้อง";
            $messageType = "error";

        } else {

            $leaseStartDate = trim($_POST["lease_start_date"] ?? "");
            $leaseEndDate = trim($_POST["lease_end_date"] ?? "");

            // ตรวจสอบวันที่ก่อนอนุมัติ
            if (
                $action === "approve" &&
                (
                    !validLeaseDate($leaseStartDate) ||
                    !validLeaseDate($leaseEndDate) ||
                    $leaseEndDate <= $leaseStartDate
                )
            ) {

                $message = "กรุณากำหนดวันที่เริ่มต้นและสิ้นสุดสัญญาให้ถูกต้อง";
                $messageType = "error";

            } else {

                try {

                    $conn->beginTransaction();

                    // ล็อกรายการจอง
                    $stmt = $conn->prepare("
                        SELECT id, user_id, room_id, status
                        FROM bookings
                        WHERE id = ?
                        FOR UPDATE
                    ");
                    $stmt->execute([$booking_id]);
                    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$booking || $booking["status"] !== "รออนุมัติ") {
                        throw new Exception("รายการจองนี้ถูกดำเนินการแล้ว");
                    }

                    if ($action === "approve") {

                        // ล็อกข้อมูลห้อง
                        $stmt = $conn->prepare("
                            SELECT id, status
                            FROM rooms
                            WHERE id = ?
                            FOR UPDATE
                        ");
                        $stmt->execute([$booking["room_id"]]);
                        $room = $stmt->fetch(PDO::FETCH_ASSOC);

                        // ล็อกข้อมูลผู้เช่า
                        $stmt = $conn->prepare("
                            SELECT id, room_id
                            FROM users
                            WHERE id = ? AND role = 'tenant'
                            FOR UPDATE
                        ");
                        $stmt->execute([$booking["user_id"]]);
                        $tenant = $stmt->fetch(PDO::FETCH_ASSOC);

                        if (!$room || $room["status"] !== "ว่าง") {
                            throw new Exception("ห้องนี้ไม่ว่างแล้ว ไม่สามารถอนุมัติได้");
                        }

                        if (!$tenant || !empty($tenant["room_id"])) {
                            throw new Exception("ผู้เช่ามีห้องพักอยู่แล้ว ไม่สามารถอนุมัติได้");
                        }

                        // ตรวจสอบว่ามีผู้เช่าคนอื่นอยู่ในห้องหรือไม่
                        $stmt = $conn->prepare("
                            SELECT id
                            FROM users
                            WHERE room_id = ? AND id <> ?
                            LIMIT 1
                        ");
                        $stmt->execute([
                            $booking["room_id"],
                            $booking["user_id"]
                        ]);

                        if ($stmt->fetch()) {
                            throw new Exception("ห้องนี้มีผู้เช่าอยู่แล้ว ไม่สามารถอนุมัติได้");
                        }

                        // กำหนดห้องให้ผู้เช่า
                        $stmt = $conn->prepare("
                            UPDATE users
                            SET room_id = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $booking["room_id"],
                            $booking["user_id"]
                        ]);

                        // เปลี่ยนสถานะห้อง
                        $stmt = $conn->prepare("
                            UPDATE rooms
                            SET status = 'ไม่ว่าง'
                            WHERE id = ?
                        ");
                        $stmt->execute([$booking["room_id"]]);

                        // อนุมัติพร้อมบันทึกวันที่สัญญา
                        $stmt = $conn->prepare("
                            UPDATE bookings
                            SET
                                status = 'อนุมัติแล้ว',
                                lease_start_date = ?,
                                lease_end_date = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $leaseStartDate,
                            $leaseEndDate,
                            $booking_id
                        ]);

                        $message = "อนุมัติการจองและกำหนดระยะเวลาสัญญาเรียบร้อยแล้ว";
                        $messageType = "success";

                    } else {

                        // ปฏิเสธคำขอจอง
                        $stmt = $conn->prepare("
                            UPDATE bookings
                            SET status = 'ปฏิเสธ'
                            WHERE id = ?
                        ");
                        $stmt->execute([$booking_id]);

                        $message = "ปฏิเสธคำขอจองเรียบร้อยแล้ว";
                        $messageType = "success";
                    }

                    $conn->commit();

                    // เปลี่ยน Token หลังดำเนินการ
                    $_SESSION["booking_token"] = bin2hex(random_bytes(32));

                } catch (Throwable $e) {

                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }

                    $message = $e instanceof PDOException
                        ? "เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่"
                        : $e->getMessage();

                    $messageType = "error";
                }
            }
        }
    }
}

// ดึงรายการจองทั้งหมด
$stmt = $conn->query("
    SELECT
        bookings.id,
        bookings.booking_date,
        bookings.proposed_start_date,
        bookings.proposed_end_date,
        bookings.lease_start_date,
        bookings.lease_end_date,
        bookings.status,
        users.username,
        users.fullname,
        rooms.room_number,
        rooms.room_type,
        rooms.price
    FROM bookings
    INNER JOIN users ON bookings.user_id = users.id
    INNER JOIN rooms ON bookings.room_id = rooms.id
    ORDER BY bookings.booking_date DESC
");

$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// นับจำนวนแต่ละสถานะ
$totalBookings = count($bookings);
$pendingCount = 0;
$approvedCount = 0;
$rejectedCount = 0;

foreach ($bookings as $item) {
    if ($item["status"] === "รออนุมัติ") {
        $pendingCount++;
    } elseif ($item["status"] === "อนุมัติแล้ว") {
        $approvedCount++;
    } elseif ($item["status"] === "ปฏิเสธ") {
        $rejectedCount++;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>จัดการคำขอจองห้องพัก | DMRP</title>

    <link rel="stylesheet" href="style.css">

    <style>
        .booking-page {
            width: 100%;
            max-width: 100%;
        }

        .booking-page .tenant-welcome {
            margin-bottom: 25px;
        }

        .booking-alert {
            padding: 15px 20px;
            margin-bottom: 22px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            font-weight: 600;
        }

        .booking-alert.success {
            color: #16834c;
            background: #eaf8f0;
            border: 1px solid #bce8ce;
        }

        .booking-alert.error {
            color: #c03939;
            background: #fff0f0;
            border: 1px solid #f5caca;
        }

        .booking-alert-icon {
            width: 30px;
            height: 30px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255,255,255,0.7);
            font-size: 16px;
        }

        .booking-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .booking-stat-card {
            min-width: 0;
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 22px;
            background: #ffffff;
            border: 1px solid #e9edf2;
            border-radius: 15px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.035);
            transition: 0.2s ease;
        }

        .booking-stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 22px rgba(15, 23, 42, 0.07);
        }

        .booking-stat-icon {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            background: #fff1df;
            color: #e58a22;
            font-size: 23px;
            font-weight: bold;
        }

        .booking-stat-icon.pending {
            background: #fff5df;
            color: #d99119;
        }

        .booking-stat-icon.approved {
            background: #e7f8ef;
            color: #23945b;
        }

        .booking-stat-icon.rejected {
            background: #ffeded;
            color: #d64b4b;
        }

        .booking-stat-info {
            min-width: 0;
        }

        .booking-stat-info span {
            display: block;
            color: #7b8492;
            font-size: 13px;
            margin-bottom: 5px;
        }

        .booking-stat-info strong {
            display: block;
            color: #263445;
            font-size: 25px;
            font-weight: 700;
            line-height: 1.2;
        }

        .booking-list-section {
            margin-top: 5px;
        }

        .booking-list-section .section-heading {
            margin-bottom: 22px;
        }

        .booking-list-section .section-heading h2 {
            color: #263445;
        }

        .booking-admin-list {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .booking-admin-card {
            width: 100%;
            padding: 23px;
            background: #ffffff;
            border: 1px solid #e7ebf0;
            border-radius: 15px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.035);
            transition: 0.2s ease;
        }

        .booking-admin-card:hover {
            border-color: #f4c99d;
            box-shadow: 0 9px 22px rgba(15, 23, 42, 0.06);
        }

        .booking-admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding-bottom: 18px;
            border-bottom: 1px solid #edf0f3;
        }

        .booking-room-heading {
            display: flex;
            align-items: center;
            gap: 13px;
            min-width: 0;
        }

        .booking-room-icon {
            width: 47px;
            height: 47px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            background: #fff1df;
            color: #e58a22;
            font-size: 23px;
        }

        .booking-room-heading h3 {
            margin: 0 0 5px;
            color: #263445;
            font-size: 17px;
            font-weight: 700;
        }

        .booking-room-heading span {
            color: #8993a1;
            font-size: 13px;
        }

        .booking-status-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            padding: 7px 14px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .booking-status-badge.pending {
            color: #bd8014;
            background: #fff5df;
        }

        .booking-status-badge.approved {
            color: #16834c;
            background: #e7f8ef;
        }

        .booking-status-badge.rejected {
            color: #cc4141;
            background: #ffeded;
        }

        .booking-admin-details {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
            padding: 21px 0;
        }

        .booking-detail-item {
            min-width: 0;
        }

        .booking-detail-item span {
            display: block;
            margin-bottom: 7px;
            color: #8b95a2;
            font-size: 12px;
        }

        .booking-detail-item strong {
            display: block;
            color: #344054;
            font-size: 14px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .booking-admin-actions {
            padding-top: 17px;
            border-top: 1px solid #edf0f3;
        }

        .booking-admin-actions form {
            display: block;
        }

        .booking-admin-actions button {
            width: auto;
            min-width: 145px;
            min-height: 40px;
            margin: 0;
            padding: 10px 18px;
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .booking-approve-btn {
            color: #ffffff;
            background: #e58a22;
            border: 1px solid #e58a22;
        }

        .booking-approve-btn:hover {
            background: #cf7411;
            border-color: #cf7411;
        }

        .booking-reject-btn {
            color: #d34b4b;
            background: #ffffff;
            border: 1px solid #f0caca;
        }

        .booking-reject-btn:hover {
            background: #fff1f1;
        }

        .lease-date-fields {
            width: 100%;
            margin-bottom: 20px;
            padding: 18px;
            background: #fffaf4;
            border: 1px solid #f2dfc9;
            border-radius: 12px;
            box-sizing: border-box;
        }

        .lease-date-fields h4 {
            margin: 0 0 7px;
            color: #344054;
            font-size: 15px;
        }

        .lease-date-fields p {
            margin: 0 0 16px;
            color: #8993a1;
            font-size: 13px;
        }

        .lease-date-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .lease-date-grid label {
            display: block;
            margin-bottom: 7px;
            color: #475467;
            font-size: 13px;
            font-weight: 600;
        }

        .lease-date-grid input {
            width: 100%;
            min-height: 43px;
            padding: 9px 12px;
            border: 1px solid #dfe3e8;
            border-radius: 8px;
            background: #ffffff;
            color: #344054;
            font-family: inherit;
            font-size: 14px;
            box-sizing: border-box;
        }

        .lease-date-grid input:focus {
            outline: none;
            border-color: #e58a22;
            box-shadow: 0 0 0 3px rgba(229, 138, 34, 0.12);
        }

        .booking-action-buttons {
            display: flex;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 10px;
        }

        .booking-contract-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            min-height: 42px;
            padding: 10px 17px;
            color: #ffffff;
            background: #e58a22;
            border: 1px solid #e58a22;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.2s ease;
        }

        .booking-contract-link:hover {
            color: #ffffff;
            background: #cf7411;
            border-color: #cf7411;
        }

        .booking-empty {
            padding: 55px 20px;
            text-align: center;
            background: #ffffff;
            border: 1px solid #e7ebf0;
            border-radius: 15px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.035);
        }

        .booking-empty-icon {
            width: 65px;
            height: 65px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 17px;
            border-radius: 17px;
            background: #fff1df;
            color: #e58a22;
            font-size: 29px;
        }

        .booking-empty h3 {
            margin: 0 0 9px;
            color: #344054;
            font-size: 17px;
        }

        .booking-empty p {
            margin: 0;
            color: #8b95a2;
            font-size: 13px;
        }

        @media (max-width: 1100px) {
            .booking-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .booking-admin-details {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .booking-stats {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .booking-stat-card {
                padding: 17px;
            }

            .booking-admin-card {
                padding: 17px;
            }

            .booking-admin-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .booking-admin-details {
                grid-template-columns: 1fr 1fr;
                gap: 17px 12px;
            }

            .lease-date-grid {
                grid-template-columns: 1fr;
            }

            .booking-action-buttons {
                flex-direction: column;
                align-items: stretch;
            }

            .booking-action-buttons button {
                width: 100%;
            }

            .booking-contract-link {
                width: 100%;
                box-sizing: border-box;
            }

            .booking-empty {
                padding: 40px 15px;
            }
        }

        @media (max-width: 380px) {
            .booking-admin-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body class="tenant-home">

<div class="tenant-layout">

    <!-- SIDEBAR -->
    <aside class="tenant-sidebar">

        <div class="tenant-brand">
            <div class="brand-icon">DMRP</div>

            <div>
                <h2>DMRP</h2>
                <span>Dormitory Management</span>
            </div>
        </div>

        <div class="sidebar-label">MAIN MENU</div>

        <nav class="tenant-nav">

            <a href="admin_dashboard.php">
                <span>⌂</span>
                หน้าหลัก
            </a>

            <a href="manage_rooms.php">
                <span>▦</span>
                จัดการห้องพัก
            </a>

            <a href="manage_bookings.php" class="active">
                <span>☷</span>
                จัดการคำขอจองห้องพัก
            </a>

            <a href="manage_users.php">
                <span>♙</span>
                จัดการผู้เช่า
            </a>

            <a href="manage_bills.php">
                <span>฿</span>
                จัดการบิลค่าน้ำค่าไฟ
            </a>

            <a href="manage_payments.php">
                <span>✓</span>
                ตรวจสอบการชำระเงิน
            </a>

            <a href="payment_history.php">
                <span>☷</span>
                ประวัติการชำระเงิน
            </a>

            <a href="manage_reports.php">
                <span>＋</span>
                จัดการปัญหาที่แจ้ง
            </a>

        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php" class="tenant-logout">
                <span>↪</span>
                ออกจากระบบ
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="tenant-main">

        <!-- TOPBAR -->
        <header class="tenant-topbar">

            <div>
                <h1>จัดการคำขอจองห้องพัก</h1>
                <p>ตรวจสอบและจัดการคำขอจองจากผู้เช่า</p>
            </div>

            <div class="tenant-user">
                <div class="user-avatar">A</div>

                <div>
                    <strong>ผู้ดูแลระบบ</strong>
                    <span>Administrator</span>
                </div>
            </div>

        </header>

        <div class="booking-page">

            <!-- WELCOME BANNER -->
            <section class="tenant-welcome">

                <div>
                    <span class="welcome-tag">BOOKING MANAGEMENT</span>
                    <h2>รายการจองห้องพัก</h2>
                    <p>จัดการคำขอจอง ตรวจสอบข้อมูล และอนุมัติการเข้าพัก</p>
                </div>

                <div class="welcome-decoration">DMRP</div>

            </section>

            <!-- MESSAGE -->
            <?php if ($message !== ""): ?>

                <div class="booking-alert <?= e($messageType) ?>">

                    <div class="booking-alert-icon">
                        <?= $messageType === "success" ? "✓" : "!" ?>
                    </div>

                    <div><?= e($message) ?></div>

                </div>

            <?php endif; ?>

            <!-- STATISTICS -->
            <section class="booking-stats">

                <div class="booking-stat-card">
                    <div class="booking-stat-icon">☷</div>
                    <div class="booking-stat-info">
                        <span>รายการจองทั้งหมด</span>
                        <strong><?= $totalBookings ?></strong>
                    </div>
                </div>

                <div class="booking-stat-card">
                    <div class="booking-stat-icon pending">◷</div>
                    <div class="booking-stat-info">
                        <span>รออนุมัติ</span>
                        <strong><?= $pendingCount ?></strong>
                    </div>
                </div>

                <div class="booking-stat-card">
                    <div class="booking-stat-icon approved">✓</div>
                    <div class="booking-stat-info">
                        <span>อนุมัติแล้ว</span>
                        <strong><?= $approvedCount ?></strong>
                    </div>
                </div>

                <div class="booking-stat-card">
                    <div class="booking-stat-icon rejected">×</div>
                    <div class="booking-stat-info">
                        <span>ปฏิเสธ</span>
                        <strong><?= $rejectedCount ?></strong>
                    </div>
                </div>

            </section>

            <!-- BOOKING LIST -->
            <section class="tenant-section booking-list-section">

                <div class="section-heading">
                    <div>
                        <h2>รายการจองทั้งหมด</h2>
                        <p>รายละเอียดคำขอจองห้องพักจากผู้เช่า</p>
                    </div>
                </div>

                <?php if ($totalBookings > 0): ?>

                    <div class="booking-admin-list">

                        <?php foreach ($bookings as $booking): ?>

                            <?php
                            $statusClass = "pending";

                            if ($booking["status"] === "อนุมัติแล้ว") {
                                $statusClass = "approved";
                            } elseif ($booking["status"] === "ปฏิเสธ") {
                                $statusClass = "rejected";
                            }
                            ?>

                            <article class="booking-admin-card">

                                <!-- CARD HEADER -->
                                <div class="booking-admin-header">

                                    <div class="booking-room-heading">

                                        <div class="booking-room-icon">⌂</div>

                                        <div>
                                            <h3>
                                                ห้อง <?= e($booking["room_number"]) ?>
                                            </h3>

                                            <span>
                                                <?= e($booking["room_type"]) ?>
                                            </span>
                                        </div>

                                    </div>

                                    <span class="booking-status-badge <?= e($statusClass) ?>">
                                        <?= e($booking["status"]) ?>
                                    </span>

                                </div>

                                <!-- BOOKING DETAILS -->
                                <div class="booking-admin-details">

                                    <div class="booking-detail-item">
                                        <span>ชื่อผู้จอง</span>
                                        <strong><?= e($booking["fullname"]) ?></strong>
                                    </div>

                                    <div class="booking-detail-item">
                                        <span>ชื่อบัญชี</span>
                                        <strong><?= e($booking["username"]) ?></strong>
                                    </div>

                                    <div class="booking-detail-item">
                                        <span>ค่าเช่าต่อเดือน</span>
                                        <strong>
                                            <?= number_format((float)$booking["price"], 2) ?>
                                            บาท
                                        </strong>
                                    </div>

                                    <div class="booking-detail-item">
                                        <span>วันที่จอง</span>
                                        <strong><?= e(thaiDate($booking["booking_date"])) ?></strong>
                                    </div>

                                    <div class="booking-detail-item">
                                        <span>วันที่ผู้เช่าเสนอให้เริ่มเช่า</span>
                                        <strong><?= e(thaiDate($booking["proposed_start_date"])) ?></strong>
                                    </div>

                                    <div class="booking-detail-item">
                                        <span>วันที่ผู้เช่าเสนอให้สิ้นสุด</span>
                                        <strong><?= e(thaiDate($booking["proposed_end_date"])) ?></strong>
                                    </div>

                                    <?php if ($booking["status"] === "อนุมัติแล้ว"): ?>

                                        <div class="booking-detail-item">
                                            <span>วันเริ่มสัญญาที่อนุมัติ</span>
                                            <strong><?= e(thaiDate($booking["lease_start_date"])) ?></strong>
                                        </div>

                                        <div class="booking-detail-item">
                                            <span>วันสิ้นสุดสัญญาที่อนุมัติ</span>
                                            <strong><?= e(thaiDate($booking["lease_end_date"])) ?></strong>
                                        </div>

                                    <?php endif; ?>

                                </div>

                                <!-- ACTION BUTTONS -->
                                <?php if ($booking["status"] === "รออนุมัติ"): ?>

                                    <div class="booking-admin-actions">

                                        <form method="POST" class="booking-approval-form">

                                            <input
                                                type="hidden"
                                                name="booking_id"
                                                value="<?= (int)$booking["id"] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="token"
                                                value="<?= e($_SESSION["booking_token"]) ?>"
                                            >

                                            <div class="lease-date-fields">

                                                <h4>กำหนดระยะเวลาสัญญาเช่า</h4>

                                                <p>
                                                    ตรวจสอบวันที่ที่ผู้เช่าเสนอไว้ และสามารถแก้ไขวันที่ได้ก่อนอนุมัติ
                                                </p>

                                                <div class="lease-date-grid">

                                                    <div>
                                                        <label>วันเริ่มต้นสัญญา</label>

                                                        <input
                                                            type="date"
                                                            name="lease_start_date"
                                                            value="<?= e($booking["proposed_start_date"] ?? "") ?>"
                                                            required
                                                        >
                                                    </div>

                                                    <div>
                                                        <label>วันสิ้นสุดสัญญา</label>

                                                        <input
                                                            type="date"
                                                            name="lease_end_date"
                                                            value="<?= e($booking["proposed_end_date"] ?? "") ?>"
                                                            required
                                                        >
                                                    </div>

                                                </div>

                                            </div>

                                            <div class="booking-action-buttons">

                                                <button
                                                    type="submit"
                                                    name="action"
                                                    value="approve"
                                                    class="booking-approve-btn"
                                                    onclick="return confirm('ยืนยันการอนุมัติการจองและวันที่สัญญาเช่าที่กำหนดหรือไม่?')"
                                                >
                                                    ✓ อนุมัติการจอง
                                                </button>

                                                <button
                                                    type="submit"
                                                    name="action"
                                                    value="reject"
                                                    class="booking-reject-btn"
                                                    formnovalidate
                                                    onclick="return confirm('ต้องการปฏิเสธคำขอจองนี้หรือไม่?')"
                                                >
                                                    × ปฏิเสธ
                                                </button>

                                            </div>

                                        </form>

                                    </div>

                                <?php elseif (
                                    $booking["status"] === "อนุมัติแล้ว" &&
                                    !empty($booking["lease_start_date"]) &&
                                    !empty($booking["lease_end_date"])
                                ): ?>

                                    <div class="booking-admin-actions">

                                        <a
                                            href="download_contract.php?id=<?= (int)$booking["id"] ?>"
                                            target="_blank"
                                            rel="noopener"
                                            class="booking-contract-link"
                                        >
                                            <span>📄</span>
                                            ดู / ดาวน์โหลดสัญญาเช่า PDF
                                        </a>

                                    </div>

                                <?php endif; ?>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="booking-empty">

                        <div class="booking-empty-icon">☷</div>

                        <h3>ยังไม่มีรายการจองห้องพัก</h3>

                        <p>
                            เมื่อผู้เช่าส่งคำขอจอง รายการจะแสดงที่หน้านี้
                        </p>

                    </div>

                <?php endif; ?>

            </section>

        </div>

        <!-- FOOTER -->
        <footer class="tenant-footer">

            <div>
                DMRP | Dormitory Management and Maintenance Platform
            </div>

            <div>
                ระบบบริหารจัดการหอพัก
            </div>

        </footer>

    </main>

</div>

</body>
</html>