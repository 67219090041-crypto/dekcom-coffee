
<?php
session_start();

if (isset($_SESSION["user_id"])) {
    if ($_SESSION["role"] === "tenant") {
        header("Location: tenant_dashboard.php");
        exit;
    } elseif ($_SESSION["role"] === "admin") {
        header("Location: admin_dashboard.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenant Login | DMRP</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dmrp-login-body">

    <div class="dmrp-login-wrapper">

        <a href="index.php" class="dmrp-login-back">← กลับไปเลือกประเภท</a>

        <div class="dmrp-login-container">

            <div class="dmrp-login-logo">D</div>

            <h1>เข้าสู่ระบบผู้เช่า</h1>
            <p class="dmrp-login-subtitle">TENANT LOGIN</p>

            <div class="dmrp-login-line"></div>

            <p class="dmrp-login-description">
                เข้าสู่ระบบเพื่อจัดการข้อมูลหอพัก
                และแจ้งปัญหาการใช้งานได้อย่างสะดวก
            </p>

            <form action="login.php" method="POST">
                <input type="hidden" name="login_type" value="tenant">

                <div class="dmrp-login-group">
                    <label>ชื่อผู้ใช้งาน</label>
                    <input
                        type="text"
                        name="username"
                        placeholder="กรอกชื่อผู้ใช้งาน"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="dmrp-login-group">
                    <label>รหัสผ่าน</label>
                    <input
                        type="password"
                        name="password"
                        placeholder="กรอกรหัสผ่าน"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="dmrp-login-submit">
                    เข้าสู่ระบบ <span>→</span>
                </button>
            </form>

            <div class="dmrp-login-register">
                ยังไม่มีบัญชี?
                <a href="register.php">สมัครสมาชิกผู้เช่า</a>
            </div>

            <div class="dmrp-login-footer">
                DORMITORY MANAGEMENT AND MAINTENANCE REQUEST PLATFORM
            </div>

        </div>
    </div>

</body>
</html>
