<?php
session_start();
require_once "database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";

$stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user && password_verify($password, $user["password"])) {

   // ตรวจสอบประเภทบัญชี
$login_type = $_POST["login_type"] ?? "";

if (
    ($login_type === "tenant" && $user["role"] !== "tenant") ||
    ($login_type === "admin" && $user["role"] !== "admin") ||
    !in_array($login_type, ["tenant", "admin"], true)
) {
    die("ประเภทบัญชีไม่ถูกต้อง กรุณาเลือกหน้าเข้าสู่ระบบให้ตรงกับบัญชี");
}

    session_regenerate_id(true);

    $_SESSION["user_id"] = $user["id"];
    $_SESSION["username"] = $user["username"];
    $_SESSION["fullname"] = $user["fullname"];
    $_SESSION["role"] = $user["role"];

    if ($user["role"] === "admin") {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: tenant_dashboard.php");
    }

    exit;

} else {
    echo "ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง";
}
?>