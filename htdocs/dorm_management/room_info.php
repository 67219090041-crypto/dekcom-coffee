<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "tenant") {
    header("Location: index.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];
$fullname = $_SESSION["fullname"] ?? "ผู้เช่า";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function thaiDate($date) {
    if (empty($date)) return "-";
    return date("d/m/Y", strtotime($date));
}

// ข้อมูลผู้เช่าและห้องที่พักอยู่
$stmt = $conn->prepare("
    SELECT u.room_id, r.room_number, r.room_type, r.price
    FROM users u
    LEFT JOIN rooms r ON u.room_id = r.id
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$hasRoom = !empty($user["room_id"]);

// ตรวจสอบว่ามีรายการจองที่กำลังรออนุมัติหรือไม่
$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM bookings
    WHERE user_id = ? AND status = 'รออนุมัติ'
");
$stmt->execute([$user_id]);
$hasPendingBooking = (int)$stmt->fetchColumn() > 0;

// ดึงห้องพักทั้งหมด
$stmt = $conn->prepare("
    SELECT
        r.*,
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
$stmt->execute();
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ประวัติการจอง
$stmt = $conn->prepare("
    SELECT
        b.id,
        b.booking_date,
        b.proposed_start_date,
        b.proposed_end_date,
        b.lease_start_date,
        b.lease_end_date,
        b.status,
        r.room_number,
        r.room_type,
        r.price
    FROM bookings b
    INNER JOIN rooms r ON b.room_id = r.id
    WHERE b.user_id = ?
    ORDER BY b.booking_date DESC
");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$today = date("Y-m-d");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ข้อมูลห้องพัก | DMRP</title>
    <link rel="stylesheet" href="style.css">

    <style>
        /* ปุ่มดูและดาวน์โหลดสัญญา PDF */
        .contract-download-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 12px;
            padding: 11px 18px;
            border: 1px solid #f6c58f;
            border-radius: 12px;
            background: linear-gradient(135deg, #fff4e7, #ffead5);
            color: #d96b0b;
            font-size: 15px;
            font-weight: 700;
            line-height: 1.4;
            text-decoration: none;
            box-shadow: 0 3px 10px rgba(217, 107, 11, 0.08);
            transition: background .2s ease, color .2s ease,
                        border-color .2s ease, box-shadow .2s ease,
                        transform .2s ease;
        }

        .contract-download-btn::before {
            content: "PDF";
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
            height: 25px;
            padding: 0 5px;
            border-radius: 6px;
            background: #e97816;
            color: #fff;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .4px;
        }

        .contract-download-btn:hover {
            background: #ed861f;
            border-color: #ed861f;
            color: #fff;
            box-shadow: 0 6px 15px rgba(217, 107, 11, 0.2);
            transform: translateY(-2px);
        }

        .contract-download-btn:focus-visible {
            outline: 3px solid rgba(237, 134, 31, .3);
            outline-offset: 3px;
        }

        @media (max-width: 480px) {
            .contract-download-btn {
                width: 100%;
                box-sizing: border-box;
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

        <p class="sidebar-label">เมนูหลัก</p>

        <nav class="tenant-nav">
            <a href="tenant_dashboard.php">
                <span>⌂</span> หน้าหลัก
            </a>

            <a href="room_info.php" class="active">
                <span>▦</span> ข้อมูลห้องพัก
            </a>

            <a href="tenant_bills.php">
                <span>฿</span> บิลค่าน้ำค่าไฟ
            </a>

            <a href="report_problem.php">
                <span>＋</span> แจ้งปัญหาหอพัก
            </a>

            <a href="my_reports.php">
                <span>☷</span> ติดตามการแจ้งปัญหา
            </a>

            <a href="edit_profile.php">
                <span>⚙</span> แก้ไขข้อมูลส่วนตัว
            </a>
        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php" class="tenant-logout">
                <span>↪</span> ออกจากระบบ
            </a>
        </div>

    </aside>

    <main class="tenant-main">

        <?php if (!empty($_SESSION["booking_message"])): ?>
            <div class="booking-message">
                <?= e($_SESSION["booking_message"]) ?>
            </div>
            <?php unset($_SESSION["booking_message"]); ?>
        <?php endif; ?>

        <header class="tenant-topbar">
            <div>
                <h1>ข้อมูลห้องพัก</h1>
                <p>จัดการข้อมูลและรายการจองห้องพักของคุณ</p>
            </div>

            <div class="tenant-user">
                <div class="user-avatar">
                    <?= e(mb_substr($fullname, 0, 1, "UTF-8")) ?>
                </div>
                <div>
                    <strong><?= e($fullname) ?></strong>
                    <span>ผู้เช่า</span>
                </div>
            </div>
        </header>

        <section class="tenant-welcome">
            <div>
                <span class="welcome-tag">DMRP ROOM MANAGEMENT</span>
                <h2>ข้อมูลห้องพัก</h2>
                <p>ตรวจสอบห้องพัก เลือกจองห้อง และติดตามสถานะการจองได้ในหน้าเดียว</p>
            </div>
            <div class="welcome-decoration">ROOM</div>
        </section>

        <!-- ห้องพักของฉัน -->
        <section class="tenant-section">

            <div class="section-heading">
                <div>
                    <h2>ห้องพักของฉัน</h2>
                    <p>รายละเอียดห้องพักที่คุณได้รับ</p>
                </div>
            </div>

            <?php if ($hasRoom && !empty($user["room_number"])): ?>

                <div class="room-info-card">
                    <div class="room-info-icon">⌂</div>

                    <div class="room-info-content">
                        <span class="room-info-label">MY ROOM</span>
                        <h3>ห้อง <?= e($user["room_number"]) ?></h3>
                        <p>ประเภทห้อง: <?= e($user["room_type"]) ?></p>
                        <p>
                            ค่าเช่า:
                            <?= number_format((float)$user["price"], 2) ?> บาท / เดือน
                        </p>
                        <span class="room-status-badge occupied">มีห้องพักแล้ว</span>
                    </div>
                </div>

            <?php else: ?>

                <div class="room-info-empty">
                    <div class="room-empty-icon">⌂</div>
                    <h3>คุณยังไม่มีห้องพัก</h3>
                    <p>สามารถเลือกห้องพักจากรายการด้านล่างเพื่อส่งคำขอจองได้</p>
                </div>

            <?php endif; ?>

        </section>

        <!-- รายการห้องพัก -->
        <section class="tenant-section">

            <div class="section-heading">
                <div>
                    <h2>รายการห้องพัก</h2>
                    <p>ตรวจสอบรายละเอียดและสถานะห้องพักทั้งหมด</p>
                </div>
            </div>

            <?php if (count($rooms) > 0): ?>

                <div class="tenant-service-grid">

                    <?php foreach ($rooms as $room): ?>

                        <?php
                        $canBook = (
                            $room["display_status"] === "ว่าง"
                            && !$hasRoom
                            && !$hasPendingBooking
                        );
                        ?>

                        <div class="room-info-card">

                            <div class="service-icon orange">▦</div>

                            <h3>
                                ห้องหมายเลข <?= e($room["room_number"]) ?>
                            </h3>

                            <p>
                                ประเภทห้อง: <?= e($room["room_type"]) ?>
                            </p>

                            <p>
                                ราคา:
                                <?= number_format((float)$room["price"], 2) ?> บาท / เดือน
                            </p>

                            <p>
                                สถานะ:
                                <span class="room-status-badge <?= $room["display_status"] === "ว่าง" ? "available" : "occupied" ?>">
                                    <?= e($room["display_status"]) ?>
                                </span>
                            </p>

                            <?php if ($canBook): ?>

                                <form action="create_booking.php" method="POST" class="room-book-form">

                                    <input
                                        type="hidden"
                                        name="room_id"
                                        value="<?= (int)$room["id"] ?>"
                                    >

                                    <div class="lease-date-fields">
                                        <label for="start_date_<?= (int)$room["id"] ?>">
                                            วันที่เริ่มต้นสัญญา
                                        </label>

                                        <input
                                            type="date"
                                            id="start_date_<?= (int)$room["id"] ?>"
                                            name="start_date"
                                            min="<?= e($today) ?>"
                                            required
                                        >

                                        <label for="end_date_<?= (int)$room["id"] ?>">
                                            วันที่สิ้นสุดสัญญา
                                        </label>

                                        <input
                                            type="date"
                                            id="end_date_<?= (int)$room["id"] ?>"
                                            name="end_date"
                                            min="<?= e($today) ?>"
                                            required
                                        >
                                    </div>

                                    <button type="submit" class="room-book-btn">
                                        จองห้องนี้ →
                                    </button>

                                </form>

                            <?php elseif ($hasPendingBooking && !$hasRoom && $room["display_status"] === "ว่าง"): ?>

                                <button type="button" class="room-book-btn disabled" disabled>
                                    รออนุมัติรายการจอง
                                </button>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="report-empty-state">
                    <h3>ยังไม่มีข้อมูลห้องพัก</h3>
                    <p>ขณะนี้ยังไม่มีรายการห้องพักในระบบ</p>
                </div>

            <?php endif; ?>

        </section>

        <!-- รายการจองของฉัน -->
        <section class="tenant-section">

            <div class="section-heading">
                <div>
                    <h2>รายการจองของฉัน</h2>
                    <p>ประวัติและสถานะคำขอจองห้องพักของคุณ</p>
                </div>
            </div>

            <?php if (count($bookings) > 0): ?>

                <div class="booking-history-list">

                    <?php foreach ($bookings as $booking): ?>

                        <?php
                        $statusClass = "pending";

                        if ($booking["status"] === "อนุมัติแล้ว") {
                            $statusClass = "approved";
                        } elseif ($booking["status"] === "ปฏิเสธ") {
                            $statusClass = "rejected";
                        }
                        ?>

                        <div class="booking-history-card">

                            <div class="booking-history-icon">▦</div>

                            <div class="booking-history-info">
                                <h3>ห้อง <?= e($booking["room_number"]) ?></h3>

                                <p>
                                    ประเภท: <?= e($booking["room_type"]) ?>
                                </p>

                                <p>
                                    ค่าเช่า:
                                    <?= number_format((float)$booking["price"], 2) ?> บาท / เดือน
                                </p>

                                <p>
                                    วันที่จอง:
                                    <?= e(date("d/m/Y H:i", strtotime($booking["booking_date"]))) ?>
                                </p>

                                <p>
                                    วันที่เสนอเริ่มสัญญา:
                                    <?= e(thaiDate($booking["proposed_start_date"])) ?>
                                </p>

                                <p>
                                    วันที่เสนอสิ้นสุดสัญญา:
                                    <?= e(thaiDate($booking["proposed_end_date"])) ?>
                                </p>

                                <?php if ($booking["status"] === "อนุมัติแล้ว" && !empty($booking["lease_start_date"]) && !empty($booking["lease_end_date"])): ?>

                                    <p>
                                        <strong>วันที่สัญญาที่ตกลงแล้ว</strong>
                                    </p>

                                    <p>
                                        เริ่มต้น: <?= e(thaiDate($booking["lease_start_date"])) ?>
                                    </p>

                                    <p>
                                        สิ้นสุด: <?= e(thaiDate($booking["lease_end_date"])) ?>
                                    </p>

                                    <a
                                        href="download_contract.php?id=<?= (int)$booking["id"] ?>"
                                        target="_blank"
                                        rel="noopener"
                                        class="contract-download-btn"
                                        aria-label="ดูหรือดาวน์โหลดสัญญาเช่า PDF"
                                    >
                                        ดูสัญญาเช่า PDF
                                    </a>

                                <?php endif; ?>

                            </div>

                            <span class="booking-status <?= e($statusClass) ?>">
                                <?= e($booking["status"]) ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="room-info-empty">
                    <h3>ยังไม่มีรายการจอง</h3>
                    <p>เมื่อคุณส่งคำขอจองห้องพัก รายการจองจะแสดงที่นี่</p>
                </div>

            <?php endif; ?>

        </section>

        <footer class="tenant-footer">
            Dormitory Management and Maintenance Request Platform
            <span>DMRP Tenant Portal</span>
        </footer>

    </main>

</div>

<script>
document.querySelectorAll(".room-book-form").forEach(function(form) {
    const start = form.querySelector('[name="start_date"]');
    const end = form.querySelector('[name="end_date"]');

    start.addEventListener("change", function() {
        end.min = start.value;

        if (end.value && end.value <= start.value) {
            end.value = "";
        }
    });
});
</script>

</body>
</html>