
<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "tenant") {
    header("Location: index.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION["user_id"]]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("ไม่พบข้อมูลผู้ใช้งาน");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = trim($_POST["fullname"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($fullname === "") {
        $message = "กรุณากรอกชื่อ-นามสกุล";
    } elseif ($password !== "" && strlen($password) < 8) {
        $message = "รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร";
    } else {
        if ($password !== "") {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $update = $conn->prepare(
                "UPDATE users SET fullname = ?, password = ? WHERE id = ?"
            );

            $update->execute([
                $fullname,
                $hashedPassword,
                $_SESSION["user_id"]
            ]);
        } else {
            $update = $conn->prepare(
                "UPDATE users SET fullname = ? WHERE id = ?"
            );

            $update->execute([
                $fullname,
                $_SESSION["user_id"]
            ]);
        }

        $_SESSION["fullname"] = $fullname;

        header("Location: tenant_dashboard.php");
        exit;
    }
}

$displayName = htmlspecialchars($user["fullname"]);
$fullnameForAvatar = htmlspecialchars($_SESSION["fullname"] ?? "ผู้เช่า");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขข้อมูลส่วนตัว | DMRP</title>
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

            <a href="report_problem.php">
                <span>＋</span> แจ้งปัญหาหอพัก
            </a>

            <a href="my_reports.php">
                <span>☷</span> ติดตามการแจ้งปัญหา
            </a>

            <a href="edit_profile.php" class="active">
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
                <h1>แก้ไขข้อมูลส่วนตัว</h1>
                <p>จัดการข้อมูลบัญชีผู้ใช้งานของคุณ</p>
            </div>

            <div class="tenant-user">
                <div class="user-avatar">
                    <?= htmlspecialchars(mb_substr($fullnameForAvatar, 0, 1, "UTF-8")) ?>
                </div>
                <div>
                    <strong><?= $fullnameForAvatar ?></strong>
                    <span>ผู้เช่า</span>
                </div>
            </div>
        </header>

        <section class="tenant-welcome">
            <div>
                <span class="welcome-tag">DMRP PROFILE MANAGEMENT</span>
                <h2>ข้อมูลบัญชีของฉัน</h2>
                <p>แก้ไขชื่อ-นามสกุลหรือเปลี่ยนรหัสผ่านของคุณ</p>
            </div>
            <div class="welcome-decoration">DMRP</div>
        </section>

        <section class="tenant-section">

            <div class="section-heading">
                <div>
                    <h2>แก้ไขข้อมูลบัญชี</h2>
                    <p>กรุณาตรวจสอบข้อมูลก่อนบันทึก</p>
                </div>
            </div>

            <div class="tenant-bill-card">

                <?php if ($message !== ""): ?>
                    <p class="profile-message">
                        <?= htmlspecialchars($message) ?>
                    </p>
                <?php endif; ?>

                <form method="POST">

                    <div class="update-form-group">
                        <label for="fullname">ชื่อ-นามสกุล</label>

                        <input
                            type="text"
                            id="fullname"
                            name="fullname"
                            value="<?= $displayName ?>"
                            required
                        >
                    </div>

                    <div class="update-form-group">
                        <label for="password">รหัสผ่านใหม่</label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="เว้นว่างไว้หากไม่ต้องการเปลี่ยน"
                        >

                        <p>รหัสผ่านใหม่ต้องมีอย่างน้อย 8 ตัวอักษร</p>
                    </div>

                    <div class="update-report-actions">
                        <a href="tenant_dashboard.php" class="update-cancel-button">
                            กลับหน้าหลัก
                        </a>

                        <button type="submit" class="update-save-button">
                            บันทึกข้อมูล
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
