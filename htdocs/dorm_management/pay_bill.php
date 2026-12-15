
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "tenant") {
    header("Location: index.php");
    exit;
}

$fullname = htmlspecialchars($_SESSION["fullname"] ?? "ผู้เช่า");

$message = "";
$bill_id = filter_var($_GET["id"] ?? $_POST["bill_id"] ?? "", FILTER_VALIDATE_INT);

if (!$bill_id) {
    die("ไม่พบข้อมูลบิล");
}

$stmt = $conn->prepare("
    SELECT bills.*
    FROM bills
    INNER JOIN users ON users.room_id = bills.room_id
    WHERE bills.id = ? AND users.id = ?
");
$stmt->execute([$bill_id, $_SESSION["user_id"]]);
$bill = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$bill) {
    die("ไม่พบบิลของคุณ");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if ($bill["status"] !== "รอชำระ") {
        die("บิลนี้ไม่สามารถแจ้งชำระได้");
    }

    if (!isset($_FILES["slip"]) || $_FILES["slip"]["error"] !== UPLOAD_ERR_OK) {
        $message = "กรุณาเลือกไฟล์สลิป";
    } elseif ($_FILES["slip"]["size"] > 5 * 1024 * 1024) {
        $message = "ไฟล์ต้องมีขนาดไม่เกิน 5 MB";
    } else {

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($_FILES["slip"]["tmp_name"]);

        $allowed = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (!isset($allowed[$mime])) {
            $message = "อนุญาตเฉพาะไฟล์ JPG, PNG และ WEBP";
        } else {

            $folder = __DIR__ . "/uploads/slips/";

            if (!is_dir($folder)) {
                mkdir($folder, 0755, true);
            }

            $filename = bin2hex(random_bytes(16)) . "." . $allowed[$mime];
            $path = $folder . $filename;

            if (move_uploaded_file($_FILES["slip"]["tmp_name"], $path)) {

                $stmt = $conn->prepare("
                    UPDATE bills
                    SET slip_image = ?, status = 'รอตรวจสอบ'
                    WHERE id = ?
                ");

                $stmt->execute([$filename, $bill_id]);

                header("Location: tenant_bills.php");
                exit;

            } else {
                $message = "อัปโหลดไฟล์ไม่สำเร็จ";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แจ้งชำระเงิน | DMRP</title>
    <link rel="stylesheet" href="style.css">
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

        <p class="sidebar-label">เมนูหลัก</p>

        <nav class="tenant-nav">
            <a href="tenant_dashboard.php">
                <span>⌂</span> หน้าหลัก
            </a>

            <a href="room_info.php">
                <span>▦</span> ข้อมูลห้องพัก
            </a>

            <a href="tenant_bills.php" class="active">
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

    <!-- MAIN CONTENT -->
    <main class="tenant-main">

        <header class="tenant-topbar">
            <div>
                <h1>แจ้งชำระเงิน</h1>
                <p>ส่งหลักฐานการชำระค่าใช้จ่ายประจำเดือน</p>
            </div>

            <div class="tenant-user">
                <div class="user-avatar">
                    <?= htmlspecialchars(mb_substr($fullname, 0, 1, "UTF-8")) ?>
                </div>
                <div>
                    <strong><?= $fullname ?></strong>
                    <span>ผู้เช่า</span>
                </div>
            </div>
        </header>

        <section class="tenant-welcome">
            <div>
                <span class="welcome-tag">DMRP PAYMENT PORTAL</span>
                <h2>แจ้งชำระเงิน</h2>
                <p>ตรวจสอบยอดชำระและแนบหลักฐานการโอนเงินของคุณ</p>
            </div>
            <div class="welcome-decoration">DMRP</div>
        </section>

        <section class="tenant-section">

            <div class="section-heading">
                <div>
                    <h2>รายละเอียดการชำระเงิน</h2>
                    <p>กรุณาตรวจสอบข้อมูลก่อนส่งหลักฐาน</p>
                </div>
            </div>

            <div class="tenant-bill-card">

                <div class="service-icon orange">฿</div>

                <h3>บิลประจำเดือน <?= htmlspecialchars($bill["month"]) ?></h3>

                <p>
                    ยอดชำระ:
                    <strong><?= number_format($bill["total_amount"], 2) ?> บาท</strong>
                </p>

                <p>
                    สถานะ:
                    <?= htmlspecialchars($bill["status"]) ?>
                </p>

            </div>

            <?php if ($message !== ""): ?>
                <p class="pay-message">
                    <?= htmlspecialchars($message) ?>
                </p>
            <?php endif; ?>

            <div class="tenant-bill-card">

                <h3>แนบหลักฐานการชำระเงิน</h3>

                <p>รองรับไฟล์ JPG, PNG และ WEBP ขนาดไม่เกิน 5 MB</p>

                <form method="POST" enctype="multipart/form-data">

                    <input type="hidden" name="bill_id"
                           value="<?= $bill_id ?>">

                    <div class="update-form-group">
                        <label for="slip">เลือกไฟล์สลิปโอนเงิน</label>
                        <input
                            type="file"
                            id="slip"
                            name="slip"
                            accept="image/jpeg,image/png,image/webp"
                            required
                        >
                    </div>

                    <div class="update-report-actions">
                        <a href="tenant_bills.php" class="update-cancel-button">
                            กลับหน้าบิล
                        </a>

                        <button type="submit" class="update-save-button">
                            ส่งหลักฐานการชำระเงิน
                        </button>
                    </div>

                </form>

            </div>

        </section>

        <footer class="tenant-footer">
            Dormitory Management and Maintenance Request Platform
            <span>DMRP Tenant Portal</span>
        </footer>

    </main>

</div>

</body>
</html>
