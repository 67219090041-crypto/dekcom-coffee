
<?php
require_once "database.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $fullname = trim($_POST["fullname"] ?? "");

    // กำหนดให้ผู้สมัครเป็นผู้เช่าเท่านั้น
    $role = "tenant";

    if ($username === "" || $fullname === "") {
        $message = "กรุณากรอกข้อมูลให้ครบ";
        $messageType = "error";

    } elseif (strlen($password) < 8) {
        $message = "รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร";
        $messageType = "error";

    } else {

        $check = $conn->prepare(
            "SELECT id FROM users WHERE username = ?"
        );
        $check->execute([$username]);

        if ($check->fetch()) {
            $message = "ชื่อผู้ใช้นี้มีคนใช้แล้ว";
            $messageType = "error";

        } else {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $sql = "INSERT INTO users
                    (username, password, fullname, role)
                    VALUES (?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $username,
                $hashedPassword,
                $fullname,
                $role
            ]);

            $message = "สมัครสมาชิกสำเร็จ!";
            $messageType = "success";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | DMRP</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dmrp-login-body">

    <div class="dmrp-login-wrapper">

        <a href="index.php" class="dmrp-login-back">
            ← กลับไปเลือกประเภท
        </a>

        <div class="dmrp-login-container">

            <div class="dmrp-login-logo">D</div>

            <h1>สมัครสมาชิกผู้เช่า</h1>
            <p class="dmrp-login-subtitle">TENANT REGISTRATION</p>

            <div class="dmrp-login-line"></div>

            <p class="dmrp-login-description">
                สร้างบัญชีเพื่อเข้าใช้งานระบบบริหารจัดการหอพัก
                และติดตามการแจ้งปัญหาของคุณ
            </p>

            <?php if ($message !== ""): ?>
                <div class="dmrp-register-message <?php echo htmlspecialchars($messageType); ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="dmrp-login-group">
                    <label>ชื่อ-นามสกุล</label>
                    <input
                        type="text"
                        name="fullname"
                        placeholder="กรอกชื่อและนามสกุล"
                        value="<?php echo htmlspecialchars($_POST["fullname"] ?? ""); ?>"
                        required
                    >
                </div>

                <div class="dmrp-login-group">
                    <label>ชื่อผู้ใช้งาน</label>
                    <input
                        type="text"
                        name="username"
                        placeholder="กำหนดชื่อผู้ใช้งาน"
                        value="<?php echo htmlspecialchars($_POST["username"] ?? ""); ?>"
                        required
                    >
                </div>

                <div class="dmrp-login-group">
                    <label>รหัสผ่าน (อย่างน้อย 8 ตัวอักษร)</label>
                    <input
                        type="password"
                        name="password"
                        placeholder="กำหนดรหัสผ่าน"
                        minlength="8"
                        required
                    >
                </div>

                <button type="submit" class="dmrp-login-submit">
                    สมัครสมาชิก <span>→</span>
                </button>

            </form>

            <div class="dmrp-login-register">
                มีบัญชีอยู่แล้ว?
                <a href="tenant_login.php">เข้าสู่ระบบ</a>
            </div>

            <div class="dmrp-login-footer">
                DORMITORY MANAGEMENT AND MAINTENANCE REQUEST PLATFORM
            </div>

        </div>
    </div>

</body>
</html>
