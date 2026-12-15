
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "tenant") {
    header("Location: index.php");
    exit;
}

$fullname = htmlspecialchars($_SESSION["fullname"] ?? "ผู้เช่า");
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $subject = trim($_POST["subject"] ?? "");
    $detail = trim($_POST["detail"] ?? "");
    $user_id = $_SESSION["user_id"];

    if ($subject != "" && $detail != "") {
        $sql = "INSERT INTO reports (user_id, subject, detail)
                VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$user_id, $subject, $detail]);

        $message = "แจ้งปัญหาสำเร็จ!";
    } else {
        $message = "กรุณากรอกข้อมูลให้ครบ";
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แจ้งปัญหาหอพัก | DMRP</title>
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

            <a href="tenant_bills.php">
                <span>฿</span> บิลค่าน้ำค่าไฟ
            </a>

            <a href="report_problem.php" class="active">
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
                <h1>แจ้งปัญหาหอพัก</h1>
                <p>แจ้งปัญหาหรือสิ่งที่ต้องการให้ผู้ดูแลตรวจสอบ</p>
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
                <span class="welcome-tag">DMRP MAINTENANCE REQUEST</span>
                <h2>แจ้งปัญหาภายในหอพัก</h2>
                <p>กรอกรายละเอียดปัญหาที่พบ เพื่อให้ผู้ดูแลดำเนินการตรวจสอบ</p>
            </div>
            <div class="welcome-decoration">DMRP</div>
        </section>

        <section class="tenant-section">

            <div class="section-heading">
                <div>
                    <h2>แบบฟอร์มแจ้งปัญหา</h2>
                    <p>กรุณากรอกข้อมูลให้ครบถ้วน</p>
                </div>
            </div>

            <div class="tenant-bill-card">

                <?php if ($message != ""): ?>
                    <p class="report-message">
                        <?= htmlspecialchars($message) ?>
                    </p>
                <?php endif; ?>

                <form method="POST">

                    <div class="update-form-group">
                        <label for="subject">หัวข้อปัญหา</label>
                        <input
                            type="text"
                            id="subject"
                            name="subject"
                            placeholder="เช่น ไฟฟ้าเสีย น้ำไม่ไหล"
                            required
                        >
                    </div>

                    <div class="update-form-group">
                        <label for="detail">รายละเอียดปัญหา</label>
                        <textarea
                            id="detail"
                            name="detail"
                            rows="5"
                            placeholder="อธิบายรายละเอียดของปัญหาที่พบ..."
                            required
                        ></textarea>
                    </div>

                    <div class="update-report-actions">
                        <a href="tenant_dashboard.php" class="update-cancel-button">
                            กลับหน้าหลัก
                        </a>

                        <button type="submit" class="update-save-button">
                            ส่งแจ้งปัญหา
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
